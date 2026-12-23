<?php

namespace App\Http\Controllers\Security;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Data Security Gate untuk sistem stuffing (Packing List, tab Container di halaman Finish Good Stuffing), hanya lihat.
 * Memakai logika daftar Security yang sama (containerQuery, decorate, groupTrips, matchesFilter) supaya jumlah
 * "Di area MIF" & "Sudah keluar" selalu sama dengan halaman security/gate.
 *   GET api/gateContainers            daftar kartu: di area MIF (arrived + rejected), sudah keluar (departed) & dibatalkan (cancelled)
 *   GET api/gateContainers/{contpk}   data proses satu container / truk (Gate in, Muat, Seal, Gate out)
 */
class GateFeedController extends GateController
{
    // API untuk sistem Packing (tanpa sesi login): tidak memakai batasan "khusus security" dari GateController::__construct
    public function __construct()
    {
    }

    public function list()
    {
        $ready = $this->gateColumnsReady();
        // Semua container (tanpa jendela waktu daftar security), supaya Packing bisa memantau carton yang belum
        // di-stuffing di container mana pun. Container tiba > 7 hari lalu & belum tercatat keluar (umumnya data sebelum
        // gate security dipakai) dipisah ke "stale", tidak dihitung "Di area MIF" -- area tetap sama dengan halaman security.
        $all = $this->groupTrips($this->containerQuery($ready, false, true)->get()->map(fn($c) => $this->markAssumedOut($this->decorate($c, $ready))));
        $activeVisits = $this->doorsReady() ? DB::table(self::STUFFING_TABLE)->where('aktif', 1)->get()->keyBy('contpk') : collect();
        foreach ($all as $c) {
            $c->door = $activeVisits->get($c->contpk);
        }
        $staleBefore = now()->startOfDay()->subDays(7);
        $isStale = fn($c) => !empty($c->actcontdate) && \Carbon\Carbon::parse($c->actcontdate)->lt($staleBefore);
        $arrived = $all->filter(fn($c) => $this->matchesFilter($c, 'arrived'));
        $area = $arrived->reject($isStale)->sortBy(fn($c) => $c->sort_key)->values();
        $stale = $arrived->filter($isStale)->sortByDesc(fn($c) => (string) $c->actcontdate)->values();
        $departed = $all->filter(fn($c) => $this->matchesFilter($c, 'departed'))->sortBy(fn($c) => $c->sort_key)->values();
        $cancelled = $all->filter(fn($c) => $this->matchesFilter($c, 'cancelled'))->sortBy(fn($c) => $c->sort_key)->values();
        $this->attachStuffProgress($area->concat($stale)->concat($departed));
        $this->attachCancelInfo($cancelled);

        return response()->json([
            'success'     => true,
            'server_time' => now()->toDateTimeString(),
            'area'        => $area->map(fn($c) => $this->card($c))->values(),
            'stale'       => $stale->map(fn($c) => $this->card($c))->values(),
            'departed'    => $departed->map(fn($c) => $this->card($c))->values(),
            'cancelled'   => $cancelled->map(fn($c) => $this->card($c))->values(),
        ]);
    }

