<?php

/**
 * Trang nhật ký truy cập dành cho quản trị viên.
 *
 * @var array<int, array<string, mixed>> $audit
 * @var array<int, array<string, mixed>> $attempts
 * @var array<int, array<string, mixed>> $actions
 * @var array<int, array<string, mixed>> $locked
 * @var array<string, int> $policy
 * @var string $activeAction
 */
?>
<section class="section-head">
    <div>
        <p class="eyebrow">Quản trị</p>
        <h1>Nhật ký truy cập</h1>
        <p class="muted">Theo dõi hành vi tài khoản, các lần đăng nhập và tài khoản đang bị khóa tạm.</p>
    </div>
    <a class="text-link" href="/admin">← Về trang quản trị</a>
</section>

<section class="panel">
    <h2>Chính sách đăng nhập</h2>
    <p class="muted">
        Khóa tạm sau <strong><?= (int) $policy['max'] ?></strong> lần sai trong
        <strong><?= (int) $policy['window'] ?></strong> phút; thời gian khóa
        <strong><?= (int) $policy['lock'] ?></strong> phút.
        Thay đổi trong tệp <code>.env</code> (LOGIN_MAX_FAILURES, LOGIN_WINDOW_MINUTES, LOGIN_LOCK_MINUTES).
    </p>

    <?php if ($locked === []): ?>
        <p class="empty">Hiện không có tài khoản/địa chỉ nào bị khóa tạm.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr><th>Tên đăng nhập</th><th>Địa chỉ IP</th><th>Số lần sai</th><th>Lần gần nhất</th></tr>
                </thead>
                <tbody>
                <?php foreach ($locked as $row): ?>
                    <tr>
                        <td><?= e((string) $row['username']) ?></td>
                        <td><?= e((string) $row['ip']) ?></td>
                        <td><span class="badge badge-pending"><?= (int) $row['failures'] ?></span></td>
                        <td><?= e(format_datetime((string) $row['last_attempt'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Lịch sử đăng nhập</h2>
    <?php if ($attempts === []): ?>
        <p class="empty">Chưa có lần đăng nhập nào được ghi nhận.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr><th>Thời gian</th><th>Tên đăng nhập</th><th>Địa chỉ IP</th><th>Kết quả</th></tr>
                </thead>
                <tbody>
                <?php foreach ($attempts as $row): ?>
                    <tr>
                        <td><?= e(format_datetime((string) $row['created_at'])) ?></td>
                        <td><?= e((string) $row['username']) ?></td>
                        <td><?= e((string) $row['ip']) ?></td>
                        <td>
                            <?php if ((int) $row['success'] === 1): ?>
                                <span class="badge badge-published">Thành công</span>
                            <?php else: ?>
                                <span class="badge badge-draft">Thất bại</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Nhật ký hành động</h2>
    <p class="muted">
        Lọc theo hành động:
        <a href="/admin/logs"<?= $activeAction === '' ? ' class="text-link"' : '' ?>>tất cả</a>
        <?php foreach ($actions as $row): ?>
            · <a href="/admin/logs?action=<?= e(urlencode((string) $row['action'])) ?>"<?= $activeAction === $row['action'] ? ' class="text-link"' : '' ?>><?= e((string) $row['action']) ?> (<?= (int) $row['total'] ?>)</a>
        <?php endforeach; ?>
    </p>

    <?php if ($audit === []): ?>
        <p class="empty">Chưa có hành động nào được ghi nhận.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr><th>Thời gian</th><th>Tài khoản</th><th>Hành động</th><th>Chi tiết</th><th>Địa chỉ IP</th></tr>
                </thead>
                <tbody>
                <?php foreach ($audit as $row): ?>
                    <tr>
                        <td><?= e(format_datetime((string) $row['created_at'])) ?></td>
                        <td><?= e($row['username'] !== null ? (string) $row['username'] : '—') ?></td>
                        <td><code><?= e((string) $row['action']) ?></code></td>
                        <td class="cell-clip"><?= e((string) $row['detail']) ?></td>
                        <td><?= e((string) $row['ip']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
