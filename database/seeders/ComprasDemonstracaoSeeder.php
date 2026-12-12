<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Produto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ComprasDemonstracaoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->warn('Os dados de demonstração estão disponíveis nos ambientes local e de testes.');

            return;
        }

        DB::transaction(function (): void {
            $clientes = [
                Cliente::firstOrCreate(['cpf' => '12345678909'], ['nome' => 'Cliente Exemplo A', 'email' => 'cliente.a@example.test']),
                Cliente::firstOrCreate(['cpf' => '98765432100'], ['nome' => 'Cliente Exemplo B', 'email' => 'cliente.b@example.test']),
                Cliente::firstOrCreate(['cpf' => '01234567890'], ['nome' => 'Cliente Exemplo C', 'email' => 'cliente.c@example.test']),
            ];

            $produtos = [];
            foreach (['Caderno de demonstração', 'Caneta de demonstração', 'Agenda de demonstração'] as $indice => $nome) {
                $produtos[] = Produto::firstOrCreate(
                    ['origem' => 'demonstracao', 'codigo_catalogo' => (string) ($indice + 1)],
                    ['nome' => $nome],
                );
            }

            $compras = [
                ['DEMO-001', 0, 21, '55.00', '5.00', [[0, 2, '23.33', '46.66'], [1, 1, '8.34', '8.34']]],
                ['DEMO-002', 1, 14, '40.00', '0.00', [[2, 1, '40.00', '40.00']]],
                ['DEMO-003', 0, 8, '30.00', '0.00', [[1, 3, '10.00', '30.00']]],
                ['DEMO-004', 2, 3, '80.00', '10.00', [[0, 2, '22.00', '44.00'], [2, 1, '36.00', '36.00']]],
                ['DEMO-005', 1, 0, '25.00', '0.00', [[0, 1, '25.00', '25.00']]],
            ];

            foreach ($compras as [$referencia, $indice_cliente, $dias, $total, $desconto, $itens]) {
                $cliente = $clientes[$indice_cliente];
                $compra = Compra::firstOrCreate(['codigo_referencia' => $referencia], [
                    'cliente_id' => $cliente->id,
                    'nome_cliente' => $cliente->nome,
                    'email_cliente' => $cliente->email,
                    'valor_total' => $total,
                    'desconto' => $desconto,
                    'data_compra' => now()->subDays($dias),
                    'observacoes' => $referencia === 'DEMO-001' ? 'Pedido fictício para demonstração.' : null,
                ]);

                if (! $compra->wasRecentlyCreated) {
                    continue;
                }

                foreach ($itens as [$indice_produto, $quantidade, $unitario, $total_item]) {
                    $produto = $produtos[$indice_produto];
                    $compra->itens()->create([
                        'produto_id' => $produto->id,
                        'nome_produto' => $produto->nome,
                        'quantidade' => $quantidade,
                        'valor_unitario' => $unitario,
                        'valor_total' => $total_item,
                    ]);
                }
            }
        });
    }
}
