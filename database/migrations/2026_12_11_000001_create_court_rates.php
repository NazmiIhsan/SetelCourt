<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('court_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_id')->constrained()->cascadeOnDelete();
            $table->string('label', 60)->nullable();
            $table->json('days');                          // ISO weekdays: 1 = Monday ... 7 = Sunday
            $table->unsignedTinyInteger('start_hour');     // inclusive, 0-23
            $table->unsignedTinyInteger('end_hour');       // exclusive, 1-24
            $table->unsignedInteger('rate_cents');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('court_rates');
    }
};
