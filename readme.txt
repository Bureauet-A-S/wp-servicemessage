=== WP Service Message ===
Contributors: pernielsentikaer
Tags: maintenance, admin notice, service
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Vis en personlig servicebesked og seneste servicedato i WordPress-administrationen. Opdatér manuelt eller via et nøglebeskyttet REST-endpoint.

== Description ==

WP Service Message giver dine kunder et servicekort efter login med en valgfri tekst, dato og dit firmanavn. Kortet kan lukkes indtil næste login. Der vises kun ét servicekort, uden en ekstra dashboard-widget.

Afsenderen er som standard PNT. Du kan skrive et andet navn under indstillingerne. Den medfølgende standardbesked lyder: "Jeg har udført service på din hjemmeside. Kontakt os gerne, hvis du har spørgsmål."

Indstillinger findes under Indstillinger > WP Service Message. Her kan du konfigurere en fælles servicenøgle til dine sider og kopiere et curl-eksempel. Her kan du også gemme en standardoverskrift og standardtekst eller slette den aktuelle servicebesked og servicedato uden at ændre nøglen.

POST /wp-json/wp-servicemessage/v1/service med Content-Type: application/json, X-WP-Service-Message-Key-header og et JSON-objekt. Den gamle adresse /wp-json/wp-message/v1/service og headeren X-WP-Message-Key virker fortsat. Et tomt objekt bruger standardbeskeden og registrerer service nu. En eksplicit tom message-streng udelader brødteksten. Valgfrie felter: title, message, serviced_at (ISO 8601 med tidszone) og visible (boolean). Hvert kald erstatter den tidligere besked.

Nøglen skal være 32–256 ASCII-tegn uden mellemrum. Den indbyggede generator laver en tilfældig nøgle. Kun nøglens hash gemmes. WPSM_SERVICE_KEY kan i stedet defineres i wp-config.php. Den gamle WPM_SERVICE_KEY virker også.

Kræver HTTPS (undtagen WP_ENVIRONMENT_TYPE=local). Ingen e-mails, eksterne tjenester eller frontend-visning. Indstillinger og servicebeskeden bevares ved deaktivering og sletning af pluginet. På multisite konfigureres hver side separat.

Pluginet kan opdatere sig selv fra et offentligt eller privat GitHub-repo via GitHub-releases. Indsæt en opdateringsnøgle (fine-grained GitHub-token med Contents: Read) under Indstillinger > WP Service Message > Opdateringsnøgle. Repoet er fastlagt til Bureauet-A-S/wp-servicemessage, men kan overskrives med WPSM_GITHUB_REPO. Nøglen kan også sættes med WPSM_GITHUB_TOKEN i wp-config.php; de gamle WPM_GITHUB_REPO og WPM_GITHUB_TOKEN virker også.

Udviklet af Per Nielsen Tikær · https://bureauet.dk/ · pet@johnsen.dk

== Installation ==

1. Upload zip-filen under Plugins > Tilføj nyt plugin > Upload plugin.
2. Aktivér WP Service Message.
3. Åbn Indstillinger > WP Service Message.
4. Gem din servicenøgle og den første servicebesked.

== Changelog ==

= 1.3.0 =
* Auto-opdatering kan slås til og fra direkte under Opdateringsnøgle, og sidst tjekket vises.
* Advarsel i admin, hvis det gamle wp-message-plugin stadig er aktivt eller ligger i plugins-mappen.
* Ny CI-workflow med PHP-lint på PHP 7.4–8.4 og automatisk kontrol af versionsdata.
* Versionskrav og testet WordPress-version samlet i konstanter og kontrolleret af CI.
* Release-zip får en SHA-256-checksum, og opdateringen afvises, hvis checksummen ikke stemmer.

= 1.2.6 =
* Skærmskud-fanebladet er fjernet fra plugin-info.
* Forfatterlinjen i bunden af beskrivelsen er fjernet; forfatteren står fortsat i sidepanelet.
* Ændringsloggen viser nu alle versioner med hver sin overskrift.

= 1.2.5 =
* Rydder nu selv en forældet opdateringspost væk fra WordPress' opdateringstransient, hvis den viser samme eller ældre version end den installerede.
* Viser en advarsel i admin, hvis plugin-filernes version og den kørende PHP-kode ikke matcher (typisk cachet OPcache).

= 1.2.4 =
* Pænere plugin-info med banner, ikon og skærmbillede.
* Ændringsloggen formateres nu direkte i plugin-info og kan åbnes under Opdateringsnøgle.
* Release-noter genereres automatisk fra changeloggen i readme.txt.
* Kompatibilitet med WordPress 7.2 er angivet.

= 1.2.3 =
* Rettet gentagen opdateringsvisning: en gammel opdateringspost fjernes nu altid, hvis GitHub-opslaget fejler.
* Versionen sammenlignes nu med plugin-headeren på disken, så en cachet PHP-version ikke kan udløse samme opdatering igen.

= 1.2.2 =
* Viser tydeligt i indstillingerne, at opdateringer leveres som GitHub Releases fra det valgte repo.

= 1.2.1 =
* GitHub-token sættes nu som en enkelt opdateringsnøgle under Indstillinger > WP Service Message.
* Repoet er fastlagt til Bureauet-A-S/wp-servicemessage og kan fortsat overskrives med WPSM_GITHUB_REPO.

= 1.2.0 =
* Pluginet hedder nu WP Service Message og bruger mappen og text domain wp-servicemessage.
* Eksisterende indstillinger, nøgle og servicebeskeder overføres automatisk fra de gamle wpm_*-indstillinger.
* Automatiske opdateringer fra et offentligt eller privat GitHub-repo via GitHub-releases.
* Nye indstillinger under Indstillinger > WP Service Message til GitHub-repo og adgangstoken.
* Medfølgende GitHub Actions-workflow bygger og vedhæfter wp-servicemessage.zip på nye releases.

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
