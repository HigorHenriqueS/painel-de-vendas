import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import 'bootstrap/dist/css/bootstrap.min.css';
import '../sass/app.scss';
import Roteador from './router';

createRoot(document.getElementById('app')!).render(
    <StrictMode>
        <Roteador />
    </StrictMode>,
);
