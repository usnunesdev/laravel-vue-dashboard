import { createApp } from 'vue';
import FinanceDashboard from './pages/FinanceDashboard.vue';

const element = document.getElementById('finance-dashboard');

if (element) {
    createApp(FinanceDashboard, { userName: element.dataset.userName }).mount(element);
}
