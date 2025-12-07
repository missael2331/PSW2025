import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { HttpClient, HttpClientModule } from '@angular/common/http';
import { MatCardModule } from '@angular/material/card';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressSpinnerModule } from '@angular/material/progress-spinner';
import { MatDividerModule } from '@angular/material/divider';

@Component({
  selector: 'app-login',
  standalone: true,
  imports: [
    CommonModule,
    FormsModule,
    HttpClientModule,
    MatCardModule,
    MatFormFieldModule,
    MatInputModule,
    MatButtonModule,
    MatIconModule,
    MatProgressSpinnerModule,
    MatDividerModule
  ],
  templateUrl: './login.component.html',
  styleUrls: ['./login.component.css']
})
export class LoginComponent {
  credentials = {
    correo: '',
    contrasena: ''
  };
  isLoading = false;
  showPassword = false;
  errorMessage = '';
  
  // Registro
  mostrarFormularioRegistro = false;
  registro = {
    nombre: '',
    apellido: '',
    correo: '',
    contrasena: '',
    confirmarContrasena: '',
    telefono: '',
    direccion: '',
    ciudad: ''
  };
  showPasswordRegistro = false;
  errorRegistro = '';
  exitoRegistro = false;

  constructor(
    private router: Router,
    private http: HttpClient
  ) {}

  // PRIMERO: Probar conexión básica - CORREGIDO
  testConexion() {
    console.log('🧪 Probando conexión básica...');
    
    // URL CORREGIDA: minúscula "poyect", mayúscula "Backend"
    this.http.get('http://localhost/poyect/Backend/test_simple.php', 
      { responseType: 'text' }
    ).subscribe({
      next: (response) => {
        console.log('✅ Test conexión:', response);
        alert('Conexión exitosa: ' + response);
      },
      error: (error) => {
        console.error('❌ Test conexión falló:', error);
        alert('Error de conexión: ' + error.message);
      }
    });
  }

  onLogin() {
    console.log('🔐 Iniciando login...');
    
    if (!this.credentials.correo || !this.credentials.contrasena) {
      this.errorMessage = 'Por favor completa todos los campos';
      return;
    }

    this.isLoading = true;
    this.errorMessage = '';

    // IMPORTANTE: Usar "contrasena" SIN Ñ para el JSON
    const loginData = {
      correo: this.credentials.correo,
      contrasena: this.credentials.contrasena  // ← CAMBIADO: sin ñ
    };

    console.log('📤 Enviando:', loginData);
    console.log('📡 URL: http://localhost/poyect/Backend/login.php');

    // URL CORREGIDA y usando login.php (no auth.php)
    this.http.post('http://localhost/poyect/Backend/login.php', loginData, {
      responseType: 'text'
    }).subscribe({
      next: (response: string) => {
        console.log('📨 Respuesta CRUDA:', response);
        
        try {
          // Limpiar posible BOM (ï»¿) al inicio
          const cleanResponse = response.replace(/^ï»¿/, '');
          const jsonResponse = JSON.parse(cleanResponse);
          console.log('✅ JSON parseado:', jsonResponse);
          
          if (jsonResponse.success) {
            this.guardarDatosSesion(jsonResponse.user || jsonResponse);
            
            // Redirigir según el rol
            const rol = jsonResponse.user?.rol || jsonResponse.rol;
            this.redirigirSegunRol(rol);
          } else {
            this.errorMessage = jsonResponse.message || jsonResponse.error || 'Error desconocido';
          }
        } catch (e) {
          console.error('❌ No es JSON válido:', response);
          this.errorMessage = 'Respuesta inválida del servidor: ' + response.substring(0, 100);
        }
        
        this.isLoading = false;
      },
      error: (error) => {
        console.error('💥 Error HTTP:', error);
        
        if (error.status === 0) {
          this.errorMessage = 'No hay conexión con el servidor. Verifica que XAMPP esté ejecutándose.';
        } else if (error.status === 404) {
          this.errorMessage = 'Endpoint no encontrado. Verifica la URL.';
        } else if (error.error) {
          this.errorMessage = 'Error ' + error.status + ': ' + error.statusText;
        } else {
          this.errorMessage = 'Error desconocido: ' + error.message;
        }
        
        this.isLoading = false;
      }
    });
  }

  private guardarDatosSesion(usuario: any): void {
    localStorage.setItem('isLoggedIn', 'true');
    localStorage.setItem('userRole', usuario.rol || 'cliente');
    localStorage.setItem('userName', usuario.nombre || '');
    localStorage.setItem('userEmail', usuario.correo || '');
    localStorage.setItem('userId', (usuario.id || '').toString());
    console.log('💾 Sesión guardada:', usuario);
  }

  private redirigirSegunRol(rol: string) {
    console.log('🔄 Redirigiendo. Rol:', rol);
    if (rol === 'admin') {
      this.router.navigate(['/admin']);
    } else {
      this.router.navigate(['/catalogo']);
    }
  }

  togglePasswordVisibility() {
    this.showPassword = !this.showPassword;
  }

