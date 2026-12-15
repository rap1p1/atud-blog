# Ghim vào bản LTS 8.4: tag "mysql:lts" đã trôi lên nhánh 9.x, nơi các hàm
# băm yếu MD5()/SHA1() bị gỡ bỏ, làm hỏng cột password_legacy dùng để trình
# diễn SQL Injection. MySQL 8.4 là bản LTS thật, còn MD5() và tái lập được.
FROM mysql:8.4

COPY docker/mysql/conf.d/lab.cnf /etc/mysql/conf.d/lab.cnf
COPY docker/mysql/init/ /docker-entrypoint-initdb.d/

RUN chmod 0644 /etc/mysql/conf.d/lab.cnf \
    && chmod 0755 /docker-entrypoint-initdb.d/*.sh \
    && chmod 0644 /docker-entrypoint-initdb.d/*.sql
