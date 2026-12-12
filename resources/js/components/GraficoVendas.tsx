import Chart from 'chart.js/auto';
import { useEffect, useRef } from 'react';
import { formatarMoeda } from '../consultas';

export interface DiaVendas {
    data: string;
    quantidade_compras: number;
    valor_total: string;
    descontos: string;
}

export default function GraficoVendas({ serie, valores }: { serie: DiaVendas[]; valores: boolean }) {
    const referencia = useRef<HTMLCanvasElement>(null);
    const titulo = valores ? 'Vendas e descontos por dia' : 'Compras por dia';

    useEffect(() => {
        if (!referencia.current) return;
        const grafico = new Chart(referencia.current, {
            type: 'bar',
            data: {
                labels: serie.map((dia) => dia.data.split('-').reverse().join('/')),
                datasets: valores ? [
                    { label: 'Vendas', data: serie.map((dia) => Number(dia.valor_total)), backgroundColor: '#5267d7', borderRadius: 4 },
                    { label: 'Descontos', data: serie.map((dia) => Number(dia.descontos)), backgroundColor: '#26a58c', borderRadius: 4 },
                ] : [
                    { label: 'Compras', data: serie.map((dia) => dia.quantidade_compras), backgroundColor: '#5267d7', borderRadius: 4 },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: valores },
                    tooltip: { callbacks: { label: (item) => `${item.dataset.label}: ${valores ? formatarMoeda(item.parsed.y ?? 0) : item.parsed.y}` } },
                },
                scales: { y: { beginAtZero: true, ticks: valores ? { callback: (valor) => formatarMoeda(valor) } : { precision: 0 } } },
            },
        });
        return () => grafico.destroy();
    }, [serie, valores]);

    return (
        <section className="quadro-vendas p-3 p-md-4">
            <h2 className="h6 fw-semibold mb-3">{titulo}</h2>
            <div className="grafico-vendas"><canvas ref={referencia} role="img" aria-label={titulo} /></div>
        </section>
    );
}
