<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_model_groups', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 32);
            $table->string('code', 64);
            $table->unsignedInteger('daily_input_token_limit');
            $table->boolean('is_reserve')->default(false);
            $table->unsignedInteger('reserve_input_tokens')->default(20000);
            $table->timestamps();

            $table->unique(['provider', 'code']);
            $table->unique(['provider', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_model_groups');
    }
};
