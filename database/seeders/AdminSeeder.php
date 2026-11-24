<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //updateOrCreate: al correr el seeder no duplica al admin, lo actualiza
        Usuario::updateOrCreate(
            ['usuario' => 'admin'],
            [
                'nombre' => 'Administrador',
                'password' => 'admin123', //el cast hashed del modelo la encripta
                'rol' => 'admin',
                'activo' => true,
            ]
        );
    }
}
