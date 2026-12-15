<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Menu Activity Log (tabel exim.activity_logs, diisi middleware LogActivity / ActivityLogger): proses Export & Security Gate.
 * Khusus grup IT (guserpk GUSER_IT): lihat daftar, filter, detail perubahan, dan unduh CSV.
 * Log hanya dibaca, tidak bisa diubah / dihapus dari menu ini.
 */
class ActivityLogController extends Controller
{
    const GUSER_IT = \App\Http\Controllers\Security\GateController::GUSER_IT;
    const PER_PAGE = 50;
    const EXPORT_MAX = 20000;   // batas baris unduh CSV
    const RANGE_MAX_DAYS = 366;

    /** label modul & aksi untuk tampilan (yang tidak terdaftar tampil apa adanya) */
    const MODULES = [
        'shipplan' => 'Shipment plan', 'po' => 'PO', 'container' => 'Container',
        'security-gate' => 'Security Gate', 'auth' => 'Login / logout',
    ];
    const ACTIONS = [
        'create' => 'Buat', 'update' => 'Ubah', 'save' => 'Simpan', 'delete' => 'Hapus', 'cancel' => 'Batal',
        'login' => 'Login', 'login_failed' => 'Login gagal', 'logout' => 'Logout', 'edit' => 'Edit',
        'publish' => 'Publish', 'lock' => 'Lock', 'complete' => 'Complete', 'uncomplete' => 'Uncomplete', 'merge' => 'Gabung PO',
        'trip_save' => 'Gabung SP', 'trip_release' => 'Lepas SP', 'add' => 'Tambah', 'load' => 'Load', 'unload' => 'Unload',
        'unload_all' => 'Unload semua', 'replace' => 'Ganti container', 'arrive' => 'Jam tiba', 'draft' => 'Draft',
        'gate_in' => 'Gate in', 'gate_out' => 'Gate out', 'stuffing' => 'Muat', 'seal' => 'Seal', 'media_delete' => 'Hapus media',
        'cancel_truck' => 'Batal truk', 'carton_check' => 'Centang carton', 'door_activate' => 'Aktifkan pintu',
        'door_cancel' => 'Kosongkan pintu', 'door_finish' => 'Selesai muat', 'move' => 'Pindah MIF', 'move_cancel' => 'Batal pindah',
        'receive' => 'Terima pindahan', 'door_out' => 'Keluar (pintu)', 'door_rename' => 'Ganti nama pintu',
        'stuffing_time' => 'Mulai / selesai stuffing', 'upload_chunk' => 'Upload potongan', 'net_test' => 'Tes koneksi',
        'net_test_result' => 'Hasil tes koneksi', 'ocr_sim' => 'OCR SIM',
    ];

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(self::allowed(), 403, 'Menu Activity Log khusus IT.');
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
        return view('menu.activity-log.index', [
            'ready'   => $ready,
            'modules' => $ready ? $this->distinct('module') : [],
            'users'   => $ready ? $this->distinct('user_name') : [],
            'actions' => $ready ? $this->distinct('action') : [],
            'labels'  => ['modules' => self::MODULES, 'actions' => self::ACTIONS],
        ]);
    }

    // daftar (JSON), terbaru dulu, per halaman PER_PAGE
    public function data(Request $request)
    {
        abort_unless(ActivityLogger::ready(), 503, 'Tabel activity_logs belum ada.');
        $q = $this->filtered($request);
        $total = (clone $q)->count();
        $page = max(1, (int) $request->query('page', 1));
        $rows = $q->orderByDesc('id')->forPage($page, self::PER_PAGE)
            ->get(['id', 'module', 'action', 'description', 'subject_type', 'subject_id', 'user_id', 'user_name', 'ip_address', 'created_at']);

        return response()->json([
            'rows'  => $rows->map(fn($r) => $this->row($r)),
            'total' => $total,
            'page'  => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
            // ringkasan per modul untuk filter aktif (chip di atas tabel)
            'summary' => (clone $this->filtered($request, false))->select('module', DB::raw('COUNT(*) AS n'))
                ->groupBy('module')->orderByDesc('n')->pluck('n', 'module'),
        ]);
    }

    // detail satu log: perubahan per tabel & baris, input, pesan
    public function show($id)
    {
        abort_unless(ActivityLogger::ready(), 503, 'Tabel activity_logs belum ada.');
        $r = DB::table(ActivityLogger::TABLE)->where('id', (int) $id)->first();
        abort_unless($r, 404, 'Log tidak ditemukan.');

        $old = json_decode((string) $r->old_values, true);
        $new = json_decode((string) $r->new_values, true);
        $old = is_array($old) ? $old : [];
        $new = is_array($new) ? $new : [];

        // perubahan baris export / cont: [tabel, pk, status, [kolom, lama, baru]...]
        $changes = [];
        foreach (['export', 'cont'] as $t) {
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
        // log manual (ActivityLogger::log dengan nilai bebas): tampilkan apa adanya
        $otherOld = array_diff_key($old, array_flip(['export', 'cont']));
        $otherNew = array_diff_key($new, array_flip(['export', 'cont', 'input', 'pesan']));

        return response()->json($this->row($r) + [
            'changes'   => $changes,
            'input'     => $new['input'] ?? null,
            'message'   => $new['pesan'] ?? null,
            'other_old' => $otherOld ?: null,
            'other_new' => $otherNew ?: null,
        ]);
    }

    // unduh CSV sesuai filter (maks EXPORT_MAX baris)
    public function export(Request $request)
    {
        abort_unless(ActivityLogger::ready(), 503, 'Tabel activity_logs belum ada.');
        $q = $this->filtered($request)->orderByDesc('id')->limit(self::EXPORT_MAX);
        $name = 'activity-log-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($q) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM supaya Excel membaca UTF-8
            fputcsv($out, ['Waktu', 'Modul', 'Aksi', 'Deskripsi', 'Subjek', 'ID subjek', 'User ID', 'User', 'IP', 'Nilai lama', 'Nilai baru']);
            foreach ($q->cursor() as $r) {
                fputcsv($out, [
                    $r->created_at, $r->module, $r->action, $r->description, $r->subject_type, $r->subject_id,
                    $r->user_id, $r->user_name, $r->ip_address, $r->old_values, $r->new_values,
                ]);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ====================================================================

    private function filtered(Request $request, bool $withModule = true)
    {
        [$from, $to] = $this->range($request);
        $q = DB::table(ActivityLogger::TABLE)->whereBetween('created_at', [$from, $to]);

        if ($withModule && $request->filled('module')) {
            $q->where('module', (string) $request->query('module'));
        }
        if ($request->filled('action')) {
            $q->where('action', (string) $request->query('action'));
        }
        if ($request->filled('user')) {
            $q->where('user_name', (string) $request->query('user'));
        }
        // cari: SP0123 / angka (exportpk / contpk) / teks deskripsi / IP
        $term = trim((string) $request->query('q', ''));
        if ($term !== '') {
            $q->where(function ($w) use ($term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $w->where('description', 'like', $like)->orWhere('ip_address', 'like', $like);
                if (preg_match('/^sp\s*0*(\d+)$/i', $term, $m)) {
                    $w->orWhere(fn($x) => $x->where('subject_type', 'export')->where('subject_id', (int) $m[1]));
                } elseif (ctype_digit($term)) {
                    $w->orWhere('subject_id', (int) $term)->orWhere('user_id', (int) $term);
                }
            });
        }
        return $q;
    }

    // rentang tanggal (default 7 hari terakhir), maks RANGE_MAX_DAYS
    private function range(Request $request): array
    {
        $parse = function ($v, $fallback) {
            try {
                return $v ? Carbon::parse($v) : $fallback;
            } catch (\Throwable $e) {
                return $fallback;
            }
        };
        $to = $parse($request->query('to'), Carbon::today())->endOfDay();
        $from = $parse($request->query('from'), $to->copy()->subDays(6))->startOfDay();
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        if ($from->diffInDays($to) > self::RANGE_MAX_DAYS) {
            $from = $to->copy()->subDays(self::RANGE_MAX_DAYS)->startOfDay();
        }
        return [$from, $to];
    }

    private function distinct(string $col): array
    {
        return DB::table(ActivityLogger::TABLE)->whereNotNull($col)->where($col, '<>', '')
            ->distinct()->orderBy($col)->limit(500)->pluck($col)->all();
    }

    private function row($r): array
    {
        $subject = null;
        if ($r->subject_type === 'export' && $r->subject_id) {
            $subject = 'SP' . str_pad($r->subject_id, 4, '0', STR_PAD_LEFT);
        } elseif ($r->subject_type && $r->subject_id) {
            $subject = $r->subject_type . ' #' . $r->subject_id;
        }
        return [
            'id'           => (int) $r->id,
            'at'           => Carbon::parse($r->created_at)->format('Y-m-d H:i:s'),
            'module'       => $r->module,
            'module_label' => self::MODULES[$r->module] ?? $r->module,
            'action'       => $r->action,
            'action_label' => self::ACTIONS[$r->action] ?? str_replace('_', ' ', $r->action),
            'description'  => $r->description,
            'subject'      => $subject,
            'user'         => $r->user_name ?: ($r->user_id ? 'user #' . $r->user_id : 'Sistem / API'),
            'user_id'      => $r->user_id,
            'ip'           => $r->ip_address,
        ];
    }
}
