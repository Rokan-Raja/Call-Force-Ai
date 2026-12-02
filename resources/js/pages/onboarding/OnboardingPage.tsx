import { Head, Link, router } from '@inertiajs/react';
import axios from 'axios';
import { ArrowLeft, ArrowRight, Check, LoaderCircle } from 'lucide-react';
import { useState } from 'react';

import { FeedbackMessage } from '@/components/feedback/FeedbackMessage';
import { Button } from '@/components/ui/button';
import { clientRoutes } from '@/constants/client-routes';
import { submitOnboarding } from '@/pages/auth/auth-service';
import { ApiRequestError } from '@/services/response';

interface OnboardingValues {
    contact_phone: string;
    country: string;
    timezone: string;
    organization_name: string;
    company_size: string;
    use_case: string;
}

const fieldClass =
    'mt-2 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white outline-none focus:border-blue-500';
const labelClass = 'text-sm font-medium text-slate-300';

const countries: Array<{ code: string; name: string }> = [
    { code: 'US', name: 'United States' },
    { code: 'GB', name: 'United Kingdom' },
    { code: 'CA', name: 'Canada' },
    { code: 'AU', name: 'Australia' },
    { code: 'IN', name: 'India' },
    { code: 'DE', name: 'Germany' },
    { code: 'FR', name: 'France' },
    { code: 'SG', name: 'Singapore' },
    { code: 'AE', name: 'United Arab Emirates' },
    { code: 'PH', name: 'Philippines' },
    { code: 'PK', name: 'Pakistan' },
    { code: 'BD', name: 'Bangladesh' },
    { code: 'LK', name: 'Sri Lanka' },
    { code: 'ZA', name: 'South Africa' },
    { code: 'NG', name: 'Nigeria' },
    { code: 'KE', name: 'Kenya' },
    { code: 'MY', name: 'Malaysia' },
    { code: 'ID', name: 'Indonesia' },
    { code: 'BR', name: 'Brazil' },
    { code: 'MX', name: 'Mexico' },
    { code: 'ES', name: 'Spain' },
    { code: 'IT', name: 'Italy' },
    { code: 'NL', name: 'Netherlands' },
    { code: 'SE', name: 'Sweden' },
    { code: 'NZ', name: 'New Zealand' },
];

const timezones = [
    'UTC',
    'America/New_York',
    'America/Chicago',
    'America/Denver',
    'America/Los_Angeles',
    'America/Toronto',
    'America/Sao_Paulo',
    'Europe/London',
    'Europe/Paris',
    'Europe/Berlin',
    'Europe/Madrid',
    'Asia/Dubai',
    'Asia/Kolkata',
    'Asia/Karachi',
    'Asia/Dhaka',
    'Asia/Colombo',
    'Asia/Singapore',
    'Asia/Manila',
    'Asia/Jakarta',
    'Asia/Tokyo',
    'Australia/Sydney',
    'Africa/Johannesburg',
    'Africa/Lagos',
    'Africa/Nairobi',
];

const companySizes = ['1-10', '11-50', '51-200', '201-500', '500+'];
const useCases: Array<{ value: string; label: string }> = [
    { value: 'sales', label: 'Sales & lead qualification' },
    { value: 'support', label: 'Customer support' },
    { value: 'reminders', label: 'Appointments & reminders' },
    { value: 'research', label: 'Research & surveys' },
    { value: 'other', label: 'Other' },
];

const steps = ['Contact', 'Organization', 'Review'];

