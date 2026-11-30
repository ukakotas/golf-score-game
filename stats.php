<?php
// 握り計算：利用回数の集計ページ（佐藤さん専用。アドレスを知っている人だけが見られる）
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
$k = isset($_GET['k']) ? (string)$_GET['k'] : '';
if (hash('sha256', $k) !== '5bc95d465470122922913d8e89697fa9971ef1accf5bd1cbee4b5c5e0df53662') { header('HTTP/1.0 404 Not Found'); exit('Not Found'); }
date_default_timezone_set('Asia/Tokyo');
$file = dirname(dirname(dirname(__FILE__))) . '/nigiri-data/counts.json';
setcookie('nigiri_me', '1', time() + 3650 * 86400, '/');
if (isset($_POST['reset']) && $_POST['reset'] === '1') { if (is_file($file)) { file_put_contents($file, '{}'); } header('Location: stats.php?k=' . rawurlencode($k)); exit; }
$data = is_file($file) ? json_decode(file_get_contents($file), true) : array();
if (!is_array($data)) { $data = array(); }
$seen = (isset($data['_seen']) && is_array($data['_seen'])) ? count($data['_seen']) : 0;
unset($data['_seen']);
foreach ($data as $dd => $d) { if (!is_array($d)) { unset($data[$dd]); } }
if (!$seen) { $all = array(); foreach ($data as $d) { if (isset($d['people'])) { foreach ($d['people'] as $ph) { $all[$ph] = 1; } } } $seen = count($all); }
krsort($data);
$tot = array('view' => 0, 'start' => 0, 'cont' => 0, 'oly' => 0);
foreach ($data as $d) { foreach ($tot as $kk => $v) { $tot[$kk] += isset($d[$kk]) ? $d[$kk] : 0; } }

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?><!DOCTYPE html>
<html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>握り計算 利用回数</title>
<style>
body{margin:0;background:#f2f7f4;color:#0b0f0d;font:15px/1.5 -apple-system,"Hiragino Sans",system-ui,sans-serif;font-variant-numeric:tabular-nums}
header{background:#00a04a;color:#fff;padding:14px 16px}h1{margin:0;font-size:18px}
main{max-width:640px;margin:0 auto;padding:14px}
.tiles{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.t{background:#fff;border:1.5px solid #0b0f0d;border-radius:14px;padding:10px 12px}.t b{display:block;font-size:26px}.t span{font-size:12px;color:#4a5550;font-weight:700}
table{width:100%;border-collapse:collapse;background:#fff;border:1.5px solid #0b0f0d;border-radius:14px;overflow:hidden;margin-top:14px;font-size:14px}
th,td{padding:8px;text-align:right;border-bottom:1px solid #cfdcd5}th:first-child,td:first-child{text-align:left}th{font-size:12px;color:#4a5550}
p{font-size:12px;color:#4a5550}
</style></head><body>
<header><h1>握り計算 利用回数</h1></header>
<main>
<div class="tiles">
<div class="t" style="grid-column:1/-1"><span>これまでに使った人（スマホの台数）</span><b><?php echo h(number_format($seen)) ?>人</b></div>
<div class="t"><span>最初の画面が開かれた回数</span><b><?php echo h(number_format($tot['view'])) ?></b></div>
<div class="t"><span>新しいラウンドを始めた回数</span><b><?php echo h(number_format($tot['start'])) ?></b></div>
<div class="t"><span>つづきから</span><b><?php echo h(number_format($tot['cont'])) ?></b></div>
<div class="t"><span>オリンピック集計のみ</span><b><?php echo h(number_format($tot['oly'])) ?></b></div>
</div>
<table><thead><tr><th>日付</th><th>新規</th><th>人数</th><th>開いた</th><th>開始</th><th>つづき</th><th>オリのみ</th></tr></thead><tbody>
<?php foreach ($data as $day => $d): ?>
<tr><td><?php echo h($day) ?></td><td><?php echo h(isset($d['new']) ? $d['new'] : '-') ?></td><td><?php echo h(count(isset($d['people']) ? $d['people'] : array())) ?></td><td><?php echo h(isset($d['view']) ? $d['view'] : 0) ?></td><td><?php echo h(isset($d['start']) ? $d['start'] : 0) ?></td><td><?php echo h(isset($d['cont']) ? $d['cont'] : 0) ?></td><td><?php echo h(isset($d['oly']) ? $d['oly'] : 0) ?></td></tr>
<?php endforeach; ?>
<?php if (!$data): ?><tr><td colspan="7" style="text-align:center">まだ記録がありません</td></tr><?php endif; ?>
</tbody></table>
<p>このページを開いた端末（佐藤さんのスマホやパソコン）は、回数に入りません。使っている端末ごとに一度このページを開いておいてください。</p>
<form method="post" onsubmit="return confirm('回数をすべて0に戻しますか？')"><input type="hidden" name="reset" value="1"><button style="margin-top:6px;padding:8px 14px;border:1.5px solid #0b0f0d;border-radius:10px;background:#fff;font:inherit;font-size:13px">回数を0に戻す</button></form>
<p>「新規」はその日に初めて使った人、「人数」はその日に使った人の数です（スマホの台数で数えるので、だいたいの人数）。同じ人が何度開いても1人と数えます。名前や場所などは記録していません。</p>
</main></body></html>
