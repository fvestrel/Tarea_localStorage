import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { map } from 'rxjs';
import { Auth } from '../services/auth';

/**
 * Ruta protegida: la sesion se valida SIEMPRE contra el backend
 * (el localStorage solo guarda el nombre; no prueba nada).
 */
export const authGuard: CanActivateFn = (route, state) => {
  const auth = inject(Auth);
  const rutas = inject(Router);

  return auth.verificarSesion().pipe(
    map((activa) =>
      activa
        ? true
        : rutas.createUrlTree(['/login'], {
            queryParams: { returnUrl: state.url, motivo: auth.ultimoMotivo },
          }),
    ),
  );
};

/** Ruta solo para invitados (login): si ya hay sesion, va a la pagina principal. */
export const invitadoGuard: CanActivateFn = () => {
  const auth = inject(Auth);
  const rutas = inject(Router);
  return auth.verificarSesion().pipe(map((activa) => (activa ? rutas.createUrlTree(['/']) : true)));
};
