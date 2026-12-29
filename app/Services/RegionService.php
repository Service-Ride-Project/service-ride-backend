<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RegionService
{
    private const CACHE_TTL_SECONDS = 86400;

    public function provinces(): array
    {
        return Cache::remember('regions.provinces', self::CACHE_TTL_SECONDS, function () {
            return $this->getData('/v1/provinces') ?? [];
        });
    }

    public function regencies(?string $provinceCode = null): array
    {
        $key = 'regions.regencies.'.($provinceCode ?? 'all');

        return Cache::remember($key, self::CACHE_TTL_SECONDS, function () use ($provinceCode) {
            $query = $provinceCode !== null ? ['province_code' => $provinceCode] : [];

            return $this->getData('/v1/regencies', $query) ?? [];
        });
    }

    public function districts(string $regencyCode): ?array
    {
        return Cache::remember(
            'regions.districts.'.$regencyCode,
            self::CACHE_TTL_SECONDS,
            fn () => $this->getData('/v1/regencies/'.$regencyCode.'/districts')
        );
    }

    public function postalLocations(string $postalCode): ?array
    {
        return $this->getData('/v1/postal-codes/'.$postalCode);
    }

    public function validateRegion(array $input): array
    {
        return $this->postData('/v1/validate/region', $input);
    }

    public function validatePostalCode(array $input): array
    {
        return $this->postData('/v1/validate/postal-code', $input);
    }

    public function snapshot(string $provinceCode, string $regencyCode, string $districtCode, string $postalCode): ?array
    {
        $province = $this->getData('/v1/provinces/'.$provinceCode);
        $regency = $this->getData('/v1/regencies/'.$regencyCode);
        $district = $this->getData('/v1/districts/'.$districtCode);

        if ($province === null || $regency === null || $district === null) {
            return null;
        }

        return [
            'province' => $province,
            'regency' => $regency,
            'district' => $district,
            'postal_code' => $postalCode,
        ];
    }

    private function getData(string $path, array $query = []): mixed
    {
        $response = $this->send(fn () => $this->client()->get($path, $query));

        return $response->status() === 404 ? null : $response->json('data');
    }

    private function postData(string $path, array $body): array
    {
        $response = $this->send(fn () => $this->client()->post($path, $body));

        return $response->json('data') ?? [];
    }

    private function send(callable $request): Response
    {
        try {
            $response = $request();
        } catch (ConnectionException $e) {
            throw new RuntimeException('Regions API is unreachable.', previous: $e);
        }

        if ($response->serverError() || ($response->failed() && $response->status() !== 404)) {
            throw new RuntimeException('Regions API returned HTTP '.$response->status().'.');
        }

        return $response;
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('services.regions.url'))
            ->timeout((int) config('services.regions.timeout'))
            ->acceptJson();
    }
}
