import { Routes } from '@angular/router';
import { Clientes } from './views/clientes/clientes';
import { NuevoCliente } from './views/clientes/nuevo-cliente/nuevo-cliente';
import { Admin } from './admin/admin';
import { Pacientes } from './admin/pacientes/pacientes';
import { Citas } from './admin/citas/citas';
import { Reportes } from './admin/reportes/reportes';
import { Login } from './views/login/login';
import { authGuard, invitadoGuard } from './guards/auth-guard';

export const routes: Routes = [
    // Publica: solo para quien NO tiene sesion
    { path:'login', component:Login, canActivate:[invitadoGuard], title:'Iniciar sesion' },

    // Protegidas: requieren sesion valida en el backend
    { path:'', component:Clientes, pathMatch:'full', canActivate:[authGuard], title:'Clientes' },
    { path:'nuevo-cliente', component:NuevoCliente, canActivate:[authGuard], title:'Nuevo cliente' },
    { path:'editar-cliente/:id', component:NuevoCliente, canActivate:[authGuard], title:'Editar cliente' },
    {
        path:'seguridad',
        title:'Seguridad',
        component:Admin,
        canActivate:[authGuard],
        children:[
            {
                path:'pacientes',
                component:Pacientes
            },
            {
                path:'citas',
                component:Citas
            },{
                path:'reportes',
                component:Reportes
            },{
                path:'',
                redirectTo:'pacientes',
                pathMatch:'full'
            }
        ]
    },
    // Cualquier direccion que no exista regresa a la lista (debe ir AL FINAL)
    { path:'**', redirectTo:'' }

];
