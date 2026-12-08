<?php
declare(strict_types=1);

use App\Core\Logger;
use App\Events\ServiceChanged;
use App\Services\EventService;

return static function (EventService $events): void {
    $events->listen(ServiceChanged::class, static function (ServiceChanged $event): void {
        if (!in_array($event->action, ['activated', 'suspended', 'resumed', 'terminated'], true)) {
            return;
        }
        Logger::info('Example: service lifecycle.', [
            'service_id' => (int) $event->service->id,
            'action' => $event->action,
        ], 'hooks');
    }, 10);
};
