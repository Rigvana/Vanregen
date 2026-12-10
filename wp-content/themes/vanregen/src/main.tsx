import React from 'react';
import { createRoot } from 'react-dom/client';
import App from './App';
import './style.css';

const mount = document.getElementById('vanregen-root');

if (mount) {
  createRoot(mount).render(
    <React.StrictMode>
      {window.vanRegenConfigError
        ? <div role="alert" className="content-state"><p>{window.vanRegenConfigError}</p><button type="button" onClick={() => window.location.reload()}>Retry</button></div>
        : <App />}
    </React.StrictMode>,
  );
}
