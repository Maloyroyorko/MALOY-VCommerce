<?php
declare(strict_types=1);

namespace MaloyVCommerce\Controllers;

use MaloyVCommerce\Core\Http\Request;
use MaloyVCommerce\Core\Http\Response;
use MaloyVCommerce\Services\Auth\SessionService;

final class SessionController
{
    public function __construct(private readonly SessionService $sessions) {}

    public function login(Request $request): Response
    {
        $type = strtolower(trim(explode(';', self::header($request, 'content-type') ?? '', 2)[0]));
        if ($type !== 'application/json') {
            return Response::json(['error' => 'Content-Type must be application/json.'], 415);
        }
        if (strlen($request->body) > 4096) {
            return Response::json(['error' => 'Request body too large.'], 413);
        }
        try {
            $payload = json_decode($request->body, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return Response::json(['error' => 'Invalid JSON.'], 400);
        }
        if (!is_array($payload) || !is_string($payload['email'] ?? null)
            || !is_string($payload['password'] ?? null)) {
            return Response::json(['error' => 'Email and password are required.'], 422);
        }
        $token = $this->sessions->login($payload['email'], $payload['password'], self::bearer($request));
        return $token === null ? self::unauthorized() : Response::json([
            'access_token' => $token, 'token_type' => 'Bearer',
            'expires_in' => SessionService::LIFETIME_SECONDS,
        ]);
    }

    public function current(Request $request): Response
    {
        $token = self::bearer($request);
        $id = $token === null ? null : $this->sessions->authenticate($token);
        return $id === null ? self::unauthorized() : Response::json(['user_id' => $id]);
    }

    public function logout(Request $request): Response
    {
        $token = self::bearer($request);
        if ($token === null || !$this->sessions->logout($token)) {
            return self::unauthorized();
        }
        return new Response('', 204, ['Cache-Control' => 'no-store']);
    }

    private static function header(Request $request, string $name): ?string
    {
        foreach ($request->headers as $key => $value) {
            if (strtolower((string) $key) === $name && is_string($value)) {
                return $value;
            }
        }
        return null;
    }

    private static function bearer(Request $request): ?string
    {
        return preg_match('/\ABearer ([0-9a-f]{64})\z/i', self::header($request, 'authorization') ?? '', $match)
            ? $match[1] : null;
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
