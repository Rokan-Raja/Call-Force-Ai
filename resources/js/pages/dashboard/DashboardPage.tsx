import { Head } from '@inertiajs/react';
import { Activity, ArrowUpRight, Bot, LoaderCircle, Megaphone, PhoneCall, Wallet } from 'lucide-react';
import { useEffect, useState } from 'react';

import { SectionHeading } from '@/components/common/SectionHeading';
import { FeedbackMessage } from '@/components/feedback/FeedbackMessage';
import AppLayout from '@/layouts/AppLayout';
import { apiClient } from '@/services/apictrl';
import { endpoints } from '@/services/endpoints';
import { ApiRequestError } from '@/services/response';
import { formatMoney } from '@/utils/format-money';

interface RecentCampaign {
    id: number;
    name: string;
    status: string;
    outbound_number: string;
    contacts_count: number;
    finished_contacts_count: number;
    created_at: string;
}

interface DashboardPayload {
    organization: { name: string; status: string } | null;
    wallet_balance: string;
    active_agents: number;
    active_campaigns: number;
    calls_this_month: number;
    revenue_this_month: string;
    cost_this_month: string;
    profit_this_month: string;
    recent_campaigns: RecentCampaign[];
}

export default function DashboardPage() {
    const [data, setData] = useState<DashboardPayload | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        let active = true;

        apiClient
            .get<DashboardPayload>(endpoints.dashboard.summary)
            .then((response) => {
                if (active) {
                    setData(response.data);
                }
            })
            .catch((requestError: unknown) => {
                if (active) {
                    setError(requestError instanceof ApiRequestError ? requestError.message : 'Unable to load your dashboard.');
                }
            })
            .finally(() => {
                if (active) {
                    setLoading(false);
                }
            });

        return () => {
            active = false;
        };
    }, []);

    const stats = [
        { icon: Bot, label: 'Active agents', value: data?.active_agents ?? 0 },
        { icon: Megaphone, label: 'Active campaigns', value: data?.active_campaigns ?? 0 },
        { icon: PhoneCall, label: 'Calls this month', value: data?.calls_this_month ?? 0 },
        { icon: Wallet, label: 'Wallet balance', value: formatMoney(data?.wallet_balance ?? '0.00', 'USD') },
    ];

    return (
        <AppLayout>
            <Head title="Dashboard" />
            <div className="space-y-8">
                {error && <FeedbackMessage tone="error">{error}</FeedbackMessage>}

                {loading ? (
                    <div className="flex items-center gap-3 rounded-2xl border border-slate-800 bg-slate-900/60 p-6 text-sm text-slate-400">
                        <LoaderCircle className="size-4 animate-spin" />
                        Loading dashboard…
                    </div>
                ) : (
                    <>
                        <section className="rounded-2xl border border-slate-800 bg-slate-900/60 p-6 sm:p-8">
                            <div className="flex items-center gap-4">
                                <span className="flex size-12 items-center justify-center rounded-xl bg-blue-500/10 text-blue-400">
                                    <Activity className="size-6" />
                                </span>
                                <div>
                                    <h2 className="text-lg font-semibold text-white">
                                        {data?.organization ? data.organization.name : 'Your workspace'}
                                    </h2>
                                    <p className="mt-1 text-sm text-slate-400">Here is what is happening across your calling operation.</p>
                                </div>
                            </div>
                        </section>

                        <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            {stats.map((stat) => (
                                <div key={stat.label} className="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                                    <span className="flex size-10 items-center justify-center rounded-lg bg-blue-500/10 text-blue-400">
                                        <stat.icon className="size-5" />
                                    </span>
                                    <p className="mt-4 text-2xl font-semibold text-white">{stat.value}</p>
                                    <p className="mt-1 text-sm text-slate-400">{stat.label}</p>
                                </div>
                            ))}
                        </section>

                        <section className="grid gap-4 sm:grid-cols-3">
                            {[
                                { label: 'Revenue this month', value: formatMoney(data?.revenue_this_month ?? '0.00', 'USD') },
                                { label: 'Cost this month', value: formatMoney(data?.cost_this_month ?? '0.00', 'USD') },
                                { label: 'Profit this month', value: formatMoney(data?.profit_this_month ?? '0.00', 'USD') },
                            ].map((item) => (
                                <div key={item.label} className="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                                    <p className="text-sm text-slate-400">{item.label}</p>
                                    <p className="mt-2 text-xl font-semibold text-white">{item.value}</p>
                                </div>
                            ))}
                        </section>

                        <section className="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                            <SectionHeading title="Recent campaigns" />
                            {data?.recent_campaigns.length ? (
                                <div className="mt-4 divide-y divide-slate-800">
                                    {data.recent_campaigns.map((campaign) => (
                                        <div key={campaign.id} className="flex items-center justify-between gap-4 py-3">
                                            <div>
                                                <p className="text-sm text-white">{campaign.name}</p>
                                                <p className="mt-1 text-xs text-slate-500 capitalize">{campaign.status}</p>
                                            </div>
                                            <div className="flex items-center gap-3 text-sm text-slate-400">
                                                <span>
                                                    {campaign.finished_contacts_count}/{campaign.contacts_count} contacts
                                                </span>
                                                <ArrowUpRight className="size-4" />
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            ) : (
                                <p className="mt-4 text-sm text-slate-400">No campaigns yet. Create one to start calling.</p>
                            )}
                        </section>
                    </>
                )}
            </div>
        </AppLayout>
    );
}