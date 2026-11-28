<?php

namespace Database\Seeders;

use App\Models\Material;
use Illuminate\Database\Seeder;

class MaterialSeeder extends Seeder
{
    public function run(): void
    {
        //nombre, categoría, tipo, unidad, costo, stock, stock mínimo
        //los marcados "bajo" tienen stock menor al mínimo, para probar el rojo del inventario
        $articulos = [
            ['Tubo PVC 1/2', 'Plomería', 'material', 'metro', 18, 40, 10],
            ['Codo PVC 1/2', 'Plomería', 'material', 'pieza', 5, 60, 20],
            ['Cinta de teflón', 'Plomería', 'material', 'rollo', 12, 4, 10], //bajo
            ['Llave de paso 1/2', 'Plomería', 'material', 'pieza', 85, 15, 5],

            ['Cable calibre 12', 'Eléctrico', 'material', 'metro', 14, 100, 30],
            ['Interruptor sencillo', 'Eléctrico', 'material', 'pieza', 35, 25, 10],
            ['Cinta aislante', 'Eléctrico', 'material', 'rollo', 20, 3, 8], //bajo
            ['Pastilla termomagnética 20A', 'Eléctrico', 'material', 'pieza', 120, 12, 4],

            ['Aceite 10W-40', 'Mecánico', 'material', 'litro', 95, 20, 8],
            ['Filtro de aceite', 'Mecánico', 'material', 'pieza', 110, 6, 8], //bajo
            ['Balatas delanteras', 'Mecánico', 'material', 'caja', 450, 5, 2],
            ['Líquido de frenos', 'Mecánico', 'material', 'litro', 80, 10, 4],

            //herramientas: costo 0 y sin mínimo, porque no descuentan stock
            ['Taladro', 'Herramienta', 'herramienta', 'pieza', 0, 2, 0],
            ['Multímetro', 'Herramienta', 'herramienta', 'pieza', 0, 2, 0],
            ['Llave inglesa', 'Herramienta', 'herramienta', 'pieza', 0, 3, 0],
        ];

        //cada fila del arreglo se desarma en variables; updateOrCreate evita duplicar por nombre
        foreach ($articulos as [$nombre, $categoria, $tipo, $unidad, $costo, $stock, $minimo]) {
            Material::updateOrCreate(
                ['nombre' => $nombre],
                [
                    'categoria' => $categoria,
                    'tipo' => $tipo,
                    'unidad' => $unidad,
                    'costo_unitario' => $costo,
                    'stock' => $stock,
                    'stock_minimo' => $minimo,
                ]
            );
        }
    }
}