<?php
require_once 'common.php';

$ranking_data = [];
$last_updated = 'データがありません';
$error_message = '';

try {
    $pdo = getDb();

    // battle_summariesとusersテーブルをJOINして、ランキングとユーザー名を取得
    // rankカラムの昇順でソート
    $stmt = $pdo->query("
        SELECT
            s.rank,
            u.user_name,
            s.win_count,
            s.lose_count,
            s.draw_count,
            s.total_battles,
            s.win_rate,
            s.updated_at
        FROM
            battle_summaries s
        JOIN
            users u ON s.user_id = u.user_id
        WHERE
            s.total_battles > 0 -- 対戦履歴のあるユーザーのみ表示
        ORDER BY
            s.rank ASC, s.user_id ASC
    ");
    $ranking_data = $stmt->fetchAll();

    // 最終更新日時を取得 (最初のレコードがあればその日時を使う)
    if (!empty($ranking_data)) {
        $last_updated = $ranking_data[0]['updated_at'];
    }

} catch (PDOException $e) {
    $error_message = "ランキングの取得中にエラーが発生しました。";
    error_log("Ranking Page Error: " . $e->getMessage());
}

$title = '対戦ランキング';
require_once 'header.php';
?>
<h1>対戦ランキング</h1>

    <?php if ($error_message): ?>
        <p class="error"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php else: ?>
        <p class="last-updated">最終更新日時: <?php echo htmlspecialchars($last_updated, ENT_QUOTES, 'UTF-8'); ?></p>
        
        <?php if (empty($ranking_data)): ?>
            <p>ランキングデータはまだありません。</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>順位</th>
                        <th>ユーザー名</th>
                        <th>勝ち</th>
                        <th>負け</th>
                        <th>引き分け</th>
                        <th>勝率 (%)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ranking_data as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['rank'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($row['user_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($row['win_count'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($row['lose_count'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($row['draw_count'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars(number_format($row['win_rate'], 2), ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>
<div style="text-align: center; margin-top: 20px;">
    <a href="menu.php">メニューに戻る</a>
</div>
<?php
require_once 'footer.php';
?>