export default function OnboardingPage() {
    const [step, setStep] = useState(0);
    const [values, setValues] = useState<OnboardingValues>({
        contact_phone: '',
        country: '',
        timezone: '',
        organization_name: '',
        company_size: '',
        use_case: '',
    });
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    function update<K extends keyof OnboardingValues>(key: K, value: OnboardingValues[K]) {
        setValues((current) => ({ ...current, [key]: value }));
    }

    function validateStep(index: number): string | null {
        if (index === 0) {
            if (!/^\+[1-9]\d{1,14}$/.test(values.contact_phone)) {
                return 'Enter your phone number in E.164 format, for example +14155550123.';
            }
            if (values.country.length !== 2) {
                return 'Select your country.';
            }
        }
        if (index === 1) {
            if (!values.organization_name.trim()) {
                return 'Enter your organization name.';
            }
            if (!values.timezone) {
                return 'Select your timezone.';
            }
            if (!companySizes.includes(values.company_size)) {
                return 'Select your company size.';
            }
            if (!useCases.some((useCase) => useCase.value === values.use_case)) {
                return 'Select what you will use Call Force AI for.';
            }
        }
        return null;
    }

    async function next() {
        const message = validateStep(step);
        if (message) {
            setError(message);
            return;
        }

        setError(null);
        setStep((current) => Math.min(current + 1, steps.length - 1));
    }

    function back() {
        setError(null);
        setStep((current) => Math.max(current - 1, 0));
    }

    async function submit() {
        for (let index = 0; index < steps.length; index += 1) {
            const message = validateStep(index);
            if (message) {
                setStep(index);
                setError(message);
                return;
            }
        }

        setBusy(true);
        setError(null);

        try {
            await submitOnboarding(values);
            window.location.assign(clientRoutes.dashboard);
        } catch (requestError: unknown) {
            setError(requestError instanceof ApiRequestError ? requestError.message : 'Unable to finish onboarding. Please try again.');
            setBusy(false);
        }
    }

    return (
        <>
            <Head title="Finish onboarding" />
            <main className="flex min-h-screen items-start justify-center bg-slate-950 px-4 py-10 text-slate-100 sm:py-16">
                <div className="w-full max-w-2xl">
                    <div className="mb-8 flex items-center gap-3">
                        {steps.map((label, index) => {
                            const state = index === step ? 'current' : index < step ? 'done' : 'upcoming';
                            return (
                                <div key={label} className="flex flex-1 items-center gap-2">
                                    <span
                                        className={`flex size-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold ${
                                            state === 'current'
                                                ? 'bg-blue-500 text-white'
                                                : state === 'done'
                                                  ? 'bg-emerald-500 text-white'
                                                  : 'bg-slate-800 text-slate-400'
                                        }`}
                                    >
                                        {state === 'done' ? <Check className="size-4" /> : index + 1}
                                    </span>
                                    <span className={`text-xs font-medium ${state === 'upcoming' ? 'text-slate-500' : 'text-slate-200'}`}>{label}</span>
                                </div>
                            );
                        })}
                    </div>

                    <section className="rounded-2xl border border-slate-800 bg-slate-900/70 p-6 shadow-xl sm:p-8">
                        <h1 className="text-xl font-semibold text-white">
                            {step === 0 ? 'How can we reach you?' : step === 1 ? 'Tell us about your organization' : 'Review your details'}
                        </h1>
                        <p className="mt-2 text-sm text-slate-400">
                            {step === 0
                                ? 'We use this only to contact you about your account.'
                                : step === 1
                                  ? 'This provisions your workspace and wallet.'
                                  : 'Confirm everything looks correct before finishing.'}
                        </p>

                        {error && (
                            <div className="mt-5">
                                <FeedbackMessage tone="error">{error}</FeedbackMessage>
                            </div>
                        )}

                        <div className="mt-6 space-y-5">
                            {step === 0 && (
                                <>
                                    <label className={labelClass}>
                                        Phone number
                                        <input
                                            className={fieldClass}
                                            placeholder="+14155550123"
                                            value={values.contact_phone}
                                            onChange={(event) => update('contact_phone', event.target.value)}
                                        />
                                        <span className="mt-1 block text-xs text-slate-500">Include the country code, e.g. +1 415 555 0123.</span>
                                    </label>
                                    <label className={labelClass}>
                                        Country
                                        <select className={fieldClass} value={values.country} onChange={(event) => update('country', event.target.value)}>
                                            <option value="">Select your country</option>
                                            {countries.map((country) => (
                                                <option key={country.code} value={country.code}>
                                                    {country.name}
                                                </option>
                                            ))}
                                        </select>
                                    </label>
                                </>
                            )}

                            {step === 1 && (
                                <>
                                    <label className={labelClass}>
                                        Organization name
                                        <input
                                            className={fieldClass}
                                            maxLength={255}
                                            placeholder="Acme Inc."
                                            value={values.organization_name}
                                            onChange={(event) => update('organization_name', event.target.value)}
                                        />
                                    </label>
                                    <label className={labelClass}>
                                        Timezone
                                        <select className={fieldClass} value={values.timezone} onChange={(event) => update('timezone', event.target.value)}>
                                            <option value="">Select your timezone</option>
                                            {timezones.map((timezone) => (
                                                <option key={timezone} value={timezone}>
                                                    {timezone}
                                                </option>
                                            ))}
                                        </select>
                                    </label>
                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <label className={labelClass}>
                                            Company size
                                            <select
                                                className={fieldClass}
                                                value={values.company_size}
                                                onChange={(event) => update('company_size', event.target.value)}
                                            >
                                                <option value="">Select size</option>
                                                {companySizes.map((size) => (
                                                    <option key={size} value={size}>
                                                        {size} employees
                                                    </option>
                                                ))}
                                            </select>
                                        </label>
                                        <label className={labelClass}>
                                            Primary use case
                                            <select className={fieldClass} value={values.use_case} onChange={(event) => update('use_case', event.target.value)}>
                                                <option value="">Select use case</option>
                                                {useCases.map((useCase) => (
                                                    <option key={useCase.value} value={useCase.value}>
                                                        {useCase.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </label>
                                    </div>
                                </>
                            )}

                            {step === 2 && (
                                <dl className="divide-y divide-slate-800 rounded-xl border border-slate-800">
                                    {[
                                        { label: 'Phone', value: values.contact_phone },
                                        { label: 'Country', value: countries.find((country) => country.code === values.country)?.name ?? values.country },
                                        { label: 'Organization', value: values.organization_name },
                                        { label: 'Timezone', value: values.timezone },
                                        { label: 'Company size', value: `${values.company_size} employees` },
                                        {
                                            label: 'Use case',
                                            value: useCases.find((useCase) => useCase.value === values.use_case)?.label ?? values.use_case,
                                        },
                                    ].map((row) => (
                                        <div key={row.label} className="flex items-center justify-between px-4 py-3 text-sm">
                                            <dt className="text-slate-400">{row.label}</dt>
                                            <dd className="font-medium text-white">{row.value || '—'}</dd>
                                        </div>
                                    ))}
                                </dl>
                            )}
                        </div>

                        <div className="mt-8 flex items-center justify-between">
                            {step > 0 ? (
                                <Button variant="ghost" disabled={busy} onClick={back}>
                                    <ArrowLeft />
                                    Back
                                </Button>
                            ) : (
                                <Link href={clientRoutes.home} className="text-sm text-slate-400 hover:text-white">
                                    Save &amp; exit
                                </Link>
                            )}

                            {step < steps.length - 1 ? (
                                <Button onClick={next}>
                                    Continue
                                    <ArrowRight />
                                </Button>
                            ) : (
                                <Button disabled={busy} onClick={submit}>
                                    {busy && <LoaderCircle className="animate-spin" />}
                                    {busy ? 'Finishing…' : 'Finish setup'}
                                </Button>
                            )}
                        </div>
                    </section>
                </div>
            </main>
        </>
    );
}