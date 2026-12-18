# WP Service Message – releases og opdateringer

Plugin: **WP Service Message** (`wp-servicemessage`)

Repoet er offentligt: `Bureauet-A-S/wp-servicemessage`. Der kræves ingen GitHub-token eller opdateringsnøgle på WordPress-siderne.

## Opgradering fra ældre versioner

- Sider, der kører den gamle `wp-message`-version (før 1.2.0), skal have det gamle plugin deaktiveret og slettet og derefter `wp-servicemessage.zip` installeret manuelt én gang.
- Sider, der kører 1.3.0 eller nyere, kan opdatere automatisk til 2.0.0.
- Eksisterende servicebesked og afsender overføres automatisk. Gamle servicenøgler, standardbeskeder, GitHub-tokens og repo-indstillinger ryddes ved opgraderingen.

## Publicér en ny version

1. Opdatér `Version:` i `wp-servicemessage.php`, `WPSM_VERSION` og `Stable tag` i `readme.txt` til fx `2.0.1`.
2. Opdatér `Requires at least`, `Requires PHP` og `Tested up to` både i plugin-header/konstanter og `readme.txt` — CI kontrollerer at de stemmer.
3. Tilføj ændringerne øverst i `== Changelog ==` i `readme.txt`.
4. Commit, lav et tag og push:

```bash
git add .
git commit -m "Version 2.0.1"
git tag v2.0.1
git push
git push origin v2.0.1
```

Når tagget pushes, kører `.github/workflows/release.yml` automatisk:

- kontrollerer versionsdata og at tag og plugin-version passer sammen,
- bygger `wp-servicemessage.zip` med mappen `wp-servicemessage/` i roden,
- genererer `wp-servicemessage.zip.sha256`,
- opretter en GitHub Release med zip-filen, checksum-filen og ændringsloggen fra `readme.txt`.

Workflowen bruger GitHubs indbyggede `GITHUB_TOKEN`, så der skal ikke oprettes secrets i repoet.

Ved manuel installation skal du hente den vedhæftede `wp-servicemessage.zip` fra releasen — ikke "Source code (zip)".

## Test opdateringen

På WordPress-siden: **Dashboard → Opdateringer → Tjek igen**.

WordPress sammenligner releasen med den installerede version og viser en normal opdatering, når release-versionen er højere. Plugin'et bruger WordPress' almindelige opdateringsmekanisme, så både manuel opdatering og auto-opdatering virker. Auto-opdatering slås til på plugin-linjen under **Plugins**.

## Fejlfinding

- **Releasen mangler en zip-fil:** Workflowen har ikke kørt, eller releasen blev oprettet uden `wp-servicemessage.zip`. Opret release via tag-push, så workflowen bygger filen.
- **Ingen opdatering vises:** Kontrollér at `Version:` i `wp-servicemessage.php` i den nye release er højere end den installerede, og tryk **Tjek igen**.
- **Advarsel om at plugin-filer og PHP-kode ikke matcher:** Genindlæs PHP/OPcache på hosting.
