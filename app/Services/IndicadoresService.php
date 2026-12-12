<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\ItemCompra;
use App\Models\Produto;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Consulta;
use Illuminate\Support\Collection;

class IndicadoresService
{
    public function resumo(array $filtros): array
    {
        $compras = Compra::query()->filtrarPainel($filtros);
        $totais_compras = (clone $compras)->toBase()->selectRaw(
            'COUNT(*) AS quantidade_compras,
            COUNT(*) FILTER (WHERE desconto > 0) AS compras_com_desconto,
            COUNT(*) FILTER (WHERE desconto = 0) AS compras_sem_desconto,
            COALESCE(SUM(valor_total), 0)::numeric(24,2) AS valor_total_compras,
            COALESCE(AVG(valor_total), 0)::numeric(24,2) AS valor_medio_compras,
            COALESCE(SUM(desconto), 0)::numeric(24,2) AS valor_total_descontos,
            COALESCE(AVG(desconto), 0)::numeric(24,2) AS valor_medio_descontos'
        )->first();

        $totais_itens = $this->itensFiltrados($compras, $filtros)->selectRaw(
            'COALESCE(SUM(quantidade), 0) AS unidades_vendidas,
            COUNT(DISTINCT produto_id) AS produtos_distintos,
            COALESCE(SUM(valor_total), 0)::numeric(24,2) AS valor_total_produtos'
        )->first();

        $quantidade = $totais_compras->quantidade_compras;
        $total_produtos = $totais_itens->valor_total_produtos;
        $media_produtos = '0.00';
        if ($quantidade > 0) {
            $valor_por_compra = bcdiv($total_produtos, (string) $quantidade, 3);
            $media_produtos = bcadd($valor_por_compra, '0.005', 2);
        }

        return [
            'quantidade_compras' => $quantidade,
            'compras_com_desconto' => $totais_compras->compras_com_desconto,
            'compras_sem_desconto' => $totais_compras->compras_sem_desconto,
            'valor_total_compras' => $totais_compras->valor_total_compras,
            'comparacao_vendas' => $this->compararVendas($filtros, $totais_compras->valor_total_compras),
            'valor_medio_compras' => $totais_compras->valor_medio_compras,
            'valor_total_descontos' => $totais_compras->valor_total_descontos,
            'valor_medio_descontos' => $totais_compras->valor_medio_descontos,
            'unidades_vendidas' => $totais_itens->unidades_vendidas,
            'produtos_distintos' => $totais_itens->produtos_distintos,
            'valor_total_produtos' => $total_produtos,
            'valor_medio_produtos' => $media_produtos,
            'serie_diaria' => $this->serieDiaria($compras),
            'principais_produtos' => $this->principaisProdutos($filtros),
        ];
    }

    private function compararVendas(array $filtros, string $total_atual): ?array
    {
        if (! isset($filtros['data_inicio'], $filtros['data_fim'])) {
            return null;
        }

        $inicio = CarbonImmutable::parse($filtros['data_inicio'], 'America/Sao_Paulo');
        $fim = CarbonImmutable::parse($filtros['data_fim'], 'America/Sao_Paulo');
        $dias = (int) $inicio->diffInDays($fim) + 1;
        $filtros_anteriores = array_replace($filtros, [
            'data_inicio' => $inicio->subDays($dias)->toDateString(),
            'data_fim' => $inicio->subDay()->toDateString(),
        ]);

        $total_anterior = Compra::query()->filtrarPainel($filtros_anteriores)->toBase()
            ->selectRaw('COALESCE(SUM(valor_total), 0)::numeric(24,2) AS total')
            ->first()->total;

        return [
            'variacao' => bccomp($total_anterior, '0', 2) === 0
                ? null
                : bcdiv(bcsub($total_atual, $total_anterior, 2), $total_anterior, 8),
        ];
    }

    private function principaisProdutos(array $filtros): Collection
    {
        return Produto::query()
            ->joinSub($this->porProduto($filtros), 'vendas', 'vendas.produto_id', '=', 'produtos.id')
            ->orderByDesc('vendas.valor_total')
            ->orderBy('produtos.id')
            ->limit(5)
            ->toBase()
            ->get(['produtos.nome', 'vendas.valor_total', 'vendas.unidades_vendidas']);
    }

    public function porCliente(array $filtros): Consulta
    {
        return Compra::query()->filtrarPainel($filtros)->toBase()
            ->select('cliente_id')
            ->selectRaw('COUNT(*) AS quantidade_compras, SUM(valor_total)::numeric(24,2) AS valor_total, AVG(valor_total)::numeric(24,2) AS valor_medio')
            ->groupBy('cliente_id');
    }

    public function porProduto(array $filtros): Consulta
    {
        return $this->itensFiltrados(Compra::query()->filtrarPainel($filtros), $filtros)
            ->select('produto_id')
            ->selectRaw('COUNT(DISTINCT compra_id) AS quantidade_compras, SUM(quantidade) AS unidades_vendidas,
                SUM(valor_total)::numeric(24,2) AS valor_total,
                (SUM(valor_total) / COUNT(DISTINCT compra_id))::numeric(24,2) AS valor_medio')
            ->groupBy('produto_id');
    }

    private function serieDiaria(Builder $compras): Collection
    {
        return (clone $compras)->toBase()
            ->selectRaw("(data_compra AT TIME ZONE 'America/Sao_Paulo')::date AS data")
            ->selectRaw('COUNT(*) AS quantidade_compras, SUM(valor_total)::numeric(24,2) AS valor_total, SUM(desconto)::numeric(24,2) AS descontos')
            ->groupBy('data')
            ->orderBy('data')
            ->get();
    }

    private function itensFiltrados(Builder $compras, array $filtros): Consulta
    {
        $consulta = ItemCompra::query()->toBase()
            ->whereIn('compra_id', (clone $compras)->select('compras.id')->toBase());

        if (isset($filtros['produto_id'])) {
            $consulta->where('produto_id', $filtros['produto_id']);
        }

        return $consulta;
    }
}
