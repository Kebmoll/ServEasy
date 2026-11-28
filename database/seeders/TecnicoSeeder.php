<?php

namespace Database\Seeders;

use App\Models\Tecnico;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class TecnicoSeeder extends Seeder
{
    public function run(): void
    {
        //técnico de prueba fijo: siempre existe, con permiso para agendar
        $usuario = Usuario::updateOrCreate(
            ['usuario' => 'tecnico'],
            [
                'nombre' => 'Tecnico',
                'password' => 'tecnico123', //el cast 'hashed' del modelo la encripta sola
                'rol' => 'tecnico',
                'activo' => true,
            ]
        );

        Tecnico::updateOrCreate(
            ['usuario_id' => $usuario->id],
            [
                'especialidad' => 'electricista',
                'telefono' => '4440000000',
                'correo' => 'tecnico@serveasy.test',
                'puede_agendar' => true,
            ]
        );
        
        //count(10)->create() usa la factory 10 veces
        Tecnico::factory()->count(10)->create();
    }
}