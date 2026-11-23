<?php

namespace Database\Seeders;

use App\Models\Tecnico;
use Illuminate\Database\Seeder;

class TecnicoSeeder extends Seeder
{
    public function run(): void
    {
        //count(10)->create() usa la factory 10 veces
        Tecnico::factory()->count(10)->create();
    }
}