# WorkGroups - Plataforma Colaborativa Empresarial

Una plataforma web moderna y robusta para la gestión centralizada de comunicación empresarial, desarrollada con PHP y arquitectura MVC.

## Requisitos

- PHP 7.4 o superior
- MySQL 5.7 o superior
- Servidor Apache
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

## Autores

- **Santiago** - Desarrollador Principal

**WorkGroups** - Centraliza toda la comunicación de tu empresa

