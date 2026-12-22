@php
    $selectedCenterIds = array_map('strval', $restorePicker ? (array) old('center_ids', []) : ($cooperative->center_ids ?? []));
    $centerChoices = $centers->filter(function ($center) use ($cooperative) {
        $organization = mb_strtoupper(trim((string) $center->mfi));
        return $organization === '' || ($cooperative && $organization === $cooperative->name);
    });
@endphp
<div class="cooperative-center-picker">
    <input type="hidden" name="sync_centers" value="1">
    <label class="form-label" for="{{ $pickerId }}">Assigned centers <span class="text-muted fw-normal">(optional)</span></label>
    <input type="search" id="{{ $pickerId }}" class="form-control" placeholder="Search available centers" data-center-search aria-describedby="{{ $pickerId }}Help">
    <small class="cooperative-field-help" id="{{ $pickerId }}Help">Select unassigned centers or keep this cooperative's current centers. Reassign affected users before removing a center.</small>
    <div class="cooperative-center-list" role="group" aria-label="Available centers">
        @forelse($centerChoices as $center)
        <label class="cooperative-center-option">
            <input type="checkbox" name="center_ids[]" value="{{ $center->id }}" @if(in_array((string) $center->id, $selectedCenterIds, true)) checked @endif>
            <span>{{ $center->name }}</span>
        </label>
        @empty<p class="small text-muted p-2 mb-0">No unassigned centers are available.</p>@endforelse
    </div>
    @if($restorePicker && $errors->has('center_ids'))<p class="text-danger small mb-0 mt-2" role="alert">{{ $errors->first('center_ids') }}</p>@endif
</div>
