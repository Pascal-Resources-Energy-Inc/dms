@extends('layouts.header')
<link rel="icon" type="image/png" href="{{asset('images/logo_nya.png')}}">
@section('css')
<style>

    .users-hero {
        border: 1px solid #e2edf4;
        border-radius: 8px;
        padding: 22px;
        margin-bottom: 18px;
        background:
            linear-gradient(135deg, rgba(47, 155, 215, .09), rgba(22, 120, 180, .04)),
            #fff;
        box-shadow: 0 18px 45px rgba(19, 47, 69, .06);
    }

    .users-eyebrow {
        margin-bottom: 6px;
        color: #2f9bd7;
        font-size: 12px;
        font-weight: 900;
        letter-spacing: .08em;
        text-transform: uppercase;
    }

    .users-title {
        margin: 0;
        color: #0f172a;
        font-size: 24px;
        font-weight: 900;
    }

    .users-subtitle {
        margin: 7px 0 0;
        color: #64748b;
        font-size: 14px;
        line-height: 1.5;
    }

    .users-add-btn {
        min-height: 42px;
        border: 0;
        border-radius: 8px;
        padding: 10px 15px;
        background: #16a34a;
        color: #fff;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 900;
        box-shadow: 0 14px 30px rgba(22, 163, 74, .22);
    }

    .users-add-btn:hover {
        background: #15803d;
        color: #fff;
    }

    .users-table-card {
        border: 1px solid #e2edf4;
        border-radius: 8px;
        background: #fff;
        box-shadow: 0 18px 45px rgba(19, 47, 69, .07);
        overflow: hidden;
    }

    .users-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 18px 20px;
        border-bottom: 1px solid #e8eef4;
    }

    .users-toolbar-title {
        margin: 0;
        color: #0f172a;
        font-size: 17px;
        font-weight: 900;
    }

    .users-toolbar-copy {
        margin: 4px 0 0;
        color: #64748b;
        font-size: 12px;
    }

    .role-filter {
        min-width: 230px;
    }

    .role-filter label {
        display: block;
        margin: 0 0 6px;
        color: #64748b;
        font-size: 12px;
        font-weight: 900;
        letter-spacing: .04em;
        text-transform: uppercase;
    }

    .custom-select-container {
        position: relative;
    }

    .custom-select-container::after {
        content: "";
        position: absolute;
        right: 14px;
        top: 50%;
        width: 8px;
        height: 8px;
        border-right: 2px solid #64748b;
        border-bottom: 2px solid #64748b;
        transform: translateY(-65%) rotate(45deg);
        pointer-events: none;
    }

    .custom-dropdown {
        height: 42px;
        border: 1px solid #dbe7ef;
        border-radius: 8px;
        padding: 0 38px 0 13px;
        background: #fff;
        color: #0f172a;
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        font-size: 13px;
        font-weight: 800;
        box-shadow: none;
    }

    .custom-dropdown:focus {
        border-color: #2f9bd7;
        box-shadow: 0 0 0 3px rgba(47, 155, 215, .14);
    }

    .users-table-wrap {
        padding: 0 18px 18px;
    }

    .users-table {
        margin-bottom: 0;
        color: #1f2937;
        font-size: 12px;
    }

    .users-table thead th {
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

    .users-table tbody td {
        vertical-align: middle;
        border-color: #edf2f7;
    }

    .users-table tbody tr:hover {
        background: #f8fbff;
    }

    .user-pill {
        display: inline-flex;
        align-items: center;
        min-height: 28px;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 11px;
        font-weight: 900;
        letter-spacing: .02em;
        white-space: nowrap;
    }

    .user-pill.is-admin {
        color: #075985;
        background: #e0f2fe;
    }

    .user-pill.is-client {
        color: #166534;
        background: #dcfce7;
    }

    .user-pill.is-dealer {
        color: #6d28d9;
        background: #ede9fe;
    }

    .user-pill.is-distributor {
        color: #92400e;
        background: #fef3c7;
    }

    .user-pill.is-active {
        color: #166534;
        background: #dcfce7;
    }

    .user-pill.is-inactive {
        color: #991b1b;
        background: #fee2e2;
    }

    .user-pill.is-muted {
        color: #475569;
        background: #e2e8f0;
    }

    .users-table td:nth-child(6) {
        white-space: nowrap;
        text-align: center;
    }

    .action-buttons {
        display: inline-flex;
        justify-content: center;
        gap: 6px;
    }

    .btn-custom {
        width: 34px;
        height: 34px;
        border: 1px solid #dbe2ea;
        border-radius: 8px;
        padding: 0;
        background: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: background-color .18s ease, border-color .18s ease, color .18s ease;
    }

    .btn-view-custom {
        color: #2563eb;
    }

    .btn-view-custom:hover {
        border-color: #2563eb;
        background: #eff6ff;
        color: #1d4ed8 !important;
    }

    .btn-edit-custom {
        color: #dc2626;
    }

    .btn-edit-custom:hover {
        border-color: #dc2626;
        background: #fef2f2;
        color: #b91c1c !important;
    }

    .btn-access-custom {
        color: #16a34a;
    }

    .btn-access-custom:hover {
        border-color: #16a34a;
        background: #f0fdf4;
        color: #15803d !important;
    }

    .dataTables_wrapper {
        padding-top: 14px;
    }

    .dataTables_wrapper .row:first-child {
        align-items: center;
    }

    .dataTables_filter,
    .dataTables_length {
        margin-bottom: 12px;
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
        border-radius: 8px !important;
        color: #1678b4;
        font-size: 12px;
        font-weight: 900;
    }

    .dataTables_paginate .page-item.active .page-link {
        border-color: #2f9bd7;
        background: #2f9bd7;
        color: #fff;
    }

    .users-page .users-pagination-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px 20px;
        padding-top: 16px;
    }

    .users-page .users-pagination-footer .dataTables_info,
    .users-page .users-pagination-footer .dataTables_paginate {
        float: none;
        clear: none;
        margin: 0;
        padding: 0;
    }

    .users-page .users-pagination-footer .dataTables_paginate {
        margin-left: auto;
        max-width: 100%;
    }

    .users-page .users-pagination-footer .pagination {
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 5px;
        margin: 0;
    }

    .users-page .users-pagination-footer .page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 36px;
        min-height: 38px;
        margin: 0;
        line-height: 1;
    }

    .users-page .users-page-arrow { display: none; }

    @media (max-width: 767px) {
        .users-page .users-pagination-footer {
            flex-direction: column;
            gap: 12px;
        }

        .users-page .users-pagination-footer .dataTables_info {
            text-align: center;
        }

        .users-page .users-pagination-footer .dataTables_paginate {
            margin-left: 0;
        }

        .users-page .users-pagination-footer .pagination {
            justify-content: center;
            gap: 3px;
        }

        .users-page .users-pagination-footer .page-link {
            min-width: 30px;
            min-height: 40px;
            padding: 6px;
        }

        .users-page .users-page-arrow { display: inline; font-size: 20px; }
        .users-page .users-page-label {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
        }
    }

    @media (max-width: 768px) {
        .users-toolbar {
            display: block;
        }

        .role-filter {
            min-width: 0;
            margin-top: 14px;
        }

        .users-hero .d-flex {
            align-items: flex-start !important;
        }
    }
