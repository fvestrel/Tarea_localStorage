import { HttpClient } from '@angular/common/http';
import { inject, Service, signal } from '@angular/core';
import { map,Observable,tap } from 'rxjs';
import { ICliente } from '../interfases/icliente';
import { environment } from '../../environments/environment';

// Forma de la respuesta de api.php en POST, PUT y DELETE
export interface IRespuesta {
    estado: boolean
}

@Service()
export class Cliente {

    // La URL sale de environment; cookies y token XSRF los agrega el interceptor
    ruta:string = `${environment.apiUrl}/api.php`;

    private readonly _http = inject(HttpClient)
        contadorSesion = signal(0)
        contadorCokies = signal(0)

    todos2():Observable<ICliente[]>{
        return this._http.get<ICliente[]>(this.ruta,{
            withCredentials: true,
            observe: 'response'
        }).pipe(
            tap((res) => {
                this.contadorSesion.set(Number(res.headers.get('X-Contador-Sesion') ?? 0));
                this.contadorCokies.set(Number(res.headers.get('X-Contador-Cookie') ?? 0));
            }), map((res) => res.body || [])
        )    
    }
        contador= signal(Number(localStorage.getItem('contador') ?? 0))
    todos():Observable<ICliente[]>{
        return this._http.get<ICliente[]>(this.ruta).pipe(
            tap((clientes) => {
                const valor = Number(localStorage.getItem('contador') ?? 0) + 1;
                localStorage.setItem('contador', String(valor));
                this.contador.set(valor);
                localStorage.setItem('clientes', JSON.stringify(clientes));
            })
        )
    }

    clientes_en_localstorage():ICliente[]{
        return JSON.parse(localStorage.getItem('clientes') ?? '[]')
    }
    uno(id:number):Observable<ICliente>{
        return this._http.get<ICliente>(this.ruta+'?id='+ id,{withCredentials: true})
    }
    // api.php responde {"estado": true/false}, no un cliente
    insertar(cliente:ICliente):Observable<IRespuesta>{
        return this._http.post<IRespuesta>(this.ruta,cliente,{withCredentials: true})
    }
    editar(cliente:ICliente):Observable<IRespuesta>{
        return this._http.put<IRespuesta>(this.ruta + '?id=' + cliente.id ,cliente,{withCredentials: true})
    }
    eliminar(id:number):Observable<IRespuesta>{
        return this._http.delete<IRespuesta>(this.ruta+'?id='+ id,{withCredentials: true})
    }

}
