<?php

declare(strict_types=1);

namespace App\Modules\Pemda\Http\Middleware;

use App\Modules\Core\Auth\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware alias `pemda.write` (PRD Pemda DP10, §6.8).
 *
 * Rejects write requests to global price_standards from demo Pemda accounts at the backend
 * so demo visitors cannot mutate real regency catalogs.
 */
final class BlockDemoPemdaWrites
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->village?->is_demo === true) {
            return back()->with('error', 'Mode demo: katalog hanya bisa dilihat');
        }

        return $next($request);
    }
}
