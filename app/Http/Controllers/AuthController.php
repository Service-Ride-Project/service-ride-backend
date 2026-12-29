<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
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

        $token = $user->createToken(
            name: 'auth-token',
            expiresAt: now()->addDays(30),
        )->plainTextToken;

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

        return response()->json([
            'message' => $result['message'],
        ], Response::HTTP_CREATED);
    }

    /**
     * Accept a password reset request. No email is sent yet; this always returns success.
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
    public function forgotPassword(): JsonResponse
    {
        return response()->json([
            'message' => __('passwords.sent'),
        ], Response::HTTP_OK);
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
