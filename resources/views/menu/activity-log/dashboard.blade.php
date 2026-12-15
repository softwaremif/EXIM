{{-- Dashboard aktivitas user EXIM (khusus IT, guserpk 34). Tampilan mengikuti Dashboard aktivitas Packing List.
     Data: ActivityDashboardController (activity_logs: proses Export, Import & Security, login / logout). --}}
@extends('layout.main')

@section('css_custom')
    <style>
        /* Dashboard monitoring aktivitas -- warna seri modul memakai palet
           kategori tervalidasi (urutan tetap, lihat DB_MODULE_COLORS di JS). */
        .db {
            --ink: #18181b;
            --ink-2: #3f3f46;
            --muted: #71717a;
            --faint: #a1a1aa;
            --line: #e4e4e7;
            --line-2: #f4f4f5;
            --surface: #fff;
            --bg: #f4f4f5;
            --good: #0ca30c;
            --critical: #d03b3b;
            --warning: #b45309;

            background: var(--bg);
            color: var(--ink);
            font-size: 13px;
            font-variant-numeric: tabular-nums;
            padding: 14px;
            min-height: calc(100vh - 80px);
        }

        .db-tabs {
            display: inline-flex;
            gap: 2px;
            border-bottom: 1px solid var(--line);
            margin-bottom: 12px;
        }

        .db-tabs a {
            padding: 6px 12px 8px;
            font-size: 13px;
            color: var(--muted);
            text-decoration: none;
            border-bottom: 2px solid transparent;
            margin-bottom: -1px;
        }

        .db-tabs a.active {
            color: var(--ink);
            border-bottom-color: var(--ink);
            font-weight: 600;
        }

        .db-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .db-toolbar h1 {
            font-size: 18px;
            font-weight: 650;
            margin: 0;
            letter-spacing: -.01em;
        }

        .db-toolbar .sub {
            font-size: 12px;
            color: var(--muted);
        }

        .db-controls {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .db-seg {
            display: inline-flex;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 9px;
            padding: 3px;
            gap: 2px;
        }

        .db-seg button {
            border: 0;
            background: none;
            border-radius: 7px;
            padding: 4px 12px;
            font-size: 12.5px;
            color: var(--ink-2);
        }

        .db-seg button.active {
            background: var(--ink);
            color: #fff;
        }

        .db-btn {
            height: 32px;
            border: 1px solid var(--line);
            background: var(--surface);
            border-radius: 8px;
            padding: 0 10px;
            font-size: 12.5px;
            color: var(--ink-2);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .db-btn:hover {
            background: var(--line-2);
        }

        /* Pemilih periode (daterangepicker, sama dgn Log Activity & dashboard FG/Stuffing) */
        .db-range {
            cursor: pointer;
            white-space: nowrap;
            color: var(--ink);
        }

        .db-range #dbRangeText {
            max-width: 240px;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .db-live {
            font-size: 12px;
            color: var(--muted);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .db-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 10px;
            min-width: 0;
        }

        .db-card-head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
            padding: 12px 14px 0;
        }

        .db-card-head h2 {
            font-size: 13.5px;
            font-weight: 600;
            margin: 0;
        }

        .db-card-head .hint {
            font-size: 11.5px;
            color: var(--muted);
        }

        .db-card-body {
            padding: 10px 14px 14px;
        }

        /* KPI */
        .db-kpis {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            margin-bottom: 12px;
            overflow: hidden;
        }

        .db-kpi {
            padding: 12px 14px;
            border-right: 1px solid var(--line);
            min-width: 0;
        }

        .db-kpi:last-child {
            border-right: 0;
        }

        .db-kpi .k-label {
            font-size: 12px;
            color: var(--muted);
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .db-kpi .k-val {
            font-size: 24px;
            font-weight: 650;
            letter-spacing: -.02em;
            line-height: 1.25;
            margin-top: 2px;
        }

        .db-kpi .k-delta {
            font-size: 11.5px;
            color: var(--muted);
            white-space: nowrap;
        }

        .db-kpi .k-delta i {
            font-size: 10px;
            margin-right: 2px;
        }

        .db-kpi .k-delta .good {
            color: var(--good);
        }

        .db-kpi .k-delta .bad {
            color: var(--critical);
        }

        /* Grid */
        .db-grid {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 12px;
        }

        .db-span-8 { grid-column: span 8; }
        .db-span-7 { grid-column: span 7; }
        .db-span-6 { grid-column: span 6; }
        .db-span-5 { grid-column: span 5; }
        .db-span-4 { grid-column: span 4; }
        .db-span-12 { grid-column: span 12; }

        .db-chart {
            position: relative;
            height: 280px;
        }

        .db-chart.short {
            height: 220px;
        }

        .db-chart.hours {
            height: 190px;
        }

        /* Legend (selalu ada utk >= 2 seri) */
        .db-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 4px 14px;
            font-size: 12px;
            color: var(--ink-2);
            padding: 8px 14px 0;
        }

        .db-legend span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .db-legend i {
            width: 10px;
            height: 10px;
            border-radius: 2px;
        }

        /* Bar per modul (HTML) */
        .db-modrow {
            display: grid;
            grid-template-columns: 140px minmax(0, 1fr) 56px;
            align-items: center;
            gap: 10px;
            padding: 5px 0;
            font-size: 12.5px;
        }

        .db-modrow .bar {
            height: 10px;
            background: var(--line-2);
            border-radius: 4px;
            overflow: hidden;
        }

        .db-modrow .bar span {
            display: block;
            height: 100%;
            border-radius: 0 4px 4px 0;
        }

        .db-modrow .n {
            text-align: right;
            font-weight: 600;
        }

        .db-modrow .lbl {
            display: flex;
            align-items: center;
            gap: 7px;
            min-width: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .db-modrow .lbl i {
            width: 10px;
            height: 10px;
            border-radius: 2px;
            flex-shrink: 0;
        }

        /* Tabel */
        .db-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
        }

        .db-table th {
            font-size: 11.5px;
            font-weight: 500;
            color: var(--muted);
            text-align: left;
            padding: 7px 8px;
            border-bottom: 1px solid var(--line);
            white-space: nowrap;
            background: #fafafa;
            position: sticky;
            top: 0;
        }

        .db-table td {
            padding: 7px 8px;
            border-bottom: 1px solid var(--line-2);
            vertical-align: middle;
        }

        .db-table .num {
            text-align: right;
            white-space: nowrap;
        }

        .db-scroll {
            max-height: 360px;
            overflow: auto;
            scrollbar-width: thin;
        }

        .db-mix {
            display: flex;
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
            background: var(--line-2);
            gap: 2px;
            min-width: 120px;
        }

        .db-mix span {
            height: 100%;
        }

        .db-user {
            font-weight: 600;
            white-space: nowrap;
        }

        .db-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11.5px;
            color: var(--ink-2);
            white-space: nowrap;
        }

        .db-tag i {
            width: 8px;
            height: 8px;
            border-radius: 2px;
        }

        /* Perbandingan factory */
        .db-fac {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .db-fac-col {
            border: 1px solid var(--line);
            border-radius: 9px;
            padding: 12px;
            min-width: 0;
        }

        .db-fac-col h3 {
            font-size: 13px;
            font-weight: 650;
            margin: 0 0 8px;
            display: flex;
            justify-content: space-between;
            align-items: baseline;
        }

        .db-fac-col h3 span {
            font-size: 11.5px;
            color: var(--muted);
            font-weight: 400;
        }

        .db-fac-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 6px;
            margin-bottom: 10px;
        }

        .db-fac-stats div {
            font-size: 11px;
            color: var(--muted);
        }

        .db-fac-stats strong {
            display: block;
            font-size: 16px;
            color: var(--ink);
            font-weight: 650;
        }

        .db-fac-share {
            display: flex;
            height: 10px;
            border-radius: 4px;
            overflow: hidden;
            gap: 2px;
            margin: 2px 0 10px;
        }

        .db-mif {
            display: inline-block;
            font-size: 10.5px;
            font-weight: 600;
            color: var(--ink-2);
            border: 1px solid var(--line);
            border-radius: 4px;
            padding: 0 5px;
            white-space: nowrap;
        }

        /* Feed */
        .db-feed-item {
            display: grid;
            grid-template-columns: 16px minmax(0, 1fr);
            gap: 8px;
            padding: 8px 0;
            border-bottom: 1px solid var(--line-2);
            font-size: 12.5px;
        }

        .db-feed-item:last-child {
            border-bottom: 0;
        }

        .db-feed-item > i {
            margin-top: 3px;
            font-size: 11px;
            color: var(--faint);
        }

        .db-feed-item.is-bad > i {
            color: var(--critical);
        }

        .db-feed-item .f-top {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }

        .db-feed-item .f-meta {
            font-size: 11.5px;
            color: var(--muted);
        }

        .db-feed-item .f-desc {
            color: var(--ink-2);
            margin-top: 2px;
            line-height: 1.5;
            word-break: break-word;
        }

        .db-feed-item .f-desc b { color: var(--ink); font-weight: 600; }
        .db-feed-item .f-desc.clamp { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        .db-feed-item .f-more { border: 0; background: none; padding: 0; font-size: 11.5px; color: #2563eb; }
        .db-feed-item.is-bad .f-desc { background: rgba(254, 242, 242, .7); border-left: 3px solid rgba(208, 59, 59, .55); border-radius: 0 8px 8px 0; padding: 6px 9px; margin: 5px 0 4px; }
        .db-feed-item .f-meta + .f-meta { margin-top: 2px; }
        .db-feed .db-scroll, #dbProblems, #dbFeed { max-height: 440px; }

        .db-feed-item.is-new {
            animation: dbNew 2.5s ease;
        }

        @keyframes dbNew {
            0%, 30% { background: #eff6ff; }
            100% { background: transparent; }
        }

        .db-status {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11.5px;
            font-weight: 500;
            white-space: nowrap;
            color: var(--critical);
        }

        .db-empty {
            padding: 26px 0;
            text-align: center;
            color: var(--faint);
            font-size: 12.5px;
        }

        .db-toggle-table {
            border: 0;
            background: none;
            font-size: 11.5px;
            color: var(--accent, #2563eb);
            padding: 0;
        }

        .db-loading {
            opacity: .55;
            transition: opacity .2s ease;
        }

        /* ===== Tema glassy (panel kaca di atas latar gradasi) ===== */
        .db {
            --glass: rgba(255, 255, 255, .58);
            --glass-strong: rgba(255, 255, 255, .86);
            --glass-line: rgba(255, 255, 255, .78);
            --mif1: #2563eb;
            --mif2: #ea580c;
            position: relative;
            isolation: isolate;
            background: linear-gradient(135deg, #e8eefc 0%, #f4f6fb 38%, #eaf7fb 70%, #fdf1e7 100%);
        }
        .db::before, .db::after {
            content: '';
            position: fixed;
            z-index: -1;
            width: 560px;
            height: 560px;
            border-radius: 50%;
            filter: blur(110px);
            opacity: .38;
            pointer-events: none;
        }
        .db::before { background: #93b4fd; top: 40px; left: -160px; }
        .db::after { background: #fdba8c; bottom: -180px; right: -140px; }
        .db-card {
            background: var(--glass);
            -webkit-backdrop-filter: blur(18px) saturate(160%);
            backdrop-filter: blur(18px) saturate(160%);
            border: 1px solid var(--glass-line);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(30, 41, 79, .07), inset 0 1px 0 rgba(255, 255, 255, .65);
        }
        .db-card-head { padding: 14px 16px 0; }
        .db-card-body { padding: 12px 16px 16px; }
        .db-kpi { border-right-color: rgba(148, 163, 184, .22) !important; border-bottom-color: rgba(148, 163, 184, .22) !important; }
        .db-seg, .db-btn {
            background: rgba(255, 255, 255, .6);
            -webkit-backdrop-filter: blur(10px);
            backdrop-filter: blur(10px);
            border-color: var(--glass-line);
            box-shadow: 0 2px 8px rgba(30, 41, 79, .05);
        }
        .db-btn:hover { background: rgba(255, 255, 255, .85); }
        .db-seg button.active { background: #0f172a; box-shadow: 0 2px 6px rgba(15, 23, 42, .25); }
        .db-tabs { border-bottom-color: rgba(148, 163, 184, .3); }

        /* Panel factory */
        .db-fac.single { grid-template-columns: minmax(0, 1fr); }
        .db-fac.single .db-fac-mods { columns: 2; column-gap: 28px; }
        .db-fac.single .db-fac-mods .db-modrow { break-inside: avoid; }
        .db-fac-col {
            --acc: #71717a;
            position: relative;
            overflow: hidden;
            background: rgba(255, 255, 255, .5);
            border: 1px solid var(--glass-line);
            border-radius: 14px;
            padding: 16px;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .7), 0 4px 16px rgba(30, 41, 79, .05);
        }
        .db-fac-col.m1 { --acc: var(--mif1); }
        .db-fac-col.m2 { --acc: var(--mif2); }
        .db-fac-col::before {
            content: '';
            position: absolute;
            inset: 0 0 auto 0;
            height: 3px;
            background: linear-gradient(90deg, var(--acc), transparent 85%);
        }
        .db-fac-col::after {
            content: '';
            position: absolute;
            top: -70px;
            right: -70px;
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background: var(--acc);
            opacity: .08;
            filter: blur(10px);
            pointer-events: none;
        }
        .db-fac-col h3 { font-size: 15px; margin-bottom: 12px; }
        .db-fac-col h3 .ttl { display: inline-flex; align-items: center; gap: 8px; font-size: 15px; color: var(--ink); font-weight: 700; }
        .db-fac-col h3 .dot { width: 10px; height: 10px; border-radius: 50%; background: var(--acc); box-shadow: 0 0 0 4px color-mix(in srgb, var(--acc) 18%, transparent); }
        .db-fac-stats strong { font-size: 20px; letter-spacing: -.02em; }
        .db-fac-stats div {
            background: rgba(255, 255, 255, .55);
            border: 1px solid var(--glass-line);
            border-radius: 10px;
            padding: 8px 10px;
        }
        .db-fac-share { height: 8px; border-radius: 6px; }

        /* Komponen lain ikut tema kaca */
        .db-proc { background: rgba(255, 255, 255, .5); border-color: var(--glass-line); border-radius: 14px;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .7); }
        .db-proc:hover { background: rgba(255, 255, 255, .8); border-color: #fff; box-shadow: 0 8px 22px rgba(30, 41, 79, .09); }
        .db-proc.is-empty:hover { background: rgba(255, 255, 255, .5); border-color: var(--glass-line); }
        .pc-ico { background: rgba(255, 255, 255, .8); box-shadow: 0 1px 3px rgba(30, 41, 79, .08); }
        .db-wm-wrap { background: rgba(255, 255, 255, .45); border-color: var(--glass-line); border-radius: 12px; }
        .db-wm thead th, .db-wm thead .c-user, .db-table th { background: var(--glass-strong); }
        .db-wm .c-user { background: rgba(255, 255, 255, .9); }
        .db-wm td.tot { background: rgba(248, 250, 252, .85); }
        .db-wm .grp td { background: rgba(241, 245, 249, .92); }
        .db-wm tbody tr:hover td { background-color: rgba(255, 255, 255, .7); }
        .db-modrow .bar, .pc-split, .pc-who .bar { background: rgba(148, 163, 184, .18); }

        /* ===== Analitik grafik ===== */
        .db-sec { grid-column: span 12; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--muted);
            display: flex; align-items: center; gap: 8px; margin: 6px 2px -2px; }
        .db-sec::after { content: ''; flex: 1; border-top: 1px solid rgba(148, 163, 184, .3); }
        .db-chart.tall { height: 320px; }
        .db-chart-empty { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: var(--faint); font-size: 12px; pointer-events: none; }
        .db-chart.mid { height: 260px; }
        .db-chart.half { height: 150px; }
        .db-vol-ttl { font-size: 11.5px; font-weight: 600; color: var(--ink-2); margin: 2px 0 2px; }
        .db-wh { display: grid; grid-template-columns: 34px repeat(24, minmax(0, 1fr)); gap: 3px; font-size: 10.5px; }
        .db-wh .lbl { color: var(--muted); display: flex; align-items: center; }
        .db-wh .hr { color: var(--faint); text-align: center; }
        .db-wh .c { aspect-ratio: 1 / 1; border-radius: 4px; background: rgba(148, 163, 184, .12); min-height: 14px; }
        .db-wh-scale { display: flex; align-items: center; gap: 6px; font-size: 11px; color: var(--muted); margin-top: 8px; justify-content: flex-end; }
        .db-wh-scale span { display: inline-block; width: 16px; height: 10px; border-radius: 3px; }

        /* ===== Proses kerja: siapa mengerjakan apa ===== */
        .db-head-txt .hint { display: block; margin-top: 2px; }
        .db-seg-sm button { padding: 3px 10px; font-size: 12px; }
        .db-stage { margin-top: 4px; }
        .db-stage + .db-stage { margin-top: 18px; }
        .db-stage-head { display: flex; align-items: baseline; gap: 8px; margin-bottom: 8px; }
        .db-stage-head h3 { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); margin: 0; }
        .db-stage-head span { font-size: 11.5px; color: var(--faint); }
        .db-stage-head::after { content: ''; flex: 1; border-top: 1px solid var(--line); transform: translateY(-3px); }
        .db-procs { display: grid; grid-template-columns: repeat(auto-fill, minmax(255px, 1fr)); gap: 10px; }
        .db-proc { border: 1px solid var(--line); border-radius: 10px; padding: 12px; background: var(--surface);
            display: flex; flex-direction: column; gap: 8px; transition: border-color .15s, box-shadow .15s; cursor: pointer; }
        .db-proc:hover { border-color: #c4c4cc; box-shadow: 0 4px 14px rgba(24, 24, 27, .06); }
        .db-proc.is-empty { opacity: .55; cursor: default; }
        .db-proc.is-empty:hover { box-shadow: none; border-color: var(--line); }
        .pc-head { display: flex; align-items: center; gap: 9px; }
        .pc-ico { width: 30px; height: 30px; border-radius: 8px; background: var(--line-2); color: var(--ink-2);
            display: inline-flex; align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0; }
        .pc-title { font-weight: 600; font-size: 13px; line-height: 1.2; min-width: 0; }
        .pc-more { margin-left: auto; font-size: 11px; color: var(--muted); white-space: nowrap; }
        .pc-num { display: flex; align-items: baseline; gap: 6px; flex-wrap: wrap; }
        .pc-num b { font-size: 22px; font-weight: 650; letter-spacing: -.02em; line-height: 1; }
        .pc-num .u { font-size: 11.5px; color: var(--muted); }
        .pc-delta { font-size: 11px; color: var(--muted); margin-left: auto; white-space: nowrap; }
        .pc-vol { font-size: 11.5px; color: var(--ink-2); }
        .pc-split { display: flex; height: 6px; border-radius: 3px; overflow: hidden; background: var(--line-2); }
        .pc-split span { display: block; height: 100%; }
        .pc-legend { display: flex; gap: 10px; font-size: 11px; color: var(--muted); flex-wrap: wrap; }
        .pc-legend i { display: inline-block; width: 8px; height: 8px; border-radius: 2px; margin-right: 4px; vertical-align: 0; }
        .pc-top { list-style: none; margin: 2px 0 0; padding: 0; display: flex; flex-direction: column; gap: 6px; }
        .pc-top li { display: grid; grid-template-columns: 16px 24px minmax(0, 1fr) auto; align-items: center; gap: 7px; }
        .pc-rank { font-size: 11px; color: var(--faint); font-weight: 600; text-align: center; }
        .db-ava { width: 24px; height: 24px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
            font-size: 10px; font-weight: 700; color: #fff; flex-shrink: 0; }
        .pc-who { min-width: 0; }
        .pc-who .nm { display: block; font-size: 12px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .pc-who .bar { display: block; height: 3px; border-radius: 2px; background: var(--line-2); margin-top: 3px; }
        .pc-who .bar span { display: block; height: 100%; border-radius: 2px; }
        .pc-n { font-size: 12px; font-weight: 650; text-align: right; }
        .pc-n small { display: block; font-size: 10px; font-weight: 400; color: var(--faint); }
        .pc-foot { display: flex; gap: 10px; font-size: 11.5px; color: var(--muted); border-top: 1px dashed var(--line); padding-top: 7px; margin-top: auto; }
        .pc-foot .crit { color: var(--critical); }
        .db-mif.m1 { color: #1d4ed8; border-color: #bfdbfe; background: #eff6ff; }
        .db-mif.m2 { color: #c2410c; border-color: #fed7aa; background: #fff7ed; }

        /* ===== Peta kerja per user ===== */
        .db-wm-tools { display: flex; gap: 6px; align-items: center; }
        .db-wm-tools .form-control, .db-wm-tools .form-select { height: 30px; font-size: 12px; }
        .db-wm-wrap { overflow: auto; max-height: 560px; border: 1px solid var(--line); border-radius: 8px; }
        .db-wm { border-collapse: separate; border-spacing: 0; width: 100%; font-size: 12px; }
        .db-wm th, .db-wm td { padding: 6px 8px; border-bottom: 1px solid var(--line-2); white-space: nowrap; }
        .db-wm thead th { position: sticky; top: 0; z-index: 2; background: #fafafa; font-size: 11px; font-weight: 600; color: var(--muted);
            text-align: center; border-bottom: 1px solid var(--line); cursor: pointer; }
        .db-wm thead th:hover { color: var(--ink); }
        .db-wm thead th i { display: block; font-size: 12px; margin-bottom: 3px; color: var(--ink-2); }
        .db-wm .c-user { position: sticky; left: 0; z-index: 1; background: var(--surface); text-align: left; min-width: 190px; box-shadow: 1px 0 0 var(--line); }
        .db-wm thead .c-user { z-index: 3; background: #fafafa; cursor: default; }
        .db-wm td.cell { text-align: center; font-weight: 600; min-width: 58px; }
        .db-wm td.cell.zero { color: #d4d4d8; font-weight: 400; }
        .db-wm td.tot { text-align: right; font-weight: 700; background: #fafafa; }
        .db-wm td.rej { text-align: right; }
        .db-wm .grp td { background: var(--line-2); font-weight: 700; font-size: 11.5px; color: var(--ink-2); position: sticky; left: 0; }
        .db-wm .u-cell { display: flex; align-items: center; gap: 8px; }
        .db-wm .u-cell .nm { font-weight: 600; }
        .db-wm .u-cell small { display: block; color: var(--faint); font-size: 10.5px; }
        .db-wm tbody tr:hover td { background-color: #fafaff; }

        /* Modal ranking proses */
        #dbProcModal .modal-content { border: 0; border-radius: 12px; }
        #dbProcModal .rk-table { width: 100%; font-size: 12.5px; }
        #dbProcModal .rk-table th { font-size: 11px; color: var(--muted, #71717a); font-weight: 600; padding: 6px 8px; border-bottom: 1px solid #e4e4e7; }
        #dbProcModal .rk-table td { padding: 7px 8px; border-bottom: 1px solid #f4f4f5; vertical-align: middle; }
        #dbProcModal .rk-bar { height: 6px; border-radius: 3px; background: #f4f4f5; min-width: 90px; }
        #dbProcModal .rk-bar span { display: block; height: 100%; border-radius: 3px; }

        @media (max-width: 1199.98px) {
            .db-span-8, .db-span-7, .db-span-6, .db-span-5, .db-span-4 {
                grid-column: span 12;
            }

            .db-kpis {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .db-kpi:nth-child(3n) {
                border-right: 0;
            }

            .db-kpi:nth-child(-n+3) {
                border-bottom: 1px solid var(--line);
            }
        }

        @media (max-width: 991.98px) {
            .db-fac { grid-template-columns: minmax(0, 1fr); }
            .db-fac.single .db-fac-mods { columns: 1; }
        }

        @media (max-width: 575.98px) {
            .db {
                padding: 10px;
            }
            .db-fac-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }

            .db-kpis {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .db-kpi:nth-child(3n) {
                border-right: 1px solid var(--line);
            }

            .db-kpi:nth-child(2n) {
                border-right: 0;
            }

            .db-kpi:nth-child(-n+4) {
                border-bottom: 1px solid var(--line);
            }

            .db-modrow {
                grid-template-columns: 110px minmax(0, 1fr) 48px;
            }
        }

        /* tambahan EXIM: ikon putar (bootstrap-icons) & jarak ikon */
        @keyframes dbSpin { to { transform: rotate(360deg); } }
        .db-spin { display: inline-block; animation: dbSpin .8s linear infinite; }
        .db .bi { line-height: 1; }
    </style>
@endsection

@section('content')
    <div class="db" id="dbRoot">
        <nav class="db-tabs">
            <a href="{{ route('activity-log.dashboard') }}" class="active">Dashboard aktivitas</a>
            <a href="{{ route('activity-log.index') }}">Log lengkap</a>
        </nav>
        <div class="db-toolbar">
            <div>
                <h1>Dashboard aktivitas user</h1>
                <div class="sub" id="dbRangeLabel">Sumber: Activity Log Export, Import &amp; Security</div>
            </div>
            <div class="db-controls">
                <div class="db-seg" id="dbMif" title="Factory user (kolom pos)">
                    <button type="button" data-mif="" class="active">Semua factory</button>
                    <button type="button" data-mif="1">MIF 1</button>
                    <button type="button" data-mif="2">MIF 2</button>
                </div>
                <div class="db-btn db-range" id="dbRange" title="Pilih periode (preset atau Custom)">
                    <i class="bi bi-calendar3"></i><span id="dbRangeText">7 hari terakhir</span><i class="bi bi-caret-down-fill" style="font-size:10px;"></i>
                </div>
                <span class="db-live">
                    <input type="checkbox" class="form-check-input m-0" id="dbAuto" checked>
                    <label for="dbAuto" class="mb-0">Auto refresh</label>
                </span>
                <button type="button" class="db-btn" onclick="dbLoad()" title="Muat ulang">
                    <i class="bi bi-arrow-clockwise" id="dbRefreshIcon"></i><span id="dbUpdated">-</span>
                </button>
                <a href="{{ route('activity-log.index') }}" class="db-btn text-decoration-none">
                    <i class="bi bi-list-ul"></i>Log lengkap
                </a>
            </div>
        </div>

        @if (!$ready)
            <div class="alert alert-warning">Tabel <code>activity_logs</code> belum ada di database ini.</div>
        @endif

        {{-- KPI --}}
        <section class="db-card db-kpis" id="dbKpis"></section>

        <div class="db-grid" id="dbGrid">
            {{-- Perbandingan factory --}}
            <section class="db-card db-span-12">
                <div class="db-card-head">
                    <h2 id="dbFacTitle">Perbandingan factory</h2>
                    <span class="hint" id="dbFacHint">MIF 1 vs MIF 2 &middot; factory dari data user (kolom pos)</span>
                </div>
                <div class="db-card-body">
                    <div class="db-fac" id="dbFactories"></div>
                </div>
            </section>

            {{-- Proses kerja: siapa yang mengerjakan --}}
            <section class="db-card db-span-12">
                <div class="db-card-head flex-wrap">
                    <div class="db-head-txt">
                        <h2>Proses kerja &amp; siapa yang mengerjakan</h2>
                        <span class="hint">Jumlah proses, pembagian per MIF, dan user yang paling sering mengerjakan. Klik kartu untuk ranking lengkap.</span>
                    </div>
                    <div class="db-seg db-seg-sm" id="dbProcStage"></div>
                </div>
                <div class="db-card-body" id="dbProcs"></div>
            </section>

            {{-- Peta kerja per user --}}
            <section class="db-card db-span-12">
                <div class="db-card-head flex-wrap">
                    <div class="db-head-txt">
                        <h2>Peta kerja per user</h2>
                        <span class="hint" id="dbWmHint">Berapa kali tiap user mengerjakan tiap proses.</span>
                    </div>
                    <div class="db-wm-tools">
                        <input type="search" class="form-control" id="dbWmSearch" placeholder="Cari user..." style="width:170px;">
                        <select class="form-select" id="dbWmSort" style="width:160px;">
                            <option value="total">Urut: paling aktif</option>
                            <option value="name">Urut: nama</option>
                            <option value="last">Urut: terakhir aktif</option>
                        </select>
                    </div>
                </div>
                <div class="db-card-body pt-2">
                    <div class="db-wm-wrap"><table class="db-wm" id="dbWorkmap"></table></div>
                </div>
            </section>

            {{-- ===== Analitik grafik ===== --}}
            <div class="db-sec"><i class="bi bi-bar-chart-line"></i> Analitik grafik</div>
            <section class="db-card db-span-8">
                <div class="db-card-head"><h2>Tren proses kerja</h2><span class="hint" id="dbPtHint"></span></div>
                <div class="db-card-body"><div class="db-chart tall"><canvas id="dbProcTrend" role="img" aria-label="Grafik tren per proses kerja"></canvas></div></div>
            </section>
            <section class="db-card db-span-4">
                <div class="db-card-head"><h2>Export, Import &amp; Security</h2><span class="hint">porsi proses</span></div>
                <div class="db-card-body"><div class="db-chart tall"><canvas id="dbStageDonut" role="img" aria-label="Donut komposisi proses Export, Import dan Security"></canvas></div></div>
            </section>
            <section class="db-card db-span-6">
                <div class="db-card-head"><h2 id="dbPmTitle2">Proses per MIF</h2><span class="hint">jumlah proses</span></div>
                <div class="db-card-body"><div class="db-chart tall"><canvas id="dbProcMif" role="img" aria-label="Grafik jumlah proses per MIF"></canvas></div></div>
            </section>
            <section class="db-card db-span-6">
                <div class="db-card-head"><h2>Top 10 user per proses</h2><span class="hint">komposisi pekerjaan tiap user</span></div>
                <div class="db-card-body"><div class="db-chart tall"><canvas id="dbTopUsers" role="img" aria-label="Grafik top 10 user per proses"></canvas></div></div>
            </section>
            <section class="db-card db-span-5">
                <div class="db-card-head"><h2>User aktif &amp; login</h2><span class="hint" id="dbPeopleHint"></span></div>
                <div class="db-card-body"><div class="db-chart tall"><canvas id="dbPeople" role="img" aria-label="Grafik user aktif, login dan login gagal"></canvas></div></div>
            </section>
            <section class="db-card db-span-7">
                <div class="db-card-head"><h2>Pola sibuk: hari &times; jam</h2><span class="hint" id="dbWhHint"></span></div>
                <div class="db-card-body"><div class="db-wh" id="dbWeekHour"></div>
                    <div class="db-wh-scale">sepi <span style="background:rgba(37,99,235,.12)"></span><span style="background:rgba(37,99,235,.35)"></span><span style="background:rgba(37,99,235,.6)"></span><span style="background:rgba(37,99,235,.9)"></span> sibuk</div></div>
            </section>

            <div class="db-sec"><i class="bi bi-layers"></i> Modul &amp; aktivitas sistem</div>
            <section class="db-card db-span-8">
                <div class="db-card-head">
                    <h2>Tren aktivitas per modul</h2>
                    <span class="hint" id="dbTrendHint"></span>
                </div>
                <div class="db-legend" id="dbTrendLegend"></div>
                <div class="db-card-body">
                    <div class="db-chart"><canvas id="dbTrendChart" aria-label="Grafik tren aktivitas per modul" role="img"></canvas></div>
                </div>
            </section>

            <section class="db-card db-span-4">
                <div class="db-card-head">
                    <h2>Aktivitas per modul</h2>
                    <span class="hint" id="dbModuleTotal"></span>
                </div>
                <div class="db-card-body" id="dbModules"></div>
            </section>

            <section class="db-card db-span-12">
                <div class="db-card-head">
                    <h2>Jam sibuk</h2>
                    <span class="hint" id="dbHourHint"></span>
                </div>
                <div class="db-card-body">
                    <div class="db-chart hours"><canvas id="dbHourChart" aria-label="Grafik jumlah aktivitas per jam" role="img"></canvas></div>
                </div>
            </section>

            <section class="db-card db-span-6">
                <div class="db-card-head">
                    <h2>Perlu perhatian</h2>
                    <span class="hint">Login gagal, pembatalan &amp; penghapusan terbaru</span>
                </div>
                <div class="db-card-body pt-1">
                    <div class="db-scroll" id="dbProblems"></div>
                </div>
            </section>

            <section class="db-card db-span-6">
                <div class="db-card-head">
                    <h2>Aktivitas terbaru</h2>
                    <span class="hint">Diperbarui otomatis tiap 30 detik</span>
                </div>
                <div class="db-card-body pt-1">
                    <div class="db-scroll" id="dbFeed"></div>
                </div>
            </section>

            <section class="db-card db-span-12">
                <div class="db-card-head">
                    <h2>Rincian modul &times; aksi</h2>
                    <span class="hint">Jumlah aktivitas pada periode terpilih</span>
                </div>
                <div class="db-card-body pt-2">
                    <div class="db-scroll" style="max-height:none;">
                        <table class="db-table" id="dbMatrix"></table>
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- Ranking lengkap 1 proses --}}
    <div class="modal fade" id="dbProcModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content shadow">
                <div class="modal-header border-0 pb-1">
                    <div class="d-flex align-items-center gap-2">
                        <span class="pc-ico" id="dbPmIco"></span>
                        <div><h5 class="modal-title fw-bold mb-0" style="font-size:16px;" id="dbPmTitle"></h5>
                            <div class="text-muted" style="font-size:12px;" id="dbPmSub"></div></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body pt-2">
                    <div class="db-seg db-seg-sm mb-2" id="dbPmMif"></div>
                    <table class="rk-table"><thead><tr><th style="width:34px;">#</th><th>User</th><th>Factory</th><th class="text-end">Jumlah</th>
                        <th style="width:26%;">Porsi</th><th>Terakhir</th></tr></thead>
                        <tbody id="dbPmBody"></tbody></table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js_custom')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <script>
        const DB_ROUTES = {
            data: "{{ route('activity-log.dashboard.data') }}",
            feed: "{{ route('activity-log.dashboard.feed') }}",
            log: "{{ route('activity-log.index') }}",
        };
        const DB_MODULE_LABELS = @json($moduleLabels);
        const DB_ACTION_LABELS = @json($actionLabels);
        // Warna modul = urutan tetap palet kategori; Login / logout & Activity log = abu-abu (aktivitas sistem).
        const DB_MODULE_COLORS = {
            'shipplan': '#2a78d6',
            'po': '#6250d6',
            'container': '#eda100',
            'security-gate': '#1baf7a',
            'import': '#e87ba4',
            'auth': '#a1a1aa',
            'activity-log': '#d4d4d8',
        };
        const DB_MODULE_ORDER = Object.keys(DB_MODULE_COLORS);
        // aksi yang ditandai merah (perlu perhatian)
        const DB_PROBLEM = ['login_failed', 'cancel', 'cancel_truck', 'door_cancel', 'move_cancel', 'unload_all', 'media_delete', 'delete', 'delete_draft', 'material_delete'];

        const DB_PRESETS = {
            'Hari ini': () => [moment(), moment()],
            'Kemarin': () => [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
            '7 hari terakhir': () => [moment().subtract(6, 'days'), moment()],
            '30 hari terakhir': () => [moment().subtract(29, 'days'), moment()],
            'Minggu ini': () => [moment().startOf('isoWeek'), moment()],
            'Bulan ini': () => [moment().startOf('month'), moment()],
            'Bulan lalu': () => [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
        };
        let dbRange = { label: '7 hari terakhir' };
        let dbMif = '';
        let dbCharts = {};
        let dbFeedIds = new Set();
        let dbTimer = null;

        try {
            const saved = JSON.parse(localStorage.getItem('eximDashboardPeriode') || 'null');
            if (saved && (DB_PRESETS[saved.label] || (saved.from && saved.to))) dbRange = saved;
            const savedMif = localStorage.getItem('eximDashboardMif');
            if (['', '1', '2'].includes(savedMif)) dbMif = savedMif;
        } catch (e) {}

        const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        const fmt = n => (Number(n) || 0).toLocaleString('id-ID');
        const modLabel = m => DB_MODULE_LABELS[m] || m;
        const actLabel = a => DB_ACTION_LABELS[a] || a;
        const modColor = m => DB_MODULE_COLORS[m] || '#a1a1aa';
        const modSort = (a, b) => {
            const ia = DB_MODULE_ORDER.indexOf(a), ib = DB_MODULE_ORDER.indexOf(b);
            return (ia < 0 ? 99 : ia) - (ib < 0 ? 99 : ib);
        };
        const dbToast = (msg, type) => (typeof window.showToast === 'function' ? window.showToast(msg, type) : alert(msg));

        function fmtTime(s, withDate) {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
            if (!m) return '-';
            const today = new Date();
            const isToday = +m[1] === today.getFullYear() && +m[2] === today.getMonth() + 1 && +m[3] === today.getDate();
            return (withDate || !isToday ? `${m[3]}/${m[2]} ` : '') + `${m[4]}:${m[5]}`;
        }

        // ============================================================
        // MUAT DATA
        // ============================================================
        function dbLoad() {
            $('#dbRefreshIcon').addClass('db-spin');
            $('#dbGrid, #dbKpis').addClass('db-loading');
            return $.get(DB_ROUTES.data, dbPeriodParams()).done(function(d) {
                renderKpis(d.kpi);
                renderFactories(d.factories);
                renderTrend(d.trend, d.range.bucket);
                renderModules(d.modules);
                renderHourly(d.hourly);
                dbProcData = d.processes;
                renderProcesses();
                renderWorkmap();
                renderAnalytics(d);
                renderList('#dbProblems', d.problems, 'Tidak ada login gagal / pembatalan pada periode ini.');
                dbFeedIds = new Set(d.recent.map(r => r.id));
                renderList('#dbFeed', d.recent, 'Belum ada aktivitas pada periode ini.');
                renderMatrix(d.modules);
                $('#dbUpdated').text(fmtTime(d.generated_at));
                $('#dbRangeLabel').text(`Sumber: Activity Log Export, Import & Security · ${dbMif ? 'MIF ' + dbMif : 'semua factory'} · ${fmtTime(d.range.from, true)} – ${fmtTime(d.range.to, true)}`);
            }).fail(function() {
                dbToast('Gagal memuat data dashboard.', 'error');
            }).always(function() {
                $('#dbRefreshIcon').removeClass('db-spin');
                $('#dbGrid, #dbKpis').removeClass('db-loading');
            });
        }

        function dbLoadFeed() {
            $.get(DB_ROUTES.feed, dbPeriodParams()).done(function(d) {
                const fresh = d.recent.filter(r => !dbFeedIds.has(r.id)).map(r => r.id);
                d.recent.forEach(r => dbFeedIds.add(r.id));
                renderList('#dbFeed', d.recent, 'Belum ada aktivitas pada periode ini.', new Set(fresh));
                $('#dbUpdated').text(fmtTime(d.generated_at));
            });
        }

        function dbSchedule() {
            clearInterval(dbTimer);
            if (!$('#dbAuto').is(':checked')) return;
            let tick = 0;
            // feed tiap 30 dtk, seluruh dashboard tiap 5 menit
            dbTimer = setInterval(function() {
                if (document.visibilityState !== 'visible') return;
                tick++;
                if (tick % 10 === 0) dbLoad();
                else dbLoadFeed();
            }, 30000);
        }

        // ============================================================
        // KPI
        // ============================================================
        function renderKpis(k) {
            // goodWhenUp: arah perubahan yang dianggap baik (null = netral)
            const tiles = [
                ['total', 'Total aktivitas', 'bi-activity', null],
                ['users', 'User aktif', 'bi-person', null],
                ['export', 'Proses Export', 'bi-box-seam', null],
                ['import', 'Proses Import', 'bi-box-arrow-in-down', null],
                ['security', 'Proses Security', 'bi-shield-check', null],
                ['login_failed', 'Login gagal', 'bi-person-lock', false],
            ];
            $('#dbKpis').html(tiles.map(function([key, label, icon, goodWhenUp]) {
                const v = k[key].value, p = k[key].prev;
                let delta = '<span>tidak ada data pembanding</span>';
                if (p > 0) {
                    const pc = Math.round((v - p) / p * 100);
                    const up = v > p, same = v === p;
                    const cls = same || goodWhenUp === null ? '' : ((up === goodWhenUp) ? 'good' : 'bad');
                    const arrow = same ? 'bi-dash' : (up ? 'bi-arrow-up' : 'bi-arrow-down');
                    delta = `<span class="${cls}"><i class="bi ${arrow}"></i>${same ? '0' : Math.abs(pc)}%</span> vs periode sebelumnya (${fmt(p)})`;
                }
                return `<div class="db-kpi">
                    <div class="k-label"><i class="bi ${icon}" style="color:var(--faint);"></i>${label}</div>
                    <div class="k-val">${fmt(v)}</div>
                    <div class="k-delta">${delta}</div>
                </div>`;
            }).join(''));
        }

        // ============================================================
        // PERBANDINGAN FACTORY
        // ============================================================
        function renderFactories(list) {
            const label = f => f.mif ? 'MIF ' + f.mif : 'Tanpa factory';
            const grand = list.reduce((a, f) => a + f.total, 0) || 1;
            const shown = dbMif ? list.filter(f => String(f.mif) === String(dbMif)) : list;
            $('#dbFacTitle').text(dbMif ? `Ringkasan MIF ${dbMif}` : 'Perbandingan factory');
            $('#dbFacHint').html(dbMif ? `Aktivitas user MIF ${dbMif} per modul &middot; factory dari data user (kolom pos)` : 'MIF 1 vs MIF 2 &middot; factory dari data user (kolom pos)');
            $('#dbFactories').toggleClass('single', shown.length === 1).html(shown.map(f => {
                const mods = Object.keys(f.modules).sort(modSort);
                const share = mods.map(m => `<span style="flex:${f.modules[m]};background:${modColor(m)};" title="${esc(modLabel(m))}: ${fmt(f.modules[m])}"></span>`).join('');
                const rows = Object.entries(f.modules).map(([m, n]) =>
                    `<div class="db-modrow" style="grid-template-columns:150px minmax(0,1fr) 92px;padding:3px 0;">
                        <span class="lbl"><i style="background:${modColor(m)};"></i>${esc(modLabel(m))}</span>
                        <span class="bar"><span style="width:${n / Math.max(1, f.total) * 100}%;background:${modColor(m)};"></span></span>
                        <span class="n">${fmt(n)} <small class="text-muted fw-normal">${Math.round(n / Math.max(1, f.total) * 100)}%</small></span></div>`).join('');
                return `<div class="db-fac-col m${f.mif}">
                    <h3><span class="ttl"><i class="dot"></i>${label(f)}</span><span>${Math.round(f.total / grand * 100)}% dari seluruh aktivitas</span></h3>
                    <div class="db-fac-stats">
                        <div><strong>${fmt(f.total)}</strong>aktivitas</div>
                        <div><strong>${fmt(f.users)}</strong>user aktif</div>
                        <div><strong>${fmt(f.gate_out)}</strong>gate out</div>
                        <div><strong>${fmt(f.logins)}</strong>login</div>
                    </div>
                    <div class="db-fac-share">${share}</div>
                    <div class="db-fac-mods">${rows || '<div class="db-empty">Belum ada aktivitas.</div>'}</div>
                </div>`;
            }).join('') || '<div class="db-empty">Belum ada aktivitas.</div>');
        }

        // ============================================================
        // GRAFIK
        // ============================================================
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        Chart.defaults.font.size = 11.5;
        Chart.defaults.color = '#71717a';

        const dbTooltip = {
            backgroundColor: '#18181b', titleColor: '#fff', bodyColor: '#e4e4e7',
            padding: 10, cornerRadius: 7, boxPadding: 4, usePointStyle: true,
        };

        function bucketLabel(l, bucket) {
            const m = String(l).match(/^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}):00)?/);
            if (!m) return l;
            return bucket === 'hour' ? `${m[4]}:00` : `${m[3]}/${m[2]}`;
        }

        function renderTrend(t, bucket) {
            const modules = Object.keys(t.series).sort(modSort);
            const datasets = modules.map(m => ({
                label: modLabel(m), data: t.series[m], backgroundColor: modColor(m),
                borderColor: '#fff', borderWidth: { top: 2 }, borderSkipped: false, borderRadius: 3,
                stack: 'all', barPercentage: 0.75, categoryPercentage: 0.9,
            }));
            const totals = t.labels.map((_, i) => modules.reduce((a, m) => a + (t.series[m][i] || 0), 0));
            const peakIdx = totals.indexOf(Math.max(...totals, 0));
            $('#dbTrendHint').text(totals.some(v => v) ? `Puncak ${bucketLabel(t.labels[peakIdx], bucket)} · ${fmt(totals[peakIdx])} aktivitas` : '');
            $('#dbTrendLegend').html(modules.map(m => `<span><i style="background:${modColor(m)};"></i>${esc(modLabel(m))}</span>`).join(''));
            dbChart('dbTrendChart', {
                type: 'bar',
                data: { labels: t.labels.map(l => bucketLabel(l, bucket)), datasets },
                options: {
                    maintainAspectRatio: false, animation: { duration: 250 },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: { ...dbTooltip, filter: item => item.raw > 0, itemSort: (a, b) => b.raw - a.raw,
                            callbacks: { footer: items => 'Total ' + fmt(items.reduce((a, i) => a + i.raw, 0)), label: item => ` ${item.dataset.label}: ${fmt(item.raw)}` } },
                    },
                    scales: {
                        x: { stacked: true, grid: { display: false }, border: { color: '#e4e4e7' }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
                        y: { stacked: true, beginAtZero: true, border: { display: false }, grid: { color: '#f4f4f5' }, ticks: { precision: 0, callback: v => fmt(v) } },
                    },
                },
            });
        }

        function renderHourly(h) {
            const total = h.reduce((a, v) => a + v, 0);
            const peak = h.indexOf(Math.max(...h));
            $('#dbHourHint').text(total ? `Tersibuk jam ${String(peak).padStart(2, '0')}:00–${String(peak + 1).padStart(2, '0')}:00` : '');
            dbChart('dbHourChart', {
                type: 'bar',
                data: { labels: h.map((_, i) => String(i).padStart(2, '0')),
                    datasets: [{ label: 'Aktivitas', data: h, backgroundColor: h.map((v, i) => i === peak && v ? '#1c5cab' : '#86b6ef'), borderRadius: 3, barPercentage: 0.8, categoryPercentage: 0.95 }] },
                options: {
                    maintainAspectRatio: false, animation: { duration: 250 },
                    plugins: { legend: { display: false },
                        tooltip: { ...dbTooltip, callbacks: { title: items => `Jam ${items[0].label}:00–${String(+items[0].label + 1).padStart(2, '0')}:00`, label: item => ` ${fmt(item.raw)} aktivitas` } } },
                    scales: {
                        x: { grid: { display: false }, border: { color: '#e4e4e7' }, ticks: { maxRotation: 0, autoSkip: true, autoSkipPadding: 6 } },
                        y: { beginAtZero: true, border: { display: false }, grid: { color: '#f4f4f5' }, ticks: { precision: 0, callback: v => fmt(v) } },
                    },
                },
            });
        }

        function renderModules(matrix) {
            const byMod = {};
            matrix.forEach(r => byMod[r.module] = (byMod[r.module] || 0) + r.n);
            const mods = Object.keys(byMod).sort((a, b) => byMod[b] - byMod[a]);
            const max = Math.max(1, ...Object.values(byMod));
            const total = Object.values(byMod).reduce((a, v) => a + v, 0);
            $('#dbModuleTotal').text(fmt(total) + ' total');
            $('#dbModules').html(mods.length ? mods.map(m => `
                <div class="db-modrow" title="${esc(modLabel(m))}: ${fmt(byMod[m])} (${Math.round(byMod[m] / total * 100)}%)">
                    <span class="lbl"><i style="background:${modColor(m)};"></i>${esc(modLabel(m))}</span>
                    <span class="bar"><span style="width:${byMod[m] / max * 100}%;background:${modColor(m)};"></span></span>
                    <span class="n">${fmt(byMod[m])}</span>
                </div>`).join('') : '<div class="db-empty">Belum ada aktivitas.</div>');
        }

        // ============================================================
        // PROSES KERJA & PETA KERJA USER
        // ============================================================
        const DB_MIF_COLOR = { 1: '#2563eb', 2: '#ea580c', 0: '#a1a1aa' };
        const DB_PROC_SHORT = { sp_save: 'Shipment plan', sp_status: 'Publish/lock', sp_merge: 'Gabung', sp_doc: 'Invoice/PEB', po: 'PO',
            cont_data: 'Data cont.', cont_load: 'Load ctn', cont_swap: 'Ganti cont.', sp_cancel: 'Cancel SP',
            arrive: 'Tiba', inspect: 'Gate in', media: 'Foto & video', gate_edit: 'Edit', door: 'Pintu', load: 'Muat', seal: 'Seal', out: 'Gate out',
            move: 'Pindah MIF', gate_cancel: 'Batal truk',
            imp_plan: 'Plan import', imp_edit: 'Edit import', imp_mat: 'Material', imp_po: 'Notif / sinkron PO', imp_dl: 'Download', imp_cancel: 'Cancel import' };
        let dbProcData = null, dbProcStage = '', dbPmKey = null, dbPmMif = '';

        const personName = u => u.name || 'userpk ' + u.user;
        const mifBadge = m => m ? `<span class="db-mif m${m}">MIF ${m}</span>` : '<span class="db-mif">Tanpa MIF</span>';
        function avatar(u) {
            const n = personName(u).replace(/[^A-Za-z0-9 ]/g, ' ').trim().split(/\s+/);
            const ini = ((n[0] || '?')[0] + (n[1] ? n[1][0] : (n[0] || '').slice(1, 2))).toUpperCase();
            return `<span class="db-ava" style="background:${DB_MIF_COLOR[u.mif || 0]};" title="${esc(personName(u))}">${esc(ini)}</span>`;
        }
        const pct = (a, b) => b ? Math.round(a / b * 100) : 0;
        const userSub = u => [u.group, 'userpk ' + u.user].filter(Boolean).join(' · ');

        function renderProcesses() {
            const P = dbProcData;
            if (!P) return;
            const stages = [...new Set(P.list.map(p => p.stage))];
            const stageTotal = st => P.list.filter(p => p.stage === st).reduce((a, p) => a + p.total, 0);
            $('#dbProcStage').html([['', 'Semua'], ...stages.map(st => [st, st])].map(([v, l]) =>
                `<button type="button" data-stage="${esc(v)}" class="${v === dbProcStage ? 'active' : ''}">${esc(l)}</button>`).join(''));
            const global = !dbMif;
            const html = stages.filter(st => !dbProcStage || st === dbProcStage).map(st => {
                const cards = P.list.filter(p => p.stage === st).map(p => {
                    const empty = !p.total;
                    const top = p.users.filter(u => u.n > 0).slice(0, 3);
                    const max = top.length ? top[0].n : 1;
                    let delta = '';
                    if (p.prev) {
                        const ch = Math.round((p.total - p.prev) / p.prev * 100);
                        delta = `<span class="pc-delta" title="Periode sebelumnya: ${fmt(p.prev)}">${ch > 0 ? '▲' : ch < 0 ? '▼' : '='} ${Math.abs(ch)}% vs periode lalu</span>`;
                    } else if (p.total) {
                        delta = '<span class="pc-delta">baru di periode ini</span>';
                    }
                    const split = global && p.total ? `
                        <div class="pc-split">${[1, 2, 0].filter(m => p.by_mif[m]).map(m =>
                            `<span style="flex:${p.by_mif[m]};background:${DB_MIF_COLOR[m]};" title="${m ? 'MIF ' + m : 'Tanpa MIF'}: ${fmt(p.by_mif[m])}"></span>`).join('')}</div>
                        <div class="pc-legend">${[1, 2, 0].filter(m => p.by_mif[m] || m).map(m =>
                            `<span><i style="background:${DB_MIF_COLOR[m]};"></i>${m ? 'MIF ' + m : 'Tanpa MIF'} <b>${fmt(p.by_mif[m])}</b> · ${pct(p.by_mif[m], p.total)}%</span>`).join('')}</div>` : '';
                    const rows = top.map((u, i) => `<li>
                        <span class="pc-rank">${i + 1}</span>${avatar(u)}
                        <span class="pc-who"><span class="nm" title="${esc(userSub(u))}">${esc(personName(u))} ${global ? mifBadge(u.mif) : ''}</span>
                            <span class="bar"><span style="width:${u.n / max * 100}%;background:${DB_MIF_COLOR[u.mif || 0]};"></span></span></span>
                        <span class="pc-n">${fmt(u.n)}<small>${pct(u.n, p.total)}%</small></span></li>`).join('');
                    const nUser = p.users.filter(u => u.n > 0).length;
                    return `<div class="db-proc ${empty ? 'is-empty' : ''}" data-proc="${p.key}" ${empty ? '' : 'role="button" tabindex="0"'}>
                        <div class="pc-head"><span class="pc-ico"><i class="bi ${p.icon}"></i></span>
                            <div class="pc-title">${esc(p.label)}</div>${empty || !nUser ? '' : '<span class="pc-more">Semua <i class="bi bi-chevron-right"></i></span>'}</div>
                        <div class="pc-num"><b>${fmt(p.total)}</b><span class="u">kali</span>${delta}</div>
                        ${split}
                        ${empty ? '<div class="db-empty py-2">Belum ada aktivitas pada periode ini.</div>' : `<ol class="pc-top">${rows || '<li class="text-muted" style="display:block;font-size:12px;">Hanya dari sistem / API.</li>'}</ol>`}
                        ${empty ? '' : `<div class="pc-foot"><span><i class="bi bi-person me-1"></i>${fmt(nUser)} user</span>${p.system ? `<span><i class="bi bi-cpu me-1"></i>${fmt(p.system)} dari sistem / API</span>` : ''}</div>`}
                    </div>`;
                }).join('');
                return `<div class="db-stage"><div class="db-stage-head"><h3>${esc(st)}</h3><span>${fmt(stageTotal(st))} proses</span></div><div class="db-procs">${cards}</div></div>`;
            }).join('');
            $('#dbProcs').html(html || '<div class="db-empty">Belum ada aktivitas.</div>');
        }

        function openProc(key) {
            const p = dbProcData && dbProcData.list.find(x => x.key === key);
            if (!p || !p.users.length) return;
            dbPmKey = key;
            dbPmMif = dbMif ? String(dbMif) : '';
            $('#dbPmIco').html(`<i class="bi ${p.icon}"></i>`);
            $('#dbPmTitle').text(p.label);
            renderProcModal();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('dbProcModal')).show();
        }
        function renderProcModal() {
            const p = dbProcData.list.find(x => x.key === dbPmKey);
            const list = p.users.filter(u => !dbPmMif || String(u.mif || 0) === dbPmMif);
            const tot = list.reduce((a, u) => a + u.n, 0);
            const max = Math.max(1, ...list.map(u => u.n));
            $('#dbPmSub').text(`${p.stage} · ${fmt(tot)} kali · ${fmt(list.length)} user${dbPmMif ? ' · ' + (dbPmMif === '0' ? 'Tanpa MIF' : 'MIF ' + dbPmMif) : ''}`);
            $('#dbPmMif').toggle(!dbMif).html([['', 'Semua'], ['1', 'MIF 1'], ['2', 'MIF 2'], ['0', 'Tanpa MIF']]
                .filter(([v]) => !v || p.users.some(u => String(u.mif || 0) === v))
                .map(([v, l]) => `<button type="button" data-pm="${v}" class="${v === dbPmMif ? 'active' : ''}">${l}</button>`).join(''));
            $('#dbPmBody').html(list.map((u, i) => `<tr>
                <td class="text-muted fw-semibold">${i + 1}</td>
                <td><div class="d-flex align-items-center gap-2">${avatar(u)}<div><div class="fw-semibold">${esc(personName(u))}</div><div class="text-muted" style="font-size:11px;">${esc(userSub(u))}</div></div></div></td>
                <td>${mifBadge(u.mif)}</td>
                <td class="text-end fw-bold">${fmt(u.n)}</td>
                <td><div class="d-flex align-items-center gap-2"><div class="rk-bar flex-grow-1"><span style="width:${u.n / max * 100}%;background:${DB_MIF_COLOR[u.mif || 0]};"></span></div><span class="text-muted" style="font-size:11px;width:32px;">${pct(u.n, tot)}%</span></div></td>
                <td class="text-muted" style="white-space:nowrap;">${fmtTime(u.last_at, true)}</td></tr>`).join('')
                || '<tr><td colspan="6" class="text-center text-muted py-3">Tidak ada user.</td></tr>');
        }

        function renderWorkmap() {
            const P = dbProcData;
            if (!P) return;
            const cols = P.list.filter(p => P.users.some(u => u.counts[p.key]));
            const colMax = Object.fromEntries(cols.map(p => [p.key, Math.max(1, ...P.users.map(u => u.counts[p.key] || 0))]));
            const q = String($('#dbWmSearch').val() || '').trim().toLowerCase();
            const sort = $('#dbWmSort').val();
            let users = P.users.filter(u => !q || (personName(u) + ' ' + userSub(u)).toLowerCase().includes(q));
            const sorter = { total: (a, b) => b.total - a.total, name: (a, b) => personName(a).localeCompare(personName(b)),
                last: (a, b) => String(b.last_at).localeCompare(String(a.last_at)) }[sort];
            users = users.slice().sort(sorter);
            const groups = dbMif ? [[Number(dbMif), users]] : [1, 2, 0].map(m => [m, users.filter(u => (u.mif || 0) === m)]).filter(([, g]) => g.length);
            const head = `<thead><tr><th class="c-user">User</th>${cols.map(p =>
                `<th title="${esc(p.label)} -- klik untuk ranking" data-proc="${p.key}"><i class="bi ${p.icon}"></i>${esc(DB_PROC_SHORT[p.key] || p.label)}</th>`).join('')}
                <th>Total</th><th>Terakhir aktif</th></tr></thead>`;
            const span = cols.length + 3;
            const body = groups.map(([m, g]) => {
                const gt = g.reduce((a, u) => a + u.total, 0);
                const grp = groups.length > 1 || !dbMif ? `<tr class="grp"><td colspan="${span}"><span class="db-ava me-1" style="width:10px;height:10px;background:${DB_MIF_COLOR[m]};"></span>${m ? 'MIF ' + m : 'Tanpa MIF'} · ${fmt(g.length)} user · ${fmt(gt)} proses</td></tr>` : '';
                return grp + g.map(u => `<tr>
                    <td class="c-user"><div class="u-cell">${avatar(u)}<div><span class="nm">${esc(personName(u))}</span><small>${esc(userSub(u))}</small></div></div></td>
                    ${cols.map(p => {
                        const n = u.counts[p.key] || 0;
                        if (!n) return '<td class="cell zero">·</td>';
                        const a = 0.08 + 0.62 * (n / colMax[p.key]);
                        const rgb = (u.mif === 2) ? '234,88,12' : (u.mif === 1 ? '37,99,235' : '113,113,122');
                        return `<td class="cell" style="background:rgba(${rgb},${a.toFixed(2)});color:${a > .45 ? '#fff' : 'var(--ink)'};" title="${esc(personName(u))} · ${esc(p.label)}: ${fmt(n)}">${fmt(n)}</td>`;
                    }).join('')}
                    <td class="tot">${fmt(u.total)}</td>
                    <td class="text-muted">${fmtTime(u.last_at, true)}</td></tr>`).join('');
            }).join('');
            $('#dbWorkmap').html(users.length ? head + `<tbody>${body}</tbody>` : '<tbody><tr><td class="db-empty">Tidak ada user.</td></tr></tbody>');
            $('#dbWmHint').text(`${fmt(users.length)} user · ${fmt(cols.length)} proses aktif. Warna makin tebal = makin sering di proses itu (biru MIF 1, oranye MIF 2).`);
        }

        $(document).on('click', '#dbProcStage button', function() { dbProcStage = String($(this).data('stage') || ''); renderProcesses(); });
        $(document).on('click keydown', '.db-proc:not(.is-empty)', function(e) {
            if (e.type === 'keydown' && e.key !== 'Enter') return;
            openProc(this.dataset.proc);
        });
        $(document).on('click', '#dbWorkmap thead th[data-proc]', function() { openProc(this.dataset.proc); });
        $(document).on('click', '#dbPmMif button', function() { dbPmMif = String($(this).data('pm') ?? ''); renderProcModal(); });
        $(document).on('input', '#dbWmSearch', renderWorkmap);
        $(document).on('change', '#dbWmSort', renderWorkmap);

        // ============================================================
        // ANALITIK GRAFIK
        // ============================================================
        const DB_PROC_PAL = ['#2563eb', '#ea580c', '#0d9488', '#9333ea', '#ca8a04', '#db2777', '#0891b2', '#65a30d', '#dc2626', '#4f46e5',
            '#0f766e', '#c2410c', '#7c3aed', '#a16207', '#be185d', '#0e7490', '#4d7c0f', '#b91c1c', '#475569', '#78716c'];
        const procColor = key => DB_PROC_PAL[Math.max(0, Object.keys(DB_PROC_SHORT).indexOf(key)) % DB_PROC_PAL.length];
        const DB_STAGE_COLORS = { 'Export': '#2563eb', 'Import': '#db2777', 'Security Gate': '#0d9488' };
        const dbGrid = 'rgba(148,163,184,.18)';
        // buat ulang grafik; data kosong -> keterangan di tengah area grafik
        function dbChart(id, cfg, emptyText) {
            if (dbCharts[id]) dbCharts[id].destroy();
            const el = document.getElementById(id);
            if (!el) return;
            dbCharts[id] = new Chart(el, cfg);
            const total = cfg.data.datasets.reduce((a, ds) => a + ds.data.reduce((x, v) => x + (Number(v) || 0), 0), 0);
            const box = el.parentNode;
            let msg = box.querySelector('.db-chart-empty');
            if (!total) {
                if (!msg) { msg = document.createElement('div'); msg.className = 'db-chart-empty'; box.appendChild(msg); }
                msg.textContent = emptyText || 'Belum ada data pada periode ini.';
                msg.style.display = '';
            } else if (msg) {
                msg.style.display = 'none';
            }
        }
        const dbLegend = { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'rectRounded', padding: 10, font: { size: 11 } } };
        const valOf = c => typeof c.parsed === 'number' ? c.parsed : (c.chart.options.indexAxis === 'y' ? c.parsed.x : c.parsed.y);
        const dbTip = (unit, extra) => Object.assign({}, dbTooltip, { filter: c => valOf(c) !== 0,
            callbacks: { label: c => ` ${c.dataset.label || c.label}: ${fmt(valOf(c))}${unit ? ' ' + unit : ''}` } }, extra || {});
        const hAxis = stacked => ({ x: { stacked: !!stacked, beginAtZero: true, grid: { color: dbGrid }, border: { display: false }, ticks: { precision: 0, callback: v => fmt(v) } },
            y: { stacked: !!stacked, grid: { display: false }, border: { color: 'rgba(148,163,184,.35)' }, ticks: { font: { size: 11 } } } });

        function renderAnalytics(d) {
            const P = d.processes || { list: [], users: [] };
            const bucket = d.range.bucket;

            // 1. tren proses kerja: 6 proses terbanyak + "Lainnya"
            const pt = d.proc_trend || { labels: [], series: {} };
            const keys = Object.keys(pt.series).sort((a, b) => pt.series[b].reduce((x, y) => x + y, 0) - pt.series[a].reduce((x, y) => x + y, 0));
            const main = keys.slice(0, 6), rest = keys.slice(6);
            const lbl = k => (P.list.find(p => p.key === k) || {}).label || k;
            const ds = main.map(k => ({ label: lbl(k), data: pt.series[k], borderColor: procColor(k), backgroundColor: procColor(k), borderWidth: 2, tension: .3, pointRadius: 0, pointHoverRadius: 4 }));
            if (rest.length) ds.push({ label: 'Lainnya', data: pt.labels.map((_, i) => rest.reduce((a, k) => a + pt.series[k][i], 0)), borderColor: '#a1a1aa', backgroundColor: '#a1a1aa', borderDash: [4, 4], borderWidth: 1.5, tension: .3, pointRadius: 0 });
            $('#dbPtHint').text(keys.length ? `${keys.length} proses aktif${keys.length > 6 ? ' · 6 teratas ditampilkan terpisah' : ''}` : '');
            dbChart('dbProcTrend', { type: 'line', data: { labels: pt.labels.map(l => bucketLabel(l, bucket)), datasets: ds },
                options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: dbLegend, tooltip: dbTip('kali', { itemSort: (a, b) => b.raw - a.raw }) },
                    scales: { x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } }, y: { beginAtZero: true, grid: { color: dbGrid }, border: { display: false }, ticks: { precision: 0, callback: v => fmt(v) } } } } });

            // 2. komposisi Export vs Security
            const stages = [...new Set(P.list.map(p => p.stage))];
            const stTot = stages.map(st => P.list.filter(p => p.stage === st).reduce((a, p) => a + p.total, 0));
            const all = stTot.reduce((a, b) => a + b, 0) || 1;
            dbChart('dbStageDonut', { type: 'doughnut', data: { labels: stages, datasets: [{ data: stTot, backgroundColor: stages.map(st => DB_STAGE_COLORS[st] || '#a1a1aa'), borderColor: 'rgba(255,255,255,.9)', borderWidth: 2, hoverOffset: 6 }] },
                options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: dbLegend,
                    tooltip: Object.assign({}, dbTooltip, { callbacks: { label: c => ` ${c.label}: ${fmt(c.parsed)} proses (${Math.round(c.parsed / all * 100)}%)` } }) } } });

            // 3. proses per MIF (semua factory = MIF 1 vs MIF 2 vs tanpa MIF; filter MIF = 1 seri)
            const withTotal = P.list.filter(p => p.total > 0);
            const mifs = dbMif ? [Number(dbMif)] : [1, 2, 0].filter(m => withTotal.some(p => p.by_mif[m]));
            $('#dbPmTitle2').text(dbMif ? `Proses MIF ${dbMif}` : 'Proses per MIF');
            dbChart('dbProcMif', { type: 'bar', data: { labels: withTotal.map(p => DB_PROC_SHORT[p.key] || p.label),
                    datasets: mifs.map(m => ({ label: m ? 'MIF ' + m : 'Tanpa MIF / sistem', data: withTotal.map(p => dbMif ? p.total - p.system : p.by_mif[m]), backgroundColor: DB_MIF_COLOR[m], borderRadius: 4, maxBarThickness: 16 })) },
                options: { indexAxis: 'y', maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: dbLegend, tooltip: dbTip('kali') }, scales: hAxis(true) } });

            // 4. top 10 user, ditumpuk per proses
            const top = P.users.slice(0, 10);
            const procKeys = P.list.map(p => p.key).filter(k => top.some(u => u.counts[k]));
            dbChart('dbTopUsers', { type: 'bar', data: { labels: top.map(u => personName(u) + (u.mif && !dbMif ? ` · MIF ${u.mif}` : '')),
                    datasets: procKeys.map(k => ({ label: DB_PROC_SHORT[k] || k, data: top.map(u => u.counts[k] || 0), backgroundColor: procColor(k), borderRadius: 3, maxBarThickness: 20 })) },
                options: { indexAxis: 'y', maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                    plugins: { legend: Object.assign({}, dbLegend, { labels: Object.assign({}, dbLegend.labels, { font: { size: 10.5 }, padding: 6 }) }), tooltip: dbTip('kali', { itemSort: (a, b) => b.raw - a.raw }) }, scales: hAxis(true) } });

            // 5. user aktif, login & login gagal
            const pe = d.people || { labels: [], users: [], logins: [], failed: [] };
            $('#dbPeopleHint').text(pe.users.length ? `maks ${fmt(Math.max(...pe.users))} user aktif per ${bucket === 'hour' ? 'jam' : 'hari'}` : '');
            dbChart('dbPeople', { data: { labels: pe.labels.map(l => bucketLabel(l, bucket)), datasets: [
                    { type: 'bar', label: 'Login', data: pe.logins, backgroundColor: 'rgba(37,99,235,.35)', borderRadius: 3, order: 3 },
                    { type: 'bar', label: 'Login gagal', data: pe.failed, backgroundColor: 'rgba(220,38,38,.65)', borderRadius: 3, order: 2 },
                    { type: 'line', label: 'User aktif', data: pe.users, borderColor: '#0f172a', backgroundColor: '#0f172a', borderWidth: 2, tension: .3, pointRadius: 2, order: 1 }] },
                options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: dbLegend, tooltip: dbTip('') },
                    scales: { x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } }, y: { beginAtZero: true, grid: { color: dbGrid }, border: { display: false }, ticks: { precision: 0 } } } } });

            // 6. heatmap hari x jam
            const wh = d.weekhour || [];
            const days = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
            const mx = Math.max(1, ...wh.flat());
            let peak = [0, 0];
            wh.forEach((row, di) => row.forEach((n, h) => { if (n > wh[peak[0]][peak[1]]) peak = [di, h]; }));
            let html = '<div></div>' + Array.from({ length: 24 }, (_, h) => `<div class="hr">${h % 3 === 0 ? String(h).padStart(2, '0') : ''}</div>`).join('');
            wh.forEach((row, di) => {
                html += `<div class="lbl">${days[di]}</div>` + row.map((n, h) => `<div class="c" style="${n ? `background:rgba(37,99,235,${(0.1 + 0.85 * n / mx).toFixed(2)});` : ''}"
                    title="${days[di]} ${String(h).padStart(2, '0')}:00–${String(h + 1).padStart(2, '0')}:00 · ${fmt(n)} aktivitas"></div>`).join('');
            });
            $('#dbWeekHour').html(html);
            $('#dbWhHint').text(wh.flat().some(v => v) ? `Tersibuk ${days[peak[0]]} jam ${String(peak[1]).padStart(2, '0')}:00 · ${fmt(wh[peak[0]][peak[1]])} aktivitas` : '');
        }

        const logTextLong = s => String(s ?? '').length > 170;
        $(document).on('click', '.db-feed-item .f-more', function() {
            const d = $(this).prev('.f-desc').toggleClass('clamp');
            $(this).text(d.hasClass('clamp') ? 'selengkapnya' : 'ringkas');
        });

        function renderList(sel, rows, emptyText, freshIds) {
            if (!rows.length) {
                $(sel).html(`<div class="db-empty">${emptyText}</div>`);
                return;
            }
            $(sel).html(rows.map(r => {
                const bad = DB_PROBLEM.includes(r.action);
                return `<div class="db-feed-item ${bad ? 'is-bad' : ''} ${freshIds && freshIds.has(r.id) ? 'is-new' : ''}">
                    <i class="bi ${bad ? 'bi-exclamation-triangle-fill' : 'bi-circle-fill'}" ${bad ? '' : 'style="font-size:6px;margin-top:6px;"'}></i>
                    <div>
                        <div class="f-top">
                            <span>
                                <span class="db-tag"><i style="background:${modColor(r.module)};"></i>${esc(modLabel(r.module))}</span>
                                <span class="${bad ? 'db-status' : 'f-meta'}" style="margin-left:6px;">${esc(actLabel(r.action))}</span>
                            </span>
                            <span class="f-meta">${fmtTime(r.at)}</span>
                        </div>
                        <div class="f-desc ${logTextLong(r.description) ? 'clamp' : ''}">${esc(r.description)}</div>
                        ${logTextLong(r.description) ? '<button type="button" class="f-more">selengkapnya</button>' : ''}
                        <div class="f-meta">${r.mif ? `<span class="db-mif m${r.mif} me-1">MIF ${r.mif}</span>` : ''}${esc(r.user)}${r.group ? ' · ' + esc(r.group) : ''}${r.ip ? ' · ' + esc(r.ip) : ''}</div>
                    </div>
                </div>`;
            }).join(''));
        }

        function renderMatrix(matrix) {
            if (!matrix.length) {
                $('#dbMatrix').html('<tbody><tr><td class="db-empty">Belum ada aktivitas.</td></tr></tbody>');
                return;
            }
            const mods = [...new Set(matrix.map(r => r.module))].sort(modSort);
            const actOrder = Object.keys(DB_ACTION_LABELS);
            const acts = [...new Set(matrix.map(r => r.action))]
                .sort((a, b) => (actOrder.indexOf(a) < 0 ? 99 : actOrder.indexOf(a)) - (actOrder.indexOf(b) < 0 ? 99 : actOrder.indexOf(b)));
            const cell = {};
            matrix.forEach(r => cell[r.module + '|' + r.action] = r.n);
            const rowTotal = m => acts.reduce((a, x) => a + (cell[m + '|' + x] || 0), 0);
            const colTotal = x => mods.reduce((a, m) => a + (cell[m + '|' + x] || 0), 0);
            const grand = mods.reduce((a, m) => a + rowTotal(m), 0);
            $('#dbMatrix').html(`
                <thead><tr><th>Modul</th>${acts.map(x => `<th class="num">${esc(actLabel(x))}</th>`).join('')}<th class="num">Total</th></tr></thead>
                <tbody>${mods.map(m => `<tr>
                    <td><span class="db-tag"><i style="background:${modColor(m)};"></i>${esc(modLabel(m))}</span></td>
                    ${acts.map(x => {
                        const v = cell[m + '|' + x] || 0;
                        const bad = DB_PROBLEM.includes(x) && v > 0;
                        return `<td class="num ${v ? '' : 'text-muted'}" ${bad ? 'style="color:var(--critical);font-weight:600;"' : ''}>${v ? fmt(v) : '–'}</td>`;
                    }).join('')}
                    <td class="num fw-semibold">${fmt(rowTotal(m))}</td>
                </tr>`).join('')}</tbody>
                <tfoot><tr><td class="fw-semibold">Total</td>${acts.map(x => `<td class="num fw-semibold">${fmt(colTotal(x))}</td>`).join('')}<td class="num fw-semibold">${fmt(grand)}</td></tr></tfoot>
            `);
        }

        // ===== Periode =====
        function dbPeriod() {
            if (DB_PRESETS[dbRange.label]) return DB_PRESETS[dbRange.label]();
            return [moment(dbRange.from), moment(dbRange.to)];
        }
        function dbPeriodParams() {
            const [a, b] = dbPeriod();
            return { from: a.format('YYYY-MM-DD'), to: b.format('YYYY-MM-DD'), mif: dbMif };
        }
        function dbPeriodText() {
            const [a, b] = dbPeriod();
            const txt = a.isSame(b, 'day') ? a.format('D MMM YYYY') : `${a.format('D MMM YYYY')} – ${b.format('D MMM YYYY')}`;
            $('#dbRangeText').text(DB_PRESETS[dbRange.label] ? dbRange.label : txt);
            $('#dbRange').attr('title', txt + ' (klik untuk ganti periode)');
        }
        function dbInitPeriod() {
            const [a, b] = dbPeriod();
            $('#dbRange').daterangepicker({
                startDate: a, endDate: b, maxDate: moment(), opens: 'left', showDropdowns: true, alwaysShowCalendars: true,
                ranges: Object.fromEntries(Object.entries(DB_PRESETS).map(([k, fn]) => [k, fn()])),
                locale: { format: 'DD/MM/YYYY', applyLabel: 'Terapkan', cancelLabel: 'Batal', customRangeLabel: 'Custom',
                    daysOfWeek: ['Mg', 'Sn', 'Sl', 'Rb', 'Km', 'Jm', 'Sb'],
                    monthNames: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'], firstDay: 1 },
            }, function(start, end, label) {
                dbRange = DB_PRESETS[label] ? { label } : { label: 'Custom', from: start.format('YYYY-MM-DD'), to: end.format('YYYY-MM-DD') };
                try { localStorage.setItem('eximDashboardPeriode', JSON.stringify(dbRange)); } catch (e) {}
                dbPeriodText();
                dbLoad();
            });
            dbPeriodText();
        }

        // ============================================================
        // INIT
        // ============================================================
        $(function() {
            dbInitPeriod();
            $('#dbMif button').removeClass('active').filter(`[data-mif="${dbMif}"]`).addClass('active');
            $('#dbMif').on('click', 'button', function() {
                dbMif = String($(this).data('mif') ?? '');
                try { localStorage.setItem('eximDashboardMif', dbMif); } catch (e) {}
                $('#dbMif button').removeClass('active');
                $(this).addClass('active');
                dbLoad();
            });
            $('#dbAuto').on('change', dbSchedule);
            @if ($ready)
                dbLoad();
                dbSchedule();
            @endif
        });
    </script>
@endsection
