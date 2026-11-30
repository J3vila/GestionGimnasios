import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { NgTemplateOutlet } from '@angular/common';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatIconModule } from '@angular/material/icon';
import { MatTableModule } from '@angular/material/table';
import { MatTabsModule } from '@angular/material/tabs';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { form, FormField, max, min } from '@angular/forms/signals';
import { ReporteService } from '../../shared/services/reporte-service';
import { PrintService } from '../../shared/services/print.service';
import { DialogoService } from '../../shared/services/dialogo.service';
import {
  BarraGrafico, IngresoMensual, MembresiasPorPlan, SesionesPorEntrenador, SesionesPorEstado,
} from '../../shared/models/reporte-model';
import { GraficoBarras } from '../grafico-barras/grafico-barras';
import { colones, fechaISO, mensajeError } from '../../shared/helpers/mensaje-error';

const MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

@Component({
  imports: [MatCardModule, MatButtonModule, MatIconModule, MatTableModule, MatTabsModule,
    MatFormFieldModule, MatInputModule, FormField, GraficoBarras, NgTemplateOutlet],
  selector: 'app-reportes-component',
  templateUrl: './reportes-component.html',
})
export class ReportesComponent implements OnInit {
  private readonly srvReporte = inject(ReporteService);
  private readonly srvPrint = inject(PrintService);
  private readonly srvDialogo = inject(DialogoService);
  readonly colones = colones;
  readonly formatoColones = (v: number) => colones(v);
  readonly meses = MESES;

  // Filtros: año para ingresos y rango de fechas para los demás reportes
  objFiltro = signal({
    anio: new Date().getFullYear(),
    desde: `${new Date().getFullYear()}-01-01`,
    hasta: fechaISO(new Date()),
  });
  frmFiltro = form(this.objFiltro, (s) => {
    min(s.anio, 2000, {message: 'Año inválido'});
    max(s.anio, 2100, {message: 'Año inválido'});
  });

  ingresos = signal<IngresoMensual[]>([]);
  porPlan = signal<MembresiasPorPlan[]>([]);
  porEntrenador = signal<SesionesPorEntrenador[]>([]);
  porEstado = signal<SesionesPorEstado[]>([]);

  // Datos para los gráficos de barras
  readonly barrasIngresos = computed<BarraGrafico[]>(() =>
    this.ingresos().map((f) => ({ etiqueta: MESES[f.mes - 1], valor: Number(f.total) })));
  readonly barrasPlan = computed<BarraGrafico[]>(() =>
    this.porPlan().map((f) => ({ etiqueta: f.plan, valor: Number(f.cantidad) })));
  readonly barrasEntrenador = computed<BarraGrafico[]>(() =>
    this.porEntrenador().map((f) => ({ etiqueta: f.entrenador, valor: Number(f.total) })));
  readonly barrasEstado = computed<BarraGrafico[]>(() =>
    this.porEstado().map((f) => ({ etiqueta: f.estado, valor: Number(f.cantidad) })));

  readonly totalIngresos = computed(() => this.ingresos().reduce((suma, f) => suma + Number(f.total), 0));

  private get rango(): string {
    return `Del ${this.objFiltro().desde} al ${this.objFiltro().hasta}`;
  }

  consultarIngresos() {
    this.srvReporte.ingresosMensuales(Number(this.objFiltro().anio)).subscribe({
      next: (res) => this.ingresos.set(res.data),
      error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo generar el reporte')),
    });
  }
  consultarRango() {
    const { desde, hasta } = this.objFiltro();
    if (!desde || !hasta || desde > hasta) {
      this.srvDialogo.alertar('error', 'Indique un rango de fechas válido (desde ≤ hasta).');
      return;
    }
    const error = (e: unknown) => this.srvDialogo.alertar('error', mensajeError(e, 'No se pudo generar el reporte'));
    this.srvReporte.membresiasPorPlan(desde, hasta).subscribe({ next: (res) => this.porPlan.set(res.data), error });
    this.srvReporte.sesionesPorEntrenador(desde, hasta).subscribe({ next: (res) => this.porEntrenador.set(res.data), error });
    this.srvReporte.sesionesPorEstado(desde, hasta).subscribe({ next: (res) => this.porEstado.set(res.data), error });
  }

  exportarIngresos() {
    const filas = this.ingresos().map((f) => [MESES[f.mes - 1], String(f.cantidad), colones(f.total)]);
    filas.push(['Total', '', colones(this.totalIngresos())]);
    this.srvPrint.print(['Mes', 'Membresías', 'Ingresos'], filas, `Ingresos mensuales ${this.objFiltro().anio}`, true,
      { titulo: 'Ingresos por mes (₡)', barras: this.barrasIngresos(), formato: (v) => colones(v) });
  }
  exportarPlan() {
    const filas = this.porPlan().map((f) => [f.plan, String(f.cantidad), colones(f.total)]);
    this.srvPrint.print(['Plan', 'Membresías', 'Ingresos'], filas, 'Membresías por plan', true,
      { titulo: 'Cantidad de membresías por plan', barras: this.barrasPlan() }, this.rango);
  }
  exportarEntrenador() {
    const filas = this.porEntrenador().map((f) => [
      f.entrenador, String(f.programadas), String(f.completadas), String(f.canceladas), String(f.total)]);
    this.srvPrint.print(['Entrenador', 'Programadas', 'Completadas', 'Canceladas', 'Total'], filas, 'Sesiones por entrenador', true,
      { titulo: 'Total de sesiones por entrenador', barras: this.barrasEntrenador() }, this.rango);
  }
  exportarEstado() {
    const filas = this.porEstado().map((f) => [f.estado, String(f.cantidad)]);
    this.srvPrint.print(['Estado', 'Sesiones'], filas, 'Sesiones por estado', true,
      { titulo: 'Sesiones por estado', barras: this.barrasEstado() }, this.rango);
  }

  ngOnInit(): void {
    this.consultarIngresos();
    this.consultarRango();
  }
}
