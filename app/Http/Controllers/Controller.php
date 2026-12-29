<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

/**
 * Base controller that all application controllers extend and that holds the OpenAPI document info.
 */
#[OA\Info(version: '1.0.0', title: 'Service Ride API')]
#[OA\SecurityScheme(securityScheme: 'sanctum', type: 'http', scheme: 'bearer')]
abstract class Controller
{
    //
}
