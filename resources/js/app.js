import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

const savedScrollPosition = sessionStorage.getItem('kinetic:scroll-position');
if (savedScrollPosition) {
    sessionStorage.removeItem('kinetic:scroll-position');
    const position = JSON.parse(savedScrollPosition);
    window.addEventListener('pageshow', () => {
        requestAnimationFrame(() => window.scrollTo(position.x, position.y));
    }, { once: true });
}

document.addEventListener('submit', event => {
    const form = event.target;
    if (form instanceof HTMLFormElement && (!form.target || form.target === '_self')) {
        sessionStorage.setItem('kinetic:scroll-position', JSON.stringify({
            x: window.scrollX,
            y: window.scrollY,
        }));
    }
}, true);

Alpine.start();
