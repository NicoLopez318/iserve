<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureMobileCvuStudent
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user && $user->account_type === 'student' && !$user->isStaff(), 403);
        return $next($request);
    }
}
