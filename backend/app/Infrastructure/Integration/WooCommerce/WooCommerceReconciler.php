<?php

declare(strict_types=1);

namespace App\Infrastructure\Integration\WooCommerce;

use App\Domain\Purchase\Services\PurchaseServiceInterface;
use App\Infrastructure\Integration\WooCommerce\Exceptions\IncompleteWooCommerceOrderException;
use DateTimeImmutable;
use Illuminate\Support\Facades\Log;

final class WooCommerceReconciler
{
    public function __construct(
        private readonly WooCommerceOrderClient $client,
        private readonly WooCommerceOrderMapper $mapper,
        private readonly PurchaseServiceInterface $purchases,
    ) {}

    /**
     * Registra os pedidos alterados desde $since que ainda não viraram compra.
     *
     * A janela se sobrepõe às execuções anteriores de propósito: register() ignora códigos já registrados,
     * então rever um pedido é seguro e um pedido não se perde se uma execução anterior falhar no meio.
     */
    public function reconcile(DateTimeImmutable $since): ReconciliationReport
    {
        $found = 0;
        $created = 0;
        $alreadyRegistered = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($this->client->ordersModifiedSince($since) as $order) {
            $found++;

            if (! in_array($order['status'] ?? null, WooCommerceOrderMapper::REGISTERED_STATUSES, true)) {
                $skipped++;

                continue;
            }

            try {
                $newPurchase = $this->mapper->toNewPurchase($order);
            } catch (IncompleteWooCommerceOrderException $exception) {
                $failed++;
                Log::warning('Pedido do WooCommerce não conciliado por dados incompletos.', [
                    'pedido_id' => $order['id'] ?? null,
                    'motivo' => $exception->getMessage(),
                ]);

                continue;
            }

            if ($this->purchases->register($newPurchase)->created) {
                $created++;
            } else {
                $alreadyRegistered++;
            }
        }

        Log::info('Conciliação do WooCommerce concluída.', [
            'encontrados' => $found,
            'criados' => $created,
            'ja_registrados' => $alreadyRegistered,
            'ignorados' => $skipped,
            'falhas' => $failed,
        ]);

        return new ReconciliationReport($found, $created, $alreadyRegistered, $skipped, $failed);
    }
}