</style>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/chosen/1.8.7/chosen.min.css">
<link rel="stylesheet" href="{{ asset('design/vendors/datatables.net-bs4/dataTables.bootstrap4.css') }}">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

@endsection
@section('content')
@php
    $currentUser = auth()->user();
    $canShowAddAdmin = $currentUser && $currentUser->canManageUsers('add');
@endphp

<section class="users-page">
    <div class="users-hero">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center">
            <div>
                <div class="users-eyebrow">Access Management</div>
                <h4 class="users-title">Users</h4>
                <p class="users-subtitle">Manage admin access, distributors, dealers, clients, permissions, and role-based visibility.</p>
            </div>

            @if($canShowAddAdmin)
                <button class="users-add-btn mt-3 mt-lg-0" type="button" data-bs-toggle="modal" data-bs-target="#new_users">
                    <i class="fas fa-plus"></i>
                    <span>Add Users</span>
                </button>
            @endif
        </div>
    </div>

    <div class="users-table-card">
        <div class="users-toolbar">
            <div>
                <h5 class="users-toolbar-title">User Directory</h5>
                <p class="users-toolbar-copy">Filter by role, search records, and open profile or access controls.</p>
            </div>

            <div class="role-filter">
                <label for="roleFilter">Role Filter</label>
                <div class="custom-select-container">
                    <select id="roleFilter" class="form-control custom-dropdown">
                        <option value="">All Roles</option>
                        <option value="Admin">Admin</option>
                        <option value="MFI">MFI</option>
                        <option value="Cooperative">Cooperative</option>
                        <option value="Dealer">Dealer</option>
                        <option value="Client">Client</option>
                        <option value="Provincial Distributor">Provincial Distributor</option>
                        <option value="Area Distributor">Area Distributor</option>
                        <option value="Mega Dealer">Mega Dealer</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="users-table-wrap">
                <table id="example" class="table users-table" style="width:100%">
                        <thead>
                            <tr>
                                <th scope="col" width="20%">Name</th>
                                <th scope="col" width="20%">Email</th>
                                <th scope="col" width="25%">Address</th>
                                <th scope="col" width="15%">Status</th>
                                <th scope="col" width="10%">Role</th>
                                <th scope="col" width="10%">Actions</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                </table>
        </div>
    </div>
</section>

@include('new_admin')
@include('users.create')
@include('edit_users')
@include('admin-privillege')
@endsection


