export const environment = {
    servidor: ((globalThis as any).API_URL as string | undefined) ?? '/api'
};
