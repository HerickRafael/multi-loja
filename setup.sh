#!/usr/bin/env bash
set -euo pipefail

# ─── Multiloja: Setup Script ───
# Pré-requisitos: PHP 8.2+, Composer, PostgreSQL, Redis

echo "══════════════════════════════════════════"
echo " Multiloja — Setup Inicial"
echo "══════════════════════════════════════════"

# 1. Dependências
echo "[1/6] Instalando dependências Composer..."
composer install --no-interaction --prefer-dist

# 2. Ambiente
if [ ! -f .env ]; then
    echo "[2/6] Criando .env a partir do template..."
    cp .env.example .env
    php artisan key:generate
else
    echo "[2/6] .env já existe, pulando..."
fi

# 3. Banco de dados
echo "[3/6] Executando migrations..."
php artisan migrate --force

# 4. Cache
echo "[4/6] Limpando e gerando caches..."
php artisan config:cache
php artisan route:cache

# 5. Filas
echo "[5/6] Verificando conexão Redis..."
php artisan queue:monitor redis:default,redis:crawling,redis:shipping || true

# 6. Pronto
echo "[6/6] Setup concluído."
echo ""
echo "Comandos úteis:"
echo "  php artisan serve                        → Servidor de dev"
echo "  php artisan queue:work --queue=default    → Worker de filas"
echo "  php artisan multiloja:crawl litoral       → Crawl do fornecedor"
echo "  php artisan multiloja:circuit-breaker     → Status dos circuit breakers"
echo ""
