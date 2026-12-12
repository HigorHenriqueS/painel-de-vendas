import { useState } from 'react';

interface PropriedadesEntrada {
    email: string;
    mensagem: string;
    token: string;
    emailDemonstracao: string;
    senhaDemonstracao: string;
}

export default function Entrar({ email, mensagem, token, emailDemonstracao, senhaDemonstracao }: PropriedadesEntrada) {
    const [enviando, definirEnviando] = useState(false);

    return (
        <main className="entrada">
            <section className="entrada__cartao" aria-labelledby="titulo-entrada">
                <h1 id="titulo-entrada">Painel de Vendas</h1>
                <p className="text-secondary mb-4">Entre para acessar suas vendas.</p>
                {mensagem && <p className="alert alert-danger" role="alert">{mensagem}</p>}
                <form method="post" action="/entrar" onSubmit={() => definirEnviando(true)}>
                    <input name="_token" type="hidden" value={token} />
                    <div className="mb-3">
                        <label className="form-label" htmlFor="email">E-mail</label>
                        <input className="form-control" id="email" name="email" type="email"
                            defaultValue={email} autoComplete="username" maxLength={255} required />
                    </div>
                    <div className="mb-4">
                        <label className="form-label" htmlFor="senha">Senha</label>
                        <input className="form-control" id="senha" name="senha" type="password"
                            autoComplete="current-password" maxLength={72} required />
                    </div>
                    <button className="btn botao-primario w-100" type="submit" disabled={enviando}>
                        {enviando ? 'Entrando…' : 'Entrar'}
                    </button>
                </form>
                {emailDemonstracao && senhaDemonstracao && (
                    <aside className="rounded border p-3 mt-3">
                        <h2 className="h6 mb-2">Acesso de demonstração</h2>
                        <p className="mb-1"><strong>E-mail</strong> {emailDemonstracao}</p>
                        <p className="mb-0"><strong>Senha</strong> <code>{senhaDemonstracao}</code></p>
                    </aside>
                )}
            </section>
        </main>
    );
}
