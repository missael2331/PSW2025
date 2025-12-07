import { Routes } from '@angular/router';
import { AuthGuard } from './auth.guard';

export const routes: Routes = [
  // === SECCIÓN ADMIN (Requiere autenticación) ===
  { 
    path: '', 
    loadComponent: () => import('./dashboard/dashboard.component').then(c => c.DashboardComponent),
    canActivate: [AuthGuard]
  },
  { 
    path: 'productos', 
    loadComponent: () => import('./productos/productos.component').then(c => c.Productos),
    canActivate: [AuthGuard]
  },
  { 
    path: 'usuarios', 
    loadComponent: () => import('./usuarios/usuarios.component').then(c => c.UsuariosComponent),
    canActivate: [AuthGuard]
  },
  { 
    path: 'pedidos', 
    loadComponent: () => import('./pedidos/pedidos.component').then(c => c.PedidosComponent),
    canActivate: [AuthGuard]
  },
  { 
    path: 'configuracion/contrasenas', 
    loadComponent: () => import('./contrasenas/contrasenas.component').then(c => c.ContrasenasComponent),
    canActivate: [AuthGuard]
  },

  // === SECCIÓN CLIENTE (Requiere autenticación) ===
  { 
    path: 'catalogo', 
    loadComponent: () => import('./catalogo/catalogo.component').then(c => c.CatalogoComponent),
    canActivate: [AuthGuard]
  }, 
    { 
  path: 'carrito', 
  loadComponent: () => {
    console.log('🔄 Cargando componente Carrito...');
    return import('./Carrito/carrito.component').then(c => {
      console.log('✅ Componente Carrito cargado:', c);
      return c.CarritoComponent;
    }).catch(error => {
      console.error('❌ Error cargando componente Carrito:', error);
      throw error;
    });
  },
  canActivate: [AuthGuard]

  },
  { 
    path: 'checkout', 
    loadComponent: () => import('./checkout/checkout.component').then(c => c.CheckoutComponent),
    canActivate: [AuthGuard]
  },
  { 
    path: 'mis-pedidos', 
    loadComponent: () => import('./mis-pedidos/mis-pedidos.component').then(c => c.MisPedidosComponent),
    canActivate: [AuthGuard]
  },
  { 
    path: 'perfil', 
    loadComponent: () => import('./perfil/perfil.component').then(c => c.PerfilComponent),
    canActivate: [AuthGuard]
  },

  // === LOGIN (Público) ===
  { 
    path: 'login', 
    loadComponent: () => import('./shared/login/login.component').then(c => c.LoginComponent) 
  },

  // === REDIRECCIONES ===
  { path: '**', redirectTo: 'login' }

  
];
