<?php
// データベース接続設定
require_once 'common.php';

$message = '';

// ユーザー作成フォームが送信された場合の処理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user']) && !empty($_POST['user_name'])) {
    $userName = $_POST['user_name'];
    try {
        $pdo = getDb();

        $sql = "INSERT INTO users (user_name) VALUES (:user_name)";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':user_name', $userName, PDO::PARAM_STR);
        $stmt->execute();

        $message = "新しいユーザー「" . htmlspecialchars($userName) . "」を作成しました。";

    } catch (PDOException $e) {
        $message = "エラー: " . $e->getMessage();
    }
}

$title = 'メニュー';
require_once 'header.php';
?>

<div style="border: 1px solid #ccc; padding: 15px; margin-bottom: 20px; border-radius: 5px;">
    <h2>ユーザー作成</h2>
    <?php if ($message): ?>
        <p style="background-color: #f0f0f0; padding: 10px; border-left: 5px solid #007bff;"><?php echo $message; ?></p>
    <?php endif; ?>
    <form action="menu.php" method="post">
        <input type="text" name="user_name" placeholder="新しいユーザー名" required>
        <button type="submit" name="create_user">作成</button>
    </form>
</div>

<h1>メニュー</h1>
<p>実行したい操作を選択してください。</p>
<ul>
    <li><a href="select_user.php">ユーザー選択</a></li>
    <li><a href="forge_entrance.php">アイテム強化</a></li>
    <li><a href="gacha_form.php">ガチャを引く</a></li>
    <li><a href="battle_entrance.php">バトル開始</a></li>
    <li><a href="ranking.php">対戦ランキングを見る</a></li>
</ul>
<?php
require_once 'footer.php';
?>
