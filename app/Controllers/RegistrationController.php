<?php
declare(strict_types=1);

namespace MaloyVCommerce\Controllers;

use InvalidArgumentException;
use MaloyVCommerce\Core\Http\Request;
use MaloyVCommerce\Core\Http\Response;
use MaloyVCommerce\Services\Auth\RegistrationService;
use Throwable;

final class RegistrationController
{
    public function __construct(private readonly RegistrationService $registration)
    {
    }

    public function register(Request $request): Response
    {
        $contentType = '';
        foreach ($request->headers as $name => $value) {
            if (strtolower((string) $name) === 'content-type') {
                $contentType = strtolower(trim(explode(';', (string) $value, 2)[0]));
                break;
            }
        }
        if ($contentType !== 'application/json') {
            return Response::json(['error' => 'Content-Type must be application/json.'], 415);
        }

        if (strlen($request->body) > 8192) return Response::json(['error' => 'Body too large.'], 413);
        try {
            $payload = json_decode($request->body, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return Response::json(['error' => 'Request body must be valid JSON.'], 400);
        }

        if (!is_array($payload) || array_is_list($payload)) {
            return Response::json(['error' => 'A JSON object is required.'], 400);
        }
        if (!isset($payload['email'], $payload['password']) ||
            !is_string($payload['email']) || !is_string($payload['password'])) {
            return Response::json(['error' => 'Email and password are required.'], 422);
        }

        try {
            // The service intentionally returns no account-existence signal.
            $this->registration->register($payload['email'], $payload['password']);
        } catch (InvalidArgumentException $exception) {
            return Response::json(['error' => $exception->getMessage()], 422);
        } catch (Throwable $exception) {
            throw $exception;
        }

        return Response::json([
            'message' => 'Registration request received. Request email verification to activate your account.',
        ], 202);
    }
}
