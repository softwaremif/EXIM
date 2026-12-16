<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard aktivitas user EXIM: Export, Import & Security (khusus grup IT), mengikuti dashboard aktivitas Packing List.
 * Sumber: tabel exim.activity_logs (LogActivity / ActivityLogger). activity_logs.user_id = userpk (mysql_akses.user),
 * factory user dari kolom user.pos (1 = MIF 1, 2 = MIF 2, lainnya tanpa factory).
 * Log EXIM hanya mencatat aksi yang berhasil, jadi tidak ada "ditolak / error"; yang perlu perhatian = login gagal & pembatalan.
 */
class ActivityDashboardController extends Controller
{
    /** proses kerja: kunci => [label, tahap, ikon bootstrap-icons]; urutan = urutan alur */
    const PROCESSES = [
        'sp_save'    => ['Buat / edit shipment plan', 'Export', 'bi-file-earmark-plus'],
        'sp_status'  => ['Publish, lock & complete', 'Export', 'bi-flag'],
        'sp_merge'   => ['Gabung PO / SP', 'Export', 'bi-diagram-3'],
        'sp_doc'     => ['Invoice, PEB & buyer', 'Export', 'bi-receipt'],
        'po'         => ['Tambah / hapus PO', 'Export', 'bi-list-ul'],
        'cont_data'  => ['Data container', 'Export', 'bi-box'],
        'cont_load'  => ['Load / unload carton', 'Export', 'bi-box-seam'],
        'cont_swap'  => ['Ganti container', 'Export', 'bi-arrow-repeat'],
        'sp_cancel'  => ['Cancel shipment plan', 'Export', 'bi-x-circle'],
        'imp_plan'   => ['Buat & simpan shipment plan', 'Import', 'bi-file-earmark-plus'],
        'imp_edit'   => ['Edit & ubah status', 'Import', 'bi-pencil-square'],
        'imp_mat'    => ['Material shipment', 'Import', 'bi-list-check'],
        'imp_po'     => ['Notifikasi & sinkron PO', 'Import', 'bi-bell'],
        'imp_dl'     => ['Download Excel', 'Import', 'bi-file-earmark-excel'],
        'imp_cancel' => ['Cancel / hapus draft', 'Import', 'bi-x-circle'],
        'arrive'     => ['Catat jam tiba', 'Security Gate', 'bi-clock'],
        'inspect'    => ['Pemeriksaan (gate in)', 'Security Gate', 'bi-clipboard-check'],
        'media'      => ['Upload foto & video', 'Security Gate', 'bi-camera'],
        'gate_edit'  => ['Edit data container', 'Security Gate', 'bi-pencil-square'],
        'door'       => ['Pintu stuffing', 'Security Gate', 'bi-door-open'],
        'load'       => ['Muat & centang carton', 'Security Gate', 'bi-boxes'],
        'seal'       => ['Seal', 'Security Gate', 'bi-lock'],
        'out'        => ['Gate out', 'Security Gate', 'bi-truck'],
        'move'       => ['Pindah MIF', 'Security Gate', 'bi-arrow-left-right'],
        'gate_cancel' => ['Batal truk / container', 'Security Gate', 'bi-x-octagon'],
    ];

