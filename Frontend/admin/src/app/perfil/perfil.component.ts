import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { HttpClient, HttpHeaders } from '@angular/common/http';

@Component({
  selector: 'app-perfil',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './perfil.component.html',
  styleUrls: ['./perfil.component.css']
})
export class PerfilComponent implements OnInit {
  usuario: any = {
    id: '',
    nombre: '',
    apellido: '',
    correo: '',
    telefono: '',
    direccion: '',
    ciudad: '',
    foto: ''
  };
  
  editando: boolean = false;
  guardando: boolean = false;
  mensaje: string = '';
  mensajeError: string = '';
  archivoSeleccionado: File | null = null;
  vistaPreviaFoto: string | ArrayBuffer | null = null;

  constructor(
    private http: HttpClient,
    public router: Router
  ) {}

  ngOnInit() {
    this.cargarPerfil();
  }

  cargarPerfil() {
    const userId = localStorage.getItem('userId');
    
    if (!userId) {
      this.mensajeError = 'No se encontró información del usuario';
      return;
    }

    console.log('🔄 Cargando perfil para usuario:', userId);

    this.http.get<any>(`http://localhost/POYECT/backend/perfil.php?id=${userId}`)
      .subscribe({
        next: (response) => {
          console.log('✅ Respuesta del perfil:', response);
          if (response.success) {
            this.usuario = response.usuario;
            // Si no viene nombre completo, construir desde nombre y apellido
            if (!this.usuario.nombre_completo && (this.usuario.nombre || this.usuario.apellido)) {
              this.usuario.nombre_completo = `${this.usuario.nombre} ${this.usuario.apellido}`.trim();
            }
          } else {
            this.mensajeError = response.error || 'Error al cargar perfil';
            this.cargarDatosBasicos();
          }
        },
        error: (error) => {
          console.error('❌ Error cargando perfil:', error);
          this.mensajeError = 'Error de conexión al cargar perfil';
          this.cargarDatosBasicos();
        }
      });
  }

  cargarDatosBasicos() {
    // Separar nombre completo en nombre y apellido si es necesario
    const nombreCompleto = localStorage.getItem('userName') || 'Usuario';
    const partesNombre = nombreCompleto.split(' ');
    
    this.usuario = {
      id: localStorage.getItem('userId') || '',
      nombre: partesNombre[0] || '',
      apellido: partesNombre.slice(1).join(' ') || '',
      correo: localStorage.getItem('userEmail') || '',
      telefono: '',
      direccion: '',
      ciudad: '',
      foto: '',
      nombre_completo: nombreCompleto
    };
  }

  onFileSelected(event: any) {
    const file = event.target.files[0];
    if (file) {
      // Validar tipo de archivo
      if (!file.type.startsWith('image/')) {
        this.mensajeError = 'Solo se permiten archivos de imagen';
        return;
      }

      // Validar tamaño (max 5MB)
      if (file.size > 5 * 1024 * 1024) {
        this.mensajeError = 'La imagen no debe superar los 5MB';
        return;
      }

      this.archivoSeleccionado = file;

      // Crear vista previa
      const reader = new FileReader();
      reader.onload = (e) => {
        this.vistaPreviaFoto = e.target?.result || null;
      };
      reader.readAsDataURL(file);
    }
  }

  guardarPerfil() {
    this.guardando = true;
    this.mensaje = '';
    this.mensajeError = '';

    // Validaciones básicas
    if (!this.usuario.nombre) {
      this.mensajeError = 'El nombre es obligatorio';
      this.guardando = false;
      return;
    }

    // Si hay archivo seleccionado, usar FormData
    if (this.archivoSeleccionado) {
      this.guardarPerfilConFoto();
    } else {
      this.guardarPerfilSinFoto();
    }
  }

  guardarPerfilSinFoto() {
    const datosPerfil = {
      id: this.usuario.id,
      nombre: this.usuario.nombre,
      apellido: this.usuario.apellido || '',
      correo: this.usuario.correo || '',
      telefono: this.usuario.telefono || '',
      direccion: this.usuario.direccion || '',
      ciudad: this.usuario.ciudad || ''
    };

    console.log('💾 Guardando perfil (sin foto):', datosPerfil);

    const headers = new HttpHeaders({
      'Content-Type': 'application/json'
    });

    this.http.post<any>('http://localhost/POYECT/backend/perfil.php', datosPerfil, { headers })
      .subscribe({
        next: (response) => {
          this.procesarRespuestaGuardado(response);
        },
        error: (error) => {
          console.error('❌ Error guardando perfil:', error);
          this.mensajeError = 'Error de conexión al guardar perfil';
          this.guardando = false;
        }
      });
  }

  guardarPerfilConFoto() {
    const formData = new FormData();
    formData.append('id', this.usuario.id);
    formData.append('nombre', this.usuario.nombre);
    formData.append('apellido', this.usuario.apellido || '');
    formData.append('correo', this.usuario.correo || '');
    formData.append('telefono', this.usuario.telefono || '');
    formData.append('direccion', this.usuario.direccion || '');
    formData.append('ciudad', this.usuario.ciudad || '');
    
    if (this.archivoSeleccionado) {
      formData.append('foto', this.archivoSeleccionado);
    }

    console.log('💾 Guardando perfil (con foto)');

    this.http.post<any>('http://localhost/POYECT/backend/perfil.php', formData)
      .subscribe({
        next: (response) => {
          this.procesarRespuestaGuardado(response);
        },
        error: (error) => {
          console.error('❌ Error guardando perfil con foto:', error);
          this.mensajeError = 'Error de conexión al guardar perfil';
          this.guardando = false;
        }
      });
  }

  procesarRespuestaGuardado(response: any) {
    console.log('✅ Respuesta guardar perfil:', response);
    if (response.success) {
      this.mensaje = response.message || 'Perfil actualizado correctamente';
      this.editando = false;
      this.archivoSeleccionado = null;
      this.vistaPreviaFoto = null;
      
      // Actualizar localStorage
      if (response.usuario) {
        const nombreCompleto = `${response.usuario.nombre} ${response.usuario.apellido}`.trim();
        localStorage.setItem('userName', nombreCompleto);
        localStorage.setItem('userEmail', response.usuario.correo);
        this.usuario = response.usuario;
        this.usuario.nombre_completo = nombreCompleto;
      }
    } else {
      this.mensajeError = response.error || 'Error al actualizar perfil';
    }
    this.guardando = false;
  }

  cancelarEdicion() {
    this.editando = false;
    this.archivoSeleccionado = null;
    this.vistaPreviaFoto = null;
    this.mensaje = '';
    this.mensajeError = '';
    this.cargarPerfil();
  }

  eliminarFoto() {
    this.archivoSeleccionado = null;
    this.vistaPreviaFoto = null;
    this.usuario.foto = '';
  }

  obtenerFotoPerfil(): string {
    if (this.vistaPreviaFoto) {
      return this.vistaPreviaFoto.toString();
    }
    if (this.usuario.foto) {
      return `http://localhost/POYECT/backend/uploads/${this.usuario.foto}`;
    }
    return 'assets/avatar-default.jpg';
  }

  cerrarSesion() {
    localStorage.clear();
    this.router.navigate(['/login']);
  }

  volverAlCatalogo() {
    this.router.navigate(['/catalogo']);
  }

  // Método para obtener el nombre completo
  obtenerNombreCompleto(): string {
    if (this.usuario.nombre_completo) {
      return this.usuario.nombre_completo;
    }
    return `${this.usuario.nombre} ${this.usuario.apellido}`.trim();
  }
}