<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ConsultaPainelTest extends TestCase
{
    use DatabaseTransactions;

    public function test_exportacao_de_relatorio_exige_sessao_e_retorna_um_pdf(): void
    {
        $this->get('/relatorios/pdf')->assertRedirect('/entrar');

        $this->autenticar();
        $this->seed();

        $cliente = Cliente::where('cpf', '12345678909')->firstOrFail();
        $resposta = $this->get('/relatorios/pdf?cliente_id='.$cliente->id)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('relatorio-vendas-'.now('America/Sao_Paulo')->format('Y-m-d').'.pdf');

        $this->assertStringStartsWith('%PDF-', $resposta->getContent());
    }

    public function test_detalhe_do_cliente_exige_sessao_e_exibe_o_cadastro_atual(): void
    {
        $this->getJson('/consultas/clientes/1')->assertUnauthorized();

        $this->autenticar();
        $this->seed();
        $cliente = Cliente::where('cpf', '12345678909')->firstOrFail();
        $cliente->update(['nome' => 'Nome atualizado', 'email' => 'novo@example.test']);

        $this->getJson('/consultas/clientes/'.$cliente->id)->assertOk()
            ->assertJsonPath('data.nome', 'Nome atualizado')
            ->assertJsonPath('data.email', 'novo@example.test')
            ->assertJsonPath('data.cpf', '12345678909');
        $this->getJson('/consultas/clientes/999999999999999999999')->assertNotFound();
    }

    public function test_consultas_exigem_sessao(): void
    {
        $this->get('/compras')->assertRedirect('/entrar');
        $this->get('/compras/1')->assertRedirect('/entrar');
        foreach (['clientes', 'produtos', 'relatorios'] as $rota) {
            $this->get('/'.$rota)->assertRedirect('/entrar');
        }

        foreach (['compras', 'compras/1', 'clientes', 'produtos', 'indicadores'] as $rota) {
            $this->getJson('/consultas/'.$rota)->assertUnauthorized();
        }
    }

    public function test_lista_aplica_filtros_combinados_paginacao_e_ordenacao(): void
    {
        $this->autenticar();
        $this->seed();

        $filtros = http_build_query([
            'codigo_referencia' => 'DEMO-001',
            'nome_cliente' => 'exemplo a',
            'email_cliente' => 'CLIENTE.A@example.test',
            'cpf' => '123.456.789-09',
            'valor_total' => '55.00',
        ]);
        $this->getJson('/consultas/compras?'.$filtros)->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.codigo_referencia', 'DEMO-001')
            ->assertJsonMissingPath('data.0.email_cliente');
        $this->getJson('/consultas/compras?'.$filtros.'&data_compra=2020-07-01')
            ->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/consultas/compras?ordenar_por=valor_total&direcao=desc&por_pagina=2&page=2')
            ->assertOk()->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 5)->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.codigo_referencia', 'DEMO-002');

        $this->getJson('/consultas/compras?ordenar_por=observacoes&por_pagina=101')
            ->assertUnprocessable()->assertJsonValidationErrors(['ordenar_por', 'por_pagina']);

        $this->getJson('/consultas/compras?ordenar_por=desconto&direcao=desc')
            ->assertOk()->assertJsonPath('data.0.codigo_referencia', 'DEMO-004');
        $this->getJson('/consultas/compras?codigo_referencia=DEMO-001&valor_total=54.00')
            ->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/consultas/compras?ordenar_por=nome_cliente&direcao=asc')
            ->assertOk()->assertJsonPath('data.0.nome_cliente', 'Cliente Exemplo A');
    }

    public function test_detalhes_e_catalogos_exibem_apenas_os_campos_necessarios(): void
    {
        $this->autenticar();
        $this->seed();
        $compra = Compra::where('codigo_referencia', 'DEMO-001')->firstOrFail();

        $this->get('/compras')->assertOk();
        $this->get('/compras/'.$compra->id)->assertOk();
        foreach (['clientes', 'produtos', 'relatorios'] as $rota) {
            $this->get('/'.$rota)->assertOk();
        }

        $this->getJson('/consultas/compras?cliente_id='.$compra->cliente_id)->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/consultas/compras/'.$compra->id)->assertOk()->assertJsonCount(2, 'data.itens')
            ->assertJsonPath('data.cliente.cpf', '12345678909')
            ->assertJsonPath('data.email_cliente', 'cliente.a@example.test');
        $this->getJson('/consultas/compras/999999999999999999999')->assertNotFound();
        $this->getJson('/consultas/clientes?busca=exemplo+a')->assertOk()
            ->assertJsonPath('data.0.quantidade_compras', 2)
            ->assertJsonPath('data.0.valor_total', '85.00')
            ->assertJsonPath('data.0.valor_medio', '42.50')
            ->assertJsonMissingPath('data.0.cpf');
        $this->getJson('/consultas/clientes?busca=%25')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/consultas/clientes?busca=exemplo&valor_total=85.00')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nome', 'Cliente Exemplo A');
        $this->getJson('/consultas/clientes?busca=exemplo+a&valor_total=80.00')->assertOk()
            ->assertJsonPath('meta.total', 0);
        $this->getJson('/consultas/clientes?'.http_build_query(['busca' => 'CLIENTE.A@EXAMPLE.TEST', 'para_selecao' => 1]))
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nome', 'Cliente Exemplo A')
            ->assertJsonPath('data.0.cpf', '12345678909')
            ->assertJsonPath('data.0.email', 'cliente.a@example.test');
        foreach (['123.456.789-09', '12345678909', '123.456'] as $cpf) {
            $this->getJson('/consultas/clientes?'.http_build_query(['busca' => $cpf]))
                ->assertOk()->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.nome', 'Cliente Exemplo A')
                ->assertJsonMissingPath('data.0.cpf');
        }
        $this->getJson('/consultas/produtos?busca=caderno')->assertOk()
            ->assertJsonPath('data.0.quantidade_compras', 3)
            ->assertJsonPath('data.0.unidades_vendidas', 5)
            ->assertJsonPath('data.0.valor_total', '115.66')
            ->assertJsonPath('data.0.valor_medio', '38.55');
    }

    public function test_agrega_compras_e_itens_sem_multiplicar_valores(): void
    {
        $this->autenticar();
        $this->seed();
        $compra = Compra::with('itens')->where('codigo_referencia', 'DEMO-001')->firstOrFail();
        $produto_id = $compra->itens->firstWhere('nome_produto', 'Caderno de demonstração')->produto_id;
        $compra->itens()->create([
            'produto_id' => $produto_id,
            'nome_produto' => 'Caderno de demonstração',
            'quantidade' => 1,
            'valor_unitario' => '1.00',
            'valor_total' => '1.00',
        ]);

        $this->getJson('/consultas/indicadores')->assertOk()
            ->assertJsonPath('data.quantidade_compras', 5)
            ->assertJsonPath('data.compras_com_desconto', 2)
            ->assertJsonPath('data.compras_sem_desconto', 3)
            ->assertJsonCount(3, 'data.principais_produtos')
            ->assertJsonPath('data.principais_produtos.0.valor_total', '116.66')
            ->assertJsonPath('data.principais_produtos.0.unidades_vendidas', 6)
            ->assertJsonPath('data.valor_total_compras', '230.00')
            ->assertJsonPath('data.valor_medio_compras', '46.00')
            ->assertJsonPath('data.valor_total_descontos', '15.00')
            ->assertJsonPath('data.valor_medio_descontos', '3.00')
            ->assertJsonPath('data.valor_total_produtos', '231.00')
            ->assertJsonPath('data.valor_medio_produtos', '46.20')
            ->assertJsonPath('data.unidades_vendidas', 12)
            ->assertJsonPath('data.produtos_distintos', 3)
            ->assertJsonCount(5, 'data.serie_diaria');

        $filtros = http_build_query(['produto_id' => $produto_id, 'cliente_id' => $compra->cliente_id]);
        $this->getJson('/consultas/indicadores?'.$filtros)->assertOk()
            ->assertJsonPath('data.quantidade_compras', 1)
            ->assertJsonPath('data.valor_total_compras', '55.00')
            ->assertJsonPath('data.valor_total_produtos', '47.66')
            ->assertJsonCount(1, 'data.principais_produtos')
            ->assertJsonPath('data.principais_produtos.0.valor_total', '47.66')
            ->assertJsonPath('data.compras_com_desconto', 1)
            ->assertJsonPath('data.compras_sem_desconto', 0)
            ->assertJsonPath('data.unidades_vendidas', 3);
        $this->getJson('/consultas/produtos?'.$filtros)->assertOk()
            ->assertJsonPath('data.0.quantidade_compras', 1)
            ->assertJsonPath('data.0.valor_medio', '47.66');
        $this->getJson('/consultas/clientes?'.$filtros)->assertOk()
            ->assertJsonPath('data.0.quantidade_compras', 1)
            ->assertJsonPath('data.0.valor_medio', '55.00');
    }

    public function test_periodo_considera_a_meia_noite_em_brasilia(): void
    {
        $this->autenticar();
        $this->seed();
        Compra::where('codigo_referencia', 'DEMO-001')->update([
            'data_compra' => '2020-07-04 02:59:59+00', 'valor_total' => '100.00',
        ]);
        Compra::where('codigo_referencia', 'DEMO-002')->update([
            'data_compra' => '2020-07-04 03:00:00+00', 'valor_total' => '150.00',
        ]);

        $this->getJson('/consultas/compras?data_compra=2020-07-03')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.codigo_referencia', 'DEMO-001');
        $this->getJson('/consultas/indicadores?data_inicio=2020-07-03&data_fim=2020-07-03')->assertOk()
            ->assertJsonPath('data.quantidade_compras', 1)
            ->assertJsonPath('data.serie_diaria.0.data', '2020-07-03')
            ->assertJsonPath('data.comparacao_vendas.variacao', null);
        $this->getJson('/consultas/indicadores?data_inicio=2020-07-04&data_fim=2020-07-04')->assertOk()
            ->assertJsonPath('data.comparacao_vendas.variacao', '0.50000000');
        $this->getJson('/consultas/indicadores?data_inicio=2020-07-02&data_fim=2020-07-02')->assertOk()
            ->assertJsonPath('data.quantidade_compras', 0)
            ->assertJsonPath('data.valor_medio_produtos', '0.00')
            ->assertJsonCount(0, 'data.serie_diaria');
        $this->getJson('/consultas/indicadores?data_inicio=2020-07-03&data_fim=2020-07-02')
            ->assertUnprocessable()->assertJsonValidationErrors('data_fim');
    }

    private function autenticar(): void
    {
        $this->actingAs(User::create([
            'nome' => 'Operador de Teste',
            'email' => 'operador@example.test',
            'password' => 'Senha de teste 123!',
        ]));
    }
}
