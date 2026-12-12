<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            // RESTRICT: a category that still has books cannot be deleted.
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title')->index();
            $table->string('author')->index();
            $table->text('description')->nullable();
            // Currently available copies. UNSIGNED makes negative stock impossible at DB level.
            $table->unsignedInteger('quantity')->default(0);
            $table->decimal('price', 10, 2);
            $table->string('cover_image')->nullable();
            $table->timestamps();
            // Soft deletes keep historical orders intact.
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
