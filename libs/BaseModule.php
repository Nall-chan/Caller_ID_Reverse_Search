<?php

declare(strict_types=1);

eval('declare(strict_types=1);namespace Rueckwaertssuche {?>' . file_get_contents(__DIR__ . '/../libs/helper/BufferHelper.php') . '}');
eval('declare(strict_types=1);namespace Rueckwaertssuche {?>' . file_get_contents(__DIR__ . '/../libs/helper/DebugHelper.php') . '}');

require_once __DIR__ . '/Constants.php';
require_once __DIR__ . '/Cache.php';
require_once __DIR__ . '/Parser.php';

/**
 * RueckwaertssucheBase ist die Basisklasse aller Rückwärtssuche-Module.
 * Sie normalisiert die Rufnummer, verwaltet den Cache, ruft die Seite des Anbieters ab
 * und übergibt die Antwort an den Parser des Moduls (Konstante ParserClass).
 *
 * @package       Caller ID Reverse Search
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       1.30
 *
 * @property \RueckwaertssucheCache\TNoVarList $Cache Cache der bereits gesuchten Rufnummern (Buffer, bleibt bei ApplyChanges erhalten)
 * @property int $RetryAfter Zeitstempel, bis zu dem nach einem Fehler keine Anfragen an den Anbieter gehen (Buffer)
 * @method bool SendDebug(string $Message, mixed $Data, int $Format)
 */
abstract class RueckwaertssucheBase extends IPSModuleStrict
{
    use \Rueckwaertssuche\BufferHelper;
    use \Rueckwaertssuche\DebugHelper;

    /** Parser-Klasse des Moduls (Unterklasse von \RueckwaertssucheParser\Parser) */
    protected const ParserClass = '';

