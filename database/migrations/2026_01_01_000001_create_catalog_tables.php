<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->text('description')->default('');
            $table->text('inclusions_text')->default('');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('package_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->unsignedInteger('pax_count');
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['package_id', 'pax_count']);
            $table->index(['package_id', 'is_active', 'pax_count']);
        });

        Schema::create('addons', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->text('description')->default('');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('addon_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('addon_id')->constrained('addons')->cascadeOnDelete();
            $table->string('pax_label', 80);
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['addon_id', 'pax_label']);
            $table->index(['addon_id', 'is_active']);
        });

        Schema::create('daily_capacities', function (Blueprint $table) {
            $table->date('calendar_date')->primary();
            $table->unsignedInteger('max_events')->default(3);
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_capacities');
        Schema::dropIfExists('addon_tiers');
        Schema::dropIfExists('addons');
        Schema::dropIfExists('package_tiers');
        Schema::dropIfExists('packages');
    }
};
