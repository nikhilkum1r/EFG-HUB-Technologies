import api from './api.js';

/** The signed-in customer's deposits (docs/api/deposits.md). */
export default {
    overview() {
        return api.get('/api/v1/deposits');
    },
    declare(amount, paidOn, receipt) {
        const body = new FormData();
        body.append('amount', amount);
        body.append('paid_on', paidOn);

        if (receipt) {
            body.append('receipt', receipt);
        }

        return api.post('/api/v1/deposits', body);
    },
};
