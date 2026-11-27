[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FCaller_ID_Reverse_Search%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](../README.md#2-changelog)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FCaller_ID_Reverse_Search%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Caller_ID_Reverse_Search/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Caller_ID_Reverse_Search/actions)
[![Run Tests](https://github.com/Nall-chan/Caller_ID_Reverse_Search/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Caller_ID_Reverse_Search/actions)
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)

# Rückwärtssuche Das Örtliche <!-- omit in toc -->

Rückwärtssuche von Telefonnummern mit dem Telefonbuch von [Das Örtliche](https://www.dasoertliche.de/rueckwaertssuche/).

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

- Ermittelt zu einer Telefonnummer den Namen des Eintrags bei dem Telefonbuch von [Das Örtliche](https://www.dasoertliche.de/rueckwaertssuche/).
- Abgedeckt: Deutschland (`+49`). Nummern anderer Länder werden ohne Anfrage als „kein Eintrag“ beantwortet.
- Rufnummern ohne Länderkennung erhalten die eingestellte Ländervorwahl, Rufnummern ohne führende 0 die eingestellte Vorwahl.
- Gefundene Namen und Nummern ohne Eintrag werden zwischengespeichert (Cache), die Dauer ist einstellbar.  
- Bietet Das Örtliche nur ein „alternatives Ergebnis“ mit automatisch gekürzter Rufnummer an (z.B. die Zentrale statt der Durchwahl), wird das als „kein Eintrag“ gewertet, damit kein falscher Name angezeigt wird.  

## 2. Voraussetzungen

- Symcon ab Version 8.1
- Internetzugang des Symcon-Servers

## 3. Software-Installation

Über den Module Store die Library `Rückwärtssuche` installieren, siehe [Software-Installation der Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in Symcon

Die Instanz ist im Dialog `Instanz hinzufügen` unter dem Hersteller `Das Örtliche` oder über den Schnellfilter `Rückwärtssuche` zu finden.

![Instanz hinzufügen](../imgs/create.png)

**Konfigurationsseite:**

![Konfigurationsseite](imgs/config.png)

| Eigenschaft                          | Name               |   Typ   | Standardwert | Beschreibung                                                                                                         |
| :----------------------------------- | :----------------- | :-----: | :----------: | :------------------------------------------------------------------------------------------------------------------- |
| Vorwahl                              | AreaCode           | string  |              | Vorwahl mit führender 0 (z.B. `0451`), wird Rufnummern ohne führende 0 vorangestellt                                 |
| Ländervorwahl                        | CountryCode        | string  |    `+49`     | Ländervorwahl für Rufnummern ohne Länderkennung, Schreibweise `+49`, `0049` oder `49`; leer = Rufnummer national lassen |
| Cache-Dauer für gefundene Namen      | CacheLifetimeHit   | integer |      7       | Tage (0–365), 0 = nicht cachen                                                                                       |
| Cache-Dauer für Nummern ohne Eintrag | CacheLifetimeNoHit | integer |      24      | Stunden (0–720), 0 = nicht cachen                                                                                    |
| Zeitüberschreitung                   | Timeout            | integer |      5       | Sekunden (1–30), so lange wird höchstens auf die Antwort des Anbieters gewartet                                     |

Eine geänderte Cache-Dauer gilt für neu gespeicherte Einträge.

Beispiel:

```php
IPS_SetProperty(12345, 'AreaCode', '0451');
IPS_ApplyChanges(12345);
```

Im Aktionsbereich des Formulars kann eine Rufnummer direkt gesucht werden. `Cache anzeigen` listet die gespeicherten Nummern mit Namen und Ablaufzeit, `Cache leeren` löscht den Cache der Instanz.

## 5. Statusvariablen

Das Modul legt keine Statusvariablen an.

## 6. Visualisierung

Das Modul hat keine Darstellung in der Visualisierung. Ergebnisse werden per PHP-Befehl abgefragt, z.B. vom Anrufmonitor der [FritzBox-Library](https://github.com/Nall-chan/FritzBox).

## 7. PHP-Befehlsreferenz

```php
string|bool CIRS_GetName(integer $InstanzID, string $Number);
```

Sucht den Namen zur Rufnummer `$Number`.
Erlaubt sind internationale (`+49 451 …`, `0049451…`) und nationale Schreibweisen (`0451 …`). Leer- und Trennzeichen (`-`, `/`) werden entfernt. Nummern ohne führende 0 erhalten die eingestellte Vorwahl, nationale Nummern die eingestellte Ländervorwahl.
Rückgabe ist der Name des Eintrags oder `false`, wenn kein Eintrag gefunden wurde.
Kann der Anbieter nicht abgefragt werden (keine Verbindung, unerwartete Antwort) oder enthält `$Number` keine Ziffern, wird ein Fehler gemeldet und `false` zurückgegeben. Nach einem Abfragefehler fragt die Instanz den Anbieter 5 Minuten lang nicht erneut an und liefert in dieser Zeit `false` ohne Fehlermeldung.

Beispiel:

```php
echo CIRS_GetName(12345, '0451 39770'); // Zentrales Gemeindebüro der Innenstadtkirchen (außer St. Petri) St. Marien Gemeindebüro
```

---

```php
bool CIRS_ClearCache(integer $InstanzID);
```

Löscht den Cache der Instanz und hebt eine laufende Pause nach einem Abfragefehler auf. Rückgabe ist immer `true`.

Beispiel:

```php
CIRS_ClearCache(12345);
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
