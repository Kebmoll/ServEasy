<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
    use HasFactory;

    //métodos de pago: clave de la BD => texto que se muestra
    public const METODOS = [
        'efectivo' => 'Efectivo',
        'transferencia' => 'Transferencia',
        'tarjeta' => 'Tarjeta',
    ];

    protected $table = 'pagos';

    protected $fillable = ['orden_id', 'monto', 'metodo', 'fecha'];

    protected $casts = [
        'fecha' => 'date',
    ];

    public function orden()
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_id');
    }
}