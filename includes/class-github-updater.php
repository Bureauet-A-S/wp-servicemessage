<?php
/** Automatic updates from a public or private GitHub repository. */
defined( 'ABSPATH' ) || exit;

final class WPM_GitHub_Updater {
    const REPO_OPTION = 'wpm_github_repo';
    const TOKEN_OPTION = 'wpm_github_token';
    const CACHE_KEY = 'wpm_github_release';
    const CACHE_TTL = 21600; // 6 hours.

    private $plugin;
    private $folder;
    private $slug;

    public function __construct() {
        $this->plugin = plugin_basename( WPM_FILE );
        $folder = dirname( $this->plugin );
        $this->folder = ( '.' === $folder || '' === $folder ) ? basename( dirname( WPM_FILE ) ) : $folder;
        $this->slug = basename( WPM_FILE, '.php' );
    }

    public function register() {
        add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_update' ) );
        add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
        add_filter( 'upgrader_source_selection', array( $this, 'fix_source_dir' ), 20, 4 );
        add_filter( 'upgrader_pre_download', array( $this, 'download_package' ), 20, 3 );
    }

    public function repo() {
        if ( defined( 'WPM_GITHUB_REPO' ) ) {
            return is_string( WPM_GITHUB_REPO ) ? trim( WPM_GITHUB_REPO ) : '';
        }
        return trim( (string) get_option( self::REPO_OPTION, '' ) );
    }

    public function token() {
        if ( defined( 'WPM_GITHUB_TOKEN' ) ) {
            return is_string( WPM_GITHUB_TOKEN ) ? trim( WPM_GITHUB_TOKEN ) : '';
        }
        return trim( (string) get_option( self::TOKEN_OPTION, '' ) );
    }

    public function has_config_repo() {
        return defined( 'WPM_GITHUB_REPO' );
    }

