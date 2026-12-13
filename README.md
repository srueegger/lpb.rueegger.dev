# LPB Allianzdatenbank

Interne Webanwendung der Allianz **LPB (Lustige Piratenbande)** im Browserspiel Void Pioneers.
Mitglieder fügen Spionageberichte per Kopieren und Einfügen ein. Die Anwendung wertet sie aus,
speichert sie und macht Spieler, Allianzen und Koordinaten durchsuchbar. Bei jeder Angabe sieht man,
wie aktuell sie ist.

**Wichtig:** Die Anwendung ruft das Spiel nie ab und kommuniziert nicht mit ihm. Daten kommen nur über
Text, den ein Mensch im Spiel kopiert und hier einfügt (Spielregeln: keine Automatisierung).

## Funktionen (Phase 1)

- Anmeldung über Discord. Zugang nur mit der LPB-Rolle auf dem Void Pioneers Server. Die Rolle wird bei
  jeder Anmeldung und danach spätestens alle 24 Stunden erneut geprüft.
- Spionagebericht einfügen, Vorschau aller erkannten Werte, dann speichern. Doppelte Berichte
  (gleicher Planet, gleiche Zeit) werden erkannt.
- Sonnensystem einfügen (ganze Seite): übernimmt Spieler, Allianz, Status und Planeten, zeigt freie
  Positionen, Marauder (NPC, 48 bis 72 Stunden sichtbar) und Anomalien auf der Karte.
- Suche nach Spieler, Allianz oder Koordinaten (`70:46` = System, `70:46:3` = Planet,
  `1:70:46:3` = mit Galaxie).
- Spielerseite mit allen Planeten, neustem Bericht und Verlauf. Ist ein Abschnitt im neusten Bericht
  nicht sichtbar, wird der letzte bekannte Stand mit seinem älteren Datum angezeigt.
- Allianzseite mit Mitgliedern und Planeten.
- Aktualität bei jeder Angabe: grün unter 24 Stunden, gelb bis 3 Tage, rot älter.
- Status und Notizen für Spieler, Planeten und Allianzen mit «geändert von … am …».
- Audit-Log, Seite «Neueste Berichte», Admins können Einträge löschen und Benutzer sperren.

## Funktionen (Phase 2)

- **Diplomatie** pro Allianz (neutral, verbündet, NAP, Feind). Auf Seiten von Spielern verbündeter
  Allianzen oder von NAP-Partnern erscheint ein deutlicher Warnhinweis, auch schon in der Vorschau.
- **Frachter-Rechner:** Aus den Ressourcen eines Berichts wird berechnet, wie viele Frachter für die Beute
  nötig sind. Schiffe und Kapazitäten über `CARGO_SHIPS`, Beuteanteil über `LOOT_PERCENT` (Standard 50 %,
  im Rechner direkt änderbar).
- **Anomalien** mit Typ, Notiz und Ablaufzeit. Aktive stehen oben mit Restzeit, abgelaufene sind ausgegraut.
  Sie erscheinen auch bei der Suche nach einem System.
- **Galaxiekarte:** Alle Systeme mit bekannten Planeten oder Anomalien, eingefärbt nach Feind, Verbündet/NAP,
  Inaktiv. Ein Klick öffnet das System.
- **Autovervollständigung** für Spieler- und Allianznamen in den Suchfeldern (nicht für Koordinaten).
- **Discord-Webhook (optional):** Ist `DISCORD_WEBHOOK_URL` gesetzt, wird jeder neu gespeicherte Bericht
  kurz im Allianzkanal gemeldet (ohne Erwähnungen, mit Link zum Bericht). Den Webhook legt man in Discord unter
  *Kanal bearbeiten → Integrationen → Webhooks* an.

### Koordinaten

Ein Bericht wie `Spionagebericht Artos (70:46:3)` bedeutet: Sonnensystem `70:46`, Position `3`.
Die Galaxie steht nicht im Bericht und wird aus `DEFAULT_GALAXY` übernommen (Standard 1).

