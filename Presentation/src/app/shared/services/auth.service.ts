import { HttpClient } from '@angular/common/http';
import { Service, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, finalize, map, of, tap } from 'rxjs';

import { IToken } from '../models/interfaces';
import { LoginForm } from '../models/interfaces';
import { TokenService } from './token.service';
import { User } from '../models/user-model';
import { environment } from '../../../environments/environment';

const API_URL = environment.servidor + '/auth';
const UMBRAL_REFRESCO_S = 300;

@Service()

export class AuthService {
  private http = inject(HttpClient);
  private readonly srvTokens = inject(TokenService);
  private readonly router = inject(Router);
  public userActualS = signal(this.isLoggedIn() ? this.userActual : new User());
  public sesionActiva = signal(this.isLoggedIn());
  private timerExp?: ReturnType<typeof setTimeout>;
  private refrescando = false;

  constructor() {
    if (this.isLoggedIn()) {
      this.programarCierre();
    }
  }

  private programarCierre() {
    clearTimeout(this.timerExp);
    const ms = Math.max(this.srvTokens.tokenTimeToExp() * 1000 - 1000, 0);
    this.timerExp = setTimeout(() => {
      this.loggout();
    }, ms);
  }

  public login(datos : LoginForm) {
    return this.http.post<IToken>(`${API_URL}/login`, datos)
      .pipe(
        tap((tokens) => {
          this.doLogin(tokens);
        }),
        map(() => true),
        catchError((error) => {
         return of (error.status);
        })
      )
  }
  public loggout() {
    if (this.srvTokens.token) {
      this.http.delete(`${API_URL}/loggout/${this.userActual.id}`,{})
        .subscribe();
    }
    this.doLogOut();
  }
  public sesionVencida() : boolean {
    return !!this.srvTokens.token && !!this.srvTokens.jwtTokenExp();
  }
  doLogin(tokens  : any) {
    this.srvTokens.setTokens(tokens);
    this.userActualS.set(this.userActual);
    this.sesionActiva.set(true);
    this.programarCierre();
  }
  doLogOut() {
    clearTimeout(this.timerExp);
    if (this.srvTokens.token) {
      this.srvTokens.removeTokens();
    }
    this.userActualS.set(this.userActual);
    this.sesionActiva.set(false);

    this.router.navigate(['/login']);
  }
  public isLoggedIn() : boolean {
    return !!this.srvTokens.token && !this.srvTokens.jwtTokenExp();
  }
  private get userActual() : User {
    if(!this.srvTokens.token) {
      return new User();
    } else {
      const tokenD = this.srvTokens.decodeToken();
      return new User({id: tokenD.sub, username: tokenD.username, rol_id: tokenD.rol_id })
    }
  }
  public refreshSession() : any {
    if (!this.refrescando && this.isLoggedIn() && this.srvTokens.tokenTimeToExp() <= UMBRAL_REFRESCO_S) {
      this.refrescando = true;
      return this.http.patch<IToken>(`${API_URL}/refresh-session/${this.userActual.id}`,
        {tkRef: this.srvTokens.refreshToken})
        .pipe(
          tap((tokens) => {
            if (this.srvTokens.token) {
              this.doLogin(tokens);
            }
          }),
          map(() => true),
          catchError((error) => {
            return of (error.status);
          }),
          finalize(() => this.refrescando = false)
        )
    }
    return of(false);
  }
}
