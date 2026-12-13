<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Produto;
use App\Services\IndicadoresService;
use Dompdf\Dompdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;

class ConsultaController extends Controller
{
    public function index(Request $requisicao): JsonResponse
    {
        $dados = $this->validar($requisicao, [
            'codigo_referencia' => ['nullable', 'string', 'max:255'],
            'nome_cliente' => ['nullable', 'string', 'max:255'],
            'email_cliente' => ['nullable', 'string', 'max:255'],
            'cpf' => ['nullable', 'regex:/^(?:[0-9]{11}|[0-9]{3}\.[0-9]{3}\.[0-9]{3}-[0-9]{2})$/D'],
            'data_compra' => ['nullable', 'date_format:Y-m-d'],
            'valor_total' => ['nullable', 'numeric', 'regex:/^\d{1,12}(?:\.\d{1,2})?$/D'],
            'ordenar_por' => ['nullable', 'in:data_compra,valor_total,codigo_referencia,nome_cliente,desconto'],
            'direcao' => ['nullable', 'in:asc,desc'],
        ]);

        $consulta = Compra::query()->filtrarPainel($dados)
            ->select(['id', 'cliente_id', 'codigo_referencia', 'nome_cliente', 'valor_total', 'desconto', 'data_compra']);

        if (isset($dados['codigo_referencia'])) {
            $consulta->where('codigo_referencia', $dados['codigo_referencia']);
        }

        if (isset($dados['nome_cliente'])) {
            $consulta->where('nome_cliente', 'ilike', $this->termo($dados['nome_cliente']));
        }

        if (isset($dados['email_cliente'])) {
            $consulta->where('email_cliente', mb_strtolower($dados['email_cliente']));
        }

        if (isset($dados['cpf'])) {
            $cpf = str_replace(['.', '-'], '', $dados['cpf']);
            $consulta->whereHas('cliente', function (Builder $cliente) use ($cpf): void {
                $cliente->where('cpf', $cpf);
            });
        }

        if (isset($dados['valor_total'])) {
            $consulta->where('valor_total', $dados['valor_total']);
        }

        $compras = $consulta
            ->orderBy($dados['ordenar_por'] ?? 'data_compra', $dados['direcao'] ?? 'desc')
            ->orderByDesc('id')
            ->paginate($dados['por_pagina'] ?? 20);

        return $this->responderPagina($compras);
    }

    public function show(string $compra): JsonResponse
    {
        $id = (int) $compra;
        if ($id <= 0 || (string) $id !== $compra) {
            return response()->json(['message' => 'Compra não encontrada.'], 404);
        }

        $registro = Compra::with(['cliente:id,cpf', 'itens:id,compra_id,produto_id,nome_produto,quantidade,valor_unitario,valor_total'])
            ->find($id, ['id', 'cliente_id', 'codigo_referencia', 'nome_cliente', 'email_cliente', 'valor_total', 'desconto', 'data_compra', 'observacoes']);

        if ($registro === null) {
            return response()->json(['message' => 'Compra não encontrada.'], 404);
        }

        return response()->json(['data' => $registro]);
    }

