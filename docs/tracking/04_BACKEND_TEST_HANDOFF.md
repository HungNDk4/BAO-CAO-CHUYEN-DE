# Bàn giao kiểm thử backend — Maison P&H

**Cập nhật 03/12/2026.** Đặt lịch thử mùi, quản lý lịch ở admin và gói quà tính phí đã được gỡ. Những kết quả liên quan bên dưới là lịch sử kiểm thử ngày 02/12. Khi test bản hiện tại, hãy kiểm tra các URL cũ trả 404, giỏ hàng không còn phí gói quà và chức năng thay thế danh mục qua MaisonCategoryReplacementTest. Voucher và quà tặng kèm theo giá trị đơn vẫn là quyền lợi riêng.


## Mục tiêu và điểm vào

Repo Bagisto/Laravel. Chạy từ thư mục có `artisan`, `phpunit.xml` và `vendor/bin/pest`. Cấu hình suite nằm trong `phpunit.xml`; `tests/Pest.php` ghép thư mục với lớp test của package. “Chạy toàn bộ” ở đây là chạy mọi suite đăng ký, rồi kiểm tra riêng các tích hợp mà test dùng mock. Một bài Pest xanh với Mail fake chỉ xác nhận ứng dụng yêu cầu gửi thư.

## Tạo môi trường chạy lại trên Windows/Laragon

1. Chuẩn bị một bản sao **cả code đang làm dở** và dependency PHP tương ứng. Đặt trong thư mục riêng. Tạo storage riêng có framework/views, framework/cache/data, framework/sessions, logs; sao chép marker storage/installed và các ảnh/font mẫu cần cho test giao diện. Liên kết public/storage **của bản sao** tới storage/app/public **của bản sao**. Không dùng chung cache, symlink hoặc thư mục runtime của shop.
2. Tạo database MySQL mới, ví dụ `maison_backend_test_YYYYMMDD`. Dùng bản sao nhất quán của DB Maison có migrations hiện hành, VI/EN, channel, sản phẩm, đơn hàng và các bảng tùy chỉnh. Nếu dùng mockdata/database_vi_2.sql, kiểm tra các lệnh USE/CREATE DATABASE rồi nhập và chạy migrations còn thiếu **trong DB thử**. Dùng tài khoản MySQL chỉ có quyền trên DB thử khi chạy lại.
3. Trong .env của bản sao, đặt APP_ENV=testing, APP_KEY riêng, DB_CONNECTION=mysql, DB_DATABASE và thông tin đăng nhập của DB thử, MAIL_MAILER=array, QUEUE_CONNECTION=sync, CACHE_STORE=array, SESSION_DRIVER=array. Không sao chép khóa SePay, OAuth hoặc mật khẩu SMTP thật. Dùng hostname ứng dụng tương thích cấu hình channel. Ép cả hai biến DB và mail ở PowerShell nếu máy có biến môi trường ghi đè.
4. Từ thư mục bản sao chạy các lệnh dưới. Lệnh kiểm tra kết nối phải in đúng **tên DB thử thực tế** trước khi chạy Pest. Nếu sai, dừng và sửa cấu hình.

```powershell
php artisan config:clear
php artisan tinker --execute="dump(app()->environment(), DB::connection()->getDatabaseName(), config('mail.default'));"
php artisan migrate:status
php vendor/bin/pest --list-suites
php vendor/bin/pest --colors=never *> backend-test.log
$LASTEXITCODE
Get-Content backend-test.log -Tail 12
```

Chạy riêng một lỗi bằng đường dẫn in trong log và `--filter "tên bài"`. So sánh với cùng bài trên commit trước bằng một DB thử mới có cùng dữ liệu. Giữ log tại máy vì có thể chứa email, SQL, HTML và dữ liệu đơn hàng.

## Phạm vi của 17 suite

