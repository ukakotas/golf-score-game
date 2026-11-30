<?php
// 握り計算：利用回数のカウント（さくらのサーバー用）
// 回数は公開フォルダの外（~/nigiri-data/counts.json）に保存するので、上げ直しても消えない
header('Cache-Control: no-store');
header('Content-Type: text/plain; charset=utf-8');
$allowed = ['view', 'start', 'cont', 'oly'];
$e = isset($_GET['e']) ? $_GET['e'] : '';
if (!in_array($e, $allowed, true)) { http_response_code(204); exit; }
$u = isset($_GET['u']) ? preg_replace('/[^a-z0-9]/', '', strtolower($_GET['u'])) : '';
$u = substr($u, 0, 24);

$dir = dirname(__DIR__, 2) . '/nigiri-data';
if (!is_dir($dir)) { @mkdir($dir, 0700, true); }
$file = $dir . '/counts.json';

$fp = @fopen($file, 'c+');
if (!$fp) { http_response_code(204); exit; }
flock($fp, LOCK_EX);
$raw = stream_get_contents($fp);
$data = $raw ? json_decode($raw, true) : [];
if (!is_array($data)) { $data = []; }

date_default_timezone_set('Asia/Tokyo');
$day = date('Y-m-d');
if (!isset($data[$day])) { $data[$day] = ['view' => 0, 'start' => 0, 'cont' => 0, 'oly' => 0, 'people' => []]; }
$data[$day][$e] = (isset($data[$day][$e]) ? $data[$day][$e] : 0) + 1;
if ($u !== '') {
  $h = substr(hash('sha256', $u), 0, 12);
  if (!in_array($h, $data[$day]['people'], true)) { $data[$day]['people'][] = $h; }
}

ftruncate($fp, 0);
rewind($fp);
fwrite($fp, json_encode($data));
fflush($fp);
flock($fp, LOCK_UN);
fclose($fp);
http_response_code(204);
