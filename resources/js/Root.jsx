import React from 'react';
import Admin from './Admin.jsx';
import PublicCalendar from './PublicCalendar.jsx';
import Client from './Client.jsx';

export default function App() {
    const path = window.location.pathname;
    if (path.startsWith('/b/')) return <PublicCalendar slug={path.split('/')[2]} />;
    if (path === '/client') return <Client />;
    return <Admin />;
}
