import { Component, signal, inject, OnInit } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { EntrenadorCreateInput, EntrenadorModel } from '../../../shared/models/entrenador-model';
import { Especialidad } from '../../../shared/models/interfaces';
import { EntrenadorService } from '../../../shared/services/entrenador-service';
import { form, FormField, FormRoot, maxLength, minLength, required } from '@angular/forms/signals';
import { enteroPositivo, matchesPattern, MENSAJE_PASSWORD, PATRONES } from '../../../shared/helpers/validadores';

interface EntrenadorDialogData {
  title: string;
  data?: EntrenadorModel;
  info?: boolean;
}

// Modelo del formulario: la especialidad viene de un <select>, por eso es texto
interface EntrenadorForm {
  especialidad_id: string;
  nombre_completo: string;
  certificacion: string;
  telefono: string;
  username: string;
  password: string;
}

@Component({
  imports: [
    MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule,
    FormRoot, FormField
  ],
  selector: 'app-frm-entrenador',
  templateUrl: './frm-entrenador.html',
})
export class FrmEntrenador implements OnInit {
  titulo: string = "";
  private readonly dialogRef = inject(MatDialogRef<FrmEntrenador, EntrenadorCreateInput | undefined>);
  private readonly srvEntrenador = inject(EntrenadorService);
  private readonly data = inject<EntrenadorDialogData>(MAT_DIALOG_DATA);
  readonly isEditing = this.data.data !== undefined;
  readonly soloLectura = this.data.info === true;
  especialidades = signal<Especialidad[]>([]);

  objEntrenador = signal<EntrenadorForm>({
    especialidad_id: '',
    nombre_completo: '',
    certificacion: '',
    telefono: '',
    username: '',
    password: ''
  });

  frmEntrenador = form(this.objEntrenador, (s) => {
    required(s.especialidad_id, {message: "Especialidad es requerida"});
    enteroPositivo(s.especialidad_id, 'Especialidad inválida');

    required(s.nombre_completo, {message: "El nombre es requerido"});
    minLength(s.nombre_completo, 11, {message: "El nombre debe tener al menos 11 caracteres"});
    maxLength(s.nombre_completo, 150, {message: "El nombre no puede tener más de 150 caracteres"});
    matchesPattern(s.nombre_completo, PATRONES.nombre, "Formato de nombre inválido (solo letras, de 2 a 4 palabras)");

    required(s.certificacion, {message: "Certificación es requerida"});
    maxLength(s.certificacion, 50, {message: 'La certificación no puede contener más de 50 caracteres'});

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

    matchesPattern(s.telefono, PATRONES.telefono, "Formato de teléfono inválido (####-####)", true); // opcional, igual que en el backend
  }, {
    submission: {
      action: async () => {
        const datos = this.objEntrenador();
        const salida: EntrenadorCreateInput = {
          especialidad_id: Number(datos.especialidad_id),
          nombre_completo: datos.nombre_completo.trim(),
          certificacion: datos.certificacion.trim(),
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
    this.srvEntrenador.especialidades().subscribe({
      next: (res) => this.especialidades.set(res.data)
    });
    if (this.data.data) {
      this.objEntrenador.set({
        especialidad_id: String(this.data.data.especialidad_id),
        nombre_completo: this.data.data.nombre_completo,
        certificacion: this.data.data.certificacion,
        telefono: this.data.data.telefono ?? '',
        username: '',
        password: '',
      });
    }
  }
}
