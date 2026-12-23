<!-- Prevent Flexbox/Grid min-width:auto overflow on Filament SubNavigationPosition::Start pages -->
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
</style>
