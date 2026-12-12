import { useId } from 'react';

export default function FiltroPeriodo({ inicio = '', fim = '' }: { inicio?: string; fim?: string }) {
    const id = useId();

    return (
        <>
            <div>
                <label className="form-label" htmlFor={`${id}-inicio`}>Compras a partir de</label>
                <input className="form-control" id={`${id}-inicio`} name="data_inicio" type="date" defaultValue={inicio} />
            </div>
            <div>
                <label className="form-label" htmlFor={`${id}-fim`}>Compras até</label>
                <input className="form-control" id={`${id}-fim`} name="data_fim" type="date" defaultValue={fim} />
            </div>
        </>
    );
}
