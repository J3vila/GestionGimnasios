import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { AdminComponent } from './admin-component';

describe('AdminComponent', () => {
  let component: AdminComponent;
  let fixture: ComponentFixture<AdminComponent>;
  let httpTesting: HttpTestingController;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [AdminComponent],
      providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([])],
    }).compileComponents();

    httpTesting = TestBed.inject(HttpTestingController);
    fixture = TestBed.createComponent(AdminComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
    TestBed.tick();
  });

  // el httpResource deja una petición pendiente: se responde antes de esperar estabilidad
  const responder = (data: unknown[]) =>
    httpTesting.expectOne((r) => r.url.includes('/administradores/filter/0/5'))
      .flush({ data, pagination: { offset: 0, limit: 5, total: data.length } });

  it('should create', () => {
    responder([]);
    expect(component).toBeTruthy();
  });

  it('carga la primera página de administrativos y muestra los datos', async () => {
    responder([{ id: 1, usuario_id: 1, nombre_completo: 'Administrador General', username: 'admin' }]);
    await fixture.whenStable();
    fixture.detectChanges();

    expect(component.dataSource().length).toBe(1);
    expect((fixture.nativeElement as HTMLElement).textContent).toContain('Administrador General');
  });
});
