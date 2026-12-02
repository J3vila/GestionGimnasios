import { Component, computed, effect, inject, OnInit, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { BreakpointObserver, Breakpoints } from '@angular/cdk/layout';
import { map } from 'rxjs';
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
import { MembresiaService } from '../../shared/services/membresia-service';
import { MembresiaCreateInput, MembresiaModel } from '../../shared/models/membresia-model';
import { FrmMembresia } from '../forms/frm-membresia/frm-membresia';
import { PrintService } from '../../shared/services/print.service';
import { DialogoService } from '../../shared/services/dialogo.service';
import { AuthService } from '../../shared/services/auth.service';
import { Roles } from '../../shared/models/roles';
import { colones, mensajeError } from '../../shared/helpers/mensaje-error';

type FilterForm = {
  cliente: string;
  plan: string;
  estado: string;
  desde: string;
  hasta: string;
};

@Component({
  imports: [MatCardModule, MatButtonModule, MatIconModule, MatTableModule, MatTooltipModule,
    MatDialogModule, MatExpansionModule, MatFormFieldModule, MatInputModule,
    FormField, MatPaginatorModule],
  selector: 'app-membresia-component',
  templateUrl: './membresia-component.html',
})
export class MembresiaComponent implements OnInit {
  dataSource = signal<MembresiaModel[]>([]);
  srvMembresia = inject(MembresiaService);
  private readonly srvPrint = inject(PrintService);
  private readonly srvDialogo = inject(DialogoService);
  private readonly srvAuth = inject(AuthService);
  dialog = inject(MatDialog);
  panelFilterState = signal(false);
  readonly colones = colones;
  // El Admin gestiona todas; el Cliente solo consulta las suyas
  readonly esAdmin = computed(() => this.srvAuth.userActualS().rol_id === Roles.Admin);
  readonly estados = ['Activa', 'Vencida', 'Cancelada'];

  private readonly isMobile = toSignal(
    inject(BreakpointObserver).observe([Breakpoints.XSmall]).pipe(map((r) => r.matches)),
    { initialValue: false }
  );
  readonly displayedColumns = computed(() => {
    if (this.esAdmin()) {
      return this.isMobile()
        ? ['cliente', 'plan', 'estado', 'botonera']
        : ['id', 'cliente', 'plan', 'fecha_inicio', 'fecha_fin', 'monto', 'estado', 'botonera'];
    }
    return this.isMobile()
      ? ['plan', 'fecha_fin', 'estado']
      : ['id', 'plan', 'fecha_inicio', 'fecha_fin', 'monto', 'estado'];
  });

  readonly opcionesPagina = [5, 10, 20];
  pageIndex = signal(0);
  pageSize = signal(5);
  totalMembresias = computed(() => this.srvMembresia.membresias.value()?.pagination?.total ?? 0);

  private readonly filtroVacio: FilterForm = { cliente: '', plan: '', estado: '', desde: '', hasta: '' };
  objFilter = signal<FilterForm>({ ...this.filtroVacio });
  frmFilter = form(this.objFilter);

  constructor() {
    effect(() => {
      const respuesta = this.srvMembresia.membresias.value();
      if (respuesta !== undefined && this.esAdmin()) {
        this.dataSource.set(respuesta.data);
      }
    });
  }

  private cargarMisMembresias() {
    this.srvMembresia.misMembresias().subscribe({
      next: (res) => this.dataSource.set(res.data),
      error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudieron cargar sus membresías')),
    });
  }
  private refrescar() {
    if (this.esAdmin()) {
      this.srvMembresia.recargar();
    } else {
      this.cargarMisMembresias();
    }
  }
  private filtrar() {
    this.pageIndex.set(0);
    this.srvMembresia.filtrar({ ...this.objFilter() });
  }
  onPage(evento: PageEvent) {
    this.pageIndex.set(evento.pageIndex);
    this.pageSize.set(evento.pageSize);
    this.srvMembresia.paginar(evento.pageIndex * evento.pageSize, evento.pageSize);
  }

  public mostrarDialogo(titulo: string, datos?: MembresiaModel) {
    const id = datos?.id;
    const dialogRef = this.dialog.open<FrmMembresia, unknown, MembresiaCreateInput | false | undefined>(FrmMembresia, {
      width: '50vw',
      minWidth: '18rem',
      maxWidth: '35rem',
      data: { title: titulo, data: datos },
      disableClose : true
    });
    dialogRef.afterClosed().subscribe((membresia) => {
      if (membresia === undefined || membresia === false) {
        return;
      }
      // al modificar solo se envían el plan y la fecha de inicio
      const datosEnviar = id === undefined ? membresia : { plan_id: membresia.plan_id, fecha_inicio: membresia.fecha_inicio };
      this.srvMembresia.guardar(datosEnviar, id).subscribe({
        complete: () => {
          this.refrescar();
          this.srvDialogo.alertar('check', id === undefined ? 'Membresía registrada' : 'Membresía actualizada');
        },
        error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo guardar la membresía')),
      });
    });
  }

  onCreate() {
    this.mostrarDialogo('Nueva Membresía');
  }
  onEdit(membresia: MembresiaModel) {
    this.mostrarDialogo('Modificar Membresía', membresia);
  }
  onCancel(membresia: MembresiaModel) {
    this.srvDialogo.confirmar(`¿Cancelar la membresía ${membresia.plan} de ${membresia.cliente}?`).subscribe((confirmado) => {
      if (confirmado !== true) {
        return;
      }
      this.srvMembresia.cancelar(membresia.id!).subscribe({
        next: () => {
          this.refrescar();
          this.srvDialogo.alertar('check', 'Membresía cancelada');
        },
        error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo cancelar la membresía')),
      });
    });
  }
  onDelete(membresia: MembresiaModel) {
    this.srvDialogo.confirmar(`¿Eliminar definitivamente la membresía cancelada #${membresia.id}?`).subscribe((confirmado) => {
      if (confirmado !== true) {
        return;
      }
      this.srvMembresia.eliminar(membresia.id!).subscribe({
        next: () => {
          this.refrescar();
          this.srvDialogo.alertar('check', 'Membresía eliminada');
        },
        error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo eliminar la membresía')),
      });
    });
  }
  onPrint(): void {
    const columnas = ['Id', 'Cliente', 'Plan', 'Inicio', 'Fin', 'Monto', 'Estado'];
    const filas = this.dataSource().map((fila) => [
      fila.id?.toString() ?? '', fila.cliente ?? this.srvAuth.userActualS().username, fila.plan ?? '',
      fila.fecha_inicio, fila.fecha_fin ?? '', colones(fila.monto), fila.estado ?? ''
    ]);
    this.srvPrint.print(columnas, filas, this.esAdmin() ? 'Membresías' : 'Mis membresías');
  }
  onFilterClose() {
    this.objFilter.set({ ...this.filtroVacio });
    this.filtrar();
    this.panelFilterState.set(false);
  }
  toggleFilterPanel(): void {
    this.panelFilterState.update((isOpen) => !isOpen);
  }
  onFilterChange() {
    // El evento (input) llega antes de que Signal Forms actualice el modelo:
    // se lee el filtro en la siguiente tarea para usar el valor ya escrito
    setTimeout(() => {
      this.filtrar();
    });
  }
  claseEstado(estado?: string): string {
    switch (estado) {
      case 'Activa': return 'bg-green-100 text-green-800';
      case 'Vencida': return 'bg-amber-100 text-amber-800';
      default: return 'bg-red-100 text-red-800';
    }
  }

  ngOnInit(): void {
    if (this.esAdmin()) {
      this.filtrar();
    } else {
      this.cargarMisMembresias();
    }
  }
}
