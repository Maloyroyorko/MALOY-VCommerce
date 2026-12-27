<?php
declare(strict_types=1);

namespace MaloyVCommerce\Controllers;

use MaloyVCommerce\Core\Http\Request;
use MaloyVCommerce\Core\Http\Response;
use MaloyVCommerce\Services\Auth\PasswordService;

final class PasswordController
{
    public function __construct(private readonly PasswordService $passwords) {}

    public function change(Request $request): Response
    {
        $authorization = self::header($request, 'authorization') ?? '';
        if (preg_match('/\ABearer ([0-9a-f]{64})\z/i', $authorization, $match) !== 1) {
            return self::unauthorized();
        }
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
        if (!is_array($payload) || !is_string($payload['current_password'] ?? null)
            || !is_string($payload['new_password'] ?? null)) {
            return Response::json(['error' => 'Current and new passwords are required.'], 422);
        }
        try {
            $changed = $this->passwords->change($match[1], $payload['current_password'], $payload['new_password']);
        } catch (\InvalidArgumentException $error) {
            return Response::json(['error' => $error->getMessage()], 422);
        }
        if (!$changed) {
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

    private static function unauthorized(): Response
    {
        return new Response('{"error":"Authentication failed."}', 401, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Cache-Control' => 'no-store',
            'WWW-Authenticate' => 'Bearer',
        ]);
    }
}
