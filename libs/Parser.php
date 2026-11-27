<?php

declare(strict_types=1);

/**
 * Rufnummer-Normalisierung und Parser der Anbieter-Seiten.
 * Ohne Abhängigkeit zu Symcon, getestet in tests/ParserTest.php mit Mitschnitten aus tests/fixtures.
 *
 * @package       Caller ID Reverse Search
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       1.30
 */

namespace RueckwaertssucheParser;

/**
 * Fehler beim Auswerten einer Antwort.
 * Die Meldung ist ein übersetzbarer Text mit den Platzhaltern %1$s (Anbieter) und %2$d (HTTP-Status).
 */
class ParserException extends \RuntimeException
{
    public const UnexpectedHttpCode = 'Unexpected answer from %1$s (HTTP %2$d)';
    public const InvalidAnswer = 'Answer from %1$s could not be evaluated';
}

/**
 * Hilfsfunktionen für Rufnummern.
 */
final class Number
{
    /**
     * Normalisiert eine Rufnummer.
     * Entfernt Leer- und Trennzeichen, wandelt 00 in +, stellt bei Nummern ohne führende 0 die Vorwahl voran
     * und ergänzt bei nationalen Nummern (0…) die Ländervorwahl. Eine übergebene Länderkennung (+… / 00…) hat immer Vorrang.
     *
     * @param string $Number Die übergebene Rufnummer.
     * @param string $AreaCode Die Vorwahl für Nummern ohne führende 0.
     * @param string $CountryCode Die Ländervorwahl für nationale Nummern (+49, 0049 oder 49), leer = Nummer national lassen.
     *
     * @return string Die normalisierte Rufnummer oder ein Leerstring, wenn sie keine Ziffern enthält.
     */
    public static function Normalize(string $Number, string $AreaCode, string $CountryCode = ''): string
    {
        $Number = trim($Number);
        $International = str_starts_with($Number, '+');
        $Number = preg_replace('/\D/', '', $Number);
        if ($Number === '') {
            return '';
        }
        if ($International) {
            return '+' . $Number;
        }
        if (str_starts_with($Number, '00')) {
            return '+' . substr($Number, 2);
        }
        if (!str_starts_with($Number, '0')) {
            $Number = preg_replace('/[^\d+]/', '', $AreaCode) . $Number;
        }
        $CountryCode = self::CleanCountryCode($CountryCode);
        if (($CountryCode !== '') && str_starts_with($Number, '0') && !str_starts_with($Number, '00')) {
            return '+' . $CountryCode . substr($Number, 1);
        }
        return $Number;
    }

    /**
     * Bereinigt eine Ländervorwahl.
     *
     * @param string $CountryCode Ländervorwahl in der Form +49, 0049 oder 49.
     *
     * @return string Nur die Ziffern der Ländervorwahl (z.B. 49) oder ein Leerstring.
     */
    public static function CleanCountryCode(string $CountryCode): string
    {
        $CountryCode = preg_replace('/\D/', '', $CountryCode);
        return ltrim($CountryCode, '0');
    }

    /**
     * Wandelt eine Rufnummer in die nationale Schreibweise eines Landes (0…).
     * Nummern anderer Länder werden in der Schreibweise 00… geliefert.
     *
     * @param string $Number Normalisierte Rufnummer.
     * @param string $CountryCode Ländervorwahl ohne + (z.B. 49).
     *
     * @return string Die Rufnummer.
     */
    public static function ToNational(string $Number, string $CountryCode): string
    {
        if (str_starts_with($Number, '+' . $CountryCode)) {
            return '0' . substr($Number, strlen($CountryCode) + 1);
        }
        if (str_starts_with($Number, '+')) {
            return '00' . substr($Number, 1);
        }
        return $Number;
    }
}

/**
 * Basisklasse der Anbieter-Parser.
 * Ein Parser kennt die Such-URL und wertet die Antwort aus, ohne selbst Daten abzurufen.
 */
abstract class Parser
{
    /** Anzeigename des Anbieters für Meldungen */
    public const Provider = '';
    /** Standard-Ländervorwahl für neue Instanzen */
    public const DefaultCountryCode = '';
    /** Ländervorwahlen (ohne +), die der Anbieter kennt; leer = alle */
    public const Countries = [];

