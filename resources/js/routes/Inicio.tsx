import { lazy, Suspense, useState, type FormEvent } from 'react';
import EstadoConsulta from '../components/EstadoConsulta';
import FiltroCatalogo from '../components/FiltroCatalogo';
import FiltroPeriodo from '../components/FiltroPeriodo';
import type { DiaVendas } from '../components/GraficoVendas';
import type { ProdutoMaisVendido } from '../components/GraficosDistribuicao';
import { formatarMoeda, formatarNumero, lerFiltros, usarConsulta } from '../consultas';

const GraficoVendas = lazy(() => import('../components/GraficoVendas'));
const GraficosDistribuicao = lazy(() => import('../components/GraficosDistribuicao'));
const percentual = new Intl.NumberFormat('pt-BR', {
    style: 'percent', maximumFractionDigits: 1, signDisplay: 'exceptZero',
});

export default function Inicio() {
    const [filtros, definirFiltros] = useState('');
    const [versaoFormulario, definirVersaoFormulario] = useState(0);
    const consulta = usarConsulta<{ data: {
        quantidade_compras: number;
        compras_com_desconto: number;
        compras_sem_desconto: number;
        valor_total_compras: string;
        comparacao_vendas: { variacao: string | null } | null;
        valor_medio_compras: string;
        valor_total_descontos: string;
        valor_medio_descontos: string;
        unidades_vendidas: number;
        produtos_distintos: number;
        valor_total_produtos: string;
        valor_medio_produtos: string;
        serie_diaria: DiaVendas[];
        principais_produtos: ProdutoMaisVendido[];
    } }>(`/consultas/indicadores?${filtros}`);
    const resumo = consulta.dados?.data;

    function buscar(evento: FormEvent<HTMLFormElement>) {
        evento.preventDefault();
        const dados = lerFiltros(evento.currentTarget);
        definirFiltros(dados.toString());
    }

    function limparFiltros() {
        definirFiltros('');
        definirVersaoFormulario((valor) => valor + 1);
    }

    return (
        <>
            <h1 className="mb-4">Visão geral</h1>
            <form key={versaoFormulario} className="quadro-vendas filtros-vendas mb-4 p-3"
                onSubmit={buscar}>
                <FiltroPeriodo />
                <FiltroCatalogo catalogo="clientes" rotulo="Cliente" />
                <FiltroCatalogo catalogo="produtos" rotulo="Produto" />
                <div className="acoes-filtros">
                    <button className="btn botao-primario" type="submit">Buscar</button>
                    <button className="btn btn-outline-secondary" type="button" onClick={limparFiltros}>Limpar</button>
                </div>
            </form>
            <EstadoConsulta {...consulta} />
            {resumo && (
                <>
                    <div className="indicadores-vendas mb-4">
                        <div className="quadro-vendas indicador-vendas">
                            <p className="text-secondary mb-2">Total de compras</p>
                            <strong>{formatarMoeda(resumo.valor_total_compras)}</strong>
                            <p className="small text-secondary mt-2 mb-0">
                                {resumo.comparacao_vendas === null
                                    ? 'Selecione as duas datas para comparar.'
                                    : resumo.comparacao_vendas.variacao === null
                                        ? 'Período anterior sem valor em vendas.'
                                        : `${percentual.format(Number(resumo.comparacao_vendas.variacao))} vs. período anterior`}
                            </p>
                        </div>
                        {[
                            ['Compras registradas', formatarNumero(resumo.quantidade_compras)],
                            ['Ticket médio', formatarMoeda(resumo.valor_medio_compras)],
                            ['Descontos concedidos', formatarMoeda(resumo.valor_total_descontos)],
                            ['Desconto médio', formatarMoeda(resumo.valor_medio_descontos)],
                            ['Valor dos produtos', formatarMoeda(resumo.valor_total_produtos)],
                            ['Valor médio dos produtos', formatarMoeda(resumo.valor_medio_produtos)],
                            ['Unidades vendidas', formatarNumero(resumo.unidades_vendidas)],
                            ['Produtos distintos', formatarNumero(resumo.produtos_distintos)],
                        ].map(([rotulo, valor]) => (
                            <div className="quadro-vendas indicador-vendas" key={rotulo}>
                                <p className="text-secondary mb-2">{rotulo}</p>
                                <strong>{valor}</strong>
                            </div>
                        ))}
                    </div>
                    {resumo.serie_diaria.length > 0 ? (
                        <Suspense fallback={<p role="status">Carregando gráficos…</p>}>
                            <div className="graficos-vendas">
                                <GraficoVendas serie={resumo.serie_diaria} valores />
                                <GraficoVendas serie={resumo.serie_diaria} valores={false} />
                                <GraficosDistribuicao produtos={resumo.principais_produtos}
                                    comDesconto={resumo.compras_com_desconto} semDesconto={resumo.compras_sem_desconto} />
                            </div>
                        </Suspense>
                    ) : <p className="text-secondary">Nenhuma compra no período selecionado.</p>}
                </>
            )}
        </>
    );
}
