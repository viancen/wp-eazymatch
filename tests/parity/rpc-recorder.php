<?php
// Doorgeefluik naar Core dat elke RPC-aanroep logt (service, methode, argumenten, resultaat-ok).
$log = getenv('RPC_LOG') ?: '/tmp/rpc.jsonl';
$uri = $_SERVER['REQUEST_URI'];
$body = file_get_contents('php://input');
$ch = curl_init((getenv('CORE_URL') ?: 'http://api.eazymatch.test') . $uri);
curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: ' . ($_SERVER['CONTENT_TYPE'] ?? 'application/x-www-form-urlencoded')]]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
parse_str($body, $fields);
$args = [];
foreach (($fields['argument'] ?? []) as $i => $a) { $args[$i] = json_decode($a, true); }
ksort($args);
preg_match('#/v1/([^/]+)/([^/.]+)#', $uri, $m);
$dec = json_decode((string) $resp, true);
file_put_contents($log, json_encode(['svc' => $m[1] ?? '?', 'op' => $m[2] ?? '?', 'args' => array_values($args),
    'ok' => is_array($dec) && ($dec['success'] ?? false) === true, 'err' => $dec['message'] ?? null], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);
http_response_code($code ?: 502);
header('Content-Type: application/json');
echo $resp;
