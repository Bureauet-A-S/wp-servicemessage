<?php
/** Administration, service card and per-login dismissal. */
defined( 'ABSPATH' ) || exit;

final class WPSM_Admin {
    private $service;
    private $updater;

    public function __construct( WPSM_Service_Message $service, WPSM_GitHub_Updater $updater ) {
        $this->service = $service;
        $this->updater = $updater;
    }

    public function register() {
        add_action( 'admin_menu', array( $this, 'menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
        add_action( 'admin_notices', array( $this, 'notice' ) );
        add_action( 'admin_notices', array( $this, 'version_mismatch_notice' ) );
        add_action( 'admin_notices', array( $this, 'legacy_plugin_notice' ) );
        add_action( 'wp_ajax_wpsm_dismiss', array( $this, 'dismiss' ) );
        add_action( 'admin_post_wpsm_save_service', array( $this, 'save_service' ) );
        add_action( 'admin_post_wpsm_delete_service', array( $this, 'delete_service' ) );
        add_filter( 'plugin_action_links_' . plugin_basename( WPSM_FILE ), array( $this, 'plugin_links' ) );
    }

    public function menu() {
        add_options_page( __( 'WP Service Message', 'wp-servicemessage' ), __( 'WP Service Message', 'wp-servicemessage' ), 'manage_options', 'wp-servicemessage', array( $this, 'settings' ) );
    }

    public function plugin_links( $links ) {
        array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=wp-servicemessage' ) ) . '">' . esc_html__( 'Indstillinger', 'wp-servicemessage' ) . '</a>' );
        return $links;
    }

    public function assets( $hook ) {
        if ( is_network_admin() || ( 'settings_page_wp-servicemessage' !== $hook && ! $this->service->is_visible() ) ) {
            return;
        }
        wp_enqueue_style( 'wpsm-admin', plugins_url( 'assets/admin.css', WPSM_FILE ), array(), WPSM_VERSION );
        wp_enqueue_script( 'wpsm-admin', plugins_url( 'assets/admin.js', WPSM_FILE ), array(), WPSM_VERSION, true );
        wp_localize_script( 'wpsm-admin', 'wpsmAdmin', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'wpsm_dismiss' ),
            'error'   => __( 'Beskeden kunne ikke lukkes. Prøv igen.', 'wp-servicemessage' ),
        ) );
    }

    public function notice() {
        $screen = get_current_screen();
        if ( is_network_admin() || ( $screen && 'settings_page_wp-servicemessage' === $screen->id ) || ! $this->service->show_notice() ) {
            return;
        }
        echo '<div class="notice wpsm-notice">';
        $this->card( $this->service->record(), true );
        echo '</div>';
    }

    public function version_mismatch_notice() {
        if ( is_network_admin() || ! current_user_can( 'update_plugins' ) ) {
            return;
        }
        $file_version = $this->updater->installed_version();
        if ( '' === $file_version || ! version_compare( $file_version, WPSM_VERSION, '!=' ) ) {
            return;
        }
        echo '<div class="notice notice-warning"><p>' . sprintf(
            esc_html__( 'WP Service Message: plugin-filerne er version %1$s, men den kørende PHP-kode er version %2$s. Genindlæs PHP/OPcache, så den nye version bliver aktiv.', 'wp-servicemessage' ),
            esc_html( $file_version ),
            esc_html( WPSM_VERSION )
        ) . '</p></div>';
    }

