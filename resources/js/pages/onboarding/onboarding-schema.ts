import { z } from 'zod';

const phoneField = z
    .string()
    .min(1, 'Enter your phone number.')
    .max(16, 'The phone number is too long.')
    .regex(/^\+[1-9]\d{1,14}$/, 'Enter the phone number in E.164 format, e.g. +14155550123.');

export const onboardingContactSchema = z.object({
    contact_phone: phoneField,
    country: z.string().regex(/^[A-Z]{2}$/, 'Select your country.'),
});

export const onboardingOrganizationSchema = z.object({
    organization_name: z
        .string()
        .min(2, 'Enter your organization name.')
        .max(255)
        .refine((value) => !/[<>]/.test(value), 'The organization name must not contain angle brackets.'),
    timezone: z.string().min(1, 'Select your timezone.'),
    company_size: z.enum(['1-10', '11-50', '51-200', '201-500', '500+'], 'Select your company size.'),
    use_case: z.enum(['sales', 'support', 'reminders', 'research', 'other'], 'Select your primary use case.'),
});

export const onboardingSchema = onboardingContactSchema.merge(onboardingOrganizationSchema);

export type OnboardingValues = z.infer<typeof onboardingSchema>;