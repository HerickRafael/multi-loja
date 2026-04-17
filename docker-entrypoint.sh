#!/bin/sh
set -e

cd /app

# Instalar dependências se vendor não tiver o autoload
if [ ! -f vendor/autoload.php ]; then
    echo "📦 Instalando dependências..."
    composer install --no-interaction --prefer-dist
fi

# Gerar APP_KEY se não existir
if [ -z "$APP_KEY" ]; then
    echo "🔑 Gerando APP_KEY..."
    export APP_KEY=$(php artisan key:generate --show)
fi

# Aguardar banco estar pronto e rodar migrations
echo "🗄️  Executando migrations..."
php artisan migrate --force 2>/dev/null || php artisan migrate --force

echo "🏷️  Sincronizando fornecedores configurados..."
php artisan db:seed --class=Database\\Seeders\\SupplierSeeder --force

# Limpar caches antigos
php artisan config:clear
php artisan route:clear

echo ""
echo "══════════════════════════════════════════"
echo "  ✅ Multiloja rodando em:"
echo "  🌐 http://localhost:8000"
echo "  📊 API Admin: http://localhost:8000/api/admin/dashboard"
echo "══════════════════════════════════════════"
echo ""

# Iniciar scheduler em background para manter tasks recorrentes ativas
echo "⏰ Iniciando scheduler (schedule:work)..."
php artisan schedule:work >> storage/logs/scheduler.log 2>&1 &

# Disparar importação inicial em background após boot
echo "🕷️  Iniciando ciclo inicial de scraping da Litoral..."
php artisan multiloja:crawl litoral --sync --batch=30 --max-jobs=300 >> storage/logs/crawl-bootstrap.log 2>&1 &

# Iniciar servidor
exec php artisan serve --host=0.0.0.0 --port=8000
