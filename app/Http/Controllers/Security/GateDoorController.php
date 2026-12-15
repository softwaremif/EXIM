<?php

namespace App\Http\Controllers\Security;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Lokasi stuffing di tablet Security Gate (table cont_stuffing, lihat GateController::STUFFING_TABLE):
 *  - aktifkan  container masuk ke pintu di pos MIF security (juga "terima" container pindahan)
 *  - pindah    container pindah ke MIF lain dengan alasan & foto dokumentasi (dari pintu, atau dari area tanpa pintu);
 *              selama dalam perjalanan semua proses lain dikunci
 *  - terima    security MIF tujuan menerima kedatangan pindahan (status "diterima", belum di pintu); baru setelah itu
 *              pintu MIF tujuan bisa diaktifkan. MIF tujuan juga bisa mengembalikan ke MIF asal (= pindah balik)
 *  - batal     salah pilih pintu: kunjungan ditutup tanpa dianggap pindah
 *  - selesai   selesai muat: truk meninggalkan pintu (pintu kosong untuk truk lain), menunggu gate out di pabrik
 *  - keluar    keluar cepat dengan jam pilihan tanpa proses gate out, hanya urutan jam yang dicek (quickOut)
 * Keluar pabrik (gate out) menutup kunjungan otomatis di GateController::checkout.
 */
class GateDoorController extends GateController
{
    // alasan keluar cepat (halaman Pintu); "Lainnya" wajib diberi catatan
    const QUICK_OUT_REASONS = [
        'Truk keluar tanpa dicatat di sistem',
        'Tablet / sistem bermasalah saat truk keluar',
        'Pintu dibutuhkan truk lain',
        'Batal muat',
        'Lainnya',
    ];

    // halaman Pintu (ikon di header): papan pintu per MIF, container menuju / menunggu pintu, riwayat hari ini
    public function board()
    {
        \Carbon\Carbon::setLocale('id');
        abort_unless($this->doorsReady(), 503, 'Table lokasi stuffing (cont_stuffing) belum ada. Hubungi IT.');
        $pos = $this->posMif();
        $board = $this->doorBoard();
        // MIF pos security tampil paling depan
        $mifs = array_keys(self::DOORS);
        if ($pos !== null) {
            usort($mifs, fn($a, $b) => ($b === $pos) <=> ($a === $pos));
        }

        return view('menu.exim-export.security.dock', [
            'board'   => $board,
            'mifs'    => $mifs,
            'posMif'  => $pos,
            'history' => $this->dockHistory(),
            'login'   => Session::get('login'),
            'transits' => $this->transitList(),   // status pindah MIF di header (partials/transit)
        ]);
    }

    public function activate(Request $request, $contpk)
    {
        $cont = $this->stuffableCont($contpk);
        $v = $request->validate([
            'mif'   => ['required', 'integer', Rule::in(array_keys(self::DOORS))],
            'pintu' => 'required|integer|min:1',
        ]);
        $mif = (int) $v['mif'];
        $pintu = (int) $v['pintu'];
        abort_if($pintu > self::doors()[$mif], 422, "MIF {$mif} hanya punya " . self::doors()[$mif] . ' pintu.');
        $this->ensurePos($mif);
        // pintu hanya di MIF tempat container berada; pindahan harus diterima dulu
        $state = $this->stuffingState($cont);
        if ($state->transit) {
            abort(422, "Container sedang pindah ke MIF {$state->last->tujuan_mif}. Tekan Terima kedatangan dulu, baru aktifkan pintu.");
        }
        abort_if($state->mif !== null && $state->mif !== $mif, 422, "Container ada di MIF {$state->mif}. Pindahkan dulu ke MIF {$mif} kalau mau stuffing di sana.");

        $active = DB::table(self::STUFFING_TABLE)->where('contpk', $cont->contpk)->where('aktif', 1)->first();
        if ($active) {
            abort(422, "Container ini masih aktif di MIF {$active->mif} " . self::doorLabel((int) $active->mif, (int) $active->pintu) . '. Pindahkan atau batalkan dulu.');
        }
        $this->ensureDoorFree($mif, $pintu);

        $this->closeReceived((int) $cont->contpk, now());
        try {
            DB::table(self::STUFFING_TABLE)->insert([
                'contpk'       => $cont->contpk,
                'exportpk'     => $cont->exportpk,
                'mif'          => $mif,
                'pintu'        => $pintu,
                'masuk_at'     => now(),
                'masuk_userpk' => Session::get('userpk'),
                'status'       => 'aktif',
                'aktif'        => 1,
            ]);
        } catch (QueryException $e) {
            // kunci unik: tablet lain baru saja mengisi pintu ini / container ini
            if (($e->errorInfo[0] ?? null) === '23000') {
                $this->ensureDoorFree($mif, $pintu);
                abort(422, 'Container ini baru saja diaktifkan di pintu lain. Muat ulang halaman.');
            }
            throw $e;
        }

        return response()->json(['success' => true, 'message' => "Container aktif di MIF {$mif} " . self::doorLabel($mif, $pintu) . '.']);
    }

