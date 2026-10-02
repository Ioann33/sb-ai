<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_key_group_usage_daily', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_key_id')->constrained('ai_provider_keys')->restrictOnDelete();
            $table->foreignId('group_id')->constrained('ai_model_groups')->restrictOnDelete();
            $table->date('usage_date');
            $table->unsignedBigInteger('input_tokens')->default(0);
            $table->unsignedBigInteger('reserved_tokens')->default(0);
            $table->unsignedInteger('request_count')->default(0);
            $table->timestamps();

            $table->unique(
                ['api_key_id', 'group_id', 'usage_date'],
                'ai_usage_daily_key_group_date_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_key_group_usage_daily');
    }
};
