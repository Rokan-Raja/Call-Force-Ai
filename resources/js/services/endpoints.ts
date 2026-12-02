export const endpoints = {
    auth: {
        login: '/login',
        logout: '/logout',
        register: '/register',
        onboarding: '/onboarding',
    },
    dashboard: {
        summary: '/dashboard',
    },
    wallet: {
        show: '/wallet',
    },
    agents: {
        index: '/agents',
    },
    payments: {
        checkout: '/payments/checkout',
    },
    campaigns: {
        index: '/campaigns',
        template: '/campaigns/template',
        previewContacts: '/campaigns/contacts/preview',
        create: '/campaigns',
        show: (id: number) => `/campaigns/${id}`,
        pause: (id: number) => `/campaigns/${id}/pause`,
        resume: (id: number) => `/campaigns/${id}/resume`,
        stop: (id: number) => `/campaigns/${id}/stop`,
        report: (id: number) => `/api/v1/campaigns/${id}/report`,
    },
} as const;
