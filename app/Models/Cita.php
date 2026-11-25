<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cita extends Model
{
    use HasFactory;

    protected $table = 'citas';

    //casts: convierte inicio/fin a objetos Carbon (fechas con métodos como format, addHour)
    protected $casts = [
        'inicio' => 'datetime',
        'fin' => 'datetime',
    ];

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