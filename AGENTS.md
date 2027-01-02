# miz

*cập nhật 01/01/2027*

## Môi trường runtime

- Ubuntu 26.04 LTS
- HAProxy 3.2.x
- Apache 2.4.66
- MariaDB 11.8.x
- [PHP 8.3.x](https://deb.sury.org/)
- vsftpd 3.0.5
- Fail2ban 1.1.0
- nftables 1.1.6
- GoAccess 1.9.4
- SQLite 3.46.1
- OpenSSL 3.5.5
- [acme.sh 3.1.x](https://github.com/acmesh-official/acme.sh/releases/latest)

## Quy định chung

- Chỉ hỗ trợ Ubuntu 26.04 LTS. Không thêm nhánh xử lý cho phiên bản Ubuntu hoặc bản phân phối khác.
- Panel và service của miz chạy bằng `root` (UID 0). PHP của website chạy bằng `www`.
- Miz dùng PHP 8.3 mặc định. Mỗi website có thể dùng phiên bản PHP-FPM riêng.
- SQLite lưu dữ liệu quản lý của miz. MariaDB phục vụ các website.
- Chỉ thay đổi phần cần thiết cho yêu cầu hiện tại. Không tự ý sửa, tối ưu hoặc định dạng lại phần không liên quan.
- Khi người dùng chỉ yêu cầu rà soát, đề xuất hoặc lập kế hoạch, giữ nguyên mã nguồn.
- Chỉ commit, push, tạo PR hoặc merge khi người dùng yêu cầu hoặc cho phép rõ ràng.
- Chỉ bổ sung quy ước áp dụng ở nhiều nơi hoặc ảnh hưởng toàn hệ thống. Đặt các quy ước riêng cần thiết ở cuối tài liệu.
- Ưu tiên dùng lại hàm có sẵn. Tách hàm dùng chung khi nhiều nơi cần cùng một cách xử lý.
- Kiểm tra dữ liệu đầu vào trước khi sử dụng. Không ghi mật khẩu, khóa riêng hoặc thông tin xác thực vào thông báo lỗi và nhật ký.
- Dùng 4 dấu cách cho mỗi cấp thụt lề trong HTML, CSS và JavaScript.

## Code PHP

- Viết mã theo PSR-12.
- Khi xuất dữ liệu động ra HTML, dùng `e()` cho nội dung văn bản và giá trị thuộc tính có dấu nháy.
- Không dùng `http_response_code()` trừ khi có yêu cầu rõ ràng.

## Code PHP - Xử lý lỗi

- Không dùng `throw`. Chỉ dùng `try ... catch` khi bắt buộc phải xử lý ngoại lệ, ví dụ khi khởi tạo kết nối PDO. Các trường hợp còn lại để PHP tự xử lý ngoại lệ.
- Hàm dùng chung trả về trạng thái hoặc thông báo lỗi. Nơi gọi quyết định cách báo lỗi và có tiếp tục hay không. Chỉ báo mỗi lỗi một lần.
- Trong CLI và service, chỉ dùng `echo` để in thông báo và lỗi. Không dùng `error_log()`.
- Nếu lệnh CLI không thể tiếp tục, in lỗi rồi `exit(1)`.
- Nếu một tác vụ trong service thất bại, báo lỗi, cập nhật cờ lỗi nếu có và tiếp tục các tác vụ độc lập. Chỉ `exit(1)` khi cả service không thể tiếp tục.
- Dùng `try ... finally` khi cần dọn tài nguyên hoặc khôi phục trạng thái. Chỉ gọi `exit` sau khi hoàn tất dọn dẹp.

## Code PHP - PDO

- Dùng `PDO::ERRMODE_SILENT`. Gọi trực tiếp các phương thức của PDO.
- Dùng `prepare()` và `execute()` cho truy vấn có giá trị động.
- Kiểm tra kết quả khi bước tiếp theo phụ thuộc vào truy vấn, đặc biệt trước khi báo thành công hoặc yêu cầu áp dụng thay đổi.
- Phân biệt truy vấn thất bại với truy vấn thành công nhưng không có bản ghi.
- Không dùng `fetchAll()` trong bất kỳ trường hợp nào.
- Dùng `fetchColumn()` để lấy một giá trị và `fetch()` để lấy một bản ghi. Khi duyệt nhiều bản ghi, dùng vòng lặp `while` kết hợp với `fetch()`.

## Code PHP - Thực thi lệnh shell

- Gọi trực tiếp `exec()` tại nơi xử lý. Không tạo hàm hoặc phương thức chỉ để bọc lệnh shell.
- Dùng `proc_open()` khi cần đọc kết quả theo thời gian thực.
- Dùng `escapeshellarg()` cho từng đối số động. Thêm `2>&1` khi cần thu cả stderr.
- Kiểm tra mã thoát theo quy ước của từng lệnh.
- Dùng `$cmd` cho câu lệnh, `$cmd_out` cho mảng các dòng kết quả và `$cmd_code` cho mã thoát.
- Đặt lại `$cmd_out = []` trước mỗi lần gọi `exec()` vì hàm này nối kết quả vào mảng có sẵn.

## Code Shell

- Dùng cú pháp phù hợp với trình thông dịch khai báo ở dòng shebang. Không dùng cú pháp riêng của Bash trong script `sh`.
- Khi truyền giá trị của biến làm một đối số, đặt biến trong dấu nháy kép.
- Nếu chương trình khác đọc kết quả từ stdout, chỉ ghi dữ liệu cần trả về vào stdout. Gửi thông báo và lỗi sang stderr.
- Khi một lệnh thất bại, dừng các bước phụ thuộc vào lệnh đó. Trả mã thoát khác `0` nếu script không hoàn thành nhiệm vụ.
- Hạn chế sử dụng lệnh `install` của hệ thống. Ưu tiên dùng `mkdir`, `cp`, `chmod`, `chown` để tạo thư mục, sao chép file và thiết lập quyền truy cập, quyền sở hữu.

## Code Bash

- Dùng `#!/usr/bin/env bash` cho script Bash chạy trực tiếp.
- Dùng `local` cho biến chỉ sử dụng bên trong hàm.
- Khi tạo danh sách đối số động, dùng mảng và truyền bằng `"${args[@]}"` để giữ nguyên từng đối số.