    // alasan pindah MIF (dialog Pindah factory); "Lainnya" wajib catatan
    // "Lanjut muat (SP gabungan)": EXIM memilih lokasi Gabungan (cont.mif_tiba 12 / 21), selesai di MIF tiba pertama lalu lanjut
    const MOVE_REASON_MIXED = 'Lanjut muat (SP gabungan)';
    const MOVE_REASONS = [self::MOVE_REASON_MIXED, 'Barang belum siap', 'Pintu penuh', 'Permintaan finishing / PPIC', 'Lainnya'];
    const MAX_MOVE_PHOTOS = 3;

    /**
     * Pindah ke MIF lain: tujuan, alasan (+ catatan), foto dokumentasi wajib 1-3 (truk / container saat dipindah).
     * Foto disimpan sebagai pindah_<stfpk>_*.jpg di folder media container, daftar nama file di cont_stuffing.foto
 * (lihat GateController::visitPhotos).
     */
    public function move(Request $request, $contpk)
    {
        $cont = $this->stuffableCont($contpk);
        $v = $request->validate([
            'tujuan_mif' => ['required', 'integer', Rule::in(array_keys(self::DOORS))],
            'alasan'     => ['required', Rule::in(self::MOVE_REASONS)],
            'catatan'    => 'nullable|required_if:alasan,Lainnya|string|max:200',
            'foto'       => 'required|array|min:1|max:' . self::MAX_MOVE_PHOTOS,
            'foto.*'     => 'file|image|max:15360',
        ], [
            'alasan.required'     => 'Pilih alasan pindah.',
            'catatan.required_if' => 'Alasan Lainnya: isi catatan.',
            'catatan.max'         => 'Catatan maksimal 200 karakter.',
            'foto.required'       => 'Ambil minimal 1 foto dokumentasi pindah.',
            'foto.max'            => 'Foto dokumentasi maksimal ' . self::MAX_MOVE_PHOTOS . '.',
            'foto.*.image'        => 'File dokumentasi harus berupa foto.',
        ]);
        $state = $this->stuffingState($cont);
        $from = $state->mif ?? $this->posMif();
        abort_if($from === null, 422, 'Posisi container belum diketahui. Login dengan akun security pos MIF.');
        abort_if((int) $v['tujuan_mif'] === $from, 422, "Container sudah di MIF {$from}.");
        $this->ensurePos($from);

        $text = trim(preg_replace('/\s+/', ' ', (string) ($v['catatan'] ?? '')));
        // dalam perjalanan + MIF tujuan memindahkan balik = dikembalikan (kedatangan tidak diterima)
        $prefix = $state->transit ? 'Dikembalikan ke MIF ' . $v['tujuan_mif'] . ' · ' : '';
        $note = \Illuminate\Support\Str::limit($prefix . $v['alasan'] . ($text !== '' ? ': ' . $text : ''), 255, '');
        $close = ['tujuan_mif' => (int) $v['tujuan_mif'], 'catatan' => $note];
        $stfpk = DB::transaction(function () use ($cont, $state, $from, $close) {
            $this->closeReceived((int) $cont->contpk, now());
            if ($state->active) {
                $this->closeVisit($cont->contpk, 'pindah', now(), $close);
                return (int) $state->active->stfpk;
            }
            // belum masuk pintu (mis. barang belum siap): dicatat di area factory (pintu 0) lalu pindah
            $since = $state->transit ? $state->last->keluar : ($cont->actcontdate ?: now());
            return (int) DB::table(self::STUFFING_TABLE)->insertGetId($close + [
                'contpk'        => $cont->contpk,
                'exportpk'      => $cont->exportpk,
                'mif'           => $from,
                'pintu'         => 0,
                'masuk_at'      => $since,
                'masuk_userpk'  => Session::get('userpk'),
                'keluar_at'     => now(),
                'keluar_userpk' => Session::get('userpk'),
                'status'        => 'pindah',
                'aktif'         => null,
            ]);
        });

        // foto dokumentasi (sudah dikompres di perangkat; yang masih besar dikecilkan di server)
        $folder = $this->mediaFolder($cont->contpk);
        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }
        $saved = [];
        foreach ($request->file('foto') as $i => $file) {
            $path = $file->getRealPath();
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';
            $ext = $this->compactImage($path, $mime) ?: (['image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? 'jpg');
            $name = "pindah_{$stfpk}_" . date('YmdHis') . "_{$i}_" . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(4)) . ".{$ext}";
            copy($path, "{$folder}/{$name}");
            $saved[] = $name;
        }
        // daftar file dicatat di kolom foto (kalau sudah ada); nama file pindah_<stfpk>_* tetap jadi cadangan
        if ($this->visitFotoReady()) {
            DB::table(self::STUFFING_TABLE)->where('stfpk', $stfpk)->update(['foto' => json_encode($saved)]);
        }

        $this->pushTransit($cont, 'move');   // badge "menuju MIF x" langsung muncul di header tablet lain
        return response()->json(['success' => true, 'message' => "Container dicatat pindah dari MIF {$from} ke MIF {$v['tujuan_mif']}."]);
    }

