<?php

declare(strict_types=1);

namespace RueckwaertssucheCache;

/**
 * TNoVar ist eine Klasse welche die Daten einer Rufnummer und dessen Namen enthält.
 *
 * @package       Caller ID Reverse Search
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       1.30
 *
 * @property string $Number Rufnummer
 * @property false|string $Name Name
 * @property int $Expire Timestamp
 */
class TNoVar
{
    public string $Number = '';

    public false|string $Name = false;

    public int $Expire = 0;

    /**
     * Erzeugt ein neues Objekt aus TNoVar.
     *
     * @param string $Number Rufnummer
     * @param string|false $Name Name
     * @param int $Lifetime Gültigkeit des Eintrags in Sekunden
     *
     * @return TNoVar Das erzeugte Objekt.
     */
    public function __construct(string $Number, false|string $Name, int $Lifetime = 604800)
    {
        $this->Number = $Number;
        $this->Name = $Name;
        $this->Expire = time() + $Lifetime;
    }
}

/**
 * TNoVarList ist eine Klasse welche die Daten des Cache enthält.
 *
 * @package       Caller ID Reverse Search
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       1.30
 *
 * @property TNoVar[] $Items Enthält ein Array von TNoVar
 */
class TNoVarList
{
    public array $Items = [];

    /**
     * Liefert die Daten welche behalten werden müssen.
     */
    public function __sleep(): array
    {
        $this->Items = array_values(array_filter($this->Items, function (TNoVar $Item)
        {
            return $Item->Expire > time();
        }));
        return ['Items'];
    }

    /**
     * Fügt einen Eintrag in $Items hinzu.
     * Ein vorhandener Eintrag mit derselben Rufnummer wird ersetzt.
     *
     * @param TNoVar $TNoVar Das hinzuzufügende Objekt.
     */
    public function Add(TNoVar $TNoVar): void
    {
        $this->Items = array_values(array_filter($this->Items, function (TNoVar $Item) use ($TNoVar)
        {
            return $Item->Number !== $TNoVar->Number;
        }));
        $this->Items[] = $TNoVar;
    }

    /**
     * Liefert den Namen zu einer Nummer.
     * Abgelaufene Einträge werden ignoriert.
     *
     * @param string $Number Die Rufnummer zu welcher der Name gesucht wird.
     *
     * @return string|NULL|false Der Name, false wenn die Nummer gesucht und nicht gefunden wurde, NULL wenn kein gültiger Eintrag im Cache ist.
     */
    public function GetNameByNumber(string $Number): string|false|null
    {
        foreach ($this->Items as $TNoVar) {
            if (($TNoVar->Number === $Number) && ($TNoVar->Expire > time())) {
                return $TNoVar->Name;
            }
        }
        return null;
    }
}
