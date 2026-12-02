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

export function isApiErrorResponse(value: unknown): value is ApiErrorResponse {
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
