<?php

declare(strict_types=1);

return [
    'required' => 'O campo :attribute é obrigatório.',
    'string' => 'O campo :attribute deve ser um texto.',
    'numeric' => 'O campo :attribute deve ser um número.',
    'integer' => 'O campo :attribute deve ser um número inteiro.',
    'array' => 'O campo :attribute deve ser uma lista.',
    'email' => 'O campo :attribute deve ser um e-mail válido.',
    'date' => 'O campo :attribute deve ser uma data válida.',
    'date_format' => 'O campo :attribute deve estar no formato :format.',
    'min' => [
        'numeric' => 'O campo :attribute deve ser no mínimo :min.',
        'array' => 'O campo :attribute deve ter no mínimo :min item.',
    ],
    'max' => [
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
        'numeric' => 'O campo :attribute não pode ser maior que :max.',
    ],
    'cpf' => 'O campo :attribute deve ser um CPF válido.',
    'date_order' => 'A data final deve ser igual ou posterior à data inicial.',

    'attributes' => [
        'email' => 'e-mail',
        'password' => 'senha',
        'reference_code' => 'código de referência',
        'amount' => 'valor',
        'discount' => 'desconto',
        'purchased_at' => 'data da compra',
        'notes' => 'observações',
        'customer' => 'cliente',
        'customer.name' => 'nome do cliente',
        'customer.email' => 'e-mail do cliente',
        'customer.cpf' => 'CPF do cliente',
        'products' => 'produtos',
        'products.*.name' => 'nome do produto',
        'products.*.quantity' => 'quantidade',
        'products.*.unit_price' => 'preço unitário',
        'customer_name' => 'nome do cliente',
        'customer_email' => 'e-mail do cliente',
        'customer_cpf' => 'CPF do cliente',
        'date_from' => 'data inicial',
        'date_to' => 'data final',
        'amount_min' => 'valor mínimo',
        'amount_max' => 'valor máximo',
        'page' => 'página',
        'per_page' => 'itens por página',
    ],
];