    public function detail($contpk)
    {
        $ready = $this->gateColumnsReady();
        $row = $this->containerQuery($ready, false, true)->where('cont.contpk', (int) $contpk)->first();
        abort_unless($row, 404, 'Container tidak ditemukan.');
        $s = $this->decorate($row, $ready);
        // SP anggota truk LCL dibuka lewat SP induk (sama dengan halaman security)
        $leaderPk = $this->tripLeaderPk($s);
        if ($leaderPk !== (int) $s->contpk) {
            $s = $this->decorate($this->containerQuery($ready, false, true)->where('cont.contpk', $leaderPk)->first(), $ready);
        }
        $s->members = $this->tripMembers($s);
        $s->door = $this->doorsReady() ? DB::table(self::STUFFING_TABLE)->where('contpk', $s->contpk)->where('aktif', 1)->first() : null;
        $this->attachStuffProgress(collect([$s]));
        $s->noseal = $this->tripSeal($s);
        $s->seal_people = $ready ? $this->sealPeople($s) : [];
        $s->in_guards = $this->inGuards($s);
        $s->out_guards = $this->guardList($s->out_guard_nrks);
        $s->arrive_guard = $s->arrive_guard_nrk ? ($this->guardList([$s->arrive_guard_nrk])[0] ?? null) : null;
        $s->stuffing = $this->doorsReady() && $s->arrived_at ? $this->stuffingState($s) : null;
        $this->attachCancelInfo(collect([$s]));
        $this->stuffingInfo($s);

        $media = fn($f) => $f ? asset('public/upload/gate/' . $s->contpk . '/' . $f) : null;
        $at = fn($v) => $v ? Carbon::parse($v)->toDateTimeString() : null;
        // NRK karyawan tidak dikirim; nama cadangan "NRK xxx" (HRD tidak bisa diakses) diganti "Petugas".
        // foto: link bertanda tangan ke foto HRD (photo), tanpa NRK yang bisa ditebak; karyawan harian lepas tanpa foto
        $person = function ($p) {
            if (!$p) {
                return null;
            }
            $nama = trim((string) data_get($p, 'nama'));
            $karid = (string) data_get($p, 'karid');
            return ['nama' => $nama === '' || str_starts_with($nama, 'NRK ') ? 'Petugas' : $nama, 'depnm' => data_get($p, 'depnm'),
                'foto' => data_get($p, 'src', 'hrd') !== 'hl' ? self::photoLink($karid) : null];
        };
        $people = fn($list) => array_values(array_map($person, $list ?: []));
        $rejected = $s->gate_result !== null && (int) $s->gate_result === 0;

        // temuan pemeriksaan: kode => [pertanyaan, jawaban aman, bagian, kelompok]
        $items = [];
        foreach (($s->checklist ?? self::CHECKLIST) as $key => $section) {
            foreach ($section['groups'] as $group) {
                foreach ($group['items'] as $code => [$question, $expect]) {
                    $items[$code] = [$question, $expect, $key . '. ' . $section['title'], $group['title']];
                }
            }
        }
        $answerText = ['Y' => 'Ya', 'T' => 'Tidak'];
        $exitKinds = array_intersect_key(self::OUT_PHOTO_KINDS, array_flip(self::OUT_EXIT_KINDS));
        $loadKinds = array_diff_key(self::OUT_PHOTO_KINDS, $exitKinds);
        $kinds = fn($list) => collect($list)->map(fn($k, $kind) => ['label' => $k[0], 'urls' => array_map($media, $s->out_media[$kind] ?? [])])->values();
        $actualAt = $s->arrive_at ?: $s->arrived_at;
        $stay = null;
        if ($actualAt && $s->departed_at) {
            $mins = $actualAt->diffInMinutes($s->departed_at);
            $stay = ($mins >= 60 ? intdiv($mins, 60) . ' jam ' : '') . ($mins % 60) . ' menit di area';
        }
        $statusText = ['aktif' => 'Di pintu', 'pindah' => 'Pindah', 'keluar' => 'Keluar pabrik', 'batal' => 'Dibatalkan', 'selesai' => 'Selesai muat', 'diterima' => 'Diterima (pindahan)'];

        $card = $this->card($s);
        $pos = $this->spPos(collect($card['sps'])->pluck('exportpk')->all());
        $card['sps'] = collect($card['sps'])->map(fn($sp) => $sp + ['pos' => $pos[$sp['exportpk']] ?? []])->values();

        return response()->json(['success' => true] + $card + [
            'gate_in' => [
                'arrive_at'    => $at($s->arrive_at),
                'arrive_guard' => $person($s->arrive_guard),
                'check_at'     => $at($s->arrived_at),
                'out_at'       => $at($s->departed_at),
                'eca'          => $s->eta ? $s->eta->toDateString() : null,
                'stay'         => $stay,
                'noseal'       => $s->noseal,
                'transporter'  => ($s->gate_transporter ?? null) ?: ($s->fwdnm ?? null),
                'ekspedisi'    => $s->ekspedisinm ?? null,
                'unit'         => $s->gate_unit ?? null,
                'truck_type'   => $s->gate_truck_type ?? null,
                // data driver disamarkan (API tanpa login); foto identitas (SIM / KTP) tidak dikirim
                'driver'       => self::maskName($s->gate_driver ?? null),
                'driver_hp'    => self::maskDigits($s->gate_driver_hp ?? null, 4, 2),
                'sim_no'       => self::maskDigits($s->gate_sim_no ?? null, 0, 4),
                'sim_exp'      => $s->gate_sim_exp ?? null,
                'foto_id'      => !empty($s->gate_foto_id),
                'guards'       => $people($s->in_guards),
                'result'       => $s->gate_result === null ? null : ($rejected ? 'ditolak' : 'lulus'),
                'result_note'  => $s->gate_result_note ?? null,
                'check_note'   => $s->gate_check_note ?? null,
                'answers'      => count($s->answers),
                'issues'       => array_values(array_map(fn($code) => [
                    'where'    => ($items[$code][2] ?? '') . (!empty($items[$code][3]) ? ' · ' . $items[$code][3] : ''),
                    'question' => $items[$code][0] ?? $code,
                    'answer'   => $answerText[$s->answers[$code]['v'] ?? ''] ?? '-',
                    'note'     => $s->answers[$code]['n'] ?? null,
                ], $s->issues)),
                'photos'       => collect(self::CONT_PHOTO_SLOTS)->filter(fn($v, $slot) => !empty($s->cont_photos[$slot]))
                    ->map(fn($v, $slot) => ['label' => $v[0], 'url' => $media($s->cont_photos[$slot])])->values()
                    ->concat(collect($s->cont_photos['lama'] ?? [])->map(fn($f, $i) => ['label' => 'Foto ' . ($i + 1), 'url' => $media($f)])),
                'video'        => $media($s->gate_video ?? null),
            ],
            'muat' => [
                'history'    => $s->stuffing ? $s->stuffing->history->map(fn($v) => [
                    'mif'      => (int) $v->mif,
                    'pintu'    => $v->pintu ? self::doorLabel((int) $v->mif, (int) $v->pintu) : 'tanpa pintu',
                    'masuk'    => $v->masuk->toDateTimeString(),
                    'keluar'   => $v->keluar ? $v->keluar->toDateTimeString() : null,
                    'status'   => $v->status,
                    'status_text' => ($statusText[$v->status] ?? $v->status) . ($v->status === 'pindah' && $v->tujuan_mif ? ' ke MIF ' . $v->tujuan_mif : ''),
                    'by'       => $v->masuk_by,
                    'catatan'  => $v->catatan,
                    'fotos'    => array_values($v->fotos ?? []),
                ])->values() : [],
                'lokasi'     => $s->gate_lokasi ?? null,
                'country'    => $s->gate_country ?? null,
                'open_at'    => $at($s->gate_open_at ?? null),
                'load_at'    => $at($s->gate_load_at ?? null),
                'carton'     => $s->carton_count,
                'note'       => $s->gate_stuffing_note ?? null,
                'loaders'    => $people($s->loaders),
                'guards'     => $people($s->guards),
                'port_name'  => $s->port_name,
                'port_at'    => $at($s->gate_port_at ?? null),
                'escort'     => $person($s->escort),
            ],
            'seal' => [
                'steps'    => collect(self::SEAL_STEPS)->map(fn($v, $step) => ['label' => $v[0], 'done' => in_array($step, $s->seal_steps, true)])->values(),
                'people'   => collect(self::SEAL_PEOPLE)->map(fn($label, $col) => ['label' => $label, 'person' => $person($s->seal_people[$col] ?? null)])->values(),
                'photos'   => $kinds($loadKinds),
                'video'    => $media($s->out_media['out_video'] ?? null),
                'close_at' => $at($s->gate_close_at ?? null),
                'signs'    => collect(self::SIGNERS)->map(fn($label, $key) => ['label' => $label, 'url' => $media($s->signs[$key] ?? null)])->values(),
            ],
            'gate_out' => [
                'out_at' => $at($s->departed_at),
                'stay'   => $stay,
                'photos' => $kinds($exitKinds),
                'guards' => $people($s->out_guards),
            ],
        ]);
    }

