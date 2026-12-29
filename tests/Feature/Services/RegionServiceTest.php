<?php

use App\Services\RegionService;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['services.regions.url' => 'http://regions.test']);
    config(['services.regions.timeout' => 3]);
});

it('returns provinces from the regions api', function () {
    Http::fake([
        'regions.test/v1/provinces' => Http::response(['data' => [['code' => '31', 'name' => 'DKI Jakarta']]]),
    ]);

    expect(app(RegionService::class)->provinces())
        ->toBe([['code' => '31', 'name' => 'DKI Jakarta']]);
});

it('sends the province filter when listing regencies', function () {
    Http::fake([
        'regions.test/v1/regencies*' => Http::response(['data' => [['code' => '31.71', 'name' => 'Kota Jakarta Pusat', 'province_code' => '31']]]),
    ]);

    app(RegionService::class)->regencies('31');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'province_code=31'));
});

it('returns null for a missing district', function () {
    Http::fake([
        'regions.test/v1/regencies/11.01/districts' => Http::response(['error' => ['code' => 'not_found']], 404),
    ]);

    expect(app(RegionService::class)->districts('11.01'))->toBeNull();
});

it('throws when the regions api is down', function () {
    Http::fake([
        'regions.test/*' => Http::response('', 500),
    ]);

    app(RegionService::class)->provinces();
})->throws(RuntimeException::class, 'Regions API returned HTTP 500.');

it('passes the validation result through', function () {
    Http::fake([
        'regions.test/v1/validate/region' => Http::response([
            'data' => ['valid' => false, 'errors' => [['field' => 'regency_code', 'message' => 'kabupaten/kota tidak berada di provinsi tersebut']]],
        ]),
    ]);

    $result = app(RegionService::class)->validateRegion(['province_code' => '12', 'regency_code' => '11.01']);

    expect($result['valid'])->toBeFalse()
        ->and($result['errors'][0]['field'])->toBe('regency_code');
});
