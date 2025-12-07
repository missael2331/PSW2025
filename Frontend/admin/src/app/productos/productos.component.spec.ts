import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { MatTableModule } from '@angular/material/table';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatDialogModule } from '@angular/material/dialog';
import { MatSnackBar, MatSnackBarModule } from '@angular/material/snack-bar';
import { ApiService } from '../services/api';

@Component({
  selector: 'app-productos',
  standalone: true,
  imports: [
    CommonModule,
    MatTableModule,
    MatButtonModule,
    MatIconModule,
    MatTooltipModule,
    MatDialogModule,
    MatSnackBarModule
  ],
  templateUrl: './productos.component.html',
  styleUrl: './productos.component.css'
})
export class Productos implements OnInit {
  productos: any[] = [];
  columnas: string[] = ['imagen', 'nombre', 'precio', 'stock', 'acciones'];

  constructor(
    private apiService: ApiService,
    private snackBar: MatSnackBar
  ) {}

  ngOnInit() {
    this.cargarProductos();
  }

  cargarProductos() {
    this.apiService.getProductos().subscribe({
      next: (data: any) => {
        this.productos = data;
      },
      error: (error) => {
        this.mostrarError('Error cargando productos');
      }
    });
  }

  mostrarFormulario() {
    this.agregarProducto();
  }

  agregarProducto() {
    const nombre = prompt('Nombre del producto:');
    if (nombre) {
      const precio = parseFloat(prompt('Precio:') || '0');
      const stock = parseInt(prompt('Stock:') || '0');
      const descripcion = prompt('Descripcion:') || '';
      
      const nuevoProducto = {
        nombre: nombre,
        descripcion: descripcion,
        precio: precio,
        stock: stock,
        tipo: 'local',
        talla: 'M',
        equipo_id: 1,
        estado: 'disponible'
      };

      this.apiService.crearProducto(nuevoProducto).subscribe({
        next: (response: any) => {
          if (response.success) {
            this.mostrarExito('Producto creado exitosamente');
            this.cargarProductos();
          } else {
            this.mostrarError(response.error);
          }
        },
        error: (error) => {
          this.mostrarError('Error creando producto');
        }
      });
    }
  }

  editarProducto(producto: any) {
    const nombre = prompt('Nuevo nombre:', producto.nombre);
    if (nombre) {
      const precio = parseFloat(prompt('Nuevo precio:', producto.precio) || '0');
      const stock = parseInt(prompt('Nuevo stock:', producto.stock.toString()) || '0');
      
      const productoActualizado = {
        id: producto.id,
        nombre: nombre,
        descripcion: producto.descripcion,
        precio: precio,
        stock: stock,
        tipo: producto.tipo,
        talla: producto.talla,
        equipo_id: producto.equipo_id,
        estado: producto.estado
      };

      this.apiService.actualizarProducto(productoActualizado).subscribe({
        next: (response: any) => {
          if (response.success) {
            this.mostrarExito('Producto actualizado exitosamente');
            this.cargarProductos();
          } else {
            this.mostrarError(response.error);
          }
        },
        error: (error) => {
          this.mostrarError('Error actualizando producto');
        }
      });
    }
  }

  eliminarProducto(id: number) {
    if (confirm('Estas seguro de que quieres eliminar este producto?')) {
      this.apiService.eliminarProducto(id).subscribe({
        next: (response: any) => {
          if (response.success) {
            this.mostrarExito('Producto eliminado exitosamente');
            this.cargarProductos();
          } else {
            this.mostrarError(response.error);
          }
        },
        error: (error) => {
          this.mostrarError('Error eliminando producto');
        }
      });
    }
  }

  subirImagen(producto: any) {
    alert(`Subir imagen para: ${producto.nombre}\n\nEsta funcion estara disponible pronto.`);
  }

  getStockClass(stock: number): string {
    if (stock <= 5) return 'stock-bajo';
    if (stock <= 15) return 'stock-medio';
    return 'stock-alto';
  }

  private mostrarExito(mensaje: string) {
    this.snackBar.open(mensaje, 'Cerrar', {
      duration: 3000,
      panelClass: ['snackbar-success']
    });
  }

  private mostrarError(mensaje: string) {
    this.snackBar.open(mensaje, 'Cerrar', {
      duration: 5000,
      panelClass: ['snackbar-error']
    });
  }
}