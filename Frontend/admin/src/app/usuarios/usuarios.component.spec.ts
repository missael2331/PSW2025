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
    this.http.get<any[]>('http://localhost/api/usuarios.php')
      .subscribe({
        next: (data) => {
          this.usuarios = data;
          this.cargando = false;
        },
        error: (error) => {
          console.error('Error:', error);
          this.cargando = false;
        }
      });
  }

  cambiarRol(usuario: any, nuevoRol: string) {
    const actualizar = {
      id: usuario.id,
      rol: nuevoRol
    };

    this.http.put('http://localhost/api/usuarios.php', actualizar)
      .subscribe({
        next: () => {
          usuario.rol = nuevoRol;
          alert('Rol actualizado correctamente');
        },
        error: (error) => {
          console.error('Error:', error);
          alert('Error al actualizar rol');
        }
      });
  }
}