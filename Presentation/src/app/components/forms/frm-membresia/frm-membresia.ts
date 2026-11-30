import { Component, computed, signal, inject, OnInit } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { disabled, form, FormField, FormRoot, required } from '@angular/forms/signals';
import { MembresiaCreateInput, MembresiaModel } from '../../../shared/models/membresia-model';
import { ClienteModel } from '../../../shared/models/cliente-model';
import { PlanModel } from '../../../shared/models/plan-model';
import { ClienteService } from '../../../shared/services/cliente-service';
import { PlanService } from '../../../shared/services/plan-service';
import { enteroPositivo } from '../../../shared/helpers/validadores';
import { colones, fechaISO } from '../../../shared/helpers/mensaje-error';

interface MembresiaDialogData {
  title: string;
  data?: MembresiaModel;
}

interface MembresiaForm {
  cliente_id: string;
  plan_id: string;
  fecha_inicio: string;
}

@Component({
  imports: [MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule, FormRoot, FormField],
  selector: 'app-frm-membresia',
  templateUrl: './frm-membresia.html',
})
export class FrmMembresia implements OnInit {
  titulo: string = "";
  private readonly dialogRef = inject(MatDialogRef<FrmMembresia, MembresiaCreateInput | undefined>);
  private readonly data = inject<MembresiaDialogData>(MAT_DIALOG_DATA);
  private readonly srvCliente = inject(ClienteService);
  private readonly srvPlan = inject(PlanService);
  readonly isEditing = this.data.data !== undefined;
  clientes = signal<ClienteModel[]>([]);
  planes = signal<PlanModel[]>([]);
  readonly colones = colones;

  objMembresia = signal<MembresiaForm>({ cliente_id: '', plan_id: '', fecha_inicio: fechaISO(new Date()) });

  // Vista previa del plan elegido (fecha de fin y monto que calculará el sistema)
  readonly resumen = computed(() => {
    const plan = this.planes().find((p) => String(p.id) === this.objMembresia().plan_id);
    const inicio = this.objMembresia().fecha_inicio;
    if (!plan || !inicio) {
      return null;
    }
    const fin = new Date(inicio + 'T00:00:00');
    fin.setDate(fin.getDate() + plan.duracion_dias);
    return { fin: fechaISO(fin), monto: colones(plan.precio) };
  });

  frmMembresia = form(this.objMembresia, (s) => {
    required(s.cliente_id, {message: 'El cliente es requerido'});
    enteroPositivo(s.cliente_id, 'Cliente inválido');
    // el cliente de una membresía no se cambia al editar
    disabled(s.cliente_id, () => this.isEditing);
    required(s.plan_id, {message: 'El plan es requerido'});
    enteroPositivo(s.plan_id, 'Plan inválido');
    required(s.fecha_inicio, {message: 'La fecha de inicio es requerida'});
  }, {
    submission: {
      action: async () => {
        const datos = this.objMembresia();
        this.dialogRef.close({
          cliente_id: Number(datos.cliente_id),
          plan_id: Number(datos.plan_id),
          fecha_inicio: datos.fecha_inicio,
        });
      }
    }
  });

  ngOnInit() : void {
    this.titulo = this.data.title;
    this.srvCliente.listarTodos().subscribe({ next: (res) => this.clientes.set(res.data) });
    // solo se ofrecen planes activos (o el plan actual si se está editando)
    this.srvPlan.listarTodos().subscribe({
      next: (res) => this.planes.set(res.data.filter((p) => p.activo || p.id === this.data.data?.plan_id))
    });
    if (this.data.data) {
      this.objMembresia.set({
        cliente_id: String(this.data.data.cliente_id),
        plan_id: String(this.data.data.plan_id),
        fecha_inicio: this.data.data.fecha_inicio,
      });
    }
  }
}
