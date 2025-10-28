# Widitrade Amazon - Prueba Técnica

Aplicación web para mostrar un listado de productos de Amazon con autenticación y diseño responsive. Desarrollada con Symfony 4.4, PHP 7.4 y MongoDB.

## Contexto

Esta prueba técnica requería procesar un JSON de productos de Amazon y crear una landing page con diseño tipo marketplace. Los requisitos principales son:

- Procesar y mostrar productos del JSON
- Sistema de login para acceso exclusivo
- Generar ratings aleatorios pero consistentes
- Diseño responsive similar a Amazon
- Dockerizar todo el proyecto

## Decisiones técnicas

### ¿Por qué no procesar el JSON en cada request?

La especificación menciona que hay varias formas de abordar el problema y que esta decisión es importante para la evaluación. Analicé las opciones:

**Opción 1: Leer el JSON en cada petición**
```php
$products = json_decode(file_get_contents('amazon.json'), true);
```
Lo descarté porque es ineficiente. Con una gran cantidad de productos se notaría la latencia, y los ratings cambiarían en cada recarga (malo para UX).

**Opción 2: Un archivo HTML estático con todo**
Rápido pero imposible de mantener. No escalaría nada y va contra las buenas prácticas.

**Opción 3: Comando CLI + Base de Datos + Caché** (la que implementé)
```bash
php bin/console app:import-products
```

Este enfoque me pareció el más profesional porque:
- Los datos se procesan una vez y se guardan en MongoDB
- Las consultas son rápidas gracias a los índices
- Añadí una capa de caché (1 hora TTL) que reduce el tiempo de respuesta
- Es fácil automatizar la importación con un cron si fuera necesario
- Escala bien

### MongoDB como base de datos

Elegí MongoDB porque:
- Vi que Widitrade lo usa en producción (según su stack público)
- El JSON de Amazon encaja perfectamente en el modelo de documentos
- Es más flexible si hay que añadir campos nuevos sin migraciones
- Las consultas para listar productos son muy rápidas

### Sistema de ratings consistente

El requerimiento era generar ratings aleatorios. La implementación que he desarrollado es la siguiente:

He utilizado el ASIN del producto como seed para generar el rating, así el mismo producto siempre tiene el mismo rating (importante para cache y para que el usuario no vea valores diferentes al recargar).

Apliqué una distribución gaussiana (muy típico en algoritmia y estadística) para que la mayoría de productos tengan ratings entre 8.5-9.0.

Este código está en `src/Service/RatingGeneratorService.php`.

### Caché

Implementé caché de Symfony con TTL de 1 hora para el listado de productos. Esto significa que la primera petición consulta MongoDB pero las siguientes devuelven el resultado cacheado. La caché se invalida automáticamente cuando se ejecuta el comando de importación.

### Frontend

Usé Twig y, además, para el diseño de la vista:
- CSS vanilla
- Variables CSS para los colores y espaciados
- Grid CSS para el layout de productos
- JavaScript vanilla para los acordeones

Los componentes están separados (`templates/product/_product_card.html.twig`) para reutilizarlos fácilmente.

## Instalación

### Requisitos
- Docker Desktop instalado
- Puerto 8080 libre

### Setup automático

He preparado un script que facilita el levantar el proyecto. Ejecutar:

```bash
chmod +x setup.sh
./setup.sh
```

Este script hace lo siguiente:
1. Levanta los 3 contenedores (nginx, php, mongodb)
2. Instala las dependencias con Composer
3. Crea un usuario de prueba en MongoDB
4. Ajusta los permisos de las carpetas de cache para evitar errores
5. Importa los productos del JSON

Tarda unos 2-3 minutos dependiendo de la conexión (por descargar las imágenes Docker).

### Setup manual

Si se prefiere ejecutar los comandos uno a uno:

