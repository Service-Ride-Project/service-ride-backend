<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Jobs\SendForgotPasswordEmail;
use App\Jobs\SendVerifyEmail;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    /**
     * Authenticate a user by email and password and issue a 30-day Sanctum token.
     *
     * @param  LoginRequest  $request  The validated login request containing email and password
     * @return JsonResponse 200 with the token and user on success, or 401 with an error message
     */
    #[OA\Post(
        path: '/api/login',
        summary: 'Log in with email and password',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'user@example.com', maxLength: 255),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password'),
                ],
            ),
        ),
        tags: ['Auth'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Token and user on success',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'token', type: 'string'),
                        new OA\Property(property: 'token_type', type: 'string', example: 'Bearer'),
                        new OA\Property(property: 'user', type: 'object'),
                    ],
                ),
            ),
            new OA\Response(
                response: 401,
                description: 'Invalid email or password',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string'),
                    ],
                ),
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string'),
                    ],
                ),
            ),
        ],
    )]
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => __('auth.failed'),
            ], Response::HTTP_UNAUTHORIZED);
        }

        if ($user->two_factor_confirmed_at !== null) {
            $code = $credentials['code'] ?? null;
            $recoveryCode = $credentials['recovery_code'] ?? null;

            if (blank($code) && blank($recoveryCode)) {
                return response()->json([
                    'two_factor_required' => true,
                    'message' => __('security.two_factor.required'),
                ], Response::HTTP_ACCEPTED);
            }

            if (! app(TwoFactorService::class)->verifyLogin($user, $code, $recoveryCode)) {
                return response()->json([
                    'message' => __('security.two_factor.invalid_code'),
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $newToken = $user->createToken(
            name: 'auth-token',
            expiresAt: now()->addDays(30),
        );
        $newToken->accessToken->forceFill([
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255),
        ])->save();
        $token = $newToken->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ], Response::HTTP_OK);
    }

    /**
     * Register a new user. The email is marked as verified automatically in local development.
     *
     * @param  RegisterRequest  $request  The validated registration request
     * @param  UserService  $users  Service that creates the user
     * @return JsonResponse 201 with a success message
     */
    #[OA\Post(
        path: '/api/register',
        summary: 'Register a new user',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'John Doe', maxLength: 255),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'user@example.com', maxLength: 255),
                    new OA\Property(property: 'date_of_birth', type: 'string', format: 'date', example: '1995-08-17', nullable: true),
                    new OA\Property(property: 'gender', type: 'string', enum: ['male', 'female'], example: 'male', nullable: true),
                    new OA\Property(property: 'role', type: 'string', example: 'user', nullable: true),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password123', minLength: 8),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'password123', minLength: 8),
                ],
            ),
        ),
        tags: ['Auth'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'User registered',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string'),
                    ],
                ),
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string'),
                    ],
                ),
            ),
        ],
    )]
    public function register(RegisterRequest $request, UserService $users): JsonResponse
    {
        $data = $request->validated();
        $data['role'] = Role::User;

        $result = $users->add($data);

        SendVerifyEmail::dispatch(User::where('email', $data['email'])->firstOrFail());

        return response()->json([
            'message' => $result['message'],
        ], Response::HTTP_CREATED);
    }

    /**
     * Accept a password reset request. When the account exists, a reset token is created
     * and the reset email is queued. The response is the same either way, so it does not reveal accounts.
     *
     * @return JsonResponse 200 with a success message
     */
    #[OA\Post(
        path: '/api/forgot-password',
        summary: 'Request a password reset link',
        tags: ['Auth'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Reset request accepted',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string'),
                    ],
                ),
            ),
        ],
    )]
    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if ($user !== null) {
            $token = Password::broker()->createToken($user);

            SendForgotPasswordEmail::dispatch($user->email, $user->name, $token);
        }

        return response()->json([
            'message' => __('passwords.sent'),
        ], Response::HTTP_OK);
    }

    /**
     * Set a new password using the token from the reset email. All existing API tokens are revoked.
     *
     * @return JsonResponse 200 when the password is changed, 422 when the token or email is invalid
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            $data,
            function (User $user, string $password): void {
                $user->forceFill(['password' => Hash::make($password)])->save();
                $user->tokens()->delete();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json(['message' => __($status)], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json(['message' => __($status)], Response::HTTP_OK);
    }

    /**
     * Revoke the access token used for this request.
     *
     * @return JsonResponse 200 after the token is deleted
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.'], Response::HTTP_OK);
    }

    /**
     * Mark the user's email as verified. The link comes from the verification email and must be signed.
     * On success the browser is sent to the frontend.
     */
    public function verifyEmail(int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort(Response::HTTP_FORBIDDEN);
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return redirect(config('services.frontend.url').'/verifikasi-email?status=verified');
    }

    /**
     * Queue another verification email for the authenticated user.
     *
     * @return JsonResponse 200 when the email is queued or already verified
     */
    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->email_verified_at !== null) {
            return response()->json(['message' => 'Email already verified.'], Response::HTTP_OK);
        }

        SendVerifyEmail::dispatch($user);

        return response()->json(['message' => 'Verification email queued.'], Response::HTTP_OK);
    }

    /**
     * Return the currently authenticated user.
     *
     * @return JsonResponse 200 with the authenticated user
     */
    #[OA\Get(
        path: '/api/user',
        summary: 'Get the authenticated user',
        security: [['sanctum' => []]],
        tags: ['Auth'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The authenticated user',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'integer', example: 1),
                        new OA\Property(property: 'name', type: 'string', example: 'John Doe'),
                        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'user@example.com'),
                        new OA\Property(property: 'date_of_birth', type: 'string', format: 'date', example: '1995-08-17', nullable: true),
                        new OA\Property(property: 'gender', type: 'string', example: 'male', nullable: true, enum: ['male', 'female']),
                        new OA\Property(property: 'role', type: 'string', example: 'user'),
                        new OA\Property(property: 'email_verified_at', type: 'string', format: 'date-time', nullable: true),
                        new OA\Property(property: 'profile', type: 'string', nullable: true),
                        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
                        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
                    ],
                ),
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string'),
                    ],
                ),
            ),
        ],
    )]
    public function getUser(): JsonResponse
    {
        return response()->json(auth()->user(), Response::HTTP_OK);
    }
}
