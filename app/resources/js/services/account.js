import api from './api.js';

/** The browser's time zone, so "a day" in filters and statements means the customer's day. */
const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;

/** The signed-in customer's account, notifications and profile (docs/api/account.md). */
export default {
    overview() {
        return api.get('/api/v1/account/overview');
    },
    transactions({ type, from, to, page }) {
        return api.get('/api/v1/transactions', { params: { type: type || undefined, from: from || undefined, to: to || undefined, page, timezone } });
    },
    statement(from, to) {
        return api.get('/api/v1/statements', { params: { from, to, timezone }, responseType: 'blob' });
    },
    notifications() {
        return api.get('/api/v1/notifications');
    },
    markRead(id) {
        return api.post(id ? `/api/v1/notifications/${id}/read` : '/api/v1/notifications/read');
    },
    profile() {
        return api.get('/api/v1/profile');
    },
    saveProfile(details) {
        return api.put('/api/v1/profile', details);
    },
    changePassword(passwords) {
        return api.put('/api/v1/profile/password', passwords);
    },
};
