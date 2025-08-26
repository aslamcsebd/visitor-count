<?php

namespace App\Http\Middleware;

use Closure;
// php artisan make:middleware TrackUserInfo
// composer require jenssegers/agent
use Jenssegers\Agent\Agent;

// composer require guzzlehttp/guzzle

use Illuminate\Http\Request;
use App\Models\UserVisitorInfo;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class TrackUserInfo
{
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();
        $userAgent = $request->userAgent();
        $deviceId = md5($ip . $userAgent);

        $agent = new Agent();
        $device = $agent->device();
        $browser = $agent->browser();
        $platform = $agent->platform();

        $locationResponse = Http::get("https://ipinfo.io/{$ip}/json");
        $location = $locationResponse->json();

        $userInfo = [
            'device_id' => $deviceId,
            'ip'        => $ip,
            'device'    => $device,
            'browser'   => $browser,
            'platform'  => $platform,
            'country'   => $location['country'] ?? 'Unknown',
            'region'    => $location['region'] ?? 'Unknown',
            'city'      => $location['city'] ?? 'Unknown',
            'user_agent' => $userAgent,
        ];

        // dd($userInfo);
        UserVisitorInfo::create($userInfo);


        $deviceId = md5($request->ip() . $request->userAgent());
    $visitThreshold = 10;

    $userVisit = UserVisit::firstOrCreate(
        ['device_id' => $deviceId],
        ['visit_count' => 0, 'is_blocked' => false]
    );

    if ($userVisit->is_blocked) {
        return response('Access Denied. You have been blocked.', 403);
    }

    // Use atomic increment to avoid race conditions
    $userVisit->increment('visit_count');

    if ($userVisit->visit_count >= $visitThreshold) {
        $userVisit->update(['is_blocked' => true]);
        return response('Access Denied. You have been blocked.', 403);
    }


        


        return $next($request);
    }
}