@section('javascript')
<script>
    $(document).ready(async function () {
        function loadScript(src) {
            return new Promise(function (resolve, reject) {
                var script = document.createElement('script');
                script.src = src;
                script.async = false;
                script.onload = resolve;
                script.onerror = reject;
                document.head.appendChild(script);
            });
        }

        async function ensureDataTables() {
            var dataTableSources = [
                "{{ asset('design/assets/libs/datatables.net/js/jquery.dataTables.min.js') }}",
                "{{ asset('design/vendors/datatables.net/jquery.dataTables.js') }}",
                "https://cdn.datatables.net/1.10.25/js/jquery.dataTables.min.js"
            ];

            for (var i = 0; i < dataTableSources.length; i++) {
                if ($.fn && $.fn.DataTable) break;
                try {
                    await loadScript(dataTableSources[i]);

                    if ($.fn && $.fn.DataTable) {
                        break;
                    }
                } catch (error) {
                    console.warn('Unable to load DataTables from:', dataTableSources[i]);
                }
            }

            if (!$.fn || !$.fn.DataTable) {
                return false;
            }

            try {
                if (!$.fn.dataTable.ext.renderer.pageButton.bootstrap) {
                    await loadScript("{{ asset('design/vendors/datatables.net-bs4/dataTables.bootstrap4.js') }}");
                }
            } catch (error) {
                console.warn('DataTables Bootstrap styling script did not load. Continuing with core DataTables.');
            }

            return true;
        }

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        if (!await ensureDataTables()) {
            console.error('DataTables failed to load from local assets and CDN fallback.');
            return;
        }

        if ($.fn.DataTable.isDataTable('#example')) {
            $('#example').DataTable().destroy();
        }

        // Limit this table's pager without changing pagination in other modules.
        $.fn.dataTable.ext.pager.users_compact = function (page, pages) {
            var numbers = [];
            if (pages <= 5) {
                for (var number = 0; number < pages; number++) numbers.push(number);
            } else if (page < 3) {
                numbers = [0, 1, 2, 'ellipsis', pages - 1];
            } else if (page >= pages - 3) {
                numbers = [0, 'ellipsis', pages - 3, pages - 2, pages - 1];
            } else {
                numbers = [0, 'ellipsis', page, 'ellipsis', pages - 1];
            }
            return ['previous', numbers, 'next'];
        };

        var table = $('#example').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            autoWidth: false,
            pagingType: 'users_compact',
            dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>><'table-responsive'tr><'users-pagination-footer'ip>",
            order: [[0, 'asc']],
            ajax: {
                url: "{{ route('users.data') }}",
                data: function (d) {
                    d.role = $('#roleFilter').val();
                },
                error: function (xhr) {
                    console.log(xhr.responseText);
                }
            },
            columns: [
                { data: 'name', searchable: true },
                { data: 'email', searchable: true },
                { data: 'address', searchable: true },
                { data: 'status', searchable: true },
                { data: 'role', searchable: true },
                { data: 'actions', orderable: false, searchable: false }
            ],
            drawCallback: function () {
                var pagination = $(this.api().table().container()).find('.dataTables_paginate');
                pagination.attr({ role: 'navigation', 'aria-label': 'Users pagination' });
                pagination.find('.active .page-link').attr('aria-current', 'page');
                pagination.find('.disabled .page-link').attr({ 'aria-disabled': 'true', tabindex: '-1' });
            },
            language: {
                search: 'Search users:',
                lengthMenu: 'Show _MENU_ records',
                info: 'Showing _START_ to _END_ of _TOTAL_ users',
                infoEmpty: 'No users to show',
                zeroRecords: 'No matching users found.',
                processing: 'Loading users...',
                paginate: {
                    previous: '<span class="users-page-arrow" aria-hidden="true">&#8249;</span><span class="users-page-label">Previous</span>',
                    next: '<span class="users-page-label">Next</span><span class="users-page-arrow" aria-hidden="true">&#8250;</span>'
                },
                aria: { paginate: { previous: 'Previous page', next: 'Next page' } }
            }
        });

        $('#roleFilter').on('change', function () {
            table.ajax.reload();
        });

        function showModal(selector) {
            const element = document.querySelector(selector);

            if (!element) {
                return;
            }

            if (window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(element).show();
                return;
            }

            $(selector).modal('show');
        }

        function hideModal(selector) {
            const element = document.querySelector(selector);

            if (!element) {
                return;
            }

            if (window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(element).hide();
                return;
            }

            $(selector).modal('hide');
        }

        function showAccessMessage(title, message, type) {
            if (window.Swal) {
                Swal.fire(title, message, type);
                return;
            }

            alert(message);
        }

        function userInitials(name) {
            const words = (name || '').trim().split(/\s+/).filter(Boolean);

            if (!words.length) {
                return '--';
            }

            return words.slice(0, 2).map(function (word) {
                return word.charAt(0).toUpperCase();
            }).join('');
        }

        function setAccessLoading(isLoading) {
            const button = $('#saveAccess');
            const label = button.find('span');

            button.prop('disabled', isLoading);
            label.text(isLoading ? 'Saving...' : 'Save Access');
        }

        const accessFields = [
            'can_edit',
            'can_add',
            'can_delete',
            'can_edit_rewards',
            'can_add_rewards',
            'can_delete_rewards',
            'can_access_transactions',
            'can_access_distributors',
            'can_access_dealers',
            'can_access_customers',
            'can_access_purchase_orders',
            'can_access_inventory',
            'can_access_reports',
            'can_access_settings',
            'can_access_stock_requests'
        ];

        function setAccessFieldsFromResponse(res) {
            accessFields.forEach(function (field) {
                $('#' + field).prop('checked', res[field] === 'on');
            });

            $('.access-permission-check').prop('checked', false);

            if (res.access_permissions && Object.keys(res.access_permissions).length) {
                Object.keys(res.access_permissions).forEach(function (module) {
                    Object.keys(res.access_permissions[module] || {}).forEach(function (submodule) {
                        (res.access_permissions[module][submodule] || []).forEach(function (action) {
                            $('.access-permission-check[data-module="' + module + '"][data-submodule="' + submodule + '"][data-action="' + action + '"]').prop('checked', true);
                        });
                    });
                });
                return;
            }

            $('#can_add').prop('checked', res.can_add === 'on');
            $('#can_edit').prop('checked', res.can_edit === 'on');
            $('#can_delete').prop('checked', res.can_delete === 'on');
            $('#can_add_rewards').prop('checked', res.can_add_rewards === 'on');
            $('#can_edit_rewards').prop('checked', res.can_edit_rewards === 'on');
            $('#can_delete_rewards').prop('checked', res.can_delete_rewards === 'on');
            setLegacyModuleView('transactions', res.can_access_transactions);
            setLegacyModuleView('distributors', res.can_access_distributors);
            setLegacyModuleView('dealers', res.can_access_dealers);
            setLegacyModuleView('customers', res.can_access_customers);
            setLegacyModuleView('purchase_orders', res.can_access_purchase_orders);
            setLegacyModuleView('inventory', res.can_access_inventory);
            setLegacyModuleView('reports', res.can_access_reports);
            setLegacyModuleView('settings', res.can_access_settings);
            setLegacyModuleView('stock_requests', res.can_access_stock_requests);
            syncAccessToggles();
        }

        function setLegacyModuleView(module, value) {
            if (value !== 'on') {
                return;
            }

            $('.access-permission-check[data-module="' + module + '"][data-action="view"]').prop('checked', true);
        }

        function getDetailedAccessPermissions() {
            const permissions = {};

            $('.access-permission-check').each(function () {
                const module = $(this).data('module');
                const submodule = $(this).data('submodule');
                const action = $(this).data('action');

                if (!permissions[module]) {
                    permissions[module] = {};
                }

                if (!permissions[module][submodule]) {
                    permissions[module][submodule] = [];
                }

                if (this.checked) {
                    permissions[module][submodule].push(action);
                }
            });

            return permissions;
        }

        function getAccessPayload() {
            const payload = {
                id: $('#access_user_id').val(),
                access_permissions: JSON.stringify(getDetailedAccessPermissions())
            };

            accessFields.forEach(function (field) {
                payload[field] = $('#' + field).is(':checked') ? 'on' : 'off';
            });

            return payload;
        }

        function toggleModules($checks, checked) {
            $checks.prop('checked', checked);
            syncAccessToggles();
        }

        function moduleCheckboxes($toggle) {
            const modules = (($toggle.data('modules') || $toggle.data('module') || '') + '').trim().split(/\s+/).filter(Boolean);
            return $('.access-permission-check').filter(function () {
                return modules.indexOf(String($(this).data('module'))) !== -1;
            });
        }

        function syncAccessToggles() {
            const $permissions = $('.access-permission-check');
            const checkedCount = $permissions.filter(':checked').length;
            const allAccess = document.getElementById('allModulesAccess');

            if (allAccess) {
                allAccess.checked = checkedCount === $permissions.length;
                allAccess.indeterminate = checkedCount > 0 && checkedCount < $permissions.length;
            }

            $('.module-access-toggle').each(function () {
                const $moduleChecks = moduleCheckboxes($(this));
                const count = $moduleChecks.filter(':checked').length;
                this.checked = count === $moduleChecks.length;
                this.indeterminate = count > 0 && count < $moduleChecks.length;
            });
        }

        $('#allModulesAccess').on('change', function () {
            toggleModules($('.access-permission-check'), this.checked);
        });

        $(document).on('change', '.module-access-toggle', function () {
            toggleModules(moduleCheckboxes($(this)), this.checked);
        });

        $('#clearAllAccess').on('click', function () {
            toggleModules($('.access-permission-check'), false);
        });

        $(document).on('change', '.access-permission-check', function () {
            const action = $(this).data('action');

            if (this.checked && action !== 'view') {
                $('.access-permission-check[data-module="' + $(this).data('module') + '"][data-submodule="' + $(this).data('submodule') + '"][data-action="view"]').prop('checked', true);
            }

            syncAccessToggles();
        });

        const editPersonnelCheckbox = $('#edit_is_distributor_personnel');
        const editDistributorSelect = $('#edit_assigned_distributor_user_id');
        let editUserData = null;
        let editUserRequestId = 0;
        let savingEditUser = false;
        const editOrganization = $('#edit_mfi_type'), editOrganizationCenters = $('#edit_sedp_center'), editOrganizationRole = $('#edit_organization_role');
        function refreshEditOrganizations(selected = '') {
            const isCooperative = editOrganizationRole.val() === 'Cooperative';
            const names = (editUserData && (isCooperative ? editUserData.cooperative_types : editUserData.mfi_types)) || [];
            editOrganization.empty().append(new Option(isCooperative ? 'Select cooperative' : 'Select MFI or cooperative', ''));
            names.forEach(name => editOrganization.append(new Option(name, name)));
            editOrganization.val(selected).trigger('change.select2');
            $('#editOrganizationLabel').text(isCooperative ? 'Cooperative' : 'MFI / Cooperative');
        }
        editOrganizationRole.on('change', function () { refreshEditOrganizations(); refreshEditOrganizationCenters(); });
        function refreshEditOrganizationCenters(selected = []) {
            const organization = editOrganization.val();
            editOrganizationCenters.empty();
            ((editUserData && editUserData.mfi_centers) || []).filter(center => String(center.mfi || '').trim().toUpperCase() === organization)
                .forEach(center => {
                    const name = String(center.name).trim();
                    editOrganizationCenters.append(new Option(name, name, false, selected.includes(name)));
                });
            editOrganizationCenters.prop('disabled', !organization).trigger('change.select2');
        }
        editOrganization.on('change', function () { refreshEditOrganizationCenters(); });

        function showEditUserErrors(messages) {
            const errors = $('#editUserErrors').empty().prop('hidden', false);
            $('<strong>').text('Unable to save this user.').appendTo(errors);
            const list = $('<ul class="mb-0 mt-2">').appendTo(errors);
            messages.forEach(message => $('<li>').text(message).appendTo(list));
            errors.trigger('focus');
        }

        function showEditDistributorSummary() {
            const option = (editUserData.personnel_distributors || []).find(row => row.role === editUserData.role && String(row.user_id) === String(editDistributorSelect.val()));
            const summary = $('#editPersonnelDistributorSummary').prop('hidden', !option);
            $('#editPersonnelHelp').text(option ? 'Search active distributors matching this user’s Role Type.'
                : (editDistributorSelect.val() ? 'The saved distributor is no longer available. Choose an active distributor before saving.'
                    : 'Select the distributor this personnel belongs to.'));
            if (!option) return;
            summary.find('[data-personnel-summary]').each(function () {
                const key = $(this).data('personnel-summary');
                $(this).text(key === 'areas' ? (option.areas.join(', ') || 'No active awarded areas') : (option[key] || '—'));
            });
        }

        function syncEditPersonnelMode() {
            const active = editUserData && ['Provincial Distributor', 'Area Distributor'].includes(editUserData.role) && editPersonnelCheckbox.prop('checked');
            $('#editPersonnelAssignment').prop('hidden', !active);
            editDistributorSelect.prop('disabled', !active).prop('required', active).trigger('change.select2');
            $('#editPersonnelDistributorSummary').prop('hidden', !active);
            $('#editPersonnelAccountHelp').text(active
                ? 'This account will appear as personnel in Users and will use the selected distributor’s profile.'
                : (editUserData && editUserData.is_distributor_personnel && !editUserData.has_distributor_profile
                    ? 'This account has no distributor profile. Keep Distributor Personnel checked and select its distributor. Use New Users to create a distributor account.'
                    : 'This account will use its own distributor profile. Existing business and awarded-area records are preserved.'));
            if (active) showEditDistributorSummary();
        }

        editPersonnelCheckbox.on('change', syncEditPersonnelMode);
        editDistributorSelect.on('change', function () {
            if (editUserData) showEditDistributorSummary();
        });

        $(document).on('click', '.btn-edit-user', function () {
            if (savingEditUser) return;
            const requestId = ++editUserRequestId;
            const id = $(this).data('id');
            $.get('/users/' + id + '/show').done(function (res) {
                if (requestId !== editUserRequestId) return;
                editUserData = res;
                $('#editUserErrors').empty().prop('hidden', true);
                $('#edit_user_id').val(res.id);
                $('#edit_name').val(res.name);
                $('#edit_email').val(res.email);
                $('#edit_address').val(res.address);
                const isOrganizationUser = ['MFI', 'Cooperative'].includes(res.role);
                $('#editOrganizationSection').prop('hidden', !isOrganizationUser);
                editOrganizationRole.val(res.role).prop('disabled', !isOrganizationUser);
                editOrganization.prop('disabled', !isOrganizationUser).prop('required', isOrganizationUser);
                refreshEditOrganizations(String(res.mfi_type || '').trim().toUpperCase());
                editOrganizationCenters.prop('required', isOrganizationUser);
                refreshEditOrganizationCenters(res.sedp_center || []);
                const isDistributor = ['Provincial Distributor', 'Area Distributor'].includes(res.role);
                $('#editDistributorPersonnelSection').prop('hidden', !isDistributor);
                $('#edit_user_role').val(res.role);
                editPersonnelCheckbox.prop('checked', !!res.is_distributor_personnel).prop('disabled', !isDistributor);
                editDistributorSelect.empty().append(new Option('Search distributor name, code or area', ''));
                const options = (res.personnel_distributors || []).filter(row => row.role === res.role && String(row.user_id) !== String(res.id));
                options.forEach(row => editDistributorSelect.append(new Option(
                    [row.name, row.code, row.business_name, row.areas.join(', ')].filter(Boolean).join(' · '), row.user_id
                )));
                const assignedId = res.assigned_distributor_user_id;
                const currentIsAvailable = options.some(row => String(row.user_id) === String(assignedId));
                if (assignedId && !currentIsAvailable) {
                    editDistributorSelect.append(new Option((res.assigned_distributor_name || 'Saved distributor') + ' · Unavailable — choose an active distributor', assignedId));
                }
                editDistributorSelect.val(assignedId || '');
                $('#editPersonnelHelp').text(assignedId && !currentIsAvailable
                    ? 'The saved distributor is no longer available. Choose an active distributor before saving.'
                    : 'Search active distributors matching this user’s Role Type.');
                syncEditPersonnelMode();
                showModal('#editUserModal');
                if ($.fn.select2 && !editDistributorSelect.hasClass('select2-hidden-accessible')) {
                    editDistributorSelect.select2({width: '100%', dropdownParent: $('#editUserModal'),
                        placeholder: 'Search distributor name, code or area', allowClear: true, minimumResultsForSearch: 0, theme: 'bootstrap-5'});
                }
                if ($.fn.select2 && isOrganizationUser) {
                    [editOrganization, editOrganizationCenters].forEach(select => {
                        if (!select.hasClass('select2-hidden-accessible')) select.select2({width: '100%', dropdownParent: $('#editUserModal'), theme: 'bootstrap-5'});
                    });
                }
            }).fail(function () {
                if (requestId !== editUserRequestId) return;
                Swal.fire({icon: 'error', title: 'Unable to open user', text: 'Please refresh and try again.'});
            });
        });

        $('#editUserForm').on('submit', function (event) {
            event.preventDefault();
            if (!editUserData || savingEditUser) return;
            $('#editUserErrors').empty().prop('hidden', true);
            const isDistributor = ['Provincial Distributor', 'Area Distributor'].includes(editUserData.role);
            const isPersonnel = isDistributor && editPersonnelCheckbox.prop('checked');
            if (isPersonnel && !editDistributorSelect.val()) {
                showEditUserErrors(['Please select the distributor this personnel belongs to.']);
                if ($.fn.select2) editDistributorSelect.select2('open');
                else editDistributorSelect.trigger('focus');
                return;
            }
            if (['MFI', 'Cooperative'].includes(editUserData.role) && (!editOrganization.val() || !(editOrganizationCenters.val() || []).length)) {
                showEditUserErrors(['Select an MFI or cooperative and at least one of its assigned centers.']);
                return;
            }
            if (!this.reportValidity()) return;
            const data = {
                id: $('#edit_user_id').val(), name: $('#edit_name').val(),
                email: $('#edit_email').val(), address: $('#edit_address').val()
            };
            if (isDistributor) {
                data.is_distributor_personnel = isPersonnel ? 1 : 0;
                data.assigned_distributor_user_id = isPersonnel ? editDistributorSelect.val() : null;
            }
            if (['MFI', 'Cooperative'].includes(editUserData.role)) {
                data.role = editOrganizationRole.val();
                data.mfi_type = editOrganization.val();
                data.sedp_center = editOrganizationCenters.val() || [];
            }
            savingEditUser = true;
            $('#saveUser').prop('disabled', true).text('Saving…');
            $('#editUserForm').attr('aria-busy', 'true');
            $.post('/users/update', data).done(function (res) {
                if (res.success) {
                    hideModal('#editUserModal');
                    $('#example').DataTable().ajax.reload(null, false);
                } else {
                    showEditUserErrors([res.message || 'Unable to save this user. Please try again.']);
                }
            }).fail(function (xhr) {
                const response = xhr.responseJSON || {};
                const messages = response.errors ? Object.keys(response.errors).reduce((all, key) => all.concat(response.errors[key]), [])
                    : [response.message || 'Unable to save this user. Please try again.'];
                showEditUserErrors(messages);
            }).always(function () {
                savingEditUser = false;
                $('#saveUser').prop('disabled', false).text('Save changes');
                $('#editUserForm').removeAttr('aria-busy');
            });
        });

        $(document).on('click', '.btn-access-user', function () {

            let id = $(this).data('id');

            $.get('/users/' + id + '/show', function (res) {

                $('#access_user_id').val(res.id);
                $('#accessUserName').text(res.name || 'Unnamed user');
                $('#accessUserEmail').text(res.email || 'No email');
                $('#accessUserRole').text((res.role || 'Role') + (res.is_distributor_personnel ? ' Personnel' : ''));
                $('#accessPersonnelNote').prop('hidden', !res.is_distributor_personnel);
                $('#accessUserInitials').text(userInitials(res.name));

                setAccessFieldsFromResponse(res);
                syncAccessToggles();

                showModal('#accessUserModal');
            }).fail(function () {
                showAccessMessage('Error', 'Unable to load user access.', 'error');
            });
        });

        $('#saveAccess').click(function () {
            setAccessLoading(true);

            $.post('/users/access-update', getAccessPayload(), function (res) {

                if (res.success) {
                    hideModal('#accessUserModal');
                    $('#example').DataTable().ajax.reload(null, false);
                    showAccessMessage('Saved', res.message || 'User access updated successfully.', 'success');
                } else {
                    showAccessMessage('Error', res.message || 'Unable to update user access.', 'error');
                }
            }).fail(function (xhr) {
                const message = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Unable to update user access.';

                showAccessMessage('Error', message, 'error');
            }).always(function () {
                setAccessLoading(false);
            });
        });

    });
    function toggleFieldRequired() {
        const contact = document.getElementById("contact_number");
        const facebook = document.getElementById("facebook");
        const contactMark = document.getElementById("contactRequiredMark");
        const facebookMark = document.getElementById("facebookRequiredMark");

        if (!contact || !facebook) return;

        const hasContact = contact.value.trim() !== "";
        const hasFacebook = facebook.value.trim() !== "";

        // Contact entered: Facebook is not required.
        if (hasContact) {
            facebook.removeAttribute("required");
            if (facebookMark) facebookMark.style.display = "none";
        } else {
            facebook.setAttribute("required", "required");
            if (facebookMark) facebookMark.style.display = "inline";
        }

        // Facebook entered: contact number is not required.
        if (hasFacebook) {
            contact.removeAttribute("required");
            if (contactMark) contactMark.style.display = "none";
        } else {
            contact.setAttribute("required", "required");
            if (contactMark) contactMark.style.display = "inline";
        }
    }
