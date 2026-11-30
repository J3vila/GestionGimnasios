import { Injectable } from '@angular/core';
import { Capacitor } from '@capacitor/core';
import { Camera, CameraDirection, CameraResultType, CameraSource } from '@capacitor/camera';
import { Preferences } from '@capacitor/preferences';
import { Perfil } from '../models/interfaces';
import { Roles } from '../models/roles';

export interface ResumenCarneLocal {
  id: number;
  username: string;
  nombre_completo: string;
  rol: string;
  codigo: string;
  actualizadaEn: string;
}

const PREFIJO_FOTO = 'gimnasio_carne_foto_';
const PREFIJO_RESUMEN = 'gimnasio_carne_resumen_';
const MAX_DIMENSION_WEB = 400;
const UMBRAL_COMPRESION_WEB = 180_000;

export function etiquetaRol(rolId: number): string {
  switch (rolId) {
    case Roles.Admin:
      return 'Administrador';
    case Roles.Entrenador:
      return 'Entrenador';
    case Roles.Cliente:
      return 'Cliente';
    default:
      return 'Usuario';
  }
}

export function construirCodigoCarne(perfil: Perfil): string {
  if (perfil.rol_id === Roles.Admin) {
    return `GYM-ADM-${String(perfil.administrador_id ?? perfil.id).padStart(4, '0')}`;
  }
  if (perfil.rol_id === Roles.Entrenador) {
    return `GYM-ENT-${String(perfil.entrenador_id ?? perfil.id).padStart(4, '0')}`;
  }
  return `GYM-CLI-${String(perfil.cliente_id ?? perfil.id).padStart(4, '0')}`;
}

/**
 * Integración con hardware del dispositivo mediante plugins nativos de Capacitor 8:
 *  - @capacitor/camera: captura de fotografía con cámara o galería del dispositivo.
 *  - @capacitor/preferences: persistencia local nativa (SharedPreferences en Android).
 */
@Injectable({ providedIn: 'root' })
export class CarneDispositivoService {
  esPlataformaNativa(): boolean {
    return Capacitor.isNativePlatform();
  }

  plataforma(): string {
    return Capacitor.getPlatform();
  }

  async obtenerFoto(usuarioId: number): Promise<string | null> {
    const { value } = await Preferences.get({ key: `${PREFIJO_FOTO}${usuarioId}` });
    return value ?? null;
  }

  async guardarFoto(usuarioId: number, dataUrl: string): Promise<void> {
    await Preferences.set({ key: `${PREFIJO_FOTO}${usuarioId}`, value: dataUrl });
  }

  async eliminarFoto(usuarioId: number): Promise<void> {
    await Preferences.remove({ key: `${PREFIJO_FOTO}${usuarioId}` });
  }

  async obtenerResumen(usuarioId: number): Promise<ResumenCarneLocal | null> {
    const { value } = await Preferences.get({ key: `${PREFIJO_RESUMEN}${usuarioId}` });
    if (!value) {
      return null;
    }
    try {
      return JSON.parse(value) as ResumenCarneLocal;
    } catch {
      return null;
    }
  }

  async guardarResumen(usuarioId: number, perfil: Perfil): Promise<ResumenCarneLocal> {
    const resumen: ResumenCarneLocal = {
      id: perfil.id,
      username: perfil.username,
      nombre_completo: perfil.nombre_completo,
      rol: etiquetaRol(perfil.rol_id),
      codigo: construirCodigoCarne(perfil),
      actualizadaEn: new Date().toLocaleString('es-CR'),
    };
    await Preferences.set({
      key: `${PREFIJO_RESUMEN}${usuarioId}`,
      value: JSON.stringify(resumen),
    });
    return resumen;
  }

  /**
   * Abre la cámara nativa (Android) o selector de archivo/cámara (web) y devuelve
   * la imagen en formato DataURL. Devuelve null si la persona cancela la operación.
   */
  async capturarFoto(origen: 'camara' | 'galeria' = 'camara'): Promise<string | null> {
    try {
      const foto = await Camera.getPhoto({
        quality: 75,
        width: MAX_DIMENSION_WEB,
        allowEditing: false,
        resultType: CameraResultType.DataUrl,
        source: origen === 'camara' ? CameraSource.Camera : CameraSource.Photos,
        direction: CameraDirection.Front,
        webUseInput: true,
        promptLabelHeader: 'Foto del carné digital',
        promptLabelPhoto: 'Elegir de galería',
        promptLabelPicture: 'Tomar foto',
        promptLabelCancel: 'Cancelar',
      });

      if (!foto.dataUrl) {
        return null;
      }

      // En Android Capacitor ya redimensiona; en web reducimos si la imagen elegida es grande
      if (!this.esPlataformaNativa() && foto.dataUrl.length > UMBRAL_COMPRESION_WEB) {
        return await this.reducirImagenWeb(foto.dataUrl);
      }

      return foto.dataUrl;
    } catch (error: unknown) {
      const mensaje = error instanceof Error ? error.message : String(error ?? '');
      if (/cancel/i.test(mensaje)) {
        return null;
      }
      throw new Error('No se pudo acceder a la cámara o galería del dispositivo.');
    }
  }

  private reducirImagenWeb(dataUrl: string): Promise<string> {
    if (typeof document === 'undefined' || typeof Image === 'undefined') {
      return Promise.resolve(dataUrl);
    }

    return new Promise((resolve) => {
      const img = new Image();
      img.onload = () => {
        const escala = Math.min(1, MAX_DIMENSION_WEB / Math.max(img.width, img.height, 1));
        const ancho = Math.max(1, Math.round(img.width * escala));
        const alto = Math.max(1, Math.round(img.height * escala));
        const canvas = document.createElement('canvas');
        canvas.width = ancho;
        canvas.height = alto;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
          resolve(dataUrl);
          return;
        }
        ctx.drawImage(img, 0, 0, ancho, alto);
        resolve(canvas.toDataURL('image/jpeg', 0.75));
      };
      img.onerror = () => resolve(dataUrl);
      img.src = dataUrl;
    });
  }
}
