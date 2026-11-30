import { ApplicationRef } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { EntrenadorService } from './entrenador-service';
import { EntrenadorCreateInput, EntrenadorModel } from '../models/entrenador-model';
import { environment } from '../../../environments/environment';

const API = environment.servidor;

describe('EntrenadorService', () => {
  let service: EntrenadorService;
  let httpTesting: HttpTestingController;

  const entrenador: EntrenadorModel = {
    id: 1,
    nombre_completo: 'Ana Entrenadora',
    especialidad_id: 2,
    especialidad_nombre: 'Yoga',
    certificacion: 'CERT-123',
    telefono: '8888-1234',
  };
  const respuestaLista = { data: [entrenador], pagination: { offset: 0, limit: 5, total: 1 } };

  const estabilizar = () => TestBed.inject(ApplicationRef).whenStable();

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    service = TestBed.inject(EntrenadorService);
    httpTesting = TestBed.inject(HttpTestingController);
  });

  afterEach(() => httpTesting.verify());

  it('se crea el servicio', () => {
    expect(service).toBeTruthy();
  });

  describe('entrenadores (listado filtrado)', () => {
    it('no hace ninguna petición mientras no se haya llamado a filtrar()', () => {
      TestBed.tick();

      httpTesting.expectNone(() => true);
      expect(service.entrenadores.value()).toBeUndefined();
      expect(service.entrenadores.status()).toBe('idle');
    });

    it('hace GET a /entrenadores/filter/0/5 con los parámetros del filtro', () => {
      service.filtrar({ nombre: 'Ana', certificacion: 'CERT', especialidad: 'Cardio' });
      TestBed.tick();

      const req = httpTesting.expectOne((r) => r.url === `${API}/entrenadores/filter/0/5`);
      expect(req.request.method).toBe('GET');
      expect(req.request.params.get('nombre')).toBe('Ana');
      expect(req.request.params.get('certificacion')).toBe('CERT');
      expect(req.request.params.get('especialidad')).toBe('Cardio');
      req.flush(respuestaLista);
    });

    it('expone la respuesta del API en entrenadores.value()', async () => {
      service.filtrar({ nombre: '' });
      TestBed.tick();
      httpTesting.expectOne(`${API}/entrenadores/filter/0/5?nombre=`).flush(respuestaLista);
      await estabilizar();

      expect(service.entrenadores.status()).toBe('resolved');
      expect(service.entrenadores.value()).toEqual(respuestaLista);
    });

    it('vuelve a consultar cuando se reutiliza y modifica el mismo objeto de filtro', () => {
      const parametros = { nombre: 'Ana', certificacion: '', especialidad: '' };
      const vacia = { data: [], pagination: { offset: 0, limit: 5, total: 0 } };

      service.filtrar(parametros);
      TestBed.tick();
      httpTesting.expectOne((r) => r.params.get('nombre') === 'Ana').flush(vacia);

      parametros.nombre = 'Luis';
      service.filtrar(parametros);
      TestBed.tick();
      httpTesting.expectOne((r) => r.params.get('nombre') === 'Luis').flush(vacia);
    });

    it('pasa a estado error cuando el API falla', async () => {
      service.filtrar({ nombre: '' });
      TestBed.tick();
      httpTesting
        .expectOne((r) => r.url === `${API}/entrenadores/filter/0/5`)
        .flush('fallo', { status: 500, statusText: 'Server Error' });
      await estabilizar();

      expect(service.entrenadores.status()).toBe('error');
      expect(service.entrenadores.error()).toBeTruthy();
    });
  });

  describe('entrenadorPorId', () => {
    it('no hace ninguna petición mientras no se haya llamado a buscarPorId()', () => {
      TestBed.tick();

      httpTesting.expectNone(() => true);
      expect(service.entrenadorPorId.status()).toBe('idle');
    });

    it('hace GET a /entrenadores/:id y expone el entrenador encontrado', async () => {
      service.buscarPorId(1);
      TestBed.tick();

      const req = httpTesting.expectOne(`${API}/entrenadores/1`);
      expect(req.request.method).toBe('GET');
      req.flush({ data: entrenador });
      await estabilizar();

      expect(service.entrenadorPorId.status()).toBe('resolved');
      expect(service.entrenadorPorId.value()?.data).toEqual(entrenador);
    });

    it('consulta de nuevo cuando cambia el id buscado', () => {
      service.buscarPorId(1);
      TestBed.tick();
      httpTesting.expectOne(`${API}/entrenadores/1`).flush({ data: entrenador });

      service.buscarPorId(2);
      TestBed.tick();
      httpTesting.expectOne(`${API}/entrenadores/2`).flush({ data: { ...entrenador, id: 2 } });
    });

    it('pasa a estado error cuando el entrenador no existe', async () => {
      service.buscarPorId(99);
      TestBed.tick();
      httpTesting.expectOne(`${API}/entrenadores/99`).flush('No encontrado', { status: 404, statusText: 'Not Found' });
      await estabilizar();

      expect(service.entrenadorPorId.status()).toBe('error');
    });
  });

  describe('guardar()', () => {
    const datos: EntrenadorCreateInput = {
      nombre_completo: 'Ana Entrenadora',
      especialidad_id: 2,
      certificacion: 'CERT-123',
      telefono: '8888-1234',
      username: 'ana',
      password: 'secreto',
    };

    it('hace POST a /entrenadores cuando no se indica id (creación)', () => {
      let respuesta: unknown;
      service.guardar(datos).subscribe((r) => (respuesta = r));

      const req = httpTesting.expectOne(`${API}/entrenadores`);
      expect(req.request.method).toBe('POST');
      expect(req.request.body).toEqual(datos);
      req.flush({ id: 10 });

      expect(respuesta).toEqual({ id: 10 });
    });

    it('hace PUT a /entrenadores/:id cuando se indica id (modificación)', () => {
      service.guardar(datos, 5).subscribe();

      const req = httpTesting.expectOne(`${API}/entrenadores/5`);
      expect(req.request.method).toBe('PUT');
      expect(req.request.body).toEqual(datos);
      req.flush({});
    });

    it('trata el id 0 como modificación (PUT) y no como creación', () => {
      service.guardar(datos, 0).subscribe();

      const req = httpTesting.expectOne(`${API}/entrenadores/0`);
      expect(req.request.method).toBe('PUT');
      req.flush({});
    });

    it('propaga el error del API al suscriptor', () => {
      let status: number | undefined;
      service.guardar(datos).subscribe({ error: (e) => (status = e.status) });

      httpTesting.expectOne(`${API}/entrenadores`).flush('Conflicto', { status: 409, statusText: 'Conflict' });

      expect(status).toBe(409);
    });
  });
});
