@extends('layouts.header')

@section('css')
<link rel="stylesheet" href="{{ asset('design/vendors/datatables.net-bs4/dataTables.bootstrap4.css') }}">
<style>
    .areas-page { display: grid; gap: 20px; min-width: 0; color: #253b53; }
    .areas-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
    .areas-title { margin: 0; color: #122e49; font-size: clamp(22px, 2vw, 28px); font-weight: 800; letter-spacing: -.02em; }
    .areas-copy { margin: 5px 0 0; color: #64748b; font-size: 13px; line-height: 1.6; }
    .areas-head > .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; flex-shrink: 0; min-height: 42px; padding: 10px 16px; border-radius: 8px; font-size: 13px; font-weight: 700; }
    .areas-panel { min-width: 0; overflow: hidden; background: #fff; border: 1px solid #e1e9f0; border-radius: 12px; box-shadow: 0 4px 18px rgba(15, 42, 65, .04); }
    .areas-panel-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 20px; border-bottom: 1px solid #e8eef4; }
    .areas-panel-title { margin: 0; color: #193650; font-size: 16px; font-weight: 750; }
    .areas-panel-head p { margin: 4px 0 0; color: #64748b; font-size: 12px; }
    .area-badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 9px; border-radius: 6px; background: #edf6fc; color: #17628f; font-size: 12px; font-weight: 650; white-space: nowrap; }
    .area-badge.is-unassigned { background: #f2f5f8; color: #68798a; }
    .areas-table-scroll { width: 100%; overflow-x: auto; }
    .areas-table { width: 100% !important; table-layout: fixed; margin: 0 !important; }
    .areas-table th { padding: 13px 20px; color: #61758a; font-size: 10px; font-weight: 750; letter-spacing: .05em; text-transform: uppercase; background: #f6f9fc; border-bottom: 1px solid #e1e9f0 !important; vertical-align: middle; }
    .areas-table th:nth-child(1) { width: 25%; }
    .areas-table th:nth-child(2) { width: auto; }
    .areas-table th:nth-child(3) { width: 140px; }
    .areas-table th:nth-child(4) { width: 124px; }
    .areas-table th:nth-child(5) { width: 118px; }
    .areas-table td { padding: 18px 20px; color: #334b63; font-size: 13px; border-bottom: 1px solid #edf2f6; vertical-align: top; overflow-wrap: anywhere; }
    .areas-table tbody tr:hover { background: #fcfdff; }
    .area-name { margin: 0; color: #193b5b; font-size: 13px; font-weight: 750; line-height: 1.6; }
    .area-meta { display: block; margin-top: 5px; color: #728396; font-size: 12px; line-height: 1.5; }
    .area-created { white-space: nowrap; font-size: 12px; color: #64748b; }
    .coverage-cities { color: #344d65; font-weight: 600; line-height: 1.6; }
    .coverage-details { margin-top: 8px; }
    .coverage-details > summary { display: inline-flex; align-items: center; gap: 6px; min-height: 30px; padding: 3px 0; color: #0d6aab; font-size: 12px; font-weight: 650; list-style: none; cursor: pointer; }
    .coverage-details > summary::-webkit-details-marker { display: none; }
    .coverage-chevron { transition: transform .15s ease; }
    .coverage-details[open] .coverage-chevron { transform: rotate(180deg); }
    .coverage-details > summary:hover { color: #084e80; text-decoration: underline; }
    .coverage-details > summary:focus-visible { outline: 3px solid #bfdef8; outline-offset: 3px; border-radius: 3px; }
    .coverage-locations { max-height: 280px; max-height: min(280px, 50dvh); overflow-y: auto; overscroll-behavior: contain; margin-top: 8px; padding: 14px; background: #f8fbfd; border: 1px solid #e1eaf2; border-radius: 8px; scrollbar-width: thin; }
    .coverage-locations:focus-visible { outline: 3px solid #bfdef8; }
    .coverage-group + .coverage-group { margin-top: 14px; padding-top: 14px; border-top: 1px solid #e1eaf2; }
    .coverage-group-title { margin: 0; font-size: 12px; color: #234763; font-weight: 750; }
    .coverage-group .area-meta { margin: 3px 0 9px; font-size: 11px; }
    .coverage-barangays { display: flex; flex-wrap: wrap; gap: 6px; margin: 0; padding: 0; list-style: none; }
    .location-chip { max-width: 100%; padding: 4px 7px; color: #456077; font-size: 11px; line-height: 1.4; background: #fff; border: 1px solid #e0e8f0; border-radius: 5px; }
    .area-actions { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 6px; }
    .area-actions form { margin: 0; }
    .area-icon-btn { width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center; padding: 0; border-radius: 8px; }
    .areas-table-tools, .areas-table-footer { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; padding: 16px 20px; }
    .areas-table-footer { border-top: 1px solid #e8eef4; }
    .areas-panel .dataTables_wrapper .dataTables_length, .areas-panel .dataTables_wrapper .dataTables_filter,
    .areas-panel .dataTables_wrapper .dataTables_info, .areas-panel .dataTables_wrapper .dataTables_paginate { float: none; width: auto; margin: 0; padding: 0; color: #64748b; font-size: 12px; text-align: left; }
    .areas-panel .dataTables_filter label, .areas-panel .dataTables_length label { display: flex; align-items: center; gap: 8px; margin: 0; font-weight: 500; }
    .areas-panel .dataTables_filter input, .areas-panel .dataTables_length select { min-height: 40px; margin: 0; padding: 8px 10px; border: 1px solid #cedde9; border-radius: 7px; color: #29465e; background-color: #fff; font-size: 13px; }
    .areas-panel .dataTables_filter input { width: 260px; max-width: 100%; }
    .areas-panel .dataTables_length select { width: 76px; padding-right: 24px; }
    .areas-panel input:focus-visible, .areas-panel select:focus-visible { border-color: #489bd2; outline: 3px solid #e4f2fc; }
    .areas-panel .dataTables_paginate .pagination { display: flex; flex-wrap: wrap; align-items: center; gap: 4px; margin: 0; padding: 0; list-style: none; }
    .areas-panel .dataTables_paginate .paginate_button { display: inline-flex; margin: 0; padding: 0; border: 0 !important; background: transparent !important; }
    .areas-panel .dataTables_paginate .page-link { display: inline-flex; align-items: center; justify-content: center; min-width: 36px; min-height: 36px; padding: 7px 10px; color: #526b82; background: #f4f8fc; border: 0; border-radius: 7px; font-size: 12px; box-shadow: none; }
    .areas-panel .dataTables_paginate .active .page-link { color: #fff; background: #116da6; }
    .areas-panel .dataTables_paginate .disabled .page-link { opacity: .5; }
    .areas-panel .dataTables_paginate .page-link:hover { background: #e5f1fa; color: #0b5c91; }
    .areas-panel .dataTables_wrapper .dataTables_paginate { display: flex; align-items: center; flex-wrap: wrap; gap: 4px; }
    .areas-panel .dataTables_paginate > span { display: inline-flex; flex-wrap: wrap; gap: 4px; }
    .areas-panel .dataTables_paginate a.paginate_button { align-items: center; justify-content: center; min-width: 36px; min-height: 36px; padding: 7px 10px; color: #526b82 !important; background: #f4f8fc !important; border-radius: 7px; font-size: 12px; text-decoration: none; cursor: pointer; }
    .areas-panel .dataTables_paginate a.paginate_button.current { color: #fff !important; background: #116da6 !important; }
    .areas-panel .dataTables_paginate a.paginate_button.disabled { opacity: .5; cursor: default; }
    .areas-panel .dataTables_paginate a.paginate_button:not(.disabled):not(.current):hover { color: #0b5c91 !important; background: #e5f1fa !important; }
    .areas-panel .dataTables_empty { padding: 40px 20px; color: #728396; text-align: center; }
    .area-modal { --area-modal-space: 24px; color: #29445d; }
    .area-modal .modal-dialog.modal-dialog-scrollable { width: calc(100% - var(--area-modal-space) * 2); max-width: 860px; height: min(780px, calc(100vh - var(--area-modal-space) * 2)); height: min(780px, calc(100dvh - var(--area-modal-space) * 2)); margin: var(--area-modal-space) auto; }
    .area-modal .modal-content { display: flex; flex-direction: column; height: 100%; max-height: 100%; min-width: 0; overflow: hidden; border: 1px solid #dfe8f0; border-radius: 14px; box-shadow: 0 24px 70px rgba(15, 42, 65, .2); }
    .area-modal .modal-content > form { display: flex; flex: 1 1 auto; flex-direction: column; min-height: 0; min-width: 0; overflow: hidden; }
    .area-modal .modal-header { flex: 0 0 auto; align-items: flex-start; justify-content: space-between; gap: 16px; padding: 22px 24px; background: #fff; border-bottom: 1px solid #e5edf4; }
    .area-modal-title { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .area-modal-icon { width: 42px; height: 42px; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 42px; color: #096aa8; background: #edf6fd; border-radius: 10px; font-size: 20px; }
    .area-modal .modal-title { margin: 0; color: #153650; font-size: 19px; font-weight: 750; }
    .area-modal-subtitle { margin: 5px 0 0; color: #6a7e91; font-size: 12px; line-height: 1.5; }
    .area-modal .modal-header .btn-close { flex: 0 0 auto; width: 36px; height: 36px; margin: 0; padding: 0; border: 1px solid #e0e8f0; border-radius: 8px; background-size: 11px; opacity: .65; }
    .area-modal .modal-body { flex: 1 1 0; min-height: 0; min-width: 0; padding: 24px; overflow-y: auto; overscroll-behavior: contain; -webkit-overflow-scrolling: touch; background: #fff; scrollbar-gutter: stable; }
    .area-modal .modal-footer { display: flex; flex: 0 0 auto; justify-content: space-between; gap: 12px; padding: 16px 24px; background: #fff; border-top: 1px solid #e5edf4; }
    .area-modal .modal-footer > * { margin: 0; }
    .area-modal-footer-note { color: #728396; font-size: 12px; }
    .area-modal-actions { display: flex; align-items: center; gap: 8px; }
    .area-modal .btn { min-height: 40px; padding: 9px 14px; border-radius: 8px; font-size: 12px; font-weight: 650; }
    .area-modal .btn-light { color: #486278; background: #f4f7fa; border-color: #e0e8f0; }
    .area-modal .form-label { display: block; margin-bottom: 7px; color: #365269; font-size: 12px; font-weight: 650; }
    .area-modal .form-control { width: 100%; min-width: 0; height: 44px; padding: 10px 12px; color: #29445d; background-color: #fff; border: 1px solid #cdddea; border-radius: 7px; font-size: 13px; }
    .area-modal select.form-control { padding-right: 30px; text-overflow: ellipsis; }
    .area-modal .form-control:disabled { color: #8b9aa8; background-color: #f4f7fa; }
    .area-modal .form-control:focus { border-color: #489bd0; box-shadow: 0 0 0 3px #e9f4fc; }
    .area-name-field { margin-bottom: 24px; }
    .area-field-help { margin: 7px 0 0; color: #728396; font-size: 12px; line-height: 1.5; }
    .coverage-section-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
    .coverage-section-head h6 { display: flex; align-items: center; gap: 8px; margin: 0; color: #26465f; font-size: 14px; font-weight: 700; }
    .coverage-section-head .add-coverage { flex: 0 0 auto; }
    .coverage-count { display: inline-flex; align-items: center; justify-content: center; min-width: 24px; height: 24px; padding: 0 6px; color: #176aa4; background: #eaf4fc; border-radius: 6px; font-size: 11px; font-weight: 700; font-variant-numeric: tabular-nums; }
    .coverage-entries { display: grid; gap: 14px; }
    .coverage-entry { min-width: 0; padding: 16px; background: #f8fbfd; border: 1px solid #e0e9f1; border-radius: 9px; }
    .coverage-entry-title { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; color: #416078; font-size: 12px; font-weight: 650; }
    .coverage-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .coverage-grid > div { min-width: 0; }
    .area-modal .remove-coverage { display: inline-flex; align-items: center; justify-content: center; gap: 5px; min-height: 30px; padding: 4px 8px; color: #b35050; font-size: 11px; font-weight: 600; background: transparent; border: 0; border-radius: 5px; }
    .area-modal .remove-coverage:hover { color: #ab2929; background: #fff0f0; }
    .area-modal .remove-coverage:focus-visible { outline: 3px solid #f7dada; }
    @media (max-width: 767.98px) {
        .area-modal { --area-modal-space: 12px; }
        .area-modal .modal-header { padding: 18px; }
        .area-modal .modal-body { padding: 18px; }
        .area-modal .modal-footer { padding: 14px 18px; }
        .area-modal-footer-note { display: none; }
        .area-modal-actions { width: 100%; justify-content: flex-end; }
    }
    @media (max-width: 575.98px) {
        .area-modal { --area-modal-space: 8px; }
        .area-modal .modal-header, .area-modal .modal-body { padding: 16px; }
        .area-modal-title { align-items: flex-start; gap: 10px; }
        .area-modal-icon { width: 36px; height: 36px; flex-basis: 36px; font-size: 18px; }
        .area-modal .modal-title { font-size: 17px; }
        .area-modal .modal-header .btn-close { width: 32px; height: 32px; }
        .area-name-field { margin-bottom: 20px; }
        .coverage-section-head { align-items: stretch; flex-direction: column; }
        .coverage-section-head .add-coverage { width: 100%; }
        .coverage-grid { grid-template-columns: minmax(0, 1fr); gap: 12px; }
        .coverage-entry { padding: 14px; }
        .area-modal .modal-footer { padding: 12px 16px max(12px, env(safe-area-inset-bottom)); }
        .area-modal-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .area-modal-actions .btn { width: 100%; min-height: 44px; padding: 10px; }
    }
    @media (max-height: 500px) and (min-width: 576px) {
        .area-modal { --area-modal-space: 8px; }
        .area-modal .modal-header, .area-modal .modal-footer { padding: 12px 18px; }
        .area-modal .modal-body { padding: 16px 18px; }
    }
    @media (max-width: 1199.98px) {
        .areas-table, .areas-table tbody { display: block; width: 100%; }
        .areas-table thead { position: absolute; width: 1px; height: 1px; padding: 0; overflow: hidden; clip-path: inset(50%); }
        .areas-table tbody tr { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 20px; margin: 0 20px 14px; padding: 18px; border: 1px solid #e1e9f0; border-radius: 9px; }
        .areas-table td { display: block; width: auto !important; min-width: 0; padding: 0; border: 0; }
        .areas-table td::before { display: block; margin-bottom: 5px; color: #728396; font-size: 10px; font-weight: 650; letter-spacing: .04em; text-transform: uppercase; content: attr(data-label); }
        .areas-table td[data-label="Area name"], .areas-table td[data-label="Geographic coverage"], .areas-table td[data-label="Actions"] { grid-column: 1 / -1; }
        .areas-table td[data-label="Area name"]::before, .areas-table td[data-label="Actions"]::before { display: none; }
        .area-name { font-size: 15px; }
        .areas-table td[data-label="Actions"] { border-top: 1px solid #edf2f6; padding-top: 12px; }
        .area-icon-btn { width: 40px; height: 40px; }
        .areas-table .dataTables_empty { grid-column: 1 / -1; padding: 20px 0; }
    }
    @media (max-width: 575.98px) {
        .areas-page { gap: 16px; }
        .areas-head { align-items: stretch; flex-direction: column; gap: 12px; }
        .areas-panel-head, .areas-table-tools, .areas-table-footer { padding: 16px; }
        .areas-panel-head { align-items: flex-start; }
        .areas-panel-head p { max-width: 190px; line-height: 1.5; }
        .areas-table-tools, .areas-table-footer { align-items: stretch; flex-direction: column; gap: 12px; }
        .areas-panel .dataTables_filter label { display: grid; grid-template-columns: 1fr; gap: 6px; }
        .areas-panel .dataTables_filter input { width: 100%; }
        .areas-panel .dataTables_paginate .pagination { justify-content: center; gap: 3px; }
        .areas-panel .dataTables_wrapper .dataTables_paginate { justify-content: center; }
        .areas-panel .dataTables_info { text-align: center; }
        .areas-panel .dataTables_paginate .page-link { min-width: 32px; padding: 7px 8px; }
        .areas-panel .dataTables_paginate a.paginate_button { min-width: 32px; padding: 7px 8px; }
        .areas-table tbody tr { margin: 0 12px 12px; padding: 14px; gap: 14px 10px; }
        .area-badge { font-size: 11px; }
    }
</style>
@endsection

@section('content')
<div class="areas-page">
    <div class="areas-head">
        <div>
            <h4 class="areas-title">Areas</h4>
            <p class="areas-copy">Manage service coverage by region, province, city or municipality, and barangay.</p>
        </div>
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#areaCreateModal">
            <i class="bi bi-plus-lg"></i> Add Area
        </button>
    </div>

    @if($errors->any())
        <div class="alert alert-danger mb-0">
            <strong>Please check the form.</strong>
            <div>{{ $errors->first() }}</div>
        </div>
    @endif
    @if(session('success'))
        <div class="alert alert-success mb-0">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger mb-0">{{ session('error') }}</div>
    @endif

    <div class="areas-panel">
        <div class="areas-panel-head">
            <div>
                <h5 class="areas-panel-title">Area list</h5>
                <p>Browse service areas and their geographic coverage.</p>
            </div>
            <span class="area-badge">{{ number_format($areas->count()) }} {{ $areas->count() === 1 ? 'area' : 'areas' }}</span>
        </div>

        <table id="areasTable" class="table areas-table" aria-label="Service areas" style="width:100%">
            <thead>
                <tr>
                    <th scope="col">Area Name</th>
                    <th scope="col">Geographic Coverage</th>
                    <th scope="col">Distributors</th>
                    <th scope="col">Created</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($areas as $area)
                    @php
                        $coverageSearch = $area->geographicCoverages->map(function ($coverage) {
                            return implode(' ', [$coverage->region, $coverage->province, $coverage->city_municipality, $coverage->barangay]);
                        })->implode(' ');
                    @endphp
                    <tr>
                        <td data-label="Area name">
                            <div class="area-name">{{ $area->name }}</div>
                        </td>
                        <td data-label="Geographic coverage" data-search="{{ $coverageSearch }}" data-order="{{ $coverageSearch }}">
                            @include('areas.partials.coverage', ['area' => $area])
                        </td>
                        <td data-label="Distributors" data-order="{{ $area->assigned_distributors_count ?? 0 }}">
                            <span class="area-badge {{ empty($area->assigned_distributors_count) ? 'is-unassigned' : '' }}">
                                <i class="bi bi-people" aria-hidden="true"></i>
                                {{ number_format($area->assigned_distributors_count ?? 0) }} assigned
                            </span>
                        </td>
                        <td data-label="Created" data-order="{{ $area->created_at ? $area->created_at->timestamp : 0 }}">
                            <span class="area-created">{{ $area->created_at ? $area->created_at->format('M d, Y') : 'N/A' }}</span>
                        </td>
                        <td data-label="Actions">
                            <div class="area-actions">
                                <button type="button" class="btn btn-sm btn-outline-primary area-icon-btn" data-bs-toggle="modal" data-bs-target="#areaEditModal{{ $area->id }}" title="Edit area" aria-label="Edit {{ $area->name }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form action="{{ route('areas.destroy', $area->id) }}" method="POST" onsubmit="return confirm('Delete this area?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger area-icon-btn" type="submit" title="Delete area" aria-label="Delete {{ $area->name }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

    </div>
</div>

<div class="modal fade area-modal" id="areaCreateModal" tabindex="-1" aria-labelledby="areaCreateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form action="{{ route('areas.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <div class="area-modal-title">
                        <span class="area-modal-icon"><i class="bi bi-map"></i></span>
                        <div>
                            <h5 class="modal-title" id="areaCreateModalLabel">Add Area</h5>
                            <p class="area-modal-subtitle">Set the area name and the locations it serves.</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="area-name-field">
                        <label class="form-label" for="areaCreateName">Area Name <span class="text-danger">*</span></label>
                        <input type="text" id="areaCreateName" name="name" class="form-control" value="{{ old('name') }}" maxlength="255" placeholder="e.g. Davao City North" aria-describedby="areaCreateNameHelp" data-uppercase required>
                        <p class="area-field-help" id="areaCreateNameHelp">Use a unique name for this service area.</p>
                    </div>
                    <div class="coverage-section-head">
                        <div>
                            <h6>Geographic coverage <span class="coverage-count">{{ count(old('coverages', [[]])) }}</span></h6>
                            <p class="area-field-help">Add a location for each barangay this area serves.</p>
                        </div>
                        <button type="button" class="btn btn-outline-primary add-coverage" data-target="#coverageEntries"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add location</button>
                    </div>
                    <div id="coverageEntries" class="coverage-entries" data-prefix="coverages">
                        @foreach(old('coverages', [['region' => '', 'province' => '', 'city_municipality' => '', 'barangay' => '']]) as $index => $entry)
                            @include('areas.partials.coverage-entry', ['entry' => $entry, 'index' => $index, 'idPrefix' => 'coverageEntries'])
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer">
                    <span class="area-modal-footer-note">Fields marked * are required.</span>
                    <div class="area-modal-actions">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Area</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@foreach($areas as $area)
    <div class="modal fade area-modal" id="areaEditModal{{ $area->id }}" tabindex="-1" aria-labelledby="areaEditModal{{ $area->id }}Label" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form action="{{ route('areas.update', $area->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <div class="area-modal-title">
                            <span class="area-modal-icon"><i class="bi bi-map"></i></span>
                            <div>
                                <h5 class="modal-title" id="areaEditModal{{ $area->id }}Label">Edit Area</h5>
                                <p class="area-modal-subtitle">Update the area name and the locations it serves.</p>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="area-name-field">
                            <label class="form-label" for="areaEditName{{ $area->id }}">Area Name <span class="text-danger">*</span></label>
                            <input type="text" id="areaEditName{{ $area->id }}" name="name" class="form-control" value="{{ old('name', $area->name) }}" maxlength="255" aria-describedby="areaEditNameHelp{{ $area->id }}" data-uppercase required>
                            <p class="area-field-help" id="areaEditNameHelp{{ $area->id }}">Renaming also updates matching distributor and dealer assignments.</p>
                        </div>
                        <div class="coverage-section-head">
                            <div>
                                <h6>Geographic coverage <span class="coverage-count">{{ $area->geographicCoverages->count() }}</span></h6>
                                <p class="area-field-help">Add a location for each barangay this area serves.</p>
                            </div>
                            <button type="button" class="btn btn-outline-primary add-coverage" data-target="#editCoverageEntries{{ $area->id }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add location</button>
                        </div>
                        <div id="editCoverageEntries{{ $area->id }}" class="coverage-entries" data-prefix="coverages">
                            @foreach($area->geographicCoverages as $index => $coverage)
                                @include('areas.partials.coverage-entry', ['entry' => $coverage, 'index' => $index, 'idPrefix' => 'editCoverageEntries'.$area->id])
                            @endforeach
                        </div>
                    </div>
                    <div class="modal-footer">
                        <span class="area-modal-footer-note">Fields marked * are required.</span>
                        <div class="area-modal-actions">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update Area</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
<template id="areaCoverageEntryTemplate">
    @include('areas.partials.coverage-entry', ['entry' => [], 'index' => 0, 'idPrefix' => 'newCoverageEntry'])
</template>
@endsection

@section('javascript')
<script>
    $(document).ready(async function () {
        function coverageEntry() {
            return document.getElementById('areaCoverageEntryTemplate').innerHTML;
        }

        function numberCoverageEntries($container) {
            var prefix = $container.data('prefix');
            $container.find('.coverage-entry').each(function (index) {
                $(this).attr('aria-label', 'Coverage location ' + (index + 1));
                $(this).find('.coverage-number').text(index + 1);
                $(this).find('.remove-coverage').attr('aria-label', 'Remove location ' + (index + 1));
                $(this).find('select').each(function () {
                    this.name = this.name.replace(/^[^\[]+\[\d+\]/, prefix + '[' + index + ']');
                    this.id = $container.attr('id') + '-' + index + '-' + this.name.match(/\[([^\]]+)\]$/)[1];
                    $(this).siblings('label').attr('for', this.id);
                });
            });
            $container.closest('.area-modal').find('.coverage-count').text($container.find('.coverage-entry').length);
        }

        function normaliseLocation(value) {
            return String(value || '').replace(/\s+/g, ' ').trim().replace(/^(city|municipality)\s+of\s+/i, '').toLowerCase();
        }

        function isNcr(region) {
            region = String(region || '').toLowerCase();
            return region.indexOf('ncr') !== -1 || region.indexOf('national capital') !== -1;
        }

        function setOptions($select, placeholder, items) {
            $select.empty().append($('<option>', { value: '', text: placeholder }));
            (items || []).forEach(function (item) {
                $select.append($('<option>', { value: item.name, text: item.name }));
            });
        }

        function selectSavedValue($select, value) {
            if (!value) return false;
            var expected = normaliseLocation(value);
            var match = $select.find('option').filter(function () {
                return normaliseLocation(this.value) === expected || normaliseLocation($(this).text()) === expected;
            }).first();
            if (!match.length) {
                $select.append($('<option>', { value: value, text: value }));
                match = $select.find('option:last');
            }
            $select.val(match.val());
            return true;
        }

        function resetAfterRegion($entry) {
            setOptions($entry.find('.area-province').prop('disabled', true), 'Select region first');
            setOptions($entry.find('.area-city').prop('disabled', true), 'Select province first');
            setOptions($entry.find('.area-barangay').prop('disabled', true), 'Select city first');
        }

        function loadBarangays($entry, restore) {
            var $barangay = $entry.find('.area-barangay').prop('disabled', true);
            var city = $entry.find('.area-city').val();
            setOptions($barangay, city ? 'Loading barangays...' : 'Select city first');
            if (!city) return;
            $.get('/api/cities/' + encodeURIComponent(city) + '/barangays')
                .done(function (data) {
                    setOptions($barangay, 'Select barangay', data);
                    $barangay.prop('disabled', false);
                    if (restore) selectSavedValue($barangay, $barangay.attr('data-selected'));
                })
                .fail(function () { setOptions($barangay, 'Unable to load barangays'); });
        }

        function loadCities($entry, restore, ncr) {
            var $city = $entry.find('.area-city').prop('disabled', true);
            setOptions($city, 'Loading cities/municipalities...');
            setOptions($entry.find('.area-barangay').prop('disabled', true), 'Select city first');
            var source = ncr
                ? '/api/regions/' + encodeURIComponent($entry.find('.area-region').val()) + '/cities-municipalities'
                : '/api/provinces/' + encodeURIComponent($entry.find('.area-province').val()) + '/cities';
            $.get(source)
                .done(function (data) {
                    setOptions($city, 'Select city/municipality', data);
                    $city.prop('disabled', false);
                    if (restore && selectSavedValue($city, $city.attr('data-selected'))) loadBarangays($entry, true);
                })
                .fail(function () { setOptions($city, 'Unable to load cities/municipalities'); });
        }

        function loadProvinces($entry, restore) {
            var region = $entry.find('.area-region').val();
            resetAfterRegion($entry);
            if (!region) return;
            if (isNcr(region)) {
                var $province = $entry.find('.area-province');
                setOptions($province, 'Select province', [{ name: 'Metro Manila' }]);
                $province.val('Metro Manila').prop('disabled', false);
                loadCities($entry, restore, true);
                return;
            }
            var $province = $entry.find('.area-province');
            setOptions($province, 'Loading provinces...');
            $.get('/api/regions/' + encodeURIComponent(region) + '/provinces')
                .done(function (data) {
                    setOptions($province, 'Select province', data);
                    $province.prop('disabled', false);
                    if (restore && selectSavedValue($province, $province.attr('data-selected'))) loadCities($entry, true, false);
                })
                .fail(function () { setOptions($province, 'Unable to load provinces'); });
        }

        function initialiseCoverageEntry($entry) {
            var $region = $entry.find('.area-region');
            $.get('/api/regions')
                .done(function (data) {
                    setOptions($region, 'Select region', data);
                    if (selectSavedValue($region, $region.attr('data-selected'))) loadProvinces($entry, true);
                })
                .fail(function () { setOptions($region, 'Unable to load regions'); });
        }

        $('.area-modal').on('change', '.area-region', function () {
            loadProvinces($(this).closest('.coverage-entry, .modal[id^="areaEditModal"]'), false);
        }).on('change', '.area-province', function () {
            var $entry = $(this).closest('.coverage-entry, .modal[id^="areaEditModal"]');
            if (!isNcr($entry.find('.area-region').val())) loadCities($entry, false, false);
        }).on('change', '.area-city', function () {
            loadBarangays($(this).closest('.coverage-entry, .modal[id^="areaEditModal"]'), false);
        });

        $('.modal[id^="areaEditModal"]').on('show.bs.modal', function () {
            var $modal = $(this);
            if (!$modal.data('locationLoaded')) {
                $modal.data('locationLoaded', true);
                var $container = $modal.find('.coverage-entries');
                if (!$container.find('.coverage-entry').length) {
                    $container.append(coverageEntry());
                }
                numberCoverageEntries($container);
                $modal.find('.coverage-entry').each(function () { initialiseCoverageEntry($(this)); });
            }
        });
        $('.coverage-entries').each(function () { numberCoverageEntries($(this)); });
        $('#coverageEntries .coverage-entry').each(function () { initialiseCoverageEntry($(this)); });

        $('.add-coverage').on('click', function () {
            var $container = $($(this).data('target'));
            $container.append(coverageEntry());
            numberCoverageEntries($container);
            var $entry = $container.find('.coverage-entry:last');
            initialiseCoverageEntry($entry);
            $entry.find('.area-region').trigger('focus');
        });

        $('.area-modal').on('click', '.remove-coverage', function () {
            var $container = $(this).closest('.coverage-entries');
            var entries = $container.find('.coverage-entry');
            if (entries.length === 1) {
                entries.find('select').val('');
                resetAfterRegion(entries.first());
                return;
            }
            $(this).closest('.coverage-entry').remove();
            numberCoverageEntries($container);
        });

        @if($errors->any())
            new bootstrap.Modal(document.getElementById('areaCreateModal')).show();
        @endif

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
            if ($.fn && $.fn.DataTable) {
                return true;
            }

            var dataTableSources = [
                "{{ asset('design/assets/libs/datatables.net/js/jquery.dataTables.min.js') }}",
                "{{ asset('design/vendors/datatables.net/jquery.dataTables.js') }}",
                "https://cdn.datatables.net/1.10.25/js/jquery.dataTables.min.js"
            ];

            for (var i = 0; i < dataTableSources.length; i++) {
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
                await loadScript("{{ asset('design/vendors/datatables.net-bs4/dataTables.bootstrap4.js') }}");
            } catch (error) {
                console.warn('DataTables Bootstrap styling script did not load. Continuing with core DataTables.');
            }

            return true;
        }

        if (!await ensureDataTables()) {
            console.error('DataTables failed to load from local assets and CDN fallback.');
            return;
        }

        if ($.fn.DataTable.isDataTable('#areasTable')) {
            $('#areasTable').DataTable().destroy();
        }

        $('#areasTable').DataTable({
            dom: '<"areas-table-tools"lf>r<"areas-table-scroll"t><"areas-table-footer"ip>',
            autoWidth: false,
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
            order: [[0, 'asc']],
            columnDefs: [
                { targets: [2, 3], type: 'num' },
                { targets: 4, orderable: false, searchable: false }
            ],
            language: {
                emptyTable: 'No areas found. Add an area to get started.',
                search: 'Search areas',
                searchPlaceholder: 'Area, city, province or barangay',
                lengthMenu: 'Show _MENU_ areas',
                info: 'Showing _START_ to _END_ of _TOTAL_ areas',
                infoEmpty: 'Showing 0 areas',
                zeroRecords: 'No matching areas found'
            }
        });
    });
</script>
@endsection
