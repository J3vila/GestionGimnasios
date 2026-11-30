import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { MatDialogRef } from '@angular/material/dialog';
import { vi } from 'vitest';
import { FrmLogin } from './frm-login';

describe('FrmLogin', () => {
  let component: FrmLogin;
  let fixture: ComponentFixture<FrmLogin>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [FrmLogin],
      providers: [
        provideHttpClient(), provideHttpClientTesting(), provideRouter([]),
        { provide: MatDialogRef, useValue: { close: vi.fn() } },
      ],
    }).compileComponents();

    fixture = TestBed.createComponent(FrmLogin);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('el formulario es inválido mientras falten usuario o contraseña', () => {
    expect(component.frmLogin().invalid()).toBe(true);
    component.objLogin.set({ username: 'admin', password: 'Admin123#' });
    expect(component.frmLogin().invalid()).toBe(false);
  });
});
