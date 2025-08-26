<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TrackUserVisits
{
    public function handle($request, Closure $next)
    {      
        // Generate a unique device ID based on the user agent and IP address
        $deviceId = md5($request->ip() . $request->userAgent());
    
        // Define the visit threshold
        $visitThreshold = 10;
    
        // Find or create a record for the user's device
        $userVisit = DB::table('user_visits')->where('device_id', $deviceId)->first();
    
        if (!$userVisit) {
            // Create a new record if it doesn't exist
            DB::table('user_visits')->insert([
                'device_id' => $deviceId,
                'visit_count' => 1,
                'is_blocked' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } elseif ($userVisit->is_blocked) {
            // Block the user if they are flagged as blocked
            return response('Access Denied. You have been blocked.', 403);
        } else {
            // Increment the visit count
            DB::table('user_visits')->where('device_id', $deviceId)->update([
                'visit_count' => $userVisit->visit_count + 1,
                'is_blocked' => ($userVisit->visit_count + 1 >= $visitThreshold),
                'updated_at' => now(),
            ]);
    
            // Check if user exceeds the visit threshold
            if ($userVisit->visit_count + 1 >= $visitThreshold) {
                return response('Access Denied. You have been blocked.', 403);
            }
        }
    
        return $next($request);
    }
}