#!/bin/bash

set -e

echo "Iniciando setup..."

# Build y levantar contenedores
docker compose up -d --build

echo "Esperando servicios..."
sleep 8

# Instalar dependencias
docker compose exec php composer install --no-interaction

# Crear usuario
docker compose exec php php -r "
require 'vendor/autoload.php';
\$kernel = new App\Kernel('dev', true);
\$kernel->boot();
\$dm = \$kernel->getContainer()->get('doctrine_mongodb.odm.document_manager');
\$encoder = \$kernel->getContainer()->get('security.password_encoder');
\$user = new App\Document\User();
\$user->setEmail('admin@widitrade.com');
\$user->setName('Admin');
\$user->setPassword(\$encoder->encodePassword(\$user, 'admin123'));
\$user->setRoles(['ROLE_USER']);
\$dm->persist(\$user);
\$dm->flush();
"

# Permisos
docker compose exec php chmod -R 777 var/cache var/log

# Importar productos
docker compose exec php php bin/console app:import-products

echo ""
echo "✓ Setup completado"
echo "http://localhost:8080"
echo "Email: admin@widitrade.com | Pass: admin123"
