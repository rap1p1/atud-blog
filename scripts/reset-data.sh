#!/usr/bin/env bash
# Đặt lại DỮ LIỆU lab về mặc định mà KHÔNG dựng lại container (nhanh, vài giây).
# Xóa và tạo lại schema atud_blog rồi nạp lại dữ liệu mẫu. Quyền của atud_app
# được giữ nguyên (grant trên atud_blog.* tồn tại qua lần tạo lại CSDL cùng tên).
set -euo pipefail
cd "$(dirname "$0")/.."

docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "DROP DATABASE IF EXISTS atud_blog; CREATE DATABASE atud_blog CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"'
cat docker/mysql/init/01-schema.sql docker/mysql/init/02-data.sql \
  | docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" atud_blog'

# Xóa webshell/tệp đã tải lên trong webroot rồi chép lại tệp mẫu (để link ở chế độ có lỗi hoạt động).
docker compose exec -T app sh -c 'rm -rf /var/www/html/public/uploads/* 2>/dev/null; cp -f /var/www/html/storage/uploads/huong-dan-lab.txt /var/www/html/storage/uploads/anh-mau.png /var/www/html/public/uploads/ 2>/dev/null; chown -R www-data:www-data /var/www/html/public/uploads 2>/dev/null; true'

echo "Da dat lai du lieu lab ve mac dinh (5 bai viet, 3 binh luan, 5 tai khoan)."
