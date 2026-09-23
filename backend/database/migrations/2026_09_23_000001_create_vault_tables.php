<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vaults', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedInteger('check_in_interval');
            $table->unsignedInteger('grace_period')->default(0);
            $table->enum('status', ['active', 'in_grace_period', 'released'])->default('active');
            $table->dateTime('last_active_at');
            $table->dateTime('next_check_at')->index();
            $table->dateTime('grace_period_ends_at')->nullable()->index();
            $table->string('token_hash')->nullable();
            $table->dateTime('released_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'next_check_at', 'grace_period_ends_at']);
        });

        Schema::create('vault_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('vault_id')->constrained()->cascadeOnDelete();
            $table->string('email', 254);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['vault_id', 'email']);
        });

        Schema::create('vault_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vault_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('content');
            $table->timestamps();
            $table->index('vault_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vault_items');
        Schema::dropIfExists('vault_recipients');
        Schema::dropIfExists('vaults');
    }
};