    public function buscarClientes(Request $requisicao, IndicadoresService $indicadores): JsonResponse
    {
        $dados = $this->validar($requisicao, [
            'busca' => ['nullable', 'string', 'max:255'],
            'para_selecao' => ['sometimes', 'boolean'],
            'valor_total' => ['nullable', 'numeric', 'regex:/^\d{1,22}(?:\.\d{1,2})?$/D'],
        ]);
        $para_selecao = $requisicao->boolean('para_selecao');
        $consulta = Cliente::query()
            ->leftJoinSub($indicadores->porCliente($dados), 'totais', 'totais.cliente_id', '=', 'clientes.id')
            ->select(['clientes.id', 'clientes.nome'])
            ->selectRaw('COALESCE(totais.quantidade_compras, 0) AS quantidade_compras,
                COALESCE(totais.valor_total, 0)::numeric(24,2) AS valor_total,
                COALESCE(totais.valor_medio, 0)::numeric(24,2) AS valor_medio');

        if ($para_selecao) {
            $consulta->addSelect(['clientes.cpf', 'clientes.email']);
        }

        if (isset($dados['busca'])) {
            $busca = $dados['busca'];
            $termo = $this->termo($busca);
            $consulta->where(function (Builder $cliente) use ($busca, $termo, $para_selecao): void {
                $cliente->where('clientes.nome', 'ilike', $termo);

                if ($para_selecao) {
                    $cliente->orWhere('clientes.email', 'ilike', $termo);
                }

                if (preg_match('/^[0-9][0-9.-]*$/D', $busca)) {
                    $cpf = str_replace(['.', '-'], '', $busca);
                    $cliente->orWhere('clientes.cpf', 'like', $cpf.'%');
                }
            });
        }

        if (isset($dados['valor_total'])) {
            $consulta->whereRaw('COALESCE(totais.valor_total, 0) = ?', [$dados['valor_total']]);
        }

        if (isset($dados['cliente_id'])) {
            $consulta->whereKey($dados['cliente_id']);
        }

        if ($this->temFiltroDeCompras($dados)) {
            $consulta->whereNotNull('totais.cliente_id');
        }

        $clientes = $consulta
            ->orderBy('clientes.nome')
            ->orderBy('clientes.id')
            ->paginate($dados['por_pagina'] ?? 20);

        return $this->responderPagina($clientes);
    }

    public function mostrarCliente(string $cliente): JsonResponse
    {
        $id = (int) $cliente;
        if ($id <= 0 || (string) $id !== $cliente) {
            return response()->json(['message' => 'Cliente não encontrado.'], 404);
        }

        $cadastro = Cliente::find($id, ['id', 'nome', 'cpf', 'email', 'created_at', 'updated_at']);
        if ($cadastro === null) {
            return response()->json(['message' => 'Cliente não encontrado.'], 404);
        }

        return response()->json(['data' => $cadastro])->header('Cache-Control', 'no-store');
    }

    public function buscarProdutos(Request $requisicao, IndicadoresService $indicadores): JsonResponse
    {
        $dados = $this->validar($requisicao, [
            'busca' => ['nullable', 'string', 'max:255'],
            'valor_total' => ['nullable', 'numeric', 'regex:/^\d{1,22}(?:\.\d{1,2})?$/D'],
        ]);
        $consulta = Produto::query()
            ->leftJoinSub($indicadores->porProduto($dados), 'totais', 'totais.produto_id', '=', 'produtos.id')
            ->select(['produtos.id', 'produtos.nome'])
            ->selectRaw('COALESCE(totais.quantidade_compras, 0) AS quantidade_compras,
                COALESCE(totais.unidades_vendidas, 0) AS unidades_vendidas,
                COALESCE(totais.valor_total, 0)::numeric(24,2) AS valor_total,
                COALESCE(totais.valor_medio, 0)::numeric(24,2) AS valor_medio');

        if (isset($dados['busca'])) {
            $consulta->where('produtos.nome', 'ilike', $this->termo($dados['busca']));
        }

        if (isset($dados['valor_total'])) {
            $consulta->whereRaw('COALESCE(totais.valor_total, 0) = ?', [$dados['valor_total']]);
        }

        if (isset($dados['produto_id'])) {
            $consulta->whereKey($dados['produto_id']);
        }

        if ($this->temFiltroDeCompras($dados)) {
            $consulta->whereNotNull('totais.produto_id');
        }

        $produtos = $consulta
            ->orderBy('produtos.nome')
            ->orderBy('produtos.id')
            ->paginate($dados['por_pagina'] ?? 20);

        return $this->responderPagina($produtos);
    }

    public function indicadores(Request $requisicao, IndicadoresService $indicadores): JsonResponse
    {
        return response()->json(['data' => $indicadores->resumo($this->validar($requisicao))]);
    }

    public function exportarRelatorio(Request $requisicao, IndicadoresService $indicadores): Response
    {
        $filtros = $this->validar($requisicao);
        $cliente = null;
        $produto = null;

        if (isset($filtros['cliente_id'])) {
            $cliente = Cliente::find($filtros['cliente_id'], ['nome']);
        }

        if (isset($filtros['produto_id'])) {
            $produto = Produto::find($filtros['produto_id'], ['nome']);
        }

        $clientes = Cliente::query()
            ->joinSub($indicadores->porCliente($filtros), 'totais', 'totais.cliente_id', '=', 'clientes.id')
            ->orderByDesc('totais.valor_total')
            ->orderBy('clientes.id')
            ->get(['clientes.nome', 'totais.quantidade_compras', 'totais.valor_total', 'totais.valor_medio']);

        $produtos = Produto::query()
            ->joinSub($indicadores->porProduto($filtros), 'totais', 'totais.produto_id', '=', 'produtos.id')
            ->orderByDesc('totais.valor_total')
            ->orderBy('produtos.id')
            ->get(['produtos.nome', 'totais.unidades_vendidas', 'totais.valor_total', 'totais.valor_medio']);

        $emissao = now('America/Sao_Paulo');
        $html = view('relatorios.vendas-pdf', [
            'filtros' => $filtros,
            'cliente' => $cliente,
            'produto' => $produto,
            'resumo' => $indicadores->resumo($filtros),
            'clientes' => $clientes,
            'produtos' => $produtos,
            'emissao' => $emissao,
        ])->render();

        $pdf = new Dompdf(['tempDir' => storage_path('framework/cache')]);
        $pdf->setPaper('A4');
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();
        $fonte = $pdf->getFontMetrics()->getFont('DejaVu Sans');
        $pdf->getCanvas()->page_text(42, 805, 'Página {PAGE_NUM} de {PAGE_COUNT}', $fonte, 8, [0.32, 0.37, 0.44]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="relatorio-vendas-'.$emissao->format('Y-m-d').'.pdf"',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function validar(Request $requisicao, array $regras = []): array
    {
        $regras_data_fim = ['nullable', 'date_format:Y-m-d'];
        if ($requisicao->filled('data_inicio')) {
            $regras_data_fim[] = 'after_or_equal:data_inicio';
        }

        return $requisicao->validate($regras + [
            'data_inicio' => ['nullable', 'date_format:Y-m-d'],
            'data_fim' => $regras_data_fim,
            'cliente_id' => ['nullable', 'integer', 'min:1'],
            'produto_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'between:1,100000'],
            'por_pagina' => ['nullable', 'integer', 'between:1,100'],
        ], [
            'date_format' => 'Informe a data no formato AAAA-MM-DD em :attribute.',
            'data_fim.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
            'integer' => 'O campo :attribute deve ser um inteiro.',
            'min' => 'O campo :attribute está abaixo do mínimo permitido.',
            'max' => 'O campo :attribute excede o limite permitido.',
            'between' => 'O campo :attribute está fora do intervalo permitido.',
            'string' => 'O campo :attribute deve ser um texto.',
            'in' => 'Opção inválida em :attribute.',
            'boolean' => 'O campo :attribute deve indicar verdadeiro ou falso.',
            'numeric' => 'Informe um valor de compra numérico.',
            'valor_total.regex' => 'Informe um valor não negativo com até duas casas decimais.',
            'cpf.regex' => 'Informe um CPF com 11 dígitos.',
        ]);
    }

    private function termo(string $busca): string
    {
        return '%'.addcslashes($busca, '\\%_').'%';
    }

    private function temFiltroDeCompras(array $filtros): bool
    {
        return isset($filtros['data_inicio']) || isset($filtros['data_fim'])
            || isset($filtros['cliente_id']) || isset($filtros['produto_id']);
    }

    private function responderPagina(LengthAwarePaginator $pagina): JsonResponse
    {
        return response()->json([
            'data' => $pagina->items(),
            'meta' => [
                'current_page' => $pagina->currentPage(),
                'last_page' => $pagina->lastPage(),
                'per_page' => $pagina->perPage(),
                'total' => $pagina->total(),
            ],
        ]);
    }
}
