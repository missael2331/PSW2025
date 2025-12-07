import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';

@Injectable({
  providedIn: 'root'
})
export class ApiService {
  private apiUrl = 'http://localhost/Poyect/backend';

  constructor(private http: HttpClient) { }

  getProductos(): Observable<any> {
    return this.http.get(`${this.apiUrl}/productos.php`);
  }

  getUsuarios(): Observable<any> {
    return this.http.get(`${this.apiUrl}/usuarios.php`);
  }

  getPedidos(): Observable<any> {
    return this.http.get(`${this.apiUrl}/pedidos.php`);
  }

  // CRUD Productos
  crearProducto(producto: any): Observable<any> {
    return this.http.post(`${this.apiUrl}/productos.php`, producto);
  }

  actualizarProducto(producto: any): Observable<any> {
    return this.http.put(`${this.apiUrl}/productos.php`, producto);
  }

  eliminarProducto(id: number): Observable<any> {
    return this.http.post(`${this.apiUrl}/productos.php`, {
      action: 'delete',
      id: id
    });
  }

  // Subir imagen
  subirImagen(productoId: number, imagen: File, numeroImagen: number = 1): Observable<any> {
    const formData = new FormData();
    formData.append('imagen', imagen);
    formData.append('producto_id', productoId.toString());
    formData.append('numero_imagen', numeroImagen.toString());
    
    return this.http.post(`${this.apiUrl}/subir_imagen.php`, formData);
  }
}