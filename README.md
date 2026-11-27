[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FCaller_ID_Reverse_Search%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](#2-changelog)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FCaller_ID_Reverse_Search%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#6-lizenz)
[![Check Style](https://github.com/Nall-chan/Caller_ID_Reverse_Search/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Caller_ID_Reverse_Search/actions)
[![Run Tests](https://github.com/Nall-chan/Caller_ID_Reverse_Search/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Caller_ID_Reverse_Search/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#3-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#3-spenden)

# Caller ID Reverse Search (Rückwärtssuche) <!-- omit in toc -->

Rückwärtssuche von Telefonnummern über Online-Telefonbücher in Symcon.

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [Vorbemerkungen](#vorbemerkungen)
  - [Zur Library](#zur-library)
  - [Zur Integration von Geräten](#zur-integration-von-geräten)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Enthaltende Module](#4-enthaltende-module)
  - [Rückwärtssuche 11880](#rückwärtssuche-11880)
  - [Rückwärtssuche Das Örtliche](#rückwärtssuche-das-örtliche)
  - [Rückwärtssuche Das Telefonbuch](#rückwärtssuche-das-telefonbuch)
  - [Rückwärtssuche search.ch](#rückwärtssuche-searchch)
  - [Rückwärtssuche mehrere Anbieter](#rückwärtssuche-mehrere-anbieter)
- [5. Anhang](#5-anhang)
  - [1. GUID der Module](#1-guid-der-module)
  - [2. Changelog](#2-changelog)
  - [3. Spenden](#3-spenden)
- [6. Lizenz](#6-lizenz)

## 1. Funktionsumfang

- Ermittelt zu einer Telefonnummer den Namen des Anschlussinhabers über ein Online-Telefonbuch.
- Je Anbieter ein eigenes Modul: 11880, Das Örtliche, Das Telefonbuch (Deutschland) und search.ch (Schweiz, Liechtenstein).
- Ein Sammelmodul fragt mehrere Anbieter nacheinander ab, bis einer einen Namen findet.
- Rufnummern werden in vielen Schreibweisen angenommen (`+49 451 …`, `0049451…`, `0451/…`, ohne Vorwahl) und vor der Suche vereinheitlicht.
- Ergebnisse werden je Instanz zwischengespeichert (Cache), die Dauer ist einstellbar.
- Nutzung per PHP-Befehl `CIRS_GetName` in eigenen Skripten oder durch andere Module, z.B. den Anrufmonitor und die Anrufliste der [FritzBox-Library](https://github.com/Nall-chan/FritzBox).

## Vorbemerkungen

### Zur Library

Die Module lesen die öffentlichen Suchseiten der Anbieter aus, eine offizielle Schnittstelle gibt es nicht. Ändert ein Anbieter seine Seite, kann die Suche bei diesem Anbieter bis zu einem Update der Library ausfallen. Das betroffene Modul meldet dann einen Fehler, statt falsche Namen zu liefern.

> [!NOTE]
> Gefunden werden nur Einträge, die in der Rückwärtssuche des jeweiligen Anbieters freigegeben sind. In Deutschland ist die Rückwärtssuche nur für Anschlussinhaber erlaubt, die ihr nicht widersprochen haben. Viele private Nummern und fast alle Mobilfunknummern sind daher nicht zu finden.

### Zur Integration von Geräten

Es werden keine Zugangsdaten oder Konten benötigt. Symcon muss die Webseiten der Anbieter über das Internet erreichen können.

## 2. Voraussetzungen

- Symcon ab Version 8.1
- Internetzugang des Symcon-Servers

## 3. Software-Installation

Über den Module Store in Symcon die Library `Rückwärtssuche` hinzufügen.  

![Module Store](imgs/install.png)  

## 4. Enthaltende Module

> [!TIP]
> Für die beste Trefferquote eine Instanz je gewünschtem Anbieter anlegen und diese im Modul [Rückwärtssuche mehrere Anbieter](RueckwaertssucheMulti/README.md) in der gewünschten Reihenfolge eintragen.

### [Rückwärtssuche 11880](Rueckwaertssuche11880/README.md)

Rückwärtssuche über das Telefonbuch von 11880.com (Deutschland).

### [Rückwärtssuche Das Örtliche](RueckwaertssucheDasOertliche/README.md)

Rückwärtssuche über das Telefonbuch von Das Örtliche (Deutschland).

### [Rückwärtssuche Das Telefonbuch](RueckwaertssucheDasTelefonbuch/README.md)

Rückwärtssuche über Das Telefonbuch (Deutschland).

### [Rückwärtssuche search.ch](RueckwaertssucheTelSearchCH/README.md)

Rückwärtssuche über das Telefonbuch von search.ch (Schweiz und Liechtenstein).

### [Rückwärtssuche mehrere Anbieter](RueckwaertssucheMulti/README.md)

Fragt mehrere der oben genannten Instanzen nacheinander ab und liefert den ersten gefundenen Namen.

## 5. Anhang

### 1. GUID der Module

|            Instanz             |     Typ      | Prefix |                  GUID                  |
| :----------------------------: | :----------: | :----: | :------------------------------------: |
|     Rueckwaertssuche11880      |    Device    |  CIRS  | {243EF65B-B909-1070-09F1-6F7EF2EDFED4} |
|  RueckwaertssucheDasOertliche  |    Device    |  CIRS  | {D8A9CD14-959C-2CC0-CB1D-C29B2A4A8C93} |
| RueckwaertssucheDasTelefonbuch |    Device    |  CIRS  | {BEA8AB97-121B-62DE-04C0-1D871D85D9F2} |
|  RueckwaertssucheTelSearchCH   |    Device    |  CIRS  | {ECD03F5E-6087-82D1-282E-D5D426FE57BC} |
|     RueckwaertssucheMulti      |    Device    |  CIRS  | {E38B8EF3-5C04-24D7-0D8A-D6744F8E3D51} |

### 2. Changelog

**Version 1.30:**  

> [!IMPORTANT]
> - Fehler bei der Abfrage (Anbieter nicht erreichbar, unerwartete Antwort) werden jetzt als Fehler gemeldet und erscheinen beim Aufrufer als Warnung, z.B. im Log des FritzBox-Moduls. Bisher kam still `false` zurück. Nach einem Fehler fragt die Instanz den Anbieter 5 Minuten lang nicht erneut an.
> - Rückwärtssuche 11880 liefert jetzt den vollständigen Namen des Eintrags. Bisher kamen Name und Ort aus dem Seitentitel (z.B. „Symcon Lübeck“ statt „Symcon GmbH“).
> - Rufnummern ohne Länderkennung erhalten die neue Eigenschaft Ländervorwahl (Standard `+49`, bei search.ch `+41`). Nummern eines anderen Landes fragen die Module bei Anbietern, die dieses Land nicht abdecken, nicht mehr an.

**Neue Module**

- [Rückwärtssuche Das Telefonbuch](RueckwaertssucheDasTelefonbuch/README.md): Rückwärtssuche über Das Telefonbuch.
- [Rückwärtssuche mehrere Anbieter](RueckwaertssucheMulti/README.md): Fragt mehrere Rückwärtssuche-Instanzen nacheinander ab.

**Neue Funktionen**

- Alle Anbieter-Module: Neue Eigenschaften Ländervorwahl, Cache-Dauer für gefundene Namen, Cache-Dauer für Nummern ohne Eintrag und Zeitüberschreitung. Neue Schaltfläche „Cache anzeigen“ im Konfigurationsformular.

**Geändertes Verhalten**

- Rufnummern dürfen Leer- und Trennzeichen sowie `00` statt `+` enthalten. Eine Rufnummer ohne Ziffern wird als Fehler gemeldet.
- „Kein Eintrag gefunden“ wird nur noch einen Tag gespeichert (bisher eine Woche), Verbindungsfehler werden gar nicht mehr gespeichert.

**Fehlerbehebungen**

- Rückwärtssuche Das Örtliche: Die Suche funktionierte nicht mehr, weil der Anbieter seine Rückwärtssuche umgestellt hat.
- Rückwärtssuche search.ch: Neue Adresse des Anbieters. Internationale Nummern (`+41…`) wurden falsch übertragen.

**Version 1.20:**  

- Release für Symcon 8.1  

**Version 1.11:**  

- Release für Symcon 7.0  

**Version 1.10:**  

- Fix für Das Örtliche  

**Version 1.00:**  

- Release für Symcon 6.0  

### 3. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 6. Lizenz

IPS-Modul:  
[Custom NC-SA](LICENSE)
