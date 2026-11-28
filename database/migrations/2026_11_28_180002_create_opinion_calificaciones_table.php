<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('opinion_calificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opinion_id')->constrained('opiniones')->cascadeOnDelete();
            $table->foreignId('opinion_criterio_id')->constrained('opinion_criterios')->restrictOnDelete();
            $table->string('criterio_nombre', 150);
            $table->unsignedTinyInteger('puntaje');
            $table->timestamps();

            $table->unique(['opinion_id', 'opinion_criterio_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opinion_calificaciones');
    }
};
