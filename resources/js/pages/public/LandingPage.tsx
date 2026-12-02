import { Head, Link } from '@inertiajs/react';
import { ArrowRight, BarChart3, Bot, Megaphone, PhoneCall, ShieldCheck, Wallet } from 'lucide-react';

import { PricingCard, type PricingPackage } from '@/components/marketing/PricingCard';
import { Section } from '@/components/marketing/Section';
import { Button } from '@/components/ui/button';
import { clientRoutes } from '@/constants/client-routes';
import PublicLayout from '@/layouts/PublicLayout';

interface LandingPageProps {
    packages: PricingPackage[];
    currency: string;
    stats: { organizations: number; agents: number; calls: number };
}

const features = [
    { icon: Bot, title: 'AI voice agents', body: 'Create inbound and outbound agents with voices, languages and call-transfer settings.' },
    { icon: Megaphone, title: 'Outbound campaigns', body: 'Upload contact lists, dial with a fake dialer and watch live progress per campaign.' },
    { icon: Wallet, title: 'Wallets & payments', body: 'Organizations buy credit packages through Stripe Checkout with idempotent webhooks.' },
    { icon: BarChart3, title: 'Finance ledger', body: 'Per-call cost, revenue and profit with organization margins and CSV exports.' },
];

const steps = [
    { title: 'Create your account', body: 'Sign up in seconds with just your name, email and password.' },
    { title: 'Finish onboarding', body: 'Tell us about your organization so we can provision your workspace.' },
    { title: 'Launch campaigns', body: 'Add agents, buy credits and start calling your contacts.' },
];

const faqs = [
    {
        q: 'What is Call Force AI?',
        a: 'A super-admin platform for running AI calling operations: organizations, agents, campaigns, wallets and finance in one place.',
    },
    {
        q: 'Do I need a credit card to start?',
        a: 'No. You can create an account and finish onboarding first, then buy a credit package when you are ready.',
    },
    {
        q: 'Is this real calling?',
        a: 'This is a demo platform. Campaigns use a fake dialer that randomly answers, declines, fails or goes unanswered.',
    },
];

