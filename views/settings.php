<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap wpm-settings">
    <div class="wpm-page-header">
        <div><div class="wpm-kicker">LIDT SERVICE. STOR TRYGHED.</div><h1>Servicebesked<span class="wpm-version"><?php echo esc_html( WPM_VERSION ); ?></span></h1><p>Lad dine kunder vide, at der bliver passet på deres hjemmeside.</p></div>
        <span class="wpm-status <?php echo $has_key ? 'wpm-status-ready' : ''; ?>"><span aria-hidden="true">●</span> <?php echo $has_key ? 'Endpoint klar' : 'Endpoint ikke aktiveret'; ?></span>
    </div>
    <?php
    $statuses = array( 'saved' => 'Servicebeskeden er gemt.', 'key_saved' => 'Servicenøglen er gemt. En eventuel tidligere nøgle virker ikke længere.', 'disabled' => 'Endpointet er deaktiveret. Servicebeskeden er bevaret.', 'defaults_saved' => 'Standardbeskeden er gemt og bruges ved næste service. Den aktuelle besked er uændret.', 'deleted' => 'Den aktuelle servicebesked og servicedato er slettet. Din nøgle, dit firmanavn og din standardbesked er bevaret.', 'github_saved' => 'GitHub-indstillinger gemt. WordPress henter nye versioner fra repoet ved næste opdateringstjek.' );
    $status = isset( $_GET['wpm_status'] ) && is_string( $_GET['wpm_status'] ) ? sanitize_key( $_GET['wpm_status'] ) : '';
    if ( isset( $statuses[ $status ] ) ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html( $statuses[ $status ] ); ?></p></div>
    <?php endif; ?>
    <div class="wpm-preview-heading"><h2>Sådan ser dine kunder beskeden</h2><span><?php echo ! $has_record ? 'EKSEMPEL · IKKE PUBLICERET' : ( ! empty( $record['visible'] ) ? 'SYNLIG EFTER LOGIN' : 'SKJULT FOR BRUGERE' ); ?></span></div>
    <?php $this->card( $preview ); ?>
    <div class="wpm-settings-grid">
        <div class="wpm-main-panels">
        <section class="wpm-panel">
            <div class="wpm-panel-heading"><span class="wpm-step">01</span><div><h2><?php echo $has_record ? 'Aktuel servicebesked' : 'Registrér service'; ?></h2><p>Fortæl kort, hvad du har hjulpet med.</p></div></div>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="wpm_save_service">
                <?php wp_nonce_field( 'wpm_save_service' ); ?>
                <label class="wpm-label" for="wpm-brand">Afsender</label>
                <input class="wpm-input" id="wpm-brand" name="wpm_brand" maxlength="80" placeholder="PNT" aria-describedby="wpm-brand-help" value="<?php echo esc_attr( get_option( WPM_Service_Message::BRAND_OPTION, '' ) ); ?>">
                <p class="wpm-help" id="wpm-brand-help">PNT bruges som afsender, medmindre du skriver et andet navn.</p>
                <label class="wpm-label" for="wpm-title">Overskrift</label>
                <input class="wpm-input" id="wpm-title" name="wpm_title" maxlength="160" value="<?php echo esc_attr( $has_record ? $record['title'] : $defaults['title'] ); ?>">
                <label class="wpm-label" for="wpm-message">Besked <span>valgfri</span></label>
                <textarea class="wpm-input" id="wpm-message" name="wpm_message" rows="5" maxlength="4000" aria-describedby="wpm-message-help"><?php echo esc_textarea( $has_record ? $record['message'] : $defaults['message'] ); ?></textarea>
                <p class="wpm-help" id="wpm-message-help">Et tomt felt giver et servicekort uden brødtekst.</p>
                <button type="button" class="wpm-text-button wpm-use-defaults" data-use-defaults data-title="<?php echo esc_attr( $defaults['title'] ); ?>" data-message="<?php echo esc_attr( $defaults['message'] ); ?>">Brug standardbeskeden</button>
                <p class="wpm-help" data-defaults-status role="status" aria-live="polite"></p>
                <label class="wpm-label" for="wpm-date">Seneste service</label>
                <input class="wpm-input" type="date" id="wpm-date" name="wpm_date" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( wp_date( 'Y-m-d', $has_record ? strtotime( $record['serviced_at'] ) : time() ) ); ?>" aria-describedby="wpm-date-help">
                <p class="wpm-help" id="wpm-date-help">Vælg servicedatoen. Et tomt felt bruger dags dato.</p>
                <label class="wpm-toggle"><input type="checkbox" name="wpm_visible" value="1" <?php checked( ! $has_record || ! empty( $record['visible'] ) ); ?>><span>Vis beskeden for indloggede brugere i administrationen</span></label>
                <div class="wpm-form-footer"><button type="submit" class="button button-primary wpm-primary">Gem servicebesked <span aria-hidden="true">↗</span></button><span>Kan lukkes indtil næste login.</span></div>
            </form>
            <?php if ( $has_record ) : ?>
                <form class="wpm-delete-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm-delete>
                    <input type="hidden" name="action" value="wpm_delete_service">
                    <input type="hidden" name="wpm_record_id" value="<?php echo esc_attr( $record['id'] ); ?>">
                    <?php wp_nonce_field( 'wpm_delete_service' ); ?>
                    <button type="submit" class="wpm-text-button wpm-delete">Slet den aktuelle servicebesked</button>
                    <p class="wpm-help">Fjerner beskeden og servicedatoen for alle brugere. Din nøgle, dit firmanavn og din standardbesked bevares.</p>
                </form>
            <?php endif; ?>
        </section>
        <section class="wpm-panel">
            <div class="wpm-panel-heading"><span class="wpm-step">02</span><div><h2>Din standardbesked</h2><p>Klar til brug, hver gang du registrerer en ny service.</p></div></div>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="wpm_save_defaults">
                <?php wp_nonce_field( 'wpm_save_defaults' ); ?>
                <label class="wpm-label" for="wpm-default-title">Standardoverskrift</label>
                <input class="wpm-input" id="wpm-default-title" name="wpm_default_title" maxlength="160" required value="<?php echo esc_attr( $defaults['title'] ); ?>">
                <label class="wpm-label" for="wpm-default-message">Standardbesked</label>
                <textarea class="wpm-input" id="wpm-default-message" name="wpm_default_message" rows="4" maxlength="4000"><?php echo esc_textarea( $defaults['message'] ); ?></textarea>
                <p class="wpm-help">Bruges automatisk, når dit servicekald udelader overskrift eller besked. Gemmer du her, ændres den aktuelle servicebesked og servicedato ikke.</p>
                <div class="wpm-key-buttons"><button type="submit" class="button wpm-secondary">Gem standardbesked</button></div>
            </form>
        </section>
        </div>
        <div class="wpm-side-panels">
            <section class="wpm-panel">
                <div class="wpm-panel-heading"><span class="wpm-step">03</span><div><h2>Én nøgle. Alle dine sider.</h2><p>Brug samme servicenøgle på de sider, du passer.</p></div></div>
                <?php if ( $configured ) : ?>
                    <p class="wpm-help">Nøglen styres med <code>WPM_SERVICE_KEY</code> i <code>wp-config.php</code>. <?php echo $has_key ? 'Den er klar til brug.' : 'Den er ugyldig. Brug 32–256 ASCII-tegn uden mellemrum.'; ?></p>
                <?php else : ?>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" autocomplete="off">
                        <input type="hidden" name="action" value="wpm_save_key">
                        <?php wp_nonce_field( 'wpm_save_key' ); ?>
                        <label class="wpm-label" for="wpm-key"><?php echo $has_key ? 'Erstat servicenøgle' : 'Servicenøgle'; ?></label>
                        <input class="wpm-input wpm-mono" type="password" id="wpm-key" name="wpm_key" minlength="32" maxlength="256" autocomplete="new-password" spellcheck="false" placeholder="Indsæt din fælles nøgle" aria-describedby="wpm-key-help">
                        <p class="wpm-help" id="wpm-key-help">Kun et hash gemmes. Gem selv nøglen i din passwordmanager, og genbrug den på dine andre sider.</p>
                        <div class="wpm-key-buttons"><button class="button wpm-secondary" type="submit" name="wpm_key_action" value="save">Gem nøgle</button><button class="wpm-text-button" type="button" data-generate-key>Generér ny nøgle <span aria-hidden="true">↗</span></button></div>
                        <?php if ( $has_key ) : ?><button class="wpm-text-button wpm-disable" type="submit" name="wpm_key_action" value="disable" formnovalidate>Deaktivér endpoint</button><?php endif; ?>
                        <p class="wpm-help" data-key-status role="status" aria-live="polite"></p>
                    </form>
                <?php endif; ?>
            </section>
            <section class="wpm-panel wpm-api-panel">
                <div class="wpm-panel-heading"><span class="wpm-step">04</span><div><h2>Færdig med service? Send beskeden.</h2><p>Et enkelt kald opdaterer beskeden og servicedatoen.</p></div></div>
                <div class="wpm-endpoint"><span>POST</span><code><?php echo esc_html( rest_url( 'wp-message/v1/service' ) ); ?></code></div>
                <p class="wpm-help">Sæt <code>WPM_SERVICE_KEY</code> i din terminal til din gemte nøgle, og kør:</p>
                <div class="wpm-code"><button type="button" data-copy="wpm-curl" aria-label="Kopiér curl-eksemplet">Kopiér</button><pre id="wpm-curl"><?php echo esc_html( $curl ); ?></pre></div>
                <p class="wpm-help" data-copy-status role="status" aria-live="polite"></p>
                <p class="wpm-help">Send <code>{}</code> for at bruge standardbeskeden og registrere service nu. Hvert kald erstatter den tidligere besked. Brug HTTPS.</p>
            </section>
        </div>
    </div>
    <section class="wpm-panel wpm-update-panel">
        <div class="wpm-panel-heading"><span class="wpm-step">05</span><div><h2>Opdateringer fra GitHub</h2><p>Nye versioner hentes automatisk fra dit private GitHub-repo.</p></div></div>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" autocomplete="off">
            <input type="hidden" name="action" value="wpm_save_github">
            <?php wp_nonce_field( 'wpm_save_github' ); ?>
            <div class="wpm-update-grid">
                <div>
                    <label class="wpm-label" for="wpm-github-repo">GitHub-repo</label>
                    <?php if ( $github_repo_locked ) : ?>
                        <p class="wpm-help"><code><?php echo esc_html( '' !== $github_repo ? $github_repo : 'Ikke sat' ); ?></code></p>
                        <p class="wpm-help">Styres af <code>WPM_GITHUB_REPO</code> i <code>wp-config.php</code>.</p>
                    <?php else : ?>
                        <input class="wpm-input wpm-mono" id="wpm-github-repo" name="wpm_github_repo" value="<?php echo esc_attr( $github_repo ); ?>" placeholder="organisation/wp-servicemessage" spellcheck="false">
                        <p class="wpm-help">Skriv som <code>organisation/reponavn</code>, fx <code>Bureauet-A-S/wp-servicemessage</code>.</p>
                    <?php endif; ?>
                </div>
                <div>
                    <label class="wpm-label" for="wpm-github-token">GitHub-token <span>kun private repo</span></label>
                    <?php if ( $github_token_locked ) : ?>
                        <p class="wpm-help">Token styres af <code>WPM_GITHUB_TOKEN</code> i <code>wp-config.php</code>. <?php echo $github_has_token ? 'Den er sat.' : 'Den mangler.'; ?></p>
                    <?php else : ?>
                        <input class="wpm-input wpm-mono" type="password" id="wpm-github-token" name="wpm_github_token" maxlength="512" autocomplete="new-password" spellcheck="false" placeholder="<?php echo $github_has_token ? esc_attr__( 'Token gemt – lad feltet være tomt for at beholde', 'wp-message' ) : 'github_pat_…'; ?>">
                        <p class="wpm-help">Fine-grained token med <code>Contents: Read</code> til repoet. Gemmes i databasen, eller brug <code>WPM_GITHUB_TOKEN</code> i <code>wp-config.php</code>.</p>
                        <?php if ( $github_has_token ) : ?>
                            <label class="wpm-toggle wpm-token-remove"><input type="checkbox" name="wpm_github_token_remove" value="1"><span>Fjern det gemte token</span></label>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="wpm-key-buttons"><button type="submit" class="button wpm-secondary">Gem GitHub-indstillinger</button><a class="wpm-text-button" href="<?php echo esc_url( admin_url( 'update-core.php?force-check=1' ) ); ?>">Tjek for opdateringer <span aria-hidden="true">↗</span></a></div>
            <?php if ( '' !== $github_repo ) : ?>
                <?php if ( '' !== $github_error ) : ?>
                    <p class="wpm-help wpm-github-error"><strong>Kunne ikke hente release:</strong> <?php echo esc_html( $github_error ); ?></p>
                <?php elseif ( is_array( $github_release ) ) : ?>
                    <p class="wpm-help wpm-github-ok"><strong>Forbindelsen virker.</strong> Seneste release er <strong>v<?php echo esc_html( $github_release['version'] ); ?></strong><?php echo version_compare( $github_release['version'], WPM_VERSION, '>' ) ? ' – klar til opdatering fra ' . esc_html( WPM_VERSION ) . '.' : ' – du kører ' . esc_html( WPM_VERSION ) . '.'; ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </form>
    </section>
    <p class="wpm-page-footer">Servicebesked <span>·</span> Kun i administrationen <span>·</span> Ingen e-mails <span>·</span> Ingen eksterne tjenester</p>
</div>
