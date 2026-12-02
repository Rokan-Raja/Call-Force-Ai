import { apiClient } from '@/services/apictrl';
import { endpoints } from '@/services/endpoints';

export async function logoutClient(): Promise<void> {
    await apiClient.post<null>(endpoints.auth.logout, undefined, { baseURL: '/api' });
}
