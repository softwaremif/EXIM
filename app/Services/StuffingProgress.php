<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

// ============================================================
// PROGRES STUFFING per shipment -- dipakai kolom "Stuffing" di list
// shipment plan & notifikasi email stuffing 100%
// - total  = carton yang dialokasikan EXIM ke container shipment ini
//            (pack.exportpk = shipment ini & pack.contpk terisi)
// - loaded = dari carton tsb, yang sudah di-scan masuk container di
//            FG Stuffing (pack.status 6 = Stuffing, 7 = Shipment)
// - locked = dari carton tsb, yang sudah terkunci shipment (pack.status 7,
//            mis. lewat menu Set Complete Shipment)
// 1 carton fisik dihitung 1x, grouping SAMA dengan API Packing:
// Bundle via bundlepk, Mix via mixno, selain itu
// carton + POno + OP + poref + part (1 PO bisa punya beberapa popk)
// ============================================================
class StuffingProgress
{
    /**
     * Tabel pack dengan index `export` (exportpk, exportdtpk, contpk) dipaksa untuk query per shipment:
     * pada kondisi `exportpk IN (...) AND contpk ...` MySQL 5.7 (andon produksi) memilih scan seluruh tabel
     * (+3 juta baris, 3-4 detik), dengan index ini < 1 detik.
     */
    private static function packByExport()
    {
        return DB::connection('mysql_andon')->table(DB::raw('pack FORCE INDEX (`export`)'));
    }

