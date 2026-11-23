<?php

namespace Database\Factories;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

class TecnicoFactory extends Factory
{
    public function definition(): array
    {
        return [
            //usuario::factory() crea un usuario nuevo automáticamente
            //y usa su id aquí, para que cada técnico tenga su propia cuenta
            'usuario_id' => Usuario::factory(),

            'especialidad' => fake()->randomElement(['electricista', 'plomero', 'mecanico']),
            'telefono' => fake()->numerify('##########'),
            'correo' => fake()->safeEmail(),

            //boolean() regresa true/false al azar
            'puede_agendar' => fake()->boolean(),
        ];
    }
}