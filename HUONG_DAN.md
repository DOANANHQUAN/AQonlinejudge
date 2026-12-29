# Hướng dẫn cài đặt

## 1. Cấu trúc thư mục

```
chambai/                      <- chép thư mục này vào C:\xampp\htdocs\
├── config.php                Cấu hình: thư mục nộp, cách đặt tên file, nguồn điểm
├── index.php                 Trang chủ: chuyên đề, form nộp file, các bài đã nộp
├── problem.php               Chuyển link cũ về trang chủ
├── upload.php                Thêm file chuyên đề trên web (chỉ quản trị viên)
├── scoreboard.php            Bảng xếp hạng
├── log.php                   Xem log chấm khi bấm vào điểm
├── login.php, logout.php     Đăng nhập, đăng xuất
├── includes/                 Các hàm dùng chung, phần đầu và cuối trang
├── assets/                   Giao diện (CSS, JavaScript)
├── chuyen-de/                Mỗi file .html, .pdf là một chuyên đề trên trang chủ
├── data/
│   ├── users.json            Tài khoản (mật khẩu để nguyên, sửa bằng Notepad)
│   ├── sample_scores.csv     Mẫu file điểm CSV
│   └── history/              Bản lưu mọi bài đã nộp
└── submissions/              THƯ MỤC NỘP BÀI, trỏ Themis vào đây
    └── Logs/                 Kết quả do Themis ghi ra

themis_ky_thi_mau/            <- để ở nơi khác, ví dụ D:\themis_ky_thi_mau
├── Contestants/              Thí sinh hs01 đến hs04
└── Tasks/                    BAI1 đến BAI8, mỗi bài 10 test
```

## 2. Chạy web bằng XAMPP

1. Chép thư mục `chambai` vào `C:\xampp\htdocs\`.
2. Mở XAMPP Control Panel, bấm **Start** ở dòng **Apache**. Không cần bật MySQL.
3. Mở trình duyệt, vào `http://localhost/chambai/`.
4. Đăng nhập thử: `hs01`, mật khẩu `123456`.

Máy khác trong cùng mạng vào bằng `http://ĐỊA-CHỈ-IP-MÁY-CHỦ/chambai/`. Xem IP bằng lệnh `ipconfig`. Nếu không vào được, hãy cho phép Apache qua Windows Firewall.

## 3. Kết nối với Themis

1. Mở Themis, nhấn **F2** và chọn thư mục `Tasks` của kỳ thi (để thử: `themis_ky_thi_mau\Tasks`).
2. Nhấn **F3** và chọn thư mục `Contestants` (để thử: `themis_ky_thi_mau\Contestants`).
3. Nhấn **F11**, ở ô **Thư mục nộp bài trực tuyến** chọn `C:\xampp\htdocs\chambai\submissions`, rồi bấm **Ghi nhận**.
4. Vào menu **Chấm bài**, chọn **Quét thư mục nộp bài trực tuyến**.
5. Đăng nhập, nộp file `BAI1.cpp` ở trang chủ. Web lấy tên file làm mã bài và chuyển cho Themis. Themis chấm xong sẽ ghi file vào `submissions\Logs`, và web tự đọc điểm.

Thí sinh chưa có trong danh sách sẽ được Themis tự thêm khi có bài nộp hợp lệ. Nếu mã bài không có trong `Tasks`, Themis bỏ qua bài nộp đó. Nạp lại bằng F2 hoặc F3 sẽ xoá bảng điểm trong Themis; muốn cập nhật thì dùng F4 (bài thi) và F5 (thí sinh).

Ba mục sau phải khớp nhau:

| Trên web | Trong Themis |
|---|---|
| `username` trong `users.json` | Tên thí sinh (thư mục con của `Contestants`) |
| Tên file thí sinh nộp, ví dụ `BAI1.cpp` | Tên bài (thư mục con của `Tasks`) |
| `SUBMISSIONS_DIR` trong `config.php` | Thư mục nộp bài trực tuyến |

Đề mẫu yêu cầu đọc `BAI1.INP` và ghi `BAI1.OUT`. Bài nộp dùng bàn phím và màn hình chỉ chấm được nếu bạn đặt lại phần vào/ra của bài đó trong Themis.

## 4. Trước khi dùng thật

