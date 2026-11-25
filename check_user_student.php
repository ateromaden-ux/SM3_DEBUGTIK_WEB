<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Users count: " . App\Models\User::count() . "\n";
foreach(App\Models\User::take(5)->get() as $u) {
    echo "  User: {$u->id} - {$u->name} ({$u->email})\n";
}

echo "\nStudents count: " . App\Models\Student::count() . "\n";
foreach(App\Models\Student::take(5)->get() as $s) {
    echo "  Student: {$s->id} - {$s->name} ({$s->email})\n";
}

echo "\nPassword Reset Tokens table exists: " . (Illuminate\Support\Facades\Schema::hasTable('password_reset_tokens') ? 'YES' : 'NO') . "\n";
if (Illuminate\Support\Facades\Schema::hasTable('password_reset_tokens')) {
    echo "Columns: " . json_encode(Illuminate\Support\Facades\Schema::getColumnListing('password_reset_tokens')) . "\n";
}
