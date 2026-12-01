<?php
// nigiri: shared golf course pars (works on old PHP too)
// GET ?q=word -> {list:[...]}   GET ?id=x -> {course:{...}}   POST {name,pars[18],gid,pref} -> {course:{...}}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$dir = dirname(dirname(dirname(__FILE__))) . '/nigiri-data';
if (!is_dir($dir)) { @mkdir($dir, 0700); }
$file = $dir . '/courses.json';

function nz($s) {
  if (function_exists('mb_convert_kana')) { $s = mb_convert_kana($s, 'asKV', 'UTF-8'); }
  $s = preg_replace('/[\s\x{3000}\x{30FB}\x{FF65}\-\x{FF0D}\x{30FC}\x{FF08}\x{FF09}()\[\]\x{3010}\x{3011}]/u', '', $s);
  return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
}
function load_all($fp) {
  fseek($fp, 0);
  $raw = '';
  while (!feof($fp)) { $raw .= fread($fp, 65536); }
  $d = $raw ? json_decode($raw, true) : null;
  return is_array($d) ? $d : array();
}
function pub($c) {
  return array('id' => $c['id'], 'name' => $c['name'], 'pars' => $c['pars'], 'gid' => isset($c['gid']) ? $c['gid'] : '', 'pref' => isset($c['pref']) ? $c['pref'] : '', 'n' => isset($c['n']) ? $c['n'] : 1);
}

$post = isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
if (!$post) {
  if (!is_file($file)) { echo '{"list":[]}'; exit; }
  $fp = @fopen($file, 'r');
  if (!$fp) { echo '{"list":[]}'; exit; }
  flock($fp, LOCK_SH);
  $all = load_all($fp);
  flock($fp, LOCK_UN);
  fclose($fp);
  if (isset($_GET['id'])) {
    $id = (string)$_GET['id'];
    echo json_encode(array('course' => isset($all[$id]) ? pub($all[$id]) : null));
    exit;
  }
  if (isset($_GET['gids'])) {
    $out = array();
    foreach (explode(',', (string)$_GET['gids']) as $g) {
      $g = preg_replace('/[^0-9]/', '', $g);
      if ($g !== '' && isset($all['g' . $g])) { $out[] = pub($all['g' . $g]); }
      if (count($out) >= 60) { break; }
    }
    echo json_encode(array('list' => $out));
    exit;
  }
  $q = nz(isset($_GET['q']) ? (string)$_GET['q'] : '');
  $out = array();
  if ($q !== '') {
    foreach ($all as $c) {
      if (strpos($c['key'], $q) !== false) { $out[] = pub($c); if (count($out) >= 30) { break; } }
    }
  }
  echo json_encode(array('list' => $out));
  exit;
}

$body = file_get_contents('php://input');
$in = (strlen($body) <= 5000) ? json_decode($body, true) : null;
if (!is_array($in)) { echo '{"err":"body"}'; exit; }
$name = isset($in['name']) ? trim((string)$in['name']) : '';
$name = preg_replace('/[\x00-\x1F<>]/u', '', $name);
if ($name === '' || (function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name)) > 60) { echo '{"err":"name"}'; exit; }
$pars = isset($in['pars']) && is_array($in['pars']) ? array_values($in['pars']) : array();
if (count($pars) !== 18) { echo '{"err":"pars"}'; exit; }
foreach ($pars as $i => $p) { $p = (int)$p; if ($p < 3 || $p > 6) { echo '{"err":"pars"}'; exit; } $pars[$i] = $p; }
$gid = isset($in['gid']) ? preg_replace('/[^0-9]/', '', (string)$in['gid']) : '';
$pref = isset($in['pref']) ? substr(preg_replace('/[\x00-\x1F<>]/u', '', (string)$in['pref']), 0, 30) : '';
$key = nz($name);
$id = $gid !== '' ? 'g' . $gid : 'n' . substr(md5($key), 0, 16);

$fp = @fopen($file, 'a+');
if (!$fp) { echo '{"err":"io"}'; exit; }
flock($fp, LOCK_EX);
$all = load_all($fp);
if (!isset($all[$id]) && count($all) >= 30000) { flock($fp, LOCK_UN); fclose($fp); echo '{"err":"full"}'; exit; }
$prev = isset($all[$id]) ? $all[$id] : null;
$all[$id] = array('id' => $id, 'name' => $name, 'key' => $key, 'pars' => $pars, 'gid' => $gid, 'pref' => $pref, 't' => time(),
  'n' => $prev ? (int)$prev['n'] + 1 : 1, 'prev' => $prev ? $prev['pars'] : null);
ftruncate($fp, 0);
fwrite($fp, json_encode($all));
fflush($fp);
flock($fp, LOCK_UN);
fclose($fp);
echo json_encode(array('course' => pub($all[$id])));
