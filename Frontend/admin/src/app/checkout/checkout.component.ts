import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { HttpClient } from '@angular/common/http';
import { CarritoService } from '../services/carrito.service';

@Component({
  selector: 'app-checkout',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './checkout.component.html',
  styleUrls: ['./checkout.component.css']
})
export class CheckoutComponent implements OnInit {
  carritoItems: any[] = [];
  total: number = 0;
  procesando: boolean = false;
  mensajeError: string = '';

  datosEnvio = {
    nombre: '',
    direccion: '',
    ciudad: '',
    telefono: '',
    notas: ''
  };

  constructor(
    private carritoService: CarritoService,
    private http: HttpClient,
    private router: Router
  ) {}

  ngOnInit() {
    this.carritoItems = this.carritoService.obtenerCarrito();
    this.total = this.carritoService.calcularTotal();
    
    // Cargar datos del usuario si está logueado
    const usuario = localStorage.getItem('userName');
    if (usuario) {
      this.datosEnvio.nombre = usuario;
    }

    // Si el carrito está vacío, redirigir al catálogo
    if (this.carritoItems.length === 0) {
      this.router.navigate(['/catalogo']);
    }
  }

  confirmarPedido() {
    this.procesando = true;
    this.mensajeError = '';

    // Validar que el carrito no esté vacío
    if (this.carritoItems.length === 0) {
      this.mensajeError = 'El carrito está vacío';
      this.procesando = false;
      return;
    }

    // Validar datos de envío
    if (!this.datosEnvio.nombre || !this.datosEnvio.direccion || !this.datosEnvio.ciudad || !this.datosEnvio.telefono) {
      this.mensajeError = 'Por favor completa todos los campos obligatorios';
      this.procesando = false;
      return;
    }

    // Preparar datos del pedido
    const pedidoData = {
      productos: this.carritoItems,
      total: this.total,
      envio: this.datosEnvio,
      fecha: new Date().toISOString(),
      usuario_id: localStorage.getItem('userId') || null,
      estado: 'pendiente'
    };

    console.log('Enviando pedido:', pedidoData);

    // Enviar pedido al backend
    this.http.post<any>('http://localhost/POYECT/backend/pedidos.php', pedidoData)
      .subscribe({
        next: (response) => {
          if (response.success) {
            // Pedido exitoso - limpiar carrito y redirigir
            this.carritoService.limpiarCarrito();
            this.router.navigate(['/confirmacion', response.pedido_id]);
          } else {
            this.mensajeError = response.error || 'Error al procesar el pedido';
          }
          this.procesando = false;
        },
        error: (error) => {
          console.error('Error:', error);
          this.mensajeError = 'Error de conexión. Intenta nuevamente.';
          this.procesando = false;
        }
      });
  }

  volverAlCarrito() {
    this.router.navigate(['/carrito']);
  }

  actualizarCarrito() {
    this.carritoItems = this.carritoService.obtenerCarrito();
    this.total = this.carritoService.calcularTotal();
  }

  eliminarItem(id: number) {
    this.carritoService.eliminarDelCarrito(id);
    this.actualizarCarrito();
  }

  actualizarCantidad(id: number, cantidad: number) {
    if (cantidad < 1) {
      this.eliminarItem(id);
    } else {
      this.carritoService.actualizarCantidad(id, cantidad);
      this.actualizarCarrito();
    }
  }
}