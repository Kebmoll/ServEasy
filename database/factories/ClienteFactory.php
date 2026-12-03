<?php

namespace Database\Factories;

use App\Models\Cliente;
use Database\Factories\Concerns\DatosDemo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
{
    use DatosDemo;

    public function definition(): array
    {
        return [
            'nombre' => $this->nombreMexicano(),
            //numerify reemplaza cada # por un dígito: queda un teléfono de 10 dígitos con lada de SLP
            'telefono' => fake()->numerify('444#######'),
            'direccion' => $this->ubicacionSlp()['direccion'],
            //optional(0.3): el 30% de los clientes trae una nota
            'notas' => fake()->optional(0.3)->randomElement([
                'Prefiere visitas por la mañana.',
                'Tiene perro, avisar antes de llegar.',
                'Cliente frecuente.',
                'Pide factura.',
                'Portón negro, tocar el timbre.',
            ]),
        ];
    }
}