```bash
# Levantar Docker
docker compose up -d --build

# Instalar dependencias
docker compose exec php composer install

# Crear usuario
docker compose exec php php -r "require 'vendor/autoload.php'; \$kernel = new App\Kernel('dev', true); \$kernel->boot(); \$dm = \$kernel->getContainer()->get('doctrine_mongodb.odm.document_manager'); \$encoder = \$kernel->getContainer()->get('security.password_encoder'); \$user = new App\Document\User(); \$user->setEmail('admin@widitrade.com'); \$user->setName('Admin'); \$user->setPassword(\$encoder->encodePassword(\$user, 'admin123')); \$user->setRoles(['ROLE_USER']); \$dm->persist(\$user); \$dm->flush();"

# Permisos
docker compose exec php chmod -R 777 var/cache var/log

# Importar productos
docker compose exec php php bin/console app:import-products
```

### Acceso

Acceder a http://localhost:8080

Credenciales de prueba:
- Email: admin@widitrade.com
- Password: admin123

## Estructura del proyecto

```
src/
├── Command/
│   └── ImportProductsCommand.php      # Comando CLI para importar
├── Controller/
│   ├── ProductController.php          # Lista de productos
│   └── SecurityController.php         # Login/logout
├── Document/
│   ├── Product.php                    # Modelo de producto (MongoDB)
│   └── User.php                       # Modelo de usuario (MongoDB)
├── Repository/
│   ├── ProductRepository.php          # Queries personalizadas
│   └── UserRepository.php
├── Security/
│   └── LoginFormAuthenticator.php     # Lógica de autenticación
└── Service/
    ├── ProductImporterService.php     # Lógica de importación
    └── RatingGeneratorService.php     # Generación de ratings

templates/
├── product/
│   ├── list.html.twig                 # Vista principal
│   └── _product_card.html.twig        # Componente reutilizable
├── security/
│   └── login.html.twig                # Formulario de login
└── base.html.twig                     # Layout base

public/
├── css/styles.css                     # Estilos personalizados
└── js/accordion.js                    # Interacción acordeones
```

## Comandos útiles

```bash
# Reimportar productos (borra los existentes)
docker compose exec php php bin/console app:import-products --clear
```

## Arquitectura

Seguí el patrón estándar de Symfony con capas bien separadas:

**Controller → Service → Repository → Document**

- **Controllers**: manejan requests/responses
- **Services**: lógica de negocio (importación, generación de ratings)
- **Repositories**: queries a MongoDB
- **Documents**: modelos de datos (ODM)

También apliqué principios SOLID donde tenía sentido:
- Cada service tiene una responsabilidad única
- Los componentes están desacoplados (fácil de testear)
- Inyección de dependencias con el container de Symfony

## Seguridad

- Passwords hasheados con BCrypt
- CSRF protection habilitado en formularios
- Guard Authenticator custom para el login
- Rutas protegidas con access_control en security.yaml
- Sesiones configuradas con cookies seguras

## Performance

- Cache de productos
- Índices en MongoDB (asin, salesRank)
- Lazy loading en imágenes
- CSS minificado
- JS vanilla

Sin caché el tiempo de respuesta sería mucho más alto.

## Posibles mejoras

Si tuviera más tiempo, aplicaría una serie de mejoras que podrían darle un enfoque mucho más sofisticado:

**Backend**
- Tests unitarios y funcionales con PHPUnit
- Paginación por si surge el caso de tener más productos
- Filtros por precio, marca, rating
- API REST para consumir desde otros frontends

**Frontend**
- Ordenamiento dinámico (precio, rating, etc.)
- Comparador de productos
- Vista grid/lista toggle

## Solución de problemas

**Error de permisos en var/cache**
```bash
docker compose exec php chmod -R 777 var/cache var/log
docker compose exec php php bin/console cache:clear
```

**Puerto 8080 ocupado**
Cambiar el puerto en `docker-compose.yml` de `"8080:80"` a `"8081:80"`

**No aparecen productos**
Ejecutar: `docker compose exec php php bin/console app:import-products`

**Error "Invalid CSRF token"**
Limpiar la caché y recarga con Ctrl+F5

## Notas finales

Me centré en hacer una solución que sea:
- Escalable (puede crecer sin reescribir código)
- Mantenible (código limpio, bien organizado)
- Performante (caché, índices, optimizaciones)
- Production-ready (seguridad, logs, error handling)

El tiempo total de desarrollo fue unas 8 horas, distribuido entre setup, backend, frontend y refinamiento del diseño.

---

**Desarrollado por Mario Cortés Lozano para Widitrade** - Prueba Técnica
