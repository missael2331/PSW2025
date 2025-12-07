// carrito.component.ts
import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { HttpClient, HttpClientModule } from '@angular/common/http';
import { Router, RouterModule } from '@angular/router';

@Component({
  selector: 'app-carrito',
  standalone: true,
  imports: [CommonModule, HttpClientModule, RouterModule],
  templateUrl: './carrito.component.html',
  styleUrls: ['./carrito.component.css']
})
export class CarritoComponent implements OnInit {
  itemsCarrito: any[] = [];
  isLoading = true;
  errorMessage = '';
  totalCarrito = 0;

  constructor(
    private http: HttpClient,
    public router: Router
  ) {}

  ngOnInit() {
    this.verificarAutenticacion();
  }

  verificarAutenticacion() {
    const usuarioId = localStorage.getItem('userId');
    const estaLogueado = localStorage.getItem('isLoggedIn') === 'true';
    
    console.log('🔐 Verificando autenticación:', { usuarioId, estaLogueado });
    
    if (!estaLogueado || !usuarioId) {
      console.log('🚫 Usuario no autenticado, redirigiendo a login...');
      this.router.navigate(['/login']);
      return;
    }
    
    this.cargarCarrito();
  }

  cargarCarrito() {
    const usuarioId = localStorage.getItem('userId');
    console.log('🛒 Cargando carrito para usuario:', usuarioId);
    
    this.isLoading = true;
    
    this.http.get<any[]>(`http://localhost/POYECT/backend/carrito.php?usuario_id=${usuarioId}`)
      .subscribe({
        next: (carrito) => {
          console.log('✅ Carrito cargado:', carrito);
          this.itemsCarrito = carrito;
          this.calcularTotal();
          this.isLoading = false;
        },
        error: (error) => {
          console.error('❌ Error cargando carrito:', error);
          this.errorMessage = 'Error al cargar el carrito';
          this.isLoading = false;
        }
      });
  }

  calcularTotal() {
    this.totalCarrito = this.itemsCarrito.reduce((total, item) => {
      return total + (item.subtotal || 0);
    }, 0);
  }

  eliminarDelCarrito(productoId: number) {
    const usuarioId = localStorage.getItem('userId');
    
    console.log('🗑️ Eliminando producto del carrito:', { usuarioId, productoId });
    
    this.http.delete('http://localhost/POYECT/backend/carrito.php', {
      body: {
        usuario_id: parseInt(usuarioId!),
        producto_id: productoId
      }
    }).subscribe({
      next: (response: any) => {
        console.log('✅ Producto eliminado:', response);
        if (response.success) {
          // Recargar el carrito
          this.cargarCarrito();
          alert('Producto eliminado del carrito');
        } else {
          alert('Error al eliminar producto: ' + response.error);
        }
      },
      error: (error) => {
        console.error('❌ Error eliminando producto:', error);
        alert('Error al eliminar producto del carrito');
      }
    });
  }

  actualizarCantidad(productoId: number, nuevaCantidad: number) {
    if (nuevaCantidad < 1) {
      this.eliminarDelCarrito(productoId);
      return;
    }

    const usuarioId = localStorage.getItem('userId');
    
    // Para actualizar cantidad, primero eliminamos y volvemos a agregar
    this.eliminarDelCarrito(productoId);
    
    setTimeout(() => {
      const carritoData = {
        usuario_id: parseInt(usuarioId!),
        producto_id: productoId,
        cantidad: nuevaCantidad,
        personalizacion_jugador: null,
        personalizacion_numero: null
      };

      this.http.post('http://localhost/POYECT/backend/carrito.php', carritoData)
        .subscribe({
          next: (response: any) => {
            console.log('✅ Cantidad actualizada:', response);
            this.cargarCarrito();
          },
          error: (error) => {
            console.error('❌ Error actualizando cantidad:', error);
            alert('Error al actualizar cantidad');
          }
        });
    }, 100);
  }

  procederPago() {
    if (this.itemsCarrito.length === 0) {
      alert('El carrito está vacío');
      return;
    }
    
    console.log('💰 Procediendo al pago...');
    alert('Funcionalidad de pago en desarrollo');
    // Aquí puedes redirigir a la página de checkout
  }

  seguirComprando() {
    this.router.navigate(['/catalogo']);
  }

  irALogin() {
    this.router.navigate(['/login']);
  }

  estaLogueado(): boolean {
    return localStorage.getItem('isLoggedIn') === 'true';
  }

  obtenerNombreUsuario(): string {
    return localStorage.getItem('userName') || 'Cliente';
  }
}