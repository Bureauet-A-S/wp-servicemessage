# Opdateringer fra et privat GitHub-repo

Plugin: **WP Service Message** (`wp-servicemessage`)

WP Service Message kan selv hente nye versioner fra GitHub Releases. Det virker med både offentlige og private repoer.

Vigtigt: Selve opdateringskoden skal være installeret én gang. Sider, der kører en ældre version uden GitHub-updateren, skal altså have version 1.2.1 eller nyere installeret manuelt én gang. Derefter kan alle kommende versioner komme via GitHub.

Ved opgradering fra den gamle `wp-message`-version: Deaktivér og slet det gamle plugin (Servicebesked), og installér derefter `wp-servicemessage.zip`. Eksisterende indstillinger, nøgle, servicebesked og GitHub-indstillinger overføres automatisk fra de gamle `wpm_*`-indstillinger.

## 1. Opret repo og læg koden op

Opret et **privat** repo på GitHub under organisationen Bureauet-A-S: `Bureauet-A-S/wp-servicemessage`, og push indholdet af denne mappe til `main`.

```bash
git init
git branch -M main
git add .
git commit -m "WP Service Message 1.2.0"
git remote add origin git@github.com:Bureauet-A-S/wp-servicemessage.git
git push -u origin main
```

## 2. Opret et adgangstoken til WordPress-siden

GitHub → **Settings → Developer settings → Personal access tokens → Fine-grained tokens → Generate new token**:

- **Repository access:** Only select repositories → vælg `Bureauet-A-S/wp-servicemessage`
- **Permissions:** Contents → **Read-only**
- Kopiér tokenet (`github_pat_...`). Det vises kun én gang.

Tokenet skal aldrig i git. Det sættes nemmest direkte i plugin'et:

### Anbefalet: i WordPress-admin

Gå til **Indstillinger → WP Service Message → Opdateringsnøgle**, indsæt tokenet i feltet **Opdateringsnøgle**, og tryk **Gem opdateringsnøgle**.

Repoet er fastlagt til `Bureauet-A-S/wp-servicemessage`, så du behøver kun at indsætte selve nøglen. Nøglen gemmes i databasen (kun administratorer kan se indstillingssiden).

### Alternativ: wp-config.php

```php
define( 'WPSM_GITHUB_TOKEN', 'github_pat_DIT_TOKEN' );
```

Du kan også overskrive repoet med `define( 'WPSM_GITHUB_REPO', 'Bureauet-A-S/wp-servicemessage' );`.

## 3. Publicér en ny version

1. Opdatér `Version:` i `wp-servicemessage.php` og `WPSM_VERSION` til fx `1.3.1`.
2. Opdatér `Stable tag` og tilføj ændringerne i `readme.txt`.
3. Commit, lav et tag og push tagget:

```bash
git add .
git commit -m "Version 1.2.2"
git tag v1.3.1
git push
git push origin v1.3.1
```

Når tagget pushes, kører workflowen `.github/workflows/release.yml` automatisk:

- kontrollerer at tag og plugin-version passer sammen,
- bygger `wp-servicemessage.zip` med mappen `wp-servicemessage/` i roden,
- opretter en GitHub Release med zip-filen vedhæftet.

Workflowen bruger GitHubs indbyggede `GITHUB_TOKEN`, så du behøver ikke oprette secrets i repoet.

Ved manuel installation (første gang eller på en side uden GitHub-updateren) skal du hente den vedhæftede `wp-servicemessage.zip` fra releasen — ikke "Source code (zip)".

## 4. Test opdateringen

På WordPress-siden: **Dashboard → Opdateringer → Tjek igen** (eller linket **Tjek for opdateringer** under Indstillinger → WP Service Message).

WordPress sammenligner releasen med den installerede version og viser en alm. opdatering, når release-versionen er højere. Pluginet bruger samme opdateringsmekanisme som WordPress.org, så både manuel opdatering og auto-opdatering virker.

Ved første opsætning: Installér 1.2.1 manuelt på siden (også selvom den kører den gamle 1.1.5), og tag derefter fx `v1.3.1` for at teste, at WordPress finder opdateringen.

## Fejlfinding

Under Indstillinger → WP Service Message vises status for forbindelsen til GitHub.

- **404 / ikke fundet:** Tjek repo-navnet, at der findes en release (ikke kun et tag), og at tokenet har adgang til det private repo.
- **401:** Tokenet er ugyldigt eller udløbet.
- **403:** Tokenet mangler `Contents: Read`, eller GitHub API-grænsen er nået.
- **Releasen mangler en zip-fil:** Workflowen har ikke kørt, eller releasen blev oprettet uden `wp-servicemessage.zip`. Opret release via tag-push, så workflowen bygger filen.
- **Ingen opdatering vises:** Kontrollér at `Version:` i `wp-servicemessage.php` i den nye release er højere end den installerede, og tryk **Tjek igen**.
