<!-- Prevent Flexbox/Grid min-width:auto overflow on Filament SubNavigationPosition::Start pages & provide native Filament 5 dark/light-safe complex table tokens -->
<style>
    .fi-page-has-sub-navigation .fi-page-main {
        min-width: 0;
        max-width: 100%;
    }

    .fi-page-has-sub-navigation .fi-page-sub-navigation-sidebar-ctn {
        flex-shrink: 0;
    }

    .fi-page-has-sub-navigation .fi-page-content {
        min-width: 0 !important;
        max-width: 100%;
        grid-template-columns: minmax(0, 1fr);
    }

    .fi-page-has-sub-navigation .fi-page-content > * {
        min-width: 0;
        max-width: 100%;
    }

    .fi-page-has-sub-navigation .fi-ta-ctn,
    .fi-page-has-sub-navigation .fi-section,
    .fi-page-has-sub-navigation .fi-sc {
        min-width: 0;
        max-width: 100%;
    }

    .fi-page-has-sub-navigation .fi-ta-content-ctn {
        overflow-x: auto;
        max-width: 100%;
    }

    /* Native Filament 5 neutral surface tokens for complex custom matrices & timelines */
    .siakad-ta-table th.fi-ta-header-cell {
        border-color: rgba(148, 163, 184, 0.22);
    }

    .dark .siakad-ta-table th.fi-ta-header-cell {
        border-color: rgba(255, 255, 255, 0.08);
    }

    .siakad-ta-table tbody tr.fi-ta-row:hover {
        background-color: rgba(15, 23, 42, 0.025);
    }

    .dark .siakad-ta-table tbody tr.fi-ta-row:hover {
        background-color: rgba(255, 255, 255, 0.04);
    }

    .siakad-ta-table td {
        padding: 0.65rem 0.75rem;
        font-size: 0.875rem;
        border-color: rgba(148, 163, 184, 0.2);
    }

    .dark .siakad-ta-table td {
        border-color: rgba(255, 255, 255, 0.08);
    }

    .siakad-ta-group-row {
        background-color: #f3f4f6;
        font-weight: 700;
    }

    .dark .siakad-ta-group-row {
        background-color: rgba(255, 255, 255, 0.06);
    }

    .siakad-ta-footer-row {
        background-color: #f9fafb;
        font-weight: 700;
    }

    .dark .siakad-ta-footer-row {
        background-color: rgba(255, 255, 255, 0.05);
    }

    .siakad-ta-sticky-head {
        background-color: #f9fafb;
        color: #030712;
    }

    .dark .siakad-ta-sticky-head {
        background-color: #1f2937;
        color: #ffffff;
    }

    .siakad-ta-sticky-cell {
        background-color: #ffffff;
    }

    .dark .siakad-ta-sticky-cell {
        background-color: #18181b;
    }
</style>
