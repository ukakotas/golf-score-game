# App Store に出す手順（握り計算）

アプリの中身は今の Web 版（index.html / score.html / oly.html）と同じ。Capacitor で iPhone アプリにしている。
組み立てと TestFlight への送信は GitHub Actions（Mac 環境）で行うので、手元の Mac は要らない。

- バンドル ID：`jp.newtypesign.nigiri`
- 表示名：握り計算
- iPhone 専用・縦画面のみ
- サーバーの呼び出し（みんなで入力・ゴルフ場の共有・利用回数）は https://newtype-sign.jp/nigiri/ に向ける（`infra/build-app-www.mjs`）
- プライバシーポリシー：https://newtype-sign.jp/nigiri/privacy.html （`privacy.html` を本番に上げること）

## 1. 最初に1回だけ（Apple 側の準備）

### 1-1. Team ID を控える
https://developer.apple.com/account →「メンバーシップの詳細」の **チームID**（英数字10文字）。

### 1-2. バンドル ID を登録する
https://developer.apple.com/account/resources/identifiers/list →「＋」→ App IDs → App →
- Description：`Nigiri Keisan`
- Bundle ID：Explicit で `jp.newtypesign.nigiri`
- Capabilities はそのまま → 登録

### 1-3. App Store Connect にアプリを作る
https://appstoreconnect.apple.com →「アプリ」→「＋」→「新規App」
- プラットフォーム：iOS
- 名前：`握り計算`（使われていたら「握り計算 ゴルフ」など）
- 言語：日本語
- バンドル ID：`jp.newtypesign.nigiri`
- SKU：`nigiri-keisan-001`
- アクセス：フルアクセス

### 1-4. App Store Connect API キーを作る
App Store Connect →「ユーザとアクセス」→「統合」→「App Store Connect API」→「チームキー」→「＋」
- 名前：`GitHub Actions`
- アクセス：**Admin**（署名の証明書を自動で作るために必要）
- 作ったら **Issuer ID** と **キーID** を控え、`AuthKey_XXXXXXXXXX.p8` を**1回だけ**ダウンロードできるので保存する

### 1-5. GitHub に Secrets を登録する
https://github.com/ukakotas/golf-score-game/settings/secrets/actions →「New repository secret」を4つ

| Name | 値 |
|---|---|
| `APPLE_TEAM_ID` | 1-1 のチームID |
| `ASC_KEY_ID` | 1-4 のキーID |
| `ASC_ISSUER_ID` | 1-4 の Issuer ID |
| `ASC_KEY_P8` | `.p8` ファイルをテキストエディタで開いた中身（`-----BEGIN PRIVATE KEY-----` から `-----END PRIVATE KEY-----` まで全部） |

キーや ID はチャット・メール・ファイルに書かないこと（Secrets にだけ入れる）。

## 2. 組み立てて TestFlight に送る（毎回）

1. https://github.com/ukakotas/golf-score-game/actions →「iPhone アプリ」→「Run workflow」
2. 10〜20分で緑のチェックになれば成功。App Store Connect の「TestFlight」に数分〜30分で出る
3. iPhone の TestFlight アプリで入れて動作確認（みんなで入力・ゴルフ場検索も試す）

ビルド番号は自動で増える。バージョン（1.0）を上げるときは `ios/App/App.xcodeproj/project.pbxproj` の `MARKETING_VERSION`。

## 3. 審査に出す（ストアの情報）

App Store Connect のアプリのページで入れる。

- **サブタイトル**（30文字まで）：ゴルフのオリ・ラス・ホールマッチ計算
- **カテゴリ**：スポーツ（サブ：ユーティリティ）
- **プロモーションテキスト**：仲間とのラウンドがもっと楽しく。オリンピック・ラスベガス・ホールマッチの点数を、1台のスマホで自動計算。
- **説明文**：

```
ゴルフ仲間とのサイドゲームの点数を、自動で計算するアプリです。

■ オリンピック
ダイヤ・金・銀・銅・鉄のメダルや、砂・竿・バーディーなどの加点・減点をタップするだけ。ホールごとの倍率にも対応。

■ ラスベガス
ペアの打数から2桁の数字を作り、バーディーでのひっくり返しや引き分けの持ち越しまで自動で計算。チーム分けは固定・1423・右左・中外から選べて、くじ引きで打順も決められます。3人でも遊べます。

■ ホールマッチ
合計打数での勝負も記録できます。

■ 便利な機能
・1番／10番スタートどちらにも対応
・ゴルフ場ごとのパーを登録して次から選ぶだけ
・みんなで入力：同じ組のスマホで同じラウンドを共有
・集計を LINE などにコピー
・電波の弱いコースでも動きます

※ このアプリはゲームの点数（ポイント）を計算するためのものです。金銭のやりとりを目的としたものではありません。
```

- **キーワード**（100文字まで）：ゴルフ,オリンピック,ラスベガス,ホールマッチ,スコア,握り,サイドゲーム,ニアピン,ドラコン,コンペ,計算
- **サポートURL**：https://newtype-sign.jp/nigiri/
- **プライバシーポリシーURL**：https://newtype-sign.jp/nigiri/privacy.html
- **年齢制限**：質問はすべて「なし」→ 4+（賭博の質問も「なし」。実際のお金を賭ける機能はないため）
- **著作権**：2026 （開発者名）
- **スクリーンショット**：6.9インチ（1320×2868）。`docs/appstore/` に見本2枚。入力中・集計の画面は、iPhone（Pro Max）で実際に遊んだ画面を撮るのが一番よい
- **App のプライバシー**（「データの収集」）
  - 「ユーザコンテンツ → その他のユーザコンテンツ」：はい（みんなで入力のスコア）。ユーザに関連付けない・トラッキングに使わない・用途は「App の機能」
  - 「使用状況データ → 製品の操作」：はい（利用回数）。関連付けない・トラッキングに使わない・用途は「分析」
  - ほかはすべて「収集しない」
- **審査メモ**（App Review Information → メモ）：

```
ゴルフのサイドゲーム（オリンピック・ラスベガス・ホールマッチ）の点数を計算するアプリです。ログインは不要です。
試し方：最初の画面で「スタート」→ 人数とチーム分け（例：固定）を選んで「スタート」→ 各プレーヤーの打数とメダルをタップすると、点数が自動で計算されます。
点数は「ポイント」で、金銭のやりとりの機能はありません。
```

## 4. 審査で気をつけること

- **4.2 最低限の機能**：「Web を包んだだけ」と見られないよう、電波なしで動くこと・端末に保存すること・計算機能が主であることを説明文と審査メモで伝える
- **5.3 賭博**：「円」や金額の表示は入れない（今は「ポイント」）。説明文でも賭けを連想させる書き方をしない
- 落ちた場合は、理由の文面をそのまま Claude に渡して直す

## 5. Codex での点検（Mac で）

```bash
cd golf-score-game && git pull
codex exec --sandbox read-only "infra/build-app-www.mjs・capacitor.config.json・ios/App/App/Info.plist・.github/workflows/ios.yml・privacy.html を点検して、App Store 審査で落ちそうな点・iPhone アプリで動かなくなりそうな点・安全上の問題を、重要な順に日本語で挙げて"
```
