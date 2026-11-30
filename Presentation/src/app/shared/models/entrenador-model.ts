export interface EntrenadorModel {
  id?: number;
  usuario_id?: number;
  especialidad_id: number;
  especialidad_nombre?: string;
  nombre_completo: string;
  certificacion: string;
  telefono?: string;
  username?: string;
  password?: string;
}
export type EntrenadorCreateInput = Omit<EntrenadorModel, 'id' | 'usuario_id' | 'especialidad_nombre'>;
