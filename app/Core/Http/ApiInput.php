<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Http;

final class ApiInput
{
    public static function header(Request $request, string $name): string
    {
        $name=strtolower($name);
        foreach ($request->headers as $key => $value) {
            if (strtolower((string) $key) === $name && is_string($value)) return $value;
        }
        return '';
    }

    public static function bearer(Request $request): string
    {
        return preg_match('/\ABearer ([0-9a-f]{64})\z/i', self::header($request, 'authorization'), $m) ? $m[1] : '';
    }

    /** Reject unknown fields before dispatching a mutation to its domain service. */
    public static function allowFields(array $data, array $allowed): void
    {
        if (array_diff(array_keys($data), $allowed) !== []) {
            throw new \InvalidArgumentException('Unexpected request property.');
        }
    }

    public static function json(Request $request, int $maxBytes=8192, int $depth=8, int $objectStatus=422): array|Response
    {
        if (strtolower(trim(explode(';', self::header($request, 'content-type'), 2)[0])) !== 'application/json')
            return Response::json(['error' => 'JSON required.'], 415);
        if (strlen($request->body) > $maxBytes) return Response::json(['error' => 'Body too large.'], 413);
        try { $value = json_decode($request->body, true, $depth, JSON_THROW_ON_ERROR); }
        catch (\JsonException) { return Response::json(['error' => 'Invalid JSON.'], 400); }
        return is_array($value) && str_starts_with(ltrim($request->body), '{') ? $value : Response::json(['error' => 'JSON object required.'], $objectStatus);
    }
}
