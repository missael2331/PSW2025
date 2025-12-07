import { Injectable } from '@angular/core';
import { CanActivate, Router } from '@angular/router';

@Injectable({
  providedIn: 'root'
})
export class AuthClientGuard implements CanActivate {
  
  constructor(private router: Router) {}

  canActivate(): boolean {
    const isLoggedIn = localStorage.getItem('isLoggedIn');
    const userRole = localStorage.getItem('userRole');
    
    console.log('🛡️ AuthClientGuard verificando...');
    console.log('📊 isLoggedIn:', isLoggedIn);
    console.log('🎭 userRole:', userRole);
    
    // ✅ Permitir acceso a usuarios logueados que NO sean admin
    if (isLoggedIn === 'true' && userRole !== 'admin') {
      console.log('✅ Acceso permitido: Usuario cliente');
      return true;
    } 
    // ❌ Si es admin, redirigir al panel de admin
    else if (isLoggedIn === 'true' && userRole === 'admin') {
      console.log('🚫 Acceso denegado: Es administrador');
      console.log('🔀 Redirigiendo admin al panel correspondiente...');
      // Opcional: Redirigir al proyecto admin si está en otro puerto
      // window.location.href = 'http://localhost:4201/admin/dashboard';
      this.router.navigate(['/login']);
      return false;
    } 
    // ❌ Si no está logueado, redirigir al login
    else {
      console.log('🔐 No autenticado, redirigiendo al login');
      this.router.navigate(['/login']);
      return false;
    }
  }
}