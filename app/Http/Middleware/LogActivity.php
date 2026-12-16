<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Activity log otomatis (tabel exim.activity_logs, App\Services\ActivityLogger): proses Export, Import & Security Gate
 * (aksi tulis yang berhasil pada route di ROUTES / URI_ROUTES, termasuk potongan upload, tes koneksi, OCR SIM;
 * plus download Excel di GET_ROUTES) dan login / login gagal / logout. Route lain (Invoice, SPB, Finance, master tabel, dst.) tidak dicatat.
 * Yang dicatat: modul & aksi (lihat ROUTES), deskripsi siap-baca (SP / container / shipment import & PO terkait),
 * input yang dikirim (tanpa password / token / file), dan perubahan tabel (nilai lama -> baru, dibandingkan sebelum & sesudah aksi):
 * export & cont (db exim), import, importdt & po (db SIG, koneksi mysql_sig). Gagal mencatat tidak pernah menggagalkan aksi.
 */
class LogActivity
{
    /** nama route => [modul, aksi, label] (route lain: modul dari awalan nama route, aksi dari method) */
    private const ROUTES = [
        // shipment plan
        'set_shipplan'                        => ['shipplan', 'save', 'Simpan shipment plan'],
        'shipplan.removeList'                 => ['shipplan', 'cancel', 'Cancel shipment plan'],
        'shipment-plan.toggle-publish'        => ['shipplan', 'publish', 'Publish / unpublish shipment plan'],
        'shipment-plan.toggle-lock'           => ['shipplan', 'lock', 'Lock / unlock shipment'],
        'shipment-plan.complete-shipment'     => ['shipplan', 'complete', 'Set Complete Shipment'],
        'shipment-plan.uncomplete-shipment'   => ['shipplan', 'uncomplete', 'Uncomplete Shipment'],
        'export.merge'                        => ['shipplan', 'merge', 'Gabung PO / shipment'],
        'export.truck.save'                   => ['shipplan', 'trip_save', 'Gabung SP (satu truk / container)'],
        'export.truck.release'                => ['shipplan', 'trip_release', 'Lepas SP dari gabungan'],
        'export.sync-buyer'                   => ['shipplan', 'sync_buyer', 'Sinkron buyer dari MD / SIG'],
        'set_invs'                            => ['shipplan', 'set_invoice', 'Create invoice dari shipment plan'],
        'set_peb'                             => ['shipplan', 'set_peb', 'Input PEB'],
        // PO
        'export.po-add'                       => ['po', 'add', 'Add PO ke shipment plan'],
        'export.po-delete'                    => ['po', 'delete', 'Delete PO dari shipment plan'],
        // container
        'export.containers.store'             => ['container', 'save', 'Simpan data container'],
        'containers.load'                     => ['container', 'load', 'Load carton ke container'],
        'containers.unload'                   => ['container', 'unload', 'Unload carton dari container'],
        'containers.unload_all'               => ['container', 'unload_all', 'Unload semua carton dari container'],
        'containers.replace'                  => ['container', 'replace', 'Ganti container (ditolak security)'],
        // security gate
        'security.gate.arrive'                => ['security-gate', 'arrive', 'Catat jam tiba'],
        'security.gate.draft'                 => ['security-gate', 'draft', 'Simpan draft pemeriksaan'],
        'security.gate.store'                 => ['security-gate', 'gate_in', 'Simpan pemeriksaan (gate in)'],
        'security.gate.update'                => ['security-gate', 'edit', 'Edit data container'],
        'security.gate.media-delete'          => ['security-gate', 'media_delete', 'Hapus foto / video'],
        'security.gate.stuffing'              => ['security-gate', 'stuffing', 'Simpan data muat'],
        'security.gate.seal'                  => ['security-gate', 'seal', 'Simpan data seal'],
        'security.gate.out'                   => ['security-gate', 'gate_out', 'Catat keluar (gate out)'],
        'security.gate.cancel'                => ['security-gate', 'cancel_truck', 'Batalkan truk / container'],
        'security.gate.cartons.check'         => ['security-gate', 'carton_check', 'Centang carton masuk container'],
        'security.gate.door.activate'         => ['security-gate', 'door_activate', 'Aktifkan pintu stuffing'],
        'security.gate.door.cancel'           => ['security-gate', 'door_cancel', 'Kosongkan pintu (salah pilih)'],
        'security.gate.door.finish'           => ['security-gate', 'door_finish', 'Selesai muat, keluar dari pintu'],
        'security.gate.door.move'             => ['security-gate', 'move', 'Pindah MIF'],
        'security.gate.door.move.cancel'      => ['security-gate', 'move_cancel', 'Batalkan pindah MIF'],
        'security.gate.door.receive'          => ['security-gate', 'receive', 'Terima kedatangan pindahan'],
        'security.gate.door.out'              => ['security-gate', 'door_out', 'Catat keluar dari papan pintu'],
        'security.gate.dock.name'             => ['security-gate', 'door_rename', 'Ganti nama pintu'],
        'security.gate.dock.add'              => ['security-gate', 'door_add', 'Tambah pintu'],
        'security.gate.dock.remove'           => ['security-gate', 'door_remove', 'Hapus pintu'],
        // upload bertahap: satu baris per file (dicatat di potongan terakhir, saat file tersimpan); lihat uploadInfo()
        'security.gate.upload'                => ['security-gate', 'upload', 'Upload foto / video'],
        'security.gate.net.upload'            => ['security-gate', 'net_test', 'Tes koneksi (upload)'],
        'security.gate.net.result'            => ['security-gate', 'net_test_result', 'Tes koneksi (hasil)'],
        'security.gate.ocr-sim'               => ['security-gate', 'ocr_sim', 'Baca foto SIM (OCR)'],
        // import (shipment plan import, data di db SIG)
        'exim.import.ship.createDraft'        => ['import', 'draft', 'Buat draft shipment plan import'],
        'exim.import.ship.confirm'            => ['import', 'confirm', 'Simpan shipment plan import'],
        'exim.import.ship.deleteDraft'        => ['import', 'delete_draft', 'Hapus draft shipment plan import'],
        'exim.import.ship.update'             => ['import', 'update', 'Edit shipment plan import'],
        'exim.import.ship.changeStatus'       => ['import', 'status', 'Ubah status shipment import'],
        'exim.import.ship.cancel'             => ['import', 'cancel', 'Cancel shipment plan import'],
        'exim.import.ship.addMaterials'       => ['import', 'material_add', 'Tambah material ke shipment import'],
        'exim.import.ship.updateQty'          => ['import', 'material_qty', 'Ubah qty material shipment import'],
        'exim.import.ship.deleteMaterial'     => ['import', 'material_delete', 'Hapus material dari shipment import'],
        'exim.import.clearNotice'             => ['import', 'clear_notice', 'Tutup notifikasi PO (approved / revisi)'],
        'exim.import.order.syncStatus'        => ['import', 'sync_status', 'Sinkron status PO import'],
    ];

