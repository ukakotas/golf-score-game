# 握り計算（ゴルフ スコアゲーム）まとめ

最終更新：2026-12-06（v60）

## 1. どこにあるか

| もの | 場所 | 状態 |
|---|---|---|
| **正本（いちばん新しいプログラム）** | GitHub `ukakotas/golf-score-game` の `main` | ここだけを直す |
| 公開ページ（GitHub Pages） | https://ukakotas.github.io/golf-score-game/ | `main` に置くと数分で自動反映 |
| 公開ページ（自社・本番） | https://newtype-sign.jp/nigiri/ | さくらのレンタルサーバー `/home/newtype-sign/www/nigiri`。Cyberduck（履歴の newtype-sign.sakura.ne.jp – SFTP）で `score.html` と `sw.js` などを上書き。佐藤さんはターミナル操作が苦手なので、スクリプトより Cyberduck を使う |
| お試し用の Claude のリンク（artifact） | claude.ai/artifact/GW89NEZbamUuHR4x8otJcM | **古い版。使わない** |

## 2. セッションの分担

| セッション | やったこと | これから |
|---|---|---|
| 「ゴルフゲームアプリ開発」（session_019JRZMsrovvtB8EL4oa8WHq） | 最初の版〜11/30夜：オリンピック・ラスベガス・加点減点・持ち越し・チーム分け（固定/1423/右左/中外）・3人ラス・スタートホール（1番/10番）・くじ引き・見た目（ブライト）・強弱の整理・GitHub公開・さくら/VPS用スクリプト・別のClaudeによる点検と修正 | **アプリの修正はしない**（ぶつかり防止） |
| もう一つのセッション（session_019JRZMr9p5PahkzBbj1LGKJ） | 12/1早朝〜12/5：アプリ名「握り計算」・お寿司アイコン・最初のメニュー画面（index.html）・本体を score.html に・オリ集計のみ（oly.html）・ホールマッチ・ニアピン/ドラコン・オリンピックレギュレーション・ポイント欄・LINEプレビュー画像・利用回数カウンター（count.php / stats.php）・みんなで入力・点数を隠す・急な加点減点・一覧の前半/後半/全部・マロ〜ン改名（v60） | 12/6 から Mac の Claude Code に引き継ぎ |
| Mac の Claude Code（12/6〜） | — | **ここで続ける**。Codex での点検もここから |

作業を始めるときは、必ず最初に `git pull` してから直すこと。

## 3. ファイル

| ファイル | 役割 |
|---|---|
| `index.html` | 最初の画面（メニュー：スコアを入れて遊ぶ／集計だけ／つづきから） |
| `score.html` | スコア入力・オリ／ラス／ホールマッチの計算・集計・設定（本体） |
| `oly.html` | オリンピックの集計だけのページ |
| `sync.php` / `qr.js` | 「みんなで入力」：同じラウンドを複数のスマホで共有（サーバーの `~/nigiri-data/rounds/` に保存）と、QRコードを作る部品（MIT） |
| `count.php` / `stats.php` | 利用回数のカウンターと、鍵付きの集計ページ（さくら用。PHP が動くサーバーでだけ動く） |
| `manifest.webmanifest` / `sw.js` / `icons/` | ホーム画面に追加・電波なしで動く仕組み・アイコン（`og.png` は LINE 用プレビュー） |
| `infra/deploy-sakura.sh` | さくらのレンタルサーバーへ送るスクリプト（Mac で実行） |
| `infra/setup-vps.sh` | さくらの VPS（nginx）に置く場合のスクリプト（今は使っていない） |

## 4. 公開のしかた

**GitHub Pages**：`main` に push すれば自動で反映。

**さくらのレンタルサーバー（newtype-sign.jp/nigiri/）**：Mac のターミナルで

```bash
git clone --depth 1 https://github.com/ukakotas/golf-score-game.git
cd golf-score-game
bash infra/deploy-sakura.sh            # 1回目
bash infra/deploy-sakura.sh --update   # 2回目以降（先に git pull）
```

- 鍵 `~/.ssh/sakura_newtype` を使う。フォルダ705・ファイル604にそろえる。
- 既存のフォルダがあれば止まる（ほかのサイトを上書きしない）。`--update` はこのアプリのフォルダのときだけ上書き。
- スマホに古い版が残らないよう、変更のたびに `sw.js` の `CACHE` の番号を上げる。

## 5. 決まっているルール（計算）

