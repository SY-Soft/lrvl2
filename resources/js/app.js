
import 'bootstrap';
import 'bootstrap-icons/font/bootstrap-icons.css';

import { Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm';

async function startApplication() {
    // Echo нужен только в локальном Docker.
    if (window.enableEcho) {
        await import('./echo');
    }

    // Запускаем Livewire только после инициализации Echo.
    Livewire.start();
}

startApplication();
