<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenServicio extends Model
{
    protected $table = 'ordenes_servicio';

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