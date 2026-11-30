import { TestBed } from '@angular/core/testing';
import { Camera } from '@capacitor/camera';
import {
  CarneDispositivoService,
  construirCodigoCarne,
  etiquetaRol,
} from './carne-dispositivo.service';
import { Roles } from '../models/roles';
import { Perfil } from '../models/interfaces';

vi.mock('@capacitor/camera', () => ({
  CameraSource: { Prompt: 'PROMPT', Camera: 'CAMERA', Photos: 'PHOTOS' },
  CameraResultType: { Uri: 'uri', Base64: 'base64', DataUrl: 'dataUrl' },
  CameraDirection: { Rear: 'REAR', Front: 'FRONT' },
  Camera: {
    getPhoto: vi.fn(),
  },
}));

describe('CarneDispositivoService', () => {
  let service: CarneDispositivoService;

  beforeEach(() => {
    localStorage.clear();
    vi.clearAllMocks();
    TestBed.configureTestingModule({});
    service = TestBed.inject(CarneDispositivoService);
  });

  it('genera el código y etiqueta según el rol del perfil', () => {
    const cliente: Perfil = {
      id: 4,
      username: 'cliente01',
      rol_id: Roles.Cliente,
      nombre_completo: 'Andrea Fernández Castro',
      cliente_id: 1,
      entrenador_id: null,
      administrador_id: null,
    };
    expect(etiquetaRol(Roles.Cliente)).toBe('Cliente');
    expect(construirCodigoCarne(cliente)).toBe('GYM-CLI-0001');
  });

  it('guarda, recupera y elimina la foto usando Capacitor Preferences', async () => {
    const dataUrl = 'data:image/jpeg;base64,abc123';
    await service.guardarFoto(4, dataUrl);
    expect(await service.obtenerFoto(4)).toBe(dataUrl);

    await service.eliminarFoto(4);
    expect(await service.obtenerFoto(4)).toBeNull();
  });

  it('guarda y recupera el resumen local del carné', async () => {
    const perfil: Perfil = {
      id: 2,
      username: 'entrenador1',
      rol_id: Roles.Entrenador,
      nombre_completo: 'Carlos Mora',
      cliente_id: null,
      entrenador_id: 7,
      administrador_id: null,
    };

    const guardado = await service.guardarResumen(2, perfil);
    expect(guardado.codigo).toBe('GYM-ENT-0007');
    expect(guardado.rol).toBe('Entrenador');

    const recuperado = await service.obtenerResumen(2);
    expect(recuperado?.nombre_completo).toBe('Carlos Mora');
    expect(recuperado?.codigo).toBe('GYM-ENT-0007');
  });

  it('captura fotografía con Capacitor Camera y devuelve DataURL', async () => {
    vi.mocked(Camera.getPhoto).mockResolvedValue({
      dataUrl: 'data:image/jpeg;base64,foto-prueba',
      format: 'jpeg',
      saved: false,
    });

    const resultado = await service.capturarFoto('camara');
    expect(resultado).toBe('data:image/jpeg;base64,foto-prueba');
  });

  it('devuelve null sin error si el usuario cancela la cámara', async () => {
    vi.mocked(Camera.getPhoto).mockRejectedValue(new Error('User cancelled photos app'));

    const resultado = await service.capturarFoto('camara');
    expect(resultado).toBeNull();
  });

  it('propaga un mensaje amigable si falla el acceso al hardware', async () => {
    vi.mocked(Camera.getPhoto).mockRejectedValue(new Error('Permission denied'));

    await expect(service.capturarFoto('camara')).rejects.toThrow(
      'No se pudo acceder a la cámara o galería del dispositivo.'
    );
  });
});
