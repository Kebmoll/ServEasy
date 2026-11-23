<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class UsuarioFactory extends Factory
{
    public function definition(): array
    {
        return [
            //fake() de la librería Faker incluida en Laravel, genera datos falsos pero realista
            'nombre' => fake()->name(),

            //unique() evita que Faker repita el mismo valor
            'usuario' => fake()->unique()->userName(),

            //El cast 'hashed' del modelo Usuario ya encripta esto solo
            'password' => '123456',

            'rol' => 'tecnico',
            'activo' => true,
        ];
    }
}