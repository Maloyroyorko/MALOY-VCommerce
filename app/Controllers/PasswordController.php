<?php
declare(strict_types=1);

namespace MaloyVCommerce\Controllers;

use MaloyVCommerce\Core\Http\Request;
use MaloyVCommerce\Core\Http\ApiInput;
use MaloyVCommerce\Core\Http\Response;
use MaloyVCommerce\Services\Auth\PasswordService;

final class PasswordController
{
    public function __construct(private readonly PasswordService $passwords) {}

    public function change(Request $request): Response
    {
        $token=ApiInput::bearer($request);
        if($token==='')return self::unauthorized();
        $payload=ApiInput::json($request,4096);
        if($payload instanceof Response)return $payload;
        if (!is_array($payload) || !is_string($payload['current_password'] ?? null)
            || !is_string($payload['new_password'] ?? null)) {
            return Response::json(['error' => 'Current and new passwords are required.'], 422);
        }
        try {
            $changed = $this->passwords->change($token, $payload['current_password'], $payload['new_password']);
        } catch (\InvalidArgumentException $error) {
            return Response::json(['error' => $error->getMessage()], 422);
        }
        if (!$changed) {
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
