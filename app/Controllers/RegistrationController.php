<?php
declare(strict_types=1);

namespace MaloyVCommerce\Controllers;

use InvalidArgumentException;
use MaloyVCommerce\Core\Http\Request;
use MaloyVCommerce\Core\Http\ApiInput;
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
        $payload=ApiInput::json($request,8192,16,400);
        if($payload instanceof Response)return $payload;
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
