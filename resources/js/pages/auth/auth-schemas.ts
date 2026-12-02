import { z } from 'zod';

const emailField = z.string().min(1, 'Enter your email address.').email('Enter a valid email address.');

export const loginSchema = z.object({
    email: emailField,
    password: z.string().min(1, 'Enter your password.').max(64),
});

export const signupSchema = z
    .object({
        name: z
            .string()
            .min(2, 'Enter your full name.')
            .max(255)
            .refine((value) => !/[<>]/.test(value), 'The name must not contain angle brackets.'),
        email: emailField,
        password: z
            .string()
            .min(8, 'Use at least 8 characters.')
            .max(64)
            .regex(/[A-Za-z]/, 'Include at least one letter.')
            .regex(/\d/, 'Include at least one number.'),
        password_confirmation: z.string().min(1, 'Confirm your password.'),
    })
    .refine((data) => data.password === data.password_confirmation, {
        message: 'Passwords do not match.',
        path: ['password_confirmation'],
    });

export type LoginValues = z.infer<typeof loginSchema>;
export type SignupValues = z.infer<typeof signupSchema>;