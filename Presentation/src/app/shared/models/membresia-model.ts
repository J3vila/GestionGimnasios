export type EstadoMembresia = 'Activa' | 'Vencida' | 'Cancelada';
export interface MembresiaModel {
  id?: number;
  cliente_id: number;
  cliente?: string;
  plan_id: number;
  plan?: string;
  fecha_inicio: string;
  fecha_fin?: string;
  monto?: number;
  estado?: EstadoMembresia;
}
export interface MembresiaCreateInput {
  cliente_id: number;
  plan_id: number;
  fecha_inicio: string;
}
export type MembresiaUpdateInput = Partial<Omit<MembresiaCreateInput, 'cliente_id'>>;
