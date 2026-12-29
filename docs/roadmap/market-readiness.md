# Lộ trình Mindigo cho giáo viên và trung tâm tại Việt Nam

[Mục lục tài liệu](../README.md)

## Tiến độ theo kế hoạch 16 phase

Các số 0–9 bên dưới thuộc bản khảo sát ban đầu. Bảng này theo kế hoạch triển khai mới và cập nhật các nhận định trước đó. Xem [hướng dẫn vận hành](../operations/production.md).

| Phase | Bằng chứng tại máy phát triển | Còn cần kiểm chứng |
| --- | --- | --- |
| 01 | Từ e31ff8a, PHP 8.3, PHPUnit 609 test và 2.591 assertion đạt. Audit có mạng ban đầu báo lỗi cả ba nhóm. | Phỏng vấn pilot, xác nhận tải và ba khó khăn lớn nhất |
| 02 | Cập nhật ba lockfile. npm run quality đạt 11/11 gồm ba audit và 609 test. Báo cáo cục bộ ở artifacts/quality/all. | Kiểm thử phiên đăng nhập, upload và quyền truy cập trên staging |
| 03 | Compose production riêng có worker, lịch, Reverb và storage. Đã kiểm tra cấu hình mẫu. | Khởi động mới và tạo lại container với khóa ổn định |
| 04 | Deploy gọi CI trước khi phát hành theo SHA. Script triển khai dùng digest và kiểm tra /up. | Chạy GitHub Actions và diễn tập quay về bản trước |
| 05 | Script sao lưu ngoại tuyến bốn volume và khôi phục vào project mới. Đã kiểm tra cú pháp Bash. | Thử bản sao ngoài máy chủ, đối chiếu file và dữ liệu, đo thời gian khôi phục |

Ngày rà soát: 29/12/2026. Khách hàng ưu tiên do chủ dự án xác nhận: **giáo viên và trung tâm dạy học tại Việt Nam**.

## Tiến độ 06–16

| Phase | Đã triển khai | Còn thiếu để nghiệm thu |
| --- | --- | --- |
| 06 | Scheduler và worker báo hoạt động mỗi phút. Lệnh `php artisan ops:check` trả mã 1 và ghi log critical khi mất tín hiệu quá 180 giây, hàng đợi trên 100, job lỗi gần đây, dung lượng dưới 1 GiB hoặc lỗi phụ thuộc. Compose kiểm tra scheduler. | Chuyển log đến nơi trực vận hành, cảnh báo HTTP bên ngoài và xác nhận người trực nhận được |

## Kết luận và phạm vi

Mindigo đã có nền tảng lớp học, khóa học, thi, luyện tập, lịch học và lớp trực tuyến. Ưu tiên tiếp theo là chứng minh khả năng vận hành ổn định, hoàn thiện quy trình trung tâm và đo hiệu quả sử dụng trước khi mở rộng tính năng.

Đây là kế hoạch dựa trên đọc mã nguồn, workflow, cấu hình và báo cáo có sẵn; chưa chạy lại toàn bộ test, audit dependency, browser E2E, kiểm thử tải hoặc triển khai staging trong lượt rà soát này. Không coi tên module hoặc tên test là bằng chứng chức năng đã sẵn sàng production. Các phase dưới đây đều **đề xuất, chưa triển khai**, không thay thế các roadmap module hiện có.

## Căn cứ từ repository

