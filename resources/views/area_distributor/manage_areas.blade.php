@php
    $manageNatures = config('distributors.natures_of_business', []);
    $manageMainName = trim((string) $ad->business_name);
    $manageMainNature = (string) $ad->nature_of_business;
    $manageIsPd = $ad instanceof \App\ProvincialDistributor;
    $manageOfferRoute = $ad instanceof \App\ProvincialDistributor ? 'pds.areas.offer-sheet' : 'ad.areas.offer-sheet';
@endphp
<div class="modal fade manage-area-modal" id="manageAreaModal-{{ $ad->id }}" tabindex="-1" aria-labelledby="manageAreaTitle-{{ $ad->id }}" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable manage-area-dialog">
        <div class="modal-content manage-area-shell">
            <form id="areaForm-{{ $ad->id }}" class="manage-area-form" method="POST" enctype="multipart/form-data"
                  action="{{ route($updateAreasRoute ?? 'update.areas', $ad->id) }}"
                  data-main-name="{{ $manageMainName }}" data-main-nature="{{ $manageMainNature }}" data-today="{{ now()->format('Y-m-d') }}">
                @csrf
                @if($manageIsPd)
                    <input type="hidden" name="province_awards" value="1">
                    <input type="hidden" class="manage-area-location-url" value="{{ route('pds.award-locations') }}">
                @endif
                <div class="modal-header manage-area-header">
                    <div><h4 class="modal-title" id="manageAreaTitle-{{ $ad->id }}">Manage Awarded Areas</h4><p>{{ $ad->name }}</p></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body manage-area-body">
                    <div class="manage-area-errors" role="alert" tabindex="-1" hidden></div>
                    <div class="manage-area-toolbar">
                        <div><strong>{{ $manageIsPd ? 'Awarded provinces' : 'Awarded areas' }} <span class="manage-area-count">{{ $ad->areas->count() }}</span></strong><p>{{ $manageIsPd ? 'Select a region and province, then add the business details for each award.' : 'Manage business details and documents for each area.' }}</p></div>
                        <button type="button" class="btn btn-outline-primary manage-area-add"><span aria-hidden="true">+</span> {{ $manageIsPd ? 'Add province' : 'Add area' }}</button>
                    </div>
                    @if($manageIsPd)
                        <div class="manage-area-province-notice"><div><strong>Whole-province coverage</strong><p>This award covers the entire selected province.</p><small class="manage-area-location-status" role="status" aria-live="polite"></small></div><button type="button" class="btn btn-outline-primary manage-area-locations-retry" hidden>Retry locations</button></div>
                    @endif
                    <div class="manage-area-main"><span>Main business: <strong>{{ $manageMainName ?: 'Not set' }}</strong></span><span>Nature of business: <strong>{{ $manageMainNature ?: 'Not set' }}</strong></span></div>
                    <div class="manage-area-rows">
                        @foreach($ad->areas as $index => $area)
                            @include('area_distributor.partials.manage-area-row', ['manageIndex' => $index, 'manageArea' => $area])
                        @endforeach
                    </div>
                    <div class="manage-area-empty" {{ $ad->areas->count() ? 'hidden' : '' }}><strong>{{ $manageIsPd ? 'No awarded provinces yet' : 'No awarded areas yet' }}</strong><p>{{ $manageIsPd ? 'Select Add province to get started.' : 'Select Add area to get started.' }}</p></div>
                    <template class="manage-area-template">
                        @include('area_distributor.partials.manage-area-row', ['manageIndex' => '__INDEX__', 'manageArea' => null])
                    </template>
                </div>
                <div class="modal-footer manage-area-footer">
                    <span class="manage-area-save-hint">Changes apply when you save.</span>
                    <div><button type="button" class="btn btn-light manage-area-cancel" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success manage-area-save">Save Areas</button></div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php if (empty($deferDistributorAssets) && empty($GLOBALS['manageAreaAssetsRendered'])): ?>
<?php $GLOBALS['manageAreaAssetsRendered'] = true; ?>
@include('area_distributor.partials.manage-area-assets')
<?php endif; ?>
