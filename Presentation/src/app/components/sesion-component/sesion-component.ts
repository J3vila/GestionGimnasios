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
import { SesionService } from '../../shared/services/sesion-service';
import { SesionCreateInput, SesionModel } from '../../shared/models/sesion-model';
import { FrmSesion } from '../forms/frm-sesion/frm-sesion';
import { PrintService } from '../../shared/services/print.service';
import { DialogoService } from '../../shared/services/dialogo.service';
import { AuthService } from '../../shared/services/auth.service';
import { Roles } from '../../shared/models/roles';
import { mensajeError } from '../../shared/helpers/mensaje-error';

type FilterForm = {
  estado: string;
  cliente: string;
  entrenador: string;
  desde: string;
  hasta: string;
};

@Component({
  imports: [MatCardModule, MatButtonModule, MatIconModule, MatTableModule, MatTooltipModule,
    MatDialogModule, MatExpansionModule, MatFormFieldModule, MatInputModule,
    FormField, MatPaginatorModule],
  selector: 'app-sesion-component',
  templateUrl: './sesion-component.html',
})
export class SesionComponent implements OnInit {
  dataSource = signal<SesionModel[]>([]);
  srvSesion = inject(SesionService);
  private readonly srvPrint = inject(PrintService);
  private readonly srvDialogo = inject(DialogoService);
  private readonly srvAuth = inject(AuthService);
  dialog = inject(MatDialog);
  panelFilterState = signal(false);
  readonly estados = ['Programada', 'Completada', 'Cancelada'];

  readonly rol = computed(() => this.srvAuth.userActualS().rol_id);
  readonly esAdmin = computed(() => this.rol() === Roles.Admin);
  readonly esEntrenador = computed(() => this.rol() === Roles.Entrenador);
  readonly esCliente = computed(() => this.rol() === Roles.Cliente);

  // true cuando el dispositivo es móvil (mismo criterio de app.ts)
  private readonly isMobile = toSignal(
    inject(BreakpointObserver).observe([Breakpoints.XSmall]).pipe(map((r) => r.matches)),
    { initialValue: false }
  );
  // Columnas según el rol; en pantallas pequeñas solo las esenciales
  readonly displayedColumns = computed(() => {
    if (this.isMobile()) {
      return this.esAdmin()
        ? ['fecha_hora', 'cliente', 'estado', 'botonera']
        : this.esEntrenador() ? ['fecha_hora', 'cliente', 'estado', 'botonera'] : ['fecha_hora', 'entrenador', 'estado', 'botonera'];
    }
    if (this.esAdmin()) {
      return ['id', 'fecha_hora', 'cliente', 'entrenador', 'estado', 'objetivo', 'botonera'];
    }
    return this.esEntrenador()
      ? ['id', 'fecha_hora', 'cliente', 'estado', 'objetivo', 'botonera']
      : ['id', 'fecha_hora', 'entrenador', 'especialidad', 'estado', 'objetivo', 'botonera'];
  });

  readonly opcionesPagina = [5, 10, 20];
  pageIndex = signal(0);
  pageSize = signal(5);
  totalSesiones = computed(() => this.srvSesion.sesiones.value()?.pagination?.total ?? 0);

  private readonly filtroVacio: FilterForm = { estado: '', cliente: '', entrenador: '', desde: '', hasta: '' };
  objFilter = signal<FilterForm>({ ...this.filtroVacio });
  frmFilter = form(this.objFilter);

  constructor() {
    effect(() => {
      const respuesta = this.srvSesion.sesiones.value();
      if (respuesta !== undefined && this.esAdmin()) {
        this.dataSource.set(respuesta.data);
      }
    });
  }

