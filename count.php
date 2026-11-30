<?php
// 握り計算：利用回数のカウント（古いPHPでも動く書き方）
header('Cache-Control: no-store');
if (isset($_COOKIE['nigiri_me']) && $_COOKIE['nigiri_me'] === '1') { exit; }
$allowed = array('view', 'start', 'cont', 'oly');
$e = isset($_GET['e']) ? $_GET['e'] : '';
if (!in_array($e, $allowed, true)) { exit; }
$u = isset($_GET['u']) ? substr(preg_replace('/[^a-z0-9]/', '', strtolower($_GET['u'])), 0, 24) : '';
$dir = dirname(dirname(dirname(__FILE__))) . '/nigiri-data';
if (!is_dir($dir)) { @mkdir($dir, 0700); }
$file = $dir . '/counts.json';
$fp = @fopen($file, 'a+');
if (!$fp) { exit; }
flock($fp, LOCK_EX);
fseek($fp, 0);
$raw = '';
while (!feof($fp)) { $raw .= fread($fp, 8192); }
$data = $raw ? json_decode($raw, true) : array();
if (!is_array($data)) { $data = array(); }
date_default_timezone_set('Asia/Tokyo');
$day = date('Y-m-d');
if (!isset($data[$day])) { $data[$day] = array('view' => 0, 'start' => 0, 'cont' => 0, 'oly' => 0, 'new' => 0, 'people' => array()); }
$data[$day][$e] = (isset($data[$day][$e]) ? $data[$day][$e] : 0) + 1;
if (!isset($data['_seen']) || !is_array($data['_seen'])) {
  // first run: treat everyone already recorded as known, and fill in each day's new count
  $data['_seen'] = array();
  $days = array_keys($data); sort($days);
  foreach ($days as $dd) {
    if ($dd === '_seen' || !is_array($data[$dd]) || !isset($data[$dd]['people'])) { continue; }
    $n = 0;
    foreach ($data[$dd]['people'] as $ph) { if (!isset($data['_seen'][$ph])) { $data['_seen'][$ph] = $dd; $n++; } }
    $data[$dd]['new'] = $n;
  }
}
if (!isset($data[$day]['new'])) { $data[$day]['new'] = 0; }
if ($u !== '') {
  $h = substr(md5($u), 0, 12);
  if (!in_array($h, $data[$day]['people'], true)) { $data[$day]['people'][] = $h; }
  if (!isset($data['_seen'][$h])) { $data['_seen'][$h] = $day; $data[$day]['new']++; }
}
ftruncate($fp, 0);
fwrite($fp, json_encode($data));
fflush($fp);
flock($fp, LOCK_UN);
fclose($fp);
echo 'ok';
