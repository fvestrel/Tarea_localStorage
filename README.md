# Semana5_login – Clientes con login (Angular + PHP)

CRUD de clientes con un **login simple**. Angular envía las credenciales a la API PHP. PHP las valida y crea una **sesión de servidor** con cookie **HttpOnly**. Angular guarda **solo el nombre del usuario** en `localStorage` y, antes de cada ruta protegida, **pregunta al backend** si la sesión sigue viva.

```
Angular (localhost:4200)                         PHP + MySQL (XAMPP, localhost:80)
──────────────────────────                       ─────────────────────────────────
Login ─ POST auth.php?accion=login ───────────▶  valida, regenera ID de sesión
       ◀──── 200 {usuario} + Set-Cookie ───────  SEXTO_SESION (HttpOnly) + XSRF-TOKEN
localStorage.usuario = {usuario, nombre}
Guard ─ GET auth.php?accion=sesion ───────────▶  200 | 401 (NO_AUTENTICADO / SESION_EXPIRADA)
CRUD  ─ GET/POST/PUT/DELETE api.php ──────────▶  401 sin sesión, 403 sin token XSRF, 400 datos inválidos
Logout─ POST auth.php?accion=logout ──────────▶  destruye la sesión y borra las cookies
```

## Requisitos

- XAMPP con **Apache** y **MySQL** encendidos (PHP 8.1+; probado con PHP 8.4)
- Node.js 20+ y npm
- El proyecto debe estar en `C:\xampp\htdocs\trabajos\Semana5_login` (o ajuste `apiUrl`, ver abajo)

## 1. Backend PHP

1. **Base de datos**: importe `backend/sql/sexto.sql` desde phpMyAdmin (pestaña *Importar*) o por consola:
   ```powershell
   Get-Content "backend\sql\sexto.sql" | C:\xampp\mysql\bin\mysql.exe -uroot
   ```
   El script es seguro de ejecutar varias veces y crea las tablas `clientes` y `usuarios`, más el usuario de prueba.

   | Usuario | Contraseña |
   |---------|------------|
   | `admin` | `Admin123*` |

   La contraseña se guarda con `password_hash` (bcrypt), nunca en texto plano.

2. **Variables de entorno**: copie la plantilla y ajústela.
   ```powershell
   Copy-Item backend\.env.example backend\.env
   ```
   `backend/.env` está en `.gitignore` y `backend/.htaccess` impide que Apache lo sirva (responde 403).

3. Pruebe en el navegador: `http://localhost/trabajos/Semana5_login/backend/auth.php?accion=sesion` debe responder `401 {"codigo":"NO_AUTENTICADO"}`.

### Variables de entorno (`backend/.env`)

| Variable | Ejemplo | Para qué sirve |
|---|---|---|
| `APP_DEBUG` | `false` | `true` agrega el detalle técnico a los errores 500 (solo en desarrollo) |
| `FRONTEND_ORIGIN` | `http://localhost:4200,http://localhost:4300` | Orígenes CORS permitidos, separados por coma (con credenciales no se admite `*`) |
| `DB_HOST` / `DB_PORT` / `DB_NAME` / `DB_USER` / `DB_PASSWORD` | `localhost` / `3306` / `sexto` / `root` / *(vacío)* | Conexión MySQL |
| `SESSION_COOKIE_NAME` | `SEXTO_SESION` | Nombre de la cookie de sesión (HttpOnly) |
| `CSRF_COOKIE_NAME` / `CSRF_HEADER_NAME` | `XSRF-TOKEN` / `X-XSRF-TOKEN` | Cookie y cabecera del token anti-CSRF |
| `COOKIE_SECURE` | `true` | Flag `Secure`. Los navegadores aceptan cookies `Secure` en `http://localhost`. En producción use HTTPS |
| `COOKIE_SAMESITE` | `Strict` | `Strict`, `Lax` o `None` (`None` exige `Secure`) |
| `SESSION_IDLE_MINUTES` | `15` | Minutos de inactividad antes de que la sesión expire |
| `SESSION_MAX_MINUTES` | `480` | Duración máxima absoluta de la sesión |
| `LOGIN_MAX_INTENTOS` | `5` | Intentos fallidos antes de bloquear la cuenta |
| `LOGIN_BLOQUEO_MINUTOS` | `5` | Duración del bloqueo |

## 2. Frontend Angular

```powershell
cd frontend\clientes
npm install
npm start            # http://localhost:4200
```

Si el puerto 4200 está ocupado, use `npx ng serve --port 4300` (ese origen ya está permitido en `FRONTEND_ORIGIN`).

La URL de la API está en `src/environments/environment.ts` (`apiUrl`). Ese archivo es público y **no contiene secretos**.

Pruebas unitarias: `npx ng test --watch=false`.

## Estructura del repositorio

