<?php
declare(strict_types=1);
namespace MaloyVCommerce\Controllers;

use MaloyVCommerce\Core\Http\{ApiInput,Request,Response};
use MaloyVCommerce\Services\Auth\RecoveryService;

final class RecoveryController
{
    public function __construct(private readonly RecoveryService $recovery) {}

    public function issue(Request $request, string $purpose): Response
    {
        $data = ApiInput::json($request);
        if ($data instanceof Response) return $data;
        if (!is_string($data['email'] ?? null)) return Response::json(['error' => 'Email required.'], 422);
        try { $this->recovery->request($data['email'], $purpose); }
        catch (\Throwable) { error_log('Identity message delivery failed.'); }
        return Response::json(['message' => 'If eligible, a message will be delivered.'], 202);
    }

    public function consume(Request $request, string $purpose): Response
    {
        $data = ApiInput::json($request);
        if ($data instanceof Response) return $data;
        if (!is_string($data['token'] ?? null) || ($purpose === 'reset' && !is_string($data['new_password'] ?? null)))
            return Response::json(['error' => 'Required fields missing.'], 422);
        try { $ok = $this->recovery->consume($data['token'], $purpose, $purpose === 'reset' ? $data['new_password'] : null); }
        catch (\InvalidArgumentException $e) { return Response::json(['error' => $e->getMessage()], 422); }
        return $ok ? new Response('', 204, ['Cache-Control' => 'no-store']) : Response::json(['error' => 'Invalid or expired request.'], 400);
    }
}
