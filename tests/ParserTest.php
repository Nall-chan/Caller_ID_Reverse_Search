<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RueckwaertssucheParser\Number;
use RueckwaertssucheParser\Parser11880;
use RueckwaertssucheParser\ParserDasOertliche;
use RueckwaertssucheParser\ParserDasTelefonbuch;
use RueckwaertssucheParser\ParserException;
use RueckwaertssucheParser\ParserTelSearchCH;

require_once __DIR__ . '/../libs/Parser.php';

/**
 * Prüft Rufnummer-Normalisierung und die Anbieter-Parser gegen Mitschnitte (tests/fixtures, aufgenommen 2026-11-27).
 */
class ParserTest extends TestCase
{
    public static function normalizeProvider(): array
    {
        return [
            'international'          => ['+49 451 30500511', '', '+4945130500511'],
            'international 00'       => ['0049 451 305005-11', '', '+4945130500511'],
            'national'               => ['0451/30500511', '', '045130500511'],
            'local with area code'   => ['30500511', '0451', '045130500511'],
            'local without area code'=> ['30500511', '', '30500511'],
            'area code with spaces'  => ['39770', ' 0451 ', '045139770'],
            'empty'                  => ['', '0451', ''],
            'no digits'              => [' - ', '0451', ''],
            'plus only'              => ['+', '', ''],
        ];
    }

    #[DataProvider('normalizeProvider')]
    public function testNormalize(string $Input, string $AreaCode, string $Expected): void
    {
        $this->assertSame($Expected, Number::Normalize($Input, $AreaCode));
    }

    public static function countryCodeProvider(): array
    {
        return [
            'national +49'                 => ['0451 30500511', '', '+49', '+4945130500511'],
            'national 0049'                => ['045130500511', '', '0049', '+4945130500511'],
            'national 49'                  => ['045130500511', '', '49', '+4945130500511'],
            'national CH'                  => ['044 200 00 00', '', '+41', '+41442000000'],
            'local + area code + country'  => ['30500511', '0451', '+49', '+4945130500511'],
            'given country code wins'      => ['+41442000000', '', '+49', '+41442000000'],
            'given 00 country code wins'   => ['0041442000000', '', '+49', '+41442000000'],
            'local without area code'      => ['30500511', '', '+49', '30500511'],
            'no country code configured'   => ['045130500511', '', '', '045130500511'],
        ];
    }

    #[DataProvider('countryCodeProvider')]
    public function testNormalizeWithCountryCode(string $Input, string $AreaCode, string $CountryCode, string $Expected): void
    {
        $this->assertSame($Expected, Number::Normalize($Input, $AreaCode, $CountryCode));
    }

    public function testSupportedCountries(): void
    {
        foreach ([Parser11880::class, ParserDasOertliche::class, ParserDasTelefonbuch::class] as $Parser) {
            $this->assertTrue($Parser::Supports('+4945139770'), $Parser);
            $this->assertTrue($Parser::Supports('045139770'), $Parser);
            $this->assertFalse($Parser::Supports('+41442000000'), $Parser);
        }
        $this->assertTrue(ParserTelSearchCH::Supports('+41442000000'));
        $this->assertTrue(ParserTelSearchCH::Supports('+4232360000'));
        $this->assertTrue(ParserTelSearchCH::Supports('0442000000'));
        $this->assertFalse(ParserTelSearchCH::Supports('+4945139770'));
    }

    public function testDefaultCountryCodes(): void
    {
        $this->assertSame('+49', Parser11880::DefaultCountryCode);
        $this->assertSame('+49', ParserDasOertliche::DefaultCountryCode);
        $this->assertSame('+41', ParserTelSearchCH::DefaultCountryCode);
        $this->assertSame('+49', ParserDasTelefonbuch::DefaultCountryCode);
        $this->assertSame('https://www.dastelefonbuch.de/R%C3%BCckw%C3%A4rts-Suche/%2B4945139770', ParserDasTelefonbuch::Url('+4945139770'));
    }

