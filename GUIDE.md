# Opdateringer fra et privat GitHub-repo

Plugin'et kan selv hente nye versioner fra GitHub Releases. Det virker med både offentlige og private repoer.

Vigtigt: Selve opdateringskoden skal være installeret én gang. Sider, der kører en ældre version uden GitHub-updateren, skal altså have version 1.2.0 eller nyere installeret manuelt én gang. Derefter kan alle kommende versioner komme via GitHub.

## 1. Opret repo og læg koden op

Opret et **privat** repo på GitHub under organisationen Bureauet-A-S: `Bureauet-A-S/wp-servicemessage`, og push indholdet af denne mappe til `main`.

```bash
git init
git branch -M main
git add .
git commit -m "Servicebesked 1.2.0"
git remote add origin git@github.com:Bureauet-A-S/wp-servicemessage.git
git push -u origin main
```

## 2. Opret et adgangstoken til WordPress-siden

GitHub → **Settings → Developer settings → Personal access tokens → Fine-grained tokens → Generate new token**:

- **Repository access:** Only select repositories → vælg `Bureauet-A-S/wp-servicemessage`
- **Permissions:** Contents → **Read-only**
- Kopiér tokenet (`github_pat_...`). Det vises kun én gang.

Tokenet skal aldrig i git. Vælg én af disse to måder at give WordPress det:

### Anbefalet: wp-config.php

```php
define( 'WPM_GITHUB_REPO', 'Bureauet-A-S/wp-servicemessage' );
define( 'WPM_GITHUB_TOKEN', 'github_pat_DIT_TOKEN' );
```

### Eller via WordPress-admin

Indstillinger → Servicebesked → **Opdateringer fra GitHub**. Indtast repo og token og tryk **Gem GitHub-indstillinger**. Tokenet gemmes i databasen (kun administratorer kan se indstillingssiden).

## 3. Publicér en ny version

1. Opdatér `Version:` i `wp-message.php` og `WPM_VERSION` til fx `1.2.1`.
2. Opdatér `Stable tag` og tilføj ændringerne i `readme.txt`.
3. Commit, lav et tag og push tagget:

```bash
git add .
git commit -m "Version 1.2.1"
git tag v1.2.1
git push
git push origin v1.2.1
```

Når tagget pushes, kører workflowen `.github/workflows/release.yml` automatisk:

- kontrollerer at tag og plugin-version passer sammen,
- bygger `wp-message.zip` med mappen `wp-message/` i roden,
- opretter en GitHub Release med zip-filen vedhæftet.

Workflowen bruger GitHubs indbyggede `GITHUB_TOKEN`, så du behøver ikke oprette secrets i repoet.

Ved manuel installation (første gang eller på en side uden GitHub-updateren) skal du hente den vedhæftede `wp-message.zip` fra releasen — ikke "Source code (zip)".

## 4. Test opdateringen

På WordPress-siden: **Dashboard → Opdateringer → Tjek igen** (eller linket **Tjek for opdateringer** under Indstillinger → Servicebesked).

WordPress sammenligner releasen med den installerede version og viser en alm. opdatering, når release-versionen er højere. Pluginet bruger samme opdateringsmekanisme som WordPress.org, så både manuel opdatering og auto-opdatering virker.

Ved første opsætning: Hvis siden allerede kører 1.2.0, skal du tagge fx `v1.2.1` for at se en opdatering. Kører siden 1.1.5, kan du tagge `v1.2.0` og teste direkte.

## Fejlfinding

Under Indstillinger → Servicebesked vises status for forbindelsen til GitHub.

- **404 / ikke fundet:** Tjek repo-navnet, at der findes en release (ikke kun et tag), og at tokenet har adgang til det private repo.
- **401:** Tokenet er ugyldigt eller udløbet.
- **403:** Tokenet mangler `Contents: Read`, eller GitHub API-grænsen er nået.
- **Releasen mangler en zip-fil:** Workflowen har ikke kørt, eller releasen blev oprettet uden `wp-message.zip`. Opret release via tag-push, så workflowen bygger filen.
- **Ingen opdatering vises:** Kontrollér at `Version:` i `wp-message.php` i den nye release er højere end den installerede, og tryk **Tjek igen**.
