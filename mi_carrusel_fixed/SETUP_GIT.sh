#!/bin/bash
# ============================================================
#  SETUP_GIT.SH — Reconstruir ramas git correctamente
#  Ejecutar UNA SOLA VEZ en el servidor:
#    bash SETUP_GIT.sh
# ============================================================

set -e
cd "$(dirname "$0")"

echo "=== 1. Estado actual de ramas ==="
git branch -a
git log --oneline --all --decorate

echo ""
echo "=== 2. Asegurarse de estar en main con los cambios más recientes ==="
git checkout main

echo ""
echo "=== 3. Reconstruir rama 'postgres' (solo conexión PG) ==="
git branch -D postgres 2>/dev/null || true
git checkout -b postgres
# En esta rama solo db_postgres.php conecta; db_mariadb.php queda comentado en db.php
cat > db.php << 'EOF'
<?php
// ============================================================
//  DB.PHP — Solo PostgreSQL (rama postgres)
// ============================================================
require_once __DIR__ . '/db_postgres.php';  // $postgres disponible
$mariadb = null;  // No usado en esta rama
EOF
git add db.php
git commit -m "rama postgres: solo conexión PostgreSQL"

echo ""
echo "=== 4. Reconstruir rama 'mysql' (solo conexión MariaDB) ==="
git checkout main
git branch -D mysql 2>/dev/null || true
git checkout -b mysql
cat > db.php << 'EOF'
<?php
// ============================================================
//  DB.PHP — Solo MariaDB (rama mysql)
// ============================================================
require_once __DIR__ . '/db_mariadb.php';  // $mariadb disponible
$postgres = null;  // No usado en esta rama
EOF
git add db.php
git commit -m "rama mysql: solo conexión MariaDB"

echo ""
echo "=== 5. Volver a main (conexión DUAL) ==="
git checkout main

echo ""
echo "=== 6. Estado final de ramas ==="
git log --oneline --all --decorate --graph

echo ""
echo "✅ Ramas listas:"
echo "   main     → conexión DUAL (PostgreSQL + MariaDB)"
echo "   postgres → solo PostgreSQL"
echo "   mysql    → solo MariaDB"
echo ""
echo "Para subir al servidor remoto:"
echo "   git push origin main postgres mysql --force"
