import { useEffect, useRef } from 'react';
import { formatarCpf, formatarData, usarConsulta } from '../consultas';
import EstadoConsulta from './EstadoConsulta';

interface CadastroCliente {
    nome: string;
    cpf: string;
    email: string;
    created_at: string | null;
    updated_at: string | null;
}

export default function DetalhesCliente({ id, aoFechar }: { id: number; aoFechar: () => void }) {
    const modal = useRef<HTMLDialogElement>(null);
    const consulta = usarConsulta<{ data: CadastroCliente }>(`/consultas/clientes/${id}`);
    const cliente = consulta.dados?.data;

    useEffect(() => {
        if (modal.current && !modal.current.open) {
            modal.current.showModal();
        }
    }, []);

    return (
        <dialog ref={modal} className="detalhes-cliente quadro-vendas p-0"
            aria-labelledby="titulo-detalhes-cliente" onClose={aoFechar}>
            <header className="px-4 py-3 border-bottom">
                <h2 id="titulo-detalhes-cliente" className="h5 mb-0">Cadastro do cliente</h2>
            </header>
            <div className="p-4">
                <EstadoConsulta {...consulta} />
                {cliente && (
                    <dl className="mb-0">
                        <dt>Nome</dt><dd>{cliente.nome}</dd>
                        <dt>CPF</dt><dd>{formatarCpf(cliente.cpf)}</dd>
                        <dt>E-mail</dt><dd>{cliente.email}</dd>
                        {cliente.created_at && <><dt>Cadastrado em</dt><dd>{formatarData(cliente.created_at)}</dd></>}
                        {cliente.updated_at && <><dt>Atualizado em</dt><dd className="mb-0">{formatarData(cliente.updated_at)}</dd></>}
                    </dl>
                )}
            </div>
            <footer className="px-4 py-3 border-top text-end">
                <form method="dialog">
                    <button type="submit" className="btn btn-outline-secondary">Fechar</button>
                </form>
            </footer>
        </dialog>
    );
}
