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
import { ClienteService } from '../../shared/services/cliente-service';
import { ClienteCreateInput, ClienteModel } from '../../shared/models/cliente-model';
import { FrmCliente } from '../forms/frm-cliente/frm-cliente';
import { PrintService } from '../../shared/services/print.service';
import { DialogoService } from '../../shared/services/dialogo.service';
import { AuthService } from '../../shared/services/auth.service';
import { Roles } from '../../shared/models/roles';
import { mensajeError } from '../../shared/helpers/mensaje-error';

type FilterForm = {
  nombre: string;
  cedula: string;
};

@Component({
  imports: [MatCardModule, MatButtonModule, MatIconModule, MatTableModule, MatTooltipModule,
    MatDialogModule, MatExpansionModule, MatFormFieldModule, MatInputModule,
    FormField, MatPaginatorModule],
  selector: 'app-cliente-component',
  templateUrl: './cliente-component.html',
})
export class ClienteComponent implements OnInit {
  buscarID = signal<number | null>(null);
  private modoInfo = false;
  filtro : { nombre: string; cedula: string } = { nombre: '', cedula: '' };
  displayedColumns: string[] = ['id', 'cedula', 'nombre_completo', 'fecha_nacimiento', 'telefono', 'botonera'];
  dataSource = signal<ClienteModel[]>([]);
  srvCliente = inject(ClienteService);
  private readonly srvPrint = inject(PrintService);
  private readonly srvDialogo = inject(DialogoService);
  private readonly srvAuth = inject(AuthService);
  dialog = inject(MatDialog);
  panelFilterState = signal(false);
  // Solo el Admin gestiona clientes; el Entrenador solo los consulta
  readonly esAdmin = computed(() => this.srvAuth.userActualS().rol_id === Roles.Admin);

  readonly opcionesPagina = [5, 10, 20];
  pageIndex = signal(0);
  pageSize = signal(5);
  totalClientes = computed(() => this.srvCliente.clientes.value()?.pagination?.total ?? 0);

  objFilter = signal<FilterForm>({ nombre: '', cedula: '' });
  frmFilter = form(this.objFilter);

  constructor() {
    effect(() => {
      const respuesta = this.srvCliente.clientes.value();
      if (respuesta !== undefined) {
        this.dataSource.set(respuesta.data);
      }
    });

    effect(() => {
      const id = this.buscarID();
      const respuesta = this.srvCliente.clientePorId;
      if (id === null) {
        return;
      }
      if (respuesta.status() === 'resolved') {
        const cliente = respuesta.value()?.data;
        this.buscarID.set(null);
        if (this.modoInfo) {
          this.mostrarDialogo('Detalle del Cliente', cliente!, true);
        } else {
          this.mostrarDialogo('Editar Cliente', cliente!, false, id);
        }
      } else if (respuesta.status() === 'error') {
        this.buscarID.set(null);
        this.srvDialogo.alertar('error', mensajeError(respuesta.error(), 'No se pudo cargar el cliente'));
      }
    });
  }
  private resetearFiltro() {
    this.filtro = { nombre: '', cedula: '' };
    this.filtrarClientes();
  }
  private filtrarClientes() {
    this.pageIndex.set(0);
    this.srvCliente.filtrar(this.filtro);
  }
  onPage(evento: PageEvent) {
    this.pageIndex.set(evento.pageIndex);
    this.pageSize.set(evento.pageSize);
    this.srvCliente.paginar(evento.pageIndex * evento.pageSize, evento.pageSize);
  }

  public mostrarDialogo(titulo: string, datos?: ClienteModel, info?: boolean, id?: number) {
    const dialogRef = this.dialog.open<FrmCliente, unknown, ClienteCreateInput | false | undefined>(FrmCliente, {
      width: '50vw',
      minWidth: '18rem',
      maxWidth: '35rem',
      data: { title: titulo, data: datos, info: info },
      disableClose : true
    });
    dialogRef.afterClosed().subscribe((cliente) => {
      if (cliente === undefined || cliente === false) {
        return;
      }
      this.srvCliente.guardar(cliente, id).subscribe({
        complete: () => {
          this.srvCliente.recargar();
          this.srvDialogo.alertar('check', id === undefined ? 'Datos creados' : 'Datos actualizados');
        },
        error: (error) => {
          this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo guardar el cliente'));
        },
      });
    });
  }

  onCreate() {
    this.mostrarDialogo('Nuevo Cliente');
  }
  private cargar(id: number, info: boolean) {
    this.modoInfo = info;
    this.srvCliente.buscarPorId(id);
    this.srvCliente.clientePorId.reload();
    this.buscarID.set(id);
  }
  onEdit(id: number) {
    this.cargar(id, false);
  }
  onInfo(id: number) {
    this.cargar(id, true);
  }
  onDelete(cliente: ClienteModel) {
    this.srvDialogo.confirmar(`¿Eliminar al cliente ${cliente.nombre_completo}? También se eliminará su usuario.`)
      .subscribe((confirmado) => {
        if (confirmado !== true) {
          return;
        }
        this.srvCliente.eliminar(cliente.id!).subscribe({
          next: () => {
            this.srvCliente.recargar();
            this.srvDialogo.alertar('check', 'Cliente eliminado');
          },
          error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo eliminar el cliente')),
        });
      });
  }
  onResetPassw(cliente: ClienteModel) {
    this.srvDialogo.resetearPassword(cliente.usuario_id, cliente.nombre_completo);
  }
  onPrint(): void {
    const columnas = ['Id', 'Cédula', 'Nombre', 'Nacimiento', 'Teléfono'];
    const filas = this.dataSource().map((fila) => [
      fila.id?.toString() ?? '',
      fila.cedula,
      fila.nombre_completo,
      fila.fecha_nacimiento,
      fila.telefono ?? ''
    ]);
    this.srvPrint.print(columnas, filas, 'Catálogo de clientes');
  }
  onFilterClose() {
    this.objFilter.set({ nombre: '', cedula: '' });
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
      this.filtro.cedula = this.objFilter().cedula;
      this.filtrarClientes();
    });
  }

  ngOnInit(): void {
    this.resetearFiltro();
  }
}
