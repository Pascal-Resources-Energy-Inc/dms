@switch($column)
    @case('actions')
        <div class="ad-actions">
            <a href="{{ route($viewRoute, $ad->id) }}" class="btn btn-outline-info ad-action-btn" title="View" aria-label="View {{ $ad->name }}"><i class="ti ti-eye"></i></a>
            @if($canManageDistributor)
                <button type="button" class="btn btn-outline-warning ad-action-btn ad-load-modal" data-modal-url="{{ route($modalRoute, [$ad->id, 'edit']) }}" data-modal-id="edit_area_distributor-{{ $ad->id }}" title="Edit" aria-label="Edit {{ $ad->name }}"><i class="ti ti-edit"></i></button>
                @if($destroyRoute)
                    <form method="POST" action="{{ route($destroyRoute, $ad->id) }}" class="d-inline" onsubmit="return confirm('Remove this provincial distributor? Existing operational history will be preserved.');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger ad-action-btn" title="Delete" aria-label="Delete {{ $ad->name }}"><i class="ti ti-trash"></i></button>
                    </form>
                @endif
            @endif
        </div>
        @break
    @case('code')
        <span class="ad-area-badge">{{ strtoupper($ad->store_code ?: '-') }}</span>
        @break
    @case('distributor')
        <div class="ad-person"><span class="ad-avatar">{{ strtoupper(substr($ad->name ?: 'A', 0, 1)) }}</span><div><a href="{{ route($viewRoute, $ad->id) }}">{{ strtoupper($ad->name ?: '-') }}</a><small>{{ strtoupper($ad->business_type ?: $distributorSingular) }}</small></div></div>
        @break
    @case('contact')
        <span class="ad-muted"><i class="ti ti-phone"></i> {{ strtoupper($ad->contact_number ?: '-') }}</span>
        @break
    @case('business')
        <strong>{{ strtoupper($ad->business_name ?: '-') }}</strong><span class="ad-muted">{{ strtoupper($ad->address ?: '-') }}</span>
        @break
    @case('region')
        <span class="ad-muted"><i class="ti ti-map-pin"></i> {{ strtoupper($ad->location_region ?: '-') }}</span>
        @break
    @case('awards')
        <div class="ad-area-list">
            @forelse($ad->areas->take(4) as $area)
                <span class="ad-area-badge"><i class="ti ti-map-pin" aria-hidden="true"></i>{{ mb_strtoupper((string) $area->area_name, 'UTF-8') }}</span>
            @empty
                <span class="ad-no-area">No awarded areas</span>
            @endforelse
            @if($ad->areas->count() > 4)<span class="ad-area-badge ad-area-more">+{{ $ad->areas->count() - 4 }} more</span>@endif
        </div>
        @if($canManageDistributor)
            <button type="button" class="btn btn-outline-primary ad-manage-btn ad-load-modal" data-modal-url="{{ route($modalRoute, [$ad->id, 'areas']) }}" data-modal-id="manageAreaModal-{{ $ad->id }}"><i class="ti ti-map-plus"></i> Manage Areas</button>
        @endif
        @break
    @case('status')
        <span class="ad-status {{ strtolower($ad->status) === 'active' ? 'active' : 'inactive' }}"><i class="ti ti-circle-filled"></i>{{ $ad->status ?: 'Inactive' }}</span>
        @break
@endswitch
