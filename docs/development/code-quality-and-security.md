# Kiểm tra chất lượng code và bảo mật

[Documentation index](../README.md)

## Môi trường và lệnh chạy

Cần Git, PHP 8.3 (đồng bộ CI), Composer, Node.js/npm và dependency đã cài bằng `composer install`, `npm ci`. Trên Windows dùng `npm.cmd` nếu PowerShell chặn `npm.ps1`; không cần nới ExecutionPolicy. Composer trên Windows được tìm qua bản cài chuẩn `composer.bat`/`composer.phar` và chạy bằng PHP, không ghép lệnh shell.

| Lệnh | Nội dung |
| --- | --- |
| `npm run quality` | Chạy toàn bộ các nhóm dưới đây; tiếp tục thu thập kết quả khi một check thất bại |
| `npm run quality:lint` | Composer manifest/lock, parse PHP/YAML, Pint, JavaScript syntax và Vite production build |
| `npm run quality:test` | Toàn bộ PHPUnit, xuất JUnit |
| `npm run quality:security` | Test chính sách file, kiểm tra file nhạy cảm đã track, Composer audit và npm audit cho cả hai dự án |

Cũng có thể chạy trực tiếp `node scripts/quality.mjs all`, `lint`, `test` hoặc `security`.

Mã thoát: `0` khi mọi check trong nhóm đạt, `1` khi có check không đạt, `2` khi tham số sai. Timeout từng check là 15 phút. Script không tự cài/cập nhật dependency, sửa format hay sửa advisory. Frontend build tạo lại `public/build` như lệnh Vite thông thường.

## Báo cáo và database test

Kết quả nằm trong `artifacts/quality/<nhóm>/`: `summary.json`, log từng check và `junit.xml` cho nhóm test. Thư mục này được Git bỏ qua. Mỗi lần chạy cùng nhóm sẽ ghi đè báo cáo cũ; tránh chạy cùng nhóm đồng thời.

Runner test truyền riêng `APP_ENV=testing`, SQLite `:memory:`, cache/session array, queue sync, mail array và broadcast null. Config cache được chuyển sang đường dẫn riêng trong artifacts; không chạy `config:clear` trên cache của ứng dụng. Không copy/ghi đè `.env`, không chạy migration trên database local/production. Test riêng chạy qua PHPUnit vẫn cần giữ cấu hình an toàn trong `phpunit.xml` và `Tests\TestCase`.

Log PHPUnit có thể chứa HTML hoặc dữ liệu fixture khi assertion thất bại. Chỉ dùng dữ liệu giả; không công khai artifact khi chưa kiểm tra nội dung. CI giữ artifact 7 ngày.

## Ngưỡng bảo mật

- Composer: audit cả dependency phát triển và production từ `composer.lock`; advisory hoặc lỗi truy cập registry làm check thất bại.
- npm: audit từ lockfile của repo gốc và media gateway; mức `moderate` trở lên làm check thất bại. Mức thấp hơn vẫn xuất hiện trong báo cáo. Metadata dependency được gửi đến registry đã cấu hình.
- File nhạy cảm: chặn `.env` thật, một số tên credential, private key và database dump đã track. Cho phép `.env.example` và `.env.testing`; các file mẫu vẫn cần review để bảo đảm không chứa secret thật.
- Scanner chỉ báo tên file/lý do, không in giá trị private key. Đây là kiểm tra vệ sinh giới hạn, không phải secret scanner đầy đủ và không quét lịch sử Git.
- PHP syntax dùng tokenizer `TOKEN_PARSE`, không phải phân tích kiểu, data flow hay SAST. Không parse Blade bằng tokenizer PHP; Vite build cũng không chứng minh mọi Blade template render đúng. PHPUnit chỉ kiểm tra các view và hành vi mà test thực sự gọi tới.

Tham khảo hành vi chính thức của [Composer audit](https://getcomposer.org/doc/03-cli.md#audit) và [npm audit](https://docs.npmjs.com/cli/commands/npm-audit). Không thêm ignore advisory hoặc hạ ngưỡng chỉ để CI xanh. Khi xử lý dependency, cập nhật manifest/lock phù hợp, đọc ghi chú tương thích và chạy lại lint, test cùng các luồng liên quan.

## CI và merge

Workflow CI dùng chung script với local. Job `Dependency & repository security` chạy độc lập với `Lint & tests`; build Docker và auto-merge `dev` chờ cả hai. Báo cáo vẫn được upload khi job thất bại.

Trên GitHub, thêm `Dependency & repository security` cùng `Lint & tests` và `Build Docker images` vào required checks của ruleset. File workflow không tự cấu hình branch protection. Chỉ bật auto-merge khi ruleset đã yêu cầu review thích hợp.

Workflow deploy hiện là workflow riêng; thay đổi này không chuyển cơ chế phát hành GHCR sang phụ thuộc CI. Cần kiểm tra kết quả CI trước phát hành và thiết lập gate phát hành riêng trước khi bật production deployment.

## Kết quả rà soát ban đầu — 2026-12-22

- Baseline trước thay đổi: 602 test, 5 thất bại trong `AcademicCalendarPhaseTwentyTest`. Fixture sử dụng lịch tháng 9/2026 nhưng so sánh với ngày thực; đã cố định thời gian trong test, giữ nguyên assertion nghiệp vụ.
- Tài khoản admin bị khóa vẫn dùng session cũ vào dashboard vì middleware kiểm tra trạng thái chưa gắn vào web stack. Đã gắn `CheckEmployeeActive` cho web routes: logout, xóa session, chuyển về login; JSON nhận 403. Thêm hồi quy cho admin, teacher và student; cập nhật test admin cũ vốn chấp nhận hành vi không an toàn.
- `.env.example` có `APP_ENV=production` cùng `APP_DEBUG=true`, URL/tên database không khớp dự án. Đã đổi thành mẫu local với debug tắt, APP_KEY trống để sinh bằng Artisan và tên database Mindigo.
- Sửa ba lỗi Pint có sẵn trong test Mindigo ID bằng đúng formatter của repo.
- Sau sửa: lint/build đạt 5/5 check; toàn bộ PHPUnit đạt 609 test, 2.591 assertion. Ba test Node của chính sách file đều đạt. Chưa chạy Docker build hay browser E2E tại máy local.
- Composer audit: advisory ở 19 package, gồm Laravel framework, Reverb, Guzzle, Dompdf, Symfony và các dependency khác; có mức critical. Xem `composer-audit.log` để có advisory và phiên bản bị ảnh hưởng cụ thể.
- npm gốc: 5 package bị báo cáo, gồm 3 high và 2 critical (`axios`, `follow-redirects`, `shell-quote`, `source-map-js`, `vite`).
- Media gateway: 3 package high (`mediasoup`, `tar`, `ws`).

Các kết quả advisory là ảnh chụp tại thời điểm chạy, không đồng nghĩa mọi advisory đều khai thác được trong cấu hình hiện tại. Chưa cập nhật hàng loạt dependency trong thay đổi này; security check hiện chủ đích phản ánh các lỗi còn tồn tại, không đạt điều kiện phát hành an toàn.

Kiểm tra này chưa bao gồm pentest môi trường chạy, scan container image, secret scanning toàn bộ lịch sử, phân tích tĩnh PHP chuyên sâu, hay xác minh tất cả luồng nghiệp vụ. Trước production cần xác minh HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, secure session cookie, quyền database/storage, backup/restore, secret và giới hạn truy cập từng vai trò trên môi trường thực tế.
