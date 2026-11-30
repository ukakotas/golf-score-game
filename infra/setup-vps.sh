#!/usr/bin/env bash
# =============================================================================
# ゴルフ スコアゲームを VPS（Ubuntu + nginx）に置く（サーバー上で1回だけ実行）
#   sudo bash setup-vps.sh --domain golf.example.jp --email you@example.jp
# 流れ: GitHub から取得 → nginx の設定 → HTTPS 証明書 → 更新コマンドを用意
# このアプリはファイルを置くだけで動く（データベースや常駐プログラムは不要）
# =============================================================================
set -euo pipefail

DOMAIN=""
EMAIL=""
REPO="https://github.com/ukakotas/golf-score-game.git"
DIR="/var/www/golf-score-game"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --domain) DOMAIN="${2:-}"; shift 2 ;;
    --email)  EMAIL="${2:-}";  shift 2 ;;
    *) echo "知らない指定です: $1" >&2; exit 1 ;;
  esac
done

[[ $EUID -eq 0 ]] || { echo "sudo を付けて実行してください" >&2; exit 1; }
[[ -n "$DOMAIN" ]] || { echo "--domain を指定してください（例: --domain golf.example.jp）" >&2; exit 1; }
[[ -n "$EMAIL" ]]  || { echo "--email を指定してください（HTTPS 証明書の期限のお知らせ用）" >&2; exit 1; }

step() { echo; echo "== $*"; }

step "1/4 必要な道具の確認（nginx・git・HTTPS 証明書の道具）"
need=()
command -v nginx   >/dev/null || need+=(nginx)
command -v git     >/dev/null || need+=(git)
command -v certbot >/dev/null || need+=(certbot python3-certbot-nginx)
if [[ ${#need[@]} -gt 0 ]]; then
  apt-get update -y
  apt-get install -y "${need[@]}"
fi

step "2/4 GitHub からアプリを取得（公開リポジトリなので鍵は不要）"
if [[ -d "$DIR/.git" ]]; then
  git -C "$DIR" pull --ff-only
else
  mkdir -p "$(dirname "$DIR")"
  git clone --depth 1 "$REPO" "$DIR"
fi
chmod -R a+rX "$DIR"

step "3/4 nginx の設定（$DOMAIN）"
cat > /etc/nginx/sites-available/golf-score-game <<NGINX
# ゴルフ スコアゲーム（静的ファイルだけ）。HTTPS の設定は certbot が自動で追記する
server {
    listen 80;
    listen [::]:80;
    server_name $DOMAIN;

    root $DIR;
    index index.html;

    # .git や infra などの中身は外に見せない
    location ~ /\.(?!well-known) { deny all; }
    location ^~ /infra/ { deny all; }

    # アプリ本体と更新の仕組みは毎回新しいものを確認させる
    location = /index.html { add_header Cache-Control "no-cache"; }
    location = /sw.js      { add_header Cache-Control "no-cache"; }
    location = /manifest.webmanifest { add_header Cache-Control "no-cache"; }

    location / { try_files \$uri \$uri/ /index.html; }
}
NGINX
ln -sf /etc/nginx/sites-available/golf-score-game /etc/nginx/sites-enabled/golf-score-game
nginx -t
systemctl reload nginx

step "4/4 HTTPS 証明書（自動更新つき）と更新コマンド"
certbot --nginx --non-interactive --agree-tos --no-eff-email -m "$EMAIL" -d "$DOMAIN" --redirect

cat > /usr/local/bin/golf-deploy <<DEPLOY
#!/usr/bin/env bash
# ゴルフ スコアゲームを GitHub の最新にする:  sudo golf-deploy
set -euo pipefail
git -C "$DIR" pull --ff-only
chmod -R a+rX "$DIR"
echo "== 更新しました（\$(git -C "$DIR" log -1 --format='%h %s')）"
DEPLOY
chmod 0755 /usr/local/bin/golf-deploy

echo
echo "== 完了: https://$DOMAIN/ を開いて確認してください"
echo "   以降の更新は  sudo golf-deploy  の1行だけです"
