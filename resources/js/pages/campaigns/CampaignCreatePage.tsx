import { Head, Link } from '@inertiajs/react';
import { ArrowDownToLine, ArrowLeft, FileSpreadsheet, LoaderCircle, Upload } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';

import { FeedbackMessage } from '@/components/feedback/FeedbackMessage';
import { Button } from '@/components/ui/button';
import { clientRoutes } from '@/constants/client-routes';
import type { CampaignPreview } from '@/pages/campaigns/campaign-types';
import AppLayout from '@/layouts/AppLayout';
import { apiClient } from '@/services/apictrl';
import { endpoints } from '@/services/endpoints';
import { ApiRequestError } from '@/services/response';

const fieldClass = 'mt-2 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white outline-none focus:border-blue-500';

export default function CampaignCreatePage() {
    const [agents, setAgents] = useState<Array<{ id: number; name: string }>>([]);
    const [loadingAgents, setLoadingAgents] = useState(true);
    const [name, setName] = useState('');
    const [agentId, setAgentId] = useState('');
    const [outboundNumber, setOutboundNumber] = useState('');
    const [file, setFile] = useState<File | null>(null);
    const [preview, setPreview] = useState<CampaignPreview | null>(null);
    const [previewKey, setPreviewKey] = useState<string | null>(null);
    const [busy, setBusy] = useState<'preview' | 'create' | null>(null);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        let active = true;

        apiClient
            .get<Array<{ id: number; name: string }>>(endpoints.agents.index)
            .then((response) => {
                if (active) {
                    setAgents(response.data);
                }
            })
            .catch((requestError: unknown) => {
                if (active) {
                    setError(requestError instanceof ApiRequestError ? requestError.message : 'Unable to load agents.');
                }
            })
            .finally(() => {
                if (active) {
                    setLoadingAgents(false);
                }
            });

        return () => {
            active = false;
        };
    }, []);

    async function downloadTemplate() {
        try {
            const response = await apiClient.get<Blob>(endpoints.campaigns.template, { responseType: 'blob' });
            const url = URL.createObjectURL(response.data);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'campaign-contacts-template.xlsx';
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(url);
        } catch (requestError: unknown) {
            setError(requestError instanceof ApiRequestError ? requestError.message : 'Unable to download the template.');
        }
    }

    function selectFile(selected: File | null) {
        setFile(selected);
        setPreview(null);
        setPreviewKey(null);
        setError(null);
    }

    async function previewContacts() {
        if (!file) {
            setError('Choose a CSV or XLSX file first.');
            return;
        }

        setBusy('preview');
        setError(null);

        try {
            const form = new FormData();
            form.append('contacts_file', file);
            const response = await apiClient.post<CampaignPreview>(endpoints.campaigns.previewContacts, form);
            setPreview(response.data);
            setPreviewKey(`${file.name}:${file.size}:${file.lastModified}`);
        } catch (requestError: unknown) {
            setError(requestError instanceof ApiRequestError ? requestError.message : 'Unable to preview this contact list.');
        } finally {
            setBusy(null);
        }
    }

    async function createCampaign(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (!file || previewKey !== `${file.name}:${file.size}:${file.lastModified}` || !preview) {
            setError('Preview the selected contact list before creating the campaign.');
            return;
        }

        if (preview.conflicting_phones.length > 0) {
            setError('Remove contacts that are already included in another active campaign before creating this campaign.');
            return;
        }

        setBusy('create');
        setError(null);

        try {
            const form = new FormData();
            form.append('name', name);
            form.append('agent_id', agentId);
            form.append('outbound_number', outboundNumber);
            form.append('contacts_file', file);
            const response = await apiClient.post<{ id: number }>(endpoints.campaigns.create, form);
            window.location.assign(clientRoutes.campaign(response.data.id));
        } catch (requestError: unknown) {
            setError(requestError instanceof ApiRequestError ? requestError.message : 'Unable to create the campaign.');
            setBusy(null);
        }
    }

    const previewReady = previewKey === (file ? `${file.name}:${file.size}:${file.lastModified}` : null);

    return (
        <AppLayout>
            <Head title="Create campaign" />
            <div className="mx-auto max-w-3xl space-y-6">
                <Link href={clientRoutes.campaigns} className="inline-flex items-center gap-2 text-sm text-slate-400 hover:text-white">
                    <ArrowLeft className="size-4" />
                    Back to campaigns
                </Link>

                {error && <FeedbackMessage tone="error">{error}</FeedbackMessage>}

                <form onSubmit={createCampaign} className="space-y-6">
                    <section className="rounded-2xl border border-slate-800 bg-slate-900/60 p-6 sm:p-8">
                        <h2 className="text-lg font-semibold text-white">Campaign details</h2>
                        <div className="mt-5 grid gap-5 sm:grid-cols-2">
                            <label className="text-sm font-medium text-slate-300 sm:col-span-2">
                                Campaign name
                                <input
                                    className={fieldClass}
                                    maxLength={120}
                                    required
                                    value={name}
                                    onChange={(event) => setName(event.target.value)}
                                />
                            </label>
                            <label className="text-sm font-medium text-slate-300">
                                Outbound agent
                                <select className={fieldClass} required value={agentId} disabled={loadingAgents} onChange={(event) => setAgentId(event.target.value)}>
                                    <option value="">{loadingAgents ? 'Loading agents…' : 'Select an agent'}</option>
                                    {agents.map((agent) => (
                                        <option key={agent.id} value={agent.id}>
                                            {agent.name}
                                        </option>
                                    ))}
                                </select>
                                {agents.length === 0 && (
                                    <span className="mt-2 block text-xs text-amber-300">No active outbound agents are available.</span>
                                )}
                            </label>
                            <label className="text-sm font-medium text-slate-300">
                                Outbound caller ID
                                <input
                                    className={fieldClass}
                                    placeholder="+14155550123"
                                    required
                                    value={outboundNumber}
                                    onChange={(event) => setOutboundNumber(event.target.value)}
                                />
                            </label>
                        </div>
                    </section>

                    <section className="rounded-2xl border border-slate-800 bg-slate-900/60 p-6 sm:p-8">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <h2 className="text-lg font-semibold text-white">Contact list</h2>
                            <Button type="button" variant="outline" size="sm" onClick={downloadTemplate}>
                                <ArrowDownToLine />
                                Download template
                            </Button>
                        </div>
                        <p className="mt-1 text-sm text-slate-400">
                            Upload CSV or XLSX with a required <code className="text-slate-200">phone</code> column. Enter{' '}
                            <code className="text-slate-200">+countrycode</code> followed by the mobile number with no spaces (e.g.{' '}
                            <code className="text-slate-200">+14155550123</code>). <code className="text-slate-200">name</code> and{' '}
                            <code className="text-slate-200">context</code> are optional, and any extra columns are stored as custom data. Use the
                            template above — its phone cells are already text-formatted to keep the leading plus sign.
                        </p>
                        <label className="mt-5 flex cursor-pointer flex-col items-center rounded-xl border border-dashed border-slate-700 bg-slate-950/60 p-7 text-center hover:border-blue-500/60">
                            <FileSpreadsheet className="size-8 text-blue-400" />
                            <span className="mt-3 text-sm font-medium text-white">{file?.name ?? 'Choose a CSV or XLSX file'}</span>
                            <span className="mt-1 text-xs text-slate-500">Maximum upload size: 5 MB</span>
                            <input
                                accept=".csv,.xlsx"
                                className="sr-only"
                                type="file"
                                onChange={(event) => selectFile(event.target.files?.[0] ?? null)}
                            />
                        </label>

                        <Button type="button" variant="outline" className="mt-4" disabled={!file || busy !== null} onClick={previewContacts}>
                            {busy === 'preview' ? <LoaderCircle className="animate-spin" /> : <Upload />}
                            Preview contacts
                        </Button>

                        {preview && previewReady && (
                            <div className="mt-5 space-y-4">
                                <FeedbackMessage tone={preview.conflicting_phones.length ? 'warning' : 'success'}>
                                    {preview.contacts.length} unique contacts found. {preview.duplicates_removed} duplicate rows removed.
                                    {preview.conflicting_phones.length > 0 &&
                                        ` ${preview.conflicting_phones.length} numbers are already in an active campaign.`}
                                </FeedbackMessage>
                                {preview.conflicting_phones.length > 0 && (
                                    <p className="text-xs break-all text-amber-200">
                                        Conflicting numbers: {preview.conflicting_phones.slice(0, 10).join(', ')}
                                    </p>
                                )}
                                <div className="overflow-x-auto rounded-lg border border-slate-800">
                                    <table className="w-full min-w-[400px] text-left text-sm">
                                        <thead className="border-b border-slate-800 text-xs text-slate-500 uppercase">
                                            <tr>
                                                <th className="px-3 py-2">Phone</th>
                                                <th className="px-3 py-2">Name</th>
                                                <th className="px-3 py-2">Context</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-800">
                                            {preview.contacts.slice(0, 8).map((contact) => (
                                                <tr key={contact.phone} className="text-slate-300">
                                                    <td className="px-3 py-2">{contact.phone}</td>
                                                    <td className="px-3 py-2">{contact.name ?? '—'}</td>
                                                    <td className="max-w-48 truncate px-3 py-2">{contact.context ?? '—'}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                    {preview.contacts.length > 8 && (
                                        <p className="border-t border-slate-800 px-3 py-2 text-xs text-slate-500">
                                            Showing 8 of {preview.contacts.length} contacts.
                                        </p>
                                    )}
                                </div>
                            </div>
                        )}
                    </section>

                    <div className="flex justify-end">
                        <Button
                            type="submit"
                            disabled={!previewReady || preview?.conflicting_phones.length !== 0 || busy !== null || agents.length === 0}
                        >
                            {busy === 'create' && <LoaderCircle className="animate-spin" />}
                            Queue campaign
                        </Button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
