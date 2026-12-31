import { defineStore } from 'pinia';
import AccountService from '../services/account.js';

/** The notification centre; shared so the unread number in the menu follows the list. */
export const useNotificationStore = defineStore('notification', {
    state: () => ({
        unread: 0,
        items: null,
    }),

    actions: {
        apply(response) {
            this.unread = response.data.data.unread;
            this.items = response.data.data.notifications;
        },
        async load() {
            this.apply(await AccountService.notifications());
        },
        async markRead(id) {
            this.apply(await AccountService.markRead(id));
        },
        clear() {
            this.unread = 0;
            this.items = null;
        },
    },
});
