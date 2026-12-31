<?php

namespace App\Http\Middleware;

use Closure;
use DateTimeZone;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Times are stored in UTC and shown to staff in their own zone, which their browser reports
 * in the `viewer_timezone` cookie (resources/js/admin/helpers/core.js). Without it: UTC.
 */
class UseViewerTimezone
{
    public function handle(Request $request, Closure $next): Response
    {
        $zone = $request->cookie('viewer_timezone');

        if (is_string($zone) && in_array($zone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
            config(['app.display_timezone' => $zone]);
        }

        return $next($request);
    }
}
