<!doctype html>
<html>

<head>
    <meta charset="utf-8">
</head>

<body style="margin:0;padding:24px;background:#F5F6F8;font-family:Arial,Helvetica,sans-serif;color:#101828;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:760px;margin:0 auto;background:#FFFFFF;border:1px solid #EAECF0;border-radius:8px;">
        <tr>
            <td style="padding:24px;">
                @if ($originalTo)
                    <div style="margin-bottom:16px;padding:8px 12px;background:#FFF4E5;color:#B98900;font-size:12px;border-radius:6px;">
                        Mode uji &mdash; email ini seharusnya dikirim ke <b>{{ $originalTo }}</b>
                    </div>
                @endif

                <p style="margin:0 0 12px;font-size:14px;">Halo {{ $pic->login }},</p>

                {{-- (1) ECA H-1 / hari H / sudah lewat, no. container / pelat truk belum diisi (NotifyStuffingComplete::dataDue) --}}
                @if (!empty($pending))
                <p style="margin:0 0 4px;font-size:15px;font-weight:bold;">Lengkapi data sebelum container / truk datang</p>
                <p style="margin:0 0 12px;font-size:14px;line-height:1.5;">
                    ECA shipment berikut <b>besok, hari ini, atau sudah lewat</b>, tetapi <b>no. container / pelat truk / lokasi tiba (MIF)
                    belum diisi</b>. Data ini dipakai Security untuk mencocokkan container / truk yang datang di gate dan menyiapkan
                    pos MIF tujuan. Mohon dilengkapi di menu <b>Shipment Plan</b> &rsaquo; edit container.
                </p>

                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr style="background:#F9FAFB;text-align:left;color:#475467;">
                            <th style="border-bottom:1px solid #EAECF0;">ID Shipplan</th>
                            <th style="border-bottom:1px solid #EAECF0;">OP / Buyer</th>
                            <th style="border-bottom:1px solid #EAECF0;">ECA</th>
                            <th style="border-bottom:1px solid #EAECF0;">Belum diisi</th>
                            <th style="border-bottom:1px solid #EAECF0;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pending as $s)
                            @php $ecaColor = $s['eca_days'] < 0 ? '#D92D20' : ($s['eca_days'] === 0 ? '#DC6803' : '#2F6FED'); @endphp
                            <tr>
                                <td style="border-bottom:1px solid #EAECF0;font-weight:bold;">{{ $s['idship'] }}</td>
                                <td style="border-bottom:1px solid #EAECF0;">
                                    {{ $s['op'] ?: '-' }}<br>
                                    <span style="color:#667085;font-size:12px;">{{ $s['buyer'] ?: '-' }}</span>
                                </td>
                                <td style="border-bottom:1px solid #EAECF0;white-space:nowrap;">
                                    {{ $s['eca'] }}<br>
                                    <span style="color:{{ $ecaColor }};font-size:12px;font-weight:bold;">{{ $s['eca_when'] }}</span>
                                </td>
                                <td style="border-bottom:1px solid #EAECF0;color:#B42318;">{!! implode('<br>', array_map('e', $s['missing'])) !!}</td>
                                <td style="border-bottom:1px solid #EAECF0;">
                                    <a href="{{ $s['url'] }}" style="color:#2F6FED;text-decoration:none;">Buka</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @endif

                {{-- (2) stuffing 100% & Cont Leave, belum Set Complete Shipment (NotifyStuffingComplete::leaveDue) --}}
                @if (!empty($shipments))
                @if (!empty($pending))
                    <p style="margin:28px 0 4px;font-size:15px;font-weight:bold;">Cont Leave &ndash; belum Set Complete Shipment</p>
                @endif
                <p style="margin:0 0 16px;font-size:14px;line-height:1.5;">
                    Shipment berikut <b>sudah 100% stuffing</b> dan container-nya <b>sudah keluar factory</b>
                    (status <b>Cont Leave</b>), please<b> Set Complete Shipment</b>.
                </p>

                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr style="background:#F9FAFB;text-align:left;color:#475467;">
                            <th style="border-bottom:1px solid #EAECF0;">ID Shipplan</th>
                            <th style="border-bottom:1px solid #EAECF0;">OP / Buyer</th>
                            <th style="border-bottom:1px solid #EAECF0;">Container / Truk</th>
                            <th style="border-bottom:1px solid #EAECF0;">Keluar pabrik</th>
                            <th style="border-bottom:1px solid #EAECF0;text-align:center;">Stuffing</th>
                            <th style="border-bottom:1px solid #EAECF0;">Closing Due</th>
                            <th style="border-bottom:1px solid #EAECF0;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($shipments as $s)
                            <tr>
                                <td style="border-bottom:1px solid #EAECF0;font-weight:bold;">{{ $s['idship'] }}</td>
                                <td style="border-bottom:1px solid #EAECF0;">
                                    {{ $s['op'] ?: '-' }}<br>
                                    <span style="color:#667085;font-size:12px;">{{ $s['buyer'] ?: '-' }}</span>
                                </td>
                                <td style="border-bottom:1px solid #EAECF0;">{{ implode(', ', $s['conts']) ?: '-' }}</td>
                                <td style="border-bottom:1px solid #EAECF0;">{{ $s['leave_at'] ?: '-' }}</td>
                                <td style="border-bottom:1px solid #EAECF0;text-align:center;color:#12A150;font-weight:bold;">
                                    {{ number_format($s['loaded']) }} / {{ number_format($s['total']) }} ctn
                                </td>
                                <td style="border-bottom:1px solid #EAECF0;">{{ $s['closetime'] ?: '-' }}</td>
                                <td style="border-bottom:1px solid #EAECF0;">
                                    <a href="{{ $s['url'] }}" style="color:#2F6FED;text-decoration:none;">Buka</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- petunjuk Set Complete Shipment; gambar disisipkan di email (inline), tidak perlu akses server --}}
                @php $guideImg = public_path('img/email/set-complete-shipment.png'); @endphp
                <div style="margin-top:24px;padding:16px;background:#F9FAFB;border:1px solid #EAECF0;border-radius:8px;">
                    <p style="margin:0 0 8px;font-size:14px;font-weight:bold;">Cara Set Complete Shipment</p>
                    <ol style="margin:0 0 12px;padding-left:20px;font-size:13px;line-height:1.6;">
                        <li>Buka menu <b>Shipment Plan</b> di EXIM (atau klik <b>Buka</b> pada tabel di atas).</li>
                        <li>Pada baris shipment berstatus <b>Cont Leave</b> (stuffing 100%), klik tombol titik tiga <b>&#8942;</b> di kolom paling kanan.</li>
                        <li>Pilih <b>Set Complete Shipment</b>, lalu klik <b>Ya, complete</b>.</li>
                    </ol>
                    @if (isset($message) && is_file($guideImg))
                        <img src="{{ $message->embed($guideImg) }}" alt="Menu Set Complete Shipment" width="320"
                            style="display:block;max-width:100%;height:auto;border:1px solid #EAECF0;border-radius:8px;">
                    @endif
                </div>
                @endif

                <p style="margin:20px 0 0;font-size:12px;color:#98A2B3;">
                    Email otomatis dari sistem EXIM, dikirim setiap hari pukul 08:00. Pengingat dikirim maksimal 1x sehari
                    per shipment selama data container / pelat truk belum diisi atau status masih Cont Leave.
                </p>
            </td>
        </tr>
    </table>
</body>

</html>
