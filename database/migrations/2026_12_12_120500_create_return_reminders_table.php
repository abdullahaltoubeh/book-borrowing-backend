<?php

use App\Enums\ReminderType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ReminderType::values());
            $table->timestamp('sent_at');

            // Guarantees each reminder type is sent at most once per borrowed book.
            $table->unique(['order_item_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_reminders');
    }
};
