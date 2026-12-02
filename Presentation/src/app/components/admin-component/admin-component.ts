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
import { AdministradorService } from '../../shared/services/administrador-service';
import { AdministradorCreateInput, AdministradorModel } from '../../shared/models/administrador-model';
import { FrmAdministrador } from '../forms/frm-administrador/frm-administrador';
import { PrintService } from '../../shared/services/print.service';
import { DialogoService } from '../../shared/services/dialogo.service';
import { AuthService } from '../../shared/services/auth.service';
import { mensajeError } from '../../shared/helpers/mensaje-error';

@Component({
  imports: [MatCardModule, MatButtonModule, MatIconModule, MatTableModule, MatTooltipModule,
    MatDialogModule, MatExpansionModule, MatFormFieldModule, MatInputModule,
    FormField, MatPaginatorModule],
  selector: 'app-admin-component',
  templateUrl: './admin-component.html',
})
export class AdminComponent implements OnInit {
  buscarID = signal<number | null>(null);
  private modoInfo = false;
  filtro : { nombre: string } = { nombre: '' };
  displayedColumns: string[] = ['id', 'nombre_completo', 'username', 'botonera'];
  dataSource = signal<AdministradorModel[]>([]);
  srvAdministrador = inject(AdministradorService);
  private readonly srvPrint = inject(PrintService);
  private readonly srvDialogo = inject(DialogoService);
  private readonly srvAuth = inject(AuthService);
  dialog = inject(MatDialog);
  panelFilterState = signal(false);
  // id del usuario de la sesión: no puede eliminarse a sí mismo
  readonly usuarioActual = computed(() => Number(this.srvAuth.userActualS().id));

  readonly opcionesPagina = [5, 10, 20];
  pageIndex = signal(0);
  pageSize = signal(5);
  totalAdministradores = computed(() => this.srvAdministrador.administradores.value()?.pagination?.total ?? 0);

  objFilter = signal({ nombre: '' });
  frmFilter = form(this.objFilter);

  constructor() {
    effect(() => {
      const respuesta = this.srvAdministrador.administradores.value();
      if (respuesta !== undefined) {
        this.dataSource.set(respuesta.data);
      }
    });

    effect(() => {
      const id = this.buscarID();
      const respuesta = this.srvAdministrador.administradorPorId;
      if (id === null) {
        return;
      }
      if (respuesta.status() === 'resolved') {
        const administrador = respuesta.value()?.data;
        this.buscarID.set(null);
        if (this.modoInfo) {
          this.mostrarDialogo('Detalle del Administrativo', administrador!, true);
        } else {
          this.mostrarDialogo('Editar Administrativo', administrador!, false, id);
        }
      } else if (respuesta.status() === 'error') {
        this.buscarID.set(null);
        this.srvDialogo.alertar('error', mensajeError(respuesta.error(), 'No se pudo cargar el administrativo'));
      }
    });
  }
  private resetearFiltro() {
    this.filtro = { nombre: '' };
    this.filtrar();
  }
  private filtrar() {
    this.pageIndex.set(0);
    this.srvAdministrador.filtrar(this.filtro);
  }
  onPage(evento: PageEvent) {
    this.pageIndex.set(evento.pageIndex);
    this.pageSize.set(evento.pageSize);
    this.srvAdministrador.paginar(evento.pageIndex * evento.pageSize, evento.pageSize);
  }

  public mostrarDialogo(titulo: string, datos?: AdministradorModel, info?: boolean, id?: number) {
    const dialogRef = this.dialog.open<FrmAdministrador, unknown, AdministradorCreateInput | false | undefined>(FrmAdministrador, {
      width: '50vw',
      minWidth: '18rem',
      maxWidth: '35rem',
      data: { title: titulo, data: datos, info: info },
      disableClose : true
    });
    dialogRef.afterClosed().subscribe((administrador) => {
      if (administrador === undefined || administrador === false) {
        return;
      }
      this.srvAdministrador.guardar(administrador, id).subscribe({
        complete: () => {
          this.srvAdministrador.recargar();
          this.srvDialogo.alertar('check', id === undefined ? 'Datos creados' : 'Datos actualizados');
        },
        error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo guardar el administrativo')),
      });
    });
  }

  onCreate() {
    this.mostrarDialogo('Nuevo Administrativo');
  }
  private cargar(id: number, info: boolean) {
    this.modoInfo = info;
    this.srvAdministrador.buscarPorId(id);
    this.srvAdministrador.administradorPorId.reload();
    this.buscarID.set(id);
  }
  onEdit(id: number) {
    this.cargar(id, false);
  }
  onInfo(id: number) {
    this.cargar(id, true);
  }
  onDelete(administrador: AdministradorModel) {
    this.srvDialogo.confirmar(`¿Eliminar al administrativo ${administrador.nombre_completo}? También se eliminará su usuario.`)
      .subscribe((confirmado) => {
        if (confirmado !== true) {
          return;
        }
        this.srvAdministrador.eliminar(administrador.id!).subscribe({
          next: () => {
            this.srvAdministrador.recargar();
            this.srvDialogo.alertar('check', 'Administrativo eliminado');
          },
          error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo eliminar el administrativo')),
        });
      });
  }
  onResetPassw(administrador: AdministradorModel) {
    this.srvDialogo.resetearPassword(administrador.usuario_id, administrador.nombre_completo);
  }
  onPrint(): void {
    const columnas = ['Id', 'Nombre', 'Usuario'];
    const filas = this.dataSource().map((fila) => [fila.id?.toString() ?? '', fila.nombre_completo, fila.username ?? '']);
    this.srvPrint.print(columnas, filas, 'Catálogo de administrativos');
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
