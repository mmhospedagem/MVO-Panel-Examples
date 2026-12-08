<?php
declare(strict_types=1);
namespace MvoExamples\Server;

use App\Modules\Contracts\{ProvisioningProviderInterface, ProvidesModuleOperations};
use App\Modules\DTO\{ModuleContext, ModuleMetadata, ModuleResult};

final class ExampleServer implements ProvisioningProviderInterface, ProvidesModuleOperations
{
    public function metadata(): ModuleMetadata
    {
        return new ModuleMetadata('example_server', ui_text('Exemplo: servidor didático'), '1.0.1', 'server', 'MVO');
    }
    public function settings(): array
    {
        return [
            'api_url' => ['friendly_name' => ui_text('URL da API didática'), 'type' => 'text'],
            'api_token' => ['friendly_name' => ui_text('Token da API'), 'type' => 'secret'],
            'panel_url' => ['friendly_name' => ui_text('URL HTTPS do painel do provedor'), 'type' => 'text'],
            'plan' => ['friendly_name' => ui_text('Plano remoto do produto'), 'type' => 'text'],
        ];
    }
    public function install(): ModuleResult { return ModuleResult::success(); }
    public function uninstall(): ModuleResult { return ModuleResult::success(); }
    public function upgrade(string $fromVersion): ModuleResult { return ModuleResult::success(); }

    // Operações adicionais precisam ser declaradas para o gerenciador descobri-las.
    public function operations(): array { return ['renderClient', 'clientActions', 'clientSso']; }

    public function invoke(string $operation, ModuleContext $context): mixed
    {
        return match ($operation) {
            'renderClient' => $this->renderClient($context),
            'clientActions' => ['clientSso'],
            'clientSso' => $this->service($context, 'sso'),
            default => throw new \InvalidArgumentException(ui_text('Operação não suportada pelo módulo de exemplo.')),
        };
    }

