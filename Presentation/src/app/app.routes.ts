import { Routes } from '@angular/router';
import { authGuard } from './shared/helpers/guards/auth-guard';
import { Roles } from './shared/models/roles';

// data.roles: roles que pueden entrar a cada ruta (los verifica authGuard)
export const routes: Routes = [
    { path: '', redirectTo: 'home', pathMatch: 'full'},
    { path: 'home',
        canActivate: [authGuard], data: {roles: [Roles.Admin, Roles.Entrenador, Roles.Cliente]},  //Todos los roles
        loadComponent: () => import('./components/home/home')
        .then(m => m.Home)
    },
    { path: 'login',
        loadComponent: () => import('./components/login/login')
        .then(m => m.Login)
    },
    { path: 'sesion',
        canActivate: [authGuard], data: {roles: [Roles.Admin, Roles.Entrenador, Roles.Cliente]},
        loadComponent: () => import('./components/sesion-component/sesion-component')
        .then(m => m.SesionComponent)
    },
    { path: 'membresia',
        canActivate: [authGuard], data: {roles: [Roles.Admin, Roles.Cliente]},
        loadComponent: () => import('./components/membresia-component/membresia-component')
        .then(m => m.MembresiaComponent)
    },
    { path: 'cliente',
        canActivate: [authGuard], data: {roles: [Roles.Admin, Roles.Entrenador]},  //Admin gestiona, entrenador consulta
        loadComponent: () => import('./components/cliente-component/cliente-component')
        .then(m => m.ClienteComponent)
    },
    { path: 'entrenador',
        canActivate: [authGuard], data: {roles: [Roles.Admin]},  //Solo admin
        loadComponent: () => import('./components/entrenador-component/entrenador-component')
        .then(m => m.EntrenadorComponent)
    },
    { path: 'plan',
        canActivate: [authGuard], data: {roles: [Roles.Admin]},
        loadComponent: () => import('./components/plan-component/plan-component')
        .then(m => m.PlanComponent)
    },
    { path: 'admin',
        canActivate: [authGuard], data: {roles: [Roles.Admin]},
        loadComponent: () => import('./components/admin-component/admin-component')
        .then(m => m.AdminComponent)
    },
    { path: 'reportes',
        canActivate: [authGuard], data: {roles: [Roles.Admin]},
        loadComponent: () => import('./components/reportes-component/reportes-component')
        .then(m => m.ReportesComponent)
    },
    { path: 'changePassw',
        canActivate: [authGuard], data: {roles: [Roles.Admin, Roles.Entrenador, Roles.Cliente]},
        loadComponent: () => import('./components/cambiar-password/cambiar-password')
        .then(m => m.CambiarPassword)
    },
    { path: 'descargar',  // pública: descarga de la app sin iniciar sesión
        loadComponent: () => import('./components/descargar-app/descargar-app')
        .then(m => m.DescargarApp)
    },
    { path: '403', loadComponent: () => import ('./components/error403-component/error403-component')
        .then(m => m.Error403Component)
    },
    { path: '**', loadComponent: () => import ('./components/error404-component/error404-component')
        .then(m => m.Error404Component)
    },
];
