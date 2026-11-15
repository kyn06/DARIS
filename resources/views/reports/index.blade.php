<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | DARIS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261115a">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { align-items: stretch; background: var(--bg-page, #f5f7f4); color: var(--text-primary, #172017); display: block; justify-content: flex-start; padding: 0; }
        .header { align-items: center; background: var(--bg-sidebar, #123c1b); color: #fff; display: flex; justify-content: space-between; gap: 16px; padding: 22px 30px; }
        .header h1 { font-size: 24px; margin-bottom: 4px; }
        .header p { color: rgba(255,255,255,0.75); font-size: 13px; }
        .header a { background: var(--surface-primary, #fff); border-radius: 8px; color: var(--text-secondary, #123c1b); padding: 10px 14px; text-decoration: none; }
        .wrap { max-width: 1320px; margin: 0 auto; padding: 18px 28px; }
        .report-section { margin-bottom: 20px; }
        .section-heading { align-items: end; display: flex; justify-content: space-between; margin-bottom: 10px; }
        .section-heading h2 { color: var(--text-primary, #123c1b); font-size: 18px; margin: 0; }
        .section-heading p { color: var(--text-muted, #637060); font-size: 12px; margin: 3px 0 0; }
        .cards { display: grid; gap: 8px; grid-template-columns: repeat(9, minmax(0, 1fr)); }
          .card, .panel, .filters { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 8px; box-shadow: var(--sicms-shadow, 0 3px 12px rgba(18, 60, 27, 0.06)); }
          .card { min-height: 60px; padding: 10px 12px; }
        .card span { color: var(--text-muted, #637060); display: block; font-size: 11px; line-height: 1.3; margin-bottom: 8px; min-height: 24px; }
        .card strong { color: var(--text-primary, #123c1b); font-size: 22px; line-height: 1; }
        .filters { margin-bottom: 28px; padding: 20px; }
        .filter-groups { display: grid; gap: 16px; }
        .filter-group { border: 0; border-top: 1px solid var(--divider, #e4ece2); margin: 0; padding: 16px 0 0; }
        .filter-group:first-child { border-top: 0; padding-top: 0; }
        .filter-group legend { color: var(--text-primary, #123c1b); font-size: 13px; font-weight: 700; padding: 0 10px 0 0; }
        .filter-grid { display: grid; gap: 14px; grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .filter-grid.two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .field { display: flex; flex-direction: column; gap: 6px; }
        label { color: var(--text-secondary, #536052); font-size: 13px; }
        input, select { background: var(--input-bg, #fff); border: 1px solid var(--input-border, #b9c7b7); border-radius: 8px; color: var(--text-primary, #172017); font: inherit; padding: 10px 12px; }
        .actions { align-items: center; border-top: 1px solid var(--divider, #e4ece2); display: flex; flex-wrap: wrap; gap: 10px; justify-content: flex-end; margin-top: 18px; padding-top: 18px; }
        .btn { align-items: center; border: 0; border-radius: 8px; cursor: pointer; display: inline-flex; font: inherit; gap: 7px; min-height: 40px; padding: 10px 14px; text-decoration: none; }
        .btn-primary { background: var(--accent, #1A9D00); color: #fff; }
        .btn-secondary { background: var(--surface-accent, #eef5ed); color: var(--text-secondary, #123c1b); }
        .charts { display: grid; gap: 12px; grid-template-columns: repeat(3, minmax(0, 1fr)); margin-bottom: 20px; }
        .panel { padding: 14px 16px; }
        .panel h2 { color: var(--text-primary, #123c1b); font-size: 15px; margin-bottom: 10px; }
        .chart-box { height: 300px; position: relative; }
        .table-wrap { overflow-x: auto; }
        table { border-collapse: collapse; min-width: 980px; width: 100%; }
        th, td { border-bottom: 1px solid var(--divider, #edf4eb); padding: 11px 10px; text-align: left; }
        th { background: var(--surface-soft, #f4f8f3); color: var(--text-secondary, #536052); font-size: 12px; text-transform: uppercase; }
        td { color: var(--text-primary, #172017); font-size: 13px; }
        @media (max-width: 1100px) {
            .cards { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .charts { grid-template-columns: 1fr; }
        }
        @media print {
            .sidebar, .app-topbar, .filters, .actions, .reports-toolbar, .report-tabs, .sicms-pagination, script { display: none !important; }
            .dashboard-shell { display: block; visibility: visible !important; }
            body { background: #fff; }
            .wrap { max-width: none; padding: 0; }
            .print-report-header { display: block !important; margin-bottom: 18px; }
            article.panel, .card { break-inside: avoid; }
            .wrap .panel:hover, .wrap .card:hover { box-shadow: none !important; transform: none !important; }
            .sex-disaggregated { break-inside: avoid; }
            .table-wrap { overflow: visible; }
        }
        .print-report-header { display: none; }
        .print-brand { align-items: center; display: flex; gap: 12px; }
        .print-brand img { height: 54px; width: 54px; }
        .print-filters { color: #536052; font-size: 12px; margin-top: 8px; }
        .filter-error { background: #fff5f5; border: 1px solid #dc3545; border-radius: 8px; color: #b42318; margin-bottom: 16px; padding: 12px 14px; }
        .chart-empty { align-items: center; color: #637060; display: none; inset: 0; justify-content: center; position: absolute; }
        .hearing-section { background: transparent; border: none; margin-bottom: 20px; padding: 0; }
        .hearing-stats { display: grid; gap: 8px; grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .hearing-stat { border-top: 3px solid #1A9D00; min-height: 60px; padding: 10px 12px; }
        .hearing-stat span { color: #637060; display: block; font-size: 11px; margin-bottom: 6px; }
        .hearing-stat strong { color: #123c1b; font-size: 20px; }
        @media (max-width: 700px) {
            .wrap { padding: 18px 14px; }
            .cards, .filter-grid, .filter-grid.two, .hearing-stats { grid-template-columns: 1fr; }
            .actions { align-items: stretch; flex-direction: column; }
            .btn { justify-content: center; width: 100%; }
            .reports-toolbar { align-items: stretch; flex-direction: column; }
        }

        /* ===== Modernized reports (matches dashboard) ===== */
        .wrap .panel,
        .wrap .card {
            background: #fff !important;
            border: 1px solid rgba(219, 231, 216, .9) !important;
            border-radius: 14px !important;
            box-shadow: 0 4px 16px rgba(18, 60, 27, .06) !important;
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .wrap .panel:hover,
        .wrap .card:hover {
            box-shadow: 0 12px 28px rgba(18, 60, 27, .13) !important;
            transform: translateY(-2px);
        }

        .section-heading h2 {
            align-items: center;
            display: flex;
            font-size: 15.5px;
            gap: 9px;
            margin: 0;
        }

        /* .section-heading h2::before {
            background: #1A9D00;
            border-radius: 999px;
            content: "";
            display: inline-block;
            height: 8px;
            width: 8px;
        } */

        .cards .card span {
            color: #5f6f5c;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: .03em;
            margin-bottom: 6px;
            min-height: 0;
            text-transform: uppercase;
        }

        .cards .card strong {
            color: #123c1b;
            font-size: 22px;
        }

        .cards .card[data-summary="total_cases"] {
            background: linear-gradient(135deg, #1a9d00 0%, #123c1b 78%) !important;
            border-color: transparent !important;
        }

        .cards .card[data-summary="total_cases"]:hover {
            box-shadow: 0 16px 34px rgba(18, 60, 27, .38) !important;
        }

        .wrap .card[data-summary="total_cases"] strong {
            color: #fff;
        }

        .wrap .card[data-summary="total_cases"] span {
            color: rgba(255, 255, 255, .88);
        }

        .hearing-section {
            background: transparent;
            border: none;
            margin-bottom: 20px;
            padding: 0;
        }

        .hearing-stat span {
            color: #5f6f5c;
            font-size: 12px;
            letter-spacing: .03em;
            text-transform: uppercase;
        }

        .wrap input,
        .wrap select {
            border-radius: 10px;
        }

        .wrap input:focus,
        .wrap select:focus {
            border-color: #1A9D00;
            outline: 2px solid rgba(26, 157, 0, .18);
        }

        .wrap table th {
            background: #f4f8f3;
        }

        .wrap table td {
            vertical-align: middle;
        }

        .wrap table tbody tr:hover td {
            background: #f7faf6;
        }

        .reports-toolbar {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: space-between;
            margin-bottom: 28px;
        }

        .filters-host {
            position: relative;
        }

        /* Report filters stay open while their AJAX request runs. The shared
           loading class fades ordinary forms, which made this floating panel
           translucent and exposed the dashboard underneath during updates. */
        .filters-host.sicms-ajax-loading {
            opacity: 1;
            pointer-events: auto;
        }

        .filters-host.sicms-ajax-loading .filters-toggle-btn {
            cursor: progress;
        }

        .filters-host.sicms-ajax-loading .filters-toggle-btn > i {
            animation: report-filter-loading .75s linear infinite;
        }

        @keyframes report-filter-loading {
            to { transform: rotate(360deg); }
        }

        .filters-toggle-btn {
            align-items: center;
            background: #fff;
            border: 1px solid #bfd0bc;
            border-radius: 6px;
            color: #172017;
            cursor: pointer;
            display: inline-flex;
            font: inherit;
            font-size: 13.5px;
            font-weight: 700;
            gap: 8px;
            padding: 9px 16px;
            transition: background-color .15s ease, border-color .15s ease, color .15s ease;
        }

        .filters-toggle-btn:hover {
            border-color: #1A9D00;
            color: #167a22;
        }

        .filters-count {
            align-items: center;
            background: #e6f3ea;
            border-radius: 999px;
            color: #1a8c2b;
            display: inline-flex;
            font-size: 11px;
            height: 20px;
            justify-content: center;
            min-width: 20px;
            padding: 0 6px;
        }

        #reportFilters.is-active .filters-toggle-btn,
        #reportFilters.is-active .filters-toggle-btn:hover {
            background: #1A9D00;
            border-color: #1A9D00;
            color: #fff;
        }

        #reportFilters.is-active .filters-count {
            background: #fff;
        }

        .filters-popover {
            background: #fff;
            border: 1px solid rgba(191, 208, 188, .75);
            border-radius: 14px;
            box-shadow: 0 18px 45px rgba(15, 40, 21, .22);
            display: none;
            left: 0;
            padding: 16px 18px;
            position: absolute;
            top: calc(100% + 10px);
            width: min(720px, calc(100vw - 56px));
            z-index: 500;
        }

        .filters-popover.open {
            animation: sicmsReportPop .18s ease-out;
            display: block;
        }

        @keyframes sicmsReportPop {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .filters-popover .actions {
            border-top: 1px solid #e4ece2;
            margin-top: 16px;
        }

        .report-filter-chips {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            flex-basis: 100%;
            margin: 0;
            order: 3;
        }

        .report-filter-chips:empty { display: none; }

        .active-filter-chip {
            align-items: center;
            background: #edf8ed;
            border: 1px solid #cce5ca;
            border-radius: 999px;
            color: #176d25;
            display: inline-flex;
            font-size: 11.5px;
            font-weight: 700;
            gap: 6px;
            line-height: 1;
            padding: 6px 7px 6px 10px;
        }

        .active-filter-chip button {
            align-items: center;
            background: transparent;
            border: 0;
            border-radius: 50%;
            color: inherit;
            cursor: pointer;
            display: inline-flex;
            height: 20px;
            justify-content: center;
            padding: 0;
            width: 20px;
        }

        .active-filter-chip button:hover { background: rgba(26, 157, 0, .13); }

        .chart-box.has-breakdown { align-items: center; display: grid; gap: 12px; grid-template-columns: minmax(125px, .85fr) minmax(155px, 1.15fr); }
        .chart-visual { height: 100%; min-height: 0; min-width: 0; position: relative; }
        .chart-breakdown { align-content: center; display: grid; gap: 7px; min-width: 0; }
        .chart-breakdown-row { align-items: center; display: grid; gap: 7px; grid-template-columns: 8px minmax(0, 1fr); }
        .chart-breakdown-dot { border-radius: 50%; height: 8px; width: 8px; }
        .chart-breakdown-copy { color: #596756; font-size: 9.5px; line-height: 1.25; min-width: 0; }
        .chart-breakdown-copy strong { color: #263326; font-weight: 700; }
        .chart-card-heading { align-items: flex-start; display: flex; gap: 8px; justify-content: space-between; position: relative; }
        .chart-card-heading h2 { margin-bottom: 0; min-width: 0; }
        .chart-legend { flex: none; margin-left: auto; position: relative; z-index: 5; }
        .chart-legend > summary { align-items: center; border-radius: 6px; color: #176d25; cursor: pointer; display: inline-flex; font-size: 11px; font-weight: 700; justify-content: center; list-style: none; min-height: 44px; min-width: 52px; padding: 0 8px; text-decoration: underline; text-underline-offset: 2px; }
        .chart-legend > summary::-webkit-details-marker { display: none; }
        .chart-legend > summary:focus-visible { outline: 2px solid #1a9d00; outline-offset: 2px; }
        .chart-legend-popover { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 10px; box-shadow: 0 12px 28px rgba(18, 60, 27, .18); display: none; max-height: min(330px, 55vh); overflow: auto; padding: 12px; position: absolute; right: 0; top: calc(100% + 4px); width: min(360px, calc(100vw - 36px)); }
        .chart-legend:hover .chart-legend-popover,
        .chart-legend[open] .chart-legend-popover { display: block; }
        .chart-legend .chart-breakdown { align-content: start; grid-template-columns: 1fr; }
        .chart-legend .chart-breakdown-row { align-items: start; }
        .chart-legend .chart-breakdown-copy { font-size: 11px; overflow-wrap: anywhere; }
        .analytics-chart-card:has(.chart-legend:hover),
        .analytics-chart-card:focus-within { position: relative; z-index: 6; }
        html[data-theme="dark"] .chart-legend > summary { color: #83e69a; }
        html[data-theme="dark"] .chart-legend > summary:focus-visible { outline-color: #83e69a; }
        html[data-theme="dark"] .chart-legend-popover { background: #17251a; border-color: rgba(131, 230, 154, .28); }
        .analytics-chart-card.is-scroll-chart .chart-box { overflow-x: hidden; overflow-y: auto; padding-right: 5px; scrollbar-color: #bfd7bc transparent; scrollbar-width: thin; }
        .analytics-chart-card.is-scroll-chart .chart-visual { flex: none; min-height: 220px; width: 100%; }

        /* Head of SDRU analytics: compact reference-aligned dashboard. */
        .head-report-analytics .wrap { max-width: none; padding: 18px 20px 28px; }
        .head-report-analytics .reports-toolbar { margin-bottom: 14px; }
        .head-report-analytics .report-section { margin-bottom: 14px; }
        .head-report-analytics #analyticsView > .section-heading { margin: 2px 0 8px; }
        .head-report-analytics .section-heading { align-items: flex-end; display: flex; justify-content: space-between; margin-bottom: 8px; }
        .head-report-analytics .section-heading h2 { font-size: 14px; }
        .head-report-analytics .section-caption { color: #71806e; font-size: 10.5px; margin: 2px 0 0; }
        .head-report-analytics .analytics-summary-grid {
            display: grid;
            gap: 9px;
            margin: 0;
            grid-template-columns: repeat(5, minmax(0, 1fr));
        }
        .head-report-analytics .analytics-kpi {
            align-items: center; display: grid; gap: 10px; grid-template-columns: 36px minmax(0, 1fr); min-height: 72px; padding: 10px 12px;
        }
        .head-report-analytics .analytics-kpi:hover,
        .head-report-analytics .analytics-chart-card:hover { transform: none; }
        .head-report-analytics .analytics-kpi-icon {
            align-items: center; background: var(--kpi-soft, #edf8ed); border-radius: 50%; color: var(--kpi-color, #1a8c2b); display: inline-flex; flex: none; height: 36px; justify-content: center; width: 36px;
        }
        .head-report-analytics .analytics-kpi-icon { background: #eaf7e8; color: #167a22; }
        html[data-theme="dark"] .head-report-analytics .analytics-kpi-icon {
            background: rgba(26, 157, 0, .18) !important;
            border: 1px solid rgba(90, 216, 124, .28);
            color: #5ad87c !important;
            box-shadow: inset 0 0 0 1px rgba(90, 216, 124, .06);
        }
        html[data-theme="dark"] .head-report-analytics .analytics-kpi-icon i { color: inherit !important; }
        html[data-theme="dark"] .head-report-analytics .analytics-kpi-copy strong,
        html[data-theme="dark"] .head-report-analytics .analytics-chart-card h2 { color: #edf8ee !important; }
        html[data-theme="dark"] .head-report-analytics .analytics-kpi-copy span,
        html[data-theme="dark"] .head-report-analytics .chart-subtitle { color: #b9cfbc !important; }
        html[data-theme="dark"] .head-report-analytics .chart-breakdown-copy { color: #c5d8c8; }
        html[data-theme="dark"] .head-report-analytics .chart-breakdown-copy strong { color: #f0fbf2; }
        html[data-theme="dark"] .head-report-analytics .chart-breakdown {
            scrollbar-color: rgba(90, 216, 124, .55) transparent;
        }
        html[data-theme="dark"] .head-report-analytics .analytics-chart-card .chart-box {
            background: rgba(255, 255, 255, .018);
            border: 1px solid rgba(90, 216, 124, .10);
            border-radius: 10px;
            padding: 8px;
        }
        .head-report-analytics .analytics-kpi-copy { display: flex; flex-direction: column; min-width: 0; }
        .head-report-analytics .analytics-kpi-copy strong { color: #172017; font-size: 21px; line-height: 1; order: 1; }
        .head-report-analytics .analytics-kpi-copy span { color: #61705e; font-size: 10.5px; font-weight: 700; letter-spacing: 0; margin: 5px 0 0; order: 2; text-transform: none; }
        .head-report-analytics .analytics-chart-grid { align-items: stretch; display: grid; gap: 10px; grid-auto-rows: 310px; grid-template-columns: repeat(3, minmax(0, 1fr)); margin-bottom: 14px; }
        .head-report-analytics .analytics-chart-card {
            display: flex;
            flex-direction: column;
            height: 100%;
            min-height: 0;
            padding: 12px;
        }
        .head-report-analytics .analytics-chart-grid > .analytics-chart-card {
            align-self: stretch;
            margin-top: 0 !important;
            position: relative;
            top: 0;
            transform: none !important;
        }
        .head-report-analytics .analytics-chart-card h2 { font-size: 12.5px; margin: 0; }
        .head-report-analytics .chart-subtitle { color: #788576; font-size: 10px; margin: 2px 0 7px; }
        .head-report-analytics .analytics-chart-card .chart-box { flex: 1; height: 245px; min-height: 0; }
        .head-report-analytics .sex-disaggregated { margin-top: 4px; }
        .head-report-analytics .sex-charts { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .head-report-analytics .sex-charts { align-items: stretch; grid-auto-rows: 300px; }
        .head-report-analytics .sex-charts .analytics-chart-card { align-self: stretch; display: flex; grid-row: 1; height: 100%; margin: 0 !important; min-height: 0; position: relative; top: 0; transform: none !important; }
        .head-report-analytics .sex-charts .analytics-chart-card:first-child { grid-column: 1; }
        .head-report-analytics .sex-charts .analytics-chart-card:nth-child(2) { grid-column: 2; }
        .head-report-analytics .sex-charts .analytics-chart-card h2 { letter-spacing: 0; text-align: left; text-transform: none; }
        .head-report-analytics .sex-charts .chart-subtitle { flex: none; min-height: 13px; }
        .head-report-analytics .sex-charts .chart-box.has-breakdown { flex: 1; gap: 12px; grid-template-columns: minmax(0, 46%) minmax(0, 54%); height: auto; min-height: 0; }
        .head-report-analytics .sex-charts .chart-visual { align-self: stretch; height: 100%; min-height: 0; }
        .head-report-analytics .sex-charts .chart-breakdown { align-self: stretch; align-content: center; max-height: 220px; overflow-x: hidden; overflow-y: auto; padding: 4px 2px; }
        .head-report-analytics .sex-charts .chart-breakdown-row { min-height: 25px; }
        .head-report-analytics .sex-charts .chart-breakdown-copy { font-size: 10px; overflow-wrap: anywhere; }
        .head-report-analytics .sex-data-range { font-size: 11px; margin: 0; }
        @media (max-width: 1180px) {
            .head-report-analytics .analytics-summary-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .head-report-analytics .analytics-chart-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 720px) {
            .head-report-analytics .wrap { padding: 14px 12px 24px; }
            .head-report-analytics .analytics-summary-grid,
            .head-report-analytics .analytics-chart-grid,
            .head-report-analytics .sex-charts { grid-template-columns: 1fr; }
            .head-report-analytics .analytics-chart-card { min-height: 280px; }
            .head-report-analytics .analytics-chart-grid { grid-auto-rows: minmax(290px, auto); }
            .head-report-analytics .section-heading { align-items: flex-start; flex-direction: column; gap: 3px; }
            .chart-box.has-breakdown { grid-template-columns: 1fr; }
            .chart-box.has-breakdown .chart-visual { min-height: 175px; }
            .chart-breakdown { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .head-report-analytics .sex-charts { grid-auto-rows: 410px; }
            .head-report-analytics .sex-charts .analytics-chart-card,
            .head-report-analytics .sex-charts .analytics-chart-card:first-child,
            .head-report-analytics .sex-charts .analytics-chart-card:nth-child(2) { grid-column: 1; grid-row: auto; }
            .head-report-analytics .sex-charts .chart-box.has-breakdown { grid-template-columns: 1fr; }
            .head-report-analytics .sex-charts .chart-visual { height: 210px; min-height: 210px; }
            .head-report-analytics .sex-charts .chart-breakdown { align-content: start; grid-template-columns: repeat(2, minmax(0, 1fr)); max-height: 130px; }
        }

        .export-group {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .export-label {
            color: #536052;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .04em;
            margin-right: 2px;
            text-transform: uppercase;
        }

        .pdf-columns-overlay { align-items: center; background: rgba(15, 31, 18, .5); display: flex; inset: 0; justify-content: center; padding: 16px; position: fixed; z-index: 1200; }
        .pdf-columns-modal { background: #fff; border-radius: 14px; box-shadow: 0 22px 60px rgba(0,0,0,.25); max-width: 520px; padding: 22px; width: 100%; }
        .pdf-columns-modal h2 { color: #123c1b; font-size: 18px; margin: 0 0 5px; }
        .pdf-columns-modal p { color: #536052; font-size: 13px; margin: 0 0 16px; }
        .pdf-columns-grid { display: grid; gap: 8px 14px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .pdf-columns-grid label { align-items: center; display: flex; font-size: 14px; gap: 8px; }
        .pdf-columns-grid input { accent-color: #1a9d00; height: 16px; width: 16px; }
        .pdf-columns-feedback { color: #b42318; font-size: 13px; min-height: 18px; margin: 12px 0 0; }
        .pdf-columns-actions { align-items: center; display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; margin-top: 16px; }
        .pdf-columns-tools { display: flex; gap: 8px; margin-top: 14px; }
        @media (max-width: 520px) { .pdf-columns-grid { grid-template-columns: 1fr; } .pdf-columns-actions .btn:last-child { width: 100%; } }

        /* ===== Sex-disaggregated data ===== */
        .sex-disaggregated .section-heading h2 {
            letter-spacing: .03em;
            text-transform: uppercase;
        }

        .sex-data-range {
            color: #536052;
            font-size: 13px;
            font-weight: 700;
            margin-top: 2px;
        }

        .sex-charts .panel h2 {
            font-size: 15px;
            letter-spacing: .06em;
            text-align: center;
            text-transform: uppercase;
        }

        /* ===== Report view tabs ===== */
        .report-tabs {
            background: #eef4ec;
            border: 1px solid #d9e5d6;
            border-radius: 12px;
            display: inline-flex;
            flex-wrap: wrap;
            gap: 4px;
            margin-bottom: 22px;
            padding: 5px;
        }
        .report-tab {
            align-items: center;
            border-radius: 8px;
            color: #536052;
            display: inline-flex;
            font-size: 13.5px;
            font-weight: 700;
            gap: 7px;
            padding: 9px 16px;
            text-decoration: none;
            transition: background-color .15s ease, color .15s ease;
        }
        .report-tab:hover {
            color: #123c1b;
        }
        .report-tab.active {
            background: #123c1b;
            color: #fff;
        }

        /* ===== Yearly report ===== */
        .yearly-total {
            font-weight: 700;
            color: #123c1b;
        }
        .comparison-title {
            color: #123c1b;
            font-size: 16px !important;
        }
        .comparison-grid {
            align-items: center;
            display: flex;
            gap: 18px;
            margin-bottom: 16px;
        }
        .comparison-col {
            background: #f7faf6;
            border: 1px solid #e2ecdf;
            border-radius: 12px;
            flex: 1;
            padding: 16px;
        }
        .comparison-col span {
            color: #5f6f5c;
            display: block;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .03em;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .comparison-col strong {
            color: #123c1b;
            font-size: 30px;
        }
        .comparison-col.muted strong {
            color: #637060;
        }
        .comparison-arrow {
            color: #1A9D00;
            font-size: 26px;
            font-weight: 700;
        }
        .comparison-delta {
            align-items: center;
            border-radius: 12px;
            display: flex;
            gap: 12px;
            padding: 14px 16px;
        }
        .comparison-delta strong {
            display: block;
            font-size: 15px;
        }
        .comparison-delta small {
            color: #5f6f5c;
            display: block;
            font-size: 12.5px;
            margin-top: 3px;
        }
        .comparison-badge {
            align-items: center;
            background: #fff;
            border-radius: 50%;
            display: inline-flex;
            height: 34px;
            justify-content: center;
            width: 34px;
        }
        .comparison-empty {
            color: #637060;
            font-size: 13px;
            margin: 0;
        }
        .delta-up {
            color: #1a8c2b;
        }
        .delta-down {
            color: #b42318;
        }
        .delta-flat {
            color: #637060;
        }
        .delta-up {
            background: #edf7ec;
        }
        .delta-down {
            background: #fff4f2;
        }
        .delta-flat {
            background: #f3f5f3;
        }
        .delta-up.comparison-delta, .delta-down.comparison-delta, .delta-flat.comparison-delta {
            background: transparent;
            border: 1px solid #e2ecdf;
        }
        .delta-up.comparison-delta {
            background: #edf7ec;
        }
        .delta-down.comparison-delta {
            background: #fff4f2;
        }
        .delta-flat.comparison-delta {
            background: #f3f5f3;
        }
        .transition-wrap {
            margin-top: 18px;
        }
        #yearlyView .table-wrap table {
            min-width: 640px;
        }
        #yearlyStatusTable, #yearlyClassificationTable, #yearlyTransitionTable, #yearlyMonthlyTable {
            min-width: 640px;
        }
        #yearlyView .panel h2.comparison-title {
            font-size: 16px;
            margin-bottom: 16px;
        }

        /* ===== Print layout =====
           Applied by the print view (?export=print) on screen as well, and added to any
           report page while it prints, so the charts are drawn at their printed size
           (A4 landscape) before the print dialog opens. */
        @page { size: A4 landscape; margin: 10mm; }
        body.report-print-view { background: #fff; }
        body.report-print-view .sidebar, body.report-print-view .app-topbar, body.report-print-view .filters,
        body.report-print-view .actions, body.report-print-view .reports-toolbar, body.report-print-view .report-tabs,
        body.report-print-view .sicms-pagination, body.report-print-view .cookie-banner { display: none !important; }
        body.report-print-view .dashboard-shell { display: block !important; }
        body.report-print-view .app-content { margin: 0 !important; padding: 0 !important; width: auto !important; }
        body.report-print-view .wrap { margin: 0 auto; max-width: none; padding: 0 !important; width: 277mm; }
        body.report-print-view .print-report-header { display: block !important; margin-bottom: 14px; }
        body.report-print-view .charts { gap: 12px; grid-template-columns: repeat(2, minmax(0, 1fr)); margin-bottom: 14px; }
        body.report-print-view .charts > .panel:only-child { grid-column: 1 / -1; }
        body.report-print-view .chart-box { height: 230px; }
        body.report-print-view .wrap .panel, body.report-print-view .wrap .card { box-shadow: none !important; transform: none !important; }
        body.report-print-view .panel { padding: 12px 14px; }
        body.report-print-view .table-wrap { overflow: visible !important; }
        body.report-print-view .chart-legend > summary { display: none; }
        body.report-print-view .chart-legend-popover { border: 0; box-shadow: none; display: block; max-height: none; overflow: visible; padding: 0; position: static; width: auto; }
        body.report-print-view table,
        body.report-print-view #yearlyView .table-wrap table,
        body.report-print-view #yearlyStatusTable, body.report-print-view #yearlyClassificationTable,
        body.report-print-view #yearlyTransitionTable, body.report-print-view #yearlyMonthlyTable { min-width: 0 !important; width: 100% !important; }
        body.report-print-view th, body.report-print-view td { font-size: 9.5px !important; line-height: 1.3; padding: 5px 6px !important; }
        body.report-print-view th { hyphens: manual; overflow-wrap: normal; word-break: normal; }
        body.report-print-view thead { display: table-header-group; }
        body.report-print-view tr { break-inside: avoid; }
        body.report-print-view .section-heading, body.report-print-view .panel h2, body.report-print-view .section-heading h2 { break-after: avoid; page-break-after: avoid; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261019a">
</head>

@php $headAnalyticsOnly = true; @endphp
<body class="{{ $isPrint ? 'report-print-view' : '' }} {{ $headAnalyticsOnly ? 'head-report-analytics' : '' }}">
    <div class="dashboard-shell {!! $isPrint ? 'sicms-print-allowed' : '' !!}">
        @include('layouts.sidebar')
        <div class="app-content">
            @include('layouts.topbar', ['pageTitle' => 'Reports and Dashboard Analytics'])

    <main class="wrap">
        <section class="print-report-header">
            <div class="print-brand">
                <img src="{{ asset('assets/clsulogo.png') }}" alt="CLSU logo">
                <div><strong>Discipline and Reformation Information System</strong><h1>DARIS Reports and Dashboard Analytics</h1></div>
            </div>
            <p>Generated {{ date('F d, Y h:i A') }} by {{ trim($user['first_name'] . ' ' . $user['last_name']) }}</p>
            <p class="print-filters">Applied filters: {{ implode('; ', applied_filter_labels($filters, $options)) ?: 'All records' }}</p>
        </section>

        @unless ($headAnalyticsOnly)
        <div class="report-tabs" role="tablist" aria-label="Report views">
            <a class="report-tab {!! $mode === 'analytics' ? 'active' : '' !!}" role="tab" aria-selected="{!! $mode === 'analytics' ? 'true' : 'false' !!}" href="{{ query_with(['report' => 'analytics']) }}"><i class="bi bi-pie-chart"></i> Dashboard Analytics</a>
            <a class="report-tab {!! $mode === 'yearly' ? 'active' : '' !!}" role="tab" aria-selected="{!! $mode === 'yearly' ? 'true' : 'false' !!}" href="{{ query_with(['report' => 'yearly']) }}"><i class="bi bi-calendar2-range"></i> Yearly Cases Report</a>
        </div>
        @endunless

        <div class="reports-toolbar">
            <form id="reportFilters" class="filters-host" method="GET" action="{{ route('reports.index') }}" data-sicms-validate data-sicms-datefrom="date_from" data-sicms-dateto="date_to">
                <input type="hidden" name="report" value="{{ $headAnalyticsOnly ? 'analytics' : $mode }}">
                <button type="button" class="filters-toggle-btn" id="reportFiltersToggle" aria-expanded="false" aria-controls="reportFiltersPanel">
                    <i class="bi bi-funnel"></i> Filters
                    <span class="filters-count" id="reportFiltersCount" hidden></span>
                </button>
                <div class="filters-popover" id="reportFiltersPanel">
                    <div class="section-heading">
                        <h2>Report Filters</h2>
                    </div>
                    <div class="filter-groups">
            <fieldset class="filter-group">
                <legend>Date Filters</legend>
                <div class="filter-grid">
                <div class="field">
                    <label for="date_from">Date From</label>
                    <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}">
                </div>
                <div class="field">
                    <label for="date_to">Date To</label>
                    <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}">
                </div>
                <div class="field">
                    <label for="month">Month</label>
                    <select id="month" name="month">
                        <option value="">All Months</option>
                        @for ($month = 1; $month <= 12; $month++)
                            <option value="{!! $month !!}" {!! selected($filters['month'], $month) !!}>{{ date('F', mktime(0, 0, 0, $month, 1)) }}</option>
                        @endfor
                    </select>
                </div>
                <div class="field">
                    <label for="year">Year</label>
                    <select id="year" name="year">
                        <option value="">All Years</option>
                        @foreach (($options['years'] ?? []) as $yearOption)
                            <option value="{{ $yearOption }}" {!! selected($filters['year'], $yearOption) !!}>{{ $yearOption }}</option>
                        @endforeach
                    </select>
                </div>
                </div>
            </fieldset>
            <fieldset class="filter-group">
                <legend>Case Filters</legend>
                <div class="filter-grid two">
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All Statuses</option>
                        @foreach ($options['statuses'] as $status)
                            <option value="{{ $status }}" {!! selected($filters['status'], $status) !!}>{{ case_status_label($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="classification">Classification</label>
                    <select id="classification" name="classification">
                        <option value="">All Classifications</option>
                        @foreach ($options['classifications'] as $classification)
                            <option value="{{ $classification }}" {!! selected($filters['classification'], $classification) !!}>{{ $classification }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="case_source">Case Source</label>
                    <select id="case_source" name="case_source">
                        <option value="">All Sources</option>
                        <option value="All" {!! selected($filters['case_source'] ?? '', 'All') !!}>Combined (Online + Migrated)</option>
                        <option value="Online Submission" {!! selected($filters['case_source'] ?? '', 'Online Submission') !!}>Online Only</option>
                        <option value="Staff-Assisted" {!! selected($filters['case_source'] ?? '', 'Staff-Assisted') !!}>Staff-Assisted Only</option>
                        <option value="Legacy" {!! selected($filters['case_source'] ?? '', 'Legacy') !!}>Migrated Only</option>
                    </select>
                </div>
                </div>
            </fieldset>
            <fieldset class="filter-group">
                <legend>Personnel and College</legend>
                <div class="filter-grid two">
                <div class="field">
                    <label for="coordinator">Coordinator</label>
                    <select id="coordinator" name="coordinator">
                        <option value="">All Discipline Coordinators</option>
                        @foreach ($options['coordinators'] as $coordinator)
                            <option value="{!! (int) $coordinator['account_id'] !!}" {!! selected($filters['coordinator'], $coordinator['account_id']) !!}>
                                {{ trim($coordinator['first_name'] . ' ' . $coordinator['last_name']) }}                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="college">College</label>
                    <select id="college" name="college">
                        <option value="">All Colleges</option>
                        @foreach ($options['colleges'] as $college)
                            <option value="{{ $college }}" {!! selected($filters['college'], $college) !!}>{{ $college }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="department">Course</label>
                    <select id="department" name="department">
                        <option value="">All Courses</option>
                        @foreach (($options['departments'] ?? []) as $department)
                            <option value="{{ $department }}" {!! selected($filters['department'], $department) !!}>{{ $department }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="year_level">Year Level</label>
                    <select id="year_level" name="year_level">
                        <option value="">All Year Levels</option>
                        @foreach (($options['year_levels'] ?? []) as $yearLevel)
                            <option value="{{ $yearLevel }}" {!! selected($filters['year_level'], $yearLevel) !!}>{{ $yearLevel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="sex">Sex</label>
                    <select id="sex" name="sex">
                        <option value="">All Sexes</option>
                        @foreach (($options['sexes'] ?? []) as $sex)
                            <option value="{{ $sex }}" {!! selected($filters['sex'], $sex) !!}>{{ $sex }}</option>
                        @endforeach
                    </select>
                </div>
                </div>
            </fieldset>
            </div>
                    <div class="actions">
                        <button class="btn btn-secondary" id="resetFilters" type="button"><i class="bi bi-arrow-counterclockwise"></i> Reset Filters</button>
                    </div>
                </div>
            </form>
            <div class="export-group">
                <a class="btn btn-primary" data-export="pdf" href="{{ query_with(['export' => 'pdf', 'csrf_token' => \App\Helpers\Security::csrfToken()]) }}"><i class="bi bi-file-earmark-pdf"></i> Generate PDF</a>
                <a class="btn btn-primary" data-export="excel" href="{{ query_with(['export' => 'excel', 'csrf_token' => \App\Helpers\Security::csrfToken()]) }}"><i class="bi bi-file-earmark-spreadsheet"></i> Generate Excel</a>
                <a class="btn btn-primary" data-export="print" href="{{ query_with(['export' => 'print', 'csrf_token' => \App\Helpers\Security::csrfToken()]) }}" target="_blank"><i class="bi bi-printer"></i> Print Diagram</a>
            </div>
        <div class="report-filter-chips" id="reportFilterChips" aria-label="Active report filters"></div>
            <div class="pdf-columns-overlay" id="pdfColumnsOverlay" hidden>
                <div class="pdf-columns-modal" role="dialog" aria-modal="true" aria-labelledby="pdfColumnsTitle">
                    <h2 id="pdfColumnsTitle">Choose Columns to Include</h2>
                    <p>Selected columns apply only to this PDF export.</p>
                    <div class="pdf-columns-grid" id="pdfColumnsGrid">
                        @foreach ([
                            'case_number' => 'Case Number', 'student_name' => 'Student Name', 'gender' => 'Sex', 'classification' => 'Classification',
                            'status' => 'Status', 'coordinator' => 'Coordinator', 'college' => 'College', 'submitted_date' => 'Submitted Date',
                        ] as $key => $label)
                            <label><input type="checkbox" name="pdf_columns" value="{{ $key }}"> {{ $label }}</label>
                        @endforeach
                    </div>
                    <div class="pdf-columns-tools"><button class="btn btn-secondary" type="button" id="pdfColumnsSelectAll">Select All</button><button class="btn btn-secondary" type="button" id="pdfColumnsReset">Reset</button></div>
                    <div class="pdf-columns-feedback" id="pdfColumnsFeedback" role="alert"></div>
                    <div class="pdf-columns-actions"><button class="btn btn-secondary" type="button" id="pdfColumnsCancel">Cancel</button><button class="btn btn-primary" type="button" id="pdfColumnsGenerate"><i class="bi bi-file-earmark-pdf"></i> Generate PDF</button></div>
                </div>
            </div>
        </div>

        <section id="analyticsView" {!! !$headAnalyticsOnly && $mode !== 'analytics' ? 'hidden' : '' !!}>
        <section class="report-section" aria-labelledby="case-summary-title">
            <div class="section-heading">
                <div><h2 id="case-summary-title">Case Summary</h2></div>
            </div>
            <div class="cards analytics-summary-grid">
            @foreach ([
                ['Total Cases', 'total_cases', 'bi-files', '#1a8c2b', '#edf8ed'],
                ['Pending Verification', 'pending_verification_cases', 'bi-clock-history', '#b87900', '#fff7df'],
                ['Verified', 'verified_cases', 'bi-patch-check', '#4136a6', '#ecebfd'],
                ['Under Investigation', 'under_investigation_cases', 'bi-search', '#1d5fa8', '#e8f1fb'],
                ['Returned for Revision', 'returned_for_revision_cases', 'bi-arrow-counterclockwise', '#9c2367', '#fcebf5'],
                ['Rejected', 'rejected_cases', 'bi-x-lg', '#bd3e38', '#fff0ef'],
                ['Resolved', 'resolved_cases', 'bi-check-circle', '#1f7a12', '#e6f6e3'],
                ['Escalated', 'escalated_cases', 'bi-arrow-up-right-circle', '#b5470f', '#fdeee3'],
                ['Archived', 'archived_cases', 'bi-archive', '#66756a', '#f0f3f0'],
            ] as [$label, $key, $icon, $color, $soft])
                <article class="card analytics-kpi" style="--kpi-color:{{ $color }};--kpi-soft:{{ $soft }}">
                    <span class="analytics-kpi-icon"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                    <div class="analytics-kpi-copy"><span>{{ $label }}</span><strong data-summary="{{ $key }}">{!! (int) ($summary[$key] ?? 0) !!}</strong></div>
                </article>
            @endforeach
            </div>
        </section>

        <div class="filter-error" id="reportFilterError" {!! empty($errors) ? 'hidden' : '' !!}>{{ implode(' ', $errors) }}</div>

        <div class="section-heading"><div><h2>Case Analytics</h2></div></div>
        <section class="charts analytics-chart-grid" aria-label="Report charts">
            @foreach ([
                ['casesByMonth', 'Cases by Month', 'Monthly case volume'],
                ['casesByClassification', 'Cases by Classification', 'Distribution of cases'],
                ['casesByStatus', 'Cases by Status', 'Distribution by workflow status'],
                ['casesByYear', 'Cases by Year', 'Total cases per year'],
                ['casesByCollege', 'Cases by College', 'Distribution across colleges'],
                ['casesByCoordinator', 'Cases by Coordinator', 'Distribution of assigned cases'],
            ] as [$key, $title, $subtitle])
                <article class="panel analytics-chart-card">
                    <div class="chart-card-heading">
                        <h2>{{ $title }}</h2>
                        @if (in_array($key, ['casesByClassification', 'casesByCollege', 'casesByStatus'], true))
                            <details class="chart-legend" data-chart-legend="{{ $key }}">
                                <summary>Legend</summary>
                                <div class="chart-legend-popover" role="region" aria-label="{{ $key === 'casesByCollege' ? 'Cases by college legend' : ($key === 'casesByStatus' ? 'Cases by status legend' : 'Case classification legend') }}">
                                    <div class="chart-breakdown" data-chart-breakdown="{{ $key }}"></div>
                                </div>
                            </details>
                        @endif
                    </div>
                    <p class="chart-subtitle">{{ $subtitle }}</p>
                    <div class="chart-box">
                        <div class="chart-visual"><canvas id="{{ $key }}"></canvas></div>
                        <div class="chart-empty" data-chart-empty="{{ $key }}">No records found for the selected filters.</div>
                    </div>
                </article>
            @endforeach
        </section>

        <section class="report-section sex-disaggregated" aria-labelledby="sex-disaggregated-title">
            <div class="section-heading">
                <div style="margin-top: 10px"><h2 id="sex-disaggregated-title"><i class="bi bi-gender-ambiguous"></i> Sex-Disaggregated Data</h2></div>
                <div class="sex-data-range">Year Range: <span id="sexDataRange">{{ $sexRange }}</span></div>
            </div>
            <div class="charts sex-charts">
                <article class="panel analytics-chart-card">
                    <h2>Complainants by Sex</h2><p class="chart-subtitle">Distribution of complainants</p>
                    <div class="chart-box has-breakdown">
                        <div class="chart-visual"><canvas id="sexComplainants"></canvas></div>
                        <div class="chart-breakdown" data-chart-breakdown="sexComplainants"></div>
                        <div class="chart-empty" data-chart-empty="sexComplainants">No sex records found for the selected filters.</div>
                    </div>
                </article>
                <article class="panel analytics-chart-card">
                    <h2>Respondents by Sex</h2><p class="chart-subtitle">Distribution of respondents</p>
                    <div class="chart-box has-breakdown">
                        <div class="chart-visual"><canvas id="sexRespondents"></canvas></div>
                        <div class="chart-breakdown" data-chart-breakdown="sexRespondents"></div>
                        <div class="chart-empty" data-chart-empty="sexRespondents">No sex records found for the selected filters.</div>
                    </div>
                </article>
            </div>
        </section>

        <section class="panel">
            <h2>Report Details</h2>
            <div class="table-wrap">
                <table {!! $isPrint ? 'data-no-pagination="true"' : '' !!}>
                    <thead>
                        <tr>
                            <th>Case Number</th>
                            <th>Complainant</th>
                            <th>Type</th>
                            <th>Sex</th>
                            <th>College</th>
                            <th>Classification</th>
                            <th>Status</th>
                            <th>Coordinator</th>
                            <th>Hearings</th>
                            <th>Submitted</th>
                        </tr>
                    </thead>
                    <tbody id="reportTableBody">
                        @if (empty($rows))
                            <tr><td colspan="10">No records found for the selected filters.</td></tr>
                        @endif
                        @foreach ($rows as $row)
                            <tr>
                                <td>{{ $row['case_number'] }}</td>
                                <td>{{ $row['complainant_name'] }}</td>
                                <td>{{ other_label($row['complainant_type'] ?? 'Student', $row['complainant_type_other'] ?? null) }}</td>
                                <td>{{ $row['complainant_gender'] ?: 'Not provided' }}</td>
                                <td>{{ $row['complainant_college'] }}</td>
                                <td>{{ $row['case_classification'] }}</td>
                                <td><span class="status status-{{ status_class($row['status']) }}">{{ case_status_label($row['status']) }}</span></td>
                                <td>{{ trim($row['coordinator_name']) ?: 'Unassigned' }}</td>
                                <td>{!! (int) $row['hearing_count'] !!}</td>
                                <td>{{ date('M d, Y h:i A', strtotime($row['submitted_at'])) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        </section>

        @unless ($headAnalyticsOnly)
        <section id="yearlyView" {!! $mode !== 'yearly' ? 'hidden' : '' !!}>
            <div class="report-section">
                <div class="section-heading">
                    <h2>Yearly Case Summary</h2>
                    <p id="yearlySummaryRange">
                        @if (!empty($filters['year']))
                            Year {{ $filters['year'] }}                        @elseif (!empty($yearly['trend']['labels']))
                            All Years &middot; {{ $yearly['trend']['labels'][0] }} &ndash; {{ $yearly['trend']['labels'][count($yearly['trend']['labels']) - 1] }}                        @else
                            No case records
                        @endif
                    </p>
                </div>
                <div class="cards">
                    <article class="card"><span>Total Cases</span><strong data-yearly-summary="total_cases">{!! number_format((int) ($yearly['summary']['total_cases'] ?? 0)) !!}</strong></article>
                    <article class="card"><span>Pending</span><strong data-yearly-summary="pending_cases">{!! number_format((int) ($yearly['summary']['pending_cases'] ?? 0)) !!}</strong></article>
                    <article class="card"><span>Ongoing</span><strong data-yearly-summary="ongoing_cases">{!! number_format((int) ($yearly['summary']['ongoing_cases'] ?? 0)) !!}</strong></article>
                    <article class="card"><span>Resolved</span><strong data-yearly-summary="resolved_cases">{!! number_format((int) ($yearly['summary']['resolved_cases'] ?? 0)) !!}</strong></article>
                    <article class="card"><span>Archived</span><strong data-yearly-summary="archived_cases">{!! number_format((int) ($yearly['summary']['archived_cases'] ?? 0)) !!}</strong></article>
                </div>
            </div>

            <section class="panel report-section">
                <h2 class="comparison-title"><i class="bi bi-arrow-left-right"></i> Year-over-Year Comparison</h2>
                <div id="yearlyComparisonBody">
                    @php $yearlyComparison = $yearly['comparison'] ?? []; @endphp
                    @if (!empty($yearlyComparison['has_previous']))
                        <div class="comparison-grid">
                            <div class="comparison-col"><span>{{ $yearlyComparison['current_year'] }} Total Cases</span><strong>{!! number_format((int) $yearlyComparison['current_total']) !!}</strong></div>
                            <div class="comparison-arrow">&#8594;</div>
                            <div class="comparison-col muted"><span>{{ $yearlyComparison['previous_year'] }} Total Cases</span><strong>{!! number_format((int) $yearlyComparison['previous_total']) !!}</strong></div>
                        </div>
                        <div class="comparison-delta {{ $yearlyComparison['direction'] === 'increase' ? 'delta-up' : ($yearlyComparison['direction'] === 'decrease' ? 'delta-down' : 'delta-flat') }}">
                            <span class="comparison-badge">{!! $yearlyComparison['direction'] === 'increase' ? '&#9650;' : ($yearlyComparison['direction'] === 'decrease' ? '&#9660;' : '&#9632;') !!}</span>
                            <div>
                                <strong>{!! h(ucfirst($yearlyComparison['direction'])) . ': ' . ($yearlyComparison['difference'] > 0 ? '+' : '') . number_format((int) $yearlyComparison['difference']) !!} cases</strong>
                                <small>Percentage Change: {!! number_format((float) $yearlyComparison['percent'], 2) !!}%</small>
                            </div>
                        </div>
                    @else
                        <p class="comparison-empty">No previous year data available for comparison.</p>
                    @endif
                </div>
                @if (!empty($yearly['yearToYear']))
                <div class="table-wrap transition-wrap">
                    <table id="yearlyTransitionTable" data-no-pagination="true">
                        <thead><tr><th>Year</th><th>Total Cases</th><th>Previous Year</th><th>Previous Total</th><th>Change</th><th>Percent</th></tr></thead>
                        <tbody id="yearlyTransitionBody">
                            @foreach ($yearly['yearToYear'] as $yearlyChange)
                                <tr>
                                    <td>{{ $yearlyChange['year'] }}</td>
                                    <td>{!! number_format((int) $yearlyChange['total']) !!}</td>
                                    <td>{{ $yearlyChange['previous_year'] }}</td>
                                    <td>{!! number_format((int) $yearlyChange['previous_total']) !!}</td>
                                    <td class="{{ $yearlyChange['direction'] === 'increase' ? 'delta-up' : ($yearlyChange['direction'] === 'decrease' ? 'delta-down' : 'delta-flat') }}">{!! ($yearlyChange['difference'] > 0 ? '+' : '') . number_format((int) $yearlyChange['difference']) !!}</td>
                                    <td class="{{ $yearlyChange['direction'] === 'increase' ? 'delta-up' : ($yearlyChange['direction'] === 'decrease' ? 'delta-down' : 'delta-flat') }}">{!! number_format((float) $yearlyChange['percent'], 2) !!}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </section>

            <div class="report-section">
                <div class="section-heading">
                    <h2>Cases by Year</h2>
                </div>
                <div class="charts">
                    <article class="panel">
                        <div class="chart-box">
                            <canvas id="yearlyTrend"></canvas>
                            <div class="chart-empty" data-chart-empty="yearlyTrend">No records found for the selected filters.</div>
                        </div>
                    </article>
                </div>
            </div>

            <div class="report-section">
                <div class="section-heading"><h2>Case Status by Year</h2></div>
                <div class="charts">
                    <article class="panel">
                        <div class="chart-box">
                            <canvas id="yearlyStatusChart"></canvas>
                            <div class="chart-empty" data-chart-empty="yearlyStatusChart">No records found for the selected filters.</div>
                        </div>
                    </article>
                </div>
                <section class="panel">
                    <div class="table-wrap">
                        <table id="yearlyStatusTable" data-no-pagination="true">
                            @php $statusPivot = $yearly['statusByYear'] ?? []; $statusCols = $statusPivot['columns'] ?? []; @endphp
                            <thead><tr><th>Year</th>@foreach ($statusCols as $statusCol)<th>{{ $statusCol }}</th>@endforeach<th>Total</th></tr></thead>
                            <tbody>
                                @if (empty($statusPivot['rows']))<tr><td colspan="{!! count($statusCols) + 2 !!}">No records found for the selected filters.</td></tr>@endif
                                @foreach (($statusPivot['rows'] ?? []) as $statusRow)
                                    <tr>
                                        <td>{{ $statusRow['year'] }}</td>
                                        @foreach ($statusCols as $statusCol)<td>{!! number_format((int) ($statusRow['values'][$statusCol] ?? 0)) !!}</td>@endforeach
                                        <td class="yearly-total">{!! number_format((int) $statusRow['total']) !!}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            @if (!empty($statusPivot['rows']))
                            <tfoot>
                                <tr>
                                    <th>Total</th>
                                    @foreach ($statusCols as $statusCol)<th>{!! number_format((int) ($statusPivot['grand'][$statusCol] ?? 0)) !!}</th>@endforeach
                                    <th>{!! number_format((int) $statusPivot['grand_total']) !!}</th>
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>
                </section>
            </div>

            <div class="report-section">
                <div class="section-heading"><h2>Case Classification by Year</h2></div>
                <div class="charts">
                    <article class="panel">
                        <div class="chart-box">
                            <canvas id="yearlyClassificationChart"></canvas>
                            <div class="chart-empty" data-chart-empty="yearlyClassificationChart">No records found for the selected filters.</div>
                        </div>
                    </article>
                </div>
                <section class="panel">
                    <div class="table-wrap">
                        <table id="yearlyClassificationTable" data-no-pagination="true">
                            @php $classificationPivot = $yearly['classificationByYear'] ?? []; $classificationCols = $classificationPivot['columns'] ?? []; @endphp
                            <thead><tr><th>Year</th>@foreach ($classificationCols as $classificationCol)<th>{{ $classificationCol }}</th>@endforeach<th>Total</th></tr></thead>
                            <tbody>
                                @if (empty($classificationPivot['rows']))<tr><td colspan="{!! count($classificationCols) + 2 !!}">No records found for the selected filters.</td></tr>@endif
                                @foreach (($classificationPivot['rows'] ?? []) as $classificationRow)
                                    <tr>
                                        <td>{{ $classificationRow['year'] }}</td>
                                        @foreach ($classificationCols as $classificationCol)<td>{!! number_format((int) ($classificationRow['values'][$classificationCol] ?? 0)) !!}</td>@endforeach
                                        <td class="yearly-total">{!! number_format((int) $classificationRow['total']) !!}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            @if (!empty($classificationPivot['rows']))
                            <tfoot>
                                <tr>
                                    <th>Total</th>
                                    @foreach ($classificationCols as $classificationCol)<th>{!! number_format((int) ($classificationPivot['grand'][$classificationCol] ?? 0)) !!}</th>@endforeach
                                    <th>{!! number_format((int) $classificationPivot['grand_total']) !!}</th>
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>
                </section>
            </div>

            <div class="report-section" id="yearlyMonthlySection" {!! empty($yearly['monthly']) ? 'hidden' : '' !!}>
                <div class="section-heading">
                    <h2>Monthly Case Breakdown &mdash; <span id="yearlyMonthlyYear">{!! !empty($yearly['monthly']) ? h($yearly['monthly'][0]['year']) : '' !!}</span></h2>
                </div>
                <div class="charts">
                    <article class="panel">
                        <div class="chart-box">
                            <canvas id="yearlyMonthlyChart"></canvas>
                            <div class="chart-empty" data-chart-empty="yearlyMonthlyChart">No monthly records found.</div>
                        </div>
                    </article>
                </div>
                <section class="panel">
                    <div class="table-wrap">
                        <table id="yearlyMonthlyTable" data-no-pagination="true">
                            <thead><tr><th>Month</th><th>Cases</th></tr></thead>
                            <tbody>
                                @foreach (($yearly['monthly'] ?? []) as $monthRow)
                                    <tr><td>{{ $monthRow['month'] }}</td><td>{!! number_format((int) $monthRow['total']) !!}</td></tr>
                                @endforeach
                            </tbody>
                            @if (!empty($yearly['monthly']))
                            <tfoot>
                                <tr><th>Total</th><th>{!! number_format((int) array_sum(array_column($yearly['monthly'], 'total'))) !!}</th></tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>
                </section>
            </div>
        </section>
        @endunless
    </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        let chartData = {!! $mode !== 'analytics' ? '{}' : json_encode([
            'casesByMonth' => chart_payload($charts['casesByMonth']),
            'casesByYear' => chart_payload($charts['casesByYear'] ?? []),
            'casesByClassification' => chart_payload($charts['casesByClassification']),
            'casesByStatus' => chart_payload($charts['casesByStatus']),
            'casesByCollege' => chart_payload($charts['casesByCollege']),
            'casesByCoordinator' => chart_payload($charts['casesByCoordinator']),
            'hearingsByMonth' => chart_payload($charts['hearingsByMonth']),
            'sexComplainants' => chart_payload($charts['sexComplainants'] ?? []),
            'sexRespondents' => chart_payload($charts['sexRespondents'] ?? []),
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
        let yearlyData = {!! $headAnalyticsOnly ? '{}' : (json_encode($yearly, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?: '{}') !!};
        const palette = ['#1A9D00', '#0d7b66', '#4338ca', '#e0a800', '#be123c', '#557a95', '#7e22ce'];
        const chartInstances = {};
        const isDarkReportTheme = () => document.documentElement.dataset.theme === 'dark';
        const reportChartTextColor = () => isDarkReportTheme() ? '#c5d8c8' : '#6b7a67';
        const reportChartGridColor = () => isDarkReportTheme() ? 'rgba(200, 225, 204, .26)' : 'rgba(128, 151, 132, .34)';

        if (typeof Chart !== 'undefined') {
            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.font.size = 12;
            Chart.defaults.color = reportChartTextColor();
            @if ($isPrint)
            // Drawn complete and at print resolution before the print dialog opens.
            Chart.defaults.animation = false;
            Chart.defaults.devicePixelRatio = 2;
            @endif
        }

        const reportTooltipStyle = {
            backgroundColor: '#123c1b',
            titleColor: '#ffffff',
            bodyColor: 'rgba(255, 255, 255, .86)',
            cornerRadius: 10,
            padding: 10,
            displayColors: false
        };

        const lineGradientFill = (context) => {
            const { ctx, chartArea } = context.chart;
            if (!chartArea) return 'rgba(26, 157, 0, .16)';
            const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
            gradient.addColorStop(0, 'rgba(26, 157, 0, .30)');
            gradient.addColorStop(1, 'rgba(26, 157, 0, .01)');
            return gradient;
        };

        const sexBarColors = {
            Male: '#1A9D00',
            Female: '#4338ca',
            Other: '#e0a800',
            Unspecified: '#7c8b78'
        };
        const caseStatusChartColors = {
            Submitted: '#d49a16',
            'Pending Verification': '#d49a16',
            'Complaint Submitted': '#d49a16',
            Verified: '#5b4fd1',
            'Under Investigation': '#2f6fbf',
            'Returned for Revision': '#c2407f',
            Rejected: '#d6534b',
            Resolved: '#3f9a2e',
            'For Reformation': '#8055be',
            'Reformation in Progress': '#1688a8',
            'Awaiting Reformation Approval': '#8a9a1c',
            'Reformation Completed': '#0e7a57',
            Escalated: '#e0702a',
            Archived: '#718078'
        };

        const barValueLabels = {
            id: 'barValueLabels',
            afterDatasetsDraw(chart) {
                if (!chart.options.showValues) return;
                const meta = chart.getDatasetMeta(0);
                if (!meta || !meta.data.length) return;
                const ctx = chart.ctx;
                const horizontal = chart.options.indexAxis === 'y';
                ctx.save();
                ctx.font = '700 11px ' + Chart.defaults.font.family;
                ctx.textAlign = horizontal ? 'left' : 'center';
                ctx.textBaseline = horizontal ? 'middle' : 'bottom';
                meta.data.forEach((bar, index) => {
                    const value = Number(chart.data.datasets[0].data[index]) || 0;
                    if (!value) return;
                    ctx.fillStyle = isDarkReportTheme() ? '#8de39a' : '#123c1b';
                    ctx.fillText(String(value), horizontal ? bar.x + 6 : bar.x, horizontal ? bar.y : bar.y - 5);
                });
                ctx.restore();
            }
        };

        const doughnutCenterTotal = {
            id: 'doughnutCenterTotal',
            afterDraw(chart) {
                if (chart.config.type !== 'doughnut') return;
                const values = chart.data.datasets[0]?.data || [];
                const total = values.reduce((sum, value) => sum + (Number(value) || 0), 0);
                const area = chart.chartArea;
                if (!area) return;
                const ctx = chart.ctx;
                const x = (area.left + area.right) / 2;
                const y = (area.top + area.bottom) / 2;
                ctx.save();
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillStyle = isDarkReportTheme() ? '#f0fbf2' : '#172017';
                ctx.font = '800 18px ' + Chart.defaults.font.family;
                ctx.fillText(String(total), x, y - 5);
                ctx.fillStyle = isDarkReportTheme() ? '#b9cfbc' : '#71806e';
                ctx.font = '600 9px ' + Chart.defaults.font.family;
                ctx.fillText('TOTAL', x, y + 12);
                ctx.restore();
            }
        };

        const renderReportBreakdown = (id, data, colors) => {
            const panel = document.querySelector(`[data-chart-breakdown="${id}"]`);
            if (!panel) return;
            panel.replaceChildren();
            const total = data.values.reduce((sum, value) => sum + (Number(value) || 0), 0);
            const noun = id === 'sexComplainants' ? 'complainants' : (id === 'sexRespondents' ? 'respondents' : 'cases');
            data.labels.forEach((label, index) => {
                const value = Number(data.values[index]) || 0;
                const row = document.createElement('div');
                row.className = 'chart-breakdown-row';
                const dot = document.createElement('span');
                dot.className = 'chart-breakdown-dot';
                dot.style.backgroundColor = colors[index] || '#7c8b78';
                const copy = document.createElement('span');
                copy.className = 'chart-breakdown-copy';
                const name = document.createElement('strong');
                name.textContent = label;
                copy.append(name, document.createTextNode(` — ${value} ${noun} (${total ? (value / total * 100).toFixed(1) : '0.0'}%)`));
                row.append(dot, copy);
                panel.appendChild(row);
            });
        };

        const renderCharts = (dataSet) => Object.entries(dataSet).forEach(([id, data]) => {
            const canvas = document.getElementById(id);

            if (!canvas || typeof Chart === 'undefined') {
                return;
            }

            const chartBox = canvas.closest('.chart-box');
            const chartCard = canvas.closest('.analytics-chart-card');
            const chartVisual = canvas.closest('.chart-visual');
            let displayData = { labels: [...data.labels], values: [...data.values] };
            if (id === 'casesByCollege') {
                const ranked = displayData.labels.map((label, index) => ({ label, value: Number(displayData.values[index]) || 0 }))
                    .sort((left, right) => right.value - left.value || String(left.label).localeCompare(String(right.label)));
                displayData = { labels: ranked.map(item => item.label), values: ranked.map(item => item.value) };
                const needsScroll = ranked.length > 8;
                chartCard?.classList.toggle('is-scroll-chart', needsScroll);
                if (chartVisual) chartVisual.style.height = needsScroll ? `${Math.max(245, ranked.length * 30)}px` : '100%';
                if (chartBox) chartBox.scrollTop = 0;
            }
            const emptyState = document.querySelector(`[data-chart-empty="${id}"]`);
            document.querySelector(`[data-chart-breakdown="${id}"]`)?.replaceChildren();
            const hasData = displayData.values.some((value) => Number(value) > 0);
            if (id === 'casesByClassification' || id === 'casesByStatus' || id === 'casesByCollege') {
                const legend = document.querySelector(`[data-chart-legend="${id}"]`);
                if (legend) {
                    legend.hidden = !hasData;
                    if (!hasData) legend.open = false;
                }
            }
            canvas.hidden = !hasData;
            if (emptyState) emptyState.style.display = hasData ? 'none' : 'flex';

            try {
                chartInstances[id]?.destroy();
                Chart.getChart(canvas)?.destroy();
                if (!hasData) return;

                const isLine = id === 'casesByMonth';
                const isSexChart = id === 'sexComplainants' || id === 'sexRespondents';
                const isDoughnut = id === 'casesByClassification' || isSexChart;
                const isHorizontal = id === 'casesByCollege';
                const chartType = isLine ? 'line' : (isDoughnut ? 'doughnut' : 'bar');
                const colors = id === 'casesByStatus'
                    ? displayData.labels.map((label) => caseStatusChartColors[label] || '#7c8b78')
                    : (isSexChart ? displayData.labels.map((label) => sexBarColors[label] || '#1A9D00') : displayData.labels.map((_, index) => palette[index % palette.length]));
                const dataset = isLine ? {
                    label: 'Total',
                    data: displayData.values,
                    borderColor: '#1A9D00',
                    backgroundColor: lineGradientFill,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                    pointHitRadius: 12,
                    pointBackgroundColor: '#1A9D00',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2
                } : isDoughnut ? {
                    label: 'Cases',
                    data: displayData.values,
                    backgroundColor: colors,
                    borderColor: '#ffffff',
                    borderWidth: 2,
                    hoverOffset: 5,
                    spacing: 1
                } : {
                    label: 'Total',
                    data: displayData.values,
                    backgroundColor: colors,
                    borderWidth: 0,
                    borderRadius: 6,
                    maxBarThickness: isHorizontal ? 19 : 34,
                    categoryPercentage: isHorizontal ? .72 : .8,
                    barPercentage: .86
                };

                const config = {
                    type: chartType,
                    data: { labels: displayData.labels, datasets: [dataset] },
                    options: {
                        indexAxis: isHorizontal ? 'y' : 'x',
                        maintainAspectRatio: false,
                        showValues: !isDoughnut,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                ...reportTooltipStyle,
                                callbacks: isDoughnut ? {
                                    label(context) {
                                        const values = context.dataset.data || [];
                                        const total = values.reduce((sum, value) => sum + (Number(value) || 0), 0);
                                        const value = Number(context.raw) || 0;
                                        return `${context.label}: ${value} (${total ? (value / total * 100).toFixed(1) : '0.0'}%)`;
                                    }
                                } : undefined
                            }
                        },
                        layout: isDoughnut ? { padding: 4 } : { padding: { top: 14, right: isHorizontal ? 24 : 4 } },
                        scales: isDoughnut ? {} : {
                            x: {
                                beginAtZero: isHorizontal,
                                grid: { display: isHorizontal, color: reportChartGridColor() },
                                border: { display: false },
                                ticks: { autoSkip: true, color: reportChartTextColor(), maxTicksLimit: isLine ? 12 : undefined, maxRotation: id === 'casesByCoordinator' ? 20 : 0, padding: 6, precision: isHorizontal ? 0 : undefined }
                            },
                            y: {
                                beginAtZero: true,
                                border: { display: false },
                                grid: { display: !isHorizontal, color: reportChartGridColor(), drawTicks: false },
                                ticks: { autoSkip: false, color: reportChartTextColor(), precision: 0, padding: 8 }
                            }
                        }
                    },
                    plugins: isDoughnut ? [doughnutCenterTotal] : [barValueLabels]
                };
                if (isLine) config.options.interaction = { mode: 'index', intersect: false };
                if (isDoughnut) config.options.cutout = '62%';

                chartInstances[id] = new Chart(canvas, config);
                if (isDoughnut || id === 'casesByStatus' || id === 'casesByCollege') renderReportBreakdown(id, displayData, colors);
            } catch (error) {
                console.error(`Unable to render chart ${id}:`, error);
            }
        });

        const yearlyChartInstances = {};

        @unless ($headAnalyticsOnly)
        const escHtml = (value) => {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        };

        const numberFormat = (value) => new Intl.NumberFormat('en-US').format(Number(value) || 0);

        const colorFor = (index) => palette[index % palette.length];

        const groupedBaseOptions = {
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, color: reportChartTextColor(), padding: 10, font: { size: 11 } } },
                tooltip: reportTooltipStyle
            },
            scales: {
                x: { grid: { display: false }, border: { display: false }, stacked: false, ticks: { color: reportChartTextColor() } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: reportChartGridColor(), drawTicks: false }, ticks: { color: reportChartTextColor(), precision: 0, padding: 8 } }
            }
        };

        const drawYearlyChart = (id, config) => {
            const canvas = document.getElementById(id);
            if (!canvas || typeof Chart === 'undefined') return;
            const empty = document.querySelector(`[data-chart-empty="${id}"]`);
            const hasData = (config.data.datasets || []).some((dataset) => (dataset.data || []).some((value) => Number(value) > 0));
            try {
                yearlyChartInstances[id]?.destroy();
                Chart.getChart(canvas)?.destroy();
                canvas.hidden = !hasData;
                if (empty) empty.style.display = hasData ? 'none' : 'flex';
                if (!hasData) return;
                yearlyChartInstances[id] = new Chart(canvas, config);
            } catch (error) {
                console.error(`Unable to render chart ${id}:`, error);
            }
        };

        const rebuildPivotTable = (tableId, columns, rows, grand, grandTotal) => {
            const table = document.getElementById(tableId);
            if (!table) return;
            const head = table.tHead;
            const body = table.tBodies[0];
            const foot = table.tFoot;
            if (head && head.querySelector('tr')) {
                head.querySelector('tr').innerHTML = '<th>Year</th>' + columns.map((column) => `<th>${escHtml(column)}</th>`).join('') + '<th>Total</th>';
            }
            if (body) {
                body.replaceChildren();
                if (!rows.length) {
                    const emptyRow = document.createElement('tr');
                    const cell = document.createElement('td');
                    cell.colSpan = columns.length + 2;
                    cell.textContent = 'No records found for the selected filters.';
                    emptyRow.appendChild(cell);
                    body.appendChild(emptyRow);
                } else {
                    rows.forEach((row) => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `<td>${escHtml(row.year)}</td>` +
                            columns.map((column) => `<td>${numberFormat(row.values[column] ?? 0)}</td>`).join('') +
                            `<td class="yearly-total">${numberFormat(row.total)}</td>`;
                        body.appendChild(tr);
                    });
                }
            }
            if (foot && foot.querySelector('tr')) {
                foot.querySelector('tr').innerHTML = '<th>Total</th>' + columns.map((column) => `<th>${numberFormat(grand[column] ?? 0)}</th>`).join('') + `<th>${numberFormat(grandTotal ?? 0)}</th>`;
            }
        };

        const renderComparison = (comparison, yearToYear) => {
            const body = document.getElementById('yearlyComparisonBody');
            const transitionBody = document.getElementById('yearlyTransitionBody');
            const transitionTable = document.getElementById('yearlyTransitionTable');

            if (transitionBody) {
                transitionBody.replaceChildren();
                (yearToYear || []).forEach((item) => {
                    const tr = document.createElement('tr');
                    const cls = item.direction === 'increase' ? 'delta-up' : item.direction === 'decrease' ? 'delta-down' : 'delta-flat';
                    tr.innerHTML = `<td>${escHtml(item.year)}</td><td>${numberFormat(item.total)}</td><td>${escHtml(item.previous_year)}</td><td>${numberFormat(item.previous_total)}</td>` +
                        `<td class="${cls}">${item.difference > 0 ? '+' : ''}${numberFormat(item.difference)}</td>` +
                        `<td class="${cls}">${Number(item.percent).toFixed(2)}%</td>`;
                    transitionBody.appendChild(tr);
                });
                if (transitionTable) transitionTable.hidden = !(yearToYear || []).length;
            }

            if (!body) return;
            if (!comparison || !comparison.has_previous) {
                body.innerHTML = '<p class="comparison-empty">No previous year data available for comparison.</p>';
                return;
            }
            const cls = comparison.direction === 'increase' ? 'delta-up' : comparison.direction === 'decrease' ? 'delta-down' : 'delta-flat';
            const arrow = comparison.direction === 'increase' ? '&#9650;' : comparison.direction === 'decrease' ? '&#9660;' : '&#9632;';
            const sign = Number(comparison.difference) > 0 ? '+' : '';
            const label = comparison.direction === 'increase' ? 'Increase' : comparison.direction === 'decrease' ? 'Decrease' : 'No change';
            body.innerHTML = `
                <div class="comparison-grid">
                    <div class="comparison-col"><span>${escHtml(comparison.current_year)} Total Cases</span><strong>${numberFormat(comparison.current_total)}</strong></div>
                    <div class="comparison-arrow">&#8594;</div>
                    <div class="comparison-col muted"><span>${escHtml(comparison.previous_year)} Total Cases</span><strong>${numberFormat(comparison.previous_total)}</strong></div>
                </div>
                <div class="comparison-delta ${cls}">
                    <span class="comparison-badge">${arrow}</span>
                    <div>
                        <strong>${label}: ${sign}${numberFormat(comparison.difference)} cases</strong>
                        <small>Percentage Change: ${Number(comparison.percent).toFixed(2)}%</small>
                    </div>
                </div>`;
        };

        const renderYearly = (yearly) => {
            if (!yearly) return;

            Object.entries(yearly.summary || {}).forEach(([key, value]) => {
                const card = document.querySelector(`[data-yearly-summary="${key}"]`);
                if (card) card.textContent = numberFormat(value);
            });

            const rangeEl = document.getElementById('yearlySummaryRange');
            if (rangeEl) {
                const yearSelect = document.getElementById('year');
                const selectedYear = yearSelect ? yearSelect.value : '';
                if (selectedYear) rangeEl.textContent = 'Year ' + selectedYear;
                else if (yearly.trend.labels && yearly.trend.labels.length) {
                    rangeEl.textContent = 'All Years · ' + yearly.trend.labels[0] + ' – ' + yearly.trend.labels[yearly.trend.labels.length - 1];
                } else {
                    rangeEl.textContent = 'No case records';
                }
            }

            drawYearlyChart('yearlyTrend', {
                type: 'bar',
                data: {
                    labels: yearly.trend.labels,
                    datasets: [{ label: 'Cases', data: yearly.trend.values, backgroundColor: '#1A9D00', borderRadius: 8, maxBarThickness: 46 }]
                },
                options: { ...groupedBaseOptions, plugins: { legend: { display: false }, tooltip: reportTooltipStyle } }
            });

            rebuildPivotTable('yearlyStatusTable', yearly.statusByYear.columns, yearly.statusByYear.rows, yearly.statusByYear.grand, yearly.statusByYear.grand_total);
            drawYearlyChart('yearlyStatusChart', {
                type: 'bar',
                data: {
                    labels: yearly.statusByYear.chart.labels,
                    datasets: yearly.statusByYear.chart.datasets.map((dataset, index) => ({ ...dataset, backgroundColor: colorFor(index), borderRadius: 5, maxBarThickness: 34 }))
                },
                options: groupedBaseOptions
            });

            rebuildPivotTable('yearlyClassificationTable', yearly.classificationByYear.columns, yearly.classificationByYear.rows, yearly.classificationByYear.grand, yearly.classificationByYear.grand_total);
            drawYearlyChart('yearlyClassificationChart', {
                type: 'bar',
                data: {
                    labels: yearly.classificationByYear.chart.labels,
                    datasets: yearly.classificationByYear.chart.datasets.map((dataset, index) => ({ ...dataset, backgroundColor: colorFor(index), borderRadius: 5, maxBarThickness: 26 }))
                },
                options: groupedBaseOptions
            });

            const monthlySection = document.getElementById('yearlyMonthlySection');
            const monthlyYear = document.getElementById('yearlyMonthlyYear');
            if (monthlySection && monthlyYear) {
                const hasMonthly = Array.isArray(yearly.monthly) && yearly.monthly.length > 0;
                monthlySection.hidden = !hasMonthly;
                if (hasMonthly) {
                    monthlyYear.textContent = yearly.monthly[0].year || '';
                    const monthlyBody = document.getElementById('yearlyMonthlyTable')?.querySelector('tbody');
                    if (monthlyBody) {
                        monthlyBody.replaceChildren();
                        yearly.monthly.forEach((month) => {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `<td>${escHtml(month.month)}</td><td>${numberFormat(month.total)}</td>`;
                            monthlyBody.appendChild(tr);
                        });
                    }
                    const monthlyFoot = document.getElementById('yearlyMonthlyTable')?.tFoot.querySelector('tr');
                    if (monthlyFoot) {
                        const total = yearly.monthly.reduce((sum, month) => sum + Number(month.total), 0);
                        monthlyFoot.innerHTML = `<th>Total</th><th>${numberFormat(total)}</th>`;
                    }
                }
                drawYearlyChart('yearlyMonthlyChart', {
                    type: 'bar',
                    data: {
                        labels: (yearly.monthly || []).map((month) => month.month),
                        datasets: [{ label: 'Cases', data: (yearly.monthly || []).map((month) => month.total), backgroundColor: palette, borderRadius: 8, maxBarThickness: 34 }]
                    },
                    options: { ...groupedBaseOptions, plugins: { legend: { display: false }, tooltip: reportTooltipStyle } }
                });
            }

            renderComparison(yearly.comparison, yearly.yearToYear);
        };
        @else
        const renderYearly = () => {};
        @endunless

        const reportForm = document.getElementById('reportFilters');
        const resetFilters = document.getElementById('resetFilters');
        const reportTableBody = document.getElementById('reportTableBody');
        const reportFilterError = document.getElementById('reportFilterError');
        const reportFilterChips = document.getElementById('reportFilterChips');
        const csrfToken = {!! json_encode(\App\Helpers\Security::csrfToken()) !!};
        let reportRequest;
        let reportDebounceTimer;

        const addCell = (row, value) => {
            const cell = document.createElement('td');
            cell.textContent = value ?? '';
            row.appendChild(cell);
        };

        const formatDate = (value) => {
            const date = new Date(String(value).replace(' ', 'T'));
            return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('en-US', {
                month: 'short', day: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit'
            }).format(date);
        };

        const renderRows = (rows) => {
            reportTableBody.replaceChildren();
            if (!rows.length) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 10;
                cell.textContent = 'No records found for the selected filters.';
                row.appendChild(cell);
                reportTableBody.appendChild(row);
                return;
            }
            rows.forEach((item) => {
                const row = document.createElement('tr');
                addCell(row, item.case_number);
                addCell(row, item.complainant_name);
                addCell(row, item.complainant_type || 'Student');
                addCell(row, item.complainant_gender || 'Not provided');
                addCell(row, item.complainant_college);
                addCell(row, item.case_classification);
                const statusCell = document.createElement('td');
                const statusBadge = document.createElement('span');
                statusBadge.className = 'status';
                statusBadge.textContent = item.status;
                statusCell.appendChild(statusBadge);
                row.appendChild(statusCell);
                addCell(row, (item.coordinator_name || '').trim() || 'Unassigned');
                addCell(row, item.hearing_count);
                addCell(row, formatDate(item.submitted_at));
                reportTableBody.appendChild(row);
            });
        };

        const updateExportLinks = (params) => {
            document.querySelectorAll('[data-export]').forEach((link) => {
                const exportParams = new URLSearchParams(params);
                exportParams.set('export', link.dataset.export);
                exportParams.set('csrf_token', csrfToken);
                link.href = `${reportForm.action}?${exportParams.toString()}`;
            });
        };

        const updateReport = async () => {
            if (window.SICMSValidation && !SICMSValidation.run(reportForm)) {
                reportFilterError.hidden = true;
                return;
            }
            const params = new URLSearchParams(new FormData(reportForm));
            const requestParams = new URLSearchParams(params);
            requestParams.set('ajax', '1');
            reportRequest?.abort();
            const activeRequest = new AbortController();
            reportRequest = activeRequest;
            reportForm.setAttribute('aria-busy', 'true');
            reportForm.classList.add('sicms-ajax-loading');
            reportFilterError.hidden = true;
            try {
                const response = await fetch(`${reportForm.action}?${requestParams.toString()}`, {
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: activeRequest.signal,
                });
                const data = await response.json();
                if (reportRequest !== activeRequest) return;
                if (!response.ok || !data.success) throw new Error((data.errors || [data.message || 'Unable to update report.']).join(' '));
                if (data.mode === 'yearly') {
                    yearlyData = data.yearly || yearlyData;
                    renderYearly(yearlyData);
                } else {
                    Object.entries(data.summary || {}).forEach(([key, value]) => {
                        const card = document.querySelector(`[data-summary="${key}"]`);
                        if (card) card.textContent = value;
                    });
                    if (data.charts) {
                        chartData = data.charts;
                        renderCharts(chartData);
                    }
                    if (data.rows) renderRows(data.rows);
                    const sexDataRange = document.getElementById('sexDataRange');
                    if (sexDataRange && data.sexRange) sexDataRange.textContent = data.sexRange;
                }
                updateExportLinks(params);
                history.replaceState(null, '', reportForm.action);
            } catch (error) {
                if (error.name === 'AbortError') return;
                reportFilterError.textContent = error.message || 'Unable to update the report. Please try again.';
                reportFilterError.hidden = false;
            } finally {
                // An older request may finish its abort after a newer filter
                // request has started. Only the latest request owns the UI.
                if (reportRequest === activeRequest) {
                    reportForm.removeAttribute('aria-busy');
                    reportForm.classList.remove('sicms-ajax-loading');
                    updateReportFilterButton();
                }
            }
        };

        reportForm.addEventListener('submit', (event) => {
            event.preventDefault();
            updateReport();
        });

        resetFilters.addEventListener('click', () => {
            Array.from(reportForm.elements).forEach((control) => {
                if (control.name && control.type !== 'hidden') control.value = '';
            });
            updateReport();
        });

        reportForm.querySelectorAll('select, input[type="date"]').forEach((control) => {
            control.addEventListener('change', updateReport);
        });
        reportForm.querySelectorAll('input[type="search"], input[type="text"], input[type="number"]').forEach((control) => {
            control.addEventListener('input', () => {
                clearTimeout(reportDebounceTimer);
                reportDebounceTimer = setTimeout(updateReport, 300);
            });
        });

        const reportFiltersToggle = document.getElementById('reportFiltersToggle');
        const reportFiltersPanel = document.getElementById('reportFiltersPanel');
        const reportFiltersCount = document.getElementById('reportFiltersCount');

        const closeReportFilters = () => {
            if (!reportFiltersPanel || !reportFiltersToggle) return;
            reportFiltersPanel.classList.remove('open');
            reportFiltersToggle.setAttribute('aria-expanded', 'false');
        };

        const updateReportFilterButton = () => {
            if (!reportForm || !reportFiltersToggle) return;
            const activeCount = [...new FormData(reportForm).entries()].filter(([name, value]) => name !== 'report' && String(value).trim() !== '').length;
            reportForm.classList.toggle('is-active', activeCount > 0);
            if (reportFiltersCount) {
                reportFiltersCount.hidden = activeCount === 0;
                reportFiltersCount.textContent = activeCount;
            }
            renderReportFilterChips();
        };

        const renderReportFilterChips = () => {
            if (!reportFilterChips || !reportForm) return;
            reportFilterChips.replaceChildren();
            [...reportForm.elements].filter(control => control.name && control.type !== 'hidden' && String(control.value).trim() !== '').forEach(control => {
                const label = reportForm.querySelector(`label[for="${CSS.escape(control.id)}"]`)?.textContent.trim() || control.name;
                const value = control instanceof HTMLSelectElement
                    ? control.options[control.selectedIndex]?.textContent.trim()
                    : control.value;
                const chip = document.createElement('span');
                chip.className = 'active-filter-chip';
                chip.append(document.createTextNode(`${label}: ${value}`));
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.setAttribute('aria-label', `Remove ${label} filter`);
                remove.innerHTML = '<i class="bi bi-x" aria-hidden="true"></i>';
                remove.addEventListener('click', () => {
                    control.value = '';
                    updateReportFilterButton();
                    updateReport();
                });
                chip.appendChild(remove);
                reportFilterChips.appendChild(chip);
            });
        };

        reportFiltersToggle?.addEventListener('click', (event) => {
            event.stopPropagation();
            const isOpen = reportFiltersPanel.classList.toggle('open');
            reportFiltersToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
        document.addEventListener('click', (event) => {
            if (!reportFiltersPanel?.classList.contains('open')) return;
            if (!reportFiltersPanel.contains(event.target)) closeReportFilters();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeReportFilters();
        });
        window.addEventListener('pageshow', () => updateReportFilterButton());
        updateReportFilterButton();

        Array.from(reportForm.elements).forEach((control) => {
            if (control.name && control.type !== 'hidden') control.value = '';
        });
        history.replaceState(null, '', reportForm.action);
        updateReportFilterButton();
        updateReport();

        renderCharts(chartData);
        if (Object.keys(yearlyData).length) renderYearly(yearlyData);

        const pdfExportLink = document.querySelector('[data-export="pdf"]');
        const pdfColumnsOverlay = document.getElementById('pdfColumnsOverlay');
        const pdfColumnsGrid = document.getElementById('pdfColumnsGrid');
        const pdfColumnsFeedback = document.getElementById('pdfColumnsFeedback');
        let pendingPdfUrl = '';
        const closePdfColumns = () => {
            pdfColumnsOverlay.hidden = true;
            pdfColumnsFeedback.textContent = '';
        };
        pdfExportLink?.addEventListener('click', (event) => {
            if ({!! json_encode($mode === 'analytics') !!} !== true) return;
            event.preventDefault();
            pendingPdfUrl = pdfExportLink.href;
            pdfColumnsGrid.querySelectorAll('input[type="checkbox"]').forEach((input) => { input.checked = false; });
            pdfColumnsFeedback.textContent = '';
            pdfColumnsOverlay.hidden = false;
        });
        document.getElementById('pdfColumnsSelectAll')?.addEventListener('click', () => {
            pdfColumnsGrid.querySelectorAll('input[type="checkbox"]').forEach((input) => { input.checked = true; });
            pdfColumnsFeedback.textContent = '';
        });
        document.getElementById('pdfColumnsReset')?.addEventListener('click', () => {
            pdfColumnsGrid.querySelectorAll('input[type="checkbox"]').forEach((input) => { input.checked = true; });
            pdfColumnsFeedback.textContent = '';
        });
        document.getElementById('pdfColumnsCancel')?.addEventListener('click', closePdfColumns);
        pdfColumnsOverlay?.addEventListener('mousedown', (event) => { if (event.target === pdfColumnsOverlay) closePdfColumns(); });
        document.getElementById('pdfColumnsGenerate')?.addEventListener('click', () => {
            const columns = [...pdfColumnsGrid.querySelectorAll('input[type="checkbox"]:checked')].map((input) => input.value);
            if (!columns.length) {
                pdfColumnsFeedback.textContent = 'Select at least one column to include in the report.';
                window.DARISAlert?.toast('warning', 'Report Columns Required', 'Please select at least one column to include in the PDF report.');
                return;
            }
            const url = new URL(pendingPdfUrl, window.location.href);
            url.searchParams.delete('pdf_columns[]');
            columns.forEach((column) => url.searchParams.append('pdf_columns[]', column));
            window.DARISAlert?.toast('info', 'Generating Report...', 'DARIS is preparing your PDF report.', { timer: 3000 });
            closePdfColumns();
            window.location.assign(url.toString());
        });

        document.querySelector('[data-export="excel"]')?.addEventListener('click', () => {
            window.DARISAlert?.toast('info', 'Generating Report...', 'DARIS is preparing your Excel report.', { timer: 3000 });
        });

        // Printing: lay the report out at its printed width (A4 landscape) and redraw every
        // chart at that size and resolution; restore the screen layout afterwards.
        const reportCharts = () => [...Object.values(chartInstances), ...Object.values(yearlyChartInstances)].filter(Boolean);
        const redrawReportCharts = (pixelRatio) => reportCharts().forEach((chart) => {
            chart.options.animation = false;
            chart.options.devicePixelRatio = pixelRatio;
            chart.resize();
        });
        let addedPrintLayout = false;
        window.addEventListener('beforeprint', () => {
            if (!document.body.classList.contains('report-print-view')) {
                document.body.classList.add('report-print-view');
                addedPrintLayout = true;
            }
            redrawReportCharts(2);
        });
        window.addEventListener('afterprint', () => {
            if (addedPrintLayout) {
                document.body.classList.remove('report-print-view');
                addedPrintLayout = false;
                redrawReportCharts(window.devicePixelRatio || 1);
            }
        });

        @if ($isPrint)
            window.addEventListener('load', () => setTimeout(() => window.print(), 800));
        @endif
    </script>
</body>

</html>
