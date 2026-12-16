<?php

namespace App\Services;

use App\Http\Controllers\Security\GateController;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;

/**
 * Cancel shipment plan yang truk / container-nya sudah datang & diperiksa Security (ShipplanController::removeList).
 * EXIM diberi peringatan, lalu boleh memindahkan data kedatangan & pemeriksaan ke truk / container di SP lain
 * (truk sama / ECA sama) supaya Security tidak memeriksa ulang. Data muat (carton) tidak ikut: SP yang masih
 * punya carton ter-load memang tidak bisa di-cancel.
 */
class TruckArrival
{
    // data kedatangan & pemeriksaan Security yang dipindah (yang ada di table cont saja)
    const COLUMNS = [
        'actcontdate', 'gate_arrive_at', 'gate_arrive_guard', 'gatein_guard',
        'gate_driver', 'gate_driver_hp', 'gate_foto_id', 'gate_foto_cont', 'gate_video', 'gate_userpk', 'gate_draft_at',
        'gate_unit', 'gate_truck_type', 'gate_sim_no', 'gate_sim_exp',
        'gate_checklist', 'gate_result', 'gate_result_note', 'gate_check_note',
    ];
    const MEDIA_COLUMNS = ['gate_foto_id', 'gate_foto_cont', 'gate_video'];

    private static $cols = null;

    public static function columns(): array
    {
        return self::$cols ?? (self::$cols = array_values(array_intersect(self::COLUMNS, Schema::getColumnListing('cont'))));
    }

    public static function idship($exportpk): string
    {
        return 'SP' . str_pad((int) $exportpk, 4, '0', STR_PAD_LEFT);
    }

    public static function isLcl($c): bool
    {
        return strtolower(trim((string) ($c->type ?? ''))) === 'lcl';
    }

    public static function ident($c): string
    {
        return trim((string) (self::isLcl($c) ? ($c->nopol ?? '') : ($c->contno ?? '')));
    }

    // acuan truk sama: pelat (LCL) / no. container, huruf & angka saja
    public static function key($c): ?string
    {
        $k = preg_replace('/[^A-Z0-9]/', '', strtoupper(self::ident($c)));
        return strlen($k) >= 4 ? (self::isLcl($c) ? 'L:' : 'C:') . $k : null;
    }

    private static function tripCol(): ?string
    {
        return LclTrip::ready() ? GateController::TRIP_COLUMN : null;
    }

    private static function doorsReady(): bool
    {
        return Schema::hasTable(GateController::STUFFING_TABLE);
    }

    /**
     * Truk / container SP ini yang sudah datang / mulai diperiksa Security dan belum keluar (termasuk truk gabungan).
     */
    public static function arrived(int $exportpk)
    {
        return ContCancel::active(DB::table('cont'))->where('exportpk', $exportpk)->whereNull('gate_out_at')->orderBy('contpk')->get()
            ->filter(fn($c) => LclTrip::hasGateData($c))->values();
    }

    /**
     * Baris cont SP aktif lain di truk gabungan yang sama (Satu truk LCL / container, gate_trip), urut contpk.
     * Tidak kosong = truk tetap dipakai SP lain: data kedatangan diserahkan ke SP itu (handOver), tidak perlu dipindah.
     */
    public static function sharedWith($c)
    {
        $trip = self::tripCol();
        $t = $trip ? (int) ($c->{$trip} ?? 0) : 0;
        if ($t <= 0) {
            return collect();
        }
        return ContCancel::active(DB::table('cont'))->join('export', 'export.exportpk', '=', 'cont.exportpk')
            ->where('cont.' . $trip, $t)->where('cont.contpk', '<>', (int) $c->contpk)
            ->where(fn($q) => $q->whereNull('export.stscancel')->orWhere('export.stscancel', '<>', 1))
            ->orderBy('cont.contpk')->get(['cont.contpk', 'cont.exportpk']);
    }

