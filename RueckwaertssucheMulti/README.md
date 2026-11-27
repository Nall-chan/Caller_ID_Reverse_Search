[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FCaller_ID_Reverse_Search%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](../README.md#2-changelog)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FCaller_ID_Reverse_Search%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Caller_ID_Reverse_Search/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Caller_ID_Reverse_Search/actions)
[![Run Tests](https://github.com/Nall-chan/Caller_ID_Reverse_Search/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Caller_ID_Reverse_Search/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)

# Rückwärtssuche mehrere Anbieter <!-- omit in toc -->

Fragt mehrere Rückwärtssuche-Instanzen nacheinander ab und liefert den ersten gefundenen Namen.

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
- [5. Statusvariablen](#5-statusvariablen)
- [6. Visualisierung](#6-visualisierung)
- [7. PHP-Befehlsreferenz](#7-php-befehlsreferenz)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Fragt die eingetragenen Instanzen der Anbieter-Module ([11880](../Rueckwaertssuche11880/README.md), [Das Örtliche](../RueckwaertssucheDasOertliche/README.md), [Das Telefonbuch](../RueckwaertssucheDasTelefonbuch/README.md), [search.ch](../RueckwaertssucheTelSearchCH/README.md)) in der eingestellten Reihenfolge ab, bis eine einen Namen findet.  
- Die Rufnummer wird vorher mit der Vorwahl und Ländervorwahl dieser Instanz vereinheitlicht und immer mit Länderkennung weitergegeben. So ergänzt z.B. die search.ch-Instanz eine deutsche Nummer nicht mit ihrer Schweizer Ländervorwahl.  
- Cache und Zeitüberschreitung stellt jede eingetragene Instanz selbst ein.  
- Kann eine Instanz nicht abgefragt werden, wird die nächste gefragt. Ein Fehler wird nur gemeldet, wenn keine Instanz abgefragt werden konnte.  

## 2. Voraussetzungen

- Symcon ab Version 8.1
- Mindestens eine Instanz eines Anbieter-Moduls dieser Library

## 3. Software-Installation

Über den Module Store die Library `Rückwärtssuche` installieren, siehe [Software-Installation der Library](../README.md#3-software-installation).  

## 4. Einrichten der Instanzen in Symcon

Zuerst je gewünschtem Anbieter eine Instanz anlegen und einrichten. Danach diese Instanz im Dialog `Instanz hinzufügen` unter dem Hersteller `Rückwärtssuche` oder über den Schnellfilter `Rückwärtssuche` anlegen und die Anbieter-Instanzen in der Liste eintragen.  

![Instanz hinzufügen](../imgs/create.png)  

**Konfigurationsseite:**

![Konfigurationsseite](imgs/config.png)

| Eigenschaft                 | Name        |  Typ   | Standardwert | Beschreibung                                                                                                                       |
| :-------------------------- | :---------- | :----: | :----------: | :--------------------------------------------------------------------------------------------------------------------------------- |
| Vorwahl                     | AreaCode    | string |              | Vorwahl mit führender 0 (z.B. `0451`), wird Rufnummern ohne führende 0 vorangestellt                                               |
| Ländervorwahl               | CountryCode | string |    `+49`     | Ländervorwahl für Rufnummern ohne Länderkennung, Schreibweise `+49`, `0049` oder `49`                                              |
| Rückwärtssuche-Instanzen    | Instances   | string |     `[]`     | Liste der Anbieter-Instanzen in Abfragereihenfolge, als JSON `[{"InstanceID":12345},{"InstanceID":23456}]`; gelöschte Instanzen werden übersprungen |

Ohne eingetragene Instanz ist die Instanz inaktiv (Status 104).

Beispiel:

```php
IPS_SetProperty(12345, 'Instances', json_encode([['InstanceID' => 23456], ['InstanceID' => 34567]]));
IPS_ApplyChanges(12345);
```

## 5. Statusvariablen

Das Modul legt keine Statusvariablen an.

## 6. Visualisierung

Das Modul hat keine Darstellung in der Visualisierung. Ergebnisse werden per PHP-Befehl abgefragt, z.B. vom Anrufmonitor der [FritzBox-Library](https://github.com/Nall-chan/FritzBox).

## 7. PHP-Befehlsreferenz

```php
string|bool CIRS_GetName(integer $InstanzID, string $Number);
```

Sucht den Namen zur Rufnummer `$Number` bei den eingetragenen Instanzen in der eingestellten Reihenfolge.  
Erlaubt sind internationale (`+49 451 …`, `0049451…`) und nationale Schreibweisen (`0451 …`). Leer- und Trennzeichen werden entfernt.  
Rückgabe ist der erste gefundene Name oder `false`, wenn keine Instanz einen Eintrag gefunden hat.  
Ein Fehler wird gemeldet (Rückgabe `false`), wenn keine Instanz eingetragen ist, `$Number` keine Ziffern enthält oder keine der Instanzen abgefragt werden konnte.

Beispiel (eingetragen: Das Örtliche, Das Telefonbuch, 11880, search.ch; Das Örtliche hat keinen Eintrag, Das Telefonbuch findet ihn):

```php
echo CIRS_GetName(12345, '0451 30500511'); // Symcon GmbH
```

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

Dieses Modul hat keine Statusvariablen und keine eigenen Aktionen. Die Suche wird per PHP-Befehl `CIRS_GetName` genutzt (siehe [PHP-Befehlsreferenz](#7-php-befehlsreferenz)).

## 9. Anhang

### 1. Changelog

[Changelog der Library](../README.md#2-changelog)

### 2. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 10. Lizenz

IPS-Modul:  
[Custom NC-SA](../LICENSE)