    /**
     * Batalkan pindah (truk / container tidak jadi pindah): hanya security MIF asal (yang menekan Pindah MIF), selama MIF
     * tujuan belum Terima kedatangan. Data pindah dihapus / dikembalikan:
     *  - pindah dari pintu: kunjungan pintu aktif lagi seperti semula; pintunya sudah dipakai container lain -> pintu
     *    dikosongkan (status batal), container tetap tercatat di MIF asal tanpa pintu
     *  - pindah tanpa pintu (area / baru tiba): baris pindah dihapus, catatan "diterima" yang ikut ditutup dibuka lagi
     *  - foto dokumentasi pindah dihapus
     */
    public function cancelMove(Request $request, $contpk)
    {
        $cont = $this->stuffableCont($contpk);
        $state = $this->stuffingState($cont);
        abort_unless($state->transit, 422, 'Container ini tidak sedang dalam perjalanan pindah MIF (mungkin sudah diterima MIF tujuan).');
        $row = DB::table(self::STUFFING_TABLE)->where('contpk', $cont->contpk)->orderByDesc('stfpk')->first();
        abort_unless($row && $row->status === 'pindah' && (int) $row->aktif !== 1, 422, 'Data pindah tidak ditemukan. Muat ulang halaman.');
        $this->ensurePos((int) $row->mif);

        $files = json_decode((string) ($row->foto ?? ''), true);
        if (!is_array($files) || !$files) {
            $files = array_map('basename', glob($this->mediaFolder($cont->contpk) . "/pindah_{$row->stfpk}_*") ?: []);
        }

        $restored = DB::transaction(function () use ($row) {
            if ((int) $row->pintu > 0) {
                $busy = DB::table(self::STUFFING_TABLE)->where('mif', $row->mif)->where('pintu', $row->pintu)->where('aktif', 1)->exists();
                $reset = ['tujuan_mif' => null] + ($this->visitFotoReady() ? ['foto' => null] : []);
                if ($busy) {
                    DB::table(self::STUFFING_TABLE)->where('stfpk', $row->stfpk)->update($reset + [
                        'status'  => 'batal',
                        'catatan' => \Illuminate\Support\Str::limit('Batal pindah ke MIF ' . $row->tujuan_mif . ', pintu sudah dipakai container lain', 255, ''),
                    ]);
                    return 'area';
                }
                DB::table(self::STUFFING_TABLE)->where('stfpk', $row->stfpk)->update($reset + [
                    'status' => 'aktif', 'aktif' => 1, 'keluar_at' => null, 'keluar_userpk' => null, 'catatan' => null,
                ]);
                return 'door';
            }
            DB::table(self::STUFFING_TABLE)->where('stfpk', $row->stfpk)->delete();
            if ($row->keluar_at) {
                DB::table(self::STUFFING_TABLE)->where('contpk', $row->contpk)->where('status', 'diterima')->where('keluar_at', $row->keluar_at)
                    ->update(['keluar_at' => null, 'keluar_userpk' => null]);
            }
            return 'area';
        });
        foreach ($files as $f) {
            $this->deleteMedia($cont->contpk, is_string($f) ? basename($f) : null);
        }

        $this->pushTransit($cont, 'cancel');
        $where = $restored === 'door' ? 'kembali di ' . self::doorLabel((int) $row->mif, (int) $row->pintu) . " MIF {$row->mif}" : "tetap di MIF {$row->mif}";
        return response()->json(['success' => true, 'message' => "Pindah ke MIF {$row->tujuan_mif} dibatalkan, container {$where}."]);
    }