- **オリンピック**：ダイヤ5（何人でも）・金4・銀3・銅2・鉄1（各1人）。精算は「自分の点×人数−全員の合計」。ホールごとの倍率（初期値×2、1〜99）。
- **加点・減点**：砂+3・竿+3（宣言して入れた）・バーディー+5（打数で自動）・逆噴−3・マロ〜ン−3（オプション）。名前と点数は自由に変更・追加できる。
- **ラスベガス**：少ない打数が十の位（親）、多い方が一の位（子）。片方だけバーディーなら相手の数字をひっくり返す。点差は5点単位に切り上げ（差1→5、差12→15）。
- **引き分け**：持ち越し（×2→×3…など選べる）。前半の最後のホールで「持ち越す／そこで終わり」をその場で選ぶ。持ち越し中は同じペアのまま（設定で変更可）。
- **チーム分け**：固定／1423／右左／中外。スタートホールで決め、後半は「前半と同じ」か「変更」。途中で「ペアを変える」もできる。くじ引きで打順・ペアを決められる。
- **3人ラス**：1人対2人（1人側は自分の数字を2つ並べる、またはゴースト）。1人側は2倍でやり取り。
- **ポイント**：オリ1点=100P、ラス1点=50P（50きざみで変更）。「円」は使わない。
- スタートホールは1番か10番。10番スタートは10→18→1→9の順で計算する。

## 6. まだ残っていること

1. ~~さくら用スクリプトが PHP を送らない~~：`*.php` と `qr.js` も送るよう対応済み（12/1）。
2. **Codex での点検**：OpenAI の API キーが未登録のため未実施。作業環境の設定 → Network secrets に `api.openai.com` のキーを登録すれば、新しいセッションで実施できる。
3. **App Store 版**：未着手。案は「今の Web アプリを Capacitor で iPhone アプリにする」。Apple Developer Program（年会費）と Mac（Xcode）が必要。アプリ内で金額（円）を出さないこと。
4. **ゴルフ場のパー**：楽天GORA の API はホールごとのパーを返さない（合計パーのみ）。今は「自分で登録して次から選ぶ」方式。
5. **作業環境に追加した通信の許可**（Default 環境）：`webservice.rakuten.co.jp`・`reserve.golfdigest.co.jp`・`shotnavi.jp`。不要なら作業環境の設定から消せる。

## 7. 12/5 時点の状態（引き継ぎメモ）

- 本番・GitHub とも **v60**（`sw.js` の CACHE = golf-score-v60）。直したら毎回番号を上げる。
- 最近の追加（v55〜v60）
  - 「点数を隠す／点数を出す」ボタン（localStorage `nigiri.hide`）
  - ホールごとの「急な加点・減点」（`holes[h].adj[i]`、−99〜99）
  - オリンピックレギュレーション内でメダル点数を変更、各欄に「閉じる」
  - 一覧入力のセルのポップアップに「次へ ▶」と「金・バーディーなどの点数を変える ›」
  - 一覧の「前半／後半／全部」切り替え（前半が埋まると後半を表示）
  - 「マロン」→「マロ〜ン」（保存済みの設定も読み込み時に置き換え。点数は id `maron` で数えるので記録に影響なし）
- 本番に上げたあとは `https://newtype-sign.jp/nigiri/score.html?v=…` を no-store で取り、変更内容と sw の番号を確かめる。
- 未決：レギュレーションの上のボタン名を「オリの点数（金・バーディーなど）」に変えるか（佐藤さんの返事待ち）。
- 楽天GORA の API 登録：webservice.rakuten.co.jp が 12/3 から 503。2026年に API が openapi.rakuten.co.jp に移り、アプリの再登録が必要になった。新しい登録ページを探すところから。
- 使い方ガイド PDF（17ページ）は作業用クラウドで作成（build.py / pdf.py / m3.py）。リポジトリには入っていない。

## 8. Codex で点検するとき

Mac の Claude Code から、OpenAI の Codex CLI（ChatGPT アカウントでログイン）を使う。

1. `codex --version` で入っているか確かめる。なければ `npm i -g @openai/codex` → `codex login`（ブラウザで ChatGPT にログイン）。
2. 点検は読み取りだけで頼む：`codex exec --sandbox read-only "score.html の計算（オリンピック・ラスベガス・ホールマッチ・持ち越し・10番スタート）と sync.php の安全性を点検して、問題を重要な順に日本語で挙げて"`
3. Codex の指摘は Claude Code が確かめてから直す。直したら `sw.js` の番号を上げ、GitHub に push、本番は Cyberduck で上書き。
