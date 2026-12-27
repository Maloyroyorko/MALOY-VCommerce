<?php
declare(strict_types=1);

namespace MaloyVCommerce\Controllers;

use MaloyVCommerce\Core\Http\Request;
use MaloyVCommerce\Core\Http\ApiInput;
use MaloyVCommerce\Core\Http\Response;
use MaloyVCommerce\Services\Auth\SessionService;

final class SessionController
{
    public function __construct(private readonly SessionService $sessions) {}

    public function login(Request $request): Response
    {
        $payload=ApiInput::json($request,4096);
        if($payload instanceof Response)return $payload;
        if (!is_array($payload) || !is_string($payload['email'] ?? null)
            || !is_string($payload['password'] ?? null)) {
            return Response::json(['error' => 'Email and password are required.'], 422);
        }
        $token = $this->sessions->login($payload['email'], $payload['password'], (ApiInput::bearer($request) ?: null));
        return $token === null ? self::unauthorized() : Response::json([
            'access_token' => $token, 'token_type' => 'Bearer',
            'expires_in' => SessionService::LIFETIME_SECONDS,
        ]);
    }

    public function current(Request $request): Response
    {
        $token = (ApiInput::bearer($request) ?: null);
        $id = $token === null ? null : $this->sessions->authenticate($token);
        return $id === null ? self::unauthorized() : Response::json(['user_id' => $id]);
    }

    public function logout(Request $request): Response
    {
        $token = (ApiInput::bearer($request) ?: null);
        if ($token === null || !$this->sessions->logout($token)) {
            return self::unauthorized();
        }
        return new Response('', 204, ['Cache-Control' => 'no-store']);
    }

    private static function unauthorized(): Response
    {
        return new Response('{"error":"Authentication failed."}', 401, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Cache-Control' => 'no-store',
            'WWW-Authenticate' => 'Bearer',
        ]);
    }
}