    /**
     * Terima kedatangan pindahan (security MIF tujuan): container tercatat di MIF tujuan (status "diterima", belum di
     * pintu). Setelah ini MIF tujuan bisa mengaktifkan pintu / melanjutkan proses.
     */
    public function receive(Request $request, $contpk)
    {
        $cont = $this->stuffableCont($contpk);
        $state = $this->stuffingState($cont);
        abort_unless($state->transit, 422, 'Container ini tidak sedang dalam perjalanan pindah MIF.');
        $to = (int) $state->last->tujuan_mif;
        $pos = $this->posMif();
        abort_if($pos !== null && $pos !== $to, 403, "Kedatangan di MIF {$to} diterima oleh security MIF {$to}.");
        DB::table(self::STUFFING_TABLE)->insert([
            'contpk'       => $cont->contpk,
            'exportpk'     => $cont->exportpk,
            'mif'          => $to,
            'pintu'        => 0,
            'masuk_at'     => now(),
            'masuk_userpk' => Session::get('userpk'),
            'status'       => 'diterima',
            'aktif'        => null,
        ]);

        $this->pushTransit($cont, 'receive');   // badge pindah di header tablet lain langsung hilang
        return response()->json(['success' => true, 'message' => "Kedatangan diterima di MIF {$to}. Aktifkan pintu untuk mulai stuffing."]);
    }

    // tambah pintu (halaman Pintu): nomor berikutnya, boleh langsung diberi nama; security pos MIF itu saja, akun lain bebas
    public function addDoor(Request $request)
    {
        $v = $request->validate([
            'mif'  => ['required', 'integer', Rule::in(array_keys(self::DOORS))],
            'nama' => 'nullable|string|max:30',
        ], ['nama.max' => 'Nama pintu maksimal 30 karakter.']);
        $mif = (int) $v['mif'];
        $this->ensureDoorPos($mif);
        $name = trim(preg_replace('/\s+/', ' ', (string) ($v['nama'] ?? '')));
        $pintu = self::changeDoorCount($mif, function ($n) use ($mif) {
            abort_if($n >= self::MAX_DOORS, 422, "MIF {$mif} sudah punya " . self::MAX_DOORS . ' pintu (maksimal).');
            return $n + 1;
        });
        // nomor baru: nama sisa pintu lama dengan nomor sama (pernah dihapus) diganti / dibersihkan
        self::saveDoorName($mif, $pintu, $name);

        return response()->json(['success' => true, 'pintu' => $pintu,
            'message' => ($name !== '' ? "{$name} (P{$pintu})" : "Pintu {$pintu}") . " MIF {$mif} ditambahkan."]);
    }

    // hapus pintu terakhir (nomor terbesar) yang sedang kosong; nomor pintu tetap berurutan 1..n, minimal 1 pintu
    public function removeDoor(Request $request)
    {
        $v = $request->validate([
            'mif'   => ['required', 'integer', Rule::in(array_keys(self::DOORS))],
            'pintu' => 'required|integer|min:1',
        ]);
        $mif = (int) $v['mif'];
        $pintu = (int) $v['pintu'];
        $this->ensureDoorPos($mif);
        $label = self::doorLabel($mif, $pintu);
        self::changeDoorCount($mif, function ($n) use ($mif, $pintu, $label) {
            abort_if($pintu !== $n, 422, "Yang bisa dihapus hanya pintu terakhir MIF {$mif} (" . self::doorLabel($mif, $n) . ').');
            abort_if($n <= 1, 422, "MIF {$mif} minimal punya 1 pintu.");
            $this->ensureDoorFree($mif, $pintu);
            return $n - 1;
        });
        self::saveDoorName($mif, $pintu, null);

        return response()->json(['success' => true, 'message' => "{$label} MIF {$mif} dihapus."]);
    }

