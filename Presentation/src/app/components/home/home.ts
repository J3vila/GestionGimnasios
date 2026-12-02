import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { MatCardModule } from '@angular/material/card';
import { MatIconModule } from '@angular/material/icon';
import { MatButtonModule } from '@angular/material/button';
import { AuthService } from '../../shared/services/auth.service';
import { ReporteService } from '../../shared/services/reporte-service';
import { SesionService } from '../../shared/services/sesion-service';
import { UsuarioService } from '../../shared/services/usuario-service';
import { DashboardMetricas, BarraGrafico, IngresoMensual, SesionesPorEstado } from '../../shared/models/reporte-model';
import { SesionModel } from '../../shared/models/sesion-model';
import { Perfil } from '../../shared/models/interfaces';
import { Roles } from '../../shared/models/roles';
import { GraficoBarras } from '../grafico-barras/grafico-barras';
import { CarneDigital } from '../carne-digital/carne-digital';
import { colones, fechaISO } from '../../shared/helpers/mensaje-error';

const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

// Dashboard de métricas (Admin) y resumen personal (Entrenador / Cliente)
@Component({
  imports: [MatCardModule, MatIconModule, MatButtonModule, RouterLink, GraficoBarras, CarneDigital],
  selector: 'app-home',
  templateUrl: './home.html',
})
export class Home implements OnInit {
  private readonly srvAuth = inject(AuthService);
  private readonly srvReporte = inject(ReporteService);
  private readonly srvSesion = inject(SesionService);
  private readonly srvUsuario = inject(UsuarioService);

  readonly esAdmin = computed(() => this.srvAuth.userActualS().rol_id === Roles.Admin);
  readonly formatoColones = (v: number) => colones(v);

  perfil = signal<Perfil | null>(null);
  metricas = signal<DashboardMetricas | null>(null);
  ingresos = signal<IngresoMensual[]>([]);
  estados = signal<SesionesPorEstado[]>([]);
  proximas = signal<SesionModel[]>([]);

  readonly tarjetas = computed(() => {
    const m = this.metricas();
    if (!m) {
      return [];
    }
    return [
      { titulo: 'Clientes', valor: String(m.total_clientes), icono: 'groups', color: 'bg-blue-600', ruta: '/cliente' },
      { titulo: 'Entrenadores', valor: String(m.total_entrenadores), icono: 'fitness_center', color: 'bg-violet-600', ruta: '/entrenador' },
      { titulo: 'Membresías activas', valor: String(m.membresias_activas), icono: 'card_membership', color: 'bg-emerald-600', ruta: '/membresia' },
      { titulo: 'Vencen en 7 días', valor: String(m.membresias_por_vencer), icono: 'warning', color: 'bg-amber-600', ruta: '/membresia' },
      { titulo: 'Sesiones hoy', valor: String(m.sesiones_hoy), icono: 'event', color: 'bg-cyan-600', ruta: '/sesion' },
      { titulo: 'Ingresos del mes', valor: colones(m.ingresos_mes), icono: 'payments', color: 'bg-red-600', ruta: '/reportes' },
    ];
  });

  readonly barrasIngresos = computed<BarraGrafico[]>(() =>
    this.ingresos().map((f) => ({ etiqueta: MESES[f.mes - 1], valor: Number(f.total) })));
  readonly barrasEstados = computed<BarraGrafico[]>(() =>
    this.estados().map((f) => ({ etiqueta: f.estado, valor: Number(f.cantidad) })));

  ngOnInit(): void {
    this.srvUsuario.perfil().subscribe({ next: (res) => this.perfil.set(res.data) });

    if (this.esAdmin()) {
      const hoy = new Date();
      this.srvReporte.dashboard().subscribe({ next: (res) => this.metricas.set(res.data) });
      this.srvReporte.ingresosMensuales(hoy.getFullYear()).subscribe({ next: (res) => this.ingresos.set(res.data) });
      this.srvReporte.sesionesPorEstado(`${hoy.getFullYear()}-01-01`, `${hoy.getFullYear()}-12-31`)
        .subscribe({ next: (res) => this.estados.set(res.data) });
    } else {
      // Próximas sesiones programadas del entrenador o del cliente
      const ahora = fechaISO(new Date());
      this.srvSesion.misSesiones().subscribe({
        next: (res) => this.proximas.set(res.data
          .filter((s) => s.estado === 'Programada' && s.fecha_hora.slice(0, 10) >= ahora)
          .sort((a, b) => a.fecha_hora.localeCompare(b.fecha_hora))
          .slice(0, 5)),
      });
    }
  }
}
