import { HttpErrorResponse } from '@angular/common/http';
import { IErrorApi } from '../interfases/iauth';

/** Extrae el cuerpo de error del backend, si lo hay. */
export function errorApi(error: unknown): IErrorApi | null {
    if (error instanceof HttpErrorResponse && error.error && typeof error.error === 'object' && 'codigo' in error.error) {
        return error.error as IErrorApi;
    }
    return null;
}

/** Mensaje claro para el usuario segun el tipo de error. */
export function mensajeError(error: unknown): string {
    if (error instanceof HttpErrorResponse) {
        if (error.status === 0) {
            return 'No se pudo conectar con el servidor. Verifique que XAMPP (Apache y MySQL) este encendido.';
        }
        const api = errorApi(error);
        if (api?.mensaje) {
            return api.mensaje;
        }
        if (error.status >= 500) {
            return 'El servidor tuvo un problema. Intente nuevamente en unos minutos.';
        }
    }
    return 'Ocurrio un error inesperado.';
}
