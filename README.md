# WorkGroups - Plataforma Colaborativa Empresarial

Una plataforma web moderna y robusta para la gestión centralizada de comunicación empresarial, desarrollada con PHP y arquitectura MVC.

## Características

- **Gestión de Empleados**: Administra tu equipo de trabajo con roles y permisos personalizados
- **Eventos Empresariales**: Organiza y comunica eventos internos en tiempo real
- **Gestión Documental**: Almacena y organiza documentos por áreas y departamentos
- **Mensajería Interna**: Comunicación directa y por canales con tu equipo
- **Dashboard Personalizado**: Visualización rápida de noticias, eventos y actividades
- **Seguridad Empresarial**: Sistema robusto de permisos y roles

## Requisitos

- PHP 7.4 o superior
- MySQL 5.7 o superior
- Servidor Apache con mod_rewrite habilitado
- Navegador web moderno

## Instalación

### 1. Clonar el repositorio

```bash
git clone https://github.com/tu-usuario/workgroups.git
cd workgroups
```

### 2. Crear la base de datos

```bash
mysql -u root -p < database/workgroups.sql
```

### 3. Configurar los parámetros de base de datos

Edita el archivo `config/database.php` con tus credenciales de MySQL:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'tu_contraseña');
define('DB_NAME', 'workgroups_db');
```

### 4. Configurar el servidor web

Asegúrate de que la raíz del documento apunta a la carpeta `public/`:

```apache
<VirtualHost *:80>
    ServerName workgroups.local
    DocumentRoot /ruta/al/proyecto/public
</VirtualHost>
```

## Estructura del Proyecto

```
workgroups/
├── app/
│   ├── controllers/        # Controladores de la aplicación
│   ├── models/             # Modelos de datos
│   └── views/              # Vistas HTML/PHP
├── config/
│   └── database.php        # Configuración de base de datos
├── database/
│   └── workgroups.sql      # Script SQL para crear la BD
├── public/
│   ├── index.php           # Punto de entrada de la aplicación
│   ├── css/                # Estilos CSS
│   └── js/                 # Scripts JavaScript
└── README.md
```

## Uso

### Acceder a la aplicación

Abre tu navegador y ve a:
```
http://localhost/WorkGroups/public/
```

### Credenciales por defecto

- **Email**: admin@techcompany.com
- **Contraseña**: admin123

> Cambia estas credenciales inmediatamente después de tu primer inicio de sesión.

## Roles de Usuario

1. **Administrador**: Acceso total a todas las funciones
2. **Empresa**: Gestión de empleados, eventos y documentos
3. **Colaborador**: Acceso a noticias, eventos y mensajería

## Planes Disponibles

- **Inicio**: $49.000 - 5 a 20 colaboradores
- **Intermedio**: $149.000 - 21 a 100 colaboradores
- **Avanzado**: $499.000 - 101 a 1000 colaboradores
- **Personalizado**: Contactar ventas - Más de 1000 colaboradores

## Contribuir

Las contribuciones son bienvenidas. Por favor:

1. Fork el proyecto
2. Crea una rama para tu feature (`git checkout -b feature/AmazingFeature`)
3. Commit tus cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abre un Pull Request

## Licencia

Este proyecto está bajo la Licencia MIT. Ver el archivo `LICENSE` para más detalles.

## Soporte

Para soporte técnico, contacta a: contacto@workgroups.com

## Autores

- **Santi** - Desarrollador Principal

---

**WorkGroups** - Centraliza toda la comunicación de tu empresa

Desarrollado con ❤️ usando PHP y MVC
