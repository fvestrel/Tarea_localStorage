import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { ActivatedRouteSnapshot, CanActivateFn, provideRouter, RouterStateSnapshot, UrlTree } from '@angular/router';
import { firstValueFrom, Observable } from 'rxjs';
import { authGuard } from './auth-guard';
import { environment } from '../../environments/environment';

describe('authGuard', () => {
  const executeGuard: CanActivateFn = (...guardParameters) =>
    TestBed.runInInjectionContext(() => authGuard(...guardParameters));
  const estado = { url: '/nuevo-cliente' } as RouterStateSnapshot;
  const urlSesion = `${environment.apiUrl}/auth.php?accion=sesion`;
  let http: HttpTestingController;

  beforeEach(() => {
    localStorage.clear();
    TestBed.configureTestingModule({
      providers: [provideRouter([]), provideHttpClient(), provideHttpClientTesting()],
    });
    http = TestBed.inject(HttpTestingController);
  });

  it('permite el paso si el backend confirma la sesion', async () => {
    const resultado = firstValueFrom(executeGuard({} as ActivatedRouteSnapshot, estado) as Observable<boolean | UrlTree>);
    http.expectOne(urlSesion).flush({ ok: true, usuario: { usuario: 'admin', nombre: 'Admin' }, expiraEn: 0 });
    expect(await resultado).toBe(true);
    expect(localStorage.getItem('usuario')).toContain('admin');
  });

  it('redirige al login con returnUrl si el backend responde 401', async () => {
    localStorage.setItem('usuario', JSON.stringify({ usuario: 'admin', nombre: 'Admin' }));
    const resultado = firstValueFrom(executeGuard({} as ActivatedRouteSnapshot, estado) as Observable<boolean | UrlTree>);
    http.expectOne(urlSesion).flush({ ok: false, codigo: 'SESION_EXPIRADA' }, { status: 401, statusText: 'Unauthorized' });
    const arbol = (await resultado) as UrlTree;
    expect(arbol.toString()).toBe('/login?returnUrl=%2Fnuevo-cliente&motivo=expirada');
    expect(localStorage.getItem('usuario')).toBeNull();
  });
});
