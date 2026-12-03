<?php

namespace App\Http\Controllers;

use App\Models\OrdenServicio;
use App\Models\Pago;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PagoController extends Controller
{
    public function store(Request $request, OrdenServicio $orden)
    {
        //una orden cancelada ya no se cobra
        abort_if($orden->estado_orden === 'cancelada', 403);

        $datos = $request->validate([
            'monto' => ['required', 'numeric', 'min:0.01', 'max:' . $orden->saldo],
            'metodo' => ['required', Rule::in(array_keys(Pago::METODOS))],
            'fecha' => 'required|date|before_or_equal:today',
            ], [
                'monto.max' => 'El monto excede el saldo pendiente ($' . number_format($orden->saldo, 2) . ').',
        ]);

        //pago parcial sí, pero nunca mayor al saldo; round evita errores de centavos con decimales
        if (round($datos['monto'] - $orden->saldo, 2) > 0) {
            return back()->withErrors(['monto' => 'El monto excede el saldo pendiente ($' . number_format($orden->saldo, 2) . ').']);
        }

        $orden->pagos()->create($datos);

        return redirect()->route('ordenes.show', $orden)->with('exito', 'Pago registrado.');
    }

    //solo para corregir un pago capturado por error
    public function destroy(Pago $pago)
    {
        $orden = $pago->orden;
        $pago->delete();

        return redirect()->route('ordenes.show', $orden)->with('exito', 'Pago eliminado.');
    }
}