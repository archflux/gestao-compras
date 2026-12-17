<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Customer\ValueObjects\Cpf;
use App\Domain\Purchase\Data\PageRequest;
use App\Domain\Purchase\Data\PurchaseCriteria;
use App\Domain\Shared\ValueObjects\Money;
use DateTimeImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Filtros e paginação compartilhados por GET /purchases e pelos endpoints do dashboard. */
final class PurchaseFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'reference_code' => ['nullable', 'string', 'max:255'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_email' => ['nullable', 'string', 'max:255'],
            'customer_cpf' => ['nullable', 'string', 'max:14'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'amount_min' => ['nullable', 'numeric', 'min:0'],
            'amount_max' => ['nullable', 'numeric', 'min:0'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            // Só compara o intervalo quando as duas datas já passaram na validação de formato.
            if ($validator->errors()->hasAny(['date_from', 'date_to'])) {
                return;
            }

            $dateFrom = $this->day('date_from');
            $dateTo = $this->day('date_to');

            if ($dateFrom !== null && $dateTo !== null && $dateTo < $dateFrom) {
                $validator->errors()->add('date_to', __('validation.date_order'));
            }
        });
    }

    public function criteria(): PurchaseCriteria
    {
        $dateTo = $this->day('date_to');

        return new PurchaseCriteria(
            referenceCode: $this->text('reference_code'),
            customerName: $this->text('customer_name'),
            customerEmail: $this->text('customer_email'),
            customerCpf: $this->cpfDigits(),
            dateFrom: $this->day('date_from'),
            // Data final inclusiva: vai até o último instante do dia no fuso da aplicação.
            dateTo: $dateTo?->setTime(23, 59, 59, 999999),
            amountMin: $this->money('amount_min'),
            amountMax: $this->money('amount_max'),
        );
    }

    public function pageRequest(): PageRequest
    {
        return new PageRequest(
            page: $this->intOr('page', 1),
            perPage: $this->intOr('per_page', 15),
        );
    }

    private function text(string $key): ?string
    {
        $value = $this->input($key);

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }

    private function cpfDigits(): ?string
    {
        $value = $this->text('customer_cpf');
        $digits = $value === null ? '' : Cpf::onlyDigits($value);

        return $digits === '' ? null : $digits;
    }

    private function day(string $key): ?DateTimeImmutable
    {
        $value = $this->text($key);

        return $value === null ? null : (DateTimeImmutable::createFromFormat('!Y-m-d', $value) ?: null);
    }

    private function money(string $key): ?Money
    {
        $value = $this->text($key);

        return $value === null ? null : Money::fromDecimal($value);
    }

    private function intOr(string $key, int $default): int
    {
        $value = $this->input($key);

        return $value === null ? $default : (int) $value;
    }
}
