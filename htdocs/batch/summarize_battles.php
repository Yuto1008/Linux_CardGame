<?php

/**
 * battle_histories テーブルを集計し、battle_summaries テーブルに結果を保存するバッチ処理
 */

// cron実行時のスコープ問題を避けるため、このスクリプト内でDB接続を完結させます。
require_once '/var/www/html/db_config.php';

echo "Batch processing started: " . date('Y-m-d H:i:s') . "\n";

try {
    // --- データベース接続 ---
    // $host, $database, $username, $password は db_config.php で定義されます。
    $dsn = "mysql:host={$host};dbname={$database};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, $username, $password, $options);

    // --- 集計クエリ ---
    // battle_historiesテーブルからプレイヤーごとの勝ち、負け、引き分け数を集計します。
    $stmt = $pdo->query("
        SELECT
            user_id,
            SUM(CASE WHEN result = 'win' THEN 1 ELSE 0 END) AS win_count,
            SUM(CASE WHEN result = 'lose' THEN 1 ELSE 0 END) AS lose_count,
            SUM(CASE WHEN result = 'draw' THEN 1 ELSE 0 END) AS draw_count
        FROM
            battle_histories
        GROUP BY
            user_id
    ");

    $summaries = $stmt->fetchAll();

    if (empty($summaries)) {
        echo "No new battle histories to summarize.\n";
        exit;
    }

    // --- トランザクション開始 ---
    $pdo->beginTransaction();

    // --- 集計結果をbattle_summariesテーブルに保存 ---
    // ON DUPLICATE KEY UPDATE を使用して、既存のレコードは更新、新規レコードは挿入します。
    // これにより、バッチを何度実行してもデータが整合性を保ちます。
    $upsertStmt = $pdo->prepare("
        INSERT INTO battle_summaries (user_id, win_count, lose_count, draw_count, total_battles, win_rate, `rank`, updated_at)
        VALUES (:user_id, :win_count, :lose_count, :draw_count, :total_battles, :win_rate, 0, NOW())
        ON DUPLICATE KEY UPDATE
            win_count = VALUES(win_count),
            lose_count = VALUES(lose_count),
            draw_count = VALUES(draw_count),
            total_battles = VALUES(total_battles),
            win_rate = VALUES(win_rate),
            updated_at = NOW() 
    ");

    foreach ($summaries as $summary) {
        $total_battles = $summary['win_count'] + $summary['lose_count'] + $summary['draw_count'];
        $win_rate = ($total_battles > 0) ? ($summary['win_count'] / $total_battles) * 100 : 0;

        $upsertStmt->execute([
            ':user_id' => $summary['user_id'],
            ':win_count' => $summary['win_count'],
            ':lose_count' => $summary['lose_count'],
            ':draw_count' => $summary['draw_count'],
            ':total_battles' => $total_battles,
            ':win_rate' => $win_rate,
        ]);
    }

    // --- ランク付け処理 ---
    // 勝率(win_rate)と合計対戦数(total_battles)を降順でソートし、ランクを決定します。
    // 同率の場合はuser_idの昇順で順位を安定させます。
    $rankStmt = $pdo->query("
        SELECT user_id FROM battle_summaries ORDER BY win_rate DESC, total_battles DESC, user_id ASC
    ");
    $rankedUsers = $rankStmt->fetchAll();

    $updateRankStmt = $pdo->prepare("
        UPDATE battle_summaries SET `rank` = :rank WHERE user_id = :user_id
    ");

    $rank = 1;
    foreach ($rankedUsers as $user) {
        $updateRankStmt->execute([':rank' => $rank, ':user_id' => $user['user_id']]);
        $rank++;
    }

    // --- コミット ---
    $pdo->commit();

    echo "Successfully summarized " . count($summaries) . " players' battle histories.\n";
    echo "Ranking updated for " . count($rankedUsers) . " players.\n";

} catch (PDOException $e) {
    // エラーが発生した場合はロールバック
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // エラーメッセージをログに出力
    error_log("Database error: " . $e->getMessage());
    echo "An error occurred: " . $e->getMessage() . "\n";
    exit(1); // エラー終了
}

echo "Batch processing finished: " . date('Y-m-d H:i:s') . "\n";