    /** route GET yang tetap dicatat (download) */
    private const GET_ROUTES = [
        'exim.import.ship.export'             => ['import', 'download', 'Download Excel shipment planning import'],
    ];

    /** route modul import: subjek & perubahan dari tabel import / importdt / po (koneksi mysql_sig) */
    private const SIG = 'mysql_sig';

    /** route api tanpa nama (URI => [modul, aksi, label]) */
    private const URI_ROUTES = [
        'api/updateShipment' => ['container', 'stuffing_time', 'Mulai / selesai stuffing (dari Packing)'],
    ];

    /** kunci input yang tidak disimpan (password, token, file / gambar / tanda tangan base64) */
    private const HIDE = '/pass(word)?|_token|token|sign_|^foto|photo|image|video|file|chunk|blob|base64/i';

    /** kolom export / cont yang tidak dibandingkan (berubah sendiri / tidak bermakna) */
    private const IGNORE_COLS = ['dateupdt', 'dateupdtim', 'gate_edit_at', 'gate_edit_userpk', 'gate_draft_at'];

    public function handle(Request $request, Closure $next)
    {
        $name = optional($request->route())->getName();

        // logout (GET): nama user diambil sebelum session dihapus
        if (in_array($name, ['logout', 'security.gate.logout'], true)) {
            $who = [Session::get('userpk'), Session::get('login') ?: Session::get('username')];
            $response = $next($request);
            if ($who[0] || $who[1]) {
                ActivityLogger::log('auth', 'logout', 'Logout' . ($name === 'security.gate.logout' ? ' (Security Gate)' : ''),
                    'user', $who[0], null, null, $who[0], $who[1]);
            }
            return $response;
        }
        if ($request->isMethodSafe()) {
            $response = $next($request);
            if ($name !== null && isset(self::GET_ROUTES[$name]) && $this->succeeded($response)) {
                try {
                    [$module, $action, $label] = self::GET_ROUTES[$name];
                    $input = $this->clean($request->query());
                    ActivityLogger::log($module, $action, $label, null, null, null, $input ? ['input' => $input] : null);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('LogActivity gagal: ' . $e->getMessage());
                }
            }
            return $response;
        }
        // login / login gagal
        if ($name === 'login') {
            $response = $next($request);
            try {
                $this->logLogin($request);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('LogActivity gagal: ' . $e->getMessage());
            }
            return $response;
        }
        $meta = $name !== null ? (self::ROUTES[$name] ?? null) : (self::URI_ROUTES[trim($request->path(), '/')] ?? null);
        // selain login / logout: hanya proses Export, Import & Security Gate
        if ($meta === null || !ActivityLogger::ready()) {
            return $next($request);
        }

        if ($meta[0] === 'import') {
            return $this->handleImport($request, $next, $name, $meta);
        }
        // upload bertahap: potongan selain yang terakhir tidak dicatat
        if ($name === 'security.gate.upload' && !$this->isLastChunk($request)) {
            return $next($request);
        }

        $before = null;
        try {
            [$exps, $conts] = $this->subjects($request);
            $before = $this->snapshot($exps, $conts);
        } catch (\Throwable $e) {
            $exps = $conts = [];
        }

        $response = $next($request);

        try {
            if ($this->succeeded($response)) {
                $this->logAction($request, $name, $meta, $response, $exps, $conts, $before);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('LogActivity gagal: ' . $e->getMessage());
        }

        return $response;
    }

    private function succeeded($response): bool
    {
        if ($response->getStatusCode() >= 400) {
            return false;
        }
        if ($response instanceof JsonResponse) {
            $d = $response->getData(true);
            if (is_array($d) && (($d['success'] ?? null) === false || ($d['ok'] ?? null) === false || ($d['status'] ?? null) === 'error')) {
                return false;
            }
        }
        return true;
    }

    private function logLogin(Request $request): void
    {
        $user = trim((string) $request->input('username'));
        if (Session::get('userpk')) {
            ActivityLogger::log('auth', 'login', 'Login berhasil (' . $user . ')', 'user', Session::get('userpk'));
        } else {
            ActivityLogger::log('auth', 'login_failed', 'Login gagal (username ' . $user . ')', 'user', null,
                null, ['username' => $user], null, $user);
        }
    }

    // SP (exportpk) & container (contpk) yang disentuh request
    private function subjects(Request $request): array
    {
        $exps = \App\Services\ShipplanAccess::exportpksFromRequest($request);
        $route = $request->route();
        $conts = array_values(array_filter(array_map('intval', array_merge(
            [$route ? $route->parameter('contpk') : null, $request->input('contpk')],
            (array) $request->input('contpks', [])
        ))));
        // cancel SP + pindah data kedatangan: truk lama & tujuan ikut dicatat (nilai lama -> baru)
        if ($request->routeIs('shipplan.removeList') && $request->input('truck_action') === 'move') {
            $moves = array_filter((array) $request->input('moves', []));
            $conts = array_values(array_unique(array_merge($conts, array_map('intval', array_keys($moves)), array_map('intval', array_values($moves)))));
        }
        return [array_slice($exps, 0, 30), array_slice($conts, 0, 30)];
    }

    // isi baris export & cont sebelum / sesudah aksi (untuk nilai lama -> baru)
    private function snapshot(array $exps, array $conts): array
    {
        $snap = ['export' => [], 'cont' => []];
        if ($exps) {
            foreach (DB::table('export')->whereIn('exportpk', $exps)->get() as $r) {
                $snap['export'][$r->exportpk] = (array) $r;
            }
        }
        if ($exps || $conts) {
            $q = DB::table('cont')->where(fn($w) => $w->when($exps, fn($x) => $x->orWhereIn('exportpk', $exps))
                ->when($conts, fn($x) => $x->orWhereIn('contpk', $conts)))->limit(60);
            foreach ($q->get() as $r) {
                $snap['cont'][$r->contpk] = (array) $r;
            }
        }
        return $snap;
    }

    private function logAction(Request $request, ?string $name, array $meta, $response, array $exps, array $conts, ?array $before): void
    {
        [$module, $action, $label] = $meta;

        // SP baru (Simpan shipment plan tanpa exportpk): ambil dari respons
        if (!$exps && $response instanceof JsonResponse) {
            $d = $response->getData(true);
            $pk = (int) ($d['exportpk'] ?? ($d['data']['exportpk'] ?? 0));
            if ($pk) {
                $exps = [$pk];
            }
        }
        if ($name === 'shipplan.removeList' && $request->input('truck_action') === 'move') {
            $action = 'cancel_move';
            $label = 'Cancel shipment plan, data kedatangan truk dipindah';
        } elseif ($name === 'shipplan.removeList' && $request->input('truck_action') === 'keep') {
            $label = 'Cancel shipment plan (truk sudah datang, data tidak dipindah)';
        }
        if ($name === 'set_shipplan') {
            $action = $request->filled('exportpk') ? 'update' : 'create';
            $label = $action === 'create' ? 'Buat shipment plan' : 'Edit shipment plan';
        }
        $upload = null;
        if ($name === 'security.gate.upload') {
            // potongan terakhir yang belum menyelesaikan file (mis. ditolak) tidak dicatat
            if (!($response instanceof JsonResponse) || empty($response->getData(true)['done'])) {
                return;
            }
            $upload = $this->uploadInfo($request);
            $label = $upload['label'];
        }

        // perubahan export / cont: hanya kolom yang berubah
        [$old, $new] = $before !== null ? $this->diff($before, $this->snapshot($exps, $conts)) : [[], []];
        $input = $upload ? $upload['input'] : $this->clean($request->except(['_token', '_method']));
        if ($input) {
            $new['input'] = $input;
        }
        $message = $response instanceof JsonResponse ? ($response->getData(true)['message'] ?? null) : null;
        if (is_string($message) && $message !== '') {
            $new['pesan'] = mb_substr($message, 0, 300);
        }

        // deskripsi: label + SP + container
        $ids = collect($exps)->map(fn($x) => 'SP' . str_pad($x, 4, '0', STR_PAD_LEFT))->implode(', ');
        $contTxt = '';
        if ($conts) {
            $c = DB::table('cont')->whereIn('contpk', $conts)->get(['contno', 'nopol', 'type']);
            $contTxt = $c->map(fn($r) => strtolower(trim((string) $r->type)) === 'lcl' ? ($r->nopol ?: '') : ($r->contno ?: ''))
                ->filter()->unique()->implode(', ');
        }
        $desc = $label . ($ids !== '' ? ' ' . $ids : '') . ($contTxt !== '' ? ' · ' . $contTxt : '');
        // atur pintu (tambah / hapus / ganti nama): pesan server sudah menyebut pintu & MIF
        if (in_array($name, ['security.gate.dock.add', 'security.gate.dock.remove', 'security.gate.dock.name'], true) && is_string($message) && $message !== '') {
            $desc = $label . ': ' . $message;
        }
        if ($name === 'shipplan.removeList' && is_string($message) && preg_match('/dipindah: (.*?)\.(?: Data kedatangan truk tidak dipindah.*)?$/u', $message, $mm)) {
            $action = 'cancel_move';
            $desc = 'Cancel shipment plan ' . ($exps ? 'SP' . str_pad($exps[0], 4, '0', STR_PAD_LEFT) : '') . ', data kedatangan dipindah: ' . $mm[1];
        }

        [$subjectType, $subjectId] = $conts ? ['cont', $conts[0]] : ($exps ? ['export', $exps[0]] : $this->routeSubject($request));
        ActivityLogger::log($module, $action, $desc, $subjectType, $subjectId ?? null, $old ?: null, $new ?: null);
    }

    // sama dengan GateController::upload(): last=1, atau index + 1 >= total
    private function isLastChunk(Request $request): bool
    {
        $total = (int) $request->input('total', 0);
        return $request->boolean('last') || ($total > 0 && (int) $request->input('index', 0) + 1 >= $total);
    }

    // ringkasan 1 file upload: jenis media, jumlah potongan, ukuran
    private function uploadInfo(Request $request): array
    {
        $kind = (string) $request->input('kind');
        $slot = (string) $request->input('slot');
        $gate = \App\Http\Controllers\Security\GateController::class;
        $what = [
            'id'        => 'Foto identitas',
            'video'     => 'Video pemeriksaan',
            'out_video' => 'Video muat',
        ][$kind] ?? null;
        if ($kind === 'cont') {
            $what = 'Foto container' . (isset($gate::CONT_PHOTO_SLOTS[$slot]) ? ' (' . $gate::CONT_PHOTO_SLOTS[$slot][0] . ')' : '');
        } elseif (isset($gate::OUT_PHOTO_KINDS[$kind])) {
            $what = 'Foto ' . \Illuminate\Support\Str::lower($gate::OUT_PHOTO_KINDS[$kind][0]);
        }
        $chunk = $request->file('chunk');
        $bytes = $request->has('offset') ? (int) $request->input('offset') + ($chunk ? (int) $chunk->getSize() : 0) : null;
        $input = array_filter([
            'jenis'          => $kind,
            'slot'           => $slot ?: null,
            'jumlah_potongan' => (int) $request->input('index', 0) + 1,
            'ukuran'         => $bytes !== null ? ($bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : round($bytes / 1024) . ' KB') : null,
            'upload_id'      => (string) $request->input('upload_id'),
        ], fn($v) => $v !== null && $v !== '');
        return ['label' => 'Upload ' . lcfirst($what ?: 'foto / video'), 'input' => $input];
    }

    // perubahan per tabel: hanya kolom yang berubah; baris baru / dihapus ditandai
    private function diff(array $before, array $after): array
    {
        $old = $new = [];
        foreach ($after as $t => $rows) {
            foreach ($rows + ($before[$t] ?? []) as $pk => $_) {
                $b = $before[$t][$pk] ?? null;
                $a = $after[$t][$pk] ?? null;
                if ($b === null && $a !== null) {
                    $new[$t][$pk] = ['_baru' => true] + $this->compact($a);
                    continue;
                }
                if ($a === null && $b !== null) {
                    $old[$t][$pk] = $this->compact($b);
                    $new[$t][$pk] = ['_dihapus' => true];
                    continue;
                }
                foreach ($a as $col => $v) {
                    if (in_array($col, self::IGNORE_COLS, true) || (string) ($b[$col] ?? '') === (string) $v) {
                        continue;
                    }
                    $old[$t][$pk][$col] = $this->clip($b[$col] ?? null);
                    $new[$t][$pk][$col] = $this->clip($v);
                }
            }
        }
        return [$old, $new];
    }

    // ===================== IMPORT (db SIG) =====================

    private function handleImport(Request $request, Closure $next, string $name, array $meta)
    {
        $before = null;
        $imps = $pos = [];
        try {
            [$imps, $pos] = $this->importSubjects($request);
            $before = $this->importSnapshot($imps, $pos);
        } catch (\Throwable $e) {
            $imps = $pos = [];
        }

        $response = $next($request);

        try {
            if ($this->succeeded($response)) {
                [$module, $action, $label] = $meta;
                // draft baru: importpk dari respons
                if (!$imps && $response instanceof JsonResponse) {
                    $pk = (int) ($response->getData(true)['importpk'] ?? 0);
                    if ($pk) {
                        $imps = [$pk];
                    }
                }
                // PO dari baris importdt sebelum aksi tetap dibandingkan walau baris importdt-nya sudah dihapus (cancel / hapus draft)
                $beforePos = array_map('intval', array_column(array_values($before['importdt'] ?? []), 'popk'));
                $after = $before !== null || $imps ? $this->importSnapshot($imps, array_merge($pos, $beforePos)) : null;
                [$old, $new] = $after !== null ? $this->diff($before ?? array_map(fn() => [], $after), $after) : [[], []];
                $input = $this->clean($request->except(['_token', '_method']));
                if ($input) {
                    $new['input'] = $input;
                }
                $message = $response instanceof JsonResponse ? ($response->getData(true)['message'] ?? null) : null;
                if (is_string($message) && $message !== '') {
                    $new['pesan'] = mb_substr($message, 0, 300);
                }
                // PO terkait (dari importdt sebelum / sesudah + popk langsung)
                $popks = array_unique(array_merge($pos, array_column(array_merge(
                    array_values($before['importdt'] ?? []), array_values($after['importdt'] ?? [])), 'popk')));
                $ponos = $popks ? DB::connection(self::SIG)->table('po')->whereIn('popk', array_slice($popks, 0, 30))
                    ->orderBy('pono')->pluck('pono')->filter()->unique()->values()->all() : [];
                $desc = $label
                    . ($imps ? ' #' . implode(', #', $imps) : '')
                    . ($ponos ? ' · PO ' . implode(', ', array_slice($ponos, 0, 8)) . (count($ponos) > 8 ? ' (+' . (count($ponos) - 8) . ')' : '') : '');
                [$type, $id] = $imps ? ['import', $imps[0]] : ($pos ? ['po_sig', $pos[0]] : [null, null]);
                ActivityLogger::log($module, $action, $desc, $type, $id, $old ?: null, $new ?: null);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('LogActivity gagal: ' . $e->getMessage());
        }

        return $response;
    }

    // shipment import (importpk) & PO (popk) yang disentuh request
    private function importSubjects(Request $request): array
    {
        $route = $request->route();
        $imps = array_filter([(int) ($route ? $route->parameter('importpk') : 0)]);
        $dtpk = (int) ($route ? $route->parameter('importdtpk') : 0);
        if ($dtpk) {
            $pk = (int) DB::connection(self::SIG)->table('importdt')->where('importdtpk', $dtpk)->value('importpk');
            if ($pk) {
                $imps[] = $pk;
            }
        }
        $pos = array_filter(array_map('intval', array_merge(
            [$route ? $route->parameter('popk') : null],
            (array) $request->input('popks', [])
        )));
        return [array_values(array_unique($imps)), array_slice(array_values(array_unique($pos)), 0, 30)];
    }

    // baris import, importdt & po (kolom status saja) sebelum / sesudah aksi
    private function importSnapshot(array $imps, array $pos): array
    {
        $db = DB::connection(self::SIG);
        $snap = ['import' => [], 'importdt' => [], 'po' => []];
        if ($imps) {
            foreach ($db->table('import')->whereIn('importpk', $imps)->get() as $r) {
                $snap['import'][$r->importpk] = (array) $r;
            }
            foreach ($db->table('importdt')->whereIn('importpk', $imps)->limit(300)->get() as $r) {
                $snap['importdt'][$r->importdtpk] = (array) $r;
            }
        }
        $popks = array_unique(array_merge($pos, array_column($snap['importdt'], 'popk')));
        if ($popks) {
            foreach ($db->table('po')->whereIn('popk', array_slice($popks, 0, 60))->get(['popk', 'pono', 'stsimp', 'tpo2d']) as $r) {
                $snap['po'][$r->popk] = (array) $r;
            }
        }
        return $snap;
    }

    private function routeSubject(Request $request): array
    {
        $params = optional($request->route())->parameters() ?? [];
        foreach ($params as $k => $v) {
            if (is_numeric($v)) {
                return [preg_replace('/pk$/', '', $k), (int) $v];
            }
        }
        return [null, null];
    }

    // input tanpa password / token / file; teks panjang dipotong
    private function clean($data, int $depth = 0)
    {
        if ($depth > 5) {
            return '…';
        }
        if ($data instanceof UploadedFile) {
            return '[file ' . $data->getClientOriginalName() . ']';
        }
        if (!is_array($data)) {
            return $this->clip($data);
        }
        $out = [];
        foreach ($data as $k => $v) {
            if (is_string($k) && preg_match(self::HIDE, $k)) {
                $out[$k] = $v instanceof UploadedFile || (is_array($v) && $v && reset($v) instanceof UploadedFile) ? '[file]' : '[disembunyikan]';
                continue;
            }
            $out[$k] = $this->clean($v, $depth + 1);
        }
        return $out;
    }

    private function clip($v)
    {
        if (is_string($v) && mb_strlen($v) > 500) {
            return mb_substr($v, 0, 500) . '…';
        }
        return $v;
    }

    // baris baru / dihapus: kolom berisi saja, tanpa teks panjang
    private function compact(array $row): array
    {
        return array_map(fn($v) => $this->clip($v), array_filter($row, fn($v) => $v !== null && $v !== ''));
    }
}
