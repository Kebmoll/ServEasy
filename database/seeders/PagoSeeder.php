<?php

namespace Database\Seeders;

use App\Models\OrdenServicio;
use App\Models\Pago;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

//registra pagos completos, parciales y deudas; va después de OrdenSeeder porque necesita los totales ya calculados
class PagoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (OrdenServicio::all() as $orden) {
            $total = (float) $orden->total;

            //cotización y cancelada nunca cobran; confirmada y en proceso a veces reciben un anticipo
            $montos = match ($orden->estado_orden) {
                'completada' => $this->planCompletada($total),
                'en_proceso' => fake()->boolean(40) ? [round($total * 0.4, 2)] : [],
                'confirmada' => fake()->boolean(30) ? [round($total * 0.3, 2)] : [],
                default => [],
            };

            foreach ($montos as $monto) {
                Pago::factory()->create([
                    'orden_id' => $orden->id,
                    'monto' => $monto,
                    'fecha' => $this->fechaPago($orden->fecha),
                ]);
            }
        }
    }

    //completada: 55% pagada (en 1 o 2 pagos), 25% con abono parcial, 20% sin pagar (aparece en "por cobrar")
    private function planCompletada(float $total): array
    {
        $azar = fake()->numberBetween(1, 100);

        if ($azar <= 55) {
            if (fake()->boolean(35)) {
                $mitad = round($total / 2, 2);

                return [$mitad, round($total - $mitad, 2)];
            }

            return [$total];
        }

        if ($azar <= 80) {
            return [round($total * fake()->randomElement([0.3, 0.5, 0.7]), 2)];
        }

        return [];
    }

    //un pago nunca es de una fecha futura (el sistema no lo permite) ni anterior a la orden
    private function fechaPago(Carbon $desde): Carbon
    {
        if ($desde->gte(today())) {
            return today();
        }

        //40% de las veces el pago cae en el mes actual, para que "Ingresos del mes" tenga datos
        $inicioMes = now()->startOfMonth();
        $minimo = fake()->boolean(40) && $desde->lt($inicioMes) ? $inicioMes : $desde;

        return $minimo->copy()->addDays(random_int(0, max(0, (int) $minimo->diffInDays(today()))));
    }
}