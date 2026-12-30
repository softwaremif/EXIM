<?php

namespace App\Http\Controllers\Security;

use App\Http\Controllers\Controller;
use App\Services\SimOcr;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Security Gate: security mencatat kedatangan aktual (actcontdate) container
 * dari shipment plan EXIM, lengkap dengan data truk, driver, checklist pemeriksaan
 * kontainer/trailer/hama, foto & video; lalu mencatat pemasangan seal dan jam keluar.
 * Data disimpan di table cont (kolom gate_*), lihat GATE_COLUMNS.
 */
class GateController extends Controller
{
    const GUSER_SECURITY = 46;
    // Container / truk yang tiba sebelum tanggal ini & tidak tercatat gate out dianggap SUDAH KELUAR (sebelum Security
    // Gate dipakai penuh). Harus sama dengan FinishgoodStuffingController::SUSULAN_BEFORE di sistem Packing, supaya jumlah
    // "Sudah keluar" di Security Gate & tab Container Finish Good Stuffing sama (carton-nya disusulkan manual di Packing).
    const ASSUMED_OUT_BEFORE = '2026-12-01';
    const ASSUMED_OUT_DAYS = 7;   // tiba lebih dari 7 hari lalu tanpa gate out: dianggap sudah keluar (assumedOutCutoff)
    const GUSER_IT = 34;   // IT boleh membuka Security Gate; akun IT bukan pos security, jadi tidak dibatasi MIF
    const CHUNK_SIZE = 2 * 1024 * 1024;      // potongan upload maks 2 MB (lebih kecil kalau batas PHP server lebih kecil, chunkSize())
    const MAX_FOTO_BYTES = 10 * 1024 * 1024;
    // video dikompres di perangkat; batas ini untuk file asli kalau perangkat tidak bisa mengompres
    const MAX_VIDEO_BYTES = 400 * 1024 * 1024;
    const MAX_VIDEO_SECONDS = 300;           // video kondisi container saat gate in, maks 5 menit (dicek di perangkat)
    const MAX_FOTO_SIDE = 1600;              // foto yang lolos tanpa kompres di perangkat dikecilkan di server
    const FOTO_QUALITY = 75;

    /**
     * Foto container kosong saat gate in: 1 foto per sisi, semua wajib, ambil ulang menimpa.
     * Kolom gate_foto_cont: {"depan":"f.jpg","kanan":...,"lama":[...]}.
     * Data sebelum ada 5 sisi berupa daftar ["f.jpg",...] dan dibaca sebagai "lama" (sah kalau min. 3 foto).
     */
    const CONT_PHOTO_SLOTS = [
        'depan' => ['Depan', 'Tampak depan, satu sisi penuh'],
        'kanan' => ['Samping kanan', 'Seluruh sisi kanan'],
        'kiri'  => ['Samping kiri', 'Seluruh sisi kiri'],
        'tutup' => ['Belakang pintu tutup', 'Nomor container terbaca'],
        'buka'  => ['Belakang pintu buka', 'Bagian dalam container terlihat'],
    ];
    const MIN_FOTO_LAMA = 3;
    const DEFAULT_UNIT = 'Finishing';

    const TYPE_LABELS = [
        '20ft' => "20' Dry", '40ft' => "40' Dry", '40hc' => "40' High Cube",
        '45ft' => "45' High Cube", 'lcl' => 'LCL',
    ];

    // semua kolom gate di table cont; form baru aktif kalau semuanya sudah dibuat
    const GATE_COLUMNS = [
        'gate_driver', 'gate_driver_hp', 'gate_foto_id', 'gate_foto_cont', 'gate_video', 'gate_userpk', 'gate_draft_at',
        'gate_transporter', 'gate_unit', 'gate_sim_no', 'gate_sim_exp',
        'gate_checklist', 'gate_result', 'gate_result_note',
        'gate_seal_check', 'gate_seal_receiver', 'gate_seal_installer', 'gate_seal_supervisor', 'gate_seal_inspector',
        'gate_seal_receiver_nrk', 'gate_seal_installer_nrk', 'gate_seal_supervisor_nrk', 'gate_seal_inspector_nrk',
        'gate_out_at', 'gate_out_userpk',
    ];

    /**
     * Petugas seal diisi lewat scan ID card karyawan (QR berisi karid / NRK).
     * Nama diambil dari HRD (mysql_hrd.kar) dan disimpan di kolom ini, NRK di kolom {kolom}_nrk.
     */
    const SEAL_PEOPLE = [
        'gate_seal_receiver'   => 'Penerima seal',
        'gate_seal_installer'  => 'Petugas pemasangan seal',
        'gate_seal_supervisor' => 'Petugas pengawas pemasangan seal',
        'gate_seal_inspector'  => 'Petugas pemeriksaan seal',
    ];

    // tanda tangan digital saat catat keluar: {"pemeriksa":"sign_pemeriksa_....png", ...}
    // kolom terpisah dari GATE_COLUMNS supaya gate in & edit tetap jalan walau kolom ini belum dibuat
    const SIGN_COLUMN = 'gate_signs';
    const SIGNERS = [
        'pemeriksa' => 'Petugas pemeriksa',
        'finishing' => 'Kabag Finishing',
        'fm'        => 'Manajer Produksi',
        'exim'      => 'Exim',
    ];
    const MAX_SIGN_BYTES = 300 * 1024;

    /**
     * Data muat (form kertas "Berita Acara Stuffing" & "Dokumen Pengiriman Barang").
     * gate_loaders / gate_guards: JSON [{"karid":"051798","nama":"..."}] dari scan ID card.
     * Terpisah dari GATE_COLUMNS supaya gate in & edit tetap jalan walau kolom ini belum dibuat.
     */
    const STUFF_COLUMNS = [
        'gate_lokasi', 'gate_country', 'gate_open_at', 'gate_load_at', 'gate_close_at', 'gate_port_at',
        'gate_stuffing_note', 'gate_loaders', 'gate_guards', 'gate_escort_nrk', 'gate_escort',
    ];
    /**
     * Sumber petugas muat / security (scan ID card atau cari nama / NRK). Nilai input gate_loaders[] / gate_guards[]:
     *   "046761"       karyawan HRD
     *   "hl:012345"    karyawan harian lepas (database hl), khusus petugas muat
     * Tersimpan: {"karid","nama","depnm","src":"hrd|hl"}; data lama tanpa src = HRD.
     */
    const PEOPLE_SOURCES = [
        'gate_loaders'   => ['hl' => true],
        'gate_guards'    => ['hl' => false],
        'gate_in_guards' => ['hl' => false],
        'gate_out_guards' => ['hl' => false],
        'gate_cancel_guards' => ['hl' => false],   // security yang mencatat truk / container batal (cancelTruck)
    ];
    /**
     * Petugas security saat gate in (scan ID card / cari, HRD, maks MAX_GUARDS).
     * Kolom cont.gatein_guard (& cont_gate_history untuk arsip container yang diganti), varchar(100):
     * berisi daftar NRK "046761,004787"; nama & department dibaca dari HRD saat ditampilkan (inGuards).
     * Selama kolom belum ada, bagian petugas security di Gate In tidak ditampilkan.
     */
    const IN_GUARDS_COLUMN = 'gatein_guard';
    // catatan umum pemeriksaan (paling bawah tab Pemeriksaan), opsional; kolom terpisah supaya gate in tetap jalan
    // walau kolom belum dibuat: ALTER TABLE cont ADD COLUMN gate_check_note TEXT NULL AFTER gate_result_note;
    const CHECK_NOTE_COLUMN = 'gate_check_note';
    const CHECK_NOTE_MAX = 1000;
    // jenis truk (tab Truk & driver), opsional; selama kolom belum ada isian tidak ditampilkan:
    // ALTER TABLE cont ADD COLUMN gate_truck_type VARCHAR(50) NULL AFTER gate_unit;
    const TRUCK_TYPE_COLUMN = 'gate_truck_type';
    // pilihan sesuai form kertas "Checklist Pemeriksaan Truk"
    const TRUCK_TYPES = ['Tronton', 'Engkel', 'Built up', 'Box diesel'];
    const TRUCK_TYPE_OTHER = 'Lainnya';   // pilihan dropdown -> isian ketik
    // petugas security saat gate out (scan ID card / cari, HRD, maks MAX_GUARDS), wajib saat Catat keluar.
    // Kolom cont.gateout_guard varchar(100), isi daftar NRK seperti gatein_guard. Selama kolom belum ada, tidak ditampilkan.
    const OUT_GUARDS_COLUMN = 'gateout_guard';
    /**
     * Jam tiba aktual (tombol "Catat jam tiba" di form gate in), dicatat saat truk tiba di gerbang, sebelum pemeriksaan
     * selesai: security sering terlambat menekan Simpan pemeriksaan. cont.gate_arrive_at datetime, tampil sebagai
     * "Actual arrival" di bawah "Gate in" (= actcontdate, jam Simpan pemeriksaan). Selama kolom belum ada, tombol tidak tampil.
     */
    const ARRIVE_COLUMN = 'gate_arrive_at';
    // NRK security yang menyatakan container datang (scan ID card / ketik NRK saat Catat jam tiba), varchar(100)
    const ARRIVE_GUARD_COLUMN = 'gate_arrive_guard';
    /**
     * Lokasi container, dipilih EXIM di modal container (wajib untuk container yang belum tiba), tanpa membaca data Packing.
     * cont.mif_tiba tinyint: 1 = MIF 1, 2 = MIF 2, gabungan MIF 1 + MIF 2: 12 = tiba di MIF 1 lalu lanjut MIF 2,
     * 21 = tiba di MIF 2 lalu lanjut MIF 1 (lanjutannya lewat Pindah MIF di halaman Pintu), lihat mifPlan().
     * Security hanya diberi peringatan kalau container tiba di pos MIF lain (tidak diblokir).
     */
    const ARRIVE_MIF_COLUMN = 'mif_tiba';

    /**
     * Lokasi stuffing: container per factory & pintu (table cont_stuffing, satu baris per kunjungan ke pintu).
     * aktif = 1 selama container di pintu, NULL setelah pindah / keluar / batal; kunci unik (mif, pintu, aktif)
     * dan (contpk, aktif) menjaga satu pintu satu container & satu container satu pintu.
     * pintu 0 = di area factory tanpa pintu (mis. barang belum siap lalu langsung pindah factory).
     * Aksi dicatat security di pos masing-masing: GateDoorController.
     */
    const STUFFING_TABLE = 'cont_stuffing';
    const DOORS = [1 => 2, 2 => 3];                              // MIF => jumlah pintu stuffing bawaan (lihat doors())
    const DOORS_FILE = 'doors.json';                             // storage/app: jumlah pintu per MIF yang diatur di halaman Pintu {"mif": n}
    const MAX_DOORS = 20;                                        // batas jumlah pintu per MIF
    const DOOR_NAMES_FILE = 'door-names.json';                   // storage/app: nama pintu dari security {"mif": {"pintu": "nama"}}
    const SECURITY_POS = ['security1' => 1, 'security2' => 2];   // akun login security => pos MIF
    const MAX_LOADERS = 20;          // petugas muat (scan ID card); dokumen pengiriman mencetak min. 10 baris
    const MAX_GUARDS = 4;

    /**
     * Dokumentasi muat & keluar (container lulus): foto selesai stuffing s/d seal terpasang + video seal (tab Muat & seal),
     * foto container keluar (tab Gate out).
     * Kolom gate_out_media: {"out_stuffing":["f.jpg"],"out_half":[...],"out_closed":[...],"out_seal":[...],"out_exit":[...],
     *   "out_video":"v.mp4","out_exit_at":"2026-11-12 14:23:05"}; out_exit_at = waktu foto container keluar terakhir, dipakai sebagai jam keluar.
     * Foto seal terpasang terakhir mengisi gate_close_at (jam tutup container).
     * Ditampilkan juga di EXIM (modal shipment plan, tab Container Leave).
     * kind => [label, petunjuk, wajib]
     */
    const OUT_MEDIA_COLUMN = 'gate_out_media';
    const OUT_PHOTO_KINDS = [
        'out_stuffing' => ['Selesai stuffing', 'Pintu dibuka, isi container terlihat', true],
        'out_half'     => ['Pintu ditutup separuh', 'Satu daun pintu tertutup', false],
        'out_closed'   => ['Pintu ditutup full', 'Kedua daun pintu tertutup rapat', true],
        'out_seal'     => ['Seal terpasang', 'Nomor seal terbaca jelas', true],
        'out_exit'     => ['Container keluar', 'Truk & container di gerbang MIF', true],
    ];
    // foto yang tampil di tab Gate out; jenis lain di tab Muat & seal
    const OUT_EXIT_KINDS = ['out_exit'];
    const MAX_OUT_PHOTOS = 3;

    // jejak edit setelah data tersimpan (opsional: dipakai kalau kolomnya sudah dibuat)
    const EDIT_COLUMNS = ['gate_edit_at', 'gate_edit_userpk'];

    // riwayat container yang ditolak lalu diganti EXIM (ShipplanController::replaceContainer)
    const HISTORY_TABLE = 'cont_gate_history';

    /**
     * Truk LCL dipakai beberapa shipment plan (contpk berbeda). Grup truk ditentukan Manager EXIM di daftar
     * shipment plan (aksi "Satu truk (LCL)", ShipplanController::truckSave / truckRelease); security hanya
     * melihat: satu kartu per truk, data truk diisi sekali di SP induk lalu disalin ke semua SP anggota
     * (App\Services\LclTrip::sync) supaya EXIM / Packing yang membaca per contpk tetap benar.
     * Centang carton tetap per SP (pilih SP di tab Muat).
     *   gate_trip NULL / < 0  bukan truk bersama (nilai negatif: data lama, SP yang pernah dipisah)
     *   gate_trip = contpk    SP induk (file foto / video di folder upload/gate/{induk})
     *   gate_trip = induk     SP anggota; data truk hanya boleh diubah lewat induk
     */
    const TRIP_COLUMN = 'gate_trip';
    // jam yang bisa diisi dari sistem stuffing per SP (Api\ShipplanController::updateShipment): pakai yang paling awal
    const TRIP_EARLIEST = ['gate_open_at', 'gate_load_at'];

    // langkah pemasangan seal (VVTT)
    const SEAL_STEPS = [
        'view'   => ['View', 'Lihat seal & lubang pengunci'],
        'verify' => ['Verify', 'Cocokkan nomor seal dengan dokumen'],
        'tug'    => ['Tug', 'Tarik seal, pastikan terkunci'],
        'twist'  => ['Twist', 'Putar seal, pastikan tidak lepas'],
    ];

    /**
     * Checklist pemeriksaan sesuai form kertas "Check List Pemeriksaan Kontainer".
     * Tiap item: kode => [pertanyaan, jawaban aman]. 'Y' = Ya, 'T' = Tidak.
     * Jawaban yang tidak sama dengan jawaban aman = temuan, wajib diberi catatan.
     * Kode disimpan di gate_checklist, jangan diubah setelah dipakai.
     */
    const CHECKLIST = [
        'A' => ['title' => 'Bagian kontainer', 'groups' => [
            ['title' => 'Bawah luar kontainer', 'items' => [
                'a1_1' => ['Ada sesuatu yang dimasukkan / diselipkan di bawah container?', 'T'],
                'a1_2' => ['Pengunci container dengan trailer terpasang dengan baik?', 'Y'],
            ]],
            ['title' => 'Dalam dan luar pintu', 'items' => [
                'a2_1' => ['Pintu dan sistem pengunci pintu container baik?', 'Y'],
                'a2_2' => ['Celah antar pintu rapat?', 'Y'],
            ]],
            ['title' => 'Dinding sebelah kanan', 'items' => [
                'a3_1' => ['Dinding kanan rusak, penyok, atau hancur?', 'T'],
                'a3_2' => ['Ada ruang tambahan, cat baru, atau las baru di dalam container?', 'T'],
            ]],
            ['title' => 'Dinding sebelah kiri', 'items' => [
                'a4_1' => ['Dinding kiri rusak, penyok, atau hancur?', 'T'],
                'a4_2' => ['Ada ruang tambahan, cat baru, atau las baru di dalam container?', 'T'],
            ]],
            ['title' => 'Dinding depan', 'items' => [
                'a5_1' => ['Ada lubang, banyak karat, atau penyok?', 'T'],
                'a5_2' => ['Ada ruang tambahan, cat baru, atau las baru?', 'T'],
            ]],
            ['title' => 'Atap', 'items' => [
                'a6_1' => ['Atap berlubang?', 'T'],
                'a6_2' => ['Atap banyak karat atau penyok?', 'T'],
                'a6_3' => ['Ada ruang tambahan atau las baru di atap?', 'T'],
            ]],
            ['title' => 'Lantai dalam kontainer', 'items' => [
                'a7_1' => ['Lantai berubah bentuk, bergelombang, atau lainnya?', 'T'],
                'a7_2' => ['Lantai basah?', 'T'],
            ]],
        ]],
        'B' => ['title' => 'Bagian trailer', 'groups' => [
            ['title' => 'Bamper', 'items' => [
                'b1_1' => ['Bamper terpasang dengan baik?', 'Y'],
                'b1_2' => ['Ada benda asing menempel / sengaja disimpan di balik bamper?', 'T'],
            ]],
            ['title' => 'Mesin', 'items' => [
                'b2_1' => ['Ada barang berbahaya di tempat mesin?', 'T'],
            ]],
            ['title' => 'Roda', 'items' => [
                'b3_1' => ['Roda layak pakai dan aman?', 'Y'],
            ]],
            ['title' => 'Lantai', 'items' => [
                'b4_1' => ['Ada barang mencurigakan di lantai / bawah karpet?', 'T'],
            ]],
            ['title' => 'Tangki bahan bakar', 'items' => [
                'b5_1' => ['Ada barang mencurigakan di tangki? (ketuk palu & cek dalam)', 'T'],
            ]],
            ['title' => 'Kabin', 'items' => [
                'b6_1' => ['Ada barang berbahaya di tempat penyimpanan kabin?', 'T'],
            ]],
            ['title' => 'Tangki udara', 'items' => [
                'b7_1' => ['Ada barang di dalam tangki udara, atau las / cat baru? (pukul palu)', 'T'],
            ]],
            ['title' => 'Knalpot', 'items' => [
                'b9_1' => ['Ada barang mencurigakan di sekitar / dalam knalpot?', 'T'],
            ]],
            ['title' => 'Ban cadangan', 'items' => [
                'b10_1' => ['Dilengkapi ban cadangan?', 'Y'],
            ]],
            ['title' => 'Rangka', 'items' => [
                'b11_1' => ['Ada barang mencurigakan di rangka? (ketuk hollow)', 'T'],
            ]],
        ]],
        'C' => ['title' => 'Pemeriksaan hama dalam kontainer', 'groups' => [
            ['title' => null, 'items' => [
                'c1' => ['Bagian dalam container kotor?', 'T'],
                'c2' => ['Dalam container basah atau lembap?', 'T'],
                'c3' => ['Ditemukan sarang serangga di dalam container?', 'T'],
                'c4' => ['Ada serangga (rayap, teter, lebah kayu, dll) atau telur serangga di lantai kayu?', 'T'],
            ]],
        ]],
    ];

