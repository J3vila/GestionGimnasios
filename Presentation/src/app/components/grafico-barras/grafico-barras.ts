import { Component, computed, input } from '@angular/core';
import { BarraGrafico } from '../../shared/models/reporte-model';

// Gráfico de barras horizontales hecho con HTML y Tailwind (sin librerías externas)
@Component({
  imports: [],
  selector: 'app-grafico-barras',
  templateUrl: './grafico-barras.html',
})
export class GraficoBarras {
  readonly titulo = input<string>('');
  readonly barras = input<BarraGrafico[]>([]);
  readonly formato = input<(valor: number) => string>((v: number) => v.toString());

  private readonly colores = ['bg-blue-600', 'bg-emerald-600', 'bg-amber-600', 'bg-red-600', 'bg-violet-600', 'bg-cyan-600'];

  readonly filas = computed(() => {
    const barras = this.barras();
    const maximo = Math.max(...barras.map((b) => b.valor), 1);
    return barras.map((b, i) => ({
      ...b,
      porcentaje: Math.round((b.valor / maximo) * 100),
      color: this.colores[i % this.colores.length],
    }));
  });

  readonly descripcion = computed(() =>
    this.barras().map((b) => `${b.etiqueta}: ${this.formato()(b.valor)}`).join(', '));
}
