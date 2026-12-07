import { ChangeDetectorRef, Component, inject, OnInit } from '@angular/core';
import { Cliente } from '../../services/cliente';
import { ICliente } from '../../interfases/icliente';
import { RouterLink } from '@angular/router';
import Swal from "sweetalert2"
import { mensajeError } from '../../services/errores';
@Component({
  imports: [RouterLink],
  selector: 'app-clientes',
  styleUrl: './clientes.css',
  templateUrl: './clientes.html',
})
export class Clientes implements OnInit {

  listaClientes:ICliente[] = []
  protected readonly clienteser = inject(Cliente)
  
  constructor(
    private _clienteServicio:Cliente, 
    private _cdr:ChangeDetectorRef

  ){}
  
  ngOnInit(): void {
    this.cargatabla()
  }

cargatabla()
{
  this._clienteServicio.todos().subscribe(
      {
        next: datos =>{
          this.listaClientes = datos
          console.table(this.listaClientes)
          this._cdr.detectChanges()
        },
        error: error => console.log(error)
      }
    )  
}
  eliminar(id:any){
    Swal.fire({
      title: "Esta seguro que desea eliminar el cliente?",
      showCancelButton: true,
      confirmButtonText: "Eliminar",
    }).then((result) => {
      if (result.isConfirmed) 
      {
        this._clienteServicio.eliminar(id).subscribe(
          {
            next: dato => {
              if(dato.estado){
                Swal.fire("Eliminado", "El cliente fue eliminado", "success");
                this.cargatabla()
              }else{
                Swal.fire("Error!", "No se pudo eliminar el cliente", "error");
              }
              },
              error:er =>{
                Swal.fire("Error!", mensajeError(er), "error");
              }})}
      else {
Swal.fire("Clientes!", "El usuario cancelo la eliminacion", "warning");
      }
    });
  }
}
