import Chart from 'chart.js/auto';
import { useEffect, useRef } from 'react';
import { formatarMoeda, formatarNumero } from '../consultas';

export interface ProdutoMaisVendido {
    nome: string;
    valor_total: string;
    unidades_vendidas: number;
}

const tituloRanking = 'Top 5 produtos por valor vendido';
const tituloDescontos = 'Compras com e sem desconto';
const cores = ['#268774', '#5267d7'];
const percentual = new Intl.NumberFormat('pt-BR', { style: 'percent', maximumFractionDigits: 1 });

export default function GraficosDistribuicao({ produtos, comDesconto, semDesconto }: {
    produtos: ProdutoMaisVendido[];
    comDesconto: number;
    semDesconto: number;
}) {
    const ranking = useRef<HTMLCanvasElement>(null);
    const descontos = useRef<HTMLCanvasElement>(null);
    const total = comDesconto + semDesconto;

    useEffect(() => {
        if (!ranking.current || !descontos.current) return;
        const graficoProdutos = new Chart(ranking.current, {
            type: 'bar',
            data: {
                labels: produtos.map((produto) => produto.nome),
                datasets: [{
                    label: 'Valor vendido',
                    data: produtos.map((produto) => Number(produto.valor_total)),
                    backgroundColor: '#5267d7',
                    borderRadius: 4,
                }],
            },
            options: {
                indexAxis: 'y',
                maintainAspectRatio: false,
                scales: {
                    x: { beginAtZero: true, ticks: { callback: (valor) => formatarMoeda(valor) } },
                    y: {
                        ticks: {
                            autoSkip: false,
                            callback(valor) {
                                const nome = produtos[Number(valor)].nome;
                                return nome.length > 23 ? nome.slice(0, 22) + '…' : nome;
                            },
                        },
                    },
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ({ dataIndex }) => {
                                const produto = produtos[dataIndex];
                                return [
                                    formatarMoeda(produto.valor_total),
                                    `Unidades vendidas: ${formatarNumero(produto.unidades_vendidas)}`,
                                ];
                            },
                        },
                    },
                },
            },
        });
        const graficoDescontos = new Chart(descontos.current, {
            type: 'pie',
            data: {
                labels: ['Com desconto', 'Sem desconto'],
                datasets: [{ data: [comDesconto, semDesconto], backgroundColor: cores, borderWidth: 1 }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ({ label, parsed }) => `${label}: ${formatarNumero(parsed)} (${percentual.format(parsed / total)})`,
                        },
                    },
                },
            },
        });

        return () => {
            graficoProdutos.destroy();
            graficoDescontos.destroy();
        };
    }, [produtos, comDesconto, semDesconto, total]);

    return (
        <>
            <section className="quadro-vendas p-3 p-md-4">
                <h2 className="h6 fw-semibold mb-3">{tituloRanking}</h2>
                <div className="grafico-vendas">
                    <canvas ref={ranking} role="img" aria-label={tituloRanking} />
                </div>
            </section>
            <section className="quadro-vendas p-3 p-md-4">
                <h2 className="h6 fw-semibold mb-3">{tituloDescontos}</h2>
                <div className="grafico-vendas">
                    <canvas ref={descontos} role="img" aria-label={tituloDescontos} />
                </div>
                <ul className="list-unstyled d-flex flex-wrap justify-content-center gap-3 mt-3 mb-0">
                    {[comDesconto, semDesconto].map((quantidade, indice) => (
                        <li key={indice} className="d-flex align-items-center gap-2">
                            <span className="rounded-1 p-1" style={{ backgroundColor: cores[indice] }} aria-hidden="true" />
                            {indice === 0 ? 'Com desconto' : 'Sem desconto'} · {formatarNumero(quantidade)} ({percentual.format(quantidade / total)})
                        </li>
                    ))}
                </ul>
            </section>
        </>
    );
}
