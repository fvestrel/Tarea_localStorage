import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { computed, inject, Service, signal } from '@angular/core';
import { catchError, finalize, map, Observable, of, tap, throwError } from 'rxjs';
import { environment } from '../../environments/environment';
import { ICredenciales, IRespuestaSesion, IUsuario } from '../interfases/iauth';

/**
 * Estado de autenticacion CENTRALIZADO (unica fuente de verdad).
 *  - La sesion real vive en el servidor (cookie HttpOnly SEXTO_SESION, invisible para JS).
 *  - En localStorage solo se guarda el nombre del usuario para mostrarlo en pantalla.
 *  - Toda ruta protegida se confirma contra el backend (verificarSesion).
 */
@Service()
export class Auth {
    private readonly _http = inject(HttpClient);
    private readonly url = `${environment.apiUrl}/auth.php`;

    private readonly _usuario = signal<IUsuario | null>(leerUsuarioLocal());
    private readonly _expiraEn = signal<number | null>(null);

    readonly usuario = this._usuario.asReadonly();
    readonly expiraEn = this._expiraEn.asReadonly();
    readonly autenticado = computed(() => this._usuario() !== null);

    constructor() {
        // Si se cierra sesion en otra pestana, esta tambien se entera.
        window.addEventListener('storage', (e) => {
            if (e.key === environment.claveUsuario) {
                this._usuario.set(leerUsuarioLocal());
            }
        });
    }

    /** Pide al backend la cookie XSRF-TOKEN (necesaria para POST/PUT/DELETE). */
    obtenerCsrf(): Observable<void> {
        return this._http.get<unknown>(`${this.url}?accion=csrf`).pipe(map(() => undefined));
    }

    /** Motivo de la ultima verificacion fallida: 'expirada' | 'requerida'. */
    ultimoMotivo: 'expirada' | 'requerida' = 'requerida';

    /** Pregunta al backend si la sesion sigue viva. Nunca lanza error: devuelve true/false. */
    verificarSesion(): Observable<boolean> {
        return this._http.get<IRespuestaSesion>(`${this.url}?accion=sesion`).pipe(
            tap((r) => this.establecer(r)),
            map(() => true),
            catchError((error: HttpErrorResponse) => {
                this.ultimoMotivo = error.error?.codigo === 'SESION_EXPIRADA' ? 'expirada' : 'requerida';
                if (error.status === 401) {
                    this.limpiarSesionLocal();
                }
                return of(false);
            }),
        );
    }

    login(credenciales: ICredenciales): Observable<IUsuario> {
        return this._http.post<IRespuestaSesion>(`${this.url}?accion=login`, credenciales).pipe(
            tap((r) => this.establecer(r)),
            map((r) => r.usuario),
        );
    }

    /** Cierra la sesion en el servidor y SIEMPRE limpia el estado local, aunque falle la red. */
    logout(): Observable<void> {
        return this._http.post<unknown>(`${this.url}?accion=logout`, {}).pipe(
            map(() => undefined),
            catchError((error) => (error.status === 0 ? throwError(() => error) : of(undefined))),
            finalize(() => this.limpiarSesionLocal()),
        );
    }

    limpiarSesionLocal(): void {
        localStorage.removeItem(environment.claveUsuario);
        this._usuario.set(null);
        this._expiraEn.set(null);
    }

    private establecer(r: IRespuestaSesion): void {
        const usuario: IUsuario = { usuario: r.usuario.usuario, nombre: r.usuario.nombre };
        localStorage.setItem(environment.claveUsuario, JSON.stringify(usuario));
        this._usuario.set(usuario);
        this._expiraEn.set(r.expiraEn);
    }
}

function leerUsuarioLocal(): IUsuario | null {
    try {
        const dato = JSON.parse(localStorage.getItem(environment.claveUsuario) ?? 'null');
        return dato && typeof dato.usuario === 'string' ? dato : null;
    } catch {
        return null;
    }
}
