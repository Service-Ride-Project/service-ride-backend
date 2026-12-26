<?php

namespace App\Http\Controllers;

use App\Enums\VerificationCodeForEnum;
use App\Http\Requests\BusinessRegisterRequest;
use App\Jobs\SendVerificationCodeJob;
use App\Services\BusinessService;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Throwable;

class BusinessController extends Controller
{
    /**
     * Register a business partner: create the owner user account, the
     * business profile, and the OWNER employee link in one atomic service
     * call. Input is fully validated by BusinessRegisterRequest before this
     * method runs; any persistence failure is caught, logged, and answered
     * with a generic 500 — no exception reaches the router and no partial
     * records remain (the service transaction rolls back).
     *
     * @param BusinessRegisterRequest $request
     *        Validated payload: owner account fields (name, email, password,
     *        password_confirmation) at the top level and the business profile
     *        under the "business" key; password_confirmation never reaches
     *        the service.
     * @param BusinessService $businessService
     *        Owns the Businesses/EmployeeBusiness registration transaction.
     * @return \Illuminate\Http\JsonResponse
     *         201 with message and {user_id, business_id, slug} on success;
     *         the verify_email magic-link email is queued for the owner.
     *         500 with a generic failure message when the transaction fails.
     */
    public function register(BusinessRegisterRequest $request, BusinessService $businessService)
    {
        $validated = $request->validated();

        try {
            $created = $businessService->Registration(
                Arr::only($validated, ['name', 'email', 'password']),
                $validated['business'],
            );
            $user = $created['user'];
            $business = $created['business'];
        } catch (Throwable $e) {
            Log::error('Business registration failed', ['email' => $validated['email'], 'exception' => $e]);

            return response()->json([
                'message' => __('business.registration.failed'),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        SendVerificationCodeJob::dispatch($user, VerificationCodeForEnum::VERIFY_MAIL);

        return response()->json([
            'message' => __('business.registration.success'),
            'data' => [
                'user_id' => $user->id,
                'business_id' => $business->id,
                'slug' => $business->slug,
            ],
        ], Response::HTTP_CREATED);
    }
}
