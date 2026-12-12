<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\ItemCompra;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RecebimentoCompraTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'integracoes.compras.token' => 'token-de-teste',
            'integracoes.woocommerce.segredo' => 'segredo-de-teste',
        ]);
    }

    public function test_registra_compra_com_varios_produtos_e_normaliza_cpf(): void
    {
        $this->enviarCompra($this->compra())->assertCreated()->assertJsonPath('situacao', 'registrada');
        $this->assertDatabaseHas('clientes', ['cpf' => '12345678909', 'email' => 'cliente@example.test']);
        $this->assertDatabaseHas('compras', ['codigo_referencia' => 'TESTE-001', 'valor_total' => '55.00', 'desconto' => '5.00']);
        $this->assertDatabaseCount('itens_compra', 2);
        $this->assertDatabaseHas('itens_compra', ['nome_produto' => 'Caderno', 'quantidade' => 2, 'valor_total' => '50.00']);
    }

    public function test_valida_campos_cpf_quantidade_e_valores(): void
    {
        $entrada = $this->compra();
        $entrada['cliente']['cpf'] = '123.456.789-00';
        $entrada['produtos'][0]['quantidade'] = 0;
        $entrada['valor_total'] = '-1.00';
        $entrada['desconto'] = '1.005';
        $this->enviarCompra($entrada)->assertUnprocessable()
            ->assertJsonValidationErrors(['cliente.cpf', 'produtos.0.quantidade', 'valor_total', 'desconto']);
        $entrada = $this->compra();
        $entrada['produtos'][0]['valor_unitario'] = '999999999999.99';
        $this->enviarCompra($entrada)->assertUnprocessable()->assertJsonValidationErrors('produtos.0.valor_unitario');
        $this->assertDatabaseCount('compras', 0);
    }

    public function test_reutiliza_cadastros_preserva_historico_e_ignora_reenvio(): void
    {
        $entrada = $this->compra();
        $this->enviarCompra($entrada)->assertCreated();
        $entrada['cliente']['nome'] = 'Novo Cadastro';
        $entrada['produtos'][0]['nome'] = 'Caderno Renomeado';
        $entrada['valor_total'] = '40.00';

        $this->enviarCompra($entrada)->assertOk()->assertJsonPath('situacao', 'duplicada');
        $this->assertDatabaseHas('clientes', ['nome' => 'Cliente Teste']);
        $this->assertDatabaseMissing('produtos', ['nome' => 'Caderno Renomeado']);
        $entrada['codigo_referencia'] = 'TESTE-002';
        $entrada['produtos'][1]['nome'] = '  caneta  ';
        $this->enviarCompra($entrada)->assertCreated();
        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseCount('produtos', 2);
        $this->assertDatabaseCount('compras', 2);
        $this->assertDatabaseHas('compras', ['codigo_referencia' => 'TESTE-001', 'nome_cliente' => 'Cliente Teste', 'valor_total' => '55.00']);
        $this->assertDatabaseHas('itens_compra', ['nome_produto' => 'Caderno']);
    }

    public function test_desfaz_todos_os_registros_quando_um_item_falha(): void
    {
        ItemCompra::creating(function (ItemCompra $item): void {
            if ($item->nome_produto === 'Caneta') {
                throw new \RuntimeException('Falha provocada no segundo item.');
            }
        });

        try {
            $this->enviarCompra($this->compra())->assertServerError();
            $this->assertDatabaseCount('clientes', 0);
            $this->assertDatabaseCount('produtos', 0);
            $this->assertDatabaseCount('compras', 0);
            $this->assertDatabaseCount('itens_compra', 0);
        } finally {
            ItemCompra::flushEventListeners();
        }
    }

    public function test_api_exige_token_e_reserva_o_prefixo_da_loja(): void
    {
        $this->postJson('/api/compras/registrar', $this->compra())->assertUnauthorized();
        $entrada = $this->compra();
        $entrada['codigo_referencia'] = 'woocommerce:42';
        $this->enviarCompra($entrada)->assertUnprocessable()->assertJsonValidationErrors('codigo_referencia');
    }

    public function test_webhook_autentica_ignora_pendente_e_salva_estado_elegivel(): void
    {
        $pedido = [
            'id' => 42,
            'status' => 'pending',
            'currency' => 'BRL',
            'date_created_gmt' => '2026-12-09T16:00:00',
            'discount_total' => '5.00',
            'total' => '55.00',
            'customer_note' => 'Entrega de teste',
            'billing' => ['first_name' => 'Cliente', 'last_name' => 'Teste', 'email' => 'cliente@example.test'],
            'meta_data' => [['key' => '_billing_cpf', 'value' => '12345678909']],
            'line_items' => [
                ['name' => 'Caderno', 'product_id' => 7, 'variation_id' => 8, 'quantity' => 3, 'total' => '55.00'],
            ],
        ];

        $this->enviarWebhook($pedido, false)->assertUnauthorized();
        $this->enviarWebhook($pedido)->assertNoContent();
        $this->assertDatabaseCount('compras', 0);

        $pedido['status'] = 'completed';
        $this->enviarWebhook($pedido)->assertCreated()->assertJsonPath('codigo_referencia', 'woocommerce:42');
        $this->enviarWebhook($pedido)->assertOk()->assertJsonPath('situacao', 'duplicada');
        $this->assertDatabaseHas('produtos', ['origem' => 'woocommerce', 'codigo_catalogo' => 'id:7:8']);
        $this->assertDatabaseHas('itens_compra', ['valor_unitario' => '18.33', 'valor_total' => '55.00']);
        $this->assertDatabaseHas('clientes', ['cpf' => '12345678909']);
        $this->assertSame('2026-12-09 16:00:00', Compra::firstOrFail()->data_compra->utc()->toDateTimeString());
    }

    public function test_ping_de_ativacao_nao_registra_compra(): void
    {
        $this->call('POST', '/api/integracoes/woocommerce', [], [], [], [
            'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
        ], 'webhook_id=42')->assertOk()->assertJsonPath('situacao', 'disponivel');

        $this->assertDatabaseCount('compras', 0);
    }

    private function enviarCompra(array $entrada)
    {
        return $this->postJson('/api/compras/registrar', $entrada, ['Authorization' => 'Bearer token-de-teste']);
    }

    private function enviarWebhook(array $pedido, bool $valido = true)
    {
        $corpo = json_encode($pedido, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $assinatura = $valido ? base64_encode(hash_hmac('sha256', $corpo, 'segredo-de-teste', true)) : 'invalida';

        return $this->call('POST', '/api/integracoes/woocommerce', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WC_WEBHOOK_TOPIC' => 'order.updated',
            'HTTP_X_WC_WEBHOOK_SIGNATURE' => $assinatura,
        ], $corpo);
    }

    private function compra(): array
    {
        return [
            'codigo_referencia' => 'TESTE-001',
            'data_compra' => '2026-12-09T13:00:00-03:00',
            'valor_total' => '55.00',
            'desconto' => '5.00',
            'cliente' => ['nome' => 'Cliente Teste', 'email' => 'CLIENTE@example.test', 'cpf' => '123.456.789-09'],
            'produtos' => [
                ['id_externo' => '1', 'nome' => 'Caderno', 'quantidade' => 2, 'valor_unitario' => '25.00'],
                ['nome' => 'Caneta', 'quantidade' => 1, 'valor_unitario' => '10.00'],
            ],
        ];
    }
}
