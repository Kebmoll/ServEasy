<?php

namespace Database\Factories;

use App\Models\OrdenServicio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrdenServicio>
 */
class OrdenServicioFactory extends Factory
{
    public function definition(): array
    {
        //cita_id, fecha, estado y descripción los pone el seeder (la orden depende de su cita)
        return [
            'mano_obra' => fake()->randomElement([300, 450, 500, 600, 750, 900, 1200, 1500]),
            //el total se recalcula al registrar materiales
            'total' => 0,
            'estado_orden' => 'cotizacion',
            'fecha' => today(),
        ];
    }
}