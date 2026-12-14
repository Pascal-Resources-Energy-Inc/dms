<style>
    .transaction-page { display: grid; gap: 20px; min-width: 0; color: #29445d; }
    .transaction-heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
    .transaction-heading h3 { margin: 0; color: #153650; font-size: clamp(23px, 2vw, 28px); font-weight: 750; letter-spacing: -.025em; }
    .transaction-heading p { margin: 6px 0 0; color: #6a7e91; font-size: 13px; line-height: 1.6; }
    .transaction-project-tabs { display: flex; flex-wrap: wrap; gap: 8px; }
    .transaction-project-tab { display: inline-flex; align-items: center; justify-content: center; gap: 9px; min-height: 42px; padding: 9px 14px; border: 1px solid #d4e2ed; border-radius: 8px; background: #fff; color: #44637b; font-size: 13px; font-weight: 600; text-decoration: none; }
    .transaction-project-tab:hover { color: #116da6; border-color: #8dbddd; background: #f6fbff; }
    .transaction-project-tab.is-active { color: #fff; border-color: #116da6; background: #116da6; }
    .transaction-project-count { padding: 2px 6px; border-radius: 12px; background: #eaf4fb; color: #27678f; font-size: 11px; font-variant-numeric: tabular-nums; }
    .transaction-project-tab.is-active .transaction-project-count { background: rgba(255,255,255,.2); color: #fff; }
    .transaction-project-tab:focus-visible { outline: 3px solid #a4d4f4; outline-offset: 2px; }
    .transaction-page .dataTables_processing { z-index: 2; padding: 16px; border: 1px solid #d4e2ed; border-radius: 8px; background: #fff; }
    .transaction-summary-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
    .transaction-stat { display: flex; align-items: center; gap: 14px; min-width: 0; padding: 20px; background: #fff; border: 1px solid #e1e9f0; border-radius: 12px; box-shadow: 0 4px 18px rgba(15, 42, 65, .035); }
    .transaction-stat-icon { display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; flex: 0 0 44px; color: #126eaa; background: #eaf5fd; border-radius: 10px; font-size: 22px; }
    .transaction-stat.is-sales .transaction-stat-icon { color: #088273; background: #e9f8f3; }
    .transaction-stat.is-qty .transaction-stat-icon { color: #b27b24; background: #fff7e7; }
    .transaction-stat.is-points .transaction-stat-icon { color: #7a59bc; background: #f3eefe; }
    .transaction-stat > div { min-width: 0; }
    .transaction-stat-label { display: block; margin-bottom: 6px; color: #728396; font-size: 11px; font-weight: 650; }
    .transaction-stat-value { display: block; color: #153650; font-size: clamp(20px, 1.8vw, 25px); font-weight: 750; line-height: 1.3; overflow-wrap: anywhere; font-variant-numeric: tabular-nums; }
    .transaction-panel { min-width: 0; overflow: hidden; background: #fff; border: 1px solid #e1e9f0; border-radius: 12px; box-shadow: 0 4px 18px rgba(15, 42, 65, .04); }
    .transaction-toolbar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; padding: 20px; border-bottom: 1px solid #e8eef4; }
    .transaction-toolbar h5 { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; margin: 0; color: #193650; font-size: 16px; font-weight: 700; }
    .transaction-toolbar p { margin: 5px 0 0; color: #728396; font-size: 12px; }
    .transaction-record-count { padding: 4px 7px; color: #246c9a; background: #edf6fc; border-radius: 5px; font-size: 11px; font-weight: 600; }
    .transaction-toolbar-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
    .transaction-page .btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 40px; padding: 9px 13px; border-radius: 7px; font-size: 12px; font-weight: 650; }
    .transaction-selection { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; padding: 12px 20px; color: #265d85; background: #edf6fc; border-bottom: 1px solid #dceaf5; font-size: 12px; }
    .transaction-selection[hidden] { display: none; }
    .transaction-selection-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .transaction-selection .btn { min-height: 34px; padding: 6px 10px; }
    .transaction-table-tools, .transaction-table-footer { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; padding: 16px 20px; }
    .transaction-table-footer { border-top: 1px solid #e8eef4; }
    .transaction-page-select { display: none; }
    .transaction-table-scroll { width: 100%; overflow-x: auto; overscroll-behavior-x: contain; }
    .transaction-table { width: 100% !important; min-width: 1120px; margin: 0 !important; }
    .transaction-table thead th { padding: 13px 16px; color: #61758a; background: #f6f9fc; border-bottom: 1px solid #e1e9f0 !important; font-size: 10px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; text-align: left; vertical-align: middle; white-space: nowrap; }
    .transaction-table tbody td { padding: 16px; color: #3e566c; border-bottom: 1px solid #edf2f6; font-size: 12px; line-height: 1.6; vertical-align: middle; }
    .transaction-table tbody tr:hover { background: #fbfdff; }
    .transaction-table .transaction-reference { color: #176da5; font-weight: 700; white-space: nowrap; }
    .transaction-table .transaction-date { color: #6a7e91; white-space: nowrap; }
    .transaction-table .transaction-person { min-width: 140px; color: #29465e; }
    .transaction-table .transaction-product { min-width: 160px; color: #254963; font-weight: 600; }
    .transaction-table .transaction-numeric { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .transaction-table .transaction-amount { color: #117767; font-weight: 700; }
    .transaction-point { display: inline-flex; justify-content: center; min-width: 36px; padding: 3px 7px; color: #726090; background: #f5f1fa; border-radius: 5px; font-size: 11px; }
    .transaction-missing { color: #97a5b2; }
    .transaction-table .transaction-select, .transaction-table .transaction-actions { width: 50px; text-align: center; }
    .transaction-table input[type="checkbox"] { width: 16px; height: 16px; margin: 0; accent-color: #126eaa; vertical-align: middle; cursor: pointer; }
    .transaction-select-label { display: none; }
    .transaction-table .delete-single { width: 34px; min-height: 34px; padding: 0; color: #b35656; background: #fff; border: 1px solid #f0dede; border-radius: 7px; }
    .transaction-table .delete-single:hover { color: #ad2d2d; background: #fff0f0; }
    .transaction-page .dataTables_wrapper .dataTables_length, .transaction-page .dataTables_wrapper .dataTables_filter,
    .transaction-page .dataTables_wrapper .dataTables_info, .transaction-page .dataTables_wrapper .dataTables_paginate { float: none; width: auto; margin: 0; padding: 0; color: #728396; font-size: 12px; text-align: left; }
    .transaction-page .dataTables_length label, .transaction-page .dataTables_filter label { display: inline-flex; align-items: center; gap: 8px; margin: 0; font-weight: 500; }
    .transaction-page .dataTables_filter input, .transaction-page .dataTables_length select { min-height: 40px; margin: 0; padding: 8px 10px; color: #29465e; background-color: #fff; border: 1px solid #cedde9; border-radius: 7px; font-size: 12px; }
    .transaction-page .dataTables_wrapper .dataTables_filter input { width: 260px; max-width: 100%; }
    .transaction-page .dataTables_length select { width: 76px; padding-right: 24px; }
    .transaction-page input:focus-visible, .transaction-page select:focus-visible, .transaction-page button:focus-visible, .transaction-page .page-link:focus-visible { outline: 3px solid #d6eafb; outline-offset: 2px; }
    .transaction-page .dataTables_paginate .pagination { display: flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 4px; margin: 0; padding: 0; list-style: none; }
    .transaction-page .dataTables_paginate .paginate_button { display: inline-flex; margin: 0; padding: 0; border: 0 !important; background: transparent !important; }
    .transaction-page .dataTables_paginate .page-link, .transaction-page .dataTables_paginate a.paginate_button { display: inline-flex; align-items: center; justify-content: center; min-width: 36px; min-height: 36px; padding: 7px 10px; color: #526b82; background: #f4f8fc; border: 0; border-radius: 7px; font-size: 12px; text-decoration: none; }
    .transaction-page .dataTables_paginate .active .page-link, .transaction-page .dataTables_paginate a.current { color: #fff !important; background: #116da6 !important; }
    .transaction-page .dataTables_paginate .disabled .page-link, .transaction-page .dataTables_paginate a.disabled { opacity: .5; }
    .transaction-page .dataTables_paginate > span { display: inline-flex; flex-wrap: wrap; gap: 4px; }
    .transaction-page .dataTables_empty { padding: 45px 20px; color: #728396; text-align: center; }
    .transaction-modals .modal-dialog { width: calc(100% - 32px); max-width: 800px; margin: 16px auto; }
    .transaction-modals .modal-content { max-height: calc(100vh - 32px); max-height: calc(100dvh - 32px); overflow: hidden; border: 0; border-radius: 12px; }
    .transaction-modals .modal-header, .transaction-modals .modal-footer { flex: 0 0 auto; }
    .transaction-modals .modal-body { min-height: 0; overflow-y: auto; }
    .transaction-modals .modal-content > form { display: flex; flex-direction: column; min-height: 0; }
    @media (max-width: 1199.98px) { .transaction-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 767.98px) {
        .transaction-page { gap: 16px; }
        .transaction-summary-grid { gap: 12px; }
        .transaction-stat { gap: 10px; padding: 16px; }
        .transaction-stat-icon { width: 36px; height: 36px; flex-basis: 36px; font-size: 19px; }
        .transaction-toolbar { align-items: stretch; flex-direction: column; padding: 18px; }
        .transaction-page-select:not(:empty) { display: block; }
        .transaction-page-select label { display: inline-flex; align-items: center; gap: 7px; margin: 0; color: #728396; font-size: 12px; }
        .transaction-page-select input { width: 16px; height: 16px; accent-color: #126eaa; }
        .transaction-page .transaction-table, .transaction-page .transaction-table tbody { display: block; width: 100%; min-width: 0; }
        .transaction-page .transaction-table thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
        .transaction-page .transaction-table tbody tr { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 16px; margin: 0 14px 14px; padding: 16px; border: 1px solid #e1e9f0; border-radius: 9px; }
        .transaction-page .transaction-table tbody td { display: block; width: auto; min-width: 0; padding: 0; border: 0; white-space: normal; text-align: left; overflow-wrap: anywhere; }
        .transaction-page .transaction-table tbody td::before { display: block; margin-bottom: 4px; color: #7a8d9f; font-size: 10px; font-weight: 600; content: attr(data-label); }
        .transaction-page .transaction-table td.transaction-select, .transaction-page .transaction-table td.transaction-person, .transaction-page .transaction-table td.transaction-product, .transaction-page .transaction-table td.transaction-actions { grid-column: 1 / -1; }
        .transaction-page .transaction-table td.transaction-select { display: flex; align-items: center; gap: 8px; order: -1; }
        .transaction-page .transaction-table td.transaction-select::before, .transaction-page .transaction-table td.transaction-actions::before { display: none; }
        .transaction-select-label { display: inline; margin: 0; color: #728396; font-size: 11px; }
        .transaction-page .transaction-table td.transaction-product { order: 2; }
        .transaction-page .transaction-table td.transaction-person { order: 3; }
        .transaction-page .transaction-table td.transaction-numeric { order: 4; }
        .transaction-page .transaction-table td.transaction-actions { display: flex; justify-content: flex-end; order: 5; padding-top: 10px; border-top: 1px solid #edf2f6; }
        .transaction-page .transaction-table td.transaction-date { text-align: right; }
        .transaction-page .transaction-table .dataTables_empty { grid-column: 1 / -1; padding: 24px 0; }
    }
    @media (max-width: 575.98px) {
        .transaction-project-tabs { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; }
        .transaction-project-tab { min-width: 0; flex-wrap: wrap; gap: 5px; padding: 9px 5px; font-size: 11px; text-align: center; }
        .transaction-toolbar, .transaction-table-tools, .transaction-table-footer { padding: 16px; }
        .transaction-summary-grid { grid-template-columns: minmax(0, 1fr); gap: 10px; }
        .transaction-stat { padding: 15px 16px; }
        .transaction-stat-value { font-size: 22px; }
        .transaction-toolbar-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .transaction-toolbar-actions .btn, #exportExcelContainer { width: 100%; }
        .transaction-table-tools, .transaction-table-footer { align-items: stretch; flex-direction: column; gap: 12px; }
        .transaction-page .dataTables_filter label { display: grid; gap: 6px; }
        .transaction-page .dataTables_wrapper .dataTables_filter input { width: 100%; }
        .transaction-page .dataTables_info { text-align: center; }
        .transaction-page .dataTables_paginate .pagination { justify-content: center; gap: 3px; }
        .transaction-page .dataTables_paginate .page-link, .transaction-page .dataTables_paginate a.paginate_button { min-width: 32px; padding: 7px 8px; }
        .transaction-selection { align-items: stretch; flex-direction: column; padding: 12px 16px; }
        .transaction-selection-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .transaction-modals .modal-dialog { width: calc(100% - 16px); margin: 8px auto; }
        .transaction-modals .modal-content { max-height: calc(100vh - 16px); max-height: calc(100dvh - 16px); }
    }
</style>
