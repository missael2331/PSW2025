import { Component, OnInit, HostListener } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, RouterOutlet, Router, NavigationEnd } from '@angular/router';
import { MatToolbarModule } from '@angular/material/toolbar';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatMenuModule } from '@angular/material/menu';
import { MatDividerModule } from '@angular/material/divider';
import { filter } from 'rxjs/operators';
import { AuthService } from './auth.service';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    RouterOutlet,
    MatToolbarModule,
    MatButtonModule,
    MatIconModule,
    MatMenuModule,
    MatDividerModule
  ],
  templateUrl: './app.component.html',
  styleUrls: ['./app.component.css']
})
export class AppComponent implements OnInit {
  title = 'FutbolShop';
  isConfigMenuOpen = false;
  currentRoute = '/';
  isScrolled = false;
  isLoggedIn = false;

  constructor(
    private router: Router,
    private authService: AuthService
  ) {}

  ngOnInit() {
    // Verificar estado de autenticación al iniciar
    this.authService.verificarEstadoAutenticacion();
    
    // Suscribirse a cambios de autenticación
    this.authService.isLoggedIn$.subscribe(loggedIn => {
      this.isLoggedIn = loggedIn;
      console.log('🔄 Estado de login actualizado:', this.isLoggedIn);
    });

    // Detectar cambios de ruta
    this.router.events
      .pipe(filter(event => event instanceof NavigationEnd))
      .subscribe((event: any) => {
        this.currentRoute = event.url;
        console.log('📍 Ruta actual:', this.currentRoute);
      });
  }

  // Métodos para verificar roles
  esAdmin(): boolean {
    return this.authService.esAdministrador();
  }

  esCliente(): boolean {
    return this.authService.esUsuarioNormal();
  }

  estaLogueado(): boolean {
    return this.authService.estaAutenticado();
  }

  obtenerNombreUsuario(): string {
    return this.authService.obtenerNombreUsuario();
  }

  cerrarSesion(): void {
    this.authService.logout();
  }

  // Control del menú desplegable
  openConfigMenu() {
    this.isConfigMenuOpen = true;
  }

  closeConfigMenu() {
    this.isConfigMenuOpen = false;
  }

  // Efecto de scroll en la barra
  @HostListener('window:scroll', [])
  onWindowScroll() {
    this.isScrolled = window.scrollY > 10;
  }

  debugCompleto() {
  console.log(' === DEBUG COMPLETO ===');
  console.log(' Ruta actual:', this.currentRoute);
  console.log(' Estado auth:');
  console.log('  - isLoggedIn:', localStorage.getItem('isLoggedIn'));
  console.log('  - userRole:', localStorage.getItem('userRole'));
  console.log('  - userName:', localStorage.getItem('userName'));
  console.log('  - userId:', localStorage.getItem('userId'));
  console.log(' Roles:');
  console.log('  - esAdmin():', this.esAdmin());
  console.log('  - esCliente():', this.esCliente());
  console.log('  - estaLogueado():', this.estaLogueado());
  console.log(' Rutas configuradas:');
  console.log('  - /carrito existe en routes');
}
}