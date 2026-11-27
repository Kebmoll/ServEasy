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
        Schema::create('ordenes_servicio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cita_id')->constrained('citas')->cascadeOnDelete();
            $table->text('descripcion_trabajo')->nullable();
            $table->string('vehiculo_marca')->nullable();
            $table->string('vehiculo_modelo')->nullable();
            $table->string('vehiculo_anio')->nullable();
            $table->string('vehiculo_placas')->nullable();
            $table->decimal('mano_obra', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->enum('estado_orden', ['cotizacion', 'confirmada', 'en_proceso', 'completada', 'cancelada'])->default('cotizacion');
            $table->date('fecha');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ordenes_servicio');
    }
};
