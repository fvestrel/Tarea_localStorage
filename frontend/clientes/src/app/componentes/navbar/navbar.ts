import { Component, inject, signal } from '@angular/core';
import { Router, RouterLink, RouterLinkActive } from '@angular/router';
import { Auth } from '../../services/auth';

@Component({
  imports: [RouterLink, RouterLinkActive],
  selector: 'app-navbar',
  styleUrl: './navbar.css',
  templateUrl: './navbar.html',
})
export class Navbar {
  protected readonly auth = inject(Auth);
  private readonly router = inject(Router);
  protected readonly cerrando = signal(false);

  cerrarSesion(): void {
    this.cerrando.set(true);
    // Aunque falle la red, el servicio limpia el estado local (finalize)
    this.auth.logout().subscribe({
      complete: () => this.irAlLogin(),
      error: () => this.irAlLogin(),
    });
  }

  private irAlLogin(): void {
    this.cerrando.set(false);
    this.router.navigate(['/login'], { queryParams: { motivo: 'logout' } });
  }
}
