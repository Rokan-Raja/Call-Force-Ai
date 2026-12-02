import { apiClient } from '@/services/apictrl';
import { endpoints } from '@/services/endpoints';

export interface ClientLoginCredentials {
    email: string;
    password: string;
}

export interface ClientProfile {
    id: number;
    name: string;
    email: string;
    role: 'client';
}

export async function loginClient(credentials: ClientLoginCredentials): Promise<ClientProfile> {
    const response = await apiClient.post<ClientProfile, ClientLoginCredentials>(endpoints.auth.login, credentials, { baseURL: '/api' });

    return response.data;
}

export async function logoutClient(): Promise<void> {
    await apiClient.post<null>(endpoints.auth.logout, undefined, { baseURL: '/api' });
}
