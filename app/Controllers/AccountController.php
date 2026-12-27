<?php
declare(strict_types=1);
namespace MaloyVCommerce\Controllers;

use MaloyVCommerce\Core\Http\{ApiInput,Request,Response};
use MaloyVCommerce\Services\Auth\AccountService;

final class AccountController
{
    public function __construct(private readonly AccountService $accounts) {}

    public function handle(Request $request, int $user, string $action): Response
    {
        try {
            if ($action === 'profile.read') return Response::json($this->accounts->profile($user));
            if ($action === 'address.list') return Response::json(['addresses' => $this->accounts->addresses($user)]);
            if ($action === 'session.list') return Response::json(['sessions' => $this->accounts->sessions($user)]);
            if ($action === 'audit.list') return Response::json(['events' => $this->accounts->audit($user)]);
            if ($action === 'admin.summary') return Response::json($this->accounts->summary());
            if ($action === 'profile.clear') { $this->accounts->updateProfile($user, []); return self::empty(); }
            $data = ApiInput::json($request);
            if ($data instanceof Response) return $data;
            $addressFields = ['label','recipient_name','phone','address_line_1','address_line_2','city','region','postal_code','country_code','is_default'];
            ApiInput::allowFields($data, match ($action) {
                'profile.update' => ['display_name','phone','date_of_birth'],
                'address.create' => $addressFields,
                'address.update' => ['id', ...$addressFields],
                'address.delete', 'session.revoke' => ['id'],
                default => [],
            });
            if ($action === 'profile.update') { $this->accounts->updateProfile($user, $data); return self::empty(); }
            if ($action === 'address.create') return Response::json(['id' => $this->accounts->saveAddress($user, null, $data)], 201);
            $id = $data['id'] ?? null;
            if (!is_int($id) || $id <= 0) return Response::json(['error' => 'Valid ID required.'], 422);
            $ok = match ($action) {
                'address.update' => $this->accounts->saveAddress($user, $id, $data) !== null,
                'address.delete' => $this->accounts->deleteAddress($user, $id),
                'session.revoke' => $this->accounts->revokeSession($user, $id),
                default => false,
            };
            return $ok ? self::empty() : Response::json(['error' => 'Not found.'], 404);
        } catch (\InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        }
    }
    private static function empty(): Response { return new Response('', 204, ['Cache-Control' => 'no-store']); }
}