    /**
     * SP dari truk gabungan di-cancel: lepas dari truk. Kalau SP ini induknya, SP aktif terkecil berikutnya jadi induk:
     * foto / video (folder upload/gate/{induk}) disalin dan posisi pintu ikut pindah. Data truk di SP lain sudah
     * tersalin (LclTrip::sync), jadi Security tetap melihat truknya lewat SP lain.
     */
    public static function handOver(int $contpk): string
    {
        $trip = self::tripCol();
        $c = DB::table('cont')->where('contpk', $contpk)->first();
        $others = self::sharedWith($c);
        if (!$trip || $others->isEmpty()) {
            return '';
        }
        $old = (int) $c->{$trip};
        $sps = $others->pluck('exportpk')->unique()->map(fn($x) => self::idship($x))->implode(', ');
        $note = '';
        if ($old === $contpk) {
            $new = (int) $others->first()->contpk;
            // anggota truk yang lain (termasuk SP non-aktif lain) ikut pindah induk
            $rest = DB::table('cont')->where($trip, $old)->where('contpk', '<>', $contpk)->pluck('contpk');
            DB::table('cont')->whereIn('contpk', $rest)->update([$trip => $others->count() > 1 ? $new : null]);
            $missing = self::copyFolder($old, $new);
            if (self::doorsReady()) {
                DB::table(GateController::STUFFING_TABLE)->where('contpk', $old)
                    ->update(['contpk' => $new, 'exportpk' => (int) $others->first()->exportpk]);
            }
            if ($others->count() > 1) {
                LclTrip::sync($new);
            }
            $note = $missing > 0 ? ' (foto / video lama tidak ada di server ini)' : '';
        } elseif ($others->count() === 1) {
            // tinggal 1 SP di truk: bukan truk gabungan lagi
            DB::table('cont')->where('contpk', $old)->update([$trip => null]);
        }
        DB::table('cont')->where('contpk', $contpk)->update([$trip => null]);
        if (ContCancel::ready()) {
            DB::table('cont')->where('contpk', $contpk)->update([
                'gate_cancel_at'      => now()->format('Y-m-d H:i:00'),
                'gate_cancel_reason'  => mb_substr("SP di-cancel EXIM, truk tetap dipakai {$sps}", 0, 255),
                'gate_cancel_userpk'  => Session::get('userpk'),
                'gate_cancel_created' => now(),
            ]);
        }
        return self::ident($c) . ' tetap dipakai ' . $sps . $note;
    }

    // salin semua file folder upload/gate/{from} ke upload/gate/{to}; folder tidak ada di server ini = jumlah file tak diketahui (1)
    private static function copyFolder(int $from, int $to): int
    {
        $src = public_path('upload/gate/' . $from);
        if (!is_dir($src)) {
            return 1;
        }
        $dst = public_path('upload/gate/' . $to);
        $failed = 0;
        foreach (glob($src . '/*') ?: [] as $f) {
            if (!is_file($f)) {
                continue;
            }
            if (!is_dir($dst)) {
                @mkdir($dst, 0775, true);
            }
            if (!is_file($dst . '/' . basename($f)) && !@copy($f, $dst . '/' . basename($f))) {
                $failed++;
            }
        }
        return $failed;
    }

    // ringkasan untuk modal EXIM
    public static function info($c): array
    {
        $fmt = fn($v) => $v ? Carbon::parse($v)->format('d/m H:i') : null;
        $fotos = 0;
        $fc = json_decode((string) ($c->gate_foto_cont ?? ''), true);
        if (is_array($fc)) {
            array_walk_recursive($fc, function ($f) use (&$fotos) {
                $fotos += is_string($f) && $f !== '' ? 1 : 0;
            });
        }
        $fotos += !empty($c->gate_foto_id) ? 1 : 0;
        $trip = self::tripCol();
        $leaderPk = $trip && (int) ($c->{$trip} ?? 0) > 0 ? (int) $c->{$trip} : (int) $c->contpk;
        $door = self::doorsReady() ? DB::table(GateController::STUFFING_TABLE)->where('contpk', $leaderPk)->where('aktif', 1)->first(['mif', 'pintu']) : null;
        $shared = self::sharedWith($c)->pluck('exportpk')->unique()->map(fn($x) => self::idship($x))->implode(', ');
        $result = isset($c->gate_result) && $c->gate_result !== null ? ((int) $c->gate_result === 1 ? 'Lulus' : 'Tidak lulus') : null;
        return [
            'contpk'    => (int) $c->contpk,
            'exportpk'  => (int) $c->exportpk,
            'idship'    => self::idship($c->exportpk),
            'ident'     => self::ident($c) ?: '#' . $c->contpk,
            'type'      => $c->type ?: '-',
            'lcl'       => self::isLcl($c),
            'tiba'      => $fmt(($c->gate_arrive_at ?? null) ?: $c->actcontdate),
            'gate_in'   => $fmt($c->actcontdate),
            'result'    => $result,
            'driver'    => $c->gate_driver ?? null,
            'fotos'     => $fotos,
            'video'     => !empty($c->gate_video),
            'door'      => $door ? 'MIF ' . $door->mif . ' · ' . GateController::doorLabel((int) $door->mif, (int) $door->pintu) : null,
            'shared'    => $shared ?: null,   // truk gabungan: tetap dipakai SP ini
        ];
    }

