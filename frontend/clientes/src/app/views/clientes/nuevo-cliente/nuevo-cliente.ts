import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { FormBuilder, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { ICliente } from '../../../interfases/icliente';
import { Cliente } from '../../../services/cliente';
import { mensajeError } from '../../../services/errores';

@Component({
  imports: [ReactiveFormsModule, RouterLink],
  selector: 'app-nuevo-cliente',
  styleUrl: './nuevo-cliente.css',
  templateUrl: './nuevo-cliente.html',
})
export class NuevoCliente implements OnInit {

  frmClientes:FormGroup;
  id: number = 0;

  constructor(private fb:FormBuilder, private readonly _clienteServicio:Cliente, 
    private readonly router:Router, private readonly parametros:ActivatedRoute, 
    private readonly _cdr: ChangeDetectorRef
  ){
    this.frmClientes = fb.group({
      nombre:['', Validators.required],
      apellido:['', Validators.required],
      correo: ['', [Validators.required, Validators.email]],
      telefono:['', Validators.required],
      estado:true   // un cliente nuevo empieza ACTIVO
    })
  }

  ngOnInit(): void {
    this.id = Number(this.parametros.snapshot.paramMap.get('id'))

    // Si es un cliente nuevo (id = 0) no hay nada que cargar
    if(this.id <= 0){
      return
    }

    this._clienteServicio.uno(this.id).subscribe({
      next: cliente =>{
        if(cliente){
          // MySQL devuelve estado como 1/0; la casilla necesita true/false
          this.frmClientes.patchValue({
            ...cliente,
            estado: Number(cliente.estado) === 1
          })
          this._cdr.detectChanges()
        }else{
          alert('El cliente no existe o fue eliminado')
          this.router.navigate(['/'])
        }
      },
      error: error =>{
        console.log(error)
        alert(mensajeError(error))
      }
    })
  }

  grabar(){
    if(this.frmClientes.invalid){
      this.frmClientes.markAllAsTouched()
      return
    }
    const cliente:ICliente = this.frmClientes.value
    if(this.id > 0 ){
      //actualizar
      cliente.id = this.id

      console.log(cliente)
       this._clienteServicio.editar(cliente).subscribe(
      {
        next : dato =>{
          if(dato.estado){
            alert('Se guardo con exito')
            this.frmClientes.reset();
            this.router.navigate(['/'])
          }
        },
        error: error =>{
          console.log(error)
          alert(mensajeError(error))
        }
      }
    );
    }else{
      this._clienteServicio.insertar(cliente).subscribe(
            {
              next : dato =>{
                if(dato.estado){
                  alert('Se guardo con exito')
                  this.frmClientes.reset();
                  this.router.navigate(['/'])
                }
              },
              error: error =>{
                console.log(error)
                alert(mensajeError(error))
              }
            }
          );
    }
   
    

  }


}
