import { inject, Service } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Observable } from 'rxjs';
import { DialogoGeneral } from '../../components/forms/dialogo-general/dialogo-general';
import { FrmResetPassword } from '../../components/forms/frm-reset-password/frm-reset-password';
import { UsuarioService } from './usuario-service';
import { mensajeError } from '../helpers/mensaje-error';

// Avisos y confirmaciones reutilizando el diálogo general del proyecto
@Service()
export class DialogoService {
  private readonly dialog = inject(MatDialog);
  private readonly srvUsuario = inject(UsuarioService);

  alertar(icono: string, mensaje: string, textoAceptar = ' Aceptar ') {
    this.dialog.open(DialogoGeneral, {
      width: '30vw',
      minWidth: '18rem',
      maxWidth: '24rem',
      data: { icono, texto: mensaje, textoAceptar }
    });
  }

  // Devuelve true solo si el usuario presiona Aceptar
  confirmar(mensaje: string, textoAceptar = ' Sí ', textoCancelar = ' No '): Observable<boolean | undefined> {
    return this.dialog.open(DialogoGeneral, {
      width: '30vw',
      minWidth: '18rem',
      maxWidth: '24rem',
      data: { icono: 'help', texto: mensaje, textoAceptar, textoCancelar }
    }).afterClosed();
  }

  // Flujo completo de reseteo de contraseña (Admin)
  resetearPassword(usuarioId: number | undefined, nombre: string) {
    if (usuarioId === undefined) {
      return;
    }
    this.dialog.open<FrmResetPassword, unknown, string | undefined>(FrmResetPassword, {
      width: '50vw',
      minWidth: '18rem',
      maxWidth: '30rem',
      data: { nombre },
      disableClose: true
    }).afterClosed().subscribe((nueva) => {
      if (!nueva) {
        return;
      }
      this.srvUsuario.resetearPassword(usuarioId, nueva).subscribe({
        next: () => this.alertar('check', 'Contraseña reseteada'),
        error: (error) => this.alertar('error', mensajeError(error, 'No se pudo resetear la contraseña')),
      });
    });
  }
}
