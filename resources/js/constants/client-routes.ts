export const clientRoutes = {
    dashboard: '/app',
    wallet: '/app/wallet',
    campaigns: '/app/campaigns',
    createCampaign: '/app/campaigns/create',
    campaign: (id: number) => `/app/campaigns/${id}`,
} as const;
