# Đóng góp cho Mindigo

## Bắt đầu

Đọc [README](../README.md) để cài môi trường. Dự án dùng Laravel 12, PHP từ 8.2, Vite và các package nội bộ trong `packages/`. CI hiện kiểm tra bằng PHP 8.3 và Node.js 20; các lệnh chính nằm trong `composer.json` và `package.json`.

Tạo issue bằng mẫu báo lỗi, đề xuất tính năng hoặc công việc kỹ thuật. Với thay đổi lớn, thống nhất phạm vi và tiêu chí nghiệm thu trong issue trước khi triển khai. Tuân thủ [quy tắc ứng xử](CODE_OF_CONDUCT.md).

## Nhánh và pull request

1. Cập nhật nhánh đích; tạo nhánh riêng như `fix/course-enrollment`, `feat/student-progress` hoặc `chore/github-community-standards`.
2. Đặt thay đổi trong đúng package: `packages/Mindigo` cho quản trị/nền tảng, `packages/Teacher` cho giáo viên, `packages/Students` cho học sinh. Media gateway ở `services/live-media-gateway`.
3. Giữ commit và PR tập trung vào một mục tiêu. Có thể dùng tiền tố `fix:`, `feat:`, `docs:`, `test:`, `refactor:` hoặc `chore:`.
4. Mở PR vào nhánh đã thống nhất: `dev` cho tích hợp khi nhóm sử dụng nhánh này, `main` cho thay đổi đưa vào nhánh chính. Điền đủ mẫu PR, liên kết issue và ghi kết quả kiểm tra.
5. Chờ CI và review. CODEOWNERS chỉ tự yêu cầu review khi owner có quyền write; bắt buộc phê duyệt phải được cấu hình bằng ruleset trên GitHub.

## Quy ước và kiểm tra

Chạy `npm run quality` để kiểm tra tổng hợp, hoặc `quality:lint`, `quality:test`, `quality:security` để chạy riêng từng nhóm. Trên PowerShell có thể cần `npm.cmd`. Xem [cách chạy và đọc báo cáo](../docs/development/code-quality-and-security.md), bao gồm giới hạn của các kiểm tra và môi trường database test.

- Theo `.editorconfig` và cách tổ chức của module hiện có. Không trộn định dạng lại toàn repo với sửa chức năng.
- Kiểm tra phân quyền theo vai trò và phạm vi lớp học; dùng dữ liệu giả trong test, ảnh và log.
- Với thay đổi PHP, chạy `vendor/bin/pint --test` (Windows: `php vendor/bin/pint --test`) và `composer test`. Trong lúc phát triển có thể chạy `php artisan test --filter=TenTest`.
- Với frontend, chạy `npm ci` và `npm run build`.
- Với media gateway, chạy `npm --prefix services/live-media-gateway run check`.
- Với live classroom, chuẩn bị môi trường E2E và trình duyệt tương ứng rồi chạy `npm run test:e2e:chrome`, `npm run test:e2e:firefox` hoặc `npm run test:e2e:edge`. Xem `playwright.config.js` và workflow acceptance để biết cấu hình.
- Với Docker, chạy `docker compose build app web` khi thay đổi image hoặc cấu hình build.

Chỉ chạy migration/seed trên database phát triển hoặc test riêng. Không dùng `migrate:fresh` trên dữ liệu cần giữ. Nếu không chạy được một kiểm tra, ghi rõ giới hạn trong PR.

Không commit `.env`, token, mật khẩu, bản dump database hay dữ liệu người dùng. Khi thêm biến môi trường, cập nhật `.env.example` bằng giá trị mẫu. Báo lỗi bảo mật theo [SECURITY.md](SECURITY.md).
