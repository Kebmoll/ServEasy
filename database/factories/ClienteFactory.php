<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            //numerify reemplaza cada # por un dígito: queda un teléfono de 10 dígitos
            'telefono' => fake()->numerify('444#######'),
            'direccion' => fake()->streetAddress(),
            //optional(): a veces null, para que haya clientes sin notas
            'notas' => fake()->optional()->sentence(),
        ];
    }
}
