<?php
/** Service storage, authentication and the REST API. */
defined( 'ABSPATH' ) || exit;

final class WPSM_Service_Message {
    const RECORD_OPTION = 'wpsm_service_record';
    const KEY_OPTION = 'wpsm_service_key_hash';
    const BRAND_OPTION = 'wpsm_service_brand';
    const DEFAULTS_OPTION = 'wpsm_service_defaults';

    public function register() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    /** Move settings from the former wp-message option keys once. */
    public static function maybe_migrate() {
        if ( '1' === get_option( 'wpsm_storage_version' ) ) {
            return;
        }
        $options = array(
            'wpm_service_record'  => self::RECORD_OPTION,
            'wpm_service_key_hash' => self::KEY_OPTION,
            'wpm_service_brand'   => self::BRAND_OPTION,
            'wpm_service_defaults' => self::DEFAULTS_OPTION,
            'wpm_github_repo'     => 'wpsm_github_repo',
            'wpm_github_token'    => 'wpsm_github_token',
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
        delete_site_transient( 'wpm_github_release' );
        update_option( 'wpsm_storage_version', '1' );
    }

    public function record() {
        $record = get_option( self::RECORD_OPTION, array() );
        return is_array( $record ) ? $record : array();
    }

    public function brand() {
        return get_option( self::BRAND_OPTION, '' ) ?: 'PNT';
    }

    public function defaults() {
        $built_in = array(
            'title' => __( 'Hjemmesiden har fået service', 'wp-servicemessage' ),
            'message' => __( 'Jeg har udført service på din hjemmeside. Kontakt os gerne, hvis du har spørgsmål.', 'wp-servicemessage' ),
        );
        $saved = get_option( self::DEFAULTS_OPTION, array() );
        $defaults = is_array( $saved ) ? array_merge( $built_in, $saved ) : $built_in;
        // Refresh the former bundled wording if it was saved unchanged.
        // Custom text, including an explicitly empty message, stays untouched.
        if ( 'Din hjemmeside har fået service' === $defaults['title'] ) {
            $defaults['title'] = $built_in['title'];
        }
        if ( in_array( $defaults['message'], array(
            'Der er udført service på din hjemmeside. Tak, fordi vi må passe på den.',
            'Jeg har udført service på din hjemmeside. Kontakt mig gerne, hvis du har spørgsmål.',
        ), true ) ) {
            $defaults['message'] = $built_in['message'];
        }
        return $defaults;
    }

    public function save_defaults( $title, $message ) {
        if ( ! is_string( $title ) || ! is_string( $message ) || $this->length( $title ) > 160 || $this->length( $message ) > 4000 ) {
            return $this->invalid( __( 'Standardoverskriften må højst være 160 tegn og standardbeskeden højst 4.000 tegn.', 'wp-servicemessage' ) );
        }
        $title = sanitize_text_field( $title );
        if ( '' === $title ) {
            return $this->invalid( __( 'Skriv en overskrift til standardbeskeden.', 'wp-servicemessage' ) );
        }
        $defaults = array( 'title' => $title, 'message' => sanitize_textarea_field( $message ) );
        if ( ! update_option( self::DEFAULTS_OPTION, $defaults, false ) && get_option( self::DEFAULTS_OPTION ) !== $defaults ) {
            return new WP_Error( 'wpsm_save_failed', __( 'Standardbeskeden kunne ikke gemmes. Prøv igen.', 'wp-servicemessage' ), array( 'status' => 500 ) );
        }
        return $defaults;
    }

    public function delete_record( $expected_id ) {
        global $wpdb;
        $record = $this->record();
        if ( empty( $expected_id ) || empty( $record['id'] ) || $record['id'] !== $expected_id ) {
            return new WP_Error( 'wpsm_service_changed', __( 'Servicebeskeden er ændret eller allerede slettet. Genindlæs siden.', 'wp-servicemessage' ), array( 'status' => 409 ) );
        }
        // Compare the entire stored value in the DELETE, so a concurrent API update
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

    public function has_config_key() {
        return defined( 'WPSM_SERVICE_KEY' ) || defined( 'WPM_SERVICE_KEY' );
    }

    public function key_hash() {
        foreach ( array( 'WPSM_SERVICE_KEY', 'WPM_SERVICE_KEY' ) as $constant ) {
            if ( defined( $constant ) ) {
                $key = constant( $constant );
                // A defined but invalid constant disables authentication; never fall back.
                return is_string( $key ) && $this->valid_key( $key ) ? hash( 'sha256', $key ) : '';
            }
        }
        return (string) get_option( self::KEY_OPTION, '' );
    }

    public function valid_key( $key ) {
        return is_string( $key ) && (bool) preg_match( '/\A[\x21-\x7E]{32,256}\z/', $key );
    }

    public function register_routes() {
        // Keep the former namespace working for existing integrations.
        foreach ( array( 'wp-servicemessage/v1', 'wp-message/v1' ) as $namespace ) {
            register_rest_route( $namespace, '/service', array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'receive' ),
                'permission_callback' => array( $this, 'authorize' ),
            ) );
        }
    }

