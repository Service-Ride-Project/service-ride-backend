<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shared plumbing for the business-scoped catalogue endpoints: the business
 * resolved by the route guard, query-parameter clamping, and the standard
 * message/data/meta response envelope.
 */
trait HandlesCatalogRequests
{
    /**
     * The business attached to the request by the route guard.
     *
     * @param Request $request Guarded request.
     * @return \App\Models\Businesses Never null: the guard answers 404 first.
     */
    protected function business(Request $request): \App\Models\Businesses
    {
        return $request->attributes->get('business');
    }

    /**
     * Clamped page size from the query string.
     *
     * @param Request $request Incoming request.
     * @return int Between 1 and 100, default 20.
     */
    protected function perPage(Request $request): int
    {
        return min(100, max(1, (int) $request->query('per_page', '20')));
    }

    /**
     * Integer cast for an optional query parameter.
     *
     * @param mixed $value Raw query value.
     * @return int|null Null when absent or not numeric.
     */
    protected function intOrNull(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * Boolean cast for an optional query parameter.
     *
     * @param mixed $value Raw query value; accepts 1/0/true/false.
     * @return bool|null Null when absent or not a recognised boolean token.
     */
    protected function boolOrNull(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array((string) $value, ['1', '0', 'true', 'false'], true)
            ? filter_var($value, FILTER_VALIDATE_BOOLEAN)
            : null;
    }

    /**
     * Standard single-record envelope.
     *
     * @param Request $request Incoming request (resolves resources).
     * @param string $messageKey Translation key for the message.
     * @param mixed $data JsonResource, plain array, or null for a
     *        message-only body.
     * @param int $status HTTP status to send.
     * @return JsonResponse Body with message and, when given, data.
     */
    protected function itemResponse(Request $request, string $messageKey, mixed $data = null, int $status = Response::HTTP_OK): JsonResponse
    {
        $body = ['message' => __($messageKey)];

        if ($data !== null) {
            $body['data'] = $data instanceof JsonResource ? $data->resolve($request) : $data;
        }

        return response()->json($body, $status);
    }

    /**
     * Standard paginated envelope.
     *
     * @param Request $request Incoming request (resolves resources).
     * @param string $messageKey Translation key for the message.
     * @param LengthAwarePaginator $page Paginator whose items are resources.
     * @param class-string<JsonResource> $resourceClass Resource class per row.
     * @return JsonResponse Body with message, data and pagination meta.
     */
    protected function pageResponse(Request $request, string $messageKey, LengthAwarePaginator $page, string $resourceClass): JsonResponse
    {
        return response()->json([
            'message' => __($messageKey),
            'data' => $resourceClass::collection($page)->resolve($request),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ], Response::HTTP_OK);
    }

    /**
     * Message-only rejection body.
     *
     * @param string $messageKey Translation key.
     * @param int $status HTTP status, 422 by default.
     * @return JsonResponse Body with the message only.
     */
    protected function errorResponse(string $messageKey, int $status = Response::HTTP_UNPROCESSABLE_ENTITY): JsonResponse
    {
        return response()->json([
            'message' => __($messageKey),
        ], $status);
    }

    /**
     * Generic 500 body for unexpected persistence failures.
     *
     * @return JsonResponse Body with the shared failure message.
     */
    protected function failedResponse(): JsonResponse
    {
        return response()->json([
            'message' => __('catalog.failed'),
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}
