import { Component, signal, inject, OnInit } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { ClienteCreateInput, ClienteModel } from '../../../shared/models/cliente-model';
import { form, FormField, FormRoot, maxLength, minLength, required, RootFieldContext, validate } from '@angular/forms/signals';
import { matchesPattern, MENSAJE_PASSWORD, PATRONES } from '../../../shared/helpers/validadores';
import { fechaISO } from '../../../shared/helpers/mensaje-error';

interface ClienteDialogData {
  title: string;
  data?: ClienteModel;
  info?: boolean;
}

interface ClienteForm {
  cedula: string;
  nombre_completo: string;
  fecha_nacimiento: string;
  telefono: string;
  username: string;
  password: string;
}

@Component({
  imports: [
    MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule,
    FormRoot, FormField
  ],
  selector: 'app-frm-cliente',
  templateUrl: './frm-cliente.html',
})
export class FrmCliente implements OnInit {
  titulo: string = "";
  private readonly dialogRef = inject(MatDialogRef<FrmCliente, ClienteCreateInput | undefined>);
  private readonly data = inject<ClienteDialogData>(MAT_DIALOG_DATA);
  readonly isEditing = this.data.data !== undefined;
  readonly soloLectura = this.data.info === true;
  readonly hoy = fechaISO(new Date());

  objCliente = signal<ClienteForm>({
    cedula: '',
    nombre_completo: '',
    fecha_nacimiento: '',
    telefono: '',
    username: '',
    password: ''
  });

  frmCliente = form(this.objCliente, (s) => {
    required(s.cedula, {message: 'La cédula es requerida'});
    matchesPattern(s.cedula, PATRONES.cedula, 'Cédula de 9 dígitos o DIMEX de 12 dígitos iniciando con 5');

    required(s.nombre_completo, {message: "El nombre es requerido"});
    minLength(s.nombre_completo, 11, {message: "El nombre debe tener al menos 11 caracteres"});
    maxLength(s.nombre_completo, 150, {message: "El nombre no puede tener más de 150 caracteres"});
    matchesPattern(s.nombre_completo, PATRONES.nombre, "Formato de nombre inválido (solo letras, de 2 a 4 palabras)");

    required(s.fecha_nacimiento, {message: 'La fecha de nacimiento es requerida'});
    validate(s.fecha_nacimiento, (context: RootFieldContext<string>) =>
      context.value() && context.value() > this.hoy
        ? { kind: 'futura', message: 'La fecha de nacimiento no puede ser futura' }
        : null);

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

    matchesPattern(s.telefono, PATRONES.telefono, "Formato de teléfono inválido (####-####)", true);
  }, {
    submission: {
      action: async () => {
        const datos = this.objCliente();
        const salida: ClienteCreateInput = {
          cedula: datos.cedula.trim(),
          nombre_completo: datos.nombre_completo.trim(),
          fecha_nacimiento: datos.fecha_nacimiento,
          telefono: datos.telefono.trim(),
        };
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
      this.objCliente.set({
        cedula: this.data.data.cedula,
        nombre_completo: this.data.data.nombre_completo,
        fecha_nacimiento: this.data.data.fecha_nacimiento,
        telefono: this.data.data.telefono ?? '',
        username: '',
        password: '',
      });
    }
  }
}
