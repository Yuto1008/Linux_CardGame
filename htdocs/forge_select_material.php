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
// 1. GETパラメータから必要な情報を取得
$item_type_id = isset($_GET['target_item_type_id']) ? (int)$_GET['target_item_type_id'] : 0;
$base_user_item_id = isset($_GET['base_user_item_id']) ? (int)$_GET['base_user_item_id'] : 0;

if ($item_type_id === 0 || $base_user_item_id === 0) {
    die("エラー: ベースアイテム情報が指定されていません。");
}

try {
    // PDO接続の確立
    $pdo = getDb();
    // 2. craft_recipesから、この強化に必要な素材アイテムの種類IDを特定
    // ここでは item_type_id と material_item_id が一致すると仮定
    $material_item_id = $item_type_id; 

    // 3. ユーザーが所持する「素材アイテム」の個別のレコード一覧を取得
    $sql = "
        SELECT
            ui.user_item_id,
            i.item_name,
            ui.created_at
        FROM
            user_items ui
        JOIN
            items i ON ui.item_id = i.item_id
        WHERE
            ui.user_id = :user_id           -- 現在のユーザーで絞り込み
        AND
            ui.item_id = :material_item_id  -- 素材アイテムIDで絞り込み
        AND
            ui.user_item_id != :base_user_item_id -- **ベースとして選択されたインスタンスを除く**
        ORDER BY
            ui.created_at ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':user_id', $current_user_id, PDO::PARAM_INT);
    $stmt->bindParam(':material_item_id', $material_item_id, PDO::PARAM_INT);
    $stmt->bindParam(':base_user_item_id', $base_user_item_id, PDO::PARAM_INT);
    $stmt->execute();
    
    // 結果の取得
    $material_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("データベースエラー: " . $e->getMessage());
}
$title = '画面② 素材アイテムインスタンス選択';
require_once 'header.php';
?>

    <h1>素材アイテムインスタンス選択 (アイテムID: <?php echo htmlspecialchars($item_type_id); ?>)</h1>
    <p>ベースアイテムインスタンスID: **<?php echo htmlspecialchars($base_user_item_id); ?>**</p>
    <p>強化の**素材**として利用するアイテムインスタンスを1つ選択してください。</p>

    <?php if (count($material_items) < 1): ?>
        <p>必要な素材アイテムが不足しているか、全てベースとして選択されました。</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>インスタンスID</th>
                    <th>アイテム名 (素材ID: <?php echo htmlspecialchars($material_item_id); ?>)</th>
                    <th>取得日時</th>
                    <th>選択</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($material_items as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['user_item_id']); ?></td>
                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td><?php echo htmlspecialchars($item['created_at']); ?></td>
                    <td>
                        <a href="forge_result.php?base_id=<?php echo htmlspecialchars($base_user_item_id); ?>&material_id=<?php echo htmlspecialchars($item['user_item_id']); ?>">
                            素材に決定し強化開始
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <br>
    <a href="forge_entrance.php">最初に戻る</a>
<?php
require_once 'footer.php';
?>