export default function LandingPage({ packages, currency, stats }: LandingPageProps) {
    return (
        <PublicLayout active="home">
            <Head title="Call Force AI" />

            <section className="relative overflow-hidden">
                <div className="mx-auto grid w-full max-w-6xl items-center gap-12 px-5 py-20 sm:px-8 sm:py-28 lg:grid-cols-2">
                    <div>
                        <span className="inline-flex items-center gap-2 rounded-full border border-slate-700 bg-slate-900/60 px-3 py-1 text-xs text-slate-300">
                            <ShieldCheck className="size-3.5 text-blue-400" />
                            Demo platform · fake data
                        </span>
                        <h1 className="mt-6 text-4xl font-semibold tracking-tight text-white sm:text-5xl">The control room for AI calling</h1>
                        <p className="mt-5 max-w-xl text-lg leading-8 text-slate-400">
                            Call Force AI lets your team manage organizations, AI voice agents, outbound campaigns, wallets and per-call finance from
                            a single super-admin panel.
                        </p>
                        <div className="mt-8 flex flex-col gap-3 sm:flex-row">
                            <Button asChild size="lg">
                                <Link href={clientRoutes.signup}>
                                    Create free account
                                    <ArrowRight />
                                </Link>
                            </Button>
                            <Button asChild size="lg" variant="outline">
                                <Link href={clientRoutes.pricing}>View pricing</Link>
                            </Button>
                        </div>
                        <dl className="mt-10 grid grid-cols-3 gap-4 border-t border-slate-800 pt-6">
                            {[
                                { label: 'Organizations', value: stats.organizations },
                                { label: 'Active agents', value: stats.agents },
                                { label: 'Calls this month', value: stats.calls },
                            ].map((stat) => (
                                <div key={stat.label}>
                                    <dt className="text-xs text-slate-500">{stat.label}</dt>
                                    <dd className="mt-1 text-2xl font-semibold text-white">{stat.value.toLocaleString()}</dd>
                                </div>
                            ))}
                        </dl>
                    </div>

                    <div className="relative">
                        <div className="rounded-3xl border border-slate-800 bg-slate-900/60 p-5 shadow-2xl">
                            <div className="flex items-center gap-3 border-b border-slate-800 pb-4">
                                <span className="flex size-10 items-center justify-center rounded-xl bg-blue-500/10 text-blue-400">
                                    <PhoneCall className="size-5" />
                                </span>
                                <div>
                                    <p className="text-sm font-medium text-white">Live campaign</p>
                                    <p className="text-xs text-slate-500">Outbound · Agent “Reception”</p>
                                </div>
                            </div>
                            <div className="mt-4 space-y-3">
                                <div className="flex items-center justify-between text-sm">
                                    <span className="text-slate-300">Contact progress</span>
                                    <span className="text-slate-400">68%</span>
                                </div>
                                <div className="h-2 overflow-hidden rounded-full bg-slate-800">
                                    <div className="h-full w-2/3 rounded-full bg-blue-500" />
                                </div>
                                <div className="grid grid-cols-3 gap-3 pt-2 text-center text-xs">
                                    {[
                                        { label: 'Answered', value: 142 },
                                        { label: 'Declined', value: 18 },
                                        { label: 'Failed', value: 6 },
                                    ].map((item) => (
                                        <div key={item.label} className="rounded-lg border border-slate-800 bg-slate-950/60 py-3">
                                            <p className="text-lg font-semibold text-white">{item.value}</p>
                                            <p className="text-slate-500">{item.label}</p>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <Section eyebrow="Features" title="Everything your calling operation needs" align="center">
                <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {features.map((feature) => (
                        <div key={feature.title} className="rounded-2xl border border-slate-800 bg-slate-900/60 p-6">
                            <span className="flex size-11 items-center justify-center rounded-xl bg-blue-500/10 text-blue-400">
                                <feature.icon className="size-5" />
                            </span>
                            <h3 className="mt-4 font-semibold text-white">{feature.title}</h3>
                            <p className="mt-2 text-sm leading-6 text-slate-400">{feature.body}</p>
                        </div>
                    ))}
                </div>
            </Section>

            <Section eyebrow="How it works" title="Up and running in minutes" align="center">
                <div className="grid gap-5 sm:grid-cols-3">
                    {steps.map((step, index) => (
                        <div key={step.title} className="rounded-2xl border border-slate-800 bg-slate-900/60 p-6">
                            <span className="flex size-9 items-center justify-center rounded-full bg-blue-500 text-sm font-semibold text-white">
                                {index + 1}
                            </span>
                            <h3 className="mt-4 font-semibold text-white">{step.title}</h3>
                            <p className="mt-2 text-sm leading-6 text-slate-400">{step.body}</p>
                        </div>
                    ))}
                </div>
            </Section>

            {packages.length > 0 && (
                <Section
                    eyebrow="Pricing"
                    title="Simple credit packages"
                    description="Buy credits once and use them across agents and campaigns. No subscription required."
                    align="center"
                >
                    <div className="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                        {packages.map((creditPackage, index) => (
                            <PricingCard
                                key={creditPackage.id}
                                creditPackage={creditPackage}
                                currency={currency}
                                featured={index === 1}
                                ctaLabel="Start with this"
                            />
                        ))}
                    </div>
                    <div className="mt-8 text-center">
                        <Link href={clientRoutes.pricing} className="text-sm text-blue-300 hover:text-blue-200">
                            See all packages →
                        </Link>
                    </div>
                </Section>
            )}

            <Section eyebrow="FAQ" title="Frequently asked questions" align="center">
                <div className="mx-auto max-w-3xl space-y-3">
                    {faqs.map((faq) => (
                        <details key={faq.q} className="group rounded-xl border border-slate-800 bg-slate-900/60 p-5">
                            <summary className="cursor-pointer list-none font-medium text-white marker:hidden">{faq.q}</summary>
                            <p className="mt-3 text-sm leading-6 text-slate-400">{faq.a}</p>
                        </details>
                    ))}
                </div>
            </Section>

            <section className="mx-auto w-full max-w-6xl px-5 pb-20 sm:px-8">
                <div className="rounded-3xl border border-blue-500/40 bg-blue-500/10 px-6 py-12 text-center sm:px-12">
                    <h2 className="text-2xl font-semibold text-white sm:text-3xl">Ready to run your AI calling operation?</h2>
                    <p className="mx-auto mt-3 max-w-xl text-slate-300">Create your account and finish onboarding to get your workspace ready.</p>
                    <div className="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
                        <Button asChild size="lg">
                            <Link href={clientRoutes.signup}>Create free account</Link>
                        </Button>
                        <Button asChild size="lg" variant="outline">
                            <Link href={clientRoutes.login}>Log in</Link>
                        </Button>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
