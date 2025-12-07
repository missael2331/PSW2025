import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpClient, HttpClientModule } from '@angular/common/http';
import { MatCardModule } from '@angular/material/card';
import { MatTableModule } from '@angular/material/table';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatSelectModule } from '@angular/material/select';
import { MatDialogModule } from '@angular/material/dialog';
import { MatSnackBar, MatSnackBarModule } from '@angular/material/snack-bar';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MatSlideToggleModule } from '@angular/material/slide-toggle';
import { MatProgressSpinner } from "@angular/material/progress-spinner";

@Component({
  selector: 'app-contrasenas',
  standalone: true,
  imports: [
    CommonModule,
    FormsModule,
    HttpClientModule,
    MatCardModule,
    MatTableModule,
    MatButtonModule,
    MatIconModule,
    MatInputModule,
    MatFormFieldModule,
    MatSelectModule,
    MatDialogModule,
    MatSnackBarModule,
    MatTooltipModule,
    MatCheckboxModule,
    MatSlideToggleModule,
    MatProgressSpinner
],
  templateUrl: './contrasenas.component.html',
  styleUrls: ['./contrasenas.component.css']
})
export class ContrasenasComponent implements OnInit {
  usuarios: any[] = [];
  cargando = true;
  mostrarContrasenas = false;
  filtroRol = 'todos';

  // Modal de cambio de contraseña
  mostrarModal = false;
  usuarioSeleccionado: any = null;
  nuevaContrasena = '';
  confirmarContrasena = '';

  // Generador de contraseñas
  contrasenaTemporal = '';
  longitudContrasena = 12;
  incluirMayusculas = true;
  incluirNumeros = true;
  incluirSimbolos = true;

  columnas: string[] = ['id', 'nombre', 'correo', 'rol', 'contrasena', 'acciones'];

  constructor(
    private http: HttpClient,
    private snackBar: MatSnackBar
  ) {}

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
          this.mostrarMensaje('Error al cargar usuarios', 'error');
        }
      });
  }

  getUsuariosFiltrados() {
    if (this.filtroRol === 'todos') {
      return this.usuarios;
    }
    return this.usuarios.filter(usuario => usuario.rol === this.filtroRol);
  }

  // Simular contraseña encriptada
  getContrasenaEncriptada(): string {
    return '••••••••';
  }

  // Obtener contraseña real (simulación)
  getContrasenaReal(usuario: any): string {
    // En un sistema real, esto NO se debería hacer por seguridad
    // Esto es solo para demostración
    return `enc_${usuario.id}_${usuario.nombre.substring(0, 3).toLowerCase()}`;
  }

  // Generar contraseña segura
  generarContrasenaTemporal() {
    let caracteres = 'abcdefghijklmnopqrstuvwxyz';
    if (this.incluirMayusculas) caracteres += 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    if (this.incluirNumeros) caracteres += '0123456789';
    if (this.incluirSimbolos) caracteres += '!@#$%^&*()_+-=[]{}|;:,.<>?';
    
    let contrasena = '';
    for (let i = 0; i < this.longitudContrasena; i++) {
      contrasena += caracteres.charAt(Math.floor(Math.random() * caracteres.length));
    }
    this.contrasenaTemporal = contrasena;
  }

  copiarContrasenaTemporal() {
    if (this.contrasenaTemporal) {
      navigator.clipboard.writeText(this.contrasenaTemporal).then(() => {
        this.mostrarMensaje('Contraseña copiada al portapapeles', 'success');
      });
    }
  }

  copiarContrasena(contrasena: string) {
    navigator.clipboard.writeText(contrasena).then(() => {
      this.mostrarMensaje('Contraseña copiada al portapapeles', 'success');
    });
  }

  abrirModalCambioContrasena(usuario: any) {
    this.usuarioSeleccionado = usuario;
    this.nuevaContrasena = '';
    this.confirmarContrasena = '';
    this.mostrarModal = true;
  }

  cerrarModal() {
    this.mostrarModal = false;
    this.usuarioSeleccionado = null;
  }

  cambiarContrasena() {
    if (this.nuevaContrasena !== this.confirmarContrasena) {
      this.mostrarMensaje('Las contraseñas no coinciden', 'error');
      return;
    }

    if (this.nuevaContrasena.length < 6) {
      this.mostrarMensaje('La contraseña debe tener al menos 6 caracteres', 'error');
      return;
    }

    // Enviar solicitud para cambiar contraseña
    const datos = {
      usuario_id: this.usuarioSeleccionado.id,
      nueva_contrasena: this.nuevaContrasena
    };

    this.http.put('http://localhost/POYECT/backend/contrasenas.php', datos)
      .subscribe({
        next: (response: any) => {
          if (response.success) {
            this.mostrarMensaje(`Contraseña cambiada para ${this.usuarioSeleccionado.nombre}`, 'success');
            this.cerrarModal();
          } else {
            this.mostrarMensaje(response.error, 'error');
          }
        },
        error: (error) => {
          this.mostrarMensaje('Error al cambiar contraseña', 'error');
        }
      });
  }

  forzarCambioContrasena(usuario: any) {
    if (confirm(`¿Forzar cambio de contraseña en el próximo inicio para ${usuario.nombre}?`)) {
      this.mostrarMensaje(`Se ha forzado el cambio de contraseña para ${usuario.nombre}`, 'success');
    }
  }

  mostrarMensaje(mensaje: string, tipo: 'success' | 'error') {
    this.snackBar.open(mensaje, 'Cerrar', {
      duration: 5000,
      panelClass: tipo === 'success' ? 'snackbar-success' : 'snackbar-error'
    });
  }

  // Evaluar fortaleza de contraseña
  evaluarFortaleza(contrasena: string): { nivel: string, color: string, porcentaje: number } {
    let puntaje = 0;
    
    // Longitud
    if (contrasena.length >= 8) puntaje += 25;
    if (contrasena.length >= 12) puntaje += 15;
    
    // Complejidad
    if (/[A-Z]/.test(contrasena)) puntaje += 20;
    if (/[0-9]/.test(contrasena)) puntaje += 20;
    if (/[^A-Za-z0-9]/.test(contrasena)) puntaje += 20;
    
    if (puntaje >= 80) return { nivel: 'Fuerte', color: '#4caf50', porcentaje: 100 };
    if (puntaje >= 60) return { nivel: 'Media', color: '#ff9800', porcentaje: 75 };
    if (puntaje >= 40) return { nivel: 'Débil', color: '#f44336', porcentaje: 50 };
    return { nivel: 'Muy Débil', color: '#d32f2f', porcentaje: 25 };
  }
}