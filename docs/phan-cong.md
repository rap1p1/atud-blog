# Bảng phân công công việc

Nhóm gồm **5 thành viên**, mỗi người phụ trách một mô-đun theo bề mặt tấn công của ứng dụng. Điền họ tên và MSSV trước khi nộp.

## 1. Thành viên và vai trò

| # | Thành viên | MSSV | Vai trò | Phạm vi phụ trách |
|---|---|---|---|---|
| 1 | ____________ | __________ | Auth & Session | Đăng ký, đăng nhập, đổi mật khẩu, băm mật khẩu, chính sách mật khẩu mạnh, giới hạn đăng nhập sai, bảo mật phiên; kịch bản W4 (SQLi), W5 (vét cạn); mục CSDL D1 |
| 2 | ____________ | __________ | Nội dung & Tìm kiếm | Bài viết, bình luận, tìm kiếm; kịch bản W1 (stored XSS), W2 (reflected XSS), và SQL Injection UNION tại ô tìm kiếm; mục CSDL D2 |
| 3 | ____________ | __________ | Upload & Phân quyền | Tải tệp, tải xuống, phân quyền tác giả/quản trị, quy trình xuất bản; kịch bản W6 (tải tệp không giới hạn → RCE), W7 (duyệt đường dẫn); mục CSDL D3, D7 |
| 4 | ____________ | __________ | CSRF & Trình duyệt | Mã CSRF toàn ứng dụng, security header (CSP, X-Frame-Options), cờ cookie, trang mô phỏng tấn công; kịch bản W3 (CSRF) |
| 5 | ____________ | __________ | Hạ tầng & Bảo mật CSDL | Docker Compose, cấu hình MySQL, tài khoản và quyền CSDL; mục CSDL D4, D5, D6, D8, D9, D10; nhật ký truy cập cho quản trị |

## 2. Phân công theo hạng mục

| Hạng mục | TV1 | TV2 | TV3 | TV4 | TV5 |
|---|---|---|---|---|---|
| Khảo sát đề và tài liệu môn học | Tham gia | Tham gia | Tham gia | Tham gia | Chủ trì |
| Thiết kế lược đồ CSDL | Góp ý | Góp ý | Góp ý | Góp ý | Chủ trì |
| Đăng nhập, phiên, phân quyền | Chủ trì | Góp ý | Tham gia | Góp ý | Kiểm thử |
| Bài viết, bình luận, tìm kiếm | Góp ý | Chủ trì | Tham gia | Góp ý | Góp ý |
| Tải tệp và phân quyền tệp | Góp ý | Góp ý | Chủ trì | Góp ý | Góp ý |
| Mã CSRF, header, cookie | Tham gia | Góp ý | Góp ý | Chủ trì | Góp ý |
| Chín kịch bản tấn công web | Chủ trì | Chủ trì | Chủ trì | Chủ trì | Kiểm tra chéo |
| Mười mục lỗ hổng CSDL | Góp ý | Góp ý | Tham gia | Góp ý | Chủ trì |
| Docker Compose, cấu hình máy chủ | Góp ý | Góp ý | Góp ý | Góp ý | Chủ trì |
| Kịch bản trình diễn, đặt lại dữ liệu | Tham gia | Chủ trì | Chủ trì | Tham gia | Chủ trì |
| Báo cáo Word | Viết phần auth | Viết phần nội dung | Viết phần tệp | Viết phần trình duyệt | Viết phần CSDL |
| Slide trình bày | Tham gia | Chủ trì | Tham gia | Tham gia | Tham gia |
| Kiểm tra chéo toàn bộ | Tham gia | Tham gia | Tham gia | Tham gia | Chủ trì |

## 3. Tiến độ

| Giai đoạn | Nội dung | Kết quả cần có |
|---|---|---|
| 1 | Chốt ma trận 9 kịch bản web và 10 mục CSDL | Bảng đối chiếu có mã, mục kiểm tra, chức năng |
| 2 | Hoàn thiện blog cơ bản | Đăng nhập, bài viết, bình luận, tìm kiếm, quản trị, tệp |
| 3 | Tạo dữ liệu lab | Năm tài khoản, năm bài viết, bình luận, tệp mồi |
| 4 | Thêm điểm lỗi có kiểm soát | Mỗi lỗi nằm đúng chức năng, có công tắc cấu hình |
| 5 | Áp dụng biện pháp vá | Mã hóa đầu ra, CSRF, prepared statement, giới hạn, phân quyền |
| 6 | Kiểm chứng trước và sau | Lệnh, mã trạng thái, phản hồi, truy vấn, ảnh bằng chứng |
| 7 | Hoàn thiện báo cáo và slide | Bản Word, slide, mã nguồn, bảng phân công |
| 8 | Tổng duyệt | Đặt lại dữ liệu, chạy lại toàn bộ kịch bản, phân công người trình bày |

## 4. Quy ước làm việc

- Mỗi thay đổi mã nguồn kèm mô tả ngắn và cách kiểm tra.
- Không đưa dữ liệu thật, mật khẩu thật hoặc tệp cấu hình cá nhân vào kho.
- Mỗi kịch bản phải có một lệnh hoặc thao tác tái hiện được, không chỉ mô tả bằng lời.
- Kết quả trước và sau khi vá phải dùng cùng dữ liệu, cùng tài khoản, cùng thao tác.
- Thay đổi liên quan đến CSDL phải cập nhật cả `01-schema.sql`, `02-data.sql` và tài liệu.
- Trước khi nộp, chạy lại `scripts/kiem-chung-web.sh` và kiểm tra `git status`.

## 5. Phân công trình bày

| Phần | Người trình bày | Thời lượng dự kiến |
|---|---|---|
| Giới thiệu mục tiêu, kiến trúc, phạm vi lab | Thành viên 5 | 3 phút |
| Chức năng blog và dữ liệu lab | Thành viên 2 | 2 phút |
| Kịch bản auth: SQLi đăng nhập, vét cạn | Thành viên 1 | 5 phút |
| Kịch bản nội dung: stored/reflected XSS, SQLi UNION trích hash | Thành viên 2 | 5 phút |
| Kịch bản tệp: tải tệp không giới hạn (RCE), duyệt đường dẫn | Thành viên 3 | 5 phút |
| Kịch bản trình duyệt: CSRF | Thành viên 4 | 4 phút |
| Mười mục bảo mật CSDL | Thành viên 5 | 6 phút |
| Kết luận, hạn chế, hướng phát triển | Thành viên 5 | 2 phút |

## 6. Kiểm tra chéo

| Nội dung kiểm tra | Người kiểm tra | Cách kiểm tra |
|---|---|---|
| Mã nguồn không chứa mật khẩu thật | Thành viên 5 | Rà `.env`, lịch sử Git, chuỗi cấu hình |
| Chín kịch bản web chạy đúng | Thành viên 2 và 4 | Chạy lại script và đối chiếu bằng chứng |
| Quyền CSDL đúng tối thiểu | Thành viên 5 | `SHOW GRANTS`, thử thao tác ngoài quyền |
| Dữ liệu đặt lại được | Thành viên 3 | `docker compose down -v` và chạy lại |
| Báo cáo khớp mã nguồn | Cả nhóm | Đối chiếu tên endpoint, tên trường, mã trạng thái |
