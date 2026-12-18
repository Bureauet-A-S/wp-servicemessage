<?php
/** Service storage and dismissal helpers. */
defined( 'ABSPATH' ) || exit;

final class WPSM_Service_Message {
    const RECORD_OPTION = 'wpsm_service_record';
    const BRAND_OPTION = 'wpsm_service_brand';

    /** Migrate former wp-message data and clean up options from removed features. */
    public static function maybe_migrate() {
        if ( '2' === (string) get_option( 'wpsm_storage_version', '' ) ) {
            return;
        }
        $options = array(
            'wpm_service_record' => self::RECORD_OPTION,
            'wpm_service_brand'  => self::BRAND_OPTION,
        );
        foreach ( $options as $old => $new ) {
            $legacy = get_option( $old, null );
            if ( null !== $legacy ) {
                if ( false === get_option( $new, false ) ) {
                    update_option( $new, $legacy, false );
                }
                delete_option( $old );
            }
        }
        foreach ( array(
            'wpm_service_key_hash',
            'wpm_service_defaults',
            'wpm_github_repo',
            'wpm_github_token',
            'wpsm_service_key_hash',
            'wpsm_service_defaults',
            'wpsm_github_repo',
            'wpsm_github_token',
        ) as $removed_option ) {
            delete_option( $removed_option );
        }
        delete_site_transient( 'wpm_github_release' );
        update_option( 'wpsm_storage_version', '2' );
    }

    public function record() {
        $record = get_option( self::RECORD_OPTION, array() );
        return is_array( $record ) ? $record : array();
    }

    public function brand() {
        return get_option( self::BRAND_OPTION, '' ) ?: 'PNT';
    }

    public function defaults() {
        return array(
            'title'   => __( 'Hjemmesiden har fået service', 'wp-servicemessage' ),
            'message' => __( 'Jeg har udført service på din hjemmeside. Kontakt os gerne, hvis du har spørgsmål.', 'wp-servicemessage' ),
        );
    }

    public function delete_record( $expected_id ) {
        global $wpdb;
        $record = $this->record();
        if ( empty( $expected_id ) || empty( $record['id'] ) || $record['id'] !== $expected_id ) {
            return new WP_Error( 'wpsm_service_changed', __( 'Servicebeskeden er ændret eller allerede slettet. Genindlæs siden.', 'wp-servicemessage' ), array( 'status' => 409 ) );
        }
        // Compare the entire stored value in the DELETE, so a concurrent update
        // cannot be removed by a form opened for an older service record.
        $deleted = $wpdb->delete( $wpdb->options, array(
            'option_name' => self::RECORD_OPTION,
            'option_value' => maybe_serialize( $record ),
        ), array( '%s', '%s' ) );
        wp_cache_delete( self::RECORD_OPTION, 'options' );
        wp_cache_delete( 'alloptions', 'options' );
        if ( false === $deleted ) {
            return new WP_Error( 'wpsm_delete_failed', __( 'Servicebeskeden kunne ikke slettes. Prøv igen.', 'wp-servicemessage' ), array( 'status' => 500 ) );
        }
        if ( 0 === $deleted ) {
            return new WP_Error( 'wpsm_service_changed', __( 'Servicebeskeden blev ændret. Genindlæs siden før du sletter.', 'wp-servicemessage' ), array( 'status' => 409 ) );
        }
        return true;
    }

    public function save_record( array $params ) {
        if ( isset( $params['title'] ) && ( ! is_string( $params['title'] ) || $this->length( $params['title'] ) > 160 ) ) {
            return $this->invalid( __( 'Overskriften må højst være 160 tegn.', 'wp-servicemessage' ) );
        }
        if ( isset( $params['message'] ) && ( ! is_string( $params['message'] ) || $this->length( $params['message'] ) > 4000 ) ) {
            return $this->invalid( __( 'Beskeden må højst være 4.000 tegn.', 'wp-servicemessage' ) );
        }
        if ( isset( $params['visible'] ) && ! is_bool( $params['visible'] ) ) {
            return $this->invalid( __( 'Synlighed skal være sand eller falsk.', 'wp-servicemessage' ) );
        }
        $timestamp = time();
        if ( isset( $params['serviced_at'] ) ) {
            $date = (string) $params['serviced_at'];
            $parsed = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i:sP', $date );
            $errors = DateTimeImmutable::getLastErrors();
            if ( ! preg_match( '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})\z/', $date )
                || ! $parsed || ( $errors && ( $errors['warning_count'] || $errors['error_count'] ) )
                || $parsed->format( 'Y-m-d\TH:i:sP' ) !== str_replace( 'Z', '+00:00', $date ) ) {
                return $this->invalid( __( 'Servicedatoen er ugyldig.', 'wp-servicemessage' ) );
            }
            $timestamp = $parsed->getTimestamp();
            if ( $timestamp <= 0 || $timestamp > time() + 300 ) {
                return $this->invalid( __( 'Servicedatoen skal være en faktisk dato i fortiden eller nu.', 'wp-servicemessage' ) );
            }
        }
        $title = isset( $params['title'] ) ? sanitize_text_field( $params['title'] ) : '';
        $defaults = $this->defaults();
        $record = array(
            'id'          => wp_generate_uuid4(),
            'title'       => $title ?: $defaults['title'],
            'message'     => isset( $params['message'] ) ? sanitize_textarea_field( $params['message'] ) : $defaults['message'],
            'serviced_at' => gmdate( 'Y-m-d\TH:i:s\Z', $timestamp ),
            'visible'     => isset( $params['visible'] ) ? $params['visible'] : true,
        );
        if ( ! update_option( self::RECORD_OPTION, $record, false ) ) {
            return new WP_Error( 'wpsm_save_failed', __( 'Servicebeskeden kunne ikke gemmes. Prøv igen.', 'wp-servicemessage' ), array( 'status' => 500 ) );
        }
        return $record;
    }

    private function length( $value ) {
        return function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : strlen( $value );
    }

    private function invalid( $message ) {
        return new WP_Error( 'wpsm_invalid_service', $message, array( 'status' => 400 ) );
    }

    public function dismissal_meta_key() {
        // Isolate dismissals on multisite without changing another site's state.
        return 'wpsm_dismissed_' . get_current_blog_id();
    }

    public function dismissal_token( $record ) {
        return hash_hmac( 'sha256', $record['id'] . '|' . wp_get_session_token(), wp_salt( 'auth' ) );
    }

    public function is_visible() {
        $record = $this->record();
        return current_user_can( 'read' ) && ! empty( $record['id'] ) && ! empty( $record['visible'] );
    }

    public function show_notice() {
        if ( ! $this->is_visible() ) {
            return false;
        }
        $tokens = get_user_meta( get_current_user_id(), $this->dismissal_meta_key(), true );
        return ! is_array( $tokens ) || ! in_array( $this->dismissal_token( $this->record() ), $tokens, true );
    }
}
