// mis-pedidos/mis-pedidos.component.ts
import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { HttpClient, HttpClientModule } from '@angular/common/http';
import { Router } from '@angular/router';

@Component({
  selector: 'app-mis-pedidos',
  standalone: true,
  imports: [CommonModule, HttpClientModule],
  templateUrl: './mis-pedidos.component.html',
  styleUrls: ['./mis-pedidos.component.css']
})
export class MisPedidosComponent implements OnInit {
  pedidos: any[] = [];
  isLoading = true;
  errorMessage = '';
  usuarioId: string = '';

  constructor(
    private http: HttpClient,
    public router: Router
  ) {}

  ngOnInit() {
    this.verificarAutenticacion();
  }

  verificarAutenticacion() {
    this.usuarioId = localStorage.getItem('userId') || '';
    const estaLogueado = localStorage.getItem('isLoggedIn') === 'true';
    
    console.log('🔐 Verificando autenticación para mis pedidos:', { 
      usuarioId: this.usuarioId, 
      estaLogueado 
    });
    
    if (!estaLogueado || !this.usuarioId) {
      console.log('🚫 Usuario no autenticado, redirigiendo a login');
      this.router.navigate(['/login']);
      return;
    }
    
    this.cargarMisPedidos();
  }

  cargarMisPedidos() {
    console.log('📦 Cargando pedidos del usuario:', this.usuarioId);
    
    this.isLoading = true;
    this.errorMessage = '';

    // Usar pedidos_cliente.php que filtra por usuario
    this.http.get<any[]>(`http://localhost/POYECT/backend/pedidos_cliente.php?usuario_id=${this.usuarioId}`)
      .subscribe({
        next: (pedidos) => {
          console.log('✅ Pedidos del usuario cargados:', pedidos);
          this.pedidos = pedidos;
          this.isLoading = false;
        },
        error: (error) => {
          console.error('❌ Error cargando pedidos:', error);
          this.errorMessage = 'Error al cargar tus pedidos';
          this.isLoading = false;
        }
      });
  }

  verDetallePedido(pedidoId: number) {
    console.log('🔍 Ver detalle del pedido:', pedidoId);
    // Aquí puedes implementar la navegación al detalle del pedido
    alert(`Detalle del pedido #${pedidoId} - Funcionalidad en desarrollo`);
  }

  obtenerColorEstado(estado: string): string {
    const colores: { [key: string]: string } = {
      'pendiente': '#ff9800',
      'confirmado': '#2196f3',
      'enviado': '#9c27b0',
      'entregado': '#4caf50',
      'cancelado': '#f44336'
    };
    return colores[estado] || '#666';
  }

  obtenerIconoEstado(estado: string): string {
    const iconos: { [key: string]: string } = {
      'pendiente': '⏳',
      'confirmado': '✅',
      'enviado': '🚚',
      'entregado': '🎁',
      'cancelado': '❌'
    };
    return iconos[estado] || '📦';
  }

  formatearFecha(fecha: string): string {
    return new Date(fecha).toLocaleDateString('es-ES', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    });
  }

  formatearMoneda(valor: number): string {
    return new Intl.NumberFormat('es-MX', {
      style: 'currency',
      currency: 'MXN'
    }).format(valor);
  }

  recargarPedidos() {
    this.cargarMisPedidos();
  }

  volverAlCatalogo() {
    this.router.navigate(['/catalogo']);
  }
}