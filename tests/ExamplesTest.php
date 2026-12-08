<?php
declare(strict_types=1);

use App\Core\{Config, View};
use App\Events\{EventDispatcher, InvoicePaid, ServiceChanged};
use App\Exceptions\NotFoundException;
use App\Models\{Client, Language, Product, Service, Translation};
use App\Modules\Contracts\{AddonModuleInterface, ProvisioningProviderInterface};
use App\Modules\DTO\ModuleContext;
use App\Services\{EventService, HookLoader, LocalizationService, ModuleManager, TemplateLocalizationService};
use Illuminate\Database\Capsule\Manager as Capsule;
use PHPUnit\Framework\TestCase;

final class ExamplesTest extends TestCase
{
    private mixed $process = null;
    private array $savedConfig;
    private array $session;
    private int $transactionLevel;
    private string $directory;
    private string $url;
    private string $token;

    protected function setUp(): void
    {
        $this->transactionLevel = Capsule::connection()->transactionLevel();
        Capsule::connection()->beginTransaction();
        $this->session = $_SESSION;
        $this->savedConfig = [config('app.paths.modules'), config('app.paths.logs')];
        $this->directory = sys_get_temp_dir() . '/mvo-public-examples-' . bin2hex(random_bytes(8));
        mkdir($this->directory, 0700);
        Config::set('app.paths.modules', dirname(__DIR__) . '/modules');
        Config::set('app.paths.logs', $this->directory);
        app(LocalizationService::class)->setLocale('pt_BR');
        file_put_contents($this->directory . '/state.json', '{}');
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
        self::assertIsResource($socket);
        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        $this->url = 'http://' . $address;
        $this->token = bin2hex(random_bytes(24));
        $this->process = proc_open([PHP_BINARY, '-S', $address, __DIR__ . '/fixtures/provider.php'],
            [['pipe', 'r'], ['file', $this->directory . '/http.log', 'a'], ['file', $this->directory . '/http.log', 'a']],
            $pipes, __DIR__, array_merge(getenv(), [
                'MVO_EXAMPLES_STATE' => $this->directory . '/state.json', 'MVO_EXAMPLES_TOKEN' => $this->token,
            ]));
        self::assertIsResource($this->process);
        fclose($pipes[0]);
        for ($i = 0; $i < 50; $i++) {
            $probe = @stream_socket_client('tcp://' . $address, $errno, $error, 0.1);
            if (is_resource($probe)) { fclose($probe); return; }
            usleep(20000);
        }
        self::fail('A API de teste não iniciou.');
    }

    protected function tearDown(): void
    {
        $httpLog = '';
        try {
            if (is_resource($this->process)) { proc_terminate($this->process); proc_close($this->process); }
            if (isset($this->directory)) {
                $httpLog = (string) file_get_contents($this->directory . '/http.log');
                foreach (glob($this->directory . '/*') ?: [] as $file) unlink($file);
                rmdir($this->directory);
            }
        } finally {
            while (Capsule::connection()->transactionLevel() > $this->transactionLevel) Capsule::connection()->rollBack();
            Config::set('app.paths.modules', $this->savedConfig[0]);
            Config::set('app.paths.logs', $this->savedConfig[1]);
            $_SESSION = $this->session;
            app(LocalizationService::class)->reset();
        }
        self::assertDoesNotMatchRegularExpression('/Fatal error|Parse error|PHP Warning/', $httpLog);
    }

    private function context(array $attributes = [], string $case = ''): ModuleContext
    {
        $config = ['api_url' => $this->url . ($case !== '' ? '?case=' . $case : ''), 'api_token' => $this->token,
            'panel_url' => 'https://panel.example.test'];
        return new ModuleContext($config, $attributes + ['server' => ['config' => $config]]);
    }

    public function testAddonLoadsAndEscapesCompanyContent(): void
    {
        $addon = (new ModuleManager())->load('addon', 'example_hello');
        self::assertInstanceOf(AddonModuleInterface::class, $addon);
        self::assertTrue($addon->install()->successful);
        self::assertSame('<p>Olá, MVO!</p>', $addon->renderAdmin(new ModuleContext()));
        $context = new ModuleContext(['message' => '<script>alert(1)</script>']);
        self::assertSame('<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>', $addon->renderClient($context)['output']);
        self::assertTrue($addon->renderClient($context)['requirelogin']);
        self::assertSame('/exemplo-ola-mvo', $addon->customPages()[0]['path']);
        self::assertSame('<script>alert(1)</script>', $addon->handleCustomPage('hello', $context)['message']);
        self::assertTrue($addon->upgrade('0.9.0')->successful);
        self::assertTrue($addon->uninstall()->successful);
    }

    public function testAddonRejectsUnknownPage(): void
    {
        $addon = (new ModuleManager())->load('addon', 'example_hello');
        $this->expectException(NotFoundException::class);
        $addon->handleCustomPage('unknown', new ModuleContext());
    }

