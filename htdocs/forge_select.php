<?php
// データベース接続設定ファイルをインクルード
require_once 'common.php';

// ログインしていない場合は処理を中断
if (empty($_SESSION['user_id'])) {
    $title = 'エラー';
    require_once 'header.php';
    echo "<h1>エラー</h1><p>アイテムを強化するには、まず<a href='select_user.php'>ユーザーを選択</a>してください。</p>";
    require_once 'footer.php';
    exit;
}
$current_user_id = $_SESSION['user_id'];
// 1. GETパラメータから強化対象アイテムの種類IDを取得
$item_type_id = isset($_GET['target_item_id']) ? (int)$_GET['target_item_id'] : 0;

if ($item_type_id === 0) {
    die("エラー: 強化対象のアイテムIDが指定されていません。");
}

try {
    // PDO接続の確立
    $pdo = getDb();
    // 2. ユーザーが所持する、この「アイテム種類」の全ての個別のレコードを取得
    $sql = "
        SELECT
            ui.user_item_id,  -- 個別の所持インスタンスID (これを画面③に渡す)
            i.item_name,
            ui.created_at
        FROM
            user_items ui
        JOIN
            items i ON ui.item_id = i.item_id
        WHERE
            ui.user_id = :user_id        -- 現在のユーザーで絞り込み
        AND
            ui.item_id = :item_type_id -- 画面①で選択されたアイテムの種類IDで絞り込み
        ORDER BY
            ui.created_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':user_id', $current_user_id, PDO::PARAM_INT);
    $stmt->bindParam(':item_type_id', $item_type_id, PDO::PARAM_INT);
    $stmt->execute();
    
    // 結果の取得
    $user_item_instances = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("データベースエラー: " . $e->getMessage());
}
$title = '画面② ベースアイテムインスタンス選択';
require_once 'header.php';
?>

    <h1>ベースアイテムインスタンス選択 (アイテムID: <?php echo htmlspecialchars($item_type_id); ?>)</h1>
    <p>強化の**ベース（土台）**となるアイテムインスタンスを1つ選択してください。</p>

    <?php if (empty($user_item_instances)): ?>
        <p>エラー: このアイテムを所持していません。</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>インスタンスID</th>
                    <th>アイテム名</th>
                    <th>取得日時</th>
                    <th>ベースとして選択</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($user_item_instances as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['user_item_id']); ?></td>
                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td><?php echo htmlspecialchars($item['created_at']); ?></td>
                    <td>
                        <a href="forge_select_material.php?target_item_type_id=<?php echo htmlspecialchars($item_type_id); ?>&base_user_item_id=<?php echo htmlspecialchars($item['user_item_id']); ?>">
                            ベースに決定
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <br>
    <a href="forge_entrance.php">強化対象アイテム選択に戻る</a>
<?php
require_once 'footer.php';
?>