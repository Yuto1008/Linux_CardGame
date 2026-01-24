CREATE USER IF NOT EXISTS 'data_user'@'%' IDENTIFIED BY 'data';
GRANT ALL PRIVILEGES ON * . * TO 'data_user'@'%';
alter user 'data_user'@'%' identified with mysql_native_password by 'data';

CREATE DATABASE IF NOT EXISTS linux_card_db
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE linux_card_db;


SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS user_gacha_histories;
DROP TABLE IF EXISTS gacha_items;
DROP TABLE IF EXISTS server_slots;
DROP TABLE IF EXISTS user_items;
DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;


CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    user_name VARCHAR(50) NOT NULL UNIQUE,
    logs BIGINT DEFAULT 0,
    sudo_coins INT DEFAULT 1000,
    last_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(100) NOT NULL,
    item_type ENUM('CPU', 'MEM', 'OS', 'CMD') NOT NULL,
    rarity ENUM('N', 'R', 'SR', 'SSR') NOT NULL,
    base_log_rate INT DEFAULT 0,
    base_power INT DEFAULT 0,
    description TEXT
);


CREATE TABLE user_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_id INT NOT NULL,
    level INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(item_id)
);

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

CREATE TABLE gacha_items (
    gacha_id INT,
    item_id INT,
    weight INT,
    PRIMARY KEY (gacha_id, item_id),
    FOREIGN KEY (item_id) REFERENCES items(item_id)
);

CREATE TABLE user_gacha_histories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    gacha_id INT NOT NULL,
    item_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(item_id)
);

INSERT INTO items (item_name, item_type, rarity, base_log_rate, base_power, description) VALUES
('Pentium 4', 'CPU', 'N', 5, 10, '古いCPU。ログ生成が遅い。'),
('Core i9', 'CPU', 'SR', 50, 100, '高性能CPU。'),
('8GB DDR4', 'MEM', 'N', 2, 5, '標準メモリ。'),
('64GB DDR5', 'MEM', 'SSR', 30, 80, '爆速メモリ。'),
('Ubuntu 22.04', 'OS', 'R', 10, 20, '定番Linux。'),
('Arch Linux', 'OS', 'SSR', 100, 50, '玄人向け最強OS。');

INSERT INTO gacha_items (gacha_id, item_id, weight) VALUES
(1, 1, 400),
(1, 3, 300),
(1, 5, 200),
(1, 2, 90),
(1, 6, 10);

INSERT INTO users (user_name) VALUES ('test_user');

-- 装備スロット初期化
INSERT INTO server_slots (user_id)
SELECT user_id FROM users WHERE user_name = 'test_user';