</script>

<script>
    $(function () {

        const roleFilter = $('#roleFilter2');

        const businessFields = $('.business-fields');
        const projectTagFields = $('.project-tag-fields');
        const attachmentFields = $('.attachment-field');
        const adminFields = $('.admin-fields');
        const adminRequiredFields = $('.admin-required');
        const adminOnlyFields = $('.admin-only-fields');
        const adminOnlyEmploymentFields = $('.admin-only-employment');
        const adminLikeRequiredFields = $('.admin-like-required');
        const adminOnlyRequiredFields = $('.admin-only-required');
        const approvalTypeInputs = $('input[name="approval_types[]"]');
        const approvalTypePanel = $('.approval-type-panel');
        const approvalTypeFeedback = $('#approvalTypeFeedback');

        function validateApprovalType() {
            approvalTypePanel.removeClass('is-invalid');
            approvalTypeFeedback.removeClass('d-block');
            return true;
        }

        approvalTypeInputs.on('change', function () {
            if (this.checked) {
                approvalTypeInputs.not(this).prop('checked', false);
            }
            validateApprovalType();
        });

        const adminDesignationWrapper = $('.admin-designation-wrapper');
        const adminDesignationField = $('.admin-designation-field');
        const sedpDesignationWrapper = $('.sedp-designation-wrapper');
        const sedpDesignationField = $('.sedp-designation-field');
        const sedpFields = $('.sedp-fields');
        const sedpCenterSelect = $('#sedp_center');
        const mfiTypeSelect = $('#mfi_type');
        const nonAdminPersonalFields = $('.non-admin-personal-fields');
        const locationFields = $('.location-fields');
        const nonAdminPersonalInputs = nonAdminPersonalFields.find('input, select, textarea');
        const locationInputs = locationFields.find('input, select, textarea');
        const distributorDeliveryFields = $('.distributor-delivery-fields');
        const distributorDeliveryRequiredFields = $('.distributor-delivery-required');
        const distributorPersonnelField = $('.distributor-personnel-field');
        const distributorPersonnelInput = $('#is_distributor_personnel');
        const personnelAssignment = $('#personnelAssignment');
        const personnelDistributorSelect = $('#assigned_distributor_user_id');
        const personnelDistributors = @json($personnelDistributors ?? []);
        const personnelOwnerFields = $('#newUserForm').find('.business-fields, .attachment-field, .distributor-nature-field, .distributor-profile-fields, .distributor-delivery-fields, .personnel-business-heading');

        function isDistributorPersonnel() {
            return ['Provincial Distributor', 'Area Distributor'].includes(roleFilter.val()) && distributorPersonnelInput.prop('checked');
        }

        function restorePersonnelFields() {
            personnelOwnerFields.find('input,select,textarea').each(function () {
                if (!this.hasAttribute('data-personnel-disabled')) return;
                this.disabled = this.getAttribute('data-personnel-disabled') === 'true';
                this.required = this.getAttribute('data-personnel-required') === 'true';
                this.removeAttribute('data-personnel-disabled');
                this.removeAttribute('data-personnel-required');
            });
            $('.personnel-business-heading').show();
        }

        function showPersonnelDistributorSummary() {
            const selected = personnelDistributors.find(row => String(row.user_id) === String(personnelDistributorSelect.val()) && row.role === roleFilter.val());
            const summary = $('#personnelDistributorSummary');
            summary.prop('hidden', !selected);
            if (!selected) return;
            summary.find('[data-personnel-summary]').each(function () {
                const key = $(this).data('personnel-summary');
                $(this).text(key === 'areas' ? (selected.areas.join(', ') || 'No active awarded areas') : (selected[key] || '—'));
            });
        }

        function syncPersonnelAssignment() {
            const active = isDistributorPersonnel();
            personnelAssignment.toggle(active);
            personnelDistributorSelect.prop('disabled', !active).prop('required', active);
            if (active) {
                const previous = personnelDistributorSelect.val();
                const distributors = personnelDistributors.filter(row => row.role === roleFilter.val());
                personnelDistributorSelect.empty().append(new Option('Search distributor name, code or area', ''));
                distributors.forEach(row => personnelDistributorSelect.append(new Option(
                    [row.name, row.code, row.business_name, row.areas.join(', ')].filter(Boolean).join(' · '), row.user_id
                )));
                personnelDistributorSelect.val(distributors.some(row => String(row.user_id) === String(previous)) ? previous : '');
                $('#personnelAssignmentHelp').text(distributors.length
                    ? 'Select an active ' + roleFilter.val().toLowerCase() + ' for this personnel.'
                    : 'No active ' + roleFilter.val().toLowerCase() + ' is available. Create the distributor first.');
                if ($.fn.select2 && !personnelDistributorSelect.hasClass('select2-hidden-accessible')) {
                    personnelDistributorSelect.select2({width: '100%', dropdownParent: $('#new_users'),
                        placeholder: 'Search distributor name, code or area', allowClear: true, minimumResultsForSearch: 0, theme: 'bootstrap-5'});
                }
                personnelOwnerFields.hide().find('input,select,textarea').each(function () {
                    this.setAttribute('data-personnel-disabled', String(this.disabled));
                    this.setAttribute('data-personnel-required', String(this.required));
                    this.disabled = true;
                    this.required = false;
                });
                clearProjectAreas();
            } else {
                personnelDistributorSelect.val('');
            }
            personnelDistributorSelect.trigger('change.select2');
            showPersonnelDistributorSummary();
        }

        personnelDistributorSelect.on('change', showPersonnelDistributorSummary);
        distributorPersonnelInput.on('change', function () {
            toggleBusinessFields();
            refreshProjectVisibility();
        });
        const distributorProfileFields = $('.distributor-profile-fields');
        const distributorProfileInputs = distributorProfileFields.find('.distributor-profile-input');
        const areaField = $('.project-area-field');

        const areaSelect = $('#area_name');
        const businessName = $('#business_name');
        const businessType = $('#business_type');
        const natureOfBusiness = $('#nature_of_business');
        const distributorBusinessTypes = @json(\App\Services\DistributorProjectAreas::BUSINESS_TYPES);
        const otherBusinessTypes = businessType.find('option[value!=""]').map(function () { return this.value; }).get();
        let businessTypeGroup = 'other';

        function updateBusinessTypeOptions(role) {
            const group = ['Provincial Distributor', 'Area Distributor'].includes(role) ? 'distributor' : 'other';
            if (group === businessTypeGroup) return;
            const values = group === 'distributor' ? distributorBusinessTypes : otherBusinessTypes;
            const selected = businessType.val();
            businessType.empty().append(new Option('Select Business Type', ''));
            values.forEach(value => businessType.append(new Option(value, value)));
            businessType.val(values.includes(selected) ? selected : '').trigger('change');
            businessTypeGroup = group;
        }
        const partnerCode = $('#newUserForm [name="store_code"]');
        let partnerCodeRequestId = 0;
        const attachment = $('#attachment');

        const dynamicAreaWrapper = $('#dynamic-area-wrapper');
        const projectRows = $('#projectRows');
        let awardedAreaRowId = 0;
        const areaRoles = ['Provincial Distributor', 'Area Distributor', 'Mega Dealer'];

        @include('users.partials.new-user-province-awards-script')

        function canHaveAwardedAreas(role) {
            return areaRoles.includes(role);
        }

        function hasSelectedProjectTag() {
            return $('input[name="type[]"]:checked').length > 0;
        }

        function clearSedpCenters() {
            sedpCenterSelect.val(null).trigger('change');
            sedpCenterSelect.removeClass('is-invalid');
            $('.sedp-center-feedback').removeClass('is-visible');
        }

        function clearProjectAreas() {
            projectRows.find('select').prop('required', false).val(null).trigger('change');
            projectRows.find('[data-area-field="joining_date"]').prop('required', false).val('');
            projectRows.html('');
            dynamicAreaWrapper.hide();
            $('#newUserProvinceNotice').prop('hidden', true);
            $('#newUserProvinceMode').prop('disabled', true).val('0');
        }

        function toggleProjectAreas($scope = projectRows) {
            const $rows = $scope.is('.project-row') ? $scope : $scope.find('.project-row');

            $rows.each(function () {
                syncNewUserAwardMode($(this));
            });
        }

        function refreshMfiCenters() {
            if (typeof window.updateMfiCenters === 'function') {
                window.updateMfiCenters();
            }
        }

        function initializeAwardedAreaSearch($row) {
            if (!window.jQuery || !$.fn || !$.fn.select2) {
                return;
            }

            // Wait until the cloned template row is connected to the modal DOM.
            requestAnimationFrame(function () {
                $row.find('select.area_name.select2, select.new-user-award-location').each(function () {
                    const $areaSelect = $(this);
                    if ($areaSelect.hasClass('new-user-award-location') !== isNewUserProvinceAward()) return;
                    const $modal = $areaSelect.closest('.modal');
                    const selectedValue = $areaSelect.val();

                    if ($areaSelect.hasClass('select2-hidden-accessible')) return;

                    $areaSelect.select2({
                        width: '100%',
                        dropdownParent: $modal.length ? $modal : $(document.body),
                        placeholder: $areaSelect.data('placeholder') || 'Search awarded areas...',
                        allowClear: true,
                        minimumResultsForSearch: 0,
                        theme: 'bootstrap-5'
                    });

                    if (selectedValue) {
                        $areaSelect.val(selectedValue).trigger('change');
                    }

                    $areaSelect.off('select2:open.awardedAreaSearch').on('select2:open.awardedAreaSearch', function () {
                        setTimeout(function () {
                            $('.select2-container--open .select2-dropdown').addClass('awarded-area-search-dropdown');
                            $('.select2-container--open .select2-search__field')
                                .attr('placeholder', $areaSelect.data('placeholder') || 'Search awarded areas...')
                                .trigger('focus');
                        }, 0);
                    });

                });
            });
        }

        function updateAwardedAreaOptions(role) {
            const showAllAreas = role === 'Provincial Distributor';
            const selected = projectRows.find('select.area_name').map(function () { return this.value; }).get().filter(Boolean);

            projectRows.find('select.area_name').each(function () {
                const $select = $(this);
                const selectedValue = $select.val();

                $select.find('option[value!=""]').each(function () {
                    const isAvailable = (showAllAreas || $(this).data('available-for-area-distributor') !== false)
                        && (this.value === selectedValue || !selected.includes(this.value));
                    $(this).prop('disabled', !isAvailable).prop('hidden', !isAvailable);
                });

                if (!showAllAreas && selectedValue && $select.find('option:selected').prop('disabled')) {
                    $select.val(null);
                }

                $select.trigger('change.select2');
            });
        }

        function addProjectRow() {
            const template = document.querySelector('#project-row-template');
            const clone = template.content.cloneNode(true);

            const $row = $(clone).children('.project-row');
            $row.attr('data-area-row-key', awardedAreaRowId++);
            projectRows.append($row);
            refreshAreaDetails();

            updateAwardedAreaOptions(roleFilter.val());
            initializeAwardedAreaSearch($row);

            toggleProjectAreas($row);
        }

        let projectRowIsBeingAdded = false;

        function syncAreaBusinessName($row) {
            const $name = $row.find('[data-area-field="area_business_name"]');
            const same = $row.find('[data-area-field="area_same_business_name"]').prop('checked');
            $name.prop('readonly', same);
            if (same) $name.val(businessName.val());
        }

        function syncAreaNatureOfBusiness($row) {
            const isDistributor = ['Provincial Distributor', 'Area Distributor'].includes(roleFilter.val());
            const same = $row.find('[data-area-field="area_same_nature_of_business"]').prop('checked');
            const $nature = $row.find('[data-area-field="area_nature_of_business"]');
            $nature.prop('disabled', !isDistributor || same);
            if (same) $nature.val(natureOfBusiness.val() || '');
        }

        function refreshAreaDetails() {
            const isDistributor = ['Provincial Distributor', 'Area Distributor'].includes(roleFilter.val());
            const $rows = projectRows.find('.project-row');
            $('#awardedAreaHelp').text(isDistributor
                ? 'Add the business details and supporting offer sheet for each area.'
                : 'Select the awarded areas and joining dates for this user.');
            $('#awardedAreaCount').text($rows.length);
            $('#awardedAreaTitle').text(isNewUserProvinceAward() ? 'Awarded Provinces' : 'Awarded Areas');
            $('#awardedAreaAddLabel').text(isNewUserProvinceAward() ? 'Add province' : 'Add area');
            if (isNewUserProvinceAward()) $('#awardedAreaHelp').text('Add business details and an offer sheet for each whole-province award.');
            $rows.each(function (index) {
                const $row = $(this);
                $row.find('.area-row-number').text(index + 1);
                $row.find('.remove-row').prop('disabled', $rows.length === 1);
                $row.find('[data-area-field]').each(function () {
                    const field = $(this).data('area-field');
                    const id = 'new_user_' + field + '_' + $row.attr('data-area-row-key');
                    $(this).attr({ name: field + '[' + index + ']', id: id });
                    $row.find('[data-label-for="' + field + '"]').attr('for', id);
                });
                $row.find('.area-distributor-detail').toggle(isDistributor).find('input, select').prop('disabled', !isDistributor);
                $row.find('[data-area-field="area_business_name"]').prop('required', isDistributor);
                syncAreaBusinessName($row);
                syncAreaNatureOfBusiness($row);
                syncNewUserAwardMode($row);
            });
        }

        projectRows.on('change', 'select.area_name', function () { updateAwardedAreaOptions(roleFilter.val()); });
        projectRows.on('change', '[data-area-field="area_same_business_name"]', function () {
            const $row = $(this).closest('.project-row');
            const $name = $row.find('[data-area-field="area_business_name"]');
            if (this.checked) $name.data('custom-business-name', $name.val());
            else $name.val($name.data('custom-business-name') || '');
            syncAreaBusinessName($row);
            if (!this.checked) $name.trigger('focus');
        });
        businessName.on('input change', function () {
            projectRows.find('.project-row').each(function () { syncAreaBusinessName($(this)); });
        });
        projectRows.on('change', '[data-area-field="area_same_nature_of_business"]', function () {
            const $row = $(this).closest('.project-row');
            const $nature = $row.find('[data-area-field="area_nature_of_business"]');
            if (this.checked) $nature.data('custom-nature-of-business', $nature.val());
            else $nature.val($nature.data('custom-nature-of-business') || '');
            syncAreaNatureOfBusiness($row);
            if (!this.checked) $nature.trigger('focus');
        });
        natureOfBusiness.on('change', function () {
            projectRows.find('.project-row').each(function () { syncAreaNatureOfBusiness($(this)); });
        });
        projectRows.on('change', '[data-area-field="area_offer_sheet"]', function () {
            this.setCustomValidity(this.files[0] && this.files[0].size > 10 * 1024 * 1024
                ? 'The offer sheet must be no larger than 10 MB.' : '');
            this.reportValidity();
        });

        $('#addProjectRow').on('click', function (event) {
            event.preventDefault();

            if (projectRowIsBeingAdded) {
                return;
            }

            projectRowIsBeingAdded = true;

            requestAnimationFrame(function () {
                addProjectRow();
                projectRowIsBeingAdded = false;
            });
        });

        projectRows.on('click', '.remove-row', function () {
            if (projectRows.find('.project-row').length <= 1) return;
            const $row = $(this).closest('.project-row');
            $row.find('.select2-hidden-accessible').select2('destroy');
            $row.remove();
            refreshAreaDetails();
            updateAwardedAreaOptions(roleFilter.val());
            refreshNewUserProvinceChoices();
        });

        function refreshProjectVisibility() {

            if (isDistributorPersonnel()) {
                clearProjectAreas();
                return;
            }

            const role = roleFilter.val();
            const canShowAreas = canHaveAwardedAreas(role);
            const hasProjectTag = hasSelectedProjectTag();

            const isDistributor = ['Provincial Distributor', 'Area Distributor'].includes(role);
            if (!canShowAreas || (!isDistributor && !hasProjectTag)) {
                clearProjectAreas();
                return;
            }

            dynamicAreaWrapper.show();

            if (projectRows.find('.project-row').length === 0) {
                addProjectRow();
            }

            projectRows.find('[data-area-field="joining_date"]').prop('required', true);
            refreshAreaDetails();
            toggleProjectAreas();
        }

        function toggleBusinessFields() {

            restorePersonnelFields();

            const selectedRole = roleFilter.val();
            updateBusinessTypeOptions(selectedRole);
            const hasNatureOfBusiness = ['Provincial Distributor', 'Area Distributor'].includes(selectedRole);
            $('.distributor-nature-field').toggle(hasNatureOfBusiness);
            $('#nature_of_business').prop('disabled', !hasNatureOfBusiness).prop('required', hasNatureOfBusiness).trigger('change.select2');

            if (!selectedRole) {
                businessFields.hide();
                attachmentFields.hide();
                adminFields.hide();
                adminOnlyFields.hide();
                adminOnlyEmploymentFields.hide();
                sedpFields.hide();
                nonAdminPersonalFields.show();
                locationFields.show();
                distributorDeliveryFields.hide();
                distributorPersonnelField.hide();
                distributorPersonnelInput.prop('disabled', true).prop('checked', false);
                distributorProfileFields.hide();
                distributorProfileInputs.prop('disabled', true).prop('required', false);
                areaField.hide();

                businessName.prop('required', false);
                businessType.prop('required', false);
                partnerCode.prop('required', false);
                adminRequiredFields.prop('required', false);
                adminLikeRequiredFields.prop('required', false);
                adminOnlyRequiredFields.prop('required', false);
                adminDesignationWrapper.show();
                adminDesignationField.prop('disabled', false).prop('required', false).val('');
                sedpDesignationWrapper.hide();
                sedpDesignationField.prop('disabled', true).prop('required', false).val(null).trigger('change');
                nonAdminPersonalInputs.prop('disabled', false);
                locationInputs.prop('disabled', false);
                distributorDeliveryRequiredFields.prop('required', false);
                areaSelect.prop('required', false);
                attachment.prop('required', false);

                partnerCode.val('');
                $('input[name="warehouse"]').prop('checked', false);
                approvalTypeInputs.prop('checked', false).prop('disabled', true);
                approvalTypePanel.removeClass('is-invalid');
                approvalTypeFeedback.removeClass('d-block');
                clearSedpCenters();
                mfiTypeSelect.prop('disabled', true).prop('required', false).val('').trigger('change');
                refreshMfiCenters();
                $('#delivery_address').val('').prop('readonly', false);
                $('#same_as_address').prop('checked', false);
                $('#same_as_delivery_address').prop('checked', false);
                syncPersonnelAssignment();
                return;
            }

            const isAdmin = selectedRole === 'Admin';
            const isSedp = ['MFI', 'Cooperative'].includes(selectedRole);
            const isAdminLike = isAdmin || isSedp;
            const isProvincialDistributor = selectedRole === 'Provincial Distributor';
            const isAreaDistributor = selectedRole === 'Area Distributor';
            const isDistributorRole = ['Provincial Distributor', 'Area Distributor'].includes(selectedRole);
            const canShowAreas = canHaveAwardedAreas(selectedRole);
            const needsDeliveryAddress = isProvincialDistributor || isAreaDistributor;

            updateAwardedAreaOptions(selectedRole);

            businessFields.toggle(!isAdminLike);
            projectTagFields.toggle(canShowAreas);
            attachmentFields.toggle(isProvincialDistributor || isAreaDistributor);
            adminFields.toggle(isAdminLike);
            adminOnlyFields.toggle(isAdmin);
            approvalTypeInputs.prop('disabled', !isAdmin);
            if (!isAdmin) {
                approvalTypePanel.removeClass('is-invalid');
                approvalTypeFeedback.removeClass('d-block');
            }
            adminOnlyEmploymentFields.toggle(isAdmin);
            sedpFields.toggle(isSedp);
            mfiTypeSelect.prop('disabled', !isSedp).prop('required', isSedp);
            if (isSedp) refreshMfiCenters();
            if (isSedp && typeof window.ensureSedpCenterSelect2 === 'function') {
                setTimeout(window.ensureSedpCenterSelect2, 0);
            }
            nonAdminPersonalFields.toggle(!isAdminLike);
            locationFields.toggle(!isAdminLike);
            distributorDeliveryFields.toggle(needsDeliveryAddress);
            distributorPersonnelField.toggle(isDistributorRole);
            distributorPersonnelInput.prop('disabled', !isDistributorRole);
            if (!isDistributorRole) {
                distributorPersonnelInput.prop('checked', false);
            }
            distributorProfileFields.toggle(needsDeliveryAddress);
            distributorProfileInputs.prop('disabled', !needsDeliveryAddress);
            $('input[name="has_service_vehicle"]').prop('required', needsDeliveryAddress);
            $('#business_years_operation').prop('required', needsDeliveryAddress);
            if (!needsDeliveryAddress) {
                $('input[name="has_service_vehicle"]').prop('checked', false);
                $('#business_years_operation').val('');
                $('#contract_attachments').val('');
            }
            areaField.toggle(canShowAreas);

            businessName.prop('required', !isAdminLike);
            businessType.prop('required', !isAdminLike);
            partnerCode.prop('required', !isAdminLike);
            adminRequiredFields.prop('required', false);
            adminLikeRequiredFields.prop('required', isAdminLike);
            adminOnlyRequiredFields.prop('required', isAdmin);
            adminDesignationWrapper.toggle(isAdmin);
            sedpDesignationWrapper.toggle(isSedp);
            adminDesignationField.prop('disabled', !isAdmin).prop('required', isAdmin);
            sedpDesignationField.prop('disabled', !isSedp).prop('required', isSedp);
            nonAdminPersonalInputs.prop('disabled', isAdminLike);
            locationInputs.prop('disabled', isAdminLike);
            distributorDeliveryRequiredFields.prop('required', needsDeliveryAddress);

            if (isSedp && typeof initSelect2 === 'function') {
                initSelect2(sedpDesignationField.parent());
            }

            areaSelect.prop('required', canShowAreas);
            areaSelect.prop('disabled', !canShowAreas);

            attachment.prop('required', isProvincialDistributor || isAreaDistributor);

            if (!canShowAreas) {
                $('input[name="type[]"]').prop('checked', false);
                areaSelect.val(null).trigger('change');
                clearProjectAreas();
            }

            if (!isAdminLike) {
                $('input[name="warehouse"]').prop('checked', false);
                approvalTypeInputs.prop('checked', false).prop('disabled', true);
                $('#same_as_address').prop('checked', false);
                adminRequiredFields.val('');
                adminDesignationField.val('');
                sedpDesignationField.val(null).trigger('change');
                clearSedpCenters();
            } else {
                nonAdminPersonalInputs.filter(':not([type="hidden"])').val('');
                locationInputs.filter(':not([type="hidden"])').val('');
                if (!isAdmin) {
                    $('input[name="warehouse"]').prop('checked', false);
                    approvalTypeInputs.prop('checked', false).prop('disabled', true);
                    adminOnlyRequiredFields.val('');
                    adminDesignationField.val('');
                }
                if (!isSedp) {
                    sedpDesignationField.val(null).trigger('change');
                    clearSedpCenters();
                    mfiTypeSelect.val('').trigger('change');
                    refreshMfiCenters();
                }
                if (typeof toggleContactRequired === 'function') {
                    toggleContactRequired();
                }
            }

            if (!needsDeliveryAddress) {
                $('#delivery_address').val('').prop('readonly', false);
                $('#same_as_delivery_address').prop('checked', false);
            }

            syncPersonnelAssignment();
            generatePartnerCode();
        }

        function generatePartnerCode() {

            const role = roleFilter.val();
            const requestId = ++partnerCodeRequestId;
            partnerCode.val('');

            if (!role || ['Admin', 'MFI', 'Cooperative'].includes(role) || isDistributorPersonnel()) {
                partnerCode.val('');
                return;
            }

            $.ajax({
                url: "{{ route('generate.partner.code') }}",
                type: "POST",
                data: {
                    role: role,
                    _token: "{{ csrf_token() }}"
                },
                success: function (res) {
                    if (requestId !== partnerCodeRequestId || roleFilter.val() !== role) return;
                    partnerCode.val(res.success ? res.code : '');
                },
                error: function () {
                    if (requestId !== partnerCodeRequestId || roleFilter.val() !== role) return;
                    partnerCode.val('');
                }
            });
        }

        roleFilter.on('change', function () {
            toggleBusinessFields();
            refreshProjectVisibility();
        });

        $(document).on('change', 'input[name="type[]"]', function () {
            toggleBusinessFields();
            refreshProjectVisibility();
            toggleProjectAreas();
        });

        $('#new_users').on('shown.bs.modal', function () {
            toggleBusinessFields();
            refreshProjectVisibility();
        });

        toggleBusinessFields();
        refreshProjectVisibility();
        toggleProjectAreas();
        

    });
</script>
@endsection
