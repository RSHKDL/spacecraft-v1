import htmx from 'htmx.org';
import 'bootstrap';
import './js/components/Drawer.js';

// Symfony answers an invalid form with 422. We swap it so the errors show.
htmx.config.responseHandling = [
    { code: '422', swap: true },
    ...htmx.config.responseHandling,
];
