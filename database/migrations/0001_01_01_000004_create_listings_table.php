<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('category_id');
            $table->string('title', 200);
            $table->text('description');
            $table->json('ai_analysis')->nullable();
            $table->enum('sell_type', ['direct_buy', 'bid', 'both']);
            $table->decimal('price', 12, 2)->nullable();
            $table->decimal('price_usd', 10, 2)->nullable();
            $table->decimal('ai_estimated_price', 12, 2)->nullable();
            $table->decimal('bid_start_price', 12, 2)->nullable();
            $table->timestamp('bid_end_at')->nullable();
            $table->integer('bid_duration_hours')->nullable();
            $table->decimal('current_bid', 12, 2)->nullable();
            $table->foreignId('current_bidder_id')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('bid_count')->default(0);
            $table->boolean('is_negotiable')->default(false);
            $table->enum('condition', ['new', 'like_new', 'good', 'fair', 'poor']);
            $table->unsignedInteger('city_id');
            $table->string('neighborhood', 100)->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->enum('status', ['pending_review', 'active', 'sold', 'expired', 'removed'])->default('pending_review');
            $table->boolean('is_featured')->default(false);
            $table->integer('view_count')->default(0);
            $table->foreignId('sold_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();

            $table->foreign('category_id')->references('id')->on('categories');
            $table->foreign('city_id')->references('id')->on('cities');

            $table->index('status');
            $table->index('sell_type');
            $table->index('created_at');
            $table->index('bid_end_at');
            $table->fullText(['title', 'description']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
