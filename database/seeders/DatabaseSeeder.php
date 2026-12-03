<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        //$this->call() ejecuta seeders desde aquí
        $this->call([
            AdminSeeder::class,
            TecnicoSeeder::class,
            ClienteSeeder::class,
            MaterialSeeder::class,
            CitaSeeder::class,
            OrdenSeeder::class,
            PagoSeeder::class,
        ]);
    }
}
