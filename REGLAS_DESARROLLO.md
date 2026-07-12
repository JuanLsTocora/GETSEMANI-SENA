# REGLAS_DESARROLLO.md

# Proyecto SENA
## Sistema de Inventario y Punto de Venta (POS)
### Empresa: GETSEMANÍ - Artículos Religiosos

---

# Objetivo

Desarrollar un sistema web administrativo para la empresa GETSEMANÍ que permita gestionar el inventario, registrar ventas físicas, controlar el stock de productos y generar reportes de ventas, utilizando tecnologías web tradicionales (PHP, MySQL, Bootstrap).

El sistema NO será una tienda online.

La Landing Page únicamente servirá como página institucional.

El sistema importante será el Panel Administrativo.

---

# Tecnologías Obligatorias

## Backend

- PHP 8+
- Programación estructurada
- PDO para conexión a MySQL
- Arquitectura por módulos

NO usar:

- Laravel
- Symfony
- CodeIgniter
- Node.js
- Express
- Python
- Django

---

## Frontend

HTML5

Bootstrap 5

JavaScript Vanilla

CSS3

NO usar:

React

Vue

Angular

Tailwind

---

## Base de datos

MySQL

Administrada mediante phpMyAdmin

---

## Librerías permitidas

SweetAlert2

DataTables

Chart.js

Bootstrap Icons

Font Awesome

---

# Arquitectura del proyecto

Debe respetarse la siguiente estructura.

```
/Proyecto-SENA

/assets
    /css
    /js
    /img

/config
    conexion.php

/includes
    header.php
    navbar.php
    sidebar.php
    footer.php

/modules

    dashboard/

    productos/

    categorias/

    inventario/

    ventas/

    clientes/

    proveedores/

    reportes/

    usuarios/

landing/

login/

logout/

index.php
```

---

# Estilo de Programación

Todo el código debe estar comentado.

Los nombres deben estar en español.

Ejemplo:

```
$producto

$categoria

$cantidad

$precio

$idProducto
```

No usar nombres como:

```
$x

$temp

$data2

$abc
```

---

# Base de datos

Cada tabla debe tener:

```
id

created_at

updated_at

estado
```

Cuando sea necesario.

Nunca eliminar registros.

Se debe usar:

Estado

Activo

Inactivo

---

# Sistema de Inventario

Cada producto debe tener:

Código

Nombre

Descripción

Categoría

Proveedor

Costo

Precio de venta

Cantidad

Stock mínimo

Imagen

Estado

Fecha de creación

Fecha actualización

---

# Sistema de Ventas

Las ventas serán únicamente físicas.

El sistema debe funcionar como un cajero.

Proceso:

Seleccionar producto

Elegir cantidad

Agregar al carrito

Calcular total

Registrar venta

Descontar inventario automáticamente

Guardar historial

---

# Historial

Toda venta debe quedar registrada.

Debe almacenar:

Fecha

Hora

Usuario

Productos

Cantidad

Precio

Total

Método de pago

Observaciones

---

# Dashboard

Debe mostrar:

Ventas del día

Ventas del mes

Productos vendidos

Productos agotándose

Ingresos

Gráficas

Productos más vendidos

---

# Reportes

Reportes por:

Día

Semana

Mes

Año

Rango personalizado

Debe permitir exportar posteriormente a PDF y Excel.

---

# Interfaz

Diseño limpio.

Profesional.

Colores claros.

Bootstrap 5.

Responsive.

---

# Código PHP

Toda consulta debe hacerse usando PDO.

Ejemplo:

```
prepare()

execute()

fetch()

fetchAll()
```

Nunca usar:

```
mysqli_query
```

---

# Seguridad

Validar todos los formularios.

Sanitizar datos.

Usar consultas preparadas.

Evitar SQL Injection.

Validar sesiones.

Cerrar sesión correctamente.

---

# Organización

Cada módulo debe tener:

```
index.php

crear.php

editar.php

eliminar.php

guardar.php

actualizar.php
```

Cuando aplique.

---

# Diseño

Utilizar Bootstrap Cards.

Tablas con DataTables.

Alertas con SweetAlert2.

Gráficas con Chart.js.

---

# Calidad del Código

Funciones pequeñas.

Código reutilizable.

No duplicar lógica.

Separar HTML de PHP cuando sea posible.

---

# Objetivo Final

Construir un sistema administrativo profesional que permita a GETSEMANÍ controlar completamente su inventario y ventas físicas mediante una interfaz sencilla, rápida y moderna.

El proyecto debe ser escalable para que en el futuro sea posible agregar:

- Facturación electrónica
- Código de barras
- Lector QR
- Tienda virtual
- Aplicación móvil
- Múltiples sucursales
- Roles avanzados
- API REST

Sin necesidad de rehacer el sistema desde cero.

---

# Prioridad de Desarrollo

1. Login

2. Dashboard

3. Categorías

4. Productos

5. Inventario

6. Ventas (POS)

7. Reportes

8. Usuarios

9. Landing Page

La Landing Page NO es la prioridad.

El sistema administrativo es el núcleo del proyecto.

---

# Filosofía del Proyecto

Se prioriza:

✔ Código limpio

✔ Escalabilidad

✔ Facilidad de mantenimiento

✔ Buen diseño

✔ Seguridad

✔ Organización

Por encima de implementar funcionalidades rápidamente.

Todo nuevo módulo debe seguir estas reglas.