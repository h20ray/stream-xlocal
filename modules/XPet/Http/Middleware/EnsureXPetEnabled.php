<?php

namespace Modules\XPet\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\XPet\Services\XPetService;
use Symfony\Component\HttpFoundation\Response;

class EnsureXPetEnabled
{
    public function __construct(
        private readonly XPetService $petService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->petService->isEnabled()) {
            return response()->json([
                'status' => false,
                'message' => 'xPet companion system is currently disabled.',
            ], 403);
        }

        return $next($request);
    }
}
