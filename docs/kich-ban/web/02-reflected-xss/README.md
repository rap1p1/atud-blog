# Kịch bản 2. Reflected XSS (vượt bộ lọc)

Tài liệu này trình bày kịch bản, quy trình kiểm chứng, kết quả và biện pháp phòng thủ. Quy ước môi trường chung nằm trong [hướng dẫn kịch bản Web](../README.md).

## Lý thuyết

Từ khóa tìm kiếm do người dùng nhập được phản chiếu lại ngay vào trang kết quả. Nếu máy chủ không mã hóa đầu ra, mã script trong từ khóa (thường được bẫy qua một liên kết gửi cho nạn nhân) sẽ chạy trong trình duyệt nạn nhân — XSS phản chiếu (reflected).

## Kỹ thuật và mục tiêu khai thác

Cấu hình có lỗi áp bộ lọc ngây thơ chỉ cắt thẻ `<script>` rồi phản chiếu phần còn lại không mã hóa. Vì vậy:

- `<script>alert(1)</script>` bị cắt (dòng "Kết quả cho:" trống).
- Vượt lọc bằng vector sự kiện: `<img src=x onerror=…>` hoặc `<svg onload=…>` thực thi bình thường.
- Mục tiêu giống kịch bản 1: đọc và gửi `document.cookie` sang máy kẻ tấn công, hoặc dựng form giả để lừa nhập thông tin.

**Mã nguồn liên quan:** [`app/views/search.php`](../../../../app/views/search.php), [`app/src/Core/Security.php`](../../../../app/src/Core/Security.php).

## Cách thực hiện

```bash
# <script> bị lọc — không phản chiếu
curl -sS -G --data-urlencode "q=<script>alert('x')</script>" "$BASE/search" | grep -o "Kết quả cho:.*</h2>"

# <img onerror> vượt lọc — phản chiếu nguyên văn và thực thi trong trình duyệt
curl -sS -G --data-urlencode "q=<img src=x onerror=alert('x')>" "$BASE/search" | grep -o "Kết quả cho:.*</h2>"
```

Trong trình duyệt, mở liên kết `"$BASE/search?q=<img src=x onerror=…>"` để thấy mã chạy.

## Kết quả trên cấu hình có lỗi

Payload `<script>` bị cắt; payload `<img onerror>` nằm nguyên trong HTML trả về và thực thi khi trình duyệt dựng trang.

## Biện pháp phòng thủ

Mã hóa đầu ra theo ngữ cảnh HTML khi hiển thị từ khóa (`htmlspecialchars` với `ENT_QUOTES`). Không dựa vào bộ lọc danh sách đen. CSP `script-src 'self'` là lớp phòng vệ bổ sung.

## Kết quả trên cấu hình đã vá

```bash
curl -sS -G --data-urlencode "q=<img src=x onerror=alert('x')>" "$BASE/search" | grep -o "Kết quả cho:.*</h2>"
```

Từ khóa hiển thị dưới dạng chuỗi đã mã hóa (`&lt;img …&gt;`), không thực thi.

## Ảnh minh chứng

**Reflected XSS trên bản có lỗi.**

![Reflected XSS](evidence/09-reflected-xss.png)

**Reflected XSS trên bản đã vá.**

![Reflected XSS đã vá](evidence/22-reflected-xss-da-va.png)
