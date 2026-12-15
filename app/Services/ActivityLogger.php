<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Session;

/**
 * Activity log EXIM & Security Gate (tabel exim.activity_logs, kolom sama dengan activity log Packing List).
 * Sebagian besar dicatat otomatis oleh middleware LogActivity (semua aksi tulis yang berhasil); helper ini juga bisa
 * dipanggil manual dari controller. Gagal mencatat TIDAK BOLEH menggagalkan aksi utama.
 */
class ActivityLogger
{
    const TABLE = 'activity_logs';
    const TEXT_MAX = 60000;   // kolom old_values / new_values bertipe TEXT (65.535 byte)

    private static $ready = null;

    public static function ready(): bool
    {
        if (self::$ready === null) {
            try {
                self::$ready = (bool) \App\Http\Controllers\Security\GateController::cached('activity-log:table',
                    fn() => \Illuminate\Support\Facades\Schema::hasTable(self::TABLE));
            } catch (\Throwable $e) {
                self::$ready = false;
            }
        }
        return self::$ready;
    }

    /**
     * @param string      $module      'shipplan' | 'container' | 'po' | 'security-gate' | 'invoice' | 'auth' | dst.
     * @param string      $action      'create' | 'update' | 'delete' | 'cancel' | 'login' | 'login_failed' | 'logout' | dst.
     * @param string      $description teks siap-baca
     * @param string|null $subjectType 'export' | 'cont' | 'invs' | 'user' | dst.
     * @param int|null    $subjectId   exportpk / contpk / dst.
     */
    public static function log(
        string $module,
        string $action,
        string $description,
        ?string $subjectType = null,
        $subjectId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        $userId = null,
        ?string $userName = null
    ): void {
        if (!self::ready()) {
            return;
        }
        try {
            DB::table(self::TABLE)->insert([
                'module'       => mb_substr($module, 0, 50),
                'action'       => mb_substr($action, 0, 50),
                'description'  => mb_substr($description, 0, 500),
                'subject_type' => $subjectType !== null ? mb_substr($subjectType, 0, 50) : null,
                'subject_id'   => is_numeric($subjectId) && (int) $subjectId > 0 ? (int) $subjectId : null,
                'old_values'   => self::json($oldValues),
                'new_values'   => self::json($newValues),
                'user_id'      => $userId ?? (Session::get('userpk') ?: null),
                'user_name'    => mb_substr((string) ($userName ?? (Session::get('login') ?: Session::get('username'))), 0, 100) ?: null,
                'ip_address'   => Request::ip(),
                'created_at'   => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('ActivityLogger gagal mencatat: ' . $e->getMessage());
        }
    }

    private static function json(?array $values): ?string
    {
        if (!$values) {
            return null;
        }
        $json = json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        return strlen($json) > self::TEXT_MAX ? mb_strcut($json, 0, self::TEXT_MAX - 20) . '…(dipotong)' : $json;
    }
}
