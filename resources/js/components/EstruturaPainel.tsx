import { useState } from 'react';
import { NavLink, Outlet } from 'react-router';
import requisicoes from '../requisicoes';

interface PropriedadesPainel {
    nome: string;
}

export default function EstruturaPainel({ nome }: PropriedadesPainel) {
    const [saindo, definirSaindo] = useState(false);
    const [erro, definirErro] = useState('');

    async function sair() {
        definirSaindo(true);
        definirErro('');

        try {
            await requisicoes.post('/sair');
            window.location.replace('/entrar');
        } catch {
            definirErro('Não foi possível sair. Tente novamente.');
            definirSaindo(false);
        }
    }

    return (
        <div className="painel">
            <aside className="painel__lateral">
                <NavLink className="painel__marca" to="/">Painel de Vendas</NavLink>
                <nav aria-label="Menu principal">
                    <NavLink className="painel__atalho" to="/" end>Visão geral</NavLink>
                    <NavLink className="painel__atalho" to="/compras">Compras</NavLink>
                    <NavLink className="painel__atalho" to="/clientes">Clientes</NavLink>
                    <NavLink className="painel__atalho" to="/produtos">Produtos</NavLink>
                    <NavLink className="painel__atalho" to="/relatorios">Relatórios</NavLink>
                </nav>
            </aside>
            <div className="painel__coluna">
                <header className="painel__cabecalho">
                    <span className="painel__usuario">{nome}</span>
                    <button className="btn btn-outline-secondary" type="button" onClick={sair} disabled={saindo}>
                        {saindo ? 'Saindo…' : 'Sair'}
                    </button>
                </header>
                <main className="painel__conteudo">
                    {erro && <p className="alert alert-danger" role="alert">{erro}</p>}
                    <Outlet />
                </main>
            </div>
        </div>
    );
}
