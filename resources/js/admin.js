import Alpine from 'alpinejs';
import 'trix';
import 'trix/dist/trix.css';

// Files inside the editor are not accepted: images go through the validated upload fields.
document.addEventListener('trix-file-accept', (e) => e.preventDefault());

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('submit', (e) => {
    const message = e.target.dataset.confirm;
    if (message && !window.confirm(message)) e.preventDefault();
});
