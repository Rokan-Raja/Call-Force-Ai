import axios from 'axios';
import type { AxiosError } from 'axios';

import { ApiRequestError, toApiRequestError } from '@/services/response';

const TOKEN_KEY = 'cf_auth_token';

export const tokenStore = {
    get: (): string | null => localStorage.getItem(TOKEN_KEY),
    set: (token: string): void => localStorage.setItem(TOKEN_KEY, token),
    clear: (): void => localStorage.removeItem(TOKEN_KEY),
};

export const apiClient = axios.create({
    baseURL: '/api/v1',
    headers: { Accept: 'application/json' },
    withXSRFToken: true,
});

apiClient.interceptors.request.use((config) => {
    const token = tokenStore.get();

    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }

    return config;
});

apiClient.interceptors.response.use(
    (response) => {
        const payload = response.data;

        if (payload && typeof payload === 'object' && 'error' in payload && 'data' in payload && 'message' in payload) {
            response.data = (payload as { data: typeof response.data }).data;
        }

        return response;
    },
    (error: AxiosError) => {
        if (error.response?.status === 401) {
            tokenStore.clear();

            if (window.location.pathname !== '/login') {
                window.location.assign('/login');
            }
        }

        return Promise.reject(toApiRequestError(error));
    },
);

export { ApiRequestError };