export const endpoints = {
    auth: {
        login: '/login',
        logout: '/logout',
    },
    payments: {
        checkout: '/payments/checkout',
    },
} as const;
