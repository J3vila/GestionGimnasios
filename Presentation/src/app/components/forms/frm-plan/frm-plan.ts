import { Component, signal, inject, OnInit } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { PlanCreateInput, PlanModel } from '../../../shared/models/plan-model';

import { form, FormField, FormRoot, max, maxLength, min, minLength, required } from '@angular/forms/signals';

// Modelo del formulario (la descripción siempre es texto)
interface PlanForm {
  nombre: string;
  duracion_dias: number;
  precio: number;
  descripcion: string;
  activo: boolean;
}

interface PlanDialogData {
  title: string;
  data?: PlanModel;
}

@Component({
  imports: [MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule, FormRoot, FormField],
  selector: 'app-frm-plan',
  templateUrl: './frm-plan.html',
})
export class FrmPlan implements OnInit {
  titulo: string = "";
  private readonly dialogRef = inject(MatDialogRef<FrmPlan, PlanCreateInput | undefined>);
  private readonly data = inject<PlanDialogData>(MAT_DIALOG_DATA);

  objPlan = signal<PlanForm>({
    nombre: '',
    duracion_dias: 30,
    precio: 0,
    descripcion: '',
    activo: true
  });

  frmPlan = form(this.objPlan, (s) => {
    required(s.nombre, {message: 'El nombre es requerido'});
    minLength(s.nombre, 3, {message: 'El nombre debe tener al menos 3 caracteres'});
    maxLength(s.nombre, 100, {message: 'El nombre no puede tener más de 100 caracteres'});
    required(s.duracion_dias, {message: 'La duración es requerida'});
    min(s.duracion_dias, 1, {message: 'La duración debe ser de al menos 1 día'});
    max(s.duracion_dias, 3650, {message: 'La duración no puede superar 10 años'});
    maxLength(s.descripcion, 255, {message: 'La descripción no puede tener más de 255 caracteres'});
    required(s.precio, {message: 'El precio es requerido'});
    min(s.precio, 1, {message: 'El precio debe ser mayor a 0'});
  }, {
    submission: {
      action: async () => {
        const datos = this.objPlan();
        this.dialogRef.close({
          nombre: datos.nombre.trim(),
          duracion_dias: Number(datos.duracion_dias),
          precio: Number(datos.precio),
          descripcion: datos.descripcion.trim(),
          activo: datos.activo,
        });
      }
    }
  });

  ngOnInit() : void {
    this.titulo = this.data.title;
    if (this.data.data) {
      this.objPlan.set({
        nombre: this.data.data.nombre,
        duracion_dias: this.data.data.duracion_dias,
        precio: Number(this.data.data.precio),
        descripcion: this.data.data.descripcion ?? '',
        activo: this.data.data.activo,
      });
    }
  }
}
