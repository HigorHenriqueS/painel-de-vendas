<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Produto;
use App\Rules\Cpf;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistroCompraService
{
    public function registrarCompra(array $entrada, string $origem): Compra
    {
        $dados = $this->validarCompra($entrada, $origem);
        $referencia = $dados['codigo_referencia'];
        $compra_existente = Compra::where('codigo_referencia', $referencia)->first();

        if ($compra_existente) {
            return $compra_existente;
        }

        try {
            return DB::transaction(function () use ($dados, $referencia, $origem): Compra {
                $cliente = Cliente::updateOrCreate(
                    ['cpf' => $dados['cliente']['cpf']],
                    ['nome' => $dados['cliente']['nome'], 'email' => Str::lower($dados['cliente']['email'])],
                );

                $compra = Compra::create([
                    'cliente_id' => $cliente->id,
                    'codigo_referencia' => $referencia,
                    'nome_cliente' => $cliente->nome,
                    'email_cliente' => $cliente->email,
                    'data_compra' => Carbon::parse($dados['data_compra'])->utc(),
                    'valor_total' => $dados['valor_total'],
                    'desconto' => $dados['desconto'],
                    'observacoes' => $dados['observacoes'] ?? null,
                ]);

                foreach ($dados['produtos'] as $item) {
                    $produto = $this->salvarProduto($item, $origem);
                    $valor_total = $item['valor_total'] ?? null;

                    if ($valor_total === null) {
                        $valor_total = bcmul((string) $item['valor_unitario'], (string) $item['quantidade'], 2);
                    }

                    $compra->itens()->create([
                        'produto_id' => $produto->id,
                        'nome_produto' => $item['nome'],
                        'quantidade' => $item['quantidade'],
                        'valor_unitario' => $item['valor_unitario'],
                        'valor_total' => $valor_total,
                    ]);
                }

                return $compra;
            }, 3);
        } catch (UniqueConstraintViolationException $excecao) {
            $compra_existente = Compra::where('codigo_referencia', $referencia)->first();
            if ($compra_existente) {
                return $compra_existente;
            }

            throw $excecao;
        }
    }

    private function salvarProduto(array $item, string $origem): Produto
    {
        if (isset($item['id_externo'])) {
            $codigo = 'id:'.$item['id_externo'];
        } else {
            $nome_normalizado = Str::lower(Str::squish($item['nome']));
            $codigo = 'nome:'.hash('sha256', $nome_normalizado);
        }

        return Produto::updateOrCreate(
            ['origem' => $origem, 'codigo_catalogo' => $codigo],
            ['nome' => $item['nome']],
        );
    }

    private function validarCompra(array $entrada, string $origem): array
    {
        $cpf = data_get($entrada, 'cliente.cpf');

        if (is_string($cpf) && preg_match('/^(?:[0-9]{11}|[0-9]{3}\.[0-9]{3}\.[0-9]{3}-[0-9]{2})$/D', $cpf)) {
            $entrada['cliente']['cpf'] = str_replace(['.', '-'], '', $cpf);
        }

        $moeda = ['required', 'numeric', 'regex:/^\d{1,12}(?:\.\d{1,2})?$/D'];
        $regras_referencia = ['required', 'string', 'max:255'];
        $regra_id_externo = 'nullable';
        $regras_total_item = ['prohibited'];

        if ($origem === 'api') {
            $regras_referencia[] = 'not_regex:/^woocommerce:/i';
        }

        if ($origem === 'woocommerce') {
            $regra_id_externo = 'required';
            $regras_total_item = $moeda;
        }

        $dados = Validator::make($entrada, [
            'codigo_referencia' => $regras_referencia,
            'data_compra' => ['required', 'date'],
            'valor_total' => $moeda,
            'desconto' => $moeda,
            'observacoes' => ['nullable', 'string', 'max:5000'],
            'cliente' => ['required', 'array:nome,email,cpf'],
            'cliente.nome' => ['required', 'string', 'max:255'],
            'cliente.email' => ['required', 'email', 'max:255'],
            'cliente.cpf' => ['required', new Cpf],
            'produtos' => ['required', 'array', 'list', 'min:1', 'max:500'],
            'produtos.*' => ['required', 'array:id_externo,nome,quantidade,valor_unitario,valor_total'],
            'produtos.*.id_externo' => [$regra_id_externo, 'string', 'max:200'],
            'produtos.*.nome' => ['required', 'string', 'max:255'],
            'produtos.*.quantidade' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'produtos.*.valor_unitario' => $moeda,
            'produtos.*.valor_total' => $regras_total_item,
        ], [
            'required' => 'O campo :attribute é obrigatório.',
            'string' => 'O campo :attribute deve ser um texto.',
            'max' => 'O campo :attribute excede o limite permitido.',
            'min' => 'O campo :attribute está abaixo do mínimo permitido.',
            'email' => 'Informe um e-mail válido.',
            'date' => 'Informe uma data de compra válida.',
            'numeric' => 'O campo :attribute deve ser um valor numérico.',
            'regex' => 'Informe um valor monetário não negativo com até duas casas decimais em :attribute.',
            'integer' => 'O campo :attribute deve ser um número inteiro.',
            'array' => 'O campo :attribute tem estrutura inválida.',
            'list' => 'Envie os produtos como uma lista.',
            'not_regex' => 'A referência usa um prefixo reservado.',
            'prohibited' => 'O total da linha é calculado pelo sistema para este recebimento.',
        ])->validate();

        foreach ($dados['produtos'] as $indice => $item) {
            if (isset($item['valor_total'])) {
                continue;
            }

            $valor_total = bcmul((string) $item['valor_unitario'], (string) $item['quantidade'], 2);
            if (bccomp($valor_total, '999999999999.99', 2) > 0) {
                throw ValidationException::withMessages(["produtos.$indice.valor_unitario" => 'O total do item excede o limite permitido.']);
            }
        }

        return $dados;
    }
}
