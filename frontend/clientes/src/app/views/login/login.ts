import { Component, computed, DestroyRef, ElementRef, inject, OnInit, signal, viewChild } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { Auth } from '../../services/auth';
import { errorApi, mensajeError } from '../../services/errores';

@Component({
  imports: [ReactiveFormsModule],
  selector: 'app-login',
  styleUrl: './login.css',
  templateUrl: './login.html',
})
export class Login implements OnInit {
  private readonly fb = inject(FormBuilder);
  private readonly auth = inject(Auth);
  private readonly router = inject(Router);
  private readonly ruta = inject(ActivatedRoute);
  private readonly destroyRef = inject(DestroyRef);

  readonly frmLogin = this.fb.nonNullable.group({
    usuario: ['', [Validators.required, Validators.minLength(3), Validators.maxLength(50), Validators.pattern(/^[A-Za-z0-9._-]+$/)]],
    password: ['', [Validators.required, Validators.maxLength(128)]],
  });

  readonly enviando = signal(false);
  readonly mensajeError = signal('');
  readonly aviso = signal('');
  readonly intentosRestantes = signal<number | null>(null);
  readonly segundosBloqueo = signal(0);
  readonly verPassword = signal(false);
  readonly bloqueado = computed(() => this.segundosBloqueo() > 0);

  private readonly campoUsuario = viewChild<ElementRef<HTMLInputElement>>('campoUsuario');
  private readonly campoPassword = viewChild<ElementRef<HTMLInputElement>>('campoPassword');
  private temporizador?: ReturnType<typeof setInterval>;

  ngOnInit(): void {
    const motivo = this.ruta.snapshot.queryParamMap.get('motivo');
    if (motivo === 'expirada') {
      this.aviso.set('Su sesion expiro por inactividad. Ingrese nuevamente.');
    } else if (motivo === 'requerida') {
      this.aviso.set('Inicie sesion para continuar.');
    } else if (motivo === 'logout') {
      this.aviso.set('Sesion cerrada correctamente.');
    }
    this.destroyRef.onDestroy(() => clearInterval(this.temporizador));
  }

  invalido(campo: 'usuario' | 'password'): boolean {
    const control = this.frmLogin.controls[campo];
    return control.invalid && (control.touched || control.dirty);
  }

  ingresar(): void {
    if (this.enviando() || this.bloqueado()) {
      return;
    }
    if (this.frmLogin.invalid) {
      this.frmLogin.markAllAsTouched();
      (this.frmLogin.controls.usuario.invalid ? this.campoUsuario() : this.campoPassword())?.nativeElement.focus();
      return;
    }

    this.enviando.set(true);
    this.mensajeError.set('');
    this.aviso.set('');

    this.auth.login(this.frmLogin.getRawValue()).subscribe({
      next: () => {
        this.enviando.set(false);
        this.router.navigateByUrl(this.destinoSeguro());
      },
      error: (error) => {
        this.enviando.set(false);
        this.manejarError(error);
      },
    });
  }

  private manejarError(error: unknown): void {
    const api = errorApi(error);
    this.mensajeError.set(mensajeError(error));
    this.intentosRestantes.set(api?.intentosRestantes ?? null);

    if (api?.codigo === 'DATOS_INVALIDOS' && api.errores) {
      for (const [campo, mensaje] of Object.entries(api.errores)) {
        this.frmLogin.get(campo)?.setErrors({ servidor: mensaje });
      }
    }
    if (api?.codigo === 'CUENTA_BLOQUEADA' && api.segundosBloqueo) {
      this.iniciarBloqueo(api.segundosBloqueo);
    }
    if (api?.codigo === 'CREDENCIALES_INVALIDAS') {
      this.frmLogin.controls.password.reset();
      this.campoPassword()?.nativeElement.focus();
    }
  }

  private iniciarBloqueo(segundos: number): void {
    clearInterval(this.temporizador);
    this.segundosBloqueo.set(segundos);
    this.temporizador = setInterval(() => {
      this.segundosBloqueo.update((s) => Math.max(s - 1, 0));
      if (this.segundosBloqueo() === 0) {
        clearInterval(this.temporizador);
        this.mensajeError.set('');
      }
    }, 1000);
  }

  /** Solo rutas internas: evita redirecciones abiertas (?returnUrl=https://otro-sitio). */
  private destinoSeguro(): string {
    const url = this.ruta.snapshot.queryParamMap.get('returnUrl') ?? '/';
    return url.startsWith('/') && !url.startsWith('//') && !url.startsWith('/login') ? url : '/';
  }
}
