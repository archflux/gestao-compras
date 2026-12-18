<?php

declare(strict_types=1);

namespace App\Infrastructure\Integration\WooCommerce;

use App\Infrastructure\Integration\WooCommerce\Exceptions\WooCommerceUnavailableException;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Cliente da API REST v3 da loja, usado para buscar pedidos que o webhook possa ter deixado de receber.
 */
final class WooCommerceOrderClient
{
    private const TIMEOUT_SECONDS = 15;

    private const PER_PAGE = 100;

    /**
     * Devolve todos os pedidos processing ou completed alterados desde $since, percorrendo todas as páginas.
     *
     * @return list<array<string, mixed>>
     *
     * @throws WooCommerceUnavailableException quando a loja não responde ou devolve erro
     */
    public function ordersModifiedSince(DateTimeImmutable $since): array
    {
        $orders = [];
        $page = 1;

        do {
            $response = $this->fetchPage($since, $page);
            $body = $response->json();

            if (! is_array($body)) {
                throw new WooCommerceUnavailableException('A loja WooCommerce devolveu uma resposta inesperada.');
            }

            $orders = array_merge($orders, $body);
            $totalPages = (int) $response->header('X-WP-TotalPages');
            $page++;
        } while ($page <= $totalPages);

        return $orders;
    }

    private function fetchPage(DateTimeImmutable $since, int $page): Response
    {
        // dates_are_gmt=true é o que faz modified_after ser lido em UTC; sem ele a loja usa o fuso local.
        $query = http_build_query([
            'rest_route' => '/wc/v3/orders',
            'consumer_key' => (string) config('services.woocommerce.consumer_key'),
            'consumer_secret' => (string) config('services.woocommerce.consumer_secret'),
            'modified_after' => $since->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s'),
            'dates_are_gmt' => 'true',
        ]);

        // status[] aparece literal porque o contrato com a loja é esse; http_build_query o codificaria como status[0].
        $url = rtrim((string) config('services.woocommerce.api_url'), '/')
            .'/index.php?'.$query
            .'&status[]=processing&status[]=completed'
            .'&per_page='.self::PER_PAGE
            .'&page='.$page;

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->acceptJson()->get($url);
        } catch (ConnectionException) {
            throw new WooCommerceUnavailableException('Não foi possível conectar à loja WooCommerce.');
        }

        if (! $response->successful()) {
            throw new WooCommerceUnavailableException("A loja WooCommerce respondeu com HTTP {$response->status()}.");
        }

        return $response;
    }
}