    /**
     * Link foto karyawan HRD untuk layar tanpa login (TV stuffing Packing List): route api.gate.photo bertanda tangan,
     * berlaku sampai akhir hari berikutnya -- alamat tetap sepanjang hari (cache browser). NRK tidak ada di link:
     * kode = HMAC NRK (APP_KEY), pasangannya disimpan di cache 2 hari untuk dibaca photo().
     */
    protected static function photoLink(string $karid): ?string
    {
        if ($karid === '' || !ctype_digit($karid)) {
            return null;
        }
        try {
            $code = substr(hash_hmac('sha256', 'gate-photo|' . $karid, (string) config('app.key')), 0, 24);
            \Illuminate\Support\Facades\Cache::put('gate.photo.' . $code, $karid, now()->addDays(2));
            return \Illuminate\Support\Facades\URL::temporarySignedRoute('api.gate.photo', now()->addDay()->endOfDay(), ['code' => $code]);
        } catch (\Throwable $e) {
            return null;   // cache tidak bisa ditulis: tanpa foto (inisial)
        }
    }

    // GET api/gatePhoto/{code} (signed): foto karyawan HRD yang sudah dirapikan (GateController::employeePhoto)
    public function photo($code)
    {
        $karid = \Illuminate\Support\Facades\Cache::get('gate.photo.' . $code);
        abort_unless($karid && ctype_digit((string) $karid), 404);
        return $this->employeePhoto($karid);
    }

