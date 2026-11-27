<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/BaseModule.php';

/**
 * Rückwärtssuche über search.ch (Schweiz).
 * Abruf, Cache und Fehlerbehandlung stellt RueckwaertssucheBase bereit, die Auswertung der Seite \RueckwaertssucheParser\ParserTelSearchCH.
 *
 * @package       Caller ID Reverse Search
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       1.30
 */
class RueckwaertssucheTelSearchCH extends RueckwaertssucheBase
{
    protected const ParserClass = \RueckwaertssucheParser\ParserTelSearchCH::class;
}
