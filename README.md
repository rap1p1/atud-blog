# ATUD Blog - môi trường thực hành an toàn ứng dụng web và cơ sở dữ liệu


> Chỉ chạy trong môi trường lab cục bộ bằng dữ liệu giả.

## Về kho mã này

Kho mã này **chỉ chứa mã nguồn ứng dụng**. Toàn bộ tài liệu kịch bản, hướng dẫn demo, ảnh bằng chứng, script kiểm chứng và báo cáo được giữ trong một thư mục riêng **ngoài kho mã** (`atud-blog-tai-lieu`, đặt cạnh thư mục này).

Tóm tắt các kịch bản xem ở [Ma trận kịch bản web](#10-ma-trận-kịch-bản-web) và [Ma trận lỗ hổng cơ sở dữ liệu](#11-ma-trận-lỗ-hổng-cơ-sở-dữ-liệu).

## Bắt đầu nhanh

Yêu cầu: Docker Engine kèm Docker Compose; các cổng `8080`, `3307` còn trống.

```bash
cp .env.example .env
# Mở .env và đổi DB_PASSWORD, MYSQL_ROOT_PASSWORD
docker compose up -d --build
curl http://localhost:8080/health
```

Mở `http://localhost:8080/` để xem blog. Tài khoản mẫu:

| Tên đăng nhập | Mật khẩu | Vai trò |
|---|---|---|
| `admin` | `Admin@Lab#2026` | Quản trị viên |
| `bien` | `Bien@Lab#2026` | Tác giả |
| `minh` | `Minh@Lab#2026` | Tác giả |
| `ngoc` | `Ngoc@Lab#2026` | Tác giả |
| `lan` | `Lan@Lab#2026` | Độc giả |

Trên Windows, thay `cp .env.example .env` bằng `Copy-Item .env.example .env`.

Hướng dẫn đầy đủ, cách chuyển cấu hình và đặt lại dữ liệu ở mục 7, 8, 9 và 13.

## 1. Giới thiệu

Đây là mã nguồn của một blog nhỏ dùng PHP, Apache và MySQL 8.4 LTS, phục vụ đồ án môn An toàn ứng dụng Web và Cơ sở dữ liệu. Ứng dụng có hai cấu hình chạy trên cùng một mã nguồn:

- `vulnerable`: chủ động vô hiệu hóa một số điểm kiểm soát để trình diễn mười kịch bản tấn công web.
- `fixed`: áp dụng các biện pháp phòng thủ tương ứng để chạy lại cùng kịch bản và đối chiếu kết quả.

Ứng dụng chỉ dùng dữ liệu giả lập. Không triển khai cấu hình `vulnerable` lên Internet. Các cổng trong Docker Compose chỉ gắn với địa chỉ loopback của máy chạy lab.

## 2. Phạm vi và cảnh báo

- Chỉ chạy trên `localhost` hoặc mạng lab do nhóm kiểm soát.
- Không dùng mật khẩu, email, tệp hoặc dữ liệu cá nhân thật.
- Không chạy các lệnh thử nghiệm trong tài liệu ra ngoài phạm vi ứng dụng của nhóm.
- Cấu hình `vulnerable` là cấu hình cố ý có lỗi, không phải cấu hình triển khai.
- Các kịch bản tràn bộ đệm và từ chối dịch vụ chỉ được kiểm tra bằng giới hạn đầu vào, cấu hình và phép đo có kiểm soát; không chạy khai thác phá hoại trên MySQL.

## 3. Kiến trúc

| Thành phần | Lựa chọn |
|---|---|
| Ngôn ngữ | PHP |
| Máy chủ web | Apache |
| Cơ sở dữ liệu | MySQL 8.4 LTS |
| Kết nối | PDO MySQL, truy vấn tham số hóa ở cấu hình đã vá |
| Giao diện | HTML, CSS, JavaScript |
| Đóng gói | Docker Compose |
| Kiểm thử | curl, trình duyệt, công cụ dòng lệnh MySQL |

Luồng xử lý chính:

```text
Trình duyệt
    |
    v
Apache + PHP (public/index.php)
    |
    +-- Lớp kiểm soát: phiên, CSRF, phân quyền, kiểm tra đầu vào
    |
    +-- Lớp nghiệp vụ: bài viết, bình luận, tệp
    |
    v
MySQL 8.4 (schema atud_blog)
```

Mã nguồn nằm ngoài thư mục công khai. Ở cấu hình đã vá, tệp tải lên được đổi tên ngẫu nhiên và lưu trong `app/storage/uploads` (ngoài `app/public`), chỉ phục vụ qua trình tải xuống nên không thể thực thi. Ở cấu hình có lỗi, tệp giữ nguyên tên và được lưu trong `app/public/uploads`, minh họa lỗ hổng tải tệp không giới hạn (kịch bản W6).

## 4. Chức năng

- Xem danh sách, chi tiết và tìm kiếm bài viết.
- Đăng ký, đăng nhập, đăng xuất.
- Bình luận bài viết.
- Đổi email, đổi mật khẩu.
- Tải lên, tải xuống và xem tệp mẫu.
- Khu vực tác giả: tạo, sửa, xóa bài viết; lưu nháp và gửi duyệt.
- Khu vực quản trị: duyệt bài, xuất bản, xóa bài viết và bình luận.
- Trang nhật ký truy cập cho quản trị viên (`/admin/logs`): chính sách đăng nhập, tài khoản đang bị khóa tạm, lịch sử đăng nhập và nhật ký hành động.
- Giới hạn số lần đăng nhập sai, cấu hình qua `.env` (`LOGIN_MAX_FAILURES`, `LOGIN_WINDOW_MINUTES`, `LOGIN_LOCK_MINUTES`).
- Điểm kiểm tra trạng thái `/health`.

## 5. Cấu trúc thư mục

```text
.
├── app
│   ├── public              # thư mục gốc của máy chủ web
│   │   ├── assets          # CSS, JavaScript
│   │   ├── .htaccess
│   │   └── index.php       # bộ định tuyến
│   ├── src
│   │   ├── Controllers
│   │   ├── Core
│   │   └── helpers.php
│   ├── views
│   └── storage
│       ├── logs
│       ├── private         # tệp mồi cho kịch bản duyệt đường dẫn
│       ├── sessions
│       └── uploads         # tệp công khai và tệp riêng
├── docker
│   ├── mysql
│   └── php
├── docker-compose.yml
└── .env.example
```

Tài liệu kịch bản, ảnh bằng chứng, script kiểm chứng/đặt lại, trang mô phỏng CSRF và báo cáo được giữ trong thư mục `atud-blog-tai-lieu` đặt cạnh kho mã này (ngoài Git), gồm các thư mục `docs/`, `scripts/`, `tests/` và `attacker/`.

## 6. Yêu cầu

- Docker Engine kèm Docker Compose.
- Cổng `8080` và `3307` còn trống trên máy.
- Khoảng 1 GB dung lượng trống cho image và dữ liệu lab.

## 7. Khởi chạy

```bash
cp .env.example .env
```

Mở `.env`, thay `DB_PASSWORD` và `MYSQL_ROOT_PASSWORD` bằng giá trị riêng. Giữ `APP_MODE=fixed` cho lần chạy đầu.

```bash
docker compose up -d --build
docker compose ps
curl http://localhost:8080/health
```

Kết quả mong đợi:

```json
{"status":"ok","database":"ok"}
```

Mở `http://localhost:8080/`.

Trên Windows, có thể dùng `Copy-Item .env.example .env` thay cho `cp`.

## 8. Tài khoản lab

| Tên đăng nhập | Mật khẩu | Vai trò |
|---|---|---|
| `admin` | `Admin@Lab#2026` | Quản trị viên |
| `bien` | `Bien@Lab#2026` | Tác giả |
| `minh` | `Minh@Lab#2026` | Tác giả |
| `ngoc` | `Ngoc@Lab#2026` | Tác giả |
| `lan` | `Lan@Lab#2026` | Độc giả |

Đây là mật khẩu công khai dành cho lab. Không dùng lại cho bất kỳ hệ thống nào khác. Khi chạy lệnh trong shell, đặt mật khẩu trong dấu nháy đơn để ký tự `#` không bị hiểu là chú thích.

## 9. Chuyển cấu hình có lỗi và đã vá

Mặc định ứng dụng chạy ở cấu hình đã vá. Để trình diễn cấu hình có lỗi, sửa `.env`:

```dotenv
APP_MODE=vulnerable
```

Sau đó tạo lại dịch vụ ứng dụng:

```bash
docker compose up -d --force-recreate app
curl http://localhost:8080/health
docker compose exec -T app printenv APP_MODE
```

Kết quả mong đợi: `health` trả trạng thái `ok`; `APP_MODE` là `vulnerable`.

Quay lại cấu hình đã vá bằng cách đặt `APP_MODE=fixed` và lặp lại lệnh tạo lại dịch vụ. Có thể đặt biến môi trường trực tiếp cho một lần chạy:

```bash
APP_MODE=vulnerable docker compose up -d --force-recreate app
```

Không cần tạo lại cơ sở dữ liệu khi chuyển cấu hình. Tuy nhiên, nên đặt lại dữ liệu trước mỗi buổi trình diễn để trạng thái bài viết, bình luận và mật khẩu về mặc định.

## 10. Ma trận kịch bản web

| Mã | Kịch bản | Chức năng | Kết quả bản có lỗi | Biện pháp ở bản đã vá |
|---|---|---|---|---|
| W1 | Stored XSS | Bình luận | Bộ lọc ngây thơ chỉ cắt `<script>`; `<img onerror>` vượt lọc, đánh cắp cookie phiên rồi chiếm phiên | Mã hóa đầu ra HTML + cookie `HttpOnly` + CSP |
| W2 | Reflected XSS | Tìm kiếm | `<script>` bị lọc; `<img onerror>` vượt lọc, phản chiếu và thực thi | Mã hóa từ khóa khi hiển thị |
| W3 | CSRF | Đổi email | Trang khác cổng tự gửi ngầm, đổi email không cần mã CSRF | Kiểm tra mã CSRF theo phiên |
| W4 | SQL Injection | Đăng nhập, tìm kiếm | `admin'-- ` vào thẳng `/admin`; `UNION SELECT` trích toàn bộ hash mật khẩu | Truy vấn tham số hóa và `password_verify` |
| W5 | Vét cạn mật khẩu | Đăng nhập | Không giới hạn số lần thử | Giới hạn 5 lần trong 15 phút + chính sách mật khẩu mạnh |
| W6 | Tải tệp không giới hạn | Trang Tệp | Giữ nguyên tên/đuôi, lưu trong webroot → webshell `.php` chạy được → chiếm máy chủ (RCE) | Kiểm tra MIME thực tế, đổi tên ngẫu nhiên, lưu ngoài webroot |
| W7 | Duyệt đường dẫn | Tải tệp | Đọc được tệp ngoài thư mục công khai | Chỉ nhận mã tệp, chuẩn hóa và giới hạn thư mục |

Chi tiết lệnh, kết quả quan sát và cách đặt lại dữ liệu nằm trong thư mục tài liệu riêng (`atud-blog-tai-lieu/docs/kich-ban/web/`).

## 11. Ma trận lỗ hổng cơ sở dữ liệu

| Mã | Mục kiểm tra | Cách kiểm tra | Biện pháp và bằng chứng |
|---|---|---|---|
| D1 | Mật khẩu mặc định và yếu | Thử mật khẩu yếu với tài khoản ứng dụng | Mật khẩu mạnh, không có tài khoản ẩn danh, dùng `caching_sha2_password` |
| D2 | SQL Injection tại DBMS | So sánh truy vấn ghép chuỗi và truy vấn tham số hóa | Ứng dụng dùng prepared statement; đầu vào không đổi nghĩa truy vấn |
| D3 | Quyền người dùng và nhóm quá mức | Kiểm tra `SHOW GRANTS` của `atud_app` | Chỉ `SELECT`, `INSERT`, `UPDATE`, `DELETE` trên một lược đồ |
| D4 | Tính năng DBMS không cần thiết | Liệt kê plugin, `local_infile`, MySQL X | Tắt `local_infile`, tắt MySQL X, không cấp `FILE` |
| D5 | Quản lý cấu hình sai | Kiểm tra vị trí bí mật, tệp `.env`, nhật ký | Bí mật nằm trong biến môi trường; `.env` bị loại khỏi Git và Docker context |
| D6 | Tràn bộ đệm | Gửi đầu vào vượt giới hạn vào tìm kiếm | Giới hạn độ dài, `max_allowed_packet`, runtime được quản lý và vá |
| D7 | Leo thang đặc quyền | Tài khoản thường gọi trang quản trị; tài khoản DB thử thao tác quản trị | Kiểm tra vai trò ở máy chủ; tài khoản DB bị từ chối |
| D8 | Từ chối dịch vụ | Đo truy vấn `SLEEP` có giới hạn, kiểm tra cấu hình | `max_execution_time`, `max_connections`, giới hạn kết quả và tần suất |
| D9 | DBMS chưa cập nhật | Ghi nhận phiên bản và nguồn image | Ghim image `mysql:8.4` (bản LTS còn hỗ trợ), có quy trình cập nhật và kiểm tra lại |
| D10 | Dữ liệu không mã hóa | Kiểm tra mật khẩu và mã đặt lại trong CSDL | Băm mật khẩu bằng bcrypt; mã đặt lại lưu dạng băm SHA-256 |

Chi tiết lệnh và kết quả nằm trong thư mục tài liệu riêng (`atud-blog-tai-lieu/docs/kich-ban/csdl/`).

## 12. Kiểm chứng

Script kiểm chứng tự động nằm trong thư mục tài liệu riêng (`atud-blog-tai-lieu/scripts/`). Chạy từ thư mục đó, ví dụ:

```bash
BASE_URL=http://localhost:8080 bash scripts/kiem-chung-web.sh 01
BASE_URL=http://localhost:8080 bash scripts/kiem-chung-web.sh 05
```

Toàn bộ mã, cách diễn giải và kết quả thô (`kiem-chung.md`, `bang-chung/`) cũng nằm trong thư mục tài liệu riêng.

## 13. Đặt lại dữ liệu

Cách đầy đủ, xóa cả cơ sở dữ liệu và tệp tải lên:

```bash
docker compose down -v
docker compose up -d --build
```

Cách này chạy được trên cả Linux, macOS và Windows. (Script `reset-lab.ps1`/`reset-lab.sh` tiện dụng hơn nằm trong thư mục tài liệu riêng `atud-blog-tai-lieu/scripts/`.)

Sau khi đặt lại, chạy lại `curl http://localhost:8080/health` trước khi trình diễn.

## 14. Tài liệu

Toàn bộ tài liệu được giữ **ngoài kho mã**, trong thư mục `atud-blog-tai-lieu` đặt cạnh thư mục này:

- `docs/kich-ban/web/` — kịch bản tấn công web
- `docs/kich-ban/csdl/` — mười mục cơ sở dữ liệu
- `docs/kiem-chung.md`, `docs/bang-chung/` — kiểm chứng và bằng chứng
- `docs/van-hanh.md` — hướng dẫn vận hành
- `docs/phan-cong.md` — phân công công việc
- `docs/hinh/` — hình ảnh kiểm chứng

Tài liệu, báo cáo Word và slide bảo vệ được tách khỏi kho mã nguồn để kho mã chỉ chứa phần code của ứng dụng.

## 15. Giới hạn

- Ứng dụng là môi trường lab, không phải sản phẩm triển khai thật.
- TLS, sao lưu mã hóa và giám sát tập trung chỉ được mô tả trong báo cáo, chưa cấu hình đầy đủ trong môi trường cục bộ.
- Cột `password_legacy` tồn tại có chủ đích để tái hiện kịch bản SQL Injection. Cột này không được dùng trong xác thực ở cấu hình đã vá và cần được loại bỏ khi chuyển sang triển khai thật.
- Kết quả tràn bộ đệm và từ chối dịch vụ trong tài liệu là kết quả kiểm tra giới hạn và cấu hình, không phải khai thác phá hoại.
