// iPhone アプリ（Capacitor）に入れるファイルを www/ に作る
//   node infra/build-app-www.mjs
// 元のファイル（index.html など）は変えない。www/ にコピーしてから、アプリ用に次の3つだけ直す。
//   1. サーバーの呼び出し（count.php・courses.php・gora.php・sync.php）を https://newtype-sign.jp/nigiri/ に向ける
//   2. 「みんなで入力」をアプリでも使えるようにする（canShare）
//   3. みんなで入力の共有リンクを本番のアドレスにする（shLink）
// 直す場所が見つからないときは止まる（元のファイルが変わったら、ここも合わせて直す）。
import { readFileSync, writeFileSync, mkdirSync, rmSync, cpSync, readdirSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const OUT = join(ROOT, 'www');
const BASE = 'https://newtype-sign.jp/nigiri/';

rmSync(OUT, { recursive: true, force: true });
mkdirSync(OUT, { recursive: true });

// 画面と部品（PHP・sw.js はアプリに入れない）
const pages = readdirSync(ROOT).filter(f => f.endsWith('.html'));
for (const f of [...pages, 'qr.js', 'manifest.webmanifest']) {
  if (existsSync(join(ROOT, f))) cpSync(join(ROOT, f), join(OUT, f));
}
cpSync(join(ROOT, 'icons'), join(OUT, 'icons'), { recursive: true });

// 1. サーバー呼び出しの向け先（すべての画面の先頭に入れる）
const shim = `<script>/* app-shim */(function(){var B=${JSON.stringify(BASE)};window.NIGIRI_APP=true;var f=window.fetch.bind(window);window.fetch=function(u,o){if(typeof u==='string'&&/^[a-z]+\\.php(\\?|$)/.test(u))u=B+u;return f(u,o)}})();</script>`;

const must = (src, from, to, file) => {
  if (!src.includes(from)) throw new Error(`${file}: 直す場所が見つかりません → ${from.slice(0, 60)}`);
  return src.split(from).join(to);
};

for (const f of pages) {
  let s = readFileSync(join(OUT, f), 'utf8');
  if (!/<head[^>]*>/i.test(s)) throw new Error(`${f}: <head> がありません`);
  s = s.replace(/<head[^>]*>/i, m => m + '\n' + shim);
  if (f === 'score.html') {
    // 2. みんなで入力をアプリでも使う
    s = must(s, "const canShare=/^https?:$/.test(location.protocol)&&!/github\\.io$/.test(location.hostname);", 'const canShare=true;', f);
    // 3. 共有リンクは本番のアドレス
    s = must(s, "location.origin+location.pathname.replace(/[^/]*$/,'')", JSON.stringify(BASE), f);
  }
  writeFileSync(join(OUT, f), s);
}

console.log(`www/ を作りました（${pages.join('・')} ほか）`);