    /**
     * Checklist pemeriksaan truk LCL sesuai form kertas "Checklist Pemeriksaan Truk".
     * Kode diawali "t" agar tidak bentrok dengan CHECKLIST container. Kelompok 'optional' => true
     * (khusus hanging) tidak wajib dijawab. Kunjungan LCL lama yang sudah memakai kode CHECKLIST tetap pakai form lama.
     */
    const TRUCK_CHECKLIST = [
        'A' => ['title' => 'Kondisi bagian dalam truk', 'groups' => [
            ['title' => null, 'items' => [
                'ta1' => ['Bersih dan rapi?', 'Y'],
                'ta2' => ['Kering, tidak lembap?', 'Y'],
                'ta3' => ['Bebas karat, korosi, dan noda?', 'Y'],
                'ta4' => ['Tidak berjamur?', 'Y'],
                'ta5' => ['Dinding dan lantai tidak terkena minyak?', 'Y'],
                'ta6' => ['Dinding dan lantai tidak penyok dan tidak berlubang?', 'Y'],
                'ta7' => ['Tidak berbau?', 'Y'],
                'ta8' => ['Langit-langit tidak bocor?', 'Y'],
            ]],
            ['title' => 'Hanging (opsional)', 'optional' => true, 'items' => [
                'th1' => ['Tiang besi untuk menggantung baju kuat?', 'Y'],
                'th2' => ['Kualitas tali bagus dan kuat?', 'Y'],
                'th3' => ['Tali digunakan dengan cukup?', 'Y'],
                'th4' => ['Plastik pembungkus bersih dan dipasang dengan baik?', 'Y'],
                'th5' => ['Ukuran bagian dalam sudah diperiksa?', 'Y'],
            ]],
        ]],
        'B' => ['title' => 'Kondisi bagian luar truk', 'groups' => [
            ['title' => null, 'items' => [
                'tb1' => ['Lampu depan berfungsi dengan baik?', 'Y'],
                'tb2' => ['Lampu indikator (riting) berfungsi dengan baik?', 'Y'],
                'tb3' => ['Lampu rem berfungsi dengan baik?', 'Y'],
                'tb4' => ['Kondisi ban bagus?', 'Y'],
                'tb5' => ['Bagian bawah truk sudah diperiksa?', 'Y'],
            ]],
        ]],
    ];

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(in_array((int) Session::get('guserpk'), [self::GUSER_SECURITY, self::GUSER_IT], true), 403, 'Menu ini khusus security.');
            return $next($request);
        });
    }

    // ====================================================================
    // Halaman
    // ====================================================================

    public function index(Request $request)
    {
        Carbon::setLocale('id');
        $ready = $this->gateColumnsReady();
        $filter = $request->query('filter', 'today');
        $q = trim((string) $request->query('q', ''));

        // truk LCL yang dipakai beberapa SP tampil satu kartu (lihat TRIP_COLUMN)
        // daftar ikut memuat truk / container yang dibatalkan (filter Dibatalkan, hanya untuk dilihat)
        $all = $this->groupTrips($this->containerQuery($ready, true, true)->get()->map(fn($c) => $this->markAssumedOut($this->decorate($c, $ready))));

        // filter lokasi (cont.mif_tiba, lihat ARRIVE_MIF_COLUMN): disimpan di session supaya terbawa ke semua link / redirect
        $lokReady = self::arriveMifReady();
        $lokasi = '';
        if ($lokReady) {
            if ($request->has('lok')) {
                $lokasi = (string) $request->query('lok', '');
                Session::put('security.gate.lok', $lokasi);
            } else {
                $lokasi = (string) Session::get('security.gate.lok', '');
            }
            $lokasi = array_key_exists($lokasi, self::LOKASI_FILTERS) ? $lokasi : '';
        }
        $lokCounts = [];
        if ($lokReady) {
            foreach (array_keys(self::LOKASI_FILTERS) as $key) {
                $lokCounts[$key] = $all->filter(fn($c) => $this->matchesLokasi($c, $key) && $this->matchesFilter($c, $filter))->count();
            }
            $all = $all->filter(fn($c) => $this->matchesLokasi($c, $lokasi))->values();
        }

        if ($q !== '') {
            $needle = Str::upper(preg_replace('/\s+/', '', $q));
            $all = $all->filter(function ($c) use ($needle) {
                // cari juga di SP anggota truk (SP ID, PO, buyer, PIC bisa berbeda)
                $hay = Str::upper(preg_replace('/\s+/', '', collect([$c])->merge($c->members)
                    ->map(fn($r) => implode('|', [$r->contno, $r->nopol, $r->idship, $r->POno, $r->buyer, $r->noseal, $r->pic]))
                    ->implode('|')));
                return Str::contains($hay, $needle);
            });
        }

        // container yang sedang di pintu stuffing: penanda "MIF 1 · Pintu 2" di card
        $doorsReady = $this->doorsReady();
        $activeVisits = $doorsReady ? DB::table(self::STUFFING_TABLE)->where('aktif', 1)->get()->keyBy('contpk') : collect();
        foreach ($all as $c) {
            $c->door = $activeVisits->get($c->contpk);
        }

        $counts = [];
        foreach (array_keys($this->filters()) as $key) {
            $counts[$key] = $all->filter(fn($c) => $this->matchesFilter($c, $key))->count();
        }

        // rincian Sudah keluar: gate out tercatat / dianggap keluar (tiba < assumedOutCutoff()); total tetap di "Sudah keluar"
        $keluar = $filter === 'departed' ? (string) $request->query('keluar', '') : '';
        $keluar = array_key_exists($keluar, self::KELUAR_FILTERS) ? $keluar : '';
        $keluarCounts = [];
        if ($filter === 'departed') {
            $departedAll = $all->filter(fn($c) => $this->matchesFilter($c, 'departed'));
            foreach (array_keys(self::KELUAR_FILTERS) as $key) {
                $keluarCounts[$key] = $departedAll->filter(fn($c) => $this->matchesKeluar($c, $key))->count();
            }
        }

        $containers = $all->filter(fn($c) => $this->matchesFilter($c, $filter) && $this->matchesKeluar($c, $keluar))
            ->sortBy(fn($c) => $c->sort_key)
            ->values();
        $this->attachStuffProgress($containers);
        $this->attachCancelInfo($containers);

        $selected = null;
        if ($request->filled('cont')) {
            $row = $this->containerQuery($ready, false)->where('cont.contpk', (int) $request->query('cont'))->first();
            abort_unless($row, 404, 'Container tidak ditemukan.');
            $selected = $this->decorate($row, $ready);
            // SP anggota truk LCL (mis. dari scan QR stuffing) dibuka lewat SP induk; centang carton tetap SP ini
            $ckPk = (int) $request->query('sp', $selected->contpk);
            $leaderPk = $this->tripLeaderPk($selected);
            if ($leaderPk !== (int) $selected->contpk) {
                $ckPk = $request->filled('sp') ? $ckPk : (int) $selected->contpk;
                $selected = $this->decorate($this->containerQuery($ready, false)->where('cont.contpk', $leaderPk)->first(), $ready);
            }
            $selected->members = $this->tripMembers($selected);
            $this->attachStuffProgress(collect([$selected]));   // progress stuffing di detail tab Container / Truk
            $selected->process_locked = $ready && $selected->arrived_at && !$selected->departed_at && $this->processLocked($selected);
            // tab Muat tetap terbuka untuk security MIF yang sudah pernah memuat container ini (SP gabungan, pindah MIF)
            $selected->load_locked = $selected->process_locked && $this->loadLocked($selected);
            $selected->people_lokasi = $this->securityPos() !== null ? $this->selectedPeopleLokasi($selected) : [];
            $selected->ck = $selected->members->firstWhere('contpk', $ckPk) ?: $selected;
            $selected->noseal = $this->tripSeal($selected);
            // container pengganti: tampilkan container sebelumnya yang ditolak
            $selected->replaced = $ready && !$selected->arrived_at
                ? DB::table(self::HISTORY_TABLE)->where('contpk', $selected->contpk)->orderByDesc('histpk')->first()
                : null;
            $selected->seal_people = $ready ? $this->sealPeople($selected) : [];
            $selected->in_guards = $this->inGuards($selected);
            $selected->out_guards = $this->guardList($selected->out_guard_nrks);
            $selected->arrive_guard = $selected->arrive_guard_nrk ? ($this->guardList([$selected->arrive_guard_nrk])[0] ?? null) : null;
            $selected->stuffing = $doorsReady && $selected->arrived_at ? $this->stuffingState($selected) : null;
            $this->stuffingInfo($selected);
            $selected->op_po = $this->opPoList($selected);   // rincian OP / PO (partials/op-po)
            $selected->people_foto = $this->selectedPeoplePhotos($selected);   // foto petugas di daftar / slot (person-avatar)
            $selected->editor = !empty($selected->gate_edit_userpk)
                ? DB::connection('mysql_akses')->table('user')->where('userpk', $selected->gate_edit_userpk)->value('login')
                : null;
        }
        // mode edit: perbaiki data container yang sudah tercatat tiba / keluar
        $editing = $selected && $ready && $selected->arrived_at && $request->boolean('edit');

        return view('menu.exim-export.security.index', [
            'containers' => $containers,
            'counts'     => $counts,
            'filters'    => $this->filters(),
            'filter'     => $filter,
            'keluar'     => $keluar,
            'keluarFilters' => $filter === 'departed' ? self::KELUAR_FILTERS : [],
            'keluarCounts'  => $keluarCounts,
            'assumedBefore' => Carbon::parse(self::ASSUMED_OUT_BEFORE),
            'assumedDays'   => self::ASSUMED_OUT_DAYS,
            'q'          => $q,
            'selected'   => $selected,
            'editing'    => $editing,
            'ready'      => $ready,
            'missing'    => $ready ? [] : array_values(array_diff(self::GATE_COLUMNS, $this->contColumns())),
            'login'      => Session::get('login'),
            'posMif'     => $this->posMif(),
            'lokasi'     => $lokasi,
            'lokFilters' => $lokReady ? self::LOKASI_FILTERS : [],
            'lokCounts'  => $lokCounts,
            'secPos'     => $this->securityPos(),   // lokasi akun security (hapus / ganti petugas, ownPeople)
            // ikon Pintu di header: pintu terisi / jumlah pintu (pos MIF security, akun lain semua MIF)
            'dockBadge'  => $doorsReady ? $this->dockBadge($activeVisits) : null,
            'contSlots'  => self::CONT_PHOTO_SLOTS,
            'maxVideoSec' => self::MAX_VIDEO_SECONDS,
            'chunkSize'  => self::chunkSize(),
            'checklist'  => self::CHECKLIST,
            'sealSteps'  => self::SEAL_STEPS,
            'sealRoles'  => self::SEAL_PEOPLE,
            'signers'    => self::SIGNERS,
            'signReady'  => $ready && $this->signReady(),
            'stuffReady' => $ready && $this->stuffReady(),
            'outKinds'   => self::OUT_PHOTO_KINDS,
            'outExitKinds' => self::OUT_EXIT_KINDS,
            'outReady'   => $ready && $this->outMediaReady(),
            'maxOutFoto' => self::MAX_OUT_PHOTOS,
            'maxLoaders' => self::MAX_LOADERS,
            'maxGuards'  => self::MAX_GUARDS,
            'inGuardsReady' => $this->inGuardsReady(),
            'checkNoteReady' => $this->checkNoteReady(),
            'truckTypeReady' => $this->truckTypeReady(),
            'truckTypes'  => self::TRUCK_TYPES,
            'truckTypeOther' => self::TRUCK_TYPE_OTHER,
            'cancelReady' => \App\Services\ContCancel::ready(),
            'transits'    => $this->transitList(),   // status "menuju MIF x" di header (partials/transit)
            'outGuardsReady' => $this->outGuardsReady(),
            'arriveReady' => $this->arriveReady(),
            'suggest'    => $selected && $ready ? $this->suggestions() : [],
        ]);
    }

    // ====================================================================
    // Aksi (AJAX / form)
    // ====================================================================

    // simpan data truk, driver & checklist tanpa mencatat kedatangan
    public function draft(Request $request, $contpk)
    {
        $cont = $this->editableCont($contpk);
        $data = $this->validateTruck($request, false);
        $this->ownPeople($cont, $data);

        DB::table('cont')->where('contpk', $cont->contpk)->update($data + [
            'gate_draft_at' => now(),
            'gate_userpk'   => Session::get('userpk'),
        ]);
        $this->syncTrip($cont->contpk);

        return response()->json(['success' => true, 'message' => 'Draft tersimpan.']);
    }

    /**
     * Catat jam tiba aktual saat truk tiba di gerbang (sekali, jam server), data kedatangan dilengkapi setelahnya.
     * Wajib scan ID card / ketik NRK security yang menyatakan container datang (nrk, karyawan HRD aktif).
     * Security itu juga otomatis jadi petugas gate in kalau daftarnya masih kosong.
     */
    public function arrive(Request $request, $contpk)
    {
        abort_unless($this->arriveReady(), 503, 'Kolom jam tiba (gate_arrive_at / gate_arrive_guard) belum ada. Hubungi IT.');
        $cont = $this->editableCont($contpk);
        $v = $request->validate(['nrk' => 'required|string|max:100'], ['nrk.required' => 'Scan ID card / ketik NRK security yang mencatat kedatangan.']);

        if (empty($cont->{self::ARRIVE_COLUMN})) {
            $nrk = $this->normalizeKarid($v['nrk']);
            try {
                $emp = $this->employees([$nrk])[$nrk] ?? null;
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'message' => 'Database HRD tidak bisa diakses. Coba lagi atau hubungi IT.'], 503);
            }
            if (!$emp) {
                return response()->json(['success' => false, 'message' => "NRK {$nrk} tidak terdaftar di HRD."], 422);
            }
            if (!$emp->active) {
                return response()->json(['success' => false, 'message' => "{$emp->nama} (NRK {$nrk}) sudah tidak aktif."], 422);
            }

            $update = [
                self::ARRIVE_COLUMN       => now(),
                self::ARRIVE_GUARD_COLUMN => $emp->karid,
                'gate_draft_at'           => now(),
                'gate_userpk'             => Session::get('userpk'),
            ];
            if ($this->inGuardsReady() && trim((string) ($cont->{self::IN_GUARDS_COLUMN} ?? '')) === '') {
                $update[self::IN_GUARDS_COLUMN] = $emp->karid;
            }
            $this->ownPeople($cont, $update);
            DB::table('cont')->where('contpk', $cont->contpk)->update($update);
            $this->syncTrip($cont->contpk);
            $message = 'Jam tiba tercatat.';
        } else {
            $message = 'Jam tiba sudah tercatat sebelumnya.';
        }

        $row = DB::table('cont')->where('contpk', $cont->contpk)->first([self::ARRIVE_COLUMN, self::ARRIVE_GUARD_COLUMN]);
        $at = Carbon::parse($row->{self::ARRIVE_COLUMN});
        $guard = $row->{self::ARRIVE_GUARD_COLUMN} ? ($this->guardList([$row->{self::ARRIVE_GUARD_COLUMN}])[0] ?? null) : null;

        return response()->json([
            'success' => true,
            'message' => $message,
            'time'    => $at->format('H:i'),
            'date'    => $at->isoFormat('dddd, D MMM YYYY'),
            'guard'   => $guard ? $guard['nama'] . ' · ' . self::personMeta($guard) : null,
        ]);
    }

    // Simpan pemeriksaan: jam gate in (actcontdate) = jam server saat submit
    public function store(Request $request, $contpk)
    {
        $cont = $this->editableCont($contpk);
        $data = $this->validateTruck($request, true);
        $this->ownPeople($cont, $data);

        if (empty($cont->contno) && empty($data['contno']) && !$this->isLcl($cont)) {
            return response()->json(['success' => false, 'message' => 'Data belum lengkap.', 'errors' => ['contno' => ['Isi nomor container sesuai pintu container.']]], 422);
        }

        $errors = $this->completenessErrors($cont, $data);
        if ($errors) {
            // data truk & checklist tetap disimpan sebagai draft supaya tidak hilang
            DB::table('cont')->where('contpk', $cont->contpk)->update($data + ['gate_draft_at' => now()]);
            $this->syncTrip($cont->contpk);
            return response()->json(['success' => false, 'message' => 'Data belum lengkap.', 'errors' => ['media' => $errors]], 422);
        }

        DB::transaction(function () use ($cont, $data) {
            DB::table('cont')->where('contpk', $cont->contpk)->update($data + [
                // jam gate in = jam Simpan pemeriksaan; jam tiba aktual (Catat jam tiba) tetap di gate_arrive_at
                'actcontdate'   => now(),
                'gate_userpk'   => Session::get('userpk'),
                'gate_draft_at' => null,
            ]);
            // truk LCL: jam kedatangan & data truk ikut tercatat di semua SP anggota
            $this->syncTrip($cont->contpk);
        });

        return response()->json([
            'success'  => true,
            'message'  => 'Pemeriksaan tersimpan.',
            'redirect' => route('security.gate.index', ['cont' => $cont->contpk, 'filter' => 'arrived', 'saved' => 1]),
        ]);
    }

    // catat keluar MIF; container yang lulus wajib sudah dipasang seal (VVTT)
    public function checkout(Request $request, $contpk)
    {
        abort_unless($this->gateColumnsReady(), 503, 'Kolom gate pada table cont belum lengkap. Hubungi IT.');

        $cont = $this->truckCont($contpk);
        abort_if(empty($cont->actcontdate), 422, 'Kedatangan container ini belum tercatat.');
        abort_if(!empty($cont->gate_out_at), 422, 'Container ini sudah tercatat keluar.');
        abort_unless($this->signReady(), 503, 'Kolom tanda tangan (gate_signs) belum ada. Hubungi IT.');

        $this->ensureProcessable($cont);
        $data = ['gate_out_at' => now(), 'gate_out_userpk' => Session::get('userpk')];
        // petugas security yang mencatat keluar (scan ID card / cari), wajib kalau kolomnya sudah ada
        if ($this->outGuardsReady()) {
            $data[self::OUT_GUARDS_COLUMN] = $this->validateGuards($request, 'gate_out_guards', true);
        }

        if (!$this->isRejected($cont)) {
            abort_unless($this->stuffReady(), 503, 'Kolom data muat belum ada. Hubungi IT.');
            abort_unless($this->outMediaReady(), 503, 'Kolom dokumentasi keluar (gate_out_media) belum ada. Hubungi IT.');
            $data += $this->validateSeal($request, $cont);
            $data += $this->validateStuffing($request, true, $cont);
            // jam mulai muat (dari action muat finishing) tidak wajib untuk catat keluar
            $this->requireOutMedia($cont);
            $data['gate_out_at'] = $this->exitTime($cont);
        }
        // semua data dicek dulu, baru file tanda tangan disimpan (yang sudah tersimpan lewat Simpan seal tetap dipakai)
        $signs = $this->validateSigns($request, $cont, true);
        $this->ownPeople($cont, $data);
        $data[self::SIGN_COLUMN] = json_encode($this->saveSigns($cont, $signs));

        DB::transaction(function () use ($cont, $data) {
            DB::table('cont')->where('contpk', $cont->contpk)->update($data);
            $this->syncTrip($cont->contpk);
            // container keluar pabrik: pintu stuffing yang masih dipakai otomatis kosong
            $this->closeVisit($cont->contpk, 'keluar', Carbon::parse($data['gate_out_at']));
            $this->closeReceived((int) $cont->contpk, Carbon::parse($data['gate_out_at']));
        });

        return response()->json([
            'success'  => true,
            'message'  => 'Keluar tersimpan.',
            'redirect' => route('security.gate.index', ['cont' => $cont->contpk, 'filter' => 'departed', 'out' => 1]),
        ]);
    }

    // simpan data muat bertahap (jam buka, petugas muat, dst.) sebelum catat keluar
    public function stuffing(Request $request, $contpk)
    {
        abort_unless($this->gateColumnsReady() && $this->stuffReady(), 503, 'Kolom data muat belum ada. Hubungi IT.');
        $cont = $this->truckCont($contpk);
        abort_if(empty($cont->actcontdate), 422, 'Kedatangan container ini belum tercatat.');
        abort_if(!empty($cont->gate_out_at), 422, 'Container ini sudah tercatat keluar. Ubah lewat menu Edit.');
        abort_if($this->isRejected($cont), 422, 'Container tidak lulus pemeriksaan, tidak ada pemuatan.');
        $this->ensureProcessable($cont);

        $data = $this->validateStuffing($request, false, $cont);
        $this->ownPeople($cont, $data);
        DB::table('cont')->where('contpk', $cont->contpk)->update($data);
        $this->syncTrip($cont->contpk);

        return response()->json(['success' => true, 'message' => 'Data muat tersimpan.']);
    }

    // simpan data seal bertahap (langkah VVTT, petugas seal, tanda tangan) sebelum catat keluar;
    // yang belum diisi boleh kosong, kelengkapan dicek saat catat keluar
    public function seal(Request $request, $contpk)
    {
        abort_unless($this->gateColumnsReady() && $this->signReady(), 503, 'Kolom data seal / tanda tangan belum ada. Hubungi IT.');
        $cont = $this->truckCont($contpk);
        abort_if(empty($cont->actcontdate), 422, 'Kedatangan container ini belum tercatat.');
        abort_if(!empty($cont->gate_out_at), 422, 'Container ini sudah tercatat keluar. Ubah lewat menu Edit.');
        abort_if($this->isRejected($cont), 422, 'Container tidak lulus pemeriksaan, tidak ada pemasangan seal.');
        $this->ensureProcessable($cont);

        $data = $this->validateSeal($request, $cont, false);
        $this->ownPeople($cont, $data);
        $signs = $this->saveSigns($cont, $this->validateSigns($request, $cont, false));
        $data[self::SIGN_COLUMN] = $signs ? json_encode($signs) : null;

        DB::table('cont')->where('contpk', $cont->contpk)->update($data);
        $this->syncTrip($cont->contpk);

        return response()->json(['success' => true, 'message' => 'Data seal tersimpan.']);
    }

    // ====================================================================
    // Centang carton oleh security (data di sistem Packing List, lewat API)
    //   Tim stuffing scan/proses carton (cekdate1) -> security centang di sini (cekdate2)
    //   -> carton baru dianggap masuk container (status 6). Lihat Packing List
    //   Api\SecurityCheckController.
    // ====================================================================

    // GET security/gate/{contpk}/cartons : daftar carton container + status centang.
    public function cartons(Request $request, $contpk)
    {
        $cont = DB::table('cont')->where('contpk', (int) $contpk)->first();
        abort_unless($cont, 404, 'Container tidak ditemukan.');
        try {
            $res = \Illuminate\Support\Facades\Http::packing()->timeout(20)
                ->get(rtrim(config('services.packing.url'), '/') . '/api/packing/security/container-cartons', ['contpk' => $cont->contpk, 'exportpk' => $cont->exportpk]);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Sistem Packing List tidak bisa dihubungi.'], 502);
        }
        if (!$res->successful()) {
            return response()->json(['message' => $res->json('message') ?: 'Data carton tidak bisa dimuat dari sistem Packing List.'], 502);
        }
        // Sudah keluar MIF -> centang dikunci (hanya lihat), kecuali dibuka dari mode edit (?edit=1)
        // Dalam perjalanan pindah MIF -> dikunci sampai MIF tujuan menekan Terima kedatangan (transit, lihat ensureNotInTransit)
        // me: akun pos yang login (centang akun lain hanya bisa dilihat); null = boleh membatalkan semua
        // mode edit (?edit=1): centang tidak dikunci lokasi / perjalanan pindah MIF (security MIF mana pun boleh memperbaiki)
        $t = empty($cont->gate_out_at) && !$request->boolean('edit') ? $this->transitVisit($this->doorPk($cont)) : null;
        $transit = null;
        if ($t) {
            $noun = $this->isLcl($cont) ? 'Truk' : 'Container';
            $to = (int) $t->tujuan_mif;
            $transit = [
                'from'        => (int) $t->mif,
                'to'          => $to,
                'can_receive' => $this->posMif() === null || $this->posMif() === $to,
                'message'     => "{$noun} sedang dalam perjalanan pindah dari MIF {$t->mif} ke MIF {$to}. Centang carton terkunci sampai "
                    . ($this->posMif() === $to ? 'Anda menekan Terima kedatangan.' : "security MIF {$to} menekan Terima kedatangan."),
            ];
        }
        return response()->json($res->json() + ['locked' => (!empty($cont->gate_out_at) && !$request->boolean('edit')) || $t !== null,
            'transit' => $transit,
            'me' => $this->posMif() !== null ? $this->posLabel($this->posMif()) : null]);
    }

    // GET security/gate/{contpk}/cartons/detail?key= : isi 1 carton (PO, warna, qty per size).
    public function cartonDetail(Request $request, $contpk)
    {
        $cont = DB::table('cont')->where('contpk', (int) $contpk)->first();
        abort_unless($cont, 404, 'Container tidak ditemukan.');
        try {
            $res = \Illuminate\Support\Facades\Http::packing()->timeout(20)
                ->get(rtrim(config('services.packing.url'), '/') . '/api/packing/security/carton-detail', [
                    'contpk' => $cont->contpk, 'key' => (string) $request->query('key', ''),
                ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Sistem Packing List tidak bisa dihubungi.'], 502);
        }
        return response()->json($res->json() ?? ['message' => 'Detail carton tidak bisa dimuat.'], $res->successful() ? 200 : 422);
    }

    // POST security/gate/{contpk}/cartons : centang / batal centang {keys[] | all=1, checked=1|0}.
    public function checkCartons(Request $request, $contpk)
    {
        $cont = DB::table('cont')->where('contpk', (int) $contpk)->first();
        abort_unless($cont, 404, 'Container tidak ditemukan.');
        abort_if(empty($cont->actcontdate), 422, 'Kedatangan container ini belum tercatat.');
        // sudah keluar: centang hanya bisa diubah lewat mode edit (edit=1)
        abort_if(!empty($cont->gate_out_at) && !$request->boolean('edit'), 422, 'Container ini sudah tercatat keluar. Ubah centang carton lewat menu Edit.');
        // mode edit: security MIF mana pun boleh memperbarui centang tanpa melihat truk sedang di mana (termasuk sudah keluar /
        // dalam perjalanan pindah MIF, mis. carton dari MIF 2 tapi truk dimuat di MIF 1); di luar mode edit hanya
        // security MIF tempat truk berada dan tidak saat pindah MIF
        if (!$request->boolean('edit')) {
            $this->ensureProcessable($cont);
        }
        $v = $request->validate([
            'keys'    => 'nullable|array',
            'keys.*'  => 'string|max:2000',
            'all'     => 'nullable|boolean',
            'checked' => 'required|boolean',
        ]);
        try {
            $res = \Illuminate\Support\Facades\Http::packing()->timeout(30)->acceptJson()
                ->post(rtrim(config('services.packing.url'), '/') . '/api/packing/security/check', [
                    'contpk'  => (int) $cont->contpk,
                    'exportpk' => (int) $cont->exportpk,   // supaya query carton di Packing memakai index
                    'keys'    => $v['keys'] ?? [],
                    'all'     => (bool) ($v['all'] ?? false),
                    'checked' => (bool) $v['checked'],
                    'user'    => (string) Session::get('login'), // dicatat di log aktivitas Packing List
                    // pemilik centang: akun pos security; centang akun lain tidak bisa dibatalkan (kosong = boleh semua)
                    'owner'   => $this->posMif() !== null ? $this->posLabel($this->posMif()) : '',
                ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Sistem Packing List tidak bisa dihubungi. Centang belum tersimpan.'], 502);
        }
        $json = $res->json() ?? [];
        if (!$res->successful()) {
            $msg = $json['message'] ?? 'Centang gagal disimpan.';
            if (!empty($json['skipped'])) {
                $msg .= ' ' . implode('; ', array_slice($json['skipped'], 0, 5));
            }
            return response()->json(['message' => $msg], 422);
        }
        return response()->json($json);
    }

    /**
     * POST security/gate/{contpk}/cancel : batalkan truk / container yang terlanjur masuk area MIF (barang belum ready).
     * Input: gate_cancel_at (jam keluar), gate_cancel_guards[] (scan ID card security), gate_cancel_reason.
     * Truk LCL / container gabungan: seluruh truk & semua SP-nya. Urutan:
     *  1. ditolak kalau ada carton yang shipment-nya sudah terkunci (status 7, Set Complete -> Uncomplete dulu)
     *  2. semua carton dikeluarkan dari truk / container lewat API unload Packing (total SP ikut diperbarui)
     *  3. carton yang sudah stuffing kembali seperti semula: status 6 -> 4, scan stuffing & centang security dikosongkan
     *     (sama dengan Batal stuffing di Packing List)
     *  4. pintu stuffing yang masih terisi ditutup, baris cont ditandai batal (tidak dihapus, lihat ContCancel)
     */
    public function cancelTruck(Request $request, $contpk)
    {
        abort_unless(\App\Services\ContCancel::ready(), 503, 'Kolom pembatalan truk / container (gate_cancel_*) belum ada di table cont. Hubungi IT.');
        $cont = $this->editableCont($contpk, true);
        // cukup sudah tiba (Catat jam tiba) walau belum gate in: EXIM tidak bisa lagi mengubah truk yang sudah tiba
        // (ShipplanController::arrivedEditBlocked), batal kirim lewat sini
        abort_if(empty($cont->actcontdate) && empty($cont->{self::ARRIVE_COLUMN} ?? null), 422, 'Kedatangan truk / container ini belum tercatat.');
        // sudah gate out: hanya bisa dibatalkan kalau keluar kosong (batal muat): tidak ada carton dimuat / dicentang
        if (!empty($cont->gate_out_at)) {
            $tripPk = $this->tripReady() ? (int) ($cont->{self::TRIP_COLUMN} ?? 0) : 0;
            $outConts = $tripPk > 0 ? DB::table('cont')->where(self::TRIP_COLUMN, $tripPk)->get(['contpk', 'exportpk']) : collect([$cont]);
            $loaded = DB::connection('mysql_andon')->table('pack')
                ->whereIn('exportpk', $outConts->pluck('exportpk')->map(fn($x) => (int) $x)->unique()->all())
                ->whereIn('contpk', $outConts->pluck('contpk')->map(fn($x) => (int) $x)->all())
                ->where(fn($q) => $q->whereIn('status', [6, 7])->orWhereNotNull('cekdate1'))->exists();
            abort_if($loaded, 422, 'Truk / container ini sudah tercatat keluar dengan carton yang dimuat / dicentang, tidak bisa dibatalkan.');
        }

        $v = $request->validate([
            'gate_cancel_at'     => 'required|date',
            'gate_cancel_reason' => 'required|string|max:255',
        ], [
            'gate_cancel_at.required'     => 'Isi tanggal & jam keluar.',
            'gate_cancel_at.date'         => 'Tanggal & jam keluar tidak valid.',
            'gate_cancel_reason.required' => 'Tulis alasan truk / container keluar.',
        ]);
        $at = Carbon::parse($v['gate_cancel_at'])->second(0);
        $inAt = Carbon::parse(!empty($cont->{self::ARRIVE_COLUMN} ?? null) ? $cont->{self::ARRIVE_COLUMN} : $cont->actcontdate)->second(0);
        if ($at->gt(now()->addMinute())) {
            throw ValidationException::withMessages(['gate_cancel_at' => ['Jam keluar tidak boleh lebih dari jam sekarang.']]);
        }
        if ($at->lt($inAt)) {
            throw ValidationException::withMessages(['gate_cancel_at' => ['Jam keluar tidak boleh sebelum jam gate in (' . $inAt->isoFormat('D MMM HH:mm') . ').']]);
        }
        $guards = $this->validateGuards($request, 'gate_cancel_guards', true);
        $reason = trim(preg_replace('/\s+/', ' ', $v['gate_cancel_reason']));

        // seluruh truk: SP induk + semua SP di truk yang sama
        $trip = $this->tripReady() ? (int) ($cont->{self::TRIP_COLUMN} ?? 0) : 0;
        $conts = $trip > 0
            ? DB::table('cont')->where(self::TRIP_COLUMN, $trip)->whereNull(\App\Services\ContCancel::COLUMN)->get(['contpk', 'exportpk'])
            : collect([$cont]);
        $pks = $conts->pluck('contpk')->map(fn($x) => (int) $x)->all();
        $exps = $conts->pluck('exportpk')->map(fn($x) => (int) $x)->unique()->values()->all();
        $idships = collect($exps)->map(fn($x) => 'SP' . str_pad($x, 4, '0', STR_PAD_LEFT))->implode(', ');

        $andon = DB::connection('mysql_andon');
        $packs = $andon->table('pack')->whereIn('exportpk', $exps)->whereIn('contpk', $pks)
            ->get(['packpk', 'exportpk', 'contpk', 'carton', 'status', 'bundlepk', 'cekdate1']);
        $locked = $packs->filter(fn($p) => (int) $p->status === 7);
        if ($locked->isNotEmpty()) {
            throw ValidationException::withMessages(['gate_cancel_reason' => [$locked->pluck('carton')->unique()->count()
                . ' carton shipment-nya sudah terkunci (Set Complete). Minta EXIM Uncomplete shipment ' . $idships . ' dulu.']]);
        }

        // 2. semua carton keluar dari truk / container dulu (API unload Packing, sama dengan tombol Unload EXIM):
        //    gagal -> belum ada yang berubah, truk / container belum dibatalkan
        foreach ($packs->groupBy(fn($p) => $p->exportpk . '#' . $p->contpk) as $g) {
            $err = $this->unloadViaPacking((int) $g->first()->exportpk, (int) $g->first()->contpk, $g->pluck('packpk')->map(fn($x) => (int) $x)->all());
            if ($err) {
                return response()->json(['success' => false, 'message' => 'Gagal mengeluarkan carton dari truk / container: ' . $err
                    . ' Truk / container belum dibatalkan, coba lagi.'], 502);
            }
        }

        // pengaman: API Packing bisa memakai database lain (mis. server uji) -> carton di database ini masih di container
        $left = $packs->isEmpty() ? 0 : $andon->table('pack')->whereIn('exportpk', $exps)->whereIn('contpk', $pks)->count();
        if ($left > 0) {
            return response()->json(['success' => false, 'message' => "{$left} baris carton masih tercatat di truk / container setelah unload "
                . '(database sistem Packing List berbeda dengan EXIM?). Truk / container belum dibatalkan, hubungi IT.'], 502);
        }

        // 3. carton yang sudah stuffing kembali seperti semula (Batal stuffing Packing List: 6 -> 4, scan & ceklis dikosongkan)
        $stuffed = $packs->filter(fn($p) => (int) $p->status === 6 || !empty($p->cekdate1));
        if ($stuffed->isNotEmpty()) {
            $andon->transaction(function () use ($andon, $stuffed) {
                foreach ($stuffed->pluck('packpk')->chunk(1000) as $chunk) {
                    $andon->table('pack')->whereIn('packpk', $chunk->all())->where('status', '<', 7)
                        ->update(['status' => DB::raw('CASE WHEN status = 6 THEN 4 ELSE status END'), 'datescan' => null, 'cekdate1' => null, 'cekdate2' => null]);
                }
                $bundles = $stuffed->pluck('bundlepk')->filter()->unique()->values();
                if ($bundles->isNotEmpty()) {
                    $andon->table('carton_bundle')->whereIn('bundlepk', $bundles->all())->update(['datescan' => null, 'cekdate1' => null, 'cekdate2' => null]);
                }
            });
        }

        // 4. pintu stuffing ditutup, container ditandai batal
        DB::transaction(function () use ($pks, $at, $reason, $guards) {
            foreach ($pks as $pk) {
                $this->closeVisit($pk, 'keluar', $at, ['catatan' => mb_substr('Truk / container batal: ' . $reason, 0, 255)]);
                $this->closeReceived($pk, $at);
            }
            DB::table('cont')->whereIn('contpk', $pks)->update([
                'gate_cancel_at'      => $at->format('Y-m-d H:i:00'),
                'gate_cancel_reason'  => $reason,
                'gate_cancel_guard'   => $guards,
                'gate_cancel_userpk'  => Session::get('userpk'),
                'gate_cancel_created' => now(),
            ]);
        });

        $ctn = $packs->map(fn($p) => !empty($p->bundlepk) ? 'b' . $p->bundlepk : $p->contpk . '|' . $p->carton)->unique()->count();
        return response()->json([
            'success'  => true,
            'message'  => "Truk / container {$idships} dibatalkan." . ($packs->isNotEmpty() ? " {$ctn} carton dikeluarkan dari container." : ''),
            'redirect' => route('security.gate.index', ['filter' => 'arrived', 'cancelled' => 1]),
        ]);
    }

    // unload carton lewat API Packing (sama dengan ShipplanController::callUnloadApi), total shipment ikut diperbarui; null = berhasil
    protected function unloadViaPacking(int $exportpk, int $contpk, array $packpks): ?string
    {
        if (!$packpks) {
            return null;
        }
        try {
            $res = \Illuminate\Support\Facades\Http::packing()->timeout(60)->acceptJson()
                ->post(rtrim((string) config('services.packing.url'), '/') . '/api/packing/unload-carton-from-container',
                    ['packpk' => $packpks, 'exportpk' => $exportpk, 'contpk' => $contpk]);
        } catch (\Throwable $e) {
            return 'Sistem Packing List tidak bisa dihubungi.';
        }
        $body = $res->json() ?: [];
        if (!$res->successful()) {
            return $body['message'] ?? ('HTTP ' . $res->status());
        }
        if (isset($body['totqty'], $body['totctn'])) {
            DB::table('export')->where('exportpk', $exportpk)->update(array_intersect_key($body, array_flip(['totqty', 'totnw', 'totgw', 'totvol', 'totctn'])));
        }
        return null;
    }

    /**
     * Perbaiki data container yang sudah tercatat tiba / keluar (salah input).
     * Jam kedatangan & jam keluar tidak berubah; foto/video langsung tersimpan lewat upload().
     * Setelah truk keluar, hasil pemeriksaan dikunci dan data seal ikut bisa diperbaiki.
     */
    public function update(Request $request, $contpk)
    {
        $cont = $this->editableCont($contpk, true);
        abort_if(empty($cont->actcontdate), 422, 'Kedatangan container ini belum tercatat.');

        // truk sudah keluar: data tab Muat (lengkap, seperti saat catat keluar) & jam tiba di pelabuhan / bandara
        // (gate_port_at) yang disimpan; seal & lainnya terkunci, foto & video lewat upload
        if (!empty($cont->gate_out_at)) {
            $withLoad = !$this->isRejected($cont) && $this->stuffReady() && $request->has('gate_lokasi');
            $update = $withLoad ? $this->validateStuffing($request, true, $cont) : [];
            $v = $request->validate(['gate_port_at' => 'nullable|date'], ['gate_port_at.date' => 'Jam tiba di pelabuhan tidak valid.']);
            $port = !empty($v['gate_port_at']) ? Carbon::parse($v['gate_port_at'])->second(0) : null;
            if ($port && $port->gt(now()->addMinute())) {
                throw ValidationException::withMessages(['gate_port_at' => ['Jam tiba di pelabuhan tidak boleh lebih dari jam sekarang.']]);
            }
            if ($port && $port->lt(Carbon::parse($cont->gate_out_at)->second(0))) {
                throw ValidationException::withMessages(['gate_port_at' => ['Jam tiba di pelabuhan tidak boleh sebelum jam keluar (' . Carbon::parse($cont->gate_out_at)->isoFormat('D MMM HH:mm') . ').']]);
            }
            if ($withLoad && !empty($update['gate_open_at']) && $update['gate_open_at'] > Carbon::parse($cont->gate_out_at)->format('Y-m-d H:i:00')) {
                throw ValidationException::withMessages(['gate_open_at' => ['Jam buka container tidak boleh setelah jam keluar (' . Carbon::parse($cont->gate_out_at)->isoFormat('D MMM HH:mm') . ').']]);
            }
            $update['gate_port_at'] = $port ? $port->format('Y-m-d H:i:00') : null;
            // petugas security gate out tetap bisa diganti (minimal 1, sama seperti saat Catat keluar)
            $withOutGuards = $this->outGuardsReady() && $request->boolean('gate_out_guards_sent');
            if ($withOutGuards) {
                $update[self::OUT_GUARDS_COLUMN] = $this->validateGuards($request, 'gate_out_guards', true);
            }
            if ($withLoad || $withOutGuards) {
                $this->ownPeople($cont, $update);
            }
            if ($this->editColumnsReady()) {
                $update += ['gate_edit_at' => now(), 'gate_edit_userpk' => Session::get('userpk')];
            }
            DB::table('cont')->where('contpk', $cont->contpk)->update($update);
            $this->syncTrip($cont->contpk);
            return response()->json([
                'success'  => true,
                'message'  => 'Perubahan tersimpan.',
                'redirect' => route('security.gate.index', ['cont' => $cont->contpk, 'filter' => 'departed', 'edited' => 1]),
            ]);
        }
        $data = $this->validateTruck($request, true, false);
        $departed = false;
        // tab Muat / Seal di mode edit (process-input): disimpan bertahap seperti Simpan draft (boleh belum lengkap)
        // muat & seal: hanya security MIF tempat container berada, tidak saat dalam perjalanan pindah MIF
        if (!$this->isRejected($cont)) {
            // muat: juga security MIF yang sudah pernah memuat container ini (SP gabungan, setelah pindah MIF)
            if ($this->stuffReady() && $request->has('gate_lokasi') && !$this->loadLocked($cont)) {
                $data += $this->validateStuffing($request, false, $cont);
            }
            if ($request->has('gate_seal_receiver_nrk') && !$this->processLocked($cont)) {
                $data += $this->validateSeal($request, $cont, false);
            }
        }
        $signImages = $this->signReady() && !$this->processLocked($cont) ? $this->validateSigns($request, $cont, false) : [];

        $errors = $this->completenessErrors($cont, $data);
        if ($errors) {
            return response()->json(['success' => false, 'message' => 'Data belum lengkap.', 'errors' => ['media' => $errors]], 422);
        }

        $this->ownPeople($cont, $data);
        if ($signImages) {
            $data[self::SIGN_COLUMN] = json_encode($this->saveSigns($cont, $signImages));
        }
        if ($this->editColumnsReady()) {
            $data += ['gate_edit_at' => now(), 'gate_edit_userpk' => Session::get('userpk')];
        }
        DB::table('cont')->where('contpk', $cont->contpk)->update($data);
        $this->syncTrip($cont->contpk);

        return response()->json([
            'success'  => true,
            'message'  => 'Perubahan tersimpan.',
            'redirect' => route('security.gate.index', ['cont' => $cont->contpk, 'filter' => $departed ? 'departed' : 'arrived', 'edited' => 1]),
        ]);
    }

    // ====================================================================
    // Tes koneksi (ikon WiFi di header): bedakan upload lambat karena WiFi atau server.
    // server_ms = lama Laravel memproses request (sejak LARAVEL_START, setelah body request selesai diterima PHP),
    // jadi sisa waktu yang diukur perangkat = waktu jaringan.
    // ====================================================================

    protected function serverMs(): int
    {
        return (int) round((microtime(true) - (defined('LARAVEL_START') ? LARAVEL_START : microtime(true))) * 1000);
    }

    // GET security/gate/net-test/ping (?info=1: sekalian info perangkat & server untuk laporan tes)
    public function netPing(Request $request)
    {
        $out = ['ok' => true];
        if ($request->boolean('info')) {
            $out['info'] = $this->netServerInfo($request);
        }
        $out['server_ms'] = $this->serverMs();
        return response()->json($out)->header('Cache-Control', 'no-store');
    }

    // info server untuk laporan Tes koneksi (semua dibaca aman: gagal = '-')
    protected function netServerInfo(Request $request): array
    {
        $mem = [];
        foreach (@file('/proc/meminfo') ?: [] as $line) {
            if (preg_match('/^(MemTotal|MemAvailable|SwapTotal|SwapFree):\s+(\d+)/', $line, $m)) {
                $mem[$m[1]] = (int) round($m[2] / 1024);   // MB
            }
        }
        $cpuModel = null;
        $cores = 0;
        foreach (@file('/proc/cpuinfo') ?: [] as $line) {
            if (strpos($line, 'processor') === 0) $cores++;
            if (!$cpuModel && preg_match('/^model name\s*:\s*(.+)$/', $line, $m)) $cpuModel = trim($m[1]);
        }
        $uptime = (int) (explode(' ', (string) @file_get_contents('/proc/uptime'))[0] ?? 0);
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : null;
        $disk = storage_path();
        $diskFree = @disk_free_space($disk);
        $diskTotal = @disk_total_space($disk);
        // waktu respons database (query ringan), ms
        $dbPing = function (string $conn) {
            try {
                $t = microtime(true);
                DB::connection($conn)->select('SELECT 1');
                return round((microtime(true) - $t) * 1000, 1);
            } catch (\Throwable $e) {
                return null;
            }
        };
        $apache = (int) trim((string) @shell_exec('pgrep -c apache2 2>/dev/null'));

        return [
            'client_ip'    => $request->ip(),
            'login'        => Session::get('login'),
            'server_host'  => gethostname() ?: '-',
            'server_ip'    => $request->server('SERVER_ADDR'),
            'server_time'  => now()->format('Y-m-d H:i:s'),
            'server_epoch' => (int) round(microtime(true) * 1000),
            'timezone'     => config('app.timezone'),
            'os'           => php_uname('s') . ' ' . php_uname('r'),
            'uptime_sec'   => $uptime ?: null,
            'cpu_model'    => $cpuModel,
            'cpu'          => $cores ?: null,
            'load'         => $load ? array_map(fn($x) => round($x, 2), $load) : null,
            'mem_total'    => $mem['MemTotal'] ?? null,
            'mem_avail'    => $mem['MemAvailable'] ?? null,
            'swap_total'   => $mem['SwapTotal'] ?? null,
            'swap_used'    => isset($mem['SwapTotal'], $mem['SwapFree']) ? $mem['SwapTotal'] - $mem['SwapFree'] : null,
            'disk_free'    => $diskFree ? (int) round($diskFree / 1073741824) : null,    // GB
            'disk_total'   => $diskTotal ? (int) round($diskTotal / 1073741824) : null,
            'web_server'   => (string) ($request->server('SERVER_SOFTWARE') ?: '-'),
            'apache_procs' => $apache ?: null,
            'php'          => PHP_VERSION,
            'sapi'         => PHP_SAPI,
            'memory_limit' => ini_get('memory_limit'),
            'max_exec'     => ini_get('max_execution_time'),
            'upload_max'   => ini_get('upload_max_filesize'),
            'post_max'     => ini_get('post_max_size'),
            'opcache'      => function_exists('opcache_get_status') && @opcache_get_status(false) ? 'aktif' : 'tidak aktif',
            'laravel'      => app()->version(),
            'app_env'      => config('app.env') . (config('app.debug') ? ' · debug' : ''),
            'db_exim_ms'   => $dbPing(config('database.default')),
            'db_andon_ms'  => $dbPing('mysql_andon'),
            'chunk_mb'     => round(self::chunkSize() / 1048576, 1),
        ];
    }

    // POST security/gate/net-test/upload (chunk = data uji, sama seperti potongan upload foto / video; tidak disimpan)
    public function netUpload(Request $request)
    {
        $file = $request->file('chunk');
        return response()->json([
            'ok'        => (bool) $file,
            'bytes'     => $file ? $file->getSize() : 0,
            'server_ms' => $this->serverMs(),
        ])->header('Cache-Control', 'no-store');
    }

    // GET security/gate/net-test/download?mb=4 : data acak (tidak bisa dikompres), maks 8 MB
    public function netDownload(Request $request)
    {
        $bytes = max(1, min(8, (int) $request->query('mb', 4))) * 1024 * 1024;
        return response()->stream(function () use ($bytes) {
            $block = random_bytes(64 * 1024);
            for ($sent = 0; $sent < $bytes; $sent += strlen($block)) {
                echo $block;
                flush();
            }
        }, 200, [
            'Content-Type'      => 'application/octet-stream',
            'Content-Length'    => $bytes,
            'Cache-Control'     => 'no-store',
            'Content-Encoding'  => 'identity',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    const NET_TEST_FILE = 'net-tests.json';   // storage/app, riwayat tes koneksi (maks 1000 terakhir)

    /**
     * POST security/gate/net-test/result : hasil tes dicatat (log Laravel + storage/app/net-tests.json) lalu dikembalikan
     * perbandingan: riwayat perangkat ini (IP sama, 5 terakhir) & median perangkat lain hari ini.
     */
    public function netResult(Request $request)
    {
        $v = $request->validate([
            'latency_ms' => 'nullable|numeric', 'upload_mbps' => 'nullable|numeric', 'download_mbps' => 'nullable|numeric',
            'server_ms'  => 'nullable|numeric', 'jitter_ms' => 'nullable|numeric', 'verdict' => 'nullable|string|max:40',
            'conn'       => 'nullable|string|max:60',
            'device'     => 'nullable|string|max:120',
        ]);
        $row = array_map(fn($x) => is_numeric($x) ? round((float) $x, 1) : $x, $v) + [
            'at' => now()->format('Y-m-d H:i:s'), 'login' => Session::get('login'), 'ip' => $request->ip(),
            'agent' => Str::limit((string) $request->userAgent(), 160),
        ];
        \Illuminate\Support\Facades\Log::info('Security Gate tes koneksi', $row);

        // riwayat di file JSON (dikunci saat tulis supaya beberapa tablet tidak saling menimpa)
        $path = storage_path('app/' . self::NET_TEST_FILE);
        $rows = [];
        if ($fh = @fopen($path, 'c+')) {
            flock($fh, LOCK_EX);
            $rows = json_decode(stream_get_contents($fh) ?: '[]', true) ?: [];
            $rows[] = $row;
            $rows = array_slice($rows, -1000);
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode($rows));
            flock($fh, LOCK_UN);
            fclose($fh);
        }

        $rows = collect($rows);
        $mine = $rows->where('ip', $row['ip'])->reverse()->slice(1, 5)->values();   // tanpa tes ini
        $today = now()->toDateString();
        $others = $rows->filter(fn($r) => $r['ip'] !== $row['ip'] && Str::startsWith($r['at'] ?? '', $today))
            ->groupBy('ip')->map(fn($g, $ip) => [
                'ip'          => $ip,
                'tests'       => $g->count(),
                'upload_mbps' => round($g->pluck('upload_mbps')->filter(fn($x) => $x !== null)->median() ?? 0, 1),
                'latency_ms'  => round($g->pluck('latency_ms')->filter(fn($x) => $x !== null)->median() ?? 0, 1),
                'last'        => substr($g->last()['at'] ?? '', 11, 5),
                'device'      => $g->last()['device'] ?? null,
            ])->values();

        return response()->json(['ok' => true, 'history' => $mine, 'others' => $others]);
    }

    // data karyawan dari hasil scan ID card (QR berisi karid / NRK)
    // scan ID card / ketik NRK: HRD dulu, lalu harian lepas (hl=1, khusus petugas muat)
    /**
     * Baca SIM (OCR Tesseract, App\Services\SimOcr) untuk dialog Foto SIM driver: dari foto yang baru diambil (foto,
     * belum disimpan) atau foto identitas yang sudah tersimpan. Hasil hanya usulan; security memeriksa sebelum menyimpan.
     */
    public function ocrSim(Request $request, $contpk)
    {
        $cont = DB::table('cont')->where('contpk', (int) $contpk)->first(['contpk', 'gate_foto_id']);
        abort_unless($cont, 404, 'Container tidak ditemukan.');
        if (!SimOcr::available()) {
            return response()->json(['success' => false, 'message' => 'Pembaca SIM (OCR) belum tersedia di server.'], 503);
        }
        if ($request->hasFile('foto')) {
            $request->validate(['foto' => 'file|image|max:15360'], ['foto.image' => 'File bukan foto.', 'foto.max' => 'Foto terlalu besar (maks 15 MB).']);
            $path = $request->file('foto')->getRealPath();
        } else {
            $file = (string) $cont->gate_foto_id;
            $path = $this->mediaFolder($cont->contpk) . '/' . $file;
            if ($file === '' || basename($file) !== $file || !is_file($path)) {
                return response()->json(['success' => false, 'message' => 'Foto identitas driver belum ada.'], 422);
            }
        }
        try {
            $r = SimOcr::read($path);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Foto SIM tidak bisa dibaca. Isi data driver manual.'], 422);
        }

        return response()->json([
            'success' => true,
            'nama'    => $r['nama'],
            'sim_no'  => $r['sim_no'],
            'sim_exp' => $r['sim_exp'],
            'found'   => count(array_filter([$r['nama'], $r['sim_no'], $r['sim_exp']])),
        ]);
    }

    public function employee(Request $request)
    {
        $v = $request->validate(['karid' => 'required|string|max:100'], ['karid.required' => 'NRK kosong. Scan ulang ID card.']);
        $karid = $this->normalizeKarid($v['karid']);
        $withHl = $request->boolean('hl');

        try {
            $emp = $this->employees([$karid])[$karid] ?? null;
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Database HRD tidak bisa diakses. Coba lagi atau hubungi IT.'], 503);
        }
        if (!$emp && $withHl) {
            try {
                $emp = $this->employeesHl([$karid])[$karid] ?? null;
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'message' => "NRK {$karid} tidak ada di HRD, dan database harian lepas tidak bisa diakses. Hubungi IT."], 503);
            }
        }
        if (!$emp) {
            return response()->json(['success' => false, 'message' => "NRK {$karid} tidak terdaftar di HRD" . ($withHl ? ' maupun harian lepas.' : '.')], 404);
        }
        if (!$emp->active) {
            return response()->json(['success' => false, 'message' => "{$emp->nama} (NRK {$karid}) sudah tidak aktif."], 422);
        }

        return response()->json(['success' => true, 'employee' => $this->employeePayload($emp)]);
    }

    /**
     * Cari karyawan aktif per nama / NRK untuk petugas tanpa ID card (min. 2 huruf, maks. 15 per sumber).
     * hl=1: ikut cari karyawan harian lepas. Database hl mati: hasil HRD tetap dikirim + peringatan.
     */
    public function employeeSearch(Request $request)
    {
        $q = trim(preg_replace('/\s+/', ' ', (string) $request->query('q', '')));
        if (mb_strlen($q) < 2) {
            return response()->json(['success' => true, 'results' => [], 'warning' => null]);
        }

        $results = [];
        $warning = null;
        try {
            $results = $this->searchEmployees('mysql_hrd', $q, 'hrd');
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Database HRD tidak bisa diakses. Coba lagi atau hubungi IT.'], 503);
        }
        if ($request->boolean('hl')) {
            try {
                $results = array_merge($results, $this->searchEmployees('mysql_hl', $q, 'hl'));
            } catch (\Throwable $e) {
                $warning = 'Data karyawan harian lepas tidak bisa diakses, hasil hanya dari HRD.';
            }
        }

        return response()->json([
            'success' => true,
            'results' => array_map(fn($e) => $this->employeePayload($e), $results),
            'warning' => $warning,
        ]);
    }

    protected function searchEmployees(string $conn, string $q, string $src): array
    {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        return $this->karQuery($conn)
            ->where('kar.aktif', 0)
            ->where(fn($w) => $w->where('kar.nama', 'like', $like)->orWhere('kar.karid', 'like', $like))
            ->orderBy('kar.nama')
            ->limit(15)
            ->get()
            ->map(fn($e) => $this->employeeRow($e, $src))
            ->all();
    }

    protected function employeePayload($emp): array
    {
        return [
            'karid' => $emp->karid,
            'nama'  => $emp->nama,
            'depnm' => $emp->depnm,
            'src'   => $emp->src,
            'token' => ($emp->src === 'hl' ? 'hl:' : '') . $emp->karid,
            'foto'  => $emp->foto ?? null,   // URL foto HRD (null: harian lepas / tanpa foto)
        ];
    }

    // nilai input daftar petugas (lihat PEOPLE_SOURCES)
    public static function personToken(array $p): string
    {
        return (($p['src'] ?? 'hrd') === 'hl' ? 'hl:' : '') . $p['karid'];
    }

    // keterangan di bawah nama petugas: NRK · department (HRD & harian lepas sama)
    public static function personMeta(array $p): string
    {
        return 'NRK ' . $p['karid'] . (!empty($p['depnm']) ? ' · ' . $p['depnm'] : '');
    }

    /**
     * Upload bertahap (chunk 1 MB) untuk foto identitas, foto container, dan video.
     * Client mengirim potongan berurutan dengan upload_id yang sama; potongan
     * terakhir memindahkan file ke public/upload/gate/{contpk} dan mengisi kolom cont.
     */
    public function upload(Request $request, $contpk)
    {
        $cont = $this->editableCont($contpk, true);

        $v = $request->validate([
            'kind'      => 'required|in:id,cont,video,' . implode(',', array_keys(self::OUT_PHOTO_KINDS)) . ',out_video',
            'slot'      => 'required_if:kind,cont|nullable|in:' . implode(',', array_keys(self::CONT_PHOTO_SLOTS)),
            'upload_id' => 'required|regex:/^[a-z0-9]{12,40}$/',
            'index'     => 'required|integer|min:0',
            // total diketahui (upload biasa), atau tanpa total & last=1 di potongan penutup (video diunggah sambil dikompres)
            'total'     => 'nullable|integer|min:1|max:' . (int) ceil(self::MAX_VIDEO_BYTES / (256 * 1024)),
            'last'      => 'nullable|boolean',
            'offset'    => 'nullable|integer|min:0|max:' . self::MAX_VIDEO_BYTES,
            'chunk'     => 'required_unless:last,1|nullable|file|max:' . (int) (self::chunkSize() / 1024 + 64),
        ]);
        $isLast = !empty($v['last']) || (!empty($v['total']) && (int) $v['index'] + 1 >= (int) $v['total']);

        $kind = $v['kind'];
        $isOut = Str::startsWith($kind, 'out_');
        $isVideo = in_array($kind, ['video', 'out_video'], true);
        if ($isOut) {
            $this->checkOutMediaAllowed($cont);
            if (empty($cont->gate_out_at) && (int) $v['index'] === 0) {   // cukup dicek di potongan pertama
                $this->ensureProcessable($cont);
            }
            if (!$isVideo && (int) $v['index'] === 0 && count($this->outMedia($cont)[$kind]) >= self::MAX_OUT_PHOTOS) {
                return response()->json(['success' => false, 'message' => 'Maksimal ' . self::MAX_OUT_PHOTOS . ' foto ' . Str::lower(self::OUT_PHOTO_KINDS[$kind][0]) . '. Hapus salah satu dulu.'], 422);
            }
        }

        $dir = storage_path('app/gate-chunks');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $part = "{$dir}/{$cont->contpk}_{$v['upload_id']}.part";

        // potongan ditulis di posisi byte-nya (offset): potongan yang dikirim ulang (koneksi putus, dicoba ulang
        // perangkat) menimpa dirinya sendiri, tidak dobel. Tanpa offset (halaman lama): disambung di akhir file.
        $size = file_exists($part) ? filesize($part) : 0;
        $offset = isset($v['offset']) ? (int) $v['offset'] : ((int) $v['index'] === 0 ? 0 : $size);
        if ((int) $v['index'] > 0 && (!file_exists($part) || $offset > $size)) {
            return response()->json(['success' => false, 'message' => 'Upload terputus. Ulangi pengambilan.'], 422);
        }
        $fh = fopen($part, 'c');
        flock($fh, LOCK_EX);
        ftruncate($fh, $offset);
        fseek($fh, $offset);
        if ($request->hasFile('chunk')) {   // potongan penutup video (last=1) boleh kosong
            $in = fopen($request->file('chunk')->getRealPath(), 'rb');
            stream_copy_to_stream($in, $fh);
            fclose($in);
        }
        fflush($fh);
        flock($fh, LOCK_UN);
        fclose($fh);
        clearstatcache(true, $part);

        $limit = $isVideo ? self::MAX_VIDEO_BYTES : self::MAX_FOTO_BYTES;
        if (filesize($part) > $limit) {
            @unlink($part);
            return response()->json(['success' => false, 'message' => 'Ukuran file melebihi ' . round($limit / 1048576) . ' MB.'], 422);
        }

        if (!$isLast) {
            return response()->json(['success' => true, 'done' => false]);
        }

        // potongan terakhir: cek jenis file dari isinya, bukan dari nama
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($part) ?: '';
        $allowed = $isVideo
            ? ['video/mp4' => 'mp4', 'video/quicktime' => 'mov', 'video/webm' => 'webm', 'video/3gpp' => '3gp', 'video/x-matroska' => 'mkv']
            : ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime])) {
            @unlink($part);
            return response()->json(['success' => false, 'message' => $isVideo ? 'File harus berupa video.' : 'File harus berupa foto (JPG/PNG).'], 422);
        }

        // foto yang tidak terkompres di perangkat (terlalu besar) dikecilkan di sini
        if (!$isVideo) {
            $ext = $this->compactImage($part, $mime) ?: $allowed[$mime];
        } else {
            $ext = $allowed[$mime];
        }

        $folder = $this->mediaFolder($cont->contpk);
        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }
        $prefix = $kind === 'cont' ? 'cont_' . $v['slot'] : $kind;
        $filename = $prefix . '_' . date('YmdHis') . '_' . Str::lower(Str::random(6)) . '.' . $ext;
        rename($part, "{$folder}/{$filename}");

        // dibaca ulang dengan kunci: beberapa foto bisa selesai diunggah bersamaan
        DB::transaction(function () use ($cont, $kind, $isOut, $isVideo, $filename, $v) {
            $cont = DB::table('cont')->where('contpk', $cont->contpk)->lockForUpdate()->first();

            // container yang sudah tiba (mode edit) bukan draft lagi; dokumentasi keluar baru dihitung
            // sebagai edit kalau truk sudah keluar
            $edited = $this->editColumnsReady() && (!$isOut || !empty($cont->gate_out_at))
                ? ['gate_edit_at' => now(), 'gate_edit_userpk' => Session::get('userpk')] : [];
            $update = empty($cont->actcontdate) ? ['gate_draft_at' => now(), 'gate_userpk' => Session::get('userpk')] : $edited;
            if ($isOut) {
                $media = $this->outMedia($cont);
                if ($isVideo) {
                    $this->deleteMedia($cont->contpk, $media['out_video']);
                    $media['out_video'] = $filename;
                } else {
                    $media[$kind][] = $filename;
                }
                // foto container keluar = jam keluar, foto seal terpasang = jam tutup container;
                // setelah truk keluar jam tidak berubah lagi
                if ($kind === 'out_exit' && empty($cont->gate_out_at)) {
                    $media['out_exit_at'] = now()->toDateTimeString();
                }
                if ($kind === 'out_seal' && empty($cont->gate_out_at) && $this->stuffReady()) {
                    $update['gate_close_at'] = now()->format('Y-m-d H:i:00');
                }
                $update[self::OUT_MEDIA_COLUMN] = json_encode($media);
            } elseif ($kind === 'id') {
                $this->deleteMedia($cont->contpk, $cont->gate_foto_id);
                $update['gate_foto_id'] = $filename;
            } elseif ($kind === 'video') {
                $this->deleteMedia($cont->contpk, $cont->gate_video);
                $update['gate_video'] = $filename;
            } else {
                $photos = $this->contPhotos($cont);
                $this->deleteMedia($cont->contpk, $photos[$v['slot']]);
                $photos[$v['slot']] = $filename;
                $update['gate_foto_cont'] = $this->encodeContPhotos($photos);
            }
            DB::table('cont')->where('contpk', $cont->contpk)->update($update);
            $this->syncTrip($cont->contpk);
        });

        return response()->json(['success' => true, 'done' => true] + $this->mediaPayload($cont->contpk));
    }

    public function deleteFoto(Request $request, $contpk)
    {
        $cont = $this->editableCont($contpk, true);
        $v = $request->validate(['kind' => 'required|in:id,cont,video,' . implode(',', array_keys(self::OUT_PHOTO_KINDS)) . ',out_video', 'file' => 'nullable|string']);

        if (Str::startsWith($v['kind'], 'out_')) {
            return $this->deleteOutMedia($cont, $v['kind'], $v['file'] ?? null);
        }

        // data yang sudah tersimpan tidak boleh kurang dari syarat minimal;
        // foto 5 sisi container hanya diganti (ambil ulang), yang bisa dihapus hanya foto lama
        if (!empty($cont->actcontdate)) {
            if ($v['kind'] !== 'cont') {
                return response()->json(['success' => false, 'message' => 'Foto identitas dan video hanya bisa diganti, tidak bisa dihapus.'], 422);
            }
            if ($this->contPhotosMissing($cont) && count($this->contPhotos($cont)['lama']) <= self::MIN_FOTO_LAMA) {
                return response()->json(['success' => false, 'message' => 'Foto lama masih dipakai sebagai bukti. Lengkapi foto 5 sisi container dulu, baru hapus.'], 422);
            }
        }

        $update = [];
        if ($v['kind'] === 'id') {
            $this->deleteMedia($cont->contpk, $cont->gate_foto_id);
            $update['gate_foto_id'] = null;
        } elseif ($v['kind'] === 'video') {
            $this->deleteMedia($cont->contpk, $cont->gate_video);
            $update['gate_video'] = null;
        } else {
            $photos = $this->contPhotos($cont);
            if (in_array($v['file'], $photos['lama'], true)) {
                $this->deleteMedia($cont->contpk, $v['file']);
                $photos['lama'] = array_values(array_diff($photos['lama'], [$v['file']]));
            }
            $update['gate_foto_cont'] = $this->encodeContPhotos($photos);
        }
        DB::table('cont')->where('contpk', $cont->contpk)->update($update);
        $this->syncTrip($cont->contpk);

        return response()->json(['success' => true] + $this->mediaPayload($cont->contpk));
    }

    // ====================================================================
    // Helper
    // ====================================================================

    // kolom gate_* dibuat manual di database; selama belum lengkap, form tidak bisa dipakai
    // daftar kolom table cont, di-cache 10 menit (dipakai tiap request, termasuk tiap potongan upload)
    protected function contColumns(): array
    {
        static $cols = null;
        return $cols ?? ($cols = self::cached('gate:cont-columns', fn() => Schema::getColumnListing('cont')));
    }

    /**
     * Cache metadata tabel 10 menit. File cache bisa milik user lain (web www-data vs cron / CLI): gagal baca / tulis
     * -> langsung hitung, tidak menggagalkan request.
     */
    public static function cached(string $key, \Closure $fn)
    {
        try {
            return Cache::remember($key, 600, $fn);
        } catch (\Throwable $e) {
            return $fn();
        }
    }

    // ukuran potongan upload: 2 MB, atau lebih kecil kalau upload_max_filesize / post_max_size server lebih kecil
    public static function chunkSize(): int
    {
        $bytes = function ($v) {
            $v = trim((string) $v);
            $n = (float) $v;
            switch (strtolower(substr($v, -1))) {
                case 'g': $n *= 1024;
                case 'm': $n *= 1024;
                case 'k': $n *= 1024;
            }
            return (int) $n;
        };
        $limits = array_filter([$bytes(ini_get('upload_max_filesize')), $bytes(ini_get('post_max_size'))]);
        $max = $limits ? min($limits) - 256 * 1024 : self::CHUNK_SIZE;
        return (int) max(256 * 1024, min(self::CHUNK_SIZE, $max));
    }

    protected function gateColumnsReady(): bool
    {
        static $ready = null;
        return $ready ?? ($ready = !array_diff(self::GATE_COLUMNS, $this->contColumns())
            && self::cached('gate:history-table', fn() => Schema::hasTable(self::HISTORY_TABLE)));
    }

    // jenis truk (kolom gate_truck_type, lihat TRUCK_TYPE_COLUMN)
    protected function truckTypeReady(): bool
    {
        return in_array(self::TRUCK_TYPE_COLUMN, $this->contColumns(), true);
    }

    // catatan pemeriksaan (kolom gate_check_note, lihat CHECK_NOTE_COLUMN)
    protected function checkNoteReady(): bool
    {
        return in_array(self::CHECK_NOTE_COLUMN, $this->contColumns(), true);
    }

    // petugas security saat gate in (kolom gatein_guard, lihat IN_GUARDS_COLUMN)
    protected function inGuardsReady(): bool
    {
        return in_array(self::IN_GUARDS_COLUMN, $this->contColumns(), true);
    }

    protected function outGuardsReady(): bool
    {
        return in_array(self::OUT_GUARDS_COLUMN, $this->contColumns(), true);
    }

    // tombol Catat jam tiba: butuh kolom jam tiba & NRK security pencatatnya
    protected function arriveReady(): bool
    {
        return !array_diff([self::ARRIVE_COLUMN, self::ARRIVE_GUARD_COLUMN], $this->contColumns());
    }

    protected function signReady(): bool
    {
        static $ready = null;
        return $ready ?? ($ready = in_array(self::SIGN_COLUMN, $this->contColumns(), true)
            && Schema::hasColumn(self::HISTORY_TABLE, self::SIGN_COLUMN));
    }

    // cukup di table cont: data muat hanya ada di container lulus, sedangkan histori hanya untuk
    // container ditolak yang diganti (ShipplanController::replaceContainer mengarsipkan kalau kolomnya ada)
    protected function stuffReady(): bool
    {
        static $ready = null;
        return $ready ?? ($ready = !array_diff(self::STUFF_COLUMNS, $this->contColumns()));
    }

    protected function outMediaReady(): bool
    {
        return in_array(self::OUT_MEDIA_COLUMN, $this->contColumns(), true);
    }

    // dokumentasi keluar tersimpan, lengkap dengan semua jenis (kosong kalau belum ada)
    protected function outMedia($c): array
    {
        $raw = json_decode($c->{self::OUT_MEDIA_COLUMN} ?? '[]', true) ?: [];
        $media = ['out_video' => is_string($raw['out_video'] ?? null) ? $raw['out_video'] : null];
        foreach (array_keys(self::OUT_PHOTO_KINDS) as $kind) {
            $media[$kind] = array_values(array_filter((array) ($raw[$kind] ?? []), 'is_string'));
        }
        $at = $raw['out_exit_at'] ?? null;
        $media['out_exit_at'] = is_string($at) && strtotime($at) ? $at : null;
        return $media;
    }

    // dokumentasi keluar hanya untuk container lulus yang sudah tiba
    protected function checkOutMediaAllowed($cont): void
    {
        abort_unless($this->outMediaReady(), 503, 'Kolom dokumentasi keluar (gate_out_media) belum ada. Hubungi IT.');
        abort_if(empty($cont->actcontdate), 422, 'Kedatangan container ini belum tercatat.');
        abort_if($this->isRejected($cont), 422, 'Container tidak lulus pemeriksaan, tidak ada dokumentasi muat.');
    }

    // syarat catat keluar: tiap jenis foto wajib minimal 1 dan ada video seal.
    // error dipisah per tab: out_media (Muat & seal) dan out_exit_media (Gate out)
    protected function requireOutMedia($cont): void
    {
        $media = $this->outMedia($cont);
        $missing = [];
        foreach (self::OUT_PHOTO_KINDS as $kind => [$label, , $required]) {
            if ($required && !$media[$kind]) {
                $missing[in_array($kind, self::OUT_EXIT_KINDS, true) ? 'out_exit_media' : 'out_media'][] = "Ambil foto {$label}.";
            }
        }
        if (!$media['out_video']) {
            $missing['out_media'][] = 'Rekam video seal sudah terpasang dengan baik.';
        }
        if ($missing) {
            throw ValidationException::withMessages($missing);
        }
    }

    // jam keluar container lulus = waktu foto container keluar (wajar: setelah tiba, tidak di masa depan)
    // jam keluar pilihan: tidak di masa depan, tidak sebelum gate in / mulai muat / tutup container
    protected function chosenExitTime(Request $request, $cont): Carbon
    {
        $request->validate(['gate_out_at' => 'date'], ['gate_out_at.date' => 'Jam keluar tidak valid.']);
        $at = Carbon::parse($request->input('gate_out_at'))->second(0);
        if ($at->gt(now()->addMinute())) {
            throw ValidationException::withMessages(['gate_out_at' => ['Jam keluar tidak boleh lebih dari jam sekarang.']]);
        }
        foreach (['actcontdate' => 'gate in', 'gate_load_at' => 'mulai muat', 'gate_close_at' => 'tutup container'] as $col => $label) {
            if (!empty($cont->$col) && $at->lt(Carbon::parse($cont->$col)->second(0))) {
                throw ValidationException::withMessages(['gate_out_at' => ["Jam keluar tidak boleh sebelum jam {$label} (" . Carbon::parse($cont->$col)->isoFormat('D MMM HH:mm') . ').']]);
            }
        }
        return $at;
    }

    protected function exitTime($cont): Carbon
    {
        $at = $this->outMedia($cont)['out_exit_at'];
        $at = $at ? Carbon::parse($at) : null;
        return $at && $at->lte(now()) && $at->gte(Carbon::parse($cont->actcontdate)) ? $at : now();
    }

    protected function deleteOutMedia($cont, string $kind, ?string $file)
    {
        $this->checkOutMediaAllowed($cont);
        $media = $this->outMedia($cont);
        $departed = !empty($cont->gate_out_at);

        if ($kind === 'out_video') {
            if ($departed) {
                return response()->json(['success' => false, 'message' => 'Video dokumentasi hanya bisa diganti setelah truk keluar, tidak bisa dihapus.'], 422);
            }
            $this->deleteMedia($cont->contpk, $media['out_video']);
            $media['out_video'] = null;
        } elseif (in_array($file, $media[$kind], true)) {
            if ($departed && count($media[$kind]) <= 1) {
                return response()->json(['success' => false, 'message' => 'Minimal 1 foto ' . Str::lower(self::OUT_PHOTO_KINDS[$kind][0]) . '. Tambah foto pengganti dulu, baru hapus yang salah.'], 422);
            }
            $this->deleteMedia($cont->contpk, $file);
            $media[$kind] = array_values(array_diff($media[$kind], [$file]));
            if ($kind === 'out_exit' && !$media['out_exit'] && !$departed) {
                $media['out_exit_at'] = null;
            }
        }
        $update = [self::OUT_MEDIA_COLUMN => json_encode($media)];
        // semua foto seal terpasang dihapus sebelum keluar: jam tutup container ikut kosong
        if ($kind === 'out_seal' && !$media['out_seal'] && !$departed && $this->stuffReady()) {
            $update['gate_close_at'] = null;
        }
        DB::table('cont')->where('contpk', $cont->contpk)->update($update);
        $this->syncTrip($cont->contpk);

        return response()->json(['success' => true] + $this->mediaPayload($cont->contpk));
    }

    protected function editColumnsReady(): bool
    {
        return !array_diff(self::EDIT_COLUMNS, $this->contColumns());
    }

    protected function filters(): array
    {
        return [
            'all'        => 'Semua container',
            'today'      => 'Hari ini',
            'late'       => 'Terlambat',
            'upcoming'   => 'Akan datang',
            'incomplete' => 'Belum lengkap',
            'arrived'    => 'Di area MIF',
            'departed'   => 'Sudah keluar',
            'cancelled'  => 'Dibatalkan',
        ];
    }

    // rincian filter "Sudah keluar" (?keluar=, pilihan kecil di bawah tombol filter, hanya saat filter Sudah keluar)
    const KELUAR_FILTERS = ['' => 'Semua', 'gate' => 'Gate out tercatat', 'dianggap' => 'Dianggap keluar'];

    protected function matchesKeluar($c, string $keluar): bool
    {
        switch ($keluar) {
            case 'gate':     return empty($c->assumed_out);
            case 'dianggap': return !empty($c->assumed_out);
        }
        return true;
    }

    // filter lokasi di daftar Security; gabungan (12 / 21) ikut tampil di MIF 1 maupun MIF 2
    const LOKASI_FILTERS = ['' => 'Semua', '1' => 'MIF 1', '2' => 'MIF 2', 'none' => 'Belum dipilih'];

    protected function matchesLokasi($c, string $lokasi): bool
    {
        $sps = $c->members->count() > 1 ? $c->members : collect([$c]);
        switch ($lokasi) {
            case '':     return true;
            case 'none': return $sps->every(fn($r) => empty($r->mif_tiba));
            default:     return $sps->contains(fn($r) => (int) $r->mif_tiba === (int) $lokasi || (int) $r->mif_next === (int) $lokasi);
        }
    }

    protected function matchesFilter($c, string $filter): bool
    {
        // jam tiba sudah dicatat (Catat jam tiba) tapi pemeriksaan belum disimpan: truk sudah di area MIF,
        // tampil di Di area MIF (badge tetap Belum lengkap), tidak lagi di Hari ini / Terlambat
        $inArea = $c->status === 'incomplete' && !empty($c->arrive_at);
        switch ($filter) {
            case 'all':        return true;   // semua container di daftar (jendela containerQuery)
            case 'today':      return $c->status === 'today' || ($c->status === 'incomplete' && !$inArea && $c->eta_days === 0);
            case 'late':       return $c->status === 'late' || ($c->status === 'incomplete' && !$inArea && $c->eta_days < 0);
            case 'upcoming':   return $c->status === 'upcoming';
            case 'incomplete': return $c->status === 'incomplete';
            case 'arrived':    return in_array($c->status, ['arrived', 'rejected'], true) || $inArea;
            case 'departed':   return $c->status === 'departed';
            case 'cancelled':  return $c->status === 'cancelled';   // truk / container batal (cancelTruck)
        }
        return false;
    }

    // container dari shipment plan yang belum dibatalkan; untuk daftar ($window) dibatasi
    // yang belum tiba (ECA 30 hari ke belakang s/d 7 hari ke depan), tiba 7 hari terakhir, atau sudah keluar (semua)
    // $withCancelled: ikut truk / container yang dibatalkan (hanya daftar Security, filter Dibatalkan); selain itu container aktif saja
    protected function containerQuery(bool $ready, bool $window = true, bool $withCancelled = false)
    {
        $today = Carbon::today();
        $cols = [
            'cont.contpk', 'cont.exportpk', 'cont.contno', 'cont.type', 'cont.nopol', 'cont.noseal',
            'cont.actcontdate', 'cont.fwdpk', 'cont.start_ship', 'export.contdate', 'export.buyer', 'export.POno', 'export.userpk',
            'fwd.fwdnm',
        ];
        // kolom gate yang sudah ada tetap diambil walau belum lengkap ($ready false),
        // supaya status keluar / ditolak di daftar tetap benar
        foreach (array_intersect(array_merge(self::GATE_COLUMNS, self::EDIT_COLUMNS, [self::SIGN_COLUMN, self::OUT_MEDIA_COLUMN, self::IN_GUARDS_COLUMN, self::OUT_GUARDS_COLUMN, self::ARRIVE_COLUMN, self::ARRIVE_GUARD_COLUMN, self::CHECK_NOTE_COLUMN, self::TRUCK_TYPE_COLUMN], self::STUFF_COLUMNS), $this->contColumns()) as $col) {
            $cols[] = 'cont.' . $col;
        }
        if ($this->tripReady()) {
            $cols[] = 'cont.' . self::TRIP_COLUMN;
        }
        if (self::arriveMifReady()) {
            $cols[] = 'cont.' . self::ARRIVE_MIF_COLUMN;
        }
        if ($withCancelled && \App\Services\ContCancel::ready()) {
            foreach (\App\Services\ContCancel::COLUMNS as $col) {
                $cols[] = 'cont.' . $col;
            }
        }

        // ekspedisi dipilih EXIM di modal edit shipment plan (cont.angpk -> ang, perusahaan angkutan), kalau kolomnya sudah ada
        $withEkspedisi = in_array('angpk', $this->contColumns(), true);
        if ($withEkspedisi) {
            $cols[] = DB::raw('TRIM(ang.angnm) AS ekspedisinm');
        }

        // truk / container batal (ContCancel): hanya di daftar ($withCancelled, filter Dibatalkan), tidak di proses lain
        return ($withCancelled ? DB::table('cont') : \App\Services\ContCancel::active(DB::table('cont')))
            ->join('export', 'export.exportpk', '=', 'cont.exportpk')
            ->leftJoin('fwd', 'fwd.fwdpk', '=', 'cont.fwdpk')
            ->when($withEkspedisi, fn($q) => $q->leftJoin('ang', 'ang.angpk', '=', 'cont.angpk'))
            ->where(fn($q) => $q->whereNull('export.stscancel')->orWhere('export.stscancel', '<>', 1))
            ->when($window, fn($query) => $query->where(function ($q) use ($today) {
                $q->where(fn($w) => $w->whereNull('cont.actcontdate')
                    ->whereBetween('export.contdate', [$today->copy()->subDays(30)->toDateString(), $today->copy()->addDays(7)->toDateString()]))
                    ->orWhere('cont.actcontdate', '>=', $today->copy()->subDays(7));
                // filter Sudah keluar: semua truk / container yang pernah keluar (kumulatif, tidak dibatasi 7 hari)
                if (in_array('gate_out_at', $this->contColumns(), true)) {
                    $q->orWhereNotNull('cont.gate_out_at');
                }
                // tiba sebelum assumedOutCutoff() (sebelum ASSUMED_OUT_BEFORE / > 7 hari lalu): dianggap sudah keluar
                // (markAssumedOut), ikut kumulatif
                $q->orWhere('cont.actcontdate', '<', self::assumedOutCutoff());
            }))
            ->select($cols);
    }

    protected function decorate($c, bool $ready)
    {
        $today = Carbon::today();
        $eta = $c->contdate ? Carbon::parse($c->contdate)->startOfDay() : null;

        $c->idship = 'SP' . str_pad($c->exportpk, 4, '0', STR_PAD_LEFT);
        $c->type_label = self::TYPE_LABELS[strtolower((string) $c->type)] ?? ($c->type ?: 'Tipe belum diisi');
        $c->contno_fmt = $this->formatContNo($c->contno);
        // LCL tidak punya no. container: acuannya pelat nomor truk
        $c->is_lcl = $this->isLcl($c);
        $c->ident = $c->is_lcl ? $c->nopol : $c->contno_fmt;
        $c->eta = $eta;
        $c->eta_days = $eta ? $today->diffInDays($eta, false) : 0;
        $c->arrived_at = $c->actcontdate ? Carbon::parse($c->actcontdate) : null;
        $c->departed_at = !empty($c->gate_out_at) ? Carbon::parse($c->gate_out_at) : null;
        $c->fotos = $ready ? $this->fotoList($c) : [];
        $c->cont_photos = $ready ? $this->contPhotos($c) : $this->contPhotos((object) []);
        $c->is_draft = $ready && !empty($c->gate_draft_at);
        $c->answers = $ready ? (json_decode($c->gate_checklist ?? '[]', true) ?: []) : [];
        $c->issues = $this->checklistIssues($c->answers);
        $c->checklist = $this->checklistFor($c);   // form container / truk LCL
        $c->truck_checklist = $c->checklist === self::TRUCK_CHECKLIST;
        $c->seal_steps = $ready ? (json_decode($c->gate_seal_check ?? '[]', true) ?: []) : [];
        $c->edited_at = !empty($c->gate_edit_at) ? Carbon::parse($c->gate_edit_at) : null;
        $c->signs = json_decode($c->gate_signs ?? '[]', true) ?: [];
        $c->loaders = json_decode($c->gate_loaders ?? '[]', true) ?: [];
        $c->out_media = $this->outMedia($c);
        $c->guards = json_decode($c->gate_guards ?? '[]', true) ?: [];
        // PIC EXIM = user yang membuat shipment plan (export.userpk -> database akses)
        $pic = $this->exportPic($c->userpk ?? null);
        $c->pic = $pic->login ?? null;
        $c->pic_email = $pic->username ?? null;
        // NRK petugas security gate in; nama dari HRD diisi lewat inGuards() hanya untuk container yang dibuka
        $c->in_guard_nrks = array_values(array_filter(array_map('trim', explode(',', (string) ($c->{self::IN_GUARDS_COLUMN} ?? '')))));
        $c->in_guards = [];
        // NRK petugas security gate out (nama dari HRD diisi lewat outGuards() untuk container yang dibuka)
        $c->out_guard_nrks = array_values(array_filter(array_map('trim', explode(',', (string) ($c->{self::OUT_GUARDS_COLUMN} ?? '')))));
        $c->out_guards = [];
        // jam tiba aktual yang dicatat lebih awal (tombol Catat jam tiba), sebelum Simpan pemeriksaan
        $c->arrive_at = !empty($c->{self::ARRIVE_COLUMN}) ? Carbon::parse($c->{self::ARRIVE_COLUMN}) : null;
        $c->arrive_guard_nrk = trim((string) ($c->{self::ARRIVE_GUARD_COLUMN} ?? '')) ?: null;
        $c->arrive_guard = null;   // {karid, nama, depnm} diisi index() untuk container yang dibuka
        // lokasi pilihan EXIM (lihat ARRIVE_MIF_COLUMN): mif_tiba = MIF tiba pertama, mif_next = MIF lanjutan (gabungan)
        $plan = self::mifPlan($c->{self::ARRIVE_MIF_COLUMN} ?? null);
        $c->mif_tiba = $plan['first'] ?? null;
        $c->mif_next = $plan['next'] ?? null;
        // truk LCL bersama: SP induk (folder media) & SP lain di truk yang sama, diisi groupTrips / index
        $trip = (int) ($c->{self::TRIP_COLUMN} ?? 0);
        $c->trip = $trip > 0 ? $trip : null;
        $c->media_pk = $c->trip ?: $c->contpk;
        $c->members = collect();

        $c->cancelled_at = !empty($c->gate_cancel_at ?? null) ? Carbon::parse($c->gate_cancel_at) : null;
        if ($c->cancelled_at) {
            $c->status = 'cancelled';   // dibatalkan security (cancelTruck): hanya dilihat
        } elseif ($c->departed_at) {
            $c->status = 'departed';
        } elseif ($c->arrived_at) {
            $c->status = $this->isRejected($c) ? 'rejected' : 'arrived';
        } elseif ($c->is_draft) {
            $c->status = 'incomplete';
        } elseif ($eta && $c->eta_days < 0) {
            $c->status = 'late';
        } elseif ($eta && $c->eta_days === 0) {
            $c->status = 'today';
        } else {
            $c->status = 'upcoming';
        }

        // urutan: Terlambat -> Hari ini -> Belum lengkap -> Akan datang -> Di area -> Keluar (terbaru dulu)
        $rank = ['late' => 0, 'today' => 1, 'incomplete' => 2, 'upcoming' => 3, 'arrived' => 4, 'rejected' => 4, 'departed' => 5, 'cancelled' => 6][$c->status];
        $moment = $c->cancelled_at ?: ($c->departed_at ?: $c->arrived_at);
        $c->sort_key = $rank . '|' . ($moment
            ? (9999999999 - $moment->timestamp)
            : ($eta ? $eta->format('Ymd') : '99999999')) . '|' . str_pad($c->contpk, 10, '0', STR_PAD_LEFT);

        return $c;
    }

    /**
     * Batas "dianggap sudah keluar": tiba (gate in) sebelum tanggal ini tanpa gate out = sudah keluar, yaitu tiba sebelum
     * ASSUMED_OUT_BEFORE atau lebih dari ASSUMED_OUT_DAYS hari lalu. Dipakai daftar Security, kartu Shipment Plan,
     * halaman Pintu & api/dockBoard supaya hitungannya sama.
     */
    public static function assumedOutCutoff(): Carbon
    {
        $fixed = Carbon::parse(self::ASSUMED_OUT_BEFORE);
        $days = Carbon::today()->subDays(self::ASSUMED_OUT_DAYS);
        return $fixed->gt($days) ? $fixed : $days;
    }

    // Daftar container (halaman Security & api/gateContainers): sudah tiba sebelum assumedOutCutoff() tapi tidak tercatat
    // gate out -> dihitung "Sudah keluar" ($c->assumed_out). Detail container tetap memakai decorate() biasa (data bisa dilengkapi).
    protected function markAssumedOut($c)
    {
        $c->assumed_out = false;
        if (in_array($c->status, ['arrived', 'rejected'], true) && $c->arrived_at
            && $c->arrived_at->lt(self::assumedOutCutoff())) {
            $c->status = 'departed';
            $c->assumed_out = true;
            $c->sort_key = '5|' . (9999999999 - $c->arrived_at->timestamp) . '|' . str_pad($c->contpk, 10, '0', STR_PAD_LEFT);
        }
        return $c;
    }

    // detail pembatalan (form Batalkan, cancelTruck) untuk kartu container batal -> $c->cancel
    // {at, reason, guards [{karid, nama, depnm}], user (login EXIM pencatat), created}; NRK petugas dibaca sekali untuk semua kartu
    protected function attachCancelInfo($containers): void
    {
        $list = collect($containers)->filter(fn($c) => ($c->status ?? null) === 'cancelled');
        if ($list->isEmpty()) {
            return;
        }
        $nrkOf = fn($c) => array_values(array_filter(array_map('trim', explode(',', (string) ($c->gate_cancel_guard ?? '')))));
        try {
            $emps = $this->employees($list->flatMap($nrkOf)->unique()->values()->all());
        } catch (\Throwable $e) {
            $emps = [];   // HRD tidak bisa diakses: NRK saja
        }
        foreach ($list as $c) {
            $c->cancel = (object) [
                'at'      => $c->cancelled_at,
                'reason'  => $c->gate_cancel_reason ?? null,
                'guards'  => array_map(fn($nrk) => [
                    'karid' => $nrk,
                    'nama'  => $emps[$nrk]->nama ?? 'NRK ' . $nrk,
                    'depnm' => $emps[$nrk]->depnm ?? null,
                ], $nrkOf($c)),
                'user'    => $this->exportPic($c->gate_cancel_userpk ?? null)->login ?? null,
                'created' => !empty($c->gate_cancel_created ?? null) ? Carbon::parse($c->gate_cancel_created) : null,
            ];
        }
    }

    // user EXIM per userpk (login & email), disimpan selama request supaya daftar container tidak query berulang
    protected function exportPic($userpk): ?object
    {
        static $cache = [];
        if (!$userpk) {
            return null;
        }
        if (!array_key_exists($userpk, $cache)) {
            try {
                $cache[$userpk] = DB::connection('mysql_akses')->table('user')->where('userpk', $userpk)->first(['login', 'username']);
            } catch (\Throwable $e) {
                $cache[$userpk] = null;   // database akses tidak bisa diakses: PIC kosong, halaman tetap tampil
            }
        }
        return $cache[$userpk];
    }

    protected function isLcl($c): bool
    {
        return strtolower(trim((string) ($c->type ?? ''))) === 'lcl';
    }

    // hasil pemeriksaan "Tidak lulus" (gate_result = 0); null = data lama sebelum ada checklist
    protected function isRejected($c): bool
    {
        return isset($c->gate_result) && (int) $c->gate_result === 0;
    }

    /**
     * Form checklist untuk satu kunjungan: truk LCL baru pakai TRUCK_CHECKLIST; container, dan LCL yang sudah
     * keluar atau sudah punya jawaban form lama, tetap pakai CHECKLIST.
     */
    protected static function checklistFor($c): array
    {
        return self::usesTruckChecklist($c) ? self::TRUCK_CHECKLIST : self::CHECKLIST;
    }

    protected static function usesTruckChecklist($c): bool
    {
        if (strtolower(trim((string) ($c->type ?? ''))) !== 'lcl') {
            return false;
        }
        $answers = isset($c->answers) && is_array($c->answers)
            ? $c->answers : (json_decode($c->gate_checklist ?? '[]', true) ?: []);
        if ($answers) {
            return (bool) array_intersect_key($answers, self::checklistItems(self::TRUCK_CHECKLIST));
        }
        return empty($c->gate_out_at);   // LCL yang sudah keluar tanpa jawaban: form lama
    }

    // kode => [pertanyaan, jawaban aman, judul bagian, judul kelompok, opsional]
    protected static function checklistItems(?array $checklist = null): array
    {
        static $cache = [];
        $checklist = $checklist ?? self::CHECKLIST;
        $key = $checklist === self::TRUCK_CHECKLIST ? 'truck' : ($checklist === self::CHECKLIST ? 'cont' : md5(serialize($checklist)));
        if (!isset($cache[$key])) {
            $items = [];
            foreach ($checklist as $section) {
                foreach ($section['groups'] as $group) {
                    foreach ($group['items'] as $code => [$question, $expect]) {
                        $items[$code] = [$question, $expect, $section['title'], $group['title'], !empty($group['optional'])];
                    }
                }
            }
            $cache[$key] = $items;
        }
        return $cache[$key];
    }

    // semua item dari kedua form (kode tidak bentrok); dipakai untuk membaca / menyaring jawaban
    protected function allChecklistItems(): array
    {
        return $this->checklistItems(self::CHECKLIST) + $this->checklistItems(self::TRUCK_CHECKLIST);
    }

    // item wajib dijawab dari satu form
    protected static function requiredChecklistItems(array $checklist): array
    {
        return array_filter(self::checklistItems($checklist), fn($item) => !$item[4]);
    }

    // kode item yang jawabannya bukan jawaban aman
    protected function checklistIssues(array $answers): array
    {
        $issues = [];
        foreach ($this->allChecklistItems() as $code => $item) {
            if (isset($answers[$code]['v']) && $answers[$code]['v'] !== $item[1]) {
                $issues[] = $code;
            }
        }
        return $issues;
    }

    // jawaban dari client: {"a1_1":{"v":"T","n":"catatan"}}; kode/jawaban yang tidak dikenal dibuang
    protected function parseChecklist(?string $json): array
    {
        $raw = json_decode((string) $json, true);
        $answers = [];
        foreach ($this->allChecklistItems() as $code => $item) {
            $v = $raw[$code]['v'] ?? null;
            if ($v !== 'Y' && $v !== 'T') {
                continue;
            }
            $answers[$code] = ['v' => $v];
            $note = trim((string) ($raw[$code]['n'] ?? ''));
            if ($note !== '') {
                $answers[$code]['n'] = Str::limit($note, 200, '');
            }
        }
        return $answers;
    }

    // syarat simpan pemeriksaan / perubahan: checklist lengkap, temuan bercatatan, foto & video ada
    protected function completenessErrors($cont, array $data): array
    {
        $errors = [];
        $answers = json_decode($data['gate_checklist'] ?? '[]', true) ?: [];
        $missing = count(array_diff_key($this->requiredChecklistItems($this->checklistFor($cont)), $answers));
        if ($missing) {
            $errors[] = "Jawab semua pertanyaan pemeriksaan ({$missing} belum dijawab).";
        }
        $noNote = count(array_filter($this->checklistIssues($answers), fn($code) => empty($answers[$code]['n'])));
        if ($noNote) {
            $errors[] = "Isi catatan untuk setiap temuan ({$noNote} belum ada catatan).";
        }
        if (empty($cont->gate_foto_id)) {
            $errors[] = 'Ambil foto identitas driver (KTP/SIM).';
        }
        // container lama (sebelum ada 5 sisi) yang sudah tercatat tiba tetap sah dengan foto lamanya
        $emptySlots = $this->contPhotosMissing($cont);
        $legacyOk = !empty($cont->actcontdate) && count($this->contPhotos($cont)['lama']) >= self::MIN_FOTO_LAMA;
        if ($emptySlots && !$legacyOk) {
            $errors[] = 'Ambil foto container: ' . Str::lower(implode(', ', $emptySlots)) . '.';
        }
        if (empty($cont->gate_video)) {
            $errors[] = 'Rekam video kondisi container sebelum menyimpan.';
        }
        return $errors;
    }

    // data pemasangan seal (VVTT) saat catat keluar / edit setelah keluar ($final: semua wajib)
    // atau simpan seal bertahap (boleh sebagian); no. seal diisi EXIM di shipment plan, security hanya mencocokkan
    protected function validateSeal(Request $request, $cont, bool $final = true): array
    {
        $rules = [
            'seal_check'   => $final ? 'required|array|size:' . count(self::SEAL_STEPS) : 'nullable|array|max:' . count(self::SEAL_STEPS),
            'seal_check.*' => 'distinct|in:' . implode(',', array_keys(self::SEAL_STEPS)),
        ];
        $messages = [
            'seal_check.required' => 'Centang keempat langkah pemasangan seal.',
            'seal_check.size'     => 'Centang keempat langkah pemasangan seal.',
        ];
        foreach (self::SEAL_PEOPLE as $col => $label) {
            $rules["{$col}_nrk"] = ($final ? 'required' : 'nullable') . '|string|max:100';
            $messages["{$col}_nrk.required"] = 'Scan ID card ' . Str::lower($label) . '.';
        }
        // no. seal dari EXIM tidak wajib untuk catat keluar (hanya ditampilkan sebagai informasi kalau ada)
        $v = Validator::make($request->all(), $rules, $messages)->validate();

        $data = [
            'gate_seal_check' => !empty($v['seal_check']) ? json_encode(array_values($v['seal_check'])) : null,
        ];

        // nama selalu dari HRD, bukan dari client; petugas yang belum di-scan (simpan bertahap) dikosongkan
        $nrks = [];
        foreach (array_keys(self::SEAL_PEOPLE) as $col) {
            if (empty($v["{$col}_nrk"])) {
                $data[$col] = $data["{$col}_nrk"] = null;
                continue;
            }
            $nrks[$col] = $this->normalizeKarid($v["{$col}_nrk"]);
        }
        try {
            $emps = $this->employees(array_values($nrks));
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['general' => ['Database HRD tidak bisa diakses, data petugas seal belum bisa dicek. Coba lagi atau hubungi IT.']]);
        }
        $errors = [];
        foreach ($nrks as $col => $nrk) {
            $emp = $emps[$nrk] ?? null;
            if (!$emp) {
                $errors["{$col}_nrk"] = ["NRK {$nrk} tidak terdaftar di HRD. Scan ulang ID card."];
            } elseif (!$emp->active) {
                $errors["{$col}_nrk"] = ["{$emp->nama} (NRK {$nrk}) sudah tidak aktif."];
            } else {
                $data[$col] = Str::limit($emp->nama, 100, '');
                $data["{$col}_nrk"] = $emp->karid;
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $data;
    }

    /**
     * Data muat dari form. $final (catat keluar / edit): semua wajib kecuali tiba di pelabuhan,
     * catatan & pengawal. Petugas muat, security & pengawal dari scan ID card (NRK), nama dari HRD.
     * Jam mulai muat & tutup container tidak dari form: mulai muat terisi saat finishing mulai muat
     * (Api\ShipplanController), tutup container saat foto seal terpasang diunggah (upload()).
     */
    protected function validateStuffing(Request $request, bool $final, $cont): array
    {
        $req = $final ? 'required' : 'nullable';
        $v = $request->validate([
            'gate_lokasi'        => "{$req}|string|max:50",
            'gate_country'       => "{$req}|string|max:100",
            'gate_open_at'       => "{$req}|date",
            'gate_port_at'       => 'nullable|date',
            'gate_stuffing_note' => 'nullable|string|max:255',
            'gate_loaders'       => ($final ? 'required|' : 'nullable|') . 'array|max:' . self::MAX_LOADERS,
            'gate_loaders.*'     => 'string|max:400',
            'gate_guards'        => ($final ? 'required|' : 'nullable|') . 'array|max:' . self::MAX_GUARDS,
            'gate_guards.*'      => 'string|max:400',
            'gate_escort_nrk'    => 'nullable|string|max:100',
        ], [
            'gate_lokasi.required'   => 'Isi lokasi muat.',
            'gate_country.required'  => 'Isi negara tujuan.',
            'gate_open_at.required'  => 'Isi jam buka container.',
            'gate_loaders.required'  => 'Scan ID card minimal 1 petugas muat.',
            'gate_loaders.max'       => 'Petugas muat maksimal ' . self::MAX_LOADERS . ' orang.',
            'gate_guards.required'   => 'Scan ID card minimal 1 petugas security.',
            'gate_guards.max'        => 'Petugas security maksimal ' . self::MAX_GUARDS . ' orang.',
        ]);

        $time = fn($key) => !empty($v[$key]) ? Carbon::parse($v[$key])->format('Y-m-d H:i:00') : null;
        $data = [
            'gate_lokasi'        => isset($v['gate_lokasi']) ? Str::upper(trim($v['gate_lokasi'])) : null,
            'gate_country'       => isset($v['gate_country']) ? Str::upper(trim($v['gate_country'])) : null,
            'gate_open_at'       => $time('gate_open_at'),
            'gate_port_at'       => $time('gate_port_at'),
            'gate_stuffing_note' => isset($v['gate_stuffing_note']) && trim($v['gate_stuffing_note']) !== '' ? trim($v['gate_stuffing_note']) : null,
        ];

        // urutan jam: buka <= muat <= tutup <= tiba di pelabuhan. Jam muat & tutup otomatis (tidak bisa diubah
        // security), jadi error ditaruh di jam yang bisa diubah; muat > tutup hanya dicek saat catat keluar / edit
        $errors = [];
        $stored = fn($col) => !empty($cont->$col) ? Carbon::parse($cont->$col)->format('Y-m-d H:i:00') : null;
        $times = $data + ['gate_load_at' => $stored('gate_load_at'), 'gate_close_at' => $stored('gate_close_at')];
        $order = ['gate_open_at' => 'buka container', 'gate_load_at' => 'mulai muat', 'gate_close_at' => 'tutup container', 'gate_port_at' => 'tiba di pelabuhan'];
        $auto = ['gate_load_at' => 'mulai muat dari finishing', 'gate_close_at' => 'tutup container dari foto seal terpasang'];
        $prev = null;
        foreach ($order as $key => $label) {
            if (!$times[$key]) {
                continue;
            }
            if ($prev && $times[$key] < $times[$prev[0]]) {
                $at = Carbon::parse($times[$key])->format('H:i');
                if (!isset($auto[$key])) {
                    $errors[$key] = ["Jam {$label} tidak boleh sebelum jam {$prev[1]}."];
                } elseif (!isset($auto[$prev[0]])) {
                    $errors[$prev[0]] = ["Jam {$prev[1]} tidak boleh setelah jam {$auto[$key]} ({$at})."];
                } elseif ($final) {
                    $errors['out_media'] = ["Foto seal terpasang ({$at}) diambil sebelum jam mulai muat dari finishing. Ambil ulang foto seal terpasang."];
                }
            }
            $prev = [$key, $label];
        }

        // petugas: NRK dicek ke HRD / harian lepas, nama & department disimpan dari database karyawan
        $lists = [
            'gate_loaders'    => $this->parsePeople($v['gate_loaders'] ?? [], self::PEOPLE_SOURCES['gate_loaders'], 'gate_loaders', $errors),
            'gate_guards'     => $this->parsePeople($v['gate_guards'] ?? [], self::PEOPLE_SOURCES['gate_guards'], 'gate_guards', $errors),
            'gate_escort_nrk' => !empty($v['gate_escort_nrk']) ? [['src' => 'hrd', 'karid' => $this->normalizeKarid($v['gate_escort_nrk'])]] : [],
        ];
        $people = $this->resolvePeople($lists, $errors);
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $data['gate_loaders'] = $people['gate_loaders'] ? json_encode($people['gate_loaders']) : null;
        $data['gate_guards'] = $people['gate_guards'] ? json_encode($people['gate_guards']) : null;
        $data['gate_escort_nrk'] = $people['gate_escort_nrk'][0]['karid'] ?? null;
        $data['gate_escort'] = $people['gate_escort_nrk'][0]['nama'] ?? null;

        return $data;
    }

    /**
     * Progress stuffing di card: carton fisik masuk container / total carton, semua SP truk dijumlah.
     * Satu query untuk semua card; kunci & status carton sama dengan API Packing List
     * (SecurityCheckController::unitKey / unitState): masuk = checked / locked / old, siap = scanned.
     * $c->stuff = (object) [done, scanned, total, pct] di semua card (total 0 = belum ada carton);
     * null hanya kalau database packing tidak bisa diakses.
     */
    protected function attachStuffProgress($containers): void
    {
        $spsOf = fn($c) => $c->members->count() > 1 ? $c->members : collect([$c]);
        $pks = $containers->flatMap(fn($c) => $spsOf($c)->pluck('contpk'))->map(fn($v) => (int) $v)->unique()->values();
        // filter exportpk juga: pack (jutaan baris) hanya ber-index (exportpk, exportdtpk, contpk); carton di container
        // selalu ber-exportpk SP container itu (load / unload mengisi & mengosongkan keduanya bersamaan)
        $exps = $containers->flatMap(fn($c) => $spsOf($c)->pluck('exportpk'))->map(fn($v) => (int) $v)->filter()->unique()->values();
        $units = collect();
        $failed = false;
        try {
            if ($pks->isNotEmpty()) {
                $rows = DB::connection('mysql_andon')->table('pack')->leftJoin('po', 'po.popk', '=', 'pack.popk')
                    ->whereIn('pack.exportpk', $exps->all())
                    ->whereIn('pack.contpk', $pks->all())
                    ->get(['pack.contpk', 'pack.popk', 'pack.carton', 'pack.part', 'pack.mixno', 'pack.bundlepk', 'pack.status',
                        'pack.cekdate1', 'pack.cekdate2', 'pack.created_by', 'po.mif']);
                // MIF carton = pos user pembuat (created_by), cadangan po.mif -- sama dengan Packing List
                $userPos = [];
                try {
                    $userPos = DB::connection('mysql_akses')->table('user')
                        ->whereIn('userpk', $rows->pluck('created_by')->filter()->unique()->values()->all())->pluck('pos', 'userpk')->all();
                } catch (\Throwable $e) {
                }
                $mifOf = fn($r) => trim((string) (!empty($r->created_by) && isset($userPos[$r->created_by]) && $userPos[$r->created_by] !== ''
                    ? $userPos[$r->created_by] : ($r->mif ?? '')));
                $units = $rows
                    ->groupBy(fn($r) => $r->contpk . '#' . (!empty($r->bundlepk) ? 'b' . $r->bundlepk
                        : (!empty($r->mixno) ? 'm' . $r->mixno : 'c' . $r->popk . '|' . $r->carton . '|' . (int) $r->part)))
                    ->map(function ($g) use ($mifOf) {
                        if ($g->contains(fn($r) => in_array((int) $r->status, [6, 7], true))) {
                            $state = 'done';
                        } else {
                            $state = $g->every(fn($r) => !empty($r->cekdate1)) ? 'scanned' : 'pending';
                        }
                        $mifs = $g->map($mifOf)->filter(fn($m) => $m !== '')->unique()->sort()->values()->all();
                        return (object) ['contpk' => (int) $g->first()->contpk, 'state' => $state, 'mif' => $mifs ? implode('/', $mifs) : '-'];
                    })
                    ->groupBy('contpk');
            }
        } catch (\Throwable $e) {
            $failed = true;   // database packing tidak bisa diakses: progress tidak tampil
        }

        foreach ($containers as $c) {
            $list = $spsOf($c)->flatMap(fn($s) => $units->get((int) $s->contpk, collect()));
            $total = $list->count();
            $done = $list->where('state', 'done')->count();
            $c->stuff = $failed ? null : (object) [
                'done'    => $done,
                'scanned' => $list->where('state', 'scanned')->count(),
                'total'   => $total,
                'pct'     => $total ? (int) floor($done / $total * 100) : 0,
                // per MIF: [mif => (object) {done, total}], urut MIF (carton Mix lintas MIF: "1/2")
                'mifs'    => $list->groupBy('mif')->sortKeys()->map(fn($u) => (object) [
                    'done' => $u->where('state', 'done')->count(), 'total' => $u->count(),
                ])->all(),
            ];
        }
    }

    /**
     * Data otomatis untuk form muat: jumlah carton & lokasi (MIF) dari carton yang dimuat EXIM,
     * pelabuhan / bandara tujuan dari shipment plan, dan pengawal yang tersimpan.
     */
    protected function stuffingInfo($c): void
    {
        $c->carton_count = null;
        $c->lokasi_auto = null;
        // truk / container gabungan: berita acara mencakup semua SP di truk (buyer, carton, lokasi, tujuan), bukan SP induk saja
        $sps = isset($c->members) && $c->members->count() > 1 ? $c->members : collect([$c]);
        $exportpks = $sps->pluck('exportpk')->map(fn($x) => (int) $x)->filter()->unique()->values()->all();
        try {
            // exportpk ikut difilter supaya memakai index (exportpk, exportdtpk, contpk), lihat attachStuffProgress
            $pack = DB::connection('mysql_andon')->table('pack')->whereIn('exportpk', $exportpks)
                ->whereIn('contpk', $sps->pluck('contpk')->map(fn($x) => (int) $x)->all())
                ->selectRaw("COUNT(DISTINCT CASE WHEN bundlepk IS NOT NULL AND bundlepk <> 0 THEN CONCAT('b', bundlepk)
                    WHEN mixno IS NOT NULL AND mixno <> '' THEN CONCAT('m', mixno)
                    ELSE CONCAT_WS('|', contpk, carton, POno, OP) END) AS cartons, GROUP_CONCAT(DISTINCT mif ORDER BY mif) AS mif")
                ->first();
            $c->carton_count = (int) ($pack->cartons ?? 0);
            $mifs = $pack->mif ?? null;
        } catch (\Throwable $e) {
            $mifs = null;   // database packing tidak bisa diakses: jumlah carton tidak tampil
        }
        $exps = DB::table('export')->leftJoin('plb', 'plb.plbpk', '=', 'export.plbpk')
            ->whereIn('export.exportpk', $exportpks)->get(['export.exportpk', 'export.buyer', 'export.factory', 'plb.plbnm', 'plb.kota']);
        $mifs = $mifs ?: $exps->pluck('factory')->filter()->implode(',');
        if ($mifs) {
            $c->lokasi_auto = collect(explode(',', $mifs))->map(fn($m) => trim($m))->filter()->unique()->sort()
                ->map(fn($m) => 'MIF ' . $m)->implode(', ');
        }
        $c->port_name = $exps->filter(fn($e) => $e->plbnm)->map(fn($e) => $e->plbnm . ($e->kota ? ', ' . $e->kota : ''))
            ->unique()->implode(' / ') ?: null;
        // semua buyer SP di truk (export.buyer bisa berisi beberapa buyer, dipisah koma), urut SP
        $c->buyer_all = $sps->map(fn($sp) => optional($exps->firstWhere('exportpk', (int) $sp->exportpk))->buyer ?? ($sp->buyer ?? null))
            ->flatMap(fn($b) => explode(',', (string) $b))->map(fn($b) => trim($b))->filter()->unique()->implode(', ') ?: null;
        $c->escort = null;
        if (!empty($c->gate_escort_nrk)) {
            try {
                $depnm = $this->employees([$c->gate_escort_nrk])[$c->gate_escort_nrk]->depnm ?? null;
            } catch (\Throwable $e) {
                $depnm = null;
            }
            $c->escort = (object) ['karid' => $c->gate_escort_nrk, 'nama' => $c->gate_escort, 'depnm' => $depnm];
        }
    }

    /**
     * Rincian OP / PO (tab Container / Truk & Ringkasan), sama dengan expand list Shipment Plan
     * (ShipplanController::poDetailForExports) tanpa kolom INV No & PEB No. Truk LCL gabungan: semua SP.
     */
    protected function opPoList($c): array
    {
        $sps = $c->members->count() > 1 ? $c->members : collect([$c]);
        try {
            $byExport = app(\App\Http\Controllers\Shipplan\ShipplanController::class)->poDetailForExports($sps->pluck('exportpk')->all());
        } catch (\Throwable $e) {
            report($e);
            return [];
        }
        return $sps->flatMap(fn($sp) => collect($byExport[(int) $sp->exportpk] ?? [])->map(function ($po) use ($sp) {
            $po->idship = $sp->idship;
            return $po;
        }))->values()->all();
    }

    // tanda tangan dari canvas (data URL PNG), satu per penanda tangan di SIGNERS. Yang tidak dikirim tetap
    // memakai yang sudah tersimpan (Simpan seal); $final: tiap penanda tangan wajib ada, baru atau tersimpan
    protected function validateSigns(Request $request, $cont, bool $final): array
    {
        $saved = $this->savedSigns($cont);
        $errors = [];
        $images = [];
        foreach (self::SIGNERS as $key => $label) {
            $raw = (string) $request->input("sign_{$key}", '');
            if ($raw === '') {
                if ($final && empty($saved[$key])) {
                    $errors["sign_{$key}"] = ["Tanda tangan {$label} belum diisi."];
                }
                continue;
            }
            $png = preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $raw, $m) ? base64_decode($m[1], true) : false;
            if ($png === false || strlen($png) > self::MAX_SIGN_BYTES || (@getimagesizefromstring($png)[2] ?? null) !== IMAGETYPE_PNG) {
                $errors["sign_{$key}"] = ["Tanda tangan {$label} tidak valid. Ulangi tanda tangan."];
                continue;
            }
            $images[$key] = $png;
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        return $images;
    }

    // tanda tangan baru menimpa yang tersimpan (file lama dihapus); mengembalikan semua tanda tangan
    protected function saveSigns($cont, array $images): array
    {
        $files = $this->savedSigns($cont);
        if (!$images) {
            return $files;
        }
        $folder = $this->mediaFolder($cont->contpk);
        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }
        foreach ($images as $key => $png) {
            $this->deleteMedia($cont->contpk, $files[$key] ?? null);
            $files[$key] = "sign_{$key}_" . date('YmdHis') . '_' . Str::lower(Str::random(6)) . '.png';
            file_put_contents("{$folder}/{$files[$key]}", $png);
        }
        return $files;
    }

    // tanda tangan tersimpan: penanda tangan => file
    protected function savedSigns($cont): array
    {
        $raw = json_decode($cont->{self::SIGN_COLUMN} ?? '[]', true);
        return array_filter(array_intersect_key(is_array($raw) ? $raw : [], self::SIGNERS), 'is_string');
    }

    // isi QR ID card -> NRK: tanpa spasi; lebih dari 6 karakter diambil 6 terakhir (NRK 6 digit)
    protected function normalizeKarid(string $raw): string
    {
        $karid = preg_replace('/\s+/', '', $raw);
        return strlen($karid) > 6 ? substr($karid, -6) : $karid;
    }

    /**
     * Karyawan dari HRD per karid: karid, nama, depnm, active.
     * kar.aktif = 0 berarti masih aktif (karyawan baru masuk tercatat 0).
     */
    protected function employees(array $karids): array
    {
        return $this->employeesFrom('mysql_hrd', $karids, 'hrd');
    }

    // karyawan harian lepas (database hl, table kar & dep sama dengan HRD)
    protected function employeesHl(array $karids): array
    {
        return $this->employeesFrom('mysql_hl', $karids, 'hl');
    }

    protected function employeesFrom(string $conn, array $karids, string $src): array
    {
        $karids = array_values(array_unique(array_filter($karids, fn($k) => $k !== null && $k !== '')));
        if (!$karids) {
            return [];
        }

        return $this->karQuery($conn)
            ->whereIn('kar.karid', $karids)
            ->get()
            ->mapWithKeys(fn($e) => [$e->karid => $this->employeeRow($e, $src)])
            ->all();
    }

    // data karyawan yang ditampilkan: nama, NRK, department
    protected function karQuery(string $conn)
    {
        return DB::connection($conn)->table('kar')
            ->leftJoin('dep', 'dep.deppk', '=', 'kar.deppk')
            ->select('kar.karid', 'kar.nama', 'kar.aktif', 'kar.fotoweb', 'dep.depnm');
    }

    /**
     * URL foto karyawan untuk browser: lewat server ini (employeePhoto) supaya foto dirapikan (putaran EXIF, ukuran kecil)
     * dan tablet tidak perlu menjangkau server HRD. ?v= berubah kalau file foto HRD diganti (cache browser).
     * Gagal dimuat -> inisial nama (partials/person-avatar).
     */
    public static function hrdPhotoUrl($karid, ?string $fotoweb): ?string
    {
        if ((string) $karid === '' || !ctype_digit((string) $karid)) {
            return null;
        }
        return route('security.gate.employee.photo', ['karid' => $karid, 'v' => substr(md5((string) $fotoweb), 0, 8)]);
    }

    /**
     * Sumber foto di aplikasi HRD (config services.hrd.url), pola sama dengan production_Live:
     * kar.fotoweb "../upload/foto/FOTO_x.jpg" -> {HRD}/upload/foto/FOTO_x.jpg; selain itu -> {HRD}/view/tampil.php?id=
     * (foto di kolom kar.foto).
     */
    protected static function hrdPhotoSource($karid, ?string $fotoweb): ?string
    {
        // bawaan dipakai kalau config sudah di-cache sebelum key services.hrd ada (jalankan ulang php artisan config:cache)
        $base = rtrim((string) config('services.hrd.url', 'http://192.168.0.22/HRD'), '/');
        $fotoweb = trim((string) $fotoweb);
        if ($base === '' || (string) $karid === '') {
            return null;
        }
        if (Str::startsWith($fotoweb, '..')) {
            $path = ltrim(substr($fotoweb, 2), '/');
            return $base . '/' . implode('/', array_map('rawurlencode', explode('/', $path)));
        }
        return $base . '/view/tampil.php?id=' . rawurlencode((string) $karid);
    }

    /**
     * GET security/gate/employee/{karid}/photo : foto karyawan HRD yang sudah dirapikan, maks 320 px, JPEG.
     * Putaran: foto ID selalu potret. Tag EXIF putar 90 derajat (6 / 8) hanya diikuti kalau gambar masih mendatar (foto
     * kamera asli); gambar yang sudah tegak tapi masih membawa tag basi (hasil resize HRD) tidak diputar -- browser
     * selalu mengikuti tag EXIF untuk gambar dari server lain, makanya dirapikan di sini. Disimpan di storage 1 hari.
     */
    public function employeePhoto($karid)
    {
        $fotoweb = DB::connection('mysql_hrd')->table('kar')->where('karid', $karid)->value('fotoweb');
        $src = self::hrdPhotoSource($karid, $fotoweb);
        abort_unless($src, 404);
        $dir = storage_path('app/hrd-photo');
        $file = $dir . '/' . $karid . '-' . substr(md5($src), 0, 10) . '.jpg';
        $headers = ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=86400'];
        if (is_file($file) && filemtime($file) > time() - 86400) {
            return response()->file($file, $headers);
        }

        try {
            $res = \Illuminate\Support\Facades\Http::timeout(10)->get($src);
            $bytes = $res->successful() ? $res->body() : '';
            $img = $bytes !== '' ? @imagecreatefromstring($bytes) : false;
        } catch (\Throwable $e) {
            $img = false;
        }
        abort_unless($img, 404);

        $orientation = 0;
        if (function_exists('exif_read_data') && strncmp($bytes, "\xFF\xD8", 2) === 0) {
            $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($bytes));
            $orientation = (int) ($exif['Orientation'] ?? 0);
        }
        $landscape = imagesx($img) > imagesy($img);
        $angle = $orientation === 3 ? 180 : (($orientation === 6 && $landscape) ? 270 : (($orientation === 8 && $landscape) ? 90 : 0));
        if ($angle) {
            $img = imagerotate($img, $angle, 0);
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, 320 / max($w, $h));
        if ($scale < 1) {
            $small = imagecreatetruecolor((int) round($w * $scale), (int) round($h * $scale));
            imagecopyresampled($small, $img, 0, 0, 0, 0, imagesx($small), imagesy($small), $w, $h);
            imagedestroy($img);
            $img = $small;
        }
        ob_start();
        imagejpeg($img, null, 82);
        $jpeg = ob_get_clean();
        imagedestroy($img);
        try {
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            @file_put_contents($file, $jpeg);
        } catch (\Throwable $e) {
        }
        return response($jpeg, 200, $headers);
    }

    /**
     * Foto petugas yang sudah tersimpan di container terpilih (muat, security, gate in / out, seal, pengawal):
     * satu query HRD untuk semua NRK -> [karid => url]. Karyawan harian lepas tanpa foto (inisial).
     */
    protected function selectedPeoplePhotos($c): array
    {
        $karids = [];
        $add = function ($p) use (&$karids) {
            $p = (array) $p;
            if (!empty($p['karid']) && ($p['src'] ?? 'hrd') !== 'hl') {
                $karids[] = (string) $p['karid'];
            }
        };
        foreach (['loaders', 'guards', 'in_guards', 'out_guards'] as $k) {
            foreach ((array) ($c->$k ?? []) as $p) $add($p);
        }
        foreach ((array) ($c->seal_people ?? []) as $p) if ($p) $add($p);
        foreach (['escort', 'arrive_guard'] as $k) if (!empty($c->$k)) $add($c->$k);
        if (!$karids) {
            return [];
        }
        try {
            return DB::connection('mysql_hrd')->table('kar')->whereIn('karid', array_values(array_unique($karids)))
                ->get(['karid', 'fotoweb'])
                ->mapWithKeys(fn($e) => [$e->karid => self::hrdPhotoUrl($e->karid, $e->fotoweb)])->filter()->all();
        } catch (\Throwable $e) {
            return [];   // HRD tidak bisa diakses: inisial saja
        }
    }

    protected function employeeRow($e, string $src): object
    {
        $clean = fn($v) => ($v = trim(preg_replace('/\s+/', ' ', (string) $v))) !== '' ? $v : null;
        return (object) [
            'karid'  => $e->karid,
            'nama'   => $clean($e->nama),
            'depnm'  => $clean($e->depnm),
            'active' => (int) $e->aktif === 0,
            'src'    => $src,
            'foto'   => $src === 'hrd' ? self::hrdPhotoUrl($e->karid, $e->fotoweb ?? null) : null,
        ];
    }

    /**
     * Daftar petugas hasil parsePeople -> data karyawan dari HRD / harian lepas: [key => [{karid, nama, depnm, src}]].
     * NRK yang tidak terdaftar / tidak aktif dicatat di $errors[key]; database tidak bisa diakses langsung dilempar.
     */
    protected function resolvePeople(array $lists, array &$errors): array
    {
        $idsOf = fn(string $src) => collect($lists)->flatten(1)->where('src', $src)->pluck('karid')->unique()->values()->all();
        try {
            $emps = $this->employees($idsOf('hrd'));
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['general' => ['Database HRD tidak bisa diakses, data petugas belum bisa dicek. Coba lagi atau hubungi IT.']]);
        }
        $hlEmps = [];
        if ($idsOf('hl')) {
            try {
                $hlEmps = $this->employeesHl($idsOf('hl'));
            } catch (\Throwable $e) {
                throw ValidationException::withMessages(['gate_loaders' => ['Database karyawan harian lepas tidak bisa diakses, petugas harian lepas belum bisa dicek. Coba lagi atau hubungi IT.']]);
            }
        }
        $people = [];
        foreach ($lists as $key => $items) {
            $people[$key] = [];
            foreach ($items as $item) {
                $nrk = $item['karid'];
                $emp = ($item['src'] === 'hl' ? $hlEmps : $emps)[$nrk] ?? null;
                $where = $item['src'] === 'hl' ? 'data harian lepas' : 'HRD';
                if (!$emp) {
                    $errors[$key][] = "NRK {$nrk} tidak terdaftar di {$where}.";
                } elseif (!$emp->active) {
                    $errors[$key][] = "{$emp->nama} (NRK {$nrk}) sudah tidak aktif.";
                } else {
                    $people[$key][] = ['karid' => $emp->karid, 'nama' => Str::limit($emp->nama, 100, ''), 'depnm' => $emp->depnm, 'src' => $item['src']];
                }
            }
        }
        return $people;
    }

    /**
     * Nilai input daftar petugas -> [{src, karid}], urutan dipertahankan, tanpa dobel.
     * Harian lepas di daftar yang tidak mengizinkannya ($allow, lihat PEOPLE_SOURCES) dicatat sebagai error.
     */
    protected function parsePeople(array $tokens, array $allow, string $key, array &$errors): array
    {
        $out = [];
        foreach ($tokens as $token) {
            $token = trim((string) $token);
            if ($token === '') {
                continue;
            }
            $src = Str::startsWith($token, 'hl:') ? 'hl' : 'hrd';
            if ($src === 'hl' && !$allow['hl']) {
                $errors[$key][] = 'Karyawan harian lepas tidak bisa dipakai di daftar ini.';
                continue;
            }
            $karid = $this->normalizeKarid($src === 'hl' ? substr($token, 3) : $token);
            if ($karid === '') {
                continue;
            }
            $out[$src . '|' . $karid] = ['src' => $src, 'karid' => $karid];
        }
        if (!empty($errors[$key])) {
            $errors[$key] = array_values(array_unique($errors[$key]));   // pesan yang sama cukup sekali
        }
        return array_values($out);
    }

    // ---------- lokasi stuffing (factory & pintu) ----------

    protected function doorsReady(): bool
    {
        static $ready = null;
        return $ready ?? ($ready = Schema::hasTable(self::STUFFING_TABLE));
    }

    /**
     * Tahap proses container untuk card: Tiba -> Periksa -> Muat -> Seal -> Keluar (ditolak: Tiba -> Ditolak -> Keluar).
     * [[label, state, info, pct, missing]]: state done / current / todo / fail; info = jam tahap selesai / keterangan;
     * pct = persentase data wajib tahap itu yang sudah diisi; missing = daftar isian wajib yang belum ada.
     * Centang carton opsional (bisa dilewati kalau data output finishing bermasalah), tidak dihitung.
     */
    public static function stages($c): array
    {
        $hm = fn($at) => $at ? Carbon::parse($at)->format('H:i') : null;
        $rejected = $c->status === 'rejected' || ($c->departed_at && ($c->gate_result ?? null) !== null && (int) $c->gate_result === 0);
        $tiba = $c->arrive_at ?? $c->arrived_at;
        $stuff = $c->stuff ?? null;
        $loaded = ($stuff && $stuff->total && $stuff->done === $stuff->total) || !empty($c->gate_close_at);
        $door = $c->door ?? ($c->stuffing->active ?? null);   // card: kunjungan aktif; halaman container: stuffingState
        $loading = !$loaded && (!empty($door) || !empty($c->gate_load_at) || ($stuff && $stuff->done > 0));
        $sealed = !empty($c->gate_close_at) || count($c->seal_steps ?? []) >= count(self::SEAL_STEPS);

        // kelengkapan data per tahap: [label isian => nilai 0..1]
        $has = fn($v) => is_array($v) ? (count($v) ? 1 : 0) : (trim((string) $v) !== '' ? 1 : 0);
        $required = self::requiredChecklistItems($c->checklist ?? self::checklistFor($c));   // hanging (opsional) tidak dihitung
        $checkTotal = count($required);
        $checkDone = count(array_intersect_key($c->answers ?? [], $required));
        $photos = $c->cont_photos ?? [];
        $out = $c->out_media ?? [];
        $signs = $c->signs ?? [];
        $fill = [
            'tiba' => ['Jam tiba' => $tiba ? 1 : 0, 'Security pencatat' => $c->arrived_at || !empty($c->arrive_guard_nrk) ? 1 : 0],
            'periksa' => array_merge(
                $c->is_lcl ? [] : ['No. container' => $has($c->contno ?? '')],
                ['Nama driver' => $has($c->gate_driver ?? ''), 'No. SIM' => $has($c->gate_sim_no ?? ''),
                    'Masa berlaku SIM' => $has($c->gate_sim_exp ?? ''), 'Foto identitas' => $has($c->gate_foto_id ?? '')],
                collect(self::CONT_PHOTO_SLOTS)->mapWithKeys(fn($v, $slot) => ['Foto ' . Str::lower($v[0]) => !empty($photos[$slot]) ? 1 : 0])->all(),
                ['Video container' => $has($c->gate_video ?? ''),
                    'Pemeriksaan' => $checkTotal ? min(1, $checkDone / $checkTotal) : 1,
                    'Hasil' => ($c->gate_result ?? null) !== null ? 1 : 0, 'Petugas security' => $has($c->in_guard_nrks ?? [])]),
            'muat' => ['Lokasi muat' => $has($c->gate_lokasi ?? ''), 'Negara tujuan' => $has($c->gate_country ?? ''),
                'Jam buka' => $has($c->gate_open_at ?? ''),   // jam mulai muat opsional, tidak dihitung
                'Petugas muat' => $has($c->loaders ?? []), 'Petugas security' => $has($c->guards ?? [])],
            'seal' => array_merge(
                ['Langkah seal' => min(1, count($c->seal_steps ?? []) / max(1, count(self::SEAL_STEPS)))],
                collect(self::SEAL_PEOPLE)->mapWithKeys(fn($label, $col) => [$label => $has($c->{$col . '_nrk'} ?? '')])->all(),
                collect(self::OUT_PHOTO_KINDS)->filter(fn($k, $kind) => $k[2] && !in_array($kind, self::OUT_EXIT_KINDS, true))
                    ->mapWithKeys(fn($k, $kind) => ['Foto ' . Str::lower($k[0]) => !empty($out[$kind]) ? 1 : 0])->all(),
                ['Video seal' => $has($out['out_video'] ?? '')],
                collect(self::SIGNERS)->mapWithKeys(fn($label, $key) => ['TTD ' . $label => !empty($signs[$key]) ? 1 : 0])->all()),
            'keluar' => ['Foto container keluar' => !empty($out['out_exit']) ? 1 : 0, 'Petugas security' => $has($c->out_guard_nrks ?? []),
                'Jam keluar' => $c->departed_at ? 1 : 0],
        ];
        if ($rejected) {
            $fill['keluar'] = ['Petugas security' => $has($c->out_guard_nrks ?? []), 'Jam keluar' => $c->departed_at ? 1 : 0];
        }
        $pct = fn($key) => (int) floor(array_sum($fill[$key]) / max(1, count($fill[$key])) * 100);
        $miss = fn($key) => array_keys(array_filter($fill[$key], fn($v) => $v < 1));

        $steps = [['Tiba', $tiba ? 'done' : 'todo', $hm($tiba), $pct('tiba'), $miss('tiba')]];
        if ($rejected) {
            $steps[] = ['Ditolak', 'fail', $hm($c->arrived_at), $pct('periksa'), $miss('periksa')];
        } else {
            $steps[] = ['Periksa', $c->arrived_at ? 'done' : 'todo', $hm($c->arrived_at), $pct('periksa'), $miss('periksa')];
            $steps[] = ['Muat', $loaded ? 'done' : ($loading ? 'current' : 'todo'),
                $loaded ? $hm($c->gate_load_at ?? null) : (!empty($door) ? self::doorLabel((int) $door->mif, (int) $door->pintu) : null), $pct('muat'), $miss('muat')];
            $steps[] = ['Seal', $sealed ? 'done' : 'todo', $sealed ? $hm($c->gate_close_at ?? null) : null, $pct('seal'), $miss('seal')];
        }
        $steps[] = ['Keluar', $c->departed_at ? 'done' : 'todo', $hm($c->departed_at), $pct('keluar'), $miss('keluar')];

        // tahap berikutnya yang belum selesai = sedang dikerjakan (kalau belum ada yang ditandai)
        if (!$c->departed_at && !in_array('current', array_column($steps, 1), true)) {
            foreach ($steps as $i => $st) {
                if ($st[1] === 'todo') {
                    $steps[$i][1] = 'current';
                    break;
                }
            }
        }
        return $steps;
    }

    /**
     * Jumlah pintu per MIF: [mif => n], pintu bernomor 1..n (nomor dipakai di cont_stuffing.pintu & TV stuffing Packing).
     * Daftar MIF tetap (DOORS); jumlahnya bisa ditambah / dikurangi di halaman Pintu (storage/app/doors.json).
     */
    public static function doors(): array
    {
        static $doors = null;
        if ($doors === null) {
            $raw = @file_get_contents(self::doorsPath());
            $saved = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
            $doors = self::DOORS;
            foreach ($doors as $mif => $n) {
                $v = (int) ($saved[$mif] ?? $n);
                $doors[$mif] = max(1, min(self::MAX_DOORS, $v));
            }
        }
        return $doors;
    }

    public static function doorsPath(): string
    {
        return storage_path('app/' . self::DOORS_FILE);
    }

    /**
     * Ubah jumlah pintu satu MIF di bawah kunci file. $fn(int $jumlahSekarang): int $jumlahBaru (boleh abort).
     * Mengembalikan jumlah baru.
     */
    public static function changeDoorCount(int $mif, callable $fn): int
    {
        $path = self::doorsPath();
        $fh = fopen($path, 'c+');
        flock($fh, LOCK_EX);
        try {
            $saved = json_decode(stream_get_contents($fh) ?: '[]', true) ?: [];
            $current = max(1, min(self::MAX_DOORS, (int) ($saved[$mif] ?? self::DOORS[$mif])));
            $next = (int) $fn($current);
            $saved[$mif] = $next;
            ksort($saved);
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode($saved, JSON_PRETTY_PRINT));
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
        @chmod($path, 0666);
        return $next;
    }

    /** nama pintu yang diisi security (halaman Pintu): [mif => [pintu => nama]] */
    public static function doorNames(): array
    {
        static $names = null;
        if ($names === null) {
            $raw = @file_get_contents(storage_path('app/' . self::DOOR_NAMES_FILE));
            $names = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
        }
        return $names;
    }

    public static function saveDoorName(int $mif, int $pintu, ?string $name): void
    {
        $path = storage_path('app/' . self::DOOR_NAMES_FILE);
        $fh = fopen($path, 'c+');
        flock($fh, LOCK_EX);
        $names = json_decode(stream_get_contents($fh) ?: '[]', true) ?: [];
        if ($name === null || $name === '') {
            unset($names[$mif][$pintu]);
        } else {
            $names[$mif][$pintu] = $name;
        }
        $names = array_filter($names);
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($names, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        flock($fh, LOCK_UN);
        fclose($fh);
        @chmod($path, 0666);
    }

    /**
     * Label pintu di semua tampilan & pesan: "Pintu Timur (P1)" kalau sudah diberi nama, selain itu "Pintu 1".
     * Nomor pintu tetap yang disimpan di data stuffing.
     */
    public static function doorLabel(int $mif, int $pintu): string
    {
        $name = trim((string) (self::doorNames()[$mif][$pintu] ?? ''));
        return $name !== '' ? "{$name} (P{$pintu})" : "Pintu {$pintu}";
    }

    // nama akun pos security, mis. 1 -> "Security1" (dipakai sebagai pemilik centang carton & pesan)
    public static function posLabel(int $pos): string
    {
        $login = array_search($pos, self::SECURITY_POS, true);
        return $login !== false ? Str::ucfirst($login) : 'Security pos ' . $pos;
    }

    /**
     * Lokasi akun security yang login (mysql_akses user.pos, mis. Security1 = 1). Akun bukan pos security: null
     * (bebas mengubah semua petugas).
     */
    protected function securityPos(): ?int
    {
        static $pos = false;
        if ($pos === false) {
            $pos = null;
            if ($this->posMif() !== null) {
                $v = DB::connection('mysql_akses')->table('user')->where('userpk', Session::get('userpk'))->value('pos');
                $pos = $v !== null && $v !== '' ? (int) $v : $this->posMif();
            }
        }
        return $pos;
    }

    // daftar petugas yang dibatasi lokasi (ownPeople): input => [kolom cont, jenis nilai, label]; petugas seal tidak dibatasi
    protected function peopleFields(): array
    {
        return [
            'gate_loaders'    => ['gate_loaders', 'json', 'Petugas muat'],
            'gate_guards'     => ['gate_guards', 'json', 'Petugas security'],
            'gate_in_guards'  => [self::IN_GUARDS_COLUMN, 'csv', 'Petugas security gate in'],
            'gate_out_guards' => [self::OUT_GUARDS_COLUMN, 'csv', 'Petugas security gate out'],
        ];
    }

    // nilai kolom petugas -> [token => nama] (token = personToken: "012345" / "hl:012345")
    protected function peopleTokens(string $type, $value, $cont = null, string $col = ''): array
    {
        if ($type === 'json') {
            $out = [];
            foreach (json_decode((string) $value, true) ?: [] as $p) {
                if (!empty($p['karid'])) {
                    $out[self::personToken($p)] = $p['nama'] ?? ('NRK ' . $p['karid']);
                }
            }
            return $out;
        }
        $nrks = array_values(array_filter(array_map('trim', explode(',', (string) $value))));
        $name = $type === 'one' && $cont ? trim((string) ($cont->{substr($col, 0, -4)} ?? '')) : '';
        return array_combine($nrks, array_map(fn($n) => $name !== '' ? $name : 'NRK ' . $n, $nrks)) ?: [];
    }

    /** lokasi department karyawan (dep.lokasi, HRD / harian lepas) per token: [token => lokasi|null] */
    protected function peopleLokasi(array $tokens): array
    {
        $ids = ['hrd' => [], 'hl' => []];
        foreach ($tokens as $t) {
            $hl = Str::startsWith($t, 'hl:');
            $ids[$hl ? 'hl' : 'hrd'][] = $hl ? substr($t, 3) : $t;
        }
        $out = [];
        foreach (['hrd' => 'mysql_hrd', 'hl' => 'mysql_hl'] as $src => $conn) {
            if (!$ids[$src]) {
                continue;
            }
            try {
                $rows = DB::connection($conn)->table('kar')->leftJoin('dep', 'dep.deppk', '=', 'kar.deppk')
                    ->whereIn('kar.karid', array_unique($ids[$src]))->pluck('dep.lokasi', 'kar.karid');
            } catch (\Throwable $e) {
                continue;   // database karyawan tidak bisa diakses: lokasi tidak diketahui (tidak dibatasi)
            }
            foreach ($rows as $karid => $lok) {
                $out[($src === 'hl' ? 'hl:' : '') . $karid] = $lok !== null && $lok !== '' ? (int) $lok : null;
            }
        }
        return $out;
    }

    /** lokasi petugas yang tampil di halaman container (untuk menyembunyikan tombol hapus / ganti) */
    protected function selectedPeopleLokasi($c): array
    {
        $tokens = [];
        foreach ($this->peopleFields() as [$col, $type]) {
            $tokens = array_merge($tokens, array_keys($this->peopleTokens($type, $c->$col ?? null)));
        }
        return $tokens ? $this->peopleLokasi(array_unique($tokens)) : [];
    }

    /**
     * Sebelum data petugas disimpan ($data = kolom yang akan diupdate): petugas yang dihapus / diganti hanya boleh
     * yang lokasi department-nya (dep.lokasi) sama dengan pos akun security yang login (Security1 = lokasi 1, dst.).
     * Akun bukan pos security & karyawan yang lokasinya tidak diketahui: bebas. Melanggar -> ValidationException.
     */
    protected function ownPeople($cont, array &$data): void
    {
        $me = $this->securityPos();
        if ($me === null) {
            return;
        }
        $removed = [];
        foreach ($this->peopleFields() as $input => [$col, $type, $label]) {
            if (!array_key_exists($col, $data)) {
                continue;
            }
            $gone = array_diff_key($this->peopleTokens($type, $cont->$col ?? null, $cont, $col), $this->peopleTokens($type, $data[$col]));
            if ($gone) {
                $removed[$input] = [$label, $gone];
            }
        }
        if (!$removed) {
            return;
        }
        $lokasi = $this->peopleLokasi(array_merge(...array_map(fn($r) => array_keys($r[1]), array_values($removed))));
        $errors = [];
        foreach ($removed as $input => [$label, $gone]) {
            foreach ($gone as $token => $nama) {
                $lok = $lokasi[$token] ?? null;
                if ($lok !== null && $lok !== $me) {
                    $who = self::posLabel($lok);
                    $errors[$input][] = "{$nama} di {$label} karyawan MIF {$lok}. Hanya akun {$who} yang bisa menghapus / mengganti.";
                }
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    // pos MIF dari akun login security (Security1 = MIF 1, Security2 = MIF 2); akun lain: null (boleh semua MIF)
    protected function posMif(?string $login = null): ?int
    {
        return self::SECURITY_POS[Str::lower(trim((string) ($login ?? Session::get('login'))))] ?? null;
    }

    // acuan container di papan pintu: no. container, LCL pakai pelat truk
    /**
     * Truk / container yang sedang dalam perjalanan pindah MIF (tombol Pindah MIF sudah ditekan, MIF tujuan belum
     * Terima kedatangan): kunjungan terakhir berstatus 'pindah' (sama dengan transitVisit). Untuk header semua akun security.
     * -> [{contpk, ident, lcl, from, to, at, sps}], terbaru dulu; container keluar / batal tidak ikut.
     */
    protected function transitList(): array
    {
        if (!$this->doorsReady()) {
            return [];
        }
        try {
            $rows = \App\Services\ContCancel::active(DB::table(self::STUFFING_TABLE . ' as s')
                ->join('cont', 'cont.contpk', '=', 's.contpk'))
                // kunjungan terakhir tiap container (tanpa batas tanggal: pindah dari pintu memakai jam masuk pintu yang bisa lama)
                ->whereIn('s.stfpk', fn($q) => $q->selectRaw('MAX(stfpk)')->from(self::STUFFING_TABLE)->groupBy('contpk'))
                ->where('s.status', 'pindah')
                ->where(fn($q) => $q->whereNull('s.aktif')->orWhere('s.aktif', '<>', 1))
                ->whereNull('cont.gate_out_at')
                ->where('cont.actcontdate', '>=', self::assumedOutCutoff())   // lebih lama: dianggap sudah keluar
                ->orderByDesc('s.keluar_at')
                ->get(['s.contpk', 's.mif', 's.tujuan_mif', 's.keluar_at', 'cont.contno', 'cont.nopol', 'cont.type']);
        } catch (\Throwable $e) {
            return [];
        }
        // jumlah SP per truk (truk LCL / container gabungan dicatat di SP induk)
        $sps = $this->tripReady() && $rows->isNotEmpty()
            ? DB::table('cont')->whereIn(self::TRIP_COLUMN, $rows->pluck('contpk')->all())->groupBy(self::TRIP_COLUMN)
                ->selectRaw(self::TRIP_COLUMN . ' AS trip, COUNT(*) AS n')->pluck('n', 'trip')
            : collect();
        return $rows->map(fn($r) => (object) [
            'contpk' => (int) $r->contpk,
            'ident'  => $this->identOf($r),
            'lcl'    => $this->isLcl($r),
            'from'   => (int) $r->mif,
            'to'     => (int) $r->tujuan_mif,
            'at'     => $r->keluar_at ? Carbon::parse($r->keluar_at) : null,
            'sps'    => (int) ($sps[$r->contpk] ?? 1),
        ])->values()->all();
    }

    // event realtime "transit": badge pindah MIF di header semua tablet langsung diperbarui (Pindah / Terima / Batalkan pindah)
    protected function pushTransit($cont, string $action): void
    {
        try {
            \App\Support\Realtime::push('transit', ['contpk' => (int) $cont->contpk, 'exportpk' => (int) $cont->exportpk, 'action' => $action,
                'by' => \App\Support\Realtime::by()]);
        } catch (\Throwable $e) {
            // realtime tidak boleh menggagalkan aksi
        }
    }

    protected function identOf($c): string
    {
        $ident = $this->isLcl($c) ? $c->nopol : $this->formatContNo($c->contno);
        return $ident ?: ('#' . $c->contpk);
    }

    /**
     * Posisi & riwayat lokasi stuffing satu container:
     *   active  kunjungan yang masih di pintu (null kalau tidak di pintu)
     *   mif     factory tempat container sekarang (aktif / tujuan pindah terakhir / pos security gate in)
     *   transit true kalau kunjungan terakhir "pindah" (sedang menuju / sudah sampai factory tujuan, belum di pintu)
     *   history semua kunjungan, terbaru dulu; occupied [mif][pintu] => ident container lain yang sedang di pintu
     */
    protected function stuffingState($c): object
    {
        $visits = DB::table(self::STUFFING_TABLE)->where('contpk', $this->doorPk($c))->orderByDesc('stfpk')->get();
        $active = $visits->firstWhere('aktif', 1);
        $last = $visits->first();
        if ($active) {
            $mif = (int) $active->mif;
        } elseif ($last && $last->status === 'pindah' && $last->tujuan_mif) {
            $mif = (int) $last->tujuan_mif;
        } elseif ($last) {
            $mif = (int) $last->mif;
        } else {
            $gateLogin = !empty($c->gate_userpk)
                ? DB::connection('mysql_akses')->table('user')->where('userpk', $c->gate_userpk)->value('login')
                : null;
            // pos security yang mencatat gate in; tidak diketahui -> lokasi tiba pilihan EXIM (cont.mif_tiba)
            $mif = $this->posMif($gateLogin);
            if ($mif === null) {
                $mif = self::mifPlan($c->{self::ARRIVE_MIF_COLUMN} ?? null)['first'] ?? null;
            }
        }

        $logins = DB::connection('mysql_akses')->table('user')
            ->whereIn('userpk', $visits->pluck('masuk_userpk')->merge($visits->pluck('keluar_userpk'))->filter()->unique())
            ->pluck('login', 'userpk');
        $history = $visits->map(function ($v) use ($logins, $c) {
            $v->fotos = $this->visitPhotos((int) $c->contpk, (int) $v->stfpk, $v->foto ?? null);   // dokumentasi pindah MIF
            $v->masuk = Carbon::parse($v->masuk_at);
            $v->keluar = $v->keluar_at ? Carbon::parse($v->keluar_at) : null;
            $v->masuk_by = $logins[$v->masuk_userpk] ?? null;
            $v->keluar_by = $logins[$v->keluar_userpk] ?? null;
            return $v;
        });

        $occupied = [];
        $others = DB::table(self::STUFFING_TABLE . ' as s')->join('cont', 'cont.contpk', '=', 's.contpk')
            ->where('s.aktif', 1)->where('s.contpk', '<>', $this->doorPk($c))
            ->get(['s.mif', 's.pintu', 'cont.contpk', 'cont.contno', 'cont.type', 'cont.nopol']);
        foreach ($others as $o) {
            $occupied[(int) $o->mif][(int) $o->pintu] = $this->identOf($o);
        }

        return (object) [
            'active'   => $active ? $history->firstWhere('stfpk', $active->stfpk) : null,
            'mif'      => $mif,
            'transit'  => !$active && $last && $last->status === 'pindah',
            'received' => !$active && $last && $last->status === 'diterima',   // pindahan sudah diterima, belum masuk pintu
            'finished' => !$active && $last && $last->status === 'selesai',
            'last'     => $last ? $history->first() : null,
            'history'  => $history,
            'occupied' => $occupied,
        ];
    }

    /**
     * Papan pintu (halaman Pintu): [mif => ['doors' => [pintu => container|null], 'incoming' => [...], 'waiting' => [...]]]
     *   incoming  kunjungan terakhir "pindah" ke MIF itu, belum di pintu & belum keluar pabrik
     *   waiting   sudah gate in & lulus, belum keluar, tidak di pintu & tidak sedang pindah (posisi: MIF kunjungan
     *             terakhir, atau pos security yang mencatat gate in); tiba sebelum assumedOutCutoff() = dianggap
     *             sudah keluar, tidak ikut (incoming / waiting / done / unplaced). Container yang masih tercatat di
     *             pintu (aktif) tetap tampil: pintunya masih terkunci sampai dikosongkan / keluar.
     * Container yang posisinya tidak diketahui masuk ke ['unplaced'].
     * ['arriving']: sudah tiba di gerbang (jam tiba dicatat) tapi form gate in belum disimpan; mif = pos security
     *             pencatat (atau rencana MIF EXIM), null kalau tidak diketahui. Sama dengan "Di area MIF" Shipment Plan.
     */
    protected function doorBoard(): array
    {
        $cols = ['s.stfpk', 's.contpk', 's.mif', 's.pintu', 's.masuk_at', 's.keluar_at', 's.tujuan_mif', 's.status',
            'cont.contno', 'cont.type', 'cont.nopol', 'cont.exportpk', 'cont.actcontdate', 'export.buyer'];
        $cutoff = self::assumedOutCutoff();
        $visits = fn() => DB::table(self::STUFFING_TABLE . ' as s')->join('cont', 'cont.contpk', '=', 's.contpk')
            ->join('export', 'export.exportpk', '=', 'cont.exportpk');
        $active = $visits()->where('s.aktif', 1)->get($cols);
        $latest = DB::table(self::STUFFING_TABLE)->selectRaw('MAX(stfpk) AS stfpk')->groupBy('contpk');
        // truk / container yang dibatalkan (ContCancel, tidak pernah gate out) bukan lagi di area: tidak ikut papan
        $last = \App\Services\ContCancel::active($visits()->joinSub($latest, 'x', 'x.stfpk', '=', 's.stfpk')->whereNull('cont.gate_out_at'))
            ->get($cols)->keyBy('contpk');

        $board = ['unplaced' => [], 'arriving' => []];
        foreach (self::doors() as $mif => $count) {
            $board[$mif] = ['doors' => array_fill_keys(range(1, $count), null), 'incoming' => [], 'waiting' => [], 'done' => []];
        }
        $item = fn($r, $at) => (object) [
            'contpk' => $r->contpk, 'ident' => $this->identOf($r), 'pintu' => (int) ($r->pintu ?? 0), 'from' => (int) ($r->mif ?? 0),
            'idship' => 'SP' . str_pad($r->exportpk, 4, '0', STR_PAD_LEFT), 'buyer' => $r->buyer, 'at' => $at ? Carbon::parse($at) : null,
        ];
        foreach ($active as $r) {
            // slot pintu kosong bernilai null: pakai array_key_exists (isset() menganggap null tidak ada)
            if (isset($board[(int) $r->mif]) && array_key_exists((int) $r->pintu, $board[(int) $r->mif]['doors'])) {
                $board[(int) $r->mif]['doors'][(int) $r->pintu] = $item($r, $r->masuk_at);
            }
        }
        foreach ($last as $r) {
            if ($r->status === 'pindah' && isset($board[(int) $r->tujuan_mif]) && !($r->actcontdate && Carbon::parse($r->actcontdate)->lt($cutoff))) {
                $board[(int) $r->tujuan_mif]['incoming'][] = $item($r, $r->keluar_at);
            }
        }

        // menunggu pintu: sudah gate in & lulus, belum keluar, tidak di pintu / tidak sedang pindah
        // (sama dengan Api\ShipplanController::dockBoard: truk / container yang dibatalkan tidak ikut)
        $waiting = \App\Services\ContCancel::active(DB::table('cont'))->join('export', 'export.exportpk', '=', 'cont.exportpk')
            ->whereNotNull('cont.actcontdate')->whereNull('cont.gate_out_at')
            ->where('cont.actcontdate', '>=', $cutoff)   // lebih lama: dianggap sudah keluar
            ->where(fn($q) => $q->whereNull('cont.gate_result')->orWhere('cont.gate_result', '<>', 0))
            ->where(fn($q) => $q->whereNull('export.stscancel')->orWhere('export.stscancel', '<>', 1))
            ->whereNotIn('cont.contpk', $active->pluck('contpk'))
            // truk LCL bersama cukup tampil sekali (SP induk)
            ->when($this->tripReady(), fn($q) => $q->where(fn($w) => $w->whereNull('cont.' . self::TRIP_COLUMN)
                ->orWhere('cont.' . self::TRIP_COLUMN, '<', 0)->orWhereColumn('cont.' . self::TRIP_COLUMN, 'cont.contpk')))
            ->orderBy('cont.actcontdate')
            ->get(['cont.contpk', 'cont.contno', 'cont.type', 'cont.nopol', 'cont.exportpk', 'cont.actcontdate', 'cont.gate_userpk', 'export.buyer']);
        $gateLogins = DB::connection('mysql_akses')->table('user')
            ->whereIn('userpk', $waiting->pluck('gate_userpk')->filter()->unique())->pluck('login', 'userpk');
        foreach ($waiting as $r) {
            $v = $last->get($r->contpk);
            if ($v && $v->status === 'pindah') {
                continue;   // sudah tampil di "menuju MIF"
            }
            // selesai muat, sudah meninggalkan pintu: menunggu gate out
            if ($v && $v->status === 'selesai' && isset($board[(int) $v->mif])) {
                $board[(int) $v->mif]['done'][] = $item($v, $v->keluar_at);
                continue;
            }
            $mif = $v ? (int) $v->mif : $this->posMif($gateLogins[$r->gate_userpk] ?? null);
            $entry = $item($r, $r->actcontdate);
            if ($mif && isset($board[$mif])) {
                $board[$mif]['waiting'][] = $entry;
            } else {
                $board['unplaced'][] = $entry;
            }
        }

        // tiba di gerbang, form gate in belum disimpan (rentang sama dengan ShipplanController::inAreaRows)
        if (in_array(self::ARRIVE_COLUMN, $this->contColumns(), true)) {
            $today = Carbon::today();
            $arriving = \App\Services\ContCancel::active(DB::table('cont'))->join('export', 'export.exportpk', '=', 'cont.exportpk')
                ->whereNull('cont.actcontdate')->whereNotNull('cont.' . self::ARRIVE_COLUMN)->whereNull('cont.gate_out_at')
                ->when(in_array('gate_cancel_at', $this->contColumns(), true), fn($q) => $q->whereNull('cont.gate_cancel_at'))
                ->where(fn($q) => $q->whereNull('export.stscancel')->orWhere('export.stscancel', '<>', 1))
                ->whereBetween('export.contdate', [$today->copy()->subDays(30)->toDateString(), $today->copy()->addDays(7)->toDateString()])
                ->when($this->tripReady(), fn($q) => $q->where(fn($w) => $w->whereNull('cont.' . self::TRIP_COLUMN)
                    ->orWhere('cont.' . self::TRIP_COLUMN, '<', 0)->orWhereColumn('cont.' . self::TRIP_COLUMN, 'cont.contpk')))
                ->orderBy('cont.' . self::ARRIVE_COLUMN)
                ->get(array_merge(['cont.contpk', 'cont.contno', 'cont.type', 'cont.nopol', 'cont.exportpk', 'cont.gate_userpk',
                    'cont.' . self::ARRIVE_COLUMN . ' as arrive_at', 'export.buyer'], self::arriveMifReady() ? ['cont.' . self::ARRIVE_MIF_COLUMN . ' as mif_plan'] : []));
            $logins = DB::connection('mysql_akses')->table('user')
                ->whereIn('userpk', $arriving->pluck('gate_userpk')->filter()->unique())->pluck('login', 'userpk');
            foreach ($arriving as $r) {
                $plan = self::mifPlan($r->mif_plan ?? null);
                $mif = $this->posMif($logins[$r->gate_userpk] ?? null) ?: ($plan['first'] ?? null);
                $entry = $item($r, $r->arrive_at);
                $entry->mif = $mif && isset($board[$mif]) ? $mif : null;
                $board['arriving'][] = $entry;
            }
        }
        return $board;
    }

    protected function dockBadge($activeVisits): string
    {
        $pos = $this->posMif();
        $mifs = $pos !== null ? [$pos] : array_keys(self::DOORS);
        $total = array_sum(array_intersect_key(self::doors(), array_flip($mifs)));
        return $activeVisits->whereIn('mif', $mifs)->count() . '/' . $total;
    }

    // riwayat pintu hari ini (masuk pintu, pindah, kosongkan, keluar), terbaru dulu
    protected function dockHistory(): array
    {
        $today = Carbon::today();
        $rows = DB::table(self::STUFFING_TABLE . ' as s')->join('cont', 'cont.contpk', '=', 's.contpk')
            ->where(fn($q) => $q->where('s.masuk_at', '>=', $today)->orWhere('s.keluar_at', '>=', $today))
            ->get(['s.*', 'cont.contno', 'cont.type', 'cont.nopol']);
        $logins = DB::connection('mysql_akses')->table('user')
            ->whereIn('userpk', $rows->pluck('masuk_userpk')->merge($rows->pluck('keluar_userpk'))->filter()->unique())
            ->pluck('login', 'userpk');
        $events = [];
        foreach ($rows as $r) {
            $base = ['contpk' => $r->contpk, 'ident' => $this->identOf($r), 'mif' => (int) $r->mif, 'pintu' => (int) $r->pintu];
            if ($r->status === 'diterima') {
                if (Carbon::parse($r->masuk_at)->gte($today)) {
                    $events[] = $base + ['at' => Carbon::parse($r->masuk_at), 'kind' => 'terima', 'text' => 'Kedatangan pindahan diterima', 'by' => $logins[$r->masuk_userpk] ?? null, 'note' => null, 'fotos' => []];
                }
                continue;
            }
            if ((int) $r->pintu > 0 && Carbon::parse($r->masuk_at)->gte($today)) {
                $events[] = $base + ['at' => Carbon::parse($r->masuk_at), 'kind' => 'masuk', 'text' => 'Masuk ' . self::doorLabel((int) $r->mif, (int) $r->pintu), 'by' => $logins[$r->masuk_userpk] ?? null, 'note' => null];
            }
            if ($r->keluar_at && Carbon::parse($r->keluar_at)->gte($today)) {
                $text = [
                    'pindah' => (\Illuminate\Support\Str::startsWith((string) $r->catatan, 'Dikembalikan') ? 'Dikembalikan ke MIF ' : 'Pindah ke MIF ') . $r->tujuan_mif
                        . ((int) $r->pintu ? '' : ' (tanpa pintu)'),
                    'keluar' => 'Keluar pabrik',
                    'batal'  => 'Pintu dikosongkan (salah pilih)',
                    'selesai' => 'Selesai muat, keluar dari pintu',
                ][$r->status] ?? $r->status;
                $events[] = $base + ['at' => Carbon::parse($r->keluar_at), 'kind' => $r->status, 'text' => $text, 'by' => $logins[$r->keluar_userpk] ?? null, 'note' => $r->catatan,
                    'fotos' => $r->status === 'pindah' ? $this->visitPhotos((int) $r->contpk, (int) $r->stfpk, $r->foto ?? null) : []];
            }
        }
        usort($events, fn($a, $b) => $b['at'] <=> $a['at']);
        return array_map(fn($e) => (object) $e, $events);
    }

    /**
     * Container sedang dalam perjalanan pindah MIF (kunjungan terakhir "pindah", belum diterima MIF tujuan)?
     * Selama itu proses lain (pintu, muat, seal, centang carton, keluar) dikunci untuk semua pos.
     */
    protected function transitVisit(int $contpk): ?object
    {
        if (!$this->doorsReady()) {
            return null;
        }
        $last = DB::table(self::STUFFING_TABLE)->where('contpk', $contpk)->orderByDesc('stfpk')->first();
        return $last && $last->status === 'pindah' && (int) $last->aktif !== 1 ? $last : null;
    }

    // riwayat pintu (cont_stuffing) satu truk LCL dicatat di SP induk: SP anggota membaca riwayat SP induk
    protected function doorPk($cont): int
    {
        $trip = $this->tripReady() ? (int) ($cont->{self::TRIP_COLUMN} ?? 0) : 0;
        return $trip > 0 ? $trip : (int) $cont->contpk;
    }

    /**
     * Baris cont_stuffing SP induk truk LCL diberikan juga ke setiap SP anggota (salinan dengan contpk & exportpk
     * SP anggota), untuk pembaca per SP: kalender ETA, TV dock Packing (api/dockBoard). Tidak ditulis ke table:
     * kunci unik 1 baris aktif per pintu, dan SP yang digabung / dilepas belakangan otomatis ikut benar.
     */
    public static function withTripMembers($rows)
    {
        $rows = collect($rows);
        if ($rows->isEmpty() || !\App\Services\LclTrip::ready()) {
            return $rows;
        }
        $members = DB::table('cont')->whereIn(self::TRIP_COLUMN, $rows->pluck('contpk')->unique()->values()->all())
            ->whereColumn('contpk', '<>', self::TRIP_COLUMN)
            ->get(['contpk', 'exportpk', self::TRIP_COLUMN . ' as trip'])->groupBy('trip');
        return $rows->flatMap(function ($r) use ($members) {
            $out = [$r];
            foreach ($members->get($r->contpk, []) as $m) {
                $copy = clone $r;
                $copy->contpk = $m->contpk;
                if (property_exists($copy, 'exportpk')) {
                    $copy->exportpk = $m->exportpk;
                }
                $out[] = $copy;
            }
            return $out;
        })->values();
    }

    protected function ensureNotInTransit($cont): void
    {
        $t = $this->transitVisit($this->doorPk($cont));
        abort_if($t, 422, $t ? "Container sedang pindah ke MIF {$t->tujuan_mif}. Security MIF {$t->tujuan_mif} harus menekan Terima kedatangan dulu." : '');
    }

    /**
     * MIF tempat container sekarang: kunjungan terakhir (pindah = tujuan), atau pos security yang mencatat gate in.
     */
    protected function currentMif($cont): ?int
    {
        if ($this->doorsReady()) {
            $last = DB::table(self::STUFFING_TABLE)->where('contpk', $this->doorPk($cont))->orderByDesc('stfpk')->first();
            if ($last) {
                return (int) ($last->status === 'pindah' && $last->tujuan_mif ? $last->tujuan_mif : $last->mif);
            }
        }
        $login = !empty($cont->gate_userpk) ? DB::connection('mysql_akses')->table('user')->where('userpk', $cont->gate_userpk)->value('login') : null;
        return $this->posMif($login);
    }

    /**
     * Muat, centang carton, seal & gate out hanya oleh security pos MIF tempat container berada (factory terakhir) dan
     * tidak saat dalam perjalanan pindah MIF. Akun bukan pos security: bebas.
     */
    protected function ensureProcessable($cont): void
    {
        $this->ensureNotInTransit($cont);
        $pos = $this->posMif();
        if ($pos === null) {
            return;
        }
        $mif = $this->currentMif($cont);
        abort_if($mif !== null && $mif !== $pos, 403, "Container ada di MIF {$mif}. Muat, seal dan gate out dicatat oleh security MIF {$mif}.");
    }

    // proses muat / seal / keluar boleh dikerjakan akun ini? (tampilan & Simpan perubahan mode edit)
    protected function processLocked($cont): bool
    {
        if ($this->transitVisit($this->doorPk($cont))) {
            return true;
        }
        $pos = $this->posMif();
        $mif = $pos !== null ? $this->currentMif($cont) : null;
        return $pos !== null && $mif !== null && $mif !== $pos;
    }

    // isian tab Muat (data muat & petugas) terkunci untuk akun ini? Terbuka untuk security MIF tempat container
    // berada dan MIF yang sudah pernah memuatnya (gate in di MIF itu / pernah masuk pintu MIF itu), juga saat pindah.
    protected function loadLocked($cont): bool
    {
        $pos = $this->posMif();
        if ($pos === null || !$this->processLocked($cont)) {
            return false;
        }
        if ($this->doorsReady() && DB::table(self::STUFFING_TABLE)->where('contpk', $this->doorPk($cont))->where('mif', $pos)->exists()) {
            return false;
        }
        $login = !empty($cont->gate_userpk) ? DB::connection('mysql_akses')->table('user')->where('userpk', $cont->gate_userpk)->value('login') : null;
        return $this->posMif($login) !== $pos;
    }

    // catatan "diterima di MIF" (pindahan, belum di pintu) ditutup saat masuk pintu / pindah lagi / keluar
    protected function closeReceived(int $contpk, Carbon $at): void
    {
        if ($this->doorsReady()) {
            DB::table(self::STUFFING_TABLE)->where('contpk', $contpk)->where('status', 'diterima')->whereNull('keluar_at')
                ->update(['keluar_at' => $at, 'keluar_userpk' => Session::get('userpk')]);
        }
    }

    // tutup kunjungan pintu yang masih aktif (dipanggil saat container keluar pabrik)
    protected function closeVisit(int $contpk, string $status, Carbon $at, array $extra = []): int
    {
        if (!$this->doorsReady()) {
            return 0;
        }
        return DB::table(self::STUFFING_TABLE)->where('contpk', $contpk)->where('aktif', 1)->update($extra + [
            'keluar_at'     => $at,
            'keluar_userpk' => Session::get('userpk'),
            'status'        => $status,
            'aktif'         => null,
        ]);
    }

    // petugas security gate in yang tersimpan (NRK) -> [{karid, nama, depnm, src}]; HRD tidak bisa diakses: NRK saja
    protected function inGuards($c): array
    {
        return $this->guardList($c->in_guard_nrks ?? []);
    }

    // daftar NRK petugas security (gate in / gate out) -> [{karid, nama, depnm, src}]; HRD tidak bisa diakses: NRK saja
    protected function guardList(array $nrks): array
    {
        if (!$nrks) {
            return [];
        }
        try {
            $emps = $this->employees($nrks);
        } catch (\Throwable $e) {
            $emps = [];
        }
        return array_map(fn($nrk) => [
            'karid' => $nrk,
            'nama'  => $emps[$nrk]->nama ?? 'NRK ' . $nrk,
            'depnm' => $emps[$nrk]->depnm ?? null,
            'src'   => 'hrd',
        ], $nrks);
    }

    // petugas seal yang tersimpan: kolom => {karid, nama, depnm}; data lama tanpa NRK hanya punya nama
    protected function sealPeople($c): array
    {
        try {
            $emps = $this->employees(array_map(fn($col) => $c->{"{$col}_nrk"} ?? null, array_keys(self::SEAL_PEOPLE)));
        } catch (\Throwable $e) {
            $emps = [];   // HRD tidak bisa diakses: tampilkan nama yang tersimpan saja
        }

        $people = [];
        foreach (array_keys(self::SEAL_PEOPLE) as $col) {
            $nrk = $c->{"{$col}_nrk"} ?? null;
            $name = $c->{$col} ?? null;
            $people[$col] = $nrk || $name ? (object) [
                'karid' => $nrk,
                'nama'  => $name ?: ($emps[$nrk]->nama ?? null),
                'depnm' => $nrk ? ($emps[$nrk]->depnm ?? null) : null,
            ] : null;
        }
        return $people;
    }

    // isian yang sering dipakai, untuk saran ketik (datalist)
    protected function suggestions(): array
    {
        $recent = function (array $cols) {
            $values = collect();
            foreach ($cols as $col) {
                $values = $values->merge(DB::table('cont')->whereNotNull($col)->where($col, '<>', '')
                    ->orderByDesc('contpk')->limit(200)->pluck($col));
            }
            return $values->map(fn($v) => trim($v))->unique()->take(30)->values();
        };

        return [
            'unit'        => $recent(['gate_unit'])->prepend(self::DEFAULT_UNIT)->unique()->values(),
            'country'     => in_array('gate_country', $this->contColumns(), true) ? $recent(['gate_country']) : collect(),
        ];
    }

    // MSKU1234567 -> "MSKU 123456 7" (prefix, nomor seri, check digit)
    protected function formatContNo($no): ?string
    {
        if (!$no) {
            return null;
        }
        $clean = Str::upper(preg_replace('/\s+/', '', $no));
        return preg_match('/^([A-Z]{4})(\d{6})(\d)$/', $clean, $m) ? "{$m[1]} {$m[2]} {$m[3]}" : $no;
    }

    // $guardsRequired: petugas security gate in wajib (simpan pemeriksaan); edit data lama boleh kosong
    protected function validateTruck(Request $request, bool $final, ?bool $guardsRequired = null): array
    {
        $guardsRequired = $guardsRequired ?? $final;
        $req = $final ? 'required' : 'nullable';
        $v = $request->validate([
            'contno'           => 'nullable|string|max:100',
            'gate_unit'        => 'nullable|string|max:100',
            'gate_driver'      => "{$req}|string|max:150",
            'gate_driver_hp'   => ['nullable', 'string', 'max:30', function ($attr, $value, $fail) {
                if (strlen(preg_replace('/\D/', '', $value)) < 10) {
                    $fail('Nomor HP minimal 10 digit.');
                }
            }],
            'gate_sim_no'      => "{$req}|string|max:50",
            'gate_sim_exp'     => "{$req}|date",
            'checklist'        => 'nullable|string|max:20000',
            'gate_result'      => "{$req}|in:0,1",
            'gate_result_note' => ($final ? 'required_if:gate_result,0|' : '') . 'nullable|string|max:255',
        ], [
            'gate_driver.required'         => 'Isi nama driver.',
            'gate_sim_no.required'         => 'Isi nomor SIM driver.',
            'gate_sim_exp.required'        => 'Isi masa berlaku SIM.',
            'gate_sim_exp.date'            => 'Tanggal masa berlaku SIM tidak valid.',
            'gate_result.required'         => 'Pilih hasil pemeriksaan.',
            'gate_result_note.required_if' => 'Tulis alasan container tidak lulus.',
        ]);

        $text = fn($key) => isset($v[$key]) && trim($v[$key]) !== '' ? trim($v[$key]) : null;
        $answers = $this->parseChecklist($v['checklist'] ?? null);

        // pelat nomor truk (nopol) diisi EXIM di shipment plan, tidak diubah security
        $data = [
            // perusahaan angkutan = forwarder dari shipment plan; unit pemuat bawaan Finishing
            'gate_transporter' => $this->forwarderName($request->route('contpk')),
            'gate_unit'        => $text('gate_unit') ?: self::DEFAULT_UNIT,
            'gate_driver'      => $text('gate_driver'),
            'gate_driver_hp'   => $text('gate_driver_hp'),
            'gate_sim_no'      => isset($v['gate_sim_no']) ? Str::upper(trim($v['gate_sim_no'])) : null,
            'gate_sim_exp'     => !empty($v['gate_sim_exp']) ? Carbon::parse($v['gate_sim_exp'])->toDateString() : null,
            'gate_checklist'   => $answers ? json_encode($answers) : null,
            'gate_result'      => isset($v['gate_result']) && $v['gate_result'] !== '' ? (int) $v['gate_result'] : null,
            'gate_result_note' => $text('gate_result_note'),
        ];
        // jenis truk: tidak wajib; pilihan TRUCK_TYPES atau "Lainnya" lalu diketik (dikirim JS sebagai teksnya)
        if ($this->truckTypeReady() && $request->has(self::TRUCK_TYPE_COLUMN)) {
            $type = trim(preg_replace('/\s+/', ' ', (string) $request->input(self::TRUCK_TYPE_COLUMN)));
            if ($type === self::TRUCK_TYPE_OTHER) {
                throw ValidationException::withMessages([self::TRUCK_TYPE_COLUMN => ['Tulis jenis truk lainnya.']]);
            }
            if (mb_strlen($type) > 50) {
                throw ValidationException::withMessages([self::TRUCK_TYPE_COLUMN => ['Jenis truk maksimal 50 karakter.']]);
            }
            // ketikan yang sama dengan pilihan (beda huruf besar/kecil) disimpan sesuai pilihan
            $known = collect(self::TRUCK_TYPES)->first(fn($t) => Str::lower($t) === Str::lower($type));
            $data[self::TRUCK_TYPE_COLUMN] = $type === '' ? null : ($known ?? $type);
        }
        // petugas security saat gate in (wajib saat simpan pemeriksaan, kalau kolomnya sudah ada)
        // catatan pemeriksaan: tidak wajib
        if ($this->checkNoteReady() && $request->has(self::CHECK_NOTE_COLUMN)) {
            $note = $request->validate([self::CHECK_NOTE_COLUMN => 'nullable|string|max:' . self::CHECK_NOTE_MAX],
                [self::CHECK_NOTE_COLUMN . '.max' => 'Catatan pemeriksaan maksimal ' . self::CHECK_NOTE_MAX . ' karakter.'])[self::CHECK_NOTE_COLUMN] ?? null;
            $data[self::CHECK_NOTE_COLUMN] = $note !== null && trim($note) !== '' ? trim(preg_replace("/\r\n?/", "\n", $note)) : null;
        }
        if ($this->inGuardsReady()) {
            $data[self::IN_GUARDS_COLUMN] = $this->validateGuards($request, 'gate_in_guards', $guardsRequired);
        }
        // no. container dari shipment plan; security hanya boleh mengisi kalau masih kosong
        if (!empty($v['contno'])) {
            $data['contno_new'] = Str::upper(preg_replace('/\s+/', '', $v['contno']));
        }

        return $this->applyContNo($request->route('contpk'), $data);
    }

    // petugas security (gate_in_guards / gate_out_guards) dari scan ID card / cari -> "NRK,NRK" atau null
    protected function validateGuards(Request $request, string $field, bool $required): ?string
    {
        $request->validate([
            $field        => ($required ? 'required|' : 'nullable|') . 'array|max:' . self::MAX_GUARDS,
            $field . '.*' => 'string|max:100',
        ], [
            $field . '.required' => 'Scan ID card / cari minimal 1 petugas security.',
            $field . '.max'      => 'Petugas security maksimal ' . self::MAX_GUARDS . ' orang.',
        ]);
        $errors = [];
        $lists = [$field => $this->parsePeople((array) $request->input($field, []), self::PEOPLE_SOURCES[$field], $field, $errors)];
        $people = $this->resolvePeople($lists, $errors);
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        // cukup NRK (kolom varchar 100); nama & department dibaca ulang dari HRD saat ditampilkan
        return $people[$field] ? implode(',', array_column($people[$field], 'karid')) : null;
    }

    protected function forwarderName($contpk): ?string
    {
        $name = DB::table('cont')->leftJoin('fwd', 'fwd.fwdpk', '=', 'cont.fwdpk')
            ->where('cont.contpk', (int) $contpk)->value('fwd.fwdnm');
        return trim((string) $name) !== '' ? trim($name) : null;
    }

    protected function applyContNo($contpk, array $data): array
    {
        if (isset($data['contno_new'])) {
            $current = DB::table('cont')->where('contpk', $contpk)->value('contno');
            if (empty($current)) {
                $data['contno'] = $data['contno_new'];
            }
            unset($data['contno_new']);
        }
        return $data;
    }

    // container yang bisa diubah security: ada, kolom gate siap, belum tercatat tiba
    // ($afterArrival: boleh juga yang sudah tiba / keluar, untuk mode edit)
    protected function editableCont($contpk, bool $afterArrival = false)
    {
        abort_unless($this->gateColumnsReady(), 503, 'Kolom gate pada table cont belum lengkap. Hubungi IT.');

        $cont = DB::table('cont')->where('contpk', (int) $contpk)->first();
        abort_unless($cont, 404, 'Container tidak ditemukan.');
        abort_if(\App\Services\ContCancel::isCancelled($cont), 422, 'Truk / container ini sudah dibatalkan.');
        abort_if(!$afterArrival && !empty($cont->actcontdate), 422, 'Kedatangan container ini sudah tercatat.');
        $this->guardTrip($cont);

        return $cont;
    }

    // container untuk simpan muat / seal / keluar: data truk LCL (jam muat dari SP lain) disatukan dulu
    protected function truckCont($contpk)
    {
        $cont = DB::table('cont')->where('contpk', (int) $contpk)->first();
        abort_unless($cont, 404, 'Container tidak ditemukan.');
        abort_if(\App\Services\ContCancel::isCancelled($cont), 422, 'Truk / container ini sudah dibatalkan.');
        $this->guardTrip($cont);
        $this->syncTrip($cont->contpk);

        return DB::table('cont')->where('contpk', $cont->contpk)->first();
    }

    // ====================================================================
    // Truk LCL bersama (lihat TRIP_COLUMN); grup ditentukan Manager EXIM, logika data di App\Services\LclTrip
    // ====================================================================

    /**
     * Nilai cont.mif_tiba -> ['first' => MIF tiba pertama, 'next' => MIF lanjutan (gabungan) / null]; null kalau kosong / tidak valid.
     * 1 / 2 = satu MIF, 12 / 21 = gabungan (digit pertama = tiba pertama).
     */
    public static function mifPlan($value): ?array
    {
        $v = (int) $value;
        if (isset(self::DOORS[$v])) {
            return ['first' => $v, 'next' => null];
        }
        $first = intdiv($v, 10);
        $next = $v % 10;
        return $v >= 10 && $v < 100 && $first !== $next && isset(self::DOORS[$first], self::DOORS[$next])
            ? ['first' => $first, 'next' => $next] : null;
    }

    // rute lokasi untuk kartu / form: "MIF 1", gabungan "MIF 1 → MIF 2"; null kalau EXIM belum memilih
    public static function mifRoute($c): ?string
    {
        if (empty($c->mif_tiba)) {
            return null;
        }
        return 'MIF ' . $c->mif_tiba . (!empty($c->mif_next) ? ' → MIF ' . $c->mif_next : '');
    }

    // kolom cont.mif_tiba sudah ada (lihat ARRIVE_MIF_COLUMN); dipakai juga ShipplanController & email pengingat
    public static function arriveMifReady(): bool
    {
        static $ready = null;
        if ($ready === null) {
            // hanya hasil "sudah ada" yang di-cache, supaya langsung aktif begitu kolom ditambahkan
            $ready = \Illuminate\Support\Facades\Cache::get('gate:mif-tiba-column')
                || \Illuminate\Support\Facades\Schema::hasColumn('cont', self::ARRIVE_MIF_COLUMN);
            if ($ready) {
                try {
                    \Illuminate\Support\Facades\Cache::put('gate:mif-tiba-column', true, 3600);
                } catch (\Throwable $e) {
                    // folder cache tidak bisa ditulis user ini (mis. CLI vs web server): cukup tanpa cache
                }
            }
        }
        return $ready;
    }

    protected function tripReady(): bool
    {
        return \App\Services\LclTrip::ready();
    }

    // Daftar container: SP anggota truk disembunyikan, SP induk membawa ->members (semua SP truk, urut contpk)
    protected function groupTrips($all)
    {
        if (!$this->tripReady()) {
            return $all;
        }
        $byPk = $all->keyBy('contpk');
        $hidden = [];
        foreach ($all->filter(fn($c) => $c->trip)->groupBy('trip') as $trip => $rows) {
            $rows = $rows->sortBy('contpk')->values();
            // induk hanya baris contpk = trip yang masih bertanda trip itu; induk yang sudah lepas (gate_trip dikosongkan,
            // mis. di-reset / dipakai truk lain) tidak dipakai: SP anggota tersisa tampil sebagai truk sendiri
            $leader = $byPk->get((int) $trip);
            $leader = $leader && (int) $leader->trip === (int) $trip ? $leader : $rows->first();
            $leader->members = $rows;
            foreach ($rows as $r) {
                if ($r !== $leader) {
                    $hidden[$r->contpk] = true;
                }
            }
        }
        return $all->reject(fn($c) => isset($hidden[$c->contpk]))->values();
    }

    // SP induk yang dipakai untuk membuka container ini (contpk sendiri kalau bukan truk bersama)
    protected function tripLeaderPk($c): int
    {
        return (int) ($c->trip ?: $c->contpk);
    }

    // semua SP di truk SP induk $c (termasuk $c), urut contpk
    protected function tripMembers($c)
    {
        if (!$c->trip) {
            return collect([$c]);
        }
        $ready = $this->gateColumnsReady();
        return $this->containerQuery($ready, false)->where('cont.' . self::TRIP_COLUMN, $c->trip)->orderBy('cont.contpk')->get()
            ->map(fn($r) => (int) $r->contpk === (int) $c->contpk ? $c : $this->decorate($r, $ready))->values();
    }

    // data truk hanya diubah lewat SP induk
    protected function guardTrip($cont): void
    {
        $trip = $this->tripReady() ? (int) ($cont->{self::TRIP_COLUMN} ?? 0) : 0;
        abort_if($trip > 0 && $trip !== (int) $cont->contpk, 422, 'SP ini satu truk LCL dengan SP lain. Data truk diisi lewat SP induk, muat ulang halaman.');
    }

    protected function syncTrip($leaderPk): void
    {
        \App\Services\LclTrip::sync($leaderPk);
    }

    protected function tripSeal($c): ?string
    {
        return \App\Services\LclTrip::seal($c);
    }

    // gate_foto_cont -> ["depan" => file|null, ..., "lama" => [file, ...]] (lihat CONT_PHOTO_SLOTS)
    protected function contPhotos($cont): array
    {
        $raw = json_decode($cont->gate_foto_cont ?? '', true);
        $raw = is_array($raw) ? $raw : [];
        $isList = $raw && array_keys($raw) === range(0, count($raw) - 1);

        $photos = [];
        foreach (array_keys(self::CONT_PHOTO_SLOTS) as $slot) {
            $photos[$slot] = !$isList && is_string($raw[$slot] ?? null) ? $raw[$slot] : null;
        }
        $old = $isList ? $raw : ($raw['lama'] ?? []);
        $photos['lama'] = array_values(array_filter(is_array($old) ? $old : [], 'is_string'));
        return $photos;
    }

    protected function encodeContPhotos(array $photos): ?string
    {
        $data = array_filter(array_intersect_key($photos, self::CONT_PHOTO_SLOTS));
        if ($photos['lama']) {
            $data['lama'] = array_values($photos['lama']);
        }
        return $data ? json_encode($data) : null;
    }

    // label sisi container yang belum difoto
    protected function contPhotosMissing($cont): array
    {
        $photos = $this->contPhotos($cont);
        $missing = [];
        foreach (self::CONT_PHOTO_SLOTS as $slot => [$label]) {
            if (!$photos[$slot]) {
                $missing[] = $label;
            }
        }
        return $missing;
    }

    // semua file foto container: sisi yang sudah difoto + foto lama
    protected function fotoList($cont): array
    {
        $photos = $this->contPhotos($cont);
        return array_merge(array_values(array_filter(array_intersect_key($photos, self::CONT_PHOTO_SLOTS))), $photos['lama']);
    }

    /**
     * Kompres foto di server (GD) kalau masih lebih besar dari MAX_FOTO_SIDE atau > 600 KB,
     * mis. perangkat gagal mengompres. Hasil JPEG; mengembalikan ekstensi baru, null kalau tidak diubah.
     */
    protected function compactImage(string $path, string $mime): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }
        $size = @getimagesize($path);
        if (!$size || (max($size[0], $size[1]) <= self::MAX_FOTO_SIDE && filesize($path) <= 600 * 1024)) {
            return null;
        }
        $img = @imagecreatefromstring(file_get_contents($path));
        if (!$img) {
            return null;
        }

        // foto kamera menyimpan arah putar di EXIF; GD tidak membacanya
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $angle = [3 => 180, 6 => -90, 8 => 90][(int) (@exif_read_data($path)['Orientation'] ?? 1)] ?? 0;
            if ($angle) {
                $img = imagerotate($img, $angle, 0);
            }
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, self::MAX_FOTO_SIDE / max($w, $h));
        $nw = (int) round($w * $scale);
        $nh = (int) round($h * $scale);
        $out = imagecreatetruecolor($nw, $nh);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));   // latar putih untuk PNG transparan
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $ok = imagejpeg($out, $path, self::FOTO_QUALITY);
        imagedestroy($img);
        imagedestroy($out);
        clearstatcache(true, $path);

        return $ok ? 'jpg' : null;
    }

    protected function mediaFolder($contpk): string
    {
        return public_path('upload/gate/' . (int) $contpk);
    }

    // kolom foto dokumentasi pindah MIF (cont_stuffing.foto, JSON daftar nama file) sudah ada?
    protected function visitFotoReady(): bool
    {
        static $ready = null;
        return $ready ?? ($ready = $this->doorsReady() && Schema::hasColumn(self::STUFFING_TABLE, 'foto'));
    }

    /**
     * Foto dokumentasi pindah MIF satu kunjungan (cont_stuffing.stfpk) -> [url, ...]. Dari kolom foto (JSON nama file);
     * data lama / kolom belum ada: cari file pindah_<stfpk>_*.jpg di folder media container.
     */
    protected function visitPhotos(int $contpk, int $stfpk, ?string $foto = null): array
    {
        $files = json_decode((string) $foto, true);
        if (!is_array($files) || !$files) {
            $files = array_map('basename', glob($this->mediaFolder($contpk) . "/pindah_{$stfpk}_*") ?: []);
            sort($files);
        }
        return array_values(array_map(fn($f) => asset('public/upload/gate/' . $contpk . '/' . basename($f)), array_filter($files, 'is_string')));
    }

    protected function deleteMedia($contpk, ?string $file): void
    {
        if ($file && basename($file) === $file) {
            @unlink($this->mediaFolder($contpk) . '/' . $file);
        }
    }

    protected function mediaPayload($contpk): array
    {
        $cols = array_merge(['gate_foto_id', 'gate_foto_cont', 'gate_video'], $this->outMediaReady() ? [self::OUT_MEDIA_COLUMN] : [],
            $this->stuffReady() ? ['gate_close_at'] : []);
        $cont = DB::table('cont')->where('contpk', $contpk)->first($cols);
        $url = fn($f) => $f ? asset('public/upload/gate/' . (int) $contpk . '/' . $f) : null;

        $out = $this->outMedia($cont);
        $outPayload = [
            'out_video'    => $url($out['out_video']),
            'out_exit_at'  => $out['out_exit_at'] ? Carbon::parse($out['out_exit_at'])->isoFormat('HH:mm, D MMM YYYY') : null,
            'out_close_at' => !empty($cont->gate_close_at) ? Carbon::parse($cont->gate_close_at)->isoFormat('HH:mm, D MMM YYYY') : null,
        ];
        foreach (array_keys(self::OUT_PHOTO_KINDS) as $kind) {
            $outPayload[$kind] = array_map(fn($f) => ['file' => $f, 'url' => $url($f)], $out[$kind]);
        }

        $photos = $this->contPhotos($cont);
        return [
            'id'       => $url($cont->gate_foto_id),
            'video'    => $url($cont->gate_video),
            'cont'     => array_map($url, array_intersect_key($photos, self::CONT_PHOTO_SLOTS)),
            'cont_old' => array_map(fn($f) => ['file' => $f, 'url' => $url($f)], $photos['lama']),
            'out'      => $outPayload,
        ];
    }
}
