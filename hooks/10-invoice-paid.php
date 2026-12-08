<?php
declare(strict_types=1);

use App\Core\Logger;
use App\Events\InvoicePaid;
use App\Services\EventService;

// O loader chama este registrador; o listener roda somente quando há evento.
return static function (EventService $events): void {
    $events->listen(InvoicePaid::class, static function (InvoicePaid $event): void {
        Logger::info('Example: invoice paid.', ['invoice_id' => (int) $event->invoice->id], 'hooks');
        // Para integrar outro sistema, enfileire uma tarefa idempotente aqui.
        // Não quite a fatura novamente e não faça chamadas de rede demoradas.
    }, 10);
};
