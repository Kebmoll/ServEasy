<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenServicio extends Model
{
    //una sola fuente de estados: clave de la BD => texto que se muestra
    public const ESTADOS = [
        'cotizacion' => 'Cotización',
        'confirmada' => 'Confirmada',
        'en_proceso' => 'En proceso',
        'completada' => 'Completada',
        'cancelada' => 'Cancelada',
    ];

    protected $table = 'ordenes_servicio';

    protected $casts = [
        'fecha' => 'date',
    ];

    protected $fillable = [
        'cita_id', 
        'descripcion_trabajo', 
        'vehiculo_marca', 
        'vehiculo_modelo',
        'vehiculo_anio', 
        'vehiculo_placas', 
        'mano_obra', 
        'total', 
        'estado_orden', 
        'fecha'
    ];

    public function cita()
    {
        return $this->belongsTo(Cita::class);
    }

    public function fotos()
    {
        return $this->hasMany(OrdenFoto::class, 'orden_id');
    }
}