    public function testToNational(): void
    {
        $this->assertSame('045139770', Number::ToNational('+4945139770', '49'));
        $this->assertSame('0041442000000', Number::ToNational('+41442000000', '49'));
        $this->assertSame('045139770', Number::ToNational('045139770', '49'));
    }

    public function testUrls(): void
    {
        $this->assertSame('https://www.11880.com/rueckwaertssuche/%2B4945130500511', Parser11880::Url('+4945130500511'));
        $this->assertSame('https://www.dasoertliche.de/rueckwaertssuche/?ph=045139770', ParserDasOertliche::Url('+4945139770'));
        $this->assertSame('https://search.ch/tel/?tel=%2B41442000000', ParserTelSearchCH::Url('+41442000000'));
    }

    public static function fixtureProvider(): array
    {
        return [
            '11880 hit'                  => [Parser11880::class, 200, '11880_hit', 'Symcon GmbH'],
            '11880 no hit'               => [Parser11880::class, 200, '11880_nohit', false],
            'Das Örtliche hit'           => [ParserDasOertliche::class, 200, 'oe_hit', 'Zentrales Gemeindebüro der Innenstadtkirchen (außer St. Petri) St. Marien Gemeindebüro'],
            'Das Örtliche no hit'        => [ParserDasOertliche::class, 404, 'oe_nohit', false],
            'Das Örtliche alternative'   => [ParserDasOertliche::class, 200, 'oe_alternative', false],
            'search.ch hit'              => [ParserTelSearchCH::class, 200, 'ch_hit', 'GIB-Solutions AG'],
            'search.ch no hit'           => [ParserTelSearchCH::class, 404, 'ch_nohit', false],
            'Das Telefonbuch hit'        => [ParserDasTelefonbuch::class, 200, 'tb_hit', 'Zentrales Gemeindebüro der Innenstadtkirchen (außer St. Petri) St. Marien Gemeindebüro'],
            'Das Telefonbuch no hit'     => [ParserDasTelefonbuch::class, 410, 'tb_nohit', false],
        ];
    }

    #[DataProvider('fixtureProvider')]
    public function testParseFixture(string $Parser, int $HttpCode, string $Fixture, string|false $Expected): void
    {
        $Html = file_get_contents(__DIR__ . '/fixtures/' . $Fixture . '.html');
        $this->assertSame($Expected, $Parser::Parse($HttpCode, $Html));
    }

    public static function parserProvider(): array
    {
        return [
            '11880'           => [Parser11880::class],
            'Das Örtliche'    => [ParserDasOertliche::class],
            'search.ch'       => [ParserTelSearchCH::class],
            'Das Telefonbuch' => [ParserDasTelefonbuch::class],
        ];
    }

    #[DataProvider('parserProvider')]
    public function testUnexpectedHttpCode(string $Parser): void
    {
        $this->expectException(ParserException::class);
        $this->expectExceptionMessage(ParserException::UnexpectedHttpCode);
        $this->expectExceptionCode(503);
        $Parser::Parse(503, '<html></html>');
    }

    #[DataProvider('parserProvider')]
    public function testEmptyAnswer(string $Parser): void
    {
        $this->expectException(ParserException::class);
        $this->expectExceptionMessage(ParserException::InvalidAnswer);
        $Parser::Parse(200, '');
    }

    #[DataProvider('parserProvider')]
    public function testUnknownPage(string $Parser): void
    {
        $this->expectException(ParserException::class);
        $this->expectExceptionMessage(ParserException::InvalidAnswer);
        $Parser::Parse(200, '<html><head><title>Wartungsarbeiten</title></head><body><p>Bitte später erneut versuchen.</p></body></html>');
    }

    /**
     * Ein Seitenwechsel bei Das Örtliche (200 ohne Eintrag und ohne Hinweis „alternatives Ergebnis“) darf nicht als „kein Eintrag“ gewertet werden.
     */
    public function testDasOertlicheLandingPageIsError(): void
    {
        $Html = file_get_contents(__DIR__ . '/fixtures/oe_nohit.html');
        $this->expectException(ParserException::class);
        ParserDasOertliche::Parse(200, $Html);
    }
}
