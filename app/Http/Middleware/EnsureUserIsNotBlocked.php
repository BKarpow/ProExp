<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotBlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        // Перевіряємо, чи користувач увійшов і чи заблокований
        if (Auth::check() && Auth::user()->isBlocked()) {

            // Якщо це API-запит, повертаємо JSON
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Ваш акаунт заблоковано.'], 403);
            }

            // Для веб-запитів: виходимо з системи та перенаправляємо на сторінку входу
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Ваш акаунт заблоковано. Зверніться до адміністратора.',
            ]);
        }

        return $next($request);
    }
}
