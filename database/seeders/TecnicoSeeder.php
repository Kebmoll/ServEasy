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
        
        //2 de cada especialidad, para que el calendario y los reportes tengan variedad
        foreach (['electricista', 'plomero', 'mecanico'] as $especialidad) {
            Tecnico::factory()->count(2)->create(['especialidad' => $especialidad]);
        }

        //un técnico desactivado: se ve como "Inactivo" y no puede iniciar sesión (su contraseña es 123456)
        $inactivo = Tecnico::factory()->create(['especialidad' => 'plomero']);
        $inactivo->usuario->update(['activo' => false]);
    }
}