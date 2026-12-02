export const clientRoutes = {
    home: '/',
    pricing: '/pricing',
    about: '/about',
    login: '/login',
    signup: '/signup',
    onboarding: '/onboarding',
    dashboard: '/app',
    wallet: '/app/wallet',
    campaigns: '/app/campaigns',
    createCampaign: '/app/campaigns/create',
    campaign: (id: number) => `/app/campaigns/${id}`,
} as const;