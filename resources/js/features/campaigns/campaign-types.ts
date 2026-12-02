export type CampaignStatus = 'queued' | 'running' | 'paused' | 'stopped' | 'completed';

export type CampaignContactStatus = 'pending' | 'dialing' | 'in_progress' | 'ended' | 'declined' | 'unanswered' | 'failed' | 'cancelled';

export interface CampaignSummary {
    id: number;
    name: string;
    status: CampaignStatus;
    outbound_number: string;
    agent_name?: string;
    agent?: { id: number; name: string };
    contacts_count: number;
    finished_contacts_count: number;
    created_at: string;
}

export interface CampaignContact {
    id: number;
    phone: string;
    name: string | null;
    context: string | null;
    custom_data: Record<string, string | null> | null;
    status: CampaignContactStatus;
    attempts: number;
    duration_seconds: number;
    failure_reason: string | null;
    started_at: string | null;
    ended_at: string | null;
}

export interface CampaignSnapshot {
    campaign: {
        id: number;
        name: string;
        status: CampaignStatus;
        outbound_number: string;
        agent: { id: number; name: string };
        created_at: string;
        started_at: string | null;
        completed_at: string | null;
        stopped_at: string | null;
    };
    progress: {
        total: number;
        finished: number;
        percent: number;
        statuses: Record<CampaignContactStatus, number>;
    };
    contacts: {
        data: CampaignContact[];
        current_page: number;
        last_page: number;
        total: number;
    };
}

export interface CampaignPreview {
    contacts: Array<{
        phone: string;
        name: string | null;
        context: string | null;
        custom_data: Record<string, string | null>;
    }>;
    duplicates_removed: number;
    conflicting_phones: string[];
}

export interface PaginatedCampaigns {
    data: CampaignSummary[];
    current_page: number;
    last_page: number;
    total: number;
    links: Array<{ url: string | null; label: string; active: boolean }>;
}
