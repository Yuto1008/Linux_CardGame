# ベースイメージとして公式のPHP-Apacheイメージを使用
FROM php:8.2-apache

# cronとvim（デバッグ用）をインストール
RUN apt-get update && apt-get install -y \
    cron \
    vim

# MySQL用のPHP拡張機能をインストール
RUN docker-php-ext-install pdo_mysql

# コンテナ起動時に実行するスクリプトをコピーして実行権限を付与
COPY entrypoint.sh /usr/local/bin/
# 改行コードをLFに変換
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]