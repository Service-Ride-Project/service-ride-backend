<?php

namespace App\Providers;

use Carbon\CarbonInterval;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Response as OpenApiResponse;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passport::tokensExpireIn(CarbonInterval::days(15));
        Passport::refreshTokensExpireIn(CarbonInterval::days(30));
        Passport::personalAccessTokensExpireIn(CarbonInterval::months(6));

        $this->configureApiDocs();
    }

    /**
     * Document the 403 that the account verification gate adds to a feature route.
     *
     * Appends the gate wording to an existing 403 description so the operation
     * keeps a single 403 entry; otherwise adds one.
     *
     * @param Operation $operation The operation of a route behind the account.verified middleware.
     */
    private function documentAccountGate(Operation $operation): void
    {
        $gate = 'Also returned when the account is blocked or its email address is not verified yet; '
            .'verify the email address with the email verification endpoints first.';

        foreach ($operation->responses as $response) {
            if ($response instanceof OpenApiResponse && (int) $response->code === 403) {
                $response->setDescription(trim($response->description.' '.$gate));

                return;
            }
        }

        $operation->responses[] = OpenApiResponse::make(403)
            ->setDescription('The account is blocked, or its email address is not verified yet. '
                .'Verify the email address with the email verification endpoints first.');
    }

    /**
     * Fill the gaps OpenAPI generation cannot infer from signatures alone.
     *
     * Sets the document title and rewrites every auto-generated 429 response
     * with the limit actually configured on the route's throttle middleware.
     * No-op when Scramble is absent (it is a dev-only dependency).
     */
    private function configureApiDocs(): void
    {
        if (! class_exists(Scramble::class)) {
            return;
        }

        Scramble::configure()
            ->withDocumentTransformers(function (OpenApi $document): void {
                $document->info->title = 'Service Ride API';
            })
            ->withOperationTransformers(function (Operation $operation, RouteInfo $routeInfo): void {
                if (in_array('account.verified', $routeInfo->route->gatherMiddleware(), true)) {
                    $this->documentAccountGate($operation);
                }

                foreach ($routeInfo->route->gatherMiddleware() as $middleware) {
                    if (! is_string($middleware) || ! Str::startsWith($middleware, 'throttle:')) {
                        continue;
                    }

                    $limit = (int) Str::before(Str::after($middleware, 'throttle:'), ',');

                    foreach ($operation->responses as $response) {
                        if ($response instanceof OpenApiResponse
                            && (int) $response->code === 429) {
                            $response->setDescription("Rate limit exceeded: {$limit} requests per minute per IP.");
                        }
                    }
                }
            });
    }
}
