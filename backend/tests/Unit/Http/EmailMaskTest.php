<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Support\EmailMask;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailMaskTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function emails(): iterable
    {
        yield 'parte local comum' => ['joao@x.com', 'j***@x.com'];
        yield 'domínio com subdomínios' => ['maria.silva@mail.exemplo.com.br', 'm***@mail.exemplo.com.br'];
        yield 'primeira letra acentuada' => ['élio@x.com', 'é***@x.com'];
        yield 'parte local de um caractere' => ['a@x.com', 'a***@x.com'];
        yield 'parte local vazia' => ['@x.com', '***@x.com'];
        yield 'sem arroba' => ['joaox.com', '***'];
        yield 'vazio' => ['', '***'];
    }

    #[DataProvider('emails')]
    public function test_mantem_so_o_primeiro_caractere_da_parte_local(string $email, string $esperado): void
    {
        $this->assertSame($esperado, EmailMask::apply($email));
    }

    public function test_nunca_devolve_a_parte_local_completa(): void
    {
        $this->assertStringNotContainsString('joaosilva', EmailMask::apply('joaosilva@x.com'));
    }
}
