<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name_ku', 100);
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->boolean('is_active')->default(true);
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 15)->unique();
            $table->string('name', 100);
            $table->string('avatar_url', 255)->nullable();
            $table->unsignedInteger('city_id')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_shop')->default(false);
            $table->integer('trust_score')->default(50);
            $table->integer('total_sales')->default(0);
            $table->enum('lang', ['ku', 'ar', 'en'])->default('ku');
            $table->enum('status', ['active', 'suspended', 'banned'])->default('active');
            $table->string('fcm_token', 255)->nullable();
            $table->timestamps();

            $table->foreign('city_id')->references('id')->on('cities')->nullOnDelete();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('cities');
    }
};