## Eigene Forschung und Rechner

Beim ersten Login führt die Anwendung auf **Mein Profil**. Dort trägt jedes Mitglied seine Stufen ein:
Waffensysteme, Schildsysteme, Materialforschung, Spionagetechnik, Triebwerktechnik, Impulstriebwerk und
Hyperraumantrieb. Dazu kommt der übliche Beuteanteil (50 oder 60 %), der im Frachter-Rechner und in der
Kampfschätzung vorausgewählt wird. Solange nichts eingetragen ist, erscheint oben ein Hinweis.

- **Sonden-Rechner** auf jeder Planetenseite: Aus deiner Spionagetechnik und der Zieltechnik im letzten Bericht
  wird berechnet, wie viele Sonden für Gebäude, Flotte, Verteidigung und Forschung nötig sind
  (Bonus `floor(log2(Sonden))`, Schwellen 0 / 1 / 4 / 5).
- **Schiffe:** Alle Schiffe und Verteidigungsanlagen mit deinen effektiven Werten (+10 % pro Stufe).
- **Kampf schätzen:** Flotte, Verteidigung und Forschung des Ziels werden aus dem letzten bekannten Bericht
  übernommen. Gerechnet wird nach den Regeln im Wiki (bis 6 Runden, Schilde absorbieren zuerst, Schaden wird
  nach Strukturanteil verteilt, Teilschaden verfällt, 60 % der Verteidigung wird repariert). Das Spiel würfelt
  zusätzlich, das Ergebnis ist eine Schätzung.

