export interface ClienteModel {
  id?: number;
  usuario_id?: number;
  cedula: string;
  nombre_completo: string;
  fecha_nacimiento: string;
  telefono?: string;
  username?: string;
  password?: string;
}
export type ClienteCreateInput = Omit<ClienteModel, 'id' | 'usuario_id'>;
