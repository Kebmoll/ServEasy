<?php

namespace Database\Seeders;

use App\Models\Cita;
use App\Models\Material;
use App\Models\OrdenFoto;
use App\Models\OrdenServicio;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

//crea la orden de cada cita según su estado, con materiales (que descuentan stock) y fotos de ejemplo
class OrdenSeeder extends Seeder
{
    public function run(): void
    {
        //categoría de inventario que corresponde a cada tipo de servicio (como la escribe MaterialSeeder)
        $categorias = ['plomeria' => 'Plomería', 'electrico' => 'Eléctrico', 'mecanico' => 'Mecánico'];

        $descripciones = [
            'plomeria' => [
                'Se reparó una fuga en la tubería y se cambió la llave de paso.',
                'Se destapó el drenaje y se revisó la presión del agua.',
                'Se instaló tubería nueva en el baño y se probó sin fugas.',
            ],
            'electrico' => [
                'Se cambió el cableado dañado y se instaló una pastilla nueva.',
                'Se instalaron interruptores y contactos en la sala.',
                'Se corrigió un corto en el circuito de la cocina.',
            ],
            'mecanico' => [
                'Se cambió el aceite y el filtro, y se revisó el nivel de frenos.',
                'Se reemplazaron las balatas delanteras y se probó el vehículo.',
                'Se detectó una fuga en el escape y se instaló tubo nuevo.',
            ],
        ];

        $vehiculos = [['Nissan', 'Versa'], ['Chevrolet', 'Aveo'], ['Volkswagen', 'Jetta'], ['Ford', 'Fiesta'], ['Toyota', 'Corolla'], ['Honda', 'Civic']];

        foreach (Cita::orderBy('inicio')->get() as $cita) {
            $estado = $this->estadoOrden($cita);

            //null: esa cita todavía no tiene orden (se crea desde el calendario)
            if (!$estado) {
                continue;
            }

            $trabajada = in_array($estado, ['completada', 'en_proceso']);

            $datos = [
                'cita_id' => $cita->id,
                'fecha' => $cita->inicio->toDateString(),
                'estado_orden' => $estado,
                'descripcion_trabajo' => $trabajada ? fake()->randomElement($descripciones[$cita->tipo_servicio]) : null,
            ];

            //el vehículo solo aplica al servicio mecánico
            if ($cita->tipo_servicio === 'mecanico') {
                [$marca, $modelo] = fake()->randomElement($vehiculos);
                $datos += [
                    'vehiculo_marca' => $marca,
                    'vehiculo_modelo' => $modelo,
                    'vehiculo_anio' => fake()->numberBetween(2008, 2024),
                    'vehiculo_placas' => strtoupper(fake()->bothify('???-##-##')),
                ];
            }

            $orden = OrdenServicio::factory()->create($datos);

            //solo las órdenes trabajadas usan materiales (una cancelada ya devolvió su stock)
            if ($trabajada) {
                $this->usarMateriales($orden, $categorias[$cita->tipo_servicio]);
            }

            //total = mano de obra + materiales
            $orden->recalcularTotal();

            //fotos de ejemplo: las completadas (40%) tienen antes y después; las en proceso, solo "antes"
            if ($estado === 'completada' && fake()->boolean(40)) {
                $this->foto($orden, 'antes');
                $this->foto($orden, 'despues');
            } elseif ($estado === 'en_proceso') {
                $this->foto($orden, 'antes');
            }
        }
    }

    //estado de la orden según el de su cita
    private function estadoOrden(Cita $cita): ?string
    {
        return match (true) {
            $cita->estado === 'completada' => 'completada',
            $cita->estado === 'en_proceso' => 'en_proceso',
            //pendiente que ya pasó: quedó sin cerrar o se canceló
            $cita->inicio->lt(today()) => fake()->randomElement(['cotizacion', 'confirmada', 'cancelada']),
            //pendiente de hoy o futura: a veces ya tiene cotización, a veces aún no hay orden
            default => fake()->randomElement([null, null, 'cotizacion', 'confirmada']),
        };
    }

    //registra 1 o 2 materiales de la categoría y a veces una herramienta, descontando el stock como lo hace el sistema
    private function usarMateriales(OrdenServicio $orden, string $categoria): void
    {
        $materiales = Material::where('tipo', 'material')->where('categoria', $categoria)->get();

        foreach ($materiales->random(min(fake()->numberBetween(1, 2), $materiales->count())) as $material) {
            $cantidad = fake()->numberBetween(1, 3);

            //si no alcanza el stock se omite, igual que lo rechazaría el sistema
            if ($material->stock < $cantidad) {
                continue;
            }

            $material->decrement('stock', $cantidad);

            $orden->materialesUsados()->create([
                'material_id' => $material->id,
                'cantidad' => $cantidad,
                'costo_unitario_al_momento' => $material->costo_unitario,
            ]);
        }

        //las herramientas solo se registran: no descuentan stock y su costo es 0
        $herramienta = Material::where('tipo', 'herramienta')->inRandomOrder()->first();

        if ($herramienta && fake()->boolean(40)) {
            $orden->materialesUsados()->create([
                'material_id' => $herramienta->id,
                'cantidad' => 1,
                'costo_unitario_al_momento' => $herramienta->costo_unitario,
            ]);
        }
    }

    //genera una imagen de ejemplo con GD y la guarda como lo haría el sistema (storage/app/public/ordenes)
    private function foto(OrdenServicio $orden, string $tipo): void
    {
        //sin la extensión gd no se pueden dibujar imágenes: se omiten las fotos
        if (!function_exists('imagecreatetruecolor')) {
            return;
        }

        $imagen = imagecreatetruecolor(640, 400);
        imagefill($imagen, 0, 0, $tipo === 'antes' ? imagecolorallocate($imagen, 120, 120, 130) : imagecolorallocate($imagen, 40, 150, 90));
        $blanco = imagecolorallocate($imagen, 255, 255, 255);
        imagestring($imagen, 5, 20, 20, strtoupper($tipo) . ' - Orden #' . $orden->id, $blanco);
        imagestring($imagen, 3, 20, 50, 'Foto de ejemplo generada por el seeder', $blanco);

        //imagepng escribe al buffer en lugar de a un archivo, para guardarlo con Storage
        ob_start();
        imagepng($imagen);
        $contenido = ob_get_clean();

        $ruta = "ordenes/demo-{$orden->id}-{$tipo}.png";
        Storage::disk('public')->put($ruta, $contenido);

        OrdenFoto::create(['orden_id' => $orden->id, 'tipo' => $tipo, 'ruta' => $ruta]);
    }
}