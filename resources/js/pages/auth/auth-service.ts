import { apiClient, tokenStore } from '@/services/apictrl';
import { endpoints } from '@/services/endpoints';

export interface ClientLoginCredentials {
    email: string;
    password: string;
}

export interface ClientRegisterCredentials {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
}

export interface ClientOnboardingDetails {
    organization_name: string;
    contact_phone: string;
    country: string;
    timezone: string;
    company_size: string;
    use_case: string;
}

export interface ClientProfile {
    id: number;
    name: string;
    email: string;
    role: 'client';
    onboarding_completed: boolean;
    organization_id?: number | null;
    token?: string;
}

export async function loginClient(credentials: ClientLoginCredentials): Promise<ClientProfile> {
    const response = await apiClient.post<ClientProfile>(endpoints.auth.login, credentials, { baseURL: '/api' });

    if (response.data.token) {
        tokenStore.set(response.data.token);
    }

    return response.data;
}

export async function registerClient(credentials: ClientRegisterCredentials): Promise<ClientProfile> {
    const response = await apiClient.post<ClientProfile>(endpoints.auth.register, credentials, {
        baseURL: '/api',
    });

    if (response.data.token) {
        tokenStore.set(response.data.token);
    }

    return response.data;
}

export async function submitOnboarding(details: ClientOnboardingDetails): Promise<ClientProfile> {
    const response = await apiClient.post<ClientProfile>(endpoints.auth.onboarding, details, {
        baseURL: '/api',
    });

    return response.data;
}

export async function logoutClient(): Promise<void> {
    await apiClient.post<null>(endpoints.auth.logout, undefined, { baseURL: '/api' });
    tokenStore.clear();
}