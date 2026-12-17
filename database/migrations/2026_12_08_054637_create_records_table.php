<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('records', function (Blueprint $table) {
            $table->id();
            $table->string('file_hash', 64)->nullable()->index();
            $table->string('file_path')->nullable();
            $table->string('document_type');
            $table->string('document_number');
            $table->string('series_year', 4)->default('2026');
            $table->text('title');
            $table->string('author')->nullable();
            $table->string('sc_code', 7)->nullable();
            $table->string('status')->default('1st Reading');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('records');
    }
};