- Sửa tài khoản trong `data\users.json`. Giữa các mục phải có dấu phẩy, sau mục cuối thì không. Nếu gõ sai, web sẽ báo lỗi.
- Sửa chuyên đề và đề bài trong thư mục `chuyen-de` (xem mục 5).
- Khi sang kỳ thi mới, xoá các file trong `submissions\Logs` và `data\history` để bảng xếp hạng trống lại.

## 5. Thêm, sửa, xoá chuyên đề

Trang chủ tự tạo thẻ cho mọi file `.html` và `.pdf` trong thư mục `chuyen-de`. Bấm vào thẻ sẽ mở thẳng file đó.

- **Thêm trên web:** đăng nhập bằng tài khoản quản trị (mẫu: `admin` / `123456`), bấm **Thêm file** trên menu. Có thể tải nhiều file cùng lúc, kèm cả PDF, Word, ảnh.
- **Thêm thủ công:** chép `_mau.html` thành tên mới, ví dụ `05-sap-xep.html`, rồi sửa nội dung bằng Notepad.
- **Thêm bằng PDF:** chép thẳng file PDF vào thư mục, không cần sửa gì thêm. Tên thẻ lấy theo tên file.
- **Sửa:** mở file bằng Notepad, sửa, lưu lại (mã UTF-8) rồi bấm F5.
- **Xoá:** xoá file. Muốn tạm ẩn thì thêm dấu `_` vào đầu tên file.
- **Đổi thứ tự:** đổi số ở đầu tên file.

### Khai báo mã bài trong tên file PDF

Ghi mã bài trong dấu ngoặc vuông ở tên file, cách nhau bằng dấu phẩy:

`05-Sắp xếp [BAI9, BAI10].pdf`

Thẻ trên trang chủ sẽ có tên "Sắp xếp", và thẻ ghi có 2 bài tập. Không ghi mã bài thì thí sinh vẫn nộp được. Bảng xếp hạng chỉ hiện cột của bài đã có người nộp.

PDF chỉ dùng làm file đính kèm thì thêm dấu `_` vào đầu tên để không hiện thành thẻ, ví dụ `_de-bai.pdf`.

### Tài khoản quản trị và file HTML

Tài khoản quản trị là tài khoản có thêm `"admin": true` trong `data\users.json`:

```json
{ "username": "admin", "password": "123456", "name": "Anh Quân", "admin": true },
```

File đính kèm nằm cùng thư mục `chuyen-de`, nên trong file HTML chỉ cần ghi tên file: `<a href="_de-bai.pdf">Tải đề</a>`.

Bạn cũng có thể chép vào một file HTML có sẵn. Trang chủ đọc bốn dòng sau trong phần `<head>`:

```html
<title>Mảng 1 chiều</title>
<meta name="description" content="Mô tả ngắn trên thẻ">
<meta name="ky-hieu" content="[ ]">
<meta name="bai-tap" content="BAI1: Tổng dãy số; BAI2: Phần tử lớn nhất">
```

Dòng `bai-tap` khai báo mã và tên các bài trong chuyên đề: mỗi bài viết `MÃ: Tên bài`, cách nhau bằng dấu chấm phẩy. Có thể bỏ dòng này.

Muốn đặt nút nộp bài trong file, dùng link `../index.php#submit`.

## 6. Tên file nộp và nguồn điểm

Sửa trong file `config.php`:

- `SUBMISSION_FORMAT`: mặc định tạo tên dạng `1766845200123[hs01][BAI1].cpp`.
- `SCORE_MODE`: `'last'` lấy điểm lần nộp mới nhất, `'max'` lấy điểm cao nhất.
- `SCORE_SOURCE`: `'logs'` đọc log Themis, `'csv'` đọc file CSV theo mẫu `data\sample_scores.csv`.

## 7. Khi gặp lỗi

| Hiện tượng | Cách xử lý |
|---|---|
| Bài mãi ở trạng thái "Chờ chấm" | Kiểm tra Themis đã bật chấm trực tuyến, đúng thư mục, đúng tên thí sinh, và tên file nộp trùng với tên bài |
| Thí sinh không hiện trong Themis | Làm lại các bước F2, F3, F11 và Quét thư mục ở mục 3 |
| Báo không ghi được vào thư mục | Kiểm tra quyền ghi của thư mục `chambai` |
| Apache không khởi động | Cổng 80 đang bị phần mềm khác dùng; đổi cổng trong `httpd.conf` |
| Bài Python không chấm được | Cài Python và khai báo trình dịch Python trong Themis |
