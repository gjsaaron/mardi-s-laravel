<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_program_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('program_name', 120)->default('Bliss Club Loyalty');
            $table->unsignedInteger('stamps_required')->default(5);
            $table->string('reward_title', 160)->default('Free Mini Grazing Box or 10% Off Next Booking');
            $table->text('reward_description');
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('loyalty_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->unique()->constrained('customers')->cascadeOnDelete();
            $table->string('card_code', 32)->unique();
            $table->unsignedInteger('current_stamps')->default(0);
            $table->unsignedInteger('lifetime_stamps')->default(0);
            $table->unsignedInteger('rewards_available')->default(0);
            $table->unsignedInteger('rewards_redeemed')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_stamped_at')->nullable();
            $table->timestamps();

            $table->index(['rewards_available', 'current_stamps']);
        });

        Schema::create('loyalty_stamp_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loyalty_card_id')->constrained('loyalty_cards')->cascadeOnDelete();
            $table->string('event_type', 20); // Stamp, Redeem, Adjustment
            $table->integer('stamps_delta')->default(0);
            $table->integer('rewards_delta')->default(0);
            $table->unsignedInteger('resulting_stamps')->default(0);
            $table->unsignedInteger('resulting_rewards_available')->default(0);
            $table->foreignId('related_booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['loyalty_card_id', 'created_at']);
            $table->index(['event_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_stamp_events');
        Schema::dropIfExists('loyalty_cards');
        Schema::dropIfExists('loyalty_program_settings');
    }
};
