<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\MaintenanceManager;
use App\Support\Roles;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. If maintenance mode is not active, allow all requests
        if (! MaintenanceManager::isEnabled()) {
            return $next($request);
        }

        // 2. Allow role 'master' full access to everything
        $user = $request->user();
        if ($user && $user->hasRole(Roles::MASTER)) {
            return $next($request);
        }

        // 3. Allowed routes for authentication and essential assets
        if ($this->shouldPassThrough($request)) {
            return $next($request);
        }

        // 4. Return 503 response with JSON for API/AJAX or Blade view for web
        $status = MaintenanceManager::status();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'maintenance' => true,
                'title' => $status['title'],
                'message' => $status['message'],
                'end_time' => $status['end_time'],
            ], 503);
        }

        return response()->view('errors.maintenance', [
            'maintenance' => $status,
            'currentUser' => $user,
        ], 503);
    }

    /**
     * Determine if the request should bypass the maintenance block.
     */
    protected function shouldPassThrough(Request $request): bool
    {
        // Allowed route names
        $allowedRoutes = [
            'login',
            'logout',
        ];

        foreach ($allowedRoutes as $route) {
            if ($request->routeIs($route)) {
                return true;
            }
        }

        // Allowed URI patterns
        $allowedPatterns = [
            'login',
            'logout',
            'up',
            'build/*',
            'livewire/*',
            'favicon.ico',
        ];

        foreach ($allowedPatterns as $pattern) {
            if ($request->is($pattern)) {
                return true;
            }
        }

        return false;
    }
}

