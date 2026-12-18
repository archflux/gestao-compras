<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Purchase\Services\PurchaseServiceInterface;
use App\Http\Controllers\Controller;
use App\Infrastructure\Integration\WooCommerce\Exceptions\IncompleteWooCommerceOrderException;
use App\Infrastructure\Integration\WooCommerce\WooCommerceOrderMapper;
use App\Infrastructure\Integration\WooCommerce\WooCommerceSignatureVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class WooCommerceWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        WooCommerceSignatureVerifier $verifier,
        WooCommerceOrderMapper $mapper,
        PurchaseServiceInterface $purchases,
    ): JsonResponse {
        // A assinatura é calculada sobre o corpo bruto, por isso não se usa $request->json() antes da validação.
        $rawBody = $request->getContent();
        // O WooCommerce envia o ping do webhook sem assinatura; ele não carrega dados, então é apenas confirmado.
        if (preg_match('/^webhook_id=\d+$/', $rawBody) === 1) {
            return response()->json(['meta' => ['status' => 'ping']]);
        }

        $secret = (string) config('services.woocommerce.webhook_secret');
        $signature = $request->headers->get('X-WC-Webhook-Signature');

        if (! $verifier->isValid($rawBody, $signature, $secret)) {
            Log::warning('Webhook do WooCommerce recusado: assinatura inválida.', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Assinatura do webhook inválida.'], 401);
        }

        $order = json_decode($rawBody, true);

        if (! is_array($order)) {
            return response()->json(['message' => 'O corpo da requisição deve ser um JSON válido.'], 422);
        }

        if (! in_array($order['status'] ?? null, WooCommerceOrderMapper::REGISTERED_STATUSES, true)) {
            Log::info('Pedido do WooCommerce ignorado por status.', [
                'pedido_id' => $order['id'] ?? null,
                'status' => $order['status'] ?? null,
            ]);

            return response()->json(['meta' => ['status' => 'skipped']]);
        }

        try {
            $newPurchase = $mapper->toNewPurchase($order);
        } catch (IncompleteWooCommerceOrderException $exception) {
            Log::warning('Pedido do WooCommerce não registrado por dados incompletos.', [
                'pedido_id' => $order['id'] ?? null,
                'motivo' => $exception->getMessage(),
            ]);

            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $result = $purchases->register($newPurchase);

        Log::info('Webhook do WooCommerce processado.', [
            'pedido_id' => $order['id'] ?? null,
            'codigo' => $result->purchase->referenceCode,
            'resultado' => $result->created ? 'criada' : 'repetida',
        ]);

        return response()->json(
            [
                'data' => ['reference_code' => $result->purchase->referenceCode],
                'meta' => ['status' => $result->created ? 'created' : 'ignored'],
            ],
            $result->created ? 201 : 200,
        );
    }
}
