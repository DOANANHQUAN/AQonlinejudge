<?php
/* =====================================================================
 *  FILE CẤU HÌNH - mọi thứ cần chỉnh đều nằm ở đây.
 *  Sửa bằng Notepad / Notepad++, lưu lại (mã UTF-8) rồi bấm F5 trên web.
 * ===================================================================== */

// Tiêu đề hiển thị ở đầu trang
define('SITE_TITLE', 'Hệ thống chấm bài trực tuyến của Anh Quân');

// ---------------------------------------------------------------------
// 1. THƯ MỤC NỘP BÀI
//    Phải TRÙNG với ô "Thư mục nộp bài trực tuyến" trong Themis.
//    Muốn dùng thư mục khác thì ghi đường dẫn đầy đủ, dùng dấu /
//    Ví dụ: define('SUBMISSIONS_DIR', 'D:/ChamBai/submissions');
// ---------------------------------------------------------------------
define('SUBMISSIONS_DIR', __DIR__ . '/submissions');

// Themis tự ghi kết quả vào thư mục con "Logs" của thư mục nộp bài
define('LOGS_DIR', SUBMISSIONS_DIR . '/Logs');

// ---------------------------------------------------------------------
// 2. QUY TẮC ĐẶT TÊN FILE NỘP
//    {time}    : thời điểm nộp (mili giây), để các lần nộp không đè nhau
//    {user}    : tên đăng nhập  (= tên thí sinh trong Themis)
//    {problem} : mã bài         (= tên bài trong Themis)
//    {ext}     : đuôi file      (cpp, py, pas)
//
//    Mặc định tạo ra:  1766845200123[hs01][BAI1].cpp
//    Đây là dạng Themis nhận khi chấm trực tuyến: phần trước dấu [ đầu
//    tiên là tuỳ ý, sau đó là [thí sinh][bài].
//
//    Một số dạng khác nếu bạn cần:
//      '[{user}][{problem}].{ext}'    ->  [hs01][BAI1].cpp
//      '{user}_{problem}.{ext}'       ->  hs01_BAI1.cpp
//      '{problem}_{user}.{ext}'       ->  BAI1_hs01.cpp
// ---------------------------------------------------------------------
define('SUBMISSION_FORMAT', '{time}[{user}][{problem}].{ext}');

// ---------------------------------------------------------------------
// 3. NGUỒN ĐIỂM CHO BẢNG XẾP HẠNG
//    'logs' : đọc trực tiếp các file .log của Themis (khuyên dùng, tự động)
//    'csv'  : đọc từ một file CSV (xem mẫu data/sample_scores.csv)
// ---------------------------------------------------------------------
define('SCORE_SOURCE', 'logs');
define('SCORE_CSV_FILE', __DIR__ . '/data/sample_scores.csv');

// Một bài nộp nhiều lần thì tính điểm lần nào?
//    'last' : lần nộp mới nhất       'max' : lần cao điểm nhất
define('SCORE_MODE', 'last');

// ---------------------------------------------------------------------
// 4. CÁC MỤC KHÁC
// ---------------------------------------------------------------------
define('USERS_FILE', __DIR__ . '/data/users.json');       // tài khoản
define('TOPICS_DIR', __DIR__ . '/chuyen-de');            // mỗi file .html, .pdf là một chuyên đề
define('HISTORY_DIR', __DIR__ . '/data/history');         // bản lưu mọi bài đã nộp

// Ngôn ngữ cho phép nộp: đuôi file => tên hiển thị
$ALLOWED_LANGUAGES = array(
    'cpp' => 'C++ (.cpp)',
    'py'  => 'Python (.py)',
    'pas' => 'Pascal (.pas)',
);

define('MAX_SCORE', 10);                 // điểm tối đa một bài, chỉ dùng tô màu khi đọc điểm từ CSV
define('MAX_CODE_BYTES', 1024 * 1024);  // dung lượng tối đa mỗi bài: 1 MB
define('SCOREBOARD_REFRESH', 30);       // bảng xếp hạng tự tải lại sau ? giây (0 = tắt)

date_default_timezone_set('Asia/Ho_Chi_Minh');
