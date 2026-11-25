<?php

namespace Database\Seeders;
use App\Models\Cita;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CitaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //15 citas de prueba; algunas pueden empalmarse, sirve para probar el aviso de horario
        Cita::factory()->count(15)->create();
    }
}
