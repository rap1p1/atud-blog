# Kịch bản kiểm thử an toàn Web

Mỗi kịch bản có thư mục riêng với phần mô tả, quy trình, kết quả, biện pháp phòng thủ và ảnh tương ứng. Thao tác chỉ thực hiện trong môi trường lab.

## Quy ước chung

Đặt các biến sau trong shell:

```bash
BASE=http://localhost:8080
JAR=/tmp/atud-cookie.txt
```

Khi cần so sánh hai cấu hình, chạy bản có lỗi tại cổng `8080` và bản đã vá tại `8081`. Đăng nhập lấy mã CSRF theo hướng dẫn chung bên dưới; các thao tác dùng tài khoản và dữ liệu giả lập. Mã `302` thường biểu thị chuyển hướng sau thao tác thành công; `403` biểu thị máy chủ từ chối yêu cầu.

```bash
html="$(curl -sS -c "$JAR" "$BASE/login")"
token="$(printf '%s' "$html" | sed -n 's/.*name="_csrf" value="\([^"]*\)".*/\1/p' | head -1)"
curl -sS -b "$JAR" -c "$JAR" \
  --data-urlencode "username=bien" \
  --data-urlencode "password=Bien@Lab#2026" \
  --data-urlencode "_csrf=$token" \
  -o /dev/null -w '%{http_code}\n' "$BASE/login"
```

## Kịch bản Web

| Số | Kịch bản | Thư mục |
|---:|---|---|
| 1 | Stored XSS | [01-stored-xss](01-stored-xss/README.md) |
| 2 | Reflected XSS | [02-reflected-xss](02-reflected-xss/README.md) |
| 3 | CSRF đổi email | [03-csrf-doi-email](03-csrf-doi-email/README.md) |
| 4 | SQL Injection (đăng nhập + tìm kiếm) | [04-sql-injection-dang-nhap](04-sql-injection-dang-nhap/README.md) |
| 5 | Vét cạn mật khẩu | [05-vet-can-mat-khau](05-vet-can-mat-khau/README.md) |
| 6 | Tải tệp không giới hạn (webshell → RCE) | [06-upload-khong-gioi-han](06-upload-khong-gioi-han/README.md) |
| 7 | Duyệt đường dẫn khi tải tệp | [07-duyet-duong-dan](07-duyet-duong-dan/README.md) |

Ảnh giao diện chung nằm trong [`docs/hinh/web/general`](../../hinh/web/general); nhật ký tổng hợp ở [bằng chứng Web](../../bang-chung/ket-qua-web.md).
