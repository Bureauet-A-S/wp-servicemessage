=== Servicebesked ===
Contributors: pernielsentikaer
Tags: maintenance, admin notice, service
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Vis en personlig servicebesked og seneste servicedato i WordPress-administrationen. Opdatér manuelt eller via et nøglebeskyttet REST-endpoint.

== Description ==

Servicebesked giver dine kunder et servicekort efter login med en valgfri tekst, dato og dit firmanavn. Kortet kan lukkes indtil næste login. Der vises kun ét servicekort, uden en ekstra dashboard-widget.

Afsenderen er som standard PNT. Du kan skrive et andet navn under indstillingerne. Den medfølgende standardbesked lyder: "Jeg har udført service på din hjemmeside. Kontakt os gerne, hvis du har spørgsmål."

Indstillinger findes under Indstillinger > Servicebesked. Her kan du konfigurere en fælles servicenøgle til dine sider og kopiere et curl-eksempel. Her kan du også gemme en standardoverskrift og standardtekst eller slette den aktuelle servicebesked og servicedato uden at ændre nøglen.

POST /wp-json/wp-message/v1/service med Content-Type: application/json, X-WP-Message-Key-header og et JSON-objekt. Et tomt objekt bruger standardbeskeden og registrerer service nu. En eksplicit tom message-streng udelader brødteksten. Valgfrie felter: title, message, serviced_at (ISO 8601 med tidszone) og visible (boolean). Hvert kald erstatter den tidligere besked.

Nøglen skal være 32–256 ASCII-tegn uden mellemrum. Den indbyggede generator laver en tilfældig nøgle. Kun nøglens hash gemmes. WPM_SERVICE_KEY kan i stedet defineres i wp-config.php.

Kræver HTTPS (undtagen WP_ENVIRONMENT_TYPE=local). Ingen e-mails, eksterne tjenester eller frontend-visning. Indstillinger og servicebeskeden bevares ved deaktivering og sletning af pluginet. På multisite konfigureres hver side separat.

Pluginet kan opdatere sig selv fra et offentligt eller privat GitHub-repo via GitHub-releases. Angiv repo og et fine-grained token med Contents: Read under Indstillinger > Servicebesked, eller definér WPM_GITHUB_REPO og WPM_GITHUB_TOKEN i wp-config.php.

== Installation ==

1. Upload zip-filen under Plugins > Tilføj nyt plugin > Upload plugin.
2. Aktivér Servicebesked.
3. Åbn Indstillinger > Servicebesked.
4. Gem din servicenøgle og den første servicebesked.

== Changelog ==

= 1.2.0 =
* Automatiske opdateringer fra et offentligt eller privat GitHub-repo via GitHub-releases.
* Nye indstillinger under Indstillinger > Servicebesked til GitHub-repo og adgangstoken.
* Medfølgende GitHub Actions-workflow bygger og vedhæfter wp-message.zip på nye releases.

= 1.1.5 =
* Servicedatoen vælges nu uden klokkeslæt. Et tomt felt bruger dags dato.
* Det præcise tidspunkt bevares ved redigering af en uændret servicedato. Nye registreringer for i dag bruger tidspunktet automatisk.
* Tidspunktet vises ikke længere som hjælpetekst på servicekortet.

= 1.1.4 =
* Forfatternavnet er rettet til Per Nielsen Tikær.

= 1.1.3 =
* Standardtitlen er nu "Hjemmesiden har fået service". Den tidligere uændrede standardtitel opdateres også; egne titler bevares.

= 1.1.2 =
* Standardbeskeden siger nu "Kontakt os gerne". Tidligere uændrede standardtekster får også denne formulering.

= 1.1.1 =
* PNT er standardafsender, med mulighed for at skrive et andet navn.
* Mere personlig standardbesked og den tydeligere afsendertekst "Udført af".
* Den tidligere medfølgende standardtekst opdateres, hvis den er gemt uændret. Egen tekst og allerede publicerede servicebeskeder bevares.

= 1.1.0 =
* Ét servicekort: den ekstra dashboard-widget er fjernet.
* Redigerbar standardoverskrift og standardbesked, som bruges ved servicekald uden tekst.
* Slet den aktuelle servicebesked og servicedato med beskyttelse mod at slette en nyere opdatering.
* Eksisterende serviceoplysninger, nøgle og firmanavn bevares ved opgradering.

= 1.0.0 =
* Første version med servicekort, indstillingsside, dashboard-widget og nøglebeskyttet REST-endpoint.
