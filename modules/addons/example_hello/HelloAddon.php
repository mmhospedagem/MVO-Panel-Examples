<?php
declare(strict_types=1);

namespace MvoExamples\Hello;

use App\Core\Response;
use App\Exceptions\NotFoundException;
use App\Modules\Contracts\AddonModuleInterface;
use App\Modules\Contracts\ProvidesCustomPages;
use App\Modules\DTO\{ModuleContext, ModuleMetadata, ModuleResult};

/** Uma página pública, uma configuração e as áreas admin/cliente. */
final class HelloAddon implements AddonModuleInterface, ProvidesCustomPages
{
    public function metadata(): ModuleMetadata
    {
        return new ModuleMetadata(
            'example_hello', ui_text('Exemplo: Olá MVO'), '1.0.0', 'addon',
            'MVO', ui_text('Addon de exemplo com mensagem configurável e página pública.')
        );
    }

    public function settings(): array
    {
        return ['message' => [
            'friendly_name' => ui_text('Mensagem pública'),
            'type' => 'text',
            'description' => ui_text('Texto exibido aos visitantes. Não inclua segredos.'),
        ]];
    }

    public function install(): ModuleResult { return ModuleResult::success(); }
    public function uninstall(): ModuleResult { return ModuleResult::success(); }
    public function upgrade(string $fromVersion): ModuleResult { return ModuleResult::success(); }

    public function renderAdmin(ModuleContext $context): string
    {
        return '<p>' . e($this->message($context)) . '</p>';
    }

    public function renderClient(ModuleContext $context): string|array
    {
        return [
            'pagetitle' => ui_text('Exemplo: Olá MVO'),
            'requirelogin' => true,
            'output' => '<p>' . e($this->message($context)) . '</p>',
        ];
    }

    public function customPages(): array
    {
        return [[
            'name' => 'hello', 'path' => '/exemplo-ola-mvo', 'methods' => ['GET'],
            'area' => 'site', 'title' => ui_text('Exemplo: Olá MVO'),
            'require_login' => false,
            'template' => 'addons/example_hello/templates/site/hello',
        ]];
    }

    public function handleCustomPage(string $page, ModuleContext $context): array|Response
    {
        if ($page !== 'hello') {
            throw new NotFoundException(ui_text('Página de exemplo não encontrada.'));
        }
        return ['message' => $this->message($context)];
    }

    private function message(ModuleContext $context): string
    {
        // Conteúdo cadastrado pela empresa mantém seu próprio editor.
        $message = trim((string) ($context->configuration['message'] ?? ''));
        return $message !== '' ? $message : ui_text('Olá, MVO!');
    }
}
