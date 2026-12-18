<?php defined( 'ABSPATH' ) || exit; ?>
<section class="wpm-card" aria-label="<?php esc_attr_e( 'Seneste service på din hjemmeside', 'wp-message' ); ?>" data-record="<?php echo esc_attr( $record['id'] ); ?>">
    <div class="wpm-card-mark" aria-hidden="true">
        <svg width="27" height="27" viewBox="0 0 24 24" fill="none"><path d="m12 2 8 4v6c0 5-8 10-8 10S4 17 4 12V6l8-4Z" stroke="currentColor" stroke-width="1.5"/><path d="m8.5 11.8 2.4 2.4 4.6-4.8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </div>
    <div class="wpm-card-content">
        <div class="wpm-eyebrow"><span class="wpm-dot" aria-hidden="true"></span><?php esc_html_e( 'SERVICE GENNEMFØRT', 'wp-message' ); ?></div>
        <h2><?php echo esc_html( $record['title'] ); ?></h2>
        <?php if ( '' !== $record['message'] ) : ?>
            <p class="wpm-message"><?php echo esc_html( $record['message'] ); ?></p>
        <?php endif; ?>
        <div class="wpm-card-footer">
            <span><?php esc_html_e( 'Udført af', 'wp-message' ); ?> <strong><?php echo esc_html( $this->service->brand() ); ?></strong></span>
            <span class="wpm-card-divider" aria-hidden="true">/</span>
            <span><?php esc_html_e( 'Seneste service', 'wp-message' ); ?> <time datetime="<?php echo esc_attr( $record['serviced_at'] ); ?>"><?php echo esc_html( wp_date( get_option( 'date_format' ), $timestamp ) ); ?></time></span>
        </div>
        <?php if ( $dismissible ) : ?><p class="wpm-card-error" role="status" aria-live="polite" hidden></p><?php endif; ?>
    </div>
    <?php if ( $dismissible ) : ?>
        <button type="button" class="wpm-dismiss" aria-label="<?php esc_attr_e( 'Luk servicebeskeden indtil næste login', 'wp-message' ); ?>" title="<?php esc_attr_e( 'Luk indtil næste login', 'wp-message' ); ?>"><svg width="18" height="18" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 5 10 10M15 5 5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg></button>
    <?php endif; ?>
</section>
