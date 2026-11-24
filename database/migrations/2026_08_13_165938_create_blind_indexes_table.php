<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blind_indexes', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->string('indexable_type', 64);
            $table->unsignedBigInteger('indexable_id');
            $table->string('name', 64);
            $table->string('value', 64);

            $table->index('indexable_id');
            $table->index(['name', 'value']);
            $table->unique(['indexable_type', 'indexable_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blind_indexes');
    }
};
