# Dat lai DU LIEU lab ve mac dinh ma KHONG dung lai container (nhanh, vai giay).
# Dua SQL qua stdin de tranh loi PowerShell lam hong dau nhay khi truyen -e "..." cho docker.
$ErrorActionPreference = "Stop"
Set-Location (Join-Path $PSScriptRoot "..")

# 1) Xoa va tao lai schema (SQL qua stdin)
'DROP DATABASE IF EXISTS atud_blog; CREATE DATABASE atud_blog CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;' |
  docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD"'
if ($LASTEXITCODE -ne 0) { Write-Error "Khong tao lai duoc CSDL (kiem tra container db dang chay?)."; exit 1 }

# 2) Nap lai schema + du lieu mau
$sql = (Get-Content docker/mysql/init/01-schema.sql, docker/mysql/init/02-data.sql -Raw -Encoding UTF8) -join "`n"
$sql | docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" atud_blog'
if ($LASTEXITCODE -ne 0) { Write-Error "Nap du lieu that bai."; exit 1 }

# 3) Xoa webshell/tep da tai len trong webroot roi chep lai tep mau (de link che do co loi hoat dong)
docker compose exec -T app sh -c 'rm -rf /var/www/html/public/uploads/* 2>/dev/null; cp -f /var/www/html/storage/uploads/huong-dan-lab.txt /var/www/html/storage/uploads/anh-mau.png /var/www/html/public/uploads/ 2>/dev/null; chown -R www-data:www-data /var/www/html/public/uploads 2>/dev/null; true'

Write-Output "Da dat lai du lieu lab ve mac dinh (5 bai viet, 3 binh luan, 5 tai khoan)."
