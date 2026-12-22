<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Date;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $userLocale = $request->user()?->locale;
        $locale = $userLocale instanceof Locale
            ? $userLocale->value
            : config('app.locale', Locale::English->value);

        App::setLocale($locale);
        Date::setLocale($locale);

        return $next($request);
    }
}
