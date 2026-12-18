<?php
/** Automatic updates from a public or private GitHub repository. */
defined( 'ABSPATH' ) || exit;

final class WPSM_GitHub_Updater {
    const DEFAULT_REPO = 'Bureauet-A-S/wp-servicemessage';
    const REPO_OPTION = 'wpsm_github_repo';
    const TOKEN_OPTION = 'wpsm_github_token';
    const CACHE_KEY = 'wpsm_github_release';
    const CACHE_TTL = 21600; // 6 hours.

    private $plugin;
    private $folder;
    private $slug;

    public function __construct() {
        $this->plugin = plugin_basename( WPSM_FILE );
        $folder = dirname( $this->plugin );
        $this->folder = ( '.' === $folder || '' === $folder ) ? basename( dirname( WPSM_FILE ) ) : $folder;
        $this->slug = basename( WPSM_FILE, '.php' );
    }

    public function register() {
        add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_update' ) );
        add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
        add_filter( 'upgrader_source_selection', array( $this, 'fix_source_dir' ), 20, 4 );
        add_filter( 'upgrader_pre_download', array( $this, 'download_package' ), 20, 3 );
        add_action( 'admin_init', array( $this, 'clean_stale_update' ), 20 );
        add_action( 'load-plugins.php', array( $this, 'clean_stale_update' ), 20 );
        add_action( 'load-update-core.php', array( $this, 'clean_stale_update' ), 20 );
    }

    /** Remove an update entry that is not newer than the installed plugin file. */
    public function clean_stale_update() {
        if ( ! current_user_can( 'update_plugins' ) ) {
            return;
        }
        $transient = get_site_transient( 'update_plugins' );
        if ( ! is_object( $transient ) || empty( $transient->response ) || ! is_array( $transient->response ) ) {
            return;
        }
        if ( empty( $transient->response[ $this->plugin ] ) ) {
            return;
        }
        $item = $transient->response[ $this->plugin ];
        $version = is_object( $item ) && ! empty( $item->new_version ) ? (string) $item->new_version : '';
        if ( '' !== $version && version_compare( $version, $this->installed_version(), '<=' ) ) {
            unset( $transient->response[ $this->plugin ] );
            set_site_transient( 'update_plugins', $transient );
        }
    }

    public function repo() {
        foreach ( array( 'WPSM_GITHUB_REPO', 'WPM_GITHUB_REPO' ) as $constant ) {
            if ( defined( $constant ) ) {
                $repo = constant( $constant );
                return is_string( $repo ) ? trim( $repo ) : '';
            }
        }
        $saved = trim( (string) get_option( self::REPO_OPTION, '' ) );
        return '' !== $saved ? $saved : self::DEFAULT_REPO;
    }

    public function token() {
        foreach ( array( 'WPSM_GITHUB_TOKEN', 'WPM_GITHUB_TOKEN' ) as $constant ) {
            if ( defined( $constant ) ) {
                $token = constant( $constant );
                return is_string( $token ) ? trim( $token ) : '';
            }
        }
        return trim( (string) get_option( self::TOKEN_OPTION, '' ) );
    }

    public function last_checked() {
        $cached = get_site_transient( self::CACHE_KEY );
        if ( ! is_array( $cached ) || empty( $cached['checked_at'] ) || empty( $cached['repo'] ) || ! isset( $cached['token'], $cached['release'] ) ) {
            return 0;
        }
        $token = $this->token();
        $token_key = '' === $token ? '' : hash( 'sha256', $token );
        if ( $cached['repo'] !== $this->repo() || $cached['token'] !== $token_key ) {
            return 0;
        }
        return (int) $cached['checked_at'];
    }

    public function has_config_repo() {
        return defined( 'WPSM_GITHUB_REPO' ) || defined( 'WPM_GITHUB_REPO' );
    }

    public function has_config_token() {
        return defined( 'WPSM_GITHUB_TOKEN' ) || defined( 'WPM_GITHUB_TOKEN' );
    }

