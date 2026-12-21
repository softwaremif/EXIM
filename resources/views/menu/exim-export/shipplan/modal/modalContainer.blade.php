<div class="modal fade" id="modalCreateContainer" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content mc-content">

            <!-- HEADER -->
            <style>
                /* Header modal: teks panjang (Order / PO) wajib wrap supaya
                   tidak mendorong tombol close keluar modal. */
                #modalCreateContainer .mc-header {
                    align-items: flex-start;
                }

                #modalCreateContainer .mc-header-text {
                    flex: 1 1 auto;
                    min-width: 0;
                }

                #modalCreateContainer .mc-subtitle {
                    display: flex;
                    flex-direction: column;
                    gap: 2px;
                    margin-top: 6px;
                    max-height: 96px;
                    overflow-y: auto;
                    padding-right: 4px;
                }

                #modalCreateContainer .mc-subtitle > span {
                    display: block;
                    overflow-wrap: anywhere;
                    line-height: 1.45;
                }

                #modalCreateContainer .mc-subtitle > span:empty {
                    display: none;
                }

                #modalCreateContainer .mc-subtitle::-webkit-scrollbar {
                    width: 4px;
                }

                #modalCreateContainer .mc-subtitle::-webkit-scrollbar-thumb {
                    background: rgba(255, 255, 255, .35);
                    border-radius: 4px;
                }

                #modalCreateContainer .mc-close {
                    flex-shrink: 0;
                }

                /* tab Container Leave: data keluar dari security (baca saja) */
                #modalCreateContainer .gate-leave-block { margin-top: 16px; }
                /* grup foto berjajar ke samping (turun ke baris berikutnya kalau tidak muat) */
                #modalCreateContainer [data-gate="media"] { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 14px 20px; }
                #modalCreateContainer .gate-media-group { flex: none; min-width: 0; }
                #modalCreateContainer .gate-media-group__title { font-size: 12px; font-weight: 600; color: #5f6b7a; margin-bottom: 6px; white-space: nowrap; }
                #modalCreateContainer .gate-thumbs { display: flex; flex-wrap: wrap; gap: 6px; }
                #modalCreateContainer .gate-thumbs a { display: block; width: 88px; height: 88px; border-radius: 8px; overflow: hidden; border: 1px solid #dfe3ea; background: #f4f6f9; }
                #modalCreateContainer .gate-thumbs img { width: 100%; height: 100%; object-fit: cover; display: block; }
                #modalCreateContainer .gate-video { display: block; width: 157px; height: 88px; border-radius: 8px; background: #000; object-fit: cover; }
                #modalCreateContainer .gate-media-group--video .gate-video:fullscreen { object-fit: contain; }
                #modalCreateContainer .gate-empty { font-size: 13px; color: #8a94a3; }
                #modalCreateContainer .mc-arrival-text { padding: 6px 0; font-size: .95rem; font-weight: 600; color: #101828; }
                #modalCreateContainer .mc-arrival-text.is-empty { font-weight: 400; color: #98A2B3; font-style: italic; }
                #modalCreateContainer .mc-sync-buyer { display: inline-flex; align-items: center; gap: 4px; margin-left: 2px; padding: 1px 8px; border: 1px solid #c9d6f2; border-radius: 999px; background: #fff; color: #2F6FED; font-size: 12px; font-weight: 600; line-height: 18px; cursor: pointer; }
                #modalCreateContainer .mc-sync-buyer:hover { background: #EAF2FF; }
                #modalCreateContainer .mc-sync-buyer:disabled { opacity: .6; cursor: wait; }
                #modalCreateContainer .mc-sync-buyer.is-busy i { animation: mcSpin 1s linear infinite; }
                /* pemberitahuan data PO beda dengan MD / Packing (PoSync::check) */
                #modalCreateContainer .mc-posync { display: flex; gap: 10px; align-items: flex-start; margin: 0 20px 10px; padding: 10px 12px; border: 1px solid #F5D58A; border-radius: 10px; background: #FFF8E6; color: #7A4B00; font-size: 13px; line-height: 18px; }
                #modalCreateContainer .mc-posync > i { font-size: 16px; line-height: 18px; color: #B7791F; }
                #modalCreateContainer .mc-posync__body { flex: 1; min-width: 0; }
                #modalCreateContainer .mc-posync__body ul { margin: 4px 0 0; padding-left: 18px; max-height: 96px; overflow-y: auto; }
                #modalCreateContainer .mc-posync__body b { font-weight: 700; }
                #modalCreateContainer .mc-posync .mc-sync-buyer { flex: none; }
                /* truk / container sudah tiba di MIF (window.mcArriveLock): isian identitas di-disable */
                #modalCreateContainer .mc-arrived-banner { display: flex; gap: 10px; margin: 0 0 12px; padding: 10px 12px; border: 1px solid #F5C2C0; border-radius: 10px; background: #FFF1F0; color: #8A1C1C; font-size: 13px; line-height: 18px; }
                #modalCreateContainer .mc-arrived-banner > i { font-size: 16px; color: #C53030; }
                #modalCreateContainer .mc-arrived-note { margin: 0 0 10px; padding: 6px 10px; border-radius: 8px; background: #FFF1F0; color: #8A1C1C; font-size: 12px; line-height: 16px; }
                #modalCreateContainer .container-item input:disabled { background: #F3F4F6; cursor: not-allowed; }
                @keyframes mcSpin { to { transform: rotate(360deg); } }
                /* lokasi container (cont.mif_tiba: 1, 2, gabungan 12 / 21), lihat window.mcMif di bawah */
                #modalCreateContainer .mc-mif-group .mc-choice { background: #fff; }
                #modalCreateContainer .mc-mif-group .mc-choice.is-active { border-color: #2F6FED; background: #EAF2FF; color: #2F6FED; }
                #modalCreateContainer .mc-mif-group.is-invalid .mc-choice { border-color: #F04438; }
                #modalCreateContainer .mc-mif-first { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; margin-top: 10px; padding: 10px 12px; border-radius: 10px; background: #F9FAFB; border: 1px dashed #D0D5DD; }
                #modalCreateContainer .mc-mif-first[hidden] { display: none; }
                #modalCreateContainer .mc-mif-first__label { font-size: 13px; font-weight: 600; color: #344054; white-space: nowrap; }
                #modalCreateContainer .mc-mif-first .mc-mif-group { flex: 1 1 220px; }
                #modalCreateContainer .mc-mif-hint { margin-top: 6px; }
                #modalCreateContainer .mc-mif-hint.is-error { color: #D92D20; font-weight: 600; }
                #modalCreateContainer .mc-req { color: #D92D20; }
            
    /* truk / container batal (mcCancelled): kartu riwayat terkunci + watermark */
    .mc-cancelled { margin-top: 14px; }
    .mc-cancelled__title { font-size: .74rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #B42318; margin-bottom: 8px; }
    .mc-cancelled__card { position: relative; overflow: hidden; padding: 14px 16px; margin-bottom: 10px; border: 1px dashed #FDA29B; border-radius: 12px; background: #FEF3F2; color: #667085; cursor: not-allowed; user-select: text; }
    .mc-cancelled__card > *:not(.mc-cancelled__mark) { position: relative; z-index: 1; }
    .mc-cancelled__mark { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; transform: rotate(-14deg); font: 800 clamp(1.4rem, 4vw, 2.4rem)/1 system-ui, sans-serif; letter-spacing: .12em; color: rgba(180, 35, 24, .13); white-space: nowrap; pointer-events: none; }
    .mc-cancelled__head { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 6px; }
    .mc-cancelled__head b { font-family: ui-monospace, monospace; font-size: .95rem; color: #475467; text-decoration: line-through; text-decoration-color: rgba(180, 35, 24, .5); }
    .mc-cancelled__type { font-size: .72rem; font-weight: 700; padding: 1px 8px; border-radius: 999px; background: #F2F4F7; color: #475467; }
    .mc-cancelled__badge { margin-left: auto; font-size: .72rem; font-weight: 700; padding: 2px 10px; border-radius: 999px; background: #B42318; color: #fff; }
    .mc-cancelled__meta { display: grid; grid-template-columns: max-content 1fr; gap: 2px 12px; margin: 0; font-size: .8rem; }
    .mc-cancelled__meta dt { font-weight: 600; color: #98A2B3; }
    .mc-cancelled__meta dd { margin: 0; color: #344054; overflow-wrap: anywhere; }
    .mc-cancelled__by { color: #98A2B3; }
    .mc-cancelled__note { margin: 8px 0 0; font-size: .74rem; color: #B42318; }
</style>
            <div class="mc-header">
                <div class="mc-header-icon"><i class="bi bi-box-seam"></i></div>
                <div class="mc-header-text">
                    <h5 class="mc-title">Edit Shipment Plan</h5>
                    <div class="mc-subtitle">
                        <span id="ordnop"></span>
                        <span id="buyerp"></span>
                        {{-- buyer SP diambil ulang dari data MD (mis. SP dibuat sebelum MD mengisi buyer) --}}
                        <button type="button" class="mc-sync-buyer" id="btnSyncBuyer" title="Sinkron buyer dari data MD (POref ikut disamakan dengan Packing)">
                            <i class="bi bi-arrow-repeat"></i> Sinkron buyer dari MD
                        </button>
                        <span id="POnop"></span>
                        {{-- truk LCL bersama (diatur Manager EXIM lewat menu "Satu truk (LCL)") --}}
                        <span id="truckp"></span>
                    </div>
                </div>
                <button type="button" class="mc-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            {{-- data PO SP ini yang beda dengan MD / Packing (acuan popk, PoSync::check); tombol = Sinkron buyer dari MD --}}
            <div class="mc-posync d-none" id="mcPoSync" role="status">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div class="mc-posync__body" id="mcPoSyncBody"></div>
                <button type="button" class="mc-sync-buyer" data-posync-apply><i class="bi bi-arrow-repeat"></i> Sinkron sekarang</button>
            </div>

            <!-- TAB NAV -->
            <div class="mc-tabs" id="mcTabs">
                <button type="button" class="mc-tab active" data-tab="shipplan">
                    <i class="bi bi-journal-bookmark-fill"></i> First Plan Shipment
                </button>
                <button type="button" class="mc-tab" data-tab="capacity">
                    <i class="bi bi-speedometer2"></i> Forwarder Confirm
                </button>
                <button type="button" class="mc-tab" data-tab="info">
                    <i class="bi bi-truck"></i> Container in Factory
                </button>
                <button type="button" class="mc-tab" data-tab="schedule">
                    <i class="bi bi-calendar-week"></i> Container Leave
                </button>
                <span class="mc-tab-indicator"></span>
            </div>

            <form id="formCreateContainer">
                <div class="modal-body mc-body">
                    <input type="hidden" name="exportpk" id="exportpk" value="">

                    <!-- TAB 1: Shipplan -->
                    <div class="mc-pane active" data-pane="shipplan">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="mc-label"><i class="bi bi-calendar-event"></i>Estimasi Container
                                    arrival</label>
                                <input class="easyui-datebox mc-input" style="width:250px;height:40px;" id="contdate"
                                    name="contdate" data-options="formatter:myformatter,parser:myparser">
                            </div>
                            <div class="col-md-6">
                                <label class="mc-label"><i class="bi bi-person-lines-fill"></i> Shipment
                                    Method</label>
                                <input class="easyui-combobox fwd-combo mc-input" name="vassal" id="vassal"
                                    style="width:250px;height:40px;" data-options="
                                    valueField:'vassalpk',
                                    textField:'typenm',
                                    url:'{{ route('getVassal') }}',
                                    method:'get',
                                    prompt:'Pilih Vassal',
                                    panelHeight:'auto',
                                    panelMaxHeight:200
                                ">
                            </div>
                            <div class="col-md-6">
                                <label class="mc-label"><i class="bi bi-file-text"></i> No Booking</label>
                                <div class="mc-input-suffix">
                                    <input type="text" name="nobook" id="nobook" class="mc-input"
                                        placeholder="cth. G2344SG">
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="mc-label"><i class="bi bi-chat-left-text"></i> Catatan</label>
                                <textarea class="mc-input" name="remark" id="remark" rows="3"
                                    placeholder="Catatan tambahan untuk tim shipment..."></textarea>
                            </div>

                            <div class="mc-pane-toolbar">
                                <div class="mc-pane-toolbar-text">
                                    <i class="bi bi-info-circle"></i>
                                    Satu shipment plan bisa berisi lebih dari satu container
                                </div>
                                <span class="mc-count-pill" id="containerCountPill">1 Container</span>
                            </div>

                            <div id="containerList" class="container-list"></div>
                            {{-- truk / container yang dibatalkan Security: riwayat terkunci, tidak ikut form (mcCancelled) --}}
                            <div id="containerCancelled" class="mc-cancelled" hidden></div>

                            <button type="button" class="btn-add-container" id="btnAddContainer">
                                <i class="bi bi-plus-circle-fill"></i> Tambah Container
                            </button>
                        </div>
                    </div>

                    <!-- TAB 2: KAPASITAS -->
                    <div class="mc-pane" data-pane="capacity">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="mc-label"><i class="bi bi-calendar-event"></i>Ex-Factory Deadline</label>
                                <input class="easyui-datetimebox mc-input" style="width:250px;height:40px;" id="exdate"
                                    name="exdate" data-options="formatter:myformatter2,parser:myparser3">
                            </div>
                            <div class="col-md-6">
                                <label class="mc-label"><i class="bi bi-calendar-event"></i>Forwarder Close Time</label>
                                <input class="easyui-datetimebox mc-input" style="width:250px;height:40px;"
                                    id="closetime" name="closetime"
                                    data-options="formatter:myformatter2,parser:myparser2,editable:true,showSeconds:false">
                                <div class="form-text">Ketik atau pilih: dd/mm/yyyy HH:mm, contoh 16/10/2026 14:30</div>
                            </div>
                            <div class="col-md-6">
                                <label class="mc-label"><i class="bi bi-person-lines-fill"></i> Forwarder</label>
                                <input class="easyui-combobox fwd-combo mc-input" name="fwd" id="fwd"
                                    style="width:250px;height:40px;" data-options="
                                valueField:'fwdpk',
                                textField:'fwdnm',
                                url:'{{ route('getFwd') }}',
                                method:'get',
                                prompt:'Pilih Forwarder',
                                panelHeight:'auto',
                                panelMaxHeight:200
                            ">
                            </div>
                            <div class="col-md-6">
                                <label class="mc-label"><i class="bi bi-person-lines-fill"></i>Port of Loading</label>
                                <input class="easyui-combobox fwd-combo mc-input" name="plb" id="plb"
                                    style="width:250px;height:40px;" data-options="
                                valueField:'plbpk',
                                textField:'plbnm',
                                url:'{{ route('getPlb') }}',
                                method:'get',
                                prompt:'Pilih Port',
                                panelHeight:'auto',
                                panelMaxHeight:200
                            ">
                            </div>
                            {{-- ekspedisi (tabel ang, perusahaan angkutan) -> cont.angpk, satu pilihan untuk semua container seperti forwarder --}}
                            <div class="col-md-6">
                                <label class="mc-label"><i class="bi bi-truck"></i> Ekspedisi</label>
                                <input class="easyui-combobox fwd-combo mc-input" name="ekspedisi" id="ekspedisi"
                                    style="width:250px;height:40px;" data-options="
                                valueField:'angpk',
                                textField:'angnm',
                                url:'{{ route('getEkspedisi') }}',
                                method:'get',
                                prompt:'Pilih Ekspedisi',
                                panelHeight:'auto',
                                panelMaxHeight:200
                            ">
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: INFO CONTAINER (sinkron dengan container dari tab shipplan) -->
                    <div class="mc-pane" data-pane="info">
                        <div class="mc-pane-toolbar">
                            <div class="mc-pane-toolbar-text">
                                <i class="bi bi-info-circle"></i>
                                Lengkapi No. Container untuk setiap container saat sudah tiba
                            </div>
                            <span class="mc-count-pill" id="containerArrivalCountPill">0 Container</span>
                        </div>

                        <div id="containerArrivalList" class="container-list"></div>
                    </div>

                    <!-- TAB 3: JADWAL -->
                    <div class="mc-pane" data-pane="schedule">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="mc-label"><i class="bi bi-calendar-event"></i> Vessel ETD (Estimasi
                                    Berangkat)</label>
                                <input class="easyui-datebox mc-input" style="width:250px;height:40px;" id="etdvess"
                                    name="etdvess" data-options="formatter:myformatter,parser:myparser">
                            </div>
                            <div class="col-md-6">
                                <label class="mc-label"><i class="bi bi-calendar-check"></i> Vessel ETA (Estimasi
                                    Tiba)</label>
                                <input class="easyui-datebox mc-input" style="width:250px;height:40px;" id="etavess"
                                    name="etavess" data-options="formatter:myformatter,parser:myparser">
                            </div>
                            {{-- <div class="col-md-6">
                                <label class="mc-label"><i class="bi bi-file-text"></i> PEB Number</label>
                                <div class="mc-input-suffix">
                                    <input type="text" name="pebno" id="pebno" class="mc-input"
                                        placeholder="cth. SL-88213">
                                </div>
                            </div> --}}

                            <div class="mc-pane-toolbar mt-4">
                                {{-- DITUTUP SEMENTARA: semua foto container sekarang dari security (menu Security Gate).
                                     Teks lama: <i class="bi bi-camera-fill"></i> Upload foto kondisi tiap container --}}
                                <div class="mc-pane-toolbar-text">
                                    <i class="bi bi-shield-check"></i>
                                    Data container keluar dari security: jam keluar, dokumentasi &amp; dokumen
                                </div>
                                <span class="mc-count-pill" id="containerFotoCountPill">0 Container</span>
                            </div>

                            <div id="containerFotoList" class="container-list"></div>
                        </div>
                    </div>
                </div>

                <!-- FOOTER -->
                <div class="modal-footer mc-footer">
                    <div class="mc-step-dots">
                        <span class="dot" active data-dot="shipplan"></span>
                        <span class="dot" data-dot="capacity"></span>
                        <span class="dot" data-dot="info"></span>
                        <span class="dot" data-dot="schedule"></span>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="mc-btn mc-btn-ghost" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="mc-btn mc-btn-outline" id="mcPrevBtn" onclick="mcNav(-1)" disabled>
                            <i class="bi bi-arrow-left"></i> Kembali
                        </button>
                        <button type="button" class="mc-btn mc-btn-primary" id="mcNextBtn" onclick="mcNav(1)">
                            Lanjut <i class="bi bi-arrow-right"></i>
                        </button>
                        <button type="submit" class="mc-btn mc-btn-success d-none" id="mcSubmitBtn">
                            <i class="bi bi-check2-circle"></i> Buat Container
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- TEMPLATE 1 CARD CONTAINER Untuk tab 1 (disembunyikan, dipakai untuk cloning via JS) -->
<template id="containerCardTemplate">
    <div class="container-item">
        <div class="container-item-header">
            <span class="container-badge">
                <i class="bi bi-box-seam"></i> Container <span class="container-badge-num">1</span>
            </span>
            <button type="button" class="btn-remove-container" title="Hapus container ini">
                <i class="bi bi-trash3"></i>
            </button>
        </div>

        <input type="text" class="mc-input d-none" data-field="start_ship">

        <div class="row g-3">
            <div class="col-md-6">
                <label class="mc-label"><i class="bi bi-rulers"></i> Tipe Container</label>
                <div class="mc-choice-group">
                    <label class="mc-choice">
                        <input type="radio" name="ctype" value="20ft">
                        <span>20 ft</span>
                    </label>
                    <label class="mc-choice">
                        <input type="radio" name="ctype" value="40ft">
                        <span>40 ft</span>
                    </label>
                    <label class="mc-choice">
                        <input type="radio" name="ctype" value="40hc">
                        <span>40 ft HC</span>
                    </label>
                    <label class="mc-choice">
                        <input type="radio" name="ctype" value="45ft">
                        <span>45 ft</span>
                    </label>
                    <label class="mc-choice">
                        <input type="radio" name="ctype" value="LCL">
                        <span>LCL</span>
                    </label>
                </div>
            </div>

            <div class="col-md-6">
                <label class="mc-label"><i class="bi bi-truck"></i> Vessel Name</label>
                <input type="text" class="mc-input" data-field="vessname" placeholder="cth. Rotterdam, Belanda">
            </div>

            {{-- lokasi container (cont.mif_tiba), wajib untuk container yang belum tiba; Gabungan wajib memilih tiba pertama.
                 Hanya input EXIM (tidak membaca data Packing), diatur window.mcMif --}}
            <div class="col-12 mc-mif-field">
                <label class="mc-label"><i class="bi bi-geo-alt"></i> Lokasi container <span class="mc-req">*</span></label>
                <input type="hidden" data-field="mif_tiba">
                <div class="mc-choice-group mc-mif-group" data-mif-mode>
                    <button type="button" class="mc-choice" data-mode="1">MIF 1</button>
                    <button type="button" class="mc-choice" data-mode="2">MIF 2</button>
                    <button type="button" class="mc-choice" data-mode="mix">Gabungan MIF 1 + MIF 2</button>
                </div>
                <div class="mc-mif-first" hidden>
                    <span class="mc-mif-first__label">Tiba pertama di <span class="mc-req">*</span></span>
                    <div class="mc-choice-group mc-mif-group" data-mif-first>
                        <button type="button" class="mc-choice" data-first="1">MIF 1</button>
                        <button type="button" class="mc-choice" data-first="2">MIF 2</button>
                    </div>
                </div>
                <div class="form-text mc-mif-hint"></div>
            </div>

            <div class="col-md-6 d-none" id="volumeContainer">
                <label class="mc-label"><i class="bi bi-box-seam"></i> Total Volume Merchandise (CBM)</label>
                <div class="mc-input-suffix">
                    <input type="number" step="any" min="0" class="mc-input" data-field="volume" placeholder="cth. 10.5">
                    <span>Cbm</span>
                </div>
            </div>
        </div>
    </div>
</template>

<!--UNTUK PAGE 3 container-->
<template id="containerArrivalCardTemplate">
    <div class="container-item container-item-readonly">
        <div class="container-item-header">
            <span class="container-badge">
                <i class="bi bi-box-seam"></i> Container <span class="container-arrival-num">1</span>
            </span>
            <span class="container-arrival-vessel text-muted small"></span>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="mc-label"><i class="bi bi-calendar-event"></i> Actual Container Arrival in Fty</label>
                {{-- hanya teks informasi: jam tiba dicatat Security Gate saat gate in (cont.actcontdate), tidak bisa
                    diubah EXIM dan tidak ikut terkirim saat simpan. Teks diisi initArrivalDatetimebox(). --}}
                <div class="mc-arrival-text" data-field="actcontdate">Belum dicatat security</div>
                <div class="form-text">Diisi otomatis oleh Security Gate saat gate in (tidak bisa diubah di EXIM).</div>
            </div>
            <div class="col-md-6">
                <label class="mc-label"><i class="bi bi-upc-scan"></i> No. Container</label>
                <input type="text" class="mc-input" data-field="contno" placeholder="cth. TCLU1234567">
            </div>

            <div class="col-md-6">
                <label class="mc-label"><i class="bi bi-truck"></i> No. Truck</label>
                {{-- diisi EXIM; security hanya melihat (acuan utama untuk LCL yang tidak punya no. container) --}}
                <input type="text" class="mc-input" data-field="nopol" placeholder="cth. B 9123 KXT" maxlength="20" style="text-transform:uppercase">
                <div class="form-text">Diisi EXIM, tampil di Security Gate. Untuk LCL dipakai sebagai acuan pengganti no. container.</div>
            </div>

            <div class="col-md-6">
                <label class="mc-label"><i class="bi bi-upc-scan"></i> No. Seal</label>
                <input type="text" class="mc-input" data-field="noseal" placeholder="cth. EMCXFC5984">
            </div>
        </div>
    </div>
</template>

<!--UNTUK PAGE 4 container-->
<template id="containerFotoCardTemplate">
    <div class="container-item container-item-readonly">
        <div class="container-item-header">
            <span class="container-badge">
                <i class="bi bi-box-seam"></i> Container <span class="container-foto-num">1</span>
            </span>
            <span class="container-foto-vessel text-muted small"></span>
        </div>

        {{-- data keluar dari security, diisi renderGateLeave() (baca saja, tidak ikut tersimpan) --}}
        <div class="row g-3">
            <div class="col-md-6">
                <label class="mc-label"><i class="bi bi-box-arrow-right"></i> Actual Container Exit Factory</label>
                <input type="text" class="mc-input" data-gate="out_at" placeholder="Belum keluar" readonly>
                <div class="form-text">Dicatat security saat container keluar.</div>
            </div>
        </div>
        <div class="gate-leave-block">
            <label class="mc-label"><i class="bi bi-images"></i> Dokumentasi selesai stuffing, segel &amp; container keluar</label>
            <div data-gate="media"></div>
        </div>
        <div class="gate-leave-block">
            <label class="mc-label"><i class="bi bi-file-earmark-text"></i> Dokumen</label>
            <div class="d-flex flex-wrap gap-2" data-gate="docs"></div>
        </div>

        {{-- DITUTUP SEMENTARA: upload foto di EXIM disembunyikan karena semua foto container sekarang
             diambil security (menu Security Gate). Markup & JS-nya tetap ada; hapus class d-none pada
             .container-foto-closed untuk membukanya lagi. --}}
        <div class="container-foto-closed d-none">
        {{-- diisi applyFotoLock(): alasan tombol foto disabled (carton belum semua masuk container) --}}
        <div class="container-foto-lock-note small text-danger mt-2 d-none"></div>

        {{-- BARU: 5 slot foto - cuma Foto 1 yang tampil, sisanya d-none sampai tombol + diklik --}}
        <div class="row g-3 mt-1">
            <div class="col-md-6 container-foto-slot" data-photo-slot="foto1">
                <label class="mc-label"><i class="bi bi-camera"></i> Foto 1</label>
                <div class="d-flex justify-content-start align-items-center gap-2 py-2">
                    <button type="button" class="btn btn-primary btn-camera" style="width: 150px;">
                        Upload Foto
                    </button>
                    <input type="file" class="input-camera" data-field="foto1" accept="image/*" capture="environment"
                        hidden>
                    <span class="file-name-camera" style="color:rgb(15, 112, 223); cursor: pointer;"></span>
                    <img src="{{ asset('public/css/images/trash_red.png') }}" class="close-camera d-none" width="15"
                        height="15" style="cursor:pointer;">
                </div>
                <div class="container-foto-preview mt-2"></div>
            </div>

            <div class="col-md-6 container-foto-slot d-none" data-photo-slot="foto2">
                <label class="mc-label"><i class="bi bi-camera"></i> Foto 2</label>
                <div class="d-flex justify-content-start align-items-center gap-2 py-2">
                    <button type="button" class="btn btn-primary btn-camera" style="width: 150px;">
                        Upload Foto
                    </button>
                    <input type="file" class="input-camera" data-field="foto2" accept="image/*" capture="environment"
                        hidden>
                    <span class="file-name-camera" style="color:rgb(15, 112, 223); cursor: pointer;"></span>
                    <img src="{{ asset('public/css/images/trash_red.png') }}" class="close-camera d-none" width="15"
                        height="15" style="cursor:pointer;">
                </div>
                <div class="container-foto-preview mt-2"></div>
            </div>

            <div class="col-md-6 container-foto-slot d-none" data-photo-slot="foto3">
                <label class="mc-label"><i class="bi bi-camera"></i> Foto 3</label>
                <div class="d-flex justify-content-start align-items-center gap-2 py-2">
                    <button type="button" class="btn btn-primary btn-camera" style="width: 150px;">
                        Upload Foto
                    </button>
                    <input type="file" class="input-camera" data-field="foto3" accept="image/*" capture="environment"
                        hidden>
                    <span class="file-name-camera" style="color:rgb(15, 112, 223); cursor: pointer;"></span>
                    <img src="{{ asset('public/css/images/trash_red.png') }}" class="close-camera d-none" width="15"
                        height="15" style="cursor:pointer;">
                </div>
                <div class="container-foto-preview mt-2"></div>
            </div>

            <div class="col-md-6 container-foto-slot d-none" data-photo-slot="foto4">
                <label class="mc-label"><i class="bi bi-camera"></i> Foto 4</label>
                <div class="d-flex justify-content-start align-items-center gap-2 py-2">
                    <button type="button" class="btn btn-primary btn-camera" style="width: 150px;">
                        Upload Foto
                    </button>
                    <input type="file" class="input-camera" data-field="foto4" accept="image/*" capture="environment"
                        hidden>
                    <span class="file-name-camera" style="color:rgb(15, 112, 223); cursor: pointer;"></span>
                    <img src="{{ asset('public/css/images/trash_red.png') }}" class="close-camera d-none" width="15"
                        height="15" style="cursor:pointer;">
                </div>
                <div class="container-foto-preview mt-2"></div>
            </div>

            <div class="col-md-6 container-foto-slot d-none" data-photo-slot="foto5">
                <label class="mc-label"><i class="bi bi-camera"></i> Foto 5</label>
                <div class="d-flex justify-content-start align-items-center gap-2 py-2">
                    <button type="button" class="btn btn-primary btn-camera" style="width: 150px;">
                        Upload Foto
                    </button>
                    <input type="file" class="input-camera" data-field="foto5" accept="image/*" capture="environment"
                        hidden>
                    <span class="file-name-camera" style="color:rgb(15, 112, 223); cursor: pointer;"></span>
                    <img src="{{ asset('public/css/images/trash_red.png') }}" class="close-camera d-none" width="15"
                        height="15" style="cursor:pointer;">
                </div>
                <div class="container-foto-preview mt-2"></div>
            </div>

            {{-- BARU: tombol buat munculkan slot foto berikutnya satu per satu --}}
            <div class="col-md-6 container-foto-add-wrap">
                <label class="mc-label">&nbsp;</label>
                <button type="button" class="btn btn-outline-primary btn-add-foto" style="width:150px;height:40px;">
                    <i class="bi bi-plus-circle"></i> Tambah Foto
                </button>
            </div>
        </div>
        </div>{{-- /.container-foto-closed --}}
    </div>
</template>

<!-- Modal untuk confirm publish  -->
<div class="modal fade" id="modalConfirmPublish" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content cr-modal">
            <div class="cr-body">
                <div class="cr-icon" id="cpIcon"><i class="bi bi-send-fill"></i></div>
                <h5 class="cr-title" id="cpTitle">Publish Shipment Plan?</h5>
                <p class="cr-desc" id="cpDesc">
                    Shipment plan ini akan dikirim ke tim gudang dan mulai bisa diproses.
                </p>
            </div>
            <div class="cr-footer">
                <button type="button" class="cr-btn cr-btn-ghost" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="cr-btn" id="cpConfirmBtn">
                    <i class="bi bi-check-lg"></i> Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>
</div>


<!-- MODAL PROGRESS LOADING -->
<div class="modal fade" id="modalContainerProgress" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content cp-modal">

            <div class="cp-header">
                <div class="cp-header-icon"><i class="bi bi-grid-3x3-gap-fill"></i></div>
                <div class="flex-fill">
                    <h5 class="cp-title">Progres Muat Container</h5>
                    <p class="cp-subtitle">Container: <span id="cpContno" class="ld-mono">-</span></p>
                </div>
                <button type="button" class="cp-close" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
            </div>

            <div class="cp-legend">
                <span class="cp-legend-item"><span class="cp-dot cp-dot-loading"></span> Sedang Diproses</span>
                <span class="cp-legend-item"><span class="cp-dot cp-dot-loaded"></span> Sudah Masuk Container</span>
                <span class="cp-legend-item"><span class="cp-dot cp-dot-shipped"></span> Sudah Shipped</span>

                {{-- BARU: switch tampilan Grid / 3D --}}
                {{-- <div class="cp-view-switch" role="group">
                    <button type="button" class="cp-view-btn active" data-cp-view="grid">
                        <i class="bi bi-grid-3x3-gap"></i> Grid
                    </button>
                    <button type="button" class="cp-view-btn" data-cp-view="3d">
                        <i class="bi bi-box"></i> View 3D
                    </button>
                </div> --}}
            </div>

            <div class="modal-body cp-body">
                <div id="cpLoadingState" class="cp-loading-state">
                    <div class="spinner-border" role="status"></div>
                    <p>Memuat data progres...</p>
                </div>

                <div id="cpEmptyState" class="cp-empty-state d-none">
                    <i class="bi bi-inbox"></i>
                    <p>Belum ada carton di container ini.</p>
                </div>

                <div id="cpCartonGrid" class="cp-carton-grid"></div>

                {{-- BARU: view 3D carton di dalam container (Three.js, di-load saat tab dibuka) --}}
                <div id="cp3dWrap" class="cp-3d-wrap d-none">
                    <div class="cp-3d-toolbar">
                        <span class="cp-3d-info" id="cp3dInfo">-</span>
                        <div class="cp-3d-order">
                            <label for="cp3dColorBy">Warna</label>
                            <select id="cp3dColorBy" class="cp-3d-select">
                                <option value="status">Status</option>
                                <option value="po">PO</option>
                                <option value="op">OP</option>
                            </select>
                            <label for="cp3dRange">Urutan muat</label>
                            <input type="range" id="cp3dRange" min="0" max="0" value="0">
                            <span id="cp3dRangeText" class="ld-mono">0/0</span>
                            <button type="button" class="cp-3d-btn" id="cp3dPlay" title="Putar animasi muat">
                                <i class="bi bi-play-fill"></i>
                            </button>
                            <button type="button" class="cp-3d-btn" id="cp3dReset" title="Reset kamera">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </button>
                        </div>
                    </div>
                    {{-- legend warna per PO/OP, klik item utk menyorot carton-nya --}}
                    <div id="cp3dColorLegend" class="cp-3d-legend d-none"></div>
                    <div id="cp3dCanvas" class="cp-3d-canvas"></div>
                    <div class="cp-3d-note" id="cp3dNote"></div>
                </div>
            </div>

            <div class="modal-footer cp-footer">
                <div class="cp-summary">
                    <span id="cpSummaryText">0 carton total</span>
                    {{-- realtime: Live (websocket) / jam pembaruan terakhir, lihat loadContainerProgress di detail_ship --}}
                    <span class="cp-live" id="cpLive" hidden></span>
                </div>
                <button type="button" class="mc-btn mc-btn-ghost" data-bs-dismiss="modal">Tutup</button>
            </div>

        </div>
    </div>
</div>

<!-- tooltip detail carton, muncul saat hover kotak -->
<div id="cpTooltip" class="cp-tooltip d-none"></div>

<script>
    /**
     * Lokasi container (cont.mif_tiba), wajib untuk container yang belum tiba di gate. Hanya input EXIM:
     *   MIF 1 -> 1, MIF 2 -> 2, Gabungan MIF 1 + MIF 2 -> wajib pilih tiba pertama: 12 (MIF 1 lalu MIF 2) / 21 (MIF 2 lalu MIF 1).
     * Lanjutan gabungan dicatat Security lewat Pindah MIF. Dipakai index & detail_ship: panggil mcMif.setData(detail_json)
     * sebelum kartu container dibuat; kartu baru dipasang otomatis (MutationObserver), submit ditahan kalau belum lengkap.
     */
    /**
     * Truk / container yang sudah tiba di MIF (detail_json.containers[].arrived: gate in / Catat jam tiba):
     * tipe, no. container, pelat, ECA & tombol hapus di-disable; isian lain tetap bisa diedit.
     * Backend tetap memvalidasi (ShipplanController::arrivedEditBlocked) dan mengisi nilai lama isian yang disabled.
     * Pengiriman batal: Security membatalkan truk / container (Security Gate -> Batalkan). Data dari mcMif.setData().
     */
    window.mcArriveLock = (function() {
        const listEl = document.getElementById('containerList');
        const arrList = document.getElementById('containerArrivalList');
        const esc = v => String(v == null ? '' : v).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
        const TIP = 'Sudah tiba di MIF. Jika batal kirim / ganti truk, hubungi Security untuk membatalkan truk / container ini.';
        let info = {};   // contpk => container (sudah tiba)
        let busy = false;

        function fmt(v) {
            if (!v) return '';
            const d = new Date(String(v).replace(' ', 'T'));
            return isNaN(d) ? String(v) : d.toLocaleString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
        }

        function banner() {
            if (!listEl) return;
            let box = document.getElementById('mcArrivedLock');
            const list = Object.values(info);
            if (!list.length) { if (box) box.remove(); return; }
            if (!box) {
                box = document.createElement('div');
                box.id = 'mcArrivedLock';
                box.className = 'mc-arrived-banner';
                listEl.parentNode.insertBefore(box, listEl);
            }
            const names = list.map(c => esc(String(c.type || '').toLowerCase() === 'lcl' ? (c.nopol || '-') : (c.contno || c.nopol || '-'))).join(', ');
            box.innerHTML = `<i class="bi bi-lock-fill"></i><div><b>${names}</b> sudah tiba di MIF: tipe, no. container, pelat truk &amp; ECA
                tidak bisa diubah dan truk / container tidak bisa dihapus (data Security, carton &amp; truk gabungan SP ikut truk ini).
                Isian lain tetap bisa diedit.<br><b>Jika pengiriman batal / ganti truk, hubungi Security</b> untuk membatalkan truk / container
                di Security Gate (tombol Batalkan), lalu tambahkan truk / container baru.</div>`;
        }

        function apply() {
            if (!listEl || busy) return;
            busy = true;
            const lockedUids = {};
            listEl.querySelectorAll('.container-item').forEach(card => {
                const c = info[card.dataset.contpk];
                if (!c) return;
                lockedUids[card.dataset.uid] = true;
                const rm = card.querySelector('.btn-remove-container');
                if (rm) { rm.disabled = true; rm.title = TIP; }
                card.querySelectorAll('input[type="radio"]').forEach(r => { r.disabled = true; r.title = TIP; });
                if (!card.querySelector('.mc-arrived-note')) {
                    const note = document.createElement('div');
                    note.className = 'mc-arrived-note';
                    const at = fmt(c.actcontdate || c.gate_arrive_at);
                    note.innerHTML = `<i class="bi bi-lock-fill"></i> Sudah tiba di MIF${at ? ' ' + esc(at) : ''}: tipe, no. container &amp; pelat tidak bisa diubah. Batal kirim: hubungi Security.`;
                    card.querySelector('.container-item-header')?.insertAdjacentElement('afterend', note);
                }
            });
            if (arrList) {
                arrList.querySelectorAll('.container-item').forEach(card => {
                    if (!lockedUids[card.dataset.uid]) return;
                    ['contno', 'nopol'].forEach(f => {
                        const input = card.querySelector(`[data-field="${f}"]`);
                        if (input) { input.disabled = true; input.title = TIP; }
                    });
                });
            }
            const $eca = window.jQuery ? jQuery('#contdate') : null;
            if ($eca && $eca.data('datebox')) $eca.datebox(Object.keys(info).length ? 'disable' : 'enable');
            banner();
            busy = false;
        }

        if (listEl) new MutationObserver(apply).observe(listEl, { childList: true });
        if (arrList) new MutationObserver(apply).observe(arrList, { childList: true });
        const modal = document.getElementById('modalCreateContainer');
        if (modal) {
            modal.addEventListener('shown.bs.modal', apply);
            modal.addEventListener('hidden.bs.modal', () => {
                info = {};
                const $eca = window.jQuery ? jQuery('#contdate') : null;
                if ($eca && $eca.data('datebox')) $eca.datebox('enable');
                banner();
            });
        }

        return {
            setData(data) {
                info = {};
                ((data && data.containers) || []).forEach(c => { if (c.arrived && c.contpk) info[String(c.contpk)] = c; });
                setTimeout(apply, 0);
            },
            apply,
        };
    })();

    window.mcMif = (function() {
        let ready = false;
        let arrived = {};       // contpk => true (sudah tiba di gate, tidak wajib)
        const listEl = document.getElementById('containerList');
        const other = m => (m === '1' ? '2' : '1');

        // mode tampilan dari nilai tersimpan: '1' / '2' / 'mix'
        function modeOf(field) {
            const v = field.querySelector('[data-field="mif_tiba"]').value;
            if (v === '1' || v === '2') return v;
            if (v === '12' || v === '21') return 'mix';
            return field.dataset.mode || '';
        }

        function paint(card) {
            const field = card.querySelector('.mc-mif-field');
            if (!field) return;
            const v = field.querySelector('[data-field="mif_tiba"]').value;
            const mode = modeOf(field);
            const first = v.length === 2 ? v[0] : '';
            field.querySelectorAll('[data-mode]').forEach(b => b.classList.toggle('is-active', b.dataset.mode === mode));
            field.querySelectorAll('[data-first]').forEach(b => b.classList.toggle('is-active', b.dataset.first === first));
            field.querySelector('.mc-mif-first').hidden = mode !== 'mix';
            field.querySelectorAll('.mc-mif-group').forEach(g => g.classList.remove('is-invalid'));
            const hint = field.querySelector('.mc-mif-hint');
            hint.classList.remove('is-error');
            if (mode === 'mix' && first) {
                hint.textContent = `Rute: tiba di MIF ${first} → lanjut muat ke MIF ${other(first)} (Pindah MIF di Security).`;
            } else if (mode === 'mix') {
                hint.textContent = 'Pilih MIF tempat container tiba pertama kali.';
            } else if (mode) {
                hint.textContent = `Security pos MIF ${mode} menunggu container ini.`;
            } else if (arrived[card.dataset.contpk]) {
                hint.textContent = 'Container sudah tiba di gate, lokasi boleh dikosongkan.';
            } else {
                hint.textContent = 'Wajib dipilih.';
            }
        }

        function initCard(card) {
            const field = card.querySelector('.mc-mif-field');
            if (!field || field.dataset.init) return;
            field.dataset.init = '1';
            if (!ready) {
                // kolom cont.mif_tiba belum ada: pilihan disembunyikan & tidak ikut terkirim
                field.classList.add('d-none');
                field.querySelector('[data-field="mif_tiba"]').disabled = true;
                return;
            }
            paint(card);
        }

        // kartu di tab 1 yang lokasinya belum lengkap (container yang sudah tiba dilewati)
        function missingCards() {
            if (!ready || !listEl) return [];
            return Array.from(listEl.querySelectorAll('.container-item')).filter(card => {
                const input = card.querySelector('.mc-mif-field [data-field="mif_tiba"]');
                return input && !input.disabled && !input.value && !arrived[card.dataset.contpk];
            });
        }

        document.addEventListener('click', function(e) {
            const btn = e.target.closest('#modalCreateContainer .mc-mif-field [data-mode], #modalCreateContainer .mc-mif-field [data-first]');
            if (!btn) return;
            const field = btn.closest('.mc-mif-field');
            const input = field.querySelector('[data-field="mif_tiba"]');
            if (btn.dataset.mode) {
                field.dataset.mode = btn.dataset.mode;
                // Gabungan: tiba pertama dipilih terpisah (nilai lama gabungan dipertahankan)
                if (btn.dataset.mode !== 'mix') input.value = btn.dataset.mode;
                else if (input.value.length !== 2) input.value = '';
            } else {
                field.dataset.mode = 'mix';
                input.value = btn.dataset.first + other(btn.dataset.first);
            }
            paint(btn.closest('.container-item'));
        });

        if (listEl) {
            new MutationObserver(muts => muts.forEach(m => m.addedNodes.forEach(n => {
                if (n.nodeType === 1 && n.classList.contains('container-item')) initCard(n);
            }))).observe(listEl, { childList: true });
        }

        // dijalankan sebelum handler submit halaman (fase capture): tahan simpan kalau lokasi belum lengkap
        document.addEventListener('submit', function(e) {
            if (e.target.id !== 'formCreateContainer') return;
            const missing = missingCards();
            if (!missing.length) return;
            e.preventDefault();
            e.stopImmediatePropagation();
            missing.forEach(card => {
                const field = card.querySelector('.mc-mif-field');
                const mix = modeOf(field) === 'mix';
                field.querySelector(mix ? '[data-mif-first]' : '[data-mif-mode]').classList.add('is-invalid');
                const hint = field.querySelector('.mc-mif-hint');
                hint.classList.add('is-error');
                hint.textContent = mix ? 'Gabungan: pilih tiba pertama di MIF 1 atau MIF 2.' : 'Pilih lokasi: MIF 1, MIF 2, atau Gabungan.';
            });
            const tab = document.querySelector('#mcTabs .mc-tab[data-tab="shipplan"]');
            if (tab && !tab.classList.contains('active') && !tab.disabled) tab.click();
            setTimeout(() => missing[0].scrollIntoView({ behavior: 'smooth', block: 'center' }), 80);
            const nums = missing.map(card => card.querySelector('.container-badge-num')?.textContent).filter(Boolean);
            const msg = `Lengkapi lokasi container #${nums.join(', #')} (MIF 1 / MIF 2 / Gabungan + tiba pertama).`;
            if (typeof showToast === 'function') showToast(msg, 'error');
        }, true);

        return {
            setData(data) {
                if (window.mcArriveLock) window.mcArriveLock.setData(data);
                ready = !!(data && data.mif_ready);
                arrived = {};
                ((data && data.containers) || []).forEach(c => {
                    if (c.arrived) arrived[String(c.contpk)] = true;
                });
            },
        };
    })();

    /**
     * Truk / container yang dibatalkan Security (detail_json.cancelled_containers, lihat App\Services\ContCancel):
     * kartu riwayat terkunci berwatermark, tanpa isian (tidak terkirim saat simpan). Panggil mcCancelled.render(detail_json).
     */
    window.mcCancelled = (function() {
        const box = document.getElementById('containerCancelled');
        const esc = v => String(v == null ? '' : v).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
        function render(data) {
            if (!box) return;
            const list = (data && data.cancelled_containers) || [];
            box.hidden = !list.length;
            if (!list.length) { box.innerHTML = ''; return; }
            box.innerHTML = `<div class="mc-cancelled__title"><i class="bi bi-slash-circle"></i> Riwayat truk / container batal (${list.length})</div>`
                + list.map(c => {
                    const lcl = String(c.type || '').toLowerCase() === 'lcl';
                    const kind = lcl ? 'TRUK' : 'CONTAINER';
                    const ident = lcl ? (c.nopol || 'Pelat belum diisi') : (c.contno || 'No. container belum diisi');
                    const k = c.cancel || {};
                    return `<div class="mc-cancelled__card" aria-disabled="true">
                        <span class="mc-cancelled__mark" aria-hidden="true">${kind} BATAL</span>
                        <div class="mc-cancelled__head"><b>${esc(ident)}</b><span class="mc-cancelled__type">${esc(c.type || '-')}</span>
                            <span class="mc-cancelled__badge">${kind === 'TRUK' ? 'Truk' : 'Container'} batal</span></div>
                        <dl class="mc-cancelled__meta">
                            <dt>Keluar</dt><dd>${esc(k.at || '-')}</dd>
                            <dt>Alasan</dt><dd>${esc(k.reason || '-')}</dd>
                            <dt>Security</dt><dd>${esc((k.guards || []).join(', ') || '-')}${k.by ? ` <span class="mc-cancelled__by">· akun ${esc(k.by)}</span>` : ''}</dd>
                            ${!lcl && c.nopol ? `<dt>Pelat</dt><dd>${esc(c.nopol)}</dd>` : ''}
                        </dl>
                        <p class="mc-cancelled__note">Carton sudah dikeluarkan otomatis. Tambahkan container baru di atas.</p>
                    </div>`;
                }).join('');
        }
        const modal = document.getElementById('modalCreateContainer');
        if (modal) modal.addEventListener('hidden.bs.modal', () => render(null));
        return { render };
    })();

    // ---------- tombol "Sinkron buyer dari MD" (po.buyer semua PO di SP, ShipplanController::syncBuyer) ----------
    // Di sini (bukan di index) supaya jalan di daftar SP maupun halaman detail SP (detail_ship) yang memakai modal ini.
    (function() {
        if (window.mcSyncBuyerReady) return;
        window.mcSyncBuyerReady = true;
        const notify = (msg, type) => typeof window.showToast === 'function' ? window.showToast(msg, type)
            : (typeof window.appAlert === 'function' ? window.appAlert(msg, { type }) : alert(msg));
        // pemberitahuan data PO yang beda dengan MD / Packing (acuan popk, ShipplanController::poSyncCheck)
        const escH = v => String(v == null ? '' : v).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const blank = v => (v === '' || v == null) ? 'kosong' : v;
        let checkReq = 0;
        window.mcPoSyncCheck = async function() {
            const box = document.getElementById('mcPoSync');
            const input = document.getElementById('exportpk');
            if (!box) return;
            box.classList.add('d-none');
            const exportpk = input ? input.value : '';
            if (!exportpk) return;
            const my = ++checkReq;
            try {
                const url = @json(route('export.po-sync-check', ['exportpk' => '__ID__'])).replace('__ID__', exportpk);
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const json = await res.json().catch(() => ({}));
                if (my !== checkReq || !json.count) return;   // modal sudah pindah SP / tidak ada perbedaan
                const items = (json.poref || []).map(c => `<li>POref <b>${escH(c.po)} / ${escH(c.op)}</b>: ${escH(blank(c.from))} → <b>${escH(blank(c.to))}</b></li>`);
                if (json.buyer) items.push(`<li>Buyer: ${escH(blank(json.buyer.from))} → <b>${escH(json.buyer.to)}</b></li>`);
                document.getElementById('mcPoSyncBody').innerHTML =
                    `<b>${json.count} data PO berbeda dengan MD / Packing</b> dan bisa diperbarui:<ul>${items.join('')}</ul>`;
                box.classList.remove('d-none');
            } catch (err) { /* pemberitahuan saja: gagal dicek = tidak ditampilkan */ }
        };
        const modalEl = document.getElementById('modalCreateContainer');
        if (modalEl) {
            modalEl.addEventListener('shown.bs.modal', () => window.mcPoSyncCheck());
            modalEl.addEventListener('hidden.bs.modal', () => { checkReq++; document.getElementById('mcPoSync')?.classList.add('d-none'); });
        }
        document.addEventListener('click', function(e) {
            if (e.target.closest('[data-posync-apply]')) document.getElementById('btnSyncBuyer')?.click();
        });

        document.addEventListener('click', async function(e) {
            const btn = e.target.closest('#btnSyncBuyer');
            if (!btn || btn.disabled) return;
            const input = document.getElementById('exportpk');
            const exportpk = input ? input.value : '';
            if (!exportpk) return notify('Shipment plan belum dipilih. Tutup lalu buka lagi modal ini.', 'error');
            btn.disabled = true;
            btn.classList.add('is-busy');
            try {
                const url = @json(route('export.sync-buyer', ['exportpk' => '__ID__'])).replace('__ID__', exportpk);
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }
                });
                const json = await res.json().catch(() => ({}));
                if (json.buyer) {
                    const el = document.getElementById('buyerp');
                    if (el) el.textContent = 'BUYER : ' + json.buyer;
                }
                notify(json.message || ('Gagal sinkron buyer (HTTP ' + res.status + ').'), json.success ? 'success' : 'error');
                if (json.changed && typeof window.reloadSpGrid === 'function') window.reloadSpGrid();
            } catch (err) {
                notify('Gagal sinkron buyer. Periksa koneksi lalu coba lagi.', 'error');
            } finally {
                btn.disabled = false;
                btn.classList.remove('is-busy');
                window.mcPoSyncCheck();   // pemberitahuan dicek ulang setelah sinkron
            }
        });
    })();
</script>
