<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Compra extends Model
{
    protected $table = 'compras';

    protected $fillable = [
        'cliente_id',
        'codigo_referencia',
        'nome_cliente',
        'email_cliente',
        'valor_total',
        'desconto',
        'data_compra',
        'observacoes',
    ];

    protected $casts = [
        'valor_total' => 'decimal:2',
        'desconto' => 'decimal:2',
        'data_compra' => 'immutable_datetime',
    ];

    public function scopeFiltrarPainel(Builder $consulta, array $filtros): Builder
    {
        $fuso = 'America/Sao_Paulo';

        if (isset($filtros['data_inicio'])) {
            $inicio = Carbon::parse($filtros['data_inicio'], $fuso)->utc();
            $consulta->where('data_compra', '>=', $inicio);
        }

        if (isset($filtros['data_fim'])) {
            $fim = Carbon::parse($filtros['data_fim'], $fuso)->addDay()->utc();
            $consulta->where('data_compra', '<', $fim);
        }

        if (isset($filtros['data_compra'])) {
            $dia = Carbon::parse($filtros['data_compra'], $fuso);
            $consulta->where('data_compra', '>=', $dia->copy()->utc())
                ->where('data_compra', '<', $dia->addDay()->utc());
        }

        if (isset($filtros['cliente_id'])) {
            $consulta->where('cliente_id', $filtros['cliente_id']);
        }

        if (isset($filtros['produto_id'])) {
            $consulta->whereHas('itens', function (Builder $itens) use ($filtros): void {
                $itens->where('produto_id', $filtros['produto_id']);
            });
        }

        return $consulta;
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function itens(): HasMany
    {
        return $this->hasMany(ItemCompra::class, 'compra_id');
    }
}
