import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { of } from 'rxjs';
import { CarneDigital } from './carne-digital';
import { CarneDispositivoService } from '../../shared/services/carne-dispositivo.service';
import { DialogoService } from '../../shared/services/dialogo.service';
import { Perfil } from '../../shared/models/interfaces';
import { Roles } from '../../shared/models/roles';

describe('CarneDigital', () => {
  let component: CarneDigital;
  let fixture: ComponentFixture<CarneDigital>;
  let srvCarne: CarneDispositivoService;
  let srvDialogo: DialogoService;

  const perfilEjemplo: Perfil = {
    id: 4,
    username: 'cliente01',
    rol_id: Roles.Cliente,
    nombre_completo: 'Andrea Fernández Castro',
    cliente_id: 1,
    entrenador_id: null,
    administrador_id: null,
  };

  beforeEach(async () => {
    localStorage.clear();
    vi.restoreAllMocks();
    await TestBed.configureTestingModule({
      imports: [CarneDigital],
      providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([])],
    }).compileComponents();

    srvCarne = TestBed.inject(CarneDispositivoService);
    srvDialogo = TestBed.inject(DialogoService);

    vi.spyOn(srvCarne, 'obtenerFoto').mockResolvedValue(null);
    vi.spyOn(srvCarne, 'obtenerResumen').mockResolvedValue(null);
    vi.spyOn(srvCarne, 'guardarResumen').mockResolvedValue({
      id: 4,
      username: 'cliente01',
      nombre_completo: 'Andrea Fernández Castro',
      rol: 'Cliente',
      codigo: 'GYM-CLI-0001',
      actualizadaEn: '30/11/2026',
    });

    fixture = TestBed.createComponent(CarneDigital);
    component = fixture.componentInstance;
    fixture.componentRef.setInput('perfil', perfilEjemplo);
    await fixture.whenStable();
  });

  it('muestra el nombre, rol y código del carné digital', () => {
    expect(component.nombreMostrado()).toBe('Andrea Fernández Castro');
    expect(component.rolMostrado()).toBe('Cliente');
    expect(component.codigoMostrado()).toBe('GYM-CLI-0001');
  });

  it('captura y persiste una fotografía en el dispositivo', async () => {
    const fotoDataUrl = 'data:image/jpeg;base64,nueva-foto';
    vi.spyOn(srvCarne, 'capturarFoto').mockResolvedValue(fotoDataUrl);
    const spyGuardar = vi.spyOn(srvCarne, 'guardarFoto').mockResolvedValue();

    await component.capturar('camara');

    expect(spyGuardar).toHaveBeenCalledWith(4, fotoDataUrl);
    expect(component.foto()).toBe(fotoDataUrl);
    expect(component.aviso()).toContain('guardada localmente');
  });

  it('elimina la foto del dispositivo cuando el usuario confirma', async () => {
    component.foto.set('data:image/jpeg;base64,existente');
    vi.spyOn(srvDialogo, 'confirmar').mockReturnValue(of(true));
    const spyEliminar = vi.spyOn(srvCarne, 'eliminarFoto').mockResolvedValue();

    component.quitarFoto();
    await Promise.resolve();

    expect(spyEliminar).toHaveBeenCalledWith(4);
    expect(component.foto()).toBeNull();
  });
});
