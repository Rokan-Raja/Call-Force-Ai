import { standardSchemaResolver } from '@hookform/resolvers/standard-schema';
import { useCallback } from 'react';
import { type FieldPath, type FieldValues, type UseFormProps, useForm } from 'react-hook-form';

import { getServerValidationErrors } from '@/formctrl/formTypes';

type FormSchema = Parameters<typeof standardSchemaResolver>[0];

export function useFormController<TFieldValues extends FieldValues>(
    schema: FormSchema,
    options?: Omit<UseFormProps<TFieldValues>, 'resolver'>,
) {
    const form = useForm<TFieldValues>({
        ...options,
        resolver: standardSchemaResolver(schema) as UseFormProps<TFieldValues>['resolver'],
    });

    const applyServerErrors = useCallback(
        (data: unknown): boolean => {
            const errors = getServerValidationErrors(data);

            if (!errors) {
                return false;
            }

            for (const [field, messages] of Object.entries(errors)) {
                form.setError(field as FieldPath<TFieldValues>, {
                    type: 'server',
                    message: messages[0],
                });
            }

            return true;
        },
        [form.setError],
    );

    return {
        ...form,
        applyServerErrors,
    };
}