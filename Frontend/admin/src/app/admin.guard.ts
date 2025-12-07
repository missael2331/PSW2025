import { Injectable } from '@angular/core';
import { CanActivate, Router } from '@angular/router';

@Injectable({
  providedIn: 'root'
})
export class AdminGuard implements CanActivate {
  
  constructor(private router: Router) {}

  canActivate(): boolean {
    const isLoggedIn = localStorage.getItem('isLoggedIn');
    const userRole = localStorage.getItem('userRole');
    
    // Solo permitir acceso a administradores
    if (isLoggedIn === 'true' && userRole === 'admin') {
      return true;
    } else {
      // Redirigir a dashboard o página de acceso denegado
      this.router.navigate(['/dashboard']);
      return false;
    }
  }
}