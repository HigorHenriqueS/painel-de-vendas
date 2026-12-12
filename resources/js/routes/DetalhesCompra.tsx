import { useState } from 'react';
import { Link, useLocation, useParams } from 'react-router';
import EstadoConsulta from '../components/EstadoConsulta';
import { formatarCpf, formatarData, formatarMoeda, formatarNumero, registrosPorPagina, usarConsulta } from '../consultas';
import type { CompraResumida } from './Compras';

interface CompraDetalhada extends CompraResumida {
    email_cliente: string;
    observacoes: string | null;
    cliente: { cpf: string };
    itens: { id: number; nome_produto: string; quantidade: number; valor_unitario: string; valor_total: string }[];
}

export default function DetalhesCompra() {
    const { id } = useParams();
    const [paginacao, definirPaginacao] = useState({ id, pagina: 1 });
    const localizacao = useLocation();
    const consulta = usarConsulta<{ data: CompraDetalhada }>(`/consultas/compras/${encodeURIComponent(id ?? '')}`);
    const compra = consulta.dados?.data;
    const cpf = compra ? formatarCpf(compra.cliente.cpf) : undefined;
    const totalItens = compra?.itens.length ?? 0;
    const totalPaginas = Math.max(1, Math.ceil(totalItens / registrosPorPagina));
    const pagina = paginacao.id === id ? Math.min(paginacao.pagina, totalPaginas) : 1;
    const inicio = (pagina - 1) * registrosPorPagina;

    return (
        <>
            <Link to="/compras" state={localizacao.state} className="btn btn-outline-secondary mb-3">
                <span aria-hidden="true">← </span>Voltar às compras
            </Link>
            <h1 className="mb-4">{compra ? `Compra ${compra.codigo_referencia}` : 'Detalhes da compra'}</h1>
            <EstadoConsulta {...consulta} />
            {compra && (
                <article className="quadro-vendas overflow-hidden">
                    <dl className="filtros-vendas p-3 mb-0">
                        {[
                            ['Cliente', compra.nome_cliente], ['E-mail', compra.email_cliente], ['CPF', cpf],
                            ['Data', formatarData(compra.data_compra)],
                        ].map(([rotulo, valor]) => <div key={rotulo}><dt>{rotulo}</dt><dd className="mb-0">{valor}</dd></div>)}
                    </dl>
                    <section className="border-top" aria-label="Itens da compra">
                        <div className="p-3">
                            <h2 className="h5 mb-0">Produtos</h2>
                            {compra.codigo_referencia.startsWith('woocommerce:') && Number(compra.desconto) > 0 && (
                                <p className="text-secondary small mb-0 mt-1">Os valores dos itens já incluem o desconto aplicado pela loja.</p>
                            )}
                        </div>
                        <div className="table-responsive">
                            <table className="table tabela-vendas align-middle mb-0">
                                <thead><tr><th>Produto</th><th className="text-end">Quantidade</th><th className="text-end">Valor unitário</th><th className="text-end">Total do item</th></tr></thead>
                                <tbody>{compra.itens.slice(inicio, inicio + registrosPorPagina).map((item) => (
                                    <tr key={item.id}>
                                        <th scope="row">{item.nome_produto}</th>
                                        <td className="text-end">{item.quantidade}</td>
                                        <td className="text-end text-nowrap">{formatarMoeda(item.valor_unitario)}</td>
                                        <td className="text-end text-nowrap">{formatarMoeda(item.valor_total)}</td>
                                    </tr>
                                ))}</tbody>
                            </table>
                        </div>
                        {totalPaginas > 1 && (
                            <nav className="p-3 d-flex flex-wrap gap-2 justify-content-between align-items-center"
                                aria-label="Paginação dos itens da compra">
                                <span className="text-secondary">{formatarNumero(totalItens)} itens · Página {pagina} de {totalPaginas}</span>
                                <div className="d-flex gap-2">
                                    <button type="button" className="btn btn-sm btn-outline-secondary" disabled={pagina === 1}
                                        onClick={() => definirPaginacao({ id, pagina: pagina - 1 })}>Anterior</button>
                                    <button type="button" className="btn btn-sm btn-outline-secondary" disabled={pagina === totalPaginas}
                                        onClick={() => definirPaginacao({ id, pagina: pagina + 1 })}>Próxima</button>
                                </div>
                            </nav>
                        )}
                    </section>
                    <div className="rodape-compra border-top p-3">
                        {compra.observacoes && (
                            <section className="rodape-compra__observacoes">
                                <h2 className="h6 mb-2">Observações</h2>
                                <p className="mb-0 observacoes-vendas">{compra.observacoes}</p>
                            </section>
                        )}
                        <section className="resumo-compra" aria-labelledby="total-compra">
                            <h2 id="total-compra" className="h6 mb-1">Total da compra</h2>
                            <p className="resumo-compra__valor fw-bold fs-4 mb-0">{formatarMoeda(compra.valor_total)}</p>
                            {Number(compra.desconto) > 0 && (
                                <p className="mb-0 mt-2">
                                    Desconto aplicado de <strong>{formatarMoeda(compra.desconto)}</strong>
                                </p>
                            )}
                        </section>
                    </div>
                </article>
            )}
        </>
    );
}
