
import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';

@Injectable({
  providedIn: 'root'
})
export class GraphqlService {
  private apiUrl = 'http://localhost/POYECT/backend/graphql.php';

  constructor(private http: HttpClient) {}

  query(query: string, variables?: any): Observable<any> {
    return this.http.post(this.apiUrl, { query, variables });
  }

  // Consultas GraphQL para productos
  obtenerProductos() {
    const query = `
      query {
        productos {
          id
          nombre
          precio
          existencia
          estado
        }
      }
    `;
    return this.query(query);
  }

  crearProducto(producto: any) {
    const mutation = `
      mutation CrearProducto($input: ProductoInput) {
        crearProducto(input: $input) {
          id
          nombre
        }
      }
    `;
    return this.query(mutation, { input: producto });
  }
}