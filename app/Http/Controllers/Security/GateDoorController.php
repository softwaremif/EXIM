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
            'map'     => $this->dockMap($board),  // Peta live (partials/dock-map)
            'geoEdit' => $pos === null,            // Atur posisi: akun bukan pos security bebas (+ impor GeoJSON); pos security: MIF-nya sendiri & jalan
        ]);
    }

    // ============================================================
    // PETA LIVE (tab Peta live halaman Pintu, partials/dock-map)
    // Truk tidak memakai GPS: posisi dari data yang ada -- di pintu (cont_stuffing aktif), area tunggu MIF
    // (menunggu pintu / selesai muat), di jalan antar MIF (pindah belum diterima). Rute = riwayat cont_stuffing.
    // Koordinat pabrik / area tunggu / pintu: GEO_DEFAULT, bisa digeser di mode Atur posisi (storage/app/dock-geo.json).
    // Jalan antar MIF (road): titik belok dari area tunggu MIF pertama ke MIF kedua, mengikuti jalan di peta
    // (digambar di mode Atur posisi atau dicari otomatis); kosong = garis lurus.
    // ============================================================
    const GEO_FILE = 'dock-geo.json';
    const GEO_DEFAULT = [
        'factory' => [1 => [-7.178204025594582, 110.42207658290864], 2 => [-7.174982204170012, 110.42474806308746]],
        'yard'    => [1 => [-7.178420, 110.421860], 2 => [-7.175230, 110.424560]],
        'door'    => [
            1 => [1 => [-7.177627434777186, 110.42225226759913], 2 => [-7.177409217140038, 110.42238771915437]],
            2 => [1 => [-7.174186946559967, 110.42485669255258], 2 => [-7.174031265737948, 110.42489960789682],
                3 => [-7.174600321016496, 110.42477890849116], 4 => [-7.1745896761853425, 110.42418345808983],
                5 => [-7.174364804068717, 110.42428940534593]],
        ],
    ];

    // koordinat [lat, lng]: bawaan + yang sudah digeser; pintu tanpa koordinat ditempatkan di peta (JS) dekat pabriknya
    public static function geo(): array
    {
        $raw = @file_get_contents(storage_path('app/' . self::GEO_FILE));
        $saved = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
        $geo = self::GEO_DEFAULT;
        foreach (['factory', 'yard'] as $k) {
            foreach ((array) ($saved[$k] ?? []) as $mif => $ll) {
                $geo[$k][(int) $mif] = array_map('floatval', $ll);
            }
        }
        // batas lahan pabrik (poligon [[lat, lng], ...] per MIF); belum ada = kotak otomatis di peta (JS)
        $geo['area'] = [];
        foreach ((array) ($saved['area'] ?? []) as $mif => $pts) {
            $geo['area'][(int) $mif] = array_values(array_map(fn($ll) => array_map('floatval', $ll), (array) $pts));
        }
        $geo['road'] = array_values(array_map(fn($ll) => array_map('floatval', $ll), (array) ($saved['road'] ?? [])));
        foreach ((array) ($saved['door'] ?? []) as $mif => $doors) {
            foreach ((array) $doors as $p => $ll) {
                $geo['door'][(int) $mif][(int) $p] = array_map('floatval', $ll);
            }
        }
        return $geo;
    }

    /**
     * Simpan posisi (mode Atur posisi): type factory / yard / door = satu titik (lat, lng); road = titik belok jalan antar
     * MIF (points: JSON [[lat, lng], ...], kosong = lurus); import = semua titik dari GeoJSON (points: JSON
     * {factory: {mif: ll}, area: {mif: [ll...]}, door: {mif: {pintu: ll}}}); area = batas lahan pabrik (points: JSON
     * [[lat, lng], ...], kosong = kotak otomatis). Pos security: titik & batas MIF-nya sendiri & jalan; impor hanya akun lain.
     */
    public function saveGeo(Request $request)
    {
        $v = $request->validate([
            'type'   => ['required', Rule::in(['factory', 'yard', 'door', 'road', 'area', 'import'])],
            'mif'    => ['required_if:type,factory,yard,door,area', 'nullable', 'integer', Rule::in(array_keys(self::DOORS))],
            'pintu'  => 'required_if:type,door|nullable|integer|min:1|max:' . self::MAX_DOORS,
            'lat'    => 'required_if:type,factory,yard,door|nullable|numeric|between:-90,90',
            'lng'    => 'required_if:type,factory,yard,door|nullable|numeric|between:-180,180',
            'points' => 'required_if:type,import,area|nullable|string|max:200000',
        ]);
        $pos = $this->posMif();
        $type = $v['type'];
        $mif = isset($v['mif']) ? (int) $v['mif'] : null;   // jalan / impor tidak mengirim mif
        if ($type === 'import' && $pos !== null) {
            abort(403, 'Impor GeoJSON dilakukan IT / admin.');
        }
        if (in_array($type, ['factory', 'yard', 'door', 'area'], true) && $pos !== null && $pos !== $mif) {
            abort(403, "Posisi MIF {$mif} diatur security MIF {$mif}.");
        }
        $ll = fn($p) => is_array($p) && count($p) === 2 && is_numeric($p[0]) && is_numeric($p[1]) && abs($p[0]) <= 90 && abs($p[1]) <= 180
            ? [round((float) $p[0], 8), round((float) $p[1], 8)] : null;
        $points = in_array($type, ['road', 'area', 'import'], true) ? json_decode((string) ($v['points'] ?? ''), true) : null;
        if ($type === 'road') {
            $points = array_values(array_filter(array_map($ll, (array) $points)));
            abort_if(count($points) > 500, 422, 'Titik jalan terlalu banyak (maks. 500).');
        }
        abort_if($type === 'import' && !is_array($points), 422, 'Isi GeoJSON tidak terbaca.');
        if ($type === 'area') {
            $points = array_values(array_filter(array_map($ll, (array) $points)));
            abort_if(count($points) && (count($points) < 3 || count($points) > 300), 422, 'Batas pabrik minimal 3 titik, maksimal 300.');
        }

        $path = storage_path('app/' . self::GEO_FILE);
        $fh = fopen($path, 'c+');
        flock($fh, LOCK_EX);
        try {
            $saved = json_decode(stream_get_contents($fh) ?: '[]', true) ?: [];
            if ($type === 'road') {
                $saved['road'] = $points;
            } elseif ($type === 'area') {
                if ($points) {
                    $saved['area'][$mif] = $points;
                } else {
                    unset($saved['area'][$mif]);   // kosong = kembali kotak otomatis
                }
            } elseif ($type === 'import') {
                foreach (array_keys(self::DOORS) as $mif) {
                    if ($p = $ll($points['factory'][$mif] ?? null)) {
                        $saved['factory'][$mif] = $p;
                    }
                    $area = array_values(array_filter(array_map($ll, (array) ($points['area'][$mif] ?? []))));
                    if (count($area) >= 3 && count($area) <= 300) {
                        $saved['area'][$mif] = $area;
                    }
                    foreach ((array) ($points['door'][$mif] ?? []) as $pintu => $d) {
                        if ((int) $pintu >= 1 && (int) $pintu <= self::MAX_DOORS && ($p = $ll($d))) {
                            $saved['door'][$mif][(int) $pintu] = $p;
                        }
                    }
                }
            } elseif ($type === 'door') {
                $saved['door'][(int) $v['mif']][(int) $v['pintu']] = $ll([$v['lat'], $v['lng']]);
            } else {
                $saved[$type][(int) $v['mif']] = $ll([$v['lat'], $v['lng']]);
            }
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode($saved, JSON_PRETTY_PRINT));
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
        @chmod($path, 0666);
        return response()->json(['success' => true, 'message' => 'Posisi disimpan.', 'geo' => self::geo()]);
    }

    /**
     * Data Peta live dari papan pintu ($board = doorBoard()):
     *   doors  [{mif, pintu, label, cont: contpk|null}]
     *   trucks [{contpk, ident, lcl, idship, buyer, state door|waiting|done|transit|unplaced, mif, pintu, from, to, at,
     *            plan [mif...] (lokasi muat pilihan EXIM), visited [mif...], multi, track [...]}]
     */
    protected function dockMap(array $board): array
    {
        $trucks = [];
        $doors = [];
        $add = function ($c, string $state, ?int $mif, array $extra = []) use (&$trucks) {
            $trucks[(int) $c->contpk] = $extra + [
                'contpk' => (int) $c->contpk, 'ident' => $c->ident, 'idship' => $c->idship, 'buyer' => $c->buyer,
                'state' => $state, 'mif' => $mif, 'pintu' => (int) ($c->pintu ?? 0), 'at' => $c->at ? $c->at->toIso8601String() : null,
            ];
        };
        foreach (self::doors() as $mif => $n) {
            $b = $board[$mif];
            foreach ($b['doors'] as $p => $c) {
                $doors[] = ['mif' => $mif, 'pintu' => (int) $p, 'label' => self::doorLabel($mif, (int) $p), 'cont' => $c ? (int) $c->contpk : null];
                if ($c) {
                    $add($c, 'door', $mif, ['pintu' => (int) $p]);
                }
            }
            foreach ($b['done'] as $c) {
                $add($c, 'done', $mif);
            }
            foreach ($b['incoming'] as $c) {
                $add($c, 'transit', $mif, ['from' => (int) $c->from, 'to' => $mif]);
            }
            foreach ($b['waiting'] as $c) {
                $add($c, 'waiting', $mif);
            }
        }
        foreach ($board['unplaced'] as $c) {
            $add($c, 'unplaced', null);
        }
        foreach ($board['arriving'] ?? [] as $c) {
            $add($c, 'gate', $c->mif);   // tiba di gerbang, form gate in belum disimpan
        }
        if ($trucks) {
            $ids = array_keys($trucks);
            $conts = DB::table('cont')->whereIn('contpk', $ids)->get(array_merge(['contpk', 'contno', 'type', 'nopol', 'actcontdate'],
                self::arriveMifReady() ? [self::ARRIVE_MIF_COLUMN] : []))->keyBy('contpk');
            $visits = DB::table(self::STUFFING_TABLE)->whereIn('contpk', $ids)->orderBy('stfpk')->get()->groupBy('contpk');
            foreach ($trucks as $id => &$t) {
                $c = $conts->get($id);
                $plan = $c ? self::mifPlan($c->{self::ARRIVE_MIF_COLUMN} ?? null) : null;
                $t['lcl'] = $c ? $this->isLcl($c) : false;
                $t['gate_in'] = $c && $c->actcontdate ? \Carbon\Carbon::parse($c->actcontdate)->toIso8601String() : null;
                $t['plan'] = $plan ? array_values(array_filter([$plan['first'], $plan['next']])) : [];
                $t['track'] = collect($visits->get($id, []))->map(fn($v) => [
                    'mif' => (int) $v->mif, 'pintu' => (int) $v->pintu, 'status' => $v->status,
                    'door' => (int) $v->pintu ? self::doorLabel((int) $v->mif, (int) $v->pintu) : null,
                    'tujuan' => $v->tujuan_mif ? (int) $v->tujuan_mif : null,
                    'masuk' => $v->masuk_at ? \Carbon\Carbon::parse($v->masuk_at)->toIso8601String() : null,
                    'keluar' => $v->keluar_at ? \Carbon\Carbon::parse($v->keluar_at)->toIso8601String() : null,
                ])->values()->all();
                $visited = collect($t['track'])->flatMap(fn($v) => array_filter([$v['mif'], $v['tujuan']]))->unique()->values()->all();
                $t['visited'] = $visited;
                $t['multi'] = count($t['plan']) > 1 || count($visited) > 1;
            }
            unset($t);
        }
        return ['geo' => self::geo(), 'mifs' => array_keys(self::doors()), 'doors' => $doors, 'trucks' => array_values($trucks)];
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
