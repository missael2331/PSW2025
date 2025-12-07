import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { HttpClient, HttpClientModule } from '@angular/common/http';

@Component({
  selector: 'app-usuarios',
  standalone: true,
  imports: [CommonModule, HttpClientModule],
  templateUrl: './usuarios.component.html',
  styleUrls: ['./usuarios.component.css']
})
export class UsuariosComponent implements OnInit {
  usuarios: any[] = [];
  cargando: boolean = true;

  constructor(private http: HttpClient) {}

  ngOnInit() {
    this.cargarUsuarios();
  }

  cargarUsuarios() {
    this.cargando = true;
    this.http.get<any[]>('http://localhost/POYECT/backend/usuarios.php')
      .subscribe({
        next: (data) => {
          this.usuarios = data;
          this.cargando = false;
        },
        error: (error) => {
          console.error('Error:', error);
          this.cargando = false;
          alert('Error al cargar usuarios');
        }
      });
  }

  getInicial(nombre: string): string {
    if (!nombre) return 'U';
    return nombre.charAt(0).toUpperCase();
  }

  cambiarRol(usuario: any, nuevoRol: string) {
    if (!confirm(`¿Cambiar rol de ${usuario.nombre} a ${nuevoRol}?`)) {
      return;
    }

    const url = `http://localhost/POYECT/backend/usuarios.php?action=update&id=${usuario.id}&rol=${nuevoRol}`;
    
    this.http.get(url, { responseType: 'text' })
      .subscribe({
        next: (response: string) => {
          try {
            const data = JSON.parse(response);
            if (data.success) {
              usuario.rol = nuevoRol;
              alert('Rol actualizado correctamente');
            } else {
              alert('Error: ' + data.error);
            }
          } catch (e) {
            alert('Error en la respuesta del servidor');
          }
        },
        error: (error) => {
          alert('Error de conexión');
        }
      });
  }

  eliminarUsuario(usuario: any) {
    if (!confirm(`¿ELIMINAR PERMANENTEMENTE a ${usuario.nombre} ${usuario.apellido}?\n\nSe eliminarán todos sus datos: pedidos, carrito y reseñas.\n\n⚠️ Esta acción NO se puede deshacer.`)) {
      return;
    }

    const url = `http://localhost/POYECT/backend/usuarios.php?action=delete&id=${usuario.id}`;

    this.http.get(url, { responseType: 'text' })
      .subscribe({
        next: (response: string) => {
          try {
            const data = JSON.parse(response);
            if (data.success) {
              this.usuarios = this.usuarios.filter(u => u.id !== usuario.id);
              alert('✅ Usuario eliminado correctamente');
            } else {
              alert('❌ Error: ' + data.error);
            }
          } catch (e) {
            alert('Error en la respuesta del servidor');
          }
        },
        error: (error) => {
          alert('Error de conexión: ' + error.message);
        }
      });
  }
}