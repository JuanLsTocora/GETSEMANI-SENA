/**
 * /modules/reportes/reportes.js
 * Lógica frontend del Módulo de Reportes — POS Getsemaní
 * 
 * Hace fetch() a api_reportes.php y dibuja las gráficas con Chart.js.
 * Paleta de colores: Dorado (#d4af37), Negro (#212529), Bootstrap 5 estándar.
 */

document.addEventListener('DOMContentLoaded', function() {

    // Paleta de colores premium para las gráficas
    const COLORES = {
        dorado:     '#d4af37',
        doradoRGBA: 'rgba(212, 175, 55, 0.2)',
        negro:      '#212529',
        azul:       '#0d6efd',
        verde:      '#198754',
        rojo:       '#dc3545',
        cyan:       '#0dcaf0',
        morado:     '#6f42c1',
        naranja:    '#fd7e14',
        rosa:       '#d63384',
        teal:       '#20c997'
    };

    // Paleta extensa para gráficas de pastel/anillo
    const PALETA_GRAFICA = [
        'rgba(212, 175, 55, 0.85)',   // Dorado
        'rgba(33, 37, 41, 0.80)',     // Negro
        'rgba(13, 110, 253, 0.75)',   // Azul
        'rgba(220, 53, 69, 0.75)',    // Rojo
        'rgba(13, 202, 240, 0.75)',   // Cyan
        'rgba(111, 66, 193, 0.75)',   // Morado
        'rgba(253, 126, 20, 0.75)',   // Naranja
        'rgba(32, 201, 151, 0.75)',   // Teal
        'rgba(214, 51, 132, 0.75)',   // Rosa
        'rgba(25, 135, 84, 0.75)'    // Verde
    ];
    const BORDES_GRAFICA = [
        '#d4af37', '#212529', '#0d6efd', '#dc3545', '#0dcaf0',
        '#6f42c1', '#fd7e14', '#20c997', '#d63384', '#198754'
    ];

    // Formateador de moneda colombiana
    const formatCOP = (valor) => '$ ' + new Intl.NumberFormat('es-CO').format(valor);

    // ================================================================
    // FETCH DE DATOS DESDE LA API
    // ================================================================
    fetch('api_reportes.php')
        .then(res => {
            if (!res.ok) throw new Error('Error HTTP: ' + res.status);
            return res.json();
        })
        .then(data => {
            if (data.status !== 'success') {
                console.error('Error en la API:', data.mensaje);
                return;
            }

            // Rellenar tarjetas KPI
            rellenarKPIs(data.kpis);

            // Dibujar las 4 gráficas principales + 2 extra
            dibujarGraficaVentas7Dias(data.ventas_7_dias);
            dibujarGraficaTopProductos(data.top_productos);
            dibujarGraficaVentasCategoria(data.ventas_categoria);
            dibujarGraficaMetodosPago(data.metodos_pago);
            dibujarGraficaBottomProductos(data.bottom_productos);
            dibujarGraficaVentasMes(data.ventas_diarias_mes);

            // Llenar tabla de stock bajo
            llenarTablaStockBajo(data.stock_bajo);
        })
        .catch(error => {
            console.error('Error al cargar reportes:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error de conexión',
                text: 'No se pudieron cargar los datos de reportes. Verifique la conexión a la base de datos.',
                confirmButtonColor: COLORES.dorado
            });
        });

    // ================================================================
    // FUNCIÓN: Rellenar tarjetas KPI
    // ================================================================
    function rellenarKPIs(kpis) {
        document.getElementById('kpi-ventas-hoy').textContent = formatCOP(kpis.ventas_hoy);
        document.getElementById('kpi-trans-hoy').textContent = kpis.transacciones_hoy + ' transacción(es)';
        document.getElementById('kpi-ventas-mes').textContent = formatCOP(kpis.ventas_mes);
        document.getElementById('kpi-trans-mes').textContent = kpis.transacciones_mes + ' transacción(es)';
        document.getElementById('kpi-ganancia-mes').textContent = formatCOP(kpis.ganancia_mes);
        document.getElementById('kpi-producto-estrella').textContent = kpis.producto_estrella;
        document.getElementById('kpi-estrella-qty').textContent = kpis.producto_estrella_qty + ' unidades vendidas';
    }

    // ================================================================
    // GRÁFICA 1: Líneas — Ventas últimos 7 días
    // ================================================================
    function dibujarGraficaVentas7Dias(datos) {
        const canvas = document.getElementById('chartVentas7Dias');
        if (!canvas || datos.datos.length === 0) return mostrarVacio(canvas);

        new Chart(canvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: datos.etiquetas,
                datasets: [{
                    label: 'Ingresos (COP)',
                    data: datos.datos,
                    backgroundColor: COLORES.doradoRGBA,
                    borderColor: COLORES.dorado,
                    borderWidth: 3,
                    pointBackgroundColor: COLORES.negro,
                    pointBorderColor: COLORES.dorado,
                    pointBorderWidth: 2,
                    pointRadius: 6,
                    pointHoverRadius: 9,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 1200,
                    easing: 'easeInOutQuart'
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: COLORES.negro,
                        titleColor: COLORES.dorado,
                        bodyFont: { size: 14 },
                        padding: 12,
                        callbacks: {
                            label: (ctx) => ' ' + formatCOP(ctx.raw)
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.04)' },
                        ticks: {
                            callback: (v) => formatCOP(v),
                            font: { size: 11 }
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 12, weight: 'bold' } }
                    }
                }
            }
        });
    }

    // ================================================================
    // GRÁFICA 2: Barras horizontales — Top 5 productos más vendidos
    // ================================================================
    function dibujarGraficaTopProductos(datos) {
        const canvas = document.getElementById('chartTopProductos');
        if (!canvas || datos.nombres.length === 0) return mostrarVacio(canvas);

        new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: datos.nombres,
                datasets: [{
                    label: 'Unidades vendidas',
                    data: datos.cantidades,
                    backgroundColor: PALETA_GRAFICA.slice(0, datos.nombres.length),
                    borderColor: BORDES_GRAFICA.slice(0, datos.nombres.length),
                    borderWidth: 2,
                    borderRadius: 6,
                    barPercentage: 0.65
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 1000,
                    easing: 'easeOutBounce'
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: COLORES.negro,
                        titleColor: COLORES.dorado,
                        callbacks: {
                            label: (ctx) => ' ' + ctx.raw + ' unidades'
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.04)' },
                        ticks: { stepSize: 1, font: { size: 11 } }
                    },
                    y: {
                        grid: { display: false },
                        ticks: { font: { size: 12 } }
                    }
                }
            }
        });
    }

    // ================================================================
    // GRÁFICA 3: Pastel — Ventas por categoría
    // ================================================================
    function dibujarGraficaVentasCategoria(datos) {
        const canvas = document.getElementById('chartVentasCategoria');
        if (!canvas || datos.categorias.length === 0) return mostrarVacio(canvas);

        new Chart(canvas.getContext('2d'), {
            type: 'pie',
            data: {
                labels: datos.categorias,
                datasets: [{
                    data: datos.ingresos,
                    backgroundColor: PALETA_GRAFICA.slice(0, datos.categorias.length),
                    borderColor: BORDES_GRAFICA.slice(0, datos.categorias.length),
                    borderWidth: 2,
                    hoverOffset: 15
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 1200,
                    animateRotate: true
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 16,
                            font: { size: 12 },
                            boxWidth: 16,
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        backgroundColor: COLORES.negro,
                        titleColor: COLORES.dorado,
                        callbacks: {
                            label: function(ctx) {
                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                const porcentaje = ((ctx.raw / total) * 100).toFixed(1);
                                return ' ' + ctx.label + ': ' + formatCOP(ctx.raw) + ' (' + porcentaje + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    // ================================================================
    // GRÁFICA 4: Anillo — Métodos de pago
    // ================================================================
    function dibujarGraficaMetodosPago(datos) {
        const canvas = document.getElementById('chartMetodosPago');
        if (!canvas || datos.metodos.length === 0) return mostrarVacio(canvas);

        // Colores específicos por método de pago
        const coloresMetodos = {
            'Efectivo':  'rgba(25, 135, 84, 0.85)',
            'Nequi':     'rgba(149, 49, 153, 0.85)',
            'DaviPlata': 'rgba(220, 53, 69, 0.85)',
            'PSE':       'rgba(13, 110, 253, 0.85)',
            'Tarjeta':   'rgba(253, 126, 20, 0.85)'
        };
        const bordesMetodos = {
            'Efectivo':  '#198754',
            'Nequi':     '#953199',
            'DaviPlata': '#dc3545',
            'PSE':       '#0d6efd',
            'Tarjeta':   '#fd7e14'
        };

        const bgColors = datos.metodos.map(m => coloresMetodos[m] || PALETA_GRAFICA[0]);
        const bdColors = datos.metodos.map(m => bordesMetodos[m] || BORDES_GRAFICA[0]);

        new Chart(canvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: datos.metodos,
                datasets: [{
                    data: datos.totales,
                    backgroundColor: bgColors,
                    borderColor: bdColors,
                    borderWidth: 2,
                    hoverOffset: 12
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                animation: {
                    duration: 1200,
                    animateRotate: true
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 16,
                            font: { size: 12 },
                            boxWidth: 16,
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        backgroundColor: COLORES.negro,
                        titleColor: COLORES.dorado,
                        callbacks: {
                            label: function(ctx) {
                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                const porcentaje = ((ctx.raw / total) * 100).toFixed(1);
                                return ' ' + ctx.label + ': ' + formatCOP(ctx.raw) + ' (' + porcentaje + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    // ================================================================
    // GRÁFICA 5: Barras — Bottom 5 productos menos vendidos
    // ================================================================
    function dibujarGraficaBottomProductos(datos) {
        const canvas = document.getElementById('chartBottomProductos');
        if (!canvas || datos.nombres.length === 0) return mostrarVacio(canvas);

        new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: datos.nombres,
                datasets: [{
                    label: 'Unidades vendidas',
                    data: datos.cantidades,
                    backgroundColor: 'rgba(220, 53, 69, 0.25)',
                    borderColor: COLORES.rojo,
                    borderWidth: 2,
                    borderRadius: 6,
                    barPercentage: 0.6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 1000 },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: COLORES.negro,
                        titleColor: COLORES.rojo,
                        callbacks: {
                            label: (ctx) => ' ' + ctx.raw + ' unidades'
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.04)' },
                        ticks: { stepSize: 1, font: { size: 11 } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 10 }, maxRotation: 45 }
                    }
                }
            }
        });
    }

    // ================================================================
    // GRÁFICA 6: Área — Evolución de ventas del mes completo
    // ================================================================
    function dibujarGraficaVentasMes(datos) {
        const canvas = document.getElementById('chartVentasMes');
        if (!canvas || datos.fechas.length === 0) return mostrarVacio(canvas);

        new Chart(canvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: datos.fechas,
                datasets: [{
                    label: 'Ingresos del día (COP)',
                    data: datos.totales,
                    backgroundColor: 'rgba(13, 110, 253, 0.12)',
                    borderColor: COLORES.azul,
                    borderWidth: 2.5,
                    pointBackgroundColor: COLORES.azul,
                    pointRadius: 4,
                    pointHoverRadius: 7,
                    fill: true,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 1200 },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: COLORES.negro,
                        titleColor: COLORES.azul,
                        callbacks: {
                            label: (ctx) => ' ' + formatCOP(ctx.raw)
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.04)' },
                        ticks: {
                            callback: (v) => formatCOP(v),
                            font: { size: 11 }
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 10 }, maxRotation: 45 }
                    }
                }
            }
        });
    }

    // ================================================================
    // FUNCIÓN: Tabla de stock bajo
    // ================================================================
    function llenarTablaStockBajo(datos) {
        const tbody = document.getElementById('tablaStockBajoBody');
        if (!tbody) return;

        if (datos.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">
                        <i class="fa-solid fa-circle-check fa-2x text-success mb-2 d-block"></i>
                        ¡Inventario saludable! Todos los productos están surtidos.
                    </td>
                </tr>`;
            return;
        }

        tbody.innerHTML = datos.map(p => {
            const esAgotado = parseInt(p.stock_actual) <= 0;
            const claseRow  = esAgotado ? 'table-danger' : '';
            const iconColor = esAgotado ? '#dc3545' : '#d4af37';
            const bgIcon    = esAgotado ? '#f8d7da' : '#fff3cd';
            const stockHTML = esAgotado
                ? '<span class="badge bg-danger fw-bold px-3">AGOTADO</span>'
                : `<span class="fw-bold text-danger" style="font-size: 1.1rem;">${p.stock_actual}</span>
                   <small class="text-muted d-block" style="font-size: 0.7rem;">uds.</small>`;

            return `
                <tr class="${claseRow}">
                    <td class="ps-4">
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle me-3 d-flex align-items-center justify-content-center"
                                 style="width: 36px; height: 36px; background: ${bgIcon};">
                                <i class="fa-solid fa-box" style="color: ${iconColor};"></i>
                            </div>
                            <span class="fw-bold text-dark">${p.nombre}</span>
                        </div>
                    </td>
                    <td class="text-muted">${p.categoria || 'Sin categoría'}</td>
                    <td class="text-center"><span class="badge bg-secondary">${p.stock_minimo} uds.</span></td>
                    <td class="text-center">${stockHTML}</td>
                </tr>`;
        }).join('');
    }

    // ================================================================
    // UTILIDAD: Mostrar mensaje cuando no hay datos en una gráfica
    // ================================================================
    function mostrarVacio(canvas) {
        if (!canvas) return;
        const container = canvas.parentElement;
        canvas.style.display = 'none';
        container.innerHTML = `
            <div class="text-center text-muted py-5">
                <i class="fa-solid fa-chart-simple fa-3x mb-3" style="opacity: 0.2;"></i>
                <p class="fw-bold mb-0">Sin datos suficientes</p>
                <small>Realice ventas para ver esta gráfica.</small>
            </div>`;
    }

});
