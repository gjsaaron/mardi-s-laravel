<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 160);
            $table->string('phone_raw', 40);
            $table->string('phone_normalized', 32)->unique();
            $table->string('email', 160)->nullable();
            $table->unsignedInteger('total_bookings_count')->default(0);
            $table->boolean('is_repeat_customer')->default(false);
            $table->timestamps();

            $table->index(['is_repeat_customer', 'total_bookings_count']);
            $table->index('email');
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 32)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('event_type', 100);
            $table->date('event_date');
            $table->string('event_time', 20)->nullable();
            $table->text('event_location');
            $table->string('booking_source', 30)->default('Web_Standard');
            $table->string('status', 30)->default('Pending Review');
            $table->text('special_requests')->nullable();
            $table->text('promo_notes')->nullable();
            $table->string('custom_package_label', 150)->nullable();
            $table->string('custom_pax_label', 100)->nullable();
            $table->decimal('total_price', 12, 2)->default(0);
            $table->decimal('down_payment_verified', 12, 2)->default(0);
            $table->decimal('amount_paid_total', 12, 2)->default(0);
            $table->decimal('balance_due', 12, 2)->default(0);
            $table->boolean('is_fully_paid')->default(false);
            $table->timestamp('dp_reminder_sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'event_date']);
            $table->index(['event_date', 'created_at']);
            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('item_type', 20); // Package, Addon, Custom
            $table->foreignId('package_tier_id')->nullable()->constrained('package_tiers')->restrictOnDelete();
            $table->foreignId('addon_tier_id')->nullable()->constrained('addon_tiers')->restrictOnDelete();
            $table->string('custom_label', 180)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2)->default(0);
            $table->timestamps();

            $table->index('booking_id');
        });

        Schema::create('payment_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('payment_stage', 20); // Down_Payment, Full_Balance
            $table->decimal('amount_claimed', 12, 2);
            $table->string('reference_number', 120)->nullable();
            $table->string('file_path', 255);
            $table->string('verification_status', 20)->default('Pending'); // Pending, Verified, Rejected
            $table->decimal('verified_amount', 12, 2)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamps();

            $table->index(['booking_id', 'uploaded_at']);
            $table->index(['verification_status', 'uploaded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_proofs');
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('customers');
    }
};
