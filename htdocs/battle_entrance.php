<?php
require_once 'common.php';

// ログインチェック
if (empty($_SESSION['user_id'])) {
    $title = 'エラー';
    require_once 'header.php';
    echo "<h1>エラー</h1><p>バトルを開始するには、まず<a href='select_user.php'>ユーザーを選択</a>してください。</p>";
    require_once 'footer.php';
    exit;
}

$player1_id = $_SESSION['user_id'];
$player1_name = $_SESSION['user_name'];
$opponents = [];

try {
    $pdo = getDb();

    // 自分以外のユーザーを取得
    $stmt = $pdo->prepare("SELECT user_id, user_name FROM users WHERE user_id != :current_user_id ORDER BY user_id");
    $stmt->bindParam(':current_user_id', $player1_id, PDO::PARAM_INT);
    $stmt->execute();
    $opponents = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "データベースエラー: " . $e->getMessage();
}

$title = '対戦相手を選択';
require_once 'header.php';
?>

<h1>対戦相手を選択</h1>

<p>あなたは <strong><?php echo htmlspecialchars($player1_name, ENT_QUOTES, 'UTF-8'); ?></strong> (ID: <?php echo htmlspecialchars($player1_id, ENT_QUOTES, 'UTF-8'); ?>) です。</p>
<p>対戦したい相手を選択してください。</p>

<?php if (isset($error_message)): ?>
    <p style="color: red;"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<?php if (empty($opponents)): ?>
    <p>対戦相手がいません。新しいユーザーを作成してください。</p>
<?php else: ?>
    <table border="1" style="border-collapse: collapse; width: 100%; max-width: 500px;">
        <thead>
            <tr>
                <th>ユーザーID</th>
                <th>ユーザー名</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($opponents as $opponent): ?>
                <tr>
                    <td style="text-align: right;"><?php echo htmlspecialchars($opponent['user_id'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($opponent['user_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td style="text-align: center;">
                        <form action="battle.php" method="post" style="margin: 0;">
                            <input type="hidden" name="player1_id" value="<?php echo htmlspecialchars($player1_id, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="player2_id" value="<?php echo htmlspecialchars($opponent['user_id'], ENT_QUOTES, 'UTF-8'); ?>">
                            <button type="submit">このユーザーと対戦する</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<div style="text-align: center; margin-top: 20px;">
    <a href="menu.php">メニューに戻る</a>
</div>
<?php
require_once 'footer.php';
?>