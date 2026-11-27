<?php

declare(strict_types=1);

/**
 * Konstanten der Rückwärtssuche-Module.
 *
 * @package       Caller ID Reverse Search
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       1.30
 */

namespace Rueckwaertssuche;

/**
 * Namen der Instanz-Eigenschaften.
 */
final class Property
{
    /** Vorwahl für Rufnummern ohne führende 0 */
    public const AreaCode = 'AreaCode';
    /** Ländervorwahl für Rufnummern ohne Länderkennung (z.B. +49) */
    public const CountryCode = 'CountryCode';
    /** Gültigkeit eines gefundenen Namens im Cache in Tagen */
    public const CacheLifetimeHit = 'CacheLifetimeHit';
    /** Gültigkeit von „kein Eintrag gefunden“ im Cache in Stunden */
    public const CacheLifetimeNoHit = 'CacheLifetimeNoHit';
    /** Zeitüberschreitung einer Abfrage in Sekunden */
    public const Timeout = 'Timeout';
}

/**
 * Namen der Instanz-Eigenschaften des Sammelmoduls.
 */
final class MultiProperty
{
    /** Vorwahl für Rufnummern ohne führende 0 */
    public const AreaCode = 'AreaCode';
    /** Ländervorwahl für Rufnummern ohne Länderkennung; die Nummer geht damit international an alle Anbieter */
    public const CountryCode = 'CountryCode';
    /** Liste der abzufragenden Rückwärtssuche-Instanzen in Reihenfolge (JSON) */
    public const Instances = 'Instances';
}

/**
 * Modul-GUIDs der Anbieter-Module, die das Sammelmodul abfragen darf.
 */
final class ModuleGuid
{
    public const Search11880 = '{243EF65B-B909-1070-09F1-6F7EF2EDFED4}';
    public const DasOertliche = '{D8A9CD14-959C-2CC0-CB1D-C29B2A4A8C93}';
    public const TelSearchCH = '{ECD03F5E-6087-82D1-282E-D5D426FE57BC}';
    public const DasTelefonbuch = '{BEA8AB97-121B-62DE-04C0-1D871D85D9F2}';
    public const Providers = [self::Search11880, self::DasOertliche, self::TelSearchCH, self::DasTelefonbuch];
}

/**
 * Einstellungen des Caches.
 */
final class Cache
{
    /** Standard: Gültigkeit eines gefundenen Namens in Tagen */
    public const DefaultLifetimeHitDays = 7;
    /** Standard: Gültigkeit von „kein Eintrag gefunden“ in Stunden */
    public const DefaultLifetimeNoHitHours = 24;
    /** Name der Liste im Popup „Cache anzeigen“ */
    public const ListName = 'CacheList';
}

/**
 * Einstellungen der HTTP-Abfragen.
 */
final class Http
{
    /** Standard: Zeitüberschreitung für Verbindungsaufbau und Abfrage in Sekunden */
    public const DefaultTimeout = 5;
    /** Maximale Anzahl Weiterleitungen */
    public const MaxRedirects = 5;
    /** User-Agent der Abfragen; ohne User-Agent blockieren einige Anbieter */
    public const UserAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)';
    /** Pause nach einem Fehler in Sekunden, in der keine Anfragen an den Anbieter gehen (5 Minuten) */
    public const RetryDelay = 300;
}
