<?php
declare(strict_types=1);

// API de teste: estado temporário, sem recursos reais. Não instalar no painel.
if (PHP_SAPI !== 'cli-server' || !getenv('MVO_EXAMPLES_STATE') || !getenv('MVO_EXAMPLES_TOKEN')) {
    http_response_code(403);
    exit;
}
header('Content-Type: application/json');
$reply = static function (int $status, array $body): never {
    http_response_code($status);
    echo json_encode($body, JSON_THROW_ON_ERROR);
    exit;
};
if ($_SERVER['REQUEST_METHOD'] !== 'POST') $reply(405, ['ok' => false]);
if (!hash_equals('Bearer ' . getenv('MVO_EXAMPLES_TOKEN'), $_SERVER['HTTP_AUTHORIZATION'] ?? '')) {
    $reply(401, ['ok' => false]);
}
$case = $_GET['case'] ?? '';
if ($case === 'http-error') $reply(503, ['ok' => false]);
if ($case === 'redirect') { header('Location: /must-not-follow'); $reply(302, ['ok' => false]); }
if ($case === 'invalid-json') { echo '{'; exit; }
if ($case === 'rejected') $reply(200, ['ok' => false, 'data' => []]);
if ($case === 'unconfirmed') $reply(200, ['ok' => true, 'data' => []]);
try {
    $request = json_decode((string) file_get_contents('php://input'), true, 32, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    $reply(400, ['ok' => false]);
}
$operation = $request['operation'] ?? '';
$payload = $request['payload'] ?? [];
if ($operation === 'ping') $reply(200, ['ok' => true, 'data' => ['connected' => $case !== 'disconnected']]);
if (!in_array($operation, ['create', 'suspend', 'resume', 'terminate', 'package', 'password', 'sso'], true)
    || !is_array($payload) || !is_string($payload['external_reference'] ?? null)) {
    $reply(400, ['ok' => false]);
}
$file = getenv('MVO_EXAMPLES_STATE');
$state = json_decode((string) file_get_contents($file), true, 32, JSON_THROW_ON_ERROR);
$key = $payload['external_reference'];
if ($operation === 'create' && !isset($state[$key])) {
    $state[$key] = ['remote_id' => 'demo-' . (count($state) + 1),
        'external_reference' => $key, 'status' => 'active', 'plan' => $payload['plan']];
}
if (!isset($state[$key])) $reply(404, ['ok' => false]);
$data = $state[$key];
if ($operation === 'suspend') $data['status'] = 'suspended';
if ($operation === 'resume') $data['status'] = 'active';
if ($operation === 'terminate') $data['status'] = 'terminated';
if ($operation === 'package') $data['plan'] = $payload['plan'];
if ($operation === 'sso') $data['sso_requests'] = (int) ($data['sso_requests'] ?? 0) + 1;
$state[$key] = $data;
file_put_contents($file, json_encode($state, JSON_THROW_ON_ERROR), LOCK_EX);
// A senha não é persistida, devolvida nem registrada.
if ($operation === 'password') $data['password_changed'] = isset($payload['password']);
if ($operation === 'sso') {
    $data['url'] = 'https://panel.example.test/session/' . bin2hex(random_bytes(18));
    $data['expires_in'] = 60;
    $data['single_use'] = true;
    if ($case === 'sso-insecure') $data['url'] = 'http://panel.example.test/session/invalid';
    if ($case === 'sso-other-host') $data['url'] = 'https://other.example.test/session/invalid';
    if ($case === 'sso-other-port') $data['url'] = 'https://panel.example.test:444/session/invalid';
    if ($case === 'sso-credentials') $data['url'] = 'https://user:pass@panel.example.test/session/invalid';
    if ($case === 'sso-fragment') $data['url'] .= '#invalid';
    if ($case === 'sso-expired') $data['expires_in'] = 0;
    if ($case === 'sso-long-lived') $data['expires_in'] = 301;
    if ($case === 'sso-reusable') $data['single_use'] = false;
}
if ($case === 'other-resource') $data['external_reference'] = 'another-service';
if ($case === 'wrong-status') $data['status'] = 'unknown';
$reply(200, ['ok' => true, 'data' => $data]);