Die Grundwerte stammen aus dem [Void Pioneers Wiki](https://voidpioneers.miraheze.org/wiki/Ships) und stehen in
`src/Game/UnitCatalog.php`. Die deutschen Namen von Gebäuden, Forschungen, Schiffen und Verteidigung folgen dem
Techtree im Spiel (`src/Report/KnownItems.php`). Taucht ein Name auf, der dort fehlt, wird er trotzdem gespeichert
und in der Vorschau als «nicht erkannt» markiert.

## Voraussetzungen

- PHP 8.3 mit `pdo_mysql`, `curl`, `mbstring`, `sodium`
- MariaDB 10.4 oder neuer
- Composer (nur zum Installieren der Abhängigkeiten)

## Einrichtung bei Cyon

1. **Code hochladen**, zum Beispiel per Git über SSH nach `~/lpb`:
   ```bash
   git clone <repository> ~/lpb
   cd ~/lpb
   composer install --no-dev --optimize-autoloader
   ```
2. **Domain einrichten:** Im my.cyon Kontrollpanel die Domain (z.B. `lpb.rueegger.dev`) anlegen und das
   Webroot auf den Ordner `public/` zeigen lassen (z.B. `lpb/public`). Alles andere liegt ausserhalb
   des Webroots, auch die `.env`. SSL-Zertifikat (Let's Encrypt) aktivieren.
3. **PHP-Version:** Für die Domain PHP 8.3 wählen.
4. **Datenbank anlegen:** Im Kontrollpanel eine MariaDB-Datenbank und einen Benutzer erstellen.
5. **`.env` ausfüllen:**
   ```bash
   cp .env.example .env
   php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"   # Wert für APP_KEY
   ```
   Datenbankzugang, Discord-Werte (siehe unten) und `ADMIN_DISCORD_IDS` eintragen.
   `APP_ENV=production` und `DEV_LOGIN=false` lassen.
6. **Migrationen ausführen:**
   ```bash
   php bin/migrate.php
   ```
7. **Cronjob (empfohlen):** Prüft täglich die Discord-Rollen aller Benutzer und räumt alte Einträge auf.
   ```
   15 4 * * * /usr/local/bin/php ~/lpb/bin/check-roles.php > /dev/null
   ```
   Den genauen PHP-Pfad zeigt `which php` auf dem Server.

## Aktualisieren (Deploy)

Vor einem Deploy mit neuen Funktionen einen Eintrag zuoberst in `CHANGELOG.md` ergänzen. Die oberste Version
erscheint im Footer, ein Klick darauf zeigt den Changelog.

Auf dem Server ist kein Composer nötig. Das Skript baut den committeten Stand lokal (ohne Entwicklungspakete),
überträgt ihn per rsync und führt die Migrationen aus. `.env` und `storage/` auf dem Server bleiben unangetastet.

```bash
bin/deploy.sh
```

Standardziel ist `scifitre@rueegger.dev:public_html/lpb.rueegger.dev` mit `/usr/local/bin/php83`. Beides lässt
sich über `DEPLOY_TARGET` und `DEPLOY_PHP` ändern. Die `.htaccess` im Projektordner sperrt alle Zugriffe, die nicht
über `lpb.rueegger.dev` kommen, falls der Ordner über eine andere Domain des Hostings erreichbar ist.

## Discord-Anwendung einrichten

1. Im [Discord Developer Portal](https://discord.com/developers/applications) eine neue Anwendung erstellen.
2. Unter **OAuth2** die *Client ID* und das *Client Secret* kopieren und als `DISCORD_CLIENT_ID` und
   `DISCORD_CLIENT_SECRET` in die `.env` eintragen.
3. Unter **OAuth2 → Redirects** die Adresse `https://lpb.rueegger.dev/auth/discord/callback` eintragen.
   Sie muss exakt mit `DISCORD_REDIRECT_URI` übereinstimmen.
4. Ein Bot wird nicht benötigt. Die Anwendung nutzt nur die Scopes `identify` und `guilds.members.read`.

### Server-ID und Rollen-ID kopieren

1. In Discord unter *Einstellungen → Erweitert* den **Entwicklermodus** einschalten.
2. Rechtsklick auf den Void Pioneers Server → **Server-ID kopieren** → `DISCORD_GUILD_ID`.
3. *Servereinstellungen → Rollen* (oder Rechtsklick auf die LPB-Rolle bei einem Mitglied) →
   **Rollen-ID kopieren** → `DISCORD_ROLE_ID`.
4. Für Admins: Rechtsklick auf den Benutzer → **Benutzer-ID kopieren** → in `ADMIN_DISCORD_IDS`
   (mehrere durch Komma getrennt).

## Lokale Entwicklung mit DDEV

```bash
ddev start
ddev composer install
cp .env.example .env    # APP_ENV=local, APP_URL=https://lpb.ddev.site, DB_HOST=db, DB_NAME/USER/PASS=db
ddev exec php bin/migrate.php
```

Die Anwendung läuft dann unter <https://lpb.ddev.site>. Mit `DEV_LOGIN=true` (nur bei `APP_ENV=local`)
erscheint auf der Login-Seite eine Anmeldung ohne Discord.

## Tests

Die Parser-Tests und die Hilfsklassen laufen mit einem Befehl:

```bash
composer test
```

Oder in DDEV: `ddev composer test`. Die Beispielberichte liegen in `tests/fixtures/`.

## Aufbau

```
bin/            CLI-Skripte (Migrationen, Rollenprüfung)
migrations/     Nummerierte SQL-Migrationen
public/         Webroot (index.php, CSS, JS, robots.txt)
src/            Anwendungscode (Router, Auth, Parser, Repositories)
templates/      Serverseitige PHP-Templates
tests/          PHPUnit-Tests und Fixtures
```

Der Parser (`src/Report/SpyReportParser.php`) unterscheidet streng zwischen «—» (nichts vorhanden)
und «Nicht sichtbar» (nicht ausspioniert). Unbekannte Zeilen werden nicht verworfen, sondern unter
ihrem Abschnitt gespeichert und in der Vorschau markiert.

## Lizenz

Alle Rechte vorbehalten. Der Quellcode darf angesehen, aber ohne schriftliche Erlaubnis nicht verwendet, kopiert,
verändert oder weitergegeben werden. Details in [LICENSE](LICENSE).
