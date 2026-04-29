import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// --- TAMBAHKAN KODE DI BAWAH INI ---
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: 'utpcdwzn1ec4pdqmbtlf', // <--- PASTIKAN INI SAMA DENGAN REVERB_APP_KEY DI .ENV BRO
    wsHost: '192.168.99.246', // <--- IP LAPTOP BRO
    wsPort: 8080,
    forceTLS: false,
    disableStats: true,
    enabledTransports: ['ws'], // Paksa pakai WS (bukan WSS) karena kita jalan di HTTP lokal
});
