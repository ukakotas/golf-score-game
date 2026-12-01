#!/usr/bin/env bash
# =============================================================================
# 握り計算（ゴルフ スコアゲーム）を さくらのレンタルサーバー（newtype-sign.jp）に置く
# Mac のターミナルで、このリポジトリのフォルダの中から実行する:
#   bash infra/deploy-sakura.sh            → https://newtype-sign.jp/nigiri/
#   bash infra/deploy-sakura.sh 別の名前    → https://newtype-sign.jp/別の名前/
# 初回: フォルダが既にあれば止まる（既存サイトを上書きしないため）
# 更新: 2回目以降は --update を付ける（このアプリのフォルダだけ上書きする）
#   bash infra/deploy-sakura.sh --update
# =============================================================================
set -euo pipefail

KEY="$HOME/.ssh/sakura_newtype"
HOST="newtype-sign@newtype-sign.sakura.ne.jp"
DIR="nigiri"
UPDATE=0
for a in "$@"; do
  case "$a" in
    --update) UPDATE=1 ;;
    -*) echo "知らない指定です: $a" >&2; exit 1 ;;
    *) DIR="$a" ;;
  esac
done
[[ "$DIR" =~ ^[a-zA-Z0-9_-]+$ ]] || { echo "フォルダ名は半角英数字・-・_ だけにしてください" >&2; exit 1; }

cd "$(dirname "$0")/.."
shopt -s nullglob
PAGES=(*.html *.php qr.js)
ICONS=(icons/*)
for f in index.html manifest.webmanifest sw.js; do
  [[ -f "$f" ]] || { echo "ファイルが見つかりません: $f（リポジトリのフォルダで実行してください）" >&2; exit 1; }
done
[[ ${#ICONS[@]} -gt 0 ]] || { echo "icons フォルダが空です" >&2; exit 1; }
[[ -f "$KEY" ]] || { echo "鍵ファイルがありません: $KEY" >&2; exit 1; }

SSH=(ssh -i "$KEY" -o IdentitiesOnly=yes "$HOST")
SCP=(scp -i "$KEY" -o IdentitiesOnly=yes)

echo "== 1/4 置き場所の確認（~/www/$DIR）"
if "${SSH[@]}" "test -e ~/www/$DIR"; then
  if [[ $UPDATE -eq 0 ]]; then
    echo "~/www/$DIR はすでにあります。既存のものを上書きしないため止めました。" >&2
    echo "このアプリの更新なら:  bash infra/deploy-sakura.sh --update" >&2
    exit 1
  fi
  "${SSH[@]}" "test -f ~/www/$DIR/sw.js && grep -q golf-score ~/www/$DIR/sw.js" \
    || { echo "~/www/$DIR はこのアプリのフォルダではないようです。止めました。" >&2; exit 1; }
fi

echo "== 2/4 フォルダを作る"
"${SSH[@]}" "mkdir -p ~/www/$DIR/icons && chmod 705 ~/www/$DIR ~/www/$DIR/icons"

echo "== 3/4 ファイルを送る"
"${SCP[@]}" "${PAGES[@]}" manifest.webmanifest sw.js "$HOST:~/www/$DIR/"
"${SCP[@]}" "${ICONS[@]}" "$HOST:~/www/$DIR/icons/"

echo "== 4/4 権限をそろえる（フォルダ705・ファイル604）"
"${SSH[@]}" "find ~/www/$DIR -type d -exec chmod 705 {} + ; find ~/www/$DIR -type f -exec chmod 604 {} +"

echo
echo "== 完了: https://newtype-sign.jp/$DIR/"