    // 1 baris activity_logs -> kunci proses (NULL = bukan proses kerja: login, upload potongan, tes koneksi, OCR, ...)
    const PROCESS_SQL = "CASE
        WHEN module = 'shipplan' AND action IN ('save', 'create', 'update') THEN 'sp_save'
        WHEN module = 'shipplan' AND action IN ('publish', 'lock', 'complete', 'uncomplete') THEN 'sp_status'
        WHEN module = 'shipplan' AND action IN ('merge', 'trip_save', 'trip_release') THEN 'sp_merge'
        WHEN module = 'shipplan' AND action IN ('set_invoice', 'set_peb', 'sync_buyer') THEN 'sp_doc'
        WHEN module = 'shipplan' AND action IN ('cancel', 'cancel_move') THEN 'sp_cancel'
        WHEN module = 'po' THEN 'po'
        WHEN module = 'container' AND action = 'save' THEN 'cont_data'
        WHEN module = 'container' AND action IN ('load', 'unload', 'unload_all') THEN 'cont_load'
        WHEN module = 'container' AND action = 'replace' THEN 'cont_swap'
        WHEN module = 'container' AND action = 'stuffing_time' THEN 'load'
        WHEN module = 'import' AND action IN ('draft', 'confirm') THEN 'imp_plan'
        WHEN module = 'import' AND action IN ('update', 'status') THEN 'imp_edit'
        WHEN module = 'import' AND action IN ('material_add', 'material_qty', 'material_delete') THEN 'imp_mat'
        WHEN module = 'import' AND action IN ('clear_notice', 'sync_status') THEN 'imp_po'
        WHEN module = 'import' AND action = 'download' THEN 'imp_dl'
        WHEN module = 'import' AND action IN ('cancel', 'delete_draft') THEN 'imp_cancel'
        WHEN module = 'security-gate' AND action = 'arrive' THEN 'arrive'
        WHEN module = 'security-gate' AND action IN ('draft', 'gate_in') THEN 'inspect'
        WHEN module = 'security-gate' AND action = 'upload' THEN 'media'
        WHEN module = 'security-gate' AND action IN ('edit', 'media_delete') THEN 'gate_edit'
        WHEN module = 'security-gate' AND action IN ('door_activate', 'door_cancel', 'door_finish', 'door_rename', 'door_add', 'door_remove') THEN 'door'
        WHEN module = 'security-gate' AND action IN ('stuffing', 'carton_check') THEN 'load'
        WHEN module = 'security-gate' AND action = 'seal' THEN 'seal'
        WHEN module = 'security-gate' AND action IN ('gate_out', 'door_out') THEN 'out'
        WHEN module = 'security-gate' AND action IN ('move', 'move_cancel', 'receive') THEN 'move'
        WHEN module = 'security-gate' AND action = 'cancel_truck' THEN 'gate_cancel'
    END";

