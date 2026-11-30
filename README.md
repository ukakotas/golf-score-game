# ゴルフ スコアゲーム

ゴルフのサイドゲーム「オリンピック」と「ラスベガス」を、1台のスマホでまとめて記録・集計するWebアプリです。

## 使い方
- 公開ページをスマホで開き、共有メニューの「ホーム画面に追加」でアプリのように使えます。
- 一度開けば、電波がない所でも動きます。
- スコアや設定は、そのスマホのブラウザの中だけに保存されます。

## 主な機能
- オリンピック（ダイヤ・金・銀・銅・鉄）、砂・竿・バーディー・逆噴などの加点／減点、ホールごとの倍率
- ラスベガス（4人／3人）、チーム決め（固定・1423・右左・中外）、バーディーでひっくり返し、点差の5点切り上げ、引き分けの持ち越し
- 前半・後半でやるゲームを選択、ゴルフ場ごとのパー登録、集計とコピー

## ファイル
- `index.html` … 最初の画面（メニュー）
- `score.html` … スコアを入れて遊ぶアプリ本体
- `oly.html` … オリンピックの集計だけ
- `manifest.webmanifest`, `sw.js`, `icons/` … ホーム画面追加・オフライン用

## さくらのレンタルサーバーに置く（newtype-sign.jp）
Mac のターミナルで実行する（鍵 `~/.ssh/sakura_newtype` を使う）。

```bash
git clone --depth 1 https://github.com/ukakotas/golf-score-game.git
cd golf-score-game
bash infra/deploy-sakura.sh
```

- `https://newtype-sign.jp/nigiri/` に公開される（別の名前にするなら `bash infra/deploy-sakura.sh 名前`）
- 既存のフォルダがあれば止まる（他のサイトを上書きしない）
- 更新するときは `git pull` してから `bash infra/deploy-sakura.sh --update`

## 自社のVPSに置く（さくらのVPS など。Ubuntu + nginx）
1. ドメインの DNS で、使うアドレス（例：`golf.example.jp`）をVPSのIPアドレスに向ける（A レコード）
2. サーバーにログインして、次の2行を実行する（`--domain` と `--email` は自分のものに置き換える）

```bash
curl -fsSL https://raw.githubusercontent.com/ukakotas/golf-score-game/main/infra/setup-vps.sh -o setup-vps.sh
sudo bash setup-vps.sh --domain golf.example.jp --email you@example.jp
```

3. `https://golf.example.jp/` を開いて確認する
4. 以降、GitHub を更新したら、サーバーで `sudo golf-deploy` を実行すると最新になる

スクリプトがすること：アプリの取得（`/var/www/golf-score-game`）→ nginx の設定 → HTTPS 証明書（自動更新）→ 更新コマンド `golf-deploy` の用意。
同じサーバーで動いている他のサイト（CMS など）の設定には触りません。