```
Semana5_login/
├── README.md
├── backend/
│   ├── .env.example          plantilla de configuración (el .env real no se versiona)
│   ├── .htaccess             bloquea .env, src/ y sql/
│   ├── bootstrap.php         autoload, .env, errores JSON, contenedor DI, CORS, sesión
│   ├── auth.php              endpoint de autenticación (csrf | sesion | login | logout)
│   ├── api.php               CRUD de clientes (ruta PROTEGIDA)
│   ├── cliente.php           modelo Cliente (existente)
│   ├── conexion.php          conexión MySQL (ahora lee el .env)
│   ├── sql/sexto.sql         esquema + usuario de prueba
│   └── src/                  código en capas (namespace App\)
│       ├── Contenedor.php                  inyección de dependencias (singletons)
│       ├── Config/Env.php, Configuracion.php
│       ├── Http/Respuesta.php, Cors.php    respuestas JSON uniformes y CORS
│       ├── Seguridad/GestorSesion.php      cookie de sesión, regeneración, expiración
│       ├── Seguridad/Csrf.php              token XSRF sincronizado
│       ├── Seguridad/Guardia.php           "middleware" de rutas protegidas
│       ├── Repositorios/UsuarioRepositorio.php   solo SQL
│       ├── Servicios/AuthServicio.php            reglas de negocio del login
│       └── Controladores/AuthControlador.php     HTTP ⇄ servicio (códigos de estado)
└── frontend/clientes/src/
    ├── environments/environment.ts       apiUrl y nombres de cookie y cabecera
    └── app/
        ├── services/auth.ts              estado de sesión CENTRALIZADO (signals)
        ├── services/errores.ts           mensajes de error claros
        ├── interceptors/auth-interceptor.ts
        ├── guards/auth-guard.ts          authGuard (protegidas) + invitadoGuard (login)
        ├── views/login/                  formulario reactivo de login
        └── componentes/navbar/           usuario actual + "Cerrar sesión"
```

## API de autenticación

| Método y URL | Respuesta |
|---|---|
| `GET auth.php?accion=csrf` | `200`. Emite la cookie `XSRF-TOKEN` |
| `GET auth.php?accion=sesion` | `200 {usuario, expiraEn}` o `401 NO_AUTENTICADO / SESION_EXPIRADA` |
| `POST auth.php?accion=login` `{usuario, password}` | `200` · `400 DATOS_INVALIDOS` · `401 CREDENCIALES_INVALIDAS {intentosRestantes}` · `403 CUENTA_BLOQUEADA {segundosBloqueo}` · `403 CSRF_INVALIDO` |
| `POST auth.php?accion=logout` | `200`. Destruye la sesión y borra las cookies |
| `* api.php` | `401` sin sesión · `403 CSRF_INVALIDO` en POST/PUT/DELETE sin token · `400` datos inválidos |

Todos los errores tienen la forma `{ "ok": false, "codigo": "...", "mensaje": "..." }`. Los errores 500 nunca muestran detalles internos, salvo con `APP_DEBUG=true`.

## Seguridad implementada

- **Cookie de sesión `SEXTO_SESION`**: `HttpOnly` (JavaScript no puede leerla), `Secure` y `SameSite=Strict`. Además, `use_strict_mode` y `use_only_cookies` están activados.
- **Regeneración de sesión tras el login** (`session_regenerate_id(true)`), lo que evita la fijación de sesión. El token XSRF también se rota.
- **CSRF/XSRF**: el token se guarda en la sesión y en la cookie `XSRF-TOKEN` (legible por Angular). El interceptor lo envía en la cabecera `X-XSRF-TOKEN` y PHP lo compara con `hash_equals`. Angular solo hace esto automáticamente con URLs relativas; como la API es absoluta, lo hace el interceptor.
- **`withCredentials`**: el interceptor lo agrega a toda petición dirigida a la API. CORS solo permite los orígenes configurados.
- **Expiración** por inactividad y por tiempo máximo. El backend responde `401 SESION_EXPIRADA` y Angular muestra "Su sesión expiró".
- **Reintentos**:
  - Bloqueo de la cuenta tras N intentos fallidos, mostrando los intentos restantes y una cuenta regresiva.
  - El interceptor reintenta los GET ante fallos de red y repite una vez la petición si el token XSRF venció.
- **Sin enumeración de usuarios**: los usuarios inexistentes reciben la misma respuesta y tardan lo mismo (hash ficticio).
- **Logout**: destruye la sesión en el servidor, borra las cookies `SEXTO_SESION` y `XSRF-TOKEN`, y limpia `localStorage`, aunque la red falle.
- **`returnUrl` seguro**: solo acepta rutas internas, lo que evita redirecciones abiertas.

## Prueba manual end-to-end

1. Abra `http://localhost:4200/`. Lo redirige a `/login?returnUrl=/` con el mensaje "Inicie sesión para continuar".
2. Ingrese `admin` con una contraseña incorrecta. Aparecen "Usuario o contraseña incorrectos" y "Le quedan 4 intento(s)".
3. Ingrese `admin` / `Admin123*`. Vuelve a la lista de clientes y la barra muestra "Administrador (admin)".
4. En DevTools → Application:
   - `localStorage.usuario` = `{"usuario":"admin","nombre":"Administrador"}`.
   - La cookie `SEXTO_SESION` aparece marcada como HttpOnly, Secure y Strict.
5. Pulse "Cerrar sesión". Vuelve al login con "Sesión cerrada correctamente" y `localStorage` queda vacío.
6. Abra `/nuevo-cliente` sin sesión. Lo envía al login y, tras ingresar, regresa a `/nuevo-cliente`.
7. Expiración: ponga `SESSION_IDLE_MINUTES=0` en el `.env`, navegue y verá "Su sesión expiró…". Luego restaure el valor.
8. Bloqueo: con 5 contraseñas incorrectas obtiene `403 CUENTA_BLOQUEADA` y el botón se deshabilita con una cuenta regresiva. Para desbloquear antes de tiempo:
   ```sql
   UPDATE sexto.usuarios SET intentos_fallidos=0, bloqueado_hasta=NULL WHERE usuario='admin';
   ```