    /**
     * Prüft, ob der Anbieter die Rufnummer kennen kann.
     * Nationale Nummern (0…) gelten immer als unterstützt, internationale nur mit einer Ländervorwahl aus Countries.
     *
     * @param string $Number Normalisierte Rufnummer.
     *
     * @return bool true, wenn eine Anfrage sinnvoll ist.
     */
    public static function Supports(string $Number): bool
    {
        if ((count(static::Countries) === 0) || !str_starts_with($Number, '+')) {
            return true;
        }
        foreach (static::Countries as $CountryCode) {
            if (str_starts_with($Number, '+' . $CountryCode)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Liefert die Such-URL für eine Rufnummer.
     *
     * @param string $Number Normalisierte Rufnummer.
     *
     * @return string Die URL.
     */
    abstract public static function Url(string $Number): string;

    /**
     * Wertet die Antwort des Anbieters aus.
     * HTTP 404 bedeutet bei allen Anbietern: kein Eintrag.
     *
     * @param int $HttpCode HTTP-Status der Antwort (nach Weiterleitungen).
     * @param string $Html Inhalt der Antwort.
     *
     * @throws ParserException Wenn die Antwort nicht ausgewertet werden kann.
     *
     * @return string|false Der Name oder false, wenn kein Eintrag existiert.
     */
    public static function Parse(int $HttpCode, string $Html): string|false
    {
        if ($HttpCode === 404) {
            return false;
        }
        if ($HttpCode !== 200) {
            throw new ParserException(ParserException::UnexpectedHttpCode, $HttpCode);
        }
        $Name = static::ParseDocument(self::LoadHtml($Html));
        if ($Name === null) {
            throw new ParserException(ParserException::InvalidAnswer, $HttpCode);
        }
        return $Name;
    }

    /**
     * Wertet eine Antwortseite mit HTTP 200 aus.
     *
     * @param \DOMXPath $XPath Die Seite.
     *
     * @return string|false|null Der Name, false wenn die Seite keinen Eintrag meldet, null wenn die Seite unbekannt ist.
     */
    abstract protected static function ParseDocument(\DOMXPath $XPath): string|false|null;

    /**
     * Liefert den bereinigten Text des ersten Treffers einer XPath-Abfrage.
     *
     * @param \DOMXPath $XPath Die Seite.
     * @param string $Query Die XPath-Abfrage.
     *
     * @return string|null Der Text ohne doppelte Leerzeichen oder null, wenn kein Element mit Text gefunden wurde.
     */
    protected static function QueryText(\DOMXPath $XPath, string $Query): ?string
    {
        $Nodes = $XPath->query($Query);
        if (($Nodes === false) || ($Nodes->length === 0)) {
            return null;
        }
        $Text = trim(preg_replace('/\s+/u', ' ', $Nodes->item(0)->textContent));
        return $Text === '' ? null : $Text;
    }

    /**
     * Prüft, ob ein Element mit der CSS-Klasse existiert.
     *
     * @param \DOMXPath $XPath Die Seite.
     * @param string $Class Die CSS-Klasse.
     *
     * @return bool true, wenn mindestens ein Element die Klasse trägt.
     */
    protected static function HasClass(\DOMXPath $XPath, string $Class): bool
    {
        $Nodes = $XPath->query(self::ClassQuery($Class));
        return ($Nodes !== false) && ($Nodes->length > 0);
    }

    /**
     * Liefert einen XPath-Ausdruck für Elemente mit einer CSS-Klasse.
     *
     * @param string $Class Die CSS-Klasse.
     * @param string $Element Elementname, Standard alle.
     *
     * @return string Der XPath-Ausdruck.
     */
    protected static function ClassQuery(string $Class, string $Element = '*'): string
    {
        return '//' . $Element . "[contains(concat(' ', normalize-space(@class), ' '), ' " . $Class . " ')]";
    }

    /**
     * Erzeugt aus HTML ein DOMXPath-Objekt.
     *
     * @param string $Html Der HTML-Inhalt.
     *
     * @throws ParserException Wenn der Inhalt leer ist oder nicht verarbeitet werden kann.
     *
     * @return \DOMXPath Die Seite.
     */
    private static function LoadHtml(string $Html): \DOMXPath
    {
        if (trim($Html) === '') {
            throw new ParserException(ParserException::InvalidAnswer, 200);
        }
        $Dom = new \DOMDocument();
        $InternalErrors = libxml_use_internal_errors(true);
        $Loaded = $Dom->loadHTML('<?xml encoding="UTF-8">' . $Html);
        libxml_clear_errors();
        libxml_use_internal_errors($InternalErrors);
        if ($Loaded === false) {
            throw new ParserException(ParserException::InvalidAnswer, 200);
        }
        return new \DOMXPath($Dom);
    }
}

/**
 * Parser für 11880.com.
 * Kein Eintrag: HTTP 200 mit Seitentitel „Leider wurde zu dieser Suche kein Eintrag gefunden.“
 * Treffer: Detailseite, Name in h1.title (der Seitentitel enthält zusätzlich den Ort).
 */
final class Parser11880 extends Parser
{
    public const Provider = '11880';
    public const DefaultCountryCode = '+49';
    public const Countries = ['49'];
    /** Such-URL, die Rufnummer wird angehängt */
    private const SearchUrl = 'https://www.11880.com/rueckwaertssuche/';

    public static function Url(string $Number): string
    {
        return self::SearchUrl . rawurlencode($Number);
    }

    protected static function ParseDocument(\DOMXPath $XPath): string|false|null
    {
        $Title = self::QueryText($XPath, '//title') ?? '';
        if (str_starts_with($Title, 'Leider wurde zu dieser Suche kein Eintrag gefunden')) {
            return false;
        }
        $Name = self::QueryText($XPath, self::ClassQuery('title', 'h1'));
        if ($Name !== null) {
            return $Name;
        }
        if (str_contains($Title, 'Telefonbuch Rückwärtssuche')) {
            // Trefferliste statt Detailseite (nicht mehr live gesehen, Pfad aus Version 1.20 übernommen)
            return self::QueryText($XPath, '/html/body/div[3]/section/div[1]/div[2]/div[1]/div[1]/div[3]/ol/li[2]/div[1]/div[1]/a/h2') ?? false;
        }
        return null;
    }
}

/**
 * Parser für dasoertliche.de (nur deutsche Rufnummern, national geschrieben).
 * Treffer: Weiterleitung auf die Detailseite, Name in div.name > h1.
 * Kein Eintrag: HTTP 404.
 * „Alternatives Ergebnis“ mit automatisch gekürzter Rufnummer (HTTP 200, div.nonumber): gilt als kein Eintrag.
 */
final class ParserDasOertliche extends Parser
{
    public const Provider = 'Das Örtliche';
    public const DefaultCountryCode = '+49';
    public const Countries = ['49'];
    /** Such-URL, die Rufnummer wird angehängt */
    private const SearchUrl = 'https://www.dasoertliche.de/rueckwaertssuche/?ph=';
    /** Ländervorwahl, Rufnummern werden national übergeben */
    private const CountryCode = '49';

    public static function Url(string $Number): string
    {
        return self::SearchUrl . rawurlencode(Number::ToNational($Number, self::CountryCode));
    }

    protected static function ParseDocument(\DOMXPath $XPath): string|false|null
    {
        $Name = self::QueryText($XPath, self::ClassQuery('name', 'div') . '/h1');
        if ($Name !== null) {
            return $Name;
        }
        if (self::HasClass($XPath, 'nonumber')) {
            return false;
        }
        return null;
    }
}

/**
 * Parser für dastelefonbuch.de.
 * Treffer: HTTP 200, Name im Element mit itemprop="name".
 * Kein Eintrag: HTTP 410 (Gone).
 */
final class ParserDasTelefonbuch extends Parser
{
    public const Provider = 'Das Telefonbuch';
    public const DefaultCountryCode = '+49';
    public const Countries = ['49'];
    /** Such-URL, die Rufnummer wird angehängt (Pfad „Rückwärts-Suche“) */
    private const SearchUrl = 'https://www.dastelefonbuch.de/R%C3%BCckw%C3%A4rts-Suche/';

    public static function Url(string $Number): string
    {
        return self::SearchUrl . rawurlencode($Number);
    }

    public static function Parse(int $HttpCode, string $Html): string|false
    {
        if ($HttpCode === 410) {
            return false;
        }
        return parent::Parse($HttpCode, $Html);
    }

    protected static function ParseDocument(\DOMXPath $XPath): string|false|null
    {
        return self::QueryText($XPath, '//*[@itemprop="name"]');
    }
}

/**
 * Parser für search.ch (Schweiz).
 * Treffer: Name in .tel-detail-baseinfo > h1 (Detailseite) bzw. .tel-result-main > h1.
 * Kein Eintrag: HTTP 404.
 */
final class ParserTelSearchCH extends Parser
{
    public const Provider = 'search.ch';
    public const DefaultCountryCode = '+41';
    /** Schweiz und Liechtenstein */
    public const Countries = ['41', '423'];
    /** Such-URL, die Rufnummer wird angehängt */
    private const SearchUrl = 'https://search.ch/tel/?tel=';

    public static function Url(string $Number): string
    {
        return self::SearchUrl . rawurlencode($Number);
    }

    protected static function ParseDocument(\DOMXPath $XPath): string|false|null
    {
        return self::QueryText($XPath, self::ClassQuery('tel-detail-baseinfo') . '/h1')
            ?? self::QueryText($XPath, self::ClassQuery('tel-result-main') . '/h1');
    }
}
