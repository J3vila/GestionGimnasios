import { Component, OnDestroy, OnInit, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatIconModule } from '@angular/material/icon';

// Evento del navegador que permite instalar la web como app (Chrome / Android)
interface EventoInstalacion extends Event {
  prompt(): Promise<void>;
}

// Página pública para descargar la app Android o crear el acceso directo en iOS/Android
@Component({
  imports: [MatCardModule, MatButtonModule, MatIconModule, RouterLink],
  selector: 'app-descargar-app',
  templateUrl: './descargar-app.html',
})
export class DescargarApp implements OnInit, OnDestroy {
  readonly esIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
  readonly esAndroid = /android/i.test(navigator.userAgent);
  readonly puedeInstalar = signal(false);
  private eventoInstalacion: EventoInstalacion | null = null;

  private readonly alPoderInstalar = (e: Event) => {
    e.preventDefault();
    this.eventoInstalacion = e as EventoInstalacion;
    this.puedeInstalar.set(true);
  };

  ngOnInit(): void {
    window.addEventListener('beforeinstallprompt', this.alPoderInstalar);
  }

  ngOnDestroy(): void {
    window.removeEventListener('beforeinstallprompt', this.alPoderInstalar);
  }

  instalar(): void {
    this.eventoInstalacion?.prompt();
    this.puedeInstalar.set(false);
  }
}
