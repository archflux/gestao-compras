<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Dados de demonstração
    |--------------------------------------------------------------------------
    |
    | Compras fictícias criadas pelo seeder na primeira subida. Só são criadas
    | em APP_ENV=local e quando o banco não tem nenhuma compra.
    |
    */

    'demo_data' => filter_var(env('SEED_DEMO_DATA', true), FILTER_VALIDATE_BOOLEAN),

];
