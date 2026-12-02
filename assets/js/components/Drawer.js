import { Offcanvas } from 'bootstrap';

// Any HTMX response swapped into the drawer body opens the drawer.
document.addEventListener('htmx:afterSwap', (event) => {
    if (event.detail.target.id !== 'drawer-content') {
        return;
    }

    Offcanvas.getOrCreateInstance(document.getElementById('drawer')).show();
});
