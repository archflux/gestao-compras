<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Infrastructure\Integration\WooCommerce\Exceptions\WooCommerceUnavailableException;
use App\Infrastructure\Integration\WooCommerce\WooCommerceReconciler;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

final class ReconcileWooCommerceOrders extends Command
{
    protected $signature = 'woocommerce:reconcile {--minutes= : Janela em minutos (padrão: config)}';

    protected $description = 'Registra os pedidos do WooCommerce que a API não recebeu por webhook';

    public function handle(WooCommerceReconciler $reconciler): int
    {
        if (! $this->isConfigured()) {
            // Sair com sucesso evita que o agendamento marque falha a cada ciclo numa instalação sem loja configurada.
            $this->warn('Conciliação do WooCommerce não configurada (WOOCOMMERCE_API_URL, WOOCOMMERCE_CONSUMER_KEY e WOOCOMMERCE_CONSUMER_SECRET). Nada foi feito.');

            return self::SUCCESS;
        }

        $minutes = $this->option('minutes') !== null
            ? (int) $this->option('minutes')
            : (int) config('services.woocommerce.reconcile_window_minutes');

        if ($minutes < 1) {
            $this->error('A janela da conciliação precisa ser de pelo menos 1 minuto.');

            return self::FAILURE;
        }

        $since = now('UTC')->toImmutable()->subMinutes($minutes);

        try {
            $report = $reconciler->reconcile($since);
        } catch (WooCommerceUnavailableException $exception) {
            Log::error('Conciliação do WooCommerce interrompida: a loja não respondeu.', [
                'motivo' => $exception->getMessage(),
            ]);
            $this->error('Conciliação interrompida: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Conciliação do WooCommerce concluída.');
        $this->line("Pedidos encontrados: {$report->found}");
        $this->line("Compras criadas: {$report->created}");
        $this->line("Já registrados: {$report->alreadyRegistered}");
        $this->line("Ignorados por status: {$report->skipped}");
        $this->line("Com falha (dados incompletos): {$report->failed}");

        return self::SUCCESS;
    }

    private function isConfigured(): bool
    {
        return (string) config('services.woocommerce.api_url') !== ''
            && (string) config('services.woocommerce.consumer_key') !== ''
            && (string) config('services.woocommerce.consumer_secret') !== '';
    }
}
