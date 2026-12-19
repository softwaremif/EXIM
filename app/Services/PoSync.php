<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Sinkron data PO shipment plan (EXIM poexport / export) dengan PO di MD / Packing (andon po), acuan export.popks.
 * Packing mencocokkan PO + OP + POref persis (packing list, buyer, carton), jadi POref EXIM yang "-" / kosong / beda
 * membuat PO tidak ketemu.
 *   - POref: dari PO Packing yang dipilih SP ini (export.popks) dengan PO + OP sama; tidak ada di popks: POref Packing
 *     kalau hanya satu untuk PO + OP itu. Beberapa POref berbeda (ambigu) dibiarkan.
 *   - Buyer SP: gabungan buyer PO di MD (andon po.buyer) semua PO SP ini (diterapkan ShipplanController::refreshExportBuyer,
 *     yang juga mengisi data PO kosong dari SIG).
 * check() hanya membaca (pemberitahuan di modal Edit Shipment Plan), applyPoref() menulis poexport.poref.
 */
class PoSync
{
    const BUYER_MAX = 50;   // panjang kolom export.buyer

    // perubahan POref yang bisa diterapkan: [{poexportpk, po, op, from, to}]
    public static function porefChanges(int $exportpk): array
    {
        $andon = DB::connection('mysql_andon');
        $popks = array_filter(array_map('intval', explode(',', (string) DB::table('export')->where('exportpk', $exportpk)->value('popks'))));
        $out = [];
        foreach (DB::table('poexport')->where('exportpk', $exportpk)->orderBy('poexportpk')->get(['poexportpk', 'POno', 'OP', 'poref']) as $r) {
            $cand = $andon->table('po')->whereRaw('TRIM(POno) = ?', [trim((string) $r->POno)])->whereRaw('TRIM(OP) = ?', [trim((string) $r->OP)])
                ->get(['popk', 'poref']);
            $cur = trim((string) $r->poref);
            $refs = $cand->map(fn($p) => trim((string) $p->poref))->unique()->values();
            if ($refs->isEmpty() || $refs->contains($cur)) {
                continue;
            }
            $mine = $cand->whereIn('popk', $popks)->map(fn($p) => trim((string) $p->poref))->unique()->values();
            $new = $mine->count() === 1 ? $mine->first() : ($refs->count() === 1 ? $refs->first() : null);
            if ($new === null) {
                continue;
            }
            $out[] = ['poexportpk' => (int) $r->poexportpk, 'po' => trim((string) $r->POno), 'op' => trim((string) $r->OP), 'from' => $cur, 'to' => $new];
        }
        return $out;
    }

    // terapkan perubahan POref; kembalikan teks "PO / OP: lama → baru" per baris
    public static function applyPoref(int $exportpk): array
    {
        $done = [];
        foreach (self::porefChanges($exportpk) as $c) {
            DB::table('poexport')->where('poexportpk', $c['poexportpk'])->update(['poref' => $c['to'] !== '' ? $c['to'] : null]);
            $done[] = self::porefText($c);
        }
        return $done;
    }

    public static function porefText(array $c): string
    {
        return $c['po'] . ' / ' . $c['op'] . ': ' . ($c['from'] !== '' ? $c['from'] : 'kosong') . ' → ' . ($c['to'] !== '' ? $c['to'] : 'kosong');
    }

    // buyer SP menurut PO di MD (dengan POref yang sudah / akan disamakan), tanpa menulis; '' = buyer PO belum diisi MD
    public static function buyerFromMd(int $exportpk, array $porefChanges = []): string
    {
        $andon = DB::connection('mysql_andon');
        $next = collect($porefChanges)->keyBy('poexportpk');
        $buyers = [];
        foreach (DB::table('poexport')->where('exportpk', $exportpk)->orderBy('poexportpk')->get(['poexportpk', 'POno', 'OP', 'poref']) as $r) {
            $poref = $next->has($r->poexportpk) ? $next[$r->poexportpk]['to'] : trim((string) $r->poref);
            $found = $andon->table('po')->where('POno', $r->POno)->where('OP', $r->OP)
                ->where(fn($q) => $poref === '' ? $q->whereNull('poref')->orWhere('poref', '') : $q->where('poref', $poref))
                ->pluck('buyer');
            foreach ($found as $b) {
                $b = trim((string) $b);
                if ($b !== '' && $b !== '-' && !in_array($b, $buyers, true) && strlen(implode(',', array_merge($buyers, [$b]))) <= self::BUYER_MAX) {
                    $buyers[] = $b;
                }
            }
        }
        return implode(',', $buyers);
    }

    /**
     * Data PO SP ini yang berbeda dengan MD / Packing (tanpa menulis), untuk pemberitahuan:
     * ['poref' => [{po, op, from, to}], 'buyer' => {from, to} | null, 'count' => jumlah perubahan]
     */
    public static function check(int $exportpk): array
    {
        $poref = self::porefChanges($exportpk);
        $current = trim((string) DB::table('export')->where('exportpk', $exportpk)->value('buyer'));
        $md = self::buyerFromMd($exportpk, $poref);
        $buyer = $md !== '' && $md !== $current ? ['from' => $current, 'to' => $md] : null;
        return [
            'poref' => array_map(fn($c) => array_diff_key($c, ['poexportpk' => 1]), $poref),
            'buyer' => $buyer,
            'count' => count($poref) + ($buyer ? 1 : 0),
        ];
    }
}
