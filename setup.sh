#!/bin/sh
set -eu
# Create a fresh Laravel application without changing an existing project.
test ! -e crm || { echo 'crm already exists. Choose a fresh directory.'; exit 1; }
composer create-project --no-interaction --prefer-dist laravel/laravel crm '^12.0'
cp api.php crm/routes/api.php
cp TicketTest.php crm/tests/Feature/TicketTest.php
cd crm
sed -i '/web: .*routes\/web.php/a\        api: __DIR__."/../routes/api.php",' bootstrap/app.php
sed -i '/withMiddleware(function/a\        $middleware->alias(["staff" => \\App\\Http\\Middleware\\Staff::class]);' bootstrap/app.php
mkdir -p app/Http/Middleware
cat > app/Http/Middleware/Staff.php <<'PHP'
<?php
namespace App\Http\Middleware;

class Staff
{
    public function handle($request, $next)
    {
        $token = (string) config('staff.token');
        abort_if($token === '' || !hash_equals($token, (string) $request->bearerToken()), 401);
        return $next($request);
    }
}
PHP
echo "<?php return ['token' => env('STAFF_TOKEN')];" > config/staff.php
php -r 'file_put_contents(".env", PHP_EOL."STAFF_TOKEN=".bin2hex(random_bytes(24)).PHP_EOL, FILE_APPEND);'
cat > database/migrations/2026_01_01_000001_create_tickets.php <<'PHP'
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('subject');
            $table->string('customer');
            $table->string('priority');
            $table->string('state');
            $table->string('agent')->nullable();
            $table->unsignedInteger('version');
            $table->timestamps();
            $table->index(['state','priority']);
        });
    }
    public function down(): void { Schema::dropIfExists('tickets'); }
};
PHP
php artisan migrate --force
php artisan test --filter=TicketTest
