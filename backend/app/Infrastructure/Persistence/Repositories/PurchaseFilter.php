<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Customer\ValueObjects\Cpf;
use App\Domain\Purchase\Data\PurchaseCriteria;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Filtros de PurchaseCriteria, compartilhados pela busca de compras e pelas estatísticas.
 * A consulta precisa ter join com a tabela customers.
 */
final class PurchaseFilter
{
    public function apply(EloquentBuilder|QueryBuilder $query, PurchaseCriteria $criteria): EloquentBuilder|QueryBuilder
    {
        if (($referenceCode = $this->text($criteria->referenceCode)) !== null) {
            $query->where('purchases.reference_code', 'ilike', $this->contains($referenceCode));
        }

        if (($customerName = $this->text($criteria->customerName)) !== null) {
            $query->where('customers.name', 'ilike', $this->contains($customerName));
        }

        if (($customerEmail = $this->text($criteria->customerEmail)) !== null) {
            $query->where('customers.email', 'ilike', $this->contains($customerEmail));
        }

        // CPF é comparado apenas pelos dígitos, com ou sem máscara.
        if (($digits = Cpf::onlyDigits($criteria->customerCpf ?? '')) !== '') {
            $query->where('customers.cpf', 'like', $this->contains($digits));
        }

        if ($criteria->dateFrom !== null) {
            $query->where('purchases.purchased_at', '>=', $this->timestamp($criteria->dateFrom));
        }

        // dateTo já representa o fim do dia, portanto o limite é inclusivo.
        if ($criteria->dateTo !== null) {
            $query->where('purchases.purchased_at', '<=', $this->timestamp($criteria->dateTo));
        }

        if ($criteria->amountMin !== null) {
            $query->where('purchases.amount_cents', '>=', $criteria->amountMin->cents);
        }

        if ($criteria->amountMax !== null) {
            $query->where('purchases.amount_cents', '<=', $criteria->amountMax->cents);
        }

        return $query;
    }

    private function text(?string $value): ?string
    {
        $trimmed = trim($value ?? '');

        return $trimmed === '' ? null : $trimmed;
    }

    /** Escapa os curingas do LIKE (% _ \) para que o texto do usuário seja tratado literalmente. */
    private function contains(string $value): string
    {
        return '%'.addcslashes($value, '%_\\').'%';
    }

    /** Envia o instante com offset e microssegundos, preservando o fuso informado. */
    private function timestamp(DateTimeInterface $value): string
    {
        return $value->format('Y-m-d\TH:i:s.uP');
    }
}
