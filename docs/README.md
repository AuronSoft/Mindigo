# Tài liệu Mindigo LMS

Điểm bắt đầu để cài đặt, tìm hiểu kiến trúc, phát triển và vận hành Mindigo. Xem [README dự án](../README.md) để biết tổng quan tính năng và công nghệ.

## Bắt đầu từ đâu?

- **Chuẩn bị vận hành** — [Phát hành và khôi phục Mindigo](operations/production.md).

- **Chạy dự án lần đầu:** đọc [môi trường Docker local](getting-started/docker-local-development.md), sau đó xem [kiến trúc hệ thống](architecture/overview.md).
- **Phát triển tính năng:** xem [route và API](development/routes-and-api.md), [cấu hình mail](development/mail.md) và [kiểm tra chất lượng, bảo mật](development/code-quality-and-security.md).
- **Triển khai hoặc xử lý sự cố:** xem [triển khai Docker](deployment/docker.md), [hướng dẫn GitHub và CI/CD](../.github/MAINTAINERS.md) và [xử lý lỗi Docker](operations/docker-troubleshooting.md).

## Danh mục tài liệu

| Nhóm | Tài liệu | Nội dung |
| --- | --- | --- |
| Bắt đầu | [Docker local](getting-started/docker-local-development.md) | Môi trường phát triển tiêu chuẩn, dịch vụ, cổng, build và các lệnh thường dùng |
| Bắt đầu | [Cài đặt thủ công](getting-started/manual-installation.md) | Tài liệu tham khảo khi tự quản lý PHP, database và các dịch vụ trên host |
| Kiến trúc | [Tổng quan hệ thống](architecture/overview.md) | Module, luồng xử lý, phân vai và quy ước phát triển |
| Phát triển | [Mail](development/mail.md) | Cấu hình mail, queue và kiểm tra gửi thư |
| Phát triển | [Route và API](development/routes-and-api.md) | Nhóm route, đặt tên, request/response và upload |
| Phát triển | [Chất lượng code và bảo mật](development/code-quality-and-security.md) | Lint, test, audit dependency, báo cáo và yêu cầu CI |
| Triển khai | [Docker](deployment/docker.md) | Đóng gói, cấu hình và triển khai ứng dụng |
| Triển khai | [Webhook và ngrok](deployment/webhook-and-ngrok.md) | Phương án triển khai cũ để tham khảo; workflow hiện hành nằm trong `.github/workflows/` |
| Vận hành | [Xử lý lỗi Docker](operations/docker-troubleshooting.md) | Lỗi build, Composer, triển khai và clone repository |
| Vận hành | [Exam cutover](operations/exam-cutover.md) | Trình tự chuyển đổi hệ thống thi, rollback và tiêu chí nghiệm thu |
| Lộ trình | [Sẵn sàng thị trường](roadmap/market-readiness.md) | Đánh giá hiện trạng, các phase ổn định và phát triển cho giáo viên, trung tâm Việt Nam |

## Cấu trúc thư mục

```text
docs/
├── README.md
├── getting-started/    # Cài đặt và môi trường local
├── architecture/       # Kiến trúc, module và luồng xử lý
├── development/        # Hướng dẫn phát triển và kiểm tra
├── deployment/         # Đóng gói và triển khai
├── operations/         # Vận hành, xử lý sự cố và runbook
└── roadmap/            # Định hướng sản phẩm và kế hoạch theo phase
```

## Quy ước cập nhật

- Đặt tài liệu vào nhóm phù hợp; dùng tên file tiếng Anh dạng `kebab-case.md`, không đánh số thứ tự vào tên file.
- Mỗi tài liệu có một tiêu đề cấp một, nêu rõ phạm vi và điều kiện áp dụng. Ghi rõ nếu nội dung chỉ mang tính lịch sử hoặc tham khảo.
- Dùng liên kết tương đối có thể bấm được; thêm liên kết về mục lục và cập nhật bảng danh mục khi thêm hoặc di chuyển tài liệu.
- Chạy các lệnh từ thư mục gốc repository, trừ khi tài liệu chỉ rõ thư mục khác. Phân biệt lệnh chạy trong container và trên host.
- Khi thay đổi hành vi ứng dụng hoặc cấu hình, cập nhật tài liệu liên quan cùng thay đổi đó. Mã nguồn và cấu hình hiện hành là căn cứ khi hướng dẫn cũ có khác biệt.
- Quy trình đóng góp nằm trong [CONTRIBUTING](../.github/CONTRIBUTING.md); báo cáo lỗ hổng theo [chính sách bảo mật](../.github/SECURITY.md).
