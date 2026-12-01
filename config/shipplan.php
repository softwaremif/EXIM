<?php

return [

    // Notifikasi email harian ke PIC (shipplan:notify-stuffing-complete):
    // data container belum lengkap (ECA H-1 / hari H / lewat) & Cont Leave belum Set Complete Shipment
    'stuffing_notif' => [
        // pengingat data container hanya untuk ECA (export.contdate) mulai tanggal ini (Y-m-d).
        // Kosong = tanpa batas. Tidak berlaku untuk pengingat Cont Leave.
        'start_date' => env('STUFFING_NOTIF_START_DATE'),

        // daftar email PIC (akses.user.email) yang diproses, pisah koma.
        // Kosong = semua PIC.
        'only_users' => array_values(array_filter(array_map('trim',
            explode(',', (string) env('STUFFING_NOTIF_ONLY_USERS', ''))))),

        // kalau diisi, SEMUA email dialihkan ke alamat ini (mode uji)
        'redirect_to' => env('STUFFING_NOTIF_REDIRECT_TO'),

        // CC tiap email ke alamat ini (monitoring), pisah koma. Kosong = tanpa CC.
        'cc' => array_values(array_filter(array_map('trim',
            explode(',', (string) env('STUFFING_NOTIF_CC', ''))))),
    ],

];
