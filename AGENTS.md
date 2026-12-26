# Miz

- PHP 8.3, SQLite.
- Chỉ commit hoặc push khi người dùng yêu cầu rõ ràng.

## Chạy lệnh shell trong PHP

- Gọi trực tiếp `exec()` tại nơi xử lý tác vụ. Không tạo hàm hay phương thức chỉ để bọc lệnh shell.
- Dùng `$cmd` cho câu lệnh, `$cmd_out` cho mảng các dòng kết quả và `$cmd_code` cho mã thoát.
- Đặt lại `$cmd_out = []` trước mỗi lần gọi vì `exec()` nối thêm vào mảng có sẵn.
- Dùng `escapeshellarg()` cho từng đối số động. Gộp stderr vào stdout bằng `2>&1` khi cần thu lỗi.
- Kiểm tra mã thoát theo từng lệnh. Ví dụ, acme.sh trả về 2 khi chưa đến hạn gia hạn.
- Dùng `proc_open()` khi cần đọc output theo thời gian thực như trong `panel/cmd.php`.

```php
$cmd = 'apachectl configtest';
$cmd_out = [];
exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
if ($cmd_code !== 0) {
    echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
    return false;
}
```
