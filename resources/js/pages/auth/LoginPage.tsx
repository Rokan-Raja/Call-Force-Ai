import { Head, Link, router } from '@inertiajs/react';
import axios from 'axios';
import { LoaderCircle } from 'lucide-react';

import { FeedbackMessage } from '@/components/feedback/FeedbackMessage';
import { Button } from '@/components/ui/button';
import { loginClient } from '@/pages/auth/auth-service';
import { useFormController } from '@/formctrl/useFormController';
import { ApiRequestError } from '@/services/response';

interface LoginFields {
    email: string;
    password: string;
}

export default function LoginPage() {
    const form = useFormController<LoginFields>();
    const emailError = form.formState.errors.email?.message;
    const passwordError = form.formState.errors.password?.message;
    const serverError = form.formState.errors.root?.server?.message;

    const submit = form.handleSubmit(async (credentials) => {
        try {
            await loginClient(credentials);
            router.visit('/app');
        } catch (error: unknown) {
            if (error instanceof ApiRequestError) {
                if (!form.applyServerErrors(error.data)) {
                    form.setError('root.server', { type: 'server', message: error.message });
                }

                return;
            }

            if (axios.isAxiosError(error)) {
                form.setError('root.server', {
                    type: 'server',
                    message: 'Unable to sign in. Please check your connection and try again.',
                });

                return;
            }

            throw error;
        }
    });

    return (
        <>
            <Head title="Client sign in" />
            <main className="flex min-h-screen items-center justify-center bg-slate-950 px-4 py-12 text-slate-100">
                <section className="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900/70 p-6 shadow-xl sm:p-8">
                    <div className="mb-8">
                        <p className="text-sm font-medium text-blue-400">Call Force AI</p>
                        <h1 className="mt-2 text-2xl font-semibold text-white">Sign in to your account</h1>
                        <p className="mt-2 text-sm text-slate-400">Access your organization dashboard and wallet.</p>
                    </div>

                    {serverError && (
                        <div className="mb-5">
                            <FeedbackMessage tone="error">{serverError}</FeedbackMessage>
                        </div>
                    )}

                    <form className="space-y-5" onSubmit={submit} noValidate>
                        <div>
                            <label className="mb-2 block text-sm font-medium text-slate-200" htmlFor="email">
                                Email address
                            </label>
                            <input
                                autoComplete="username"
                                className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white transition outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30"
                                id="email"
                                type="email"
                                aria-invalid={Boolean(emailError)}
                                aria-describedby={emailError ? 'email-error' : undefined}
                                {...form.register('email', {
                                    required: 'Enter your email address.',
                                    pattern: {
                                        value: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
                                        message: 'Enter a valid email address.',
                                    },
                                })}
                            />
                            {emailError && (
                                <p className="mt-2 text-sm text-red-300" id="email-error">
                                    {emailError}
                                </p>
                            )}
                        </div>

                        <div>
                            <label className="mb-2 block text-sm font-medium text-slate-200" htmlFor="password">
                                Password
                            </label>
                            <input
                                autoComplete="current-password"
                                className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white transition outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30"
                                id="password"
                                type="password"
                                aria-invalid={Boolean(passwordError)}
                                aria-describedby={passwordError ? 'password-error' : undefined}
                                {...form.register('password', { required: 'Enter your password.' })}
                            />
                            {passwordError && (
                                <p className="mt-2 text-sm text-red-300" id="password-error">
                                    {passwordError}
                                </p>
                            )}
                        </div>

                        <Button className="w-full" disabled={form.formState.isSubmitting} type="submit">
                            {form.formState.isSubmitting && <LoaderCircle aria-hidden="true" className="size-4 animate-spin" />}
                            {form.formState.isSubmitting ? 'Signing in…' : 'Sign in'}
                        </Button>
                    </form>

                    <p className="mt-6 text-center text-xs text-slate-500">
                        Need an account?{' '}
                        <Link href="/signup" className="text-blue-300 hover:text-blue-200">
                            Create one
                        </Link>
                    </p>
                </section>
            </main>
        </>
    );
}
