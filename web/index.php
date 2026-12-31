<?php
// El Estratega: entrega la página con el titular del día para WhatsApp, Facebook y LinkedIn.
// Todo se lee del repositorio público de GitHub y se guarda 5 minutos.
$base = getenv('EE_BASE') ?: 'https://raw.githubusercontent.com/Excelencia-Tributaria/elestratega/main/';
function trae($url) {
  $f = sys_get_temp_dir() . '/elestratega_' . md5($url);
  if (is_file($f) && time() - filemtime($f) < 300) return file_get_contents($f);
  $t = false;
  if (function_exists('curl_init')) {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8, CURLOPT_FAILONERROR => true, CURLOPT_USERAGENT => 'elestratega']);
    $t = curl_exec($c);
  } elseif (ini_get('allow_url_fopen')) {
    $t = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8]]));
  }
  if ($t) { @file_put_contents($f, $t, LOCK_EX); return $t; }
  return is_file($f) ? file_get_contents($f) : false;
}
$h = trae($base . 'index.html');
if (!$h || strpos($h, 'id="paper"') === false) { readfile(__DIR__ . '/index.html'); exit; }
$i = json_decode((string) trae($base . 'ediciones/indice.json'), true);
$u = is_array($i) && isset($i[0]['fecha'], $i[0]['titular'], $i[0]['texto']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $i[0]['fecha']) ? $i[0] : null;
if ($u) {
  $e = json_decode((string) trae($base . 'ediciones/' . $u['fecha'] . '.json'), true);
  $d = 'Diario de Excelencia Tributaria sobre economía, empresas e impuestos de Ecuador.';
  if (isset($e['notas'], $e['portada']['laterales'])) {
    $n = array_column($e['notas'], 'titulo', 'id'); $l = [];
    foreach (array_slice($e['portada']['laterales'], 0, 2) as $k) if (isset($n[$k])) $l[] = $n[$k];
    if ($l) $d = 'También hoy: ' . implode('. ', $l) . '.';
  }
  $x = function ($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); };
  $p = $base . 'portadas/' . $u['fecha'] . '.png';
  $m = ['og:type' => 'website', 'og:locale' => 'es_EC', 'og:site_name' => 'El Estratega', 'og:title' => $u['titular'], 'og:description' => $u['texto'] . '. ' . $d, 'og:url' => 'https://excelenciatributariaec.com/elestratega/?' . $u['fecha']];
  if (trae($p)) $m += ['og:image' => $p, 'og:image:width' => '1200', 'og:image:height' => '630', 'og:image:alt' => $u['titular']];
  $o = '';
  foreach ($m as $k => $v) $o .= '<meta property="' . $k . '" content="' . $x($v) . "\">\n";
  $h = preg_replace('/<meta (?:property="og:|name="description")[^>]*>\s*/', '', $h) ?: $h;
  $o .= '<meta name="description" content="' . $x($m['og:description']) . "\">\n<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
  $q = strpos($h, '</title>') + 8;
  $h = substr($h, 0, $q) . "\n" . $o . substr($h, $q);
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
echo $h;
