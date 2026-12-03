<?php

namespace Database\Factories;

use App\Models\Pago;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pago>
 */
class PagoFactory extends Factory
{
    public function definition(): array
    {
        //orden_id, monto y fecha los pone el seeder; el efectivo pesa más, como en un negocio real
        return [
            'metodo' => fake()->randomElement(['efectivo', 'efectivo', 'efectivo', 'transferencia', 'transferencia', 'tarjeta']),
            'fecha' => today(),
        ];
    }
}