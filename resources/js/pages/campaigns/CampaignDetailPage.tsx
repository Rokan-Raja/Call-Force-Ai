import { Head, Link } from '@inertiajs/react';
import { ArrowDownToLine, ArrowLeft, LoaderCircle, Pause, Play, Square } from 'lucide-react';
import { useEffect, useState } from 'react';

import { FeedbackMessage } from '@/components/feedback/FeedbackMessage';
import { Button } from '@/components/ui/button';
import { clientRoutes } from '@/constants/client-routes';
import type { CampaignContactStatus, CampaignSnapshot, CampaignStatus } from '@/pages/campaigns/campaign-types';
import AppLayout from '@/layouts/AppLayout';
import { apiClient } from '@/services/apictrl';
import { endpoints } from '@/services/endpoints';
import { ApiRequestError } from '@/services/response';

const statusStyles: Record<CampaignStatus | CampaignContactStatus, string> = {
    queued: 'bg-blue-500/10 text-blue-300',
    running: 'bg-emerald-500/10 text-emerald-300',
    paused: 'bg-amber-500/10 text-amber-300',
    stopped: 'bg-slate-700 text-slate-300',
    completed: 'bg-violet-500/10 text-violet-300',
    pending: 'bg-slate-700 text-slate-300',
    dialing: 'bg-blue-500/10 text-blue-300',
    in_progress: 'bg-emerald-500/10 text-emerald-300',
    ended: 'bg-emerald-500/10 text-emerald-300',
    declined: 'bg-amber-500/10 text-amber-300',
    unanswered: 'bg-amber-500/10 text-amber-300',
    failed: 'bg-red-500/10 text-red-300',
    cancelled: 'bg-slate-700 text-slate-300',
};

function isActive(status: CampaignStatus) {
    return status === 'queued' || status === 'running' || status === 'paused';
}

function needsPolling(snapshot: CampaignSnapshot) {
    return (
        snapshot.campaign.status === 'queued' ||
        snapshot.campaign.status === 'running' ||
        (snapshot.campaign.status === 'paused' && (snapshot.progress.statuses.dialing > 0 || snapshot.progress.statuses.in_progress > 0))
    );
}

