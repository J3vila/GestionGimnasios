import { Component, computed, effect, inject, OnInit, signal } from '@angular/core';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatIconModule } from '@angular/material/icon';
import { MatTableModule } from '@angular/material/table';
import { MatTooltipModule } from '@angular/material/tooltip';
import { EntrenadorService } from '../../shared/services/entrenador-service';
import { EntrenadorCreateInput, EntrenadorModel } from '../../shared/models/entrenador-model';
import { FrmEntrenador } from '../forms/frm-entrenador/frm-entrenador';
import { MatDialogModule, MatDialog } from '@angular/material/dialog';
import { PrintService } from '../../shared/services/print.service';
import { DialogoService } from '../../shared/services/dialogo.service';
import { MatInputModule } from '@angular/material/input';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatExpansionModule } from '@angular/material/expansion';
import { form, FormField } from '@angular/forms/signals';
import { mensajeError } from '../../shared/helpers/mensaje-error';

type FilterForm = {
  nombre: string;
  especialidad: string;
  certificacion: string;
};

@Component({
  imports: [MatCardModule, MatButtonModule, MatIconModule, MatTableModule, MatTooltipModule,
    MatDialogModule, MatExpansionModule, MatFormFieldModule, MatInputModule,
    FormField, MatPaginatorModule],
  selector: 'app-entrenador-component',
  templateUrl: './entrenador-component.html',
})
export class EntrenadorComponent implements OnInit {
  buscarID = signal<number | null>(null);
  private modoInfo = false;
  filtro : { nombre: string; certificacion: string; especialidad: string} = { nombre: '', certificacion: '', especialidad: ''};
  displayedColumns: string[] = [
    'id',
    'nombre_completo',
    'especialidad_nombre',
    'certificacion',
    'telefono',
    'botonera'
  ];
  dataSource = signal<EntrenadorModel[]>([]);
  srvEntrenador = inject(EntrenadorService);
  private readonly srvPrint = inject(PrintService);
  private readonly srvDialogo = inject(DialogoService);
  dialog = inject(MatDialog);
  panelFilterState = signal(false);

  // Paginación
  readonly opcionesPagina = [5, 10, 20];
  pageIndex = signal(0);
  pageSize = signal(5);
  totalEntrenadores = computed(() => this.srvEntrenador.entrenadores.value()?.pagination?.total ?? 0);

  objFilter = signal<FilterForm>({
    nombre : '',
    especialidad : '',
    certificacion: ''
  });

  frmFilter = form(this.objFilter);

  constructor() {
    effect(() => {
      const respuesta = this.srvEntrenador.entrenadores.value();
      if (respuesta !== undefined) {
        this.dataSource.set(respuesta.data);
      }
    });

    effect(() => {
      const id = this.buscarID();
      const respuesta = this.srvEntrenador.entrenadorPorId;

      if (id === null) {
        return;
      }

      if (respuesta.status() === 'resolved') {
        const entrenador = respuesta.value()?.data;
        this.buscarID.set(null);
        if (this.modoInfo) {
          this.mostrarDialogo('Detalle del Entrenador', entrenador!, true);
        } else {
          this.mostrarDialogo('Editar Entrenador', entrenador!, false, id);
        }
      } else if (respuesta.status() === 'error') {
        this.buscarID.set(null);
        this.srvDialogo.alertar('error', mensajeError(respuesta.error(), 'No se pudo cargar el entrenador'));
      }
    });
  }
  private resetearFiltro() {
    this.filtro = { nombre: '', certificacion: '', especialidad: ''};
    this.filtrarEntrenadores();
  }
  private filtrarEntrenadores() {
    this.pageIndex.set(0); // el servicio también vuelve al offset 0
    this.srvEntrenador.filtrar(this.filtro);
  }
  onPage(evento: PageEvent) {
    this.pageIndex.set(evento.pageIndex);
    this.pageSize.set(evento.pageSize);
    this.srvEntrenador.paginar(evento.pageIndex * evento.pageSize, evento.pageSize);
  }

  public mostrarDialogo(titulo: string, datos?: EntrenadorModel, info?: boolean, id?: number) {
    const dialogRef = this.dialog.open<FrmEntrenador, unknown, EntrenadorCreateInput | false | undefined>(FrmEntrenador, {
      width: '50vw',
      minWidth: '18rem',
      maxWidth: '35rem',
      data: {
        title: titulo,
        data: datos,
        info: info
      },
      disableClose : true
    });
    dialogRef.afterClosed().subscribe((entrenador) => {
      if (entrenador === undefined || entrenador === false) {
        return;
      }

      this.srvEntrenador.guardar(entrenador, id).subscribe({
        complete: () => {
          this.srvEntrenador.recargar();
          this.srvDialogo.alertar('check', id === undefined ? 'Datos creados' : 'Datos actualizados');
        },
        error: (error) => {
          this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo guardar el entrenador'));
        },
      });
    });
  } //Fin de mostrarDialogo

  onCreate() {
    this.mostrarDialogo('Nuevo Entrenador');
  }
  private cargar(id: number, info: boolean) {
    this.modoInfo = info;
    // Mismo id que la última vez: la señal no cambia, así que se fuerza la recarga
    this.srvEntrenador.buscarPorId(id);
    this.srvEntrenador.entrenadorPorId.reload();
    this.buscarID.set(id);
  }
  onEdit(id: number) {
    this.cargar(id, false);
  }
  onInfo(id: number) {
    this.cargar(id, true);
  }
  onDelete(entrenador: EntrenadorModel) {
    this.srvDialogo.confirmar(`¿Eliminar al entrenador ${entrenador.nombre_completo}? También se eliminará su usuario.`)
      .subscribe((confirmado) => {
        if (confirmado !== true) {
          return;
        }
        this.srvEntrenador.eliminar(entrenador.id!).subscribe({
          next: () => {
            this.srvEntrenador.recargar();
            this.srvDialogo.alertar('check', 'Entrenador eliminado');
          },
          error: (error) => this.srvDialogo.alertar('error', mensajeError(error, 'No se pudo eliminar el entrenador')),
        });
      });
  }
  onResetPassw(entrenador: EntrenadorModel) {
    this.srvDialogo.resetearPassword(entrenador.usuario_id, entrenador.nombre_completo);
  }
  onPrint(): void {
    const columnas = ['Id', 'Nombre', 'Especialidad', 'Certificación', 'Teléfono'];
    const filas = this.dataSource().map((fila) => [
      fila.id?.toString() ?? '',
      fila.nombre_completo,
      fila.especialidad_nombre ?? '',
      fila.certificacion ?? '',
      fila.telefono ?? ''
    ]);
    this.srvPrint.print(columnas, filas, 'Catálogo de entrenadores');
  }
  onFilterClose() {
    this.objFilter.set({ nombre: '', especialidad: '', certificacion: '' });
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
      this.filtro.especialidad = this.objFilter().especialidad;
      this.filtro.certificacion = this.objFilter().certificacion;
      this.filtrarEntrenadores();
    });
  }

  ngOnInit(): void {
    this.resetearFiltro();
  }
}