    /**
     * Truk / container tujuan di SP lain yang masih aktif & belum keluar: pelat / no. container sama DAN ECA sama.
     * SP anggota truk LCL gabungan diwakili SP induknya.
     */
    public static function targets($export, $sources): array
    {
        $eca = $export->contdate ? Carbon::parse($export->contdate)->toDateString() : null;
        $keys = $sources->map(fn($c) => self::key($c))->filter()->unique()->values()->all();
        $trip = self::tripCol();
        $q = ContCancel::active(DB::table('cont'))->join('export', 'export.exportpk', '=', 'cont.exportpk')
            ->where('cont.exportpk', '<>', (int) $export->exportpk)
            ->where(fn($w) => $w->whereNull('export.stscancel')->orWhere('export.stscancel', '<>', 1))
            ->whereNull('cont.gate_out_at')
            ->when($trip, fn($w) => $w->where(fn($x) => $x->whereNull('cont.' . $trip)->orWhere('cont.' . $trip, '<=', 0)->orWhereColumn('cont.' . $trip, 'cont.contpk')))
            ->where(DB::raw('DATE(export.contdate)'), $eca ?: '0000-00-00')
            ->orderBy('cont.contpk', 'desc')
            ->limit(300)
            ->get(['cont.*', 'export.contdate AS sp_eca', 'export.buyer AS sp_buyer', 'export.lockship AS sp_lock']);

        $kinds = $sources->map(fn($c) => self::isLcl($c) ? 'lcl' : 'cont')->unique()->all();
        // truk gabungan yang sama dengan SP ini bukan tujuan (truknya memang sudah dipakai SP itu)
        $ownTrips = $trip ? $sources->map(fn($c) => (int) ($c->{$trip} ?? 0))->filter(fn($t) => $t > 0)->values()->all() : [];
        $out = [];
        foreach ($q as $c) {
            if ($trip && in_array((int) ($c->{$trip} ?? 0), $ownTrips, true)) {
                continue;
            }
            $same = in_array(self::key($c), $keys, true);
            $sameEca = $eca && $c->sp_eca && Carbon::parse($c->sp_eca)->toDateString() === $eca;
            if (!$same || !$sameEca) {
                continue;
            }
            if (!in_array(self::isLcl($c) ? 'lcl' : 'cont', $kinds, true)) {
                continue;
            }
            $members = $trip && (int) ($c->{$trip} ?? 0) > 0
                ? DB::table('cont')->where($trip, (int) $c->{$trip})->orderBy('contpk')->pluck('exportpk')->map(fn($x) => self::idship($x))->unique()->implode(', ')
                : self::idship($c->exportpk);
            $canEdit = ShipplanAccess::canEdit((int) $c->exportpk);
            $out[] = [
                'contpk'    => (int) $c->contpk,
                'exportpk'  => (int) $c->exportpk,
                'idship'    => $members,
                'ident'     => self::ident($c) ?: 'belum diisi',
                'type'      => $c->type ?: '-',
                'lcl'       => self::isLcl($c),
                'key'       => self::key($c),
                'buyer'     => trim((string) $c->sp_buyer),
                'eca'       => $c->sp_eca ? Carbon::parse($c->sp_eca)->format('d/m/Y') : '-',
                'same'      => $same,
                'same_eca'  => (bool) $sameEca,
                'has_data'  => LclTrip::hasGateData($c),
                'gate_in'   => $c->actcontdate ? Carbon::parse($c->actcontdate)->format('d/m H:i') : null,
                'locked'    => (int) ($c->sp_lock ?? 0) === 1,
                'can_edit'  => $canEdit,
            ];
        }
        // truk sama dulu, lalu ECA sama, lalu SP terbaru
        usort($out, fn($a, $b) => [$b['same'], $b['same_eca'], $b['exportpk']] <=> [$a['same'], $a['same_eca'], $a['exportpk']]);
        return array_slice($out, 0, 60);
    }

