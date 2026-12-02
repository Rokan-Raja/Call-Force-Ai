import { Head, Link } from '@inertiajs/react';
import { ArrowRight, ChevronLeft, ChevronRight, LoaderCircle, Plus, Radio } from 'lucide-react';
import { useEffect, useState } from 'react';

import { Button } from '@/components/ui/button';
import { clientRoutes } from '@/constants/client-routes';
import type { CampaignStatus, PaginatedCampaigns } from '@/pages/campaigns/campaign-types';
import AppLayout from '@/layouts/AppLayout';
import { apiClient } from '@/services/apictrl';
import { endpoints } from '@/services/endpoints';
import { ApiRequestError } from '@/services/response';

const statusStyles: Record<CampaignStatus, string> = {
    queued: 'bg-blue-500/10 text-blue-300',
    running: 'bg-emerald-500/10 text-emerald-300',
    paused: 'bg-amber-500/10 text-amber-300',
    stopped: 'bg-slate-700 text-slate-300',
    completed: 'bg-violet-500/10 text-violet-300',
};

function statusLabel(status: CampaignStatus) {
    return status.replace('_', ' ');
}

export default function CampaignIndexPage() {
    const [page, setPage] = useState(1);
    const [campaigns, setCampaigns] = useState<PaginatedCampaigns | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        let active = true;
        setLoading(true);
        setError(null);

        apiClient
            .get<PaginatedCampaigns>(endpoints.campaigns.index, { params: { page } })
            .then((response) => {
                if (active) {
                    setCampaigns(response.data);
                }
            })
            .catch((requestError: unknown) => {
                if (active) {
                    setError(requestError instanceof ApiRequestError ? requestError.message : 'Unable to load campaigns.');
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
    }, [page]);

    return (
        <AppLayout>
            <Head title="Campaigns" />
            <div className="space-y-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <p className="text-sm text-slate-400">Outbound calling</p>
                        <p className="mt-1 text-sm text-slate-500">Manage outbound calling campaigns and review their results.</p>
                    </div>
                    <Button asChild>
                        <Link href={clientRoutes.createCampaign}>
                            <Plus />
                            New campaign
                        </Link>
                    </Button>
                </div>

                {error && <div className="rounded-xl border border-red-500/40 bg-red-500/10 p-4 text-sm text-red-200">{error}</div>}

                {loading ? (
                    <div className="flex items-center gap-3 rounded-2xl border border-slate-800 bg-slate-900/60 p-6 text-sm text-slate-400">
                        <LoaderCircle className="size-4 animate-spin" />
                        Loading campaigns…
                    </div>
                ) : !campaigns || campaigns.data.length === 0 ? (
                    <section className="rounded-2xl border border-slate-800 bg-slate-900/60 p-8 text-center">
                        <Radio className="mx-auto size-8 text-blue-400" />
                        <h2 className="mt-4 font-semibold text-white">No campaigns yet</h2>
                        <p className="mt-2 text-sm text-slate-400">Create a campaign to start contacting your uploaded leads.</p>
                    </section>
                ) : (
                    <>
                        <div className="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/60">
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[700px] text-left text-sm">
                                    <thead className="border-b border-slate-800 text-xs tracking-wide text-slate-500 uppercase">
                                        <tr>
                                            <th className="px-5 py-4 font-medium">Campaign</th>
                                            <th className="px-5 py-4 font-medium">Agent</th>
                                            <th className="px-5 py-4 font-medium">Status</th>
                                            <th className="px-5 py-4 font-medium">Contacts</th>
                                            <th className="px-5 py-4 font-medium">Created</th>
                                            <th className="px-5 py-4" />
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-800">
                                        {campaigns.data.map((campaign) => (
                                            <tr key={campaign.id} className="text-slate-300">
                                                <td className="px-5 py-4">
                                                    <p className="font-medium text-white">{campaign.name}</p>
                                                    <p className="mt-1 text-xs text-slate-500">{campaign.outbound_number}</p>
                                                </td>
                                                <td className="px-5 py-4">{campaign.agent_name ?? campaign.agent?.name ?? '—'}</td>
                                                <td className="px-5 py-4">
                                                    <span
                                                        className={`rounded-full px-2.5 py-1 text-xs font-medium capitalize ${statusStyles[campaign.status]}`}
                                                    >
                                                        {statusLabel(campaign.status)}
                                                    </span>
                                                </td>
                                                <td className="px-5 py-4">
                                                    {campaign.finished_contacts_count} / {campaign.contacts_count}
                                                </td>
                                                <td className="px-5 py-4 text-slate-400">
                                                    {new Date(campaign.created_at).toLocaleDateString()}
                                                </td>
                                                <td className="px-5 py-4 text-right">
                                                    <Link
                                                        href={clientRoutes.campaign(campaign.id)}
                                                        className="inline-flex items-center gap-2 text-blue-300 hover:text-blue-200"
                                                    >
                                                        View
                                                        <ArrowRight className="size-4" />
                                                    </Link>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <nav aria-label="Campaign pages" className="flex items-center justify-end gap-2">
                            <button
                                type="button"
                                className="rounded-lg border border-slate-800 px-3 py-2 text-sm text-slate-400 hover:bg-slate-900 disabled:opacity-40"
                                disabled={page <= 1}
                                onClick={() => setPage((current) => Math.max(1, current - 1))}
                            >
                                <ChevronLeft className="size-4" />
                            </button>
                            <span className="text-sm text-slate-400">
                                Page {campaigns.current_page} of {campaigns.last_page}
                            </span>
                            <button
                                type="button"
                                className="rounded-lg border border-slate-800 px-3 py-2 text-sm text-slate-400 hover:bg-slate-900 disabled:opacity-40"
                                disabled={page >= campaigns.last_page}
                                onClick={() => setPage((current) => current + 1)}
                            >
                                <ChevronRight className="size-4" />
                            </button>
                        </nav>
                    </>
                )}
            </div>
        </AppLayout>
    );
}