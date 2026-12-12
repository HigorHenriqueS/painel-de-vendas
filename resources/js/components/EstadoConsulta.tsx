export default function EstadoConsulta({ carregando, erro, repetir }: {
    carregando: boolean;
    erro?: string;
    repetir: () => void;
}) {
    if (carregando) return <p className="text-secondary" role="status">Carregando…</p>;
    if (!erro) return null;

    return (
        <div className="alert alert-danger d-flex align-items-center justify-content-between gap-3" role="alert">
            <span>{erro}</span>
            <button className="btn btn-sm btn-outline-danger" type="button" onClick={repetir}>Tentar novamente</button>
        </div>
    );
}