    /**
     * Pindahkan data kedatangan & pemeriksaan cont $from ke cont $to (SP lain). Foto & video disalin ke folder tujuan
     * (file tidak ada di server ini & tujuan sudah punya foto sendiri: foto tujuan dipertahankan). Posisi pintu ikut
     * pindah. Baris lama ditandai batal (ContCancel) dengan alasan. Kembalikan teks ringkas untuk pesan.
     */
    public static function move(int $from, int $to, string $reasonSp): string
    {
        $src = DB::table('cont')->where('contpk', $from)->first();
        $dst = DB::table('cont')->where('contpk', $to)->first();
        $data = [];
        foreach (self::columns() as $col) {
            if (($src->{$col} ?? null) !== null && $src->{$col} !== '') {
                $data[$col] = $src->{$col};
            }
        }

        $trip = self::tripCol();
        $fromMedia = $trip && (int) ($src->{$trip} ?? 0) > 0 ? (int) $src->{$trip} : $from;
        // kolom foto / video hanya dipindah kalau semua filenya berhasil disalin (file tidak ada di server ini: foto tujuan tetap)
        $missing = 0;
        foreach (self::MEDIA_COLUMNS as $mc) {
            if (!array_key_exists($mc, $data)) {
                continue;
            }
            $miss = self::copyMedia($src->{$mc}, $fromMedia, $to);
            if ($miss > 0) {
                $missing += $miss;
                unset($data[$mc]);
            }
        }
        DB::table('cont')->where('contpk', $to)->update($data);

        // posisi pintu stuffing ikut pindah kalau tujuan belum di pintu; kalau sudah, pintu lama ditutup
        if (self::doorsReady()) {
            $t = GateController::STUFFING_TABLE;
            $dstBusy = DB::table($t)->where('contpk', $to)->where('aktif', 1)->exists();
            if (!$dstBusy) {
                DB::table($t)->where('contpk', $from)->update(['contpk' => $to, 'exportpk' => (int) $dst->exportpk]);
            } else {
                DB::table($t)->where('contpk', $from)->where('aktif', 1)->update([
                    'aktif' => null, 'status' => 'keluar', 'keluar_at' => now(), 'keluar_userpk' => Session::get('userpk'),
                    'catatan' => mb_substr('Data truk dipindah ke ' . $reasonSp, 0, 255),
                ]);
            }
        }

        if ($trip && (int) ($dst->{$trip} ?? 0) === $to) {
            LclTrip::sync($to);
        }
        if (ContCancel::ready()) {
            DB::table('cont')->where('contpk', $from)->update([
                'gate_cancel_at'      => now()->format('Y-m-d H:i:00'),
                'gate_cancel_reason'  => mb_substr("SP di-cancel EXIM, data kedatangan & pemeriksaan dipindah ke {$reasonSp}", 0, 255),
                'gate_cancel_userpk'  => Session::get('userpk'),
                'gate_cancel_created' => now(),
            ]);
        }

        $txt = self::ident($src) . ' ke ' . $reasonSp . (self::ident($dst) && self::ident($dst) !== self::ident($src) ? ' (' . self::ident($dst) . ')' : '');
        return $txt . ($missing > 0 ? " ({$missing} file foto / video tidak ada di server ini)" : '');
    }

    // salin file satu kolom media (nama file / JSON nama file) ke folder tujuan; kembalikan jumlah file gagal
    private static function copyMedia($value, int $fromPk, int $toPk): int
    {
        $files = [];
        $json = is_string($value) ? json_decode($value, true) : null;
        if (!is_array($json) && is_string($value) && $value !== '') {
            $files[] = $value;
        }
        if (is_array($json)) {
            array_walk_recursive($json, function ($f) use (&$files) {
                if (is_string($f) && $f !== '') {
                    $files[] = $f;
                }
            });
        }
        $missing = 0;
        $dir = public_path('upload/gate/' . $toPk);
        foreach (array_unique(array_map('basename', $files)) as $f) {
            $path = public_path('upload/gate/' . $fromPk . '/' . $f);
            if (!is_file($path)) {
                $missing++;
                continue;
            }
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            if (!is_file($dir . '/' . $f) && !@copy($path, $dir . '/' . $f)) {
                $missing++;
            }
        }
        return $missing;
    }
}
