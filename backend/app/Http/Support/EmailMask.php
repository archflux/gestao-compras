<?php

declare(strict_types=1);

namespace App\Http\Support;

final class EmailMask
{
    /**
     * Mantém só o primeiro caractere da parte local. Arquivos de log são lidos e copiados com mais frequência
     * que o banco, por isso o e-mail completo não é gravado neles.
     */
    public static function apply(string $email): string
    {
        $at = strrpos($email, '@');

        if ($at === false) {
            return '***';
        }

        return mb_substr(substr($email, 0, $at), 0, 1).'***'.substr($email, $at);
    }
}