- **Admin Feature** — đăng nhập, quyền, catalog, khách hàng, cấu hình, chỉnh theme, đơn hàng, hóa đơn, giao hàng, trả tiền và dashboard.
- **Core Unit, Customer Unit, DataGrid Unit** — nền tảng, logic khách hàng và hành vi lưới dữ liệu.
- **EUWithdrawal Feature, Installer Feature** — yêu cầu rút khỏi đơn và điều kiện truy cập bộ cài.
- **FPC Unit + Feature** — cache trang, điều kiện bỏ qua cache và làm mới nội dung.
- **PayGlocal, PayU, Razorpay, Stripe** — mỗi package có cả Unit và Feature; các bài cục bộ có thể giả lập cổng.
- **Shop Feature** — tìm kiếm/catalog, đăng ký/đăng nhập, API cửa hàng, giỏ hàng, thuế, checkout, tài khoản, hình ảnh. Các bài tùy chỉnh gồm `MaisonAtelierTest.php`, `MaisonBenefitsTest.php`, `SepayWebhookTest.php` ở packages/Webkul/Shop/tests/Feature.

## Kiểm tra tích hợp theo nghiệp vụ

| Luồng | Cách thử và tiêu chí đạt |
| --- | --- |
| SePay → hóa đơn → email | Dùng DB thử và Mailpit 127.0.0.1:1025, xem tại localhost:8025. Bật cấu hình gửi hóa đơn khách ở Admin. Dùng đơn pending moneytransfer còn số lượng xuất hóa đơn, địa chỉ email thử duy nhất. Gửi thông báo ORDER_PAID đến route shop.webhooks.sepay với X-Secret-Key **của môi trường thử**, mã đơn, số tiền đủ, order_status CAPTURED và transaction_status APPROVED. Phản hồi processed; kiểm tra đúng đơn, một giao dịch, một hóa đơn, một thư đúng người nhận. Mở phần đính kèm application/pdf, đối chiếu mã đơn, giá, số lượng, tổng tiền và chữ Việt. Gửi lại cùng payload: already_processed, số chứng từ và số thư không tăng. Lặp lại với khóa sai, đơn sai và thiếu tiền; đối chiếu DB trước/sau. |
| Thời điểm gửi | Theo app/Services/SepayPaymentService.php → InvoiceRepository → sự kiện sales.invoice.save.after → Webkul/Shop/Listeners/Invoice → InvoicedNotification. Thư được xếp gửi sau commit khi tạo hóa đơn. Với COD hoặc luồng chỉ đặt đơn, kiểm tra riêng lúc phát hành hóa đơn. Nếu queue khác sync, chạy worker của DB thử và xem failed_jobs. Cờ email_sent phản ánh việc ứng dụng giao thư cho cơ chế gửi. Kiểm tra Mailpit hoặc log vận chuyển để biết kết quả tiếp theo. |
| Hóa đơn và tiền | In cùng hóa đơn từ Admin và tài khoản khách; so sánh PDF đính kèm. Kiểm tra VI/EN, ₫, SKU dài, nhiều trang, thuế/giảm giá/phí vận chuyển, đơn một phần và gói quà 65.000/120.000 ₫ nếu đơn có sử dụng. Khách khác không được tải hóa đơn của đơn này. |
| Danh mục và cá nhân hóa | Kiểm tra SKU theo channel, locale, trạng thái bán và khả năng hiển thị; thêm/gỡ quan hệ category rồi so sánh API, DB và tủ sản phẩm. Wizard Mùa → Dịp → Cảm giác → Nốt dùng catalog từ server; phần suy ra tag và lọc đang chạy ở trình duyệt. Test Playwright riêng cho quay lại, bỏ qua, lưu gu, tổ hợp hết kết quả, mobile và VI/EN. |
| Tồn kho, đơn và admin | Hai lượt mua đồng thời trên tồn cuối; đơn hủy/hoàn tiền phải nhả tồn và mã ưu đãi đúng một lần. Kiểm tra bảy tab trạng thái và quyền đổi trạng thái; tra cứu đúng mã + email và trường hợp không khớp. |
| Thành viên, lịch hẹn, quà | Đối chiếu quyền lợi hạng và lịch sử sử dụng voucher, lịch trùng, hết chỗ, hủy/đặt lại. Kiểm tra quyền xem của admin và khách. Lựa chọn gói quà, lời thiệp phải được lưu đúng giỏ/đơn và tổng tiền phía server. |
| OAuth, quên mật khẩu, dịch vụ thật | Đăng nhập Google bằng tài khoản QA trên domain callback đã đăng ký; kiểm tra lỗi hủy/không cấp quyền. Đăng ký, reset mật khẩu qua Mailpit. Thử thanh toán SePay Sandbox thật và email đến hộp thư QA ngoài máy trong lượt riêng có thông tin truy cập. |

