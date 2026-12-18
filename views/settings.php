<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap wpsm-settings">
    <div class="wpsm-page-header">
        <div><div class="wpsm-kicker">LIDT SERVICE. STOR TRYGHED.</div><h1>WP Service Message<span class="wpsm-version"><?php echo esc_html( WPSM_VERSION ); ?></span></h1><p>Lad dine kunder vide, at der bliver passet på deres hjemmeside.</p></div>
        <span class="wpsm-status <?php echo $has_key ? 'wpsm-status-ready' : ''; ?>"><span aria-hidden="true">●</span> <?php echo $has_key ? 'Endpoint klar' : 'Endpoint ikke aktiveret'; ?></span>
    </div>
    <?php
    $statuses = array( 'saved' => 'Servicebeskeden er gemt.', 'key_saved' => 'Servicenøglen er gemt. En eventuel tidligere nøgle virker ikke længere.', 'disabled' => 'Endpointet er deaktiveret. Servicebeskeden er bevaret.', 'defaults_saved' => 'Standardbeskeden er gemt og bruges ved næste service. Den aktuelle besked er uændret.', 'deleted' => 'Den aktuelle servicebesked og servicedato er slettet. Din nøgle, dit firmanavn og din standardbesked er bevaret.', 'github_saved' => 'Opdateringsnøglen er gemt. WordPress henter nye versioner fra GitHub ved næste opdateringstjek.', 'auto_saved' => 'Auto-opdatering er opdateret.' );
    $status = isset( $_GET['wpsm_status'] ) && is_string( $_GET['wpsm_status'] ) ? sanitize_key( $_GET['wpsm_status'] ) : '';
    if ( isset( $statuses[ $status ] ) ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html( $statuses[ $status ] ); ?></p></div>
    <?php endif; ?>
    <div class="wpsm-preview-heading"><h2>Sådan ser dine kunder beskeden</h2><span><?php echo ! $has_record ? 'EKSEMPEL · IKKE PUBLICERET' : ( ! empty( $record['visible'] ) ? 'SYNLIG EFTER LOGIN' : 'SKJULT FOR BRUGERE' ); ?></span></div>
    <?php $this->card( $preview ); ?>
    <div class="wpsm-settings-grid">
        <div class="wpsm-main-panels">
        <section class="wpsm-panel">
            <div class="wpsm-panel-heading"><span class="wpsm-step">01</span><div><h2><?php echo $has_record ? 'Aktuel servicebesked' : 'Registrér service'; ?></h2><p>Fortæl kort, hvad du har hjulpet med.</p></div></div>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="wpsm_save_service">
                <?php wp_nonce_field( 'wpsm_save_service' ); ?>
                <label class="wpsm-label" for="wpsm-brand">Afsender</label>
                <input class="wpsm-input" id="wpsm-brand" name="wpsm_brand" maxlength="80" placeholder="PNT" aria-describedby="wpsm-brand-help" value="<?php echo esc_attr( get_option( WPSM_Service_Message::BRAND_OPTION, '' ) ); ?>">
                <p class="wpsm-help" id="wpsm-brand-help">PNT bruges som afsender, medmindre du skriver et andet navn.</p>
                <label class="wpsm-label" for="wpsm-title">Overskrift</label>
                <input class="wpsm-input" id="wpsm-title" name="wpsm_title" maxlength="160" value="<?php echo esc_attr( $has_record ? $record['title'] : $defaults['title'] ); ?>">
                <label class="wpsm-label" for="wpsm-message">Besked <span>valgfri</span></label>
                <textarea class="wpsm-input" id="wpsm-message" name="wpsm_message" rows="5" maxlength="4000" aria-describedby="wpsm-message-help"><?php echo esc_textarea( $has_record ? $record['message'] : $defaults['message'] ); ?></textarea>
                <p class="wpsm-help" id="wpsm-message-help">Et tomt felt giver et servicekort uden brødtekst.</p>
                <button type="button" class="wpsm-text-button wpsm-use-defaults" data-use-defaults data-title="<?php echo esc_attr( $defaults['title'] ); ?>" data-message="<?php echo esc_attr( $defaults['message'] ); ?>">Brug standardbeskeden</button>
                <p class="wpsm-help" data-defaults-status role="status" aria-live="polite"></p>
                <label class="wpsm-label" for="wpsm-date">Seneste service</label>
                <input class="wpsm-input" type="date" id="wpsm-date" name="wpsm_date" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( wp_date( 'Y-m-d', $has_record ? strtotime( $record['serviced_at'] ) : time() ) ); ?>" aria-describedby="wpsm-date-help">
                <p class="wpsm-help" id="wpsm-date-help">Vælg servicedatoen. Et tomt felt bruger dags dato.</p>
                <label class="wpsm-toggle"><input type="checkbox" name="wpsm_visible" value="1" <?php checked( ! $has_record || ! empty( $record['visible'] ) ); ?>><span>Vis beskeden for indloggede brugere i administrationen</span></label>
                <div class="wpsm-form-footer"><button type="submit" class="button button-primary wpsm-primary">Gem servicebesked <span aria-hidden="true">↗</span></button><span>Kan lukkes indtil næste login.</span></div>
            </form>
            <?php if ( $has_record ) : ?>
                <form class="wpsm-delete-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm-delete>
                    <input type="hidden" name="action" value="wpsm_delete_service">
                    <input type="hidden" name="wpsm_record_id" value="<?php echo esc_attr( $record['id'] ); ?>">
                    <?php wp_nonce_field( 'wpsm_delete_service' ); ?>
                    <button type="submit" class="wpsm-text-button wpsm-delete">Slet den aktuelle servicebesked</button>
                    <p class="wpsm-help">Fjerner beskeden og servicedatoen for alle brugere. Din nøgle, dit firmanavn og din standardbesked bevares.</p>
                </form>
            <?php endif; ?>
        </section>
        <section class="wpsm-panel">
            <div class="wpsm-panel-heading"><span class="wpsm-step">02</span><div><h2>Din standardbesked</h2><p>Klar til brug, hver gang du registrerer en ny service.</p></div></div>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="wpsm_save_defaults">
                <?php wp_nonce_field( 'wpsm_save_defaults' ); ?>
                <label class="wpsm-label" for="wpsm-default-title">Standardoverskrift</label>
                <input class="wpsm-input" id="wpsm-default-title" name="wpsm_default_title" maxlength="160" required value="<?php echo esc_attr( $defaults['title'] ); ?>">
                <label class="wpsm-label" for="wpsm-default-message">Standardbesked</label>
                <textarea class="wpsm-input" id="wpsm-default-message" name="wpsm_default_message" rows="4" maxlength="4000"><?php echo esc_textarea( $defaults['message'] ); ?></textarea>
                <p class="wpsm-help">Bruges automatisk, når dit servicekald udelader overskrift eller besked. Gemmer du her, ændres den aktuelle servicebesked og servicedato ikke.</p>
                <div class="wpsm-key-buttons"><button type="submit" class="button wpsm-secondary">Gem standardbesked</button></div>
            </form>
        </section>
        </div>
        <div class="wpsm-side-panels">
            <section class="wpsm-panel">
                <div class="wpsm-panel-heading"><span class="wpsm-step">03</span><div><h2>Én nøgle. Alle dine sider.</h2><p>Brug samme servicenøgle på de sider, du passer.</p></div></div>
                <?php if ( $configured ) : ?>
                    <p class="wpsm-help">Nøglen styres med <code>WPSM_SERVICE_KEY</code> i <code>wp-config.php</code>. <?php echo $has_key ? 'Den er klar til brug.' : 'Den er ugyldig. Brug 32–256 ASCII-tegn uden mellemrum.'; ?></p>
                <?php else : ?>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" autocomplete="off">
                        <input type="hidden" name="action" value="wpsm_save_key">
                        <?php wp_nonce_field( 'wpsm_save_key' ); ?>
                        <label class="wpsm-label" for="wpsm-key"><?php echo $has_key ? 'Erstat servicenøgle' : 'Servicenøgle'; ?></label>
                        <input class="wpsm-input wpsm-mono" type="password" id="wpsm-key" name="wpsm_key" minlength="32" maxlength="256" autocomplete="new-password" spellcheck="false" placeholder="Indsæt din fælles nøgle" aria-describedby="wpsm-key-help">
                        <p class="wpsm-help" id="wpsm-key-help">Kun et hash gemmes. Gem selv nøglen i din passwordmanager, og genbrug den på dine andre sider.</p>
                        <div class="wpsm-key-buttons"><button class="button wpsm-secondary" type="submit" name="wpsm_key_action" value="save">Gem nøgle</button><button class="wpsm-text-button" type="button" data-generate-key>Generér ny nøgle <span aria-hidden="true">↗</span></button></div>
                        <?php if ( $has_key ) : ?><button class="wpsm-text-button wpsm-disable" type="submit" name="wpsm_key_action" value="disable" formnovalidate>Deaktivér endpoint</button><?php endif; ?>
                        <p class="wpsm-help" data-key-status role="status" aria-live="polite"></p>
                    </form>
                <?php endif; ?>
            </section>
            <section class="wpsm-panel wpsm-api-panel">
                <div class="wpsm-panel-heading"><span class="wpsm-step">04</span><div><h2>Færdig med service? Send beskeden.</h2><p>Et enkelt kald opdaterer beskeden og servicedatoen.</p></div></div>
                <div class="wpsm-endpoint"><span>POST</span><code><?php echo esc_html( rest_url( 'wp-servicemessage/v1/service' ) ); ?></code></div>
                <p class="wpsm-help">Sæt <code>WPSM_SERVICE_KEY</code> i din terminal til din gemte nøgle, og kør:</p>
                <div class="wpsm-code"><button type="button" data-copy="wpsm-curl" aria-label="Kopiér curl-eksemplet">Kopiér</button><pre id="wpsm-curl"><?php echo esc_html( $curl ); ?></pre></div>
                <p class="wpsm-help" data-copy-status role="status" aria-live="polite"></p>
                <p class="wpsm-help">Send <code>{}</code> for at bruge standardbeskeden og registrere service nu. Hvert kald erstatter den tidligere besked. Brug HTTPS.</p>
            </section>
        </div>
    </div>
    <section class="wpsm-panel wpsm-update-panel">
        <div class="wpsm-panel-heading"><span class="wpsm-step">05</span><div><h2>Opdateringsnøgle</h2><p>Indsæt din GitHub-nøgle, så henter WP Service Message nye versioner automatisk.</p></div></div>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" autocomplete="off">
            <input type="hidden" name="action" value="wpsm_save_github">
            <?php wp_nonce_field( 'wpsm_save_github' ); ?>
            <label class="wpsm-label" for="wpsm-github-token">Opdateringsnøgle <span>GitHub-token</span></label>
            <?php if ( $github_token_locked ) : ?>
                <p class="wpsm-help">Opdateringsnøglen styres af <code>WPSM_GITHUB_TOKEN</code> i <code>wp-config.php</code>. <?php echo $github_has_token ? 'Den er sat.' : 'Den mangler.'; ?></p>
            <?php else : ?>
                <input class="wpsm-input wpsm-mono" type="password" id="wpsm-github-token" name="wpsm_github_token" maxlength="512" autocomplete="new-password" spellcheck="false" placeholder="<?php echo $github_has_token ? esc_attr__( 'Nøgle gemt – lad feltet være tomt for at beholde', 'wp-servicemessage' ) : 'github_pat_…'; ?>">
                <p class="wpsm-help">Fine-grained GitHub-token med <code>Contents: Read</code> til repoet <code><?php echo esc_html( $github_repo ); ?></code>. Kun nødvendig for private repoer. Gemmes i databasen, eller brug <code>WPSM_GITHUB_TOKEN</code> i <code>wp-config.php</code>.</p>
                <?php if ( $github_has_token ) : ?>
                    <label class="wpsm-toggle wpsm-token-remove"><input type="checkbox" name="wpsm_github_token_remove" value="1"><span>Fjern den gemte opdateringsnøgle</span></label>
                <?php endif; ?>
            <?php endif; ?>
            <p class="wpsm-help">Repo: <code><?php echo esc_html( $github_repo ); ?></code><?php echo $github_repo_locked ? ' (styres af <code>WPSM_GITHUB_REPO</code> i <code>wp-config.php</code>)' : ''; ?></p>
            <p class="wpsm-help">Opdateringer leveres som GitHub Releases fra <code>github.com/<?php echo esc_html( $github_repo ); ?></code>.</p>
            <div class="wpsm-key-buttons"><button type="submit" class="button wpsm-secondary">Gem opdateringsnøgle</button><a class="wpsm-text-button" href="<?php echo esc_url( admin_url( 'update-core.php?force-check=1' ) ); ?>">Tjek for opdateringer <span aria-hidden="true">↗</span></a></div>
            <?php if ( '' !== $github_error ) : ?>
                <p class="wpsm-help wpsm-github-error"><strong>Kunne ikke hente release:</strong> <?php echo esc_html( $github_error ); ?></p>
            <?php elseif ( is_array( $github_release ) ) : ?>
                <p class="wpsm-help wpsm-github-ok"><strong>Forbindelsen virker.</strong> Seneste release er <strong>v<?php echo esc_html( $github_release['version'] ); ?></strong><?php echo version_compare( $github_release['version'], WPSM_VERSION, '>' ) ? ' – klar til opdatering fra ' . esc_html( WPSM_VERSION ) . '.' : ' – du kører ' . esc_html( WPSM_VERSION ) . '.'; ?></p>
                <?php if ( '' !== $github_changelog ) : ?>
                    <details class="wpsm-changelog"><summary>Vis ændringslog</summary><div class="wpsm-changelog-body"><?php echo wp_kses_post( $github_changelog ); ?></div></details>
                <?php endif; ?>
            <?php elseif ( ! $github_has_token && ! $github_token_locked ) : ?>
                <p class="wpsm-help">Indsæt en opdateringsnøgle for at aktivere automatiske opdateringer.</p>
            <?php endif; ?>
            <?php if ( $github_last_checked ) : ?>
                <p class="wpsm-help">Sidst tjekket: <?php echo esc_html( wp_date( trim( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ), $github_last_checked ) ); ?></p>
            <?php endif; ?>
        </form>
        <div class="wpsm-auto-update">
            <?php if ( $auto_updates_available ) : ?>
                <p class="wpsm-help">Auto-opdatering er <strong><?php echo $auto_update_on ? 'slået til' : 'slået fra'; ?></strong>.<?php echo ( ! $github_has_token && ! $github_token_locked ) ? ' Indsæt først en opdateringsnøgle.' : ''; ?></p>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="wpsm_toggle_autoupdate">
                    <input type="hidden" name="wpsm_auto_action" value="<?php echo $auto_update_on ? 'disable' : 'enable'; ?>">
                    <?php wp_nonce_field( 'wpsm_toggle_autoupdate' ); ?>
                    <button type="submit" class="button wpsm-secondary"><?php echo $auto_update_on ? 'Slå auto-opdatering fra' : 'Slå auto-opdatering til'; ?></button>
                </form>
            <?php else : ?>
                <p class="wpsm-help">Auto-opdatering er deaktiveret på denne WordPress-side.</p>
            <?php endif; ?>
        </div>
    </section>
    <p class="wpsm-page-footer">WP Service Message <span>·</span> Kun i administrationen <span>·</span> Ingen e-mails <span>·</span> Ingen eksterne tjenester</p>
</div>
