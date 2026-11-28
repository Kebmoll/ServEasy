<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaterialUsado extends Model
{
    use HasFactory;

    protected $table = 'materiales_usados';

    protected $fillable = ['orden_id', 'material_id', 'cantidad', 'costo_unitario_al_momento'];

    public function orden()
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_id');
    }

    public function material()
    {
        return $this->belongsTo(Material::class);
    }
}