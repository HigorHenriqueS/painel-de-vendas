import { BrowserRouter, Route, Routes } from 'react-router';
import EstruturaPainel from './components/EstruturaPainel';
import Compras from './routes/Compras';
import CatalogoVendas from './routes/CatalogoVendas';
import DetalhesCompra from './routes/DetalhesCompra';
import Entrar from './routes/Entrar';
import Inicio from './routes/Inicio';
import Relatorios from './routes/Relatorios';

function lerMeta(nome: string): string {
    return document.querySelector<HTMLMetaElement>(`meta[name="${nome}"]`)?.content ?? '';
}

export default function Roteador() {
    const nome = lerMeta('nome-usuario');
    const email = lerMeta('email-anterior');
    const mensagem = lerMeta('erro-entrada');
    const token = lerMeta('csrf-token');
    const emailDemonstracao = lerMeta('demonstracao-email');
    const senhaDemonstracao = lerMeta('demonstracao-senha');

    return (
        <BrowserRouter>
            <Routes>
                <Route path="/entrar" element={<Entrar email={email} mensagem={mensagem} token={token}
                    emailDemonstracao={emailDemonstracao} senhaDemonstracao={senhaDemonstracao} />} />
                <Route element={<EstruturaPainel nome={nome} />}>
                    <Route index element={<Inicio />} />
                    <Route path="/compras" element={<Compras />} />
                    <Route path="/compras/:id" element={<DetalhesCompra />} />
                    <Route path="/clientes" element={<CatalogoVendas key="clientes" catalogo="clientes" />} />
                    <Route path="/produtos" element={<CatalogoVendas key="produtos" catalogo="produtos" />} />
                    <Route path="/relatorios" element={<Relatorios />} />
                </Route>
            </Routes>
        </BrowserRouter>
    );
}
