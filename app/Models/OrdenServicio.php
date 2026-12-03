<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrdenServicio extends Model
{
    use HasFactory;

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

    //total = mano de obra + (cantidad x costo guardado) de cada material usado
    public function recalcularTotal(): void
    {
        $materiales = $this->materialesUsados()->get()
            ->sum(fn ($u) => $u->cantidad * $u->costo_unitario_al_momento);

        $this->update(['total' => $this->mano_obra + $materiales]);
    }

    //órdenes completadas con saldo > 0 (saldo_calculado); base común del dashboard y de los reportes
    public static function conSaldoPendiente()
    {
        return static::where('estado_orden', 'completada')
            ->with('cita.cliente')
            ->withSum('pagos', 'monto')
            ->get()
            ->map(function ($o) {
                $o->saldo_calculado = round($o->total - $o->pagos_sum_monto, 2);
                return $o;
            })
            ->filter(fn ($o) => $o->saldo_calculado > 0);
    }

    //suma de saldos de órdenes completadas; el dashboard y los reportes deben usar este mismo método para coincidir
    public static function totalPorCobrar(): float
    {
        //withSum agrega pagos_sum_monto a cada orden con una sola consulta (null si no tiene pagos)
        return round(static::conSaldoPendiente()->sum('saldo_calculado'), 2);
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class, 'orden_id');
    }

    //saldo pendiente = total - pagos; se calcula al pedirlo ($orden->saldo), nunca se guarda
    public function getSaldoAttribute()
    {
        return round($this->total - $this->pagos()->sum('monto'), 2);
    }

    public function materialesUsados()
    {
        return $this->hasMany(MaterialUsado::class, 'orden_id');
    }

    public function fotos()
    {
        return $this->hasMany(OrdenFoto::class, 'orden_id');
    }
}