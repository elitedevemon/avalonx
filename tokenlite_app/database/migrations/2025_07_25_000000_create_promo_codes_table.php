<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedInteger('bonus');
            $table->unsignedInteger('limit')->nullable();
            $table->unsignedInteger('used')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('promo_codes');
    }
};
