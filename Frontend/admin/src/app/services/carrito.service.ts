import { Injectable } from '@angular/core';

@Injectable({
  providedIn: 'root'
})
export class CarritoService {
  private carrito: any[] = [];

  constructor() {
    this.cargarCarrito();
  }

  agregarAlCarrito(producto: any) {
    const existente = this.carrito.find(p => p.id === producto.id);
    
    if (existente) {
      existente.cantidad += 1;
    } else {
      this.carrito.push({
        id: producto.id,
        nombre: producto.nombre,
        precio: producto.precio,
        imagen: producto.imagen1,
        marca: producto.marca,
        cantidad: 1
      });
    }
    
    this.guardarCarrito();
    console.log('Producto agregado:', producto.nombre);
    console.log('Carrito actual:', this.carrito);
  }

  obtenerCarrito() {
    return this.carrito;
  }

  eliminarDelCarrito(id: number) {
    this.carrito = this.carrito.filter(item => item.id !== id);
    this.guardarCarrito();
  }

  actualizarCantidad(id: number, cantidad: number) {
    const producto = this.carrito.find(p => p.id === id);
    if (producto) {
      producto.cantidad = cantidad;
      this.guardarCarrito();
    }
  }

  limpiarCarrito() {
    this.carrito = [];
    this.guardarCarrito();
  }

  calcularTotal(): number {
    return this.carrito.reduce((total, item) => total + (item.precio * item.cantidad), 0);
  }

  obtenerCantidadTotal(): number {
    return this.carrito.reduce((total, item) => total + item.cantidad, 0);
  }

  obtenerProducto(id: number) {
    return this.carrito.find(item => item.id === id);
  }

  estaEnCarrito(id: number): boolean {
    return this.carrito.some(item => item.id === id);
  }

  private guardarCarrito() {
    localStorage.setItem('carrito_usuario', JSON.stringify(this.carrito));
  }

  private cargarCarrito() {
    const carritoGuardado = localStorage.getItem('carrito_usuario');
    if (carritoGuardado) {
      try {
        this.carrito = JSON.parse(carritoGuardado);
        console.log('Carrito cargado desde localStorage:', this.carrito);
      } catch (error) {
        console.error('Error al cargar carrito:', error);
        this.carrito = [];
      }
    }
  }
}