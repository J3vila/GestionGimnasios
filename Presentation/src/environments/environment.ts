// Build de producción (ng build). La dirección de la API se lee de config.js
// (en Docker es '/api' y Nginx la reenvía a Negocio; en Firebase es la URL pública de la API).
// - ng serve sigue usando environment.development.ts (http://localhost:9090/api)
// - Android sigue usando environment.android.ts
export const environment = {
    servidor: ((globalThis as any).API_URL as string | undefined) ?? '/api'
};
