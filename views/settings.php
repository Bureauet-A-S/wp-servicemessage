<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap wpsm-settings">
    <h1>WP Service Message</h1>
    <?php
    $statuses = array(
        'saved' => 'Servicebeskeden er gemt.',
        'deleted' => 'Den aktuelle servicebesked og servicedato er slettet. Dit firmanavn er bevaret.',
    );
    $status = isset( $_GET['wpsm_status'] ) && is_string( $_GET['wpsm_status'] ) ? sanitize_key( $_GET['wpsm_status'] ) : '';
    if ( isset( $statuses[ $status ] ) ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html( $statuses[ $status ] ); ?></p></div>
    <?php endif; ?>
    <div class="wpsm-preview-heading"><h2>Forhåndsvisning</h2></div>
    <?php $this->card( $preview ); ?>
    <section class="wpsm-panel wpsm-single-panel">
        <div class="wpsm-panel-heading"><div><h2><?php echo $has_record ? 'Aktuel servicebesked' : 'Registrér service'; ?></h2><p>Udfyld beskeden, som skal vises til dine kunder.</p></div></div>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="wpsm_save_service">
            <?php wp_nonce_field( 'wpsm_save_service' ); ?>
            <label class="wpsm-label" for="wpsm-brand">Afsender</label>
            <input class="wpsm-input" id="wpsm-brand" name="wpsm_brand" maxlength="80" placeholder="PNT" aria-describedby="wpsm-brand-help" value="<?php echo esc_attr( get_option( WPSM_Service_Message::BRAND_OPTION, '' ) ); ?>">
            <p class="wpsm-help" id="wpsm-brand-help">PNT bruges, hvis feltet er tomt.</p>
            <label class="wpsm-label" for="wpsm-title">Overskrift</label>
            <input class="wpsm-input" id="wpsm-title" name="wpsm_title" maxlength="160" value="<?php echo esc_attr( $has_record ? $record['title'] : $defaults['title'] ); ?>">
            <label class="wpsm-label" for="wpsm-message">Besked <span>valgfri</span></label>
            <textarea class="wpsm-input" id="wpsm-message" name="wpsm_message" rows="5" maxlength="4000" aria-describedby="wpsm-message-help"><?php echo esc_textarea( $has_record ? $record['message'] : $defaults['message'] ); ?></textarea>
            <p class="wpsm-help" id="wpsm-message-help">Et tomt felt giver et servicekort uden brødtekst.</p>
            <label class="wpsm-label" for="wpsm-date">Seneste service</label>
            <input class="wpsm-input" type="date" id="wpsm-date" name="wpsm_date" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( wp_date( 'Y-m-d', $has_record ? strtotime( $record['serviced_at'] ) : time() ) ); ?>" aria-describedby="wpsm-date-help">
            <p class="wpsm-help" id="wpsm-date-help">Et tomt felt bruger dags dato.</p>
            <label class="wpsm-toggle"><input type="checkbox" name="wpsm_visible" value="1" <?php checked( ! $has_record || ! empty( $record['visible'] ) ); ?>><span>Vis beskeden for indloggede brugere i administrationen</span></label>
            <div class="wpsm-form-footer"><button type="submit" class="button wpsm-primary">Gem servicebesked</button></div>
        </form>
        <?php if ( $has_record ) : ?>
            <form class="wpsm-delete-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm-delete>
                <input type="hidden" name="action" value="wpsm_delete_service">
                <input type="hidden" name="wpsm_record_id" value="<?php echo esc_attr( $record['id'] ); ?>">
                <?php wp_nonce_field( 'wpsm_delete_service' ); ?>
                <button type="submit" class="wpsm-text-button wpsm-delete">Slet den aktuelle servicebesked</button>
                <p class="wpsm-help">Fjerner beskeden og servicedatoen for alle brugere. Dit firmanavn bevares.</p>
            </form>
        <?php endif; ?>
    </section>
</div>