    /**
     * Registriert die Eigenschaften und legt den leeren Cache an.
     * Der Cache wird in ApplyChanges bewusst nicht zurückgesetzt.
     * Die Standard-Ländervorwahl kommt vom Parser des Moduls.
     */
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();
        /** @var \RueckwaertssucheParser\Parser $Parser */
        $Parser = static::ParserClass;
        $this->RegisterPropertyString(\Rueckwaertssuche\Property::AreaCode, '');
        $this->RegisterPropertyString(\Rueckwaertssuche\Property::CountryCode, $Parser::DefaultCountryCode);
        $this->RegisterPropertyInteger(\Rueckwaertssuche\Property::CacheLifetimeHit, \Rueckwaertssuche\Cache::DefaultLifetimeHitDays);
        $this->RegisterPropertyInteger(\Rueckwaertssuche\Property::CacheLifetimeNoHit, \Rueckwaertssuche\Cache::DefaultLifetimeNoHitHours);
        $this->RegisterPropertyInteger(\Rueckwaertssuche\Property::Timeout, \Rueckwaertssuche\Http::DefaultTimeout);
        $this->Cache = new \RueckwaertssucheCache\TNoVarList();
        $this->RetryAfter = 0;
    }

    /**
     * Übernimmt die Konfiguration und hebt eine Fehlerpause auf.
     * Der Cache bleibt erhalten.
     */
    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();
        $this->RetryAfter = 0;
    }

    /**
     * Löscht den Cache der Instanz.
     *
     * @return bool Immer true.
     */
    public function ClearCache(): bool
    {
        $this->SendDebug('Clear cache bytes', strlen(serialize($this->Cache)), 0);
        $this->Cache = new \RueckwaertssucheCache\TNoVarList();
        $this->RetryAfter = 0;
        $this->UpdateCacheList();
        return true;
    }

    /**
     * Liefert das Konfigurationsformular mit dem aktuellen Inhalt des Caches in der Liste des Popups „Cache anzeigen“.
     *
     * @return string Das Formular als JSON.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(dirname((new \ReflectionClass(static::class))->getFileName()) . '/form.json'), true);
        $Form['actions'] = $this->SetListValues($Form['actions'], $this->GetCacheListValues());
        return json_encode($Form);
    }

    /**
     * Ermittelt den Namen zu einer Rufnummer.
     * Abruf- und Auswertefehler werden an den Aufrufer gemeldet und nicht gecacht.
     *
     * @param string $Number Rufnummer, international (+49…, 0049…) oder national (0…). Ohne führende 0 wird die Vorwahl aus der Konfiguration vorangestellt,
     *                       nationale Nummern erhalten die Ländervorwahl aus der Konfiguration.
     *
     * @return false|string Der gefundene Name, oder false wenn kein Eintrag gefunden wurde bzw. die Abfrage fehlschlug.
     */
    public function GetName(string $Number): false|string
    {
        $Number = \RueckwaertssucheParser\Number::Normalize(
            $Number,
            $this->ReadPropertyString(\Rueckwaertssuche\Property::AreaCode),
            $this->ReadPropertyString(\Rueckwaertssuche\Property::CountryCode)
        );
        if ($Number === '') {
            echo $this->Translate('Invalid phone number') . PHP_EOL;
            return false;
        }
        $this->SendDebug('Number', $Number, 0);
        $Cache = $this->Cache;
        $Name = $Cache->GetNameByNumber($Number);
        if ($Name !== null) {
            $this->SendDebug('Cache', 'found', 0);
            $this->SendDebug('RESULT', $Name, 0);
            return $Name;
        }
        $this->SendDebug('Cache', 'not found', 0);
        $Name = $this->DoSearch($Number);
        if ($Name === null) {
            return false;
        }
        $Lifetime = ($Name === false)
            ? $this->ReadPropertyInteger(\Rueckwaertssuche\Property::CacheLifetimeNoHit) * 3600
            : $this->ReadPropertyInteger(\Rueckwaertssuche\Property::CacheLifetimeHit) * 86400;
        if ($Lifetime <= 0) {
            $this->SendDebug('AddCache', 'disabled', 0);
            return $Name;
        }
        $TNoVar = new \RueckwaertssucheCache\TNoVar($Number, $Name, $Lifetime);
        $this->SendDebug('AddCache', $TNoVar, 0);
        $Cache = $this->Cache;
        $Cache->Add($TNoVar);
        $this->Cache = $Cache;
        $this->UpdateCacheList();
        return $Name;
    }

    /**
     * Sucht die Rufnummer beim Anbieter.
     * Nach einem Fehler gehen für Http::RetryDelay Sekunden keine Anfragen an den Anbieter. Nur der erste Fehler wird gemeldet,
     * damit z.B. eine Anrufliste mit vielen Einträgen nicht für jede Nummer auf eine Zeitüberschreitung wartet.
     *
     * @param string $Number Normalisierte Rufnummer (+… oder 0…).
     *
     * @return string|false|null Der Name, false wenn kein Eintrag existiert, null bei einem Fehler oder während der Fehlerpause.
     */
    protected function DoSearch(string $Number): string|false|null
    {
        if ($this->RetryAfter > time()) {
            $this->SendDebug('Skip', 'retry after ' . date('H:i:s', $this->RetryAfter), 0);
            return null;
        }
        /** @var \RueckwaertssucheParser\Parser $Parser */
        $Parser = static::ParserClass;
        if (!$Parser::Supports($Number)) {
            // Ausländische Nummer, die der Anbieter nicht kennt: ohne Anfrage „kein Eintrag“
            $this->SendDebug('search', 'country not supported', 0);
            return false;
        }
        $Response = $this->FetchUrl($Parser::Url($Number));
        if ($Response === null) {
            $this->RetryAfter = time() + \Rueckwaertssuche\Http::RetryDelay;
            return null;
        }
        try {
            $Name = $Parser::Parse($Response['Code'], $Response['Body']);
        } catch (\RueckwaertssucheParser\ParserException $e) {
            $this->RetryAfter = time() + \Rueckwaertssuche\Http::RetryDelay;
            $this->SendDebug('ERROR', $e->getMessage(), 0);
            echo sprintf($this->Translate($e->getMessage()), $Parser::Provider, $e->getCode()) . PHP_EOL;
            return null;
        }
        $this->SendDebug($Name === false ? 'search' : 'Found Name', $Name === false ? 'no hit' : $Name, 0);
        return $Name;
    }

    /**
     * Ruft eine URL ab und folgt Weiterleitungen.
     * Verbindungsfehler werden an den Aufrufer gemeldet.
     *
     * @param string $Url Die abzurufende URL.
     *
     * @return array|null ['Code' => HTTP-Status, 'Body' => Inhalt] oder null bei einem Verbindungsfehler.
     */
    protected function FetchUrl(string $Url): ?array
    {
        $this->SendDebug('Fetch', $Url, 0);
        $Timeout = max(1, $this->ReadPropertyInteger(\Rueckwaertssuche\Property::Timeout)) * 1000;
        $ch = curl_init($Url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER    => true,
            CURLOPT_FOLLOWLOCATION    => true,
            CURLOPT_MAXREDIRS         => \Rueckwaertssuche\Http::MaxRedirects,
            CURLOPT_CONNECTTIMEOUT_MS => $Timeout,
            CURLOPT_TIMEOUT_MS        => $Timeout,
            CURLOPT_USERAGENT         => \Rueckwaertssuche\Http::UserAgent,
            CURLOPT_ENCODING          => ''
        ]);
        $Body = curl_exec($ch);
        $Code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($Body === false) {
            $Error = curl_error($ch);
            $this->SendDebug('ERROR', 'fetch Url: ' . $Error, 0);
            /** @var \RueckwaertssucheParser\Parser $Parser */
            $Parser = static::ParserClass;
            echo sprintf($this->Translate('Connection to %1$s failed: %2$s'), $Parser::Provider, $Error) . PHP_EOL;
            return null;
        }
        $this->SendDebug('HTTP ' . $Code, (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL), 0);
        return ['Code' => $Code, 'Body' => $Body];
    }

    /**
     * Aktualisiert die Liste im Popup „Cache anzeigen“, falls das Formular geöffnet ist.
     */
    private function UpdateCacheList(): void
    {
        $this->UpdateFormField(\Rueckwaertssuche\Cache::ListName, 'values', json_encode($this->GetCacheListValues()));
    }

    /**
     * Liefert die gültigen Cache-Einträge als Zeilen für die Liste, neueste zuerst.
     *
     * @return array Zeilen mit den Spalten Number, Name und Expires.
     */
    private function GetCacheListValues(): array
    {
        $Items = array_filter($this->Cache->Items, function (\RueckwaertssucheCache\TNoVar $Item)
        {
            return $Item->Expire > time();
        });
        usort($Items, function (\RueckwaertssucheCache\TNoVar $a, \RueckwaertssucheCache\TNoVar $b)
        {
            return $b->Expire <=> $a->Expire;
        });
        $Values = [];
        foreach ($Items as $Item) {
            $Values[] = [
                'Number'  => $Item->Number,
                'Name'    => ($Item->Name === false) ? $this->Translate('(no entry found)') : $Item->Name,
                'Expires' => date('d.m.Y H:i', $Item->Expire)
            ];
        }
        return $Values;
    }

    /**
     * Setzt die Zeilen der Cache-Liste in einem Formularteil, auch innerhalb von Popups und Layout-Elementen.
     *
     * @param array $Elements Formularelemente.
     * @param array $Values Zeilen der Liste.
     *
     * @return array Die Formularelemente mit gefüllter Liste.
     */
    private function SetListValues(array $Elements, array $Values): array
    {
        foreach ($Elements as &$Element) {
            if (($Element['name'] ?? '') === \Rueckwaertssuche\Cache::ListName) {
                $Element['values'] = $Values;
            }
            if (isset($Element['items'])) {
                $Element['items'] = $this->SetListValues($Element['items'], $Values);
            }
            if (isset($Element['popup']['items'])) {
                $Element['popup']['items'] = $this->SetListValues($Element['popup']['items'], $Values);
            }
        }
        return $Elements;
    }
}
