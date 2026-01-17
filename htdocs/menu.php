<?php
// データベース接続・セッション開始
require_once 'common.php';

// ユーザーがログイン（選択）されていない場合はユーザー選択画面へ
if (!isset($_SESSION['user_id'])) {
    header('Location: select_user.php');
    exit;
}

$userId = $_SESSION['user_id'];
$message = '';
$earnedLogs = 0;

try {
    $pdo = getDb();

    // 1. 現在のユーザー情報とサーバーの生産効率を取得
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = :id");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();

    if ($user) {
        // --- 放置報酬（ログ生産）の計算 ---
        $now = new DateTime();
        $lastUpdate = new DateTime($user['last_update']);
        $interval = $now->diff($lastUpdate);
        
        // 経過時間を分単位で計算
        $minutesPassed = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i;

        if ($minutesPassed > 0) {
            $logRate = 10; // 1分あたりのログ生産量（パーツによってここを変える）
            $earnedLogs = $minutesPassed * $logRate;

            // データベースのログ残高と最終更新時間を更新
            $updateStmt = $pdo->prepare("UPDATE users SET logs = logs + :earned, last_update = NOW() WHERE user_id = :id");
            $updateStmt->execute([
                ':earned' => $earnedLogs,
                ':id' => $userId
            ]);

            // 表示用に最新データを再取得
            $stmt->execute([':id' => $userId]);
            $user = $stmt->fetch();
            
            $message = "お帰りなさい！不在の間に " . number_format($earnedLogs) . " 行のログが蓄積されました。";
        }
    }
} catch (PDOException $e) {
    $error = "データベースエラー: " . $e->getMessage();
}

$title = 'サーバー管理画面';
require_once 'header.php';
?>

<style>
    .terminal-window {
        background-color: #1e1e1e;
        color: #00ff00;
        font-family: 'Courier New', Courier, monospace;
        padding: 20px;
        border-radius: 8px;
        border: 2px solid #444;
        box-shadow: 0 4px 15px rgba(0,0,0,0.5);
        margin-bottom: 20px;
    }
    .status-bar {
        display: flex;
        justify-content: space-between;
        background: #333;
        padding: 10px;
        color: white;
        border-radius: 5px;
        margin-bottom: 20px;
    }
    .menu-list {
        list-style: none;
        padding: 0;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 10px;
    }
    .menu-item {
        background: #f8f9fa;
        border: 1px solid #ddd;
        padding: 15px;
        text-align: center;
        text-decoration: none;
        color: #333;
        border-radius: 5px;
        transition: 0.3s;
    }
    .menu-item:hover {
        background: #e9ecef;
        transform: translateY(-2px);
    }
    .log-added {
        color: #ff0;
        font-weight: bold;
    }
</style>

<div class="status-bar">
    <span>👤 ユーザー: <strong><?php echo htmlspecialchars($user['user_name']); ?></strong></span>
    <span>💰 Sudoコイン: <strong><?php echo number_format($user['sudo_coins']); ?></strong> SC</span>
    <span>📄 累積ログ: <strong><?php echo number_format($user['logs']); ?></strong> lines</span>
</div>

<?php if ($message): ?>
    <p style="background: #e3f2fd; color: #0d47a1; padding: 15px; border-radius: 5px; border-left: 5px solid #2196f3;">
        <?php echo $message; ?>
    </p>
<?php endif; ?>

<div class="terminal-window">
    <h3>> SYSTEM_STATUS: ONLINE</h3>
    <p>Last Login: <?php echo $user['last_update']; ?></p>
    <p>Current Load: [||||------] 42%</p>
    <p>Log Generation Rate: 10 lines/min</p>
    <p>Server Up Time: 99.9%</p>
    <hr style="border-color: #333;">
    <p class="log-added">>> ログファイルをスキャン中... 正常に稼働しています。</p>
</div>

<h2>実行コマンドを選択してください</h2>
<div class="menu-list">
    <a href="gacha_form.php" class="menu-item">📦 ガチャを引く<br><small>(パーツを入手)</small></a>
    <a href="forge_entrance.php" class="menu-item">🛠 サーバー強化<br><small>(ログを消費して進化)</small></a>
    <a href="battle_entrance.php" class="menu-item">⚔️ セキュリティバトル<br><small>(バグと戦う)</small></a>
    <a href="select_user.php" class="menu-item">👤 ユーザー切替</a>
    <a href="ranking.php" class="menu-item">🏆 ランキング</a>
</div>

<div style="margin-top: 30px; text-align: center;">
    <form action="menu.php" method="get">
        <button type="submit" style="padding: 10px 20px;">画面を更新(ログを回収)</button>
    </form>
</div>

<?php require_once 'footer.php'; ?>