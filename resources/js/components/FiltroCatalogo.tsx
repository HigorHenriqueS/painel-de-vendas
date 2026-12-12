import { useEffect, useId, useRef, useState, type KeyboardEvent } from 'react';
import { formatarCpf, type Opcao, type Pagina, usarConsulta } from '../consultas';

function rotuloOpcao(opcao: Opcao) {
    return [opcao.nome, opcao.cpf && formatarCpf(opcao.cpf), opcao.email].filter(Boolean).join(' - ');
}

export default function FiltroCatalogo({ catalogo, rotulo, inicial, aoSelecionar }: {
    catalogo: 'clientes' | 'produtos';
    rotulo: string;
    inicial?: Opcao;
    aoSelecionar?: (opcao?: Opcao) => void;
}) {
    const id = useId();
    const campo = useRef<HTMLInputElement>(null);
    const [aberto, definirAberto] = useState(false);
    const [busca, definirBusca] = useState('');
    const [selecionado, definirSelecionado] = useState(inicial);
    const [indice, definirIndice] = useState(0);
    const termo = busca.trim();
    const filtros = new URLSearchParams({ busca: termo, por_pagina: '20' });
    if (catalogo === 'clientes') filtros.set('para_selecao', '1');
    const consulta = usarConsulta<Pagina<Opcao>>(`/consultas/${catalogo}?${filtros}`);
    const chave = catalogo === 'clientes' ? 'cliente_id' : 'produto_id';
    const registros = consulta.dados?.data ?? [];
    const opcoes = termo ? registros : [{ id: 0, nome: 'Todos' }, ...registros];
    const ativo = aberto ? opcoes[indice] : undefined;
    const lista = `${id}-opcoes`;
    const opcaoAtiva = ativo ? `${lista}-${ativo.id}` : undefined;
    const textoSelecionado = selecionado ? rotuloOpcao(selecionado) : '';
    const exibirResumo = !aberto && catalogo === 'clientes' && Boolean(textoSelecionado);

    useEffect(() => {
        if (opcaoAtiva) document.getElementById(opcaoAtiva)?.scrollIntoView({ block: 'nearest' });
    }, [opcaoAtiva]);

    function fechar() {
        definirAberto(false);
        definirBusca('');
        definirIndice(0);
    }

    function escolher(opcao: Opcao) {
        const selecao = opcao.id ? opcao : undefined;
        definirSelecionado(selecao);
        aoSelecionar?.(selecao);
        fechar();
    }

    function navegar(evento: KeyboardEvent<HTMLInputElement>) {
        if (evento.key === 'Escape' && aberto) {
            evento.preventDefault();
            fechar();
        }

        if (evento.key === 'ArrowDown' || evento.key === 'ArrowUp') {
            evento.preventDefault();
            if (!aberto) {
                definirAberto(true);
                return;
            }

            const passo = evento.key === 'ArrowDown' ? 1 : -1;
            definirIndice(Math.max(0, Math.min(opcoes.length - 1, indice + passo)));
        }

        if (evento.key === 'Enter' && aberto) {
            evento.preventDefault();
            if (ativo) escolher(ativo);
        }
    }

    return (
        <div className={`filtro-catalogo filtro-catalogo--${catalogo}`}>
            <label className="form-label" htmlFor={id}>{rotulo}</label>
            <input type="hidden" name={chave} value={selecionado?.id ?? ''} />
            <div className="filtro-catalogo__controle">
                <input ref={campo} id={id} className={`form-control${exibirResumo ? ' filtro-catalogo__campo--resumo' : ''}`}
                    type="text" role="combobox"
                    aria-expanded={aberto} aria-controls={aberto ? lista : undefined} aria-autocomplete="list"
                    aria-activedescendant={opcaoAtiva} autoComplete="off" maxLength={255}
                    placeholder={aberto && catalogo === 'clientes' ? 'Nome, CPF ou e-mail' : 'Todos'}
                    value={aberto ? busca : textoSelecionado}
                    onFocus={() => definirAberto(true)} onClick={() => definirAberto(true)}
                    onBlur={fechar} onKeyDown={navegar}
                    onChange={(evento) => {
                        definirBusca(evento.target.value);
                        definirIndice(0);
                        definirAberto(true);
                    }} />
                {exibirResumo && <span className="filtro-catalogo__resumo" aria-hidden="true">{textoSelecionado}</span>}
                <button type="button" className="filtro-catalogo__seta" tabIndex={-1}
                    aria-label={`${aberto ? 'Fechar' : 'Abrir'} opções de ${rotulo.toLowerCase()}`}
                    aria-expanded={aberto} onMouseDown={(evento) => evento.preventDefault()}
                    onClick={() => {
                        if (aberto) fechar();
                        else {
                            campo.current?.focus();
                            definirAberto(true);
                        }
                    }} />
                {aberto && (
                    <div className="filtro-catalogo__menu">
                        <ul id={lista} role="listbox" aria-label={rotulo} className="filtro-catalogo__opcoes">
                            {opcoes.map((opcao, posicao) => (
                                <li key={opcao.id} id={`${lista}-${opcao.id}`} role="option"
                                    aria-selected={(selecionado?.id ?? 0) === opcao.id}
                                    className={posicao === indice ? 'filtro-catalogo__opcao--ativa' : undefined}
                                    onMouseMove={() => definirIndice(posicao)}
                                    onMouseDown={(evento) => evento.preventDefault()}
                                    onClick={() => escolher(opcao)}>
                                    {rotuloOpcao(opcao)}
                                </li>
                            ))}
                        </ul>
                        {consulta.carregando && <p role="status">Buscando…</p>}
                        {consulta.erro && <p role="status">{consulta.erro}</p>}
                        {consulta.dados && opcoes.length === 0 && <p role="status">Nenhum resultado.</p>}
                        {consulta.dados && consulta.dados.meta.total > registros.length && (
                            <p role="status">Refine a busca para encontrar mais opções.</p>
                        )}
                    </div>
                )}
            </div>
        </div>
    );
}
