<?php

namespace App\Services;

use App\Http\Controllers\Security\GateController;
use Illuminate\Support\Facades\Schema;

/**
 * Truk / container yang dibatalkan Security setelah terlanjur masuk area MIF (barang belum ready),
 * lihat GateController::cancelTruck. Baris cont tidak dihapus (riwayat): cont.gate_cancel_at terisi.
 * Container batal tidak dihitung di status shipment, tidak bisa di-load / di-stuffing, tidak tampil di daftar Security,
 * dan di modal Container EXIM tampil terkunci dengan watermark. Kolom belum ada -> fitur nonaktif (semua container aktif).
 */
class ContCancel
{
    const COLUMN = 'gate_cancel_at';
    const COLUMNS = ['gate_cancel_at', 'gate_cancel_reason', 'gate_cancel_guard', 'gate_cancel_userpk', 'gate_cancel_created'];

    private static $ready = null;

    public static function ready(): bool
    {
        return self::$ready ?? (self::$ready = (bool) GateController::cached('gate:cancel-columns',
            fn() => !array_diff(self::COLUMNS, Schema::getColumnListing('cont'))));
    }

    // hanya container aktif (bukan batal); $table = nama / alias tabel cont di query
    public static function active($query, string $table = 'cont')
    {
        return self::ready() ? $query->whereNull($table . '.' . self::COLUMN) : $query;
    }

    // syarat join "cont aktif" untuk leftJoin('cont', fn($j) => ...)
    public static function joinActive($join, string $table = 'cont')
    {
        return self::ready() ? $join->whereNull($table . '.' . self::COLUMN) : $join;
    }

    public static function isCancelled($cont): bool
    {
        return self::ready() && !empty($cont->{self::COLUMN} ?? null);
    }
}
