import axios, { type AxiosRequestConfig, type AxiosResponse } from 'axios';
import { type FieldPath, type FieldValues, type UseFormSetError } from 'react-hook-form';

export interface ApiSuccessResponse<TData> {
    message: string;
    data: TData;
    error: false;
}

export interface ApiErrorResponse {
    message: string;
    data: unknown;
    error: true;
}

export type ApiResponse<TData> = ApiSuccessResponse<TData> | ApiErrorResponse;

function isApiErrorResponse(value: unknown): value is ApiErrorResponse {
    return (
        typeof value === 'object' &&
        value !== null &&
        'message' in value &&
        typeof value.message === 'string' &&
        'data' in value &&
        'error' in value &&
        value.error === true
    );
}

export class ApiRequestError extends Error {
    constructor(
        message: string,
        readonly data: unknown,
        readonly status: number,
    ) {
        super(message);
        this.name = 'ApiRequestError';
    }
}

const http = axios.create({
    baseURL: '/api/v1',
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

async function send<TData>(request: Promise<AxiosResponse<ApiResponse<TData>>>): Promise<ApiResponse<TData>> {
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

        if (axios.isAxiosError<ApiErrorResponse>(error) && error.response && isApiErrorResponse(error.response.data)) {
            throw new ApiRequestError(error.response.data.message, error.response.data.data, error.response.status);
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

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function isStringArray(value: unknown): value is string[] {
    return Array.isArray(value) && value.length > 0 && value.every((message: unknown) => typeof message === 'string');
}

export function getApiValidationErrors(data: unknown): Record<string, string[]> | null {
    if (!isRecord(data)) {
        return null;
    }

    const errors: Record<string, string[]> = {};

    for (const [field, messages] of Object.entries(data)) {
        if (!isStringArray(messages)) {
            return null;
        }

        errors[field] = messages;
    }

    return Object.keys(errors).length > 0 ? errors : null;
}

export function applyApiValidationErrors<TFieldValues extends FieldValues>(data: unknown, setError: UseFormSetError<TFieldValues>): boolean {
    const errors = getApiValidationErrors(data);

    if (!errors) {
        return false;
    }

    for (const [field, messages] of Object.entries(errors)) {
        setError(field as FieldPath<TFieldValues>, {
            type: 'server',
            message: messages[0],
        });
    }

    return true;
}