| Phát hiện | Bằng chứng | Ý nghĩa và việc cần xác minh |
| --- | --- | --- |
| Nhiều nghiệp vụ đã có test hồi quy | `tests/Feature/` có các nhóm course, exam, calendar, practice, teacher onboarding và live session | Tận dụng tính năng hiện có; kiểm chứng hành trình người dùng trước khi phát triển lại |
| Audit dependency từng thất bại | `artifacts/quality/security/summary.json` và [báo cáo 22/12](../development/code-quality-and-security.md) | Ba nhóm Composer, npm gốc và gateway thất bại trong lần lưu báo cáo; phải audit mới để xác định tình trạng hiện tại |
| Phát hành image độc lập CI | [deploy.yml](../../.github/workflows/deploy.yml) chạy khi push `main`, build/push không phụ thuộc kết quả CI; job SSH production đang tắt | Cần gate theo đúng commit đã kiểm tra; không bật deploy production trước khi đạt điều kiện |
| Compose production chưa đồng bộ local | [docker-compose.yml](../../docker-compose.yml) không khai báo queue worker, scheduler, Reverb như [bản dev](../../docker-compose.dev.yml) | Job nền, nhắc lịch và realtime cần được cấu hình và kiểm chứng trên stack triển khai thực |
| Bootstrap production có điểm lệch | [entrypoint](../../docker/entrypoint.sh) chỉ migrate/bootstrap khi `APP_BOOTSTRAP=true`; Compose production chưa đặt biến này | Thiết kế migration thành bước phát hành rõ ràng, có kiểm tra khởi động từ database trống |
| Quản lý secret và mạng cần chuẩn hóa | Compose production dùng mật khẩu database mẫu, publish cổng MySQL và phpMyAdmin; chưa truyền `APP_KEY` ổn định trong cấu hình này | Kiểm tra nguồn cấp secret thực tế, giữ key qua recreate container, giới hạn cổng quản trị; không dùng cấu hình demo nguyên trạng |
| Backup đã có nhưng cần kiểm chứng toàn hệ thống | [LiveSessionDisasterRecoveryService](../../packages/Teacher/TeacherLiveSession/src/Services/LiveSessionDisasterRecoveryService.php) xuất tất cả bảng; danh sách file tập trung recording và live resources | Không kết luận thiếu backup database; cần bổ sung/kiểm tra toàn bộ file bài nộp, khóa học, dữ liệu riêng và diễn tập restore |
| Test chủ yếu dùng SQLite và queue sync | [phpunit.xml](../../phpunit.xml), [Tests\\TestCase](../../tests/TestCase.php) chặn database khác SQLite in-memory | Chưa chứng minh tính đồng thời trên MySQL/Redis thật; tạo suite tích hợp riêng với database test được cách ly, giữ guard hiện có |
| Coverage cấu hình chưa gồm package nghiệp vụ | `phpunit.xml` chỉ include `app/` trong source; CI hiện không bật coverage | Khi đo coverage cần include các package; không dùng số coverage hiện tại để đánh giá toàn hệ thống |
| E2E hiện tập trung live và có thể skip | [browser test](../../tests/E2E/live-session-accessibility.spec.js) bỏ qua prejoin nếu không có phòng demo; [acceptance workflow](../../.github/workflows/live-session-acceptance.yml) chỉ chạy thủ công/theo lịch | Cần fixture xác định và E2E cho luồng học, thi, nộp bài; critical path không được âm thầm skip |
| Đã có nền xử lý nghiệp vụ đồng thời | Exam services có transaction và row lock; calendar scheduler có `withoutOverlapping`/`onOneServer` | Kiểm thử và hoàn thiện cơ chế đang có, không mặc định phải viết lại |
| Chưa thấy miền nghiệp vụ tài chính/trung tâm đầy đủ trong phạm vi tìm kiếm | Chưa thấy module chuyên biệt học phí, công nợ, tổ chức/tenant và phụ huynh; self-enroll hiện ghi danh trực tiếp | Cần đối chiếu thêm schema, route và demo thực tế; chưa thể kết luận mọi phần đều chưa tồn tại |

## Đối chiếu thị trường và định vị

Các nguồn sau là thông tin tính năng do nhà cung cấp công bố, không phải khảo sát nhu cầu hoặc bằng chứng khách hàng sẵn sàng trả tiền:

