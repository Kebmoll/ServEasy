<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenFoto extends Model
{
    protected $table = 'orden_fotos';

    protected $fillable = [
        'orden_id', 
        'tipo', //antes o fespués
        'ruta'  //donde se guarda la imagen
    ];

    public function orden()
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_id');
    }
}