    // OP / PO tiap SP (poexport) -> [exportpk => [{OP, POno, poref, qty}]]
    protected function spPos(array $exportpks): array
    {
        if (!$exportpks) {
            return [];
        }
        return DB::table('poexport')->whereIn('exportpk', $exportpks)->orderBy('poexportpk')
            ->get(['exportpk', 'OP', 'POno', 'poref', 'qty'])
            ->groupBy('exportpk')
            ->map(fn($g) => $g->map(fn($r) => ['OP' => $r->OP, 'POno' => $r->POno,
                'poref' => $r->poref && trim($r->poref) !== '-' ? $r->poref : null, 'qty' => (float) $r->qty])->values()->all())
            ->all();
    }

    // "BUDI HARIYANTO" -> "B*** H*******"
    protected static function maskName(?string $name): ?string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }
        return implode(' ', array_map(fn($w) => mb_substr($w, 0, 1) . str_repeat('*', max(1, mb_strlen($w) - 1)),
            preg_split('/\s+/', $name)));
    }

    // angka disamarkan, sisakan $head digit depan & $tail digit belakang: "082142391011" (4, 2) -> "0821******11"
    protected static function maskDigits(?string $value, int $head, int $tail): ?string
    {
        $v = preg_replace('/\s+/', '', (string) $value);
        if ($v === '') {
            return null;
        }
        $len = mb_strlen($v);
        if ($len <= $head + $tail) {
            return str_repeat('*', $len);
        }
        return mb_substr($v, 0, $head) . str_repeat('*', $len - $head - $tail) . mb_substr($v, $len - $tail);
    }

    // data kartu (sama dengan partials/card.blade.php halaman security)
    protected function card($c): array
    {
        $sps = $c->members->count() > 1 ? $c->members : collect([$c]);
        $stuff = $c->stuff ?? null;
        return [
            'contpk'     => (int) $c->contpk,
            'ident'      => $c->ident ?: null,
            'is_lcl'     => (bool) $c->is_lcl,
            'type_label' => $c->type_label,
            'contno'     => $c->contno_fmt,
            'nopol'      => $c->nopol ?: null,
            'status'     => $c->status,   // arrived | rejected | departed | cancelled
            'mif_route'  => self::arriveMifReady() ? self::mifRoute($c) : null,
            'door'       => !empty($c->door) ? ['mif' => (int) $c->door->mif, 'pintu' => (int) $c->door->pintu,
                'label' => self::doorLabel((int) $c->door->mif, (int) $c->door->pintu)] : null,
            'arrive_at'  => $c->arrive_at ? $c->arrive_at->toDateTimeString() : null,
            'check_at'   => $c->arrived_at ? $c->arrived_at->toDateTimeString() : null,
            'out_at'     => $c->departed_at ? $c->departed_at->toDateTimeString() : null,
            'assumed_out' => !empty($c->assumed_out),   // tiba < ASSUMED_OUT_BEFORE tanpa gate out: dianggap sudah keluar
            // isian form Batalkan (security): jam keluar, alasan, petugas (tanpa NRK), pencatat
            'cancel'     => !empty($c->cancel) ? [
                'at'      => $c->cancel->at ? $c->cancel->at->toDateTimeString() : null,
                'reason'  => $c->cancel->reason,
                'guards'  => array_map(fn($g) => [
                    'nama'  => trim((string) $g['nama']) === '' || str_starts_with($g['nama'], 'NRK ') ? 'Petugas' : $g['nama'],
                    'depnm' => $g['depnm'],
                ], $c->cancel->guards),
                'user'    => $c->cancel->user,
                'created' => $c->cancel->created ? $c->cancel->created->toDateTimeString() : null,
            ] : null,
            'sps'        => $sps->map(fn($r) => [
                'contpk'    => (int) $r->contpk,
                'exportpk'  => (int) $r->exportpk,
                'idship'    => $r->idship,
                'buyer'     => $r->buyer,
                'fwdnm'     => $r->fwdnm ?? null,
                'ekspedisi' => $r->ekspedisinm ?? null,
                'pic'       => $r->pic,
            ])->values(),
            'stages'     => array_map(fn($st) => ['label' => $st[0], 'state' => $st[1], 'info' => $st[2], 'pct' => $st[3], 'miss' => $st[4]],
                self::stages($c)),
            'stuff'      => $stuff ? [
                'done'    => $stuff->done,
                'scanned' => $stuff->scanned,
                'total'   => $stuff->total,
                'pct'     => $stuff->pct,
                'mifs'    => collect($stuff->mifs)->map(fn($m, $mif) => ['mif' => (string) $mif, 'done' => $m->done, 'total' => $m->total])->values(),
            ] : null,
        ];
    }
}
