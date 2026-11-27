<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../libs/Constants.php';

/**
 * Prüft, ob die Konstanten zu den Formularen und Übersetzungen der Module passen.
 */
class ConstantsTest extends TestCase
{
    public static function moduleProvider(): array
    {
        return [
            '11880'           => ['Rueckwaertssuche11880'],
            'Das Örtliche'    => ['RueckwaertssucheDasOertliche'],
            'search.ch'       => ['RueckwaertssucheTelSearchCH'],
            'Das Telefonbuch' => ['RueckwaertssucheDasTelefonbuch'],
        ];
    }

    #[DataProvider('moduleProvider')]
    public function testFormUsesPropertyConstants(string $Module): void
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/../' . $Module . '/form.json'), true, flags: JSON_THROW_ON_ERROR);
        $Names = array_column($Form['elements'], 'name');
        $Properties = (new ReflectionClass(\Rueckwaertssuche\Property::class))->getConstants();
        $this->assertEqualsCanonicalizing(array_values($Properties), $Names);
    }

    public function testProviderGuidsMatchModules(): void
    {
        $Guids = [];
        foreach (self::moduleProvider() as [$Module]) {
            $Guids[] = json_decode(file_get_contents(__DIR__ . '/../' . $Module . '/module.json'), true, flags: JSON_THROW_ON_ERROR)['id'];
        }
        $this->assertEqualsCanonicalizing($Guids, \Rueckwaertssuche\ModuleGuid::Providers);
        $Form = json_decode(file_get_contents(__DIR__ . '/../RueckwaertssucheMulti/form.json'), true, flags: JSON_THROW_ON_ERROR);
        $List = array_values(array_filter($Form['elements'], fn ($Element) => ($Element['name'] ?? '') === \Rueckwaertssuche\MultiProperty::Instances))[0];
        $this->assertEqualsCanonicalizing($Guids, $List['columns'][0]['edit']['validModules']);
    }

    public function testMultiFormUsesPropertyConstants(): void
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/../RueckwaertssucheMulti/form.json'), true, flags: JSON_THROW_ON_ERROR);
        $Names = array_values(array_filter(array_column($Form['elements'], 'name')));
        $Properties = (new ReflectionClass(\Rueckwaertssuche\MultiProperty::class))->getConstants();
        $this->assertEqualsCanonicalizing(array_values($Properties), $Names);
    }

    #[DataProvider('moduleProvider')]
    public function testErrorMessagesAreTranslated(string $Module): void
    {
        require_once __DIR__ . '/../libs/Parser.php';
        $Locale = json_decode(file_get_contents(__DIR__ . '/../' . $Module . '/locale.json'), true, flags: JSON_THROW_ON_ERROR);
        $Messages = array_merge(
            array_values((new ReflectionClass(\RueckwaertssucheParser\ParserException::class))->getConstants()),
            ['Invalid phone number', 'Connection to %1$s failed: %2$s']
        );
        foreach ($Messages as $Message) {
            $this->assertArrayHasKey($Message, $Locale['translations']['de'], $Message);
        }
    }
}
