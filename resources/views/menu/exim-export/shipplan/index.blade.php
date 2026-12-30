@extends('layout.main')

@section('css_custom')
    <style>
        .header {
            display: flex;
            flex-direction: row;
            justify-content: flex-end;
            align-items: flex-start;
            padding: 16px;
            gap: 24px;
            position: absolute;
            width: 100%;
            height: 48px;
            left: 0px;
            top: 58px;
            background: #359DD9;
            box-shadow: 0px 0px 16px -4px rgba(0, 0, 0, 0.12);
        }

        #count2 {
            width: 200px;
            height: 20px;
            font-style: normal;
            font-weight: 700;
            font-size: 14px;
            line-height: 20px;
            color: #FFFFFF;
            flex: none;
            order: 0;
            flex-grow: 0;
        }

        /* lebar penuh seperti halaman Import (tanpa batas 1400px yang menyisakan ruang kosong di kanan) */
        .sp-page {
            max-width: none;
        }

        .sp-page-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 20px;
        }

        .sp-eyebrow {
            font-family: 'IBM Plex Mono', monospace;
            font-size: .72rem;
            text-transform: uppercase;
            letter-spacing: .1em;
            color: #98A2B3;
        }

        .sp-title {
            font-weight: 700;
            color: #101828;
            margin: 2px 0 0;
        }

        .sp-idship-stack {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 2px;
        }

        .sp-idship-main {
            font-weight: 700;
            font-size: .82rem;
        }

        /* tanda SP LCL yang digabung satu truk (kolom ID Shipplan) */
        .sp-truck-tag {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-top: 2px;
            padding: 1px 7px;
            border-radius: 999px;
            background: #EEF4FF;
            color: #3538CD;
            font-size: .68rem;
            font-weight: 600;
            white-space: nowrap;
            cursor: help;
        }

        .sp-truck-tag.is-leader {
            background: #3538CD;
            color: #FFFFFF;
        }

        /* label Induk: kapsul kecil di dalam badge */
        .sp-truck-tag b {
            padding: 0 5px;
            border-radius: 999px;
            background: rgba(255, 255, 255, .22);
            font-weight: 700;
        }

        .sp-truck-tag i {
            font-size: 11px;
        }

        .sp-idship-pic {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: .68rem;
            color: #98A2B3;
            font-weight: 500;
            text-transform: uppercase;
        }

        .sp-idship-pic i {
            font-size: 10px;
        }

        /* tombol create (dipakai lagi dari komponen sebelumnya) */
        .btn-create-container {
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            gap: 14px;
            padding: 10px 22px 10px 14px;
            border: none;
            border-radius: 14px;
            cursor: pointer;
            /* background: linear-gradient(135deg, #2F6FED 0%, #1E4FD1 100%); */
            background: linear-gradient(135deg, #2F6FED 0%, #212529 100%);
            box-shadow: 0 4px 14px rgba(47, 111, 237, .35);
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .btn-create-container:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(47, 111, 237, .45);
        }

        .cc-icon-wrap {
            position: relative;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(255, 255, 255, .16);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cc-icon-box {
            font-size: 19px;
            color: #fff;
        }

        .cc-icon-plus {
            position: absolute;
            bottom: -4px;
            right: -4px;
            font-size: 15px;
            color: #34D399;
            background: #fff;
            border-radius: 50%;
            line-height: 1;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .25);
            transition: transform .25s ease;
        }

        .btn-create-container:hover .cc-icon-plus {
            transform: scale(1.15) rotate(90deg);
        }

        .cc-text {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            line-height: 1.15;
        }

        .cc-title {
            font-weight: 700;
            font-size: .96rem;
            color: #fff;
        }

        .cc-subtitle {
            font-size: .74rem;
            color: rgba(255, 255, 255, .75);
        }

        .cc-arrow {
            font-size: 16px;
            color: rgba(255, 255, 255, .85);
            margin-left: 2px;
        }

        /* ================= STAT CARDS (ringkasan + filter kartu) ================= */
        /* kelompok kartu turun baris utuh bila tidak muat; kartu di dalam kelompok menyesuaikan kolom (auto-fit) */
        .sp-stats {
            --card-min: 158px;
            display: flex;
            flex-wrap: wrap;
            align-items: stretch;
            gap: 14px 16px;
            margin-bottom: 20px;
        }

        .sp-stats-group {
            --n: 2;
            flex: var(--n) 0 calc(var(--n) * var(--card-min) + (var(--n) - 1) * 10px);
            max-width: 100%;
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 0;
        }

        /* baris 1: Ringkasan + Tidak aktif; baris 2: Muat & posisi truk / container (lebar penuh) */
        .sp-stats-group--flow {
            --n: 5;
            flex-basis: 100%;
        }

        .sp-stats-title {
            margin: 0;
            padding-left: 2px;
            font-size: .72rem;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #667085;
        }

        .sp-stats-title span {
            margin-left: 6px;
            font-weight: 400;
            letter-spacing: 0;
            text-transform: none;
            color: #98A2B3;
        }

        .sp-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(var(--card-min), 100%), 1fr));
            gap: 10px;
            flex: 1;
        }

        .sp-stat-card {
            --tone: #2F6FED;
            --tone-soft: #EAF2FF;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 2px;
            min-width: 0;
            padding: 12px 14px;
            background: #fff;
            border: 1px solid #EAECF0;
            border-radius: 12px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
            font: inherit;
            text-align: left;
            color: #101828;
        }

        button.sp-stat-card {
            cursor: pointer;
            transition: border-color .15s, box-shadow .15s, background .15s;
        }

        button.sp-stat-card:hover {
            border-color: color-mix(in srgb, var(--tone) 40%, #EAECF0);
            box-shadow: 0 4px 10px rgba(16, 24, 40, .07);
        }

        button.sp-stat-card:focus-visible {
            outline: 2px solid var(--tone);
            outline-offset: 2px;
        }

        button.sp-stat-card.is-active {
            border-color: var(--tone);
            background: var(--tone-soft);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--tone) 15%, transparent);
        }

        .sp-stat-top {
            display: flex;
            align-items: center;
            gap: 6px;
            width: 100%;
            min-width: 0;
            min-height: 24px;
            font-size: .8rem;
            font-weight: 600;
            line-height: 1.2;
            color: #344054;
        }

        /* label panjang (mis. Satu truk / container) turun baris di dalam kartu, tidak keluar bingkai */
        .sp-stat-label {
            flex: 1;
            min-width: 0;
            overflow-wrap: break-word;
        }

        .sp-stat-top > .bi:first-child {
            display: grid;
            place-items: center;
            width: 24px;
            height: 24px;
            border-radius: 7px;
            background: var(--tone-soft);
            color: var(--tone);
            font-size: .85rem;
            flex: none;
        }

        .sp-stat-on {
            display: none;
            margin-left: auto;
            color: var(--tone);
            font-size: .75rem;
        }

        button.sp-stat-card.is-active .sp-stat-on {
            display: inline-block;
        }

        .sp-stat-value {
            margin-top: 4px;
            font-weight: 700;
            font-size: 1.45rem;
            line-height: 1.15;
            color: #101828;
            font-variant-numeric: tabular-nums;
        }

        .sp-stat-value small {
            font-size: .78rem;
            font-weight: 500;
            color: #667085;
        }

        .sp-stat-hint {
            margin-top: auto;
            font-size: .74rem;
            line-height: 1.3;
            color: #98A2B3;
        }

        .sp-tone-blue { --tone: #2F6FED; --tone-soft: #EAF2FF; }
        .sp-tone-green { --tone: #12A150; --tone-soft: #E9F9EE; }
        .sp-tone-rose { --tone: #C01048; --tone-soft: #FFF1F3; }
        .sp-tone-orange { --tone: #DC6803; --tone-soft: #FFFAEB; }
        .sp-tone-indigo { --tone: #444CE7; --tone-soft: #EEF4FF; }
        .sp-tone-gray { --tone: #475467; --tone-soft: #F2F4F7; }
        .sp-tone-teal { --tone: #0E9384; --tone-soft: #F0FDF9; }
        .sp-tone-red { --tone: #D92D20; --tone-soft: #FEF3F2; }
        .sp-tone-purple { --tone: #7A5AF8; --tone-soft: #F4F3FF; }

        /* LOADING kartu (shimmer): angka & satuan jadi blok skeleton berkilau, kilau tipis menyapu kartu */
        .sp-stat-card.is-loading {
            overflow: hidden;
        }

        .sp-stat-card.is-loading::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(100deg, transparent 20%, rgba(255, 255, 255, .65) 50%, transparent 80%);
            transform: translateX(-100%);
            animation: spShimmerSweep 1.4s ease-in-out infinite;
            pointer-events: none;
        }

        .sp-stat-card.is-loading .sp-stat-value > span,
        .sp-stat-card.is-loading .sp-stat-value > small {
            display: inline-block;
            min-width: 56px;
            color: transparent !important;
            border-radius: 6px;
            background: linear-gradient(90deg, #EEF1F6 25%, #F8FAFC 45%, #EEF1F6 65%);
            background-size: 300% 100%;
            animation: spShimmerBg 1.4s linear infinite;
        }

        .sp-stat-card.is-loading .sp-stat-value > small {
            min-width: 22px;
        }

        .sp-stats-loading {
            display: none;
            align-items: center;
            gap: 6px;
            margin-left: 8px;
            font-size: .72rem;
            font-weight: 600;
            text-transform: none;
            letter-spacing: 0;
            color: #2F6FED;
        }

        .sp-stats.is-loading .sp-stats-loading {
            display: inline-flex;
        }

        .sp-stats-loading .spinner-border {
            width: 11px;
            height: 11px;
            border-width: 2px;
        }

        @keyframes spShimmerSweep {
            100% { transform: translateX(100%); }
        }

        @keyframes spShimmerBg {
            0% { background-position: 100% 0; }
            100% { background-position: -50% 0; }
        }

        @media (prefers-reduced-motion: reduce) {
            .sp-stat-card.is-loading::after { display: none; }
            .sp-stat-card.is-loading .sp-stat-value > span,
            .sp-stat-card.is-loading .sp-stat-value > small { animation: none; }
        }

        .sp-stats-group--off .sp-stat-value {
            color: #475467;
        }

        @media (max-width: 575.98px) {
            .sp-stats {
                --card-min: 132px;
            }

            .sp-stat-card {
                padding: 10px 12px;
            }

            .sp-stat-value {
                font-size: 1.25rem;
            }
        }

        /* ================= TOOLBAR ================= */
        .sp-toolbar {
            display: flex;
            gap: 10px;
            margin-bottom: 16px;
            flex-wrap: wrap;
            align-items: center;
        }

        /* filter di kiri (boleh turun baris, jarak seragam), aksi (muat ulang, export, urutkan) selalu bersama di kanan */
        .sp-toolbar {
            flex-wrap: nowrap;
            align-items: flex-start;
            gap: 16px;
        }

        .sp-filters {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            flex: 1;
            min-width: 0;
        }

        /* jarak antar filter dari gap, bukan padding pembungkus; flex supaya combobox easyui (inline-block)
           tidak menambah celah baseline -> semua kotak tepat 42px dan sejajar */
        .sp-filters>.ps-2 {
            display: flex;
            align-items: center;
            flex-shrink: 0;
            padding-left: 0 !important;
        }

        .sp-filters .textbox {
            vertical-align: top;
        }

        .sp-filters .sp-search-box {
            display: flex;
            align-items: center;
            flex: 1 1 200px;
            min-width: 180px;
            max-width: 320px;
        }

        .sp-filters .sp-search-box input {
            width: 100%;
        }

        .sp-toolbar__actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        /* ================= SORT ================= */
        .sp-sort {
            flex-shrink: 0;
        }

        .sp-sort-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 42px;
            padding: 0 16px;
            border: 0;
            border-radius: 10px;
            background: #F2F4F7;
            color: #101828;
            font-size: .87rem;
            font-weight: 500;
            white-space: nowrap;
            transition: background-color .15s;
        }

        .sp-sort-btn:hover,
        .sp-sort-btn[aria-expanded="true"] {
            background: #E4E7EC;
        }

        .sp-sort-btn i {
            font-size: .95rem;
            color: #344054;
        }

        .sp-sort-menu {
            width: 320px;
            padding: 8px;
            border: 1px solid #EAECF0;
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(16, 24, 40, .12);
        }

        .sp-sort-item {
            display: block;
            padding: 10px 14px;
            border-radius: 10px;
            text-decoration: none;
            transition: background-color .12s;
        }

        .sp-sort-item:hover {
            background: #F9FAFB;
        }

        .sp-sort-item.active {
            background: #F2F4F7;
        }

        .sp-sort-title {
            display: block;
            color: #101828;
            font-size: .92rem;
            font-weight: 500;
        }

        .sp-sort-desc {
            display: block;
            margin-top: 2px;
            color: #98A2B3;
            font-size: .78rem;
            line-height: 1.35;
            white-space: normal;
        }

        /* tombol aksi per PO (hapus PO / download packing list) */
        .sp-po-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .sp-po-action {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            border-radius: 6px;
            font-size: 15px;
            line-height: 1;
            text-decoration: none !important;
            transition: background-color .15s;
        }

        .sp-po-action.text-danger:hover {
            background-color: rgba(220, 53, 69, .1);
        }

        .sp-po-action.text-primary:hover {
            background-color: rgba(13, 110, 253, .1);
        }

        .sp-po-action-badge {
            position: absolute;
            right: -2px;
            bottom: -2px;
            min-width: 12px;
            height: 12px;
            padding: 0 2px;
            border-radius: 6px;
            background: #0d6efd;
            color: #fff;
            font-size: 9px;
            font-weight: 600;
            line-height: 12px;
            text-align: center;
        }

        .sp-search-box {
            position: relative;
            /* flex: 1; */
            min-width: 240px;
        }

        .sp-search-box i {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: #98A2B3;
            font-size: .85rem;
        }

        .sp-search-box input {
            width: 300px;
            height: 42px;
            border: 1.5px solid #D0D5DD !important;
            border-radius: 10px;
            padding: 0 14px 0 36px;
            font-size: .87rem;
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .sp-search-box input:focus {
            border-color: #2F6FED;
            box-shadow: 0 0 0 4px rgba(47, 111, 237, .13);
        }

        .sp-filter-select+.textbox {
            height: 42px !important;
            border: 1.5px solid #D0D5DD !important;
            border-radius: 10px !important;
            background: #fff !important;
        }

        .sp-filter-select+.textbox .textbox-text {
            height: 40px !important;
            line-height: 40px !important;
            padding: 0 14px !important;
            font-size: .85rem !important;
            color: #344054 !important;
            border-radius: 10px !important;
            background: #fff !important;
        }

        .sp-filter-select+.textbox .textbox-addon {
            height: 40px !important;
        }

        .sp-filter-select+.textbox .textbox-addon .textbox-icon {
            height: 40px !important;
            line-height: 40px !important;
        }

        /*Combobox*/
        .sp-filter-select-cbb+.textbox {
            height: 42px !important;
            border: 1.5px solid #D0D5DD !important;
            border-radius: 10px !important;
            background: #fff !important;
        }

        .sp-filter-select-cbb+.textbox .textbox-text {
            height: 40px !important;
            line-height: 40px !important;
            padding: 0 14px !important;
            font-size: .85rem !important;
            border-radius: 10px !important;
            background: #fff !important;
        }

        .sp-filter-select-cbb+.textbox .textbox-addon {
            height: 40px !important;
        }

        .sp-filter-select-cbb+.textbox .textbox-addon .textbox-icon {
            height: 40px !important;
            line-height: 40px !important;
        }

        .sp-bulk-btn {
            height: 42px;
            padding: 0 16px;
            border-radius: 10px;
            border: none;
            background: #12A150;
            color: #fff;
            font-weight: 700;
            font-size: .84rem;
            display: flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(18, 161, 80, .3);
            transition: background .15s ease;
            animation: bulkIn .2s ease;
        }

        .sp-bulk-btn:hover {
            background: #0E8A44;
        }

        @keyframes bulkIn {
            from {
                opacity: 0;
                transform: scale(.9);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        /* checkbox filter toolbar (Tampilkan cancel), tinggi sama dengan tombol refresh */
        .sp-check {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 42px;
            margin: 0;
            padding: 0 12px 0 10px;
            border: 1.5px solid #D0D5DD;
            border-radius: 10px;
            background: #fff;
            color: #344054;
            font-size: 13px;
            font-weight: 500;
            white-space: nowrap;
            cursor: pointer;
            user-select: none;
            transition: background .15s ease, border-color .15s ease;
        }

        .sp-check input {
            position: absolute;
            opacity: 0;
            width: 1px;
            height: 1px;
        }

        .sp-check__box {
            display: grid;
            place-items: center;
            width: 18px;
            height: 18px;
            border: 1.5px solid #98A2B3;
            border-radius: 5px;
            background: #fff;
            color: #fff;
            font-size: 13px;
            transition: background .15s ease, border-color .15s ease;
        }

        .sp-check__box i {
            opacity: 0;
            line-height: 1;
        }

        .sp-check:has(input:checked) {
            border-color: #FDA29B;
            background: #FEF3F2;
            color: #B42318;
        }

        .sp-check input:checked+.sp-check__box {
            border-color: #D92D20;
            background: #D92D20;
        }

        .sp-check input:checked+.sp-check__box i {
            opacity: 1;
        }

        .sp-check input:focus-visible+.sp-check__box {
            outline: 3px solid #84ADFF;
            outline-offset: 2px;
        }

        .sp-refresh-btn {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            border: 1.5px solid #D0D5DD;
            background: #fff;
            color: #475467;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background .15s ease;
        }

        /* .sp-refresh-btn:hover {
                                        background: #F9FAFB;
                                    }

                                    .sp-refresh-btn:active i {
                                        transform: rotate(180deg);
                                    } */

        .sp-refresh-btn i {
            transition: transform .3s ease;
        }

        .sp-refresh-btn img {
            width: 30px;
            height: 30px;
            object-fit: contain;
            pointer-events: none;
            /* biar area klik tetap seluruh tombol, bukan cuma gambarnya */
        }

        .sp-refresh-btn:hover {
            background: #f3f6fb;
            border-color: #c7ccd4;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .08);
        }

        .sp-refresh-btn:active {
            background: #e9edf3;
            transform: scale(0.96);
        }

        .sp-refresh-btn:focus-visible {
            outline: 2px solid #4c8bf5;
            outline-offset: 2px;
        }

        .sp-refresh-btn:disabled {
            opacity: .5;
            cursor: not-allowed;
            box-shadow: none;
        }

        .sp-grid-wrap {
            background: transparent;
            border: 0;
            overflow: hidden;
        }

        .datagrid-row-selected {
            background: none !important;
            color: inherit !important;
        }

        .lines-no3 .datagrid-body td {
            border-right: 1px dotted transparent;
            border-bottom: 1px dotted transparent;
        }

        .datagrid-row:hover {
            background-color: transparent !important;
            /* hilangkan hover */
        }

        .datagrid-row-selected {
            background-color: transparent !important;
            /* warna tetap saat dipilih */
        }

        .datagrid-body td {
            vertical-align: center !important;
        }

        .datagrid-header .datagrid-cell {
            text-align: center !important;
        }

        .dg-empty-info {
            margin-top: 30px;
            text-align: center;
            color: #888;
            font-size: 14px;
        }

        .truncate-text {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .expand-text {
            white-space: normal !important;
        }

        .sticky {
            position: fixed;
            top: 0;
            width: 100%;
        }

        .sticky+.contenta {
            padding-top: 102px;
        }

        /* selector pakai ID supaya menang atas `.header` (position:absolute; top:58px)
                                       yang dideklarasikan ulang di bawah blok .sticky ini */
        #myHeader2.sticky {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
        }

        /* ================= ISI SEL ================= */
        .sp-cell-ordno {
            color: #101828;
            font-size: .85rem;
        }

        .sp-cell-po {
            color: #101828;
            font-size: .85rem;
        }

        .sp-cell-buyer {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .sp-buyer-avatar {
            width: 26px;
            height: 26px;
            border-radius: 7px;
            background: #EAF2FF;
            color: #2F6FED;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: .7rem;
            flex-shrink: 0;
        }

        .sp-cell-date {
            font-size: .82rem;
            color: #344054;
        }

        .sp-cell-time {
            font-size: .72rem;
            color: #98A2B3;
            margin-top: 1px;
        }

        .sp-date-empty {
            color: #C4C9D4;
            font-style: italic;
        }

        .sp-cell-mono {
            color: #101828;
            font-size: .85rem;
        }

        .sp-vassal-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #F1F2F4;
            color: #475467;
            font-size: .74rem;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 999px;
        }

        .sp-cell-num {
            font-weight: 700;
            color: #101828;
            font-size: .86rem;
        }

        .sp-stuffing {
            min-width: 120px;
        }

        .sp-stuffing-head {
            display: flex;
            align-items: baseline;
            gap: 6px;
            white-space: nowrap;
        }

        .sp-stuffing-pct {
            font-weight: 700;
            font-size: .95rem;
        }

        .sp-stuffing-count {
            font-size: .74rem;
            color: #98A2B3;
        }

        .sp-stuffing-track {
            height: 5px;
            margin-top: 4px;
            border-radius: 999px;
            background: #EAECF0;
            overflow: hidden;
        }

        .sp-stuffing-fill {
            height: 100%;
            border-radius: 999px;
            background: currentColor;
        }

        .sp-stuffing-done {
            color: #12A150;
        }

        .sp-stuffing-progress {
            color: #2F6FED;
        }

        .sp-stuffing-empty {
            color: #98A2B3;
        }

        /* kolom CARTON: plan finishing -> di-load EXIM -> stuffing (formatStuffing) */
        .sp-ctn { min-width: 0; max-width: 100%; }
        .sp-ctn-head { font-size: .8rem; color: #667085; overflow-wrap: anywhere; }
        .sp-ctn-head b { font-size: .95rem; color: #101828; }
        .sp-ctn-head span { font-size: .72rem; color: #98A2B3; }
        .sp-ctn-track { display: flex; height: 6px; margin: 4px 0; border-radius: 999px; background: #EAECF0; overflow: hidden; }
        .sp-ctn-track i { display: block; height: 100%; }
        .sp-ctn-track .is-stuff { background: #12A150; }
        .sp-ctn-track .is-load { background: #2F6FED; opacity: .55; }
        .sp-ctn-foot { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 6px; font-size: .72rem; color: #98A2B3; }
        .sp-ctn-chip { display: inline-flex; align-items: center; gap: 3px; max-width: 100%; padding: 0 7px; border-radius: 999px; font-weight: 700; white-space: normal; line-height: 1.35; }
        /* sel kolom CARTON: isi boleh turun baris (bawaan easyui nowrap + overflow hidden memotong chip) */
        .sp-grid-wrap td[field="ctn_loaded"] .datagrid-cell { white-space: normal !important; text-overflow: clip !important; padding-right: 14px !important; box-sizing: border-box; }
        .sp-ctn-chip.is-warn { background: #FFF4E5; color: #B54708; }
        /* qty pcs yang di-load ke container (SUM pack.pcsp), kolom Qty Load */
        .sp-pcs-load { font-weight: 700; color: #101828; }
        .sp-ctn-chip.is-bad { background: #FEF3F2; color: #B42318; }
        .sp-ctn-done .sp-ctn-head b { color: #12A150; }
        .sp-ctn-left { font-weight: 700; color: #B54708; }
        .sp-ctn-loadbtn { display: inline-block; margin-left: 4px; padding: 1px 8px; border-radius: 6px; background: #2F6FED; color: #fff !important; font-size: .72rem; font-weight: 600; text-decoration: none; }
        .sp-ctn-loadbtn:hover { background: #1F57C3; }
        /* rincian PO: 13 kolom -> tabel punya lebar minimum, OP / Style tidak tergencet; geser ke samping kalau sempit */
        .sp-grid-wrap .sp-po-detail { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        /* panel rincian tidak boleh melebarkan tabel shipment (kolom terpotong, tombol titik tiga terdorong keluar):
           lebarnya tidak ikut isi (contain) dan dikunci selebar tabel (fitPoDetail), tabel PO digeser di dalamnya */
        .sp-grid-wrap .sp-po-detail-host { contain: inline-size; width: 100%; max-width: 100%; }
        .sp-grid-wrap .sp-po-table { min-width: 1180px; }
        .sp-grid-wrap .sp-po-table th:nth-child(3), .sp-grid-wrap .sp-po-table td:nth-child(3) { min-width: 240px; }

        /* ===== list shipment plan responsif: <= 1199px tiap baris jadi card berlabel, <= 575px dua kolom ===== */
        @media (max-width: 1199.98px) {
            .sp-grid-wrap .datagrid-header { display: none !important; }
            /* easyui memasang view2 absolute dengan tinggi hasil hitung tabel lebar: dibuat static & auto supaya
               wadah ikut tinggi card (pager tidak menimpa card) */
            .sp-grid-wrap .datagrid-wrap, .sp-grid-wrap .datagrid-view, .sp-grid-wrap .datagrid-view2, .sp-grid-wrap .datagrid-body {
                position: static !important; width: 100% !important; height: auto !important; overflow: visible !important;
            }
            .sp-grid-wrap .datagrid-view1 { display: none !important; }
            .sp-grid-wrap .datagrid-body .datagrid-btable { display: block; width: 100% !important; border-spacing: 0; }
            .sp-grid-wrap .datagrid-body .datagrid-btable > tbody { display: block; }
            .sp-grid-wrap .datagrid-body tr.datagrid-row {
                position: relative; display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 6px 18px;
                margin: 0 0 10px; padding: 12px 52px 12px 56px; height: auto !important;
                background: #fff; border: 1px solid #EAECF0; border-radius: 14px;
            }
            .sp-grid-wrap .datagrid-body tr.datagrid-row > td,
            .sp-grid-wrap .datagrid-body tr.datagrid-row:hover > td,
            .sp-grid-wrap .datagrid-body tr.datagrid-row.sp-row-open > td {
                display: block; height: auto !important; background: transparent !important; border: 0 !important; border-radius: 0 !important;
            }
            .sp-grid-wrap .datagrid-body tr.datagrid-row .datagrid-cell {
                width: auto !important; height: auto !important; padding: 0 !important; white-space: normal !important; text-align: left !important;
            }
            .sp-grid-wrap .datagrid-body tr.datagrid-row:hover { border-color: #C7D7FE; background: #FAFBFF; }
            .sp-grid-wrap .datagrid-body tr.datagrid-row.sp-row-open {
                margin-bottom: 0; border-color: #A4BCFD; border-radius: 14px 14px 0 0; background: #F5F8FF;
            }
            .sp-grid-wrap td[field="_expander"] { position: absolute; left: 14px; top: 12px; }
            .sp-grid-wrap td[field="action"] { position: absolute; right: 6px; top: 8px; }
            .sp-grid-wrap td[field="ordno"], .sp-grid-wrap td[field="ctn_loaded"] { grid-column: 1 / -1; }
            /* label kecil di atas nilai (pengganti header kolom) */
            .sp-grid-wrap tr.datagrid-row td .datagrid-cell::before {
                display: block; margin-bottom: 1px; font-size: .64rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #98A2B3;
            }
            .sp-grid-wrap td[field="idship"] .datagrid-cell::before { content: "ID Shipplan / PIC"; }
            .sp-grid-wrap td[field="contdate"] .datagrid-cell::before { content: "ECA"; }
            .sp-grid-wrap td[field="exdate"] .datagrid-cell::before { content: "Ex-Factory deadline"; }
            .sp-grid-wrap td[field="closetime"] .datagrid-cell::before { content: "Closing due"; }
            .sp-grid-wrap td[field="qty"] .datagrid-cell::before { content: "Qty order (pcs)"; }
            .sp-grid-wrap td[field="pcs_load"] .datagrid-cell::before { content: "Qty load (pcs)"; }
            .sp-grid-wrap td[field="type"] .datagrid-cell::before { content: "Container type"; }
            .sp-grid-wrap td[field="vassal"] .datagrid-cell::before { content: "Shipment method"; }
            .sp-grid-wrap td[field="mif"] .datagrid-cell::before { content: "Factory"; }
            .sp-grid-wrap td[field="ctn_loaded"] .datagrid-cell::before { content: "Carton (plan · di-load · stuffing)"; }
            .sp-grid-wrap td[field="status"] .datagrid-cell::before { content: "Status"; }
            /* panel rincian PO menempel di bawah card; tabel PO bisa digeser ke samping */
            .sp-grid-wrap .datagrid-body .datagrid-btable > tbody > tr:not(.datagrid-row),
            .sp-grid-wrap .datagrid-body .datagrid-btable > tbody > tr:not(.datagrid-row) > td { display: block; width: 100% !important; height: auto !important; }
            .sp-grid-wrap .datagrid-row-detail { height: auto !important; }
            .sp-grid-wrap .sp-po-detail { margin: 0 0 10px; padding: 8px 10px 12px; }
            .sp-grid-wrap .sp-po-detail::before { display: none; }
            .sp-ctn { min-width: 0; }
        }
        @media (max-width: 575.98px) {
            .sp-grid-wrap .datagrid-body tr.datagrid-row { grid-template-columns: repeat(2, minmax(0, 1fr)); padding: 46px 12px 12px; }
            .sp-grid-wrap td[field="_expander"] { left: 12px; top: 10px; }
        }

        .sp-cell-num-sub {
            font-size: .68rem;
            color: #98A2B3;
            margin-left: 3px;
        }

        .sp-checkbox {
            width: 17px;
            height: 17px;
            accent-color: #2F6FED;
            cursor: pointer;
        }

        /* ================= PAGINATION ================= */
        .datagrid-pager {
            background: #F9FAFB !important;
            border: none !important;
            border-top: 1.5px solid #EAECF0 !important;
            padding: 10px 14px !important;
        }

        @media (max-width: 768px) {
            .sp-toolbar {
                flex-direction: column;
                align-items: stretch;
            }

        }

        /*menu dropdown*/
        .sp-action-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: #667085;
            font-size: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background .15s ease, color .15s ease;
        }

        .sp-action-btn:hover {
            background: #F1F2F4;
            color: #101828;
        }

        .sp-action-btn.active {
            background: #EAF2FF;
            color: #2F6FED;
        }

        .sp-action-menu {
            position: fixed;
            z-index: 1060;
            /* cukup lebar untuk teks terpanjang (Set Complete Shipment / Uncomplete Shipment) dalam 1 baris */
            min-width: 240px;
            background: #fff;
            border: 1px solid #EAECF0;
            border-radius: 14px;
            box-shadow: 0 12px 32px rgba(16, 24, 40, .18);
            padding: 8px;
            display: none;
            animation: spMenuIn .15s ease;
        }

        .sp-action-menu.show {
            display: block;
        }

        @keyframes spMenuIn {
            from {
                opacity: 0;
                transform: translateY(-4px) scale(.97);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .sp-action-item {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 10px;
            background: transparent;
            border: none;
            padding: 10px 12px;
            border-radius: 9px;
            font-size: .86rem;
            font-weight: 500;
            color: #344054;
            cursor: pointer;
            text-align: left;
            white-space: nowrap;
            transition: background .12s ease;
        }

        .sp-action-disabled {
            background-color: #f2f4f7 !important;
            color: #98a2b3 !important;
            border-color: #d0d5dd !important;
            cursor: not-allowed !important;
            opacity: 0.7;
        }

        .sp-action-disabled i {
            color: #98a2b3 !important;
        }

        .sp-action-item:hover {
            background: #F5F8FF;
            color: #2F6FED;
        }

        .sp-action-disabled:hover {
            background-color: #f2f4f7 !important;
            color: #98a2b3 !important;
        }

        .sp-action-item i {
            font-size: 15px;
            width: 18px;
            text-align: center;
            flex-shrink: 0;
            color: #667085;
        }

        .sp-action-item:hover i {
            color: #2F6FED;
        }

        .sp-action-item.sp-action-danger {
            color: #D92D20;
        }

        .sp-action-item.sp-action-danger i {
            color: #D92D20;
        }

        .sp-action-item.sp-action-danger:hover {
            background: #FEF3F2;
        }

        .sp-action-divider {
            height: 1px;
            background: #F1F2F4;
            margin: 6px 4px;
        }

        /*css untuk packing plan modal dan isinya*/
        .header {
            display: flex;
            flex-direction: row;
            justify-content: flex-end;
            align-items: flex-start;
            padding: 16px;
            gap: 24px;
            position: absolute;
            width: 100%;
            height: 48px;
            left: 0px;
            top: 58px;
            background: #359DD9;
            box-shadow: 0px 0px 16px -4px rgba(0, 0, 0, 0.12);
        }

        #count2 {
            width: 200px;
            height: 20px;
            font-style: normal;
            font-weight: 700;
            font-size: 14px;
            line-height: 20px;
            color: #FFFFFF;
            flex: none;
            order: 0;
            flex-grow: 0;
        }

        thead tr.group-total th {
            background: #f8fafc !important;
            border-bottom: 1px solid #e5e7eb !important;
            font-size: 12px;
        }

        .group-label {
            font-size: 11px;
            color: #6b7280;
            font-weight: 500;
        }

        .group-value {
            font-size: 13px;
            font-weight: 700;
        }

        .group-info {
            height: 55px;
            vertical-align: middle;
        }

        .group-center {
            display: flex;
            justify-content: center;
            align-items: flex-end;
            height: 100%;
            padding-bottom: 6px;
        }

        .group-qty {
            background: #ecfeff !important;
        }

        .group-packing {
            background: #fef9c3 !important;
        }

        .datagrid-body td[field="packing_qty"],
        .datagrid-body td[field="packing_qty_plan"],
        .datagrid-body td[field="packing_qty_balance"],
        .datagrid-body td[field="ctn"],
        .datagrid-body td[field="packing_ctn"],
        .datagrid-body td[field="ctn_balance"] {
            text-align: right !important;
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background-color: #e0f2fe;
            color: #0369a1;
            font-size: 13px;
            transition: 0.2s;
            text-decoration: none;
            border: none;
            outline: none;
            cursor: pointer;
            font-family: inherit;
            vertical-align: middle;
        }

        .action-btn:hover {
            background-color: #bae6fd;
            color: #0c4a6e;
            transform: scale(1.05);
        }

        .action-btn:focus-visible {
            outline: 2px solid #0369a1;
            outline-offset: 2px;
        }

        .action-btn.action-btn-pdf {
            background-color: #fee2e2 !important;
            color: #b91c1c !important;
        }

        .action-btn.action-btn-pdf:hover {
            background-color: #fecaca !important;
            color: #7f1d1d !important;
        }

        .action-btn img {
            display: block;
            margin: auto;
            max-width: 100%;
            max-height: 100%;
        }

        .datagrid-row-segel-complete {
            background: rgba(25, 183, 21, 0.15) !important;
        }

        .datagrid-row-segel-complete:hover {
            background: rgba(25, 183, 21, 0.25) !important;
        }

        .datagrid-row-status4 {
            background: rgba(148, 163, 184, 0.18) !important;
        }

        .datagrid-row-status4:hover {
            background: rgba(148, 163, 184, 0.28) !important;
        }

        #packingDetailModal .modal-dialog {
            max-width: min(1400px, 95vw);
        }

        .sticky-action {
            cursor: pointer;
            margin-left: 10px;
            font-weight: 500;
            opacity: .9;
        }

        .sticky-action:hover {
            opacity: 1;
        }

        /* ============================================================
                                                                                                                                                                                                           SAMA dengan TF Finishing/Polibag -- cell gabungan Order Info
                                                                                                                                                                                                           & PO No.
                                                                                                                                                                                                           ============================================================ */
        #dgOrder .datagrid-header .datagrid-cell {
            font-weight: 600;
            color: #374151;
            font-size: 12px;
        }

        #dgOrder .datagrid-body .datagrid-cell {
            font-size: 13px;
            padding-top: 8px;
            padding-bottom: 8px;
        }

        #dgOrder .datagrid-row:hover td {
            background-color: #f8fafc !important;
        }

        .cell-stack {
            text-align: left;
            line-height: 1.35;
        }

        .cell-stack .cs-main {
            font-weight: 600;
            font-size: 13px;
            color: #0f172a;
        }

        .cell-stack .cs-sub {
            font-size: 11px;
            color: #64748b;
        }

        .cell-stack .cs-meta {
            font-size: 10.5px;
            color: #94a3b8;
        }

        .mif-badge {
            font-size: 9px;
            margin-left: 4px;
            vertical-align: 1px;
        }

        .ctn-summary-cell {
            text-align: left;
            line-height: 1.3;
            padding: 2px 0;
        }

        .ctn-summary-total {
            font-weight: 700;
            font-size: 14px;
            color: #0f172a;
        }

        .ctn-summary-label {
            font-weight: 500;
            font-size: 10.5px;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: .3px;
        }

        .ctn-summary-bar {
            display: flex;
            height: 6px;
            border-radius: 4px;
            overflow: hidden;
            background: #f1f5f9;
            margin: 4px 0;
            width: 100%;
            min-width: 140px;
        }

        .ctn-seg {
            display: inline-block;
            height: 100%;
        }

        .ctn-summary-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            font-size: 10.5px;
            color: #475569;
        }

        .ctn-legend-item {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            white-space: nowrap;
        }

        .ctn-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
            flex-shrink: 0;
        }

        #dgOrder .datagrid-body td[field="POno"],
        #dgOrder .datagrid-header td[field="POno"] {
            overflow: visible !important;
            white-space: normal !important;
        }

        #dgOrder .datagrid-body td[field="POno"] .datagrid-cell,
        #dgOrder .datagrid-header td[field="POno"] .datagrid-cell {
            height: auto !important;
            white-space: normal !important;
            overflow: visible !important;
            word-break: break-word;
            line-height: 1.4;
            padding-top: 8px;
            padding-bottom: 8px;
        }

        .cell-stack .cs-main,
        .cell-stack .cs-sub,
        .cell-stack .cs-meta {
            white-space: normal;
            overflow-wrap: break-word;
            word-break: break-word;
        }

        #PackingPlanModal .modal-dialog {
            max-width: 95%;
            height: 95vh;
            margin: 1.75rem auto;
            margin-top: 10px;
        }

        #PackingPlanModal .modal-content {
            height: 100%;
        }

        #PackingPlanModal .modal-body {
            overflow: auto;
        }

        /*STYLE MODAL CONFIRM*/
        .cr-modal {
            border: none;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(16, 24, 40, .25);
            animation: mcPopIn .25s cubic-bezier(.34, 1.5, .64, 1);
        }

        .cr-body {
            padding: 28px 26px 20px;
            text-align: center;
        }

        .cr-icon {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: #FEF3F2;
            color: #D92D20;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin: 0 auto 14px;
        }

        .cr-title {
            font-weight: 700;
            font-size: 1.05rem;
            color: #101828;
            margin-bottom: 8px;
        }

        .cr-desc {
            font-size: .86rem;
            color: #667085;
            margin: 0;
            line-height: 1.5;
        }

        .cr-footer {
            display: flex;
            gap: 10px;
            padding: 16px 24px 22px;
        }

        .cr-btn {
            flex: 1;
            height: 42px;
            border-radius: 10px;
            border: 1.5px solid transparent;
            font-size: .87rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all .15s ease;
        }

        .cr-btn-ghost {
            background: #fff;
            border-color: #D0D5DD;
            color: #344054;
        }

        .cr-btn-ghost:hover {
            background: #F9FAFB;
        }

        .cr-btn-danger {
            background: #D92D20;
            color: #fff;
            box-shadow: 0 2px 8px rgba(217, 45, 32, .3);
        }

        .cr-btn-danger:hover {
            background: #B42318;
        }

        .cr-btn-danger:disabled {
            opacity: .6;
            cursor: not-allowed;
        }

        /* tambahan warna tombol konfirmasi dinamis, dipasang lewat JS via class */
        .cr-btn-publish-confirm {
            background: #12A150;
            color: #fff;
            box-shadow: 0 2px 8px rgba(18, 161, 80, .3);
        }

        .cr-btn-publish-confirm:hover {
            background: #0E8A44;
        }

        .cr-btn-unpublish-confirm {
            background: #F79009;
            color: #fff;
            box-shadow: 0 2px 8px rgba(247, 144, 9, .3);
        }

        .cr-btn-unpublish-confirm:hover {
            background: #DC7609;
        }


        .btn-update-shipment {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 14px;
            padding: 10px 22px 10px 14px;
            border: 1.5px solid #D0D5DD;
            border-radius: 14px;
            cursor: pointer;
            background: #fff;
            box-shadow: 0 1px 3px rgba(16, 24, 40, .06);
            transition: border-color .18s ease, background .18s ease, transform .18s ease;
        }

        .btn-update-shipment:hover {
            border-color: #2F6FED;
            background: #F9FBFF;
            transform: translateY(-1px);
        }

        .btn-update-shipment:active {
            transform: translateY(0) scale(.99);
        }

        .us-icon-wrap {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: #EAF2FF;
            color: #2F6FED;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
            transition: background .18s ease;
        }

        .btn-update-shipment:hover .us-icon-wrap {
            background: #DCEBFF;
        }

        .us-text {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            line-height: 1.15;
        }

        .us-title {
            font-weight: 700;
            font-size: .96rem;
            color: #101828;
        }

        .us-subtitle {
            font-size: .74rem;
            color: #98A2B3;
        }

        .us-arrow {
            font-size: 16px;
            color: #98A2B3;
            margin-left: 2px;
            transition: transform .2s ease, color .2s ease;
        }

        .btn-update-shipment:hover .us-arrow {
            color: #2F6FED;
            transform: translateX(4px);
        }

        /*Toaster*/
        .ld-toast {
            border: none;
            border-radius: 14px;
            box-shadow: 0 12px 32px rgba(16, 24, 40, .18);
            overflow: hidden;
            min-width: 320px;
        }

        .ld-toast-body {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 14px 14px 16px;
            background: #fff;
            border-left: 4px solid #12A150;
        }

        .ld-toast.ld-toast-error .ld-toast-body {
            border-left-color: #D92D20;
        }

        .ld-toast-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #E9F9EE;
            color: #12A150;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        .ld-toast.ld-toast-error .ld-toast-icon {
            background: #FEF3F2;
            color: #D92D20;
        }

        .ld-toast-text {
            flex: 1;
            min-width: 0;
        }

        .ld-toast-title {
            font-weight: 700;
            font-size: .88rem;
            color: #101828;
        }

        .ld-toast-message {
            font-size: .8rem;
            color: #667085;
            margin-top: 2px;
        }

        .ld-toast-close {
            border: none;
            background: transparent;
            color: #98A2B3;
            font-size: 16px;
            line-height: 1;
            cursor: pointer;
            flex-shrink: 0;
            padding: 2px;
        }

        .ld-toast-close:hover {
            color: #475467;
        }

        .truncate-text {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .expand-text {
            white-space: normal !important;
        }

        /*Untuk badge status*/
        .sp-status-chip {
            display: inline-flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 1px;
            font-size: .74rem;
            font-weight: 700;
            padding: 5px 10px;
            border-radius: 12px;
            line-height: 1.3;
        }

        .sp-chip-main {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .sp-chip-main i {
            font-size: 11px;
        }

        .sp-chip-sub {
            font-weight: 600;
            font-size: .64rem;
            opacity: .8;
            padding-left: 16px;
            /* sejajar dengan teks label di atasnya, bukan icon */
        }

        .sp-status-published {
            background: #E9F9EE;
            color: #12A150;
        }

        .sp-status-draft {
            background: #FFF4E5;
            color: #B98900;
        }

        .sp-status-lock {
            background: #F1F2F4;
            color: #667085;
        }

        .sp-status-ship {
            background: #e6f1fc;
            color: #2563eb;
            cursor: pointer
        }

        .sp-status-stack {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
        }

        .sp-status-chip-sm {
            font-size: .64rem;
            padding: 2px 8px;
        }

        .sp-status-chip-sm i {
            font-size: 9px;
        }

        .sp-status-lock {
            background: #F1F2F4;
            color: #667085;
        }

        .sp-status-session {
            background: #EAF2FF;
            color: #2F6FED;
        }

        .sp-status-session-complete {
            background: #E9F9EE;
            color: #12A150;
        }

        .shipid-link {
            color: #2563eb;
            font-weight: 600;
            text-decoration: none;
            margin-right: 6px;
        }

        .shipid-link:hover {
            text-decoration: underline;
        }

        .shipid-item {
            display: inline-block;
            margin: 3px 0;
        }

        /*untuk modal ship plan*/
        /* HEADER */
        .mc-header {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 24px 28px;
            background: linear-gradient(135deg, #2F6FED 0%, #1E4FD1 100%);
            position: relative;
        }

        .mc-header-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: rgba(255, 255, 255, .16);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: #fff;
            flex-shrink: 0;
        }

        .mc-title {
            color: #fff;
            font-weight: 700;
            font-size: 1.15rem;
            margin: 0;
        }

        .mc-subtitle {
            color: rgba(255, 255, 255, .78);
            font-size: .82rem;
            margin: 2px 0 0;
        }

        .mc-close {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: none;
            background: rgba(255, 255, 255, .16);
            color: #fff;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background .15s ease, transform .15s ease;
        }

        .mc-close:hover {
            background: rgba(255, 255, 255, .28);
            transform: rotate(90deg);
        }

        /* TABS */
        .mc-tabs {
            position: relative;
            display: flex;
            gap: 4px;
            padding: 10px 20px 0;
            background: #fff;
            border-bottom: 1px solid #EAECF0;
        }

        .mc-tab {
            display: flex;
            align-items: center;
            gap: 7px;
            border: none;
            background: transparent;
            cursor: pointer;
            padding: 10px 16px;
            font-size: .87rem;
            font-weight: 600;
            color: #98A2B3;
            border-radius: 10px 10px 0 0;
            transition: color .15s ease, background .15s ease;
        }

        .mc-tab:hover {
            color: #475467;
            background: #F9FAFB;
        }

        .mc-tab.active {
            color: #2F6FED;
        }

        .mc-tab-indicator {
            position: absolute;
            bottom: -1px;
            left: 20px;
            height: 2.5px;
            width: 148px;
            background: #2F6FED;
            border-radius: 2px;
            transition: transform .28s cubic-bezier(.65, 0, .35, 1), width .28s ease;
        }

        /* BODY / PANES */
        .mc-body {
            padding: 26px 28px 10px;
            min-height: 300px;
        }

        .mc-pane {
            display: none;
            animation: mcFadeSlide .25s ease;
        }

        .mc-pane.active {
            display: block;
        }

        @keyframes mcFadeSlide {
            from {
                opacity: 0;
                transform: translateX(8px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .mc-label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: .85rem;
            font-weight: 600;
            color: #344054;
            margin-bottom: 6px;
        }

        .mc-label i {
            color: #2F6FED;
            font-size: .9rem;
        }

        .mc-input,
        textarea.mc-input {
            width: 100%;
            height: 42px;
            border: 1.5px solid #D0D5DD;
            border-radius: 10px;
            padding: 0 14px;
            font-size: .9rem;
            color: #101828;
            background: #fff;
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        textarea.mc-input {
            height: auto;
            padding: 10px 14px;
            resize: none;
        }

        .mc-input:hover {
            border-color: #98A2B3;
        }

        .mc-input:focus {
            border-color: #2F6FED;
            box-shadow: 0 0 0 4px rgba(47, 111, 237, .14);
        }

        .mc-input-suffix {
            position: relative;
        }

        .mc-input-suffix input {
            padding-right: 46px;
        }

        .mc-input-suffix span {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: .8rem;
            color: #98A2B3;
            font-weight: 600;
        }

        /* pilihan tipe container ala segmented control */
        .mc-choice-group {
            display: flex;
            gap: 8px;
        }

        .mc-choice {
            flex: 1;
            text-align: center;
            cursor: pointer;
            border: 1.5px solid #D0D5DD;
            border-radius: 10px;
            padding: 9px 6px;
            font-size: .85rem;
            font-weight: 600;
            color: #475467;
            transition: all .15s ease;
        }

        .mc-choice input {
            display: none;
        }

        .mc-choice:has(input:checked) {
            border-color: #2F6FED;
            background: #EAF2FF;
            color: #2F6FED;
        }

        /* preview gauge kapasitas */
        .mc-gauge-preview {
            background: #F9FAFB;
            border: 1px solid #EAECF0;
            border-radius: 12px;
            padding: 16px;
        }

        .mc-gauge-row {
            display: flex;
            justify-content: space-between;
            font-size: .8rem;
            color: #475467;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .mc-gauge-track {
            height: 9px;
            background: #E4E7EC;
            border-radius: 999px;
            overflow: hidden;
        }

        .mc-gauge-fill {
            height: 100%;
            background: #2F6FED;
            border-radius: 999px;
            transition: width .35s ease;
        }

        .mc-gauge-fill.fill-purple {
            background: #7C4DFF;
        }

        /* FOOTER */
        .mc-footer {
            padding: 16px 28px;
            border-top: 1px solid #EAECF0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .mc-step-dots {
            display: flex;
            gap: 6px;
        }

        .mc-step-dots .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #E4E7EC;
            transition: all .2s ease;
        }

        .mc-step-dots .dot.active {
            background: #2F6FED;
            width: 20px;
            border-radius: 4px;
        }

        .mc-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 40px;
            padding: 0 18px;
            border-radius: 10px;
            font-size: .87rem;
            font-weight: 600;
            border: 1.5px solid transparent;
            cursor: pointer;
            transition: all .15s ease;
        }

        .mc-btn:disabled {
            opacity: .4;
            cursor: not-allowed;
        }

        .mc-btn-ghost {
            background: transparent;
            color: #667085;
        }

        .mc-btn-ghost:hover {
            background: #F9FAFB;
        }

        .mc-btn-outline {
            background: #fff;
            border-color: #D0D5DD;
            color: #344054;
        }

        .mc-btn-outline:hover:not(:disabled) {
            background: #F9FAFB;
            border-color: #98A2B3;
        }

        .mc-btn-primary {
            background: #2F6FED;
            color: #fff;
            box-shadow: 0 2px 8px rgba(47, 111, 237, .35);
        }

        .mc-btn-primary:hover {
            background: #1E4FD1;
        }

        .mc-btn-success {
            background: #12A150;
            color: #fff;
            box-shadow: 0 2px 8px rgba(18, 161, 80, .35);
        }

        .mc-btn-success:hover {
            background: #0E8A44;
        }

        /* ============ BAGIAN BARU: MULTI CONTAINER ============ */
        /* ============ BAGIAN BARU: MULTI CONTAINER ============ */
        .mc-pane-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .mc-pane-toolbar-text {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: .82rem;
            color: #667085;
        }

        .mc-pane-toolbar-text i {
            color: #F79009;
        }

        .mc-count-pill {
            background: #EAF2FF;
            color: #2F6FED;
            font-weight: 700;
            font-size: .78rem;
            padding: 5px 12px;
            border-radius: 999px;
            white-space: nowrap;
        }

        .container-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .container-item {
            position: relative;
            border: 1.5px solid #EAECF0;
            border-radius: 14px;
            padding: 18px 18px 16px;
            background: #FCFCFD;
            transition: border-color .18s ease, box-shadow .18s ease;
            animation: itemSlideIn .28s cubic-bezier(.34, 1.2, .64, 1);
        }

        .container-item:hover {
            border-color: #C7D7FE;
            box-shadow: 0 2px 10px rgba(47, 111, 237, .08);
        }

        .container-item.removing {
            animation: itemSlideOut .22s ease forwards;
        }

        .container-item-readonly {
            background: #F9FAFB;
        }

        .container-arrival-vessel {
            margin-left: auto;
        }

        .container-arrival-vessel::before {
            content: "Vessel: ";
            color: #98A2B3;
        }

        .container-foto-vessel {
            margin-left: auto;
        }

        .container-foto-vessel::before {
            content: "No. Container: ";
            color: #98A2B3;
        }


        @keyframes itemSlideIn {
            from {
                opacity: 0;
                transform: translateY(-10px) scale(.98);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes itemSlideOut {
            to {
                opacity: 0;
                transform: translateX(24px) scale(.96);
                margin-top: -100px;
            }
        }

        .container-item-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }

        .container-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: linear-gradient(135deg, #2F6FED, #1E4FD1);
            color: #fff;
            font-weight: 700;
            font-size: .8rem;
            padding: 6px 14px;
            border-radius: 999px;
        }

        .btn-remove-container {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            border: 1.5px solid #FEE4E2;
            background: #FEF3F2;
            color: #D92D20;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background .15s ease, transform .15s ease;
        }

        .btn-remove-container:hover {
            background: #FEE4E2;
            transform: scale(1.06);
        }

        .btn-remove-container:disabled {
            opacity: .35;
            cursor: not-allowed;
            transform: none;
        }

        .btn-add-container {
            width: 100%;
            margin-top: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 1.5px dashed #A9C3FA;
            border-radius: 12px;
            background: #F5F8FF;
            color: #2F6FED;
            font-weight: 700;
            font-size: .88rem;
            padding: 12px;
            cursor: pointer;
            transition: background .15s ease, border-color .15s ease, transform .1s ease;
        }

        .btn-add-container:hover {
            background: #EAF2FF;
            border-color: #2F6FED;
        }

        .btn-add-container:active {
            transform: scale(.99);
        }

        .mc-pane-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .mc-pane-toolbar-text {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: .82rem;
            color: #667085;
        }

        .mc-pane-toolbar-text i {
            color: #F79009;
        }

        .mc-count-pill {
            background: #EAF2FF;
            color: #2F6FED;
            font-weight: 700;
            font-size: .78rem;
            padding: 5px 12px;
            border-radius: 999px;
            white-space: nowrap;
        }

        .sp-cell-po {
            display: flex;
            flex-direction: column;
            line-height: 1.3;
        }

        .sp-cell-invs {
            font-size: 11px;
            color: #667085;
            margin-top: 2px;
        }

        /* tombol & modal kalender ETA di samping judul */
        .sp-title-wrap { display: flex; align-items: center; gap: 10px; }
        .sp-cal-btn { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border: 1px solid #D0D5DD; border-radius: 10px; background: #fff; color: #344054; font-size: 1.05rem; cursor: pointer; transition: background-color .15s, border-color .15s, color .15s; }
        .sp-cal-btn:hover { background: #EAF2FF; border-color: #84ADFF; color: #2F6FED; }
        .sp-live-btn { width: auto; gap: 7px; padding: 0 12px; font-size: .82rem; font-weight: 600; text-decoration: none; white-space: nowrap; }
        .sp-live-dot { width: 8px; height: 8px; border-radius: 50%; background: #17B26A; box-shadow: 0 0 0 0 rgba(23, 178, 106, .5); animation: spLivePing 1.8s ease-out infinite; }
        @keyframes spLivePing { 80%, 100% { box-shadow: 0 0 0 6px rgba(23, 178, 106, 0); } }
        @media (prefers-reduced-motion: reduce) { .sp-live-dot { animation: none; } }
        #modalEtaCalendar .modal-content { display: flex; flex-direction: column; }
        .sp-cal-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 16px; border-bottom: 1px solid #EAECF0; background: #fff; }
        .sp-cal-head h5 { font-size: 1rem; font-weight: 700; color: #101828; }
        .sp-cal-frame { flex: 1; width: 100%; border: 0; background: #f4f3ef; }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: .74rem;
            font-weight: 700;
            padding: 4px 11px;
            border-radius: 999px;
            white-space: nowrap;
        }

        .status-badge i {
            font-size: 11px;
        }

        .status-complete {
            background: #E9F9EE;
            color: #12A150;
        }

        .status-confirm {
            background: #EAF2FF;
            color: #2F6FED;
        }

        .status-leave {
            background: #FFEDD5;
            color: #EA580C;
        }

        .status-plan {
            background: #FFF4E5;
            color: #B98900;
        }

        .status-cancel {
            background: #FDECEC;
            color: #D92D20;
        }

        /* shipment asal hasil Gabung Shipment: dua baris (Gabung / ke SPxxxx) */
        .status-merge {
            background: #F4F3FF;
            color: #6941C6;
            flex-direction: column;
            align-items: flex-start;
            gap: 0;
            padding: 3px 11px;
            border-radius: 10px;
            line-height: 1.25;
        }

        .status-merge__head {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .status-merge__to {
            padding-left: 16px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: .72rem;
        }

        .status-empty {
            background: #F1F2F4;
            color: #98A2B3;
            font-weight: 600;
        }

        /* Baris shipment yang sudah di-cancel: tampil abu-abu & tidak bisa dipilih */
        .sp-row-cancelled td {
            cursor: not-allowed;
            background: #FAFAFA !important;
            opacity: .55;
        }

        .sp-row-cancelled:hover td {
            border-color: #EAECF0 !important;
            background: #FAFAFA !important;
        }

        /* badge status & tombol aksi tetap terbaca jelas: sel Status & Aksi tidak ikut dipudarkan
           (opacity sel induk tidak bisa dibatalkan dari elemen di dalamnya) */
        .sp-row-cancelled td[field="status"],
        .sp-row-cancelled td[field="action"] {
            opacity: 1;
        }

        .sp-row-cancelled .datagrid-cell-check input[type=checkbox] {
            cursor: not-allowed;
            pointer-events: none;
        }

        /* baris shipment bisa diklik untuk expand daftar OP / PO */
        .sp-grid-wrap .datagrid-body tr.datagrid-row {
            cursor: pointer;
        }

        .sp-po-count-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 1px 8px;
            border-radius: 10px;
            background: rgba(13, 110, 253, .08);
            color: #0d6efd;
            font-weight: 600;
            font-size: .75rem;
        }

        /* detail expand: daftar OP / PO per shipment */
        .sp-po-detail {
            padding: 8px 12px 12px 12px;
            background: #f8f9fb;
            cursor: default;
        }

        .sp-po-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: #fff;
            border: 1px solid #e3e6ec;
            border-radius: 8px;
            overflow: hidden;
        }

        .sp-po-table th {
            padding: 6px 8px;
            background: #f1f3f7;
            color: #555;
            font-size: .75rem;
            font-weight: 600;
            border-bottom: 1px solid #e3e6ec;
        }

        .sp-po-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #eef0f4;
            vertical-align: middle;
            white-space: normal;
        }

        .sp-po-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .sp-po-table tbody tr:hover td {
            background: #fafbfd;
        }

        .sp-po-row-disabled td {
            opacity: .6;
        }

        .sp-po-row-disabled .sp-po-chk {
            cursor: not-allowed;
        }

        /* =========================================================
           LIST SHIPMENT PLAN - TAMPILAN CARD
           1 baris shipment = 1 card; jarak antar card lewat border-spacing
           ========================================================= */
        .sp-grid-wrap .datagrid-wrap,
        .sp-grid-wrap .datagrid-view,
        .sp-grid-wrap .datagrid-body {
            background: transparent !important;
            border: 0 !important;
        }

        /* header kolom: bar tipis membulat */
        .sp-grid-wrap .datagrid-header {
            background: #F8F9FC !important;
            border: 1px solid #EAECF0 !important;
            border-radius: 12px;
            overflow: hidden;
        }

        .sp-grid-wrap .datagrid-header td,
        .sp-grid-wrap .datagrid-header .datagrid-cell {
            border: 0 !important;
            background: transparent !important;
        }

        .sp-grid-wrap .datagrid-header .datagrid-cell span {
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #667085;
        }

        .sp-grid-wrap .datagrid-body .datagrid-btable {
            border-collapse: separate !important;
            border-spacing: 0 10px;
        }

        .sp-grid-wrap .datagrid-body td {
            border: 0 !important;
        }

        /* sel-sel card */
        .sp-grid-wrap .datagrid-body tr.datagrid-row>td {
            background: #fff;
            border-top: 1px solid #EAECF0 !important;
            border-bottom: 1px solid #EAECF0 !important;
            transition: background-color .15s, border-color .15s;
        }

        .sp-grid-wrap .datagrid-body tr.datagrid-row>td:first-child {
            border-left: 1px solid #EAECF0 !important;
            border-radius: 14px 0 0 14px;
        }

        .sp-grid-wrap .datagrid-body tr.datagrid-row>td:last-child {
            border-right: 1px solid #EAECF0 !important;
            border-radius: 0 14px 14px 0;
        }

        .sp-grid-wrap .datagrid-body tr.datagrid-row .datagrid-cell {
            padding-top: 12px;
            padding-bottom: 12px;
        }

        .sp-grid-wrap .datagrid-body tr.datagrid-row:hover>td {
            background: #FAFBFF;
            border-color: #C7D7FE !important;
        }

        /* card yang sedang terbuka: sudut bawah datar, menyambung ke panel detail */
        .sp-grid-wrap .datagrid-body tr.datagrid-row.sp-row-open>td {
            background: #F5F8FF;
            border-color: #A4BCFD !important;
            border-bottom-color: transparent !important;
        }

        .sp-grid-wrap .datagrid-body tr.datagrid-row.sp-row-open>td:first-child {
            border-radius: 14px 0 0 0;
        }

        .sp-grid-wrap .datagrid-body tr.datagrid-row.sp-row-open>td:last-child {
            border-radius: 0 14px 0 0;
        }

        /* card cancelled sedikit diredupkan */
        .sp-grid-wrap .datagrid-body tr.datagrid-row.sp-row-cancelled>td {
            background: #FCFCFD;
        }

        /* panel detail ditarik ke atas menutup jarak border-spacing */
        .sp-grid-wrap .datagrid-row-detail {
            padding: 0 !important;
        }

        .sp-grid-wrap .sp-po-detail {
            position: relative;
            margin-top: -11px;
            padding: 4px 14px 14px 58px;
            background: #F5F8FF;
            border: 1px solid #A4BCFD;
            border-top: 0;
            border-radius: 0 0 14px 14px;
        }

        .sp-grid-wrap .sp-po-detail::before {
            content: '';
            position: absolute;
            left: 22px;
            top: 0;
            bottom: 22px;
            width: 2px;
            border-radius: 2px;
            background: #C7D7FE;
        }

        .sp-grid-wrap .sp-po-table {
            border-color: #E0E7FF;
            border-radius: 12px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
        }

        /* ikon expand: caret (menggantikan ikon plus/minus bawaan easyui) */
        .sp-grid-wrap .datagrid-row-expander {
            display: inline-block !important;
            width: 28px !important;
            height: 28px !important;
            border-radius: 8px;
            background: #F2F4F7 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 16 16' fill='%23475467'%3E%3Cpath d='M6 3.5v9a.5.5 0 0 0 .85.36l4.5-4.5a.5.5 0 0 0 0-.72l-4.5-4.5A.5.5 0 0 0 6 3.5z'/%3E%3C/svg%3E") no-repeat center !important;
            transition: transform .2s ease, background-color .15s;
            vertical-align: middle;
        }

        /* tooltip header via data-tip (mis. ECA) - header easyui dibuat overflow
           visible supaya tooltip tidak terpotong */
        .sp-grid-wrap .datagrid-view,
        .sp-grid-wrap .datagrid-header,
        .sp-grid-wrap .datagrid-header-inner,
        .sp-grid-wrap .datagrid-header td:has(.sp-th-tip) .datagrid-cell {
            overflow: visible !important;
        }

        .sp-grid-wrap .datagrid-header {
            position: relative;
            z-index: 5;
        }

        /* STICKY (desktop): toolbar filter menempel di atas layar, header kolom tepat di bawahnya.
           --sp-toolbar-h diisi JS (ResizeObserver) karena tinggi toolbar bisa berubah.
           Pembungkus easyui dibuat overflow: clip (bukan hidden) supaya position: sticky tetap jalan. */
        @media (min-width: 1200px) {
            .sp-toolbar {
                position: sticky;
                top: 0;
                z-index: 30;
                background: #FFFFFF;
                margin-bottom: 0;
                padding: 10px 0 12px;
            }

            .sp-grid-wrap,
            .sp-grid-wrap > .panel.datagrid,
            .sp-grid-wrap .datagrid .panel-body,
            .sp-grid-wrap .datagrid-view2 {
                overflow: clip !important;
                overflow-clip-margin: 8px;
            }

            .sp-grid-wrap .datagrid-header {
                position: sticky;
                top: var(--sp-toolbar-h, 64px);
                z-index: 25;
                box-shadow: 0 -12px 0 #FFFFFF;
            }
        }

        .sp-th-tip[data-tip] {
            position: relative;
            cursor: help;
            border-bottom: 1px dashed #98A2B3;
        }

        .sp-th-tip[data-tip]::after {
            content: attr(data-tip);
            position: absolute;
            top: calc(100% + 8px);
            left: 50%;
            transform: translate(-50%, -4px);
            padding: 5px 10px;
            border-radius: 6px;
            background: #101828;
            color: #fff;
            font-size: .72rem;
            font-weight: 500;
            letter-spacing: 0;
            text-transform: none;
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(16, 24, 40, .18);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity .15s, transform .15s;
            z-index: 10;
        }

        .sp-th-tip[data-tip]::before {
            content: '';
            position: absolute;
            top: calc(100% + 3px);
            left: 50%;
            transform: translateX(-50%);
            border: 5px solid transparent;
            border-bottom-color: #101828;
            border-top: 0;
            opacity: 0;
            visibility: hidden;
            transition: opacity .15s;
            z-index: 10;
        }

        .sp-th-tip[data-tip]:hover::after {
            opacity: 1;
            visibility: visible;
            transform: translate(-50%, 0);
        }

        .sp-th-tip[data-tip]:hover::before {
            opacity: 1;
            visibility: visible;
        }

        /* header OP / PO rata kiri (header lain tetap rata tengah) */
        .sp-grid-wrap .datagrid-header td[field="ordno"] .datagrid-cell {
            text-align: left !important;
        }

        /* easyui mengunci tinggi sel expander 26px -> dilepas supaya tombol caret muat */
        .sp-grid-wrap td[field="_expander"] .datagrid-cell {
            height: auto !important;
        }

        .sp-grid-wrap tr.datagrid-row:hover .datagrid-row-expander {
            background-color: #E0EAFF !important;
        }

        .sp-grid-wrap .datagrid-row-expander.datagrid-row-collapse {
            transform: rotate(90deg);
            background-color: #D1E0FF !important;
        }

        /*css modal conformasi delete po*/
        .dpo-content {
            border: 0;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(16, 24, 40, .25);
        }

        .dpo-body {
            padding: 28px 28px 8px;
            text-align: center;
        }

        .dpo-icon {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: #FEE4E2;
            color: #D92D20;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin: 0 auto 14px;
        }

        .dpo-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #101828;
            margin: 0 0 10px;
        }

        .dpo-po {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            background: #F2F4F7;
            color: #344054;
            font-size: .85rem;
            margin-bottom: 16px;
        }

        /* peringatan carton di-unload otomatis saat hapus PO */
        .dpo-unload {
            margin: 0 0 14px;
            padding: 10px 12px;
            border: 1px solid #FEDF89;
            border-radius: 10px;
            background: #FFFAEB;
            color: #93370D;
            text-align: left;
            font-size: .8rem;
        }

        .dpo-unload-title {
            display: flex;
            gap: 8px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .dpo-unload ul {
            margin: 0;
            padding-left: 26px;
            max-height: 120px;
            overflow: auto;
        }

        .dpo-unload-note {
            margin-top: 6px;
            color: #B54708;
            font-size: .74rem;
        }

        /* hapus beberapa PO sekaligus: daftar PO per SP */
        .dpo-multi {
            max-height: 160px;
            overflow: auto;
            margin: 0 0 16px;
            padding: 8px 10px;
            border: 1px solid #EAECF0;
            border-radius: 10px;
            background: #F9FAFB;
            text-align: left;
            font-size: .8rem;
        }

        .dpo-multi-sp {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px;
            padding: 3px 0;
        }

        .dpo-multi-sp b {
            color: #2F6FED;
            margin-right: 4px;
        }

        .dpo-multi-sp span {
            padding: 1px 8px;
            border-radius: 6px;
            background: #FFFFFF;
            border: 1px solid #EAECF0;
            color: #344054;
            font-weight: 600;
        }

        .dpo-list {
            list-style: none;
            margin: 0 0 8px;
            padding: 12px 14px;
            text-align: left;
            background: #F9FAFB;
            border: 1px solid #EAECF0;
            border-radius: 10px;
        }

        .dpo-list li {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            font-size: .85rem;
            color: #475467;
            padding: 5px 0;
        }

        .dpo-list li i {
            color: #D92D20;
            margin-top: 2px;
        }

        .dpo-error {
            margin-top: 10px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: .85rem;
            background: #FEF3F2;
            color: #B42318;
            border: 1px solid #FECDCA;
            text-align: left;
        }

        .dpo-footer {
            display: flex;
            gap: 10px;
            padding: 16px 28px 24px;
        }

        .dpo-btn {
            flex: 1;
            height: 42px;
            border-radius: 10px;
            font-weight: 600;
            font-size: .9rem;
            border: 1px solid transparent;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: background .15s, box-shadow .15s;
        }

        .dpo-btn-ghost {
            background: #fff;
            color: #344054;
            border-color: #D0D5DD;
        }

        .dpo-btn-ghost:hover {
            background: #F9FAFB;
        }

        .dpo-btn-danger {
            background: #D92D20;
            color: #fff;
        }

        .dpo-btn-danger:hover {
            background: #B42318;
        }

        .dpo-btn:disabled {
            opacity: .65;
            cursor: not-allowed;
        }

        .dpo-btn:focus-visible {
            outline: 0;
            box-shadow: 0 0 0 4px rgba(217, 45, 32, .2);
        }
    </style>
@endsection

@section('js_custom')
    <script type="text/javascript" src="{!! asset('public/media/jquery-easyui-1.9.15/datagrid-detailview.js') !!}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // cek toast dari sessionStorage (kalau sudah ada dari fitur sebelumnya)
            const msg = sessionStorage.getItem('ldToastMessage');
            if (msg) {
                showToast(msg, sessionStorage.getItem('ldToastType') || 'success');
                sessionStorage.removeItem('ldToastMessage');
                sessionStorage.removeItem('ldToastType');
            }

            // cek query param untuk auto-buka modal
            const params = new URLSearchParams(window.location.search);
            if (params.get('open_modal') === 'container') {
                openEditShipmentModal();
            }
        });

        $(function() {
            $('[data-toggle="tooltip"]').tooltip();
        });

        function myformatter(date) {
            var d = new Date(date || Date.now()),
                month = '' + (d.getMonth() + 1),
                day = '' + d.getDate(),
                year = d.getFullYear();
            if (month.length < 2) month = '0' + month;
            if (day.length < 2) day = '0' + day;
            return [day, month, year].join('/');
        }

        function myparser(s) {
            if (!s) return new Date();
            var ss = (s.split('/'));
            var y = parseInt(ss[0], 10);
            var m = parseInt(ss[1], 10);
            var d = parseInt(ss[2], 10);
            if (!isNaN(y) && !isNaN(m) && !isNaN(d)) {
                return new Date(d, m - 1, y);
            } else {
                return new Date();
            }
        }

        function myformatter2(date) {
            if (!date) {
                date = new Date();
            }

            var d = new Date(date);

            var month = '' + (d.getMonth() + 1);
            var day = '' + d.getDate();
            var year = d.getFullYear();

            var hour = '' + d.getHours();
            var minute = '' + d.getMinutes();

            if (month.length < 2) month = '0' + month;
            if (day.length < 2) day = '0' + day;
            if (hour.length < 2) hour = '0' + hour;
            if (minute.length < 2) minute = '0' + minute;

            return day + '/' + month + '/' + year + ' ' + hour + ':' + minute;
        }

        // "dd/mm/yyyy HH:mm" -> Date, atau null kalau tidak valid. Jam boleh diketik
        // 14:30, 14.30, atau 1430. Tanggal/jam di luar rentang (mis. 31/02, jam 25) tidak
        // digeser diam-diam ke tanggal lain seperti new Date(), tapi dianggap tidak valid.
        function parseDmyHm(s) {
            var m = String(s || '').trim().match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})(?:\s+(\d{1,2})(?:[:.]?(\d{2}))?(?::\d{2})?)?$/);
            if (!m) {
                return null;
            }

            var day = parseInt(m[1], 10);
            var month = parseInt(m[2], 10);
            var year = parseInt(m[3], 10);
            var hour = m[4] !== undefined ? parseInt(m[4], 10) : 0;
            var minute = m[5] !== undefined ? parseInt(m[5], 10) : 0;

            var d = new Date(year, month - 1, day, hour, minute);
            if (hour > 23 || minute > 59 || d.getDate() !== day || d.getMonth() !== month - 1) {
                return null;
            }
            return d;
        }

        function myparser2(s) {
            return parseDmyHm(s) || new Date();
        }

        function myparser3(s) {
            if (!s) {
                const now = new Date();

                // Default jam 17:00
                now.setHours(17, 0, 0, 0);

                return now;
            }

            var parts = s.split(' ');
            var dateParts = parts[0].split('/');

            var day = parseInt(dateParts[0], 10);
            var month = parseInt(dateParts[1], 10);
            var year = parseInt(dateParts[2], 10);

            // Kalau jam tidak ada, default 17:00
            var hour = 17;
            var minute = 0;

            if (parts[1]) {
                var timeParts = parts[1].split(':');

                hour = parseInt(timeParts[0], 10);
                minute = parseInt(timeParts[1], 10) || 0;
            }

            return new Date(
                year,
                month - 1,
                day,
                hour,
                minute
            );
        }

        //Toaster
        // helper toast, taruh di dalam IIFE yang sama
        const toastEl = document.getElementById('ldToast');
        const bsToast = new bootstrap.Toast(toastEl, {
            delay: 3500
        });

        (function() {

            let selectedPlanIds = new Set();

            function isRowCancelled(row) {
                const guserpk = {{ (int) Session::get('guserpk', 0) }};
                // Manager EXIM boleh mengubah semua shipment (ShipplanAccess::canEdit): SP grup lain tidak dikunci
                const isManager = @json(\App\Services\ShipplanAccess::isManager());
                if (!row) {
                    return false;
                }
                return row.stscancel == 1 || (!isManager && row.guserpk != guserpk);
            }

            // ============================================================
            // CHECKBOX PER PO (ada di detail expand)
            // key = poexportpk, value = data PO. Dipakai menu2 / set_inv / set_peb
            // lewat getCheckedShipPos() sebagai pengganti datagrid('getChecked').
            // ============================================================
            const checkedPos = new Map();

            window.getCheckedShipPos = function() {
                return Array.from(checkedPos.values());
            };

            window.clearShipPoChecks = function() {
                checkedPos.clear();
                $('#dgShipmentPlan').datagrid('getPanel')
                    .find('.sp-po-chk, .sp-po-chk-all').prop('checked', false);
            };

            // tombol hapus PO & download packing list per PO
            function formatPoActions(row) {
                let html = '';

                if (row.po_count > 1 && row.stscancel < 1) {
                    html += `<a href="javascript:void(0)" class="sp-po-action text-danger"`
                        + ` data-bs-toggle="tooltip" title="Delete PO number"`
                        + ` onclick="event.stopPropagation(); delete_po(${row.poexportpk}, '${(row.POno || '').replace(/'/g, "\\'")}', ${Number(row.ctn_load || 0)}, ${Number(row.ctn_stuffed || 0)})">`
                        + `<i class="bi bi-trash"></i></a>`;
                }

                // 1 ikon PDF per PO -> modal "Pilih Warna untuk Print" (modal/modalPackingListPdf):
                // PDF Actual / Custom QTY, packing list per unit dipilih di modal (bukan 1 ikon per MIF)
                const attr = v => String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
                const idship = row.idship || ('SP' + String(row.exportpk || '').padStart(4, '0'));
                html += `<a href="javascript:void(0)" class="sp-po-action text-primary"`
                    + ` data-bs-toggle="tooltip" title="Download Packing List"`
                    + ` data-po="${attr(row.POno)}" data-op="${attr(row.OP)}" data-poref="${attr(row.poref)}"`
                    + ` data-exportpk="${attr(row.exportpk)}" data-idship="${attr(idship)}"`
                    + ` onclick="event.stopPropagation(); var t = bootstrap.Tooltip.getInstance(this); if (t) t.hide(); openPackingListModal(this)">`
                    + `<i class="bi bi-file-earmark-pdf"></i></a>`;

                return `<div class="sp-po-actions">${html}</div>`;
            }

            // isi detail expand: daftar OP/PO milik 1 shipment + checkbox
            function renderPoDetail(parentIndex, parentRow) {
                const pos = Array.isArray(parentRow.pos) ? parentRow.pos : [];
                const selectable = pos.filter(p => !isRowCancelled(p));
                const allChecked = selectable.length > 0 &&
                    selectable.every(p => checkedPos.has(String(p.poexportpk)));

                // urutan tampil: PO yang masih punya carton belum di-load paling atas (data-i tetap indeks asli)
                const order = pos.map((p, i) => i).sort((a, b) =>
                    (Number(pos[b].ctn_plan || 0) - Number(pos[b].ctn_load || 0)) - (Number(pos[a].ctn_plan || 0) - Number(pos[a].ctn_load || 0)));
                const fmtN = n => Number(n || 0).toLocaleString('en-US');
                const loadUrl = @json(route('shipplan.detail_ship', '__EXP__')).replace('__EXP__', parentRow.exportpk);
                const body = order.map(i => {
                    const p = pos[i];
                    const disabled = isRowCancelled(p);
                    const left = Math.max(0, Number(p.ctn_plan || 0) - Number(p.ctn_load || 0));
                    const checked = checkedPos.has(String(p.poexportpk));
                    return `
                        <tr class="${disabled ? 'sp-po-row-disabled' : ''}">
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input sp-po-chk"
                                    data-parent="${parentIndex}" data-i="${i}"
                                    ${checked ? 'checked' : ''} ${disabled ? 'disabled' : ''}>
                            </td>
                            <td>${formatPoActions(p)}</td>
                            <td>${formatOrderInfo2(p.ordno, p)}</td>
                            <td class="text-center">${formatQty(p.qty, p)}</td>
                            <td class="text-center">${Number(p.pcs_load || 0) ? `<span class="sp-pcs-load">${formatQty(p.pcs_load, p)}</span>` : '<span class="sp-date-empty">0</span>'}</td>
                            <td class="text-center">${p.po_gac ? `<span class="sp-cell-date">${formatDate(p.po_gac)}</span>` : `<span class="sp-cell-date sp-date-empty">-</span>`}</td>
                            <td class="text-center"><span class="sp-cell-mono">${p.invs ? escapeHtml(p.invs) : '-'}</span></td>
                            <td class="text-center"><span class="sp-cell-mono">${p.pebno ? escapeHtml(p.pebno) : '-'}</span></td>
                            <td class="text-center">${escapeHtml(p.mif || '-')}</td>
                            <td class="text-center sp-cell-mono">${fmtN(p.ctn_plan)}</td>
                            <td class="text-center sp-cell-mono">${fmtN(p.ctn_load)}</td>
                            <td class="text-center sp-cell-mono">${fmtN(p.ctn_stuffed)}</td>
                            <td class="text-center">${left > 0
                                ? `<span class="sp-ctn-left">${fmtN(left)}</span> <a class="sp-ctn-loadbtn" href="${loadUrl}" onclick="event.stopPropagation()" title="Buka detail shipment untuk load carton">Load</a>`
                                : '<span class="sp-date-empty">–</span>'}</td>
                        </tr>
                    `;
                }).join('');

                return `
                    <div class="sp-po-detail">
                        <table class="sp-po-table">
                            <thead>
                                <tr>
                                    <th style="width:40px" class="text-center">
                                        <input type="checkbox" class="form-check-input sp-po-chk-all"
                                            data-parent="${parentIndex}" title="Pilih semua PO di shipment ini"
                                            ${allChecked ? 'checked' : ''} ${selectable.length ? '' : 'disabled'}>
                                    </th>
                                    <th style="width:90px"></th>
                                    <th>OP / Style</th>
                                    <th style="width:120px" class="text-center">Qty Order (PCS)</th>
                                    <th style="width:120px" class="text-center" title="Total qty pcs PO ini yang di-load ke truk / container">Qty Load (PCS)</th>
                                    <th style="width:130px" class="text-center">Buyer Ex-Factory</th>
                                    <th style="width:150px" class="text-center">INV No</th>
                                    <th style="width:150px" class="text-center">PEB No</th>
                                    <th style="width:110px" class="text-center">Factory</th>
                                    <th style="width:80px" class="text-center" title="Carton packing list finishing">Plan</th>
                                    <th style="width:80px" class="text-center" title="Sudah dimasukkan EXIM ke truk / container">Di-load</th>
                                    <th style="width:80px" class="text-center" title="Sudah di-scan masuk container">Stuffing</th>
                                    <th style="width:140px" class="text-center">Belum di-load</th>
                                </tr>
                            </thead>
                            <tbody>${body || '<tr><td colspan="13" class="text-center text-muted">Tidak ada PO</td></tr>'}</tbody>
                        </table>
                    </div>
                `;
            }

            function setPoChecked(po, checked) {
                const id = String(po.poexportpk);
                if (checked) checkedPos.set(id, po);
                else checkedPos.delete(id);
            }

            // checkbox per PO
            $(document).on('change', '.sp-grid-wrap .sp-po-chk', function(e) {
                e.stopPropagation();
                const parentIndex = Number(this.dataset.parent);
                const parentRow = $('#dgShipmentPlan').datagrid('getRows')[parentIndex];
                const po = parentRow && parentRow.pos ? parentRow.pos[Number(this.dataset.i)] : null;
                if (!po || isRowCancelled(po)) return;

                setPoChecked(po, this.checked);

                const detail = $(this).closest('.sp-po-detail');
                const boxes = detail.find('.sp-po-chk:not(:disabled)');
                detail.find('.sp-po-chk-all').prop('checked', boxes.length > 0 && boxes.length === boxes.filter(':checked').length);

                menu2();
            });

            // checkbox "pilih semua PO" di header detail
            $(document).on('change', '.sp-grid-wrap .sp-po-chk-all', function(e) {
                e.stopPropagation();
                const parentIndex = Number(this.dataset.parent);
                const parentRow = $('#dgShipmentPlan').datagrid('getRows')[parentIndex];
                if (!parentRow) return;

                const checked = this.checked;
                (parentRow.pos || []).forEach(po => {
                    if (!isRowCancelled(po)) setPoChecked(po, checked);
                });
                $(this).closest('.sp-po-detail').find('.sp-po-chk:not(:disabled)').prop('checked', checked);

                menu2();
            });

            // klik baris shipment -> buka / tutup daftar OP & PO.
            // Tidak lewat onClickRow karena handler expander bawaan detailview
            // juga terpasang di elemen yang sama (bisa ter-toggle 2x).
            $(document).on('click', '.sp-grid-wrap .datagrid-body tr.datagrid-row', function(e) {
                if ($(e.target).closest('.datagrid-row-expander, a, button, input').length) return;

                const dg = $('#dgShipmentPlan');
                const index = Number($(this).attr('datagrid-row-index'));
                const expander = dg.datagrid('getExpander', index);
                dg.datagrid(expander.hasClass('datagrid-row-expand') ? 'expandRow' : 'collapseRow', index);
                dg.datagrid('fixRowHeight');
            });

            function formatShipmentInfo(value, row) {
                const ops = Array.isArray(row.ops) && row.ops.length ? row.ops : [row.OP || '-'];
                const ponos = Array.isArray(row.ponos) ? row.ponos : [];

                return `
                    <div class="cell-stack">
                        <div class="cs-main">${escapeHtml(ops.join(', '))}</div>
                        <div class="cs-sub">${escapeHtml(row.buyer || '-')}</div>
                        <div class="cs-sub">PO : ${escapeHtml(ponos.join(', ') || '-')}</div>
                        <div class="cs-sub"><span class="sp-po-count-chip"><i class="bi bi-list-ul"></i> ${row.po_count || 0} PO</span></div>
                    </div>
                `;
            }

            // kolom CARTON: plan finishing -> di-load EXIM -> stuffing (StuffingProgress::planForExports)
            // bar bertingkat: hijau = stuffing, biru = di-load belum stuffing, abu = plan belum di-load
            function formatStuffing(v, row) {
                const plan = Number(row.ctn_plan || 0);
                const load = Number(row.ctn_total || 0);
                const stuffed = Number(row.ctn_loaded || 0);
                const remaining = Number(row.ctn_remaining || 0);
                const outside = Number(row.ctn_outside || 0);
                const pcs = Number(row.pcs_load || 0);
                const fmt = n => n.toLocaleString('en-US');

                if (plan === 0 && load === 0) {
                    return `<span class="sp-cell-date sp-date-empty">Belum ada carton</span>`;
                }
                const base = Math.max(plan, load, 1);
                const pctStuff = stuffed / base * 100;
                const pctLoad = Math.max(0, load - stuffed) / base * 100;
                const stuffPct = load ? Math.floor(stuffed / load * 100) : 0;
                const level = remaining === 0 && load > 0 ? (stuffed >= load ? 'done' : 'loaded') : 'pending';
                const chips = (remaining > 0 ? `<span class="sp-ctn-chip is-warn"><i class="bi bi-exclamation-triangle"></i> ${fmt(remaining)} belum di-load</span>` : '')
                    + (outside > 0 ? `<span class="sp-ctn-chip is-bad" title="Di-load dari PO yang tidak ada di shipment ini"><i class="bi bi-x-octagon"></i> ${fmt(outside)} di luar plan</span>` : '');

                return `
                    <div class="sp-ctn sp-ctn-${level}" title="Plan ${fmt(plan)} · di-load ${fmt(load)} · stuffing ${fmt(stuffed)} · ${fmt(pcs)} pcs di-load">
                        <div class="sp-ctn-head"><b>${fmt(load)}</b> / ${fmt(plan)} <span>di-load</span></div>
                        <div class="sp-ctn-track"><i class="is-stuff" style="width:${pctStuff}%"></i><i class="is-load" style="width:${pctLoad}%"></i></div>
                        <div class="sp-ctn-foot">${chips}<span class="sp-ctn-stuff">stuffing ${fmt(stuffed)}${load ? ` (${stuffPct}%)` : ''}</span></div>
                    </div>
                `;
            }

            let spLoadSeq = 0;   // nomor request daftar shipment plan (lihat loader di initGrid)

            // lebar panel rincian PO = lebar area tabel shipment (bukan lebar isi); tabel PO yang lebih lebar digeser ke samping
            function fitPoDetail(dg, hosts) {
                const body = dg.datagrid('getPanel').find('.datagrid-view2 .datagrid-body');
                const w = Math.floor(body.prop('clientWidth') || body.width() || 0);
                if (w > 0) $(hosts).css({ width: w + 'px', maxWidth: w + 'px' });
            }
            let fitTimer;
            window.addEventListener('resize', () => {
                clearTimeout(fitTimer);
                fitTimer = setTimeout(() => {
                    const dg = $('#dgShipmentPlan');
                    if (!dg.length || !$.data(dg[0], 'datagrid')) return;
                    const hosts = dg.datagrid('getPanel').find('.sp-po-detail-host');
                    hosts.css({ width: '', maxWidth: '' });   // biar tabel shipment menyesuaikan lebar baru dulu
                    fitPoDetail(dg, hosts);
                }, 150);
            });

            function initGrid() {
                $('#dgShipmentPlan').datagrid({
                    url: "{{ route('shipplan.getListExportGrouped') }}",
                    // pemuatan pertama ikut kartu ringkasan yang dipilih (spCardParams) dan filter
                    // tersimpan (kembali dari view detail, lihat restoreSpFilters)
                    queryParams: Object.assign({}, window.spRestoredParams || {}, spCardParams()),
                    pageNumber: readSpState().page || 1,
                    // hanya respons request TERAKHIR yang ditampilkan: respons lama yang datang belakangan
                    // (mis. tanpa filter, datanya besar) tidak boleh menimpa hasil filter terbaru
                    onLoadError: function() {
                        if (window.setSpStatsLoading) setSpStatsLoading(false);
                    },
                    loader: function(param, success, error) {
                        const opts = $(this).datagrid('options');
                        if (!opts.url) return false;
                        const seq = ++spLoadSeq;
                        $.ajax({
                            type: opts.method,
                            url: opts.url,
                            data: param,
                            dataType: 'json',
                            success: function(data) {
                                if (seq === spLoadSeq) success(data);
                            },
                            error: function() {
                                if (seq === spLoadSeq) error.apply(this, arguments);
                            }
                        });
                    },
                    view: detailview,
                    width: '100%',
                    height: 'auto',
                    fitColumns: true, // WAJIB true untuk kasus ini
                    rownumbers: false,
                    singleSelect: true,
                    showHeader: true,
                    striped: false,
                    border: false,
                    pagination: true,
                    pageSize: 100,
                    pageList: [100, 200, 300, 400, 500],
                    method: 'get',
                    detailFormatter: function(index) {
                        return `<div class="sp-po-detail-host" data-index="${index}"></div>`;
                    },
                    onExpandRow: function(index, row) {
                        const dg = $(this);
                        const host = dg.datagrid('getRowDetail', index).find('.sp-po-detail-host');
                        host.html(renderPoDetail(index, row));
                        fitPoDetail(dg, host);
                        host.find('[data-bs-toggle="tooltip"]').each(function() {
                            bootstrap.Tooltip.getOrCreateInstance(this);
                        });
                        dg.datagrid('options').finder.getTr(this, index).addClass('sp-row-open');
                        dg.datagrid('fixDetailRowHeight', index);
                    },
                    onCollapseRow: function(index) {
                        $(this).datagrid('options').finder.getTr(this, index).removeClass('sp-row-open');
                    },
                    columns: [
                        [{
                                // kolom expander ditaruh di view utama (bukan frozen) supaya
                                // 1 baris = 1 tabel = 1 card; ikon caret diatur lewat CSS
                                field: '_expander',
                                title: '',
                                expander: true,
                                width: 46,
                                fixed: true,
                            },
                            {
                                field: 'ordno',
                                title: 'OP / PO',
                                width: 250,
                                formatter: formatShipmentInfo,
                            },
                            // {
                            //     field: 'exportpk',
                            //     title: '',
                            //     width: 50,
                            //     formatter: function(v, row) {
                            //         if (row.stscancel < 1) {
                            //              return `<a href="javascript:void(0)" class="text-success"
                            //                 data-bs-toggle="tooltip"
                            //                 title="Add PO number"
                            //                 onclick="add_po(${row.exportpk}, '${(row.buyer || '').replace(/'/g, "\\'")}')">
                            //                 <i class="bi bi-plus-square"></i></a>`;
                            //         }
                            //     }
                            // },
                            {
                                field: 'idship',
                                title: 'ID Shipplan<br>/PIC',
                                align: 'center',
                                // cukup untuk badge "1 truk · N SP · Induk" dalam satu baris
                                width: 175,
                                formatter: function(v, row) {
                                    const idShip = v ? escapeHtml(v) : '-';
                                    const pic = row.login ? escapeHtml(row.login) : '-';
                                    const guserpk = {{ (int) Session::get('guserpk', 0) }};
                                    // SP yang digabung satu truk LCL / satu container (menu Gabung SP, cont.gate_trip): tanda + SP lain
                                    const t = row.truck;
                                    const tLcl = t && t.kind === 'lcl';
                                    const truckTip = t ? (tLcl ? `Satu truk LCL (${t.count} SP)` : `Satu container (${t.count} SP)`) +
                                        (t.leader ? ` · induk ${t.leader}` : '') +
                                        `\nBersama: ${t.others.join(', ')}` : '';
                                    const truckBadge = t ?
                                        `<span class="sp-truck-tag ${t.is_leader ? 'is-leader' : ''}" title="${escapeHtml(truckTip)}">
                                            <i class="bi ${tLcl ? 'bi-truck' : 'bi-box-seam'}"></i><span>1 ${tLcl ? 'truk' : 'cont'} · ${t.count} SP</span>${t.is_leader ? '<b>Induk</b>' : ''}
                                        </span>` : '';

                                    return `
                                        <div class="sp-idship-stack justify-content-center align-items-center">
                                            <span class="sp-cell-mono sp-idship-main">${idShip}</span>
                                            ${truckBadge}
                                            ${
                                                guserpk === 7 || guserpk === 34
                                                    ? `<span class="sp-idship-pic">
                                                                                        <i class="bi bi-person-fill"></i> ${pic}
                                                                                </span>`
                                                    : ''
                                            }
                                        </div>
                                    `;
                                },
                            },
                            {
                                // export.contdate
                                field: 'contdate',
                                title: '<span class="sp-th-tip" data-tip="Estimated Container Arrival">ECA</span>',
                                width: 120,
                                formatter: v => v ? `<span class="sp-cell-date">${formatDate(v)}</span>` :
                                    `<span class="sp-cell-date sp-date-empty">-</span>`,
                            },
                            {
                                // export.exdate
                                field: 'exdate',
                                title: 'Ex-Factory<br>Deadline',
                                width: 120,
                                formatter: v => formatDateTimeCell(v),
                            },
                            {
                                // export.closetime
                                field: 'closetime',
                                title: 'Closing<br>Due',
                                width: 120,
                                formatter: v => formatDateTimeCell(v),
                            },
                            // {
                            //     field: 'buyer',
                            //     title: 'Buyer',
                            //     width: 170,
                            //     formatter: function(v) {
                            //         const initials = (v || '-').substring(0, 2).toUpperCase();
                            //         return `<div class="sp-cell-buyer"><span class="sp-buyer-avatar">${initials}</span><span>${escapeHtml(v || '-')}</span></div>`;
                            //     },
                            // },
                            // {
                            //     field: 'POno',
                            //     title: 'Nomor PO/<br>Invs No',
                            //     width: 200,
                            //     align: 'center',
                            //     formatter: function(v, row) {
                            //         return `
                        //             <div class="sp-cell-po">
                        //                 <span>${escapeHtml(v || '-')}</span>
                        //                 <small class="sp-cell-invs">
                        //                     ${escapeHtml(row.invs || '-')}
                        //                 </small>
                        //             </div>
                        //         `;
                            //     },
                            // },
                            {
                                field: 'qty',
                                title: 'Qty Order<br>(PCS)',
                                width: 100,
                                align: 'center',
                                formatter: formatQty,
                            },
                            {
                                // qty pcs yang di-load ke container (SUM pack.pcsp, StuffingProgress::planForExports)
                                field: 'pcs_load',
                                title: '<span class="sp-th-tip" data-tip="Total qty pcs yang sudah di-load EXIM ke truk / container">Qty Load<br>(PCS)</span>',
                                width: 100,
                                align: 'center',
                                formatter: (v, row) => Number(v || 0) ? `<span class="sp-pcs-load">${formatQty(v, row)}</span>` : '<span class="sp-date-empty">0</span>',
                            },
                            // {
                            //     field: 'pebno',
                            //     title: 'PEB No',
                            //     width: 130,
                            //     formatter: function(v, row) {
                            //         // PEB bisa beda per PO -> tampilkan daftar uniknya
                            //         const list = [...new Set((row.pos || [row]).map(p => p.pebno).filter(Boolean))];
                            //         return `<span class="sp-cell-mono">${list.length ? list.map(escapeHtml).join('<br>') : '-'}</span>`;
                            //     },
                            // },
                            {
                                field: 'type',
                                title: 'Container<br>Type',
                                align: 'center',
                                width: 150,
                                formatter: v => formatContainerTypeCell(v),
                            },
                            {
                                field: 'vassal',
                                title: 'Shipment<br>Method',
                                align: 'center',
                                width: 140,
                                formatter: v => {
                                    if (!v) return '-';

                                    let icon = 'bi-box2-fill';

                                    if (v.toLowerCase() === 'by air') {
                                        icon = 'bi-airplane-engines-fill';
                                    } else if (v.toLowerCase() === 'by courier') {
                                        icon = 'bi-truck';
                                    } else if (v.toLowerCase() === 'by sea') {
                                        icon = 'bi-water';
                                    }

                                    return `<span class="sp-vassal-chip">
                                            <i class="bi ${icon}"></i> ${escapeHtml(v)}
                                            </span>`;
                                },
                            },
                            {
                                field: 'mif',
                                title: 'Factory',
                                width: 100,
                                align: 'center',
                                formatter: function(v) {
                                    return `<div class="sp-cell-buyer"><span>${escapeHtml( v || '-')}</span></div>`;
                                },
                            },
                            {
                                field: 'ctn_loaded',
                                title: '<span class="sp-th-tip" data-tip="Plan = carton packing list finishing · Di-load = sudah dimasukkan EXIM ke truk / container · Stuffing = sudah di-scan masuk container">Carton</span>',
                                width: 190,
                                formatter: formatStuffing,
                            },
                            {
                                field: 'status',
                                title: 'Status',
                                width: 150,
                                align: 'center',
                                formatter: function(v, row, index) {

                                    const plan =
                                        row.condate ||
                                        row.etdvess ||
                                        row.vassalpk;

                                    const confirm = row.exdate;
                                    const complete = row.actexdate;

                                    // Cancel adalah status terminal, dicek paling awal.
                                    // Shipment asal hasil Gabung Shipment: tampil "Gabung -> SP tujuan", bukan Cancelled.
                                    if (row.stscancel == 1 && row.merged_to) {
                                        // dua baris supaya ID tujuan tidak terpotong di kolom status yang sempit
                                        return `<span class="status-badge status-merge" title="Shipment ini digabung ke ${row.merged_to}"><span class="status-merge__head"><i class="bi bi-intersect"></i> Gabung</span><span class="status-merge__to">ke ${row.merged_to}</span></span>`;
                                    }
                                    if (row.stscancel == 1) {
                                        return `<span class="status-badge status-cancel"><i class="bi bi-x-octagon-fill"></i> Cancelled</span>`;
                                    }

                                    if (row.is_segel == 1) {
                                        return `<span class="status-badge status-complete"><i class="bi bi-check-circle-fill"></i> Complete</span>`;
                                    }

                                    // Cont Leave: semua container sudah gate out dari pabrik (dicatat Security),
                                    // tapi shipment belum di-Set Complete
                                    if (row.is_leave == 1) {
                                        const at = row.leave_at ?
                                            `Keluar pabrik ${formatDate(row.leave_at)} ${String(row.leave_at).substring(11, 16)}` :
                                            'Container sudah keluar pabrik';
                                        return `<span class="status-badge status-leave" title="${at}"><i class="bi bi-truck"></i> Cont Leave</span>`;
                                    }

                                    if (confirm) {
                                        return `<span class="status-badge status-confirm"><i class="bi bi-hourglass-split"></i> Confirm</span>`;
                                    }

                                    if (plan) {
                                        return `<span class="status-badge status-plan"><i class="bi bi-pencil-fill"></i> Plan</span>`;
                                    }

                                    return `<span class="status-badge status-empty">-</span>`;
                                },
                            },
                            {
                                field: 'action',
                                title: '',
                                width: 50,
                                align: 'center',
                                formatter: function(val, row) {
                                    return `
                                    <button type="button" class="sp-action-btn pe-4" onclick="event.stopPropagation(); toggleActionMenu(event, ${row.exportpk}, ${row.stsexp}, ${row.lockship}, '${row.endship}', ${row.stscancel}, ${row.stsstart}, '${row.buyer}', ${Number(row.ctn_loaded) || 0}, ${Number(row.ctn_total) || 0}, ${Number(row.ctn_locked) || 0}, ${Number(row.is_segel) || 0}, ${Number(row.is_leave) || 0}, '${row.merged_to || ''}')">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                `;
                                },
                            },
                        ]
                    ],
                    rowStyler: function(index, row) {
                        // WAJIB bentuk objek: rowStyler yang mengembalikan string
                        // diperlakukan EasyUI sebagai inline style, bukan class.
                        return isRowCancelled(row) ? {
                            'class': 'sp-row-cancelled'
                        } : '';
                    },
                    onBeforeCheck: function(index, row) {
                        return !isRowCancelled(row);
                    },
                    onBeforeSelect: function(index, row) {
                        return !isRowCancelled(row);
                    },
                    onLoadSuccess: function(data) {
                        // halaman yang sedang dibuka ikut disimpan (kembali dari view detail ke halaman yang sama)
                        saveSpState({ page: $(this).datagrid('options').pageNumber || 1 });

                        // data baru -> pilihan PO lama dilepas (sama seperti
                        // checkbox datagrid yang ter-reset saat load)
                        const hadChecks = checkedPos.size > 0;
                        checkedPos.clear();
                        if (hadChecks) menu2();

                        loadSpStats();   // kartu ringkasan: total keseluruhan sesuai filter (getExportStats)
                        updateBulkButton();
                        fixHeaderAlignment(); // panggil setelah data ter-render
                    },

                    onResize: fixHeaderAlignment
                });
            }

            function formatOrderInfo2(value, row) {
                const imgUrl = row.order_image || localNoImg;
                const imgHtml = `
                <img src="${imgUrl}" width="60" height="60"
                    style="object-fit:cover;border-radius:6px;flex-shrink:0;"
                    onerror="this.onerror=null;this.src='${localNoImg}';">
            `;

                return `
                <div class="d-flex align-items-start gap-2">
                    ${imgHtml}
                    <div class="cell-stack">
                        <div class="cs-main">${row.OP ?? '-'}</div>
                        <div class="cs-sub">${escapeHtml(row.po_buyer || '-')}</div>
                        <div class="cs-sub">PO/Style : ${row.POno ? row.POno : row.style}</div>
                        <div class="cs-sub">POref : ${row.poref ?? '-'}</div>
                    </div>
                </div>
            `;
            }

            function formatPO(value, row, index) {
                if (!value) return '';

                return value
                    .toString()
                    .split(',')
                    .map(item => item.trim())
                    .join('<br>');
            }

            //formatter container
            function containerTypeIcon(sizeLabel) {
                const isForty = /40/.test(String(sizeLabel));
                const w = isForty ? 26 : 15; // 40FT digambar ~2x lebar 20FT
                const ridgeCount = Math.max(1, Math.floor(w / 5));
                const ridges = Array.from({
                    length: ridgeCount
                }, (_, i) => {
                    const x = ((i + 1) * w) / (ridgeCount + 1);
                    return `<line x1="${x.toFixed(1)}" y1="1.5" x2="${x.toFixed(1)}" y2="11.5" stroke="currentColor" stroke-width="0.6" stroke-opacity="0.45"/>`;
                }).join('');

                return `
                    <svg width="${w}" height="13" viewBox="0 0 ${w} 13" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink:0;display:block;">
                        <rect x="0.5" y="0.5" width="${w - 1}" height="12" rx="1.5"
                            fill="currentColor" fill-opacity="0.12"
                            stroke="currentColor" stroke-width="1"/>
                        ${ridges}
                    </svg>
                `;
            }

            function formatContainerTypeCell(v) {
                if (v === null || v === undefined || v === '') return '-';

                // Normalisasi: v bisa array, atau string digabung koma/titik-koma
                const rawList = Array.isArray(v) ?
                    v :
                    String(v).split(/[,;]+/).map(s => s.trim()).filter(Boolean);

                if (!rawList.length) return '-';

                // Hitung jumlah tiap tipe container, urutan kemunculan pertama dipertahankan
                const counts = new Map();
                rawList.forEach(type => {
                    counts.set(type, (counts.get(type) || 0) + 1);
                });

                const chips = Array.from(counts.entries()).map(([type, count]) => {
                    const label = escapeHtml(type);
                    const countBadge = count > 1 ?
                        `<span style="opacity:.6;font-weight:600;margin-left:2px;">x${count}</span>` :
                        '';

                    return `
                        <span style="display:inline-flex;align-items:center;gap:4px;padding:1px 6px;border-radius:5px;background:rgba(0,0,0,.045);margin:1px 3px 1px 0;font-size:.78rem;line-height:1.6;"
                            title="${label}${count > 1 ? ` (${count} unit)` : ''}">
                            ${containerTypeIcon(type)}
                            <span>${label}</span>${countBadge}
                        </span>
                    `;
                }).join('');

                return `<span class="sp-cell-mono" style="display:inline-flex;flex-wrap:wrap;align-items:center;">${chips}</span>`;
            }

            // paksa header & body pakai lebar kolom yang identik, kompensasi lebar scrollbar
            function fixHeaderAlignment() {
                setTimeout(function() {
                    const panel = $('#dgShipmentPlan').datagrid('getPanel');
                    const bodyEl = panel.find('.datagrid-body')[0];
                    if (!bodyEl) return;

                    const scrollbarWidth = bodyEl.offsetWidth - bodyEl.clientWidth;
                    panel.find('.datagrid-header-row').css('margin-right', scrollbarWidth + 'px');
                }, 0);
            }

            window.toggleSpRow = function(exportpk) {
                const id = String(exportpk);
                if (selectedPlanIds.has(id)) selectedPlanIds.delete(id);
                else selectedPlanIds.add(id);
                updateBulkButton();
            };

            function updateBulkButton() {
                const btn = document.getElementById('btnBulkAction');
                const countEl = document.getElementById('bulkCount');
                countEl.textContent = selectedPlanIds.size;
                btn.classList.toggle('d-none', selectedPlanIds.size === 0);
            }

            // PDF packing list per PO dari aplikasi finishing-packing
            // (lewat proxy EXIM, tidak perlu login di finishing-packing)
            window.packingListPdfUrl = function(row, mif) {
                return '{{ route('export.packing-list-pdf') }}?' + $.param({
                    po: row.POno || '',
                    op: row.OP || '',
                    poref: row.poref || '',
                    mif: mif,
                });
            };

            window.reloadSpGrid = function() {
                const filters = spFilterParams();
                // filter & halaman disimpan per tab supaya tetap ada setelah buka view detail lalu kembali
                saveSpState({ filters: filters, page: 1 });
                if (window.setSpStatsLoading) setSpStatsLoading(true);   // angka kartu dimuat ulang setelah grid selesai (onLoadSuccess)
                $('#dgShipmentPlan').datagrid('load', Object.assign({}, filters, spCardParams()));
            };

            window.spFilterParams = function() {
                return {
                    q: document.getElementById('spSearch').value || '',
                    buyer: $('#spFilterBuyer').combobox('getValue') || '',
                    vassal: $('#spFilterVassal').combobox('getValue') || '',
                    sortlistByDate: document.getElementById('sortlistByDate').value || '',
                    status: $('#spFilterStatus').combobox('getValue') || '',
                    searchByRangeDay: $('#filterday').combobox('getValue') || '',
                    searchByRangeEca: $('#filterdayEca').combobox('getValue') || '',
                };
            };

            // ---------- simpan / pulihkan filter daftar shipment plan (sessionStorage, per tab browser) ----------
            const SP_STATE_KEY = 'spListState';

            function readSpState() {
                try {
                    return JSON.parse(sessionStorage.getItem(SP_STATE_KEY) || 'null') || {};
                } catch (e) {
                    return {};
                }
            }

            function saveSpState(patch) {
                try {
                    sessionStorage.setItem(SP_STATE_KEY, JSON.stringify(Object.assign(readSpState(), patch)));
                } catch (e) {}
            }

            // isi ulang kotak filter dari state tersimpan; onChange combobox tidak memicu muat ulang (spRestoring)
            // Mengembalikan filter untuk pemuatan pertama grid. State tersimpan dipakai langsung (tidak menunggu
            // combobox EasyUI siap dibaca); combobox yang belum siap diisi ulang lagi oleh syncSpGridWithFilters.
            function restoreSpFilters() {
                const f = readSpState().filters;
                // tanpa state tersimpan: pakai nilai yang tampil (bisa dipulihkan browser saat tombol Back)
                if (!f) return currentSpParams();
                window.spRestoring = true;
                try {
                    const search = document.getElementById('spSearch');
                    if (search) search.value = f.q || '';
                    [
                        ['#spFilterBuyer', f.buyer],
                        ['#spFilterVassal', f.vassal],
                        ['#spFilterStatus', f.status],
                        ['#filterday', f.searchByRangeDay],
                        ['#filterdayEca', f.searchByRangeEca],
                    ].forEach(([sel, val]) => {
                        try {
                            if (val && $(sel).combobox('getValue') != val) $(sel).combobox('setValue', val);
                        } catch (e) {} // combobox belum dibuat EasyUI: diisi ulang setelah halaman selesai dimuat
                    });
                    try {
                        if (f.sortlistByDate && document.getElementById('sortlistByDate').value != f.sortlistByDate) {
                            sortlistByDate(f.sortlistByDate);
                        }
                    } catch (e) {}
                } finally {
                    window.spRestoring = false;
                }
                return Object.assign({
                    q: '', buyer: '', vassal: '', sortlistByDate: '', status: '', searchByRangeDay: '', searchByRangeEca: ''
                }, f);
            }

            // filter yang sedang tampil di layar (combobox belum siap -> {})
            function currentSpParams() {
                try {
                    return spFilterParams();
                } catch (e) {
                    return {};
                }
            }

            // browser bisa mengisi ulang form setelah script berjalan (tombol Back): kalau filter yang tampil
            // berbeda dengan filter pemuatan pertama, grid dimuat ulang supaya data sesuai filter di layar
            function syncSpGridWithFilters() {
                restoreSpFilters();   // combobox yang tadi belum siap diisi nilai tersimpan
                const now = currentSpParams();
                if (!Object.keys(now).length) return;   // combobox masih belum siap: pakai filter pemuatan pertama
                if (JSON.stringify(now) !== JSON.stringify(window.spRestoredParams || {})) {
                    window.spRestoredParams = now;
                    reloadSpGrid();
                } else {
                    saveSpState({ filters: now });
                }
            }

            // kartu ringkasan sebagai filter (menggantikan checkbox Tampilkan cancel / Tampilkan gabung / Belum di-load):
            // '' = SP aktif (cancel & gabung disembunyikan), 'cancel', 'gabung', 'area' (truk / container di area MIF), 'keluar' (sudah keluar pabrik), 'truk' (satu truk / container), 'belum', 'kosong' (0 carton). Disimpan per browser (spCard).
            let spCard = '';
            try { spCard = localStorage.getItem('spCard') || ''; } catch (e) {}
            if (!['', 'cancel', 'gabung', 'area', 'keluar', 'truk', 'belum', 'kosong'].includes(spCard)) spCard = '';
            window.spCardParams = function() {
                return { card: spCard, show_cancel: '0', show_merge: '0', belum_load: spCard === 'belum' ? '1' : '0' };
            };
            function paintCards() {
                document.querySelectorAll('[data-sp-card]').forEach(function(el) {
                    const on = el.dataset.spCard === spCard;
                    el.classList.toggle('is-active', on);
                    el.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
            }
            document.querySelectorAll('[data-sp-card]').forEach(function(el) {
                el.addEventListener('click', function() {
                    // klik kartu yang sedang aktif = kembali ke Total (SP aktif)
                    spCard = el.dataset.spCard && el.dataset.spCard !== spCard ? el.dataset.spCard : '';
                    try { localStorage.setItem('spCard', spCard); } catch (e) {}
                    // kartu Cancel / Gabung mengalahkan filter Status: kosongkan supaya tidak membingungkan
                    if (spCard && $('#spFilterStatus').combobox('getValue')) {
                        window.spRestoring = true;
                        $('#spFilterStatus').combobox('clear');
                        window.spRestoring = false;
                    }
                    paintCards();
                    reloadSpGrid();
                });
            });
            paintCards();

            // angka kartu = semua shipment sesuai filter toolbar (bukan hanya halaman yang tampil)
            let statsSeq = 0, statsTimer = null;
            // shimmer per kartu selama angkanya dimuat; spinner "Memuat data…" selama masih ada kartu yang dimuat
            const STAT_FAST = { statTotalPlan: 'total', statTotalQty: 'qty', statCancel: 'cancel', statGabung: 'gabung',
                statTruk: 'truk', statArea: 'area', statKeluar: 'keluar' };
            const STAT_CTN = { statBelum: 'belum', statKosong: 'kosong' };   // hitung carton andon (lebih lama), request terpisah
            const statCard = id => document.getElementById(id)?.closest('.sp-stat-card');
            function markStats(map, on) {
                Object.keys(map).forEach(id => statCard(id)?.classList.toggle('is-loading', !!on));
                const box = document.getElementById('spStats');
                if (!box) return;
                const busy = !!box.querySelector('.sp-stat-card.is-loading');
                box.classList.toggle('is-loading', busy);
                box.setAttribute('aria-busy', busy ? 'true' : 'false');
            }
            function fillStats(map, d) {
                Object.entries(map).forEach(([id, k]) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = numberFormat(d[k] || 0);
                });
            }
            window.setSpStatsLoading = function(on) {
                markStats(STAT_FAST, on);
                markStats(STAT_CTN, on);
            };
            setSpStatsLoading(true);   // buka halaman: shimmer sampai angka pertama datang
            window.loadSpStats = function() {
                setSpStatsLoading(true);
                clearTimeout(statsTimer);
                statsTimer = setTimeout(function() {
                    const seq = ++statsSeq;
                    const url = "{{ route('shipplan.getExportStats') }}";
                    const params = spFilterParams();
                    // kartu cepat (jumlah SP, qty, posisi truk) tampil duluan, kartu carton menyusul
                    $.get(url, params).done(function(d) {
                        if (seq === statsSeq) fillStats(STAT_FAST, d);
                    }).always(function() {
                        if (seq === statsSeq) markStats(STAT_FAST, false);
                    });
                    $.get(url, Object.assign({}, params, { part: 'carton' })).done(function(d) {
                        if (seq === statsSeq) fillStats(STAT_CTN, d);
                    }).always(function() {
                        if (seq === statsSeq) markStats(STAT_CTN, false);
                    });
                }, 150);
            };

            let searchTimer = null;
            window.onSpSearch = function() {
                if (window.spRestoring) return;   // sedang memulihkan filter tersimpan (restoreSpFilters)
                clearTimeout(searchTimer);
                searchTimer = setTimeout(reloadSpGrid, 350);
            };

            /*export LIST SHipment*/
            window.exportSpExcel = function() {
                const params = {
                    q: document.getElementById('spSearch').value || '',
                    buyer: document.getElementById('spFilterBuyer').value || '',
                    vassal: document.getElementById('spFilterVassal').value || '',
                    sortlistByDate: document.getElementById('sortlistByDate').value || '',
                    status: document.getElementById('spFilterStatus').value || '',
                    searchByRangeDay: $('#filterday').combobox('getValue') || '',
                    searchByRangeEca: $('#filterdayEca').combobox('getValue') || '',
                };
                Object.assign(params, spCardParams());

                window.location.href = '{{ route('export.excel') }}?' + $.param(params);
            };

            window.onBulkAction = function() {
                if (!selectedPlanIds.size) return;
                console.log('Export terpilih:', [...selectedPlanIds]);
                // TODO: arahkan ke aksi bulk sesuai kebutuhan (export excel, print, dsb.)
            };

            function escapeHtml(str) {
                return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            }

            function numberFormat(n) {
                return new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            }

            // filter terakhir (tab browser ini) dipulihkan dulu, lalu grid dimuat sekali dengan filter yang tampil
            window.spRestoredParams = restoreSpFilters();
            initGrid();
            if (document.readyState === 'complete') {
                setTimeout(syncSpGridWithFilters, 300);
            } else {
                window.addEventListener('load', () => setTimeout(syncSpGridWithFilters, 300), { once: true });
            }

            //Untuk menu drodown tabel
            let activeActionRow = null;
            let activeActionBuyer = null;
            let activeActionBtn = null;

            window.toggleActionMenu = function(event, exportpk, stsexp, lockship, endship, stscancel, stsstart, buyer,
                ctnLoaded = 0, ctnTotal = 0, ctnLocked = 0, isSegel = 0, isLeave = 0, mergedTo = '') {
                const btn = event.currentTarget;
                const menu = document.getElementById('spActionMenu');

                // Set Complete Shipment: muncul kalau stuffing 100% (semua carton sudah masuk container) dan belum selesai.
                // Sudah selesai = semua carton terkunci (status 7) DAN semua container tersegel (status list Complete):
                // menu disembunyikan. Kalau baru salah satu, menu tetap bisa dijalankan ulang.
                const stuffingDone = ctnTotal > 0 && ctnLoaded >= ctnTotal;
                const alreadyComplete = stuffingDone && ctnLocked >= ctnTotal && isSegel == 1;
                $('#menu_set_complete').toggleClass('d-none', stscancel == 1 || !stuffingDone || alreadyComplete);
                // Uncomplete Shipment (barang dikembalikan): untuk shipment yang sudah (sebagian) complete;
                // tidak untuk yang sudah Lock Shipment (sudah diposting ke LPB)
                const isComplete = isSegel == 1 || ctnLocked > 0;
                $('#menu_uncomplete').toggleClass('d-none', stscancel == 1 || !isComplete || lockship == 1);

                // Shipment yang sudah di-cancel bersifat read-only: hanya boleh
                // dilihat / di-export, tidak bisa publish, lock, atau di-cancel lagi.
                const isCancelled = stscancel == 1;
                // shipment yang sudah Complete tidak bisa di-cancel (Uncomplete dulu kalau barang dikembalikan);
                // garis pemisah hanya untuk item Cancel Shipment (sama seperti sebelumnya, tidak tampil untuk yang cancel).
                // Begitu juga yang containernya sudah keluar pabrik (Cont Leave).
                const hideCancel = isCancelled || isSegel == 1 || isLeave == 1;
                $('#spActionMenu .sp-action-divider').toggleClass('d-none', hideCancel);
                $('#remove').toggleClass('d-none', hideCancel);
                // Add PO: tetap muncul saat Cont Leave; disembunyikan untuk shipment cancel / Complete (tersegel)
                $('#menu_add_pono').toggleClass('d-none', isCancelled || isSegel == 1);
                // gabung shipment: tujuan harus aktif, belum Lock Shipment / Complete / keluar pabrik
                $('#menu_merge').toggleClass('d-none', isCancelled || isSegel == 1 || isLeave == 1 || lockship == 1);
                // gabung SP (satu truk LCL / satu container): shipment aktif. Truk sudah keluar pabrik tetap bisa dibuka untuk
                // Lepas SP batal muat / salah gabung (truckRelease); menambah SP ke truk yang sudah keluar ditolak (closed)
                $('#menu_truck').toggleClass('d-none', isCancelled);
                $('#cancelled').toggleClass('d-none', !isCancelled);
                // shipment hasil gabung: "Digabung ke SPxxxx" (bukan "Cancelled")
                $('#cancelled').html(mergedTo
                    ? `<i class="bi bi-intersect"></i> Digabung ke ${mergedTo}`
                    : '<i class="bi bi-x-octagon-fill"></i> Cancelled');

                if (isCancelled) {
                    $('#menu_publish').addClass('d-none');
                    $('#menu_unpublish').addClass('d-none');
                    $('#locked').addClass('d-none');
                    $('#unlocked').addClass('d-none');
                    $('#complete_shipment').addClass('d-none');
                } else if (stsexp == 1) {
                    $('#menu_publish').addClass('d-none');
                    $('#menu_unpublish').addClass('d-none');
                    if (lockship == 1) {
                        // Locked
                        $('#locked').removeClass('d-none');
                        $('#unlocked').addClass('d-none');
                        $('#menu_unpublish').addClass('d-none');

                    } else if (lockship == 'null' && endship == 'null') {
                        // Belum ada lock dan belum ada endship
                        $('#locked').addClass('d-none');
                        $('#unlocked').addClass('d-none');

                    } else if (endship != 'null' && String(endship).trim() !== '') {
                        // Sudah ada endship, tapi belum locked
                        $('#locked').addClass('d-none');
                        $('#unlocked').addClass('d-none');
                    } else {
                        // Default
                        $('#locked').addClass('d-none');
                        $('#unlocked').addClass('d-none');
                    }
                } else {
                    if (stsstart == 1) {
                        $('#complete_shipment').addClass('d-none');
                    } else {
                        $('#complete_shipment').addClass('d-none');
                    }

                    // Belum publish
                    $('#menu_publish').addClass('d-none');
                    $('#menu_unpublish').addClass('d-none');
                    $('#locked').addClass('d-none');
                    $('#unlocked').addClass('d-none');
                }

                // kalau klik tombol yang sama saat menu sudah terbuka -> tutup
                if (activeActionBtn === btn && menu.classList.contains('show')) {
                    closeActionMenu();
                    return;
                }

                activeActionRow = exportpk;
                activeActionBuyer = buyer;
                activeActionBtn = btn;

                // tampilkan menu tepat di bawah tombol (rata kanan); ukuran diambil dari menu yang sudah
                // tampil (jumlah item berbeda per status), disembunyikan dulu supaya tidak berkedip
                const rect = btn.getBoundingClientRect();
                menu.style.visibility = 'hidden';
                menu.classList.add('show');
                const menuWidth = menu.offsetWidth;
                const menuHeight = menu.offsetHeight;

                let left = rect.right - menuWidth;
                if (left < 8) left = 8; // jaga jangan sampai keluar layar kiri

                let top = rect.bottom + 6;
                // kalau menu bakal kepotong di bawah viewport, tampilkan di ATAS tombol
                if (top + menuHeight > window.innerHeight - 8) {
                    top = Math.max(8, rect.top - menuHeight - 6);
                }

                menu.style.left = left + 'px';
                menu.style.top = top + 'px';
                menu.style.visibility = '';
                btn.classList.add('active');
            };

            function closeActionMenu() {
                const menu = document.getElementById('spActionMenu');
                menu.classList.remove('show');
                if (activeActionBtn) activeActionBtn.classList.remove('active');
                activeActionBtn = null;
                activeActionRow = null;
                activeActionBuyer = null;
            }

            window.onActionClick = function(action) {

                const exportpk = activeActionRow;
                const buyer = activeActionBuyer;

                closeActionMenu();

                if (!exportpk) return;

                switch (action) {
                    case 'view':
                        window.location.href = `{{ url('exim-export/shipplan/detail_ship') }}/${exportpk}`;
                        break;
                    case 'export_excel':
                        window.open(`{{ url('/export') }}/${exportpk}/print`, '_blank');
                        break;
                    case 'export_clp':
                        window.open(`{{ url('/export') }}/clp/${exportpk}`, '_blank');
                        break;
                    case 'export_si':
                        // pilih PO / OP dulu (modal), riwayat SI yang sudah di-download diberi tanda
                        openSiModal(exportpk);
                        break;
                    case 'add_pono':
                        add_po(exportpk, buyer);
                        break;
                    case 'merge':
                        mergeShipment(exportpk, buyer);
                        break;
                    case 'truck':
                        openTruckModal(exportpk);
                        break;
                    case 'set_complete':
                        setCompleteShipment(exportpk);
                        break;
                    case 'uncomplete':
                        uncompleteShipment(exportpk);
                        break;
                    case 'remove':
                        removeListShipplan(exportpk);
                        break;
                    case 'publish':
                        publish(exportpk);
                        break;
                    case 'unpublish':
                        unpublish(exportpk);
                        break;
                    case 'lock':
                        lockship(exportpk);
                        break;
                    case 'complete_shipment':
                        openEditShipmentModal(exportpk, 'schedule', true);
                        break;
                }
            };

            // tutup menu saat klik di luar panel/tombol manapun
            document.addEventListener('click', function(e) {
                const menu = document.getElementById('spActionMenu');
                if (!menu.contains(e.target) && !e.target.closest('.sp-action-btn')) {
                    closeActionMenu();
                }
            });

            // tutup menu juga saat scroll tabel atau resize window (posisi jadi tidak valid)
            document.querySelector('.datagrid-body')?.addEventListener('scroll', closeActionMenu);
            window.addEventListener('resize', closeActionMenu);

            function confirmRemoveShipmentPlan(exportpk) {
                // TODO: tampilkan modal konfirmasi (pola sama seperti modalConfirmRemove sebelumnya),
                // lalu fetch DELETE ke endpoint remove shipment plan
                console.log('Remove shipment plan:', exportpk);
            }
        })();

        function openPackingPlanModal() {
            $('#PackingPlanModal').modal('show');

            $('#PackingPlanModal').on('shown.bs.modal', function() {
                $('#dgOrder').datagrid('resize');
                $('#dgOrder').datagrid('clearSelections');
                $('#dgOrder').datagrid('clearChecked');
            });
        }


        const isSuperUser = @json(session('guserpk') === 34 || session('guserpk') === 7);
        const localNoImg = "{{ asset('public/css/images/no-img.png') }}";

        // ============================================================
        // FILTER STATE (index)
        // ============================================================
        function getSavedListState() {
            let raw = sessionStorage.getItem('packingListState');
            if (!raw) return null;
            sessionStorage.removeItem('packingListState');
            try {
                return JSON.parse(raw);
            } catch (e) {
                return null;
            }
        }

        function savePackingNavState() {
            let pager = $('#dgOrder').datagrid('getPager');
            let pageNumber = pager.pagination('options').pageNumber;

            let state = {
                search: $('#dgOrder_filterbar [data-dg-filter="search"]').val(),
                buyer: $('#dgOrder_filterbar [data-dg-filter="buyer"]').combobox('getValue'),
                year: $('#dgOrder_filterbar [data-dg-filter="year"]').combobox('getValue'),
                exFactoryFrom: $('#dgOrder_filterbar [data-dg-filter="ex_factory_from"]').val(),
                exFactoryTo: $('#dgOrder_filterbar [data-dg-filter="ex_factory_to"]').val(),
                planStatus: $('#dgOrder_filterbar [data-dg-filter="packing_plan_status"]').combobox('getValue'), // BARU
                page: pageNumber,
            };

            sessionStorage.setItem('packingListState', JSON.stringify(state));
        }


        // GANTI bagian restore filter di $(function() {...}) -- tambah baris baru:

        $(function() {
            let saved = getSavedListState();

            if (saved) {
                $('#dgOrder_filterbar [data-dg-filter="search"]').val(saved.search || '');
                $('#dgOrder_filterbar [data-dg-filter="buyer"]').combobox('setValue', saved.buyer || '');
                $('#dgOrder_filterbar [data-dg-filter="year"]').combobox('setValue', saved.year ?? new Date()
                    .getFullYear());
                $('#dgOrder_filterbar [data-dg-filter="ex_factory_from"]').val(saved.exFactoryFrom || '');
                $('#dgOrder_filterbar [data-dg-filter="ex_factory_to"]').val(saved.exFactoryTo || '');
                // BARU
                if (saved.planStatus) {
                    $('#dgOrder_filterbar [data-dg-filter="packing_plan_status"]').combobox('setValue', saved
                        .planStatus);
                }
            }

            $('#dgOrder').datagrid({
                onLoadSuccess: onLoadTable
            });

            if (saved?.modalOp) {
                restoredDgOrderPage = saved.page || 1;
                openPackingDetailModal(null, saved.modalPo, saved.modalOp, saved.modalPoref, saved.modalMif);
            } else if (window.EasyuiDG) {
                window.EasyuiDG.reload('dgOrder', saved?.page || 1);
            }
        });
        window.addEventListener('pageshow', function(event) {
            if (!event.persisted) return;

            if (window.EasyuiDG) {
                window.EasyuiDG.reload('dgOrder');
            }
            if ($('#packingDetailModal').hasClass('show')) {
                reloadPackingDetailModal();
            }
        });

        function formatCtnSummary(value, row) {
            const total = Number(row.ctn_plan_count || 0);
            const sealed = Number(row.ctn_sealed_count || 0);
            const full = Number(row.ctn_full_count || 0);
            const partial = Number(row.ctn_partial_count || 0);
            const notStarted = Math.max(0, total - sealed - full - partial);

            if (total === 0) {
                return `<div class="ctn-summary-cell"><span class="text-muted" style="font-size:12px;">Belum ada carton</span></div>`;
            }

            const pct = (n) => (n / total) * 100;

            // Urutan segmen SENGAJA sealed dulu -- carton yang sudah paling
            // "matang" statusnya tampil di ujung kiri bar (representasi progres).
            const segments = [{
                    label: 'Sealed',
                    value: sealed,
                    color: '#1e293b'
                },
                {
                    label: 'Full',
                    value: full,
                    color: '#22c55e'
                },
                {
                    label: 'Partial',
                    value: partial,
                    color: '#3b82f6'
                },
                {
                    label: 'Plan',
                    value: notStarted,
                    color: '#cbd5e1'
                },
            ];

            const barHtml = segments
                .filter(s => s.value > 0)
                .map(s =>
                    `<span class="ctn-seg" style="width:${pct(s.value)}%;background:${s.color};" title="${s.label}: ${s.value}"></span>`
                )
                .join('');

            const legendHtml = segments
                .filter(s => s.value > 0)
                .map(s =>
                    `<span class="ctn-legend-item"><span class="ctn-dot" style="background:${s.color};"></span>${s.value} ${s.label}</span>`
                )
                .join('');

            return `
                <div class="ctn-summary-cell">
                    <div class="ctn-summary-total">${total} <span class="ctn-summary-label">Carton</span></div>
                    <div class="ctn-summary-bar">${barHtml}</div>
                    <div class="ctn-summary-legend">${legendHtml}</div>
                </div>
            `;
        }

        function formatPackingPlanStatus(value) {
            const map = {
                pending: {
                    label: 'Pending',
                    bg: '#f1f5f9',
                    color: '#64748b'
                },
                partial: {
                    label: 'Partial',
                    bg: '#e0f2fe',
                    color: '#0369a1'
                },
                complete: {
                    label: 'Complete',
                    bg: '#dcfce7',
                    color: '#15803d'
                },
            };
            const s = map[value] || map.pending;

            return `
                <span style="display:inline-flex;align-items:center;padding:3px 10px;border-radius:999px;
                    font-size:11px;font-weight:700;background:${s.bg};color:${s.color};">
                    ${s.label}
                </span>
            `;
        }

        // ============================================================
        // FORMATTER UMUM
        // ============================================================
        function formatDate(value) {
            if (!value) return '<span class="dg-empty-cell">-</span>';
            let datePart = String(value).split(' ')[0];
            let parts = datePart.split('-');
            if (parts.length !== 3) return value;
            let [year, month, day] = parts;
            return `${day}/${month}/${year}`;
        }

        // tanggal + jam (kolom datetime), mis. "28/10/2026" dan "17:00" di bawahnya
        function formatDateTimeCell(value) {
            if (!value) return `<span class="sp-cell-date sp-date-empty">-</span>`;
            const time = (String(value).split(' ')[1] || '').substring(0, 5);
            return `<span class="sp-cell-date">${formatDate(value)}</span>` +
                (time && time !== '00:00' ? `<div class="sp-cell-time">${time}</div>` : '');
        }

        // function formatDate(dateStr) {
        //     const d = new Date(dateStr);
        //     if (isNaN(d)) return dateStr;
        //     return d.toLocaleDateString('id-ID', {
        //         day: '2-digit',
        //         month: 'short',
        //         year: 'numeric'
        //     });
        // }

        function formatNumber(value) {
            return Number(value || 0).toLocaleString('id-ID');
        }

        function formatBalanceCell(value) {
            let v = Number(value || 0);
            let cls = v < 0 ? 'color:#dc3545;font-weight:bold' : (v > 0 ? 'color:#198754;font-weight:bold' :
                'color:#94a3b8');
            let text = v > 0 ? ('+' + formatNumber(v)) : formatNumber(v);
            return `<span style="${cls}">${text}</span>`;
        }

        // Ex Factory -- validasi KETAT, kosongkan (bukan "-"/NaN/undefined)
        // kalau GAC tidak valid. SAMA pola dengan TF Finishing/Polibag.
        function formatExFactory(value) {
            if (value === null || value === undefined || value === '') return '';

            const datePart = String(value).split(' ')[0].split('T')[0];
            const parts = datePart.split('-');
            if (parts.length !== 3) return '';

            const year = parseInt(parts[0], 10);
            const monthIdx = parseInt(parts[1], 10) - 1;
            const dayNum = parseInt(parts[2], 10);

            if (
                !Number.isFinite(year) || year <= 0 ||
                !Number.isFinite(monthIdx) || monthIdx < 0 || monthIdx > 11 ||
                !Number.isFinite(dayNum) || dayNum <= 0 || dayNum > 31
            ) {
                return '';
            }

            const bulanSingkat = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            return `${dayNum} ${bulanSingkat[monthIdx]} ${year}`;
        }

        function formatShipID(value, row, index) {
            if (!value) {
                return '-';
            }

            const shipids = String(value)
                .split(',')
                .map(id => id.trim())
                .filter(id => id !== '');

            return shipids.map(shipid => {
                const shipno = 'SP' + String(shipid).padStart(4, '0');

                return `
                <span class="sp-status-chip sp-status-ship shipid-item">
                    <a href="javascript:void(0);"
                    class="shipid-link"
                    onclick="window.location.href='{{ url('/exim-export/shipplan/detail_ship') }}/${shipid}'">
                        ${shipno}
                    </a>
                </span>
            `;
            }).join('<br>');
        }

        // PO No + Place digabung 1 cell; semua customer PO+OP (row.customers, PackingController::aggregateByPoOp)
        function formatPOno(value, row) {
            const esc = v => String(v == null ? '' : v).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const list = Array.isArray(row.customers) && row.customers.length ? row.customers : (row.customer ? [row.customer] : []);
            const subs = list.length
                ? list.map(c => `<div class="cs-sub">${esc(c)}</div>`).join('')
                : '<div class="cs-sub">-</div>';
            return `
                <div class="cell-stack">
                    <div class="cs-main">${esc(value ?? '-')}${list.length > 1 ? ` <small class="text-muted">(${list.length} customer)</small>` : ''}</div>
                    ${subs}
                </div>
            `;
        }

        function formatQty(value, row) {
            if (!value) return '';

            return value
                .toString()
                .split(',')
                .map(item => {
                    item = item.trim();

                    // format angka dengan pemisah ribuan titik
                    if (!isNaN(item) && item !== '') {
                        return Number(item).toLocaleString('id-ID');
                    }

                    return item;
                })
                .join('<br>');
        }

        // Order Information -- foto, OP, Buyer, Season, Style, Qty
        // digabung 1 cell. SAMA pola dengan TF Finishing/Polibag.
        function formatOrderInfo(value, row) {
            const mifBadge = isSuperUser ?
                `<span class="badge bg-secondary-subtle text-secondary-emphasis mif-badge">mif ${row.mif}</span>` :
                '';

            const imgUrl = row.order_image || localNoImg;
            const imgHtml = `
                <img src="${imgUrl}" width="60" height="60"
                    style="object-fit:cover;border-radius:6px;flex-shrink:0;"
                    onerror="this.onerror=null;this.src='${localNoImg}';">
            `;

            return `
                <div class="d-flex align-items-start gap-2">
                    ${imgHtml}
                    <div class="cell-stack">
                        <div class="cs-main">${row.OP ?? '-'}${mifBadge}</div>
                        <div class="cs-sub">${row.buyer ?? '-'} &middot; ${row.season ?? '-'}</div>
                        <div class="cs-sub">${row.style ?? '-'}</div>
                        <div class="cs-meta">Qty: <strong style="color:#334155;">${Number(row.qty || 0).toLocaleString()}</strong></div>
                    </div>
                </div>
            `;
        }

        // ============================================================
        // KOLOM AKSI INDEX
        // ============================================================
        function formatAction(value, row, index) {
            const pdfUrl = "" +
                "?po=" + encodeURIComponent(row.POno ?? '') +
                "&op=" + encodeURIComponent(row.OP) +
                "&poref=" + encodeURIComponent(row.poref ?? '') +
                "&mif=" + row.mif;

            return `
                <div class="d-inline-flex align-items-center gap-1.5">
                    <a href="javascript:void(0)"
                        onclick='openPackingGlobal(event, ${JSON.stringify(row.POno)}, ${JSON.stringify(row.OP)}, ${JSON.stringify(row.poref)}, ${row.mif})'
                        class="action-btn"
                        title="Input Packing Global">
                        <i class="fas fa-edit"></i>
                    </a>

                    <a href="${pdfUrl}" target="_blank" class="action-btn action-btn-pdf" title="Print PDF">
                        <img src="{{ asset('/public/css/images/pdf.jpg') }}" width="18" height="18" style="display: block; object-fit: contain;">
                    </a>
                </div>
            `;
        }

        function openPackingGlobal(e, po, op, poref, mif) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            savePackingNavState();
            let url = "" +
                "?po=" + encodeURIComponent(po ?? '') +
                "&op=" + encodeURIComponent(op) +
                "&poref=" + encodeURIComponent(poref ?? '') +
                "&mif=" + mif;
            window.location.href = url;
        }

        // ============================================================
        // onLoadSuccess INDEX — summary + empty state
        // ============================================================
        function onLoadTable(data) {
            const rows = data.rows || [];
            rows.forEach((row, index) => {
                row.no = index + 1;
            });
            let panel = $('#dgOrder').datagrid('getPanel');
            let body = panel.find('.datagrid-view2 .datagrid-body');
            panel.find('.easyui-empty-state').remove();
            if (!rows.length) {
                body.append(`
                    <div class="easyui-empty-state">
                        <div style="text-align:center">
                            <img src="{{ asset('public/css/images/no-data.png') }}" width="180">
                            <div style="margin-top:8px;font-weight:600;">No Data Found</div>
                            <div style="font-size:12px;color:#9ca3af;">Try changing filter</div>
                        </div>
                    </div>
                `);
            }
        }

        function joinUnique(arr) {
            return [...new Set(arr.filter(Boolean))].join(',');
        }

        let pendingShipmentData = null; // simpan sementara data hasil dari datagrid, dipakai saat submit modal

        function set_shipplan() {
            var dg = $('#dgOrder');

            if (!dg.length || !$.data(dg[0], 'datagrid')) {
                appAlert('DataGrid belum siap. Muat ulang halaman lalu coba lagi.', { type: 'error' });
                return;
            }

            var rows = dg.datagrid('getChecked');

            if (!rows || rows.length === 0) {
                appAlert('Silakan pilih data terlebih dahulu.', { type: 'warning', title: 'Belum ada data dipilih' });
                return;
            }

            const selected = rows.map(row => ({
                POno: row.POno,
                OP: row.OP,
                poref: row.poref,
                qty: row.qty,
                mif: row.mif,
                GAC: row.GAC,
            }));

            console.log(selected);

            // var ordpks = joinUnique(rows.map(r => r.ordpk));
            // var buyers = joinUnique(rows.map(r => r.buyer));
            // var POnos = joinUnique(rows.map(r => r.POno));
            // var OPs = joinUnique(rows.map(r => r.OP));
            // var popks2 = joinUnique(rows.map(r => r.popks2));
            var ordpks = rows.map(r => r.ordpk).join(',');
            var buyers = joinUnique(rows.map(r => r.buyer));
            var POnos = rows.map(r => r.POno).join(',');
            var mif = rows.map(r => r.mif).join(',');
            var OPs = rows.map(r => r.OP).join(',');
            var popks2 = rows.map(r => r.popks2).join(',');

            var qtyList = rows.map(r => Number(r.qty) || 0);
            var qtyListStr = qtyList.join(','); // "28420,2400,95"

            var totqty = rows.reduce((sum, r) => sum + (Number(r.qty) || 0), 0);
            var totctn = rows.reduce((sum, r) => sum + (Number(r.packing_ctn) || 0), 0);

            var exdates = rows.map(r => r.GAC).filter(Boolean);
            var exdate = exdates.length ? exdates.sort()[0] : null;

            // simpan dulu, JANGAN langsung AJAX -> tunggu user lengkapi modal
            pendingShipmentData = {
                ordpk: ordpks,
                buyer: buyers,
                POno: POnos,
                OP: OPs,
                factory: mif,
                popks: popks2,
                qty_list: qtyListStr,
                totqty: totqty,
                totctn: totctn,
                GAC: exdate,
                selectedRows: JSON.stringify(selected),
            };

            // // tampilkan ringkasan di header modal
            // document.getElementById('ssOrderCount').textContent = rows.length;
            // document.getElementById('ssTotalCtn').textContent = totctn;

            // // reset input form tiap kali modal dibuka
            // document.getElementById('ssExFactoryDate').value = '';
            // document.getElementById('ssEtd').value = '';
            // document.getElementById('ssVassal').value = '';

            // new bootstrap.Modal(document.getElementById('modalShipmentDetail')).show();

            // pastikan TIDAK ADA modal lain yang masih terbuka sebelum buka modal ini
            document.querySelectorAll('.modal.show').forEach(function(openModal) {
                const instance = bootstrap.Modal.getInstance(openModal);
                if (instance) instance.hide();
            });
            // beri jeda sedikit supaya modal lama selesai animasi tertutup dulu
            setTimeout(function() {
                document.getElementById('ssOrderCount').textContent = rows.length;
                document.getElementById('ssTotalCtn').textContent = totctn;
                document.getElementById('ssExFactoryDate').value = '';
                document.getElementById('ssEtd').value = '';
                document.getElementById('ssVassal').value = '';

                new bootstrap.Modal(document.getElementById('modalShipmentDetail')).show();
            }, 300); // durasi sedikit lebih lama dari animasi hide bawaan bootstrap (~150ms)
        }

        document.getElementById('btnSubmitShipmentDetail').addEventListener('click', function() {
            const exFactoryDate = document.getElementById('ssExFactoryDate').value;
            const etd = document.getElementById('ssEtd').value;
            const vassal = document.getElementById('ssVassal').value;

            if (!exFactoryDate || !etd || !vassal) {
                showToast('Lengkapi semua field terlebih dahulu.', 'error');
                return;
            }

            if (!pendingShipmentData) {
                showToast('Data order tidak ditemukan, silakan pilih ulang.', 'error');
                return;
            }

            const btn = this;
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Menyimpan...';

            $.ajax({
                url: "{{ route('set_shipplan') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    ...pendingShipmentData,
                    contdate: exFactoryDate,
                    etd: etd,
                    vassal: vassal,
                },
                success: function(res) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;

                    if (res.success) {

                        // 1. Close modal
                        const modalElement = document.getElementById('modalShipmentDetail');
                        const modal = bootstrap.Modal.getInstance(modalElement);

                        if (modal) {
                            modal.hide();
                        }
                        $('#ssExFactoryDate').value = '';
                        $('#ssEtd').value = '';
                        $('#ssVassal').value = '';
                        $('#dgShipmentPlan').datagrid('reload');
                        showToast(
                            res.message ?? 'Shipment plan berhasil dibuat.',
                            'success'
                        );

                    } else {
                        showToast(
                            res.message ?? 'Gagal membuat export.',
                            'error'
                        );
                    }
                },
                error: function(xhr) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                    showToast(xhr.responseJSON?.message ?? 'Gagal membuat export.', 'error');
                }
            });
        });
        // end JS packing plan

        //FILTER SORT
        // 11 Newest entry, 12 Oldest entry, 13 Earliest closing due, 14 Earliest ECA, 15 Most container
        function sortlistByDate(value) {
            document.getElementById('sortlistByDate').value = value;

            document.querySelectorAll('.sp-sort-item').forEach(function(item) {
                const active = item.dataset.sort == value;
                item.classList.toggle('active', active);
                if (active) {
                    document.getElementById('spSortLabel').textContent =
                        item.querySelector('.sp-sort-title').textContent;
                }
            });

            onSpSearch();
        }
        //END

        //Hapus list 
        const confirmModalEl = document.getElementById('modalConfirmRemove');
        const confirmModal = new bootstrap.Modal(confirmModalEl);
        const crConfirmBtn = document.getElementById('crConfirmBtn');

        async function removeListShipplan(exportpk) {
            // truk / container sudah datang & diperiksa Security: langsung modal peringatan truk (modalTruckArrived)
            try {
                const res = await fetch("{{ route('shipplan.removeList.check') }}?exportpk=" + encodeURIComponent(exportpk), {
                    headers: { 'Accept': 'application/json' }, cache: 'no-store',
                });
                const result = res.ok ? await res.json() : null;
                if (result && result.arrived) {
                    openTruckArrivedModal(exportpk, result);
                    return;
                }
            } catch (e) {
                // gagal cek: lanjut konfirmasi biasa, server tetap menahan cancel bila truk sudah datang
            }

            // tampilkan modal konfirmasi, isi info carton yang mau dihapus
            confirmModal.show();

            // pasang handler baru tiap kali modal dibuka, hindari numpuk listener lama
            crConfirmBtn.onclick = function() {
                confirmModal.hide();
                doRemoveList(exportpk);
            };
        }

        // extra: pilihan truk yang sudah datang (modalTruckArrived): {truck_action: 'move'|'keep', moves: {contpk lama: contpk tujuan}}
        // hasil: true = SP ter-cancel
        async function doRemoveList(exportpk, extra) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

            crConfirmBtn.disabled = true;
            const originalHtml = crConfirmBtn.innerHTML;
            crConfirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Memproses...';
            const restore = () => {
                crConfirmBtn.disabled = false;
                crConfirmBtn.innerHTML = originalHtml;
            };

            try {
                const res = await fetch("{{ route('shipplan.removeList') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(Object.assign({ exportpk }, extra || {})),
                });
                const text = await res.text();
                let result;
                try {
                    result = JSON.parse(text);
                } catch {
                    throw new Error('Server mengembalikan respons tidak valid (status ' + res.status + ')');
                }
                // truk / container sudah datang & diperiksa Security: EXIM memilih pindahkan datanya atau tidak
                if (res.status === 409 && result.code === 'truck_arrived') {
                    restore();
                    openTruckArrivedModal(exportpk, result);
                    return false;
                }
                if (!res.ok) {
                    const firstErr = result.errors ? Object.values(result.errors)[0] : null;
                    throw new Error((Array.isArray(firstErr) ? firstErr[0] : null) || result.message || 'Gagal cancel shipment.');
                }

                document.getElementById('ldToastMessage').textContent = result.message;
                bsToast.show();
                $('#dgShipmentPlan').datagrid('reload');
                restore();
                return true;
            } catch (err) {
                restore();
                if (typeof showToast === 'function') showToast(err.message, 'error');
                else $.messager.alert('Gagal cancel', err.message, 'error');
                return false;
            }
        }
        //end hapus list

        //publish
        function publish(exportpk) {
            const confirmModalEl = document.getElementById('modalConfirmPublish');
            const confirmModal = new bootstrap.Modal(confirmModalEl);
            const cpIcon = document.getElementById('cpIcon');
            const cpTitle = document.getElementById('cpTitle');
            const cpDesc = document.getElementById('cpDesc');

            confirmModal.show();

            cpIcon.innerHTML = '<i class="bi bi-send-fill"></i>';
            cpIcon.style.background = '#E9F9EE';
            cpIcon.style.color = '#12A150';
            cpTitle.textContent = 'Publish Shipment Plan?';
            cpDesc.textContent = 'Shipment plan ini akan dikirim ke tim gudang dan mulai bisa diproses.';
            cpConfirmBtn.className = 'cr-btn cr-btn-publish-confirm';

            cpConfirmBtn.onclick = function() {
                confirmModal.hide();
                doTogglePublish(exportpk, 1);
            };
        }

        //Un publish
        function unpublish(exportpk) {
            const confirmModalEl = document.getElementById('modalConfirmPublish');
            const confirmModal = new bootstrap.Modal(confirmModalEl);
            const cpIcon = document.getElementById('cpIcon');
            const cpTitle = document.getElementById('cpTitle');
            const cpDesc = document.getElementById('cpDesc');

            confirmModal.show();

            cpIcon.innerHTML = '<i class="bi bi-arrow-counterclockwise"></i>';
            cpIcon.style.background = '#FFF4E5';
            cpIcon.style.color = '#DC7609';
            cpTitle.textContent = 'Unpublish Shipment Plan?';
            cpDesc.textContent = 'Shipment plan ini akan ditarik kembali dan tidak lagi terlihat oleh tim gudang.';
            cpConfirmBtn.className = 'cr-btn cr-btn-unpublish-confirm';

            cpConfirmBtn.onclick = function() {
                confirmModal.hide();
                doTogglePublish(exportpk, 0);
            };
        }


        function doTogglePublish(exportpk, stsexp) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            fetch("{{ route('shipment-plan.toggle-publish') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        exportpk,
                        stsexp
                    }),
                })
                .then(async res => {
                    const text = await res.text();
                    let result;
                    try {
                        result = JSON.parse(text);
                    } catch {
                        showLdToast('Server mengembalikan respons tidak valid (status ' + res.status + ').',
                            'error');
                        return;
                    }
                    if (!res.ok) {
                        showLdToast(result.message || 'Gagal mengubah status publish.', 'error');
                        return;
                    }
                    showLdToast('Data berhasil diupdate.', 'success');
                    $('#dgShipmentPlan').datagrid('reload');
                })
                .catch(err => {
                    showLdToast(err.message || 'Terjadi kesalahan saat menghubungi server.',
                        'error'); // FIX -- showLdToast, bukan showToast
                });
        }

        //publish
        // Set Complete Shipment: semua carton shipment dikunci (pack.status 7) dan PO yang part terakhirnya
        // session complete (part 10) ditandai selesai (po.sts 1). Diproses sistem Packing lewat
        // ShipplanController::completeShipment.
        async function setCompleteShipment(exportpk) {
            const ok = await appConfirm(
                'Semua carton di shipment ini akan dikunci (status shipment) dan PO yang sudah session complete ditandai selesai.\nLanjutkan?', {
                    type: 'question',
                    title: 'Set Complete Shipment?',
                    okText: 'Ya, complete',
                });
            if (!ok) return;

            try {
                const res = await fetch("{{ route('shipment-plan.complete-shipment') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        exportpk
                    }),
                });
                let result = {};
                try {
                    result = await res.json();
                } catch (e) {}
                if (!res.ok) throw new Error(result.message || 'Gagal set complete shipment (status ' + res.status + ').');

                showToast(result.message || 'Shipment complete.', 'success');
                $('#dgShipmentPlan').datagrid('reload');
            } catch (err) {
                appAlert(err.message, {
                    type: 'error',
                    title: 'Shipment belum complete'
                });
            }
        }

        // Uncomplete Shipment: kebalikan Set Complete Shipment, dipakai kalau barang yang sudah dikirim dikembalikan.
        // Carton kembali status 6 (masuk container), PO dibuka lagi (po.sts 0), segel container dikosongkan
        // sehingga status kembali dari Complete. Diproses lewat ShipplanController::uncompleteShipment.
        async function uncompleteShipment(exportpk) {
            const ok = await appConfirm(
                'Gunakan kalau barang yang sudah dikirim dikembalikan.\nKunci carton dibuka, PO dibuka lagi, dan status shipment kembali dari Complete.', {
                    type: 'warning',
                    title: 'Uncomplete Shipment?',
                    okText: 'Ya, uncomplete',
                });
            if (!ok) return;

            try {
                const res = await fetch("{{ route('shipment-plan.uncomplete-shipment') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        exportpk
                    }),
                });
                let result = {};
                try {
                    result = await res.json();
                } catch (e) {}
                if (!res.ok) throw new Error(result.message || 'Gagal uncomplete shipment (status ' + res.status + ').');

                showToast(result.message || 'Shipment uncomplete.', 'success');
                $('#dgShipmentPlan').datagrid('reload');
            } catch (err) {
                appAlert(err.message, {
                    type: 'error',
                    title: 'Shipment belum di-uncomplete'
                });
            }
        }

        function lockship(exportpk) {
            const confirmModalEl = document.getElementById('modalConfirmPublish');
            const confirmModal = new bootstrap.Modal(confirmModalEl);
            const cpIcon = document.getElementById('cpIcon');
            const cpTitle = document.getElementById('cpTitle');
            const cpDesc = document.getElementById('cpDesc');

            confirmModal.show();

            cpIcon.innerHTML = '<i class="bi bi-lock-fill"></i>';
            cpIcon.style.background = '#E9F9EE';
            cpIcon.style.color = '#12A150';
            cpTitle.textContent = 'Lock Shipment Plan?';
            cpDesc.textContent = 'Semua carton pada PO/session ini akan dikunci.';
            cpConfirmBtn.className = 'cr-btn cr-btn-publish-confirm';

            cpConfirmBtn.onclick = function() {
                confirmModal.hide();
                doToggleLock(exportpk);
            };
        }

        function doToggleLock(exportpk) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

            fetch("{{ route('shipment-plan.toggle-lock') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        exportpk,
                    }),
                })
                .then(async res => {
                    const text = await res.text();
                    let result;
                    try {
                        result = JSON.parse(text);
                    } catch {
                        throw new Error('Server mengembalikan respons tidak valid (status ' + res.status +
                            ')');
                    }
                    if (!res.ok) throw new Error(result.message || 'Gagal mengubah status publish.');

                    document.getElementById('ldToastMessage').textContent = "Data berhasil diupdate.";
                    bsToast.show();
                    $('#dgShipmentPlan').datagrid('reload');
                })
                .catch(err => {
                    showToast(err.message, 'error');
                    btn.disabled = false;
                });
        }

        /*MENU*/
        window.onscroll = function() {
            myFunctionb();
            myFunctiona();
            checkScroll();
        };


        //JS untuk modal packing plan
        var header = document.getElementById("myHeader");
        var sticky = header.offsetTop;

        function myFunctiona() {
            console.log("window.pageYOffset:", window.pageYOffset);
            console.log("sticky:", sticky);
            if (window.pageYOffset > sticky) {
                header.classList.add("sticky");
            } else {
                header.classList.remove("sticky");
            }
        }

        function menu() {
            let rows = $('#dgOrder').datagrid('getSelections');

            let row = $('#dgOrder').datagrid('getSelected');
            let tchek = $('#dgOrder').datagrid('getChecked').length;

            if (!row) {
                $('#myHeader').addClass('d-none');
                $('#dgOrder').datagrid('clearSelections');
                $('#setship').hide();
                return;
            }

            $('#myHeader').removeClass('d-none');
            $('#count').removeClass('d-none');

            // ==========================================
            // CEK BUYER
            // ==========================================
            let sameBuyer = rows.length > 0 &&
                rows.every(r => r.buyer === rows[0].buyer);

            if (sameBuyer) {
                $('#setship').show();
            } else {
                $('#setship').hide();
            }

            count_row();
        }

        function count_row() {
            var count = $('#dgOrder').datagrid('getChecked').length;
            if (count) {
                $('#myHeader').removeClass('d-none');
                document.getElementById("count").innerHTML = count + " items selected";
            } else {
                $('#myHeader').addClass('d-none');
                $('#dgOrder').datagrid('clearSelections');
                document.getElementById("count").innerHTML = 0 + " items selected";
            }
        }

        function close_all() {
            $('#myHeader').addClass('d-none');
            $('#dgOrder').datagrid('reload');
            $('#dgOrder').datagrid('clearSelections');
            $('#dgOrder').datagrid('clearChecked');
        }

        /*end*/

        function menu2() {
            const rows = getCheckedShipPos();
            const count = rows.length;

            console.log('Checked rows:', rows);
            console.log('Checked count:', count);

            // Tidak ada yang dicentang
            if (count === 0) {
                $('#myHeader2').addClass('d-none');
                $('#count2').addClass('d-none');
                $('#set_inv').hide();
                $('#set_peb').hide();
                $('#del_po').hide();

                $('#dgShipmentPlan').datagrid('clearSelections');

                count_row();
                return;
            }

            // Ada row yang dicentang
            $('#myHeader2').removeClass('d-none');
            $('#count2').removeClass('d-none');

            // hapus PO boleh lintas SP (tiap SP tetap minimal 1 PO, dicek di delete_checked_po & server)
            $('#del_po').toggle(rows.every(row => Number(row.stscancel || 0) < 1));

            // Cek apakah semua exportpk sama
            const firstExportpk = rows[0].exportpk;

            const bedaExportpk = rows.some(row =>
                row.exportpk !== firstExportpk
            );

            if (bedaExportpk) {
                $('#set_inv').hide();
                $('#set_peb').hide();
            } else {
                $('#set_inv').show();
                $('#set_peb').show();
            }

            count_row2();
        }

        function count_row2() {
            var count = getCheckedShipPos().length;
            if (count) {
                $('#myHeader2').removeClass('d-none');
                document.getElementById("count2").innerHTML = count + " items selected";
            } else {
                $('#myHeader2').addClass('d-none');
                $('#dgShipmentPlan').datagrid('clearSelections');
                document.getElementById("count2").innerHTML = 0 + " items selected";
            }

            // header baru muncul di sini; kalau halaman sudah ter-scroll, langsung
            // evaluasi sticky-nya tanpa menunggu event scroll berikutnya
            myFunctionb();
        }

        function close_menu() {
            $('#myHeader2').addClass('d-none');
            $('#dgShipmentPlan').datagrid('clearSelections');
            clearShipPoChecks();
        }

        // tinggi toolbar sticky -> offset header kolom datagrid yang ikut sticky di bawahnya
        (function() {
            const bar = document.querySelector('.sp-toolbar');
            if (!bar) return;
            const setH = () => document.documentElement.style.setProperty('--sp-toolbar-h', bar.offsetHeight + 'px');
            setH();
            if (window.ResizeObserver) new ResizeObserver(setH).observe(bar);
            else window.addEventListener('resize', setH);
        })();

        //JS untuk modal packing plan
        var header2 = document.getElementById("myHeader2");
        var sticky2 = header2.offsetTop;

        // offsetTop hanya valid saat header terlihat DAN belum sticky.
        // saat load pertama #myHeader2 masih d-none (offsetTop = 0), dan saat sudah
        // position:fixed nilainya juga tidak mewakili posisi aslinya di halaman.
        function getStickyOffset2() {
            if (!header2.classList.contains('d-none') && !header2.classList.contains('sticky')) {
                sticky2 = header2.offsetTop;
            }
            return sticky2;
        }

        function myFunctionb() {
            if (window.pageYOffset > getStickyOffset2()) {
                header2.classList.add("sticky");
            } else {
                header2.classList.remove("sticky");
            }
        }

        function checkScroll() {
            var scrollYPosition = window.pageYOffset;

            var scroll = {};
            scroll.scrollYPosition = scrollYPosition;
            localStorage.setItem('scroll', JSON.stringify(scroll));
            // localStorage.setItem('scroll', JSON.stringify(scroll));
        }

        //SET_INVOICE LAMA
        let pendingDataPO = null;

        function set_inv() {
            var dg = $('#dgShipmentPlan');

            if (!dg.length || !$.data(dg[0], 'datagrid')) {
                appAlert('DataGrid belum siap. Muat ulang halaman lalu coba lagi.', { type: 'error' });
                return;
            }

            var rows = getCheckedShipPos();

            if (!rows || rows.length === 0) {
                appAlert('Silakan pilih data terlebih dahulu.', { type: 'warning', title: 'Belum ada data dipilih' });
                return;
            }

            var poexportpk = rows.map(r => r.poexportpk).join(',');

            pendingDataPO = {
                poexportpk: poexportpk,
            };

            document.querySelectorAll('.modal.show').forEach(function(openModal) {
                const instance = bootstrap.Modal.getInstance(openModal);
                if (instance) instance.hide();
            });
            // beri jeda sedikit supaya modal lama selesai animasi tertutup dulu
            setTimeout(function() {
                document.getElementById('ssListCount').textContent = rows.length;

                new bootstrap.Modal(document.getElementById('modalInvoice')).show();
            }, 300);
        }

        document.getElementById('btnSubmitInvoice').addEventListener('click', function() {
            const invs = document.getElementById('ssInvs').value;

            if (!invs) {
                showToast('Silahkan isi nomor invoice terlebih dahulu.', 'error');
                return;
            }

            if (!pendingDataPO) {
                showToast('Data order tidak ditemukan, silakan pilih ulang.', 'error');
                return;
            }

            const btn = this;
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Menyimpan...';

            $.ajax({
                url: "{{ route('set_invs') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    ...pendingDataPO,
                    invs: invs,
                },
                success: function(res) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;

                    if (res.success) {

                        // 1. Close modal
                        const modalElement = document.getElementById('modalInvoice');
                        const modal = bootstrap.Modal.getInstance(modalElement);

                        if (modal) {
                            modal.hide();
                        }
                        $('#ssInvs').value = '';
                        $('#dgShipmentPlan').datagrid('reload');
                        showToast(
                            res.message ?? 'Nomor Invoice berhasil dibuat.',
                            'success'
                        );
                        close_menu();

                    } else {
                        showToast(
                            res.message ?? 'Gagal membuat nomor invoice.',
                            'error'
                        );
                    }
                },
                error: function(xhr) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                    showToast(xhr.responseJSON?.message ?? 'Gagal membuat nomor invoice.', 'error');
                }
            });
        });

        function set_peb() {
            var dg = $('#dgShipmentPlan');

            if (!dg.length || !$.data(dg[0], 'datagrid')) {
                appAlert('DataGrid belum siap. Muat ulang halaman lalu coba lagi.', { type: 'error' });
                return;
            }

            var rows = getCheckedShipPos();

            if (!rows || rows.length === 0) {
                appAlert('Silakan pilih data terlebih dahulu.', { type: 'warning', title: 'Belum ada data dipilih' });
                return;
            }

            var poexportpk = rows.map(r => r.poexportpk).join(',');

            pendingDataPO = {
                poexportpk: poexportpk,
            };

            document.querySelectorAll('.modal.show').forEach(function(openModal) {
                const instance = bootstrap.Modal.getInstance(openModal);
                if (instance) instance.hide();
            });
            // beri jeda sedikit supaya modal lama selesai animasi tertutup dulu
            setTimeout(function() {
                document.getElementById('ssListCount').textContent = rows.length;

                new bootstrap.Modal(document.getElementById('modalPEB')).show();
            }, 300);
        }

        document.getElementById('btnSubmitPEB').addEventListener('click', function() {
            const pebno = document.getElementById('ssPEB').value;

            if (!pebno) {
                showToast('Silahkan isi nomor invoice terlebih dahulu.', 'error');
                return;
            }

            if (!pendingDataPO) {
                showToast('Data order tidak ditemukan, silakan pilih ulang.', 'error');
                return;
            }

            const btn = this;
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Menyimpan...';

            $.ajax({
                url: "{{ route('set_peb') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    ...pendingDataPO,
                    pebno: pebno,
                },
                success: function(res) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;

                    if (res.success) {

                        // 1. Close modal
                        const modalElement = document.getElementById('modalPEB');
                        const modal = bootstrap.Modal.getInstance(modalElement);

                        if (modal) {
                            modal.hide();
                        }
                        $('#ssPEB').value = '';
                        $('#dgShipmentPlan').datagrid('reload');
                        showToast(
                            res.message ?? 'Nomor PEB berhasil dibuat.',
                            'success'
                        );
                        close_menu();

                    } else {
                        showToast(
                            res.message ?? 'Gagal membuat nomor PEB.',
                            'error'
                        );
                    }
                },
                error: function(xhr) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                    showToast(xhr.responseJSON?.message ?? 'Gagal membuat nomor PEB.', 'error');
                }
            });
        });

        //Open modal edit shipment plan
        (function() {
            /* ================= TAB NAVIGATION ================= */
            const order = ['shipplan', 'capacity', 'info', 'schedule'];
            let current = 0;
            const tabs = document.querySelectorAll('#mcTabs .mc-tab');
            const panes = document.querySelectorAll('.mc-pane');
            const dots = document.querySelectorAll('.mc-step-dots .dot');
            const indicator = document.querySelector('.mc-tab-indicator');
            const prevBtn = document.getElementById('mcPrevBtn');
            const nextBtn = document.getElementById('mcNextBtn');
            const submitBtn = document.getElementById('mcSubmitBtn');

            function goTo(index) {
                current = index;
                const key = order[index];
                tabs.forEach(t => t.classList.toggle('active', t.dataset.tab === key));
                panes.forEach(p => p.classList.toggle('active', p.dataset.pane === key));
                dots.forEach(d => d.classList.toggle('active', d.dataset.dot === key));
                const activeTab = document.querySelector(`.mc-tab[data-tab="${key}"]`);
                if (activeTab && indicator) {
                    indicator.style.width = activeTab.offsetWidth + 'px';
                    indicator.style.transform = `translateX(${activeTab.offsetLeft - 20}px)`;
                }
                prevBtn.disabled = index === 0;
                nextBtn.classList.toggle('d-none', index === order.length - 1);
                submitBtn.classList.toggle('d-none', index !== order.length - 1);

                refreshPaneWidgets(key);
            }

            // jam tiba container (cont.actcontdate) hanya teks informasi dari Security Gate,
            // nilai dititipkan di dataset oleh syncContainerArrivalTab() (format dd/mm/yyyy HH:mm)
            function initArrivalDatetimebox(el) {
                const val = el.dataset.presetValue || '';
                el.textContent = val || 'Belum dicatat security';
                el.classList.toggle('is-empty', !val);
            }

            function refreshPaneWidgets(paneKey) {
                const pane = document.querySelector(`.mc-pane[data-pane="${paneKey}"]`);
                if (!pane || !pane.classList.contains('active')) return;

                pane.querySelectorAll('[data-field="actcontdate"]').forEach(initArrivalDatetimebox);
            }
            window.mcNav = (dir) => {
                const n = current + dir;
                if (n >= 0 && n < order.length) goTo(n);
            };
            tabs.forEach((tab, i) => tab.addEventListener('click', () => goTo(i)));

            /* ================= MULTI CONTAINER: tambah/hapus card ================= */
            const containerList = document.getElementById('containerList');
            const template = document.getElementById('containerCardTemplate');
            const btnAdd = document.getElementById('btnAddContainer');
            const countPill = document.getElementById('containerCountPill');

            function renumber() {
                const items = containerList.querySelectorAll('.container-item');

                items.forEach((item, i) => {
                    item.querySelector('.container-badge-num').textContent = i + 1;

                    item.querySelectorAll('[data-field]').forEach(input => {
                        const field = input.dataset.field;
                        input.name = `containers[${i}][${field}]`;
                    });

                    item.querySelectorAll('input[type="radio"]').forEach(r => {
                        r.name = `containers[${i}][type]`;
                    });

                    let contpkInput = item.querySelector('input[data-field="contpk"]');
                    if (!contpkInput) {
                        contpkInput = document.createElement('input');
                        contpkInput.type = 'hidden';
                        contpkInput.dataset.field = 'contpk';
                        item.appendChild(contpkInput);
                    }
                    contpkInput.name = `containers[${i}][contpk]`;
                    contpkInput.value = item.dataset.contpk || '';

                    item.querySelector('.btn-remove-container').disabled = items.length === 1;
                });

                countPill.textContent = items.length + ' Container';

                // sinkronkan ke tab 3 setiap kali container di tab 1 berubah
                syncContainerArrivalTab();
                syncContainerFotoTab();
            }

            // field teks biasa di kartu arrival; actcontdate ditangani terpisah karena easyui.
            // No. Seal pindah ke sini dari tab Container Leave.
            const ARRIVAL_TEXT_FIELDS = ['contno', 'nopol', 'noseal'];

            function syncContainerArrivalTab() {
                const arrivalList = document.getElementById('containerArrivalList');
                const arrivalTemplate = document.getElementById('containerArrivalCardTemplate');

                const arrivalCountPill = document.getElementById('containerArrivalCountPill');

                const sourceItems = containerList.querySelectorAll('.container-item');

                const existingValues = {};

                arrivalList.querySelectorAll('.container-item').forEach(el => {
                    const i = el.dataset.uid; // key per card, bukan nomor urut
                    const row = {};

                    ARRIVAL_TEXT_FIELDS.forEach(field => {
                        const input = el.querySelector(`[data-field="${field}"]`);
                        if (input) row[field] = input.value;
                    });

                    // datetimebox menyimpan nilai di widget-nya, bukan di input aslinya.
                    // kalau widget belum sempat dibuat (pane belum pernah dibuka), nilainya
                    // masih menunggu di dataset.presetValue
                    const actInput = el.querySelector('[data-field="actcontdate"]');
                    if (actInput) {
                        row.actcontdate = $(actInput).data('datetimebox') ?
                            $(actInput).datetimebox('getValue') :
                            (actInput.value || actInput.dataset.presetValue || '');
                    }

                    existingValues[i] = row;
                });

                // panel kalender easyui di-append ke <body>, bukan ke kartunya.
                // tanpa destroy, mengosongkan innerHTML meninggalkan panel yatim yang menumpuk.
                arrivalList.querySelectorAll('[data-field="actcontdate"]').forEach(input => {
                    if ($(input).data('datetimebox')) {
                        $(input).datetimebox('destroy');
                    }
                });

                arrivalList.innerHTML = '';

                // =====================================================
                // GENERATE
                // =====================================================

                sourceItems.forEach((sourceItem, i) => {
                    // =================================================
                    // ARRIVAL
                    // =================================================

                    const arrivalClone =
                        arrivalTemplate.content.cloneNode(true);

                    const arrivalEl =
                        arrivalClone.querySelector('.container-item');

                    if (!arrivalEl) {
                        return;
                    }
                    // Nomor
                    const numEl =
                        arrivalEl.querySelector('.container-arrival-num');

                    if (numEl) {
                        numEl.textContent = i + 1;
                    }

                    // Vessel
                    const vessnameInput =
                        sourceItem.querySelector(
                            '[data-field="vessname"]'
                        );

                    const vessLabel =
                        arrivalEl.querySelector(
                            '.container-arrival-vessel'
                        );

                    if (vessLabel) {
                        vessLabel.textContent =
                            vessnameInput?.value || '-';
                    }

                    // Field teks: contno, nopol, noseal
                    arrivalEl.dataset.uid = sourceItem.dataset.uid;
                    const saved = existingValues[sourceItem.dataset.uid] || {};

                    ARRIVAL_TEXT_FIELDS.forEach(field => {
                        const input = arrivalEl.querySelector(`[data-field="${field}"]`);
                        if (!input) return;

                        input.name = `containers[${i}][${field}]`;

                        if (saved[field]) {
                            input.value = saved[field];
                        } else if (field === 'contno' && sourceItem.dataset.contno) {
                            input.value = sourceItem.dataset.contno;
                        } else {
                            input.value = sourceItem.dataset[field] || '';
                        }
                    });

                    // Append ARRIVAL — harus sebelum init easyui, karena easyui butuh
                    // elemennya sudah ada di DOM untuk menghitung lebar & menempelkan panelnya
                    arrivalList.appendChild(arrivalEl);

                    // Actual Container Arrival: hanya tampilan jam tiba dari Security Gate (readonly)
                    const actInput = arrivalEl.querySelector('[data-field="actcontdate"]');

                    if (actInput) {
                        // hanya tampilan (tanpa name, tidak ikut ter-submit): jam tiba dicatat Security Gate
                        actInput.dataset.presetValue = saved.actcontdate ||
                            sourceItem.dataset.actcontdate || '';
                        initArrivalDatetimebox(actInput);
                    }

                    // kartu tab foto TIDAK dibangun di sini — syncContainerFotoTab() pemilik
                    // tunggal #containerFotoList. Dulu fungsi ini ikut membangunnya lalu langsung
                    // ditimpa, dan itu menghapus preview foto serta isi No. Seal.
                });

                arrivalCountPill.textContent =
                    sourceItems.length + ' Container';

                // kalau pane "info" kebetulan sedang tampil, widget-nya langsung dibuat.
                // kalau tidak, ini no-op dan goTo() yang akan mengerjakannya nanti.
                refreshPaneWidgets('info');
            }

            // panggil sync juga saat user mengetik vessel name di tab 1, supaya label di tab 3 ikut update real-time
            containerList.addEventListener('input', function(e) {
                if (e.target.dataset.field === 'vessname') {
                    syncContainerArrivalTab();
                }
            });

            /*ini untuk control foto upload*/
            // tiap container punya 5 slot foto: foto1..foto5.
            // foto1 disimpan di kolom `foto`, sisanya di kolom foto2..foto5.
            const FOTO_SLOTS = ['foto1', 'foto2', 'foto3', 'foto4', 'foto5'];

            // key semua Map/Set di bawah = `${indexContainer}:${slot}`, contoh "0:foto3"
            const containerFotoFiles = new Map(); // file baru yang dipilih user
            const containerFotoUrls = new Map(); // foto lama dari server (mode edit)
            const containerFotoRemoved = new Set(); // slot yang sengaja dikosongkan user

            // key = `${uid}:${slot}`; uid = id tetap per card container (lihat addContainerCard),
            // BUKAN nomor urut, supaya tidak bergeser saat ada card yang dihapus
            const fotoKey = (uid, slot) => `${uid}:${slot}`;
            let containerUidSeq = 0;

            // tombol "Tambah Foto" cuma relevan selama masih ada slot yang tersembunyi
            function refreshAddFotoBtn(cardEl) {
                const wrap = cardEl.querySelector('.container-foto-add-wrap');
                if (!wrap) return;

                const hiddenLeft = cardEl.querySelectorAll('.container-foto-slot.d-none').length;
                wrap.classList.toggle('d-none', hiddenLeft === 0);
            }

            function clearFotoSlot(slotEl) {
                slotEl.querySelector('.input-camera').value = '';
                slotEl.querySelector('.file-name-camera').textContent = '';
                slotEl.querySelector('.close-camera').classList.add('d-none');
                slotEl.querySelector('.container-foto-preview').innerHTML = '';
            }

            // tab Container Leave: data keluar dari security (baca saja), dari detail_json -> gate
            const containerGateInfo = new Map(); // uid card -> data gate (jam keluar, dokumentasi, dokumen)

            function renderGateLeave(cardEl, gate) {
                const outInput = cardEl.querySelector('[data-gate="out_at"]');
                const mediaBox = cardEl.querySelector('[data-gate="media"]');
                const docsBox = cardEl.querySelector('[data-gate="docs"]');
                if (!outInput || !mediaBox || !docsBox) return;

                const empty = text => {
                    const span = document.createElement('span');
                    span.className = 'gate-empty';
                    span.textContent = text;
                    return span;
                };
                mediaBox.innerHTML = '';
                docsBox.innerHTML = '';
                outInput.value = (gate && gate.out_at) || '';

                if (!gate) {
                    mediaBox.appendChild(empty('Simpan shipment plan dulu. Data keluar diisi security.'));
                    docsBox.appendChild(empty('Belum ada dokumen.'));
                    return;
                }
                if (gate.rejected) {
                    outInput.placeholder = 'Container ditolak security';
                }

                const photoCount = gate.media.reduce((n, g) => n + g.urls.length, 0);
                if (!photoCount && !gate.video) {
                    mediaBox.appendChild(empty(gate.rejected
                        ? 'Container tidak lulus pemeriksaan, tidak ada pemuatan.'
                        : 'Belum ada dokumentasi. Diambil security saat selesai stuffing, segel, dan container keluar.'));
                } else {
                    gate.media.forEach(group => {
                        const wrap = document.createElement('div');
                        wrap.className = 'gate-media-group';
                        const title = document.createElement('div');
                        title.className = 'gate-media-group__title';
                        title.textContent = `${group.label} (${group.urls.length})`;
                        wrap.appendChild(title);
                        if (!group.urls.length) {
                            wrap.appendChild(empty('Tidak ada foto.'));
                        } else {
                            const thumbs = document.createElement('div');
                            thumbs.className = 'gate-thumbs';
                            group.urls.forEach((url, i) => {
                                const a = document.createElement('a');
                                a.href = url;
                                a.target = '_blank';
                                a.rel = 'noopener';
                                const img = document.createElement('img');
                                img.src = url;
                                img.loading = 'lazy';
                                img.alt = `${group.label} ${i + 1}`;
                                a.appendChild(img);
                                thumbs.appendChild(a);
                            });
                            wrap.appendChild(thumbs);
                        }
                        mediaBox.appendChild(wrap);
                    });
                    if (gate.video) {
                        // video sebagai grup sendiri supaya sejajar dengan grup foto
                        const wrap = document.createElement('div');
                        wrap.className = 'gate-media-group gate-media-group--video';
                        const title = document.createElement('div');
                        title.className = 'gate-media-group__title';
                        title.textContent = 'Video segel';
                        const video = document.createElement('video');
                        video.className = 'gate-video';
                        video.src = gate.video;
                        video.controls = true;
                        video.preload = 'metadata';
                        wrap.append(title, video);
                        mediaBox.appendChild(wrap);
                    }
                }

                if (!gate.docs.length) {
                    docsBox.appendChild(empty('Dokumen tersedia setelah container tiba dan diperiksa security.'));
                }
                gate.docs.forEach(doc => {
                    const a = document.createElement('a');
                    a.className = 'btn btn-outline-primary btn-sm';
                    a.href = doc.url;
                    a.target = '_blank';
                    a.rel = 'noopener';
                    a.innerHTML = '<i class="bi bi-file-earmark-text"></i> ';
                    a.appendChild(document.createTextNode(doc.label));
                    docsBox.appendChild(a);
                });
            }

            function syncContainerFotoTab() {
                const fotoList = document.getElementById('containerFotoList');
                const fotoTemplate = document.getElementById('containerFotoCardTemplate');
                const fotoCountPill = document.getElementById('containerFotoCountPill');
                const arrivalListEl = document.getElementById('containerArrivalList');

                if (!fotoList || !fotoTemplate) return;

                const sourceItems = containerList.querySelectorAll('.container-item');
                // FIX: jangan panggil querySelectorAll kalau arrivalListEl null (tidak ada di halaman index)
                const arrivalItems = arrivalListEl ? arrivalListEl.querySelectorAll('.container-item') : [];

                // simpan No. Seal yang sudah diketik, karena kartu dibangun ulang dari template
                const existingNoseal = {};
                fotoList.querySelectorAll('.container-item').forEach((el, i) => {
                    const input = el.querySelector('[data-field="noseal"]');
                    if (input) existingNoseal[el.dataset.uid] = input.value;
                });

                fotoList.innerHTML = '';

                sourceItems.forEach((sourceItem, i) => {
                    const clone = fotoTemplate.content.cloneNode(true);
                    const el = clone.querySelector('.container-item');

                    el.dataset.index = i;
                    el.dataset.uid = sourceItem.dataset
                        .uid; // penting: uid dipakai untuk mapping ke containerFotoFiles

                    const nosealInput = el.querySelector('[data-field="noseal"]');
                    if (nosealInput) {
                        nosealInput.name = `containers[${i}][noseal]`;
                        nosealInput.value = existingNoseal[sourceItem.dataset.uid] || sourceItem.dataset
                            .noseal || '';
                    }

                    el.querySelector('.container-foto-num').textContent = i + 1;

                    const arrivalItem = arrivalItems[i];
                    const contnoInput = arrivalItem?.querySelector('[data-field="contno"]');
                    el.querySelector('.container-foto-vessel').textContent = contnoInput?.value || '-';
                    renderGateLeave(el, containerGateInfo.get(sourceItem.dataset.uid));

                    const start_ship = sourceItem.querySelector('[data-field="start_ship"]');
                    const btnfoto = el.querySelector('#btn-camera');

                    if (btnfoto) {
                        btnfoto.disabled = !start_ship?.value?.trim();
                    }

                    // isi ulang tiap slot foto sesuai state terakhir.
                    // prioritas 1: file baru yang dipilih user, prioritas 2: foto lama dari server
                    FOTO_SLOTS.forEach((slot, slotIdx) => {
                        const slotEl = el.querySelector(`[data-photo-slot="${slot}"]`);
                        if (!slotEl) return;

                        const key = fotoKey(sourceItem.dataset.uid, slot);
                        const file = containerFotoFiles.get(key);
                        const url = file ? null : containerFotoUrls.get(key);

                        // slot 1 selalu tampil, slot lain baru dibuka kalau memang sudah ada isinya
                        if (slotIdx === 0 || file || url) {
                            slotEl.classList.remove('d-none');
                        }

                        if (file) {
                            slotEl.querySelector('.file-name-camera').textContent = file.name;
                            slotEl.querySelector('.close-camera').classList.remove('d-none');
                            renderFotoPreview(slotEl, file);
                        } else if (url) {
                            slotEl.querySelector('.file-name-camera').textContent = 'Foto tersimpan';
                            slotEl.querySelector('.close-camera').classList.remove('d-none');
                            slotEl.querySelector('.container-foto-preview').innerHTML =
                                `<img src="${url}" style="max-width:120px;max-height:120px;border-radius:8px;border:1px solid #EAECF0;">`;
                        }
                    });

                    refreshAddFotoBtn(el);

                    fotoList.appendChild(el);
                });

                if (fotoCountPill) fotoCountPill.textContent = sourceItems.length + ' Container';
            }

            // preview thumbnail kecil di bawah tombol upload (per slot foto, bukan per card)
            function renderFotoPreview(slotEl, file) {
                const previewWrap = slotEl.querySelector('.container-foto-preview');
                if (!previewWrap) return;

                const reader = new FileReader();
                reader.onload = function(e) {
                    previewWrap.innerHTML =
                        `<img src="${e.target.result}" style="max-width:120px;max-height:120px;border-radius:8px;border:1px solid #EAECF0;">`;
                };
                reader.readAsDataURL(file);
            }

            /* ================= EVENT DELEGATION — 1 listener untuk semua card foto ================= */

            document.addEventListener('click', function(e) {
                const fotoList = document.getElementById('containerFotoList');
                if (!fotoList || !fotoList.contains(e.target)) return;

                const cardEl = e.target.closest('.container-item');
                if (!cardEl) return;

                // tombol "Tambah Foto" -> buka satu slot tersembunyi berikutnya
                if (e.target.closest('.btn-add-foto')) {
                    const nextHidden = cardEl.querySelector('.container-foto-slot.d-none');
                    if (nextHidden) nextHidden.classList.remove('d-none');

                    refreshAddFotoBtn(cardEl);
                    return;
                }

                // sisanya harus di-scope ke slot fotonya, bukan ke card,
                // karena satu card sekarang punya 5 tombol/input yang kelasnya sama
                const slotEl = e.target.closest('.container-foto-slot');
                if (!slotEl) return;

                const uid = cardEl.dataset.uid;
                const slot = slotEl.dataset.photoSlot;

                if (e.target.closest('.btn-camera')) {
                    slotEl.querySelector('.input-camera').click();
                    return;
                }

                if (e.target.closest('.close-camera')) {
                    const key = fotoKey(uid, slot);

                    containerFotoFiles.delete(key);
                    containerFotoUrls.delete(key); // hapus juga referensi foto lama

                    clearFotoSlot(slotEl);

                    // tandai bahwa user SENGAJA mengosongkan slot ini, supaya backend set kolomnya null
                    containerFotoRemoved.add(key);
                }
            });

            // event 'change' pada input file -> event delegation juga, karena input di-clone dinamis
            document.addEventListener('change', function(e) {
                if (!e.target.classList.contains('input-camera')) return;

                const cardEl = e.target.closest('.container-item');
                const slotEl = e.target.closest('.container-foto-slot');
                if (!cardEl || !slotEl) return;

                const uid = cardEl.dataset.uid;
                const slot = slotEl.dataset.photoSlot;
                const file = e.target.files[0];
                if (!file) return;

                // validasi sederhana: harus gambar, maksimal 5MB
                if (!file.type.startsWith('image/')) {
                    showToast('File harus berupa gambar.', 'error');
                    e.target.value = '';
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    showToast('Ukuran file maksimal 5MB.', 'error');
                    e.target.value = '';
                    return;
                }

                const key = fotoKey(uid, slot);

                containerFotoFiles.set(key, file);
                containerFotoRemoved.delete(key); // user ganti pikiran: slot ini diisi lagi

                slotEl.querySelector('.file-name-camera').textContent = file.name;
                slotEl.querySelector('.close-camera').classList.remove('d-none');
                renderFotoPreview(slotEl, file);
            });
            /*END*/

            function addContainerCard(data = null) {
                const clone = template.content.cloneNode(true);
                const el = clone.querySelector('.container-item');

                const volumeMap = {
                    '20ft': 33,
                    '40ft': 67,
                    '40hc': 76
                };

                const volumeInput = el.querySelector('[data-field="volume"]');
                const volumeContainer = el.querySelector('#volumeContainer');

                // simpan value LCL asli (dari server saat edit) di dataset, TERPISAH dari volumeInput.value
                // supaya tidak ikut tertimpa saat user pindah-pindah radio
                let savedLclVolume = '';

                function setVolume(type, isEdit = false) {
                    if (type === 'LCL') {
                        volumeContainer.classList.remove('d-none');
                        volumeInput.readOnly = false;

                        // restore value LCL yang tersimpan, BUKAN cek volumeInput.value saat ini
                        volumeInput.value = savedLclVolume;
                        return;
                    }

                    // sebelum pindah ke tipe LAIN, simpan dulu value LCL SAAT INI (kalau memang lagi di LCL)
                    // supaya nanti bisa dikembalikan persis saat balik ke LCL
                    if (volumeContainer && !volumeContainer.classList.contains('d-none')) {
                        savedLclVolume = volumeInput.value;
                    }

                    volumeContainer.classList.add('d-none');

                    if (volumeMap[type] !== undefined) {
                        volumeInput.value = volumeMap[type];
                        volumeInput.readOnly = true;
                    } else {
                        volumeInput.value = '';
                        volumeInput.readOnly = false;
                    }
                }

                el.querySelectorAll('input[name="ctype"]').forEach(radio => {
                    radio.addEventListener('change', function() {
                        setVolume(this.value);
                    });
                });

                // =========================
                // REMOVE BUTTON
                // =========================
                el.querySelector('.btn-remove-container').addEventListener(
                    'click',
                    () => removeContainerCard(el)
                );

                // =========================
                // MODE EDIT
                // =========================
                if (data) {
                    console.log('data container:', data);

                    // Isi semua field
                    el.querySelectorAll('[data-field]').forEach(input => {
                        const field = input.dataset.field;
                        if (data[field] !== undefined && data[field] !== null) {
                            input.value = data[field];
                        }
                    });

                    // Set radio tipe container
                    if (data.type) {
                        const radio = el.querySelector(`input[type="radio"][value="${data.type}"]`);
                        if (radio) {
                            radio.checked = true;
                        }
                        // kalau tipenya LCL, tampilkan input volume dan isi dengan value dari database
                        if (data.type === 'LCL') {
                            // const volumeInput = el.querySelector('[data-field="volume"]');
                            // const volumeContainer = el.querySelector('#volumeContainer');

                            // if (volumeContainer) {
                            //     volumeContainer.classList.remove('d-none');
                            // }

                            // if (volumeInput && data.volume !== undefined && data.volume !== null) {
                            //     volumeInput.value = data.volume;
                            //     volumeInput.readOnly = false; // LCL boleh diisi manual, bukan auto dari volumeMap
                            // }
                            savedLclVolume = data.volume ?? '';
                            setVolume('LCL', true);
                        }
                    }

                    // Simpan contpk & field kartu arrival untuk dipakai saat sync ke tab 3
                    if (data.contpk) {
                        el.dataset.contpk = data.contpk;
                    }
                    ['contno', 'nopol', 'noseal', 'actcontdate'].forEach(field => {
                        if (data[field]) {
                            el.dataset[field] = data[field];
                        }
                    });
                }

                // =========================
                // APPEND
                // =========================
                // id tetap per card -> key foto tidak bergeser saat card lain dihapus
                el.dataset.uid = String(++containerUidSeq);

                // URL foto lama dari server (mode edit), dibaca syncContainerFotoTab()
                const fotoUrls = (data && data.foto_urls) || {};
                FOTO_SLOTS.forEach(slot => {
                    if (fotoUrls[slot]) {
                        containerFotoUrls.set(fotoKey(el.dataset.uid, slot), fotoUrls[slot]);
                    }
                });
                if (data && data.gate) {
                    containerGateInfo.set(el.dataset.uid, data.gate);
                }

                containerList.appendChild(el);

                renumber();
            }

            function removeContainerCard(el) {
                if (containerList.querySelectorAll('.container-item').length === 1) return;
                el.classList.add('removing');
                el.addEventListener('animationend', () => {
                    const prefix = `${el.dataset.uid}:`;
                    [containerFotoFiles, containerFotoUrls].forEach(m => {
                        [...m.keys()].forEach(k => k.startsWith(prefix) && m.delete(k));
                    });
                    [...containerFotoRemoved].forEach(k => k.startsWith(prefix) && containerFotoRemoved.delete(
                        k));

                    el.remove();
                    renumber();
                }, {
                    once: true
                });
            }

            btnAdd.addEventListener('click', addContainerCard);

            document.getElementById('modalCreateContainer').addEventListener('shown.bs.modal', function() {
                // hanya tambahkan card kosong otomatis kalau mode CREATE dan list masih kosong
                const targetTabIndex = order.indexOf(window.__pendingTargetTab || 'schedule');
                goTo(targetTabIndex >= 0 ? targetTabIndex : 0);

                setModalLockMode(!!window.__pendingLockMode);

                window.__pendingTargetTab = null;
                window.__pendingLockMode = null;

                if (currentMode === 'create' && containerList.children.length === 0) {
                    addContainerCard();
                }
                syncContainerArrivalTab();
                syncContainerFotoTab();

                $('#exdate').datetimebox({
                    onChange: function() {
                        onExdateChange();
                    },
                });


                // tanggal & jam bisa diketik langsung atau dipilih dari kalender + spinner jam
                $('#closetime').datetimebox({
                    editable: true,
                    showSeconds: false,
                    onChange: function(newValue) {
                        validateAndCorrectCloseTime(newValue);
                    },
                });
                bindCloseTimeTyping();

                // kalau ada data pending dari mode edit, isi SEKARANG (widget sudah pasti siap)
                if (window.__pendingExdateEditData) {
                    const {
                        exdate,
                        closetime
                    } = window.__pendingExdateEditData;

                    const [datePart, timePart] = exdate.split(' ');
                    const [year, month, day] = datePart.split('-');
                    const formatted = `${day}/${month}/${year} ${timePart.substring(0, 5)}`;
                    if (exdate) {
                        $('#exdate').datetimebox('setValue', formatted);
                    }

                    // WAJIB: enable dulu closetime SEBELUM setValue, kalau tidak akan diabaikan
                    if (exdate) {
                        $('#closetime').datetimebox('enable');
                    }

                    const [datePart2, timePart2] = closetime.split(' ');
                    const [year2, month2, day2] = datePart2.split('-');
                    const formatted2 = `${day2}/${month2}/${year2} ${timePart2.substring(0, 5)}`;
                    // alert(formatted2);
                    if (closetime) {
                        $('#closetime').datetimebox('setValue', formatted2);
                    }

                    window.__pendingExdateEditData = null; // bersihkan setelah dipakai
                }

                onExdateChange();
            });

            document.getElementById('modalCreateContainer').addEventListener('hidden.bs.modal', function() {
                currentMode = 'create';
                currentExportpk = null;
                containerList.innerHTML = '';
                containerFotoFiles.clear();
                containerFotoUrls.clear();
                containerGateInfo.clear();
                containerFotoRemoved.clear();

                form.reset();

                document.getElementById('ordnop').textContent = 'No Order Number';
                document.getElementById('buyerp').textContent = 'No Buyer Information';
                document.getElementById('POnop').textContent = 'No PO Number';

                // reset lock mode supaya modal berikutnya (misal dibuka dari detail_ship) kembali normal
                setModalLockMode(false);
            });

            /*tambahan untuk edit*/
            let currentMode = 'create'; // 'create' atau 'edit' — dipakai di handler shown.bs.modal
            let currentExportpk = null;

            // dipanggil dari tombol "Edit" di halaman (ganti trigger create biasa)
            window.openEditShipmentModal = function(exportpk, targetTab = 'schedule', lockOtherTabs = false) {
                currentMode = 'edit';
                currentExportpk = exportpk;

                // reset dulu state foto dari sesi sebelumnya
                containerFotoFiles.clear();
                containerFotoUrls.clear();
                containerGateInfo.clear();
                containerFotoRemoved.clear();

                // dipakai .catch() untuk membedakan gagal ambil data vs gagal merender modal,
                // dan menunjuk tahap mana yang gagal (error object saja sering tampil kosong)
                let dataLoaded = false;
                let stage = 'fetch';

                const storeContainerUrl =
                    "{{ route('export.detail-json', ['exportpk' => '__EXPORTPK__']) }}";
                fetch(storeContainerUrl.replace('__EXPORTPK__', exportpk), {
                        headers: {
                            'Accept': 'application/json'
                        }
                    })
                    .then(res => {
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        return res.json();
                    })
                    .then(data => {
                        dataLoaded = true;
                        stage = 'header';
                        document.getElementById('exportpk').value = exportpk;

                        $('#ordnop').text(data.OP ? 'ORDER NUMBER : ' + data.OP : 'No Order Number');
                        $('#buyerp').text(data.buyer ? 'BUYER : ' + data.buyer : 'No Buyer Information');
                        $('#truckp').text(data.truck ? 'GABUNG SP : ' + data.truck : '');
                        $('#POnop').text(data.POno ? 'PO : ' + String(data.POno).split(',').map(s => s.trim())
                            .filter(Boolean).join(', ') : 'No PO Number');

                        // // isi field header
                        const pebno = form.querySelector('[name="pebno"]');
                        if (pebno) pebno.value = data.pebno ?? '';

                        const totqty = form.querySelector('[name="totqty"]');
                        if (totqty) totqty.value = data.totqty ?? '';

                        const totnw = form.querySelector('[name="totnw"]');
                        if (totnw) totnw.value = data.totnw ?? '';

                        const totgw = form.querySelector('[name="totgw"]');
                        if (totgw) totgw.value = data.totgw ?? '';

                        const totvol = form.querySelector('[name="totvol"]');
                        if (totvol) totvol.value = data.totvol ?? '';

                        const ukctn = form.querySelector('[name="ukctn"]');
                        if (ukctn) ukctn.value = data.ukctn ?? '';

                        const totctn = form.querySelector('[name="totctn"]');
                        if (totctn) totctn.value = data.totctn ?? '';

                        // const vassalSelect = form.querySelector('[name="vassal"]');
                        // if (vassalSelect) vassalSelect.value = data.vassal ?? '';
                        stage = 'combobox';
                        const vassalCombo = document.getElementById('vassal');
                        if (vassalCombo && data.vassalpk !== undefined && data.vassalpk !== null) {
                            if ($(vassalCombo).data('combobox')) {
                                $('#vassal').combobox('setValue', data.vassalpk);
                            } else {
                                vassalCombo.value = data.vassalpk;
                            }
                        }

                        const forwarderCombo = document.getElementById('fwd');
                        if (forwarderCombo && data.fwdpk !== undefined && data.fwdpk !== null) {
                            if ($(forwarderCombo).data('combobox')) {
                                $('#fwd').combobox('setValue', data.fwdpk);
                            } else {
                                forwarderCombo.value = data.fwdpk;
                            }
                        }

                        // ekspedisi: kosongkan kalau shipment ini belum punya, supaya pilihan shipment lain tidak terbawa
                        const ekspedisiCombo = document.getElementById('ekspedisi');
                        if (ekspedisiCombo) {
                            const eks = data.angpk !== undefined && data.angpk !== null ? data.angpk : '';   // ekspedisi = tabel ang
                            if ($(ekspedisiCombo).data('combobox')) {
                                $('#ekspedisi').combobox('setValue', eks);
                            } else {
                                ekspedisiCombo.value = eks;
                            }
                        }

                        const plbCombo = document.getElementById('plb');
                        if (plbCombo && data.plbpk !== undefined && data.plbpk !== null) {
                            if ($(plbCombo).data('combobox')) {
                                $('#plb').combobox('setValue', data.plbpk);
                            } else {
                                plbCombo.value = data.plbpk;
                            }
                        }

                        stage = 'tanggal';
                        const contdate = form.querySelector('[name="contdate"]');
                        if (contdate && data.contdate) {
                            const [year, month, day] = data.contdate.split('-');
                            $('#contdate').datebox(
                                'setValue',
                                `${day}/${month}/${year}`
                            );
                        }

                        const actcontdate = form.querySelector('[name="actcontdate"]');
                        if (actcontdate && data.actcontdate) {
                            const [year, month, day] = data.actcontdate.split('-');
                            $('#actcontdate').datebox(
                                'setValue',
                                `${day}/${month}/${year}`
                            );
                        }


                        const etdvess = form.querySelector('[name="etdvess"]');
                        if (etdvess && data.etdvess) {
                            const [year, month, day] = data.etdvess.split('-');

                            $('#etdvess').datebox(
                                'setValue',
                                `${day}/${month}/${year}`
                            );
                        }

                        const etavess = form.querySelector('[name="etavess"]');
                        if (etavess && data.etavess) {
                            const [year, month, day] = data.etavess.split('-');
                            $('#etavess').datebox(
                                'setValue',
                                `${day}/${month}/${year}`
                            );
                        }

                        const closetime = form.querySelector('[name="closetime"]');
                        if (closetime && data.closetime) {
                            const [datePart, timePart] = data.closetime.split(' ');

                            const [year, month, day] = datePart.split('-');

                            $('#closetime').datetimebox('setValue',
                                `${day}/${month}/${year} ${timePart}`
                            );
                        }

                        const exdate = form.querySelector('[name="exdate"]');
                        if (exdate && data.exdate) {
                            const [datePart, timePart] = data.exdate.split(' ');

                            const [year, month, day] = datePart.split('-');

                            $('#exdate').datetimebox('setValue',
                                `${day}/${month}/${year} ${timePart}`
                            );
                        }

                        const remark = form.querySelector('[name="remark"]');
                        if (remark) remark.value = data.remark ?? '';

                        const contno = form.querySelector('[name="contno"]');
                        if (contno) contno.value = data.contno ?? '';

                        // // kosongkan list container lama, lalu isi ulang sesuai data dari server
                        stage = 'containers';
                        // lokasi tiba per container (MIF 1 / MIF 2) + komposisi carton, lihat modalContainer
                        if (window.mcMif) window.mcMif.setData(data);
                        if (window.mcCancelled) window.mcCancelled.render(data);   // riwayat truk / container batal
                        containerList.innerHTML = '';
                        if (data.containers && data.containers.length) {
                            // simpan URL foto lama (kalau ada) ke Map DULUAN, dipakai syncContainerFotoTab().
                            // harus sebelum addContainerCard(), karena addContainerCard() -> renumber()
                            // sudah memanggil syncContainerFotoTab() dan membaca Map ini.

                            data.containers.forEach(c => addContainerCard(c));
                        } else {
                            addContainerCard(); // fallback: minimal 1 card kosong
                        }

                        const modalTitle = document.querySelector('.mc-title');
                        if (modalTitle) modalTitle.textContent = 'Edit Shipment Plan';

                        const submitBtnLabel = document.getElementById('mcSubmitBtn');
                        if (submitBtnLabel) submitBtnLabel.innerHTML =
                            '<i class="bi bi-check2-circle"></i> Simpan Perubahan';


                        stage = 'show-modal';
                        new bootstrap.Modal(document.getElementById('modalCreateContainer')).show();

                        window.__pendingExdateEditData = {
                            exdate: data.exdate,
                            closetime: data.closetime
                        };

                        window.__pendingTargetTab = targetTab;
                        window.__pendingLockMode = lockOtherTabs; // simpan flag, dipakai di shown.bs.modal

                    })
                    .catch(err => {
                        // .catch() ini juga menangkap error JS dari blok .then() di atas.
                        // sebelumnya semuanya dilaporkan sebagai "gagal memuat", padahal datanya
                        // sudah sampai dan yang gagal adalah proses merendernya.
                        // err sering tampil kosong di console (bukan objek Error), jadi
                        // pesannya dirakit manual dan tahapnya dilaporkan terpisah.
                        const detail = err ?
                            (err.stack || err.message || String(err)) :
                            String(err);

                        console.error('[shipplan] gagal di tahap "' + stage + '":', detail);
                        console.error('[shipplan] objek error mentah:', err);

                        showToast(
                            dataLoaded ?
                            'Gagal menampilkan modal di tahap: ' + stage :
                            'Gagal memuat data shipment plan.',
                            'error'
                        );
                    });
            };
            /*end edit*/

            $('input[name="ctype"]').on('change', function() {
                const ctype = this.value;
                const volumeInput = $('input[data-field="volume"]');

                const volume = {
                    '20ft': 33,
                    '40ft': 67,
                    '40hc': 76
                };

                if (volume[ctype] !== undefined) {
                    volumeInput.val(volume[ctype]).prop('readonly', true);
                } else {
                    volumeInput.val('').prop('readonly', false).focus();
                }
            });

            /*ex-factory dan closetime*/
            window.onExdateChange = function() {
                if (!$('#exdate').data('datetimebox') || !$('#closetime').data('datetimebox')) {
                    console.warn('Widget datetimebox belum siap, skip onExdateChange.');
                    return;
                }

                const exdateValue = $('#exdate').datetimebox('getValue');

                if (!exdateValue) {
                    $('#closetime').datetimebox('setValue', '');
                    $('#closetime').datetimebox('disable');
                    return;
                }

                $('#closetime').datetimebox('enable');

                const minDate = typeof myparser3 === 'function' ? myparser3(exdateValue) : new Date(exdateValue);
                if (!minDate || isNaN(minDate.getTime())) return;
                minDate.setHours(0, 0, 0, 0);

                // paksa kalender internal di-refresh dengan disabledDate terbaru
                const closeCal = $('#closetime').datetimebox('calendar');
                if (closeCal.length) {
                    closeCal.calendar({
                        disabledDate: function(date) {
                            return date < minDate;
                        },
                    });
                }

                // simpan minDate ke elemen, dipakai validateAndCorrectCloseTime nanti
                document.getElementById('closetime').dataset.minDate = minDate.getTime();

                // const currentCloseValue = $('#closetime').datetimebox('getValue');
                // if (currentCloseValue) {
                //     const currentCloseDate = typeof myparser3 === 'function' ? myparser3(currentCloseValue) :
                //         new Date(currentCloseValue);
                //     if (currentCloseDate && !isNaN(currentCloseDate.getTime()) && currentCloseDate < minDate) {
                //         $('#closetime').datetimebox('setValue', '');
                //         if (typeof showToast === 'function') {
                //             showToast('Close Time direset karena lebih awal dari Ex-Factory yang baru.', 'error');
                //         }
                //     }
                // }
            };

            let isCorrectingCloseTime = false;

            function validateAndCorrectCloseTime(newValue) {
                if (isCorrectingCloseTime) return;
                if (!newValue) return;

                const exdateValue = $('#exdate').datetimebox('getValue');
                if (!exdateValue) return;

                const minDate = typeof myparser3 === 'function' ? myparser3(exdateValue) : new Date(exdateValue);
                if (!minDate || isNaN(minDate.getTime())) return;
                minDate.setHours(0, 0, 0, 0);

                // saat diketik, onChange terpanggil di setiap ketikan; validasi ditunda sampai
                // field ditinggalkan (bindCloseTimeTyping) supaya tidak dikosongkan di tengah mengetik
                if ($('#closetime').datetimebox('textbox').is(':focus')) return;
                const closeDate = parseDmyHm(newValue);
                if (!closeDate) return;

                if (closeDate < minDate) {
                    // dikosongkan setelah EasyUI selesai setValue; kalau langsung, EasyUI menimpanya
                    // lagi dengan nilai yang sama dan validasi (serta toast) terjadi dua kali
                    setTimeout(function() {
                        isCorrectingCloseTime = true;
                        $('#closetime').datetimebox('setValue', '');
                        isCorrectingCloseTime = false;
                    }, 0);

                    showToast('Close Time tidak boleh lebih awal dari Ex-Factory Date.', 'error');
                }
            }

            // EasyUI tidak merapikan teks yang diketik; tanpa ini "16/10/2026 1430" terkirim
            // apa adanya dan gagal diparse server (format d/m/Y H:i). Dirapikan saat field
            // ditinggalkan; yang tidak valid dikembalikan ke nilai sebelumnya.
            function bindCloseTimeTyping() {
                const $box = $('#closetime');
                $box.datetimebox('textbox')
                    .off('.closetime')
                    .on('focus.closetime', function() {
                        this.dataset.lastValid = parseDmyHm($box.datetimebox('getValue')) ? $box.datetimebox('getValue') : '';
                    })
                    .on('blur.closetime', function() {
                        // klik di panel kalender/spinner juga memicu blur; biarkan panel yang mengisi
                        if ($box.datetimebox('panel').is(':visible')) return;

                        const text = $.trim($(this).val());
                        if (!text) {
                            $box.datetimebox('setValue', '');
                            return;
                        }
                        const date = parseDmyHm(text);
                        if (!date) {
                            $box.datetimebox('setValue', this.dataset.lastValid || '');
                            showToast('Format Close Time: dd/mm/yyyy HH:mm, contoh 16/10/2026 14:30.', 'error');
                            return;
                        }
                        // validasi dipanggil sekali di sini; onChange tidak terpanggil kalau
                        // teks ketikan sudah sama persis dengan hasil format
                        isCorrectingCloseTime = true;
                        $box.datetimebox('setValue', myformatter2(date));
                        isCorrectingCloseTime = false;
                        validateAndCorrectCloseTime(myformatter2(date));
                    });
            }

            function convertDateFields(formData, fields) {
                fields.forEach(field => {
                    const el = document.querySelector(`[name="${field}"]`);

                    if (!el) return;

                    let value;

                    // datetimebox
                    if ($(el).hasClass('easyui-datetimebox')) {
                        value = $(el).datetimebox('getValue');
                    }
                    // datebox
                    else if ($(el).hasClass('easyui-datebox')) {
                        value = $(el).datebox('getValue');
                    }

                    if (!value) return;

                    const parts = value.split(' ');
                    const date = parts[0];
                    const time = parts[1];

                    const [day, month, year] = date.split('/');

                    // Jika ada jam → datetime
                    const converted = time ?
                        `${year}-${month}-${day} ${time}` :
                        `${year}-${month}-${day}`;

                    formData.set(field, converted);
                });
            }

            /* ================= SUBMIT (AJAX) ================= */
            // penting: definisikan form, csrfToken di scope yang SAMA dengan handler submit
            const form = document.getElementById('formCreateContainer');

            // input tidak valid di tab yang sedang tersembunyi membuat browser membatalkan
            // submit tanpa pesan apa pun -> pindah ke tab-nya supaya pesannya terlihat
            form.addEventListener('invalid', function(e) {
                const pane = e.target.closest('.mc-pane');
                if (!pane || pane.classList.contains('active')) return;

                const idx = order.indexOf(pane.dataset.pane);
                if (idx < 0) return;

                goTo(idx);
                setTimeout(() => e.target.reportValidity(), 50);
            }, true);
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const csrfToken = csrfMeta ? csrfMeta.content : '';

            form.addEventListener('submit', function(e) {
                e.preventDefault();
                clearValidationErrors();

                const exportpk = currentExportpk;
                const formData = new FormData(form);

                // file foto dikirim manual, karena input file-nya di-clone dinamis dari <template>
                // dan sengaja tidak punya atribut name (biar tidak ikut FormData kosongan)
                // key foto pakai uid card -> terjemahkan ke nomor urut card saat ini
                const uidToIndex = {};
                containerList.querySelectorAll('.container-item').forEach((item, i) => {
                    uidToIndex[item.dataset.uid] = i;
                });

                containerFotoFiles.forEach((file, key) => {
                    const [uid, slot] = key.split(':');
                    if (uidToIndex[uid] === undefined) return; // card sudah dihapus
                    formData.append(`containers[${uidToIndex[uid]}][${slot}]`, file);
                });

                // tandai slot foto mana yang sengaja dikosongkan user (tanpa upload foto baru)
                containerFotoRemoved.forEach(key => {
                    const [uid, slot] = key.split(':');
                    if (uidToIndex[uid] === undefined) return;
                    formData.append(`containers[${uidToIndex[uid]}][${slot}_removed]`, '1');
                });

                convertDateFields(formData, [
                    'exdate',
                    'closetime',
                    'etdvess',
                    'etavess',
                    'contdate',
                    'actcontdate'
                ]);

                submitBtn.disabled = true;
                const originalSubmitHtml = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Menyimpan...';

                const storeContainerUrl =
                    "{{ route('export.containers.store', ['exportpk' => '__EXPORTPK__']) }}";
                fetch(storeContainerUrl.replace('__EXPORTPK__', exportpk), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: formData,
                    })
                    .then(async (res) => {
                        const result = await res.json();
                        if (res.status === 422) return showValidationErrors(result.errors);
                        if (!res.ok) throw new Error(result.message || 'Terjadi kesalahan pada server');

                        // showToast(result.message, 'success');
                        bootstrap.Modal.getInstance(document.getElementById('modalCreateContainer'))
                            .hide();
                        form.reset();
                        containerList.innerHTML = '';

                        sessionStorage.setItem('ldToastMessage', result.message ||
                            `Data berhasil di update.`);
                        sessionStorage.setItem('ldToastType', 'success');
                        location.reload();

                    })
                    .catch((err) => showToast(err.message, 'error'))
                    .finally(() => {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalSubmitHtml;
                    });
            });

            function clearValidationErrors() {
                document.querySelectorAll('.mc-input.is-invalid').forEach(el => el.classList.remove('is-invalid'));
                document.querySelectorAll('.mc-error-text').forEach(el => el.remove());
            }

            function showValidationErrors(errors) {
                Object.entries(errors).forEach(([key, messages]) => {
                    const parts = key.split('.');
                    let selectorName = parts[0];
                    for (let i = 1; i < parts.length; i++) selectorName += `[${parts[i]}]`;

                    const input = form.querySelector(`[name="${selectorName}"]`);
                    if (input) {
                        input.classList.add('is-invalid');
                        const err = document.createElement('div');
                        err.className = 'mc-error-text';
                        err.textContent = messages[0];
                        input.closest('.col-md-6, .col-md-7, .col-md-5, .col-12')?.appendChild(err);
                    }else {
                        // error tanpa input terkait (mis. container masih berisi carton)
                        showToast(messages[0], 'error');
                    }
                });

                const firstErrorKey = Object.keys(errors)[0] || '';
                if (firstErrorKey.startsWith('containers')) goTo(0);
                else if (firstErrorKey === 'etd' || firstErrorKey === 'eta') goTo(2);
            }

            // function showToast(message, type) {
            //     alert(message); // ganti dengan komponen toast/alert milikmu
            // }

            function setModalLockMode(isLocked) {
                // cukup kunci TAB NAV-nya saja, supaya user tidak bisa pindah ke tab 1-3
                document.querySelectorAll('#mcTabs .mc-tab').forEach(tab => {
                    if (tab.dataset.tab === 'schedule') return; // tab schedule selalu bisa diklik
                    tab.disabled = isLocked;
                    tab.classList.toggle('mc-tab-locked', isLocked);
                });

                // footer: kalau locked, hilangkan navigasi Kembali/Lanjut/step-dots, submit selalu tampil
                const footerDots = document.querySelector('.mc-step-dots');
                const prevBtn = document.getElementById('mcPrevBtn');
                const nextBtn = document.getElementById('mcNextBtn');
                const submitBtn = document.getElementById('mcSubmitBtn');

                if (isLocked) {
                    if (footerDots) footerDots.classList.add('d-none');
                    if (prevBtn) prevBtn.classList.add('d-none');
                    if (nextBtn) nextBtn.classList.add('d-none');
                    if (submitBtn) submitBtn.classList.remove('d-none');
                } else {
                    if (footerDots) footerDots.classList.remove('d-none');
                    if (prevBtn) prevBtn.classList.remove('d-none');
                    if (nextBtn) nextBtn.classList.remove('d-none');
                }
            }
        })();

        //SET INOVICE BARU
        (function() {
            const modalEl = document.getElementById('modalInvoice');
            const finalInput = document.getElementById('ssInvs');
            const selectEl = document.getElementById('ssInvsExisting');
            const genBtn = document.getElementById('btnGenerateInvs');
            const genHint = document.getElementById('ssInvsGenHint');
            const panelExisting = document.getElementById('ssInvsPanelExisting');
            const panelAuto = document.getElementById('ssInvsPanelAuto');

            const urlOptions = "{{ route('invoice.options') }}";
            const urlGenerate = "{{ route('invoice.generate') }}";

            function currentMode() {
                return modalEl.querySelector('input[name="ssInvsMode"]:checked').value;
            }

            async function loadExistingOptions() {
                selectEl.innerHTML = '<option value="">Memuat...</option>';
                try {
                    const res = await fetch(urlOptions, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const list = await res.json();

                    selectEl.innerHTML = '<option value="">-- Pilih nomor invoice --</option>';
                    list.forEach(function(item) {
                        const opt = document.createElement('option');
                        opt.value = item.invs;
                        opt.textContent = item.invs + ' (' + item.total_po + ' PO)';
                        selectEl.appendChild(opt);
                    });
                    if (!list.length) {
                        selectEl.innerHTML = '<option value="">Belum ada nomor invoice</option>';
                    }
                } catch (e) {
                    console.error('[invoice] gagal memuat daftar invoice:', e);
                    selectEl.innerHTML = '<option value="">Gagal memuat daftar</option>';
                }
            }

            async function generateNext() {
                genBtn.disabled = true;
                genHint.textContent = 'Menghitung nomor berikutnya...';
                try {
                    const res = await fetch(urlGenerate, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();

                    finalInput.value = data.invs;
                    genHint.textContent = data.last ?
                        'Nomor terakhir: ' + data.last :
                        'Belum ada invoice tahun ini, mulai dari 1';
                } catch (e) {
                    console.error('[invoice] gagal generate nomor:', e);
                    finalInput.value = '';
                    genHint.textContent = 'Gagal generate nomor invoice.';
                } finally {
                    genBtn.disabled = false;
                }
            }

            function applyMode() {
                const mode = currentMode();
                panelExisting.classList.toggle('d-none', mode !== 'existing');
                panelAuto.classList.toggle('d-none', mode !== 'auto');
                finalInput.value = '';

                if (mode === 'existing') {
                    selectEl.value = '';
                } else {
                    generateNext();
                }
            }

            modalEl.querySelectorAll('input[name="ssInvsMode"]').forEach(function(radio) {
                radio.addEventListener('change', applyMode);
            });

            selectEl.addEventListener('change', function() {
                finalInput.value = selectEl.value;
            });

            genBtn.addEventListener('click', generateNext);

            // setiap modal dibuka: reset ke mode "pilih yang sudah ada" + muat ulang daftar
            modalEl.addEventListener('show.bs.modal', function() {
                modalEl.querySelector('input[name="ssInvsMode"][value="existing"]').checked = true;
                loadExistingOptions();
                applyMode();
            });
        })();

        (function() {
            const modalEl = document.getElementById('modalDeletePo');
            const btnConfirm = document.getElementById('btnConfirmDeletePo');
            const btnCancel = document.getElementById('btnCancelDeletePo');
            const spinner = document.getElementById('dpoSpinner');
            const btnText = document.getElementById('dpoBtnText');
            const errorBox = document.getElementById('dpoError');

            let pendingPk = null; // "12" atau "12,13,14"
            let autoUnload = false; // true = user sudah diberi tahu carton akan di-unload otomatis
            const esc = v => String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

            function openModal(pks, rows) {
                pendingPk = pks.join(',');
                const multi = rows.length > 1;
                document.getElementById('dpoTitle').textContent = multi
                    ? `Hapus ${rows.length} PO dari Shipment Plan?` : 'Hapus PO dari Shipment Plan?';
                document.getElementById('dpoWhat').textContent = multi
                    ? `${rows.length} PO ini dihapus dari shipment plan.` : 'PO ini dihapus dari shipment plan.';
                document.getElementById('dpoSingle').classList.toggle('d-none', multi);
                document.getElementById('dpoPoNo').textContent = (rows[0] && rows[0].POno) || '-';

                const box = document.getElementById('dpoMulti');
                box.classList.toggle('d-none', !multi);
                if (multi) {
                    const bySp = new Map();
                    rows.forEach(r => {
                        const sp = r.idship || ('SP' + String(r.exportpk || '').padStart(4, '0'));
                        if (!bySp.has(sp)) bySp.set(sp, []);
                        bySp.get(sp).push(r.POno || '-');
                    });
                    box.innerHTML = Array.from(bySp, ([sp, list]) =>
                        `<div class="dpo-multi-sp"><b>${esc(sp)}</b>${list.map(p => `<span>${esc(p)}</span>`).join('')}</div>`).join('');
                }

                // perkiraan dari data tabel (ctn_load); kalau ternyata ada yang di-load, server membalas needs_unload
                showUnload(rows.filter(r => Number(r.ctn_load || 0) > 0)
                    .map(r => ({ POno: r.POno, cartons: Number(r.ctn_load), containers: [] })));

                errorBox.classList.add('d-none');
                setLoading(false);
                (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
            }

            // peringatan: carton yang masih di-load akan di-unload otomatis saat konfirmasi
            function showUnload(list) {
                const box = document.getElementById('dpoUnload');
                autoUnload = list.length > 0;
                box.classList.toggle('d-none', !autoUnload);
                if (!autoUnload) {
                    box.innerHTML = '';
                    return;
                }
                const total = list.reduce((n, l) => n + Number(l.cartons || 0), 0);
                box.innerHTML = `
                    <div class="dpo-unload-title"><i class="bi bi-exclamation-triangle-fill"></i>
                        <span>${total.toLocaleString('en-US')} carton masih di-load di container dan akan di-unload otomatis</span></div>
                    <ul>${list.map(l => `<li><b>${esc(l.POno)}</b>: ${Number(l.cartons).toLocaleString('en-US')} carton`
                        + (l.containers && l.containers.length ? ` dari ${esc(l.containers.join(', '))}` : '') + `</li>`).join('')}</ul>
                    <div class="dpo-unload-note">Carton mix / bundle ikut keluar utuh. Pastikan carton fisiknya juga dikeluarkan dari container.</div>`;
            }

            function setLoading(on) {
                btnConfirm.disabled = on;
                btnCancel.disabled = on;
                spinner.classList.toggle('d-none', !on);
                btnText.textContent = on ? (autoUnload ? 'Unload & menghapus...' : 'Menghapus...')
                    : (autoUnload ? 'Ya, Unload & Hapus' : 'Ya, Hapus');
            }

            function showError(msg) {
                errorBox.textContent = msg;
                errorBox.classList.remove('d-none');
            }

            // carton yang sudah masuk container (stuffing dicentang security) tidak bisa di-unload: PO tidak boleh dihapus
            function blockStuffed(rows) {
                const list = rows.filter(r => Number(r.ctn_stuffed || 0) > 0);
                if (!list.length) return false;
                appAlert(`Carton PO ${list.map(r => `${r.POno} (${Number(r.ctn_stuffed)} carton)`).join(', ')} sudah masuk container `
                    + `(sudah dicentang security saat stuffing), jadi tidak bisa di-unload dan PO tidak bisa dihapus.`, { type: 'error' });
                return true;
            }

            // dipanggil dari tombol/menu: delete_po(row.poexportpk, row.POno, row.ctn_load, row.ctn_stuffed)
            window.delete_po = function(poexportpk, pono, ctnLoad, ctnStuffed) {
                const row = { POno: pono, ctn_load: ctnLoad || 0, ctn_stuffed: ctnStuffed || 0 };
                if (blockStuffed([row])) return;
                openModal([poexportpk], [row]);
            };

            // tombol "Delete PO" di header biru: semua PO yang dicentang (boleh lintas SP)
            window.delete_checked_po = function() {
                const rows = getCheckedShipPos();
                if (!rows.length) return;

                // tiap SP harus tetap punya minimal 1 PO
                const perSp = new Map();
                rows.forEach(r => {
                    const e = perSp.get(r.exportpk) || { n: 0, total: Number(r.po_count || 0), sp: r.idship || ('SP' + String(r.exportpk || '').padStart(4, '0')) };
                    e.n++;
                    perSp.set(r.exportpk, e);
                });
                const full = Array.from(perSp.values()).filter(e => e.total > 0 && e.n >= e.total).map(e => e.sp);
                if (full.length) {
                    appAlert(`Shipment plan ${full.join(', ')} harus tetap punya minimal 1 PO. Jangan centang semua PO di shipment yang sama.`, { type: 'error' });
                    return;
                }
                if (blockStuffed(rows)) return;

                openModal(rows.map(r => r.poexportpk), rows);
            };

            btnConfirm.addEventListener('click', function() {
                if (pendingPk === null) return;

                const tokenEl = document.querySelector('meta[name="csrf-token"]');
                errorBox.classList.add('d-none');
                setLoading(true);

                fetch("{{ route('export.po-delete') }}", {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': tokenEl ? tokenEl.content : ''
                        },
                        body: JSON.stringify({
                            poexportpk: pendingPk,
                            auto_unload: autoUnload ? 1 : 0
                        })
                    })
                    .then(async function(res) {
                        const data = await res.json().catch(function() {
                            return {};
                        });
                        // ada carton di-load yang belum diberitahukan: tampilkan peringatan, user konfirmasi lagi
                        if (res.status === 409 && data.needs_unload) {
                            showUnload(data.loaded || []);
                            setLoading(false);
                            showError(data.message);
                            return null;
                        }
                        if (!res.ok || !data.success) {
                            throw new Error(data.message || ('HTTP ' + res.status));
                        }
                        return data;
                    })
                    .then(function(data) {
                        if (!data) return;
                        bootstrap.Modal.getInstance(modalEl).hide();
                        if (typeof showToast === 'function') showToast(data.message, 'success');
                        close_menu();
                        menu2();
                        reloadSpGrid();
                    })
                    .catch(function(err) {
                        console.error('[delete_po]', err);
                        showError(err.message);
                        setLoading(false);
                    });
            });
        })();

        // KALENDER ETA: halaman kalender Security Gate (?embed=exim) di modal layar penuh; dimuat saat pertama dibuka
        function openEtaCalendar() {
            const frame = document.getElementById('etaCalendarFrame');
            if (!frame.getAttribute('src')) frame.setAttribute('src', frame.dataset.src);
            const el = document.getElementById('modalEtaCalendar');
            (bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el)).show();
        }

        //ADD PO
        (function() {
            const csrf = () => document.querySelector('meta[name="csrf-token"]').content;
            let apoExportpk = null;

            function ensureModal() {
                if (document.getElementById('modalAddPo')) return;
                document.body.insertAdjacentHTML('beforeend', `
                    <style>
                        #modalAddPo .apo-content { border: 0; border-radius: 16px; overflow: hidden; box-shadow: 0 20px 48px rgba(16,24,40,.18); }
                        #modalAddPo .apo-header { display: flex; align-items: flex-start; gap: 14px; padding: 18px 22px 14px; border-bottom: 1px solid #EAECF0; }
                        #modalAddPo .apo-header-icon { width: 42px; height: 42px; border-radius: 12px; background: #EAF2FF; color: #2F6FED; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
                        #modalAddPo .apo-title { margin: 0; font-size: 1.05rem; font-weight: 700; color: #101828; }
                        #modalAddPo .apo-meta { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
                        #modalAddPo .apo-chip { display: inline-flex; align-items: center; gap: 5px; padding: 2px 10px; border-radius: 999px; font-size: .74rem; font-weight: 600; background: #F2F4F7; color: #344054; }
                        #modalAddPo .apo-chip-id { background: #EAF2FF; color: #2F6FED; }
                        #modalAddPo .apo-toolbar { display: flex; align-items: center; gap: 10px; padding: 12px 22px; background: #FCFCFD; border-bottom: 1px solid #EAECF0; }
                        #modalAddPo .apo-search { position: relative; flex: 1; }
                        #modalAddPo .apo-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #98A2B3; }
                        #modalAddPo .apo-search input { width: 100%; padding: 8px 12px 8px 34px; border: 1px solid #D0D5DD; border-radius: 10px; font-size: .85rem; outline: none; transition: border-color .15s, box-shadow .15s; }
                        #modalAddPo .apo-search input:focus { border-color: #84ADFF; box-shadow: 0 0 0 3px rgba(47,111,237,.12); }
                        #modalAddPo .apo-total { font-size: .76rem; color: #667085; white-space: nowrap; }
                        #modalAddPo .apo-body { padding: 0; max-height: 58vh; overflow: auto; }
                        #modalAddPo .apo-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .84rem; }
                        #modalAddPo .apo-table thead th { position: sticky; top: 0; z-index: 1; background: #F8F9FC; color: #667085; font-size: .68rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; padding: 9px 12px; border-bottom: 1px solid #EAECF0; white-space: nowrap; }
                        #modalAddPo .apo-table tbody td { padding: 10px 12px; border-bottom: 1px solid #F2F4F7; vertical-align: middle; }
                        #modalAddPo .apo-table tbody tr.apo-row { cursor: pointer; transition: background-color .12s; }
                        #modalAddPo .apo-table tbody tr.apo-row:hover td { background: #F9FAFB; }
                        #modalAddPo .apo-table tbody tr.apo-row.is-checked td { background: #F5F8FF; }
                        #modalAddPo .apo-table tbody tr.apo-row.is-checked td:first-child { box-shadow: inset 3px 0 0 #2F6FED; }
                        #modalAddPo .apo-po { font-weight: 700; color: #101828; }
                        #modalAddPo .apo-op { font-size: .74rem; color: #667085; margin-top: 1px; }
                        #modalAddPo .apo-muted { color: #98A2B3; }
                        #modalAddPo .apo-dest { display: inline-block; max-width: 220px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; vertical-align: bottom; cursor: pointer; }
                        #modalAddPo .apo-dest.is-open { white-space: normal; overflow: visible; overflow-wrap: anywhere; text-overflow: clip; }
                        #modalAddPo .apo-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
                        #modalAddPo .apo-sp { display: inline-flex; align-items: center; gap: 4px; padding: 1px 8px; margin: 1px 2px 1px 0; border-radius: 6px; background: #FFF6ED; color: #C4320A; font-size: .72rem; font-weight: 700; }
                        #modalAddPo .apo-sp-current { background: #EAF2FF; color: #2F6FED; }
                        #modalAddPo .apo-table tbody tr.apo-row-disabled { cursor: not-allowed; }
                        #modalAddPo .apo-table tbody tr.apo-row-disabled td { background: #FCFCFD; color: #98A2B3; }
                        #modalAddPo .apo-table tbody tr.apo-row-disabled .apo-po { color: #667085; }
                        #modalAddPo .apo-nopack { display: inline-block; padding: 1px 8px; border-radius: 999px; background: #F2F4F7; color: #667085; font-size: .7rem; font-weight: 600; }
                        #modalAddPo .apo-state td { text-align: center; color: #667085; padding: 36px 12px !important; cursor: default; }
                        #modalAddPo .apo-footer { display: flex; align-items: center; gap: 8px; padding: 12px 22px; border-top: 1px solid #EAECF0; background: #FCFCFD; }
                        #modalAddPo .apo-count { margin-right: auto; display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; background: #EAF2FF; color: #2F6FED; font-size: .78rem; font-weight: 700; }
                        #modalAddPo .apo-error { margin: 12px 22px 0; }
                    </style>
                    <div class="modal fade" id="modalAddPo" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-centered">
                        <div class="modal-content apo-content">
                        <div class="apo-header">
                            <div class="apo-header-icon"><i class="bi bi-plus-square"></i></div>
                            <div class="flex-fill">
                                <h5 class="apo-title">Tambah PO Number</h5>
                                <div class="apo-meta">
                                    <span class="apo-chip apo-chip-id"><i class="bi bi-hash"></i> <span id="apoIdship">-</span></span>
                                    <span class="apo-chip"><i class="bi bi-person-badge"></i> Buyer: <span id="apoBuyer">-</span></span>
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="apo-toolbar">
                            <div class="apo-search">
                                <i class="bi bi-search"></i>
                                <input type="text" id="apoSearch" placeholder="Cari PO Number / OP...">
                            </div>
                            <span class="apo-total" id="apoTotal"></span>
                        </div>
                        <div id="apoError" class="alert alert-danger py-2 apo-error d-none"></div>
                        <div class="apo-body">
                            <table class="apo-table">
                            <thead><tr>
                                <th style="width:44px" class="text-center"><input type="checkbox" class="form-check-input" id="apoCheckAll"></th>
                                <th>PO Number / OP</th>
                                <th>PO Ref</th>
                                <th>Destination</th>
                                <th>Buyer</th>
                                <th>Shipment Plan</th>
                                <th class="text-end">Carton</th>
                                <th class="text-end">Qty (PCS)</th>
                            </tr></thead>
                            <tbody id="apoBody">${stateRow('<span class="spinner-border spinner-border-sm me-2"></span>Memuat...')}</tbody>
                            </table>
                        </div>
                        <div class="apo-footer">
                            <span class="apo-count"><i class="bi bi-check2-square"></i> <span id="apoCount">0</span> PO dipilih</span>
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-primary" id="btnSaveAddPo">
                            <span class="spinner-border spinner-border-sm d-none me-1" id="apoSpin"></span>Simpan
                            </button>
                        </div>
                        </div>
                    </div>
                    </div>`);

                let t;
                document.getElementById('apoSearch').addEventListener('input', function() {
                    clearTimeout(t);
                    t = setTimeout(loadList, 300);
                });
                document.getElementById('apoCheckAll').addEventListener('change', function() {
                    document.querySelectorAll('#apoBody .apo-chk:not(:disabled)').forEach(c => c.checked = this.checked);
                    updateCount();
                });
                document.getElementById('apoBody').addEventListener('change', updateCount);
                // klik di mana saja pada baris -> toggle checkbox-nya
                document.getElementById('apoBody').addEventListener('click', function(e) {
                    // destination panjang: klik = buka / tutup teks lengkap (tidak ikut mencentang baris)
                    const dest = e.target.closest('.apo-dest');
                    if (dest && (dest.classList.contains('is-open') || dest.scrollWidth > dest.clientWidth)) {
                        dest.classList.toggle('is-open');
                        dest.title = dest.classList.contains('is-open') ? 'Klik untuk ringkas' : dest.textContent;
                        return;
                    }
                    const tr = e.target.closest('tr.apo-row');
                    if (!tr || e.target.closest('input')) return;
                    const chk = tr.querySelector('.apo-chk');
                    if (chk.disabled) return;
                    chk.checked = !chk.checked;
                    updateCount();
                });
                document.getElementById('btnSaveAddPo').addEventListener('click', save);
            }

            function stateRow(html, cls = '') {
                return `<tr class="apo-state"><td colspan="8" class="${cls}">${html}</td></tr>`;
            }

            function setHeader(idship, buyer) {
                if (idship) document.getElementById('apoIdship').textContent = idship;
                if (buyer) document.getElementById('apoBuyer').textContent = String(buyer).trim();
            }

            function updateCount() {
                const boxes = document.querySelectorAll('#apoBody .apo-chk:not(:disabled)');
                let checked = 0;
                boxes.forEach(c => {
                    c.closest('tr').classList.toggle('is-checked', c.checked);
                    if (c.checked) checked++;
                });
                document.getElementById('apoCount').textContent = checked;
                document.getElementById('apoCheckAll').checked = boxes.length > 0 && checked === boxes.length;
            }

            function esc(s) {
                return String(s == null ? '' : s).replace(/[&<>"']/g, m => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                } [m]));
            }

            async function loadList() {
                const body = document.getElementById('apoBody');
                body.innerHTML = stateRow('<span class="spinner-border spinner-border-sm me-2"></span>Memuat...');
                document.getElementById('apoTotal').textContent = '';
                const q = encodeURIComponent(document.getElementById('apoSearch').value.trim());
                try {
                    const urlTpl = '{{ route('export.available-po', ['exportpk' => '__ID__']) }}';
                    const url = urlTpl.replace('__ID__', apoExportpk) + '?q=' + q;
                    const res = await fetch(url, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    const json = await res.json();
                    setHeader(json.idship, json.buyer);

                    if (json.success === false) {
                        body.innerHTML = stateRow(esc(json.message || 'Gagal memuat data.'), 'text-danger');
                        return;
                    }

                    const rows = json.data || [];
                    document.getElementById('apoTotal').textContent = json.hint ? '' : rows.length + ' PO tersedia';
                    if (!rows.length) {
                        // hint: buyer shipment kosong / kata kunci terlalu pendek -> PO dicari per nomor PO / OP
                        body.innerHTML = json.hint
                            ? stateRow('<i class="bi bi-search me-1"></i> ' + esc(json.hint))
                            : stateRow('<i class="bi bi-inbox me-1"></i> Tidak ada PO yang tersedia.');
                        return;
                    }
                    const currentId = 'SP' + String(apoExportpk).padStart(4, '0');
                    body.innerHTML = rows.map((r, i) => {
                        const sps = Array.isArray(r.shipplans) ? r.shipplans : [];
                        const spHtml = sps.length ?
                            sps.map(sp => sp === currentId ?
                                `<span class="apo-sp apo-sp-current" title="PO ini sudah ada di shipment plan ini"><i class="bi bi-check2-circle"></i>${esc(sp)} (ini)</span>` :
                                `<span class="apo-sp" title="PO ini sudah ada di shipment plan ${esc(sp)} (partial)"><i class="bi bi-box-seam"></i>${esc(sp)}</span>`
                            ).join('') :
                            '<span class="apo-muted">-</span>';
                        const hasPack = r.ctn > 0;
                        const inThis = !!r.in_this;
                        return `
                        <tr class="apo-row ${inThis ? 'apo-row-disabled' : ''}" ${inThis ? 'title="Sudah ada di shipment plan ini"' : ''}>
                            <td class="text-center"><input type="checkbox" class="form-check-input apo-chk" data-i="${i}" ${inThis ? 'disabled' : ''}></td>
                            <td>
                                <div class="apo-po">${esc(r.POno)}</div>
                                <div class="apo-op">OP ${esc(r.OP || '-')}</div>
                            </td>
                            <td>${r.poref && r.poref !== '-' ? esc(r.poref) : '<span class="apo-muted">-</span>'}</td>
                            <td>${r.destination ? `<span class="apo-dest" title="${esc(r.destination)}">${esc(r.destination)}</span>` : '<span class="apo-muted">-</span>'}</td>
                            <td>${esc(r.buyer || '-')}</td>
                            <td>${spHtml}</td>
                            <td class="apo-num">${hasPack ? Number(r.ctn).toLocaleString('id-ID') : '<span class="apo-nopack">belum ada pack</span>'}</td>
                            <td class="apo-num">${hasPack ? Number(r.qty || 0).toLocaleString('id-ID') : '<span class="apo-muted">-</span>'}</td>
                        </tr>`;
                    }).join('');
                    body._rows = rows;
                    updateCount();
                } catch (e) {
                    body.innerHTML = stateRow('Gagal memuat data.', 'text-danger');
                }
            }

            async function save() {
                const body = document.getElementById('apoBody');
                const err = document.getElementById('apoError');
                const items = [];
                document.querySelectorAll('#apoBody .apo-chk:checked').forEach(c => {
                    const r = body._rows[c.dataset.i];
                    items.push({
                        POno: r.POno,
                        OP: r.OP || '',
                        poref: r.poref
                    });
                });
                err.classList.add('d-none');
                if (!items.length) {
                    err.textContent = 'Pilih minimal satu PO.';
                    err.classList.remove('d-none');
                    return;
                }

                const btn = document.getElementById('btnSaveAddPo');
                const spin = document.getElementById('apoSpin');
                btn.disabled = true;
                spin.classList.remove('d-none');
                try {
                    const res = await fetch('{{ route('export.po-add') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf()
                        },
                        body: JSON.stringify({
                            exportpk: apoExportpk,
                            items
                        })
                    });
                    const json = await res.json();
                    setHeader(null, json.buyer);
                    if (json.success === false) {
                        body.innerHTML = stateRow(esc(json.message), 'text-danger');
                        return;
                    }
                    if (!res.ok || !json.success) {
                        err.textContent = json.message || 'Gagal menyimpan.';
                        err.classList.remove('d-none');
                        return;
                    }
                    bootstrap.Modal.getInstance(document.getElementById('modalAddPo')).hide();
                    showToast(json.message, 'success');
                    reloadSpGrid();
                } catch (e) {
                    err.textContent = 'Terjadi kesalahan jaringan.';
                    err.classList.remove('d-none');
                } finally {
                    btn.disabled = false;
                    spin.classList.add('d-none');
                }
            }

            // panggil dari menu row: add_po(exportpk)
            window.add_po = function(exportpk, buyer) {
                ensureModal();
                apoExportpk = exportpk;
                setHeader('SP' + String(exportpk).padStart(4, '0'), buyer || '-');
                document.getElementById('apoSearch').value = '';
                document.getElementById('apoCount').textContent = '0';
                document.getElementById('apoError').classList.add('d-none');
                const el = document.getElementById('modalAddPo');
                (bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el)).show();
                loadList();
            };
        })();

        // SHIPPING INSTRUCTION: pilih PO / OP yang dimasukkan ke SI. PO / OP yang sudah pernah masuk SI
        // (riwayat export_si_log, lihat ShipplanController::siOptions) diberi tanda SI ke-n + tanggal + user.
        (function() {
            let siExportpk = null;
            let siData = null;
            const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
            const num = n => new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            const stateRow = (html, cls = '') => `<tr class="si-state"><td colspan="6" class="${cls}">${html}</td></tr>`;

            function ensureModal() {
                if (document.getElementById('modalSiPick')) return;
                document.body.insertAdjacentHTML('beforeend', `
                    <style>
                        #modalSiPick .modal-content { border: 0; border-radius: 16px; overflow: hidden; box-shadow: 0 20px 48px rgba(16,24,40,.18); }
                        #modalSiPick .si-header { display: flex; align-items: flex-start; gap: 14px; padding: 18px 22px 14px; border-bottom: 1px solid #EAECF0; }
                        #modalSiPick .si-icon { width: 42px; height: 42px; border-radius: 12px; background: #ECFDF3; color: #067647; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
                        #modalSiPick .si-title { margin: 0; font-size: 1.05rem; font-weight: 700; color: #101828; }
                        #modalSiPick .si-chip { display: inline-flex; align-items: center; gap: 5px; margin-top: 6px; margin-right: 4px; padding: 2px 10px; border-radius: 999px; font-size: .74rem; font-weight: 600; background: #F2F4F7; color: #344054; }
                        #modalSiPick .si-chip-id { background: #EAF2FF; color: #2F6FED; }
                        #modalSiPick .si-toolbar { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; padding: 10px 22px; background: #FCFCFD; border-bottom: 1px solid #EAECF0; font-size: .8rem; }
                        #modalSiPick .si-toolbar .btn { font-size: .78rem; padding: 4px 10px; }
                        #modalSiPick .si-note { margin-left: auto; color: #667085; }
                        #modalSiPick .si-body { max-height: 56vh; overflow: auto; }
                        #modalSiPick table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .84rem; }
                        #modalSiPick thead th { position: sticky; top: 0; z-index: 1; background: #F8F9FC; color: #667085; font-size: .68rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; padding: 9px 12px; border-bottom: 1px solid #EAECF0; white-space: nowrap; }
                        #modalSiPick tbody td { padding: 9px 12px; border-bottom: 1px solid #F2F4F7; vertical-align: top; }
                        #modalSiPick tr.si-row { cursor: pointer; }
                        #modalSiPick tr.si-row:hover td { background: #F9FAFB; }
                        #modalSiPick tr.si-row.is-checked td { background: #ECFDF3; }
                        #modalSiPick tr.si-row.is-off { cursor: not-allowed; }
                        #modalSiPick tr.si-row.is-off td { color: #98A2B3; }
                        #modalSiPick .si-po { font-weight: 700; color: #101828; }
                        #modalSiPick .si-small { font-size: .75rem; color: #667085; }
                        #modalSiPick .si-done { display: inline-flex; align-items: center; gap: 4px; margin: 0 4px 3px 0; padding: 2px 8px; border-radius: 999px; background: #FFFAEB; color: #B54708; font-size: .72rem; font-weight: 600; white-space: nowrap; }
                        #modalSiPick .si-new { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; background: #F2F4F7; color: #475467; font-size: .72rem; font-weight: 600; }
                        #modalSiPick .si-state td { text-align: center; color: #667085; padding: 28px 12px; }
                        #modalSiPick .si-footer { display: flex; align-items: center; gap: 8px; padding: 12px 22px; border-top: 1px solid #EAECF0; background: #FCFCFD; }
                        #modalSiPick .si-count { margin-right: auto; display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; background: #ECFDF3; color: #067647; font-size: .78rem; font-weight: 700; }
                    </style>
                    <div class="modal fade" id="modalSiPick" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content">
                        <div class="si-header">
                            <div class="si-icon"><i class="bi bi-file-earmark-richtext"></i></div>
                            <div class="flex-fill">
                                <h5 class="si-title">Shipping Instruction</h5>
                                <span class="si-chip si-chip-id"><i class="bi bi-hash"></i><span id="siIdship">-</span></span>
                                <span class="si-chip"><i class="bi bi-person-badge"></i> <span id="siBuyer">-</span></span>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="si-toolbar">
                            <button type="button" class="btn btn-outline-secondary" data-si-pick="all">Pilih semua</button>
                            <button type="button" class="btn btn-outline-secondary" data-si-pick="new">Pilih yang belum masuk SI</button>
                            <button type="button" class="btn btn-outline-secondary" data-si-pick="none">Kosongkan</button>
                            <span class="si-note" id="siNote"></span>
                        </div>
                        <div class="si-body">
                            <table>
                            <thead><tr>
                                <th style="width:44px"></th>
                                <th>PO Number / OP</th>
                                <th>Style</th>
                                <th class="text-end">Carton</th>
                                <th class="text-end">PCS</th>
                                <th>Status SI</th>
                            </tr></thead>
                            <tbody id="siBody"></tbody>
                            </table>
                        </div>
                        <div class="si-footer">
                            <span class="si-count"><i class="bi bi-check2-square"></i> <span id="siCount">0</span> PO/OP dipilih</span>
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-success" id="btnSiDownload" disabled><i class="bi bi-download me-1"></i>Download SI</button>
                        </div>
                        </div>
                    </div>
                    </div>`);

                const body = document.getElementById('siBody');
                body.addEventListener('change', updateCount);
                body.addEventListener('click', e => {
                    const tr = e.target.closest('tr.si-row');
                    if (!tr || e.target.closest('input')) return;
                    const chk = tr.querySelector('.si-chk');
                    if (!chk || chk.disabled) return;
                    chk.checked = !chk.checked;
                    updateCount();
                });
                document.querySelectorAll('#modalSiPick [data-si-pick]').forEach(b => b.addEventListener('click', () => {
                    document.querySelectorAll('#siBody .si-chk:not(:disabled)').forEach(c => {
                        c.checked = b.dataset.siPick === 'all' || (b.dataset.siPick === 'new' && c.dataset.done === '0');
                    });
                    updateCount();
                }));
                document.getElementById('btnSiDownload').addEventListener('click', download);
            }

            const picked = () => Array.from(document.querySelectorAll('#siBody .si-chk:checked')).map(c => c.value);

            function updateCount() {
                document.querySelectorAll('#siBody .si-chk').forEach(c => c.closest('tr').classList.toggle('is-checked', c.checked));
                const n = picked().length;
                document.getElementById('siCount').textContent = n;
                document.getElementById('btnSiDownload').disabled = n === 0;
            }

            function render() {
                const d = siData;
                const body = document.getElementById('siBody');
                document.getElementById('siIdship').textContent = d.idship;
                document.getElementById('siBuyer').textContent = d.buyer || '-';
                document.getElementById('siNote').textContent = d.tracking
                    ? (d.batches.length ? `${d.batches.length} SI sudah pernah di-download` : 'Belum ada SI yang di-download')
                    : 'Riwayat download SI belum aktif (tabel export_si_log belum dibuat)';
                if (!d.items.length && !d.noCarton.length) {
                    body.innerHTML = stateRow('<i class="bi bi-inbox me-1"></i> Belum ada PO / carton di shipment ini.');
                    updateCount();
                    return;
                }
                // key PO / OP => SI yang sudah memuatnya
                const inSi = {};
                d.batches.forEach(b => b.keys.forEach(k => (inSi[k] = inSi[k] || []).push(b)));
                const label = k => k.replace('|', ' / ');
                body.innerHTML = d.items.map(it => {
                    const done = inSi[it.key] || [];
                    const status = done.length
                        ? done.map(b => {
                            const others = b.keys.filter(k => k !== it.key);
                            const title = `SI ke-${b.no} · ${b.at}${b.login ? ' · ' + b.login : ''}` + (others.length ? `\nBersama: ${others.map(label).join(', ')}` : '\nHanya PO / OP ini');
                            return `<span class="si-done" title="${esc(title)}"><i class="bi bi-check2-circle"></i>SI #${b.no} · ${esc(b.at)}</span>`;
                        }).join('') + (done.length ? `<div class="si-small">${done.map(b => {
                            const others = b.keys.filter(k => k !== it.key);
                            return others.length ? `#${b.no} bersama ${esc(others.map(label).join(', '))}` : `#${b.no} hanya PO / OP ini`;
                        }).join('<br>')}</div>` : '')
                        : (d.tracking ? '<span class="si-new">Belum masuk SI</span>' : '<span class="si-small">-</span>');
                    return `
                        <tr class="si-row">
                            <td class="text-center"><input type="checkbox" class="form-check-input si-chk" value="${esc(it.key)}" data-done="${done.length ? 1 : 0}" ${done.length ? '' : 'checked'}></td>
                            <td><div class="si-po">${esc(it.POno)}</div><div class="si-small">OP ${esc(it.OP)}</div></td>
                            <td>${esc(it.style)}</td>
                            <td class="text-end">${num(it.cartons)}</td>
                            <td class="text-end">${num(it.pcs)}</td>
                            <td>${status}</td>
                        </tr>`;
                }).join('') + d.noCarton.map(it => `
                        <tr class="si-row is-off" title="Belum ada carton untuk PO / OP ini">
                            <td class="text-center"><input type="checkbox" class="form-check-input" disabled></td>
                            <td><div class="si-po">${esc(it.POno)}</div><div class="si-small">OP ${esc(it.OP)}</div></td>
                            <td>-</td><td class="text-end">-</td><td class="text-end">-</td>
                            <td><span class="si-small">Belum ada carton</span></td>
                        </tr>`).join('');
                updateCount();
            }

            async function load() {
                const body = document.getElementById('siBody');
                body.innerHTML = stateRow('<span class="spinner-border spinner-border-sm me-2"></span>Memuat...');
                try {
                    const url = '{{ route('exportSI.options', ['exportpk' => '__ID__']) }}'.replace('__ID__', siExportpk);
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok || json.success === false) {
                        body.innerHTML = stateRow(esc(json.message || 'Gagal memuat data.'), 'text-danger');
                        return;
                    }
                    siData = json;
                    render();
                } catch (e) {
                    body.innerHTML = stateRow('Terjadi kesalahan jaringan.', 'text-danger');
                }
            }

            function download() {
                const keys = picked();
                if (!keys.length) return;
                const qs = keys.map(k => 'po[]=' + encodeURIComponent(k)).join('&');
                window.open(`{{ url('/export') }}/si/${siExportpk}?${qs}`, '_blank');
                // riwayat diperbarui setelah file dibuat di server
                if (siData && siData.tracking) setTimeout(load, 2500);
            }

            window.openSiModal = function(exportpk) {
                ensureModal();
                siExportpk = exportpk;
                siData = null;
                document.getElementById('siIdship').textContent = 'SP' + String(exportpk).padStart(4, '0');
                document.getElementById('siBuyer').textContent = '-';
                document.getElementById('siNote').textContent = '';
                const el = document.getElementById('modalSiPick');
                (bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el)).show();
                load();
            };
        })();

        // GABUNG SHIPMENT: shipment lain digabung ke shipment ini (tujuan).
        // PO / OP pindah ke tujuan, carton shipment asal di-unload (pack exportpk / contpk / part = null),
        // shipment asal jadi Cancel. Diproses ShipplanController::mergeShipment.
        (function() {
            let mgsTarget = null;
            let mgsRows = [];
            const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
            const num = n => new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            const stateRow = (html, cls = '') => `<tr class="mgs-state"><td colspan="6" class="${cls}">${html}</td></tr>`;

            function ensureModal() {
                if (document.getElementById('modalMergeShip')) return;
                document.body.insertAdjacentHTML('beforeend', `
                    <style>
                        #modalMergeShip .modal-content { border: 0; border-radius: 16px; overflow: hidden; box-shadow: 0 20px 48px rgba(16,24,40,.18); }
                        #modalMergeShip .mgs-header { display: flex; align-items: flex-start; gap: 14px; padding: 18px 22px 14px; border-bottom: 1px solid #EAECF0; }
                        #modalMergeShip .mgs-icon { width: 42px; height: 42px; border-radius: 12px; background: #F4F3FF; color: #6941C6; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
                        #modalMergeShip .mgs-title { margin: 0; font-size: 1.05rem; font-weight: 700; color: #101828; }
                        #modalMergeShip .mgs-sub { margin: 2px 0 0; font-size: .8rem; color: #667085; }
                        #modalMergeShip .mgs-chip { display: inline-flex; align-items: center; gap: 5px; padding: 2px 10px; border-radius: 999px; font-size: .74rem; font-weight: 600; background: #F2F4F7; color: #344054; }
                        #modalMergeShip .mgs-chip-id { background: #EAF2FF; color: #2F6FED; }
                        #modalMergeShip .mgs-toolbar { display: flex; align-items: center; gap: 10px; padding: 12px 22px; background: #FCFCFD; border-bottom: 1px solid #EAECF0; }
                        #modalMergeShip .mgs-search { position: relative; flex: 1; }
                        #modalMergeShip .mgs-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #98A2B3; }
                        #modalMergeShip .mgs-search input { width: 100%; padding: 8px 12px 8px 34px; border: 1px solid #D0D5DD; border-radius: 10px; font-size: .85rem; outline: none; }
                        #modalMergeShip .mgs-search input:focus { border-color: #84ADFF; box-shadow: 0 0 0 3px rgba(47,111,237,.12); }
                        #modalMergeShip .mgs-note { margin: 12px 22px 0; padding: 10px 12px; border-radius: 10px; background: #FFFAEB; color: #93370D; font-size: .8rem; }
                        #modalMergeShip .mgs-body { max-height: 52vh; overflow: auto; margin-top: 12px; border-top: 1px solid #EAECF0; }
                        #modalMergeShip table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .84rem; }
                        #modalMergeShip thead th { position: sticky; top: 0; z-index: 1; background: #F8F9FC; color: #667085; font-size: .68rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; padding: 9px 12px; border-bottom: 1px solid #EAECF0; white-space: nowrap; }
                        #modalMergeShip tbody td { padding: 10px 12px; border-bottom: 1px solid #F2F4F7; vertical-align: top; }
                        #modalMergeShip tr.mgs-row { cursor: pointer; }
                        #modalMergeShip tr.mgs-row:hover td { background: #F9FAFB; }
                        #modalMergeShip tr.mgs-row.is-checked td { background: #F4F3FF; }
                        #modalMergeShip tr.mgs-row.is-blocked { cursor: not-allowed; }
                        #modalMergeShip tr.mgs-row.is-blocked td { color: #98A2B3; background: #FCFCFD; }
                        #modalMergeShip .mgs-id { font-weight: 700; color: #101828; }
                        #modalMergeShip .mgs-small { font-size: .75rem; color: #667085; }
                        #modalMergeShip .mgs-po { max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                        #modalMergeShip .mgs-tag { display: inline-block; margin-top: 3px; padding: 1px 8px; border-radius: 999px; font-size: .7rem; font-weight: 600; }
                        #modalMergeShip .mgs-tag-warn { background: #FEF3F2; color: #B42318; }
                        #modalMergeShip .mgs-tag-info { background: #F2F4F7; color: #475467; }
                        #modalMergeShip .mgs-state td { text-align: center; color: #667085; padding: 28px 12px; }
                        #modalMergeShip .mgs-footer { display: flex; align-items: center; gap: 8px; padding: 12px 22px; border-top: 1px solid #EAECF0; background: #FCFCFD; }
                        #modalMergeShip .mgs-count { margin-right: auto; display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; background: #F4F3FF; color: #6941C6; font-size: .78rem; font-weight: 700; }
                    </style>
                    <div class="modal fade" id="modalMergeShip" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-centered">
                        <div class="modal-content">
                        <div class="mgs-header">
                            <div class="mgs-icon"><i class="bi bi-intersect"></i></div>
                            <div class="flex-fill">
                                <h5 class="mgs-title">Gabung PO</h5>
                                <p class="mgs-sub">Pilih shipment plan yang digabung ke
                                    <span class="mgs-chip mgs-chip-id"><i class="bi bi-hash"></i><span id="mgsIdship">-</span></span>
                                    <span class="mgs-chip"><i class="bi bi-person-badge"></i> <span id="mgsBuyer">-</span></span>
                                </p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="mgs-toolbar">
                            <div class="mgs-search">
                                <i class="bi bi-search"></i>
                                <input type="text" id="mgsSearch" placeholder="Cari ID shipment (SP0012), PO Number, OP, buyer...">
                            </div>
                            <span class="mgs-small" id="mgsTotal"></span>
                        </div>
                        <div class="mgs-note"><i class="bi bi-exclamation-triangle me-1"></i>
                            PO &amp; OP shipment yang dipilih pindah ke shipment ini. Carton yang sudah di-load di container shipment asal <b>otomatis di-unload</b>,
                            lalu shipment asal menjadi <b>Cancel</b>. Shipment yang carton-nya sudah Complete atau containernya sudah keluar pabrik tidak bisa digabung.
                        </div>
                        <div id="mgsError" class="alert alert-danger py-2 mx-4 mt-3 mb-0 d-none"></div>
                        <div class="mgs-body">
                            <table>
                            <thead><tr>
                                <th style="width:44px"></th>
                                <th>Shipment</th>
                                <th>Buyer</th>
                                <th>PO Number / OP</th>
                                <th class="text-end">Carton</th>
                                <th class="text-end">Di container</th>
                            </tr></thead>
                            <tbody id="mgsBody"></tbody>
                            </table>
                        </div>
                        <div class="mgs-footer">
                            <span class="mgs-count"><i class="bi bi-check2-square"></i> <span id="mgsCount">0</span> shipment dipilih</span>
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-primary" id="btnMergeShip" disabled>
                                <span class="spinner-border spinner-border-sm d-none me-1" id="mgsSpin"></span>Gabungkan
                            </button>
                        </div>
                        </div>
                    </div>
                    </div>`);

                let t;
                document.getElementById('mgsSearch').addEventListener('input', () => { clearTimeout(t); t = setTimeout(loadList, 300); });
                const body = document.getElementById('mgsBody');
                body.addEventListener('change', updateCount);
                body.addEventListener('click', e => {
                    const tr = e.target.closest('tr.mgs-row');
                    if (!tr || e.target.closest('input')) return;
                    const chk = tr.querySelector('.mgs-chk');
                    if (chk.disabled) return;
                    chk.checked = !chk.checked;
                    updateCount();
                });
                document.getElementById('btnMergeShip').addEventListener('click', save);
            }

            const selected = () => Array.from(document.querySelectorAll('#mgsBody .mgs-chk:checked')).map(c => mgsRows[c.dataset.i]);

            function updateCount() {
                document.querySelectorAll('#mgsBody .mgs-chk').forEach(c => c.closest('tr').classList.toggle('is-checked', c.checked));
                const n = selected().length;
                document.getElementById('mgsCount').textContent = n;
                document.getElementById('btnMergeShip').disabled = n === 0;
            }

            async function loadList() {
                const body = document.getElementById('mgsBody');
                const keep = new Set(selected().map(r => r.exportpk));   // pilihan tetap saat mencari
                body.innerHTML = stateRow('<span class="spinner-border spinner-border-sm me-2"></span>Memuat...');
                document.getElementById('mgsTotal').textContent = '';
                const q = encodeURIComponent(document.getElementById('mgsSearch').value.trim());
                try {
                    const url = '{{ route('export.merge-candidates', ['exportpk' => '__ID__']) }}'.replace('__ID__', mgsTarget) + '?q=' + q;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok || json.success === false) {
                        body.innerHTML = stateRow(esc(json.message || 'Gagal memuat data.'), 'text-danger');
                        return;
                    }
                    document.getElementById('mgsIdship').textContent = json.idship;
                    document.getElementById('mgsBuyer').textContent = json.buyer || '-';
                    mgsRows = json.data || [];
                    document.getElementById('mgsTotal').textContent = mgsRows.length + ' shipment';
                    if (!mgsRows.length) {
                        body.innerHTML = stateRow('<i class="bi bi-inbox me-1"></i> Tidak ada shipment plan lain yang bisa digabung.');
                        updateCount();
                        return;
                    }
                    body.innerHTML = mgsRows.map((r, i) => `
                        <tr class="mgs-row ${r.blocked ? 'is-blocked' : ''}" ${r.blocked ? `title="${esc(r.blocked)}"` : ''}>
                            <td class="text-center"><input type="checkbox" class="form-check-input mgs-chk" data-i="${i}" ${r.blocked ? 'disabled' : ''} ${!r.blocked && keep.has(r.exportpk) ? 'checked' : ''}></td>
                            <td>
                                <div class="mgs-id">${esc(r.idship)}</div>
                                <div class="mgs-small">${r.po_count} PO${r.eca ? ' · ECA ' + esc(String(r.eca).split('-').reverse().join('/')) : ''}</div>
                                ${r.blocked ? `<span class="mgs-tag mgs-tag-warn"><i class="bi bi-slash-circle"></i> ${esc(r.blocked)}</span>` : ''}
                            </td>
                            <td>${esc(r.buyer || '-')}${!r.same_buyer ? '<br><span class="mgs-tag mgs-tag-info">buyer berbeda</span>' : ''}</td>
                            <td><div class="mgs-po" title="${esc(r.POno)}">${esc(r.POno || '-')}</div><div class="mgs-small mgs-po" title="${esc(r.OP)}">${esc(r.OP || '-')}</div></td>
                            <td class="text-end">${num(r.totctn)}</td>
                            <td class="text-end">${r.loaded ? `<b>${num(r.loaded)}</b><div class="mgs-small">akan di-unload</div>` : '<span class="mgs-small">-</span>'}</td>
                        </tr>`).join('');
                    updateCount();
                } catch (e) {
                    body.innerHTML = stateRow('Terjadi kesalahan jaringan.', 'text-danger');
                }
            }

            async function save() {
                const rows = selected();
                if (!rows.length) return;
                const target = document.getElementById('mgsIdship').textContent;
                const loaded = rows.reduce((a, r) => a + (Number(r.loaded) || 0), 0);
                const diffBuyer = rows.filter(r => !r.same_buyer).map(r => r.idship);
                const ok = await appConfirm(
                    `${rows.map(r => r.idship).join(', ')} akan digabung ke ${target}.\n\n`
                    + `• PO & OP pindah ke ${target}\n`
                    + (loaded ? `• ${num(loaded)} carton di container shipment asal di-unload\n` : '')
                    + `• Shipment asal menjadi Cancel (tidak bisa dibatalkan dari sini)\n`
                    + (diffBuyer.length ? `• Buyer berbeda (${diffBuyer.join(', ')}) ikut ditambahkan ke buyer ${target}\n` : '')
                    + `\nLanjutkan?`, {
                        type: 'warning',
                        title: 'Gabung PO?',
                        okText: 'Ya, gabungkan',
                    });
                if (!ok) return;

                const btn = document.getElementById('btnMergeShip');
                const spin = document.getElementById('mgsSpin');
                const err = document.getElementById('mgsError');
                btn.disabled = true;
                spin.classList.remove('d-none');
                err.classList.add('d-none');
                try {
                    const res = await fetch('{{ route('export.merge') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({ exportpk: mgsTarget, sources: rows.map(r => r.exportpk) }),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok || json.success === false) {
                        err.textContent = json.message || (json.errors ? Object.values(json.errors).flat().join(' ') : 'Gagal menggabung shipment.');
                        err.classList.remove('d-none');
                        return;
                    }
                    bootstrap.Modal.getInstance(document.getElementById('modalMergeShip')).hide();
                    showToast(json.message, 'success');
                    reloadSpGrid();
                } catch (e) {
                    err.textContent = 'Terjadi kesalahan jaringan.';
                    err.classList.remove('d-none');
                } finally {
                    btn.disabled = selected().length === 0;
                    spin.classList.add('d-none');
                }
            }

            // panggil dari menu row: mergeShipment(exportpk)
            window.mergeShipment = function(exportpk, buyer) {
                ensureModal();
                mgsTarget = exportpk;
                mgsRows = [];
                document.getElementById('mgsIdship').textContent = 'SP' + String(exportpk).padStart(4, '0');
                document.getElementById('mgsBuyer').textContent = buyer || '-';
                document.getElementById('mgsSearch').value = '';
                document.getElementById('mgsBody').innerHTML = '';
                document.getElementById('mgsError').classList.add('d-none');
                updateCount();
                const el = document.getElementById('modalMergeShip');
                (bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el)).show();
                loadList();
            };
        })();

        // ---------- Gabung SP: beberapa SP dalam satu truk LCL / satu container, khusus Manager EXIM ----------
        // LCL: plat & ECA disamakan; container (tipe sama): no. container & ECA disamakan. SP dikunci ke SP induk (cont.gate_trip). Security Gate mengisi data truk sekali,
        // otomatis tersalin ke semua SP. Diproses ShipplanController::truckInfo / truckSave / truckRelease.
        (function() {
            let trkExportpk = null;
            let trkCands = [];
            let trkData = null;
            // jenis gabungan dari server: 'lcl' (satu truk, acuan plat) / 'container' (tipe sama, acuan no. container)
            const isLcl = () => !trkData || trkData.kind !== 'container';
            const noun = () => isLcl() ? 'truk' : 'container';
            const noteText = () => isLcl()
                ? 'Plat &amp; ECA semua SP di truk ini akan disamakan. SP yang sudah diisi security sebagai truk lain, atau truk yang sudah dipasang seal / ditolak / keluar, tidak bisa ditambah.'
                : 'No. container &amp; ECA semua SP di container ini akan disamakan. Hanya SP dengan tipe container yang sama yang bisa digabung. SP yang sudah diisi security sebagai container lain, atau container yang sudah dipasang seal / ditolak / keluar, tidak bisa ditambah.';
            function applyKind() {
                const lcl = isLcl();
                document.getElementById('trkNopolWrap').classList.toggle('d-none', !lcl);
                document.getElementById('trkContnoWrap').classList.toggle('d-none', lcl);
                document.getElementById('trkType').textContent = lcl ? '' : '(' + (trkData.type || '-') + ')';
                document.getElementById('trkSubText').textContent = lcl
                    ? 'Beberapa shipment plan LCL diangkut satu truk.' : `Beberapa shipment plan dimuat dalam satu container ${trkData.type || ''}.`;
                document.getElementById('trkAddLabel').textContent = lcl ? 'Tambah SP LCL lain' : `Tambah SP container ${trkData.type || ''} lain`;
                document.getElementById('trkColRef').textContent = lcl ? 'ECA · Plat' : 'ECA · No. container';
                document.querySelector('#modalTruck .trk-icon').innerHTML = `<i class="bi ${lcl ? 'bi-truck' : 'bi-box-seam'}"></i>`;
                const note = document.getElementById('trkNote');
                if (!trkData.closed && !trkData.late) {
                    note.className = 'trk-note';
                    note.innerHTML = '<i class="bi bi-info-circle me-1"></i>' + noteText();
                }
            }
            const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
            const fmtDate = d => d ? String(d).slice(0, 10).split('-').reverse().join('/') : '-';
            const stateRow = (html, cls = '') => `<tr class="trk-state"><td colspan="5" class="${cls}">${html}</td></tr>`;
            const csrf = () => document.querySelector('meta[name="csrf-token"]').content;

            function ensureModal() {
                if (document.getElementById('modalTruck')) return;
                document.body.insertAdjacentHTML('beforeend', `
                    <style>
                        #modalTruck .modal-content { border: 0; border-radius: 16px; overflow: hidden; box-shadow: 0 20px 48px rgba(16,24,40,.18); }
                        #modalTruck .trk-header { display: flex; align-items: flex-start; gap: 14px; padding: 18px 22px 14px; border-bottom: 1px solid #EAECF0; }
                        #modalTruck .trk-icon { width: 42px; height: 42px; border-radius: 12px; background: #EAF2FF; color: #2F6FED; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
                        #modalTruck .trk-title { margin: 0; font-size: 1.05rem; font-weight: 700; color: #101828; }
                        #modalTruck .trk-sub { margin: 2px 0 0; font-size: .8rem; color: #667085; }
                        #modalTruck .trk-chip { display: inline-flex; align-items: center; gap: 5px; padding: 2px 10px; border-radius: 999px; font-size: .74rem; font-weight: 600; background: #EAF2FF; color: #2F6FED; }
                        #modalTruck .trk-form { display: flex; gap: 12px; padding: 14px 22px 0; flex-wrap: wrap; }
                        #modalTruck .trk-form label { display: block; font-size: .72rem; font-weight: 700; color: #667085; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 4px; }
                        #modalTruck .trk-form input { padding: 7px 12px; border: 1px solid #D0D5DD; border-radius: 10px; font-size: .88rem; outline: none; }
                        #modalTruck .trk-form input:focus { border-color: #84ADFF; box-shadow: 0 0 0 3px rgba(47,111,237,.12); }
                        #modalTruck .trk-form #trkNopol, #modalTruck .trk-form #trkContno { width: 180px; text-transform: uppercase; font-family: monospace; }
                        #modalTruck .trk-note { margin: 12px 22px 0; padding: 10px 12px; border-radius: 10px; background: #F8F9FC; color: #475467; font-size: .8rem; }
                        #modalTruck .trk-warn { background: #FEF3F2; color: #B42318; }
                        #modalTruck .trk-label { margin: 14px 22px 6px; font-size: .72rem; font-weight: 700; color: #667085; text-transform: uppercase; letter-spacing: .04em; }
                        #modalTruck .trk-members { margin: 0 22px; display: flex; flex-direction: column; gap: 6px; }
                        #modalTruck .trk-member { display: flex; align-items: center; gap: 10px; padding: 8px 12px; border: 1px solid #EAECF0; border-radius: 10px; font-size: .84rem; }
                        #modalTruck .trk-member .trk-grow { flex: 1; min-width: 0; }
                        #modalTruck .trk-id { font-weight: 700; color: #101828; }
                        #modalTruck .trk-small { font-size: .75rem; color: #667085; }
                        #modalTruck .trk-po { max-width: 360px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                        #modalTruck .trk-tag { display: inline-block; padding: 1px 8px; border-radius: 999px; font-size: .7rem; font-weight: 600; background: #EAF2FF; color: #2F6FED; }
                        #modalTruck .trk-tag-warn { background: #FEF3F2; color: #B42318; }
                        #modalTruck .trk-toolbar { display: flex; align-items: center; gap: 10px; padding: 0 22px 10px; }
                        #modalTruck .trk-search { position: relative; flex: 1; }
                        #modalTruck .trk-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #98A2B3; }
                        #modalTruck .trk-search input { width: 100%; padding: 8px 12px 8px 34px; border: 1px solid #D0D5DD; border-radius: 10px; font-size: .85rem; outline: none; }
                        #modalTruck .trk-body { max-height: 38vh; overflow: auto; border-top: 1px solid #EAECF0; }
                        #modalTruck table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .84rem; }
                        #modalTruck thead th { position: sticky; top: 0; z-index: 1; background: #F8F9FC; color: #667085; font-size: .68rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; padding: 9px 12px; border-bottom: 1px solid #EAECF0; white-space: nowrap; }
                        #modalTruck tbody td { padding: 9px 12px; border-bottom: 1px solid #F2F4F7; vertical-align: top; }
                        #modalTruck tr.trk-row { cursor: pointer; }
                        #modalTruck tr.trk-row:hover td { background: #F9FAFB; }
                        #modalTruck tr.trk-row.is-checked td { background: #EAF2FF; }
                        #modalTruck tr.trk-row.is-blocked { cursor: not-allowed; }
                        #modalTruck tr.trk-row.is-blocked td { color: #98A2B3; background: #FCFCFD; }
                        #modalTruck .trk-state td { text-align: center; color: #667085; padding: 24px 12px; }
                        #modalTruck .trk-footer { display: flex; align-items: center; gap: 8px; padding: 12px 22px; border-top: 1px solid #EAECF0; background: #FCFCFD; }
                        #modalTruck .trk-count { margin-right: auto; display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; background: #EAF2FF; color: #2F6FED; font-size: .78rem; font-weight: 700; }
                    </style>
                    <div class="modal fade" id="modalTruck" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-centered">
                        <div class="modal-content">
                        <div class="trk-header">
                            <div class="trk-icon"><i class="bi bi-truck"></i></div>
                            <div class="flex-fill">
                                <h5 class="trk-title">Gabung SP</h5>
                                <p class="trk-sub"><span id="trkSubText">Beberapa shipment plan diangkut satu truk LCL / satu container.</span> Security mengisi data sekali, otomatis tersimpan di semua SP.
                                    <span class="trk-chip"><i class="bi bi-hash"></i><span id="trkIdship">-</span></span></p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="trk-form">
                            <div id="trkNopolWrap"><label for="trkNopol">Plat truk</label><input type="text" id="trkNopol" maxlength="20" placeholder="B 1234 XX" autocomplete="off"></div>
                            <div id="trkContnoWrap" class="d-none"><label for="trkContno">No. container <span class="trk-small" id="trkType"></span></label><input type="text" id="trkContno" maxlength="20" placeholder="TCLU1234567" autocomplete="off"></div>
                            <div><label for="trkEca">ECA</label><input type="date" id="trkEca"></div>
                        </div>
                        <div class="trk-note" id="trkNote"><i class="bi bi-info-circle me-1"></i>
                            Plat &amp; ECA semua SP di truk ini akan disamakan. SP yang sudah diisi security sebagai truk lain, atau truk yang sudah dipasang seal / ditolak / keluar, tidak bisa ditambah.
                        </div>
                        <div id="trkError" class="alert alert-danger py-2 mx-4 mt-3 mb-0 d-none"></div>
                        <div class="trk-label">SP di truk ini</div>
                        <div class="trk-members" id="trkMembers"></div>
                        <div class="trk-label"><span id="trkAddLabel">Tambah SP lain</span> <span class="trk-small" id="trkTotal"></span></div>
                        <div class="trk-toolbar">
                            <div class="trk-search">
                                <i class="bi bi-search"></i>
                                <input type="text" id="trkSearch" placeholder="Cari ID shipment (SP0012), PO, buyer, plat, no. container... (tanpa kata kunci: ECA ±14 hari)">
                            </div>
                        </div>
                        <div class="trk-body">
                            <table>
                            <thead><tr>
                                <th style="width:44px"></th>
                                <th>Shipment</th>
                                <th>Buyer / PIC</th>
                                <th>PO Number</th>
                                <th id="trkColRef">ECA · Plat</th>
                            </tr></thead>
                            <tbody id="trkBody"></tbody>
                            </table>
                        </div>
                        <div class="trk-footer">
                            <span class="trk-count"><i class="bi bi-check2-square"></i> <span id="trkCount">0</span> SP ditambah</span>
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-primary" id="btnTruckSave">
                                <span class="spinner-border spinner-border-sm d-none me-1" id="trkSpin"></span>Simpan
                            </button>
                        </div>
                        </div>
                    </div>
                    </div>`);

                let t;
                document.getElementById('trkSearch').addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => load(false), 300); });
                const body = document.getElementById('trkBody');
                body.addEventListener('change', updateCount);
                body.addEventListener('click', e => {
                    const tr = e.target.closest('tr.trk-row');
                    if (!tr || e.target.closest('input')) return;
                    const chk = tr.querySelector('.trk-chk');
                    if (chk.disabled) return;
                    chk.checked = !chk.checked;
                    updateCount();
                });
                document.getElementById('trkMembers').addEventListener('click', e => {
                    const btn = e.target.closest('[data-release]');
                    if (btn) release(Number(btn.dataset.release), btn.dataset.label, btn);
                });
                document.getElementById('btnTruckSave').addEventListener('click', save);
            }

            const selected = () => Array.from(document.querySelectorAll('#trkBody .trk-chk:checked')).map(c => trkCands[c.dataset.i]);

            function updateCount() {
                document.querySelectorAll('#trkBody .trk-chk').forEach(c => c.closest('tr').classList.toggle('is-checked', c.checked));
                document.getElementById('trkCount').textContent = selected().length;
            }

            function showError(msg) {
                const err = document.getElementById('trkError');
                err.textContent = msg || '';
                err.classList.toggle('d-none', !msg);
            }

            function renderMembers() {
                const d = trkData;
                const inTruck = d.members.length > 1;
                document.getElementById('trkMembers').innerHTML = d.members.map(m => `
                    <div class="trk-member">
                        <div class="trk-grow">
                            <span class="trk-id">${esc(m.idship)}</span>
                            ${m.is_leader ? '<span class="trk-tag">Induk</span>' : ''}
                            ${m.arrived ? '<span class="trk-tag">Sudah tiba</span>' : ''}
                            <div class="trk-small">${esc(m.buyer || '-')} · PIC ${esc(m.pic || '-')}</div>
                            <div class="trk-small trk-po" title="${esc(m.POno)}">PO ${esc(m.POno || '-')}</div>
                        </div>
                        ${inTruck ? `<button type="button" class="btn btn-sm btn-outline-danger" data-release="${m.exportpk}" data-label="${esc(m.idship)}"><i class="bi bi-box-arrow-right me-1"></i>Lepas</button>` : ''}
                    </div>`).join('') + (inTruck ? '' : `<div class="trk-small">Belum satu ${noun()} dengan SP lain. Pilih SP di bawah lalu Simpan.</div>`);
                const note = document.getElementById('trkNote');
                if (d.closed) {
                    note.className = 'trk-note trk-warn';
                    note.innerHTML = `<i class="bi bi-slash-circle me-1"></i>${esc(d.closed)} SP lain tidak bisa ditambahkan ke ${noun()} ini.`;
                } else if (d.late) {
                    // sudah disegel / keluar: SP susulan boleh ditambah, pelat & ECA tetap
                    note.className = 'trk-note trk-warn';
                    note.innerHTML = `<i class="bi bi-exclamation-triangle me-1"></i>${esc(d.late)} SP baru masuk sebagai <b>susulan</b>: data kendaraan, seal`
                        + `${d.departed ? ' &amp; jam keluar' : ''} ikut tersalin, pelat / no. container &amp; ECA tidak bisa diubah.`
                        + (d.departed ? ` SP yang barangnya tidak ikut (batal muat / salah gabung) bisa dilepas dengan tombol <b>Lepas</b>.` : '');
                }
            }

            async function load(full) {
                const body = document.getElementById('trkBody');
                const keep = new Set(selected().map(r => r.exportpk));
                body.innerHTML = stateRow('<span class="spinner-border spinner-border-sm me-2"></span>Memuat...');
                const q = encodeURIComponent(document.getElementById('trkSearch').value.trim());
                try {
                    const url = '{{ route('export.truck', ['exportpk' => '__ID__']) }}'.replace('__ID__', trkExportpk) + '?q=' + q;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok || json.success === false) {
                        body.innerHTML = stateRow(esc(json.message || 'Gagal memuat data.'), 'text-danger');
                        if (full) document.getElementById('trkMembers').innerHTML = '';
                        document.getElementById('btnTruckSave').disabled = true;
                        return;
                    }
                    trkData = json;
                    if (full) {
                        document.getElementById('trkIdship').textContent = json.idship;
                        document.getElementById('trkNopol').value = json.nopol || '';
                        document.getElementById('trkContno').value = json.contno || '';
                        document.getElementById('trkEca').value = json.eca ? String(json.eca).slice(0, 10) : '';
                    }
                    applyKind();
                    renderMembers();
                    document.getElementById('btnTruckSave').disabled = false;
                    trkCands = json.candidates || [];
                    document.getElementById('trkTotal').textContent = '· ' + trkCands.length + ' SP';
                    if (!trkCands.length) {
                        body.innerHTML = stateRow(`<i class="bi bi-inbox me-1"></i> Tidak ada SP ${isLcl() ? 'LCL' : 'container ' + esc(trkData.type || '')} lain yang cocok. Cari dengan ID shipment / PO / buyer.`);
                        updateCount();
                        return;
                    }
                    const closed = !!json.closed;
                    body.innerHTML = trkCands.map((r, i) => {
                        const blocked = r.blocked || (closed ? `${isLcl() ? 'Truk' : 'Container'} ini tidak bisa ditambah SP` : '');
                        return `
                        <tr class="trk-row ${blocked ? 'is-blocked' : ''}" ${blocked ? `title="${esc(blocked)}"` : ''}>
                            <td class="text-center"><input type="checkbox" class="form-check-input trk-chk" data-i="${i}" ${blocked ? 'disabled' : ''} ${!blocked && keep.has(r.exportpk) ? 'checked' : ''}></td>
                            <td><div class="trk-id">${esc(r.idship)}</div>${blocked ? `<span class="trk-tag trk-tag-warn"><i class="bi bi-slash-circle"></i> ${esc(blocked)}</span>` : ''}</td>
                            <td>${esc(r.buyer || '-')}<div class="trk-small">PIC ${esc(r.pic || '-')}</div></td>
                            <td><div class="trk-po" title="${esc(r.POno)}">${esc(r.POno || '-')}</div></td>
                            <td>${esc(fmtDate(r.eca))}<div class="trk-small">${isLcl() ? esc(r.nopol || 'plat belum diisi') : esc(r.contno || 'no. container belum diisi')}</div></td>
                        </tr>`;
                    }).join('');
                    updateCount();
                } catch (e) {
                    body.innerHTML = stateRow('Terjadi kesalahan jaringan.', 'text-danger');
                }
            }

            async function post(url, payload) {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify(payload),
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || json.success === false) {
                    throw new Error(json.message || (json.errors ? Object.values(json.errors).flat().join(' ') : 'Gagal menyimpan.'));
                }
                return json;
            }

            async function save() {
                const rows = selected();
                const lcl = isLcl();
                const nopol = document.getElementById('trkNopol').value.trim();
                const contno = document.getElementById('trkContno').value.replace(/\s+/g, '').toUpperCase();
                const eca = document.getElementById('trkEca').value;
                showError('');
                if (lcl && (!nopol || !eca)) return showError('Isi plat truk dan ECA.');
                if (!lcl && (!contno || !eca)) return showError('Isi no. container dan ECA.');
                if (!rows.length && trkData.members.length < 2) return showError(`Pilih minimal 1 SP lain untuk disatukan dalam ${noun()} ini.`);
                const all = trkData.members.map(m => m.idship).concat(rows.map(r => r.idship));
                const ok = await appConfirm(
                    `${all.join(', ')} akan menjadi satu ${noun()}${lcl ? '' : ' ' + (trkData.type || '')}.\n\n`
                    + (lcl ? `• Plat semua SP: ${nopol.toUpperCase()}\n` : `• No. container semua SP: ${contno}\n`)
                    + `• ECA semua SP: ${fmtDate(eca)}\n`
                    + (trkData.filled && rows.length ? `• Data ${noun()} yang sudah diisi security (jam tiba, foto, checklist) ikut tersalin ke SP baru\n` : '')
                    + (trkData.late && rows.length ? `• SUSULAN: ${trkData.late} SP baru ikut tercatat ${trkData.departed ? 'sudah keluar (jam keluar, seal)' : 'tersegel'} bersama ${noun()} ini. Pastikan barangnya memang ikut ${noun()} ini.\n` : '')
                    + `\nLanjutkan?`, { type: 'question', title: `Simpan satu ${noun()}?`, okText: 'Ya, simpan' });
                if (!ok) return;
                const btn = document.getElementById('btnTruckSave');
                const spin = document.getElementById('trkSpin');
                btn.disabled = true;
                spin.classList.remove('d-none');
                try {
                    const json = await post('{{ route('export.truck.save') }}', {
                        exportpk: trkExportpk, members: rows.map(r => r.exportpk), nopol: lcl ? nopol : '', contno: lcl ? '' : contno, contdate: eca,
                    });
                    bootstrap.Modal.getInstance(document.getElementById('modalTruck')).hide();
                    showToast(json.message, 'success');
                    reloadSpGrid();
                } catch (e) {
                    showError(e.message);
                } finally {
                    btn.disabled = false;
                    spin.classList.add('d-none');
                }
            }

            async function release(exportpk, label, btn) {
                showError('');
                const n = noun();
                const out = trkData && trkData.departed;
                const ok = await appConfirm(`Lepas ${label} dari ${n} ini?\n\nData ${n} yang tersalin ke ${label} (jam tiba, foto, checklist, dst.) dikosongkan, dan ${label} kembali menjadi ${n} sendiri.`
                    + (out ? `\n\n${n.charAt(0).toUpperCase() + n.slice(1)} ini sudah keluar MIF: hanya untuk SP yang barangnya tidak ikut (batal muat / salah gabung). Pelat / no. container ${label} dikosongkan, isi ${n} baru sesudahnya.` : ''),
                    { type: 'warning', title: `Lepas dari ${n}?`, okText: 'Ya, lepas' });
                if (!ok) return;
                btn.disabled = true;
                try {
                    const json = await post('{{ route('export.truck.release') }}', { exportpk: exportpk });
                    showToast(json.message, 'success');
                    reloadSpGrid();
                    // SP yang sedang dibuka dilepas: modal tetap untuk SP ini (sekarang truk sendiri)
                    await load(true);
                } catch (e) {
                    btn.disabled = false;
                    showError(e.message);
                }
            }

            // panggil dari menu row: openTruckModal(exportpk)
            window.openTruckModal = function(exportpk) {
                ensureModal();
                trkExportpk = exportpk;
                trkCands = [];
                trkData = { members: [] };
                document.getElementById('trkContno').value = '';
                document.getElementById('trkIdship').textContent = 'SP' + String(exportpk).padStart(4, '0');
                document.getElementById('trkSearch').value = '';
                document.getElementById('trkMembers').innerHTML = '';
                document.getElementById('trkBody').innerHTML = '';
                const note = document.getElementById('trkNote');
                note.className = 'trk-note';
                note.innerHTML = '<i class="bi bi-info-circle me-1"></i>Memuat...';
                showError('');
                updateCount();
                const el = document.getElementById('modalTruck');
                (bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el)).show();
                load(true);
            };
        })();

        // sinkron buyer dari data MD: skripnya di modal/modalContainer (dipakai index & detail_ship)
    </script>
    @include('menu.exim-export.shipplan.modal.modalPackingListPdfJs')
@endsection

@section('content')
    <div class="main-wrapper min-vh-100">
        <div class="container-fluid">
            <div class="sp-page ps-2 pt-3">

                {{-- ================= HEADER ================= --}}
                <div class="sp-page-header align-items-center">
                    <div class="sp-title-wrap">
                        <h4 class="sp-title">Shipment Plan</h4>
                        {{-- kalender ETA container (sama dengan kalender Security Gate), modal layar penuh --}}
                        <button type="button" class="sp-cal-btn" onclick="openEtaCalendar()" title="Kalender ETA container" aria-label="Kalender ETA container">
                            <i class="bi bi-calendar3"></i>
                        </button>
                        {{-- live stuffing: layar TV stuffing Packing List (progres per gudang / pintu, realtime), tab baru --}}
                        <a href="{{ rtrim(config('services.packing.url'), '/') }}/tv/stuffing" target="_blank" rel="noopener" class="sp-cal-btn sp-live-btn" title="Live stuffing per gudang / pintu (layar TV Packing List, tab baru)">
                            <span class="sp-live-dot" aria-hidden="true"></span> Live stuffing
                        </a>
                    </div>
                    <div class="modal fade" id="modalEtaCalendar" tabindex="-1" aria-labelledby="modalEtaCalendarTitle" aria-hidden="true">
                        <div class="modal-dialog modal-fullscreen">
                            <div class="modal-content">
                                <div class="sp-cal-head">
                                    <h5 class="m-0" id="modalEtaCalendarTitle"><i class="bi bi-calendar3 me-2"></i>Kalender ETA Container</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <iframe id="etaCalendarFrame" class="sp-cal-frame" title="Kalender ETA container"
                                    data-src="{{ route('security.gate.calendar', ['embed' => 'exim']) }}"></iframe>
                            </div>
                        </div>
                    </div>
                    @if ((int) Session::get('userpk', 0) !== 18)
                    <button type="button" class="btn-create-container" onclick="openPackingPlanModal();">
                        <span class="cc-icon-wrap">
                            <i class="bi bi-box-seam cc-icon-box"></i>
                            <i class="bi bi-plus-circle-fill cc-icon-plus"></i>
                        </span>
                        <span class="cc-text">
                            <span class="cc-title">Create Shipment Plan</span>
                            <span class="cc-subtitle">Mulai loading baru.</span>
                        </span>
                        <i class="bi bi-arrow-right cc-arrow"></i>
                    </button>
                    @endif
                </div>

                {{-- ================= RINGKASAN (ShipplanController::getExportStats, semua shipment sesuai filter toolbar) =================
                     Tiga kelompok: Ringkasan (SP aktif, total qty), Muat & posisi truk, Tidak aktif. Klik kartu = filter daftar
                     di bawah (card): SP Aktif = bawaan, Belum ada carton, Belum di-load, Di area MIF, Sudah keluar, Satu truk / container,
                     Cancel, Gabung PO; klik lagi kartu yang aktif = kembali ke SP Aktif.
                     Di area MIF & Sudah keluar menampilkan jumlah truk / container (seperti Security), filternya tetap SP. Pilihan disimpan per browser (spCard). --}}
                <div class="sp-stats is-loading" id="spStats" role="group" aria-label="Ringkasan & filter shipment plan" aria-busy="true">
                    <section class="sp-stats-group sp-stats-group--main">
                        <h3 class="sp-stats-title">Ringkasan<span class="sp-stats-loading" role="status"><span class="spinner-border" aria-hidden="true"></span>Memuat data…</span></h3>
                        <div class="sp-stats-grid">
                            <button type="button" class="sp-stat-card sp-tone-blue" data-sp-card="" aria-pressed="false" title="Klik untuk menampilkan semua SP aktif (tampilan bawaan)">
                                <span class="sp-stat-top"><i class="bi bi-clipboard-data"></i><span class="sp-stat-label">SP Aktif</span><i class="bi bi-funnel-fill sp-stat-on" aria-hidden="true"></i></span>
                                <span class="sp-stat-value"><span id="statTotalPlan">–</span> <small>SP</small></span>
                                <span class="sp-stat-hint">Tanpa cancel &amp; gabung PO</span>
                            </button>
                            <div class="sp-stat-card sp-stat-card--static sp-tone-green">
                                <span class="sp-stat-top"><i class="bi bi-graph-up"></i><span class="sp-stat-label">Total Qty</span></span>
                                <span class="sp-stat-value"><span id="statTotalQty">–</span> <small>pcs</small></span>
                                <span class="sp-stat-hint">Qty order SP aktif</span>
                            </div>
                        </div>
                    </section>
                    <section class="sp-stats-group sp-stats-group--off">
                        <h3 class="sp-stats-title">Tidak aktif</h3>
                        <div class="sp-stats-grid">
                            <button type="button" class="sp-stat-card sp-tone-red" data-sp-card="cancel" aria-pressed="false" title="SP yang di-cancel (bukan karena Gabung Shipment)">
                                <span class="sp-stat-top"><i class="bi bi-x-octagon"></i><span class="sp-stat-label">Cancel</span><i class="bi bi-funnel-fill sp-stat-on" aria-hidden="true"></i></span>
                                <span class="sp-stat-value"><span id="statCancel">–</span> <small>SP</small></span>
                                <span class="sp-stat-hint">SP dibatalkan</span>
                            </button>
                            <button type="button" class="sp-stat-card sp-tone-purple" data-sp-card="gabung" aria-pressed="false" title="SP asal yang PO / OP-nya sudah dipindah ke SP lain lewat Gabung Shipment (otomatis Cancel, catatan &quot;Digabung ke SPxxxx&quot;)">
                                <span class="sp-stat-top"><i class="bi bi-intersect"></i><span class="sp-stat-label">Gabung PO</span><i class="bi bi-funnel-fill sp-stat-on" aria-hidden="true"></i></span>
                                <span class="sp-stat-value"><span id="statGabung">–</span> <small>SP</small></span>
                                <span class="sp-stat-hint">PO dipindah ke SP lain</span>
                            </button>
                        </div>
                    </section>
                    <section class="sp-stats-group sp-stats-group--flow">
                        <h3 class="sp-stats-title">Muat &amp; posisi truk / container <span>klik kartu untuk filter</span></h3>
                        <div class="sp-stats-grid">
                            <button type="button" class="sp-stat-card sp-tone-rose" data-sp-card="kosong" aria-pressed="false" title="SP aktif yang belum punya carton packing list sama sekali (0 carton dari finishing)">
                                <span class="sp-stat-top"><i class="bi bi-inbox"></i><span class="sp-stat-label">Belum ada carton</span><i class="bi bi-funnel-fill sp-stat-on" aria-hidden="true"></i></span>
                                <span class="sp-stat-value"><span id="statKosong">–</span> <small>SP</small></span>
                                <span class="sp-stat-hint">0 carton packing list</span>
                            </button>
                            <button type="button" class="sp-stat-card sp-tone-orange" data-sp-card="belum" aria-pressed="false" title="SP aktif yang masih punya carton plan finishing belum di-load ke truk / container">
                                <span class="sp-stat-top"><i class="bi bi-box-seam"></i><span class="sp-stat-label">Belum di&#8209;load</span><i class="bi bi-funnel-fill sp-stat-on" aria-hidden="true"></i></span>
                                <span class="sp-stat-value"><span id="statBelum">–</span> <small>SP</small></span>
                                <span class="sp-stat-hint">Ada carton belum dimuat</span>
                            </button>
                            <button type="button" class="sp-stat-card sp-tone-indigo" data-sp-card="area" aria-pressed="false" title="Jumlah truk / container yang sudah tiba (gate in / jam tiba dicatat) dan belum keluar pabrik, sama dengan Di area MIF di Security. Klik untuk menampilkan SP-nya.">
                                <span class="sp-stat-top"><i class="bi bi-geo-alt"></i><span class="sp-stat-label">Di area MIF</span><i class="bi bi-funnel-fill sp-stat-on" aria-hidden="true"></i></span>
                                <span class="sp-stat-value"><span id="statArea">–</span> <small>truk / cont</small></span>
                                <span class="sp-stat-hint">Sudah tiba, belum keluar</span>
                            </button>
                            <button type="button" class="sp-stat-card sp-tone-gray" data-sp-card="keluar" aria-pressed="false" title="Jumlah truk / container yang sudah keluar pabrik (gate out tercatat atau dianggap keluar), sama dengan Sudah keluar di Security. Klik untuk menampilkan SP-nya.">
                                <span class="sp-stat-top"><i class="bi bi-box-arrow-right"></i><span class="sp-stat-label">Sudah keluar</span><i class="bi bi-funnel-fill sp-stat-on" aria-hidden="true"></i></span>
                                <span class="sp-stat-value"><span id="statKeluar">–</span> <small>truk / cont</small></span>
                                <span class="sp-stat-hint">Gate out / dianggap keluar</span>
                            </button>
                            <button type="button" class="sp-stat-card sp-tone-teal" data-sp-card="truk" aria-pressed="false" title="SP aktif yang dimuat bersama SP lain dalam satu truk LCL / container gabungan">
                                <span class="sp-stat-top"><i class="bi bi-truck"></i><span class="sp-stat-label">Satu truk / container</span><i class="bi bi-funnel-fill sp-stat-on" aria-hidden="true"></i></span>
                                <span class="sp-stat-value"><span id="statTruk">–</span> <small>SP</small></span>
                                <span class="sp-stat-hint">Dimuat bersama SP lain</span>
                            </button>
                        </div>
                    </section>
                </div>

                {{-- ================= TOOLBAR ================= --}}
                <div class="sp-toolbar justify-content-between">
                    <div class="sp-filters">
                        <div class="sp-search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="spSearch" placeholder="Cari ID Shipplan / Order No / PO / Peb No / vessname..."
                                onkeyup="onSpSearch()">
                        </div>

                        <div class="ps-2">
                            <input class="easyui-combobox sp-filter-select-cbb ps-2" name="spFilterBuyer" id="spFilterBuyer"
                                style="width:150px;"
                                data-options="
                                valueField:'byrnm',
                                textField:'byrnm',
                                url:'{{ route('getByr') }}',
                                method:'get',
                                prompt:'Pilih Buyer',
                                panelHeight:'auto',
                                panelMaxHeight:200,
                                onChange:onSpSearch
                            ">
                        </div>

                        <div class="ps-2">
                            <input class="easyui-combobox sp-filter-select-cbb" name="spFilterVassal" id="spFilterVassal"
                                style="width:135px;"
                                data-options="
                                valueField:'vassalpk',
                                textField:'typenm',
                                url:'{{ route('getVassal') }}',
                                method:'get',
                                prompt:'Shipment Method',
                                panelHeight:'auto',
                                panelMaxHeight:200,
                                onChange:onSpSearch
                            ">
                        </div>

                        <div class="ps-2">
                            <input id="filterday" name="filterday" class="easyui-combobox sp-filter-select-cbb"
                                editable="false" singleSelect="true"
                                data-options="valueField:'value', textField:'text', url:'{{ route('filterday') }}', prompt:'Buyer Ex-Factory', panelHeight:'auto', onChange:onSpSearch"
                                method="get" style="width:125px;">
                        </div>
                        <div class="ps-2">
                            {{-- filter kolom ECA (export.contdate), pilihan rentang sama dengan Ex-Factory --}}
                            <input id="filterdayEca" name="filterdayEca" class="easyui-combobox sp-filter-select-cbb"
                                editable="false" singleSelect="true"
                                data-options="valueField:'value', textField:'text', url:'{{ route('filterday') }}', prompt:'ECA', panelHeight:'auto', onChange:onSpSearch"
                                method="get" style="width:125px;">
                        </div>
                        <div class="ps-2">
                            <select class="easyui-combobox sp-filter-select-cbb" name="spFilterStatus" id="spFilterStatus"
                                style="width:125px;"
                                data-options="
                                prompt:'Status',
                                panelHeight:'auto',
                                panelMaxHeight:200,
                                onChange:onSpSearch
                            ">
                                <option value=""></option>
                                <option value="1">First Plan</option>
                                <option value="2">Forwarder Confirm</option>
                                <option value="3">Complete</option>
                                <option value="5">Cont Leave</option>
                                <option value="4">Cancel Shipment</option>
                                <option value="6">Gabung Shipment</option>
                            </select>
                        </div>

                    </div>

                    {{-- aksi selalu satu kelompok di kanan: muat ulang, export, urutkan --}}
                    <div class="sp-toolbar__actions">
                        <button type="button" class="sp-refresh-btn" onclick="reloadSpGrid()" title="Muat ulang">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                        <button type="button" class="sp-refresh-btn" onclick="exportSpExcel()"
                            title="Export List Shipment Plan">
                            <img src="{{ asset('public/css/images/iconExcel.png') }}" alt="Export Excel">
                        </button>

                        <!-- SORT -->
                        <div class="sp-sort dropdown">
                            <input type="hidden" id="sortlistByDate" name="sortlistByDate" value="11" readonly>
                            <button type="button" class="sp-sort-btn" data-bs-toggle="dropdown" data-bs-offset="0,8"
                                aria-expanded="false">
                                <i class="bi bi-arrow-down-up"></i>
                                <span id="spSortLabel">Newest entry</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end sp-sort-menu">
                                <li>
                                    <a class="sp-sort-item active" href="javascript:void(0)" data-sort="11" onclick="sortlistByDate(11)">
                                        <span class="sp-sort-title">Newest entry</span>
                                        <span class="sp-sort-desc">Shipment plans created most recently first</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="sp-sort-item" href="javascript:void(0)" data-sort="12" onclick="sortlistByDate(12)">
                                        <span class="sp-sort-title">Oldest entry</span>
                                        <span class="sp-sort-desc">Shipment plans created earliest first</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="sp-sort-item" href="javascript:void(0)" data-sort="13" onclick="sortlistByDate(13)">
                                        <span class="sp-sort-title">Earliest closing due</span>
                                        <span class="sp-sort-desc">Earliest container closing across the PO's plans</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="sp-sort-item" href="javascript:void(0)" data-sort="14" onclick="sortlistByDate(14)">
                                        <span class="sp-sort-title">Earliest ECA</span>
                                        <span class="sp-sort-desc">Earliest container arrival date across the plan</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="sp-sort-item" href="javascript:void(0)" data-sort="15" onclick="sortlistByDate(15)">
                                        <span class="sp-sort-title">Most container</span>
                                        <span class="sp-sort-desc">Plans with the most containers first</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                {{-- ================= DATAGRID (skin: card list) ================= --}}
                <div class="sp-grid-wrap">
                    <table id="dgShipmentPlan">
                    </table>
                </div>

                <div id="spActionMenu" class="sp-action-menu">
                    <button type="button" class="sp-action-item" onclick="onActionClick('view')">
                        <i class="bi bi-eye"></i> View Details
                    </button>
                    <button type="button" class="sp-action-item" onclick="onActionClick('export_excel')">
                        <i class="bi bi-file-earmark-spreadsheet"></i> Export Packing List
                    </button>
                    <button type="button" class="sp-action-item" onclick="onActionClick('export_clp')">
                        <i class="bi bi-file-earmark-spreadsheet"></i> Export CLP
                    </button>
                    <button type="button" class="sp-action-item" onclick="onActionClick('export_si')"">
                        <i class="bi bi-file-earmark-richtext"></i> Shipping Instruction
                    </button>
                    <button type="button" id="menu_add_pono" class="sp-action-item" onclick="onActionClick('add_pono')">
                        <i class="bi bi-plus-square"></i> Add PO Number
                    </button>
                    {{-- gabung shipment lain ke shipment ini: PO pindah, carton shipment asal di-unload, shipment asal Cancel --}}
                    <button type="button" id="menu_merge" class="sp-action-item" onclick="onActionClick('merge')">
                        <i class="bi bi-intersect"></i> Gabung PO
                    </button>
                    {{-- beberapa SP dalam satu truk LCL / satu container (security isi data sekali); khusus Manager EXIM --}}
                    @if (\App\Services\ShipplanAccess::isManager())
                        <button type="button" id="menu_truck" class="sp-action-item" onclick="onActionClick('truck')">
                            <i class="bi bi-truck"></i> Gabung SP
                        </button>
                    @endif
                    {{-- muncul kalau stuffing 100% (toggleActionMenu); carton -> status 7, PO selesai -> po.sts 1 --}}
                    <button type="button" id="menu_set_complete" class="sp-action-item d-none" onclick="onActionClick('set_complete')">
                        <i class="bi bi-check2-circle"></i> Set Complete Shipment
                    </button>
                    {{-- barang yang sudah dikirim dikembalikan: carton 7 -> 6, po.sts 1 -> 0, segel container dikosongkan --}}
                    <button type="button" id="menu_uncomplete" class="sp-action-item d-none" onclick="onActionClick('uncomplete')">
                        <i class="bi bi-arrow-counterclockwise"></i> Uncomplete Shipment
                    </button>
                    <button type="button" id="menu_publish" class="sp-action-item" onclick="onActionClick('publish')">
                        <i class="bi bi-send-check"></i> Publish
                    </button>
                    <button type="button" id="menu_unpublish" class="sp-action-item d-none"
                        onclick="onActionClick('unpublish')">
                        <i class="bi bi-eye-slash"></i> Unpublish
                    </button>
                    <button type="button" id="unlocked" class="sp-action-item d-none" onclick="onActionClick('lock')">
                        <i class="bi bi-unlock"></i> Lock Shipment
                    </button>
                    <button type="button" id="locked" class="sp-action-item sp-action-disabled d-none">
                        <i class="bi bi-lock"></i> Locked
                    </button>
                    <button type="button" id="complete_shipment" class="sp-action-item d-none"
                        onclick="onActionClick('complete_shipment')">
                        <i class="bi bi-truck"></i> Complete Shipment
                    </button>
                    <div class="sp-action-divider"></div>
                    <button type="button" id="remove" class="sp-action-item sp-action-danger"
                        onclick="onActionClick('remove')">
                        <i class="bi bi-exclamation-octagon-fill"></i> Cancel Shipment
                    </button>
                    <button type="button" id="cancelled" class="sp-action-item sp-action-disabled d-none">
                        <i class="bi bi-x-octagon-fill"></i> Cancelled
                    </button>
                </div>

                <!-- Toaster -->
                <div class="toast-container position-fixed bottom-0 start-0 p-3" style="z-index: 1080;">
                    <div id="ldToast" class="toast ld-toast" role="alert" aria-live="assertive" aria-atomic="true">
                        <div class="ld-toast-body">
                            <span class="ld-toast-icon"><i class="bi bi-check-lg"></i></span>
                            <div class="ld-toast-text">
                                <div class="ld-toast-title">Success</div>
                                <div class="ld-toast-message" id="ldToastMessage">
                                </div>
                            </div>
                            <button type="button" class="ld-toast-close" data-bs-dismiss="toast" aria-label="Close">
                                <i class="bi bi-x"></i>
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- menu header -->
    <div class="header d-flex p-4 justify-content-between align-items-center w-100 d-none" id="myHeader2" style="">
        <div id="count2" class="d-none"></div>
        <div class="d-flex gap-4">
            <div class="delete" id="del_po" style="width:auto;display:none;">
                <a href="javascript:void(0)" plain="true" onclick="delete_checked_po();"
                    style="color: #FFFFFF; text-decoration: none;">
                    <i class="bi bi-trash"></i> Delete PO
                </a>
            </div>
            <div class="delete" id="set_peb" style="width:auto;display:none;">
                <a href="javascript:void(0)" plain="true" onclick="set_peb();"
                    style="color: #FFFFFF; text-decoration: none;">
                    Input PEB
                </a>
            </div>
            <div class="delete" id="set_inv" style="width:auto;display:none;">
                <a href="javascript:void(0)" plain="true" onclick="set_inv();"
                    style="color: #FFFFFF; text-decoration: none;">
                    Create Invoice
                </a>
            </div>
            <div class="delete" id="mclose" style="width:auto;">
                <a href="javascript:void(0)" plain="true" onclick="close_menu()"
                    style="color: #FFFFFF; text-decoration: none;"> Close menu
                </a>
            </div>
        </div>
    </div>


    @include('menu.exim-export.shipplan.modal.modalPackingPlan')
    @include('menu.exim-export.shipplan.modal.modalTruckArrived')
    @include('menu.exim-export.shipplan.modal.modalContainer')
    @include('menu.exim-export.shipplan.modal.modalPackingListPdf')
@endsection
