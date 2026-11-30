export interface IToken {
    token : string;
    tkRef : string;
}
export interface LoginForm {
    username : string;
    password : string;
}
// Respuesta paginada estándar de la API (filter/{offset}/{limit})
export interface RespuestaPaginada<T> {
  data: T[];
  pagination: {
    offset: number;
    limit: number;
    total: number;
  };
}
export interface RespuestaUno<T> {
  data: T | null;
}
export interface RespuestaLista<T> {
  data: T[];
}
// Perfil del usuario del token
export interface Perfil {
  id: number;
  username: string;
  rol_id: number;
  nombre_completo: string;
  cliente_id: number | null;
  entrenador_id: number | null;
  administrador_id: number | null;
}
export interface Especialidad {
  id: number;
  nombre: string;
}
