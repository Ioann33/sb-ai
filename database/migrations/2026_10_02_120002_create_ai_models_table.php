<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 32);
            $table->string('model', 128);
            $table->unsignedBigInteger('group_id')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'model']);
            $table->foreign(['provider', 'group_id'])
                ->references(['provider', 'id'])
                ->on('ai_model_groups')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_models');
    }
};
