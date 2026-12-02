import { Head, Link } from '@inertiajs/react';
import { ArrowRight, HeartHandshake, LineChart, ShieldCheck, Sparkles } from 'lucide-react';

import { Section } from '@/components/marketing/Section';
import { Button } from '@/components/ui/button';
import { clientRoutes } from '@/constants/client-routes';
import PublicLayout from '@/layouts/PublicLayout';

const values = [
    { icon: ShieldCheck, title: 'Secure by design', body: 'Role-based access, encrypted gateway keys and idempotent payment webhooks.' },
    { icon: LineChart, title: 'Finance clarity', body: 'Per-call cost, revenue and profit so you always know your margin.' },
    { icon: Sparkles, title: 'AI-first operations', body: 'Agents, campaigns and wallets built for modern AI calling teams.' },
    { icon: HeartHandshake, title: 'Human support', body: 'A team that helps you get from signup to your first campaign.' },
];

export default function AboutPage() {
    return (
        <PublicLayout active="about">
            <Head title="About" />

            <Section
                eyebrow="About us"
                title="We make AI calling operations manageable"
                description="Call Force AI is a demo platform built to show how a modern team can run AI voice calling end to end — from organizations and agents to campaigns, wallets and finance."
                align="center"
            />

            <Section eyebrow="Our mission" title="One control room for every calling workflow" align="center">
                <div className="mx-auto max-w-3xl rounded-2xl border border-slate-800 bg-slate-900/60 p-8 text-center">
                    <p className="text-lg leading-8 text-slate-300">
                        Most calling tools force teams to stitch together separate dashboards for agents, dialers, billing and reporting. We built Call Force AI to bring all of it into a single super-admin panel, so staff can manage the whole operation without switching tabs.
                    </p>
                </div>
            </Section>

            <Section eyebrow="What we value" title="Built for trust and clarity" align="center">
                <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {values.map((value) => (
                        <div key={value.title} className="rounded-2xl border border-slate-800 bg-slate-900/60 p-6">
                            <span className="flex size-11 items-center justify-center rounded-xl bg-blue-500/10 text-blue-400">
                                <value.icon className="size-5" />
                            </span>
                            <h3 className="mt-4 font-semibold text-white">{value.title}</h3>
                            <p className="mt-2 text-sm leading-6 text-slate-400">{value.body}</p>
                        </div>
                    ))}
                </div>
            </Section>

            <section className="mx-auto w-full max-w-6xl px-5 pb-20 sm:px-8">
                <div className="rounded-3xl border border-blue-500/40 bg-blue-500/10 px-6 py-12 text-center sm:px-12">
                    <h2 className="text-2xl font-semibold text-white sm:text-3xl">See it for yourself</h2>
                    <p className="mx-auto mt-3 max-w-xl text-slate-300">Create an account and explore the platform with fake demo data.</p>
                    <div className="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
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
                </div>
            </section>
        </PublicLayout>
    );
}