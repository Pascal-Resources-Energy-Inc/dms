<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class ProvincialAwardLocations
{
    public function regions()
    {
        return $this->locations('regions');
    }

    public function provinces($regionCode)
    {
        $region = collect($this->regions())->firstWhere('code', (string) $regionCode);
        if (!$region) throw ValidationException::withMessages(['region_code' => 'Select a region from the list.']);
        // NCR has no provinces; retain the same Metro Manila choice used by the address forms.
        if (strpos($region['code'], '13') === 0) return [['code' => 'NCR', 'name' => 'Metro Manila']];
        return $this->locations('regions/'.$region['code'].'/provinces');
    }

    public function resolve($regionCode, $provinceCode, $field, array $fields = [])
    {
        $regionField = $fields['region_code'] ?? $field.'.region_code';
        $provinceField = $fields['province_code'] ?? $field.'.province_code';
        try {
            $region = collect($this->regions())->firstWhere('code', (string) $regionCode);
            if (!$region) throw ValidationException::withMessages([$regionField => 'Select a region from the list.']);
            $province = collect($this->provinces($region['code']))->firstWhere('code', (string) $provinceCode);
            if (!$province) throw ValidationException::withMessages([$provinceField => 'Select a province that belongs to the selected region.']);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw ValidationException::withMessages([$regionField => 'Unable to load locations. Please retry before saving.']);
        }
        return ['region_code' => $region['code'], 'region' => $region['name'],
            'province_code' => $province['code'], 'province' => $province['name'],
            'area_name' => $province['name'].' — '.$region['name']];
    }

    protected function locations($path)
    {
        $key = 'pd-award-locations-v1.'.str_replace('/', '.', $path);
        try {
            return Cache::remember($key, now()->addDay(), function () use ($path, $key) {
                $response = (new Client(['base_uri' => 'https://psgc.cloud/api/', 'connect_timeout' => 4, 'timeout' => 12]))->get($path);
                $items = json_decode((string) $response->getBody(), true);
                if (!is_array($items)) throw new \RuntimeException('Invalid location response.');
                $locations = collect($items)->filter(function ($item) {
                    return is_array($item) && preg_match('/^\d{9,10}$/', (string) ($item['code'] ?? '')) && filled($item['name'] ?? null);
                })->map(function ($item) {
                    return ['code' => (string) $item['code'], 'name' => trim($item['name'])];
                })->sortBy('name')->values()->all();
                if (!$locations) throw new \RuntimeException('No locations returned.');
                Cache::forever($key.'.last-good', $locations);
                return $locations;
            });
        } catch (\Throwable $exception) {
            $saved = Cache::get($key.'.last-good');
            if ($saved) return $saved;
            throw $exception;
        }
    }
}
