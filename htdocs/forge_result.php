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

// 1. GETパラメータからベースと素材のインスタンスIDを取得
$base_user_item_id = isset($_GET['base_id']) ? (int)$_GET['base_id'] : 0;
$material_user_item_id = isset($_GET['material_id']) ? (int)$_GET['material_id'] : 0;

if ($base_user_item_id === 0 || $material_user_item_id === 0) {
    die("エラー: 強化に必要なアイテムインスタンス情報が不足しています。");
}

$old_item_name = "";
$new_item_name = "";
$success = false;

try {
    // 2. PDO接続の確立とトランザクションの開始
    $pdo = getDb();
    $pdo->beginTransaction();

    // 3. ベースアイテムの item_id と名前を取得 (強化前のアイテムID)
    $sql_get_old_item = "
        SELECT 
            ui.item_id, 
            i.item_name
        FROM 
            user_items ui
        JOIN 
            items i ON ui.item_id = i.item_id
        WHERE 
            ui.user_item_id = :base_id AND ui.user_id = :user_id
    ";
    $stmt_old = $pdo->prepare($sql_get_old_item);
    $stmt_old->bindParam(':base_id', $base_user_item_id, PDO::PARAM_INT);
    $stmt_old->bindParam(':user_id', $current_user_id, PDO::PARAM_INT);
    $stmt_old->execute();
    $old_item_info = $stmt_old->fetch(PDO::FETCH_ASSOC);

    if (!$old_item_info) {
        throw new Exception("ベースアイテムが見つからないか、所有していません。");
    }
    $old_item_id = $old_item_info['item_id'];
    $old_item_name = $old_item_info['item_name'];

    // 4. craft_recipesから強化後の新しい item_id を取得
    // ここでは「強化前のアイテムIDが1で、強化後のアイテムIDが2」というレシピを使用
    $sql_get_new_item = "
        SELECT 
            t.item_id AS new_item_id, 
            t.item_name AS new_item_name
        FROM 
            craft_recipes cr
        JOIN 
            items t ON cr.target_item_id = t.item_id
        WHERE 
            cr.material_item_id = :material_item_id
        LIMIT 1
    ";
    $stmt_new = $pdo->prepare($sql_get_new_item);
    $stmt_new->bindParam(':material_item_id', $old_item_id, PDO::PARAM_INT); // 素材IDとして旧IDを使用
    $stmt_new->execute();
    $new_item_info = $stmt_new->fetch(PDO::FETCH_ASSOC);

    if (!$new_item_info) {
        throw new Exception("このアイテムの強化レシピが見つかりません。");
    }
    $new_item_id = $new_item_info['new_item_id'];
    $new_item_name = $new_item_info['new_item_name'];


    // 5. 古いアイテム2つを削除
    // ベースアイテムを削除
    $sql_delete_base = "DELETE FROM user_items WHERE user_item_id = :base_id AND user_id = :user_id";
    $stmt_delete_base = $pdo->prepare($sql_delete_base);
    $stmt_delete_base->bindParam(':base_id', $base_user_item_id, PDO::PARAM_INT);
    $stmt_delete_base->bindParam(':user_id', $current_user_id, PDO::PARAM_INT);
    $stmt_delete_base->execute();

    // 素材アイテムを削除
    $sql_delete_material = "DELETE FROM user_items WHERE user_item_id = :material_id AND user_id = :user_id";
    $stmt_delete_material = $pdo->prepare($sql_delete_material);
    $stmt_delete_material->bindParam(':material_id', $material_user_item_id, PDO::PARAM_INT);
    $stmt_delete_material->bindParam(':user_id', $current_user_id, PDO::PARAM_INT);
    $stmt_delete_material->execute();
    
    // 6. 新しいアイテムを挿入
    $sql_insert_new = "INSERT INTO user_items (user_id, item_id) VALUES (:user_id, :new_item_id)";
    $stmt_insert = $pdo->prepare($sql_insert_new);
    $stmt_insert->bindParam(':user_id', $current_user_id, PDO::PARAM_INT);
    $stmt_insert->bindParam(':new_item_id', $new_item_id, PDO::PARAM_INT);
    $stmt_insert->execute();

    // 7. すべて成功したらコミット
    $pdo->commit();
    $success = true;

} catch (Exception $e) {
    // 失敗したらロールバック
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $error_message = "強化失敗: " . $e->getMessage();
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $error_message = "データベースエラー: " . $e->getMessage();
}
$title = '画面③ 強化結果';
require_once 'header.php';
?>
    <?php if ($success): ?>
        <div class="success">
            <h1>🎉 強化成功！ 🎉</h1>
        </div>
        
        <div class="result-box">
            <p>
                以下のアイテムを消費しました:
                <ul>
                    <li>ベース: <span class="item-name"><?php echo htmlspecialchars($old_item_name); ?></span> (インスタンスID: <?php echo htmlspecialchars($base_user_item_id); ?>)</li>
                    <li>素材: <span class="item-name"><?php echo htmlspecialchars($old_item_name); ?></span> (インスタンスID: <?php echo htmlspecialchars($material_user_item_id); ?>)</li>
                </ul>
            </p>
            <hr>
            <p>
                新しいアイテムを獲得しました:
                <div style="font-size: 1.5em; color: darkred; margin-top: 10px;">
                    <span class="item-name"><?php echo htmlspecialchars($new_item_name); ?></span>
                    <br>
                    <small style="font-size: 0.7em;">(新しいアイテムID: <?php echo htmlspecialchars($new_item_id); ?>)</small>
                </div>
            </p>
        </div>
    <?php else: ?>
        <div class="failure">
            <h1>❌ 強化失敗 ❌</h1>
        </div>
        <p><?php echo htmlspecialchars($error_message ?? "不明なエラーが発生しました。"); ?></p>
    <?php endif; ?>
    
    <br><br>
    <a href="forge_entrance.php">続けて強化を行う</a>
<?php
require_once 'footer.php';
?>