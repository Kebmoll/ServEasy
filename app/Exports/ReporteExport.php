<?php

namespace App\Exports;

use App\Models\Pago;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

//una sola hoja con los 4 reportes uno debajo de otro; recibe los mismos datos que la pantalla y el PDF
//WithStrictNullComparison: sin él, los 0 se escriben como celda vacía
class ReporteExport implements FromArray, WithTitle, ShouldAutoSize, WithStrictNullComparison, WithStyles
{
    private array $filas = [];
    private array $filasTitulo = [];      //números de fila de los títulos de sección (para ponerlos en negritas)
    private array $filasEncabezado = [];  //números de fila de los encabezados de cada tabla

    public function __construct(private array $datos)
    {
        //se arma aquí y no en array(), así las filas y sus números ya existen cuando se aplican los estilos
        $this->construir();
    }

    //agrega una fila y devuelve su número (las filas de Excel empiezan en 1)
    private function agregar(array $fila): int
    {
        $this->filas[] = $fila;

        return count($this->filas);
    }

    //una sección: título, encabezados, datos y una fila en blanco al final
    private function seccion(string $titulo, array $encabezados, array $datos, ?array $pie = null): void
    {
        $this->filasTitulo[] = $this->agregar([$titulo]);
        $this->filasEncabezado[] = $this->agregar($encabezados);

        foreach ($datos as $fila) {
            $this->agregar($fila);
        }

        if ($pie) {
            $this->agregar($pie);
        }

        $this->agregar([]);
    }

    private function construir(): void
    {
        $d = $this->datos;
        $nombresServicio = ['electrico' => 'Eléctrico', 'plomeria' => 'Plomería', 'mecanico' => 'Mecánico'];

        $this->filasTitulo[] = $this->agregar(['ServEasy - Reporte']);
        $this->agregar(['Periodo: ' . $d['desde']->format('d/m/Y') . ' al ' . $d['hasta']->format('d/m/Y')]);
        $this->agregar([]);

        $this->seccion('INGRESOS DEL PERIODO', ['Método', 'Monto'],
            $d['porMetodo']->map(fn ($total, $metodo) => [Pago::METODOS[$metodo], (float) $total])->values()->all(),
            ['TOTAL', (float) $d['ingresosTotal']]
        );

        $this->seccion('SERVICIOS MÁS PEDIDOS', ['Servicio', 'Citas agendadas'],
            $d['servicios']->map(fn ($total, $tipo) => [$nombresServicio[$tipo], $total])->values()->all()
        );

        $this->seccion('POR TÉCNICO', ['Técnico', 'Citas agendadas', 'Ingresos'],
            $d['tecnicos']->map(fn ($t) => [$t['nombre'], $t['servicios'], (float) $t['ingresos']])->values()->all()
        );

        $this->seccion('CLIENTES CON PAGOS PENDIENTES', ['Cliente', 'Teléfono', 'Órdenes', 'Saldo pendiente'],
            $d['deudores']->map(fn ($x) => [$x['cliente']->nombre, $x['cliente']->telefono, $x['ordenes'], (float) $x['saldo']])->values()->all(),
            ['TOTAL POR COBRAR', '', '', (float) $d['deudores']->sum('saldo')]
        );
    }

    public function array(): array
    {
        return $this->filas;
    }

    public function title(): string
    {
        return 'Reporte';
    }

    //negritas en títulos y encabezados con fondo gris, usando los números de fila guardados
    public function styles(Worksheet $sheet): array
    {
        $estilos = [];

        foreach ($this->filasTitulo as $fila) {
            $estilos[$fila] = ['font' => ['bold' => true, 'size' => 13]];
        }

        foreach ($this->filasEncabezado as $fila) {
            $estilos[$fila] = [
                'font' => ['bold' => true],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E9ECEF']],
            ];
        }

        return $estilos;
    }
}