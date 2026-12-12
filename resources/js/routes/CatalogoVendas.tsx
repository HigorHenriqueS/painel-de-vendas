import { useState, type FormEvent } from 'react';
import TabelaCatalogo, { type Catalogo } from '../components/TabelaCatalogo';
import DetalhesCliente from '../components/DetalhesCliente';
import FiltroPeriodo from '../components/FiltroPeriodo';
import { lerFiltros } from '../consultas';

export default function CatalogoVendas({ catalogo }: { catalogo: Catalogo }) {
    const [filtros, definirFiltros] = useState('');
    const [clienteAberto, definirClienteAberto] = useState<number | null>(null);
    const titulo = catalogo === 'clientes' ? 'Clientes' : 'Produtos';

    function pesquisarCatalogo(evento: FormEvent<HTMLFormElement>) {
        evento.preventDefault();
        const dados = lerFiltros(evento.currentTarget);
        definirFiltros(dados.toString());
    }

    function limparFiltros() {
        definirFiltros('');
    }

    function fecharCliente() {
        definirClienteAberto(null);
    }

    return (
        <>
            <h1 className="mb-4">{titulo}</h1>
            <form className="quadro-vendas filtros-vendas p-3 mb-4" onSubmit={pesquisarCatalogo} onReset={limparFiltros}>
                {catalogo === 'clientes' && <FiltroPeriodo />}
                <div className="busca-nome-catalogo">
                    <label htmlFor="busca-catalogo" className="form-label">Buscar por nome</label>
                    <input id="busca-catalogo" name="busca" type="search" maxLength={255}
                        className="form-control" />
                </div>
                {catalogo === 'produtos' && (
                    <div>
                        <label htmlFor="valor-total-produto" className="form-label">Valor total (R$)</label>
                        <input id="valor-total-produto" name="valor_total" type="number" min="0" step="0.01"
                            className="form-control" />
                    </div>
                )}
                <div className="acoes-filtros">
                    <button type="submit" className="btn botao-primario">Buscar</button>
                    <button type="reset" className="btn btn-outline-secondary">Limpar</button>
                </div>
            </form>
            <TabelaCatalogo key={filtros} catalogo={catalogo} filtros={filtros}
                abrirCliente={catalogo === 'clientes' ? definirClienteAberto : undefined} />
            {clienteAberto !== null && <DetalhesCliente id={clienteAberto} aoFechar={fecharCliente} />}
        </>
    );
}
