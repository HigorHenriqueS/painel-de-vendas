<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Relatório de vendas</title>
    <style>
        @page { margin: 38pt 42pt 48pt; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #192132; font-size: 9pt; }
        h1 { margin: 3pt 0 0; font-size: 25pt; }
        h2 { margin: 20pt 0 7pt; font-size: 12pt; page-break-after: avoid; }
        p { margin: 0 0 4pt; }
        .secundario { color: #505c70; }
        table { border-collapse: collapse; width: 100%; table-layout: fixed; }
        th, td { text-align: left; }
        .cabecalho { border-top: 3pt solid #214e59; }
        .cabecalho td { padding: 12pt 0 10pt; vertical-align: bottom; }
        .cabecalho .emissao { width: 32%; text-align: right; font-size: 8pt; }
        .rotulo { display: block; color: #375760; font-size: 8pt; font-weight: bold; }
        .recorte td { padding: 8pt 10pt; background: #f2f5f6; vertical-align: top; word-wrap: break-word; }
        .recorte .periodo { width: 30%; }
        .recorte .rotulo { margin-bottom: 3pt; }
        .resumo td { padding: 8pt 9pt; border-top: 1pt solid #a9bcc2; border-bottom: 1pt solid #dce4e7; vertical-align: top; }
        .resumo .principal { background: #edf4f5; }
        .resumo strong { display: block; margin-top: 4pt; font-size: 13pt; word-wrap: break-word; }
        .contagem { margin-top: 7pt; color: #505c70; }
        .listagem th, .listagem td { padding: 6pt 8pt; border-bottom: 1pt solid #dde5e8; }
        .listagem thead th { background: #e8eff1; color: #294953; font-size: 8pt; }
        .listagem tbody tr:nth-child(even) td { background: #f7f9fa; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .numero { text-align: right; white-space: nowrap; }
        .nome { width: 43%; word-wrap: break-word; }
        .quantidade { width: 13%; }
    </style>
</head>
<body>
    <table class="cabecalho" role="presentation">
        <tr>
            <td>
                <span class="rotulo">Painel de Vendas</span>
                <h1>Relatório de vendas</h1>
            </td>
            <td class="emissao secundario">Emitido em<br>{{ $emissao->format('d/m/Y H:i') }} (Brasília)</td>
        </tr>
    </table>

    <table class="recorte" role="presentation">
        <tr>
            <td class="periodo">
                <span class="rotulo">Período</span>
                @if (!empty($filtros['data_inicio']) && !empty($filtros['data_fim']))
                    {{ \Illuminate\Support\Carbon::parse($filtros['data_inicio'])->format('d/m/Y') }} a
                    {{ \Illuminate\Support\Carbon::parse($filtros['data_fim'])->format('d/m/Y') }}
                @elseif (!empty($filtros['data_inicio']))
                    A partir de {{ \Illuminate\Support\Carbon::parse($filtros['data_inicio'])->format('d/m/Y') }}
                @elseif (!empty($filtros['data_fim']))
                    Até {{ \Illuminate\Support\Carbon::parse($filtros['data_fim'])->format('d/m/Y') }}
                @else
                    Todo o período
                @endif
            </td>
            <td>
                <span class="rotulo">Cliente</span>
                {{ $cliente->nome ?? (isset($filtros['cliente_id']) ? 'Não encontrado' : 'Todos') }}
            </td>
            <td>
                <span class="rotulo">Produto</span>
                {{ $produto->nome ?? (isset($filtros['produto_id']) ? 'Não encontrado' : 'Todos') }}
            </td>
        </tr>
    </table>

    <h2>Resumo de vendas</h2>
    <table class="resumo" role="presentation">
        <tr>
            <td class="principal">
                <span class="rotulo">Total de compras</span>
                <strong>R$ {{ number_format($resumo['valor_total_compras'], 2, ',', '.') }}</strong>
            </td>
            <td>
                <span class="rotulo">Ticket médio</span>
                <strong>R$ {{ number_format($resumo['valor_medio_compras'], 2, ',', '.') }}</strong>
            </td>
            <td>
                <span class="rotulo">Descontos concedidos</span>
                <strong>R$ {{ number_format($resumo['valor_total_descontos'], 2, ',', '.') }}</strong>
            </td>
        </tr>
    </table>
    <p class="contagem">
        Compras: <strong>{{ number_format($resumo['quantidade_compras'], 0, ',', '.') }}</strong>
        &nbsp;·&nbsp;
        Unidades vendidas: <strong>{{ number_format($resumo['unidades_vendidas'], 0, ',', '.') }}</strong>
    </p>

    <h2>Compras por cliente</h2>
    @if ($clientes->isEmpty())
        <p class="secundario">Nenhuma compra encontrada.</p>
    @else
        <table class="listagem">
            <thead><tr><th class="nome">Cliente</th><th class="numero quantidade">Compras</th><th class="numero">Total</th><th class="numero">Média</th></tr></thead>
            <tbody>
                @foreach ($clientes as $linha)
                    <tr>
                        <td class="nome">{{ $linha->nome }}</td>
                        <td class="numero">{{ number_format($linha->quantidade_compras, 0, ',', '.') }}</td>
                        <td class="numero">R$ {{ number_format($linha->valor_total, 2, ',', '.') }}</td>
                        <td class="numero">R$ {{ number_format($linha->valor_medio, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Vendas por produto</h2>
    @if ($produtos->isEmpty())
        <p class="secundario">Nenhum produto vendido no recorte.</p>
    @else
        <table class="listagem">
            <thead><tr><th class="nome">Produto</th><th class="numero quantidade">Unidades</th><th class="numero">Total</th><th class="numero">Média</th></tr></thead>
            <tbody>
                @foreach ($produtos as $linha)
                    <tr>
                        <td class="nome">{{ $linha->nome }}</td>
                        <td class="numero">{{ number_format($linha->unidades_vendidas, 0, ',', '.') }}</td>
                        <td class="numero">R$ {{ number_format($linha->valor_total, 2, ',', '.') }}</td>
                        <td class="numero">R$ {{ number_format($linha->valor_medio, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