    protected function ensureDoorPos(int $mif): void
    {
        $pos = $this->posMif();
        abort_if($pos !== null && $pos !== $mif, 403, "Pintu MIF {$mif} diatur oleh security MIF {$mif}.");
    }

    // ubah nama pintu (halaman Pintu); security pos MIF itu saja, akun lain bebas. Nama kosong = kembali "Pintu N"
    public function renameDoor(Request $request)
    {
        $v = $request->validate([
            'mif'   => ['required', 'integer', Rule::in(array_keys(self::DOORS))],
            'pintu' => 'required|integer|min:1',
            'nama'  => 'nullable|string|max:30',
        ], ['nama.max' => 'Nama pintu maksimal 30 karakter.']);
        $mif = (int) $v['mif'];
        $pintu = (int) $v['pintu'];
        abort_if($pintu > self::doors()[$mif], 422, "MIF {$mif} hanya punya " . self::doors()[$mif] . ' pintu.');
        $pos = $this->posMif();
        abort_if($pos !== null && $pos !== $mif, 403, "Nama pintu MIF {$mif} diubah oleh security MIF {$mif}.");
        $name = trim(preg_replace('/\s+/', ' ', (string) ($v['nama'] ?? '')));
        self::saveDoorName($mif, $pintu, $name);

        return response()->json(['success' => true, 'label' => self::doorLabel($mif, $pintu),
            'message' => $name !== '' ? "Pintu {$pintu} MIF {$mif} sekarang bernama {$name}." : "Nama pintu {$pintu} MIF {$mif} dihapus."]);
    }

    public function cancel(Request $request, $contpk)
    {
        $cont = $this->stuffableCont($contpk);
        $active = DB::table(self::STUFFING_TABLE)->where('contpk', $cont->contpk)->where('aktif', 1)->first();
        abort_unless($active, 422, 'Container ini tidak sedang di pintu.');
        $this->ensurePos((int) $active->mif);
        $this->closeVisit($cont->contpk, 'batal', now());

        return response()->json(['success' => true, 'message' => self::doorLabel((int) $active->mif, (int) $active->pintu) . " MIF {$active->mif} dikosongkan."]);
    }

    public function finish(Request $request, $contpk)
    {
        $cont = $this->stuffableCont($contpk);
        $active = DB::table(self::STUFFING_TABLE)->where('contpk', $cont->contpk)->where('aktif', 1)->first();
        abort_unless($active, 422, 'Container ini tidak sedang di pintu.');
        $this->ensurePos((int) $active->mif);
        $this->closeVisit($cont->contpk, 'selesai', now());

        return response()->json(['success' => true, 'message' => 'Selesai muat. ' . self::doorLabel((int) $active->mif, (int) $active->pintu) . " MIF {$active->mif} kosong, container menunggu gate out."]);
    }

