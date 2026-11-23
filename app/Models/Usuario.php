<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    use HasFactory;

    protected $table = 'usuarios';  //busca "usuarios" por el nombre del modelo en plural, lo dejamos explícito por si acaso

    protected $fillable = [
        'nombre', 
        'usuario', 
        'password', 
        'rol', 
        'activo'
    ];

    //hashea automáticamente cada vez que se asigna
    protected $casts = [
        'password' => 'hashed',
    ];

    public function tecnico()
    {
        return $this->hasOne(Tecnico::class);
    }
}