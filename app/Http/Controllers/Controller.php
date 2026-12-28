<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

/**
 * Base controller that all application controllers extend and that holds the OpenAPI document info.
 */
#[OA\Info(version: '1.0.0', title: 'Service Ride API')]
#[OA\SecurityScheme(securityScheme: 'sanctum', type: 'http', scheme: 'bearer')]
#[OA\Get(
    path: '/api/user',
    summary: 'Get the authenticated user',
    security: [['sanctum' => []]],
    responses: [
        new OA\Response(response: 200, description: 'The authenticated user'),
        new OA\Response(response: 401, description: 'Unauthenticated'),
    ],
)]
abstract class Controller
{
    //
}