    public function testPortugueseCustomizationChangesFallbackButPreservesCompanyContent(): void
    {
        $language = Language::where('locale', 'pt_BR')->firstOrFail();
        Translation::updateOrCreate(['language_id' => $language->id,
            'translation_key' => TemplateLocalizationService::key('Olá, MVO!')],
            ['translation_value' => 'Boas-vindas do teste']);
        app(LocalizationService::class)->reset();
        $addon = (new ModuleManager())->load('addon', 'example_hello');
        self::assertSame('<p>Boas-vindas do teste</p>', $addon->renderAdmin(new ModuleContext()));
        self::assertSame('<p>Mensagem da empresa</p>', $addon->renderAdmin(new ModuleContext(['message' => 'Mensagem da empresa'])));
    }

    public function testServerConfirmsLifecycleOverRealHttpAndKeepsIdentity(): void
    {
        $server = (new ModuleManager())->load('server', 'example_server');
        self::assertInstanceOf(ProvisioningProviderInterface::class, $server);
        self::assertTrue($server->testConnection($this->context())->successful);
        $attributes = ['service_id' => 42, 'module_config' => ['plan' => 'starter']];
        $created = $server->createService($this->context($attributes));
        self::assertTrue($created->successful, $created->message);
        self::assertSame('demo-1', $created->data['remote_id']);
        self::assertSame($created->data, $server->createService($this->context($attributes))->data);
        $attributes['module_config']['plan'] = 'pro';
        $attributes['password'] = 'test-only-password';
        foreach (['suspendService', 'resumeService', 'changePackage', 'changePassword', 'terminateService'] as $method) {
            $result = $server->$method($this->context($attributes));
            self::assertTrue($result->successful, $result->message);
            self::assertSame('demo-1', $result->data['remote_id']);
        }
        $state = json_decode(file_get_contents($this->directory . '/state.json'), true, 32, JSON_THROW_ON_ERROR);
        self::assertCount(1, $state);
        self::assertSame('terminated', $state['mvo-service-42']['status']);
        self::assertSame('pro', $state['mvo-service-42']['plan']);
        self::assertStringNotContainsString('test-only-password', json_encode($state));
    }

    public function testServerRejectsInvalidInputsBeforeSendingAnything(): void
    {
        $server = (new ModuleManager())->load('server', 'example_server');
        foreach ([null, 0, -1, 'abc', 1.5] as $id) {
            self::assertFalse($server->createService($this->context(['service_id' => $id, 'module_config' => ['plan' => 'starter']]))->successful);
        }
        self::assertFalse($server->createService($this->context(['service_id' => 1]))->successful);
        self::assertFalse($server->changePassword($this->context(['service_id' => 1, 'password' => 'short']))->successful);
        foreach (['', 'http://provider.example.test', 'ftp://provider.example.test', 'https://user:pass@provider.example.test'] as $url) {
            self::assertFalse($server->testConnection(new ModuleContext(['api_url' => $url, 'api_token' => $this->token]))->successful);
        }
        self::assertFalse($server->testConnection(new ModuleContext(['api_url' => $this->url, 'api_token' => "bad\r\nheader"]))->successful);
        self::assertSame([], json_decode(file_get_contents($this->directory . '/state.json'), true));
    }

    public function testServerClientTemplateRendersEscapedFieldsWithoutSecrets(): void
    {
        $manager = new ModuleManager();
        self::assertTrue($manager->supportsOperation('server', 'example_server', 'renderClient'));
        $view = $manager->execute('server', 'example_server', 'renderClient', [
            'service_id' => 42, 'domain' => '<script>domain</script>',
            'module_config' => ['plan' => '<b>starter</b>'],
            'server' => ['config' => ['api_token' => 'must-stay-on-server']],
            'password' => 'must-stay-private',
        ]);
        self::assertSame('clientarea', $view['template']);
        self::assertSame(['service_id', 'external_reference', 'domain', 'plan'], array_keys($view['data']));
        $html = (new View('client'))->render('servers/example_server/clientarea.tpl', ['moduleData' => $view['data'], 'csrf_token' => 'fixture-csrf-token']);
        self::assertStringContainsString('data-mvo-example-server', $html);
        self::assertStringContainsString('mvo-service-42', $html);
        self::assertStringContainsString('&lt;script&gt;domain&lt;/script&gt;', $html);
        self::assertStringContainsString('&lt;b&gt;starter&lt;/b&gt;', $html);
        self::assertStringNotContainsString('must-stay-', $html);
        self::assertStringContainsString('/client/services/42/module/clientSso', $html);
        self::assertStringContainsString('<form method="post"', $html);
        self::assertStringContainsString('name="_token" value="fixture-csrf-token"', $html);
        $language = Language::where('locale', 'pt_BR')->firstOrFail();
        Translation::updateOrCreate(['language_id' => $language->id,
            'translation_key' => TemplateLocalizationService::key('Resumo do serviço de exemplo')],
            ['translation_value' => 'Resumo personalizado do cliente']);
        app(LocalizationService::class)->reset();
        $minimal = $manager->execute('server', 'example_server', 'renderClient', ['service_id' => 42]);
        $html = (new View('client'))->render('servers/example_server/clientarea.tpl', ['moduleData' => $minimal['data'], 'csrf_token' => 'fixture-csrf-token']);
        self::assertStringContainsString('Resumo personalizado do cliente', $html);
        self::assertStringNotContainsString('<dt class="col-sm-4">Domínio</dt>', $html);
        self::assertStringNotContainsString('<dt class="col-sm-4">Plano do produto</dt>', $html);
    }

