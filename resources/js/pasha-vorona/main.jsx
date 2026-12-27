import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import App from './App';
import '../../css/pasha-vorona.css';

const root = document.getElementById('pasha-vorona');

if (root) {
    createRoot(root).render(
        <StrictMode>
            <App />
        </StrictMode>,
    );
}
