<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    use HasFactory;

    //unidades permitidas: se usan en el formulario y en la validación
    public const UNIDADES = ['pieza', 'metro', 'rollo', 'litro', 'kilo', 'caja'];

    protected $table = 'materiales';

    protected $fillable = ['nombre', 'categoria', 'tipo', 'unidad', 'costo_unitario', 'stock', 'stock_minimo'];

    public function usados()
    {
        return $this->hasMany(MaterialUsado::class);
    }
}