Các hàng trên mô tả phạm vi bàn giao; bằng chứng thực tế của phiên này ghi ở phần kết quả bên dưới.

## Kết quả đã kiểm tra ngày 02/12/2026

- Nhánh feature/maison-ph-ui, gồm các thay đổi cục bộ. Full run dùng bản sao source và MySQL từ bagisto_db, mail dạng array, queue sync. Bản sao dùng .env.example với biến ghi đè và storage riêng; không sao chép toàn bộ media production. Tổng cộng **1.845 bài, 1.118 đạt, 727 lỗi, 3.348 assertions, 699,17 giây**. Trong khi suite chạy, phần hóa đơn được hoàn thiện; có chạy lại nhóm liên quan trên phiên bản cuối.
- Phân bố bài lỗi: Admin 193, Shop 465, FPC 16, PayGlocal 26, PayU 4, Razorpay 2, Stripe 21.
- **688/727** dừng cùng dòng vendor/bagisto/laravel-datafaker/src/Helpers/Product.php:594. Helper lập tổ hợp từ hai thuộc tính mặc định color và size; truy vấn trên catalog Maison không có hai mã đó. Với AI tiếp quản: chuẩn bị fixture color/size có options trong **DB test riêng** để chạy suite mặc định rồi chạy lại trên DB nghiệp vụ Maison. Không sửa vendor hoặc thêm thuộc tính vào catalog đang bán chỉ để làm xanh test.
- **11/727** dừng tại PayGlocalPaymentTest.php:27 khi OpenSSL xuất khóa. Kiểm tra cấu hình openssl.cnf cho PHP CLI trên máy chạy rồi chạy lại riêng PayGlocal. **28** lỗi còn lại gồm kỳ vọng HTML/footer/preview, validation, dữ liệu và ràng buộc khóa ngoại; đối chiếu từng case trước khi kết luận lỗi nghiệp vụ.
- Chạy lại bốn file InvoiceTest, SepayWebhookTest, MaisonAtelierTest, MaisonBenefitsTest: **24 đạt, 7 lỗi**. Bảy lỗi thuộc Admin InvoiceTest, dừng ở helper tạo sản phẩm nói trên. Ba file Shop đạt toàn bộ.
- Kiểm tra ngoài Pest trên bản sao DB khác, dùng ứng dụng hiện tại và SMTP Mailpit: gửi callback giả lập vào route thật với khóa QA cho đơn VND 127, lần đầu HTTP 200 / processed, lần hai HTTP 200 / already_processed. Có đúng một hóa đơn cho đơn, một thư ở địa chỉ thử, tiêu đề “Xác nhận hóa đơn mới”, đính kèm invoice-115.pdf (909.351 byte). Đã mở bản render A4, thấy logo Maison P&H, chữ Việt, sản phẩm và tổng 3.450.000 ₫. Với lượt thử trước đó, sau khi đặt các cờ gửi về 0 trong DB thử, chỉ một hóa đơn được đánh dấu. Đây là kiểm tra local; chưa thực hiện giao dịch từ cổng SePay thật hay xác nhận nhận thư ở Gmail.
- Playwright trên Chrome: ở bản VI desktop và EN mobile, đi từ chọn mùa bất kỳ → hẹn hò → quyến rũ → chọn nốt → xem kết quả; mỗi lần có kết quả 1/103 chai với nốt đã chọn. Kiểm tra có 8 dịp, 9 cảm giác và thanh cuộn dạng mảnh. Shop build, Pint các file PHP thay đổi và kiểm tra đồng bộ bản dịch đạt.
- Log trên máy chạy: %TEMP%/maison-backend-f1a92988/backend-test.log và targeted-test.log. Cần lưu riêng khi chuyển máy nếu muốn xem chi tiết; hướng dẫn này đủ để chạy lại.