  private cargarMisSesiones() {
    this.srvSesion.misSesiones().subscribe({
      next: (res) => this.dataSource.set(res.data),
      error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudieron cargar sus sesiones')),
    });
  }
  // Después de cada cambio la tabla se actualiza sin recargar la página
  private refrescar() {
    if (this.esAdmin()) {
      this.srvSesion.recargar();
    } else {
      this.cargarMisSesiones();
    }
  }
  private filtrar() {
    this.pageIndex.set(0);
    this.srvSesion.filtrar({ ...this.objFilter() });
  }
  onPage(evento: PageEvent) {
    this.pageIndex.set(evento.pageIndex);
    this.pageSize.set(evento.pageSize);
    this.srvSesion.paginar(evento.pageIndex * evento.pageSize, evento.pageSize);
  }

  // RN-05: solo se completa una sesión cuya hora ya pasó
  yaOcurrio(sesion: SesionModel): boolean {
    return new Date(sesion.fecha_hora.replace(' ', 'T')) <= new Date();
  }

  public mostrarDialogo(titulo: string, datos?: SesionModel) {
    const id = datos?.id;
    const dialogRef = this.dialog.open<FrmSesion, unknown, SesionCreateInput | false | undefined>(FrmSesion, {
      width: '50vw',
      minWidth: '18rem',
      maxWidth: '35rem',
      data: { title: titulo, data: datos },
      disableClose : true
    });
    dialogRef.afterClosed().subscribe((sesion) => {
      if (sesion === undefined || sesion === false) {
        return;
      }
      this.srvSesion.guardar(sesion, id).subscribe({
        complete: () => {
          this.refrescar();
          this.srvDialogo.alertar('check', id === undefined ? 'Sesión reservada' : 'Sesión actualizada');
        },
        error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo guardar la sesión')),
      });
    });
  }

  onCreate() {
    this.mostrarDialogo('Nueva Sesión');
  }
  onEdit(sesion: SesionModel) {
    this.mostrarDialogo('Reprogramar Sesión', sesion);
  }
  onCancel(sesion: SesionModel) {
    this.srvDialogo.confirmar(`¿Cancelar la sesión del ${sesion.fecha_hora}?`).subscribe((confirmado) => {
      if (confirmado !== true) {
        return;
      }
      this.srvSesion.cancelar(sesion.id!).subscribe({
        next: () => {
          this.refrescar();
          this.srvDialogo.alertar('check', 'Sesión cancelada');
        },
        error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo cancelar la sesión')),
      });
    });
  }
  onComplete(sesion: SesionModel) {
    this.srvDialogo.confirmar(`¿Marcar como completada la sesión del ${sesion.fecha_hora}?`).subscribe((confirmado) => {
      if (confirmado !== true) {
        return;
      }
      this.srvSesion.cambiarEstado(sesion.id!, 'Completada').subscribe({
        next: () => {
          this.refrescar();
          this.srvDialogo.alertar('check', 'Sesión completada');
        },
        error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo cambiar el estado')),
      });
    });
  }
  onDelete(sesion: SesionModel) {
    this.srvDialogo.confirmar(`¿Eliminar definitivamente la sesión cancelada #${sesion.id}?`).subscribe((confirmado) => {
      if (confirmado !== true) {
        return;
      }
      this.srvSesion.eliminar(sesion.id!).subscribe({
        next: () => {
          this.refrescar();
          this.srvDialogo.alertar('check', 'Sesión eliminada');
        },
        error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo eliminar la sesión')),
      });
    });
  }
  onPrint(): void {
    const columnas = ['Id', 'Fecha y hora', 'Cliente', 'Entrenador', 'Estado', 'Objetivo'];
    const filas = this.dataSource().map((fila) => [
      fila.id?.toString() ?? '', fila.fecha_hora, fila.cliente ?? '', fila.entrenador ?? '', fila.estado ?? '', fila.objetivo ?? ''
    ]);
    this.srvPrint.print(columnas, filas, this.esAdmin() ? 'Sesiones de entrenamiento' : 'Mis sesiones');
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
      case 'Programada': return 'bg-blue-100 text-blue-800';
      case 'Completada': return 'bg-green-100 text-green-800';
      default: return 'bg-red-100 text-red-800';
    }
  }

  ngOnInit(): void {
    if (this.esAdmin()) {
      this.filtrar();
    } else {
      this.cargarMisSesiones();
    }
  }
}
