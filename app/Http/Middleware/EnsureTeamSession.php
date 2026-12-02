<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTeamSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->has('member_key')) {
            return redirect()->route('login')->with('error', 'Identifícate para continuar.');
        }
        return $next($request);
    }
}
