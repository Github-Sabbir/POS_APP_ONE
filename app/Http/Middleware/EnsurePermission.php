<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        if (!$user) return response()->json(['message' => 'Unauthenticated.'], 401);

        $isSuperAdmin = $user->roles()->whereIn('name', ['Super Admin', 'Administrator'])->exists();
        $direct = $user->permissions()->where('key', $permission)->first();
        $directAllowed = $direct && (bool) $direct->pivot->allowed;
        $roleAllowed = $user->roles()->whereHas('permissions', fn ($q) => $q->where('key', $permission))->exists();

        if (!$isSuperAdmin && !($direct ? $directAllowed : $roleAllowed)) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }
        return $next($request);
    }
}
