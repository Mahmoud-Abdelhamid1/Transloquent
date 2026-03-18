<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('transloquent.table', 'translations'), function (Blueprint $table) {
            $table->id();
            $table->morphs('translatable');       // translatable_id + translatable_type + index
            $table->string('locale', 10);
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(
                ['translatable_id', 'translatable_type', 'locale', 'key'],
                'translatable_locale_key_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('transloquent.table', 'translations'));
    }
};
