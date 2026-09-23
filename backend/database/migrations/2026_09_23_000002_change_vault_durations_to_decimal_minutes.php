<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('vaults', function (Blueprint $table) {
            $table->decimal('check_in_interval', 8, 2)->change();
            $table->decimal('grace_period', 8, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('vaults', function (Blueprint $table) {
            $table->unsignedInteger('check_in_interval')->change();
            $table->unsignedInteger('grace_period')->default(0)->change();
        });
    }
};
