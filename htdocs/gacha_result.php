<?php
// データベースへ接続するために必要な情報
require_once 'common.php';

// ログインしていない場合は処理を中断
if (empty($_SESSION['user_id'])) {
    $title = 'エラー';
    require_once 'header.php';
    echo "<h1>エラー</h1><p>ガチャを引くには、まず<a href='select_user.php'>ユーザーを選択</a>してください。</p>";
    require_once 'footer.php';
    exit;
}
$current_user_id = $_SESSION['user_id'];

try {
    $pdo = getDb();
    $pdo->beginTransaction(); // トランザクション開始

    // データの取得
    $stmt = $pdo->query("SELECT gi.item_id, gi.weight, it.item_name, it.item_image FROM gacha_items gi left outer join items it on gi.item_id = it.item_id where gacha_id = 1");
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // weghtの合計
    $total = 0;
    foreach ($results as $v) {
        $total += $v['weight'];
    }

    // 10連ガチャ実行処理
    $hit_items = [];
    for ($i=1; $i<=10; $i++) {
        $t = $total;
        $r = rand(1, $t);
        foreach ($results as $v) {
            $t -= $v['weight'];
            if ($t < $r) {
                array_push($hit_items, $v);
                break;
            }
        }
    }

    // history_idの採番
    $max_history_id = "SELECT MAX(history_id) FROM user_gacha_histories";
    $stmt_max_id = $pdo->query($max_history_id);
    $max_id = $stmt_max_id->fetchColumn();
    $next_history_id = ($max_id === null) ? 1 : $max_id + 1;
    
    // HTML出力を開始
    $title = 'ガチャ結果';
    require_once 'header.php';

    // 結果表示＆ヒストリーへ保存
    echo "<h2>ガチャ結果</h2>";
    echo "<div style='display: flex; flex-wrap: wrap;'>"; // 全体を囲むFlexコンテナ
    foreach ($hit_items as $v) {
        // 各アイテムを囲むコンテナ（横幅を調整して3つ並ぶようにする）
        echo "<div style='margin: 5px; text-align: center; width: calc(50.00% - 10px); box-sizing: border-box;'>";
        // アイテム情報
        echo $v['item_id'] . " : " . $v['item_name'] . "<br>";
        // 画像表示
        echo "<img src='/resource/" . htmlspecialchars($v['item_image'], ENT_QUOTES, 'UTF-8') . "' height='80'>";
        echo "<br>";

        // user_gacha_historiesに登録
        $sql_history = "INSERT INTO user_gacha_histories (history_id, gacha_id, item_id, user_id) VALUES (:history_id, 1, :item_id, :user_id)";
        $stmt_history = $pdo->prepare($sql_history);
        $stmt_history->bindParam(':history_id', $next_history_id, PDO::PARAM_INT);
        $stmt_history->bindParam(':item_id', $v['item_id'], PDO::PARAM_INT);
        $stmt_history->bindParam(':user_id', $current_user_id, PDO::PARAM_INT);
        $stmt_history->execute();

        // user_itemsに登録
        $sql_user_item = "INSERT INTO user_items (user_id, item_id) VALUES (:user_id, :item_id)";
        $stmt_user_item = $pdo->prepare($sql_user_item);
        $stmt_user_item->bindParam(':user_id', $current_user_id, PDO::PARAM_INT);
        $stmt_user_item->bindParam(':item_id', $v['item_id'], PDO::PARAM_INT);
        $stmt_user_item->execute();

        echo "</div>"; // アイテムコンテナを閉じる
    }
    echo "</div>"; // 全体を囲むFlexコンテナを閉じる
    echo "<br><a href=\"gacha_form.php\">" . "ガチャ画面に戻る" . "</a>";

    // --- JSON結果をファイルに出力する処理を追加 ---

    // 1. 出力するJSONデータ（$hit_items）をJSON文字列に変換
    // 人間が読みやすいように整形し、日本語も正しく表示されるようにオプションを設定
    $json_content = json_encode($hit_items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    echo "<h2>JSONファイル表示</h2>";
    // <pre>タグで囲むことで、整形されたJSONの改行やインデントがブラウザで保持されます
    echo "<pre>";
    echo $json_content;
    echo "</pre>";

    // 2. 出力先のファイルパスを定義
    // 例: /var/www/html/gacha_results/gacha_YYYYMMDD_HHMMSS.json
    // ファイル名をユニークにするため、現在時刻を使用します
    $timestamp = date('Ymd_His');
    $file_name = "gacha_result_" . $timestamp . ".json";
    // ここに**任意のディレクトリパス**を設定してください (例: 'gacha_histories/' など)
    $directory = "/var/www/html/output_json/"; 
    $file_path = $directory . $file_name;

    // 3. ファイルへの書き込み
    // file_put_contents() でファイルにデータを書き込みます
    $result = file_put_contents($file_path, $json_content);

    if ($result !== false) {
        echo "<h2>JSONファイル出力結果</h2>";
        echo "JSON結果をファイルに保存しました: <strong>" . htmlspecialchars($file_path) . "</strong><br>";
    } else {
        // 権限やディレクトリの存在を確認してください
        echo "<h2>JSONファイル出力エラー</h2>";
        echo "JSONファイルの保存に失敗しました。ディレクトリの書き込み権限を確認してください。<br>";
    }
    // ---------------------------------------------

    // すべての処理が成功したらコミット
    $pdo->commit();

} catch (PDOException $e) {
    // エラーが発生したらロールバック
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // エラー処理
    echo "データベースエラー: " . $e->getMessage();
} finally {
    // 正常終了時もエラー時もフッターを読み込む
    require_once 'footer.php';
}
?>