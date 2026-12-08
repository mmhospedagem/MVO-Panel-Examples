<?php
declare(strict_types=1);

use App\Services\EventService;

return static function (EventService $events): void {
    $events->listenAction('EmailPreSend', static function (array $vars): array {
        if (($vars['template'] ?? '') !== 'InvoiceCreated') {
            return [];
        }
        $invoice = $vars['data']['invoice'] ?? null;
        $id = is_object($invoice) ? ($invoice->id ?? null)
            : (is_array($invoice) ? ($invoice['id'] ?? null) : null);
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        // Retorne apenas variáveis novas; preserve os dados originais do email.
        return $id !== false ? ['example_mvo' => ['reference' => 'FAT-' . $id]] : [];
    }, 10);
};