    public function renderClient(ModuleContext $context): array
    {
        $id = filter_var($context->get('service_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) throw new \InvalidArgumentException(ui_text('service_id deve ser um inteiro positivo.'));
        $product = (array) $context->get('module_config', []);
        // Exponha somente os campos de apresentação; o contexto também pode conter segredos.
        return ['template' => 'clientarea', 'data' => [
            'service_id' => $id,
            'external_reference' => 'mvo-service-' . $id,
            'domain' => (string) $context->get('domain', ''),
            'plan' => trim((string) ($product['plan'] ?? '')),
        ]];
    }

    public function testConnection(ModuleContext $context): ModuleResult
    {
        return $this->request($context, 'ping', []);
    }
    public function createService(ModuleContext $context): ModuleResult { return $this->service($context, 'create'); }
    public function suspendService(ModuleContext $context): ModuleResult { return $this->service($context, 'suspend'); }
    public function resumeService(ModuleContext $context): ModuleResult { return $this->service($context, 'resume'); }
    public function terminateService(ModuleContext $context): ModuleResult { return $this->service($context, 'terminate'); }
    public function changePackage(ModuleContext $context): ModuleResult { return $this->service($context, 'package'); }
    public function changePassword(ModuleContext $context): ModuleResult { return $this->service($context, 'password'); }

    private function service(ModuleContext $context, string $operation): ModuleResult
    {
        $id = filter_var($context->get('service_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) return ModuleResult::failure(ui_text('service_id deve ser um inteiro positivo.'));
        $payload = ['external_reference' => 'mvo-service-' . $id];
        if (in_array($operation, ['create', 'package'], true)) {
            $product = (array) $context->get('module_config', []);
            $plan = trim((string) ($product['plan'] ?? ''));
            if ($plan === '') return ModuleResult::failure(ui_text('Informe module_config.plan no produto.'));
            $payload['plan'] = $plan;
        }
        if ($operation === 'password') {
            $password = (string) $context->get('password', '');
            if (strlen($password) < 12) return ModuleResult::failure(ui_text('A senha do exemplo deve ter pelo menos 12 caracteres.'));
            $payload['password'] = $password;
        }
        return $this->request($context, $operation, $payload);
    }

    private function request(ModuleContext $context, string $operation, array $payload): ModuleResult
    {
        $server = (array) $context->get('server', []);
        $config = (array) ($server['config'] ?? $context->configuration);
        $url = trim((string) ($config['api_url'] ?? ''));
        $token = trim((string) ($config['api_token'] ?? ''));
        if ($operation === 'sso' && $this->httpsOrigin((string) ($config['panel_url'] ?? '')) === null) {
            return ModuleResult::failure(ui_text('Configure uma URL HTTPS do painel do provedor para usar o SSO.'));
        }
        $parts = parse_url($url);
        $local = is_array($parts) && ($parts['scheme'] ?? '') === 'http'
            && ($parts['host'] ?? '') === '127.0.0.1';
        if (!is_array($parts) || !filter_var($url, FILTER_VALIDATE_URL)
            || (!$local && ($parts['scheme'] ?? '') !== 'https')
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
            || $token === '' || preg_match('/[\r\n]/', $token)) {
            return ModuleResult::failure(ui_text('Configure uma URL HTTPS e um token no servidor. HTTP somente em 127.0.0.1 para homologação.'));
        }
        if (!extension_loaded('curl')) return ModuleResult::failure(ui_text('A extensão cURL é necessária.'));
        $curl = curl_init($url);
        try {
            $body = json_encode(['operation' => $operation, 'payload' => $payload], JSON_THROW_ON_ERROR);
            curl_setopt_array($curl, [
                CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15,
                CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer ' . $token],
            ]);
            $raw = curl_exec($curl);
            $http = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            if ($raw === false) return ModuleResult::failure(ui_text('Falha de comunicação com a API.'));
            if ($http < 200 || $http >= 300) return ModuleResult::failure(ui_text('A API recusou a operação (HTTP :status).', ['status' => $http]));
            $response = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
            if (!is_array($response) || ($response['ok'] ?? null) !== true || !is_array($response['data'] ?? null)) {
                return ModuleResult::failure(ui_text('Resposta inválida ou operação recusada pela API.'));
            }
            $data = $response['data'];
            if ($operation === 'ping') {
                return ($data['connected'] ?? null) === true
                    ? ModuleResult::success(ui_text('Conexão confirmada.')) : ModuleResult::failure(ui_text('A API não confirmou a conexão.'));
            }
            $expected = ['create' => 'active', 'suspend' => 'suspended', 'resume' => 'active', 'terminate' => 'terminated'];
            if (($data['external_reference'] ?? null) !== $payload['external_reference']
                || !is_string($data['remote_id'] ?? null) || trim($data['remote_id']) === ''
                || (isset($expected[$operation]) && ($data['status'] ?? null) !== $expected[$operation])
                || ($operation === 'package' && ($data['plan'] ?? null) !== $payload['plan'])
                || ($operation === 'password' && ($data['password_changed'] ?? null) !== true)) {
                return ModuleResult::failure(ui_text('A API não confirmou a alteração do recurso solicitado.'));
            }
            if ($operation === 'sso') {
                $url = is_string($data['url'] ?? null) ? $data['url'] : '';
                $origin = $this->httpsOrigin($url);
                if ($origin === null || $origin !== $this->httpsOrigin((string) $config['panel_url'])
                    || !is_int($data['expires_in'] ?? null) || $data['expires_in'] < 1 || $data['expires_in'] > 300
                    || ($data['single_use'] ?? null) !== true) {
                    return ModuleResult::failure(ui_text('A API não retornou um acesso SSO temporário válido para o painel configurado.'));
                }
                // O controller converte a URL em string somente para redirecionar.
                // A serialização de hooks e last_result recebe apenas o valor mascarado.
                return ModuleResult::success(ui_text('Acesso temporário ao painel criado.'), [
                    'url' => new TransientSsoUrl($url), 'expires_in' => $data['expires_in'],
                ]);
            }
            return ModuleResult::success(ui_text('Operação confirmada pela API.'), [
                'remote_id' => $data['remote_id'], 'external_reference' => $data['external_reference'],
            ]);
        } catch (\JsonException) {
            return ModuleResult::failure(ui_text('JSON inválido na comunicação com a API.'));
        } finally {
            curl_close($curl);
        }
    }

    private function httpsOrigin(string $url): ?array
    {
        if (!filter_var($url, FILTER_VALIDATE_URL) || preg_match('/[\x00-\x20\x7f]/', $url)) return null;
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) return null;
        return [strtolower($parts['host']), $parts['port'] ?? 443];
    }
}

/** Valor transitório: JSON e diagnóstico não devem persistir o segredo de acesso. */
final readonly class TransientSsoUrl implements \Stringable, \JsonSerializable
{
    public function __construct(#[\SensitiveParameter] private string $url) {}
    public function __toString(): string { return $this->url; }
    public function jsonSerialize(): string { return '[redacted]'; }
    public function __debugInfo(): array { return ['url' => '[redacted]']; }
}
