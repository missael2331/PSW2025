// catalogo.component.ts
import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { HttpClient, HttpClientModule } from '@angular/common/http';
import { Router } from '@angular/router';

@Component({
  selector: 'app-catalogo',
  standalone: true,
  imports: [CommonModule, HttpClientModule],
  templateUrl: './catalogo.component.html',
  styleUrls: ['./catalogo.component.css']
})
export class CatalogoComponent implements OnInit {
  productos: any[] = [];
  isLoading = true;
  errorMessage = '';

  constructor(
    private http: HttpClient,
    private router: Router
  ) {}

  ngOnInit() {
    this.cargarProductos();
  }

  cargarProductos() {
    console.log('🔄 Cargando productos del catálogo...');
    this.isLoading = true;
    
    this.http.get<any[]>('http://localhost/POYECT/backend/get_productos.php')
      .subscribe({
        next: (productos) => {
          console.log('✅ Productos cargados:', productos);
          this.productos = productos;
          this.isLoading = false;
        },
        error: (error) => {
          console.error('❌ Error cargando productos:', error);
          this.errorMessage = 'Error al cargar los productos';
          this.isLoading = false;
        }
      });
  }

  agregarAlCarrito(producto: any) {
    console.log('🛒 Intentando agregar producto al carrito:', producto);
    
    if (producto.existencia === 0) {
      alert('❌ Producto sin stock disponible');
      return;
    }
    
    // Obtener usuario logueado
    const usuarioId = localStorage.getItem('userId');
    const usuarioNombre = localStorage.getItem('userName');
    
    console.log('👤 Usuario ID:', usuarioId);
    console.log('👤 Usuario Nombre:', usuarioNombre);
    
    if (!usuarioId) {
      alert('🔐 Debes iniciar sesión para agregar productos al carrito');
      this.router.navigate(['/login']);
      return;
    }

    const carritoData = {
      usuario_id: parseInt(usuarioId),
      producto_id: producto.id,
      cantidad: 1,
      personalizacion_jugador: null,
      personalizacion_numero: null
    };

    console.log('📤 Enviando datos al carrito:', carritoData);

    this.http.post('http://localhost/POYECT/backend/carrito.php', carritoData)
      .subscribe({
        next: (response: any) => {
          console.log('✅ Respuesta del carrito:', response);
          if (response.success) {
            alert(`✅ ${producto.nombre} agregado al carrito!`);
          } else {
            alert(`❌ Error: ${response.error || 'No se pudo agregar al carrito'}`);
          }
        },
        error: (error) => {
          console.error('💥 Error completo al agregar al carrito:', error);
          console.error('📡 Error status:', error.status);
          console.error('📡 Error message:', error.message);
          alert('❌ Error de conexión al agregar al carrito');
        }
      });
  }

  verDetalle(producto: any) {
    console.log('🔍 Ver detalle del producto:', producto);
    // Por ahora, mostramos un alert con los detalles
    const detalles = `
      🏷️ ${producto.nombre}
      ⚽ ${producto.equipo_nombre || 'Sin equipo'} - ${producto.liga_nombre || 'Sin liga'}
      💵 Precio: $${producto.precio}
      📦 Stock: ${producto.existencia} unidades
      🎽 Talla: ${producto.talla || 'No especificada'}
      🎨 Color: ${producto.color || 'No especificado'}
      📝 ${producto.descripcion || 'Sin descripción'}
    `;
    alert(detalles);
  }

  // Método para probar el carrito
  probarCarrito() {
    console.log('🧪 Probando funcionalidad del carrito...');
    
    // Verificar localStorage
    console.log('📋 LocalStorage actual:');
    console.log('userId:', localStorage.getItem('userId'));
    console.log('userName:', localStorage.getItem('userName'));
    console.log('userRole:', localStorage.getItem('userRole'));
    
    // Probar endpoint del carrito
    const usuarioId = localStorage.getItem('userId');
    if (usuarioId) {
      this.http.get(`http://localhost/POYECT/backend/carrito.php?usuario_id=${usuarioId}`)
        .subscribe({
          next: (carrito: any) => {
            console.log('🛒 Carrito actual:', carrito);
            alert(`Carrito actual: ${carrito.length} productos`);
          },
          error: (error) => {
            console.error('❌ Error obteniendo carrito:', error);
            alert('Error al obtener carrito');
          }
        });
        
    } else {
      alert('No hay usuario logueado');
    }
  }
}