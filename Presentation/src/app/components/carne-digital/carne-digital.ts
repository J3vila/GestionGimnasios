import { Component, computed, effect, inject, input, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { Perfil } from '../../shared/models/interfaces';
import { AuthService } from '../../shared/services/auth.service';
import {
  CarneDispositivoService,
  construirCodigoCarne,
  etiquetaRol,
  ResumenCarneLocal,
} from '../../shared/services/carne-dispositivo.service';
import { DialogoService } from '../../shared/services/dialogo.service';

@Component({
  imports: [MatButtonModule, MatIconModule],
  selector: 'app-carne-digital',
  templateUrl: './carne-digital.html',
})
export class CarneDigital {
  private readonly srvCarne = inject(CarneDispositivoService);
  private readonly srvAuth = inject(AuthService);
  private readonly srvDialogo = inject(DialogoService);

  readonly perfil = input<Perfil | null>(null);

  readonly foto = signal<string | null>(null);
  readonly resumenLocal = signal<ResumenCarneLocal | null>(null);
  readonly procesando = signal(false);
  readonly aviso = signal('');

  readonly usuarioId = computed<number | null>(() => {
    const idPerfil = this.perfil()?.id;
    if (idPerfil) {
      return idPerfil;
    }
    const idSesion = Number(this.srvAuth.userActualS().id);
    return Number.isFinite(idSesion) && idSesion > 0 ? idSesion : null;
  });

  readonly nombreMostrado = computed(
    () =>
      this.perfil()?.nombre_completo ??
      this.resumenLocal()?.nombre_completo ??
      this.srvAuth.userActualS().username ??
      'Usuario'
  );

  readonly usernameMostrado = computed(
    () => this.perfil()?.username ?? this.resumenLocal()?.username ?? this.srvAuth.userActualS().username ?? ''
  );

  readonly rolMostrado = computed(() => {
    const p = this.perfil();
    if (p) {
      return etiquetaRol(p.rol_id);
    }
    if (this.resumenLocal()?.rol) {
      return this.resumenLocal()!.rol;
    }
    return etiquetaRol(this.srvAuth.userActualS().rol_id);
  });

  readonly codigoMostrado = computed(() => {
    const p = this.perfil();
    if (p) {
      return construirCodigoCarne(p);
    }
    return this.resumenLocal()?.codigo ?? '';
  });

  readonly origenAlmacenamiento = computed(() =>
    this.srvCarne.esPlataformaNativa()
      ? 'Guardado localmente en Android'
      : 'Guardado localmente en este dispositivo'
  );

  constructor() {
    effect(() => {
      const uid = this.usuarioId();
      const perfilActual = this.perfil();
      if (!uid) {
        this.foto.set(null);
        this.resumenLocal.set(null);
        return;
      }
      void this.sincronizarConDispositivo(uid, perfilActual);
    });
  }

  private async sincronizarConDispositivo(uid: number, perfilActual: Perfil | null): Promise<void> {
    try {
      const [fotoGuardada, resumenGuardado] = await Promise.all([
        this.srvCarne.obtenerFoto(uid),
        this.srvCarne.obtenerResumen(uid),
      ]);
      this.foto.set(fotoGuardada);
      if (perfilActual) {
        const actualizado = await this.srvCarne.guardarResumen(uid, perfilActual);
        this.resumenLocal.set(actualizado);
      } else if (resumenGuardado) {
        this.resumenLocal.set(resumenGuardado);
      }
    } catch {
      // Si el almacenamiento local no está disponible, se continúa mostrando el perfil del servidor
    }
  }

  async capturar(origen: 'camara' | 'galeria'): Promise<void> {
    const uid = this.usuarioId();
    if (!uid || this.procesando()) {
      return;
    }

    this.procesando.set(true);
    this.aviso.set('');
    try {
      const dataUrl = await this.srvCarne.capturarFoto(origen);
      if (!dataUrl) {
        return;
      }
      await this.srvCarne.guardarFoto(uid, dataUrl);
      this.foto.set(dataUrl);
      this.aviso.set('Foto del carné guardada localmente en el dispositivo.');
    } catch (error: unknown) {
      const mensaje = error instanceof Error ? error.message : 'No se pudo capturar la fotografía.';
      this.srvDialogo.alertar('error', mensaje);
    } finally {
      this.procesando.set(false);
    }
  }

  quitarFoto(): void {
    const uid = this.usuarioId();
    if (!uid || !this.foto() || this.procesando()) {
      return;
    }

    this.srvDialogo
      .confirmar('¿Desea eliminar la foto del carné guardada en este dispositivo?')
      .subscribe(async (confirmado) => {
        if (!confirmado) {
          return;
        }
        this.procesando.set(true);
        try {
          await this.srvCarne.eliminarFoto(uid);
          this.foto.set(null);
          this.aviso.set('Foto eliminada del almacenamiento local.');
        } catch {
          this.srvDialogo.alertar('error', 'No se pudo eliminar la foto guardada.');
        } finally {
          this.procesando.set(false);
        }
      });
  }
}
