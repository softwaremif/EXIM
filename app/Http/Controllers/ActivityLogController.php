<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Menu Activity Log (tabel exim.activity_logs, diisi middleware LogActivity / ActivityLogger): proses Export, Import & Security Gate
 * serta login / logout. Khusus grup IT (guserpk GUSER_IT). Tampilan mengikuti Activity Log Packing List (EasyUI datagrid):
 * daftar, filter, detail perubahan, dan hapus log lama per batas tanggal.
 */
class ActivityLogController extends Controller
{
    const GUSER_IT = \App\Http\Controllers\Security\GateController::GUSER_IT;
    const PER_PAGE = 50;

    /** label modul & aksi untuk tampilan (yang tidak terdaftar tampil apa adanya) */
    const MODULES = [
        'shipplan' => 'Shipment plan', 'po' => 'PO', 'container' => 'Container',
        'security-gate' => 'Security Gate', 'import' => 'Import', 'auth' => 'Login / logout', 'activity-log' => 'Activity log',
    ];
    const ACTIONS = [
        'create' => 'Buat', 'update' => 'Ubah', 'save' => 'Simpan', 'delete' => 'Hapus', 'cancel' => 'Batal', 'cancel_move' => 'Cancel + pindah truk',
        'login' => 'Login', 'login_failed' => 'Login gagal', 'logout' => 'Logout', 'edit' => 'Edit',
        'publish' => 'Publish', 'lock' => 'Lock', 'complete' => 'Complete', 'uncomplete' => 'Uncomplete', 'merge' => 'Gabung PO',
        'trip_save' => 'Gabung SP', 'trip_release' => 'Lepas SP', 'sync_buyer' => 'Sinkron buyer', 'set_invoice' => 'Invoice',
        'set_peb' => 'PEB', 'add' => 'Tambah', 'load' => 'Load', 'unload' => 'Unload',
        'unload_all' => 'Unload semua', 'replace' => 'Ganti container', 'arrive' => 'Jam tiba', 'draft' => 'Draft',
        'gate_in' => 'Gate in', 'gate_out' => 'Gate out', 'stuffing' => 'Muat', 'seal' => 'Seal', 'media_delete' => 'Hapus media',
        'cancel_truck' => 'Batal truk', 'carton_check' => 'Centang carton', 'door_activate' => 'Aktifkan pintu',
        'door_cancel' => 'Kosongkan pintu', 'door_finish' => 'Selesai muat', 'move' => 'Pindah MIF', 'move_cancel' => 'Batal pindah',
        'receive' => 'Terima pindahan', 'door_out' => 'Keluar (pintu)', 'door_rename' => 'Ganti nama pintu', 'door_add' => 'Tambah pintu', 'door_remove' => 'Hapus pintu',
        'stuffing_time' => 'Mulai / selesai stuffing', 'upload_chunk' => 'Upload potongan', 'upload' => 'Upload foto / video', 'net_test' => 'Tes koneksi',
        'net_test_result' => 'Hasil tes koneksi', 'ocr_sim' => 'OCR SIM',
        'confirm' => 'Simpan shipment', 'delete_draft' => 'Hapus draft', 'status' => 'Ubah status', 'material_add' => 'Tambah material',
        'material_qty' => 'Ubah qty material', 'material_delete' => 'Hapus material', 'clear_notice' => 'Tutup notifikasi PO',
        'sync_status' => 'Sinkron status PO', 'download' => 'Download Excel',
    ];
    /** tabel yang perubahannya disimpan middleware LogActivity (nilai lama -> baru) */
    const DIFF_TABLES = ['export', 'cont', 'import', 'importdt', 'po'];

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(self::allowed(), 403, 'Menu Activity Log khusus IT.');
            Carbon::setLocale('id');
            return $next($request);
        });
    }

    public static function allowed(): bool
    {
        return (int) Session::get('guserpk') === self::GUSER_IT;
    }

    public function index()
    {
        $ready = ActivityLogger::ready();
        $label = fn(array $map, array $codes) => collect($codes)->map(fn($c) => ['value' => $c, 'text' => $map[$c] ?? str_replace('_', ' ', $c)])->values()->all();
        return view('menu.activity-log.index', [
            'ready'   => $ready,
            'modules' => $ready ? $label(self::MODULES, $this->distinct('module')) : [],
            'actions' => $ready ? $label(self::ACTIONS, $this->distinct('action')) : [],
        ]);
    }

    // daftar untuk EasyUI datagrid: {total, rows}; parameter page, rows, sort (asc / desc) + filter
    public function data(Request $request)
    {
        abort_unless(ActivityLogger::ready(), 503, 'Tabel activity_logs belum ada.');
        $q = $this->filtered($request);
        $total = (clone $q)->count();
        $page = max(1, (int) $request->query('page', 1));
        $per = min(500, max(1, (int) $request->query('rows', self::PER_PAGE)));
        $dir = $request->query('sort') === 'asc' ? 'asc' : 'desc';
        $rows = $q->orderBy('id', $dir)->forPage($page, $per)->get();

        return response()->json(['total' => $total, 'rows' => $this->rows($rows)]);
    }

    // detail satu log (dipakai kalau dibuka langsung lewat ID)
    public function show($id)
    {
        abort_unless(ActivityLogger::ready(), 503, 'Tabel activity_logs belum ada.');
        $r = DB::table(ActivityLogger::TABLE)->where('id', (int) $id)->first();
        abort_unless($r, 404, 'Log tidak ditemukan.');
        return response()->json($this->rows(collect([$r]))[0]);
    }

    // hapus log yang lebih lama dari batas tanggal (sama seperti Packing List); aksi ini sendiri dicatat
    public function cleanup(Request $request)
    {
        abort_unless(ActivityLogger::ready(), 503, 'Tabel activity_logs belum ada.');
        $v = $request->validate(['before_date' => 'required|date'], [
            'before_date.required' => 'Tanggal batas wajib diisi.',
            'before_date.date'     => 'Format tanggal tidak valid.',
        ]);
        $before = Carbon::parse($v['before_date'])->startOfDay();
        if ($before->gt(Carbon::today())) {
            return response()->json(['success' => false, 'message' => 'Tanggal batas tidak boleh setelah hari ini.'], 422);
        }

        $q = DB::table(ActivityLogger::TABLE)->where('created_at', '<', $before);
        $count = (clone $q)->count();
        if ($count === 0) {
            return response()->json(['success' => false, 'message' => 'Tidak ada log sebelum ' . $before->isoFormat('D MMM YYYY') . ' yang bisa dihapus.'], 422);
        }
        $q->delete();
        ActivityLogger::log('activity-log', 'delete', "Menghapus {$count} log yang lebih lama dari " . $before->isoFormat('D MMM YYYY') . '.',
            null, null, null, ['before_date' => $before->toDateString(), 'jumlah' => $count]);

        return response()->json(['success' => true, 'message' => "{$count} log dihapus (sebelum " . $before->isoFormat('D MMM YYYY') . ').']);
    }

    // ====================================================================

    private function filtered(Request $request)
    {
        $q = DB::table(ActivityLogger::TABLE);

        // tahun & rentang tanggal (rentang waktu, bukan YEAR()/DATE(), supaya index created_at terpakai)
        $date = function ($v) {
            try {
                return $v ? Carbon::parse($v) : null;
            } catch (\Throwable $e) {
                return null;
            }
        };
        if ($from = $date($request->query('date_from'))) {
            $q->where('created_at', '>=', $from->startOfDay());
        }
        if ($to = $date($request->query('date_to'))) {
            $q->where('created_at', '<=', $to->endOfDay());
        }
        $year = (int) $request->query('year');
        if ($year >= 2000 && $year <= 2100) {
            $q->whereBetween('created_at', [Carbon::create($year)->startOfYear(), Carbon::create($year)->endOfYear()]);
        }

        foreach (['module', 'action'] as $col) {
            if ($request->filled($col)) {
                $q->where($col, (string) $request->query($col));
            }
        }
        // cari: SP0123 / angka (exportpk / contpk / importpk / userpk) / teks deskripsi (termasuk no. PO import) / user / IP
        $term = trim((string) $request->query('search', ''));
        if ($term !== '') {
            $q->where(function ($w) use ($term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $w->where('description', 'like', $like)->orWhere('user_name', 'like', $like)->orWhere('ip_address', 'like', $like);
                if (preg_match('/^sp\s*0*(\d+)$/i', $term, $m)) {
                    $w->orWhere(fn($x) => $x->where('subject_type', 'export')->where('subject_id', (int) $m[1]));
                } elseif (ctype_digit($term)) {
                    $w->orWhere('subject_id', (int) $term)->orWhere('user_id', (int) $term);
                }
            });
        }
        return $q;
    }

    private function distinct(string $col): array
    {
        return DB::table(ActivityLogger::TABLE)->whereNotNull($col)->where($col, '<>', '')
            ->distinct()->orderBy($col)->limit(500)->pluck($col)->all();
    }

    // baris log + identitas subjek (container / SP / user), info user (login, grup) & detail perubahan, sekaligus satu halaman
    private function rows($rows): array
    {
        $subjects = $this->subjects($rows);
        $users = $this->userInfo($rows->pluck('user_id')->filter()->map(fn($v) => (int) $v)->unique()->values()->all());
        return $rows->map(fn($r) => $this->row($r, $subjects[$r->subject_type . ':' . $r->subject_id] ?? null, $users[(int) $r->user_id] ?? null)
            + $this->values($r))->values()->all();
    }

    // userpk -> [login, username, gusernm]
    private function userInfo(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        try {
            return DB::connection('mysql_akses')->table('user')->leftJoin('guser', 'guser.guserpk', '=', 'user.guserpk')
                ->whereIn('user.userpk', $ids)->get(['user.userpk', 'user.login', 'user.username', 'guser.gusernm'])
                ->keyBy('userpk')->map(fn($u) => (array) $u)->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * subjek => ['kind' => label jenis, 'title' => identitas utama, 'sub' => keterangan]
     * cont: no. container / pelat truk LCL + SP & buyer; export: SP + buyer & jumlah PO; user: nama login + grup.
     */
    private function subjects($rows): array
    {
        $ids = fn($type) => $rows->where('subject_type', $type)->pluck('subject_id')->filter()->map(fn($v) => (int) $v)->unique()->values()->all();
        $out = [];

        $contIds = $ids('cont');
        $conts = $contIds ? DB::table('cont')->leftJoin('export', 'export.exportpk', '=', 'cont.exportpk')
            ->whereIn('cont.contpk', $contIds)->get(['cont.contpk', 'cont.contno', 'cont.nopol', 'cont.type', 'cont.exportpk', 'export.buyer'])
            ->keyBy('contpk') : collect();
        foreach ($contIds as $id) {
            $c = $conts->get($id);
            if (!$c) {
                $out['cont:' . $id] = ['kind' => 'Container', 'title' => 'Container #' . $id, 'sub' => 'Data sudah tidak ada'];
                continue;
            }
            $lcl = strtolower(trim((string) $c->type)) === 'lcl';
            $ident = $lcl ? ($c->nopol ?: 'Pelat belum diisi') : ($c->contno ? $this->contNo($c->contno) : 'No. container belum diisi');
            $out['cont:' . $id] = [
                'kind'  => $lcl ? 'Truk LCL' : 'Container' . ($c->type ? ' ' . $c->type : ''),
                'title' => $ident,
                'sub'   => trim(($c->exportpk ? $this->sp($c->exportpk) : '') . ($c->buyer ? ' · ' . $c->buyer : ''), ' ·'),
            ];
        }

        $expIds = $ids('export');
        if ($expIds) {
            $exps = DB::table('export')->whereIn('exportpk', $expIds)->get(['exportpk', 'buyer', 'stscancel'])->keyBy('exportpk');
            $pos = DB::table('poexport')->whereIn('exportpk', $expIds)->select('exportpk', DB::raw('COUNT(*) AS n'))
                ->groupBy('exportpk')->pluck('n', 'exportpk');
            foreach ($expIds as $id) {
                $e = $exps->get($id);
                $parts = array_filter([
                    $e->buyer ?? null,
                    isset($pos[$id]) ? $pos[$id] . ' PO' : null,
                    $e && (int) $e->stscancel === 1 ? 'Cancel' : null,
                ]);
                $out['export:' . $id] = ['kind' => 'Shipment plan', 'title' => $this->sp($id),
                    'sub' => $e ? implode(' · ', $parts) : 'Data sudah tidak ada'];
            }
        }

        // shipment plan import (db SIG): PO, supplier, status
        $impIds = $ids('import');
        if ($impIds) {
            try {
                $sig = DB::connection('mysql_sig');
                $imps = $sig->table('import')->whereIn('importpk', $impIds)->get(['importpk', 'stsimpk'])->keyBy('importpk');
                $dts = $sig->table('importdt')->join('po', 'po.popk', '=', 'importdt.popk')->leftJoin('sup', 'sup.suppk', '=', 'po.suppk')
                    ->whereIn('importdt.importpk', $impIds)->select('importdt.importpk', 'importdt.stsdt', 'po.pono', 'sup.supnm')
                    ->distinct()->get()->groupBy('importpk');
            } catch (\Throwable $e) {
                $imps = $dts = collect();
            }
            $sts = [0 => 'On Hold', 1 => 'En Route', 2 => 'Arrived at Port', 3 => 'In house'];
            foreach ($impIds as $id) {
                $i = $imps->get($id);
                $d = $dts->get($id, collect());
                $pos = $d->pluck('pono')->filter()->unique()->values();
                $parts = array_filter([
                    $pos->count() ? ($pos->count() > 2 ? $pos->take(2)->implode(', ') . ' +' . ($pos->count() - 2) : $pos->implode(', ')) : null,
                    $d->pluck('supnm')->filter()->first(),
                    $i ? ($d->contains('stsdt', '1') ? 'Draft' : ($sts[(int) $i->stsimpk] ?? null)) : null,
                ]);
                $out['import:' . $id] = ['kind' => 'Shipment import', 'title' => '#' . $id,
                    'sub' => $i ? implode(' · ', $parts) : 'Data sudah tidak ada'];
            }
        }
        $poIds = $ids('po_sig');
        if ($poIds) {
            try {
                $pos = DB::connection('mysql_sig')->table('po')->leftJoin('sup', 'sup.suppk', '=', 'po.suppk')
                    ->whereIn('po.popk', $poIds)->get(['po.popk', 'po.pono', 'sup.supnm'])->keyBy('popk');
            } catch (\Throwable $e) {
                $pos = collect();
            }
            foreach ($poIds as $id) {
                $p = $pos->get($id);
                $out['po_sig:' . $id] = ['kind' => 'PO import', 'title' => $p->pono ?? ('PO #' . $id), 'sub' => $p->supnm ?? null];
            }
        }

        $userIds = $ids('user');
        if ($userIds) {
            $users = $this->userInfo($userIds);
            foreach ($userIds as $id) {
                $u = $users[$id] ?? null;
                $out['user:' . $id] = ['kind' => 'User', 'title' => $u['login'] ?? ('userpk ' . $id),
                    'sub' => trim(($u['gusernm'] ?? '') . ' · userpk ' . $id, ' ·')];
            }
        }
        return $out;
    }

    // nilai lama / baru: perubahan baris export & cont, input, pesan, sisanya apa adanya (log manual)
    private function values($r): array
    {
        $old = json_decode((string) $r->old_values, true);
        $new = json_decode((string) $r->new_values, true);
        $old = is_array($old) ? $old : [];
        $new = is_array($new) ? $new : [];

        $changes = [];
        foreach (self::DIFF_TABLES as $t) {
            foreach (array_unique(array_merge(array_keys($old[$t] ?? []), array_keys($new[$t] ?? []))) as $pk) {
                $o = $old[$t][$pk] ?? [];
                $n = $new[$t][$pk] ?? [];
                $status = !empty($n['_baru']) ? 'baru' : (!empty($n['_dihapus']) ? 'dihapus' : 'ubah');
                unset($n['_baru'], $n['_dihapus']);
                $cols = [];
                foreach (array_unique(array_merge(array_keys($o), array_keys($n))) as $col) {
                    $cols[] = ['col' => $col, 'old' => $o[$col] ?? null, 'new' => $n[$col] ?? null];
                }
                $changes[] = ['table' => $t, 'pk' => $pk, 'status' => $status, 'cols' => $cols];
            }
        }
        $otherOld = array_diff_key($old, array_flip(self::DIFF_TABLES));
        $otherNew = array_diff_key($new, array_flip(array_merge(self::DIFF_TABLES, ['input', 'pesan'])));

        return [
            'changes'    => $changes,
            'input'      => $new['input'] ?? null,
            'message'    => $new['pesan'] ?? null,
            'other_old'  => $otherOld ?: null,
            'other_new'  => $otherNew ?: null,
            'has_detail' => (bool) ($changes || isset($new['input']) || isset($new['pesan']) || $otherOld || $otherNew),
        ];
    }

    private function sp($exportpk): string
    {
        return 'SP' . str_pad((int) $exportpk, 4, '0', STR_PAD_LEFT);
    }

    // MSKU1234567 -> "MSKU 123456 7"
    private function contNo(string $no): string
    {
        $clean = strtoupper(preg_replace('/\s+/', '', $no));
        return preg_match('/^([A-Z]{4})(\d{6})(\d)$/', $clean, $m) ? "{$m[1]} {$m[2]} {$m[3]}" : $clean;
    }

    private function row($r, ?array $subject, ?array $user): array
    {
        if (!$subject && $r->subject_type && $r->subject_id) {
            $subject = ['kind' => ucfirst($r->subject_type), 'title' => '#' . $r->subject_id, 'sub' => null];
        }
        $at = Carbon::parse($r->created_at);
        return [
            'id'           => (int) $r->id,
            'created_at'   => $at->format('Y-m-d H:i:s'),
            'date'         => $at->isoFormat('D MMM YYYY'),
            'time'         => $at->format('H:i:s'),
            'module'       => $r->module,
            'module_label' => self::MODULES[$r->module] ?? $r->module,
            'action'       => $r->action,
            'action_label' => self::ACTIONS[$r->action] ?? str_replace('_', ' ', $r->action),
            'description'  => $r->description,
            'subject'      => $subject,
            'user_name'    => $r->user_name,
            'user_id'      => $r->user_id,
            'login'        => $user['login'] ?? null,
            'gusernm'      => $user['gusernm'] ?? null,
            'ip'           => $r->ip_address,
        ];
    }
}
