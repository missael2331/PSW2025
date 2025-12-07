import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { HttpClient, HttpClientModule } from '@angular/common/http';
import { FormsModule } from '@angular/forms';

@Component({
  selector: 'app-pedidos',
  standalone: true,
  imports: [CommonModule, HttpClientModule, FormsModule],
  templateUrl: './pedidos.component.html',
  styleUrls: ['./pedidos.component.css']
})
export class PedidosComponent implements OnInit {
  pedidos: any[] = [];
  cargando: boolean = true;
  mensaje: string = '';
  filtroEstado: string = 'todos';

  constructor(private http: HttpClient) {}

  ngOnInit() {
    this.cargarPedidos();
  }

  cargarPedidos() {
    this.cargando = true;
    this.http.get<any[]>('http://localhost/POYECT/backend/pedidos.php')
      .subscribe({
        next: (data) => {
          console.log('Pedidos cargados:', data);
          this.pedidos = data;
          this.cargando = false;
        },
        error: (error) => {
          console.error('Error:', error);
          this.cargando = false;
          this.mostrarMensaje('Error al cargar pedidos', 'error');
        }
      });
  }

  cambiarEstado(pedido: any, nuevoEstado: string) {
    if (!confirm(`¿Cambiar estado del pedido #${pedido.id} a "${nuevoEstado}"?`)) {
      return;
    }

    const actualizar = {
      id: pedido.id,
      estado: nuevoEstado
    };

    this.http.put('http://localhost/POYECT/backend/pedidos.php', actualizar)
      .subscribe({
        next: (response: any) => {
          if (response.success) {
            pedido.estado = nuevoEstado;
            this.mostrarMensaje('Estado actualizado correctamente', 'success');
          } else {
            this.mostrarMensaje(response.error, 'error');
          }
        },
        error: (error) => {
          console.error('Error:', error);
          this.mostrarMensaje('Error al actualizar estado', 'error');
        }
      });
  }

  getPedidosFiltrados() {
    if (this.filtroEstado === 'todos') {
      return this.pedidos;
    }
    return this.pedidos.filter(pedido => pedido.estado === this.filtroEstado);
  }

  getColorEstado(estado: string): string {
    switch (estado) {
      case 'pendiente': return 'estado-pendiente';
      case 'confirmado': return 'estado-confirmado';
      case 'enviado': return 'estado-enviado';
      case 'entregado': return 'estado-entregado';
      case 'cancelado': return 'estado-cancelado';
      default: return 'estado-pendiente';
    }
  }

  getIconoEstado(estado: string): string {
    switch (estado) {
      case 'pendiente': return '';
      case 'confirmado': return '';
      case 'enviado': return '';
      case 'entregado': return '';
      case 'cancelado': return '';
      default: return '';
    }
  }

  getIconoMetodoPago(metodo: string): string {
    switch (metodo) {
      case 'tarjeta': return '💳';
      case 'paypal': return '📧';
      case 'transferencia': return '🏦';
      case 'efectivo': return '💵';
      default: return '💳';
    }
  }

  mostrarMensaje(mensaje: string, tipo: 'success' | 'error') {
    this.mensaje = mensaje;
    setTimeout(() => {
      this.mensaje = '';
    }, 5000);
  }

  recargarPedidos() {
    this.cargarPedidos();
  }

  getTotalPedidos(): number {
    return this.pedidos.length;
  }

  getTotalIngresos(): number {
    return this.pedidos.reduce((total, pedido) => total + (parseFloat(pedido.total) || 0), 0);
  }

  getPedidosHoy(): number {
    const hoy = new Date().toDateString();
    return this.pedidos.filter(pedido => {
      const fechaPedido = new Date(pedido.fecha_pedido).toDateString();
      return fechaPedido === hoy;
    }).length;
  }
}