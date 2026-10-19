<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="{{ url('/') }}/">
    <title>Dashboard | DARIS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261016d">
    <link rel="stylesheet" href="{{ asset('css/accounts.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261019a">
    <link rel="stylesheet" href="{{ asset('css/sysad-dashboard.css') }}?v=2">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
    #dashboardFilters {
        background: none;
        border: none;
        box-shadow: none;
        display: flex;
        justify-content: flex-end;
        margin-bottom: 14px;
        padding: 0;
        position: relative;
        width: 100%;
    }

    .filters-toggle-btn {
        align-items: center;
        background: #fff;
        border: 1px solid #bfd0bc;
        border-radius: 6px;
        color: var(--text);
        cursor: pointer;
        display: inline-flex;
        font: inherit;
        font-size: 13px;
        font-weight: 700;
        gap: 7px;
        padding: 7px 13px;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease;
    }

    .filters-toggle-btn:hover {
        border-color: var(--sicms-green-600);
        color: var(--sicms-green-700);
    }

    .filters-count {
        align-items: center;
        background: #e6f3ea;
        border-radius: 999px;
        color: #1a8c2b;
        display: inline-flex;
        font-size: 11px;
        justify-content: center;
        min-width: 20px;
        padding: 0 6px;
        height: 20px;
    }

    .filters-count[hidden] {
        display: none;
    }

    #dashboardFilters.is-active .filters-toggle-btn,
    #dashboardFilters.is-active .filters-toggle-btn:hover {
        background: var(--sicms-green-600);
        border-color: var(--sicms-green-600);
        color: #fff;
    }

    #dashboardFilters.is-active .filters-count {
        background: #fff;
    }

    #dashboardFilters .filter-group-title {
        align-items: center;
        border-bottom: 1px solid #edf3ec;
        color: var(--sicms-green-900);
        display: flex;
        font-size: 11px;
        font-weight: 800;
        gap: 6px;
        grid-column: 1 / -1;
        letter-spacing: .05em;
        padding-bottom: 5px;
        text-transform: uppercase;
    }

    #dashboardFilters .filter-group-title i {
        color: #167a22;
        font-size: 12px;
    }

    .filters-popover {
        background: #fff;
        border: 1px solid rgba(191, 208, 188, .75);
        border-radius: 14px;
        box-shadow: 0 18px 45px rgba(15, 40, 21, .22);
        display: none;
        left: auto;
        padding: 12px 14px;
        position: absolute;
        right: 0;
        top: calc(100% + 10px);
        width: min(620px, calc(100vw - 56px));
        z-index: 500;
    }

    .filters-popover.open {
        animation: sicmsFilterPop .18s ease-out;
        display: block;
    }

    @keyframes sicmsFilterPop {
        from {
            opacity: 0;
            transform: translateY(-6px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    #dashboardFilters .filter-grid {
        gap: 9px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    #dashboardFilters .filter-grid .field input,
    #dashboardFilters .filter-grid .field select {
        font-size: 13px;
        min-height: 0;
        padding: 7px 10px;
    }

    #dashboardFilters .filter-grid .field label {
        font-size: 11.5px;
    }

    #dashboardFilters .filter-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        justify-content: flex-end;
        margin-top: 12px;
    }

    .dashboard-filter-chips,
    .report-filter-chips {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
        margin: -5px 0 14px;
        min-height: 0;
    }

    .dashboard-filter-chips:empty,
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

    #dashboardFiltersPanel .section-title {
        font-size: 13.5px;
        margin-bottom: 8px;
    }

    @media (max-width: 640px) {
        .filters-popover {
            width: calc(100vw - 32px);
        }

        #dashboardFilters .filter-grid {
            grid-template-columns: 1fr;
        }
    }

    /* ===== Modernized analytics (Bootstrap-based) ===== */
    .main-panel .panel {
        background: #fff;
        border: 1px solid rgba(219, 231, 216, .9);
        border-radius: 14px !important;
        box-shadow: 0 4px 16px rgba(18, 60, 27, .06);
        overflow: hidden;
        transition: transform .18s ease, box-shadow .18s ease;
    }

    .main-panel .panel:hover {
        box-shadow: 0 12px 28px rgba(18, 60, 27, .13) !important;
        transform: translateY(-2px);
    }

    .main-panel .section-title {
        align-items: center;
        display: flex;
        font-size: 15.5px;
        gap: 9px;
    }

    .main-panel .section-title i {
        color: #167a22;
    }

    .main-panel .dashboard-grid {
        margin-top: 18px;
    }

    .main-panel .empty-state {
        color: #7c8b78;
        font-size: 13px;
    }

    .main-panel .activity-item {
        align-items: flex-start;
        background: none;
        border-bottom: 1px solid rgba(219, 231, 216, .65);
        border-radius: 0;
        box-shadow: none;
        display: flex;
        gap: 11px;
        padding: 11px 0;
    }

    .main-panel .activity-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .main-panel .activity-check {
        align-items: center;
        background: #eaf7e8;
        border: none;
        border-radius: 10px;
        color: #167a22;
        display: inline-flex;
        flex: none;
        font-size: 15px;
        height: 34px;
        justify-content: center;
        width: 34px;
    }

    .main-panel .activity-title {
        font-size: 13.5px;
    }

    .main-panel .activity-description,
    .main-panel .activity-time {
        color: #6b7a67;
        font-size: 12.5px;
    }

    .main-panel .activity-time {
        color: #8a9a86;
    }

    .main-panel table th {
        color: #40513d;
        font-size: 11.5px;
        letter-spacing: .04em;
        text-transform: uppercase;
    }

    .main-panel .hearing-table th,
    .main-panel table[data-page-size] th {
        background: #f4f8f3;
    }

    .main-panel .sicms-card {
        background: #fff;
        border: 1px solid rgba(219, 231, 216, .9);
        border-radius: 14px;
        box-shadow: 0 4px 16px rgba(18, 60, 27, .06);
        overflow: hidden;
        transition: transform .18s ease, box-shadow .18s ease;
    }

    .main-panel .sicms-card:hover {
        box-shadow: 0 12px 28px rgba(18, 60, 27, .13);
        transform: translateY(-2px);
    }

    .main-panel .sicms-card.stat-hero,
    .main-panel .sicms-card.stat-hero:hover {
        background: linear-gradient(135deg, #1a9d00 0%, #123c1b 78%) !important;
        border-color: transparent;
    }

    .sicms-stat {
        color: var(--text);
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding: 16px 18px;
        position: relative;
        overflow: hidden;
    }

    .sicms-stat::before {
        background: radial-gradient(circle, var(--chip-bg, #eaf7e8), transparent 68%);
        content: '';
        height: 170px;
        opacity: .6;
        pointer-events: none;
        position: absolute;
        right: -46px;
        top: -66px;
        width: 170px;
    }

    .sicms-stat::after {
        background: linear-gradient(90deg, var(--chip-fg, #167a22), transparent);
        content: '';
        height: 4px;
        left: 0;
        opacity: .85;
        position: absolute;
        right: 0;
        top: 0;
    }

    .sicms-stat-top {
        align-items: flex-start;
        display: flex;
        gap: 12px;
        justify-content: space-between;
    }

    .sicms-stat-label {
        color: #5f6f5c;
        font-size: 12.5px;
        font-weight: 700;
        letter-spacing: .03em;
        text-transform: uppercase;
    }

    .sicms-stat-value {
        font-size: 30px;
        font-weight: 800;
        font-variant-numeric: tabular-nums;
        letter-spacing: -.5px;
        line-height: 1.15;
    }

    .sicms-stat-chip {
        align-items: center;
        background: var(--chip-bg, #eaf7e8);
        border-radius: 12px;
        box-shadow: inset 0 -6px 12px rgba(0, 0, 0, .03);
        color: var(--chip-fg, #167a22);
        display: inline-flex;
        flex: none;
        font-size: 20px;
        height: 44px;
        justify-content: center;
        width: 44px;
    }

    .sicms-stat-trend {
        align-items: center;
        color: #5f6f5c;
        display: flex;
        font-size: 12px;
        font-weight: 600;
        gap: 6px;
    }

    .sicms-stat-trend i {
        color: var(--chip-fg, #167a22);
        font-size: 11px;
    }

    .sicms-card.stat-hero .sicms-stat::before {
        display: none;
    }

    .sicms-card.stat-hero .sicms-stat::after {
        background: rgba(255, 255, 255, .5);
    }

    .main-panel .section-subtitle {
        color: #7c8b78;
        font-size: 11.5px;
        font-weight: 600;
        margin-top: 2px;
        margin-bottom: 10px;
    }

    .main-panel .panel .chart-box {
        margin-top: 8px;
    }

    .chart-box.has-breakdown { align-items: center; display: grid; gap: 14px; grid-template-columns: minmax(150px, .9fr) minmax(180px, 1.1fr); }
    .chart-visual { height: 100%; min-height: 0; min-width: 0; position: relative; }
    .chart-breakdown { align-content: center; display: grid; gap: 7px; min-width: 0; }
    .chart-breakdown-row { align-items: center; display: grid; gap: 7px; grid-template-columns: 9px minmax(0, 1fr); }
    .chart-breakdown-dot { border-radius: 50%; height: 8px; width: 8px; }
    .chart-breakdown-copy { color: #536052; font-size: 10.5px; line-height: 1.25; min-width: 0; }
    .chart-breakdown-copy strong { color: #263326; font-weight: 700; }
    .chart-breakdown-empty { color: #71806e; font-size: 11px; }
    .dashboard-chart-heading { align-items: center; display: flex; gap: 8px; justify-content: space-between; position: relative; }
    .dashboard-chart-heading .section-title { margin-bottom: 0; min-width: 0; }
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
    .main-panel .panel:has(.chart-legend) { overflow: visible; }
    .main-panel .panel:has(.chart-legend:hover),
    .main-panel .panel:has(.chart-legend[open]) { position: relative; z-index: 6; }
    html[data-theme="dark"] .chart-legend > summary { color: #83e69a; }
    html[data-theme="dark"] .chart-legend > summary:focus-visible { outline-color: #83e69a; }
    html[data-theme="dark"] .chart-legend-popover { background: #17251a; border-color: rgba(131, 230, 154, .28); }
    html[data-theme="dark"] .chart-breakdown-copy { color: #c5d8c8; }
    html[data-theme="dark"] .chart-breakdown-copy strong { color: #f0fbf2; }
    html[data-theme="dark"] .chart-breakdown-empty { color: #b9cfbc; }
    html[data-theme="dark"] .chart-breakdown {
        scrollbar-color: rgba(90, 216, 124, .55) transparent;
    }
    .chart-box.has-breakdown .dashboard-chart-empty { grid-column: 1 / -1; }
    .main-panel .sex-charts-grid { align-items: stretch; grid-auto-rows: 292px; }
    .main-panel .sex-charts-grid > .panel { align-self: stretch; display: flex; flex-direction: column; grid-row: 1; height: 100%; margin: 0 !important; min-height: 0; padding: 14px; position: relative; top: 0; transform: none !important; }
    .main-panel .sex-charts-grid > .panel:first-child { grid-column: 1; }
    .main-panel .sex-charts-grid > .panel:nth-child(2) { grid-column: 2; }
    .main-panel .sex-charts-grid .section-title { flex: none; min-height: 22px; }
    .main-panel .sex-charts-grid .section-subtitle { flex: none; min-height: 16px; }
    .main-panel .sex-charts-grid .chart-box.has-breakdown,
    .main-panel .coordinator-charts-grid .sex-charts-grid .chart-box.has-breakdown {
        flex: 1; gap: 12px; grid-template-columns: minmax(0, 46%) minmax(0, 54%); height: auto; margin-top: 4px; min-height: 0;
    }
    .main-panel .sex-charts-grid .chart-visual { align-self: stretch; height: 100%; min-height: 0; }
    .main-panel .sex-charts-grid .chart-breakdown { align-self: stretch; align-content: center; max-height: 220px; overflow-x: hidden; overflow-y: auto; padding: 4px 2px; }
    .main-panel .sex-charts-grid .chart-breakdown-row { min-height: 25px; }
    .main-panel .sex-charts-grid .chart-breakdown-copy { font-size: 10px; overflow-wrap: anywhere; }
    @media (max-width: 680px) {
        .chart-box.has-breakdown { grid-template-columns: 1fr; }
        .chart-box.has-breakdown .chart-visual { min-height: 190px; }
        .chart-breakdown { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .main-panel .sex-charts-grid { grid-auto-rows: auto; }
        .main-panel .sex-charts-grid > .panel { min-height: 410px; }
        .main-panel .sex-charts-grid > .panel,
        .main-panel .sex-charts-grid > .panel:first-child,
        .main-panel .sex-charts-grid > .panel:nth-child(2) { grid-column: 1; grid-row: auto; }
        .main-panel .sex-charts-grid .chart-box.has-breakdown,
        .main-panel .coordinator-charts-grid .sex-charts-grid .chart-box.has-breakdown { grid-template-columns: 1fr; }
        .main-panel .sex-charts-grid .chart-visual { height: 210px; min-height: 210px; }
        .main-panel .sex-charts-grid .chart-breakdown { align-content: start; grid-template-columns: repeat(2, minmax(0, 1fr)); max-height: 130px; }
    }

    .main-panel .coordinator-dashboard-grid {
        align-items: start;
    }

    .main-panel .coordinator-charts-grid {
        align-content: start;
        gap: 12px;
    }

    .main-panel .coordinator-charts-grid .panel {
        padding: 14px;
    }

    .main-panel .coordinator-charts-grid .section-title {
        margin-bottom: 8px;
    }

    .main-panel .coordinator-charts-grid .chart-box {
        height: 205px;
        margin-top: 2px;
    }

    .main-panel .case-overview-grid {
        display: grid;
        gap: 12px;
        grid-column: 1 / -1;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .main-panel .case-overview-grid > .panel,
    .main-panel .coordinator-charts-grid .case-distribution-grid > .panel {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .main-panel .case-overview-grid .section-subtitle { min-height: 16px; }

    /* Compare the same assigned-case population across the three dimensions. */
    .main-panel .coordinator-charts-grid .case-distribution-grid {
        display: grid;
        gap: 12px;
        grid-column: 1 / -1;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .main-panel .coordinator-charts-grid .case-distribution-grid > .panel { min-width: 0; }
    .main-panel .coordinator-charts-grid .case-distribution-grid .chart-box.has-breakdown {
        align-items: center;
        gap: 10px;
        grid-template-columns: minmax(125px, .8fr) minmax(150px, 1.2fr);
    }
    .main-panel .coordinator-charts-grid .case-distribution-grid .chart-visual { min-height: 0; }
    .main-panel .coordinator-charts-grid .case-distribution-grid .chart-breakdown {
        align-content: center;
        max-height: 190px;
        overflow-y: auto;
    }

    @media (max-width: 680px) {
        .main-panel .case-overview-grid,
        .main-panel .coordinator-charts-grid .case-distribution-grid { grid-template-columns: 1fr; }
        .main-panel .coordinator-charts-grid .case-distribution-grid .chart-box.has-breakdown { grid-template-columns: 1fr; }
        .main-panel .coordinator-charts-grid .case-distribution-grid .chart-visual { min-height: 190px; }
        .main-panel .coordinator-charts-grid .case-distribution-grid .chart-breakdown { max-height: none; }
    }

    .main-panel .coordinator-activity-panel {
        display: flex;
        flex-direction: column;
        max-height: 520px;
        min-height: 0;
        overflow: hidden;
    }

    .main-panel .coordinator-activity-list {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding-right: 4px;
    }

    .accent-green {
        --chip-bg: #eaf7e8;
        --chip-fg: #167a22;
    }

    .accent-blue {
        --chip-bg: #e7f0fb;
        --chip-fg: #175cd3;
    }

    .accent-amber {
        --chip-bg: #fdf3e0;
        --chip-fg: #9a6700;
    }

    .accent-teal {
        --chip-bg: #e3f5f3;
        --chip-fg: #0f766e;
    }

    .accent-indigo {
        --chip-bg: #ecebfc;
        --chip-fg: #4338ca;
    }

    .accent-violet {
        --chip-bg: #f5ebfd;
        --chip-fg: #7e22ce;
    }

    .accent-rose {
        --chip-bg: #fdecef;
        --chip-fg: #be123c;
    }

    .main-panel .sicms-card.stat-hero:hover {
        box-shadow: 0 16px 34px rgba(18, 60, 27, .38);
    }

    .stat-hero .sicms-stat-label,
    .stat-hero .sicms-stat-trend {
        color: rgba(255, 255, 255, .88);
    }

    .stat-hero .sicms-stat-value {
        color: #fff;
    }

    .stat-hero .sicms-stat-chip {
        background: rgba(255, 255, 255, .2);
        color: #fff;
    }

    .stats-actions-row {
        display: flex;
        gap: 18px;
        margin-bottom: 18px;
    }

    .stats-actions-row>.stats-col {
        flex: 1 1 0;
        min-width: 0;
    }

    .stats-actions-row>.actions-col {
        flex: 0 0 240px;
    }

    .stats-actions-row .quick-actions-panel {
        background: #fff;
        border: 1px solid rgba(219, 231, 216, .9);
        border-radius: 14px;
        box-shadow: 0 4px 16px rgba(18, 60, 27, .06);
        height: 100%;
        padding: 18px;
    }

    .stats-actions-row .quick-actions-panel .section-title {
        color: var(--sicms-green-900);
        font-size: 14px;
        margin-bottom: 14px;
    }

    .stats-actions-row .quick-actions-panel .section-title i {
        color: var(--sicms-green-700);
    }

    .stats-actions-row .quick-actions-panel .quick-grid {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .stats-actions-row .quick-actions-panel .quick-grid .btn {
        background: linear-gradient(135deg, #1a9d00 0%, #123c1b 100%);
        border: none;
        border-radius: 8px;
        color: #fff;
        font-size: 12.5px;
        font-weight: 700;
        justify-content: flex-start;
        min-height: 38px;
        padding: 8px 12px;
        transition: background .16s ease, transform .16s ease, box-shadow .16s ease;
        text-decoration: none;
    }

    .stats-actions-row .quick-actions-panel .quick-grid .btn:hover {
        box-shadow: 0 6px 18px rgba(18, 60, 27, .25);
        transform: translateY(-1px);
    }

    @media (max-width: 1200px) {
        .stats-actions-row {
            flex-direction: column;
        }

        .stats-actions-row>.actions-col {
            flex: 1 1 0;
        }
    }

    .row-actions-menu .dropdown-menu.case-actions-menu {
        min-width: 210px;
        padding: 6px;
        right: 0;
    }

    /* While open, the menu floats on <body> against its three-dot button (public/js/action-menu.js), so table
       wrappers (overflow) and transformed panels can no longer clip it or grow an inner scrollbar. */
    .dropdown-menu.case-actions-menu.is-floating {
        min-width: 210px;
        padding: 6px;
        position: fixed;
        right: auto;
        z-index: 1050;
    }

    .case-actions-trigger {
        background: var(--sicms-green-600, #1A9D00) !important;
        border: 1.5px solid var(--sicms-green-600, #1A9D00);
        border-radius: 10px;
        box-shadow: 0 2px 6px rgba(18, 60, 27, .12);
        color: #fff !important;
        height: 40px;
        min-height: 40px;
        padding: 0 12px;
        transition: background-color .15s ease, box-shadow .15s ease, transform .15s ease;
    }

    .case-actions-trigger:hover {
        background: var(--sicms-green-700, #167a22) !important;
        box-shadow: 0 4px 12px rgba(18, 60, 27, .22);
        transform: translateY(-1px);
    }

    .case-actions-menu a {
        align-items: center;
        border-radius: 8px;
        color: var(--text);
        display: flex;
        font-size: 13px;
        font-weight: 600;
        gap: 10px;
        padding: 9px 12px;
        text-decoration: none;
    }

    .case-actions-menu a:hover {
        background: #f4f8f3;
        color: var(--green-700);
    }

    .case-actions-menu a i {
        color: var(--green-600);
        font-size: 15px;
    }

    /* ===== Respondent dashboard ===== */
    .status-step.is-current {
        background: var(--green-600, #1a9d00);
        color: #fff;
    }

    .main-panel .respondent-hero-label {
        color: var(--sicms-green-900);
        font-size: 14px;
        font-weight: 800;
    }

    .sysad-dashboard-panel {
        min-height: 100vh;
    }
    </style>
</head>

<body>
    @include('layouts.theme-init')
    @include('layouts.protection')
    <div class="dashboard-shell">
        @include('layouts.sidebar')

        <main class="main-panel{!! !$canViewAnalytics && $roleKey !== 'sysad' ? ' student-main-panel' : '' !!}{{ $roleKey === 'sysad' ? ' sysad-dashboard-panel' : '' }}">
            <header class="topbar">
                <button class="sidebar-toggle" type="button" data-responsive-toggle aria-label="Toggle navigation" aria-controls="app-sidebar" aria-expanded="false">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>
                <div>
                    <div class="welcome-label">Welcome back, {{ $displayName }}</div>
                    <h1 class="page-title">
                        {{ $roleKey === 'sysad' ? 'System Overview' : ($isCoordinator ? ($isReformationCoordinator ? 'Reformation Coordinator Workspace' : 'Discipline Coordinator Workspace') : 'DARIS Dashboard') }}</h1>
                </div>

                <div class="topbar-actions">
                    @include('layouts.profile-dropdown')
                    <details class="dropdown">
                        <summary class="icon-button" aria-label="Notifications">
                            <i class="bi bi-bell" aria-hidden="true"></i>
                            @if ($unreadNotificationCount > 0)
                            <span class="badge">{{ (int) $unreadNotificationCount }}</span>
                            @endif
                        </summary>
                        <div class="dropdown-menu" data-notification-open>
                            @if (empty($recentNotifications))
                            <div class="notification-item">
                                <span class="notification-icon"><i class="bi bi-bell-slash"></i></span>
                                <div>
                                    <div class="notification-title">No notifications yet</div>
                                    <div class="notification-message">Unread notices will appear here.</div>
                                </div>
                            </div>
                            @endif

                            @foreach ($recentNotifications as $notification)
                            <a class="notification-item{{ (int) $notification['is_read'] === 0 ? ' unread' : '' }}"
                                href="{{ $notification['destination'] }}" data-notification-id="{{ (int) $notification['notification_id'] }}"
                                data-unread="{{ (int) $notification['is_read'] === 0 ? '1' : '0' }}" data-destination="{{ $notification['destination'] }}">
                                <span class="notification-icon"><i class="bi bi-info-circle"></i></span>
                                <span>
                                    <span class="notification-title">{{ $notification['title'] }}</span>
                                    <span class="notification-message">{{ $notification['message'] }}</span>
                                    <span
                                        class="notification-time">{{ format_time_ago($notification['created_at']) }}</span>
                                </span>
                            </a>
                            @endforeach

                            <div class="dropdown-footer">
                                <form method="POST" action="{{ route('notifications.index') }}"
                                    data-mark-all-url="{{ route('api.notifications') }}">
                                    {!! \App\Helpers\Security::csrfField() !!}
                                    <button class="text-button" type="submit" name="notification_action"
                                        value="mark_all">Mark all as read</button>
                                </form>
                                <a class="text-button" href="{{ route('notifications.index') }}">View all</a>
                            </div>
                        </div>
                    </details>
                    <button class="theme-toggle topbar-icon" type="button" aria-label="Enable dark mode" title="Enable dark mode">
                        <i class="bi bi-moon-stars" aria-hidden="true"></i>
                    </button>
                </div>
            </header>

            @if ($roleKey === 'sysad')
            <div class="sysad-overview">

                <section class="sysad-overview-grid" aria-label="System overview">
                    <a class="sysad-overview-card" href="{{ route('accounts.index') }}">
                        <div class="sysad-overview-card-top"><i class="bi bi-people" aria-hidden="true"></i><i class="bi bi-arrow-up-right" aria-hidden="true"></i></div>
                        <strong class="sysad-overview-value">{{ $sysadOverview['totalUsers'] ?? '—' }}</strong>
                        <span class="sysad-overview-label">Total Users</span>
                        <span class="sysad-overview-detail">All registered accounts</span>
                    </a>

                    <a class="sysad-overview-card" href="{{ route('accounts.index', ['status' => 'active']) }}">
                        <div class="sysad-overview-card-top"><i class="bi bi-shield-check" aria-hidden="true"></i><span class="sysad-status-dot is-healthy" aria-hidden="true"></span></div>
                        <strong class="sysad-overview-value">{{ $sysadOverview['activeUsers'] ?? '—' }}</strong>
                        <span class="sysad-overview-label">Active Accounts</span>
                        <span class="sysad-overview-detail">Currently enabled{{ $sysadOverview['inactiveUsers'] !== null ? ' · ' . $sysadOverview['inactiveUsers'] . ' inactive' : '' }}</span>
                    </a>

                    <a class="sysad-overview-card" href="{{ route('settings.backup_recovery') }}">
                        <div class="sysad-overview-card-top"><i class="bi bi-database" aria-hidden="true"></i><i class="bi bi-info-circle" aria-hidden="true"></i></div>
                        <strong class="sysad-overview-value sysad-overview-value-date">{{ $sysadOverview['lastBackupDate'] ?? '—' }}</strong>
                        <span class="sysad-overview-label">Last Backup</span>
                        <span class="sysad-overview-detail">{{ $sysadOverview['lastBackup'] ? 'Encrypted backup · ' . $sysadOverview['lastBackupTime'] : 'No successful backup found' }}</span>
                    </a>

                    <article class="sysad-overview-card">
                        <div class="sysad-overview-card-top"><i class="bi bi-heart-pulse" aria-hidden="true"></i><span class="sysad-status-dot {{ $sysadOverview['health']['healthy'] ? 'is-healthy' : 'is-warning' }}" aria-hidden="true"></span></div>
                        <strong class="sysad-overview-value sysad-health-value">{{ $sysadOverview['health']['healthy'] ? 'Operational' : 'Attention Needed' }}</strong>
                        <span class="sysad-overview-label">System Health</span>
                        <span class="sysad-overview-detail">App {{ $sysadOverview['health']['application'] ? 'OK' : 'Issue' }} · Database {{ $sysadOverview['health']['database'] ? 'OK' : 'Issue' }} · Storage {{ $sysadOverview['health']['storage'] ? 'OK' : 'Issue' }}</span>
                    </article>
                </section>

                <section class="panel sysad-activity-panel" aria-labelledby="sysadActivityHeading">
                    <div class="sysad-activity-heading">
                        <h2 id="sysadActivityHeading">Recent Administrative Activities</h2>
                        <i class="bi bi-clock-history" aria-hidden="true"></i>
                    </div>
                    <div class="sysad-activity-list">
                        @forelse ($sysadOverview['activities'] as $activity)
                            <article class="sysad-activity-row">
                                <span class="sysad-activity-icon" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
                                <div class="sysad-activity-copy">
                                    <strong>{{ $activity['action'] }}</strong>
                                    <span>{{ $activity['description'] ?: trim(($activity['user_name'] ?? 'System') . ' · ' . ($activity['user_role'] ?? '')) }}</span>
                                </div>
                                <time datetime="{{ date(DATE_ATOM, strtotime($activity['created_at'])) }}">{{ format_time_ago($activity['created_at']) }}</time>
                            </article>
                        @empty
                            <p class="sysad-activity-empty">No administrative activities have been recorded yet.</p>
                        @endforelse
                    </div>
                </section>
            </div>
            @endif

            @unless ($roleKey === 'sysad')
            {{-- One-time confirmation from the previous page, e.g. a verified case invitation. --}}
            @if (session('success'))
            <div class="alert alert-success" role="status" style="margin:16px 0 0"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> {{ session('success') }}</div>
            @endif

            @if ($isRespondent)
            @php
$respondentStatCards = [
                ['key' => 'total', 'label' => 'My Complaint Cases', 'value' => $respondentSummary['total'], 'icon' => 'bi-folder-check', 'accent' => 'green', 'trend' => 'All cases naming you'],
                ['key' => 'action', 'label' => 'Action Required', 'value' => $respondentSummary['pending'], 'icon' => 'bi-exclamation-diamond', 'accent' => 'amber', 'trend' => 'Counter-statements needed'],
                ['key' => 'active', 'label' => 'Active Cases', 'value' => $respondentSummary['active'], 'icon' => 'bi-activity', 'accent' => 'blue', 'trend' => 'Under investigation'],
                ['key' => 'resolved', 'label' => 'Resolved', 'value' => $respondentSummary['resolved'], 'icon' => 'bi-check2-circle', 'accent' => 'teal', 'trend' => 'Completed cases'],
            ];
            $respondentStepLabels = ['Submitted', 'Assigned', 'Counter-Statement', 'Under Investigation', 'Hearing', 'Decision'];
            $respondentStatusSteps = [
                'Pending' => 1, 'Pending Review' => 1, 'Verified' => 1, 'Submitted' => 1,
                'Under Investigation' => 4,
                'Returned for Revision' => 3,
                'Hearing Scheduled' => 5, 'Hearing Completed' => 5,
                'For Reformation' => 5,
                'Reformation in Progress' => 5,
                'Awaiting Reformation Approval' => 5,
                'Resolved' => 6, 'Reformation Completed' => 6, 'Archived' => 6, 'Escalated' => 6, 'Rejected' => 6,
            ];
            $respondentProgressCases = [];
            foreach ($respondentRequiredAction as $respondentActionCase) {
                $respondentProgressCases[] = $respondentActionCase;
                if (count($respondentProgressCases) >= 2) break;
            }
            if (count($respondentProgressCases) < 2) {
                foreach ($respondentCases as $respondentCase) {
                    if (count($respondentProgressCases) >= 2) break;
                    if (in_array($respondentCase['complaint_id'], array_column($respondentProgressCases, 'complaint_id'), true)) continue;
                    $respondentProgressCases[] = $respondentCase;
                }
            }
@endphp

            <section class="stats-actions-row" aria-label="Respondent summary">
                <div class="stats-col">
                    <section class="row g-3">
                        @foreach ($respondentStatCards as $respondentCard)
                        <div class="col-6 col-md-3">
                            <article class="sicms-card sicms-stat h-100 accent-{{ $respondentCard['accent'] }}">
                                <div class="sicms-stat-top">
                                    <div>
                                        <div class="sicms-stat-label">{{ $respondentCard['label'] }}</div>
                                        <div class="sicms-stat-value">{{ (int) $respondentCard['value'] }}</div>
                                    </div>
                                    <span class="sicms-stat-chip"><i class="bi {{ $respondentCard['icon'] }}" aria-hidden="true"></i></span>
                                </div>
                                <div class="sicms-stat-trend"><i class="bi bi-arrow-up-right"></i> {{ $respondentCard['trend'] }}</div>
                            </article>
                        </div>
                        @endforeach
                    </section>
                </div>
            </section>

            <section class="panel" id="action-required" style="margin-top:18px">
                <div class="section-title"><i class="bi bi-exclamation-circle"></i> Action Required</div>
                @if (empty($respondentRequiredAction))
                <div class="empty-state" style="justify-content:flex-start;text-align:left">No action required.</div>
                @else
                <div class="student-case-list">
                    @foreach ($respondentRequiredAction as $respondentCase)
                    <article class="student-case-card">
                        <div>
                            <div class="student-case-meta" style="margin-top:0">{{ $respondentCase['case_number'] }} · Filed {{ date('M d, Y', strtotime($respondentCase['submitted_at'])) }}</div>
                            <div style="margin-top:3px"><strong>Counter-Statement Required</strong></div>
                        </div>
                        <span class="status-pill status-{{ status_class($respondentCase['status']) }}">{{ $respondentCase['status'] }}</span>
                        <div class="student-case-action">
                            <a class="btn btn-primary" href="{{ route('student.involved_case_show') }}?id={{ (int) $respondentCase['complaint_id'] }}#counter-statement"><i class="bi bi-pencil-square"></i> Submit Counter-Statement</a>
                        </div>
                    </article>
                    @endforeach
                </div>
                @endif
            </section>

            <section class="panel" id="case-progress" style="margin-top:18px">
                <div class="section-title"><i class="bi bi-folder-check"></i> Current Case Progress</div>
                @if (empty($respondentProgressCases))
                <div class="empty-state" style="justify-content:flex-start;text-align:left">No cases assigned to you yet. When SDRU records you as a respondent, your cases will appear here.</div>
                @else @foreach ($respondentProgressCases as $respondentCase)
                @php
$respondentProgressStatement = ($respondentCase['counter_updated_at'] ?? 0) > 0
                    ? \App\Models\CounterStatement::forRespondentCase((int) $respondentCase['complaint_id'], (int) $respondentCase['respondent_id'])
                    : null;
                $respondentCurrentStep = $respondentStatusSteps[$respondentCase['status'] ?? ''] ?? 1;
                if (($respondentCase['status'] ?? '') === 'Returned for Revision') $respondentCurrentStep = 3;
                if ($respondentProgressStatement && $respondentProgressStatement['status'] === 'Submitted' && $respondentCurrentStep < 3) $respondentCurrentStep = 3;
@endphp
                <div class="student-case-card" style="margin-top:12px">
                    <div>
                        <div>
                            <a class="student-case-number" href="{{ route('student.involved_case_show') }}?id={{ (int) $respondentCase['complaint_id'] }}">{{ $respondentCase['case_classification'] ?? $respondentCase['case_number'] }}</a>
                            <span style="font-size:12px;font-weight:400">{{ $respondentCase['case_number'] }}</span>
                        </div>
                        <div class="student-case-meta">Filed {{ date('M d, Y', strtotime($respondentCase['submitted_at'])) }}</div>
                    </div>
                    <span class="status-pill status-{{ status_class($respondentCase['status']) }}">{{ $respondentCase['status'] }}</span>
                    <div class="status-steps">
                        @for ($respondentStepIndex = 0; $respondentStepIndex < 6; $respondentStepIndex++)
                        @php
$respondentStepState = $respondentStepIndex + 1 < $respondentCurrentStep ? 'is-done' : ($respondentStepIndex + 1 === $respondentCurrentStep ? 'is-current' : '');
@endphp
                        <span class="status-step {!! $respondentStepState !!}">{{ $respondentStepLabels[$respondentStepIndex] }}</span>
                        @endfor
                    </div>
                    <div class="student-case-action">
                        <span class="muted" style="font-size:12px;align-self:center;margin-right:12px">Current Status: <strong>{{ $respondentCase['status'] }}</strong></span>
                        <a class="btn btn-primary" href="{{ route('student.involved_case_show') }}?id={{ (int) $respondentCase['complaint_id'] }}"><i class="bi bi-eye"></i> View Case</a>
                    </div>
                </div>
                @endforeach @endif
                <a class="text-button" href="{{ route('student.involving_me') }}" style="display:inline-block;margin-top:14px"><i class="bi bi-arrow-right"></i> View All Complaint Cases</a>
            </section>

            <section class="dashboard-grid" style="margin-bottom:18px">
                <section class="panel">
                    <div class="section-title"><i class="bi bi-bell"></i> Recent Updates</div>
                    <div class="activity-list" data-notification-open>
                        @if (empty($recentNotifications))<div class="empty-state">You have no notifications yet.</div>@endif
                        @foreach ($recentNotifications as $respondentNotification)
                        <a class="notification-item{{ (int) $respondentNotification['is_read'] === 0 ? ' unread' : '' }}"
                                href="{{ $respondentNotification['destination'] }}" data-notification-id="{{ (int) $respondentNotification['notification_id'] }}"
                                data-unread="{{ (int) $respondentNotification['is_read'] === 0 ? '1' : '0' }}" data-destination="{{ $respondentNotification['destination'] }}">
                            <span class="notification-icon"><i class="bi bi-info-circle"></i></span>
                            <span><span class="notification-title">{{ $respondentNotification['title'] }}</span><span class="notification-message">{{ $respondentNotification['message'] }}</span><span class="notification-time">{{ format_time_ago($respondentNotification['created_at']) }}</span></span>
                        </a>
                        @endforeach
                    </div>
                    <a class="text-button" href="{{ route('notifications.index') }}" style="display:inline-block;margin-top:12px"><i class="bi bi-bell"></i> View Notifications</a>
                </section>

                <aside class="side-stack">
                    <section class="panel">
                        <div class="section-title"><i class="bi bi-calendar-event"></i> Upcoming Hearings</div>
                        @if (empty($respondentUpcomingHearings))<div class="empty-state">No upcoming hearings.</div>@endif
                        <div class="activity-list">
                            @foreach ($respondentUpcomingHearings as $respondentHearing)
                            <div class="notification-item">
                                <span class="notification-icon"><i class="bi bi-calendar2-week"></i></span>
                                <span><span class="notification-title">{{ date('M d, Y - h:i A', strtotime($respondentHearing['hearing_datetime'])) }}</span>
                                <span class="notification-message">{{ $respondentHearing['case_number'] }}</span>
                                @if (!empty($respondentHearing['venue']))<span class="notification-message">{{ $respondentHearing['venue'] }}</span>@endif</span>
                            </div>
                            @endforeach
                        </div>
                    </section>
                </aside>
            </section>
            @elseif (!$canViewAnalytics)
            <section class="student-panel student-hero student-hero-with-actions">
                <div class="student-hero-glow" aria-hidden="true"></div>
                <div class="student-hero-copy">
                    <span class="student-hero-badge"><i class="bi bi-shield-halved"></i> Complainant Portal</span>
                    <h2 class="section-title">How can we help you today?</h2>
                    <p class="activity-description">Submit a new complaint or check the latest updates from SDRU.</p>
                </div>
                <div class="student-actions student-actions-compact" aria-label="Student quick actions">
                @foreach ($quickActions as $action)
                @if (allowed_for_role($action, $roleKey))
                @php
$gated = $profileIncomplete && in_array($action['label'], ['Submit Complaint', 'My Cases'], true);
@endphp
                <a class="student-action{!! $gated ? ' sicms-gate-trigger' : '' !!}" href="{{ $action['href'] }}"{!! $gated ? ' aria-disabled="true"' : '' !!}>
                    <i class="bi {{ $action['icon'] }}"></i>
                    {{ $action['label'] }}
                </a>
                @endif
                @endforeach
                </div>
            </section>

            @if ($profileIncomplete)
            <section class="student-panel student-profile-reminder">
                <div class="student-profile-reminder-icon"><i class="bi bi-person-exclamation"></i></div>
                <div class="student-profile-reminder-body">
                    <div class="student-profile-reminder-title">Complete your account settings first</div>
                    <div class="student-profile-reminder-text">Finish filling in your student information in Account
                        Settings so you can submit and track your complaints.</div>
                    <a class="btn btn-primary" href="{{ route('settings.index') }}"><i class="bi bi-gear"></i>
                        Go to Account Settings</a>
                </div>
                <div class="student-profile-reminder-missing"><strong>Still missing:</strong>
                    {{ implode(', ', array_slice($profileMissingFields, 0, 5)) . (count($profileMissingFields) > 5 ? ', …' : '') }}
                </div>
            </section>
            @endif

            <section class="student-dashboard-grid student-dashboard-focused">
                <div style="display:flex;flex-direction:column;gap:22px;min-width:0">
                <section class="student-panel">
                    <div class="section-title"><i class="bi bi-folder-check"></i> Recent Case Status</div>
                    <div class="student-case-list">
                        @if (empty($studentCases))
                        <div class="empty-state"><strong>You have no complaints yet.</strong><br><span>Submit a
                                complaint when you need assistance from SDRU.</span></div>
                        @endif
                        @foreach ($studentCases as $studentCase)
                        <article class="student-case-card">
                            <div>
                                <a class="student-case-number"
                                    href="{{ route('complaints.case_details') }}?id={{ (int) $studentCase['complaint_id'] }}">{{ $studentCase['case_classification'] }}</a>
                                <div class="student-case-meta">{{ $studentCase['case_number'] }} · Submitted
                                    {{ date('M d, Y', strtotime($studentCase['submitted_at'])) }}</div>
                            </div>
                            <span class="status-pill status-{{ status_class($studentCase['status']) }}">{{ case_status_label($studentCase['status'], true) }}</span>
                            <div class="student-case-action"><a class="btn btn-primary"
                                    href="{{ route('complaints.case_details') }}?id={{ (int) $studentCase['complaint_id'] }}">
                                    <i class="bi bi-eye"></i> View Details</a></div>
                        </article>
                        @endforeach
                    </div>
                </section>

                @if (!empty($studentForwardedCases))
                <section class="student-panel" aria-label="Cases involving me">
                    <div class="section-title"><i class="bi bi-shield-shaded"></i> Cases Involving Me</div>
                    <p class="activity-description">Cases linked to your Student account through a verified invitation. Case details are available after the SDRU releases them.</p>
                    <div class="student-case-list">
                        @foreach ($studentForwardedCases as $involvedCase)
                        <article class="student-case-card">
                            <div>
                                @if (!empty($involvedCase['respondent_released_at']))
                                <a class="student-case-number" href="{{ route('student.involved_case_show') }}?id={{ (int) $involvedCase['complaint_id'] }}">{{ $involvedCase['case_classification'] }}</a>
                                @else
                                <strong class="student-case-number">{{ $involvedCase['case_number'] }}</strong>
                                @endif
                                <div class="student-case-meta">Filed
                                    {{ date('M d, Y', strtotime($involvedCase['submitted_at'])) }}</div>
                            </div>
                            <span class="status-pill status-{{ status_class($involvedCase['status']) }}">{{ case_status_label($involvedCase['status'], true) }}</span>
                            <div class="student-case-action">
                                @if (!empty($involvedCase['respondent_released_at']))
                                <a class="btn btn-primary" href="{{ route('student.involved_case_show') }}?id={{ (int) $involvedCase['complaint_id'] }}"><i class="bi bi-eye"></i> Open Case</a>
                                @else <span class="muted">Awaiting SDRU release</span> @endif
                            </div>
                        </article>
                        @endforeach
                    </div>
                </section>
                @endif
                </div>

                <section class="student-panel">
                    <div class="section-title"><i class="bi bi-bell"></i> Recent Notifications</div>
                    <div class="activity-list">
                        @if (empty($recentNotifications))<div class="empty-state">You have no notifications
                            yet.</div>@endif
                        @foreach ($recentNotifications as $notification)
                        <a class="notification-item" href="{{ route('notifications.index') }}">
                            <span class="notification-icon"><i class="bi bi-info-circle"></i></span>
                            <span><span class="notification-title">{{ $notification['title'] }}</span><span
                                    class="notification-message">{{ $notification['message'] }}</span><span
                                    class="notification-time">{{ format_time_ago($notification['created_at']) }}</span></span>
                        </a>
                        @endforeach
                    </div>
                </section>
            </section>
            @endif

            @if ($canViewAnalytics)

            <form class="filters-card" id="dashboardFilters" method="GET" action="{{ route('dashboard') }}" data-sicms-validate data-sicms-datefrom="date_from" data-sicms-dateto="date_to">
                <button type="button" class="filters-toggle-btn" id="dashboardFiltersToggle" aria-expanded="false"
                    aria-controls="dashboardFiltersPanel">
                    <i class="bi bi-funnel"></i> Filters
                    <span class="filters-count" id="dashboardFiltersCount" hidden></span>
                </button>
                <div class="filters-popover" id="dashboardFiltersPanel">
                    <div class="section-title"><i class="bi bi-sliders"></i> Dashboard Filters</div>
                    <div class="filter-grid">
                        <div class="filter-group-title"><i class="bi bi-calendar-range"></i> Date</div>
                        <div class="field"><label for="date_from">Date From</label><input id="date_from" type="date"
                                name="date_from" value="{{ $filters['date_from'] }}"></div>
                        <div class="field"><label for="date_to">Date To</label><input id="date_to" type="date"
                                name="date_to" value="{{ $filters['date_to'] }}"></div>
                        <div class="field">
                            <label for="month">Month</label>
                            <select id="month" name="month">
                                <option value="">All Months</option>
                                @for ($m = 1; $m <= 12; $m++)
                                    <option value="{!! $m !!}" {!! selected($filters['month'], $m) !!}>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="field">
                            <label for="year">Year</label>
                            <input id="year" type="number" name="year" min="2000" max="2100"
                                value="{{ $filters['year'] }}" placeholder="{{ date('Y') }}">
                        </div>

                        <div class="filter-group-title"><i class="bi bi-briefcase"></i> Case</div>
                        <div class="field">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <option value="">All Statuses</option>
                                @foreach ($options['statuses'] as $status)
                                <option value="{{ $status }}" {!! selected($filters['status'], $status) !!}>
                                    {{ case_status_label($status) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="classification">Classification</label>
                            <select id="classification" name="classification">
                                <option value="">All Classifications</option>
                                @foreach ($options['classifications'] as $classification)
                                <option value="{{ $classification }}"
                                    {!! selected($filters['classification'], $classification) !!}>
                                    {{ $classification }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="department">Course</label>
                            <select id="department" name="department">
                                <option value="">All Courses</option>
                                @foreach ($options['departments'] as $department)
                                <option value="{{ $department }}"
                                    {!! selected($filters['department'], $department) !!}>
                                    {{ $department }}</option>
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
                            <label for="year_level">Year Level</label>
                            <select id="year_level" name="year_level">
                                <option value="">All Year Levels</option>
                                @foreach ($options['year_levels'] as $yearLevel)
                                <option value="{{ $yearLevel }}" {!! selected($filters['year_level'], $yearLevel) !!}>{{ $yearLevel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="sex">Sex</label>
                            <select id="sex" name="sex">
                                <option value="">All Sexes</option>
                                @foreach ($options['sexes'] as $sex)
                                <option value="{{ $sex }}" {!! selected($filters['sex'], $sex) !!}>
                                    {{ $sex }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="case_source">Case Source</label>
                            <select id="case_source" name="case_source">
                                <option value="">All case sources</option>
                                <option value="Online Submission" {!! selected($filters['case_source'], 'Online Submission') !!}>Online</option>
                                <option value="Staff-Assisted" {!! selected($filters['case_source'], 'Staff-Assisted') !!}>Staff-Assisted</option>
                                <option value="Legacy" {!! selected($filters['case_source'], 'Legacy') !!}>Migrated</option>
                            </select>
                        </div>

                        <div class="filter-group-title"><i class="bi bi-person-check"></i> Personnel</div>
                        @unless ($isDisciplineCoordinator)
                        <div class="field">
                            <label for="coordinator">Discipline Coordinator</label>
                            <select id="coordinator" name="coordinator">
                                <option value="">All Discipline Coordinators</option>
                                @foreach ($options['coordinators'] as $coordinator)
                                <option value="{{ (int) $coordinator['account_id'] }}"
                                    {!! selected($filters['coordinator'], $coordinator['account_id']) !!}>
                                    {{ trim($coordinator['first_name'] . ' ' . $coordinator['last_name']) }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        @endunless
                    </div>
                    <div class="filter-actions">
                        <span id="dashboardFilterStatus" class="muted" role="status" aria-live="polite"></span>
                        <a class="btn btn-secondary" id="resetDashboardFilters"
                            href="{{ route('dashboard') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset
                            Filters</a>
                    </div>
                </div>
            </form>
            <div class="dashboard-filter-chips" id="dashboardFilterChips" aria-label="Active dashboard filters"></div>

            @if ($filterError)
                <div class="filter-error" id="dashboardFilterError" role="alert">{{ $filterError }}</div>
            @endif

            <div class="stats-actions-row">
                <div class="stats-col">
                    <section class="row g-3" aria-label="Dashboard statistics">
                        @foreach ($statCards as $card)
                        @php
$isHero = $card['key'] === 'total_cases';
@endphp
                        <div class="col-12 col-sm-6 {!! $isCoordinator ? 'col-xl-4' : 'col-xl-4 col-xxl-3' !!}">
                            <article
                                class="sicms-card sicms-stat h-100 accent-{{ $card['accent'] }}{!! $isHero ? ' stat-hero' : '' !!}"
                                data-stat-card="{{ $card['key'] }}">
                                <div class="sicms-stat-top">
                                    <div>
                                        <div class="sicms-stat-label">{{ $card['label'] }}</div>
                                        <div class="sicms-stat-value" data-stat-value="{{ $card['key'] }}">
                                            {{ (int) $card['value'] }}</div>
                                    </div>
                                    <span class="sicms-stat-chip"><i class="bi {{ $card['icon'] }}"
                                            aria-hidden="true"></i></span>
                                </div>
                                <div class="sicms-stat-trend"><i class="bi bi-arrow-up-right"></i>
                                    {{ $card['trend'] }}</div>
                            </article>
                        </div>
                        @endforeach
                    </section>
                </div>
                <div class="actions-col">
                    <div class="quick-actions-panel">
                        <div class="section-title"><i class="bi bi-lightning-charge"></i> Quick Actions</div>
                        <div class="quick-grid">
                            @foreach ($quickActions as $action)
                            @if (allowed_for_role($action, $roleKey))
                            <a class="btn" href="{{ $action['href'] }}">
                                <i class="bi {{ $action['icon'] }}"></i>
                                {{ $action['label'] }}
                            </a>
                            @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            @endif

            @if ($canViewAnalytics)
            @if ($isCoordinator)
            <section class="panel" style="margin-top:18px;margin-bottom:18px">
                <div class="section-title"><i class="bi bi-folder-check"></i> My Assigned Cases Requiring Action</div>
                <div class="hearing-table-wrap">
                    <table data-page-size="5">
                        <thead>
                            <tr>
                                <th>Case Number</th>
                                <th>Complainant</th>
                                <th>Respondent</th>
                                <th>Classification</th>
                                <th>Status</th>
                                <th>Date Assigned</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="coordinatorCaseRows">
                            @if (empty($coordinatorAssignedActionCases))<tr>
                                <td colspan="7">No assigned cases currently require your action.</td>
                            </tr>@endif
                            @foreach ($coordinatorAssignedActionCases as $row)
                            <tr>
                                <td>
                                    {{ $row['case_number'] }}
                                </td>

                                <td>
                                    {{ $row['complainant_name'] }}
                                </td>

                                <td>
                                    {{ $row['respondent_names'] ?: 'Not recorded' }}
                                </td>

                                <td>
                                    {{ $row['case_classification'] }}
                                </td>

                                <td>
                                    <span class="status-pill status-{{ status_class($row['status']) }}">
                                        {{ case_status_label($row['status']) }}
                                    </span>
                                </td>

                                <td>
                                    {{ date('M d, Y', strtotime($row['assigned_at'])) }}
                                </td>

                                <td>
                                    <div class="quick-grid" style="justify-content: center;">
                                        <details class="dropdown row-actions-menu">
                                            <summary class="btn btn-secondary case-actions-trigger"
                                                title="More actions"
                                                aria-label="More actions">
                                                <i class="bi bi-three-dots"></i>
                                            </summary>
                                            <div class="dropdown-menu case-actions-menu">
                                                <a
                                                    href="{{ route('cases.show') }}?id={{ (int) $row['complaint_id'] }}">
                                                    <i class="bi bi-eye"></i>
                                                    View Case
                                                </a>
                                                <a
                                                    href="{{ route('messages.index') }}?conversation_id={{ (int) $row['complaint_id'] }}">
                                                    <i class="bi bi-chat-dots"></i>
                                                    Message
                                                </a>
                                                @if (!$isReformationCoordinator)
                                                <a
                                                    href="{{ route('hearings.create') }}?complaint_id={{ (int) $row['complaint_id'] }}">
                                                    <i class="bi bi-calendar-plus"></i>
                                                    Schedule Hearing
                                                </a>
                                                @endif
                                                @if ($isReformationCoordinator)
                                                <a href="{{ route('cases.show') }}?id={{ (int) $row['complaint_id'] }}#reformation-work">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                    Reformation Work
                                                </a>
                                                @endif
                                            </div>
                                        </details>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($isDisciplineCoordinator)
            <section class="panel" style="margin-top:18px;margin-bottom:18px">
                <div class="section-title"><i class="bi bi-list-check"></i> Pending Tasks</div>
                <div class="activity-list">
                    <article class="activity-item">
                        <div class="activity-check"><i class="bi bi-search"></i></div>
                        <div>
                            <div class="activity-title"><span
                                    data-task-count="under_investigation_cases">{{ (int) ($summary['under_investigation_cases'] ?? 0) }}</span>
                                under investigation</div>
                            <div class="activity-description">Cases awaiting coordinator review or action.</div>
                        </div>
                    </article>
                    <article class="activity-item">
                        <div class="activity-check"><i class="bi bi-pencil"></i></div>
                        <div>
                            <div class="activity-title"><span
                                    data-task-count="returned_for_revision_cases">{{ (int) ($summary['returned_for_revision_cases'] ?? 0) }}</span>
                                returned for revision</div>
                            <div class="activity-description">Awaiting revised submissions from students.</div>
                        </div>
                    </article>
                    <article class="activity-item">
                        <div class="activity-check"><i class="bi bi-calendar-day"></i></div>
                        <div>
                            <div class="activity-title">{{ (int) $todaysHearings }} hearing(s) today</div>
                            <div class="activity-description">Review today's scheduled hearing workload.</div>
                        </div>
                    </article>
                </div>
            </section>
            @endif
            @endif
            <section class="dashboard-grid{!! $isCoordinator ? ' coordinator-dashboard-grid' : '' !!}">
                <div class="charts-grid{!! $isCoordinator ? ' coordinator-charts-grid' : '' !!}">
                    @if ($canViewAnalytics)
                    <div class="case-overview-grid chart-wide">
                        <article class="panel">
                            <div class="section-title"><i class="bi bi-bar-chart"></i> Cases Filed per Month</div>
                            <div class="section-subtitle">Filings for the last 12 months</div>
                            <div class="chart-box"><canvas id="casesByMonth"></canvas></div>
                        </article>
                        <article class="panel">
                            <div class="dashboard-chart-heading">
                                <div class="section-title"><i class="bi bi-bar-chart"></i> Cases by Classification</div>
                                <details class="chart-legend" data-chart-legend="casesByClassification">
                                    <summary>Legend</summary>
                                    <div class="chart-legend-popover" role="region" aria-label="Case classification legend">
                                        <div class="chart-breakdown" data-chart-breakdown="casesByClassification"></div>
                                    </div>
                                </details>
                            </div>
                            <div class="section-subtitle">Classification of filed cases</div>
                            <div class="chart-box"><canvas id="casesByClassification"></canvas></div>
                        </article>
                    </div>
                    @if ($isCoordinator)
                    <div class="case-distribution-grid chart-wide">
                        <article class="panel">
                            <div class="dashboard-chart-heading">
                                <div class="section-title"><i class="bi bi-pie-chart"></i> Cases by Status</div>
                                <details class="chart-legend" data-chart-legend="casesByStatus">
                                    <summary>Legend</summary>
                                    <div class="chart-legend-popover" role="region" aria-label="Case status legend">
                                        <div class="chart-breakdown" data-chart-breakdown="casesByStatus"></div>
                                    </div>
                                </details>
                            </div>
                            <div class="chart-box"><canvas id="casesByStatus"></canvas></div>
                        </article>
                        <article class="panel">
                            <div class="dashboard-chart-heading">
                                <div class="section-title"><i class="bi bi-building"></i> Cases by College</div>
                                <details class="chart-legend" data-chart-legend="casesByCollege">
                                    <summary>Legend</summary>
                                    <div class="chart-legend-popover" role="region" aria-label="College legend">
                                        <div class="chart-breakdown" data-chart-breakdown="casesByCollege"></div>
                                    </div>
                                </details>
                            </div>
                            <div class="chart-box"><canvas id="casesByCollege"></canvas></div>
                        </article>
                    </div>
                    @else
                    <article class="panel">
                        <div class="dashboard-chart-heading">
                            <div class="section-title"><i class="bi bi-pie-chart"></i> Cases by Status</div>
                            <details class="chart-legend" data-chart-legend="casesByStatus">
                                <summary>Legend</summary>
                                <div class="chart-legend-popover" role="region" aria-label="Case status legend">
                                    <div class="chart-breakdown" data-chart-breakdown="casesByStatus"></div>
                                </div>
                            </details>
                        </div>
                        <div class="chart-box"><canvas id="casesByStatus"></canvas></div>
                    </article>
                    <article class="panel">
                        <div class="dashboard-chart-heading">
                            <div class="section-title"><i class="bi bi-building"></i> Cases by College</div>
                            <details class="chart-legend" data-chart-legend="casesByCollege">
                                <summary>Legend</summary>
                                <div class="chart-legend-popover" role="region" aria-label="College legend">
                                    <div class="chart-breakdown" data-chart-breakdown="casesByCollege"></div>
                                </div>
                            </details>
                        </div>
                        <div class="chart-box"><canvas id="casesByCollege"></canvas></div>
                    </article>
                    @endif
                    <div class="sex-charts-grid chart-wide">
                        <div class="panel">
                            <div class="section-title"><i class="bi bi-gender-ambiguous"></i> Complainants by Sex</div>
                            <div class="section-subtitle">Male / Female complainants</div>
                            <div class="chart-box has-breakdown"><div class="chart-visual"><canvas id="casesBySex"></canvas></div><div class="chart-breakdown" data-chart-breakdown="casesBySex"></div></div>
                        </div>
                        <div class="panel">
                            <div class="section-title"><i class="bi bi-gender-ambiguous"></i> Respondents by Sex</div>
                            <div class="section-subtitle">Male / Female respondents</div>
                            <div class="chart-box has-breakdown"><div class="chart-visual"><canvas id="respondentsBySex"></canvas></div><div class="chart-breakdown" data-chart-breakdown="respondentsBySex"></div></div>
                        </div>
                    </div>
                    @if ($roleKey === 'admin')
                    <article class="panel chart-wide">
                        <div class="section-title"><i class="bi bi-calendar-range"></i> Hearings per Month</div>
                        <div class="section-subtitle">Scheduled hearings, last 12 months</div>
                        <div class="chart-box"><canvas id="hearingsByMonth"></canvas></div>
                    </article>
                    @endif
                    @endif
                </div>

                <aside class="side-stack">
                    @if ($canViewHearings)
                    <section class="panel">
                        <div class="section-title"><i class="bi bi-calendar-event"></i> Upcoming Hearings</div>
                        <div class="hearing-table-wrap">
                            <table class="hearing-table">
                                <thead>
                                    <tr>
                                        <th>Case Number</th>
                                        @if ($isCoordinator)<th>Complainant</th>@endif
                                        <th>Schedule</th>
                                        <th>Venue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if (empty($upcomingHearings))
                                    <tr>
                                        <td colspan="{!! $isCoordinator ? 4 : 3 !!}">No upcoming hearings.</td>
                                    </tr>
                                    @endif

                                    @foreach ($upcomingHearings as $hearing)
                                    <tr>
                                        <td>{{ $hearing['case_number'] }}</td>
                                        @if ($isCoordinator)<td>{{ $hearing['complainant_name'] }}</td>
                                        @endif
                                        <td>{{ date('M d, h:i A', strtotime($hearing['hearing_datetime'])) }}</td>
                                        <td>{{ $hearing['venue'] }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div style="margin-top:12px"><a class="btn btn-secondary"
                                href="{{ route('hearings.index') }}">View All Hearings</a></div>
                    </section>
                    @endif
                    @if ($canViewAnalytics)
                    <section class="panel{!! $isCoordinator ? ' coordinator-activity-panel' : '' !!}">
                        <div class="section-title"><i class="bi bi-clock-history"></i> Recent Activity</div>
                        <div class="activity-list{!! $isCoordinator ? ' coordinator-activity-list' : '' !!}">
                            @if (empty($recentActivities))
                            <div class="empty-state">No recent activity found.</div>
                            @endif

                            @foreach ($recentActivities as $activity)
                            <article class="activity-item">
                                <div class="activity-check"><i class="bi bi-check2"></i></div>
                                <div>
                                    <div class="activity-title">{{ $activity['action'] }}</div>
                                    <div class="activity-description">{{ $activity['description'] }}</div>
                                    <div class="activity-time">{{ format_time_ago($activity['created_at']) }}</div>
                                </div>
                            </article>
                            @endforeach
                        </div>
                    </section>
                    @endif

                </aside>
            </section>
            @endif

            @php
$profileGateMode = 'popup';
            $blurTarget = '.main-panel';
            $profileGateSettingsUrl = route('settings.index');
@endphp
@include('layouts.profile-gate')
            @endunless
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    const animatedStatTargets = new Set();

    function animateStatValue(el) {
        if (animatedStatTargets.has(el)) return;
        animatedStatTargets.add(el);
        const target = parseInt(el.textContent, 10) || 0;
        const duration = 700;
        const start = performance.now();

        function tick(now) {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.round(target * eased);
            if (progress < 1) requestAnimationFrame(tick);
        }

        requestAnimationFrame(tick);
    }

    document.querySelectorAll('[data-stat-value]').forEach(animateStatValue);

    let dashboardChartData =
        {!! json_encode($chartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    const chartPalette = ['#1A9D00', '#0d7b66', '#4338ca', '#e0a800', '#be123c', '#557a95', '#7e22ce'];
    const caseStatusChartColors = {
        'Submitted': '#d49a16',
        'Pending Verification': '#d49a16',
        'Complaint Submitted': '#d49a16',
        'Verified': '#5b4fd1',
        'Under Investigation': '#2f6fbf',
        'Returned for Revision': '#c2407f',
        'Rejected': '#d6534b',
        'Resolved': '#3f9a2e',
        'For Reformation': '#8055be',
        'Reformation in Progress': '#1688a8',
        'Awaiting Reformation Approval': '#8a9a1c',
        'Reformation Completed': '#0e7a57',
        'Escalated': '#e0702a',
        'Archived': '#718078'
    };
    const dashboardSexColors = { Male: '#1A9D00', Female: '#4338ca', Other: '#e0a800', Unspecified: '#7c8b78' };
    const dashboardCharts = {};
    const isDarkDashboardTheme = () => document.documentElement.dataset.theme === 'dark';
    const dashboardChartTextColor = () => isDarkDashboardTheme() ? '#c5d8c8' : '#6b7a67';
    const dashboardChartGridColor = () => isDarkDashboardTheme() ? 'rgba(200, 225, 204, .26)' : 'rgba(128, 151, 132, .34)';

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 12;
    Chart.defaults.color = dashboardChartTextColor();

    const chartTooltipStyle = {
        backgroundColor: '#123c1b',
        titleColor: '#ffffff',
        bodyColor: 'rgba(255, 255, 255, .86)',
        cornerRadius: 10,
        padding: 10,
        displayColors: false
    };

    const doughnutCenterLabel = {
        id: 'doughnutCenterLabel',
        afterDraw(chart) {
            if (chart.config.type !== 'doughnut') return;
            const area = chart.chartArea;
            if (!area) return;
            const total = (chart.data.datasets[0]?.data || []).reduce((sum, value) => sum + (+value || 0), 0);
            const centerLabel = chart.config.options.centerLabel || 'TOTAL CASES';
            const centerX = (area.left + area.right) / 2;
            const centerY = (area.top + area.bottom) / 2;
            const ctx = chart.ctx;
            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = isDarkDashboardTheme() ? '#f0fbf2' : '#123c1b';
            ctx.font = '800 26px ' + Chart.defaults.font.family;
            ctx.fillText(String(total), centerX, centerY - 8);
            ctx.fillStyle = isDarkDashboardTheme() ? '#b9cfbc' : '#6b7a67';
            ctx.font = '600 11px ' + Chart.defaults.font.family;
            ctx.fillText(centerLabel, centerX, centerY + 14);
            ctx.restore();
        }
    };

    const barValueLabels = {
        id: 'barValueLabels',
        afterDatasetsDraw(chart) {
            if (chart.config.type !== 'bar' || !chart.options.showValues) return;
            const meta = chart.getDatasetMeta(0);
            if (!meta || !meta.data.length) return;
            const ctx = chart.ctx;
            const horizontal = chart.config.options.indexAxis === 'y';
            ctx.save();
            ctx.font = '700 11px ' + Chart.defaults.font.family;
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';
            meta.data.forEach((bar, index) => {
                const value = +chart.data.datasets[0].data[index];
                if (!value) return;
                ctx.fillStyle = isDarkDashboardTheme() ? '#8de39a' : '#40513d';
                const x = horizontal ? (bar.x + 10) : bar.x;
                const y = horizontal ? bar.y : (bar.y - 7);
                if (horizontal) ctx.textAlign = 'left';
                ctx.fillText(String(value), x, y);
            });
            ctx.restore();
        }
    };

    function lineGradient(context) {
        const {
            ctx,
            chartArea
        } = context.chart;
        if (!chartArea) return 'rgba(26, 157, 0, .16)';
        const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
        gradient.addColorStop(0, 'rgba(26, 157, 0, .30)');
        gradient.addColorStop(1, 'rgba(26, 157, 0, .01)');
        return gradient;
    }

    function makeChart(id, type, options = {}) {
        let canvas = document.getElementById(id);
        const data = dashboardChartData[id] || {
            labels: [],
            values: []
        };

        if (!canvas) return;
        const box = canvas.closest('.chart-box') || canvas.parentElement;
        dashboardCharts[id]?.destroy();
        delete dashboardCharts[id];
        box.querySelector('.dashboard-chart-empty')?.remove();
        box.querySelector('[data-chart-breakdown]')?.replaceChildren();
        document.querySelector(`[data-chart-breakdown="${id}"]`)?.replaceChildren();

        const hasData = data.labels.length > 0 && data.values.some(value => Number(value) > 0);
        if (['casesByClassification', 'casesByStatus', 'casesByCollege'].includes(id)) {
            const legend = document.querySelector(`[data-chart-legend="${id}"]`);
            if (legend) {
                legend.hidden = !hasData;
                if (!hasData) legend.open = false;
            }
        }
        if (!hasData) {
            canvas.hidden = true;
            const empty = document.createElement('div');
            empty.className = 'empty-state dashboard-chart-empty';
            empty.textContent = 'No data available for the selected filters.';
            box.appendChild(empty);
            return;
        }
        canvas.hidden = false;

        const colors = id === 'casesByStatus'
            ? data.labels.map(label => caseStatusChartColors[label] || '#7c8b78')
            : ((id === 'casesBySex' || id === 'respondentsBySex')
                ? data.labels.map(label => dashboardSexColors[label] || '#7c8b78')
                : data.labels.map((_, index) => chartPalette[index % chartPalette.length]));

        const dataset = {
            label: 'Total',
            data: data.values,
            borderWidth: type === 'line' ? 3 : 0
        };

        if (type === 'line') {
            Object.assign(dataset, {
                borderColor: '#1A9D00',
                backgroundColor: lineGradient,
                fill: true,
                tension: 0.4,
                pointRadius: 0,
                pointHoverRadius: 5,
                pointBackgroundColor: '#1A9D00',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            });
        } else if (type === 'bar') {
            Object.assign(dataset, {
                backgroundColor: chartPalette,
                borderRadius: 8,
                maxBarThickness: 36
            });
        } else if (type === 'doughnut') {
            Object.assign(dataset, {
                backgroundColor: colors,
                borderWidth: 0,
                hoverOffset: 8,
                spacing: 3
            });
        }

        const valueAxisKey = options.indexAxis === 'y' ? 'x' : 'y';
        const categoryAxisKey = options.indexAxis === 'y' ? 'y' : 'x';
        const config = {
            type,
            data: {
                labels: data.labels,
                datasets: [dataset]
            },
            options: {
                indexAxis: options.indexAxis || 'x',
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: type === 'doughnut' ? {
                        ...chartTooltipStyle,
                        callbacks: {
                            label(context) {
                                const values = context.dataset.data || [];
                                const total = values.reduce((sum, value) => sum + (Number(value) || 0), 0);
                                const value = Number(context.raw) || 0;
                                return `${context.label}: ${value} (${total ? (value / total * 100).toFixed(1) : '0.0'}%)`;
                            }
                        }
                    } : chartTooltipStyle
                },
                scales: type === 'doughnut' ? {} : {
                    [categoryAxisKey]: {
                        grid: {
                            display: false
                        },
                        border: {
                            display: false
                        },
                        ticks: (options.hideCategoryLabels || ['casesByClassification', 'casesByCollege'].includes(id))
                            ? { display: false }
                            : options.rotateLabels
                            ? {
                                color: dashboardChartTextColor(),
                                maxRotation: options.rotateLabels,
                                minRotation: options.rotateLabels,
                                autoSkip: false
                            }
                            : { color: dashboardChartTextColor() }
                    },
                    [valueAxisKey]: {
                        beginAtZero: true,
                        border: {
                            display: false
                        },
                        grid: {
                            color: dashboardChartGridColor(),
                            drawTicks: false
                        },
                        ticks: {
                            color: dashboardChartTextColor(),
                            precision: 0,
                            padding: 8
                        }
                    }
                }
            },
            plugins: type === 'doughnut' ? [doughnutCenterLabel] : (type === 'bar' && options.showValues ? [barValueLabels] : [])
        };

        if (type === 'doughnut') config.options.cutout = '68%';
        else if (type === 'line') config.options.interaction = {
            mode: 'index',
            intersect: false
        };

        config.options.centerLabel = options.centerLabel || 'TOTAL CASES';
        if (options.showValues) config.options.showValues = true;

        dashboardCharts[id] = new Chart(canvas, config);
        if (type === 'doughnut' || ['casesByClassification', 'casesByCollege'].includes(id)) renderDashboardBreakdown(id, data, colors);
    }

    function renderDashboardBreakdown(id, data, colors) {
        const panel = document.querySelector(`[data-chart-breakdown="${id}"]`);
        if (!panel) return;
        panel.replaceChildren();
        const total = data.values.reduce((sum, value) => sum + (Number(value) || 0), 0);
        const noun = id === 'casesBySex' ? 'complainants' : (id === 'respondentsBySex' ? 'respondents' : 'cases');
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
    }

    makeChart('casesByMonth', 'bar', {
        showValues: true
    });
    makeChart('casesByStatus', 'doughnut');
    makeChart('casesByClassification', 'bar', {
        indexAxis: 'y',
        showValues: true
    });
    makeChart('casesByCollege', 'bar', {
        indexAxis: 'y',
        showValues: true
    });
    makeChart('hearingsByMonth', 'line');
    makeChart('casesBySex', 'doughnut', { centerLabel: 'COMPLAINANTS' });
    makeChart('respondentsBySex', 'doughnut', { centerLabel: 'RESPONDENTS' });

    const dashboardFilters = document.getElementById('dashboardFilters');
    const dashboardFilterStatus = document.getElementById('dashboardFilterStatus');
    const resetDashboardFilters = document.getElementById('resetDashboardFilters');
    const coordinatorCaseRows = document.getElementById('coordinatorCaseRows');
    const dashboardFiltersToggle = document.getElementById('dashboardFiltersToggle');
    const dashboardFiltersPanel = document.getElementById('dashboardFiltersPanel');
    const dashboardFiltersCount = document.getElementById('dashboardFiltersCount');
    const dashboardFilterChips = document.getElementById('dashboardFilterChips');
    let dashboardRequest;
    let dashboardFilterTimer;

    function closeDashboardFilters() {
        if (!dashboardFiltersPanel || !dashboardFiltersToggle) return;
        dashboardFiltersPanel.classList.remove('open');
        dashboardFiltersToggle.setAttribute('aria-expanded', 'false');
    }

    function updateDashboardFilterButton() {
        if (!dashboardFilters || !dashboardFiltersToggle) return;
        const activeCount = [...new FormData(dashboardFilters).entries()].filter(([, value]) => String(value).trim() !==
            '').length;
        dashboardFilters.classList.toggle('is-active', activeCount > 0);
        if (dashboardFiltersCount) {
            dashboardFiltersCount.hidden = activeCount === 0;
            dashboardFiltersCount.textContent = activeCount;
        }
        renderDashboardFilterChips();
    }

    function renderDashboardFilterChips() {
        if (!dashboardFilterChips || !dashboardFilters) return;
        dashboardFilterChips.replaceChildren();
        [...dashboardFilters.elements].filter(control => control.name && control.type !== 'hidden' && String(control.value).trim() !== '').forEach(control => {
            const label = dashboardFilters.querySelector(`label[for="${CSS.escape(control.id)}"]`)?.textContent.trim() || control.name;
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
                updateDashboardFilterButton();
                applyDashboardFilters();
            });
            chip.appendChild(remove);
            dashboardFilterChips.appendChild(chip);
        });
    }

    dashboardFiltersToggle?.addEventListener('click', event => {
        event.stopPropagation();
        const isOpen = dashboardFiltersPanel.classList.toggle('open');
        dashboardFiltersToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
    document.addEventListener('click', event => {
        if (!dashboardFiltersPanel?.classList.contains('open')) return;
        if (!dashboardFiltersPanel.contains(event.target)) closeDashboardFilters();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeDashboardFilters();
    });
    window.addEventListener('pageshow', () => updateDashboardFilterButton());
    updateDashboardFilterButton();

    const escapeDashboardHtml = value => String(value ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    } [character]));

    function renderCoordinatorCases(rows) {
        if (!coordinatorCaseRows) return;

        coordinatorCaseRows.innerHTML = rows.length ?
            rows.map(item => `
            <tr>
                <td>
                    ${escapeDashboardHtml(item.case_number)}
                </td>

                <td>
                    ${escapeDashboardHtml(item.complainant_name)}
                </td>

                <td>
                    ${escapeDashboardHtml(item.respondent_names || 'Not recorded')}
                </td>

                <td>
                    ${escapeDashboardHtml(item.case_classification)}
                </td>

                <td>
                    <span class="status-pill status-${escapeDashboardHtml(String(item.status || '').toLowerCase().replace(/\s+/g, '-'))}">
                        ${escapeDashboardHtml(item.status_label || item.status)}
                    </span>
                </td>

                <td>
                    ${escapeDashboardHtml(
                        new Date(
                            item.assigned_at.replace(' ', 'T')
                        ).toLocaleDateString('en-US', {
                            month: 'short',
                            day: '2-digit',
                            year: 'numeric'
                        })
                    )}
                </td>

                <td>
                    <div class="quick-grid" style="justify-content: center;">
                        <details class="dropdown row-actions-menu">
                            <summary class="btn btn-secondary case-actions-trigger"
                                title="More actions"
                                aria-label="More actions">
                                <i class="bi bi-three-dots"></i>
                            </summary>
                            <div class="dropdown-menu case-actions-menu">
                                <a
                                    href="{{ route('cases.show') }}?id=${+item.complaint_id}"
                                >
                                    <i class="bi bi-eye"></i>
                                    View Case
                                </a>
                                <a
                                    href="{{ route('messages.index') }}?conversation_id=${+item.complaint_id}"
                                >
                                    <i class="bi bi-chat-dots"></i>
                                    Message
                                </a>
                                @if (!$isReformationCoordinator)
                                <a
                                    href="{{ route('hearings.create') }}?complaint_id=${+item.complaint_id}"
                                >
                                    <i class="bi bi-calendar-plus"></i>
                                    Schedule Hearing
                                </a>
                                @endif
                                @if ($isReformationCoordinator)
                                <a href="{{ route('cases.show') }}?id=${+item.complaint_id}#reformation-work">
                                    <i class="bi bi-arrow-repeat"></i>
                                    Reformation Work
                                </a>
                                @endif
                            </div>
                        </details>
                    </div>
                </td>
            </tr>
        `).join('') :
            `
            <tr>
                <td colspan="7">
                    No assigned cases currently require your action.
                </td>
            </tr>
        `;
    }

    async function applyDashboardFilters(reset = false) {
        if (!dashboardFilters) return;
        if (window.SICMSValidation && !SICMSValidation.run(dashboardFilters)) {
            dashboardFilterStatus.textContent = '';
            return;
        }
        if (reset) dashboardFilters.reset();
        dashboardRequest?.abort();
        dashboardRequest = new AbortController();
        const params = new URLSearchParams(new FormData(dashboardFilters));
        params.set('ajax', 'dashboard');
        dashboardFilters.classList.add('sicms-ajax-loading');
        dashboardFilters.setAttribute('aria-busy', 'true');
        dashboardFilterStatus.textContent = 'Updating dashboard...';

        try {
            const response = await fetch(`${dashboardFilters.action}?${params}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                signal: dashboardRequest.signal,
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) throw new Error(payload.message ||
                'Unable to update the dashboard.');
            Object.entries(payload.stats).forEach(([key, value]) => {
                const target = document.querySelector(`[data-stat-value="${key}"]`);
                if (target) target.textContent = value;
                const task = document.querySelector(`[data-task-count="${key}"]`);
                if (task) task.textContent = value;
            });
            renderCoordinatorCases(payload.assignedCases || []);
            dashboardChartData = payload.charts;
            makeChart('casesByMonth', 'bar', {
                showValues: true
            });
            makeChart('casesByStatus', 'doughnut');
            makeChart('casesByClassification', 'bar', {
                indexAxis: 'y',
                showValues: true
            });
            makeChart('casesByCollege', 'bar', {
                indexAxis: 'y',
                showValues: true
            });
            makeChart('hearingsByMonth', 'line');
            makeChart('casesBySex', 'doughnut', { centerLabel: 'COMPLAINANTS' });
            makeChart('respondentsBySex', 'doughnut', { centerLabel: 'RESPONDENTS' });
            history.replaceState({}, '', dashboardFilters.action);
            dashboardFilterStatus.textContent = 'Dashboard updated.';
            const dashboardErrorBox = document.getElementById('dashboardFilterError');
            if (dashboardErrorBox) {
                dashboardErrorBox.textContent = payload.filterError || '';
                dashboardErrorBox.hidden = !payload.filterError;
            }
        } catch (error) {
            if (error.name !== 'AbortError') dashboardFilterStatus.textContent = error.message;
        } finally {
            dashboardFilters.classList.remove('sicms-ajax-loading');
            dashboardFilters.removeAttribute('aria-busy');
            updateDashboardFilterButton();
        }
    }

    dashboardFilters?.addEventListener('submit', event => {
        event.preventDefault();
        applyDashboardFilters();
    });
    resetDashboardFilters?.addEventListener('click', event => {
        event.preventDefault();
        [...dashboardFilters.elements].forEach(control => { if (control.name) control.value = ''; });
        applyDashboardFilters();
    });
    dashboardFilters?.querySelectorAll('select, input[type="date"]').forEach(control => {
        control.addEventListener('change', () => applyDashboardFilters());
    });
    dashboardFilters?.querySelectorAll('input[type="search"], input[type="text"], input[type="number"]').forEach(control => {
        control.addEventListener('input', () => {
            clearTimeout(dashboardFilterTimer);
            dashboardFilterTimer = setTimeout(() => applyDashboardFilters(), 300);
        });
    });
    if (dashboardFilters) {
        [...dashboardFilters.elements].forEach(control => { if (control.name) control.value = ''; });
        history.replaceState({}, '', dashboardFilters.action);
        updateDashboardFilterButton();
        applyDashboardFilters();
    }

    </script>
    <script>window.SICMS_NOTIFY = { csrf: @json(csrf_token()), api: @json(route('api.notifications')) };</script>
    <script src="{{ asset('js/system.js') }}?v=20261013a" defer></script>
</body>

</html>
