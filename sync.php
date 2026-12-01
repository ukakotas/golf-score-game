<?php
// nigiri: share one round between phones (works on old PHP too)
// POST ops=[[path, jsonValueOrNull], ...]  /  GET ?id=..&since=N -> {q, ops:[[path, value, q], ...]}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$id = isset($_GET['id']) ? (string)$_GET['id'] : '';
if (!preg_match('/^[a-z0-9]{8,16}$/', $id)) { echo '{"err":"id"}'; exit; }
$since = isset($_GET['since']) ? (int)$_GET['since'] : 0;
$dir = dirname(dirname(dirname(__FILE__))) . '/nigiri-data/rounds';
if (!is_dir($dir)) { @mkdir($dir, 0700, true); }
$file = $dir . '/' . $id . '.json';
$post = isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
if (!$post && !is_file($file)) { echo '{"q":0,"ops":[],"none":1}'; exit; }
$fp = @fopen($file, $post ? 'a+' : 'r');
if (!$fp) { echo '{"err":"io"}'; exit; }
flock($fp, $post ? LOCK_EX : LOCK_SH);
fseek($fp, 0);
$raw = '';
while (!feof($fp)) { $raw .= fread($fp, 65536); }
$d = $raw ? json_decode($raw, true) : null;
if (!is_array($d) || !isset($d['v']) || !is_array($d['v'])) { $d = array('q' => 0, 'v' => array()); }
if ($post) {
  $body = file_get_contents('php://input');
  $in = (strlen($body) <= 400000) ? json_decode($body, true) : null;
  $ops = (is_array($in) && isset($in['ops']) && is_array($in['ops'])) ? $in['ops'] : array();
  foreach ($ops as $op) {
    if (!is_array($op) || count($op) < 2) { continue; }
    $p = (string)$op[0];
    if (!preg_match('/^(cfg|holes)(\.[A-Za-z0-9_]{1,24}){0,6}$/', $p)) { continue; }
    $v = $op[1];
    if ($v !== null && (!is_string($v) || strlen($v) > 20000)) { continue; }
    if (!isset($d['v'][$p]) && count($d['v']) >= 6000) { continue; }
    $d['q'] = $d['q'] + 1;
    $d['v'][$p] = array($v, $d['q']);
  }
  $d['t'] = time();
  ftruncate($fp, 0);
  fwrite($fp, json_encode($d));
  fflush($fp);
  // tidy up rounds nobody touched for 30 days
  if (mt_rand(1, 40) === 1) {
    foreach ((array)glob($dir . '/*.json') as $f) { if ($f !== $file && filemtime($f) < time() - 30 * 86400) { @unlink($f); } }
  }
}
flock($fp, LOCK_UN);
fclose($fp);
$out = array();
foreach ($d['v'] as $p => $e) { if ($e[1] > $since) { $out[] = array($p, $e[0], $e[1]); } }
echo json_encode(array('q' => $d['q'], 'ops' => $out));
