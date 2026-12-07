// Configuracion publica del frontend (NO poner secretos aqui: todo esto llega al navegador).
export const environment = {
  /** URL base del backend PHP (XAMPP). */
  apiUrl: 'http://localhost/trabajos/Semana5_login/backend',
  /** Deben coincidir con CSRF_COOKIE_NAME / CSRF_HEADER_NAME del .env del backend. */
  xsrfCookie: 'XSRF-TOKEN',
  xsrfHeader: 'X-XSRF-TOKEN',
  /** Clave de localStorage donde se guarda el nombre del usuario (solo para mostrarlo). */
  claveUsuario: 'usuario',
};
