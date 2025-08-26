- composer require spatie/laravel-analytics
- php artisan make:migration create_user_visits_table

		use Illuminate\Database\Migrations\Migration;
		use Illuminate\Database\Schema\Blueprint;
		use Illuminate\Support\Facades\Schema;

		class CreateUserVisitsTable extends Migration
		{
			public function up()
			{
				Schema::create('user_visits', function (Blueprint $table) {
					$table->id();
					$table->string('device_id')->unique(); // Store device ID (or IP address)
					$table->unsignedInteger('visit_count')->default(0);
					$table->boolean('is_blocked')->default(false);
					$table->timestamps();
				});
			}
			public function down()
			{
				Schema::dropIfExists('user_visits');
			}
		}

- php artisan migrate
- php artisan make:middleware TrackUserVisits

		namespace App\Http\Middleware;
		use Closure;
		use Illuminate\Support\Facades\DB;
		use Illuminate\Support\Str;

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

- Register Middleware
- In app/Http/Kernel.php, register the middleware:

		protected $middleware = [
			// Other middleware...
			\App\Http\Middleware\TrackUserVisits::class,
		];

- I face a problem that visite_count always add +4 [solve code]
- https://chatgpt.com/c/6779500c-0188-8003-854d-f6f0afdcc495

		1. Check Middleware Registration (In app/Http/Kernel.php)

			protected $middleware = [
				// Only register once
				\App\Http\Middleware\TrackUserVisits::class,
			];

		Also, check for any duplicated entries in $middlewareGroups or $routeMiddleware:

		protected $middlewareGroups = [
			'web' => [
				// Make sure it's not here if already in the global middleware
			],
			'api' => [
				// Avoid duplicate registration here too
			],
		];

		2. Check for Multiple Route Calls
			Route::middleware(['track.visits'])->group(function () {
				Route::get('/', [HomeController::class, 'index']);
			});

		In Kernel.php:

		protected $routeMiddleware = [
			'track.visits' => \App\Http\Middleware\TrackUserVisits::class,
		];

		It is no need but you can see for better code
		3. Optimize the Database Update Logic
		To prevent duplicate updates, use Eloquent instead of raw queries with conditions to ensure atomic updates:


- middlewire/TrackUserVisits.php

		use App\Models\UserVisit;

		public function handle($request, Closure $next)
		{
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


- if avoid auto block

- Optimized Code Without $visitThreshold

		public function handle($request, Closure $next)
		{
			$deviceId = md5($request->ip() . $request->userAgent());

			// Create or get the existing record for the device
			$userVisit = UserVisit::firstOrCreate(
				['device_id' => $deviceId],
				['visit_count' => 0]
			);

			// Increment the visit count atomically
			$userVisit->increment('visit_count');

			return $next($request);
		}

- user_visits

		id, device_id, visite_count, is_blocked
		id, user_name, device_id, ip, device, browser, platform, country, region, city, user_agent