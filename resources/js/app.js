// Import Axios dan setup CSRF token
import './bootstrap';

// CSS & Font Awesome
import '../css/app.css';
import '@fortawesome/fontawesome-free/css/all.min.css';

// Libraries
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import Swal from 'sweetalert2';

// Assign to window object
window.Alpine = Alpine;
window.Chart = Chart;
window.Swal = Swal;

// Start Alpine
Alpine.start();
    