# miz

*cập nhật: 01/01/2027*

## Môi trường runtime

- Ubuntu 26.04 LTS
- HAProxy 3.2.x
- Apache 2.4.66
- MariaDB 11.8.x
- PHP 8.3.x (DEB.SURY.ORG)
- vsftpd 3.0.5
- Fail2ban 1.1.0
- GoAccess 1.9.4
- SQLite 3.46.1
- OpenSSL 3.5.5

## Quy định chung

- Chỉ hỗ trợ Ubuntu 26.04 LTS, không cần fallback.
- Miz chạy bằng root (UID 0); website chạy bằng user `www`.
- PHP mặc định 8.3, SQLite.
- Không tự động commit, push hoặc tạo PR. Chỉ thực hiện khi người dùng yêu cầu hoặc cho phép rõ ràng.

## Xử lý lỗi trong PHP

- Không dùng `throw` hoặc `try ... catch`. Để PHP xử lý ngoại lệ do các hàm native phát sinh.
- Dùng `PDO::ERRMODE_SILENT` cho kết nối SQLite trong `miz.php` và gọi truy vấn trực tiếp. Chỉ kiểm tra kết quả khi cần cho nghiệp vụ. `fetchAll()` trả về `[]` khi không có bản ghi.
- Khi xử lý dữ liệu lớn, dùng `while` + `fetch()` thay vì `fetchAll()`.
- Trong CLI và service, chỉ dùng `echo` để in thông báo và lỗi, không dùng `error_log()`. Nếu lệnh không thể tiếp tục, in lỗi rồi `exit(1)`.
- Hàm dùng chung trả về trạng thái hoặc thông báo lỗi để nơi gọi quyết định có dừng hay không. Chỉ in mỗi lỗi một lần.
- Trong service, khi một tác vụ trả về lỗi, báo lỗi, cập nhật cờ lỗi nếu có rồi tiếp tục các tác vụ độc lập. Chỉ `exit(1)` khi cả service không thể chạy tiếp.
- Giữ `try ... finally` khi cần dọn file tạm hoặc khôi phục `umask`. Hoàn tất dọn dẹp trước khi `exit`.

## Chạy lệnh shell trong PHP

- Gọi trực tiếp `exec()` tại nơi xử lý tác vụ. Không tạo hàm hay phương thức chỉ để bọc lệnh shell.
- Dùng `$cmd` cho câu lệnh, `$cmd_out` cho mảng các dòng kết quả và `$cmd_code` cho mã thoát.
- Đặt lại `$cmd_out = []` trước mỗi lần gọi vì `exec()` nối thêm vào mảng có sẵn.
- Dùng `escapeshellarg()` cho từng đối số động. Gộp stderr vào stdout bằng `2>&1` khi cần thu lỗi.
- Kiểm tra mã thoát theo từng lệnh. Ví dụ, acme.sh trả về 2 khi chưa đến hạn gia hạn.
- Dùng `proc_open()` khi cần đọc output theo thời gian thực như trong `panel/cmd.php`.

Ví dụ dưới đây dừng lệnh CLI nếu cấu hình Apache không hợp lệ.

```php
$cmd = 'apachectl configtest';
$cmd_out = [];
exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
if ($cmd_code !== 0) {
    echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
    exit(1);
}
```
