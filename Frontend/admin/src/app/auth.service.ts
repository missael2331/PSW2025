import { Injectable } from '@angular/core';
import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { Router } from '@angular/router';
import { BehaviorSubject, Observable, throwError } from 'rxjs';
import { catchError } from 'rxjs/operators';

@Injectable({
  providedIn: 'root'
})
export class AuthService {
  // URL CORREGIDA
  private apiUrl = 'http://localhost/poyect/Backend';
  private isLoggedInSubject: BehaviorSubject<boolean>;

  constructor(private http: HttpClient, private router: Router) {
    // Inicializar EN EL CONSTRUCTOR, no en la declaración
    this.isLoggedInSubject = new BehaviorSubject<boolean>(this.estaAutenticado());
  }

  // ... resto de los métodos se mantienen igual ...

  // MÉTODO LOGIN CORREGIDO
  login(email: string, password: string): Observable<any> {
    console.log('🔐 Login:', { email, password });
    console.log('📤 URL:', `${this.apiUrl}/login.php`);
    
    const datos = {
      correo: email,
      contrasena: password  // ← SIN Ñ
    };
    
    return this.http.post(`${this.apiUrl}/login.php`, datos).pipe(
      catchError((error) => this.manejarError(error))
    );
  }

  // MÉTODO REGISTRO
  register(userData: any): Observable<any> {
    console.log('📝 Registro:', userData);
    return this.http.post(`${this.apiUrl}/registro.php`, userData).pipe(
      catchError((error) => this.manejarError(error))
    );
  }

  // MANEJADOR DE ERRORES
  private manejarError(error: HttpErrorResponse): Observable<never> {
    console.error('❌ Error HTTP:', error);
    
    let mensajeError = 'Error desconocido';
    
    if (error.status === 0) {
      mensajeError = 'No hay conexión con el servidor. Verifica que XAMPP esté ejecutándose.';
    } else if (error.status === 404) {
      mensajeError = `Endpoint no encontrado: ${error.url}`;
    } else if (error.error?.message) {
      mensajeError = error.error.message;
    }
    
    return throwError(() => new Error(mensajeError));
  }

  // MÉTODO PARA PROBAR CONEXIÓN
  probarConexion(): Observable<any> {
    return this.http.get(`${this.apiUrl}/login.php`).pipe(
      catchError((error) => this.manejarError(error))
    );
  }

  // ===== MÉTODOS DE AUTENTICACIÓN =====
  
  guardarDatosSesion(usuario: any): void {
    console.log('💾 Guardando sesión:', usuario);
    
    localStorage.setItem('isLoggedIn', 'true');
    localStorage.setItem('userRole', usuario.rol);
    localStorage.setItem('userName', usuario.nombre);
    localStorage.setItem('userEmail', usuario.correo);
    localStorage.setItem('userId', usuario.id.toString());
    this.isLoggedInSubject.next(true);
  }

  esAdministrador(): boolean {
    const rol = this.obtenerRol();
    return rol === 'admin';
  }

  esUsuarioNormal(): boolean {
    const rol = this.obtenerRol();
    return rol === 'user' || rol === 'usuario' || rol === 'cliente';
  }

  obtenerRol(): string {
    return localStorage.getItem('userRole') || '';
  }

  obtenerNombreUsuario(): string {
    return localStorage.getItem('userName') || '';
  }

  obtenerUserId(): string {
    return localStorage.getItem('userId') || '';
  }

  logout(): void {
    localStorage.removeItem('isLoggedIn');
    localStorage.removeItem('userRole');
    localStorage.removeItem('userName');
    localStorage.removeItem('userEmail');
    localStorage.removeItem('userId');
    this.isLoggedInSubject.next(false);
    this.router.navigate(['/login']);
  }

  estaAutenticado(): boolean {
    return localStorage.getItem('isLoggedIn') === 'true';
  }

  verificarEstadoAutenticacion(): void {
    const estaAutenticado = this.estaAutenticado();
    this.isLoggedInSubject.next(estaAutenticado);
  }

  get isLoggedIn$(): Observable<boolean> {
    return this.isLoggedInSubject.asObservable();
  }

  // Método para debug
  debugEstado(): void {
    console.log('🐛 DEBUG - Estado autenticación:');
    console.log('isLoggedIn:', localStorage.getItem('isLoggedIn'));
    console.log('userRole:', localStorage.getItem('userRole'));
    console.log('userName:', localStorage.getItem('userName'));
    console.log('userEmail:', localStorage.getItem('userEmail'));
    console.log('userId:', localStorage.getItem('userId'));
  }
}