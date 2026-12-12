import { useState } from 'react';
import { Link } from 'react-router';
import { formatarMoeda, formatarNumero, type Opcao, type Pagina, registrosPorPagina, usarConsulta } from '../consultas';
import EstadoConsulta from './EstadoConsulta';

export type Catalogo = 'clientes' | 'produtos';

interface RegistroCatalogo extends Opcao {
    quantidade_compras: number;
    unidades_vendidas?: number;
    valor_total: string;
    valor_medio: string;
}

export default function TabelaCatalogo({ catalogo, filtros = '', abrirCliente }: {
    catalogo: Catalogo;
    filtros?: string;
    abrirCliente?: (id: number) => void;
}) {
    const [paginaAtual, definirPagina] = useState(1);
    const parametros = new URLSearchParams(filtros);
    parametros.set('page', String(paginaAtual));
    parametros.set('por_pagina', String(registrosPorPagina));
    const consulta = usarConsulta<Pagina<RegistroCatalogo>>(`/consultas/${catalogo}?${parametros}`);
    const pagina = consulta.dados;
    const produtos = catalogo === 'produtos';

    return (
        <>
            <EstadoConsulta {...consulta} />
            {pagina && pagina.data.length === 0 && <p className="text-secondary">Nenhum registro encontrado.</p>}
            {pagina && pagina.data.length > 0 && (
                <div className="quadro-vendas">
                    <div className="table-responsive">
                        <table className="table tabela-vendas align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Nome</th>
                                    <th scope="col" className="text-end">Compras</th>
                                    {produtos && <th scope="col" className="text-end">Unidades vendidas</th>}
                                    <th scope="col" className="text-end">Valor total</th>
                                    <th scope="col" className="text-end">Média por compra</th>
                                    {!produtos && <th scope="col">Histórico</th>}
                                </tr>
                            </thead>
                            <tbody>
                                {pagina.data.map((registro) => (
                                    <tr key={registro.id}>
                                        <th scope="row">
                                            {abrirCliente && !produtos ? (
                                                <button type="button" className="btn btn-sm acao-tabela acao-tabela--cliente"
                                                    aria-label={`${registro.nome} — abrir cadastro`}
                                                    title="Abrir cadastro do cliente"
                                                    aria-haspopup="dialog" onClick={() => abrirCliente(registro.id)}>
                                                    {registro.nome} <span aria-hidden="true">›</span>
                                                </button>
                                            ) : registro.nome}
                                        </th>
                                        <td className="text-end">{formatarNumero(registro.quantidade_compras)}</td>
                                        {produtos && <td className="text-end">{formatarNumero(registro.unidades_vendidas ?? 0)}</td>}
                                        <td className="text-end text-nowrap">{formatarMoeda(registro.valor_total)}</td>
                                        <td className="text-end text-nowrap">{formatarMoeda(registro.valor_medio)}</td>
                                        {!produtos && (
                                            <td>
                                                <Link className="btn btn-sm btn-outline-secondary text-nowrap" to="/compras"
                                                    state={{
                                                        filtros: new URLSearchParams([
                                                            ...Array.from(parametros).filter(([chave]) => chave === 'data_inicio' || chave === 'data_fim'),
                                                            ['cliente_id', String(registro.id)],
                                                        ]).toString(),
                                                        nomeCliente: registro.nome,
                                                    }}
                                                    aria-label={`Ver compras de ${registro.nome}`}>Ver compras</Link>
                                            </td>
                                        )}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <nav className="p-3 d-flex flex-wrap gap-2 justify-content-between align-items-center" aria-label={`Paginação de ${catalogo}`}>
                        <span className="text-secondary">{formatarNumero(pagina.meta.total)} registros · Página {pagina.meta.current_page} de {pagina.meta.last_page}</span>
                        <div className="d-flex gap-2">
                            <button type="button" className="btn btn-sm btn-outline-secondary" disabled={paginaAtual <= 1}
                                onClick={() => definirPagina(paginaAtual - 1)}>Anterior</button>
                            <button type="button" className="btn btn-sm btn-outline-secondary" disabled={paginaAtual >= pagina.meta.last_page}
                                onClick={() => definirPagina(paginaAtual + 1)}>Próxima</button>
                        </div>
                    </nav>
                </div>
            )}
        </>
    );
}
