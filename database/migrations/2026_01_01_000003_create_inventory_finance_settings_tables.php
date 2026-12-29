<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('item_name', 150)->unique();
            $table->string('category', 80);
            $table->string('unit_of_measure', 40);
            $table->decimal('current_stock', 12, 2)->default(0);
            $table->decimal('reorder_threshold', 12, 2)->default(0);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category', 'is_active']);
        });

        Schema::create('package_consumable_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_tier_id')->nullable()->constrained('package_tiers')->cascadeOnDelete();
            $table->foreignId('addon_tier_id')->nullable()->constrained('addon_tiers')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->decimal('required_quantity', 12, 2);
            $table->timestamps();

            $table->index(['package_tier_id', 'inventory_item_id']);
            $table->index(['addon_tier_id', 'inventory_item_id']);
        });

        Schema::create('inventory_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->string('change_type', 30); // Stock_In, Manual_Usage, Spoilage_Adjustment, Event_Deduction, Initial_Import
            $table->decimal('quantity_change', 12, 2);
            $table->decimal('resulting_stock', 12, 2);
            $table->foreignId('related_booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['inventory_item_id', 'created_at']);
        });

        Schema::create('transactions_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->string('transaction_type', 20); // Money_In, Money_Out
            $table->string('category', 80);
            $table->text('description');
            $table->decimal('amount', 12, 2);
            $table->date('transaction_date');
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['transaction_date', 'transaction_type']);
            $table->index(['transaction_type', 'category', 'transaction_date']);
            $table->index('booking_id');
        });

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('notification_type', 40);
            $table->string('title', 160);
            $table->text('message');
            $table->foreignId('related_booking_id')->nullable()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('related_inventory_item_id')->nullable()->constrained('inventory_items')->cascadeOnDelete();
            $table->boolean('is_read')->default(false);
            $table->boolean('email_sent')->default(false);
            $table->timestamps();

            $table->index(['is_read', 'created_at']);
            $table->index(['notification_type', 'related_inventory_item_id', 'is_read'], 'idx_app_notif_low_stock');
        });

        Schema::create('site_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('business_name', 160);
            $table->string('tagline', 255)->default('');
            $table->string('contact_mobile', 40);
            $table->string('contact_email', 160);
            $table->string('business_address', 255)->default('Real, Calamba, Laguna');
            $table->string('payment_number', 60);
            $table->decimal('down_payment_rate', 4, 2)->default(0.50);
            $table->unsignedInteger('prep_lead_days')->default(3);
            $table->unsignedInteger('stock_alert_min_days')->default(3);
            $table->unsignedInteger('stock_alert_max_days')->default(7);
            $table->unsignedInteger('default_daily_capacity')->default(3);
            $table->json('payment_channels')->nullable();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('app_notifications');
        Schema::dropIfExists('transactions_ledger');
        Schema::dropIfExists('inventory_logs');
        Schema::dropIfExists('package_consumable_mappings');
        Schema::dropIfExists('inventory_items');
    }
};
