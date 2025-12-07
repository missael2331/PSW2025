import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { HttpClient, HttpClientModule } from '@angular/common/http';
import { MatCardModule } from '@angular/material/card';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressSpinnerModule } from '@angular/material/progress-spinner';
import { MatGridListModule } from '@angular/material/grid-list';

@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    HttpClientModule,
    MatCardModule,
    MatButtonModule,
    MatIconModule,
    MatProgressSpinnerModule,
    MatGridListModule
  ],
  templateUrl: './dashboard.component.html',
  styleUrls: ['./dashboard.component.css']
})
export class DashboardComponent implements OnInit {
  // Estadísticas principales
  totalProductos: number = 0;
  totalUsuarios: number = 0;
  totalPedidos: number = 0;
  ingresosTotales: number = 0;
  
  // Estadísticas adicionales
  pedidosPendientes: number = 0;
  pedidosEntregados: number = 0;
  productosBajoStock: number = 0;
  usuariosNuevosMes: number = 0;
  
  // Datos para gráficos
  ventasMensuales: any[] = [];
  productosPopulares: any[] = [];
  estadosPedidos: any[] = [];
  
  cargando: boolean = true;
  ultimaActualizacion: Date = new Date();

  constructor(private http: HttpClient) {}

  ngOnInit() {
    this.cargarDatosDashboard();
  }

  cargarDatosDashboard() {
    this.cargando = true;

    // Cargar datos principales
    this.cargarProductos();
    this.cargarUsuarios();
    this.cargarPedidos();
    this.cargarEstadisticasAvanzadas();
  }

  cargarProductos() {
    this.http.get<any[]>('http://localhost/POYECT/backend/productos.php')
      .subscribe({
        next: (productos) => {
          this.totalProductos = productos.length;
          this.productosBajoStock = productos.filter(p => p.stock < 10).length;
          this.productosPopulares = productos
            .sort((a, b) => (b.rating || 0) - (a.rating || 0))
            .slice(0, 5);
          this.verificarCargaCompleta();
        },
        error: (error) => {
          console.error('Error cargando productos:', error);
          this.verificarCargaCompleta();
        }
      });
  }

  cargarUsuarios() {
    this.http.get<any[]>('http://localhost/POYECT/backend/usuarios.php')
      .subscribe({
        next: (usuarios) => {
          this.totalUsuarios = usuarios.length;
          
          // Usuarios nuevos este mes
          const mesActual = new Date().getMonth();
          const añoActual = new Date().getFullYear();
          this.usuariosNuevosMes = usuarios.filter(usuario => {
            const fechaRegistro = new Date(usuario.fecha_registro);
            return fechaRegistro.getMonth() === mesActual && 
                   fechaRegistro.getFullYear() === añoActual;
          }).length;
          
          this.verificarCargaCompleta();
        },
        error: (error) => {
          console.error('Error cargando usuarios:', error);
          this.verificarCargaCompleta();
        }
      });
  }

  cargarPedidos() {
    this.http.get<any[]>('http://localhost/POYECT/backend/pedidos.php')
      .subscribe({
        next: (pedidos) => {
          this.totalPedidos = pedidos.length;
          this.pedidosPendientes = pedidos.filter(p => p.estado === 'pendiente').length;
          this.pedidosEntregados = pedidos.filter(p => p.estado === 'entregado').length;
          
          // Calcular ingresos
          this.ingresosTotales = pedidos.reduce((total, pedido) => {
            return total + (parseFloat(pedido.total) || 0);
          }, 0);

          // Preparar datos para gráficos
          this.prepararDatosEstadosPedidos(pedidos);
          this.prepararDatosVentasMensuales(pedidos);
          
          this.verificarCargaCompleta();
        },
        error: (error) => {
          console.error('Error cargando pedidos:', error);
          this.verificarCargaCompleta();
        }
      });
  }

  cargarEstadisticasAvanzadas() {
    // Simular datos de ventas mensuales (en un caso real vendrían del backend)
    this.ventasMensuales = [
      { mes: 'Ene', ventas: 12500, pedidos: 45 },
      { mes: 'Feb', ventas: 11800, pedidos: 42 },
      { mes: 'Mar', ventas: 14200, pedidos: 51 },
      { mes: 'Abr', ventas: 13800, pedidos: 48 },
      { mes: 'May', ventas: 15600, pedidos: 55 },
      { mes: 'Jun', ventas: 14900, pedidos: 52 }
    ];
  }

  prepararDatosEstadosPedidos(pedidos: any[]) {
    const estados = ['pendiente', 'confirmado', 'enviado', 'entregado', 'cancelado'];
    this.estadosPedidos = estados.map(estado => {
      const cantidad = pedidos.filter(p => p.estado === estado).length;
      return {
        estado: estado,
        cantidad: cantidad,
        porcentaje: this.totalPedidos > 0 ? (cantidad / this.totalPedidos) * 100 : 0
      };
    });
  }

  prepararDatosVentasMensuales(pedidos: any[]) {
    // Agrupar pedidos por mes (simplificado)
    const ventasPorMes = new Map();
    
    pedidos.forEach(pedido => {
      const fecha = new Date(pedido.fecha_pedido);
      const mes = fecha.toLocaleString('es-ES', { month: 'short' });
      const total = parseFloat(pedido.total) || 0;
      
      if (ventasPorMes.has(mes)) {
        ventasPorMes.set(mes, ventasPorMes.get(mes) + total);
      } else {
        ventasPorMes.set(mes, total);
      }
    });
    
    // Convertir a array para el template
    this.ventasMensuales = Array.from(ventasPorMes, ([mes, ventas]) => ({ mes, ventas }));
  }

  verificarCargaCompleta() {
    // Simular que todos los datos están cargados
    setTimeout(() => {
      this.cargando = false;
      this.ultimaActualizacion = new Date();
    }, 1000);
  }

  recargarDatos() {
    this.cargando = true;
    this.cargarDatosDashboard();
  }

  // Métodos de utilidad para el template
  getVariacionMesAnterior(): number {
    // Simular variación del 12.5%
    return 12.5;
  }

  getTasaConversion(): number {
    // Simular tasa de conversión
    return this.totalPedidos > 0 ? (this.totalPedidos / this.totalUsuarios) * 100 : 0;
  }

  getValorPedidoPromedio(): number {
    return this.totalPedidos > 0 ? this.ingresosTotales / this.totalPedidos : 0;
  }

  getColorEstado(estado: string): string {
    const colores: { [key: string]: string } = {
      'pendiente': '#ff9800',
      'confirmado': '#2196f3',
      'enviado': '#9c27b0',
      'entregado': '#4caf50',
      'cancelado': '#f44336'
    };
    return colores[estado] || '#666';
  }

  getIconoEstado(estado: string): string {
    const iconos: { [key: string]: string } = {
      'pendiente': '⏳',
      'confirmado': '✅',
      'enviado': '🚚',
      'entregado': '🎁',
      'cancelado': '❌'
    };
    return iconos[estado] || '📊';
  }

  formatearMoneda(valor: number): string {
    return new Intl.NumberFormat('es-MX', {
      style: 'currency',
      currency: 'MXN'
    }).format(valor);
  }

  formatearNumero(valor: number): string {
    return new Intl.NumberFormat('es-MX').format(valor);
  }

  formatearPorcentaje(valor: number): string {
    return valor.toFixed(1) + '%';
  }

  formatearFecha(fecha: Date): string {
    return fecha.toLocaleString('es-MX', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    });
  }
}