import { Component, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { form, FormField, FormRoot, maxLength, minLength, required, RootFieldContext, validate } from '@angular/forms/signals';
import { CambioPassword, UsuarioService } from '../../shared/services/usuario-service';
import { DialogoService } from '../../shared/services/dialogo.service';
import { matchesPattern, MENSAJE_PASSWORD, PATRONES } from '../../shared/helpers/validadores';
import { mensajeError } from '../../shared/helpers/mensaje-error';

// Cualquier usuario autenticado cambia su propia contraseña (el backend toma el usuario del token)
@Component({
  imports: [MatCardModule, MatButtonModule, MatFormFieldModule, MatInputModule, FormRoot, FormField],
  selector: 'app-cambiar-password',
  templateUrl: './cambiar-password.html',
})
export class CambiarPassword {
  private readonly srvUsuario = inject(UsuarioService);
  private readonly srvDialogo = inject(DialogoService);
  private readonly router = inject(Router);

  objPassword = signal<CambioPassword>({ actual: '', nueva: '', confirmacion: '' });

  frmPassword = form(this.objPassword, (s) => {
    required(s.actual, { message: 'La contraseña actual es requerida' });
    required(s.nueva, { message: 'La nueva contraseña es requerida' });
    minLength(s.nueva, 8, { message: 'Debe tener al menos 8 caracteres' });
    maxLength(s.nueva, 64, { message: 'No puede tener más de 64 caracteres' });
    matchesPattern(s.nueva, PATRONES.password, MENSAJE_PASSWORD);
    validate(s.nueva, (context: RootFieldContext<string>) =>
      context.value() && context.value() === this.objPassword().actual
        ? { kind: 'igual', message: 'La nueva contraseña debe ser distinta de la actual' }
        : null);
    required(s.confirmacion, { message: 'Confirme la nueva contraseña' });
    validate(s.confirmacion, (context: RootFieldContext<string>) =>
      context.value() !== this.objPassword().nueva
        ? { kind: 'coincide', message: 'La confirmación no coincide' }
        : null);
  }, {
    submission: {
      action: async () => {
        this.srvUsuario.cambiarPassword(this.objPassword()).subscribe({
          next: () => {
            this.srvDialogo.alertar('check', 'Contraseña actualizada correctamente');
            this.router.navigate(['/home']);
          },
          error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo cambiar la contraseña')),
        });
      }
    }
  });
}