    public function has_config_token() {
        return defined( 'WPM_GITHUB_TOKEN' );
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
            return new WP_Error( 'wpm_github_repo', __( 'Angiv et gyldigt GitHub-repo som brugernavn/reponavn.', 'wp-message' ) );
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
            return new WP_Error( 'wpm_github_token', __( 'GitHub-tokenet er ugyldigt. Brug et token uden mellemrum.', 'wp-message' ) );
        }
        $headers = array(
            'Accept'               => 'application/vnd.github+json',
            'User-Agent'           => 'wp-message/' . WPM_VERSION,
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
            'repo'    => $repo,
            'token'   => $token_key,
            'release' => $result,
        ), $ttl );
        return $result;
    }

    private function parse_release( $response ) {
        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'wpm_github_http', sprintf( __( 'Kunne ikke kontakte GitHub: %s', 'wp-message' ), $response->get_error_message() ) );
        }
        $code = (int) wp_remote_retrieve_response_code( $response );
        if ( 200 !== $code ) {
            if ( 404 === $code ) {
                return new WP_Error( 'wpm_github_not_found', __( 'Repoet eller en offentlig release blev ikke fundet. Tjek repo-navnet, og at der findes en release. Private repo kræver et gyldigt token med Contents: Read.', 'wp-message' ) );
            }
            if ( 401 === $code ) {
                return new WP_Error( 'wpm_github_unauthorized', __( 'GitHub afviste tokenet. Tjek at det er gyldigt og ikke udløbet.', 'wp-message' ) );
            }
            if ( 403 === $code ) {
                return new WP_Error( 'wpm_github_forbidden', __( 'GitHub gav ikke adgang. Tjek tokenets rettigheder (Contents: Read), eller om API-grænsen er nået.', 'wp-message' ) );
            }
            return new WP_Error( 'wpm_github_status', sprintf( __( 'GitHub svarede med HTTP %d.', 'wp-message' ), $code ) );
        }
        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! is_array( $data ) || empty( $data['tag_name'] ) || ! is_string( $data['tag_name'] ) ) {
            return new WP_Error( 'wpm_github_data', __( 'GitHub returnerede et uventet svar.', 'wp-message' ) );
        }
        if ( ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) ) {
            return new WP_Error( 'wpm_github_prerelease', __( 'Den seneste release er en kladde eller prerelease.', 'wp-message' ) );
        }
        $tag = trim( $data['tag_name'] );
        $version = ltrim( $tag, 'vV' );
        if ( '' === $version || ! preg_match( '/\A[0-9]+(?:\.[0-9]+)*(?:[-+][0-9A-Za-z.-]+)?\z/', $version ) ) {
            return new WP_Error( 'wpm_github_version', __( 'Release-tagget ser ikke ud som en version, fx v1.2.0.', 'wp-message' ) );
        }
        $package = '';
        if ( ! empty( $data['assets'] ) && is_array( $data['assets'] ) ) {
            $fallback = '';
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
                if ( strtolower( $this->slug . '.zip' ) === $name || strtolower( $this->folder . '.zip' ) === $name ) {
                    $package = $url;
                    break;
                }
                if ( '' === $fallback ) {
                    $fallback = $url;
                }
            }
            if ( '' === $package ) {
                $package = $fallback;
            }
        }
        if ( '' === $package && ! empty( $data['zipball_url'] ) ) {
            $package = $this->safe_github_url( $data['zipball_url'] );
        }
        if ( '' === $package ) {
            return new WP_Error( 'wpm_github_package', __( 'Releasen mangler en zip-fil. Vedhæft wp-message.zip til releasen.', 'wp-message' ) );
        }
        return array(
            'version'      => $version,
            'tag'          => $tag,
            'package'      => $package,
            'html_url'     => isset( $data['html_url'] ) && is_string( $data['html_url'] ) ? $data['html_url'] : '',
            'notes'        => isset( $data['body'] ) && is_string( $data['body'] ) ? $data['body'] : '',
            'published_at' => isset( $data['published_at'] ) && is_string( $data['published_at'] ) ? $data['published_at'] : '',
        );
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
        if ( '' === $this->repo() ) {
            return $transient;
        }
        $force = isset( $_GET['force-check'] ) && current_user_can( 'update_plugins' );
        $release = $this->latest_release( $force );
        if ( is_wp_error( $release ) ) {
            return $transient;
        }
        if ( version_compare( $release['version'], WPM_VERSION, '<=' ) ) {
            unset( $transient->response[ $this->plugin ] );
            return $transient;
        }
        $transient->response[ $this->plugin ] = (object) array(
            'slug'         => $this->folder,
            'plugin'       => $this->plugin,
            'new_version'  => $release['version'],
            'url'          => $release['html_url'],
            'package'      => $release['package'],
            'requires'     => '6.2',
            'requires_php' => '7.4',
        );
        unset( $transient->no_update[ $this->plugin ] );
        return $transient;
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
        $description = '<p>' . esc_html__( 'Servicebesked henter opdateringer fra GitHub. Nye versioner publiceres som releases i repoet.', 'wp-message' ) . '</p>';
        if ( '' !== $release['html_url'] ) {
            $description .= '<p><a href="' . esc_url( $release['html_url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Se release på GitHub', 'wp-message' ) . '</a></p>';
        }
        $changelog = '' !== $release['notes']
            ? wpautop( esc_html( $release['notes'] ) )
            : '<p>' . esc_html__( 'Ingen release-noter.', 'wp-message' ) . '</p>';
        return (object) array(
            'name'              => __( 'Servicebesked', 'wp-message' ),
            'slug'              => $this->folder,
            'version'           => $release['version'],
            'author'            => 'Per Nielsen Tikær',
            'homepage'          => $release['html_url'],
            'download_link'     => $release['package'],
            'short_description' => __( 'Personlig servicebesked i WordPress-administrationen.', 'wp-message' ),
            'requires'          => '6.2',
            'requires_php'      => '7.4',
            'last_updated'      => $release['published_at'],
            'banners'           => array(),
            'icons'             => array(),
            'rating'            => 0,
            'num_ratings'       => 0,
            'downloaded'        => 0,
            'active_installs'   => 0,
            'contributors'      => array(),
            'sections'          => array(
                'description' => $description,
                'changelog'   => $changelog,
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
            return new WP_Error( 'wpm_rename_failed', __( 'Opdateringen kunne ikke pakkes ud i den rigtige plugin-mappe.', 'wp-message' ) );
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
                'User-Agent' => 'wp-message/' . WPM_VERSION,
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
                return new WP_Error( 'wpm_download_failed', sprintf( __( 'Kunne ikke hente opdateringen fra GitHub: %s', 'wp-message' ), $response->get_error_message() ) );
            }
            $code = (int) wp_remote_retrieve_response_code( $response );
            if ( in_array( $code, array( 301, 302, 303, 307, 308 ), true ) ) {
                $location = wp_remote_retrieve_header( $response, 'location' );
                if ( is_array( $location ) ) {
                    $location = reset( $location );
                }
                if ( ! is_string( $location ) || '' === $location ) {
                    return new WP_Error( 'wpm_download_redirect', __( 'GitHub returnerede en ugyldig omdirigering.', 'wp-message' ) );
                }
                $resolved = WP_Http::make_absolute_url( $location, $url );
                $parts = wp_parse_url( $resolved );
                if ( empty( $parts['scheme'] ) || 'https' !== $parts['scheme'] || empty( $parts['host'] ) || ! $this->is_github_host( $parts['host'] ) ) {
                    return new WP_Error( 'wpm_download_redirect', __( 'GitHub omdirigerede til en ukendt adresse.', 'wp-message' ) );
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
            return new WP_Error( 'wpm_download_redirect', __( 'GitHub sendte for mange omdirigeringer.', 'wp-message' ) );
        }
        if ( 200 !== $code ) {
            return new WP_Error( 'wpm_download_status', sprintf( __( 'GitHub returnerede HTTP %d ved download af opdateringen.', 'wp-message' ), $code ) );
        }
        if ( ! is_string( $body ) || strlen( $body ) < 4 || 'PK' !== substr( $body, 0, 2 ) ) {
            return new WP_Error( 'wpm_download_invalid', __( 'GitHub returnerede ikke en gyldig zip-fil.', 'wp-message' ) );
        }
        $temp = wp_tempnam( 'wp-message-update.zip' );
        if ( ! $temp ) {
            return new WP_Error( 'wpm_download_temp', __( 'Kunne ikke oprette en midlertidig fil til opdateringen.', 'wp-message' ) );
        }
        $written = file_put_contents( $temp, $body );
        if ( false === $written || $written !== strlen( $body ) ) {
            @unlink( $temp );
            return new WP_Error( 'wpm_download_write', __( 'Kunne ikke gemme opdateringen midlertidigt.', 'wp-message' ) );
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
