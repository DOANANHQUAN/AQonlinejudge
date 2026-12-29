<?php
/* Các hàm dùng chung. Thường bạn không cần sửa file này. */

require_once __DIR__ . '/../config.php';

// Giá trị mặc định, dùng khi config.php là bản cũ chưa có hai mục này
defined('TOPICS_DIR') || define('TOPICS_DIR', __DIR__ . '/../chuyen-de');
defined('MAX_SCORE') || define('MAX_SCORE', 10);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ============================ TIỆN ÍCH ============================ */

/** In chuỗi ra HTML an toàn. */
function h($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Khoá so sánh không phân biệt hoa thường (Windows cũng không phân biệt). */
function key_of($text)
{
    return mb_strtoupper(trim((string) $text), 'UTF-8');
}

/** Điểm luôn có đúng 2 chữ số thập phân: 10.00, 7.50, 0.00 */
function format_score($score)
{
    return number_format((float) $score, 2, '.', '');
}

/** Màu ô điểm: full điểm xanh, không full vàng, 0 điểm đỏ. $score = null: chưa có điểm (xám). */
function score_class($score, $isFull)
{
    if ($score === null) {
        return 'score-none';
    }
    if ($score <= 0) {
        return 'score-zero';
    }
    return $isFull ? 'score-high' : 'score-mid';
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

/** Lưu thông báo để hiện ở lần tải trang kế tiếp. */
function set_flash($type, $message)
{
    $_SESSION['flash'] = array('type' => $type, 'message' => $message);
}

function take_flash()
{
    $flash = isset($_SESSION['flash']) ? $_SESSION['flash'] : null;
    unset($_SESSION['flash']);
    return $flash;
}

/** Đọc file JSON; dừng lại và báo rõ lỗi nếu file bị sửa sai cú pháp. */
function read_json($path)
{
    $text = is_file($path) ? file_get_contents($path) : false;
    if ($text === false) {
        exit('Không đọc được file: ' . h($path));
    }
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text); // Notepad có thể thêm BOM
    $data = json_decode($text, true);
    if (!is_array($data)) {
        header('Content-Type: text/html; charset=utf-8');
        exit('File <b>' . h(basename($path)) . '</b> sai cú pháp JSON (' . h(json_last_error_msg())
            . '). Hãy kiểm tra lại dấu phẩy, dấu ngoặc kép và ngoặc nhọn.');
    }
    return $data;
}

/* ============================ TÀI KHOẢN ============================ */

/** Danh sách tài khoản: KHOÁ => array(username, password, name) */
function load_users()
{
    static $users = null;
    if ($users === null) {
        $users = array();
        foreach (read_json(USERS_FILE) as $user) {
            if (!isset($user['username'], $user['password'])) {
                continue;
            }
            $user['username'] = trim((string) $user['username']);
            if (empty($user['name'])) {
                $user['name'] = $user['username'];
            }
            $users[key_of($user['username'])] = $user;
        }
    }
    return $users;
}

/** Người đang đăng nhập, hoặc null. Tài khoản bị xoá khỏi file sẽ tự thoát. */
function current_user()
{
    if (!isset($_SESSION['username'])) {
        return null;
    }
    $users = load_users();
    $key = key_of($_SESSION['username']);
    return isset($users[$key]) ? $users[$key] : null;
}

/** Quản trị viên là tài khoản có "admin": true trong users.json */
function is_admin($user)
{
    return $user !== null && !empty($user['admin']);
}

/** Mật khẩu để dạng chữ thường, so sánh trực tiếp theo yêu cầu. */
function try_login($username, $password)
{
    $users = load_users();
    $key = key_of($username);
    if (!isset($users[$key]) || (string) $users[$key]['password'] !== (string) $password) {
        return false;
    }
    $_SESSION['username'] = $users[$key]['username'];
    return true;
}

/* ========================= CHUYÊN ĐỀ, BÀI TẬP ========================= */

/**
 * Mỗi file .html hoặc .pdf trong thư mục chuyen-de/ là một chuyên đề, xếp theo tên file.
 * File có tên bắt đầu bằng dấu _ được bỏ qua (dùng làm mẫu hoặc bản nháp).
 * Trả về các array(url, is_pdf, name, description, symbol, problems => array(array(code, title)))
 */
function load_topics()
{
    static $topics = null;
    if ($topics !== null) {
        return $topics;
    }
    $topics = array();
    $files = is_dir(TOPICS_DIR) ? scandir(TOPICS_DIR) : array();
    natcasesort($files);
    foreach ($files as $file) {
        if ($file[0] !== '_' && preg_match('/\.(html?|pdf)$/i', $file)) {
            $topics[] = read_topic_file(TOPICS_DIR . '/' . $file);
        }
    }
    return $topics;
}

/** Các đuôi file được phép tải lên thư mục chuyên đề. */
function topic_file_types()
{
    return array('html', 'htm', 'pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'gif', 'txt', 'zip', 'inp', 'out');
}

/** Đọc thông tin một chuyên đề từ file .html hoặc .pdf */
function read_topic_file($path)
{
    $file = basename($path);
    $topic = preg_match('/\.pdf$/i', $file) ? read_pdf_topic($file) : read_html_topic($path);
    $topic['url'] = basename(TOPICS_DIR) . '/' . rawurlencode($file);
    return $topic;
}

/**
 * File PDF: mọi thông tin lấy từ tên file.
 *     "05-Sắp xếp [BAI9, BAI10].pdf"  =>  tên "Sắp xếp", có hai bài BAI9 và BAI10
 * Số thứ tự ở đầu và phần [mã bài] đều có thể bỏ.
 */
function read_pdf_topic($file)
{
    $name = preg_replace('/\.pdf$/i', '', $file);
    $problems = array();
    if (preg_match('/\[([^\]]*)\]/', $name, $m)) {
        $problems = parse_problem_list(str_replace(',', ';', $m[1]));
        $name = str_replace($m[0], '', $name);
    }
    $name = trim(preg_replace('/^\d+\s*[-_.]\s*/', '', $name), " -_");
    if (strpos($name, ' ') === false) {
        $name = strtr($name, '-_', '  '); // sap-xep => sap xep
    }
    return array(
        'is_pdf'      => true,
        'name'        => $name !== '' ? $name : $file,
        'description' => 'Tài liệu PDF',
        'symbol'      => 'PDF',
        'problems'    => $problems,
    );
}

/** Đọc thẻ <title> và các thẻ <meta> trong một file chuyên đề. */
function read_html_topic($path)
{
    $html = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($path));
    if (mb_check_encoding($html, 'UTF-8')) {
        $html = '<?xml encoding="UTF-8">' . $html;
    }
    $dom = new DOMDocument();
    $oldSetting = libxml_use_internal_errors(true); // HTML viết tay thường có lỗi nhỏ, bỏ qua
    $dom->loadHTML($html);
    libxml_clear_errors();
    libxml_use_internal_errors($oldSetting);

    $title = $dom->getElementsByTagName('title')->item(0);
    $name = $title ? trim($title->textContent) : '';
    $meta = array('description' => '', 'ky-hieu' => '', 'bai-tap' => '');
    foreach ($dom->getElementsByTagName('meta') as $tag) {
        $meta[strtolower($tag->getAttribute('name'))] = trim($tag->getAttribute('content'));
    }
    if ($name === '') {
        $name = pathinfo($path, PATHINFO_FILENAME);
    }
    return array(
        'is_pdf'      => false,
        'name'        => $name,
        'description' => $meta['description'],
        'symbol'      => $meta['ky-hieu'] !== '' ? $meta['ky-hieu'] : mb_substr($name, 0, 1, 'UTF-8'),
        'problems'    => parse_problem_list($meta['bai-tap']),
    );
}

/** "BAI1: Tổng dãy số; BAI2: Phần tử lớn nhất" => danh sách bài. Tên bài có thể bỏ trống. */
function parse_problem_list($text)
{
    $problems = array();
    foreach (explode(';', $text) as $part) {
        $pair = explode(':', $part, 2);
        $code = trim($pair[0]);
        if ($code !== '') {
            $title = isset($pair[1]) ? trim($pair[1]) : '';
            $problems[] = array('code' => $code, 'title' => $title !== '' ? $title : $code);
        }
    }
    return $problems;
}

/** Tất cả bài tập: KHOÁ => bài, theo thứ tự các file chuyên đề. */
function load_problems()
{
    $problems = array();
    foreach (load_topics() as $topic) {
        foreach ($topic['problems'] as $problem) {
            $problems[key_of($problem['code'])] = $problem;
        }
    }
    return $problems;
}

/* ============================= NỘP BÀI ============================= */

/** Tạo tên file nộp theo SUBMISSION_FORMAT trong config.php */
function build_submission_name($username, $problemCode, $ext)
{
    return strtr(SUBMISSION_FORMAT, array(
        '{time}'    => sprintf('%.0f', microtime(true) * 1000),
        '{user}'    => $username,
        '{problem}' => $problemCode,
        '{ext}'     => $ext,
    ));
}

/**
 * Tách tên file nộp thành array(time, user, problem) hoặc null.
 * Thử theo SUBMISSION_FORMAT trước, sau đó theo dạng chuẩn ...[user][bài].ext
 */
function parse_submission_name($filename)
{
    $pattern = strtr(preg_quote(SUBMISSION_FORMAT, '/'), array(
        preg_quote('{time}', '/')    => '(?<time>\d+)',
        preg_quote('{user}', '/')    => '(?<user>.+?)',
        preg_quote('{problem}', '/') => '(?<problem>[^\[\]]+)',
        preg_quote('{ext}', '/')     => '[A-Za-z0-9]+',
    ));
    $standard = '(?<time>[^\[\]]*)\[(?<user>[^\[\]]+)\]\[(?<problem>[^\[\]]+)\]\.[A-Za-z0-9]+';

    foreach (array($pattern, $standard) as $regex) {
        if (preg_match('/^' . $regex . '$/u', $filename, $m)) {
            return array(
                'time'    => isset($m['time']) ? $m['time'] : '',
                'user'    => $m['user'],
                'problem' => $m['problem'],
            );
        }
    }
    return null;
}

/**
 * Lưu bài nộp vào thư mục cho Themis. Trả về null nếu thành công,
 * hoặc câu báo lỗi nếu thất bại.
 */
function save_submission($user, $problemCode, $ext, $code)
{
    if (preg_match('/[\[\]\\\\\/:*?"<>|]/', $user['username'] . $problemCode)) {
        return 'Tên đăng nhập hoặc mã bài chứa ký tự không dùng được trong tên file.';
    }
    foreach (array(SUBMISSIONS_DIR, HISTORY_DIR) as $dir) {
        if (!is_dir($dir) && !@mkdir($dir, 0777, true)) {
            return 'Không tạo được thư mục: ' . $dir;
        }
    }

    $name = build_submission_name($user['username'], $problemCode, $ext);

    // Giữ một bản riêng, vì Themis có thể lấy file khỏi thư mục nộp sau khi chấm.
    if (@file_put_contents(HISTORY_DIR . '/' . $name, $code) === false) {
        return 'Không ghi được vào thư mục: ' . HISTORY_DIR;
    }

    // Ghi ra file tạm rồi mới đổi tên, để Themis không đọc phải file đang ghi dở.
    $temp = HISTORY_DIR . '/' . uniqid('tmp', true) . '.tmp';
    $target = SUBMISSIONS_DIR . '/' . $name;
    if (@file_put_contents($temp, $code) === false || !@rename($temp, $target)) {
        @unlink($temp);
        @unlink(HISTORY_DIR . '/' . $name);
        return 'Không ghi được vào thư mục nộp bài: ' . SUBMISSIONS_DIR;
    }
    return null;
}

/* ======================= ĐỌC KẾT QUẢ THEMIS ======================= */

/** Đổi "7.50", "7,50" hoặc "1,000.00" thành số. Không phải số thì trả null. */
function parse_number($text)
{
    $text = str_replace(array(' ', "\xC2\xA0"), '', trim((string) $text));
    $dot = strrpos($text, '.');
    $comma = strrpos($text, ',');
    if ($dot !== false && $comma !== false) {
        $text = str_replace($dot > $comma ? ',' : '.', '', $text);
    }
    $text = str_replace(',', '.', $text);
    return is_numeric($text) ? (float) $text : null;
}

/**
 * Đọc một file log của Themis. Dòng đầu có dạng:
 *     hs01‣BAI1: 10.00
 * Nếu không chấm được, thay cho điểm là ký hiệu:
 *     ℱ = dịch bị lỗi,  ⚠ = lỗi nghiêm trọng,  ∄ = không có bài
 * Trả về array(user, problem, score, status, passed) hoặc null nếu file chưa ghi xong.
 */
function parse_themis_log($path)
{
    $text = @file_get_contents($path, false, null, 0, 1024 * 1024);
    if ($text === false) {
        return null;
    }
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
    $lines = preg_split('/\r\n|\r|\n/', $text, 2);
    if (!preg_match('/^(.+?)‣(.+?):\s*(.*)$/u', $lines[0], $m)) {
        return null;
    }

    $result = trim($m[3]);
    $score = parse_number($result);
    if ($score !== null) {
        $status = 'done';
    } elseif (strpos($result, 'ℱ') === 0) {
        $status = 'compile_error';
    } elseif ($result === '') {
        return null;
    } else {
        $status = 'error';
    }
    $score = $score === null ? 0.0 : $score;
    return array(
        'user'    => trim($m[1]),
        'problem' => trim($m[2]),
        'score'   => $score,
        'status'  => $status,
        'passed'  => all_tests_passed($text, $score),
    );
}

/** Test đạt khi có điểm, hoặc Themis báo khớp đáp án (test ví dụ có thể được đặt 0 điểm). */
function is_test_passed($test)
{
    return $test['score'] > 0 || strpos($test['message'], 'khớp đáp án') !== false;
}

/**
 * Bài có đạt mọi test không? Log của Themis không ghi điểm tối đa, nên xét từng test.
 * Log không có phần từng test thì so với MAX_SCORE trong config.php.
 */
function all_tests_passed($text, $score)
{
    $tests = parse_log_tests($text);
    foreach ($tests as $test) {
        if (!is_test_passed($test)) {
            return false;
        }
    }
    return $tests ? true : $score >= MAX_SCORE;
}

/**
 * Danh sách mọi lần nộp, mới nhất đứng trước. Ghép từ hai nơi:
 *   - thư mục Logs của Themis (đã chấm)
 *   - thư mục data/history    (đã nộp, có thể đang chờ chấm)
 */
function load_submissions()
{
    static $list = null;
    if ($list !== null) {
        return $list;
    }
    $list = array();

    foreach (is_dir(LOGS_DIR) ? scandir(LOGS_DIR) : array() as $file) {
        if (!preg_match('/^(.+)\.log$/i', $file, $m)) {
            continue;
        }
        $log = parse_themis_log(LOGS_DIR . '/' . $file);
        if ($log === null) {
            continue;
        }
        // Tên thí sinh, tên bài lấy theo tên file; không tách được thì theo nội dung log.
        $info = parse_submission_name($m[1]);
        $list[key_of($m[1])] = array(
            'file'    => $m[1],
            'user'    => $info ? $info['user'] : $log['user'],
            'problem' => $info ? $info['problem'] : $log['problem'],
            'time'    => submission_time($info, LOGS_DIR . '/' . $file),
            'judged'  => filemtime(LOGS_DIR . '/' . $file),
            'score'   => $log['score'],
            'status'  => $log['status'],
            'full'    => $log['passed'],
        );
    }

    foreach (is_dir(HISTORY_DIR) ? scandir(HISTORY_DIR) : array() as $file) {
        $info = parse_submission_name($file);
        if ($info === null) {
            continue;
        }
        $path = HISTORY_DIR . '/' . $file;
        $key = key_of($file);
        if (isset($list[$key])) {
            // Nộp lại trùng tên file: log cũ hơn bài nộp nghĩa là đang chờ chấm lại.
            $list[$key]['waiting'] = $list[$key]['judged'] < filemtime($path);
            continue;
        }
        $list[$key] = array(
            'file'    => $file,
            'user'    => $info['user'],
            'problem' => $info['problem'],
            'time'    => submission_time($info, $path),
            'score'   => null,
            'status'  => 'waiting',
            'full'    => false,
        );
    }

    // Trình chấm riêng có thể cho một phần điểm của test: đạt mọi test nhưng
    // thấp hơn điểm cao nhất từng có của bài đó thì chưa phải full điểm.
    $best = array();
    foreach ($list as $item) {
        $problem = key_of($item['problem']);
        $best[$problem] = max(isset($best[$problem]) ? $best[$problem] : 0, (float) $item['score']);
    }
    foreach ($list as $key => $item) {
        $list[$key]['full'] = $item['full'] && $item['score'] >= $best[key_of($item['problem'])] - 0.001;
    }

    $list = array_values($list);
    usort($list, function ($a, $b) {
        return $b['time'] <=> $a['time'];
    });
    return $list;
}

/** Thời điểm nộp (giây): lấy từ {time} trong tên file, nếu không có thì theo ngày của file. */
function submission_time($info, $path)
{
    if ($info && preg_match('/^\d{13}$/', $info['time'])) {
        return $info['time'] / 1000;
    }
    return (float) filemtime($path);
}

/* ============================ BẢNG ĐIỂM ============================ */

/**
 * Trả về array(
 *   'problems' => array(KHOÁ => array(code, title)),   // các cột
 *   'rows'     => array(array(username, name, total, rank,
 *                      scores => array(KHOÁ => điểm, hoặc null nếu đang chờ chấm),
 *                      full   => array(KHOÁ => có full điểm không),
 *                      logs   => array(KHOÁ => tên file nộp, dùng để mở log)))
 * ), đã xếp theo tổng điểm giảm dần.
 */
function build_scoreboard()
{
    $problems = array(); // chỉ gồm các bài đã có người nộp
    $scores = array(); // [khoá thí sinh][khoá bài] => điểm
    $names = array();  // khoá thí sinh => tên gốc
    $full = array();   // [khoá thí sinh][khoá bài] => có full điểm không
    $logs = array();   // [khoá thí sinh][khoá bài] => tên file nộp
    if (SCORE_SOURCE === 'csv') {
        read_scores_from_csv($scores, $names, $problems, $full);
    } else {
        read_scores_from_logs($scores, $names, $problems, $full, $logs);
    }
    ksort($problems, SORT_NATURAL);

    $users = load_users();
    $rows = array();
    foreach ($names as $key => $username) {
        $rows[] = array(
            'username' => isset($users[$key]) ? $users[$key]['username'] : $username,
            'name'     => isset($users[$key]) ? $users[$key]['name'] : $username,
            'scores'   => $scores[$key],
            'full'     => isset($full[$key]) ? $full[$key] : array(),
            'logs'     => isset($logs[$key]) ? $logs[$key] : array(),
            'total'    => array_sum($scores[$key]),
        );
    }
    usort($rows, function ($a, $b) {
        $byTotal = round($b['total'], 2) <=> round($a['total'], 2);
        return $byTotal !== 0 ? $byTotal : strcasecmp($a['username'], $b['username']);
    });

    // Bằng điểm thì cùng hạng
    foreach ($rows as $i => $row) {
        $tied = $i > 0 && round($rows[$i - 1]['total'], 2) === round($row['total'], 2);
        $rows[$i]['rank'] = $tied ? $rows[$i - 1]['rank'] : $i + 1;
    }
    return array('problems' => $problems, 'rows' => $rows);
}

/** Thêm cột cho một bài. Tên bài lấy từ file chuyên đề nếu có khai báo. */
function add_problem_column(&$problems, $code)
{
    $key = key_of($code);
    if (!isset($problems[$key])) {
        $known = load_problems();
        $problems[$key] = array(
            'code'  => isset($known[$key]) ? $known[$key]['code'] : $code,
            'title' => isset($known[$key]) ? $known[$key]['title'] : $code,
        );
    }
    return $key;
}

function read_scores_from_logs(&$scores, &$names, &$problems, &$full, &$logs)
{
    foreach (load_submissions() as $item) { // mới nhất đứng trước
        $user = key_of($item['user']);
        if (!isset($names[$user])) {
            $names[$user] = $item['user'];
            $scores[$user] = array();
        }
        $problem = add_problem_column($problems, $item['problem']);
        if (!isset($scores[$user][$problem])) {
            $scores[$user][$problem] = null;
        }
        if ($item['score'] === null) {
            continue; // đang chờ chấm
        }
        $current = $scores[$user][$problem];
        if ($current === null || (SCORE_MODE === 'max' && $item['score'] > $current)) {
            $scores[$user][$problem] = $item['score'];
            $full[$user][$problem] = $item['full'];
            $logs[$user][$problem] = $item['file'];
        }
    }
}

/**
 * CSV: dòng đầu là tiêu đề, cột đầu là tên thí sinh, các cột sau là từng bài.
 * Cột tổng (TONG, Tổng, Tổng điểm, Total) được bỏ qua vì web tự cộng lại.
 * Chấp nhận dấu ngăn cách , hoặc ; hoặc Tab.
 */
function read_scores_from_csv(&$scores, &$names, &$problems, &$full)
{
    $text = is_file(SCORE_CSV_FILE) ? file_get_contents(SCORE_CSV_FILE) : '';
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
    $lines = preg_split('/\r\n|\r|\n/', trim($text));

    $delimiter = ',';
    foreach (array(';', "\t") as $candidate) {
        if (substr_count($lines[0], $candidate) > substr_count($lines[0], $delimiter)) {
            $delimiter = $candidate;
        }
    }

    $columns = array(); // số thứ tự cột => khoá bài
    foreach (str_getcsv(array_shift($lines), $delimiter, '"', '\\') as $i => $title) {
        $isTotal = in_array(key_of($title), array('', 'TONG', 'TỔNG', 'TỔNG ĐIỂM', 'TONG DIEM', 'TOTAL'), true);
        if ($i > 0 && !$isTotal) {
            $columns[$i] = add_problem_column($problems, trim($title));
        }
    }

    foreach ($lines as $line) {
        $cells = str_getcsv($line, $delimiter, '"', '\\');
        $username = trim((string) $cells[0]);
        if ($username === '') {
            continue;
        }
        $user = key_of($username);
        $names[$user] = $username;
        $scores[$user] = array();
        foreach ($columns as $i => $problem) {
            $cell = isset($cells[$i]) ? trim($cells[$i]) : '';
            if ($cell !== '' && strpos($cell, '∄') !== 0) {
                $number = parse_number($cell);
                $scores[$user][$problem] = $number === null ? 0.0 : $number;
                $full[$user][$problem] = $scores[$user][$problem] >= MAX_SCORE;
            }
        }
    }
}

/* ============================= XEM LOG ============================= */

/** Tìm một lần nộp theo tên file. Chỉ trả về bài có trong danh sách, nên không mở được file khác. */
function find_submission($file)
{
    foreach (load_submissions() as $item) {
        if ($item['file'] === $file) {
            return $item;
        }
    }
    return null;
}

/** Đọc toàn bộ log của một bài đã chấm (tối đa 1 MB). */
function read_full_log($file)
{
    $text = (string) @file_get_contents(LOGS_DIR . '/' . $file . '.log', false, null, 0, 1024 * 1024);
    return preg_replace('/^\xEF\xBB\xBF/', '', $text);
}

/** Tách kết quả từng test trong log: danh sách array(name, score, time, message) */
function parse_log_tests($text)
{
    $tests = array();
    foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
        if (preg_match('/^[^‣]+‣[^‣]+‣(.+):\s*(\S.*)$/u', $line, $m)) {
            $tests[] = array('name' => $m[1], 'score' => parse_number($m[2]), 'time' => '', 'message' => '');
        } elseif ($tests && trim($line) !== '') {
            $last = count($tests) - 1;
            if (preg_match('/^Thời gian ≈ ([\d.,]+)/u', $line, $m)) {
                $tests[$last]['time'] = number_format((float) parse_number($m[1]), 3, '.', '') . ' giây';
            } else {
                $tests[$last]['message'] .= trim($line) . "\n";
            }
        }
    }
    return $tests;
}
