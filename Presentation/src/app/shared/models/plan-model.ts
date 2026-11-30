export interface PlanModel {
  id?: number;
  nombre: string;
  duracion_dias: number;
  precio: number;
  descripcion?: string | null;
  activo: boolean;
}
export type PlanCreateInput = Omit<PlanModel, 'id'>;
