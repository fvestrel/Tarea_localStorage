export interface IUsuario {
    usuario: string
    nombre: string
}

export interface ICredenciales {
    usuario: string
    password: string
}

/** Respuesta 200 de auth.php?accion=login / sesion */
export interface IRespuestaSesion {
    ok: true
    usuario: IUsuario
    expiraEn: number
}

/** Cuerpo de error uniforme del backend (400 / 401 / 403 / 500) */
export interface IErrorApi {
    ok: false
    codigo: string
    mensaje: string
    errores?: Record<string, string>
    intentosRestantes?: number
    segundosBloqueo?: number
}
