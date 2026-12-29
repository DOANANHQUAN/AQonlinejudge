<?php
require_once __DIR__ . '/includes/functions.php';

$board = build_scoreboard();
$me = current_user();

$pageTitle = 'Bảng xếp hạng';
$activePage = 'scoreboard';
$refreshSeconds = SCOREBOARD_REFRESH;
require __DIR__ . '/includes/header.php';
?>
<h1>Bảng xếp hạng</h1>
<p class="lead">Cập nhật lúc <?= date('H:i:s d/m/Y') ?><?= SCOREBOARD_REFRESH > 0 ? ', tự tải lại sau mỗi ' . SCOREBOARD_REFRESH . ' giây' : '' ?>. Bấm vào điểm để xem log chấm.</p>

<?php if (!$board['rows']): ?>
<div class="card">Chưa có thí sinh nào nộp bài.</div>
<?php else: ?>
<div class="card table-card">
    <div class="table-scroll" tabindex="0" role="region" aria-label="Bảng điểm">
        <table class="scoreboard">
            <thead>
                <tr>
                    <th scope="col" class="col-name">Thí sinh</th>
                    <th scope="col" class="col-total">Tổng điểm</th>
<?php foreach ($board['problems'] as $problem): ?>
                    <th scope="col" title="<?= h($problem['title']) ?>"><?= h($problem['code']) ?></th>
<?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
<?php foreach ($board['rows'] as $row): ?>
                <tr<?= $me && key_of($me['username']) === key_of($row['username']) ? ' class="is-me"' : '' ?>>
                    <th scope="row" class="col-name">
                        <span class="rank rank-<?= (int) $row['rank'] ?>"><?= (int) $row['rank'] ?></span>
                        <span class="contestant"><?= h($row['name']) ?><small><?= h($row['username']) ?></small></span>
                    </th>
                    <td class="col-total"><?= format_score($row['total']) ?></td>
<?php foreach ($board['problems'] as $key => $problem):
    $score = isset($row['scores'][$key]) ? $row['scores'][$key] : null;
    $waiting = $score === null && array_key_exists($key, $row['scores']); ?>
                    <td>
<?php if (isset($row['logs'][$key])): ?>
                        <a class="score <?= score_class($score, !empty($row['full'][$key])) ?>" href="log.php?file=<?= h(rawurlencode($row['logs'][$key])) ?>" title="Xem log chấm bài"><?= format_score($score) ?></a>
<?php else: ?>
                        <span class="score <?= $waiting ? 'badge-waiting' : score_class($score, !empty($row['full'][$key])) ?>"><?= format_score($score) ?></span>
<?php endif; ?>
                    </td>
<?php endforeach; ?>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="legend">
    <span><i class="score-high"></i>Full điểm</span>
    <span><i class="score-mid"></i>Không full</span>
    <span><i class="score-zero"></i>0 điểm</span>
    <span><i class="badge-waiting"></i>Đang chờ chấm</span>
    <span><i class="score-none"></i>Chưa nộp</span>
</p>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
