import { initAdminCampaignSend } from './modules/admin-campaign-send.js';
import { initAdminConfirm } from './modules/admin-confirm.js';
import { initAdminLiveDashboard } from './modules/admin-live-dashboard.js';
import { initAdminLiveOrders } from './modules/admin-live-orders.js';
import { initAdminSort } from './modules/admin-sort.js';

document.addEventListener('DOMContentLoaded', () => {
    initAdminConfirm();
    initAdminSort();
    initAdminLiveDashboard();
    initAdminLiveOrders();
    initAdminCampaignSend();
});
