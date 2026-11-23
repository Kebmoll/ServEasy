<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cita extends Model
{
    protected $table = 'citas';

    protected $fillable = [
        'cliente_id', 
        'tecnico_id', 
        'tipo_servicio', 
        'inicio', 
        'fin', 
        'direccion', 
        'estado'
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function tecnico()
    {
        return $this->belongsTo(Tecnico::class);
    }

    public function ordenServicio()
    {
        return $this->hasOne(OrdenServicio::class);
    }
}