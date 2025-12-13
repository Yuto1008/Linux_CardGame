<?php
// gacha_form.php
require_once 'common.php';

$message = ''; // 処理結果メッセージ用の変数

// 削除ボタンが押された場合の処理
if (isset($_POST['delete_data'])) {
    try {
        $pdo = getDb();

        // トランザクション開始
        $pdo->beginTransaction();

        // user_itemsテーブルのデータを削除
        // AUTO_INCREMENTをリセットするためにTRUNCATEを使用
        $pdo->exec("TRUNCATE TABLE user_items");

        // user_gacha_historiesテーブルのデータを削除
        $pdo->exec("TRUNCATE TABLE user_gacha_histories");

        // コミット
        $pdo->commit();

        $message = "user_itemsテーブルとgacha_historiesテーブルのデータをすべて削除しました。";

    } catch (PDOException $e) {
        // エラーが発生したらロールバック
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = "エラー: " . $e->getMessage();
    }
}
?>
<?php
$title = 'ガチャ画面';
require_once 'header.php';
?>
<h1>ガチャを引く</h1>
<?php if ($message): ?>
    <p class="message"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<form action="gacha_result.php" method="post">
    <button type="submit">10連ガチャを引く！</button>
</form>

<div style="margin-top: 20px;">
    <a href="gacha_total_count.php">ガチャ集計結果を見る</a>
</div>

<div style="margin-top: 40px; border-top: 1px solid #ccc; padding-top: 20px;">
    <h2>データリセット</h2>
    <form action="gacha_form.php" method="post" onsubmit="return confirm('本当にすべてのガチャ履歴と所持アイテムを削除しますか？この操作は元に戻せません。');">
        <button type="submit" name="delete_data" style="background-color: #dc3545; color: white; border: none; padding: 10px 15px; cursor: pointer;">user_items＆gacha_histories削除</button>
    </form>
</div>
<div style="text-align: center; margin-top: 20px;">
    <a href="menu.php">メニューに戻る</a>
</div>
<?php
require_once 'footer.php';
?>