import { useState, type FormEvent } from 'react';
import EstadoConsulta from '../components/EstadoConsulta';
import FiltroCatalogo from '../components/FiltroCatalogo';
import FiltroPeriodo from '../components/FiltroPeriodo';
import TabelaCatalogo, { type Catalogo } from '../components/TabelaCatalogo';
import { formatarMoeda, formatarNumero, lerFiltros, usarConsulta } from '../consultas';

interface ResumoRelatorio {
    quantidade_compras: number;
    valor_total_compras: string;
    valor_medio_compras: string;
    valor_total_descontos: string;
    unidades_vendidas: number;
}

export default function Relatorios() {
    const [filtros, definirFiltros] = useState('');
    const [versaoFormulario, definirVersaoFormulario] = useState(0);
    const [catalogo, definirCatalogo] = useState<Catalogo>('clientes');
    const consulta = usarConsulta<{ data: ResumoRelatorio }>(`/consultas/indicadores?${filtros}`);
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
            <div className="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <h1 className="mb-0">Relatórios</h1>
                {resumo && (
                    <a className="btn btn-danger d-inline-flex align-items-center gap-2"
                        href={`/relatorios/pdf?${filtros}`} aria-describedby="filtros-pdf">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 3h9l5 5v13H5z M14 3v5h5"
                                stroke="currentColor" strokeWidth="1.5" strokeLinejoin="round" />
                            <text x="12" y="16.5" textAnchor="middle" fill="currentColor"
                                fontSize="5.5" fontWeight="bold">PDF</text>
                        </svg>
                        Exportar PDF
                    </a>
                )}
            </div>
            <form key={versaoFormulario} className="quadro-vendas filtros-vendas mb-4 p-3" onSubmit={buscar}>
                <FiltroPeriodo />
                <FiltroCatalogo catalogo="clientes" rotulo="Cliente" />
                <FiltroCatalogo catalogo="produtos" rotulo="Produto" />
                <div className="acoes-filtros">
                    <button type="submit" className="btn botao-primario">Buscar</button>
                    <button type="button" className="btn btn-outline-secondary" onClick={limparFiltros}>Limpar</button>
                    <p id="filtros-pdf" className="small text-secondary mb-0 align-self-center">
                        Para incluir mudanças no PDF, clique em Buscar antes de exportar.
                    </p>
                </div>
            </form>
            <EstadoConsulta {...consulta} />
            {resumo && (
                <>
                    <dl className="quadro-vendas filtros-vendas p-3 mb-4">
                        {[
                            ['Compras', formatarNumero(resumo.quantidade_compras)],
                            ['Total de compras', formatarMoeda(resumo.valor_total_compras)],
                            ['Ticket médio', formatarMoeda(resumo.valor_medio_compras)],
                            ['Descontos', formatarMoeda(resumo.valor_total_descontos)],
                            ['Unidades vendidas', formatarNumero(resumo.unidades_vendidas)],
                        ].map(([rotulo, valor]) => (
                            <div key={rotulo}><dt>{rotulo}</dt><dd className="mb-0">{valor}</dd></div>
                        ))}
                    </dl>
                    <section aria-label="Detalhamento do relatório">
                        <div className="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Agrupar relatório">
                            {([
                                ['clientes', 'Por cliente'],
                                ['produtos', 'Por produto'],
                            ] as const).map(([opcao, rotulo]) => (
                                <button key={opcao} type="button" aria-pressed={catalogo === opcao}
                                    className={`btn ${catalogo === opcao ? 'botao-primario' : 'btn-outline-secondary'}`}
                                    onClick={() => definirCatalogo(opcao)}>
                                    {rotulo}
                                </button>
                            ))}
                        </div>
                        <TabelaCatalogo key={`${catalogo}?${filtros}`} catalogo={catalogo} filtros={filtros} />
                    </section>
                </>
            )}
        </>
    );
}
