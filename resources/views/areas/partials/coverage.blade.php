@php
    $coverages = $area->geographicCoverages;
    $cities = $coverages->pluck('city_municipality')->filter()->unique()->values();
    $provinces = $coverages->pluck('province')->filter()->unique()->values();
    $regions = $coverages->pluck('region')->filter()->unique()->values();
    $coverageGroups = $coverages->groupBy(function ($coverage) {
        return json_encode([$coverage->region, $coverage->province, $coverage->city_municipality]);
    });
@endphp
@if($coverages->isNotEmpty())
    <div class="coverage-cities">
        {{ $cities->take(2)->implode(', ') ?: 'Geographic coverage' }}@if($cities->count() > 2) <span class="area-meta d-inline">+{{ $cities->count() - 2 }} more</span>@endif
    </div>
    <div class="area-meta">
        {{ $provinces->take(2)->implode(', ') }}
        @if($provinces->count() > 2)
            +{{ $provinces->count() - 2 }} more
        @endif
        @if($provinces->isNotEmpty() && $regions->isNotEmpty()) · @endif
        {{ $regions->take(1)->implode(', ') }}
        @if($regions->count() > 1)
            +{{ $regions->count() - 1 }} more regions
        @endif
    </div>
    <details class="coverage-details">
        <summary aria-label="View {{ $coverages->count() }} coverage {{ $coverages->count() === 1 ? 'location' : 'locations' }} for {{ $area->name }}">
            <i class="bi bi-geo-alt" aria-hidden="true"></i>
            View {{ number_format($coverages->count()) }} {{ $coverages->count() === 1 ? 'location' : 'locations' }}
            <i class="bi bi-chevron-down coverage-chevron" aria-hidden="true"></i>
        </summary>
        <div class="coverage-locations" tabindex="0" role="region" aria-label="Geographic locations for {{ $area->name }}">
            @foreach($coverageGroups as $locations)
                <section class="coverage-group">
                    <h6 class="coverage-group-title">{{ $locations->first()->city_municipality ?: 'City / municipality not set' }}</h6>
                    <div class="area-meta">{{ $locations->first()->province }} · {{ $locations->first()->region }}</div>
                    <ul class="coverage-barangays" aria-label="Barangays">
                        @foreach($locations as $location)
                            <li class="location-chip">{{ $location->barangay ?: 'Barangay not set' }}</li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </details>
@else
    <span class="area-meta">No coverage locations set</span>
@endif
