import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import App from './App';
import '../../css/flappy-bird.css';

const root = document.getElementById('flappy-bird');

if (root) {
    createRoot(root).render(
        <StrictMode>
            <App />
        </StrictMode>,
    );
}
