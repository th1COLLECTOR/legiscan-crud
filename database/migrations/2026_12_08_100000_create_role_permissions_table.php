<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('role', 32);
            $table->string('capability', 64);
            $table->boolean('allowed')->default(false);
            $table->timestamps();

            $table->unique(['role', 'capability']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};
