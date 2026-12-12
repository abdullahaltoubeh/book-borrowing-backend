<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 30)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();

            $table->enum('status', OrderStatus::values())->default(OrderStatus::Preparing->value);
            $table->enum('payment_status', PaymentStatus::values())->default(PaymentStatus::Unpaid->value)->index();

            // Delivery location
            $table->string('delivery_address', 500);
            $table->string('delivery_city', 100);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Payment information (no card data is stored)
            $table->enum('payment_method', PaymentMethod::values());
            $table->string('payment_reference', 100)->nullable();

            $table->string('notes', 1000)->nullable();
            // Always computed by the server from book prices.
            $table->decimal('total_amount', 10, 2)->default(0);

            // Idempotency guard: set once when stock is deducted (status -> sent).
            $table->timestamp('stock_deducted_at')->nullable();
            $table->timestamp('sent_at')->nullable()->index();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