- [CenterOnline](https://center.edu.vn/details/42/phan-mem-quan-ly-trung-tam-ngoai-ngu-ngoai-khoa) giới thiệu nghiệp vụ đa chi nhánh, học phí, tuyển sinh và tương tác phụ huynh. [Quản lý lớp học](https://center.edu.vn/details/111/don-gian-hoa-viec-quan-ly-lop-hoc-voi-centeronline) gắn điểm danh, nhận xét và tiến độ học tập với liên lạc phụ huynh.
- [Moodle mobile](https://download.moodle.org/mobile/index.php) cung cấp truy cập nội dung, theo dõi tiến độ và học offline trên điện thoại.
- [Thinkific](https://www.thinkific.com/) kết hợp khóa học, cộng đồng và công cụ thu tiền. Đây là đối chiếu cho hướng bán khóa học về sau, không phải lý do đưa marketplace vào giai đoạn đầu.

Đề xuất giá trị cần kiểm chứng: **giáo viên và trung tâm quản lý lớp, giao/chấm bài, theo dõi học viên, học phí và thông báo trong một luồng đơn giản, dùng tốt trên điện thoại**. Phỏng vấn và pilot thực tế quyết định phạm vi cuối cùng.

## Các phase và điều kiện hoàn thành

Mỗi phase chỉ được đánh dấu hoàn thành khi có kết quả kiểm chứng, người chịu trách nhiệm và tài liệu bàn giao. Thứ tự là ưu tiên/dependency, không phải cam kết thời gian.

| Phase | Mức | Công việc chính | Điều kiện hoàn thành |
| --- | --- | --- | --- |
| 0 — Baseline và xác nhận nhu cầu | P0 | Chạy lại quality/audit trong môi trường an toàn; lập inventory tính năng và lỗi; phỏng vấn khoảng 5–10 giáo viên, 2–3 trung tâm; quan sát một quy trình đang dùng | Có báo cáo hiện trạng mới, backlog ưu tiên, phân loại lỗi chặn phát hành, quy mô pilot và người phụ trách; chọn 3 vấn đề cần giải quyết trước |
| 1 — Bảo mật và nền triển khai | P0 | Xử lý dependency bị báo cáo theo tương thích; secret production; cổng quản trị; key ổn định; stack worker/scheduler/realtime; migration và storage; gate CI cho đúng commit; image theo SHA/digest; rollback | Audit đạt chính sách đã công bố; CI bắt buộc cho commit phát hành; staging khởi động mới và nâng cấp được; recreate không mất dữ liệu/key; worker dùng cùng phiên bản; upload mới truy cập đúng quyền; rollback app được diễn tập với migration tương thích |
| 2 — Khôi phục và giám sát | P0 | Backup DB và toàn bộ file cần giữ; bản sao ngoài máy chủ; quản lý key phục hồi; log tập trung và request ID; cảnh báo queue, scheduler, database, lỗi HTTP và dung lượng | Khôi phục sang môi trường trống rồi đối chiếu bài thi, bài nộp, tài liệu và quyền truy cập; có báo cáo RPO/RTO thực đo; chủ vận hành nhận được cảnh báo thử; runbook xử lý sự cố có thể làm theo |
| 3 — Tin cậy luồng học và thi | P0 | Suite tích hợp MySQL/Redis cách ly; kiểm thử đồng thời nộp bài/thi, autosave, retry, timeout và job trùng; E2E đăng nhập → vào lớp → học/giao bài → nộp → chấm → xem điểm; kiểm tra tải thực tế | Không mất câu trả lời đã được server xác nhận; không tạo bài nộp, điểm hoặc thông báo trùng khi retry; quyền theo đối tượng được kiểm tra; critical E2E không skip; đạt tải mục tiêu đã thống nhất và có số đo |
| 4 — Phạm vi trung tâm và vai trò | P1, bắt buộc trước dùng chung nhiều trung tâm | Chọn mỗi trung tâm một deployment cho pilot hoặc kiến trúc nhiều tenant; chủ trung tâm, học vụ, giáo viên, trợ giảng; cơ sở, phòng học; import học viên có preview, kiểm tra trùng và báo lỗi từng dòng | Ma trận quyền được duyệt; kiểm thử tách dữ liệu qua HTTP, queue, export, cache, search, realtime và file; người dùng không truy cập chéo trung tâm; import có báo cáo lỗi; không mở SaaS dùng chung trước khi qua gate cách ly |
| 5 — Trải nghiệm lớp học và điện thoại | P1 | Rút gọn tạo lớp → thêm học viên → xếp lịch → giao bài → điểm danh; hoàn thiện học bù/nghỉ/dạy thay đã có; trạng thái mạng và lưu bài rõ ràng; màn hình nhỏ, bàn phím, tương phản; PWA nếu pilot cần | Giáo viên pilot thực hiện trọn luồng không cần người phát triển hỗ trợ; kiểm thử điện thoại phổ biến; thay đổi lịch đồng bộ thông báo; reconnect thể hiện rõ phần đã lưu và chưa lưu; có baseline và số đo thời gian hoàn thành thao tác |
| 6 — Học phí và công nợ | P1 | Học phí theo khóa/tháng/buổi; phải thu, thanh toán từng phần, giảm trừ, bảo lưu/hoàn tiền có phê duyệt; sổ giao dịch và đối soát; bắt đầu chuyển khoản xác nhận thủ công, tích hợp cổng sau | Đối chiếu được số phải thu, đã thu và còn nợ với bộ dữ liệu kế toán duyệt; chống ghi nhận trùng; lịch sử điều chỉnh đầy đủ; phân quyền tài chính riêng; không dùng số thực cho tiền; webhook thanh toán nếu có phải kiểm tra tính hợp lệ và xử lý lặp an toàn |
| 7 — Phụ huynh và duy trì học tập | P1 nếu có học viên nhỏ tuổi | Liên kết phụ huynh–học viên có xác minh; xem lịch, điểm danh, nhận xét, kết quả đã công bố và học phí được cấp quyền; nhắc việc có tùy chọn; email trước, Zalo OA khi có nhu cầu và tài khoản tích hợp phù hợp | Phụ huynh chỉ xem học viên được liên kết; có quy trình thu hồi quyền; thông báo đúng người, đúng thời điểm, không gửi trùng; quy định lưu/xóa dữ liệu và xử lý yêu cầu được rà soát chuyên môn trước vận hành |
| 8 — Tuyển sinh, báo cáo và pilot trả phí | P1 | CRM tối giản: quan tâm → học thử → ghi danh → tái đăng ký; báo cáo chuyên cần, nộp bài, tiến bộ, công nợ; onboarding trung tâm; gói dịch vụ và hỗ trợ; pilot 2–3 trung tâm | Có định nghĩa chỉ số, dữ liệu đối soát và nhật ký phản hồi; đo chuyển đổi, sử dụng hằng tuần, thời gian vận hành, lỗi và chi phí mỗi trung tâm; khách hàng xác nhận giá trị trước khi mở rộng |
| 9 — Mở rộng có bằng chứng | P2 | Tự phục vụ mở trung tâm, quota/gói thuê bao, chi nhánh nâng cao; chứng nhận khi cần; SSO/API; tối ưu lưu trữ/video; AI hỗ trợ soạn bài/câu hỏi có giáo viên duyệt | Chỉ chọn việc có nhu cầu pilot và ngân sách; AI có kiểm soát dữ liệu, chi phí và chất lượng; tính năng mới không làm suy giảm SLO; thiết kế mở rộng dựa trên số đo thực |

## Dependency và ranh giới phạm vi

- Phase 0 bắt đầu trước; phỏng vấn có thể song song với xử lý P0. Phase 1 → 2 → 3 tạo nền đủ điều kiện pilot dữ liệu thật.
- Quyết định cách triển khai/cách ly ở phase 4 phải có trước thiết kế học phí và phụ huynh. Nếu pilot mỗi trung tâm một deployment, có thể trì hoãn SaaS nhiều tenant; vẫn cần phân quyền nội bộ và kiểm tra file/export.
- Phase 5 tập trung hoàn thiện nghiệp vụ đang có. Không tạo thêm hệ lịch, kỳ thi hoặc khóa học thứ hai.
- Phase 6 ưu tiên sổ học phí trung tâm, không triển khai chia tiền marketplace. Biên nhận nội bộ và hóa đơn điện tử là hai phạm vi riêng; xác nhận nhu cầu và yêu cầu nghiệp vụ trước tích hợp.
- Phase 7 có thể chạy sớm hơn học phí nếu đa số khách pilot dạy trẻ em. Người học trưởng thành không bắt buộc thêm tài khoản phụ huynh.
- Phần CRM của phase 8 có thể thử thủ công từ phase 0; chỉ xây sau khi xác nhận luồng tuyển sinh. Chưa cần CRM tổng quát.
- Giữ kiến trúc package hiện tại trong giai đoạn đầu. Chưa có số đo để biện minh cho tách microservice, xây app native đầy đủ hoặc mở rộng hạ tầng lớn.
- Không bật deploy production hoặc tích hợp dịch vụ trả phí chỉ từ bản roadmap này. Cần môi trường, tài khoản và phạm vi triển khai cụ thể khi đến công việc tương ứng.

## Mục tiêu ổn định cần chốt cho pilot

Các mức sau là **mục tiêu đề xuất**, chưa phải kết quả đo hoặc SLA cam kết:

- Availability 99,5%/tháng cho pilot, theo phép đo bên ngoài; quy định rõ thời gian bảo trì. Điều chỉnh theo chi phí và yêu cầu khách hàng trước hợp đồng.
- Backup có RPO không quá 24 giờ và RTO không quá 4 giờ ở pilot. Nếu khách không chấp nhận mất dữ liệu một ngày, chốt RPO chặt hơn và triển khai cơ chế database tương ứng trước vận hành.
- Với endpoint học tập thông thường: p95 dưới 1 giây và tỷ lệ lỗi HTTP 5xx dưới 1% ở tải mục tiêu, không tính stream video vào cùng phép đo. Đo riêng thao tác ghi bài và truy vấn báo cáo.
- Chọn tải theo số học viên đồng thời của pilot, chạy thêm kịch bản tăng đột biến và soak test. Script signaling hiện có không chứng minh năng lực thi hoặc chất lượng audio/video.
- Nếu tự vận hành live: đo tỷ lệ vào phòng thành công, reconnect, độ trễ media, packet loss, TURN/SFU và chi phí recording. Dùng provider ngoài làm phương án pilot nếu tự vận hành chưa đạt.
- Điểm chặn phát hành: mất dữ liệu đã xác nhận lưu, truy cập chéo người học/trung tâm, ghi nhận học phí sai, không restore được và lỗi P0 chưa xử lý. Mục tiêu hiệu năng không thay thế tính đúng của dữ liệu.

## Backlog bắt đầu ngay

- [ ] P0-01: Tạo baseline mới cho lint, test và audit; ghi rõ phiên bản, commit, ngày chạy và giới hạn.
- [ ] P0-02: Lập danh sách advisory hiện tại, xử lý theo nhóm dependency và chạy hồi quy phù hợp.
- [ ] P0-03: Thiết kế Compose production và migration/release tương thích entrypoint; kiểm chứng APP_KEY, worker, scheduler, Reverb, upload và port exposure.
- [ ] P0-04: Gắn phát hành với đúng commit CI đạt; deploy SHA/digest và kiểm tra rollback.
- [ ] P0-05: Kiểm kê dữ liệu/file phải backup; diễn tập restore toàn hệ thống và đo RPO/RTO.
- [ ] P0-06: Tạo test tích hợp MySQL/Redis cách ly và E2E tối thiểu cho học/thi/nộp/chấm bài, không nới guard database test hiện tại.
- [ ] DISC-01: Phỏng vấn nhóm pilot; xác nhận mô hình thu học phí, nhu cầu phụ huynh, quy mô đồng thời và phương án tách trung tâm.

Đầu ra sau nhóm việc đầu tiên: báo cáo có bằng chứng để quyết định đủ điều kiện chạy pilot hay cần tiếp tục ổn định. Chỉ ước lượng lịch và nhân lực chi tiết sau baseline, vì hiện chưa xác nhận môi trường triển khai và năng lực đội phát triển.
