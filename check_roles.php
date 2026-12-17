<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

echo "Users in database:\n";
$users = User::all(['id', 'name', 'email', 'role']);
foreach ($users as $user) {
    echo "- {$user->name} ({$user->email}): role = {$user->role}\n";
}
