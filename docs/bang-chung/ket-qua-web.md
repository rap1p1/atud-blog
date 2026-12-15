# Nhật ký kiểm chứng mười kịch bản web

## 1. Điều kiện chạy

- Ứng dụng PHP chạy tại `http://127.0.0.1:8080` với `APP_MODE=vulnerable`.
- Ứng dụng PHP chạy tại `http://127.0.0.1:8081` với `APP_MODE=fixed`.
- Cơ sở dữ liệu MySQL 8.4 tại `127.0.0.1:3307`, lược đồ `atud_blog`.
- Dữ liệu được đặt lại từ `docker/mysql/init/01-schema.sql` và `docker/mysql/init/02-data.sql` trước mỗi nhóm kiểm chứng.
- Mã trạng thái và nội dung dưới đây là kết quả quan sát từ lần chạy ngày 01/11/2026.

## 2. Bảng tổng hợp

| Mã | Bản có lỗi | Bản đã vá |
|---|---|---|
| W1 | Gửi bình luận `302`; trang chứa `<script>alert('stored-demo')</script>` | Gửi bình luận `302`; trang chứa `&lt;script&gt;...` |
| W2 | Trang kết quả chứa `<script>alert('reflected-demo')</script>` | Trang kết quả chứa chuỗi đã mã hóa |
| W3 | Đổi email không mã CSRF trả `302`; email thành `attacker@gocnho.example` | Trả `403`; email giữ nguyên |
| W4 | Đăng nhập SQLi trả `302` tới `/admin` | Trả `200`, thông báo sai thông tin |
| W5 | Năm lần sai đều `200`; mật khẩu đúng `302` | Năm lần sai `200`; mật khẩu đúng `429` |
| W6 | Upload `shell.php` `302`; `/uploads/shell.php?cmd=id` chạy lệnh, trả `uid=33(www-data)` | `.php` bị từ chối; `/uploads/shell.php` trả `404` |
| W7 | Đọc tệp riêng trả `200` | Trả `400`; tệp công khai vẫn `200` |

## 3. Trích xuất kết quả

### W1 - Stored XSS

Bản có lỗi:

```text
gửi bình luận: 302
... <script>alert('stored-demo')</script> ...
```

Bản đã vá:

```text
gửi bình luận: 302
... &lt;script&gt;alert(&#039;stored-demo&#039;)&lt;/script&gt; ...
```

### W2 - Reflected XSS

Bản có lỗi:

```text
... <h2 class="search-summary">Kết quả cho: <script>alert('reflected-demo')</script></h2> ...
```

Bản đã vá:

```text
... <h2 class="search-summary">Kết quả cho: &lt;script&gt;alert(&#039;reflected-demo&#039;)&lt;/script&gt;</h2> ...
```

### W3 - CSRF

Bản có lỗi:

```text
gửi không mã CSRF: 302
value="attacker@gocnho.example"
```

Bản đã vá:

```text
gửi không mã CSRF: 403
value="bien@gocnho.example"
```

### W4 - SQL Injection

Bản có lỗi:

```text
HTTP/1.1 302 Found
Location: /admin
```

Bản đã vá:

```text
HTTP/1.1 200 OK
Tên đăng nhập hoặc mật khẩu không đúng.
```

### W5 - Vét cạn mật khẩu

Bản có lỗi:

```text
lần 1: 200
lần 2: 200
lần 3: 200
lần 4: 200
lần 5: 200
đăng nhập đúng: 302
```

Bản đã vá:

```text
lần 1: 200
lần 2: 200
lần 3: 200
lần 4: 200
lần 5: 200
đăng nhập đúng: 429
Tài khoản đang tạm khóa do nhiều lần đăng nhập không thành công. Vui lòng thử lại sau 15 phút.
```

### W6 - Tải tệp không giới hạn (webshell → RCE)

Bản có lỗi:

```text
upload shell.php: 302
GET /uploads/shell.php?cmd=id
uid=33(www-data) gid=33(www-data) groups=33(www-data)
GET /uploads/shell.php?cmd=whoami
www-data
```

Bản đã vá:

```text
upload shell.php: 302 (bị từ chối - "Định dạng tệp không được phép")
GET /uploads/shell.php?cmd=id: 404
tệp hợp lệ (txt): tải lên 302, chỉ phục vụ qua /download
```

### W7 - Duyệt đường dẫn

Bản có lỗi:

```text
yêu cầu duyệt: 200
NOI_DUNG_NOI_BO=chi-dung-cho-kiem-thu-duong-dan
GHI_CHU=tep-moi-khong-duoc-phep-truy-cap-tu-ben-ngoai
```

Bản đã vá:

```text
yêu cầu duyệt: 400
Tệp không tồn tại hoặc không hợp lệ.
tệp công khai: 200 (24853 byte)
```

## 4. Ghi chú

- Các mã trạng thái `302` là chuyển hướng hợp lệ sau khi xử lý thành công.
- Kịch bản W6 để lại webshell trong `app/public/uploads`; chạy `scripts/reset-data.sh` để xóa sạch trước khi trình diễn tiếp.
- Kịch bản W7 (duyệt đường dẫn) chỉ đọc tệp, không thay đổi dữ liệu.
- Kịch bản W5 làm khóa địa chỉ lab trong 15 phút; cần đặt lại dữ liệu hoặc xóa `login_attempts`.
