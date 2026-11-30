import { Component, signal, inject, OnInit } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { form, FormField, FormRoot, maxLength, required, RootFieldContext, validate } from '@angular/forms/signals';
import { SesionCreateInput, SesionModel } from '../../../shared/models/sesion-model';
import { ClienteModel } from '../../../shared/models/cliente-model';
import { EntrenadorModel } from '../../../shared/models/entrenador-model';
import { ClienteService } from '../../../shared/services/cliente-service';
import { EntrenadorService } from '../../../shared/services/entrenador-service';
import { enteroPositivo } from '../../../shared/helpers/validadores';
import { fechaISO } from '../../../shared/helpers/mensaje-error';

interface SesionDialogData {
  title: string;
  data?: SesionModel;
}

interface SesionForm {
  cliente_id: string;
  entrenador_id: string;
  fecha_hora: string;   // formato del input datetime-local: YYYY-MM-DDTHH:mm
  objetivo: string;
}

// Hora local actual en formato datetime-local (para el mínimo del input)
function ahoraLocal(): string {
  const ahora = new Date();
  return `${fechaISO(ahora)}T${String(ahora.getHours()).padStart(2, '0')}:${String(ahora.getMinutes()).padStart(2, '0')}`;
}

@Component({
  imports: [MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule, FormRoot, FormField],
  selector: 'app-frm-sesion',
  templateUrl: './frm-sesion.html',
})
export class FrmSesion implements OnInit {
  titulo: string = "";
  private readonly dialogRef = inject(MatDialogRef<FrmSesion, SesionCreateInput | undefined>);
  private readonly data = inject<SesionDialogData>(MAT_DIALOG_DATA);
  private readonly srvCliente = inject(ClienteService);
  private readonly srvEntrenador = inject(EntrenadorService);
  clientes = signal<ClienteModel[]>([]);
  entrenadores = signal<EntrenadorModel[]>([]);

  objSesion = signal<SesionForm>({ cliente_id: '', entrenador_id: '', fecha_hora: '', objetivo: '' });

  frmSesion = form(this.objSesion, (s) => {
    required(s.cliente_id, {message: 'El cliente es requerido'});
    enteroPositivo(s.cliente_id, 'Cliente inválido');
    required(s.entrenador_id, {message: 'El entrenador es requerido'});
    enteroPositivo(s.entrenador_id, 'Entrenador inválido');
    required(s.fecha_hora, {message: 'La fecha y hora son requeridas'});
    // RN-01: no se reserva en el pasado
    validate(s.fecha_hora, (context: RootFieldContext<string>) =>
      context.value() && context.value() <= ahoraLocal()
        ? { kind: 'pasado', message: 'No se puede reservar una sesión en el pasado' }
        : null);
    // RN-06: objetivo opcional de máximo 500 caracteres
    maxLength(s.objetivo, 500, {message: 'El objetivo no puede tener más de 500 caracteres'});
  }, {
    submission: {
      action: async () => {
        const datos = this.objSesion();
        this.dialogRef.close({
          cliente_id: Number(datos.cliente_id),
          entrenador_id: Number(datos.entrenador_id),
          // la API intercambia la fecha en formato Y-m-d H:i:s (RN-08)
          fecha_hora: datos.fecha_hora.replace('T', ' ') + ':00',
          objetivo: datos.objetivo.trim() || null,
        });
      }
    }
  });

  ngOnInit() : void {
    this.titulo = this.data.title;
    this.srvCliente.listarTodos().subscribe({ next: (res) => this.clientes.set(res.data) });
    this.srvEntrenador.listarTodos().subscribe({ next: (res) => this.entrenadores.set(res.data) });
    if (this.data.data) {
      this.objSesion.set({
        cliente_id: String(this.data.data.cliente_id),
        entrenador_id: String(this.data.data.entrenador_id),
        fecha_hora: this.data.data.fecha_hora.slice(0, 16).replace(' ', 'T'),
        objetivo: this.data.data.objetivo ?? '',
      });
    }
  }
}
