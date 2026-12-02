import { notifications } from './notifications';

const FALLBACK_MESSAGES = {
    401: 'Your session has expired. Please log in again.',
    403: 'You do not have permission to do this.',
    404: 'The record was not found. It may have been deleted.',
    413: 'The upload is too large. Please choose a smaller file.',
    419: 'Your session has expired. Refresh the page and try again.',
    429: 'Too many requests. Please wait a moment and try again.',
};

const notifyError = (message) => notifications({ status: 'error', message });

// Accepts an axios response, axios error.response, or the object getData() returns on failure
export const responseParse = (response, showSuccessMessage = true) => {
    if (!response) {
        notifyError('Could not reach the server. Check your connection and try again.');
        return;
    }

    const status = response.status ?? response.code;
    const data = response.data || {};

    if (status >= 200 && status < 300) {
        if (showSuccessMessage && data.message) {
            notifications({ status: 'success', message: data.message });
        }
        return;
    }

    if ((status === 422 || status === 429) && data.errors) {
        Object.values(data.errors).forEach(errors => notifyError(Array.isArray(errors) ? errors[0] : errors));
        return;
    }

    notifyError(data.message || response.message || FALLBACK_MESSAGES[status] || 'Something went wrong. Please try again.');
};
