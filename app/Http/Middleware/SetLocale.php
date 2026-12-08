<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->preferred_locale ?? $request->session()->get('locale', config('locales.default'));
        App::setLocale(is_string($locale) && array_key_exists($locale, config('locales.supported'))
            ? $locale : config('locales.default'));

        return $next($request);
    }
}
