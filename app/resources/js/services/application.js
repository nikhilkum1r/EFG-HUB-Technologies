import api from './api.js';

/** The signed-in customer's account application (docs/api/applications.md). */
export default {
    current() {
        return api.get('/api/v1/applications/current');
    },
    startUrl: '/api/v1/applications',
    stepUrl: (id, step) => `/api/v1/applications/${id}/steps/${step}`,
    submitUrl: (id) => `/api/v1/applications/${id}/submit`,
    uploadDocument(id, documentType, file, onUploadProgress, capturedLive = false) {
        const body = new FormData();
        body.append('document_type', documentType);
        body.append('file', file);

        if (capturedLive) {
            body.append('captured_live', '1');
        }

        return api.post(`/api/v1/applications/${id}/documents`, body, { onUploadProgress });
    },
    sendSelfieLink(id) {
        return api.post(`/api/v1/applications/${id}/selfie-link`);
    },
    selfieLinkStatus(token) {
        return api.get(`/api/v1/selfie-links/${token}`);
    },
    uploadSelfieThroughLink(token, file) {
        const body = new FormData();
        body.append('file', file);
        body.append('captured_live', '1');

        return api.post(`/api/v1/selfie-links/${token}`, body);
    },
    deleteDocument(id, documentId) {
        return api.delete(`/api/v1/applications/${id}/documents/${documentId}`);
    },
    documentUrl: (id, documentId) => `/api/v1/applications/${id}/documents/${documentId}`,
    signedCopyUrl: (id) => `/api/v1/applications/${id}/signed-copy`,
    agreement(id) {
        return api.get(`/api/v1/applications/${id}/agreement`);
    },
};
