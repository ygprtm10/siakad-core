<!-- Scoped Light + Dark native Filament 5 styles for SIM Akademik Beranda (/academic); logic-free Blade, zero legacy blue headers -->
<style>
    /* 1. Full-width top filter bar (single horizontal row on desktop >= 768px, stacked on mobile) */
    .beranda-filter-bar,
    .beranda-filter-bar .fi-section,
    .beranda-filter-bar .fi-section-content-ctn,
    .beranda-filter-bar .fi-section-content,
    .beranda-filter-grid {
        width: 100% !important;
        max-width: none !important;
        display: block;
    }

    .beranda-filter-grid > .fi-grid {
        width: 100% !important;
        max-width: none !important;
        display: grid !important;
        grid-template-columns: minmax(0, 1fr) !important;
        align-items: stretch !important;
        gap: 0.75rem 1rem !important;
    }

    @media (min-width: 768px) {
        .beranda-filter-grid > .fi-grid {
            grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr) auto !important;
            align-items: end !important;
        }
    }

    .beranda-filter-grid > .fi-grid > .fi-grid-col {
        grid-column: auto !important;
        width: 100% !important;
        min-width: 0 !important;
    }

    .beranda-filter-grid > .fi-grid > .fi-grid-col:last-child {
        width: auto !important;
        min-width: fit-content;
        flex-shrink: 0;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
    }

    @media (max-width: 767px) {
        .beranda-filter-grid > .fi-grid > .fi-grid-col:last-child {
            width: 100% !important;
            justify-content: stretch;
        }
    }

    .beranda-filter-grid .fi-fo-field {
        width: 100% !important;
        min-width: 0 !important;
        display: flex;
        flex-direction: column;
        gap: 0.375rem;
    }

    .beranda-filter-grid .fi-fo-field-label-ctn,
    .beranda-filter-grid .fi-fo-field-label {
        font-size: 0.875rem;
        font-weight: 600;
        line-height: 1.25rem;
        white-space: nowrap;
    }

    .beranda-filter-grid .fi-input-wrp,
    .beranda-filter-grid .fi-select-input-btn {
        width: 100% !important;
        min-width: 0 !important;
        min-height: 2.5rem;
        height: 2.5rem;
        line-height: 1.25rem;
        white-space: nowrap;
    }

    .beranda-filter-grid .fi-select-input-value-label {
        white-space: nowrap !important;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .beranda-filter-actions {
        width: auto !important;
        min-width: fit-content;
        flex-shrink: 0;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
    }

    .beranda-filter-actions .fi-ac {
        width: auto !important;
        min-width: fit-content;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
    }

    .beranda-filter-actions .fi-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 0.5rem !important;
        width: auto !important;
        min-width: max-content !important;
        height: 2.5rem !important;
        padding: 0 1.125rem !important;
        white-space: nowrap !important;
        overflow: visible !important;
        border-radius: 0.5rem;
        font-size: 0.875rem;
        font-weight: 600;
        line-height: 1;
        background-color: #d97706 !important;
        border-color: #d97706 !important;
        color: #ffffff !important;
    }

    .beranda-filter-actions .fi-btn:hover {
        background-color: #b45309 !important;
        border-color: #b45309 !important;
        color: #ffffff !important;
    }

    .beranda-filter-actions .fi-btn svg {
        width: 1rem !important;
        height: 1rem !important;
        flex-shrink: 0 !important;
        color: currentColor !important;
        stroke: currentColor !important;
        margin: 0 !important;
    }

    @media (max-width: 767px) {
        .beranda-filter-actions,
        .beranda-filter-actions .fi-ac,
        .beranda-filter-actions .fi-btn {
            width: 100% !important;
        }
    }

    /* 2. Balanced top 2-column grid (2x2 KPI cards + Tanggungan Status Akademik) */
    .fi-dashboard-page .fi-sc-grid {
        align-items: stretch;
    }

    .beranda-kpi-widget,
    .beranda-action-widget {
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .beranda-kpi-widget > .fi-sc,
    .beranda-kpi-widget .fi-wi-stats-overview,
    .beranda-action-widget > .fi-section {
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .beranda-action-widget > .fi-section > .fi-section-content-ctn {
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    /* Tanggungan Status Akademik horizontal clickable rows */
    .beranda-action-list {
        display: flex;
        flex-direction: column;
        gap: 0.625rem;
    }

    .beranda-action-extra {
        display: flex;
        flex-direction: column;
        gap: 0.625rem;
    }

    .beranda-action-row {
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.75rem 0.875rem;
        border-radius: 0.5rem;
        border: 1px solid rgba(148, 163, 184, 0.28);
        background-color: rgba(248, 250, 252, 0.85);
        text-decoration: none;
        transition: border-color 150ms ease, background-color 150ms ease;
    }

    .beranda-action-row:hover {
        border-color: rgba(37, 99, 235, 0.45);
        background-color: rgba(239, 246, 255, 0.7);
    }

    .dark .beranda-action-row {
        border-color: rgba(255, 255, 255, 0.1);
        background-color: rgba(255, 255, 255, 0.03);
    }

    .dark .beranda-action-row:hover {
        border-color: rgba(96, 165, 250, 0.45);
        background-color: rgba(59, 130, 246, 0.09);
    }

    .beranda-action-icon {
        width: 36px;
        height: 36px;
        flex-shrink: 0;
        border-radius: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .beranda-action-icon svg {
        width: 18px;
        height: 18px;
    }

    .beranda-action-icon--danger {
        background-color: rgba(239, 68, 68, 0.12);
        color: #dc2626;
    }

    .dark .beranda-action-icon--danger {
        background-color: rgba(239, 68, 68, 0.18);
        color: #f87171;
    }

    .beranda-action-icon--warning {
        background-color: rgba(245, 158, 11, 0.14);
        color: #d97706;
    }

    .dark .beranda-action-icon--warning {
        background-color: rgba(245, 158, 11, 0.18);
        color: #fbbf24;
    }

    .beranda-action-body {
        flex: 1;
        min-width: 0;
    }

    .beranda-action-title {
        display: block;
        font-size: 0.875rem;
        line-height: 1.25rem;
        font-weight: 600;
        color: #09090b;
    }

    .dark .beranda-action-title {
        color: #fafafa;
    }

    .beranda-action-desc {
        margin: 2px 0 0 0;
        font-size: 0.75rem;
        line-height: 1.125rem;
        color: #52525b;
    }

    .dark .beranda-action-desc {
        color: #a1a1aa;
    }

    .beranda-action-trailing {
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .beranda-action-chevron {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
        color: #9ca3af;
        transition: transform 150ms ease, color 150ms ease;
    }

    .beranda-action-row:hover .beranda-action-chevron {
        transform: translateX(2px);
        color: #2563eb;
    }

    .dark .beranda-action-row:hover .beranda-action-chevron {
        color: #60a5fa;
    }

    .beranda-action-footer {
        padding-top: 0.25rem;
        text-align: center;
    }

    .beranda-action-toggle {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        background: transparent;
        border: 0;
        padding: 0.25rem 0.5rem;
        cursor: pointer;
        font-size: 0.8125rem;
        font-weight: 500;
        color: #2563eb;
    }

    .beranda-action-toggle:hover {
        color: #1d4ed8;
    }

    .dark .beranda-action-toggle {
        color: #60a5fa;
    }

    .dark .beranda-action-toggle:hover {
        color: #93c5fd;
    }

    .beranda-action-toggle-icon {
        width: 15px;
        height: 15px;
        transition: transform 150ms ease;
    }

    .beranda-rotate-180 {
        transform: rotate(180deg);
    }

    /* 3. Single-frame Statistik Mahasiswa section (flattens triple-nested box borders) */
    .beranda-stats-stack {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    .beranda-stats-body {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
        min-width: 0;
    }

    .beranda-stats-body .fi-wi-chart > .fi-section {
        box-shadow: none;
        border: 1px solid rgba(148, 163, 184, 0.22);
        background-color: transparent;
    }

    .dark .beranda-stats-body .fi-wi-chart > .fi-section {
        border-color: rgba(255, 255, 255, 0.08);
        background-color: rgba(255, 255, 255, 0.015);
    }

    .beranda-stats-body .fi-wi-table .fi-ta-ctn {
        box-shadow: none;
        border: 1px solid rgba(148, 163, 184, 0.22);
    }

    .dark .beranda-stats-body .fi-wi-table .fi-ta-ctn {
        border-color: rgba(255, 255, 255, 0.08);
    }

    /* Sleek proportional Chart.js wrapper height */
    .beranda-chart-box .fi-wi-chart-canvas-ctn {
        width: 100%;
        height: var(--beranda-chart-height, 220px);
        position: relative;
    }

    .beranda-chart-box .fi-wi-chart-canvas-ctn canvas {
        width: 100% !important;
        height: 100% !important;
        max-height: none !important;
    }

    /* 4. Compact wrapped table headers + razor-sharp aligned TOTAL/Total footer cells */
    .beranda-stats-body .fi-ta-content-ctn {
        overflow-x: auto;
    }

    .beranda-stats-body .fi-ta-table th.fi-ta-header-cell {
        white-space: normal;
        line-height: 1.25;
        padding: 0.625rem 0.625rem;
        font-size: 0.8125rem;
        vertical-align: middle;
    }

    .beranda-stats-body .fi-ta-table th.fi-ta-header-cell .fi-ta-header-cell-label {
        white-space: normal;
    }

    .beranda-stats-body .fi-ta-table tbody td.fi-ta-cell {
        padding: 0;
        font-variant-numeric: tabular-nums;
    }

    .beranda-stats-body .fi-ta-table tbody td.fi-ta-cell .fi-ta-text {
        padding: 0.55rem 0.625rem;
        font-variant-numeric: tabular-nums;
    }

    .beranda-stats-body .fi-ta-table tbody td.fi-ta-cell.beranda-indent-1 .fi-ta-text {
        padding-left: 1.5rem;
    }

    .beranda-stats-body .fi-ta-table tbody td.fi-ta-cell.beranda-indent-2 .fi-ta-text {
        padding-left: 2.625rem;
    }

    .beranda-stats-body .fi-ta-table tfoot td.beranda-ta-footer-cell {
        padding: 0.65rem 0.625rem;
        font-size: 0.875rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        border-top: 2px solid rgba(148, 163, 184, 0.35);
        background-color: #f4f4f5;
        color: #09090b;
        vertical-align: middle;
    }

    .dark .beranda-stats-body .fi-ta-table tfoot td.beranda-ta-footer-cell {
        border-top-color: rgba(255, 255, 255, 0.16);
        background-color: rgba(255, 255, 255, 0.06);
        color: #fafafa;
    }

    .beranda-align-start {
        text-align: left;
    }

    .beranda-align-end {
        text-align: right;
    }

    .beranda-align-center {
        text-align: center;
    }
</style>
