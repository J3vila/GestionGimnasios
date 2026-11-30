export interface DashboardMetricas {
  total_clientes: number;
  total_entrenadores: number;
  membresias_activas: number;
  membresias_por_vencer: number;
  sesiones_hoy: number;
  ingresos_mes: number;
}
export interface IngresoMensual {
  mes: number;
  cantidad: number;
  total: number;
}
export interface MembresiasPorPlan {
  plan: string;
  cantidad: number;
  total: number;
}
export interface SesionesPorEntrenador {
  entrenador: string;
  programadas: number;
  completadas: number;
  canceladas: number;
  total: number;
}
export interface SesionesPorEstado {
  estado: string;
  cantidad: number;
}
// Datos para un gráfico de barras (web y PDF)
export interface BarraGrafico {
  etiqueta: string;
  valor: number;
}
