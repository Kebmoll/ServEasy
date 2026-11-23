<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tecnico extends Model
{
    use HasFactory;

    protected $table = 'tecnicos';

    protected $fillable = [
        'usuario_id', 
        'especialidad', 
        'telefono', 
        'correo', 
        'puede_agendar'
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function citas()
    {
        return $this->hasMany(Cita::class);
    }
}