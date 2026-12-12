import axios from 'axios';

const requisicoes = axios.create({
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

requisicoes.interceptors.response.use(undefined, (erro: unknown) => {
    if (axios.isAxiosError(erro) && [401, 419].includes(erro.response?.status ?? 0)) {
        window.location.assign('/entrar');
    }

    return Promise.reject(erro);
});

export default requisicoes;
