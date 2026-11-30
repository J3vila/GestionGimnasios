import { Component, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { form, FormField, FormRoot, maxLength, minLength, required } from '@angular/forms/signals';
import { matchesPattern, MENSAJE_PASSWORD, PATRONES } from '../../../shared/helpers/validadores';

// Diálogo del Admin para asignar una contraseña temporal a otro usuario
@Component({
  imports: [MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule, FormRoot, FormField],
  selector: 'app-frm-reset-password',
  templateUrl: './frm-reset-password.html',
})
export class FrmResetPassword {
  private readonly dialogRef = inject(MatDialogRef<FrmResetPassword, string | undefined>);
  readonly data = inject<{ nombre: string }>(MAT_DIALOG_DATA);

  objReset = signal({ nueva: '' });

  frmReset = form(this.objReset, (s) => {
    required(s.nueva, { message: 'La contraseña temporal es requerida' });
    minLength(s.nueva, 8, { message: 'Debe tener al menos 8 caracteres' });
    maxLength(s.nueva, 64, { message: 'No puede tener más de 64 caracteres' });
    matchesPattern(s.nueva, PATRONES.password, MENSAJE_PASSWORD);
  }, {
    submission: {
      action: async () => {
        this.dialogRef.close(this.objReset().nueva);
      }
    }
  });
}
