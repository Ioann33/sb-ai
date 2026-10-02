<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_provider_keys', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 32);
            $table->string('label', 100);
            $table->text('api_key');
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('is_enabled')->default(true);
            $table->boolean('is_current')->default(false);
            $table->date('last_alerted_on')->nullable();
            $table->timestamps();

            $table->index('provider');
        });

        DB::statement(
            'CREATE UNIQUE INDEX ai_provider_keys_one_current_per_provider ON ai_provider_keys (provider) WHERE is_current',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_provider_keys');
    }
};
