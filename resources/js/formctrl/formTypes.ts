import type { FieldValues } from 'react-hook-form';

export type FormValues = FieldValues;
export type ServerValidationErrors = Record<string, string[]>;

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function isStringArray(value: unknown): value is string[] {
    return Array.isArray(value) && value.length > 0 && value.every((message: unknown) => typeof message === 'string');
}

export function getServerValidationErrors(data: unknown): ServerValidationErrors | null {
    if (!isRecord(data)) {
        return null;
    }

    const errors: ServerValidationErrors = {};

    for (const [field, messages] of Object.entries(data)) {
        if (!isStringArray(messages)) {
            return null;
        }

        errors[field] = messages;
    }

    return Object.keys(errors).length > 0 ? errors : null;
}
