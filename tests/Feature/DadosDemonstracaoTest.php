<?php

namespace Tests\Feature;

use App\Models\Compra;
use Database\Seeders\ComprasDemonstracaoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DadosDemonstracaoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seeder_preserva_os_registros_ao_ser_executado_novamente(): void
    {
        $this->seed(ComprasDemonstracaoSeeder::class);
        $this->seed(ComprasDemonstracaoSeeder::class);

        $this->assertDatabaseCount('clientes', 3);
        $this->assertDatabaseCount('produtos', 3);
        $this->assertDatabaseCount('compras', 5);
        $this->assertDatabaseCount('itens_compra', 7);

        $compra = Compra::with(['cliente', 'itens.produto'])->where('codigo_referencia', 'DEMO-001')->firstOrFail();

        $this->assertSame('12345678909', $compra->cliente->cpf);
        $this->assertSame('55.00', $compra->valor_total);
        $this->assertSame('5.00', $compra->desconto);
        $this->assertSame(3, $compra->itens->sum('quantidade'));
        $this->assertSame('Caderno de demonstração', $compra->itens->firstWhere('quantidade', 2)->produto->nome);
    }
}
