<?php
/* Xem log chấm của một bài nộp. Mở từ điểm trong bảng xếp hạng hoặc khung "Bài đã nộp". */
require_once __DIR__ . '/includes/functions.php';

$item = find_submission(isset($_GET['file']) ? (string) $_GET['file'] : '');
if (!$item || $item['status'] === 'waiting') {
    set_flash('error', 'Bài này chưa có log chấm.');
    redirect('scoreboard.php');
}

$users = load_users();
$userKey = key_of($item['user']);
$contestant = isset($users[$userKey]) ? $users[$userKey]['name'] : $item['user'];
$text = read_full_log($item['file']);
$tests = parse_log_tests($text);
$statusNames = array('compile_error' => 'Lỗi biên dịch', 'error' => 'Không chấm được');

$pageTitle = 'Log ' . $item['problem'] . ' - ' . $contestant;
$activePage = 'scoreboard';
require __DIR__ . '/includes/header.php';
?>
<p class="breadcrumb"><a href="scoreboard.php">Bảng xếp hạng</a> / Log chấm bài</p>
<h1>Log chấm bài <?= h($item['problem']) ?></h1>
<dl class="log-summary">
    <div><dt>Thí sinh</dt><dd><?= h($contestant) ?></dd></div>
    <div><dt>Điểm</dt><dd><span class="badge <?= score_class($item['score'], $item['full']) ?>"><?= format_score($item['score']) ?></span></dd></div>
<?php if (isset($statusNames[$item['status']])): ?>
    <div><dt>Trạng thái</dt><dd><?= h($statusNames[$item['status']]) ?></dd></div>
<?php endif; ?>
    <div><dt>Nộp lúc</dt><dd><?= date('H:i:s d/m/Y', (int) $item['time']) ?></dd></div>
</dl>

<?php if ($tests): ?>
<div class="card table-card">
    <div class="table-scroll" tabindex="0" role="region" aria-label="Kết quả từng test">
        <table class="scoreboard log-tests">
            <thead>
                <tr><th scope="col">Test</th><th scope="col">Điểm</th><th scope="col">Thời gian</th><th scope="col" class="message">Kết quả</th></tr>
            </thead>
            <tbody>
<?php foreach ($tests as $test): ?>
                <tr>
                    <td><?= h($test['name']) ?></td>
                    <td><span class="score <?= is_test_passed($test) ? 'score-high' : 'score-zero' ?>"><?= format_score($test['score']) ?></span></td>
                    <td><?= h($test['time']) ?></td>
                    <td class="message"><?= h(trim($test['message'])) ?></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<section class="card">
    <h2>Nội dung log</h2>
    <pre class="log-text"><?= h($text) ?></pre>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
