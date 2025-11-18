<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Tên tenant (ví dụ: "Phòng khám ABC")
            $table->string('domain')->unique(); // Domain hoặc subdomain (ví dụ: "abc" hoặc "abc.phongkham.com")
            $table->string('database')->unique(); // Tên database (ví dụ: "phongkham_abc")
            $table->string('db_host')->default('127.0.0.1');
            $table->string('db_port')->default('3306');
            $table->string('db_username')->default('root');
            $table->string('db_password')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable(); // Các cài đặt tùy chỉnh cho tenant
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
