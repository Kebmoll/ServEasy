<?php

namespace Database\Factories;

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Tecnico;
use Database\Factories\Concerns\DatosDemo;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Cita>
 */
class CitaFactory extends Factory
{
    use DatosDemo;

    public function definition(): array
    {
        //solo técnicos activos: uno desactivado conserva su historial pero ya no recibe citas
        $tecnico = Tecnico::whereHas('usuario', fn ($q) => $q->where('activo', true))->inRandomOrder()->first();

        //de hace 45 días a dentro de 10, hora en punto entre 8 y 17
        $inicio = Carbon::today()->addDays(fake()->numberBetween(-45, 10))->setHour(fake()->numberBetween(8, 17));

        return [
            'cliente_id' => Cliente::inRandomOrder()->first()->id,
            'tecnico_id' => $tecnico->id,
            'tipo_servicio' => $this->servicioDe($tecnico),
            'inicio' => $inicio,
            'fin' => $inicio->copy()->addHours(fake()->numberBetween(1, 3)),
            //pasadas: casi todas completadas (algunas quedan sin cerrar); de hoy en adelante: pendientes
            'estado' => $inicio->lt(today()) ? (fake()->boolean(88) ? 'completada' : 'pendiente') : 'pendiente',
        ] + $this->ubicacionSlp();
    }

    //citas de hoy, con estados variados, para ver la agenda del dashboard
    public function hoy(): static
    {
        return $this->state(function () {
            $inicio = Carbon::today()->setHour(fake()->numberBetween(8, 16));

            return [
                'inicio' => $inicio,
                'fin' => $inicio->copy()->addHours(fake()->numberBetween(1, 2)),
                'estado' => fake()->randomElement(['pendiente', 'en_proceso', 'completada']),
            ];
        });
    }

    //cita de un técnico en particular (con el tipo de servicio que le corresponde)
    public function paraTecnico(Tecnico $tecnico): static
    {
        return $this->state(fn () => [
            'tecnico_id' => $tecnico->id,
            'tipo_servicio' => $this->servicioDe($tecnico),
        ]);
    }

    //la especialidad del técnico y el tipo de servicio usan nombres distintos, se traducen
    private function servicioDe(Tecnico $tecnico): string
    {
        return ['electricista' => 'electrico', 'plomero' => 'plomeria', 'mecanico' => 'mecanico'][$tecnico->especialidad];
    }
}