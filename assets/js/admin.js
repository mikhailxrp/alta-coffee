import { initAdminCampaignSend } from './modules/admin-campaign-send.js';
import { initAdminConfirm } from './modules/admin-confirm.js';
import { initAdminFlash } from './modules/admin-flash.js';
import { initAdminLiveDashboard } from './modules/admin-live-dashboard.js';
import { initAdminLiveOrders } from './modules/admin-live-orders.js';
import { initAdminSort } from './modules/admin-sort.js';

document.addEventListener('DOMContentLoaded', () => {
    initAdminFlash();
    initAdminConfirm();
    initAdminSort();
    initAdminLiveDashboard();
    initAdminLiveOrders();
    initAdminCampaignSend();
});
