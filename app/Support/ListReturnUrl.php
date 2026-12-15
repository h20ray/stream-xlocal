<?php

namespace App\Support;

use Illuminate\Http\Request;

final class ListReturnUrl
{
    private const SESSION_PREFIX = 'list_return_url.';

    public static function remember(Request $request, string $key): void
    {
        $uri = $request->getRequestUri();

        if (! self::isSafeRelativePath($uri)) {
            return;
        }

        $request->session()->put(self::SESSION_PREFIX.$key, $uri);
    }

    public static function resolve(Request $request, string $key, string $fallback): string
    {
        $stored = $request->session()->get(self::SESSION_PREFIX.$key);

        if (is_string($stored) && self::isSafeRelativePath($stored)) {
            return $stored;
        }

        return $fallback;
    }

    private static function isSafeRelativePath(string $uri): bool
    {
        return str_starts_with($uri, '/') && ! str_starts_with($uri, '//');
    }
}
