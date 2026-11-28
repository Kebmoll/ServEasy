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
        Schema::create('materiales', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('categoria');
            //herramienta no descuenta stock, solo se registra como usada
            $table->enum('tipo', ['material', 'herramienta'])->default('material');
            //unidad aplica a costo y stock (metro, pieza...)
            $table->string('unidad');
            $table->decimal('costo_unitario', 10, 2)->default(0);
            //decimal y no entero porque hay cosas que se miden en fracciones (ej. 2.5 metros)
            $table->decimal('stock', 10, 2)->default(0);
            $table->decimal('stock_minimo', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('materiales');
    }
};
