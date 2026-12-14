@extends('layouts.header')
<link rel="icon" type="image/png" href="{{ asset('images/logo_nya.png') }}">

@section('css')
<link rel="stylesheet" href="https://cdn.datatables.net/1.10.25/css/dataTables.bootstrap4.min.css">

<style>
    .customer-page {
        padding-bottom: 32px;
    }

    .customer-head {
        border: 1px solid #e2edf4;
        border-radius: 8px;
        padding: 22px;
        margin-bottom: 18px;
        background:
            linear-gradient(135deg, rgba(47, 155, 215, .08), rgba(22, 120, 180, .04)),
            #fff;
        box-shadow: 0 18px 45px rgba(19, 47, 69, .06);
    }

    .customer-eyebrow {
        color: #2f9bd7;
        font-size: 12px;
        font-weight: 900;
        letter-spacing: .08em;
        text-transform: uppercase;
    }

    .customer-stat-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .customer-stat {
        border: 1px solid #e2edf4;
        border-radius: 8px;
        padding: 16px;
        background: #fff;
        box-shadow: 0 16px 38px rgba(19, 47, 69, .06);
    }

    .customer-stat-icon {
        width: 42px;
        height: 42px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
        color: #1678b4;
        background: #e8f6fc;
        font-size: 22px;
    }

    .customer-stat.is-active .customer-stat-icon {
        color: #166534;
        background: #dcfce7;
    }

    .customer-stat.is-inactive .customer-stat-icon {
        color: #991b1b;
        background: #fee2e2;
    }

    .customer-stat strong {
        display: block;
        color: #0f172a;
        font-size: 24px;
        font-weight: 900;
        line-height: 1;
    }

    .customer-stat span {
        display: block;
        margin-top: 7px;
        color: #64748b;
        font-size: 12px;
        font-weight: 900;
        letter-spacing: .04em;
        text-transform: uppercase;
    }

    .customer-table-card {
        border: 1px solid #e2edf4;
        border-radius: 8px;
        background: #fff;
        box-shadow: 0 18px 45px rgba(19, 47, 69, .07);
        overflow: hidden;
    }

    .customer-table-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 18px 20px;
        border-bottom: 1px solid #e8eef4;
    }

    .customer-table-title {
        margin: 0;
        color: #0f172a;
        font-size: 17px;
        font-weight: 900;
    }

    .customer-table-count {
        margin: 4px 0 0;
        color: #64748b;
        font-size: 12px;
    }

    .customer-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .customer-tab {
        min-height: 38px;
        border: 1px solid #dbe7ef;
        border-radius: 8px;
        padding: 8px 12px;
        color: #475569;
        background: #fff;
        font-size: 13px;
        font-weight: 900;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .customer-tab.active {
        border-color: #2f9bd7;
        color: #1678b4;
        background: #e8f6fc;
    }

    .customer-tab-count {
        min-width: 24px;
        border-radius: 999px;
        padding: 2px 7px;
        color: #64748b;
        background: #eef2f7;
        font-size: 11px;
        text-align: center;
    }

    .customer-tab.active .customer-tab-count {
        color: #fff;
        background: #2f9bd7;
    }

    .customer-table {
        margin-bottom: 0;
        color: #1f2937;
        font-size: 12px;
    }

    .customer-table thead th {
        border-top: 0;
        border-bottom: 1px solid #dbe7ef;
        color: #475569;
        background: #f8fafc;
        font-size: 11px;
        font-weight: 900;
        letter-spacing: .04em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .customer-table tbody td {
        vertical-align: middle;
        border-color: #edf2f7;
    }

    .customer-table tbody tr:hover {
        background: #f8fbff;
    }

    .customer-ref,
    .customer-points {
        display: inline-flex;
        align-items: center;
        min-height: 28px;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 900;
        white-space: nowrap;
    }

    .customer-ref {
        color: #1d4ed8;
        background: #dbeafe;
    }

    .customer-points {
        color: #0f766e;
        background: #ccfbf1;
    }

    .customer-link {
        color: #0f172a;
        font-weight: 900;
        text-decoration: none;
    }

    .customer-link:hover {
        color: #1678b4;
        text-decoration: none;
    }

    .customer-muted {
        max-width: 280px;
        color: #64748b;
        line-height: 1.45;
    }

    .customer-status {
        display: inline-flex;
        align-items: center;
        min-height: 28px;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 900;
    }

    .customer-status.is-active {
        color: #166534;
        background: #dcfce7;
    }

    .customer-status.is-inactive {
        color: #991b1b;
        background: #fee2e2;
    }

    .customer-action-btn {
        min-width: 34px;
        min-height: 34px;
        border: 1px solid #dbe2ea;
        border-radius: 8px;
        padding: 7px 10px;
        background: #fff;
        color: #2563eb;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 900;
        transition: background-color .18s ease, border-color .18s ease, color .18s ease;
    }

    .customer-action-btn:hover {
        border-color: #2563eb;
        background: #eff6ff;
        color: #1d4ed8;
    }

    .customer-empty {
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        margin: 18px;
        padding: 34px 18px;
        color: #64748b;
        text-align: center;
        background: #f8fafc;
    }

    .dataTables_wrapper {
        padding: 0 18px 18px;
    }

    .dataTables_wrapper .row:first-child {
        align-items: center;
        padding-top: 14px;
    }

    .dataTables_filter,
    .dataTables_length {
        margin: 0 0 12px;
    }

    .dataTables_filter label,
    .dataTables_length label,
    .dataTables_info {
        color: #64748b;
        font-size: 12px;
        font-weight: 800;
    }

    .dataTables_filter input,
    .dataTables_length select {
        border: 1px solid #dbe7ef;
        border-radius: 8px;
        color: #0f172a;
        font-size: 13px;
        outline: none;
        box-shadow: none;
    }

    .dataTables_filter input:focus,
    .dataTables_length select:focus {
        border-color: #2f9bd7;
        box-shadow: 0 0 0 3px rgba(47, 155, 215, .14);
    }

    .dataTables_paginate .pagination {
        gap: 5px;
        margin: 0;
    }

    .dataTables_paginate .page-link {
        border: 1px solid #dbe7ef;
        /* border-radius: 8px !important; */
        color: #1678b4;
        font-size: 12px;
        font-weight: 900;
    }

    .dataTables_paginate .page-item.active .page-link {
        border-color: #2f9bd7;
        background: #2f9bd7;
        color: #fff;
    }

    .customer-page .dataTables_wrapper { position: relative; }
    .customer-page .dataTables_processing { z-index: 2; padding: 16px; background: #fff; border: 1px solid #dbe7ef; border-radius: 8px; box-shadow: 0 4px 16px rgba(15,23,42,.08); }
    .customer-page .dataTables_paginate .pagination { flex-wrap: wrap; }
    .customer-page .dataTables_empty { white-space: normal; text-align: center; }
    @media (max-width: 575px) {
        .customer-page .dataTables_filter label { width: 100%; }
        .customer-page .dataTables_filter input { width: 100%; margin: 6px 0 0; }
        .customer-page .dataTables_paginate .pagination { justify-content: center; }
        .customer-page .dataTables_paginate .page-link { padding: 6px 8px; }
    }
    @media (max-width: 991px) {
        .customer-stat-grid {
            grid-template-columns: 1fr;
        }

        .customer-table-head {
            display: block;
        }

        .customer-table-head .btn {
            margin-top: 12px;
        }

    }
</style>
@include('area_distributor.partials.customer-styles')
@endsection

@section('content')
@php
    $isAdminCustomerPage = auth()->user()->role === 'Admin';
    $isDistributorCustomerPage = $isDistributorCustomerPage ?? false;
    $hasProjectTabs = $isAdminCustomerPage || $isDistributorCustomerPage;
    if ($hasProjectTabs) {
        $customerTabs = collect([
            ['key' => 'Regular', 'label' => 'Regular', 'icon' => 'ti ti-users', 'count' => $customerSourceCounts['Regular']],
            ['key' => 'admin_crms', 'label' => 'Project Rise', 'icon' => 'ti ti-database', 'count' => $customerSourceCounts['admin_crms']],
            ['key' => 'admin_crms2', 'label' => 'Project Genesis', 'icon' => 'ti ti-database-export', 'count' => $customerSourceCounts['admin_crms2']],
        ]);
    } else {
        $customerTabs = collect([
            ['key' => 'All', 'label' => 'All Customers', 'icon' => 'ti ti-users', 'count' => $totalCustomers],
            ['key' => 'Active', 'label' => 'Active', 'icon' => 'ti ti-user-check', 'count' => $activeCustomers],
            ['key' => 'Inactive', 'label' => 'Inactive', 'icon' => 'ti ti-user-x', 'count' => $inactiveCustomers],
        ]);
    }

    $initialCustomerTab = $customerTabs->firstWhere('count', '>', 0) ?: $customerTabs->first();
    $initialCustomerKey = $initialCustomerTab['key'] ?? 'All';
    $initialCustomerLabel = $initialCustomerTab['label'] ?? 'All Customers';
    $initialCustomerCount = $initialCustomerTab['count'] ?? 0;
@endphp

<section class="customer-page {{ $isDistributorCustomerPage ? 'distributor-customers' : '' }}">
    <div class="customer-head">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <div class="customer-eyebrow">Customer Network</div>
                <h4 class="mb-1 mt-2">Customers</h4>
                <div class="text-muted">{{ $isDistributorCustomerPage ? 'Manage customers in your awarded areas, their profiles, and purchase history.' : 'Monitor customer status, serials, territories, and reward points.' }}</div>
            </div>
            @if(!$isDistributorCustomerPage || count($customerAreaNames))
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#new_customer">
                <i class="ti ti-plus"></i> Add Customer
            </button>
            @endif
        </div>
    </div>

    @if($isDistributorCustomerPage && !count($customerAreaNames))
        <div class="alert alert-info">No active awarded areas are assigned to your account. Customers will appear here once an area is assigned.</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Unable to save the customer.</strong>
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="customer-stat-grid">
        <div class="customer-stat">
            <div class="customer-stat-icon"><i class="ti ti-users"></i></div>
            <strong>{{ number_format($totalCustomers) }}</strong>
            <span>Total Customers</span>
        </div>
        <div class="customer-stat is-active">
            <div class="customer-stat-icon"><i class="ti ti-user-check"></i></div>
            <strong>{{ number_format($activeCustomers) }}</strong>
            <span>Active Customers</span>
        </div>
        <div class="customer-stat is-inactive">
            <div class="customer-stat-icon"><i class="ti ti-user-x"></i></div>
            <strong>{{ number_format($inactiveCustomers) }}</strong>
            <span>Inactive Customers</span>
        </div>
    </div>

    <div class="customer-table-card">
        <div class="customer-table-head">
            <div>
                <h5 class="customer-table-title" id="customerTableTitle">{{ $initialCustomerLabel }}</h5>
                <p class="customer-table-count" id="customerTableCount">{{ number_format($initialCustomerCount) }} records listed</p>
            </div>
            <div class="customer-tabs mt-3 mt-lg-0" role="tablist" aria-label="Customer filters">
                @foreach($customerTabs as $tab)
                    <button type="button"
                        class="customer-tab {{ $tab['key'] === $initialCustomerKey ? 'active' : '' }}"
                        data-customer-tab="{{ $tab['key'] }}"
                        data-customer-label="{{ $tab['label'] }}"
                        data-count="{{ $tab['count'] }}"
                        role="tab"
                        aria-selected="{{ $tab['key'] === $initialCustomerKey ? 'true' : 'false' }}">
                        <i class="{{ $tab['icon'] }}"></i>
                        {{ $tab['label'] }}
                        <span class="customer-tab-count">{{ number_format($tab['count']) }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div id="customerTableError" class="customer-empty" role="alert" style="display:none">
            <strong>Unable to load customers</strong>
            <span class="d-block mt-1">Please try again.</span>
            <button type="button" id="customerTableRetry" class="btn btn-outline-primary btn-sm mt-2">Retry</button>
        </div>
        <div id="customerTableWrap">
                <table id="customerTable" class="table customer-table transaction-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Customer Reference</th>
                            <th>Customer Name</th>
                            <th>Contact Number</th>
                            <th>Email Address</th>
                            <th>Serial Number</th>
                            <th>Address</th>
                            <th>Total Points</th>
                            <th>{{ $isDistributorCustomerPage ? 'Area' : 'Center' }}</th>
                            <th>SPO</th>
                            <th>Status</th>
                            <th>View</th>
                        </tr>
                    </thead>
                    <tbody id="customerBody"></tbody>
                </table>
        </div>
    </div>
</section>
@include('new_customer')
@endsection

@section('javascript')
<script src="https://cdnjs.cloudflare.com/ajax/libs/chosen/1.8.7/chosen.jquery.min.js"></script>
<script src="https://cdn.datatables.net/1.10.25/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.10.25/js/dataTables.bootstrap4.min.js"></script>

<script>
$(document).ready(async function() {
    const $customerTable = $('#customerTable');
    const initialCustomerKey = "{{ $initialCustomerKey }}";

    function loadCustomerScript(src) {
        return new Promise(function(resolve, reject) {
            if (!src) {
                reject();
                return;
            }

            const existingScript = document.querySelector('script[src="' + src + '"]');

            if (existingScript) {
                resolve();
                return;
            }

            const script = document.createElement('script');
            script.src = src;
            script.async = true;
            script.onload = function() {
                script.dataset.loaded = 'true';
                resolve();
            };
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    async function ensureCustomerDataTables() {
        if ($.fn && $.fn.DataTable) {
            return true;
        }

        const dataTableSources = [
            "{{ asset('design/assets/libs/datatables.net/js/jquery.dataTables.min.js') }}",
            "{{ asset('assets/libs/datatables.net/js/jquery.dataTables.min.js') }}",
            "https://cdn.datatables.net/1.10.25/js/jquery.dataTables.min.js"
        ];

        for (let i = 0; i < dataTableSources.length; i++) {
            try {
                await loadCustomerScript(dataTableSources[i]);

                if ($.fn && $.fn.DataTable) {
                    break;
                }
            } catch (error) {
                // Try the next source.
            }
        }

        if (!($.fn && $.fn.DataTable)) {
            return false;
        }

        if (!$.fn.dataTable || !$.fn.dataTable.ext) {
            return false;
        }

        try {
            await loadCustomerScript("{{ asset('design/assets/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}");
        } catch (error) {
            try {
                await loadCustomerScript("https://cdn.datatables.net/1.10.25/js/dataTables.bootstrap4.min.js");
            } catch (fallbackError) {
                // Core DataTables can still paginate without the Bootstrap adapter.
            }
        }

        return true;
    }

    let activeCustomerTab = initialCustomerKey;
    let customerTable = null;
    function showCustomerTableError() {
        $('#customerTableError').show();
    }
    if ($customerTable.length && await ensureCustomerDataTables()) {
        const labels = ['Reference', 'Customer', 'Contact', 'Email', 'Serial number', 'Address', 'Points', @json($isDistributorCustomerPage ? 'Area' : 'Center'), 'SPO', 'Status', 'Actions'];
        const showCustomerFullName = @json($showCustomerFullName);
        const fields = ['reference', 'customer', 'contact', 'email', 'serial', 'address', 'points', 'territory', 'spo', 'status', 'action'];
        // Keep the Users table's compact page controls, including on narrow screens.
        $.fn.dataTable.ext.pager.customers_compact = function(page, pages) {
            const numbers = [];
            let start = Math.max(0, page - 2);
            const end = Math.min(pages, start + 5);
            start = Math.max(0, end - 5);
            if (start > 0) numbers.push(0);
            if (start > 1) numbers.push('ellipsis');
            for (let i = start; i < end; i++) numbers.push(i);
            if (end < pages - 1) numbers.push('ellipsis');
            if (end < pages) numbers.push(pages - 1);
            return ['previous', numbers, 'next'];
        };
        $customerTable.on('error.dt', function(event) {
            event.preventDefault();
            showCustomerTableError();
        });
        customerTable = $customerTable.DataTable({
            processing: true,
            serverSide: true,
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            searchDelay: 350,
            autoWidth: false,
            pagingType: 'customers_compact',
            dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>><'table-responsive'tr><'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            order: [[0, 'asc']],
            ajax: {
                url: @json(route('customers.data')),
                data: function(data) { data.tab = activeCustomerTab; },
                dataSrc: function(json) {
                    if (customerTable && Number(json.draw) !== customerTable.settings()[0].iDraw) return json.data;
                    $('#customerTableError').hide();
                    const count = Number(json.recordsTotal) || 0;
                    const $tab = $('.customer-tab.active');
                    $tab.attr('data-count', count).find('.customer-tab-count').text(count.toLocaleString());
                    $('#customerTableCount').text(count.toLocaleString() + ' record' + (count === 1 ? '' : 's') + ' listed');
                    return json.data;
                },
                error: function() {
                    showCustomerTableError();
                    // Finish this draw so the processing overlay never stays stuck.
                    const settings = customerTable && customerTable.settings()[0];
                    if (settings) $.fn.dataTable.ext.internal._fnProcessingDisplay(settings, false);
                }
            },
            columns: fields.map(function(field, index) {
                return { data: field, orderable: index !== 10 && (index !== 1 || showCustomerFullName), searchable: index !== 10 };
            }),
            createdRow: function(row) {
                $(row).children('td').each(function(index) { $(this).attr('data-label', labels[index]); });
            },
            language: {
                processing: 'Loading customers...',
                search: 'Search customers:',
                lengthMenu: 'Show _MENU_ records',
                info: 'Showing _START_ to _END_ of _TOTAL_ customers',
                infoEmpty: 'No customers to show',
                zeroRecords: 'No matching customers found.',
                emptyTable: 'No customers found. Switch tabs or add a customer to populate this list.',
                paginate: { previous: 'Previous', next: 'Next' }
            }
        });
        $('.customer-tab').on('click', function() {
            if ($(this).attr('aria-selected') === 'true') return;
            activeCustomerTab = $(this).data('customer-tab');
            $('.customer-tab').removeClass('active').attr('aria-selected', 'false');
            $(this).addClass('active').attr('aria-selected', 'true');
            $('#customerTableTitle').text($(this).data('customer-label'));
            $('#customerTableCount').text(Number($(this).attr('data-count')).toLocaleString() + ' records listed');
            $('#customerTableError').hide();
            customerTable.search('').page('first').draw();
        });
    } else {
        showCustomerTableError();
    }
    $('#customerTableRetry').on('click', function() {
        if (customerTable) customerTable.ajax.reload(null, false);
        else window.location.reload();
    });

    $('#new_customer').on('shown.bs.modal', function () {
        if (typeof map === 'undefined' || !map) {
            initMap();
        } else {
            setTimeout(function() {
                map.invalidateSize();
            }, 200);
        }
    });

    if ($.fn.chosen) {
        $('.chosen-select').chosen({
            width: '100%'
        });
    } else if ($.fn.select2) {
        $('.chosen-select').select2({
            width: '100%',
            dropdownParent: $('#new_customer').length ? $('#new_customer') : $(document.body)
        });
    }
});
</script>
@endsection