    public function valid_repo( $repo ) {
        return is_string( $repo ) && (bool) preg_match( '/\A[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+\z/', $repo );
    }

    public function valid_token( $token ) {
        return is_string( $token ) && (bool) preg_match( '/\A[\x21-\x7E]{20,512}\z/', $token );
    }

    public function latest_release( $force = false ) {
        $repo = $this->repo();
        if ( ! $this->valid_repo( $repo ) ) {
            return new WP_Error( 'wpsm_github_repo', __( 'Angiv et gyldigt GitHub-repo som brugernavn/reponavn.', 'wp-servicemessage' ) );
        }
        $token = $this->token();
        $token_key = '' === $token ? '' : hash( 'sha256', $token );
        if ( ! $force ) {
            $cached = get_site_transient( self::CACHE_KEY );
            if ( is_array( $cached ) && isset( $cached['repo'], $cached['token'], $cached['release'] )
                && $cached['repo'] === $repo && $cached['token'] === $token_key ) {
                return $cached['release'];
            }
        }
        if ( '' !== $token && ! $this->valid_token( $token ) ) {
            return new WP_Error( 'wpsm_github_token', __( 'GitHub-tokenet er ugyldigt. Brug et token uden mellemrum.', 'wp-servicemessage' ) );
        }
        $headers = array(
            'Accept'               => 'application/vnd.github+json',
            'User-Agent'           => 'wp-servicemessage/' . WPSM_VERSION,
            'X-GitHub-Api-Version' => '2022-11-28',
        );
        if ( '' !== $token ) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }
        $response = wp_remote_get( 'https://api.github.com/repos/' . $repo . '/releases/latest', array(
            'headers' => $headers,
            'timeout' => 10,
        ) );
        $result = $this->parse_release( $response );
        $ttl = is_wp_error( $result ) ? 15 * MINUTE_IN_SECONDS : self::CACHE_TTL;
        set_site_transient( self::CACHE_KEY, array(
            'repo'       => $repo,
            'token'      => $token_key,
            'release'    => $result,
            'checked_at' => time(),
        ), $ttl );
        return $result;
    }

    private function parse_release( $response ) {
        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'wpsm_github_http', sprintf( __( 'Kunne ikke kontakte GitHub: %s', 'wp-servicemessage' ), $response->get_error_message() ) );
        }
        $code = (int) wp_remote_retrieve_response_code( $response );
        if ( 200 !== $code ) {
            if ( 404 === $code ) {
                return new WP_Error( 'wpsm_github_not_found', __( 'Repoet eller en offentlig release blev ikke fundet. Tjek repo-navnet, og at der findes en release. Private repo kræver et gyldigt token med Contents: Read.', 'wp-servicemessage' ) );
            }
            if ( 401 === $code ) {
                return new WP_Error( 'wpsm_github_unauthorized', __( 'GitHub afviste tokenet. Tjek at det er gyldigt og ikke udløbet.', 'wp-servicemessage' ) );
            }
            if ( 403 === $code ) {
                return new WP_Error( 'wpsm_github_forbidden', __( 'GitHub gav ikke adgang. Tjek tokenets rettigheder (Contents: Read), eller om API-grænsen er nået.', 'wp-servicemessage' ) );
            }
            return new WP_Error( 'wpsm_github_status', sprintf( __( 'GitHub svarede med HTTP %d.', 'wp-servicemessage' ), $code ) );
        }
        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! is_array( $data ) || empty( $data['tag_name'] ) || ! is_string( $data['tag_name'] ) ) {
            return new WP_Error( 'wpsm_github_data', __( 'GitHub returnerede et uventet svar.', 'wp-servicemessage' ) );
        }
        if ( ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) ) {
            return new WP_Error( 'wpsm_github_prerelease', __( 'Den seneste release er en kladde eller prerelease.', 'wp-servicemessage' ) );
        }
        $tag = trim( $data['tag_name'] );
        $version = ltrim( $tag, 'vV' );
        if ( '' === $version || ! preg_match( '/\A[0-9]+(?:\.[0-9]+)*(?:[-+][0-9A-Za-z.-]+)?\z/', $version ) ) {
            return new WP_Error( 'wpsm_github_version', __( 'Release-tagget ser ikke ud som en version, fx v1.2.0.', 'wp-servicemessage' ) );
        }
        $package = '';
        $sha256 = '';
        if ( ! empty( $data['assets'] ) && is_array( $data['assets'] ) ) {
            $fallback = '';
            $fallback_sha256 = '';
            foreach ( $data['assets'] as $asset ) {
                if ( ! is_array( $asset ) || empty( $asset['name'] ) || empty( $asset['url'] ) || ! is_string( $asset['name'] ) ) {
                    continue;
                }
                $name = strtolower( $asset['name'] );
                if ( '.zip' !== substr( $name, -4 ) ) {
                    continue;
                }
                $url = $this->safe_github_url( $asset['url'] );
                if ( '' === $url ) {
                    continue;
                }
                $digest = $this->asset_digest( $asset );
                if ( strtolower( $this->slug . '.zip' ) === $name || strtolower( $this->folder . '.zip' ) === $name ) {
                    $package = $url;
                    $sha256 = $digest;
                    break;
                }
                if ( '' === $fallback ) {
                    $fallback = $url;
                    $fallback_sha256 = $digest;
                }
            }
            if ( '' === $package ) {
                $package = $fallback;
                $sha256 = $fallback_sha256;
            }
        }
        if ( '' === $package && ! empty( $data['zipball_url'] ) ) {
            $package = $this->safe_github_url( $data['zipball_url'] );
        }
        if ( '' === $package ) {
            return new WP_Error( 'wpsm_github_package', __( 'Releasen mangler en zip-fil. Vedhæft wp-servicemessage.zip til releasen.', 'wp-servicemessage' ) );
        }
        return array(
            'version'      => $version,
            'tag'          => $tag,
            'package'      => $package,
            'sha256'       => $sha256,
            'html_url'     => isset( $data['html_url'] ) && is_string( $data['html_url'] ) ? $data['html_url'] : '',
            'notes'        => isset( $data['body'] ) && is_string( $data['body'] ) ? $data['body'] : '',
            'published_at' => isset( $data['published_at'] ) && is_string( $data['published_at'] ) ? $data['published_at'] : '',
        );
    }

    private function asset_digest( $asset ) {
        if ( ! isset( $asset['digest'] ) || ! is_string( $asset['digest'] ) ) {
            return '';
        }
        if ( preg_match( '/\Asha256:([a-fA-F0-9]{64})\z/', trim( $asset['digest'] ), $match ) ) {
            return strtolower( $match[1] );
        }
        return '';
    }

    public function check_for_update( $transient ) {
        if ( ! is_object( $transient ) ) {
            return $transient;
        }
        if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
            $transient->response = array();
        }
        if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
            $transient->no_update = array();
        }
        // Never keep an outdated update entry from an earlier check.
        unset( $transient->response[ $this->plugin ] );
        if ( '' === $this->repo() ) {
            return $transient;
        }
        if ( self::DEFAULT_REPO === $this->repo() && '' === $this->token() ) {
            return $transient;
        }
        $force = isset( $_GET['force-check'] ) && current_user_can( 'update_plugins' );
        $release = $this->latest_release( $force );
        if ( is_wp_error( $release ) ) {
            return $transient;
        }
        if ( version_compare( $release['version'], $this->installed_version(), '<=' ) ) {
            return $transient;
        }
        $transient->response[ $this->plugin ] = (object) array(
            'slug'         => $this->folder,
            'plugin'       => $this->plugin,
            'new_version'  => $release['version'],
            'url'          => $release['html_url'],
            'package'      => $release['package'],
            'requires'     => WPSM_REQUIRES_WP,
            'tested'       => WPSM_TESTED_WP,
            'requires_php' => WPSM_REQUIRES_PHP,
        );
        unset( $transient->no_update[ $this->plugin ] );
        return $transient;
    }

    public function installed_version() {
        // Read the plugin header from disk so a stale PHP OPcache cannot trigger
        // the same update again after the files have been replaced.
        $file = WP_PLUGIN_DIR . '/' . $this->plugin;
        if ( is_readable( $file ) ) {
            $data = get_file_data( $file, array( 'Version' => 'Version' ) );
            if ( ! empty( $data['Version'] ) && is_string( $data['Version'] ) ) {
                return $data['Version'];
            }
        }
        return WPSM_VERSION;
    }

    private function asset_url( $file ) {
        return plugins_url( 'assets/' . $file, WPSM_FILE );
    }

    /** Convert plain release notes or readme changelog bullets to safe HTML. */
    public function format_notes( $notes ) {
        $notes = trim( str_replace( array( "\r\n", "\r" ), "\n", (string) $notes ) );
        if ( '' === $notes ) {
            return '<p>' . esc_html__( 'Ingen ændringer registreret til denne version.', 'wp-servicemessage' ) . '</p>';
        }
        $html = '';
        $in_list = false;
        foreach ( explode( "\n", $notes ) as $line ) {
            $line = trim( $line );
            if ( '' === $line ) {
                if ( $in_list ) {
                    $html .= '</ul>';
                    $in_list = false;
                }
                continue;
            }
            if ( preg_match( '/\A[*-]\s+(.+)\z/', $line, $match ) ) {
                if ( ! $in_list ) {
                    $html .= '<ul>';
                    $in_list = true;
                }
                $html .= '<li>' . $this->format_inline_note( $match[1] ) . '</li>';
                continue;
            }
            if ( $in_list ) {
                $html .= '</ul>';
                $in_list = false;
            }
            if ( preg_match( '/\A=+\s*(.+?)\s*=+\z/', $line, $match ) ) {
                $html .= '<h3>' . esc_html__( 'Version', 'wp-servicemessage' ) . ' ' . esc_html( $match[1] ) . '</h3>';
                continue;
            }
            $html .= '<p>' . $this->format_inline_note( $line ) . '</p>';
        }
        if ( $in_list ) {
            $html .= '</ul>';
        }
        return $html;
    }

    private function format_inline_note( $text ) {
        $text = esc_html( $text );
        $text = preg_replace( '/`([^`]+)`/', '<code>$1</code>', $text );
        return preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text );
    }

    public function plugin_info( $result, $action, $args ) {
        if ( 'plugin_information' !== $action || ! is_object( $args ) || empty( $args->slug ) ) {
            return $result;
        }
        if ( $args->slug !== $this->folder && $args->slug !== $this->slug ) {
            return $result;
        }
        if ( '' === $this->repo() ) {
            return $result;
        }
        $release = $this->latest_release();
        if ( is_wp_error( $release ) ) {
            return $result;
        }
        $description = '<p><strong>' . esc_html__( 'WP Service Message', 'wp-servicemessage' ) . '</strong> ' . esc_html__( 'giver dine kunder et personligt servicekort efter login med en valgfri tekst, dato og dit firmanavn. Kortet kan lukkes indtil næste login.', 'wp-servicemessage' ) . '</p>';
        $description .= '<ul>';
        $description .= '<li>' . esc_html__( 'Ét samlet servicekort i WordPress-administrationen', 'wp-servicemessage' ) . '</li>';
        $description .= '<li>' . esc_html__( 'Nøglebeskyttet REST-endpoint til automatisering og eksterne kald', 'wp-servicemessage' ) . '</li>';
        $description .= '<li>' . esc_html__( 'Automatiske opdateringer fra GitHub Releases', 'wp-servicemessage' ) . '</li>';
        $description .= '<li>' . esc_html__( 'Dansk brugerflade og indstillinger under Indstillinger → WP Service Message', 'wp-servicemessage' ) . '</li>';
        $description .= '</ul>';
        return (object) array(
            'name'              => __( 'WP Service Message', 'wp-servicemessage' ),
            'slug'              => $this->folder,
            'version'           => $release['version'],
            'author'            => '<a href="https://bureauet.dk/">Per Nielsen Tikær</a>',
            'homepage'          => 'https://bureauet.dk/',
            'download_link'     => $release['package'],
            'short_description' => __( 'Personlig servicebesked i WordPress-administrationen.', 'wp-servicemessage' ),
            'requires'          => WPSM_REQUIRES_WP,
            'tested'            => WPSM_TESTED_WP,
            'requires_php'      => WPSM_REQUIRES_PHP,
            'last_updated'      => $release['published_at'],
            'external'          => true,
            'banners'           => array(
                'low'  => $this->asset_url( 'banner.svg' ),
                'high' => $this->asset_url( 'banner.svg' ),
            ),
            'icons'             => array(
                '1x' => $this->asset_url( 'icon.svg' ),
                '2x' => $this->asset_url( 'icon.svg' ),
            ),
            'sections'          => array(
                'description' => $description,
                'changelog'   => $this->format_notes( $release['notes'] ),
            ),
        );
    }

    public function fix_source_dir( $source, $remote_source, $upgrader = null, $hook_extra = array() ) {
        $is_ours = ( ! empty( $hook_extra['plugin'] ) && $hook_extra['plugin'] === $this->plugin )
            || ( ! empty( $hook_extra['plugins'] ) && is_array( $hook_extra['plugins'] ) && in_array( $this->plugin, $hook_extra['plugins'], true ) );
        if ( ! $is_ours ) {
            return $source;
        }
        if ( '' === $this->folder || '.' === $this->folder ) {
            return $source;
        }
        $source = untrailingslashit( $source );
        if ( basename( $source ) === $this->folder ) {
            return trailingslashit( $source );
        }
        global $wp_filesystem;
        if ( ! $wp_filesystem ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }
        $desired = trailingslashit( dirname( $source ) ) . $this->folder;
        if ( $wp_filesystem && $wp_filesystem->exists( $desired ) ) {
            $wp_filesystem->delete( $desired, true );
        }
        if ( ! $wp_filesystem || ! $wp_filesystem->move( $source, $desired, true ) ) {
            return new WP_Error( 'wpsm_rename_failed', __( 'Opdateringen kunne ikke pakkes ud i den rigtige plugin-mappe.', 'wp-servicemessage' ) );
        }
        return trailingslashit( $desired );
    }

    public function download_package( $reply, $package, $upgrader = null ) {
        if ( false !== $reply || ! is_string( $package ) || '' === $this->safe_github_url( $package ) ) {
            return $reply;
        }
        $url = $package;
        $token = $this->token();
        $send_auth = '' !== $token && $this->valid_token( $token );
        $response = null;
        $code = 0;
        $body = '';
        $redirects_left = 5;
        for ( $redirects = 0; $redirects <= 5; $redirects++ ) {
            $headers = array(
                'User-Agent' => 'wp-servicemessage/' . WPSM_VERSION,
                'Accept'     => 'application/octet-stream',
            );
            if ( $send_auth ) {
                $headers['Authorization'] = 'Bearer ' . $token;
            }
            $response = wp_remote_get( $url, array(
                'headers'             => $headers,
                'timeout'             => 120,
                'redirection'         => 0,
                'limit_response_size' => 25 * 1024 * 1024,
            ) );
            if ( is_wp_error( $response ) ) {
                return new WP_Error( 'wpsm_download_failed', sprintf( __( 'Kunne ikke hente opdateringen fra GitHub: %s', 'wp-servicemessage' ), $response->get_error_message() ) );
            }
            $code = (int) wp_remote_retrieve_response_code( $response );
            if ( in_array( $code, array( 301, 302, 303, 307, 308 ), true ) ) {
                $location = wp_remote_retrieve_header( $response, 'location' );
                if ( is_array( $location ) ) {
                    $location = reset( $location );
                }
                if ( ! is_string( $location ) || '' === $location ) {
                    return new WP_Error( 'wpsm_download_redirect', __( 'GitHub returnerede en ugyldig omdirigering.', 'wp-servicemessage' ) );
                }
                $resolved = WP_Http::make_absolute_url( $location, $url );
                $parts = wp_parse_url( $resolved );
                if ( empty( $parts['scheme'] ) || 'https' !== $parts['scheme'] || empty( $parts['host'] ) || ! $this->is_github_host( $parts['host'] ) ) {
                    return new WP_Error( 'wpsm_download_redirect', __( 'GitHub omdirigerede til en ukendt adresse.', 'wp-servicemessage' ) );
                }
                $url = $resolved;
                // Signed redirect URLs on GitHub do not need (and should not receive) the token.
                $send_auth = false;
                $code = 0;
                $redirects_left--;
                continue;
            }
            $body = wp_remote_retrieve_body( $response );
            break;
        }
        if ( 0 === $code && $redirects_left < 0 ) {
            return new WP_Error( 'wpsm_download_redirect', __( 'GitHub sendte for mange omdirigeringer.', 'wp-servicemessage' ) );
        }
        if ( 200 !== $code ) {
            return new WP_Error( 'wpsm_download_status', sprintf( __( 'GitHub returnerede HTTP %d ved download af opdateringen.', 'wp-servicemessage' ), $code ) );
        }
        if ( ! is_string( $body ) || strlen( $body ) < 4 || 'PK' !== substr( $body, 0, 2 ) ) {
            return new WP_Error( 'wpsm_download_invalid', __( 'GitHub returnerede ikke en gyldig zip-fil.', 'wp-servicemessage' ) );
        }
        $release = $this->latest_release();
        if ( is_array( $release ) && ! empty( $release['sha256'] ) && isset( $release['package'] ) && $release['package'] === $package ) {
            if ( ! hash_equals( $release['sha256'], hash( 'sha256', $body ) ) ) {
                return new WP_Error( 'wpsm_checksum', __( 'Opdateringen blev afvist, fordi SHA-256-checksummen ikke stemte med GitHub-releasen.', 'wp-servicemessage' ) );
            }
        }
        $temp = wp_tempnam( 'wp-servicemessage-update.zip' );
        if ( ! $temp ) {
            return new WP_Error( 'wpsm_download_temp', __( 'Kunne ikke oprette en midlertidig fil til opdateringen.', 'wp-servicemessage' ) );
        }
        $written = file_put_contents( $temp, $body );
        if ( false === $written || $written !== strlen( $body ) ) {
            @unlink( $temp );
            return new WP_Error( 'wpsm_download_write', __( 'Kunne ikke gemme opdateringen midlertidigt.', 'wp-servicemessage' ) );
        }
        return $temp;
    }

    private function safe_github_url( $url ) {
        if ( ! is_string( $url ) || '' === $url ) {
            return '';
        }
        $parts = wp_parse_url( $url );
        if ( empty( $parts['scheme'] ) || 'https' !== $parts['scheme'] || empty( $parts['host'] ) || empty( $parts['path'] ) ) {
            return '';
        }
        if ( ! $this->is_github_host( $parts['host'] ) ) {
            return '';
        }
        $repo = $this->repo();
        if ( ! $this->valid_repo( $repo ) ) {
            return '';
        }
        // GitHub owner and repository names are case-insensitive.
        $path = strtolower( $parts['path'] );
        $repo = strtolower( $repo );
        if ( 'api.github.com' === $parts['host'] ) {
            $releases = '/repos/' . $repo . '/releases/';
            $zipball = '/repos/' . $repo . '/zipball/';
            if ( 0 !== strpos( $path, $releases ) && 0 !== strpos( $path, $zipball ) ) {
                return '';
            }
        } elseif ( 'github.com' === $parts['host'] ) {
            if ( 0 !== strpos( $path, '/' . $repo . '/releases/download/' ) ) {
                return '';
            }
        } else {
            return '';
        }
        return $url;
    }

    private function is_github_host( $host ) {
        return (bool) preg_match( '/(?:\A|\.)github(?:usercontent)?\.com\z/i', $host );
    }
}