export default function CampaignDetailPage() {
    const campaignId = Number(window.location.pathname.split('/').filter(Boolean).pop());
    const [snapshot, setSnapshot] = useState<CampaignSnapshot | null>(null);
    const [contactsPage, setContactsPage] = useState(1);
    const [busy, setBusy] = useState<'pause' | 'resume' | 'stop' | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [loading, setLoading] = useState(true);
    const shouldPoll = snapshot ? needsPolling(snapshot) : false;

    useEffect(() => {
        let mounted = true;
        let timer: number | undefined;

        async function refresh() {
            try {
                const response = await apiClient.get<CampaignSnapshot>(endpoints.campaigns.show(campaignId), {
                    params: { contacts_page: contactsPage },
                });

                if (!mounted) {
                    return;
                }

                setSnapshot(response.data);
                setError(null);
                setLoading(false);
                if (needsPolling(response.data)) {
                    timer = window.setTimeout(refresh, 4000);
                }
            } catch (requestError: unknown) {
                if (mounted) {
                    setError(requestError instanceof ApiRequestError ? requestError.message : 'Unable to refresh campaign progress.');
                    setLoading(false);
                    timer = window.setTimeout(refresh, 8000);
                }
            }
        }

        void refresh();

        return () => {
            mounted = false;
            if (timer !== undefined) {
                window.clearTimeout(timer);
            }
        };
    }, [campaignId, contactsPage]);

    async function runAction(action: 'pause' | 'resume' | 'stop') {
        if (!snapshot) {
            return;
        }

        if (action === 'stop' && !window.confirm('Stop this campaign? Pending contacts will be cancelled.')) {
            return;
        }

        setBusy(action);
        setError(null);
        const id = snapshot.campaign.id;

        try {
            const response = await apiClient.post<CampaignSnapshot>(endpoints.campaigns[action](id));
            setSnapshot(response.data);
            setContactsPage(response.data.contacts.current_page);
        } catch (requestError: unknown) {
            setError(requestError instanceof ApiRequestError ? requestError.message : `Unable to ${action} this campaign.`);
        } finally {
            setBusy(null);
        }
    }

    if (!snapshot) {
        return (
            <AppLayout>
                <Head title="Campaign" />
                <div className="flex items-center gap-3 rounded-2xl border border-slate-800 bg-slate-900/60 p-6 text-sm text-slate-400">
                    {loading && <LoaderCircle className="size-4 animate-spin" />}
                    {loading ? 'Loading campaign…' : 'Campaign not found.'}
                    {error && <span className="text-red-300">{error}</span>}
                </div>
            </AppLayout>
        );
    }

    const campaign = snapshot.campaign;
    const active = isActive(campaign.status);

    return (
        <AppLayout>
            <Head title={campaign.name} />
            <div className="space-y-6">
                <Link href={clientRoutes.campaigns} className="inline-flex items-center gap-2 text-sm text-slate-400 hover:text-white">
                    <ArrowLeft className="size-4" />
                    Back to campaigns
                </Link>

                {error && <FeedbackMessage tone="error">{error}</FeedbackMessage>}

                <section className="rounded-2xl border border-slate-800 bg-slate-900/60 p-6 sm:p-8">
                    <div className="flex flex-col justify-between gap-5 lg:flex-row lg:items-start">
                        <div>
                            <div className="flex flex-wrap items-center gap-3">
                                <h2 className="text-xl font-semibold text-white">{campaign.name}</h2>
                                <span className={`rounded-full px-2.5 py-1 text-xs font-medium capitalize ${statusStyles[campaign.status]}`}>
                                    {campaign.status.replace('_', ' ')}
                                </span>
                            </div>
                            <p className="mt-2 text-sm text-slate-400">
                                {campaign.agent.name} · {campaign.outbound_number}
                            </p>
                            <p className="mt-1 text-xs text-slate-500">Created {new Date(campaign.created_at).toLocaleString()}</p>
                        </div>

                        <div className="flex flex-wrap gap-2">
                            {campaign.status === 'paused' ? (
                                <Button disabled={busy !== null} onClick={() => runAction('resume')}>
                                    {busy === 'resume' ? <LoaderCircle className="animate-spin" /> : <Play />}
                                    Resume
                                </Button>
                            ) : active ? (
                                <Button variant="outline" disabled={busy !== null} onClick={() => runAction('pause')}>
                                    {busy === 'pause' ? <LoaderCircle className="animate-spin" /> : <Pause />}
                                    Pause
                                </Button>
                            ) : null}
                            {active && (
                                <Button variant="destructive" disabled={busy !== null} onClick={() => runAction('stop')}>
                                    {busy === 'stop' ? <LoaderCircle className="animate-spin" /> : <Square />}
                                    Stop
                                </Button>
                            )}
                            <Button asChild variant="outline">
                                <a href={endpoints.campaigns.report(campaign.id)}>
                                    <ArrowDownToLine />
                                    Download report
                                </a>
                            </Button>
                        </div>
                    </div>

                    <div className="mt-8">
                        <div className="flex items-center justify-between text-sm">
                            <span className="text-slate-300">Contact progress</span>
                            <span className="text-slate-400">
                                {snapshot.progress.finished} / {snapshot.progress.total} · {snapshot.progress.percent}%
                            </span>
                        </div>
                        <div className="mt-3 h-2 overflow-hidden rounded-full bg-slate-800">
                            <div className="h-full rounded-full bg-blue-500 transition-all" style={{ width: `${snapshot.progress.percent}%` }} />
                        </div>
                        <div className="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-xs text-slate-400">
                            {Object.entries(snapshot.progress.statuses).map(([status, count]) => (
                                <span key={status} className="capitalize">
                                    {status.replace('_', ' ')}: {count}
                                </span>
                            ))}
                        </div>
                    </div>
                </section>

                <section className="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/60">
                    <div className="flex items-center justify-between border-b border-slate-800 px-5 py-4">
                        <div>
                            <h3 className="font-semibold text-white">Contacts</h3>
                            <p className="mt-1 text-xs text-slate-500">{snapshot.contacts.total} total</p>
                        </div>
                        {shouldPoll && (
                            <span className="inline-flex items-center gap-2 text-xs text-slate-400">
                                <LoaderCircle className="size-3 animate-spin" />
                                Updating
                            </span>
                        )}
                    </div>
                    {snapshot.contacts.data.length === 0 ? (
                        <p className="p-6 text-sm text-slate-400">No contacts to display.</p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[700px] text-left text-sm">
                                <thead className="border-b border-slate-800 text-xs tracking-wide text-slate-500 uppercase">
                                    <tr>
                                        <th className="px-5 py-3 font-medium">Contact</th>
                                        <th className="px-5 py-3 font-medium">Context</th>
                                        <th className="px-5 py-3 font-medium">Status</th>
                                        <th className="px-5 py-3 font-medium">Duration</th>
                                        <th className="px-5 py-3 font-medium">Result</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-800">
                                    {snapshot.contacts.data.map((contact) => (
                                        <tr key={contact.id} className="text-slate-300">
                                            <td className="px-5 py-4">
                                                <p className="text-white">{contact.name ?? 'Unnamed contact'}</p>
                                                <p className="mt-1 text-xs text-slate-500">{contact.phone}</p>
                                            </td>
                                            <td className="max-w-64 truncate px-5 py-4 text-slate-400">{contact.context ?? '—'}</td>
                                            <td className="px-5 py-4">
                                                <span
                                                    className={`rounded-full px-2.5 py-1 text-xs font-medium capitalize ${statusStyles[contact.status]}`}
                                                >
                                                    {contact.status.replace('_', ' ')}
                                                </span>
                                            </td>
                                            <td className="px-5 py-4">{contact.duration_seconds}s</td>
                                            <td className="max-w-64 truncate px-5 py-4 text-xs text-slate-400">{contact.failure_reason ?? '—'}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    {snapshot.contacts.last_page > 1 && (
                        <div className="flex items-center justify-between border-t border-slate-800 px-5 py-4 text-sm">
                            <span className="text-slate-400">
                                Page {snapshot.contacts.current_page} of {snapshot.contacts.last_page}
                            </span>
                            <div className="flex gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={snapshot.contacts.current_page <= 1}
                                    onClick={() => setContactsPage((page) => page - 1)}
                                >
                                    Previous
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={snapshot.contacts.current_page >= snapshot.contacts.last_page}
                                    onClick={() => setContactsPage((page) => page + 1)}
                                >
                                    Next
                                </Button>
                            </div>
                        </div>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
