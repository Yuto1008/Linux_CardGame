<?php
// データベースへ接続するために必要な情報
require_once 'common.php';
$title = 'ガチャ結果 集計レポート';
require_once 'header.php';
try {
    $pdo = getDb();
    // 1. SQLクエリの定義
    $sql = "
        SELECT
            item_id, 
            COUNT(id) AS count,
            (SELECT COUNT(id) FROM user_gacha_histories) AS total,
            COUNT(id) / (SELECT COUNT(id) FROM user_gacha_histories) * 100 AS rate
        FROM 
            user_gacha_histories 
        GROUP BY 
            item_id 
        ORDER BY 
            item_id;
    ";

    // 2. プリペアドステートメントの準備と実行
    // ※このクエリにはユーザー入力が含まれないため、bindParam/bindValueは不要です。
    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    // 3. 結果の取得
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. 結果の表示（HTMLテーブル）
    echo "<h1>【全体】ガチャ結果 集計レポート</h1>";
    
    // 全体の合計回数を取得（最初の行から 'total' の値を取得すればOK）
    $total_count = !empty($results) ? $results[0]['total'] : 0;
    echo "<p>集計対象の履歴総数: <strong>" . number_format($total_count) . "</strong> 件</p>";
    
    if ($total_count > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<thead>";
        echo "<tr>";
        echo "<th>Item ID</th>";
        echo "<th>出現回数 (count)</th>";
        echo "<th>出現率 (rate)</th>";
        echo "</tr>";
        echo "</thead>";
        echo "<tbody>";

        // 結果をループして表示
        foreach ($results as $row) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['item_id']) . "</td>";
            echo "<td style='text-align: right;'>" . number_format($row['count']) . " 回</td>";
            // 出現率を小数点以下2桁で表示
            echo "<td style='text-align: right;'>" . number_format($row['rate'], 2) . " %</td>";
            echo "</tr>";
        }

        echo "</tbody>";
        echo "</table>";
    } else {
        echo "<p>集計対象の履歴がありませんでした。</p>";
    }

    // --- ログインユーザー個人の集計 ---
    if (isset($_SESSION['user_id'])) {
        $current_user_id = $_SESSION['user_id'];

        echo "<hr style='margin: 40px 0;'>";
        echo "<h1>【個人】ガチャ結果 集計レポート</h1>";

        $sql_user = "
            SELECT
                item_id,
                COUNT(id) AS count,
                (SELECT COUNT(id) FROM user_gacha_histories WHERE user_id = :user_id1) AS total,
                COUNT(id) / (SELECT COUNT(id) FROM user_gacha_histories WHERE user_id = :user_id2) * 100 AS rate
            FROM
                user_gacha_histories
            WHERE
                user_id = :user_id3
            GROUP BY
                item_id
            ORDER BY
                item_id;
        ";
        $stmt_user = $pdo->prepare($sql_user);
        $stmt_user->bindParam(':user_id1', $current_user_id, PDO::PARAM_INT);
        $stmt_user->bindParam(':user_id2', $current_user_id, PDO::PARAM_INT);
        $stmt_user->bindParam(':user_id3', $current_user_id, PDO::PARAM_INT);
        $stmt_user->execute();
        $results_user = $stmt_user->fetchAll(PDO::FETCH_ASSOC);

        $total_count_user = !empty($results_user) ? $results_user[0]['total'] : 0;
        echo "<p>あなたのガチャ回数: <strong>" . number_format($total_count_user) . "</strong> 回</p>";

        if ($total_count_user > 0) {
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<thead>";
            echo "<tr>";
            echo "<th>Item ID</th>";
            echo "<th>出現回数 (count)</th>";
            echo "<th>出現率 (rate)</th>";
            echo "</tr>";
            echo "</thead>";
            echo "<tbody>";

            foreach ($results_user as $row) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['item_id']) . "</td>";
                echo "<td style='text-align: right;'>" . number_format($row['count']) . " 回</td>";
                echo "<td style='text-align: right;'>" . number_format($row['rate'], 2) . " %</td>";
                echo "</tr>";
            }

            echo "</tbody>";
            echo "</table>";
        } else {
            echo "<p>あなたのガチャ履歴はありません。</p>";
        }
    }

} catch (PDOException $e) {
    // エラー処理
    echo "エラーが発生しました: " . $e->getMessage();
}
echo "<br>";
echo "<a href=\"gacha_form.php\">" . "ガチャ画面に戻る" . "</a>";

require_once 'footer.php';
?>