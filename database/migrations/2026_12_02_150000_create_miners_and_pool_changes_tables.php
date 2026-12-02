<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('miners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->ipAddress('ip_address');
            $table->string('pool_url');
            $table->string('worker_name');
            $table->unsignedBigInteger('pool_version')->default(0);
            $table->timestamps();
        });

        Schema::create('miner_pool_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('miner_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('old_pool_url');
            $table->string('new_pool_url');
            $table->ipAddress('request_ip');
            $table->dateTime('changed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('miner_pool_changes');
        Schema::dropIfExists('miners');
    }
};
