<?php

namespace Tests\Feature;

use Dedoc\Scramble\Contracts\RouteProvider;
use Dedoc\Scramble\Generator;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\OperationBuilder;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

/**
 * Guards the generated API contract in docs/openapi.json.
 *
 * The committed snapshot is the consumer's source of truth, so it must not
 * drift from the code: an undocumented route, a response without a stated
 * meaning, or a forgotten `scramble:export` all fail here. Building the
 * document is static analysis over routes and controllers, so no database is
 * needed and these tests deliberately avoid RefreshDatabase.
 */
class OpenApiContractTest extends TestCase
{
    private const SNAPSHOT = 'docs/openapi.json';

    /**
     * Builds the OpenAPI document from the current code.
     *
     * @return array<mixed> The document as a decoded array.
     */
    private function generate(): array
    {
        $config = Scramble::getGeneratorConfig('default');

        $generator = new Generator(app(OperationBuilder::class), app(RouteProvider::class));

        $json = json_encode($generator->generate($config)->spec($config->openApiVersion()), JSON_THROW_ON_ERROR);

        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Maps a Laravel URI to its document path key.
     *
     * A single static `api_path` is folded into the server URL, so `api/wallet`
     * is documented as `/wallet`.
     *
     * @param string $uri Route URI without the leading slash.
     * @return string Path key as found under `paths`.
     */
    private function toSpecPath(string $uri): string
    {
        return str_starts_with($uri, 'api/') ? '/'.substr($uri, 4) : '';
    }

    public function test_every_api_route_is_documented(): void
    {
        $document = $this->generate();

        $apiRoutes = collect(RouteFacade::getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), 'api/'));

        $this->assertGreaterThan(0, $apiRoutes->count());

        foreach ($apiRoutes as $route) {
            $path = $this->toSpecPath($route->uri());

            $this->assertArrayHasKey($path, $document['paths'], "Route [{$route->uri()}] is missing from the OpenAPI document.");

            foreach ($route->methods() as $method) {
                if ($method === 'HEAD') {
                    continue;
                }

                $this->assertArrayHasKey(
                    strtolower($method),
                    $document['paths'][$path],
                    "Operation {$method} {$path} is missing from the OpenAPI document."
                );
            }
        }
    }

    public function test_every_response_states_when_it_is_returned(): void
    {
        $document = $this->generate();

        foreach ($document['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                foreach ($operation['responses'] as $status => $response) {
                    // Shared failure components (validation, authentication) state
                    // their description once under `components.responses`.
                    if (isset($response['$ref'])) {
                        continue;
                    }

                    $this->assertNotSame(
                        '',
                        trim($response['description'] ?? ''),
                        "Operation {$method} {$path} returns {$status} without a description."
                    );
                }
            }
        }
    }

    public function test_bearer_security_is_documented_for_protected_operations(): void
    {
        $document = $this->generate();

        $this->assertSame(
            ['type' => 'http', 'scheme' => 'bearer'],
            $document['components']['securitySchemes']['http'] ?? null
        );

        $this->assertSame([['http' => []]], $document['security'] ?? null);

        $this->assertSame(
            [],
            $document['paths']['/login']['post']['security'] ?? null,
            'Public endpoints must be marked as requiring no credentials.'
        );
    }

    /**
     * Reduces a document to the parts that are stable across environments.
     *
     * Schema types are resolved partly from database columns, so they legitimately
     * differ between the local export run and a test run on an in-memory database.
     * Operations, their status codes, the stated meaning of each status, and the
     * set of component names are all derived from code, so they must match exactly.
     *
     * @param array<mixed> $document A decoded OpenAPI document.
     * @return array<string, string> Map of "METHOD path status" to response description.
     */
    private function contractIndex(array $document): array
    {
        $index = [];

        foreach ($document['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                foreach ($operation['responses'] as $status => $response) {
                    $description = $response['description'] ?? (isset($response['$ref']) ? $response['$ref'] : '');

                    $index[strtoupper($method).' '.$path.' '.$status] = $description;
                }
            }
        }

        return $index;
    }

    public function test_committed_snapshot_matches_the_code_contract(): void
    {
        $this->assertFileExists(self::SNAPSHOT, 'Run `php artisan scramble:export` and commit the result.');

        $fresh = $this->generate();
        $committed = json_decode(file_get_contents(self::SNAPSHOT), true, flags: JSON_THROW_ON_ERROR);

        $this->assertStringStartsWith('3.1', $committed['openapi'] ?? '');
        $this->assertSame('Service Ride API', $committed['info']['title'] ?? null);

        $this->assertSame(
            $this->contractIndex($fresh),
            $this->contractIndex($committed),
            'docs/openapi.json no longer describes the current endpoints. Run `php artisan scramble:export` and commit the regenerated file.'
        );

        $this->assertSame(
            array_keys($fresh['components']['schemas'] ?? []),
            array_keys($committed['components']['schemas'] ?? []),
            'docs/openapi.json is missing regenerated schema components. Run `php artisan scramble:export` and commit.'
        );
    }
}