    /**
     * Keluar cepat dari halaman Pintu: truk sudah masuk lewat sistem tapi keluar tanpa proses gate out, pintu perlu
     * dipakai truk lain. Hanya jam keluar yang dicek (urut setelah gate in / mulai muat / tutup container, tidak di masa
     * depan); data seal, foto/video & tanda tangan tidak diperiksa. Alasan (wajib) & catatan masuk riwayat lokasi.
     */
    public function quickOut(Request $request, $contpk)
    {
        abort_unless($this->gateColumnsReady(), 503, 'Kolom gate pada table cont belum lengkap. Hubungi IT.');
        $v = $request->validate([
            'gate_out_at' => 'required|date',
            'alasan'      => ['required', Rule::in(self::QUICK_OUT_REASONS)],
            'catatan'     => 'nullable|required_if:alasan,Lainnya|string|max:180',
        ], [
            'gate_out_at.required' => 'Pilih jam keluar.',
            'gate_out_at.date'     => 'Jam keluar tidak valid.',
            'alasan.required'      => 'Pilih alasan keluar.',
            'alasan.in'            => 'Alasan keluar tidak valid.',
            'catatan.required_if'  => 'Alasan Lainnya: isi catatan keluar.',
            'catatan.max'          => 'Catatan maksimal 180 karakter.',
        ]);
        $cont = $this->truckCont($contpk);
        abort_if(empty($cont->actcontdate), 422, 'Kedatangan container ini belum tercatat (gate in).');
        abort_if(!empty($cont->gate_out_at), 422, 'Container ini sudah tercatat keluar.');
        $last = $this->doorsReady()
            ? DB::table(self::STUFFING_TABLE)->where('contpk', $cont->contpk)->orderByDesc('stfpk')->first()
            : null;
        if ($last) {
            $this->ensurePos((int) $last->mif);
        }
        $this->ensureProcessable($cont);
        $at = $this->chosenExitTime($request, $cont);
        // riwayat lokasi: "Keluar cepat · <alasan>: <catatan>" (kolom catatan maks. 255)
        $text = trim(preg_replace('/\s+/', ' ', (string) ($v['catatan'] ?? '')));
        $note = Str::limit('Keluar cepat · ' . $v['alasan'] . ($text !== '' ? ': ' . $text : ''), 255, '');
        // posisi terakhir (untuk baris riwayat kalau truk tidak sedang di pintu)
        $mif = $last ? (int) ($last->status === 'pindah' && $last->tujuan_mif ? $last->tujuan_mif : $last->mif) : $this->posMif();

        DB::transaction(function () use ($cont, $at, $last, $note, $mif) {
            DB::table('cont')->where('contpk', $cont->contpk)->update(['gate_out_at' => $at, 'gate_out_userpk' => Session::get('userpk')]);
            $this->syncTrip($cont->contpk);
            $this->closeReceived((int) $cont->contpk, $at);
            // masih di pintu: kunjungan ditutup "keluar" dengan catatan; tidak di pintu (selesai muat / area factory):
            // baris riwayat baru "keluar" tanpa pintu supaya catatan tetap tercatat di riwayat lokasi
            if (!$this->closeVisit($cont->contpk, 'keluar', $at, ['catatan' => $note]) && $mif && $this->doorsReady()) {
                DB::table(self::STUFFING_TABLE)->insert([
                    'contpk'        => $cont->contpk,
                    'exportpk'      => $cont->exportpk,
                    'mif'           => $mif,
                    'pintu'         => 0,
                    'masuk_at'      => $last && $last->keluar_at ? $last->keluar_at : $at,
                    'masuk_userpk'  => Session::get('userpk'),
                    'keluar_at'     => $at,
                    'keluar_userpk' => Session::get('userpk'),
                    'status'        => 'keluar',
                    'catatan'       => $note,
                    'aktif'         => null,
                ]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Keluar tersimpan (' . $at->isoFormat('D MMM HH:mm') . ').']);
    }

    // container sudah gate in, lulus pemeriksaan, belum keluar pabrik
    protected function stuffableCont($contpk)
    {
        abort_unless($this->doorsReady(), 503, 'Table lokasi stuffing (cont_stuffing) belum ada. Hubungi IT.');
        $cont = DB::table('cont')->where('contpk', (int) $contpk)->first();
        abort_unless($cont, 404, 'Container tidak ditemukan.');
        // truk LCL: riwayat pintu selalu dicatat di SP induk (lihat doorPk / withTripMembers)
        if ($this->doorPk($cont) !== (int) $cont->contpk) {
            $cont = DB::table('cont')->where('contpk', $this->doorPk($cont))->first() ?: $cont;
        }
        abort_if(empty($cont->actcontdate), 422, 'Kedatangan container ini belum tercatat (gate in).');
        abort_if(!empty($cont->gate_out_at), 422, 'Container ini sudah keluar pabrik.');
        abort_if(\App\Services\ContCancel::isCancelled($cont), 422, 'Truk / container ini sudah dibatalkan.');
        abort_if($this->isRejected($cont), 422, 'Container tidak lulus pemeriksaan, tidak ada stuffing.');
        return $cont;
    }

    // security hanya mencatat untuk pos MIF-nya sendiri (akun lain bebas)
    protected function ensurePos(int $mif): void
    {
        $pos = $this->posMif();
        abort_if($pos !== null && $pos !== $mif, 403, "Akun ini untuk pos MIF {$pos}. Container ini dicatat oleh security MIF {$mif}.");
    }

    protected function ensureDoorFree(int $mif, int $pintu): void
    {
        $busy = DB::table(self::STUFFING_TABLE . ' as s')->join('cont', 'cont.contpk', '=', 's.contpk')
            ->where('s.mif', $mif)->where('s.pintu', $pintu)->where('s.aktif', 1)
            ->first(['cont.contpk', 'cont.contno', 'cont.type', 'cont.nopol']);
        abort_if($busy, 422, self::doorLabel($mif, $pintu) . " MIF {$mif} sedang dipakai " . ($busy ? $this->identOf($busy) : '') . '. Pilih pintu lain.');
    }
}
