# Phát hành và khôi phục Mindigo

[Mục lục](../README.md)

Dùng [Compose production](../../docker-compose.prod.yml) trên máy Linux riêng. Compose mặc định dành cho demo. Cấu hình mới dùng volume riêng, không tự chuyển dữ liệu demo. Phạm vi gồm LMS và Reverb. Gateway media và TURN cần cấu hình riêng.

## Chuẩn bị staging

Tạo file ngoài repository với quyền 600, ví dụ /etc/mindigo/release.env. Đặt APP_IMAGE và WEB_IMAGE mỗi dòng một giá trị không có dấu nháy, dạng ghcr.io/owner/mindigo-app@sha256:… và ghcr.io/owner/mindigo-nginx@sha256:… từ cùng lần phát hành. Workflow Deploy gọi CI trước khi đẩy tag sha- kèm toàn bộ mã commit trên main. Máy chủ được cập nhật thủ công.

Trong cùng file, đặt APP_URL dùng HTTPS, APP_KEY dạng base64 do Laravel sinh một lần, DB_PASSWORD, MYSQL_ROOT_PASSWORD, REVERB_APP_ID, REVERB_APP_KEY, REVERB_APP_SECRET, MAIL_MAILER và RUNTIME_ENV. Biến cuối trỏ tới file cấu hình ứng dụng riêng chứa thông tin SMTP và dịch vụ ngoài. Không đưa mật khẩu root MySQL vào file ứng dụng. Giữ khóa và mật khẩu trong kho bí mật riêng qua các lần phát hành. Dùng reverse proxy TLS cho HTTP và WebSocket trên loopback 8080 và 8082.

## Cập nhật có thời gian bảo trì

Chạy từ gốc repo với Bash và Docker Compose v2. Chặn lưu lượng ở proxy, chờ job đang chạy hoàn tất. Khi nâng cấp, dừng stack và sao lưu trước. Lưu lại file release cũ trong kho bí mật.

```bash
docker compose --env-file /etc/mindigo/release.env -f docker-compose.prod.yml stop
bash scripts/snapshot.sh backup mindigo-prod /mnt/encrypted/mindigo-001
```

Thư mục đích phải mới, nằm trên ổ mã hóa ngoài máy chủ. Bản sao chứa dữ liệu nhạy cảm. Giữ kèm phiên bản chính xác của MySQL và Redis vì đây là bản sao vật lý. Kiểm tra SHA256SUMS sau khi chuyển. Bản sao bao gồm MySQL, Redis, file public và private trong volume của stack. Sao lưu riêng các kho ngoài và khóa giải mã.

Lần cài đầu bỏ qua bước sao lưu. Chạy lệnh sau để app thực hiện migration và đồng bộ tài nguyên trước khi các dịch vụ phụ thuộc khởi động.

```bash
bash scripts/release.sh /etc/mindigo/release.env
```

Nếu lệnh lỗi, giữ trang bảo trì. Khi schema tương thích ngược, chạy lại với file release cũ. Nếu schema không tương thích, phục hồi sang máy riêng rồi chuyển proxy sau khi đối chiếu. Không tự động đảo migration. Kiểm tra đăng nhập, tải file mới, điểm thi, xử lý queue, lịch và kết nối WebSocket trước khi mở lưu lượng.

## Diễn tập khôi phục

Trên máy cách ly không có kết nối đến dịch vụ thật, dùng archive tin cậy và project mới bắt đầu bằng restore-. Giữ nguyên khóa, mật khẩu và phiên bản database. Vô hiệu hóa gửi mail thật và không chạy worker hay scheduler khi chưa kiểm tra hàng đợi.

```bash
bash scripts/snapshot.sh restore restore-drill /mnt/encrypted/mindigo-001
docker compose -p restore-drill --env-file /etc/mindigo/drill.env -f docker-compose.prod.yml up -d --wait mysql redis app nginx
```

Đối chiếu số hàng, điểm thi, mã kiểm tra file bài nộp, tài liệu, recording và quyền xem bằng hai tài khoản mẫu. Ghi thời điểm dữ liệu mới nhất phục hồi được, thời gian khôi phục và sai lệch. Chỉ xác nhận diễn tập đạt sau khi có kết quả đối chiếu.
