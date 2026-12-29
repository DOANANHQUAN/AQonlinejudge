<?php
require_once __DIR__ . '/includes/functions.php';

$user = current_user();

/**
 * Nhận một file nộp, mã bài lấy theo tên file: BAI1.cpp => BAI1.
 * Lưu xong thì ghi mã bài vào $savedCode và trả về null; nếu lỗi thì trả về câu báo lỗi.
 */
function submit_file($user, $name, $tempPath, $uploadError, $languages, &$savedCode)
{
    if ($uploadError !== UPLOAD_ERR_OK) {
        return $name . ': tải lên không thành công, có thể file quá lớn.';
    }
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!isset($languages[$ext])) {
        return $name . ': chỉ nhận file có đuôi .' . implode(', .', array_keys($languages)) . '.';
    }
    if (filesize($tempPath) > MAX_CODE_BYTES) {
        return $name . ': file vượt quá dung lượng cho phép.';
    }
    $code = file_get_contents($tempPath);
    if (trim($code) === '') {
        return $name . ': file đang trống.';
    }

    // Trình duyệt hay thêm " (1)" khi tải trùng tên: "BAI1 (1).cpp" vẫn là BAI1
    $problemCode = trim(preg_replace('/\s*\(\d+\)$/', '', substr($name, 0, -strlen($ext) - 1)));
    if ($problemCode === '') {
        return $name . ': tên file phải là mã bài, ví dụ BAI1.' . $ext . '.';
    }
    $error = save_submission($user, $problemCode, $ext, $code);
    if ($error !== null) {
        return $name . ': ' . $error;
    }
    $savedCode = $problemCode;
    return null;
}

$errors = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$user) {
        redirect('login.php');
    }
    $saved = array();
    $files = isset($_FILES['files']) ? $_FILES['files'] : null;
    if (!$files) {
        $errors[] = 'Tổng dung lượng các file quá lớn.';
    } elseif ($files['error'][0] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Hãy chọn ít nhất một file.';
    } else {
        foreach ($files['name'] as $i => $name) {
            $savedCode = null;
            $error = submit_file($user, $name, $files['tmp_name'][$i], $files['error'][$i], $ALLOWED_LANGUAGES, $savedCode);
            if ($error === null) {
                $saved[] = $savedCode;
            } else {
                $errors[] = $error;
            }
            usleep(2000); // để {time} trong tên file của các bài luôn khác nhau
        }
    }
    if ($saved) {
        set_flash('success', 'Đã nộp: ' . implode(', ', $saved) . '. Điểm sẽ hiện sau khi Themis chấm xong.');
    }
    if (!$errors) {
        redirect('index.php');
    }
}

$mySubmissions = array();
if ($user) {
    foreach (load_submissions() as $item) {
        if (key_of($item['user']) === key_of($user['username'])) {
            $mySubmissions[] = $item;
        }
    }
}

$pageTitle = 'Trang chủ';
$activePage = 'home';
require __DIR__ . '/includes/header.php';
?>
<div class="problem-layout">
    <section>
        <h1>Chuyên đề bài tập</h1>
        <p class="lead">Chọn một chuyên đề để xem đề bài.</p>
<?php if (!load_topics()): ?>
        <div class="card">Chưa có chuyên đề nào. Hãy thêm file .html hoặc .pdf vào thư mục <b>chuyen-de</b>.</div>
<?php endif; ?>
        <div class="topic-grid">
<?php foreach (load_topics() as $topic): ?>
            <a class="card topic-card" href="<?= h($topic['url']) ?>"<?= $topic['is_pdf'] ? ' target="_blank"' : '' ?>>
                <span class="topic-symbol" aria-hidden="true"><?= h($topic['symbol']) ?></span>
                <h2><?= h($topic['name']) ?></h2>
                <p><?= h($topic['description']) ?></p>
<?php if ($topic['problems']): ?>
                <span class="topic-count"><?= count($topic['problems']) ?> bài tập</span>
<?php endif; ?>
            </a>
<?php endforeach; ?>
        </div>
    </section>

    <aside>
        <section class="card" id="submit">
            <h2>Nộp bài</h2>
<?php foreach ($errors as $error): ?>
            <div class="alert alert-error" role="alert"><?= h($error) ?></div>
<?php endforeach; ?>
<?php if (!$user): ?>
            <p>Bạn cần đăng nhập để nộp bài.</p>
            <a class="button" href="login.php">Đăng nhập</a>
<?php else: ?>
            <form method="post" action="index.php" enctype="multipart/form-data">
                <label for="files">Chọn một hoặc nhiều file code</label>
                <input type="file" id="files" name="files[]" multiple required accept=".<?= h(implode(',.', array_keys($ALLOWED_LANGUAGES))) ?>">
                <button class="button" type="submit">Nộp bài</button>
            </form>
            <p class="hint">Đặt tên file đúng theo mã bài, ví dụ <b>BAI1.cpp</b>. Nhận file .<?= h(implode(', .', array_keys($ALLOWED_LANGUAGES))) ?>.</p>
<?php endif; ?>
        </section>

<?php if ($user): ?>
        <section class="card" id="history">
            <h2>Bài đã nộp</h2>
<?php if (!$mySubmissions): ?>
            <p class="hint">Bạn chưa nộp bài nào.</p>
<?php else: ?>
            <ul class="history-list">
<?php foreach ($mySubmissions as $item):
    $logUrl = 'log.php?file=' . h(rawurlencode($item['file'])); ?>
                <li>
                    <span><b><?= h($item['problem']) ?></b> <small><?= date('H:i d/m/Y', (int) $item['time']) ?></small></span>
<?php if ($item['status'] === 'waiting' || !empty($item['waiting'])): ?>
                    <span class="badge badge-waiting" data-waiting>Chờ chấm</span>
<?php elseif ($item['status'] === 'compile_error'): ?>
                    <a class="badge score-zero" href="<?= $logUrl ?>">Lỗi biên dịch</a>
<?php elseif ($item['status'] === 'error'): ?>
                    <a class="badge score-zero" href="<?= $logUrl ?>">Không chấm được</a>
<?php else: ?>
                    <a class="badge <?= score_class($item['score'], $item['full']) ?>" href="<?= $logUrl ?>" title="Xem log chấm bài"><?= format_score($item['score']) ?></a>
<?php endif; ?>
                </li>
<?php endforeach; ?>
            </ul>
<?php endif; ?>
        </section>
<?php endif; ?>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
