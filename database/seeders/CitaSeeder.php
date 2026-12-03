<?php

namespace Database\Seeders;

use App\Models\Cita;
use App\Models\Tecnico;
use Illuminate\Database\Seeder;

class CitaSeeder extends Seeder
{
    public function run(): void
    {
        //55 citas de hace 45 días a dentro de 10: las pasadas casi todas completadas, algunas sin cerrar
        Cita::factory()->count(55)->create();

        //5 citas de hoy, para el dashboard y el calendario
        Cita::factory()->count(5)->hoy()->create();

        //el técnico fijo (tecnico / tecnico123) con citas propias, para probar la vista de un técnico
        $fijo = Tecnico::whereHas('usuario', fn ($q) => $q->where('usuario', 'tecnico'))->first();
        Cita::factory()->count(10)->paraTecnico($fijo)->create();
        Cita::factory()->count(2)->hoy()->paraTecnico($fijo)->create();
    }
}