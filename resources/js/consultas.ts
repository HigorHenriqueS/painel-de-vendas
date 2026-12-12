import { useEffect, useState } from 'react';
import axios from 'axios';
import requisicoes from './requisicoes';

export const registrosPorPagina = 10;

export interface Pagina<T> {
    data: T[];
    meta: { current_page: number; last_page: number; per_page: number; total: number };
}

export interface Opcao {
    id: number;
    nome: string;
    cpf?: string;
    email?: string;
}

export function usarConsulta<T>(url: string) {
    const [consulta, definirConsulta] = useState<{ url: string; dados?: T; erro?: string }>();
    const [tentativa, definirTentativa] = useState(0);

    useEffect(() => {
        const controle = new AbortController();
        async function buscarDados() {
            try {
                const resposta = await requisicoes.get<T>(url, { signal: controle.signal });
                if (!controle.signal.aborted) {
                    definirConsulta({ url, dados: resposta.data });
                }
            } catch (erro) {
                if (controle.signal.aborted) {
                    return;
                }

                let mensagem = 'Não foi possível consultar os dados.';
                if (axios.isAxiosError<{ message?: string }>(erro)) {
                    mensagem = erro.response?.data?.message ?? mensagem;
                }

                definirConsulta({ url, erro: mensagem });
            }
        }

        void buscarDados();

        return () => controle.abort();
    }, [url, tentativa]);

    const atual = consulta?.url === url ? consulta : undefined;
    return {
        dados: atual?.dados,
        erro: atual?.erro,
        carregando: !atual,
        repetir: () => {
            definirConsulta(undefined);
            definirTentativa((valor) => valor + 1);
        },
    };
}

const moeda = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const numero = new Intl.NumberFormat('pt-BR');
const dataHora = new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short', timeZone: 'America/Sao_Paulo' });

export const formatarMoeda = (valor: string | number) => moeda.format(Number(valor));
export const formatarNumero = (valor: number) => numero.format(valor);
export const formatarData = (valor: string) => dataHora.format(new Date(valor));
export const formatarCpf = (cpf: string) => cpf.replace(/^(\d{3})(\d{3})(\d{3})(\d{2})$/, '$1.$2.$3-$4');

export function lerFiltros(formulario: HTMLFormElement): URLSearchParams {
    const filtros = new URLSearchParams();
    new FormData(formulario).forEach((valor, chave) => {
        if (typeof valor === 'string' && valor.trim()) filtros.set(chave, valor.trim());
    });
    return filtros;
}
