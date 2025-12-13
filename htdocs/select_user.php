<?php
// select_user.php
require_once 'common.php';

$users = [];
$message = '';

try {
    $pdo = getDb();

    // ユーザー選択処理
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['select_user'])) {
        $userId = $_POST['user_id'];
        $stmt = $pdo->prepare("SELECT user_name FROM users WHERE user_id = :user_id");
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $user['user_name'];
            $message = "ユーザー「" . htmlspecialchars($user['user_name']) . "」でログインしました。";
        } else {
            $message = "ユーザーの選択に失敗しました。";
        }
    }

    // ログアウト処理
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
        session_unset();
        session_destroy();
        $message = "ログアウトしました。";
        // ログアウト後に再度セッションを開始してメッセージを表示できるようにする
        if (session_status() === PHP_SESSION_NONE) session_start();
    }

    // ユーザー一覧を取得
    $stmt = $pdo->query("SELECT user_id, user_name FROM users ORDER BY user_id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $message = "データベースエラー: " . $e->getMessage();
}

$title = 'ユーザー選択';
require_once 'header.php';
?>

<h1>ユーザー選択</h1>

<?php if ($message): ?>
    <p class="message error"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<table border="1" style="border-collapse: collapse; width: 100%; max-width: 500px;">
    <thead>
        <tr>
            <th>ユーザーID</th>
            <th>ユーザー名</th>
            <th>操作</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($users)): ?>
            <tr>
                <td colspan="3" style="text-align: center;">ユーザーが登録されていません。</td>
            </tr>
        <?php else: ?>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td style="text-align: right;"><?php echo htmlspecialchars($user['user_id'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($user['user_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td style="text-align: center;">
                        <form action="select_user.php" method="post" style="margin: 0;">
                            <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user['user_id'], ENT_QUOTES, 'UTF-8'); ?>">
                            <button type="submit" name="select_user">このユーザーを使用する</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<div style="text-align: center; margin-top: 20px;">
    <a href="menu.php">メニューに戻る</a>
</div>

<?php
require_once 'footer.php';
?>