<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Http;

use MaloyVCommerce\Services\Auth\{PermissionService,SessionService};

final class PermissionMiddleware
{
    public function __construct(private readonly SessionService $sessions, private readonly PermissionService $permissions) {}

    public function handle(Request $request, string $permission, callable $next): Response
    {
        $id = $this->sessions->authenticate(ApiInput::bearer($request));
        if ($id === null) return Response::json(['error' => 'Authentication required.'], 401);
        if (!$this->permissions->allows($id, $permission)) return Response::json(['error' => 'Forbidden.'], 403);
        return $next($request, $id);
    }
}
