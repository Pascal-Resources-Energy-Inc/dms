@extends('layouts.header')

@section('css')
<style>
    .cooperative-page { display: grid; gap: 18px; }
    .cooperative-head { display: flex; align-items: end; justify-content: space-between; gap: 16px; }
    .cooperative-title { margin: 0; color: #101828; font-size: 24px; font-weight: 900; }
    .cooperative-copy { margin: 5px 0 0; color: #667085; font-size: 13px; }
    .cooperative-add-button { min-height: 40px; display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 9px 14px; border: 0; border-radius: 9px; background: linear-gradient(135deg, #0877ca, #075da7); box-shadow: 0 8px 18px rgba(8, 119, 202, .2); font-weight: 800; }

    .cooperative-panel { overflow: hidden; background: #fff; border: 1px solid #e4e7ec; border-radius: 13px; box-shadow: 0 10px 26px rgba(15, 23, 42, .06); }
    .cooperative-panel-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 18px; border-bottom: 1px solid #edf0f5; background: #fcfcfd; }
    .cooperative-table-wrap { overflow-x: auto; }
    .cooperative-table { min-width: 790px; margin: 0; }
    .cooperative-table th { padding: 12px 18px; color: #667085; font-size: 11px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; white-space: nowrap; background: #f8fafc; border-color: #edf0f5; }
    .cooperative-table td { padding: 14px 18px; color: #344054; border-color: #eef1f5; vertical-align: middle; }
    .cooperative-table tbody tr { transition: background-color .18s ease; }
    .cooperative-table tbody tr:hover { background: #fbfdff; }
    .cooperative-name { color: #101828; font-weight: 850; }
    .cooperative-badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 9px; color: #075985; font-size: 11px; font-weight: 800; white-space: nowrap; background: #e0f2fe; border-radius: 999px; }
    .cooperative-visibility-badge { display: inline-flex; align-items: center; gap: 6px; padding: 6px 9px; border: 1px solid; border-radius: 999px; font-size: 10px; font-weight: 850; white-space: nowrap; }
    .cooperative-visibility-badge.is-visible { color: #176b47; border-color: #bcebd6; background: #effbf5; }
    .cooperative-visibility-badge.is-private { color: #475467; border-color: #dce3e9; background: #f8fafc; }
    .cooperative-actions { display: flex; justify-content: end; gap: 6px; }
    .cooperative-actions .btn { width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; }
    .cooperative-empty { padding: 48px 20px !important; color: #667085 !important; text-align: center; }

    .cooperative-modal .modal-dialog { max-width: 590px; }
    .cooperative-modal .modal-content { overflow: hidden; border: 0; border-radius: 16px; box-shadow: 0 26px 80px rgba(15, 23, 42, .22); }
    .cooperative-modal form { display: flex; flex-direction: column; min-height: 0; max-height: 100%; overflow: hidden; }
    .cooperative-modal .modal-body { overflow-y: auto; min-height: 0; overscroll-behavior: contain; }
    .cooperative-modal .modal-header, .cooperative-modal .modal-footer { flex-shrink: 0; }
    .cooperative-modal-title-row > div { min-width: 0; overflow-wrap: anywhere; }
    .cooperative-modal .modal-title, .cooperative-name { overflow-wrap: anywhere; }
    .cooperative-center-list { display: grid; gap: 6px; max-height: 200px; overflow-y: auto; margin-top: 8px; padding: 4px; border: 1px solid #e4e7ec; border-radius: 8px; }
    .cooperative-center-option { display: flex; align-items: center; gap: 10px; padding: 9px; margin: 0; border-radius: 6px; color: #344054; font-size: 13px; overflow-wrap: anywhere; cursor: pointer; }
    .cooperative-center-option:has(input:checked) { background: #edf6ff; }
    .cooperative-center-option input { flex-shrink: 0; width: 18px; height: 18px; accent-color: #0877ca; }
    .cooperative-center-option[hidden] { display: none; }
    .cooperative-modal .modal-header { display: flex; flex-wrap: nowrap; align-items: flex-start; gap: 12px; padding: 20px 22px; border-bottom: 1px solid #e4e7ec; background: linear-gradient(180deg, #fbfdff, #f7fafc); }
    .cooperative-modal .modal-header .btn-close { flex-shrink: 0; margin: 0; }
    .cooperative-modal-title-row { display: flex; flex: 1; min-width: 0; align-items: center; gap: 12px; }
    .cooperative-modal-icon { width: 42px; height: 42px; display: grid; flex: 0 0 auto; place-items: center; color: #0877ca; border: 1px solid #cce8f7; border-radius: 12px; background: #edf9ff; font-size: 18px; }
    .cooperative-modal .modal-title { color: #101828; font-size: 18px; font-weight: 900; }
    .cooperative-modal-subtitle { margin-top: 2px; color: #667085; font-size: 11px; line-height: 1.45; }
    .cooperative-modal .modal-body { display: grid; gap: 20px; padding: 22px; }
    .cooperative-modal .modal-footer { gap: 8px; padding: 15px 22px 20px; border-top: 1px solid #e4e7ec; }
    .cooperative-modal .modal-footer .btn { min-width: 105px; min-height: 40px; border-radius: 9px; font-size: 12px; font-weight: 800; }
    .cooperative-modal .form-label { margin-bottom: 7px; color: #344054; font-size: 12px; font-weight: 850; }
    .cooperative-modal .form-control { min-height: 46px; padding: 10px 13px; border-color: #d0d5dd; border-radius: 10px; font-size: 13px; font-weight: 650; }
    .cooperative-modal .form-control:focus { border-color: #0877ca; box-shadow: 0 0 0 4px rgba(8, 119, 202, .1); }
    .cooperative-field-help { display: block; margin-top: 6px; color: #8492a0; font-size: 10px; line-height: 1.45; }

    .cooperative-privacy-fieldset { min-width: 0; margin: 0; padding: 0; border: 0; }
    .cooperative-privacy-legend { width: 100%; margin: 0; padding: 0; color: #344054; font-size: 12px; font-weight: 850; }
    .cooperative-required { color: #d92d20; }
    .cooperative-privacy-copy { margin: 5px 0 12px; color: #667085; font-size: 11px; line-height: 1.5; }
    .cooperative-choice-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .cooperative-choice { position: relative; min-width: 0; margin: 0; cursor: pointer; }
    .cooperative-choice input { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    .cooperative-choice-card { position: relative; min-height: 96px; display: grid; grid-template-columns: 40px minmax(0, 1fr); align-items: center; gap: 11px; padding: 14px; border: 1.5px solid #dce5ec; border-radius: 12px; background: #fff; transition: border-color .18s ease, background .18s ease, box-shadow .18s ease, transform .18s ease; }
    .cooperative-choice:hover .cooperative-choice-card { transform: translateY(-1px); border-color: #a9d6ed; background: #fbfdff; }
    .cooperative-choice input:focus-visible + .cooperative-choice-card { outline: 3px solid rgba(8, 119, 202, .16); outline-offset: 2px; }
    .cooperative-choice-icon { width: 40px; height: 40px; display: grid; place-items: center; color: #667085; border-radius: 11px; background: #f2f4f7; font-size: 17px; }
    .cooperative-choice-copy strong, .cooperative-choice-copy small { display: block; }
    .cooperative-choice-copy strong { color: #263b4d; font-size: 13px; font-weight: 900; }
    .cooperative-choice-copy small { margin-top: 3px; color: #7b8b98; font-size: 10px; line-height: 1.4; }
    .cooperative-choice-check { position: absolute; top: 8px; right: 8px; width: 19px; height: 19px; display: grid; place-items: center; color: #fff; border-radius: 50%; background: #0877ca; font-size: 10px; opacity: 0; transform: scale(.72); transition: opacity .18s ease, transform .18s ease; }
    .cooperative-choice input:checked + .cooperative-choice-card { border-color: #0877ca; background: #f0f9ff; box-shadow: 0 8px 18px rgba(8, 119, 202, .11); }
    .cooperative-choice input:checked + .cooperative-choice-card .cooperative-choice-icon { color: #fff; background: #0877ca; }
    .cooperative-choice input:checked + .cooperative-choice-card .cooperative-choice-check { opacity: 1; transform: scale(1); }
    .cooperative-choice.is-no input:checked + .cooperative-choice-card { border-color: #667085; background: #f8fafc; box-shadow: 0 8px 18px rgba(71, 84, 103, .09); }
    .cooperative-choice.is-no input:checked + .cooperative-choice-card .cooperative-choice-icon,
    .cooperative-choice.is-no input:checked + .cooperative-choice-card .cooperative-choice-check { background: #667085; }

    @media (max-width: 576px) {
        .cooperative-head { align-items: stretch; flex-direction: column; }
        .cooperative-add-button { width: 100%; }
        .cooperative-panel { border-radius: 11px; }
        .cooperative-modal .modal-dialog { margin: 10px; }
        .cooperative-modal .modal-header, .cooperative-modal .modal-body, .cooperative-modal .modal-footer { padding-left: 16px; padding-right: 16px; }
        .cooperative-choice-grid { grid-template-columns: 1fr; }
        .cooperative-choice-card { min-height: 82px; }
        .cooperative-modal .modal-footer { flex-wrap: nowrap; }
        .cooperative-modal .modal-footer .btn { flex: 1; min-width: 0; }
    }
    @media (max-width: 767.98px) {
        .cooperative-table { min-width: 0; width: 100%; }
        .cooperative-table thead { display: none; }
        .cooperative-table tbody, .cooperative-table tr { display: block; }
        .cooperative-table tr { padding: 14px 16px; border-bottom: 1px solid #e4e7ec; }
        .cooperative-table td { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 7px 0; border: 0; overflow-wrap: anywhere; }
        .cooperative-table td::before { content: attr(data-label); flex: 0 0 38%; color: #667085; font-size: 11px; font-weight: 700; }
        .cooperative-table td.cooperative-empty { display: block; }
        .cooperative-table td.cooperative-empty::before { display: none; }
        .cooperative-actions { margin-left: auto; }
    }
</style>
@endsection

@section('content')
@php
    $createVisibility = (string) old('show_customer_full_name', '0');
    $canAdd = \App\Support\ModulePermissions::allows(auth()->user(), 'settings.cooperatives', 'add');
    $canEdit = \App\Support\ModulePermissions::allows(auth()->user(), 'settings.cooperatives', 'edit');
    $canDelete = \App\Support\ModulePermissions::allows(auth()->user(), 'settings.cooperatives', 'delete');
@endphp

<div class="cooperative-page">
    <div class="cooperative-head">
        <div>
            <h4 class="cooperative-title">Cooperatives</h4>
            <p class="cooperative-copy">Manage cooperative assignments and customer-name visibility.</p>
        </div>
        @if($canAdd)<button class="btn btn-primary btn-sm cooperative-add-button" type="button" data-bs-toggle="modal" data-bs-target="#cooperativeCreateModal">
            <i class="bi bi-plus-lg"></i> Add Cooperative
        </button>@endif
    </div>

    @if($errors->any())
        <div class="alert alert-danger mb-0"><strong>Please check the form.</strong><div>{{ $errors->first() }}</div></div>
    @endif
    @if(session('success'))
        <div class="alert alert-success mb-0"><i class="bi bi-check-circle me-1"></i>{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger mb-0"><i class="bi bi-exclamation-circle me-1"></i>{{ session('error') }}</div>
    @endif

    <section class="cooperative-panel">
        <div class="cooperative-panel-head">
            <div>
                <div class="fw-bold text-dark">Cooperative list</div>
                <div class="text-muted small">{{ number_format($cooperatives->count()) }} Cooperative(s) configured</div>
            </div>
        </div>

        <div class="cooperative-table-wrap">
            <table class="table cooperative-table align-middle">
                <thead>
                    <tr>
                        <th>Cooperative</th>
                        <th>Assigned centers</th>
                        <th>Cooperative accounts</th>
                        <th>Customer full name</th>
                        <th>Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cooperatives as $cooperative)
                        <tr>
                            <td data-label="Cooperative"><span class="cooperative-name">{{ $cooperative->name }}</span></td>
                            <td data-label="Assigned centers"><span class="cooperative-badge"><i class="bi bi-diagram-3"></i>{{ number_format($cooperative->centers_count) }} center(s)</span></td>
                            <td data-label="Accounts"><span class="cooperative-badge"><i class="bi bi-person-badge"></i>{{ number_format($cooperative->users_count) }} account(s)</span></td>
                            <td data-label="Customer full name">
                                @if($cooperative->show_customer_full_name)
                                    <span class="cooperative-visibility-badge is-visible"><i class="bi bi-eye"></i>Visible</span>
                                @else
                                    <span class="cooperative-visibility-badge is-private"><i class="bi bi-eye-slash"></i>Hidden</span>
                                @endif
                            </td>
                            <td data-label="Created" class="text-muted small">{{ optional($cooperative->created_at)->format('M. d, Y') ?: '—' }}</td>
                            <td data-label="Actions">
                                <div class="cooperative-actions">
                                    @if($canEdit)<button class="btn btn-sm btn-outline-primary" type="button" title="Edit {{ $cooperative->name }}" aria-label="Edit {{ $cooperative->name }}" data-bs-toggle="modal" data-bs-target="#cooperativeEditModal{{ $cooperative->id }}"><i class="bi bi-pencil"></i></button>@endif
                                    @if($canDelete)<form method="POST" action="{{ route('cooperatives.destroy', $cooperative) }}" data-confirm-delete="Delete {{ $cooperative->name }}? This cannot be undone.">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit" title="Delete {{ $cooperative->name }}" aria-label="Delete {{ $cooperative->name }}" {{ $cooperative->centers_count || $cooperative->users_count ? 'disabled' : '' }}><i class="bi bi-trash"></i></button>
                                    </form>@endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="cooperative-empty">No Cooperatives have been configured yet. Add one to get started.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

@if($canAdd)
<div class="modal fade cooperative-modal" id="cooperativeCreateModal" tabindex="-1" aria-labelledby="cooperativeCreateTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" action="{{ route('cooperatives.store') }}">
                @csrf
                <input type="hidden" name="form_context" value="create">

                <div class="modal-header">
                    <div class="cooperative-modal-title-row">
                        <span class="cooperative-modal-icon"><i class="bi bi-bank"></i></span>
                        <div>
                            <h5 class="modal-title mb-0" id="cooperativeCreateTitle">Add Cooperative</h5>
                            <div class="cooperative-modal-subtitle">Set up the organization and its customer-name privacy.</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div>
                        <label class="form-label" for="cooperativeName">Cooperative name <span class="cooperative-required">*</span></label>
                        <input id="cooperativeName" class="form-control{{ $errors->has('name') && old('form_context') === 'create' ? ' is-invalid' : '' }}" name="name" value="{{ old('form_context') === 'create' ? old('name') : '' }}" maxlength="100" placeholder="e.g. Community Cooperative" autocomplete="organization" data-uppercase required>
                        <small class="cooperative-field-help">Use a short, recognizable organization name.</small>
                    </div>

                    <fieldset class="cooperative-privacy-fieldset">
                        <legend class="cooperative-privacy-legend">Show customers’ full names? <span class="cooperative-required">*</span></legend>
                        <p class="cooperative-privacy-copy">Choose what Cooperative accounts assigned to this organization are allowed to see.</p>
                        <div class="cooperative-choice-grid">
                            <label class="cooperative-choice is-yes">
                                <input type="radio" name="show_customer_full_name" value="1" {{ $createVisibility === '1' ? 'checked' : '' }} required>
                                <span class="cooperative-choice-card">
                                    <span class="cooperative-choice-icon"><i class="bi bi-eye"></i></span>
                                    <span class="cooperative-choice-copy"><strong>Yes, show names</strong><small>Display each customer’s complete name.</small></span>
                                    <span class="cooperative-choice-check"><i class="bi bi-check-lg"></i></span>
                                </span>
                            </label>
                            <label class="cooperative-choice is-no">
                                <input type="radio" name="show_customer_full_name" value="0" {{ $createVisibility !== '1' ? 'checked' : '' }} required>
                                <span class="cooperative-choice-card">
                                    <span class="cooperative-choice-icon"><i class="bi bi-eye-slash"></i></span>
                                    <span class="cooperative-choice-copy"><strong>No, keep private</strong><small>Hide full customer names from Cooperative accounts.</small></span>
                                    <span class="cooperative-choice-check"><i class="bi bi-check-lg"></i></span>
                                </span>
                            </label>
                        </div>
                    </fieldset>
                    @include('cooperatives.center-picker', ['cooperative' => null, 'pickerId' => 'cooperativeCreateCenters', 'restorePicker' => old('form_context') === 'create'])
                </div>

                <div class="modal-footer">
                    <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-1"></i>Save Cooperative</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endif
@if($canEdit)
@foreach($cooperatives as $cooperative)
    @php
        $editingThisCooperative = old('form_context') === 'edit' && (int) old('cooperative_id') === (int) $cooperative->id;
        $editName = $editingThisCooperative ? old('name') : $cooperative->name;
        $editVisibility = (string) ($editingThisCooperative ? old('show_customer_full_name', '0') : ($cooperative->show_customer_full_name ? '1' : '0'));
    @endphp
    <div class="modal fade cooperative-modal" id="cooperativeEditModal{{ $cooperative->id }}" tabindex="-1" aria-labelledby="cooperativeEditTitle{{ $cooperative->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form method="POST" action="{{ route('cooperatives.update', $cooperative) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="form_context" value="edit">
                    <input type="hidden" name="cooperative_id" value="{{ $cooperative->id }}">

                    <div class="modal-header">
                        <div class="cooperative-modal-title-row">
                            <span class="cooperative-modal-icon"><i class="bi bi-pencil-square"></i></span>
                            <div>
                                <h5 class="modal-title mb-0" id="cooperativeEditTitle{{ $cooperative->id }}">Edit {{ $cooperative->name }}</h5>
                                <div class="cooperative-modal-subtitle">Update the organization and customer-name privacy.</div>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        <div>
                            <label class="form-label" for="cooperativeEditName{{ $cooperative->id }}">Cooperative name <span class="cooperative-required">*</span></label>
                            <input id="cooperativeEditName{{ $cooperative->id }}" class="form-control{{ $errors->has('name') && $editingThisCooperative ? ' is-invalid' : '' }}" name="name" value="{{ $editName }}" maxlength="100" autocomplete="organization" data-uppercase required>
                            <small class="cooperative-field-help">Renaming updates matching center and Cooperative-user assignments.</small>
                        </div>

                        <fieldset class="cooperative-privacy-fieldset">
                            <legend class="cooperative-privacy-legend">Show customers’ full names? <span class="cooperative-required">*</span></legend>
                            <p class="cooperative-privacy-copy">Choose what Cooperative accounts assigned to {{ $cooperative->name }} are allowed to see.</p>
                            <div class="cooperative-choice-grid">
                                <label class="cooperative-choice is-yes">
                                    <input type="radio" name="show_customer_full_name" value="1" {{ $editVisibility === '1' ? 'checked' : '' }} required>
                                    <span class="cooperative-choice-card">
                                        <span class="cooperative-choice-icon"><i class="bi bi-eye"></i></span>
                                        <span class="cooperative-choice-copy"><strong>Yes, show names</strong><small>Display each customer’s complete name.</small></span>
                                        <span class="cooperative-choice-check"><i class="bi bi-check-lg"></i></span>
                                    </span>
                                </label>
                                <label class="cooperative-choice is-no">
                                    <input type="radio" name="show_customer_full_name" value="0" {{ $editVisibility !== '1' ? 'checked' : '' }} required>
                                    <span class="cooperative-choice-card">
                                        <span class="cooperative-choice-icon"><i class="bi bi-eye-slash"></i></span>
                                        <span class="cooperative-choice-copy"><strong>No, keep private</strong><small>Hide full customer names from Cooperative accounts.</small></span>
                                        <span class="cooperative-choice-check"><i class="bi bi-check-lg"></i></span>
                                    </span>
                                </label>
                            </div>
                        </fieldset>
                        @include('cooperatives.center-picker', ['pickerId' => 'cooperativeEditCenters'.$cooperative->id, 'restorePicker' => $editingThisCooperative])
                    </div>

                    <div class="modal-footer">
                        <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i>Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
@endif
@endsection

@section('javascript')
<script>
document.addEventListener('input', function (event) {
    if (!event.target.matches('[data-center-search]')) return;
    const picker = event.target.closest('.cooperative-center-picker'), term = event.target.value.toLocaleLowerCase().trim();
    picker.querySelectorAll('.cooperative-center-option').forEach(function (option) { option.hidden = !option.textContent.toLocaleLowerCase().includes(term); });
});
document.addEventListener('submit', function (event) {
    if (event.target.matches('[data-confirm-delete]') && !window.confirm(event.target.dataset.confirmDelete)) event.preventDefault();
});
</script>
@if($errors->any())
<script>
document.addEventListener('DOMContentLoaded', function () {
    const context = @json(old('form_context', 'create'));
    const cooperativeId = @json(old('cooperative_id'));
    const modalId = context === 'edit' && cooperativeId ? 'cooperativeEditModal' + cooperativeId : 'cooperativeCreateModal';
    const modalElement = document.getElementById(modalId);
    if (modalElement) new bootstrap.Modal(modalElement).show();
});
</script>
@endif
@endsection