    /**
     * @param iterable $exportpks
     * @return \Illuminate\Support\Collection exportpk => ['loaded' => int, 'total' => int, 'locked' => int]
     */
    public static function forExports($exportpks)
    {
        $exportpks = collect($exportpks)->map(fn($v) => (int) $v)->filter()->unique()->values();
        if ($exportpks->isEmpty()) {
            return collect();
        }

        $packsByExport = self::packByExport()
            ->leftJoin('po', 'po.popk', '=', 'pack.popk')
            ->whereIn('pack.exportpk', $exportpks->all())
            ->whereNotNull('pack.contpk')
            ->selectRaw("DISTINCT pack.exportpk, (pack.status IN (6, 7)) AS stuffed, (pack.status = 7) AS locked,
                COALESCE(
                    CONCAT('B', NULLIF(pack.bundlepk, 0)),
                    CONCAT('M', NULLIF(pack.mixno, '')),
                    CONCAT('S', IFNULL(pack.carton, ''), '|', IFNULL(pack.POno, ''), '|', IFNULL(pack.OP, ''), '|',
                        IFNULL(po.poref, ''), '|', IFNULL(NULLIF(pack.part, 0), ''))
                ) AS ctn_key")
            ->get()
            ->groupBy('exportpk');

        return $exportpks->mapWithKeys(function ($exportpk) use ($packsByExport) {
            $packs = $packsByExport->get($exportpk, collect());

            return [$exportpk => [
                'loaded' => $packs->where('stuffed', 1)->pluck('ctn_key')->unique()->count(),
                'total'  => $packs->pluck('ctn_key')->unique()->count(),
                // carton fisik dihitung terkunci kalau semua barisnya status 7
                'locked' => $packs->pluck('ctn_key')->unique()->count()
                    - $packs->where('locked', 0)->pluck('ctn_key')->unique()->count(),
            ]];
        });
    }

    /**
     * Perbandingan carton plan finishing vs di-load EXIM per shipment & per PO (kolom CARTON di list shipment plan).
     *  - plan    = carton packing list PO di shipment ini (poexport POno + OP) yang belum di-load ke shipment lain,
     *              ditambah yang sudah di-load ke shipment ini (pack.contpk kosong, atau pack.exportpk = shipment ini)
     *  - loaded  = carton yang sudah di-load EXIM ke container shipment ini (pack.exportpk = shipment, contpk terisi)
     *  - stuffed = dari yang di-load, sudah di-scan masuk container (status 6 / 7)
     *  - remaining = plan yang belum di-load; outside = di-load tapi bukan carton PO shipment ini (di luar plan)
 *  - pcs     = qty pcs yang di-load ke container shipment ini (SUM pack.pcsp, sama dengan totqty Packing List);
 *              per PO dari baris carton PO tsb (carton Mix: hanya isi PO itu)
     * 1 carton fisik dihitung 1x (kunci sama dengan forExports); di rincian per PO carton Mix lintas PO ikut
     * terhitung di tiap PO-nya.
     *
     * @return \Illuminate\Support\Collection exportpk => ['plan', 'loaded', 'stuffed', 'remaining', 'outside', 'pcs', 'pos' => [poexportpk => [plan, loaded, stuffed, pcs]]]
     */
    public static function planForExports($exportpks)
    {
        $exportpks = collect($exportpks)->map(fn($v) => (int) $v)->filter()->unique()->values();
        if ($exportpks->isEmpty()) {
            return collect();
        }
        $key = fn($po, $op) => mb_strtolower(trim((string) $po)) . '|' . mb_strtolower(trim((string) $op));
        $pos = DB::table('poexport')->whereIn('exportpk', $exportpks->all())->get(['poexportpk', 'exportpk', 'POno', 'OP']);
        $empty = ['plan' => 0, 'loaded' => 0, 'stuffed' => 0, 'remaining' => 0, 'outside' => 0, 'pcs' => 0, 'pos' => []];

        $packs = DB::connection('mysql_andon')
            ->table('pack')
            ->leftJoin('po', 'po.popk', '=', 'pack.popk')
            ->whereIn('pack.POno', $pos->pluck('POno')->filter()->unique()->values()->all() ?: [''])
            ->whereIn('pack.OP', $pos->pluck('OP')->filter()->unique()->values()->all() ?: [''])
            // belum di-load: hanya carton yang terhubung ke PO Packing (popk), sama dengan plan di Packing;
            // baris pack tanpa popk (salinan lama / yatim, nomor carton kembar) tidak dihitung sebagai plan
            ->where(fn($q) => $q->where(fn($w) => $w->where(fn($c) => $c->whereNull('pack.contpk')->orWhere('pack.contpk', 0))->whereNotNull('pack.popk'))
                ->orWhereIn('pack.exportpk', $exportpks->all()))
            ->selectRaw("DISTINCT pack.POno, pack.OP, pack.exportpk, (pack.contpk IS NOT NULL AND pack.contpk <> 0) AS in_cont,
                (pack.status IN (6, 7)) AS stuffed,
                COALESCE(
                    CONCAT('B', NULLIF(pack.bundlepk, 0)),
                    CONCAT('M', NULLIF(pack.mixno, '')),
                    CONCAT('S', IFNULL(pack.carton, ''), '|', IFNULL(pack.POno, ''), '|', IFNULL(pack.OP, ''), '|',
                        IFNULL(po.poref, ''), '|', IFNULL(NULLIF(pack.part, 0), ''))
                ) AS ctn_key")
            ->get()
            ->groupBy(fn($r) => $key($r->POno, $r->OP));

        // semua carton yang sudah di-load ke container shipment ini (termasuk dari PO di luar shipment = di luar plan)
        $loadedByExport = self::packByExport()
            ->leftJoin('po', 'po.popk', '=', 'pack.popk')
            ->whereIn('pack.exportpk', $exportpks->all())
            ->whereNotNull('pack.contpk')->where('pack.contpk', '<>', 0)
            ->selectRaw("DISTINCT pack.exportpk, (pack.status IN (6, 7)) AS stuffed,
                COALESCE(
                    CONCAT('B', NULLIF(pack.bundlepk, 0)),
                    CONCAT('M', NULLIF(pack.mixno, '')),
                    CONCAT('S', IFNULL(pack.carton, ''), '|', IFNULL(pack.POno, ''), '|', IFNULL(pack.OP, ''), '|',
                        IFNULL(po.poref, ''), '|', IFNULL(NULLIF(pack.part, 0), ''))
                ) AS ctn_key")
            ->get()
            ->groupBy('exportpk');

        // qty pcs di-load per shipment + PO (bukan DISTINCT: setiap baris pack = isi carton per PO / warna)
        $pcsRows = self::packByExport()
            ->whereIn('pack.exportpk', $exportpks->all())
            ->whereNotNull('pack.contpk')->where('pack.contpk', '<>', 0)
            ->groupBy('pack.exportpk', 'pack.POno', 'pack.OP')
            ->selectRaw('pack.exportpk, pack.POno, pack.OP, SUM(pack.pcsp) AS pcs')
            ->get()
            ->groupBy('exportpk');
        $posByExport = $pos->groupBy('exportpk');

        return $exportpks->mapWithKeys(function ($exportpk) use ($posByExport, $packs, $key, $empty, $loadedByExport, $pcsRows) {
            $pcsMine = $pcsRows->get($exportpk, collect());
            // pcs per PO (POno + OP) dihitung sekali, bukan difilter ulang untuk tiap PO
            $pcsByPo = $pcsMine->groupBy(fn($r) => $key($r->POno, $r->OP))->map(fn($g) => (int) $g->sum('pcs'));
            $mine = $posByExport->get($exportpk, collect());
            $loadedRows = $loadedByExport->get($exportpk, collect());
            $loadedKeys = $loadedRows->pluck('ctn_key')->unique();
            $all = collect();
            $perPo = [];
            foreach ($mine as $p) {
                // milik shipment ini: belum di-load ke container mana pun, atau di-load ke shipment ini
                $rows = $packs->get($key($p->POno, $p->OP), collect())
                    ->filter(fn($r) => !$r->in_cont || (int) $r->exportpk === (int) $exportpk);
                $loaded = $rows->filter(fn($r) => $r->in_cont);
                $perPo[$p->poexportpk] = [
                    'plan'    => $rows->pluck('ctn_key')->unique()->count(),
                    'loaded'  => $loaded->pluck('ctn_key')->unique()->count(),
                    'stuffed' => $loaded->where('stuffed', 1)->pluck('ctn_key')->unique()->count(),
                    'pcs'     => $pcsByPo->get($key($p->POno, $p->OP), 0),
                ];
                $all = $all->merge($rows);
            }
            $planKeys = $all->pluck('ctn_key')->unique();
            return [$exportpk => [
                'plan'      => $planKeys->count(),
                'loaded'    => $loadedKeys->count(),
                'stuffed'   => $loadedRows->where('stuffed', 1)->pluck('ctn_key')->unique()->count(),
                'remaining' => $planKeys->diff($loadedKeys)->count(),   // plan yang belum di-load
                'outside'   => $loadedKeys->diff($planKeys)->count(),   // di-load tapi bukan dari PO shipment ini
                'pcs'       => (int) $pcsMine->sum('pcs'),
                'pos'       => $perPo,
            ]];
        });
    }
}
