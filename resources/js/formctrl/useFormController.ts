import { useCallback } from 'react';
import { type FieldPath, type FieldValues, useForm } from 'react-hook-form';

import { getServerValidationErrors } from '@/formctrl/formTypes';

export function useFormController<TFieldValues extends FieldValues>() {
    const form = useForm<TFieldValues>();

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
