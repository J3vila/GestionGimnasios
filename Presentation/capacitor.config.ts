import type { CapacitorConfig } from '@capacitor/cli';

const config: CapacitorConfig = {
  appId: 'cr.ucr.gimnasio',
  appName: 'Gestión Gimnasio',
  webDir: 'dist/Presentation/browser',
  server: {
    url: 'https://gestion-gimnasios-ucr.web.app',
    androidScheme: 'http',
    cleartext: true,
  },  
};

export default config;
