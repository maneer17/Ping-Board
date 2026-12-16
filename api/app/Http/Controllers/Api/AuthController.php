<?php

namespace App\Http\Controllers\Api;

use App\Actions\Auth\LoginUserAction;
use App\Actions\Auth\LogoutUserAction;
use App\Actions\Auth\RegisterUserAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    /**
     * Register a new user and log them in.
     *
     * Generates a unique status_slug for the user's public status page.
     */
    public function register(RegisterRequest $request, RegisterUserAction $action): JsonResponse
    {
        $user = $action->execute($request->validated());

        return (new UserResource($user))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Authenticate with email and password, starting a session.
     *
     * Credential failures return a generic message so an email's existence is never revealed.
     */
    public function login(LoginRequest $request, LoginUserAction $action): UserResource
    {
        $user = $action->execute($request->validated(), $request);

        return new UserResource($user);
    }

    /**
     * End the authenticated user's session.
     */
    public function logout(Request $request, LogoutUserAction $action): Response
    {
        $action->execute($request);

        return response()->noContent();
    }

    /**
     * Get the currently authenticated user.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
