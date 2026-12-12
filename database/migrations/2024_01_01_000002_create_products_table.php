<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('category'); // women|men|kids|unisex|accessories
            $table->string('subcategory')->nullable();
            $table->decimal('base_price', 10, 2);
            $table->json('images')->nullable();
            $table->decimal('rating_rate', 3, 2)->nullable();
            $table->unsignedInteger('rating_count')->nullable();
            $table->string('material')->nullable();
            $table->string('brand')->nullable();
            $table->string('season')->nullable();
            // Flexible apparel attributes (D10) stored as JSON.
            $table->json('attributes')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
