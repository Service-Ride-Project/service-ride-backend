<?php

use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['services.regions.url' => 'http://regions.test']);
    config(['services.regions.timeout' => 3]);
});

it('lists provinces', function () {
    Http::fake([
        'regions.test/v1/provinces' => Http::response(['data' => [['code' => '31', 'name' => 'DKI Jakarta']]]),
    ]);

    $this->getJson('/api/regions/provinces')
        ->assertOk()
        ->assertJsonPath('data.0.code', '31');
});

it('rejects a malformed regency code before calling the regions api', function () {
    Http::fake();

    $this->getJson('/api/regions/regencies/abc/districts')
        ->assertStatus(400)
        ->assertJsonPath('error.code', 'invalid_argument');

    Http::assertNothingSent();
});

it('returns not found when a regency has no districts', function () {
    Http::fake([
        'regions.test/v1/regencies/99.99/districts' => Http::response(['error' => ['code' => 'not_found']], 404),
    ]);

    $this->getJson('/api/regions/regencies/99.99/districts')
        ->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');
});

it('rejects a postal code that is not 5 digits', function () {
    Http::fake();

    $this->getJson('/api/regions/postal-codes/1234')
        ->assertStatus(400)
        ->assertJsonPath('error.code', 'invalid_argument');
});

it('returns the validation result from the regions api', function () {
    Http::fake([
        'regions.test/v1/validate/region' => Http::response([
            'data' => ['valid' => true, 'errors' => []],
        ]),
    ]);

    $this->postJson('/api/regions/validate/region', [
        'province_code' => '31',
        'regency_code' => '31.71',
        'district_code' => '31.71.01',
    ])
        ->assertOk()
        ->assertJsonPath('data.valid', true);
});

it('requires a province code to validate a region', function () {
    Http::fake();

    $this->postJson('/api/regions/validate/region', ['regency_code' => '31.71'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['province_code']);

    Http::assertNothingSent();
});

it('returns 503 when the regions api is down', function () {
    Http::fake([
        'regions.test/*' => Http::response('', 500),
    ]);

    $this->getJson('/api/regions/provinces')
        ->assertStatus(503)
        ->assertJsonPath('error.code', 'internal');
});
