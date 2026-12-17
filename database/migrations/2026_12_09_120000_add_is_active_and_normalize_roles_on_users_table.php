<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->boolean('is_active')->default(true)->after('role');
            });
        }

        DB::table('users')->where('role', 'encoder')->update(['role' => 'secretariat']);
        DB::table('users')->where('role', 'viewer')->update(['role' => 'council']);
        DB::table('users')->whereNull('role')->orWhere('role', '')->update(['role' => 'council']);

        if (Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')->where('role', 'encoder')->update(['role' => 'secretariat']);
            DB::table('role_permissions')->where('role', 'viewer')->update(['role' => 'council']);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('is_active');
            });
        }
    }
};