    /** perlu perhatian: login gagal & pembatalan / penghapusan */
    const ATTENTION_ACTIONS = ['login_failed', 'cancel', 'cancel_truck', 'door_cancel', 'move_cancel', 'unload_all', 'media_delete', 'delete', 'delete_draft', 'material_delete'];

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(ActivityLogController::allowed(), 403, 'Dashboard aktivitas khusus IT.');
            Carbon::setLocale('id');
            return $next($request);
        });
    }

    public function index()
    {
        return view('menu.activity-log.dashboard', [
            'ready'        => ActivityLogger::ready(),
            'moduleLabels' => ActivityLogController::MODULES,
            'actionLabels' => ActivityLogController::ACTIONS,
            'processes'    => self::PROCESSES,
        ]);
    }

    // semua data dashboard untuk satu periode, satu request
    public function data(Request $request)
    {
        abort_unless(ActivityLogger::ready(), 503, 'Tabel activity_logs belum ada.');
        [$from, $to, $prevFrom, $prevTo, $bucket] = $this->resolveRange($request);
        $mif = $this->mif($request);

        $base = fn() => $this->applyFactory(DB::table(ActivityLogger::TABLE)->whereBetween('created_at', [$from, $to]), $mif);
        $prev = fn() => $this->applyFactory(DB::table(ActivityLogger::TABLE)->whereBetween('created_at', [$prevFrom, $prevTo]), $mif);
        $all = fn() => DB::table(ActivityLogger::TABLE)->whereBetween('created_at', [$from, $to]);

        return response()->json([
            'range'      => ['from' => $from->toDateTimeString(), 'to' => $to->toDateTimeString(), 'bucket' => $bucket],
            'kpi'        => $this->kpis($base, $prev),
            'trend'      => $this->trend($base, $from, $to, $bucket),
            'modules'    => $this->moduleActionMatrix($base),
            'hourly'     => $this->hourly($base),
            'processes'  => $this->processStats($base, $prev),
            'proc_trend' => $this->procTrend($base, $from, $to, $bucket),
            'people'     => $this->peopleTrend($base, $from, $to, $bucket),
            'weekhour'   => $this->weekHour($base),
            'factories'  => $this->factoryStats($all),
            'problems'   => $this->recent($base, self::ATTENTION_ACTIONS, 20),
            'recent'     => $this->recent($base, null, 25),
            'generated_at' => now()->toDateTimeString(),
        ]);
    }

    // aktivitas terbaru saja (refresh ringan)
    public function feed(Request $request)
    {
        abort_unless(ActivityLogger::ready(), 503, 'Tabel activity_logs belum ada.');
        [$from, $to] = $this->resolveRange($request);
        $mif = $this->mif($request);
        $base = fn() => $this->applyFactory(DB::table(ActivityLogger::TABLE)->whereBetween('created_at', [$from, $to]), $mif);
        return response()->json(['recent' => $this->recent($base, null, 25), 'generated_at' => now()->toDateTimeString()]);
    }

    // ====================================================================

    private function mif(Request $request): ?int
    {
        return in_array((int) $request->input('mif'), [1, 2], true) ? (int) $request->input('mif') : null;
    }

    // userpk -> [name (login), pos (1/2/null), group (gusernm)]
    private function userDirectory(): array
    {
        return \App\Http\Controllers\Security\GateController::cached('activity-dashboard:users', function () {
            try {
                return DB::connection('mysql_akses')->table('user')->leftJoin('guser', 'guser.guserpk', '=', 'user.guserpk')
                    ->get(['user.userpk', 'user.login', 'user.pos', 'guser.gusernm'])
                    ->mapWithKeys(fn($u) => [(int) $u->userpk => [
                        'name'  => $u->login,
                        'pos'   => in_array((int) $u->pos, [1, 2], true) ? (int) $u->pos : null,
                        'group' => $u->gusernm,
                    ]])->all();
            } catch (\Throwable $e) {
                return [];
            }
        });
    }

    // filter factory: user dengan pos tsb
    private function applyFactory($query, ?int $mif)
    {
        if (!$mif) {
            return $query;
        }
        $ids = array_keys(array_filter($this->userDirectory(), fn($u) => $u['pos'] === $mif));
        return $query->whereIn('user_id', $ids ?: [0]);
    }

    // periode aktif + pembanding (panjang sama, tepat sebelumnya); ?from=&to= (Y-m-d) atau ?range=today|7d|30d
    private function resolveRange(Request $request): array
    {
        $now = Carbon::now();
        $f = $request->input('from');
        $t = $request->input('to');
        $isDate = fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v);
        if ($isDate($f) && $isDate($t)) {
            $from = Carbon::parse(min($f, $t))->startOfDay();
            $to = Carbon::parse(max($f, $t))->endOfDay();
            if ($to->greaterThan($now)) {
                $to = $now->copy();
            }
            if ($from->greaterThan($to)) {
                $from = $to->copy()->startOfDay();
            }
            if ($from->lessThan($to->copy()->subYear())) {
                $from = $to->copy()->subYear()->startOfDay();
            }
            if ($from->isSameDay($to)) {
                return [$from, $to, $from->copy()->subDay(), $to->copy()->subDay(), 'hour'];
            }
            $length = $from->diffInSeconds($to);
            return [$from, $to, $from->copy()->subSeconds($length + 1), $from->copy()->subSecond(), 'day'];
        }
        switch ($request->input('range', '7d')) {
            case 'today':
                $from = $now->copy()->startOfDay();
                return [$from, $now, $from->copy()->subDay(), $now->copy()->subDay(), 'hour'];
            case '30d':
                $from = $now->copy()->subDays(29)->startOfDay();
                break;
            default:
                $from = $now->copy()->subDays(6)->startOfDay();
        }
        $length = $from->diffInSeconds($now);
        return [$from, $now, $from->copy()->subSeconds($length + 1), $from->copy()->subSecond(), 'day'];
    }

    private function kpis(callable $base, callable $prev): array
    {
        $agg = fn(callable $q) => $q()->selectRaw("
            COUNT(*) AS total,
            COUNT(DISTINCT CASE WHEN user_id IS NOT NULL AND action <> 'login_failed' THEN user_id END) AS users,
            SUM(module = 'auth' AND action = 'login') AS logins,
            SUM(action = 'login_failed') AS login_failed,
            SUM((" . self::PROCESS_SQL . ") IN ('arrive','inspect','media','gate_edit','door','load','seal','out','move','gate_cancel')) AS security,
            SUM((" . self::PROCESS_SQL . ") IN ('sp_save','sp_status','sp_merge','sp_doc','sp_cancel','po','cont_data','cont_load','cont_swap')) AS export,
            SUM(module = 'import') AS import
        ")->first();
        $cur = $agg($base);
        $old = $agg($prev);
        $out = [];
        foreach (['total', 'users', 'logins', 'login_failed', 'export', 'import', 'security'] as $k) {
            $out[$k] = ['value' => (int) ($cur->$k ?? 0), 'prev' => (int) ($old->$k ?? 0)];
        }
        return $out;
    }

    private function bucketLabels(Carbon $from, Carbon $to, string $bucket): array
    {
        $labels = [];
        $cursor = $bucket === 'hour' ? $from->copy()->startOfHour() : $from->copy()->startOfDay();
        while ($cursor <= $to) {
            $labels[] = $bucket === 'hour' ? $cursor->format('Y-m-d H:00') : $cursor->format('Y-m-d');
            $bucket === 'hour' ? $cursor->addHour() : $cursor->addDay();
        }
        return $labels;
    }

    // jumlah aktivitas per jam / hari, per modul
    private function trend(callable $base, Carbon $from, Carbon $to, string $bucket): array
    {
        $fmt = $bucket === 'hour' ? '%Y-%m-%d %H:00' : '%Y-%m-%d';
        $rows = $base()->selectRaw("DATE_FORMAT(created_at, '{$fmt}') AS b, module, COUNT(*) AS n")->groupBy('b', 'module')->get();
        $labels = $this->bucketLabels($from, $to, $bucket);
        $series = [];
        foreach ($rows as $r) {
            $series[$r->module][$r->b] = (int) $r->n;
        }
        $out = [];
        foreach ($series as $module => $by) {
            $out[$module] = array_map(fn($l) => $by[$l] ?? 0, $labels);
        }
        return ['labels' => $labels, 'series' => $out];
    }

    // MIF 1 vs MIF 2 (+ user tanpa factory), tidak ikut filter factory
    private function factoryStats(callable $all): array
    {
        $dir = $this->userDirectory();
        $rows = $all()->whereNotNull('user_id')
            ->selectRaw("user_id, module, COUNT(*) AS n, SUM(action <> 'login_failed') AS n_ok, SUM(action = 'login_failed') AS login_failed,
                SUM(module = 'security-gate' AND action IN ('gate_out', 'door_out')) AS gate_out, SUM(module = 'auth' AND action = 'login') AS logins")
            ->groupBy('user_id', 'module')->get();

        $out = [];
        foreach ([1, 2, 0] as $pos) {
            $out[$pos] = ['mif' => $pos, 'total' => 0, 'users' => [], 'logins' => 0, 'login_failed' => 0, 'gate_out' => 0, 'modules' => []];
        }
        foreach ($rows as $r) {
            $pos = $dir[(int) $r->user_id]['pos'] ?? 0;
            $f = &$out[$pos];
            $f['total'] += (int) $r->n_ok;
            $f['login_failed'] += (int) $r->login_failed;
            $f['gate_out'] += (int) $r->gate_out;
            $f['logins'] += (int) $r->logins;
            if ((int) $r->n_ok > 0) {
                $f['users'][(int) $r->user_id] = true;
                $f['modules'][$r->module] = ($f['modules'][$r->module] ?? 0) + (int) $r->n_ok;
            }
            unset($f);
        }
        return array_values(array_map(function ($f) {
            $f['users'] = count($f['users']);
            arsort($f['modules']);
            return $f;
        }, array_filter($out, fn($f) => $f['mif'] !== 0 || $f['total'] + $f['login_failed'] > 0)));
    }

    // per proses: total, per MIF, pembanding, ranking user; + peta kerja per user
    private function processStats(callable $base, callable $prev): array
    {
        $dir = $this->userDirectory();
        $rows = $base()->whereNotNull('user_id')
            ->selectRaw('user_id, ' . self::PROCESS_SQL . ' AS proc, COUNT(*) AS n, MAX(created_at) AS last_at')
            ->groupBy('user_id', 'proc')->havingRaw('proc IS NOT NULL')->get();
        // proses tanpa user (mis. mulai / selesai stuffing dari Packing lewat API)
        $system = $base()->whereNull('user_id')->selectRaw(self::PROCESS_SQL . ' AS proc, COUNT(*) AS n')
            ->groupBy('proc')->havingRaw('proc IS NOT NULL')->pluck('n', 'proc');
        $prevTotals = $prev()->selectRaw(self::PROCESS_SQL . ' AS proc, COUNT(*) AS n')->groupBy('proc')->havingRaw('proc IS NOT NULL')->pluck('n', 'proc');

        $proc = [];
        foreach (self::PROCESSES as $key => [$label, $stage, $icon]) {
            $proc[$key] = ['key' => $key, 'label' => $label, 'stage' => $stage, 'icon' => $icon, 'total' => (int) ($system[$key] ?? 0),
                'system' => (int) ($system[$key] ?? 0), 'prev' => (int) ($prevTotals[$key] ?? 0), 'by_mif' => [1 => 0, 2 => 0, 0 => (int) ($system[$key] ?? 0)], 'users' => []];
        }
        $people = [];
        foreach ($rows as $r) {
            if (!isset($proc[$r->proc])) {
                continue;
            }
            $id = (int) $r->user_id;
            $u = $dir[$id] ?? null;
            $mif = $u['pos'] ?? 0;
            $name = $u['name'] ?? ('userpk ' . $id);
            $p = &$proc[$r->proc];
            $p['total'] += (int) $r->n;
            $p['by_mif'][$mif] += (int) $r->n;
            $pu = &$p['users'][$id];
            $pu = $pu ?? ['user' => $id, 'name' => $name, 'group' => $u['group'] ?? null, 'mif' => $mif ?: null, 'n' => 0, 'last_at' => null];
            $pu['n'] += (int) $r->n;
            $pu['last_at'] = max($pu['last_at'], $r->last_at);
            $person = &$people[$id];
            $person = $person ?? ['user' => $id, 'name' => $name, 'group' => $u['group'] ?? null, 'mif' => $mif ?: null, 'total' => 0, 'counts' => [], 'last_at' => null];
            $person['total'] += (int) $r->n;
            $person['counts'][$r->proc] = ($person['counts'][$r->proc] ?? 0) + (int) $r->n;
            $person['last_at'] = max($person['last_at'], $r->last_at);
            unset($p, $pu, $person);
        }
        foreach ($proc as &$p) {
            $p['users'] = collect($p['users'])->sortByDesc('n')->values()->all();
        }
        unset($p);

        return [
            'list'  => array_values($proc),
            'users' => collect($people)->sortByDesc('total')->values()->all(),
        ];
    }

    private function procTrend(callable $base, Carbon $from, Carbon $to, string $bucket): array
    {
        $fmt = $bucket === 'hour' ? '%Y-%m-%d %H:00' : '%Y-%m-%d';
        $rows = $base()->selectRaw("DATE_FORMAT(created_at, '{$fmt}') AS b, " . self::PROCESS_SQL . ' AS proc, COUNT(*) AS n')
            ->groupBy('b', 'proc')->havingRaw('proc IS NOT NULL')->get();
        $labels = $this->bucketLabels($from, $to, $bucket);
        $by = [];
        foreach ($rows as $r) {
            $by[$r->proc][$r->b] = (int) $r->n;
        }
        $series = [];
        foreach (array_keys(self::PROCESSES) as $k) {
            if (!empty($by[$k])) {
                $series[$k] = array_map(fn($l) => $by[$k][$l] ?? 0, $labels);
            }
        }
        return ['labels' => $labels, 'series' => $series];
    }

    // user aktif, login berhasil & gagal per jam / hari
    private function peopleTrend(callable $base, Carbon $from, Carbon $to, string $bucket): array
    {
        $fmt = $bucket === 'hour' ? '%Y-%m-%d %H:00' : '%Y-%m-%d';
        $rows = $base()->selectRaw("DATE_FORMAT(created_at, '{$fmt}') AS b,
                COUNT(DISTINCT CASE WHEN action <> 'login_failed' AND user_id IS NOT NULL THEN user_id END) AS users,
                SUM(module = 'auth' AND action = 'login') AS logins, SUM(action = 'login_failed') AS failed")
            ->groupBy('b')->get()->keyBy('b');
        $labels = $this->bucketLabels($from, $to, $bucket);
        $pick = fn($k) => array_map(fn($l) => (int) ($rows[$l]->$k ?? 0), $labels);
        return ['labels' => $labels, 'users' => $pick('users'), 'logins' => $pick('logins'), 'failed' => $pick('failed')];
    }

    // hari (Senin..Minggu) x jam (0..23)
    private function weekHour(callable $base): array
    {
        $m = array_fill(0, 7, array_fill(0, 24, 0));
        foreach ($base()->selectRaw('WEEKDAY(created_at) AS d, HOUR(created_at) AS h, COUNT(*) AS n')->groupBy('d', 'h')->get() as $r) {
            $m[(int) $r->d][(int) $r->h] = (int) $r->n;
        }
        return $m;
    }

    private function moduleActionMatrix(callable $base): array
    {
        return $base()->selectRaw('module, action, COUNT(*) AS n')->groupBy('module', 'action')->get()
            ->map(fn($r) => ['module' => $r->module, 'action' => $r->action, 'n' => (int) $r->n])->all();
    }

    private function hourly(callable $base): array
    {
        $by = $base()->selectRaw('HOUR(created_at) AS h, COUNT(*) AS n')->groupBy('h')->pluck('n', 'h')->all();
        return array_map(fn($h) => (int) ($by[$h] ?? 0), range(0, 23));
    }

    private function recent(callable $base, ?array $actions, int $limit): array
    {
        $dir = $this->userDirectory();
        return $base()->when($actions, fn($q) => $q->whereIn('action', $actions))
            ->orderByDesc('id')->limit($limit)
            ->get(['id', 'module', 'action', 'description', 'user_id', 'user_name', 'ip_address', 'created_at'])
            ->map(function ($r) use ($dir) {
                $u = $r->user_id ? ($dir[(int) $r->user_id] ?? null) : null;
                return [
                    'id'          => (int) $r->id,
                    'module'      => $r->module,
                    'action'      => $r->action,
                    'description' => $r->description,
                    'user'        => $r->user_name ?: ($r->user_id ? 'userpk ' . $r->user_id : 'Sistem / API'),
                    'name'        => $u['name'] ?? null,
                    'group'       => $u['group'] ?? null,
                    'mif'         => $u['pos'] ?? null,
                    'ip'          => $r->ip_address,
                    'at'          => (string) $r->created_at,
                ];
            })->all();
    }
}
