import { Component, signal, inject, OnInit } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { AdministradorCreateInput, AdministradorModel } from '../../../shared/models/administrador-model';
import { form, FormField, FormRoot, maxLength, minLength, required } from '@angular/forms/signals';
import { matchesPattern, MENSAJE_PASSWORD, PATRONES } from '../../../shared/helpers/validadores';

interface AdministradorDialogData {
  title: string;
  data?: AdministradorModel;
  info?: boolean;
}

interface AdministradorForm {
  nombre_completo: string;
  username: string;
  password: string;
}

@Component({
  imports: [MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule, FormRoot, FormField],
  selector: 'app-frm-administrador',
  templateUrl: './frm-administrador.html',
})
export class FrmAdministrador implements OnInit {
  titulo: string = "";
  private readonly dialogRef = inject(MatDialogRef<FrmAdministrador, AdministradorCreateInput | undefined>);
  private readonly data = inject<AdministradorDialogData>(MAT_DIALOG_DATA);
  readonly isEditing = this.data.data !== undefined;
  readonly soloLectura = this.data.info === true;

  objAdministrador = signal<AdministradorForm>({ nombre_completo: '', username: '', password: '' });

  frmAdministrador = form(this.objAdministrador, (s) => {
    required(s.nombre_completo, {message: "El nombre es requerido"});
    minLength(s.nombre_completo, 11, {message: "El nombre debe tener al menos 11 caracteres"});
    maxLength(s.nombre_completo, 150, {message: "El nombre no puede tener más de 150 caracteres"});
    matchesPattern(s.nombre_completo, PATRONES.nombre, "Formato de nombre inválido (solo letras, de 2 a 4 palabras)");

    if (!this.isEditing) {
      required(s.username, {message: 'Nombre de usuario es requerido'});
      minLength(s.username, 8, {message: "El usuario debe tener al menos 8 caracteres"});
      maxLength(s.username, 16, {message: "El usuario no puede tener más de 16 caracteres"});
      matchesPattern(s.username, PATRONES.username, "Solo letras minúsculas y números");

      required(s.password, {message: 'Contraseña es requerida'});
      minLength(s.password, 8, {message: "La contraseña debe tener al menos 8 caracteres"});
      maxLength(s.password, 64, {message: "La contraseña no puede tener más de 64 caracteres"});
      matchesPattern(s.password, PATRONES.password, MENSAJE_PASSWORD);
    }
  }, {
    submission: {
      action: async () => {
        const datos = this.objAdministrador();
        const salida: AdministradorCreateInput = { nombre_completo: datos.nombre_completo.trim() };
        if (!this.isEditing) {
          salida.username = datos.username.trim();
          salida.password = datos.password;
        }
        this.dialogRef.close(salida);
      }
    }
  });

  ngOnInit() : void {
    this.titulo = this.data.title;
    if (this.data.data) {
      this.objAdministrador.set({
        nombre_completo: this.data.data.nombre_completo,
        username: this.data.data.username ?? '',
        password: '',
      });
    }
  }
}
