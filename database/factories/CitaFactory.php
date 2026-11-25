<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\Tecnico;
use Illuminate\Support\Carbon;
use App\Models\Cita;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cita>
 */
class CitaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        //se toma un técnico y un cliente que ya existan (por eso el seeder va después de ellos)
        $tecnico = Tecnico::inRandomOrder()->first();

        //la especialidad del técnico y el tipo de servicio usan nombres distintos, se traducen
        $tipo = [
            'electricista' => 'electrico',
            'plomero' => 'plomeria',
            'mecanico' => 'mecanico',
        ][$tecnico->especialidad];

        //día entre hace 2 días y dentro de 7, hora en punto entre 8 y 16
        $inicio = Carbon::today()->addDays(fake()->numberBetween(-2, 7))->setHour(fake()->numberBetween(8, 16));

        return [
            'cliente_id' => Cliente::inRandomOrder()->first()->id,
            'tecnico_id' => $tecnico->id,
            'tipo_servicio' => $tipo,
            'inicio' => $inicio,
            'fin' => $inicio->copy()->addHours(fake()->numberBetween(1, 2)),
            'direccion' => fake()->streetAddress(),
            'estado' => 'pendiente',
        ];
    }
}
