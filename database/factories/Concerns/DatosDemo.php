<?php

namespace Database\Factories\Concerns;

//datos de demostración compartidos por varias factories (nombres y direcciones de San Luis Potosí)
trait DatosDemo
{
    protected function nombreMexicano(): string
    {
        $nombres = ['José', 'Juan', 'Luis', 'Carlos', 'Miguel', 'Jorge', 'Alejandro', 'Ricardo', 'Fernando', 'Roberto',
            'María', 'Guadalupe', 'Ana', 'Laura', 'Patricia', 'Verónica', 'Claudia', 'Sofía', 'Daniela', 'Rosa'];

        $apellidos = ['García', 'Hernández', 'Martínez', 'López', 'González', 'Rodríguez', 'Pérez', 'Sánchez', 'Ramírez',
            'Flores', 'Torres', 'Díaz', 'Reyes', 'Morales', 'Cruz', 'Ortiz', 'Gutiérrez', 'Mendoza', 'Aguilar', 'Castillo',
            'Vázquez', 'Jiménez', 'Rangel', 'Zúñiga', 'Navarro'];

        return fake()->randomElement($nombres) . ' ' . fake()->randomElement($apellidos) . ' ' . fake()->randomElement($apellidos);
    }

    //regresa direccion, latitud y longitud; las coordenadas son aproximadas de cada colonia
    protected function ubicacionSlp(): array
    {
        $calles = ['Av. Venustiano Carranza', 'Av. Universidad', 'Calle Hidalgo', 'Av. Salvador Nava', 'Calle Aldama',
            'Calle Zaragoza', 'Av. Muñoz', 'Calle Galeana', 'Calle Morelos', 'Av. Sierra Leona', 'Calle Allende', 'Calle Guerrero'];

        [$colonia, $lat, $lon] = fake()->randomElement([
            ['Centro', 22.1511, -100.9760],
            ['Valle de Tequisquiapan', 22.1507, -100.9878],
            ['Lomas 4a Sección', 22.1366, -101.0097],
            ['Himno Nacional', 22.1195, -101.0160],
            ['Industrial Aviación', 22.1625, -100.9540],
            ['Jardines del Sur', 22.1180, -100.9890],
        ]);

        return [
            'direccion' => fake()->randomElement($calles) . ' ' . fake()->numberBetween(100, 2999) . ', Col. ' . $colonia . ', San Luis Potosí, S.L.P.',
            //variación de ±0.004 grados (unos 400 m) para que los pines no caigan todos en el mismo punto
            'latitud' => round($lat + fake()->randomFloat(5, -0.004, 0.004), 7),
            'longitud' => round($lon + fake()->randomFloat(5, -0.004, 0.004), 7),
        ];
    }
}