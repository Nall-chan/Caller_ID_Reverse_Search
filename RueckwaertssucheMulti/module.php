<?php

declare(strict_types=1);

eval('declare(strict_types=1);namespace RueckwaertssucheMulti {?>' . file_get_contents(__DIR__ . '/../libs/helper/DebugHelper.php') . '}');

require_once __DIR__ . '/../libs/Constants.php';
require_once __DIR__ . '/../libs/Parser.php';

/**
 * Rückwärtssuche über mehrere Anbieter.
 * Fragt die konfigurierten Rückwärtssuche-Instanzen der Reihe nach ab, bis eine einen Namen liefert.
 * Die Rufnummer wird vorher mit Vorwahl und Ländervorwahl des Sammelmoduls normalisiert und international weitergegeben,
 * damit Anbieter anderer Länder sie nicht mit ihrer eigenen Ländervorwahl ergänzen.
 * Cache und Zeitüberschreitung bleiben Sache der einzelnen Instanzen.
 *
 * @package       Caller ID Reverse Search
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       1.30
 *
 * @method bool SendDebug(string $Message, mixed $Data, int $Format)
 */
class RueckwaertssucheMulti extends IPSModuleStrict
{
    use \RueckwaertssucheMulti\DebugHelper;

    /** Standard-Ländervorwahl für neue Instanzen */
    private const DefaultCountryCode = '+49';

    /**
     * Registriert die Eigenschaften.
     */
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();
        $this->RegisterPropertyString(\Rueckwaertssuche\MultiProperty::AreaCode, '');
        $this->RegisterPropertyString(\Rueckwaertssuche\MultiProperty::CountryCode, self::DefaultCountryCode);
        $this->RegisterPropertyString(\Rueckwaertssuche\MultiProperty::Instances, '[]');
    }

    /**
     * Übernimmt die Konfiguration, registriert die Referenzen auf die gewählten Instanzen und setzt den Status.
     */
    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();
        foreach ($this->GetReferenceList() as $Reference) {
            $this->UnregisterReference($Reference);
        }
        $InstanceIDs = $this->GetInstanceIDs();
        foreach ($InstanceIDs as $InstanceID) {
            $this->RegisterReference($InstanceID);
        }
        $this->SetSummary((string) count($InstanceIDs));
        $this->SetStatus(count($InstanceIDs) > 0 ? IS_ACTIVE : IS_INACTIVE);
    }

    /**
     * Ermittelt den Namen zu einer Rufnummer über die konfigurierten Instanzen.
     * Fehler einzelner Instanzen werden übersprungen; nur wenn keine Instanz abgefragt werden konnte, wird ein Fehler gemeldet.
     *
     * @param string $Number Rufnummer, wie bei den einzelnen Anbieter-Modulen.
     *
     * @return false|string Der erste gefundene Name, oder false wenn keine Instanz einen Eintrag gefunden hat.
     */
    public function GetName(string $Number): false|string
    {
        $InstanceIDs = $this->GetInstanceIDs();
        if (count($InstanceIDs) === 0) {
            echo $this->Translate('No reverse search instance configured') . PHP_EOL;
            return false;
        }
        $Number = \RueckwaertssucheParser\Number::Normalize(
            $Number,
            $this->ReadPropertyString(\Rueckwaertssuche\MultiProperty::AreaCode),
            $this->ReadPropertyString(\Rueckwaertssuche\MultiProperty::CountryCode)
        );
        if ($Number === '') {
            echo $this->Translate('Invalid phone number') . PHP_EOL;
            return false;
        }
        $this->SendDebug('Number', $Number, 0);
        $Failed = 0;
        foreach ($InstanceIDs as $InstanceID) {
            error_clear_last();
            $Name = @CIRS_GetName($InstanceID, $Number);
            $Error = error_get_last();
            if (is_string($Name)) {
                $this->SendDebug('Found Name (' . $InstanceID . ')', $Name, 0);
                return $Name;
            }
            if ($Error !== null) {
                $Failed++;
                $this->SendDebug('ERROR (' . $InstanceID . ')', $Error['message'], 0);
                continue;
            }
            $this->SendDebug('no hit (' . $InstanceID . ')', $Number, 0);
        }
        if ($Failed === count($InstanceIDs)) {
            echo $this->Translate('None of the reverse search instances could be queried') . PHP_EOL;
        }
        return false;
    }

    /**
     * Liefert die gültigen, konfigurierten Instanzen in Reihenfolge.
     * Gelöschte Instanzen, fremde Module und das Sammelmodul selbst werden ignoriert.
     *
     * @return int[] Die Instanz-IDs.
     */
    private function GetInstanceIDs(): array
    {
        $Rows = json_decode($this->ReadPropertyString(\Rueckwaertssuche\MultiProperty::Instances), true);
        if (!is_array($Rows)) {
            return [];
        }
        $InstanceIDs = [];
        foreach ($Rows as $Row) {
            $InstanceID = (int) ($Row['InstanceID'] ?? 0);
            if (!IPS_InstanceExists($InstanceID) || in_array($InstanceID, $InstanceIDs, true)) {
                continue;
            }
            if (!in_array(IPS_GetInstance($InstanceID)['ModuleInfo']['ModuleID'], \Rueckwaertssuche\ModuleGuid::Providers, true)) {
                continue;
            }
            $InstanceIDs[] = $InstanceID;
        }
        return $InstanceIDs;
    }
}
