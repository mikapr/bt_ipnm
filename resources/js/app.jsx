import React from 'react';
import { createRoot } from 'react-dom/client';
import 'bootstrap/dist/css/bootstrap.min.css';
import '../css/app.css';
import App from './Root.jsx';

createRoot(document.getElementById('app')).render(<App />);
