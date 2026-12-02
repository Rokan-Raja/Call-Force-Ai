import { Head, Link, router } from '@inertiajs/react';
import axios from 'axios';
import { LoaderCircle, PhoneCall } from 'lucide-react';

import { FeedbackMessage } from '@/components/feedback/FeedbackMessage';
import { Button } from '@/components/ui/button';
import { clientRoutes } from '@/constants/client-routes';
import { registerClient } from '@/pages/auth/auth-service';
import { useFormController } from '@/formctrl/useFormController';
import { ApiRequestError } from '@/services/response';

interface SignupFields {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
}

const fieldClass =
    'w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white transition outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30';

export default function SignupPage() {
    const form = useFormController<SignupFields>();
    const serverError = form.formState.errors.root?.server?.message;

    const submit = form.handleSubmit(async (values) => {
        try {
            await registerClient(values);
            router.visit(clientRoutes.onboarding);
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
                    message: 'Unable to create your account. Please check your connection and try again.',
                });

                return;
            }

            throw error;
        }
    });

    return (
        <>
            <Head title="Create account" />
            <main className="flex min-h-screen items-center justify-center bg-slate-950 px-4 py-12 text-slate-100">
                <section className="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900/70 p-6 shadow-xl sm:p-8">
                    <div className="mb-8">
                        <Link href={clientRoutes.home} className="inline-flex items-center gap-2 text-sm font-medium text-blue-400">
                            <span className="flex size-8 items-center justify-center rounded-lg bg-blue-500 text-white">
                                <PhoneCall className="size-4" />
                            </span>
                            Call Force AI
                        </Link>
                        <h1 className="mt-5 text-2xl font-semibold text-white">Create your account</h1>
                        <p className="mt-2 text-sm text-slate-400">Just the basics for now. You will add organization details next.</p>
                    </div>

                    {serverError && (
                        <div className="mb-5">
                            <FeedbackMessage tone="error">{serverError}</FeedbackMessage>
                        </div>
                    )}

                    <form className="space-y-4" onSubmit={submit} noValidate>
                        <div>
                            <label className="mb-2 block text-sm font-medium text-slate-200" htmlFor="name">
                                Full name
                            </label>
                            <input
                                autoComplete="name"
                                className={fieldClass}
                                id="name"
                                aria-invalid={Boolean(form.formState.errors.name)}
                                {...form.register('name', { required: 'Enter your name.' })}
                            />
                            {form.formState.errors.name && (
                                <p className="mt-2 text-sm text-red-300">{form.formState.errors.name.message}</p>
                            )}
                        </div>

                        <div>
                            <label className="mb-2 block text-sm font-medium text-slate-200" htmlFor="email">
                                Email address
                            </label>
                            <input
                                autoComplete="username"
                                className={fieldClass}
                                id="email"
                                type="email"
                                aria-invalid={Boolean(form.formState.errors.email)}
                                {...form.register('email', {
                                    required: 'Enter your email address.',
                                    pattern: { value: /^[^\s@]+@[^\s@]+\.[^\s@]+$/, message: 'Enter a valid email address.' },
                                })}
                            />
                            {form.formState.errors.email && (
                                <p className="mt-2 text-sm text-red-300">{form.formState.errors.email.message}</p>
                            )}
                        </div>

                        <div>
                            <label className="mb-2 block text-sm font-medium text-slate-200" htmlFor="password">
                                Password
                            </label>
                            <input
                                autoComplete="new-password"
                                className={fieldClass}
                                id="password"
                                type="password"
                                aria-invalid={Boolean(form.formState.errors.password)}
                                {...form.register('password', { required: 'Enter a password.', minLength: { value: 8, message: 'Use at least 8 characters.' } })}
                            />
                            {form.formState.errors.password && (
                                <p className="mt-2 text-sm text-red-300">{form.formState.errors.password.message}</p>
                            )}
                        </div>

                        <div>
                            <label className="mb-2 block text-sm font-medium text-slate-200" htmlFor="password_confirmation">
                                Confirm password
                            </label>
                            <input
                                autoComplete="new-password"
                                className={fieldClass}
                                id="password_confirmation"
                                type="password"
                                aria-invalid={Boolean(form.formState.errors.password_confirmation)}
                                {...form.register('password_confirmation', { required: 'Confirm your password.' })}
                            />
                            {form.formState.errors.password_confirmation && (
                                <p className="mt-2 text-sm text-red-300">{form.formState.errors.password_confirmation.message}</p>
                            )}
                        </div>

                        <Button className="w-full" disabled={form.formState.isSubmitting} type="submit">
                            {form.formState.isSubmitting && <LoaderCircle aria-hidden="true" className="size-4 animate-spin" />}
                            {form.formState.isSubmitting ? 'Creating account…' : 'Create account'}
                        </Button>
                    </form>

                    <p className="mt-6 text-center text-xs text-slate-500">
                        Already have an account?{' '}
                        <Link href={clientRoutes.login} className="text-blue-300 hover:text-blue-200">
                            Log in
                        </Link>
                    </p>
                </section>
            </main>
        </>
    );
}