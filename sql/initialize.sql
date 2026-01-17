-- 1. 既存のテーブルを削除（新しく作り直す場合）
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS server_slots;
DROP TABLE IF EXISTS user_items;
DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 2. ユーザーテーブル
-- 放置報酬を計算するために logs, sudo_coins, last_update を追加しています
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    user_name VARCHAR(50) NOT NULL UNIQUE,
    logs BIGINT DEFAULT 0,                 -- 蓄積されたログ（経験値的なリソース）
    sudo_coins INT DEFAULT 1000,           -- ガチャ等で使う通貨
    last_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- 最後にログを計算した時間
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. アイテム（カード）マスターテーブル
CREATE TABLE items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(100) NOT NULL,
    item_type ENUM('CPU', 'MEM', 'OS', 'CMD') NOT NULL, -- パーツの種類
    rarity ENUM('N', 'R', 'SR', 'SSR') NOT NULL,        -- レアリティ
    base_log_rate INT DEFAULT 0,                        -- 1分あたりのログ生成量
    base_power INT DEFAULT 0,                           -- バトルでの強さ
    description TEXT
);

-- 4. ユーザー所持アイテムテーブル
CREATE TABLE user_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_id INT NOT NULL,
    level INT DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(item_id)
);

-- 5. サーバー装着スロット（案Cのキモ）
CREATE TABLE server_slots (
    user_id INT PRIMARY KEY,
    cpu_user_item_id INT DEFAULT NULL,
    mem_user_item_id INT DEFAULT NULL,
    os_user_item_id INT DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (cpu_user_item_id) REFERENCES user_items(id),
    FOREIGN KEY (mem_user_item_id) REFERENCES user_items(id),
    FOREIGN KEY (os_user_item_id) REFERENCES user_items(id)
);

-- 6. 初期マスターデータの投入（サンプル）
INSERT INTO items (item_name, item_type, rarity, base_log_rate, base_power, description) VALUES
('Pentium 4', 'CPU', 'N', 5, 10, '古いCPU。ログの生成速度は遅い。'),
('Core i9', 'CPU', 'SR', 50, 100, '高性能CPU。大量のログを処理できる。'),
('8GB DDR4', 'MEM', 'N', 2, 5, '標準的なメモリ。'),
('64GB DDR5', 'MEM', 'SSR', 30, 80, '爆速メモリ。サーバーの安定感が違う。'),
('Ubuntu 22.04', 'OS', 'R', 10, 20, '使いやすい定番OS。'),
('Arch Linux', 'OS', 'SSR', 100, 50, '構成が難しいが、極めれば最強のログ生成効率を誇る。');