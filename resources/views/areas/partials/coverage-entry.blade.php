<section class="coverage-entry" aria-label="Coverage location {{ $index + 1 }}">
    <div class="coverage-entry-title">
        <span>Location <span class="coverage-number">{{ $index + 1 }}</span></span>
        <button type="button" class="remove-coverage" aria-label="Remove location {{ $index + 1 }}"><i class="bi bi-trash" aria-hidden="true"></i> Remove</button>
    </div>
    <div class="coverage-grid">
        <div>
            <label class="form-label" for="{{ $idPrefix }}-{{ $index }}-region">Region <span class="text-danger">*</span></label>
            <select id="{{ $idPrefix }}-{{ $index }}-region" name="coverages[{{ $index }}][region]" class="form-control area-region" data-selected="{{ data_get($entry, 'region', '') }}" required><option value="">Loading regions...</option></select>
        </div>
        <div>
            <label class="form-label" for="{{ $idPrefix }}-{{ $index }}-province">Province <span class="text-danger">*</span></label>
            <select id="{{ $idPrefix }}-{{ $index }}-province" name="coverages[{{ $index }}][province]" class="form-control area-province" data-selected="{{ data_get($entry, 'province', '') }}" required disabled><option value="">Select region first</option></select>
        </div>
        <div>
            <label class="form-label" for="{{ $idPrefix }}-{{ $index }}-city_municipality">City / Municipality <span class="text-danger">*</span></label>
            <select id="{{ $idPrefix }}-{{ $index }}-city_municipality" name="coverages[{{ $index }}][city_municipality]" class="form-control area-city" data-selected="{{ data_get($entry, 'city_municipality', '') }}" required disabled><option value="">Select province first</option></select>
        </div>
        <div>
            <label class="form-label" for="{{ $idPrefix }}-{{ $index }}-barangay">Barangay <span class="text-danger">*</span></label>
            <select id="{{ $idPrefix }}-{{ $index }}-barangay" name="coverages[{{ $index }}][barangay]" class="form-control area-barangay" data-selected="{{ data_get($entry, 'barangay', '') }}" required disabled><option value="">Select city first</option></select>
        </div>
    </div>
</section>