    public function testServerClientViewRejectsInvalidServiceId(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new ModuleManager())->execute('server', 'example_server', 'renderClient', ['service_id' => 0]);
    }

    public function testServerRejectsUndeclaredCustomOperation(): void
    {
        $module = (new ModuleManager())->load('server', 'example_server');
        $this->expectException(InvalidArgumentException::class);
        $module->invoke('unknown', new ModuleContext());
    }

    public function testServerCreatesSsoSessionAndRedactsSerializedUrl(): void
    {
        $manager = new ModuleManager();
        self::assertSame(['clientSso'], $manager->execute('server', 'example_server', 'clientActions', []));
        $server = $manager->load('server', 'example_server');
        $attributes = ['service_id' => 42, 'module_config' => ['plan' => 'starter']];
        self::assertTrue($server->createService($this->context($attributes))->successful);
        $result = $server->invoke('clientSso', $this->context($attributes));
        self::assertTrue($result->successful, $result->message);
        self::assertStringStartsWith('https://panel.example.test/session/', (string) $result->data['url']);
        self::assertSame(60, $result->data['expires_in']);
        self::assertStringNotContainsString('/session/', json_encode($result->toArray(), JSON_THROW_ON_ERROR));
        self::assertStringContainsString('[redacted]', json_encode($result->toArray(), JSON_THROW_ON_ERROR));
        $client = Client::create(['firstname' => 'SSO example test', 'email' => bin2hex(random_bytes(8)) . '@example.test', 'status' => 'active']);
        $product = Product::create(['name' => 'SSO example test', 'type' => 'other', 'status' => 'active']);
        $service = Service::create(['client_id' => $client->id, 'product_id' => $product->id,
            'module' => 'example_server', 'status' => 'active']);
        app(\App\Services\ProvisioningService::class)->recordResult($service, 'clientSso', $result->toArray());
        self::assertSame('[redacted]', $service->fresh()->metadata_array['last_result']['url']);
        self::assertStringNotContainsString('/session/', file_get_contents($this->directory . '/state.json'));
        foreach (['sso-insecure', 'sso-other-host', 'sso-other-port', 'sso-credentials', 'sso-fragment',
            'sso-expired', 'sso-long-lived', 'sso-reusable', 'other-resource', 'http-error', 'invalid-json'] as $case) {
            self::assertFalse($server->invoke('clientSso', $this->context($attributes, $case))->successful, $case);
        }
        $config = $this->context()->configuration;
        unset($config['panel_url']);
        self::assertFalse($server->invoke('clientSso', new ModuleContext($config, ['service_id' => 42]))->successful);
    }

    public function testServerRejectsErrorsRedirectsAndUnconfirmedChanges(): void
    {
        $server = (new ModuleManager())->load('server', 'example_server');
        $attributes = ['service_id' => 42, 'module_config' => ['plan' => 'starter']];
        foreach (['http-error', 'redirect', 'invalid-json', 'rejected', 'unconfirmed', 'other-resource', 'wrong-status'] as $case) {
            self::assertFalse($server->createService($this->context($attributes, $case))->successful, $case);
        }
        self::assertFalse($server->testConnection($this->context([], 'disconnected'))->successful);
        $wrongToken = $this->context()->configuration;
        $wrongToken['api_token'] = 'invalid-test-token';
        self::assertFalse($server->testConnection(new ModuleContext($wrongToken))->successful);
    }

    public function testHooksRegisterAndExecuteWithoutSendingEmails(): void
    {
        $events = new EventService(new EventDispatcher());
        self::assertSame(['10-invoice-paid.php', '20-email-variables.php', '30-service-lifecycle.php'],
            (new HookLoader())->load(dirname(__DIR__) . '/hooks', $events));
        $events->dispatch(new InvoicePaid((object) ['id' => 42]));
        $events->dispatch(new ServiceChanged((object) ['id' => 99], 'activated'));
        $events->dispatch(new ServiceChanged((object) ['id' => 99], 'updated'));
        foreach ([(object) ['id' => 42], ['id' => 42]] as $invoice) {
            self::assertSame([['example_mvo' => ['reference' => 'FAT-42']]],
                $events->runAction('EmailPreSend', ['template' => 'InvoiceCreated', 'data' => ['invoice' => $invoice]]));
        }
        foreach ([[], ['template' => 'Other'], ['template' => 'InvoiceCreated'],
            ['template' => 'InvoiceCreated', 'data' => ['invoice' => ['id' => -1]]]] as $vars) {
            self::assertSame([[]], $events->runAction('EmailPreSend', $vars));
        }
        $log = file_get_contents($this->directory . '/' . date('Y-m-d') . '.log');
        self::assertStringContainsString('Example: invoice paid.', $log);
        self::assertSame(1, substr_count($log, 'Example: service lifecycle.'));
    }
}
