<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Customer\ValueObjects\Cpf;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CpfTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function cpfsValidos(): iterable
    {
        yield 'sem máscara' => ['52998224725'];
        yield 'com máscara' => ['529.982.247-25'];
        yield 'outro válido' => ['111.444.777-35'];
    }

    /** @return iterable<string, array{string}> */
    public static function cpfsInvalidos(): iterable
    {
        yield 'dígito verificador errado' => ['529.982.247-26'];
        yield 'sequência repetida' => ['11111111111'];
        yield 'zeros' => ['00000000000'];
        yield 'tamanho menor' => ['1234567890'];
        yield 'tamanho maior' => ['529982472500'];
        yield 'vazio' => [''];
    }

    #[DataProvider('cpfsValidos')]
    public function test_aceita_cpf_valido_com_ou_sem_mascara(string $cpf): void
    {
        $this->assertTrue(Cpf::isValid($cpf));
    }

    #[DataProvider('cpfsInvalidos')]
    public function test_rejeita_cpf_invalido(string $cpf): void
    {
        $this->assertFalse(Cpf::isValid($cpf));
    }

    public function test_from_string_guarda_apenas_os_digitos(): void
    {
        $this->assertSame('52998224725', Cpf::fromString('529.982.247-25')->value);
    }

    public function test_from_string_lanca_excecao_para_cpf_invalido(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Cpf::fromString('529.982.247-26');
    }

    public function test_only_digits_remove_qualquer_caractere_que_nao_seja_digito(): void
    {
        $this->assertSame('52998224725', Cpf::onlyDigits(' 529.982.247-25 '));
    }
}
