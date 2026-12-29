# Cấu hình GitHub của Mindigo

| Thành phần | Mục đích |
| --- | --- |
| `CODEOWNERS` | Maintainer mặc định `@scoppy9201`; có thể thêm team theo module khi đã có team thật |
| `ISSUE_TEMPLATE/` | Form báo lỗi, đề xuất tính năng, công việc kỹ thuật và điều hướng báo lỗi bảo mật |
| `PULL_REQUEST_TEMPLATE.md` | Mô tả vấn đề, kiểm chứng, rủi ro và checklist review |
| `CONTRIBUTING.md` | Quy trình đóng góp, nhánh và lệnh kiểm tra thực tế |
| `SECURITY.md` | Hướng dẫn tiếp nhận báo cáo bảo mật riêng tư |
| `CODE_OF_CONDUCT.md` | Quy tắc ứng xử và xử lý vi phạm |
| `dependabot.yml` | Kiểm tra Actions, Composer và hai dự án npm mỗi tuần |
| `workflows/` | CI, build/publish image và live classroom acceptance |

## Workflow hiện có

- **CI**: chạy khi push/PR vào `main` hoặc `dev`, hoặc chạy thủ công; dùng script kiểm tra source, Pint, Laravel tests, frontend build và audit dependency/file nhạy cảm. Build Docker và auto-merge vào `dev` chờ cả chất lượng code lẫn bảo mật; maintainer cần ruleset phù hợp để bảo đảm yêu cầu review. Xem [hướng dẫn kiểm tra](../docs/development/code-quality-and-security.md).
- **Deploy**: push `main` hoặc chạy thủ công sẽ build/publish image lên GHCR. Job SSH production hiện bị tắt bằng điều kiện `false && ...`.
- **Live classroom acceptance**: chạy thủ công hoặc lịch Chủ nhật 18:30 UTC; kiểm tra Chrome, Firefox và Edge. Đây không phải check bắt buộc cho mọi PR.

Workflow deploy và acceptance giữ nguyên cơ chế hiện tại. [Tài liệu webhook cũ](../docs/deployment/webhook-and-ngrok.md) mô tả phương án khác; lấy YAML trong `workflows/` làm nguồn xác định hành vi đang chạy.

## Thiết lập cần làm trên GitHub

Các file trong repo không tự bật những thiết lập dưới đây:

1. Xác nhận `@scoppy9201` có quyền write; điều chỉnh CODEOWNERS nếu tài khoản thay đổi.
2. Trong **Settings → Rules → Rulesets**, bảo vệ `main` và `dev` nếu sử dụng: yêu cầu PR, ít nhất một approval, review từ CODEOWNERS, xử lý hết discussion, chặn force push/xóa nhánh và thu hồi approval khi có commit mới.
3. Sau lần CI đầu tiên, chọn các check thực tế **Lint & tests**, **Dependency & repository security** và **Build Docker images** làm required checks. Không chọn workflow chỉ chạy lịch hoặc thủ công.
4. Trong **Settings → General**, bật squash merge và tự xóa nhánh sau merge nếu phù hợp với nhóm. Auto-merge vào `dev` cần tùy chọn Allow auto-merge và vẫn phải tuân thủ ruleset.
5. Trong **Settings → Code security**, bật Dependabot alerts/security updates và Private vulnerability reporting nếu repository hỗ trợ.
6. Khi bật production deployment, cấu hình secrets/environment và reviewer của environment trước. Không bỏ điều kiện đang tắt deploy khi chưa có môi trường thật.

Các mẫu issue/PR và CODEOWNERS cần nằm trên nhánh tương ứng của GitHub để có hiệu lực; riêng issue forms cần được merge vào nhánh mặc định. Không cần tạo labels trước vì các form không tự gán label hoặc assignee chưa được xác nhận.
