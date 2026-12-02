import { Component, computed, effect, inject, OnInit, signal } from '@angular/core';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatIconModule } from '@angular/material/icon';
import { MatTableModule } from '@angular/material/table';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatDialogModule, MatDialog } from '@angular/material/dialog';
import { MatInputModule } from '@angular/material/input';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatExpansionModule } from '@angular/material/expansion';
import { form, FormField } from '@angular/forms/signals';
import { PlanService } from '../../shared/services/plan-service';
import { PlanCreateInput, PlanModel } from '../../shared/models/plan-model';
import { FrmPlan } from '../forms/frm-plan/frm-plan';
import { PrintService } from '../../shared/services/print.service';
import { DialogoService } from '../../shared/services/dialogo.service';
import { colones, mensajeError } from '../../shared/helpers/mensaje-error';

@Component({
  imports: [MatCardModule, MatButtonModule, MatIconModule, MatTableModule, MatTooltipModule,
    MatDialogModule, MatExpansionModule, MatFormFieldModule, MatInputModule,
    FormField, MatPaginatorModule],
  selector: 'app-plan-component',
  templateUrl: './plan-component.html',
})
export class PlanComponent implements OnInit {
  filtro : { nombre: string } = { nombre: '' };
  displayedColumns: string[] = ['id', 'nombre', 'duracion_dias', 'precio', 'activo', 'botonera'];
  dataSource = signal<PlanModel[]>([]);
  srvPlan = inject(PlanService);
  private readonly srvPrint = inject(PrintService);
  private readonly srvDialogo = inject(DialogoService);
  dialog = inject(MatDialog);
  panelFilterState = signal(false);
  readonly colones = colones;

  readonly opcionesPagina = [5, 10, 20];
  pageIndex = signal(0);
  pageSize = signal(5);
  totalPlanes = computed(() => this.srvPlan.planes.value()?.pagination?.total ?? 0);

  objFilter = signal({ nombre: '' });
  frmFilter = form(this.objFilter);

  constructor() {
    effect(() => {
      const respuesta = this.srvPlan.planes.value();
      if (respuesta !== undefined) {
        this.dataSource.set(respuesta.data);
      }
    });
  }
  private resetearFiltro() {
    this.filtro = { nombre: '' };
    this.filtrar();
  }
  private filtrar() {
    this.pageIndex.set(0);
    this.srvPlan.filtrar(this.filtro);
  }
  onPage(evento: PageEvent) {
    this.pageIndex.set(evento.pageIndex);
    this.pageSize.set(evento.pageSize);
    this.srvPlan.paginar(evento.pageIndex * evento.pageSize, evento.pageSize);
  }

  public mostrarDialogo(titulo: string, datos?: PlanModel) {
    const id = datos?.id;
    const dialogRef = this.dialog.open<FrmPlan, unknown, PlanCreateInput | false | undefined>(FrmPlan, {
      width: '50vw',
      minWidth: '18rem',
      maxWidth: '35rem',
      data: { title: titulo, data: datos },
      disableClose : true
    });
    dialogRef.afterClosed().subscribe((plan) => {
      if (plan === undefined || plan === false) {
        return;
      }
      this.srvPlan.guardar(plan, id).subscribe({
        complete: () => {
          this.srvPlan.recargar();
          this.srvDialogo.alertar('check', id === undefined ? 'Plan creado' : 'Plan actualizado');
        },
        error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo guardar el plan')),
      });
    });
  }

  onCreate() {
    this.mostrarDialogo('Nuevo Plan');
  }
  onEdit(plan: PlanModel) {
    this.mostrarDialogo('Editar Plan', plan);
  }
  onDelete(plan: PlanModel) {
    this.srvDialogo.confirmar(`¿Eliminar el plan ${plan.nombre}?`).subscribe((confirmado) => {
      if (confirmado !== true) {
        return;
      }
      this.srvPlan.eliminar(plan.id!).subscribe({
        next: () => {
          this.srvPlan.recargar();
          this.srvDialogo.alertar('check', 'Plan eliminado');
        },
        error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo eliminar el plan')),
      });
    });
  }
  onPrint(): void {
    const columnas = ['Id', 'Plan', 'Días', 'Precio', 'Estado'];
    const filas = this.dataSource().map((fila) => [
      fila.id?.toString() ?? '', fila.nombre, fila.duracion_dias.toString(), colones(fila.precio), fila.activo ? 'Activo' : 'Inactivo'
    ]);
    this.srvPrint.print(columnas, filas, 'Catálogo de planes');
  }
  onFilterClose() {
    this.objFilter.set({ nombre: '' });
    this.resetearFiltro();
    this.panelFilterState.set(false);
  }
  toggleFilterPanel(): void {
    this.panelFilterState.update((isOpen) => !isOpen);
  }
  onFilterChange() {
    // El evento (input) llega antes de que Signal Forms actualice el modelo:
    // se lee el filtro en la siguiente tarea para usar el valor ya escrito
    setTimeout(() => {
      this.filtro.nombre = this.objFilter().nombre;
      this.filtrar();
    });
  }

  ngOnInit(): void {
    this.resetearFiltro();
  }
}
