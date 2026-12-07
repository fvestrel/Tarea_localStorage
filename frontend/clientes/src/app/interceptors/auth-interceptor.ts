import {
    HttpContextToken, HttpErrorResponse, HttpEvent, HttpHandlerFn, HttpInterceptorFn, HttpRequest,
} from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, Observable, retry, switchMap, throwError, timer } from 'rxjs';
import { environment } from '../../environments/environment';
import { Auth } from '../services/auth';
import { errorApi } from '../services/errores';

const METODOS_SEGUROS = ['GET', 'HEAD', 'OPTIONS'];
const REINTENTOS_RED = 2;
/** Marca para no reintentar dos veces por CSRF (evita bucles). */
const YA_REINTENTO_CSRF = new HttpContextToken<boolean>(() => false);

/**
 * Interceptor unico para llamadas al backend:
 *  1. withCredentials: envia la cookie de sesion HttpOnly.
 *  2. Agrega X-XSRF-TOKEN (leido de la cookie XSRF-TOKEN) en POST/PUT/DELETE.
 *     (El XSRF automatico de Angular solo actua con URLs relativas; la API es absoluta.)
 *  3. Reintenta GET ante fallos de red (status 0) con espera creciente.
 *  4. 403 CSRF_INVALIDO -> pide un token nuevo y repite la peticion UNA vez.
 *  5. 401 en una ruta protegida -> limpia la sesion local y manda al login.
 */
export const authInterceptor: HttpInterceptorFn = (req, next) => {
    if (!req.url.startsWith(environment.apiUrl)) {
        return next(req);
    }
    const auth = inject(Auth);
    const router = inject(Router);
    return enviar(req, next, auth, router);
};

function enviar(req: HttpRequest<unknown>, next: HttpHandlerFn, auth: Auth, router: Router): Observable<HttpEvent<unknown>> {
    return next(prepararPeticion(req)).pipe(
        retry({
            count: REINTENTOS_RED,
            delay: (error, intento) =>
                error instanceof HttpErrorResponse && error.status === 0 && METODOS_SEGUROS.includes(req.method)
                    ? timer(500 * intento)
                    : throwError(() => error),
        }),
        catchError((error: unknown) => {
            if (!(error instanceof HttpErrorResponse)) {
                return throwError(() => error);
            }
            const codigo = errorApi(error)?.codigo;

            if (error.status === 403 && codigo === 'CSRF_INVALIDO' && !req.context.get(YA_REINTENTO_CSRF)) {
                const repetida = req.clone({ context: req.context.set(YA_REINTENTO_CSRF, true) });
                return auth.obtenerCsrf().pipe(switchMap(() => enviar(repetida, next, auth, router)));
            }

            const esEndpointAuth = req.url.includes('/auth.php');
            if (error.status === 401 && !esEndpointAuth) {
                auth.limpiarSesionLocal();
                router.navigate(['/login'], {
                    queryParams: {
                        motivo: codigo === 'SESION_EXPIRADA' ? 'expirada' : 'requerida',
                        returnUrl: router.url,
                    },
                });
            }
            return throwError(() => error);
        }),
    );
}

function prepararPeticion(req: HttpRequest<unknown>): HttpRequest<unknown> {
    let preparada = req.clone({ withCredentials: true });
    if (!METODOS_SEGUROS.includes(req.method)) {
        const token = leerCookie(environment.xsrfCookie);
        if (token) {
            preparada = preparada.clone({ setHeaders: { [environment.xsrfHeader]: token } });
        }
    }
    return preparada;
}

function leerCookie(nombre: string): string | null {
    const par = document.cookie.split('; ').find((c) => c.startsWith(nombre + '='));
    return par ? decodeURIComponent(par.substring(nombre.length + 1)) : null;
}
