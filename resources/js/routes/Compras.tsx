import { useState, type FormEvent } from 'react';
import { Link, useLocation } from 'react-router';
import EstadoConsulta from '../components/EstadoConsulta';
import FiltroCatalogo from '../components/FiltroCatalogo';
import FiltroPeriodo from '../components/FiltroPeriodo';
import { formatarData, formatarMoeda, lerFiltros, type Opcao, type Pagina, registrosPorPagina, usarConsulta } from '../consultas';

export interface CompraResumida {
    id: number;
    codigo_referencia: string;
    nome_cliente: string;
    valor_total: string;
    desconto: string;
    data_compra: string;
}

const colunas = [
    { campo: 'codigo_referencia', rotulo: 'Referência' },
    { campo: 'nome_cliente', rotulo: 'Cliente' },
    { campo: 'data_compra', rotulo: 'Data' },
    { campo: 'desconto', rotulo: 'Desconto', numerica: true },
    { campo: 'valor_total', rotulo: 'Total', numerica: true },
];

export default function Compras() {
    const localizacao = useLocation();
    const [filtros, definirFiltros] = useState(() => new URLSearchParams(localizacao.state?.filtros));
    const [versaoFormulario, definirVersaoFormulario] = useState(0);
    const [cliente, definirCliente] = useState<Opcao | undefined>(() => {
        const id = Number(filtros.get('cliente_id'));
        if (id && localizacao.state?.cliente?.id === id) return localizacao.state.cliente;
        return id && localizacao.state?.nomeCliente ? { id, nome: localizacao.state.nomeCliente } : undefined;
    });
    const [clienteAplicado, definirClienteAplicado] = useState(cliente);
    const parametros = new URLSearchParams(filtros);
    parametros.set('por_pagina', String(registrosPorPagina));
    const consulta = usarConsulta<Pagina<CompraResumida>>(`/consultas/compras?${parametros}`);
    const pagina = consulta.dados;
    const ordem = filtros.get('ordenar_por') ?? 'data_compra';
    const direcao = filtros.get('direcao') ?? 'desc';

    function pesquisarCompras(evento: FormEvent<HTMLFormElement>) {
        evento.preventDefault();
        const novosFiltros = lerFiltros(evento.currentTarget);
        novosFiltros.set('ordenar_por', ordem);
        novosFiltros.set('direcao', direcao);
        definirClienteAplicado(cliente);
        definirFiltros(novosFiltros);
    }

    function limparFiltros() {
        definirFiltros(new URLSearchParams());
        definirCliente(undefined);
        definirClienteAplicado(undefined);
        definirVersaoFormulario((valor) => valor + 1);
    }

    function ordenar(campo: string) {
        let novaDirecao = 'asc';
        if (ordem === campo && direcao === 'asc') {
            novaDirecao = 'desc';
        }

        const novosFiltros = new URLSearchParams(filtros);
        novosFiltros.set('ordenar_por', campo);
        novosFiltros.set('direcao', novaDirecao);
        novosFiltros.delete('page');
        definirFiltros(novosFiltros);
    }

    function trocarPagina(numero: number) {
        const novosFiltros = new URLSearchParams(filtros);
        novosFiltros.set('page', String(numero));
        definirFiltros(novosFiltros);
    }

    return (
        <>
            <h1 className="mb-4">Compras</h1>
            {clienteAplicado && <p>Histórico de <strong>{clienteAplicado.nome}</strong></p>}
            <form key={versaoFormulario} className="quadro-vendas filtros-vendas mb-4 p-3"
                onSubmit={pesquisarCompras}>
                <FiltroPeriodo inicio={filtros.get('data_inicio') ?? ''} fim={filtros.get('data_fim') ?? ''} />
                <FiltroCatalogo catalogo="clientes" rotulo="Cliente" inicial={cliente} aoSelecionar={definirCliente} />
                <div>
                    <label className="form-label" htmlFor="codigo_referencia">Código de referência</label>
                    <input className="form-control" id="codigo_referencia" name="codigo_referencia"
                        defaultValue={filtros.get('codigo_referencia') ?? ''} />
                </div>
                <div>
                    <label className="form-label" htmlFor="valor_total">Total (R$)</label>
                    <input className="form-control" id="valor_total" name="valor_total" type="number"
                        min="0" step="0.01" defaultValue={filtros.get('valor_total') ?? ''} />
                </div>
                <div className="acoes-filtros">
                    <button className="btn botao-primario" type="submit">Buscar</button>
                    <button className="btn btn-outline-secondary" type="button" onClick={limparFiltros}>Limpar</button>
                </div>
            </form>
            <EstadoConsulta {...consulta} />
            {pagina && (pagina.data.length ? (
                <section className="quadro-vendas" aria-label="Resultados de compras">
                    <div className="table-responsive">
                        <table className="table tabela-vendas align-middle mb-0">
                            <thead><tr>{colunas.map(({ campo, rotulo, numerica }) => (
                                <th key={campo} scope="col" className={numerica ? 'text-end' : undefined}
                                    aria-sort={ordem === campo ? (direcao === 'asc' ? 'ascending' : 'descending') : undefined}>
                                    <button type="button" className="ordenacao-coluna" onClick={() => ordenar(campo)}>
                                        {rotulo} <span aria-hidden="true">{ordem === campo ? (direcao === 'asc' ? '↑' : '↓') : '↕'}</span>
                                    </button>
                                </th>
                            ))}</tr></thead>
                            <tbody>
                                {pagina.data.map((compra) => (
                                    <tr key={compra.id}>
                                        <th scope="row">
                                            <Link className="btn btn-sm acao-tabela" to={`/compras/${compra.id}`}
                                                title="Abrir detalhe da compra"
                                                aria-label={`${compra.codigo_referencia} — abrir detalhe da compra`}
                                                state={{ filtros: filtros.toString(), cliente: clienteAplicado }}>
                                                {compra.codigo_referencia} <span aria-hidden="true">↗</span>
                                            </Link>
                                        </th>
                                        <td>{compra.nome_cliente}</td>
                                        <td className="text-nowrap">{formatarData(compra.data_compra)}</td>
                                        <td className="text-end text-nowrap">{formatarMoeda(compra.desconto)}</td>
                                        <td className="text-end text-nowrap fw-semibold">{formatarMoeda(compra.valor_total)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <nav className="p-3 d-flex flex-wrap gap-2 justify-content-between align-items-center" aria-label="Paginação de compras">
                        <span className="text-secondary">{pagina.meta.total} compras · Página {pagina.meta.current_page} de {pagina.meta.last_page}</span>
                        <div className="d-flex gap-2">
                            <button className="btn btn-sm btn-outline-secondary" disabled={pagina.meta.current_page <= 1}
                                onClick={() => trocarPagina(pagina.meta.current_page - 1)}>Anterior</button>
                            <button className="btn btn-sm btn-outline-secondary" disabled={pagina.meta.current_page >= pagina.meta.last_page}
                                onClick={() => trocarPagina(pagina.meta.current_page + 1)}>Próxima</button>
                        </div>
                    </nav>
                </section>
            ) : <p className="text-secondary">Nenhuma compra encontrada.</p>)}
        </>
    );
}
