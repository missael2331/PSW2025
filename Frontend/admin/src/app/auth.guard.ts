// auth.guard.ts
import { Injectable } from '@angular/core';
import { CanActivate, Router, ActivatedRouteSnapshot } from '@angular/router';

@Injectable({
  providedIn: 'root'
})
export class AuthGuard implements CanActivate {
  
  constructor(private router: Router) {}

  canActivate(route: ActivatedRouteSnapshot): boolean {
    const currentPath = route.routeConfig?.path || '';
    
    console.log('🛡️ === AUTH GUARD ACTIVADO ===');
    console.log('📍 Ruta solicitada:', currentPath);
    console.log('🔍 URL completa:', window.location.href);

    const isLoggedIn = localStorage.getItem('isLoggedIn');
    const userRole = localStorage.getItem('userRole');
    const userName = localStorage.getItem('userName');
    const userId = localStorage.getItem('userId');
    
    console.log('📊 Estado de autenticación:');
    console.log('  - isLoggedIn:', isLoggedIn);
    console.log('  - userRole:', userRole);
    console.log('  - userName:', userName);
    console.log('  - userId:', userId);

    if (isLoggedIn !== 'true') {
      console.log('🚫 Usuario NO autenticado, redirigiendo a login');
      this.router.navigate(['/login']);
      return false;
    }

    console.log('✅ Usuario autenticado');

    // Secciones de ADMIN - solo accesibles para admin
    const seccionesAdmin = ['', 'productos', 'usuarios', 'pedidos', 'configuracion/contrasenas'];
    
    if (seccionesAdmin.includes(currentPath)) {
      if (userRole !== 'admin') {
        console.log('🚫 Cliente intentando acceder a sección admin, redirigiendo a catálogo');
        this.router.navigate(['/catalogo']);
        return false;
      }
      console.log('✅ Admin accediendo a sección admin - PERMITIDO');
    }

    // Secciones de CLIENTE - accesibles para todos los autenticados
    const seccionesCliente = ['catalogo', 'Carrito', 'checkout', 'mis-pedidos', 'perfil'];
    
    if (seccionesCliente.includes(currentPath)) {
      console.log('✅ Cliente accediendo a sección cliente - PERMITIDO');
      return true;
    }

    console.log('✅ Acceso PERMITIDO a ruta:', currentPath);
    return true;
  }
}