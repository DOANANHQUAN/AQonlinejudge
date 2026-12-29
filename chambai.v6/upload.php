<?php
/* Trang thêm file chuyên đề. Chỉ tài khoản có "admin": true trong users.json mới vào được. */
require_once __DIR__ . '/includes/functions.php';

$user = current_user();
if (!$user) {
    redirect('login.php');
}
if (!is_admin($user)) {
    set_flash('error', 'Chỉ quản trị viên mới được thêm file.');
    redirect('index.php');
}

/** Lưu một file vào thư mục chuyên đề. Trả về câu báo lỗi, hoặc null nếu thành công. */
function save_topic_file($name, $tempPath, $error, $replace)
{
    $name = trim($name);
    if ($error !== UPLOAD_ERR_OK) {
        return $name . ': tải lên không thành công, có thể file quá lớn.';
    }
    if (!in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), topic_file_types(), true)) {
        return $name . ': loại file này không được hỗ trợ.';
    }
    if ($name[0] === '.' || preg_match('/[\\\\\/:*?"<>|\x00-\x1F]/', $name)) {
        return $name . ': tên file có ký tự không dùng được.';
    }
    $target = TOPICS_DIR . '/' . $name;
    if (file_exists($target) && !$replace) {
        return $name . ': đã có file trùng tên. Hãy đổi tên, hoặc đánh dấu ô "Thay file cũ".';
    }
    if (!is_dir(TOPICS_DIR)) {
        @mkdir(TOPICS_DIR, 0777, true);
    }
    return @move_uploaded_file($tempPath, $target) ? null : $name . ': không ghi được vào thư mục chuyên đề.';
}

$errors = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $saved = array();
    $files = isset($_FILES['files']) ? $_FILES['files'] : null;
    if (!$files) {
        $errors[] = 'Tổng dung lượng các file vượt quá giới hạn của máy chủ (post_max_size trong php.ini).';
    } elseif ($files['error'][0] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Hãy chọn ít nhất một file.';
    } else {
        foreach ($files['name'] as $i => $name) {
            $error = save_topic_file($name, $files['tmp_name'][$i], $files['error'][$i], !empty($_POST['replace']));
            if ($error === null) {
                $saved[] = trim($name);
            } else {
                $errors[] = $error;
            }
        }
    }
    if ($saved && !$errors) {
        set_flash('success', 'Đã thêm: ' . implode(', ', $saved) . '.');
        redirect('upload.php');
    }
    if ($saved) {
        set_flash('success', 'Đã thêm: ' . implode(', ', $saved) . '.');
    }
}

// Danh sách file đang có
$topicFiles = array();
foreach (is_dir(TOPICS_DIR) ? scandir(TOPICS_DIR) : array() as $file) {
    if ($file[0] !== '.' && is_file(TOPICS_DIR . '/' . $file)) {
        $topicFiles[] = $file;
    }
}
natcasesort($topicFiles);

$pageTitle = 'Thêm file';
$activePage = 'upload';
require __DIR__ . '/includes/header.php';
?>
<h1>Thêm file chuyên đề</h1>
<p class="lead">Mỗi file HTML hoặc PDF sẽ thành một thẻ trên trang chủ. Các loại file khác là file đính kèm.</p>

<div class="problem-layout">
    <section class="card">
        <h2>File đang có</h2>
        <ul class="history-list file-list">
<?php foreach ($topicFiles as $file):
    $isTopic = (bool) preg_match('/\.(html?|pdf)$/i', $file);
    $topic = $isTopic ? read_topic_file(TOPICS_DIR . '/' . $file) : null; ?>
            <li>
                <a href="<?= h(basename(TOPICS_DIR) . '/' . rawurlencode($file)) ?>"><?= h($file) ?></a>
<?php if (!$isTopic): ?>
                <span class="badge score-none">Đính kèm</span>
<?php elseif ($file[0] === '_'): ?>
                <span class="badge score-none">Đang ẩn</span>
<?php elseif ($topic['problems']): ?>
                <span class="badge score-high"><?= count($topic['problems']) ?> bài tập</span>
<?php else: ?>
                <span class="badge score-mid">Chưa khai báo bài tập</span>
<?php endif; ?>
            </li>
<?php endforeach; ?>
        </ul>
    </section>

    <aside>
        <section class="card">
            <h2>Tải file lên</h2>
<?php foreach ($errors as $error): ?>
            <div class="alert alert-error" role="alert"><?= h($error) ?></div>
<?php endforeach; ?>
            <form method="post" action="upload.php" enctype="multipart/form-data">
                <label for="files">Chọn một hoặc nhiều file</label>
                <input type="file" id="files" name="files[]" multiple required accept=".<?= h(implode(',.', topic_file_types())) ?>">
                <label class="checkbox"><input type="checkbox" name="replace" value="1"> Thay file cũ nếu trùng tên</label>
                <button class="button" type="submit">Thêm file</button>
            </form>
            <p class="hint">Nhận các đuôi: <?= h(implode(', ', topic_file_types())) ?>.</p>
            <p class="hint">Để thẻ hiện số bài tập: với PDF, ghi mã bài trong tên file, ví dụ <b>05-Sắp xếp [BAI9, BAI10].pdf</b>; với HTML, cần có dòng <b>bai-tap</b>. Hãy <a href="<?= h(basename(TOPICS_DIR)) ?>/_mau.html" download>tải file mẫu</a> về để sửa.</p>
        </section>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