  fillTestCredentials(role: 'admin' | 'cliente') {
    if (role === 'admin') {
      this.credentials.correo = 'admin@test.com';
      this.credentials.contrasena = 'admin123';
    } else {
      // Usar un usuario que SABEMOS que existe y funciona
      this.credentials.correo = 'lopez@gmail.com';  // ← Usuario real que creaste
      this.credentials.contrasena = 'ignacio123';   // ← Contraseña correcta
    }
    this.errorMessage = '';
  }

  limpiarFormulario() {
    this.credentials = {
      correo: '',
      contrasena: ''
    };
    this.errorMessage = '';
  }

  // ===== MÉTODOS DE REGISTRO =====
  
  toggleRegistroForm() {
    this.mostrarFormularioRegistro = !this.mostrarFormularioRegistro;
    this.errorRegistro = '';
    this.exitoRegistro = false;
    if (!this.mostrarFormularioRegistro) {
      this.limpiarFormularioRegistro();
    }
  }

  limpiarFormularioRegistro() {
    this.registro = {
      nombre: '',
      apellido: '',
      correo: '',
      contrasena: '',
      confirmarContrasena: '',
      telefono: '',
      direccion: '',
      ciudad: ''
    };
    this.errorRegistro = '';
  }

  togglePasswordVisibilityRegistro() {
    this.showPasswordRegistro = !this.showPasswordRegistro;
  }

  onRegistro() {
    console.log('📝 Iniciando registro...');
    
    // Validaciones
    if (!this.registro.nombre.trim()) {
      this.errorRegistro = 'El nombre es requerido';
      return;
    }

    if (!this.registro.apellido.trim()) {
      this.errorRegistro = 'El apellido es requerido';
      return;
    }

    if (!this.registro.correo.trim()) {
      this.errorRegistro = 'El correo electrónico es requerido';
      return;
    }

    // Validar email
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(this.registro.correo)) {
      this.errorRegistro = 'El correo electrónico no es válido';
      return;
    }

    if (!this.registro.contrasena) {
      this.errorRegistro = 'La contraseña es requerida';
      return;
    }

    if (this.registro.contrasena.length < 6) {
      this.errorRegistro = 'La contraseña debe tener al menos 6 caracteres';
      return;
    }

    if (this.registro.contrasena !== this.registro.confirmarContrasena) {
      this.errorRegistro = 'Las contraseñas no coinciden';
      return;
    }

    this.isLoading = true;
    this.errorRegistro = '';

    // IMPORTANTE: Usar "contrasena" SIN Ñ
    const registroData = {
      nombre: this.registro.nombre.trim(),
      apellido: this.registro.apellido.trim(),
      correo: this.registro.correo.trim(),
      contrasena: this.registro.contrasena,  // ← CAMBIADO: sin ñ
      telefono: this.registro.telefono.trim(),
      direccion: this.registro.direccion.trim(),
      ciudad: this.registro.ciudad.trim()
    };

    console.log('📤 Enviando datos de registro:', registroData);
    console.log('📡 URL: http://localhost/poyect/Backend/registro.php');

    // URL CORREGIDA
    this.http.post('http://localhost/poyect/Backend/registro.php', registroData, {
      responseType: 'text'
    }).subscribe({
      next: (response: string) => {
        console.log('📨 Respuesta CRUDA:', response);
        
        try {
          // Limpiar BOM
          const cleanResponse = response.replace(/^ï»¿/, '');
          const jsonResponse = JSON.parse(cleanResponse);
          console.log('✅ JSON parseado:', jsonResponse);
          
          if (jsonResponse.success) {
            this.exitoRegistro = true;
            this.errorRegistro = '';
            console.log('✅ Registro exitoso. ID:', jsonResponse.id);
            
            // Limpiar formulario después de 2 segundos
            setTimeout(() => {
              this.limpiarFormularioRegistro();
              this.mostrarFormularioRegistro = false;
              this.exitoRegistro = false;
              
              // Auto-login opcional
              this.credentials.correo = this.registro.correo;
              this.credentials.contrasena = this.registro.contrasena;
            }, 2000);
          } else {
            this.errorRegistro = jsonResponse.error || jsonResponse.message || 'Error desconocido';
          }
        } catch (e) {
          console.error('❌ No es JSON válido:', response);
          this.errorRegistro = 'Respuesta inválida del servidor: ' + response.substring(0, 100);
        }
        
        this.isLoading = false;
      },
      error: (error) => {
        console.error('💥 Error HTTP:', error);
        
        if (error.status === 0) {
          this.errorRegistro = 'No hay conexión con el servidor. Verifica XAMPP.';
        } else if (error.status === 404) {
          this.errorRegistro = 'Endpoint de registro no encontrado.';
        } else if (error.error) {
          try {
            const errorData = JSON.parse(error.error);
            this.errorRegistro = errorData.error || 'Error del servidor';
          } catch {
            this.errorRegistro = 'Error del servidor: ' + error.status;
          }
        } else {
          this.errorRegistro = 'Error desconocido: ' + error.message;
        }
        
        this.isLoading = false;
      }
    });
  }
}