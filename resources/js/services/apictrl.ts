import axios, { type AxiosRequestConfig, type AxiosResponse } from 'axios';

import { ApiRequestError, type ApiResponse, type ApiSuccessResponse, isApiErrorResponse } from '@/services/response';

const http = axios.create({
    baseURL: '/api/v1',
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

async function send<TData>(request: Promise<AxiosResponse<ApiResponse<TData>>>): Promise<ApiSuccessResponse<TData>> {
    try {
        const response = await request;

        if (response.data.error) {
            throw new ApiRequestError(response.data.message, response.data.data, response.status);
        }

        return response.data;
    } catch (error: unknown) {
        if (error instanceof ApiRequestError) {
            throw error;
        }

        if (axios.isAxiosError<ApiResponse<unknown>>(error) && error.response) {
            const response = error.response;

            if (isApiErrorResponse(response.data)) {
                throw new ApiRequestError(response.data.message, response.data.data, response.status);
            }
        }

        throw error;
    }
}

export const apiClient = {
    get<TData>(url: string, config?: AxiosRequestConfig) {
        return send(http.get<ApiResponse<TData>>(url, config));
    },

    post<TData, TBody = unknown>(url: string, body?: TBody, config?: AxiosRequestConfig) {
        return send(http.post<ApiResponse<TData>>(url, body, config));
    },
};
