<?php

namespace App\Console\Commands;

use App\Http\Controllers\Security\GateController;
use App\Mail\StuffingCompleteReminder;
use App\Services\StuffingProgress;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class NotifyStuffingComplete extends Command
{
    protected $signature = 'shipplan:notify-stuffing-complete
                            {--dry-run : Tampilkan shipment yang akan dinotifikasi tanpa mengirim email}
                            {--force : Abaikan batas 1x sehari per shipment}';

    protected $description = 'Email harian ke PIC EXIM: (1) no. container / pelat truk / lokasi tiba (MIF) belum diisi padahal ECA H-1, hari H atau sudah lewat; '
        . '(2) shipment stuffing 100% & status Cont Leave yang belum di-Set Complete Shipment';

    // ECA yang sudah lewat tetap diingatkan, dibatasi sekian hari ke belakang (sama dengan jendela daftar Security Gate)
    const DATA_LOOKBACK_DAYS = 30;

    public function handle()
    {
        $onlyUsers = config('shipplan.stuffing_notif.only_users', []);
        $redirectTo = config('shipplan.stuffing_notif.redirect_to');
        $ccList = config('shipplan.stuffing_notif.cc', []);

        $userpks = null;
        if (!empty($onlyUsers)) {
            $userpks = DB::connection('mysql_akses')->table('user')
                ->whereIn('email', $onlyUsers)
                ->pluck('userpk')
                ->all();

            if (empty($userpks)) {
                $this->warn('User di STUFFING_NOTIF_ONLY_USERS tidak ditemukan: ' . implode(', ', $onlyUsers));
                return 0;
            }
        }

        $today = Carbon::today()->toDateString();
        $leaveDue = $this->leaveDue($userpks, $today);
        $dataDue = $this->dataDue($userpks, $today);

        if ($leaveDue->isEmpty() && $dataDue->isEmpty()) {
            $this->info('Tidak ada shipment yang perlu dinotifikasi (data container lengkap & tidak ada Cont Leave yang belum Complete).');
            return 0;
        }

        // alamat tujuan = akses.user.email milik PIC shipment (export.userpk)
        $users = DB::connection('mysql_akses')->table('user')
            ->whereIn('userpk', $leaveDue->pluck('userpk')->merge($dataDue->pluck('userpk'))->unique()->all())
            ->get(['userpk', 'login', 'email'])
            ->keyBy('userpk');

        $leaveByUser = $leaveDue->groupBy('userpk');
        $dataByUser = $dataDue->groupBy('userpk');

        foreach ($leaveByUser->keys()->merge($dataByUser->keys())->unique() as $userpk) {
            $user = $users->get($userpk);
            $email = trim((string) ($user->email ?? ''));

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->warn("Lewati userpk {$userpk}: kolom email kosong / tidak valid ({$email}).");
                continue;
            }

            $shipments = array_values(($leaveByUser->get($userpk) ?? collect())->all());
            $pending = array_values(($dataByUser->get($userpk) ?? collect())->all());

            $to = $redirectTo ?: $email;
            // alamat CC yang sama dengan penerima tidak perlu dikirim dobel
            $cc = array_values(array_filter($ccList, fn($addr) => strcasecmp($addr, $to) !== 0));
            $this->line(sprintf(
                '%s -> %s%s: data belum lengkap [%s] · Cont Leave [%s]',
                $email,
                $to,
                $cc ? ' (cc: ' . implode(', ', $cc) . ')' : '',
                implode(', ', array_column($pending, 'idship')) ?: '-',
                implode(', ', array_column($shipments, 'idship')) ?: '-'
            ));

            if ($this->option('dry-run')) {
                continue;
            }

            try {
                Mail::to($to)
                    ->cc($cc)
                    ->send(new StuffingCompleteReminder($user, $shipments, $redirectTo ? $email : null, $pending));
            } catch (\Throwable $e) {
                report($e);
                $this->error("Gagal kirim ke {$to}: " . $e->getMessage());
                continue;
            }

            foreach ($shipments as $s) {
                Cache::put($this->cacheKey('stuffing', $s['exportpk']), $today, Carbon::tomorrow()->addDay());
            }
            foreach ($pending as $s) {
                Cache::put($this->cacheKey('contdata', $s['exportpk']), $today, Carbon::tomorrow()->addDay());
            }

            Log::info('Notif shipment plan terkirim', [
                'pic'        => $email,
                'to'         => $to,
                'cont_leave' => array_column($shipments, 'idship'),
                'data_cont'  => array_column($pending, 'idship'),
            ]);
        }

        if ($this->option('dry-run')) {
            $this->comment('Dry run -- tidak ada email yang dikirim.');
        }

        return 0;
    }

    /**
     * (2) Cont Leave belum Set Complete Shipment -- SAMA dengan kolom Status di list shipment plan
     * (ShipplanController::resolveStatusLabel): tidak cancel, stuffing 100%, semua container sudah gate out
     * dari pabrik (Security), belum semua container ber-segel (= status Complete).
     */
    private function leaveDue(?array $userpks, string $today)
    {
        // truk / container batal (ContCancel) tidak dihitung
        $candidates = DB::table('export')
            ->leftJoin('cont', fn($j) => \App\Services\ContCancel::joinActive($j->on('cont.exportpk', '=', 'export.exportpk')))
            ->where(function ($q) {
                $q->whereNull('export.stscancel')->orWhere('export.stscancel', '<>', 1);
            })
            ->when($userpks !== null, fn($q) => $q->whereIn('export.userpk', $userpks))
            ->groupBy('export.exportpk')
            ->havingRaw('COUNT(cont.contpk) > 0 AND COUNT(cont.gate_out_at) = COUNT(cont.contpk)')
            ->havingRaw('COUNT(cont.segel) < COUNT(cont.contpk)')
            ->select('export.exportpk', 'export.userpk', 'export.OP', 'export.buyer', 'export.closetime')
            ->selectRaw("GROUP_CONCAT(DISTINCT NULLIF(TRIM(COALESCE(NULLIF(cont.contno, ''), cont.nopol)), '') ORDER BY cont.contno SEPARATOR '||') AS conts")
            ->selectRaw('MAX(cont.gate_out_at) AS leave_at')
            ->get();

        $progress = StuffingProgress::forExports($candidates->pluck('exportpk'));

        return $candidates->filter(function ($row) use ($progress, $today) {
            $p = $progress->get((int) $row->exportpk);
            if (!$p || $p['total'] === 0 || $p['loaded'] < $p['total']) {
                return false;
            }

            return $this->option('force') || Cache::get($this->cacheKey('stuffing', $row->exportpk)) !== $today;
        })->map(function ($row) use ($progress) {
            $p = $progress->get((int) $row->exportpk);

            return [
                'exportpk'  => $row->exportpk,
                'userpk'    => $row->userpk,
                'idship'    => $this->idship($row->exportpk),
                'op'        => $this->opList($row->OP),
                'buyer'     => $row->buyer,
                'conts'     => array_values(array_filter(explode('||', (string) $row->conts))),
                'leave_at'  => $row->leave_at ? Carbon::parse($row->leave_at)->format('d/m/Y H:i') : null,
                'loaded'    => $p['loaded'],
                'total'     => $p['total'],
                'closetime' => $row->closetime ? Carbon::parse($row->closetime)->format('d/m/Y H:i') : null,
                'url'       => route('shipplan.detail_ship', $row->exportpk),
            ];
        })->values();
    }

    /**
     * (1) Data container belum lengkap: ECA (export.contdate) besok / hari ini / sudah lewat (maks. DATA_LOOKBACK_DAYS),
     * shipment tidak cancel, dan
     *   - belum ada baris container sama sekali, atau
     *   - ada container yang belum tiba di gate (actcontdate & gate_arrive_at kosong) dengan no. container kosong,
     *     truk LCL (cont.type = lcl, acuan Security Gate) dengan pelat truk kosong, atau lokasi tiba (cont.mif_tiba) kosong.
     */
    private function dataDue(?array $userpks, string $today)
    {
        $from = Carbon::today()->subDays(self::DATA_LOOKBACK_DAYS);
        // batas mulai ECA (STUFFING_NOTIF_START_DATE): SP dengan ECA sebelum tanggal ini tidak diingatkan
        $start = $this->startDate();
        if ($start && $start->gt($from)) {
            $from = $start;
        }
        $until = Carbon::tomorrow();
        if ($from->gt($until)) {
            return collect();
        }

        $exports = DB::table('export')
            ->where(function ($q) {
                $q->whereNull('export.stscancel')->orWhere('export.stscancel', '<>', 1);
            })
            ->whereBetween('export.contdate', [$from->toDateString(), $until->toDateString()])
            ->when($userpks !== null, fn($q) => $q->whereIn('export.userpk', $userpks))
            ->get(['exportpk', 'userpk', 'OP', 'buyer', 'contdate']);

        if ($exports->isEmpty()) {
            return collect();
        }

        $arriveCol = Schema::hasColumn('cont', GateController::ARRIVE_COLUMN) ? GateController::ARRIVE_COLUMN : null;
        // lokasi tiba (MIF 1 / MIF 2) pilihan EXIM, ikut diingatkan kalau kolomnya sudah ada
        $mifCol = GateController::arriveMifReady() ? GateController::ARRIVE_MIF_COLUMN : null;
        // container batal tidak dihitung: SP yang containernya batal semua -> "Container belum dibuat" (EXIM tambah container baru)
        $conts = \App\Services\ContCancel::active(DB::table('cont'))
            ->whereIn('exportpk', $exports->pluck('exportpk')->all())
            ->orderBy('contpk')
            ->get(array_filter(['contpk', 'exportpk', 'type', 'contno', 'nopol', 'actcontdate', $arriveCol, $mifCol]))
            ->groupBy('exportpk');

        return $exports->map(function ($row) use ($conts, $arriveCol, $mifCol, $today) {
            if (!$this->option('force') && Cache::get($this->cacheKey('contdata', $row->exportpk)) === $today) {
                return null;
            }

            $rows = $conts->get($row->exportpk) ?? collect();
            $missing = [];
            if ($rows->isEmpty()) {
                $missing[] = 'Container belum dibuat';
            }
            foreach ($rows->values() as $i => $c) {
                // sudah tiba di gate: tidak diingatkan lagi
                if (!empty($c->actcontdate) || ($arriveCol && !empty($c->{$arriveCol}))) {
                    continue;
                }
                $type = strtolower(trim((string) $c->type));
                $label = (GateController::TYPE_LABELS[$type] ?? ($c->type ?: 'Tipe belum diisi')) . ' #' . ($i + 1);
                $empty = [];
                if ($type === 'lcl') {
                    if (trim((string) $c->nopol) === '') {
                        $empty[] = 'pelat truk kosong';
                    }
                } elseif (trim((string) $c->contno) === '') {
                    $empty[] = 'no. container kosong';
                }
                if ($mifCol && !GateController::mifPlan($c->{$mifCol})) {
                    $empty[] = 'lokasi tiba (MIF) belum dipilih';
                }
                if ($empty) {
                    $missing[] = $label . ': ' . implode(', ', $empty);
                }
            }
            if (!$missing) {
                return null;
            }

            $eca = Carbon::parse($row->contdate)->startOfDay();
            $days = Carbon::today()->diffInDays($eca, false);

            return [
                'exportpk' => $row->exportpk,
                'userpk'   => $row->userpk,
                'idship'   => $this->idship($row->exportpk),
                'op'       => $this->opList($row->OP),
                'buyer'    => $row->buyer,
                'eca'      => $eca->format('d/m/Y'),
                'eca_days' => $days,
                'eca_when' => $days === 1 ? 'Besok' : ($days === 0 ? 'Hari ini' : 'Lewat ' . abs($days) . ' hari'),
                'missing'  => $missing,
                'url'      => route('shipplan.detail_ship', $row->exportpk),
            ];
        })->filter()->sortBy('eca_days')->values();
    }

    private function startDate(): ?Carbon
    {
        $value = trim((string) config('shipplan.stuffing_notif.start_date'));
        if ($value === '') {
            return null;
        }
        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable $e) {
            $this->warn("STUFFING_NOTIF_START_DATE tidak valid ({$value}), batas tanggal diabaikan.");
            return null;
        }
    }

    private function idship($exportpk): string
    {
        return 'SP' . str_pad($exportpk, 4, '0', STR_PAD_LEFT);
    }

    private function opList($op): string
    {
        return implode(', ', array_unique(array_filter(array_map('trim', explode(',', (string) $op)))));
    }

    // 1x sehari per shipment, terpisah per jenis pengingat (stuffing = Cont Leave, contdata = data container)
    private function cacheKey(string $kind, $exportpk): string
    {
        return $kind === 'stuffing' ? 'shipplan:stuffing-notif:' . $exportpk : 'shipplan:' . $kind . '-notif:' . $exportpk;
    }
}
