export type EstadoSesion = 'Programada' | 'Completada' | 'Cancelada';
export interface SesionModel {
  id?: number;
  cliente_id: number;
  cliente?: string;
  entrenador_id: number;
  entrenador?: string;
  especialidad?: string;
  fecha_hora: string;
  estado?: EstadoSesion;
  objetivo?: string | null;
}
export interface SesionCreateInput {
  cliente_id: number;
  entrenador_id: number;
  fecha_hora: string;
  objetivo?: string | null;
}