    public function legacy_plugin_notice() {
        if ( is_network_admin() || ! current_user_can( 'activate_plugins' ) ) {
            return;
        }
        if ( ! function_exists( 'is_plugin_active' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        $legacy = 'wp-message/wp-message.php';
        $active = is_plugin_active( $legacy );
        $exists = file_exists( WP_PLUGIN_DIR . '/' . $legacy );
        if ( ! $active && ! $exists ) {
            return;
        }
        echo '<div class="notice notice-warning"><p>';
        if ( $active ) {
            echo esc_html__( 'Det gamle Servicebesked-plugin (wp-message) er stadig aktivt. Deaktivér og slet det, så kun WP Service Message er aktiv.', 'wp-servicemessage' );
            $url = wp_nonce_url( admin_url( 'plugins.php?action=deactivate&plugin=' . rawurlencode( $legacy ) ), 'deactivate-plugin_' . $legacy );
            echo ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Deaktivér gammelt plugin', 'wp-servicemessage' ) . '</a>';
        } else {
            echo esc_html__( 'Den gamle wp-message-mappe ligger stadig i plugins-mappen. Den kan slettes, da indstillingerne er overført til WP Service Message.', 'wp-servicemessage' );
            echo ' <a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">' . esc_html__( 'Gå til Plugins', 'wp-servicemessage' ) . '</a>';
        }
        echo '</p></div>';
    }

    public function card( $record, $dismissible = false ) {
        $timestamp = strtotime( $record['serviced_at'] );
        require __DIR__ . '/../views/service-card.php';
    }

    public function dismiss() {
        check_ajax_referer( 'wpsm_dismiss', 'nonce' );
        if ( ! current_user_can( 'read' ) ) {
            wp_send_json_error( array( 'message' => __( 'Du skal være logget ind.', 'wp-servicemessage' ) ), 403 );
        }
        $record = $this->service->record();
        $id = isset( $_POST['record'] ) && is_string( $_POST['record'] ) ? sanitize_text_field( wp_unslash( $_POST['record'] ) ) : '';
        if ( empty( $record['id'] ) || $record['id'] !== $id ) {
            wp_send_json_error( array( 'message' => __( 'Der er en nyere servicebesked. Genindlæs siden.', 'wp-servicemessage' ) ), 409 );
        }
        $token = $this->service->dismissal_token( $record );
        $key = $this->service->dismissal_meta_key();
        $tokens = get_user_meta( get_current_user_id(), $key, true );
        $tokens = is_array( $tokens ) ? $tokens : array();
        $tokens = array_values( array_unique( array_merge( $tokens, array( $token ) ) ) );
        $tokens = array_slice( $tokens, -20 );
        $saved = update_user_meta( get_current_user_id(), $key, $tokens );
        if ( ! $saved && get_user_meta( get_current_user_id(), $key, true ) !== $tokens ) {
            wp_send_json_error( array( 'message' => __( 'Beskeden kunne ikke lukkes. Prøv igen.', 'wp-servicemessage' ) ), 500 );
        }
        wp_send_json_success();
    }

    public function settings() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $record = $this->service->record();
        $has_record = ! empty( $record['id'] );
        $defaults = $this->service->defaults();
        $preview = $has_record ? $record : array(
            'id' => 'preview',
            'title' => $defaults['title'],
            'message' => $defaults['message'],
            'serviced_at' => gmdate( 'Y-m-d\TH:i:s\Z' ),
        );
        require __DIR__ . '/../views/settings.php';
    }

    private function guard( $action ) {
        if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
            wp_die( esc_html__( 'Brug formularen til denne handling.', 'wp-servicemessage' ), '', array( 'response' => 405 ) );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Du har ikke adgang til denne indstilling.', 'wp-servicemessage' ), '', array( 'response' => 403 ) );
        }
        check_admin_referer( $action );
    }

    private function posted_text( $name ) {
        return isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? wp_unslash( $_POST[ $name ] ) : '';
    }

    private function fail( $message ) {
        wp_die( esc_html( $message ), esc_html__( 'Kunne ikke gemme', 'wp-servicemessage' ), array( 'response' => 400, 'back_link' => true ) );
    }

    private function redirect( $status ) {
        wp_safe_redirect( add_query_arg( array( 'page' => 'wp-servicemessage', 'wpsm_status' => $status ), admin_url( 'options-general.php' ) ) );
        exit;
    }

    public function save_service() {
        $this->guard( 'wpsm_save_service' );
        $params = array(
            'title' => $this->posted_text( 'wpsm_title' ),
            'message' => $this->posted_text( 'wpsm_message' ),
            'visible' => isset( $_POST['wpsm_visible'] ),
        );
        $local_date = $this->posted_text( 'wpsm_date' );
        if ( '' !== $local_date ) {
            $date = DateTimeImmutable::createFromFormat( '!Y-m-d', $local_date, wp_timezone() );
            if ( ! $date || $date->format( 'Y-m-d' ) !== $local_date ) {
                $this->fail( __( 'Vælg en gyldig servicedato.', 'wp-servicemessage' ) );
            }
            $today = wp_date( 'Y-m-d' );
            if ( $local_date > $today ) {
                $this->fail( __( 'Servicedatoen må ikke ligge i fremtiden.', 'wp-servicemessage' ) );
            }
            $record = $this->service->record();
            if ( ! empty( $record['serviced_at'] ) && wp_date( 'Y-m-d', strtotime( $record['serviced_at'] ) ) === $local_date ) {
                // Editing the text must not change an existing precise timestamp.
                $params['serviced_at'] = $record['serviced_at'];
            } elseif ( $local_date !== $today ) {
                // Historical date-only entries use the start of that local day.
                $params['serviced_at'] = $date->format( 'Y-m-d\TH:i:sP' );
            }
            // New entries for today (or an empty date field) use the current time.
        }
        $brand = sanitize_text_field( $this->posted_text( 'wpsm_brand' ) );
        $brand_length = function_exists( 'mb_strlen' ) ? mb_strlen( $brand, 'UTF-8' ) : strlen( $brand );
        if ( $brand_length > 80 ) {
            $this->fail( __( 'Navnet er for langt. Brug højst 80 tegn.', 'wp-servicemessage' ) );
        }
        $result = $this->service->save_record( $params );
        if ( is_wp_error( $result ) ) {
            $this->fail( $result->get_error_message() );
        }
        update_option( WPSM_Service_Message::BRAND_OPTION, $brand, false );
        $this->redirect( 'saved' );
    }

    public function delete_service() {
        $this->guard( 'wpsm_delete_service' );
        $result = $this->service->delete_record( $this->posted_text( 'wpsm_record_id' ) );
        if ( is_wp_error( $result ) ) {
            wp_die( esc_html( $result->get_error_message() ), esc_html__( 'Kunne ikke slette', 'wp-servicemessage' ), array( 'response' => $result->get_error_data()['status'], 'back_link' => true ) );
        }
        $this->redirect( 'deleted' );
    }
}
