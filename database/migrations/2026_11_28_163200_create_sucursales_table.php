<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sucursales', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('direccion')->nullable();
            $table->string('telefono', 50)->nullable();
            $table->string('correo')->nullable();
            $table->string('color', 7)->nullable();
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        $casaCentralId = DB::table('sucursales')->insertGetId([
            'nombre' => 'Casa Central',
            'activo' => true,
            'orden' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('turnos', function (Blueprint $table) {
            $table->foreignId('sucursal_id')
                ->nullable()
                ->after('id')
                ->constrained('sucursales')
                ->nullOnDelete();

            $table->index(['sucursal_id', 'estado', 'inicio']);
        });

        DB::table('turnos')->update(['sucursal_id' => $casaCentralId]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->dropIndex(['sucursal_id', 'estado', 'inicio']);
            $table->dropConstrainedForeignId('sucursal_id');
        });

        Schema::dropIfExists('sucursales');
    }
};