    public function authorize( $request ) {
        if ( ! is_ssl() && 'local' !== wp_get_environment_type() ) {
            return new WP_Error( 'wpsm_https_required', __( 'Brug HTTPS til service-endpointet.', 'wp-servicemessage' ), array( 'status' => 403 ) );
        }
        $expected = $this->key_hash();
        $provided = $request->get_header( 'x-wp-service-message-key' );
        if ( ! is_string( $provided ) || '' === $provided ) {
            $provided = $request->get_header( 'x-wp-message-key' );
        }
        if ( '' === $expected || ! $this->valid_key( $provided ) || ! hash_equals( $expected, hash( 'sha256', $provided ) ) ) {
            return new WP_Error( 'wpsm_unauthorized', __( 'Manglende eller forkert servicenøgle.', 'wp-servicemessage' ), array( 'status' => 401 ) );
        }
        return true;
    }

    public function receive( $request ) {
        if ( strlen( $request->get_body() ) > 16384 ) {
            return new WP_Error( 'wpsm_too_large', __( 'Beskeden er for stor. Maksimum er 16 KB.', 'wp-servicemessage' ), array( 'status' => 413 ) );
        }
        if ( ! $request->is_json_content_type() ) {
            return new WP_Error( 'wpsm_json_required', __( 'Send et JSON-objekt med Content-Type: application/json.', 'wp-servicemessage' ), array( 'status' => 415 ) );
        }
        $params = $request->get_json_params();
        $object = json_decode( $request->get_body() );
        if ( is_wp_error( $params ) || ! is_object( $object ) || ! is_array( $params ) ) {
            return new WP_Error( 'wpsm_invalid_json', __( 'Send et gyldigt JSON-objekt, fx {}.', 'wp-servicemessage' ), array( 'status' => 400 ) );
        }
        $result = $this->publish( $params );
        if ( is_wp_error( $result ) ) {
            return $result;
        }
        $response = new WP_REST_Response( array( 'success' => true, 'service' => $result ), 200 );
        $response->header( 'Cache-Control', 'no-store' );
        return $response;
    }

    public function publish( array $params ) {
        $unknown = array_diff( array_keys( $params ), array( 'title', 'message', 'serviced_at', 'visible' ) );
        if ( $unknown ) {
            return $this->invalid( __( 'Ukendte felter. Tilladte felter: title, message, serviced_at, visible.', 'wp-servicemessage' ) );
        }
        foreach ( array( 'title' => 160, 'message' => 4000, 'serviced_at' => 40 ) as $field => $limit ) {
            if ( array_key_exists( $field, $params ) && ( ! is_string( $params[ $field ] ) || $this->length( $params[ $field ] ) > $limit ) ) {
                return $this->invalid( sprintf( __( '%1$s skal være tekst på højst %2$d tegn.', 'wp-servicemessage' ), $field, $limit ) );
            }
        }
        if ( array_key_exists( 'visible', $params ) && ! is_bool( $params['visible'] ) ) {
            return $this->invalid( __( 'visible skal være true eller false.', 'wp-servicemessage' ) );
        }
        $timestamp = time();
        if ( array_key_exists( 'serviced_at', $params ) ) {
            $date = $params['serviced_at'];
            if ( ! preg_match( '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})\z/', $date ) ) {
                return $this->invalid( __( 'serviced_at skal være en ISO 8601-dato med tidszone, fx 2026-09-21T14:30:00+02:00.', 'wp-servicemessage' ) );
            }
            $parsed = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i:sP', $date );
            $errors = DateTimeImmutable::getLastErrors();
            if ( ! $parsed || ( $errors && ( $errors['warning_count'] || $errors['error_count'] ) ) || $parsed->format( 'Y-m-d\TH:i:sP' ) !== str_replace( 'Z', '+00:00', $date ) ) {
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
