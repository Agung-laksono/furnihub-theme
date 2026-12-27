<?php
/**
 * FurniHub GitHub Theme Updater
 *
 * Mengecek dan memasang pembaruan tema langsung dari repository GitHub
 * (mendukung GitHub Releases dan Branch langsung, baik Public maupun Private repo).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'FURNIHUB_GITHUB_CACHE_KEY', 'furnihub_github_update_cache' );
define( 'FURNIHUB_GITHUB_CACHE_TTL', 6 * HOUR_IN_SECONDS );

/**
 * Parse input repo GitHub ("owner/repo" atau URL "https://github.com/owner/repo")
 * menjadi array( 'owner' => ..., 'repo' => ..., 'slug' => 'owner/repo', 'url' => ... ).
 */
function furnihub_parse_github_repo( $raw_repo ) {
    $raw_repo = trim( (string) $raw_repo );
    $raw_repo = preg_replace( '/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $raw_repo );
    $raw_repo = trim( $raw_repo, " \t\n\r\0\x0B/" );
    if ( empty( $raw_repo ) ) {
        return null;
    }

    // Dukung format HTTPS, SSH (git@github.com:owner/repo.git), atau owner/repo
    if ( preg_match( '#github\.com[:/]([^/\s]+)/([^/\s?#]+)#i', $raw_repo, $matches ) ) {
        $owner = sanitize_text_field( $matches[1] );
        $repo  = sanitize_text_field( preg_replace( '/\.git$/i', '', rtrim( $matches[2], '/' ) ) );
    } elseif ( preg_match( '#^([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+)$#', $raw_repo, $matches ) ) {
        $owner = sanitize_text_field( $matches[1] );
        $repo  = sanitize_text_field( preg_replace( '/\.git$/i', '', $matches[2] ) );
    } else {
        return null;
    }

    if ( empty( $owner ) || empty( $repo ) ) {
        return null;
    }

    return array(
        'owner' => $owner,
        'repo'  => $repo,
        'slug'  => $owner . '/' . $repo,
        'url'   => 'https://github.com/' . $owner . '/' . $repo,
    );
}

/**
 * Hapus cache update GitHub dan transient update_themes WordPress.
 */
function furnihub_clear_github_update_cache() {
    delete_transient( FURNIHUB_GITHUB_CACHE_KEY );
    delete_site_transient( 'update_themes' );
}

/**
 * Bersihkan awalan huruf "v" pada tag versi (contoh: "v1.0.5" -> "1.0.5").
 */
function furnihub_normalize_version_string( $version ) {
    $version = trim( (string) $version );
    return ltrim( $version, "vV \t\n\r\0\x0B" );
}

/**
 * Ambil informasi versi terbaru dari GitHub API.
 *
 * @param bool  $force_refresh Abaikan cache jika true.
 * @param array $override      Opsional override config (repo, mode, branch, token).
 * @return array|WP_Error
 */
function furnihub_fetch_github_update_info( $force_refresh = false, $override = array() ) {
    $raw_repo = isset( $override['repo'] ) ? $override['repo'] : get_option( 'furnihub_github_repo', '' );
    $mode     = isset( $override['mode'] ) ? $override['mode'] : get_option( 'furnihub_github_source_mode', 'release' );
    $branch   = isset( $override['branch'] ) ? $override['branch'] : get_option( 'furnihub_github_branch', 'main' );
    $token    = isset( $override['token'] ) ? $override['token'] : get_option( 'furnihub_github_token', '' );

    $mode   = ( $mode === 'branch' ) ? 'branch' : 'release';
    $branch = ! empty( trim( (string) $branch ) ) ? trim( (string) $branch ) : 'main';
    $token  = trim( (string) $token );

    $parsed = furnihub_parse_github_repo( $raw_repo );
    if ( ! $parsed ) {
        return new WP_Error( 'invalid_repo', 'Repository GitHub belum diisi atau formatnya tidak valid (gunakan format username/nama-repo).' );
    }

    $use_cache = ( ! $force_refresh && empty( $override ) );
    if ( $use_cache ) {
        $cached = get_transient( FURNIHUB_GITHUB_CACHE_KEY );
        if ( is_array( $cached ) && isset( $cached['repo_slug'], $cached['mode'] ) && $cached['repo_slug'] === $parsed['slug'] && $cached['mode'] === $mode ) {
            return $cached;
        }
    }

    $headers = array(
        'Accept'     => 'application/vnd.github+json',
        'User-Agent' => 'WordPress-FurniHub-Updater/' . wp_get_theme( get_template() )->get( 'Version' ),
    );
    if ( ! empty( $token ) ) {
        $headers['Authorization'] = 'Bearer ' . $token;
    }

    $request_args = array(
        'timeout' => 15,
        'headers' => $headers,
    );

    $result = array(
        'repo_slug'    => $parsed['slug'],
        'repo_url'     => $parsed['url'],
        'mode'         => $mode,
        'version'      => '',
        'package'      => '',
        'changelog'    => '',
        'published_at' => '',
        'checked_at'   => current_time( 'mysql' ),
    );

    if ( $mode === 'release' ) {
        $api_url  = sprintf( 'https://api.github.com/repos/%s/%s/releases/latest', rawurlencode( $parsed['owner'] ), rawurlencode( $parsed['repo'] ) );
        $response = wp_remote_get( $api_url, $request_args );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = (int) wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code === 404 ) {
            // Bedakan antara repo belum ada / private vs repo ada tapi belum punya Release
            $repo_check_url = sprintf( 'https://api.github.com/repos/%s/%s', rawurlencode( $parsed['owner'] ), rawurlencode( $parsed['repo'] ) );
            $repo_check_res = wp_remote_get( $repo_check_url, $request_args );
            $repo_check_code = is_wp_error( $repo_check_res ) ? 0 : (int) wp_remote_retrieve_response_code( $repo_check_res );
            if ( $repo_check_code === 200 ) {
                return new WP_Error( 'no_release', 'Repository ' . $parsed['slug'] . ' terhubung, tetapi belum ada GitHub Release. Buat Release baru di GitHub atau ubah Sumber Update ke "Branch Langsung".' );
            }
            return new WP_Error( 'repo_not_found', 'Repository ' . $parsed['slug'] . ' tidak ditemukan di GitHub (atau bersifat Private dan memerlukan Token).' );
        }
        if ( $code < 200 || $code >= 300 || ! is_array( $body ) ) {
            $api_msg = is_array( $body ) && ! empty( $body['message'] ) ? $body['message'] : 'HTTP ' . $code;
            return new WP_Error( 'github_api_error', 'Gagal menghubungi GitHub API: ' . $api_msg );
        }

        $tag_name = isset( $body['tag_name'] ) ? $body['tag_name'] : '';
        $version  = furnihub_normalize_version_string( $tag_name );
        if ( empty( $version ) ) {
            return new WP_Error( 'missing_version', 'Tag release GitHub tidak memiliki nomor versi yang valid.' );
        }

        // Prioritaskan zipball API jika pakai token (agar private repo terautentikasi mulus),
        // atau asset .zip jika repo public dan pengembang mengunggah file zip khusus.
        $package_url = ! empty( $body['zipball_url'] )
            ? $body['zipball_url']
            : sprintf( 'https://api.github.com/repos/%s/%s/zipball/%s', rawurlencode( $parsed['owner'] ), rawurlencode( $parsed['repo'] ), rawurlencode( $tag_name ) );

        if ( empty( $token ) && ! empty( $body['assets'] ) && is_array( $body['assets'] ) ) {
            foreach ( $body['assets'] as $asset ) {
                if ( ! empty( $asset['browser_download_url'] ) && preg_match( '/\.zip$/i', $asset['name'] ) ) {
                    $package_url = $asset['browser_download_url'];
                    break;
                }
            }
        }

        $result['version']      = $version;
        $result['package']      = $package_url;
        $result['changelog']    = ! empty( $body['body'] ) ? $body['body'] : 'Pembaruan tema melalui GitHub Release (' . $tag_name . ').';
        $result['published_at'] = ! empty( $body['published_at'] ) ? $body['published_at'] : '';
        if ( ! empty( $body['html_url'] ) ) {
            $result['repo_url'] = $body['html_url'];
        }
    } else {
        // Mode Branch: baca header Version dari style.css pada branch tersebut
        $api_url  = sprintf( 'https://api.github.com/repos/%s/%s/contents/style.css?ref=%s', rawurlencode( $parsed['owner'] ), rawurlencode( $parsed['repo'] ), rawurlencode( $branch ) );
        $response = wp_remote_get( $api_url, $request_args );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = (int) wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code < 200 || $code >= 300 || ! is_array( $body ) || empty( $body['content'] ) ) {
            $api_msg = is_array( $body ) && ! empty( $body['message'] ) ? $body['message'] : 'HTTP ' . $code;
            return new WP_Error( 'github_branch_error', 'Gagal membaca style.css dari branch "' . $branch . '": ' . $api_msg );
        }

        $style_css = base64_decode( str_replace( array( "\r", "\n" ), '', $body['content'] ) );
        if ( ! preg_match( '/^[ \t\/*#@]*Version:\s*(.+)$/mi', (string) $style_css, $ver_match ) ) {
            return new WP_Error( 'missing_style_version', 'Header "Version:" tidak ditemukan pada style.css di branch "' . $branch . '".' );
        }

        $version = furnihub_normalize_version_string( $ver_match[1] );
        if ( empty( $version ) ) {
            return new WP_Error( 'invalid_style_version', 'Nilai Version di style.css tidak valid.' );
        }

        $result['version']   = $version;
        $result['package']   = sprintf( 'https://api.github.com/repos/%s/%s/zipball/%s', rawurlencode( $parsed['owner'] ), rawurlencode( $parsed['repo'] ), rawurlencode( $branch ) );
        $result['changelog'] = 'Pembaruan langsung dari branch <code>' . esc_html( $branch ) . '</code> (versi ' . esc_html( $version ) . ').';
    }

    if ( $use_cache ) {
        set_transient( FURNIHUB_GITHUB_CACHE_KEY, $result, FURNIHUB_GITHUB_CACHE_TTL );
    }

    return $result;
}

/**
 * Suntikkan info update tema ke sistem update bawaan WordPress.
 */
add_filter( 'pre_set_site_transient_update_themes', 'furnihub_check_github_theme_update' );
function furnihub_check_github_theme_update( $transient ) {
    if ( ! is_object( $transient ) ) {
        $transient = new stdClass();
    }

    $raw_repo = trim( (string) get_option( 'furnihub_github_repo', '' ) );
    if ( empty( $raw_repo ) ) {
        return $transient;
    }

    $theme_slug    = get_template();
    $theme_obj     = wp_get_theme( $theme_slug );
    $local_version = furnihub_normalize_version_string( $theme_obj->get( 'Version' ) );

    $force_check = ( isset( $_GET['force-check'] ) && $_GET['force-check'] === '1' );
    $remote      = furnihub_fetch_github_update_info( $force_check );

    if ( is_wp_error( $remote ) || empty( $remote['version'] ) || empty( $remote['package'] ) ) {
        return $transient;
    }

    $theme_update_data = array(
        'theme'       => $theme_slug,
        'new_version' => $remote['version'],
        'url'         => $remote['repo_url'],
        'package'     => $remote['package'],
    );

    if ( version_compare( $remote['version'], $local_version, '>' ) ) {
        if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
            $transient->response = array();
        }
        $transient->response[ $theme_slug ] = $theme_update_data;
        if ( isset( $transient->no_update[ $theme_slug ] ) ) {
            unset( $transient->no_update[ $theme_slug ] );
        }
    } else {
        if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
            $transient->no_update = array();
        }
        $transient->no_update[ $theme_slug ] = $theme_update_data;
        if ( isset( $transient->response[ $theme_slug ] ) ) {
            unset( $transient->response[ $theme_slug ] );
        }
    }

    return $transient;
}

/**
 * Tampilkan popup "Lihat detail versi" untuk tema FurniHub di Dashboard -> Updates / Themes.
 */
add_filter( 'themes_api', 'furnihub_github_theme_api_details', 20, 3 );
function furnihub_github_theme_api_details( $res, $action, $args ) {
    $theme_slug = get_template();
    if ( $action !== 'theme_information' || empty( $args->slug ) || $args->slug !== $theme_slug ) {
        return $res;
    }

    $remote = furnihub_fetch_github_update_info( false );
    if ( is_wp_error( $remote ) ) {
        return $res;
    }

    $theme_obj = wp_get_theme( $theme_slug );

    $info = new stdClass();
    $info->name          = $theme_obj->get( 'Name' );
    $info->slug          = $theme_slug;
    $info->version       = $remote['version'];
    $info->author        = $theme_obj->get( 'Author' );
    $info->homepage      = $remote['repo_url'];
    $info->download_link = $remote['package'];
    $info->last_updated  = ! empty( $remote['published_at'] ) ? $remote['published_at'] : $remote['checked_at'];
    $info->sections      = array(
        'description' => wp_kses_post( wpautop( $theme_obj->get( 'Description' ) ) ),
        'changelog'   => wp_kses_post( wpautop( $remote['changelog'] ) ),
    );

    return $info;
}

/**
 * Sertakan header autentikasi & User-Agent hanya saat mengakses api.github.com.
 */
add_filter( 'http_request_args', 'furnihub_github_http_request_args', 10, 2 );
function furnihub_github_http_request_args( $args, $url ) {
    $host = wp_parse_url( $url, PHP_URL_HOST );
    if ( $host !== 'api.github.com' ) {
        return $args;
    }

    if ( ! isset( $args['headers'] ) || ! is_array( $args['headers'] ) ) {
        $args['headers'] = array();
    }

    $args['headers']['User-Agent'] = 'WordPress-FurniHub-Updater/' . wp_get_theme( get_template() )->get( 'Version' );

    $token = trim( (string) get_option( 'furnihub_github_token', '' ) );
    if ( ! empty( $token ) && empty( $args['headers']['Authorization'] ) ) {
        $args['headers']['Authorization'] = 'Bearer ' . $token;
    }

    return $args;
}

/**
 * Ubah nama folder hasil ekstrak zip GitHub (mis. "user-repo-abc123/")
 * agar persis sama dengan slug folder tema aktif ("furnihub-theme/").
 */
add_filter( 'upgrader_source_selection', 'furnihub_github_rename_source_folder', 10, 4 );
function furnihub_github_rename_source_folder( $source, $remote_source, $upgrader, $hook_extra = array() ) {
    global $wp_filesystem;

    if ( is_wp_error( $source ) || ! $wp_filesystem ) {
        return $source;
    }

    $theme_slug = get_template();
    $is_our_theme = ( isset( $hook_extra['theme'] ) && $hook_extra['theme'] === $theme_slug );

    if ( ! $is_our_theme ) {
        return $source;
    }

    $source_clean = untrailingslashit( $source );

    // Jika style.css ada di 1 sub-folder di dalam zip, arahkan ke sub-folder tersebut
    if ( ! $wp_filesystem->exists( $source_clean . '/style.css' ) ) {
        $entries = $wp_filesystem->dirlist( $source_clean );
        if ( is_array( $entries ) ) {
            foreach ( $entries as $entry_name => $entry_info ) {
                if ( isset( $entry_info['type'] ) && $entry_info['type'] === 'd' ) {
                    $candidate = $source_clean . '/' . $entry_name;
                    if ( $wp_filesystem->exists( $candidate . '/style.css' ) ) {
                        $source_clean = $candidate;
                        break;
                    }
                }
            }
        }
    }

    if ( ! $wp_filesystem->exists( $source_clean . '/style.css' ) ) {
        return new WP_Error( 'missing_style_css', 'Paket update GitHub tidak mengandung file style.css tema.' );
    }

    $expected_source = untrailingslashit( $remote_source ) . '/' . $theme_slug;
    if ( $source_clean === $expected_source ) {
        return trailingslashit( $expected_source );
    }

    if ( $wp_filesystem->exists( $expected_source ) ) {
        $wp_filesystem->delete( $expected_source, true );
    }

    if ( $wp_filesystem->move( $source_clean, $expected_source ) ) {
        return trailingslashit( $expected_source );
    }

    return new WP_Error( 'rename_failed', 'Gagal menyesuaikan nama folder tema hasil unduhan GitHub.' );
}

/**
 * Bersihkan cache setelah proses update selesai atau saat setting GitHub diubah.
 */
add_action( 'upgrader_process_complete', 'furnihub_github_after_upgrade', 10, 2 );
function furnihub_github_after_upgrade( $upgrader, $hook_extra ) {
    if ( ! empty( $hook_extra['type'] ) && $hook_extra['type'] === 'theme' ) {
        furnihub_clear_github_update_cache();
    }
}

add_action( 'update_option_furnihub_github_repo', 'furnihub_clear_github_update_cache' );
add_action( 'update_option_furnihub_github_source_mode', 'furnihub_clear_github_update_cache' );
add_action( 'update_option_furnihub_github_branch', 'furnihub_clear_github_update_cache' );
add_action( 'update_option_furnihub_github_token', 'furnihub_clear_github_update_cache' );

/**
 * AJAX Handler: Cek update dari GitHub secara langsung dari halaman FurniHub Settings.
 */
add_action( 'wp_ajax_furnihub_check_github_update', 'furnihub_ajax_check_github_update' );
function furnihub_ajax_check_github_update() {
    check_ajax_referer( 'furnihub_github_check_nonce', 'nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Anda tidak memiliki izin untuk memeriksa pembaruan.' ), 403 );
    }

    furnihub_clear_github_update_cache();

    $override = array(
        'repo'   => isset( $_POST['repo'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['repo'] ) ) ) : get_option( 'furnihub_github_repo', '' ),
        'mode'   => isset( $_POST['mode'] ) ? sanitize_text_field( wp_unslash( $_POST['mode'] ) ) : get_option( 'furnihub_github_source_mode', 'release' ),
        'branch' => isset( $_POST['branch'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['branch'] ) ) ) : get_option( 'furnihub_github_branch', 'main' ),
        'token'  => isset( $_POST['token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['token'] ) ) ) : get_option( 'furnihub_github_token', '' ),
    );

    $parsed_input = furnihub_parse_github_repo( $override['repo'] );
    if ( $parsed_input ) {
        // Sinkronkan langsung pengaturan ke database agar deteksi & tombol update langsung aktif tanpa harus klik Simpan lagi
        update_option( 'furnihub_github_repo', $override['repo'] );
        update_option( 'furnihub_github_source_mode', ( $override['mode'] === 'branch' ) ? 'branch' : 'release' );
        update_option( 'furnihub_github_branch', ! empty( $override['branch'] ) ? $override['branch'] : 'main' );
        update_option( 'furnihub_github_token', $override['token'] );
    }

    $remote = furnihub_fetch_github_update_info( true, $override );
    if ( is_wp_error( $remote ) ) {
        wp_send_json_error( array( 'message' => $remote->get_error_message() ) );
    }

    set_transient( FURNIHUB_GITHUB_CACHE_KEY, $remote, FURNIHUB_GITHUB_CACHE_TTL );
    wp_update_themes();

    $theme_slug    = get_template();
    $local_version = furnihub_normalize_version_string( wp_get_theme( $theme_slug )->get( 'Version' ) );
    $has_update    = version_compare( $remote['version'], $local_version, '>' );

    $update_nonce_url = wp_nonce_url(
        admin_url( 'update.php?action=upgrade-theme&theme=' . rawurlencode( $theme_slug ) ),
        'upgrade-theme_' . $theme_slug
    );

    wp_send_json_success( array(
        'repo_slug'       => $remote['repo_slug'],
        'local_version'   => $local_version,
        'remote_version'  => $remote['version'],
        'has_update'      => $has_update,
        'repo_url'        => $remote['repo_url'],
        'changelog'       => wp_kses_post( wpautop( $remote['changelog'] ) ),
        'checked_at'      => $remote['checked_at'],
        'update_url'      => $update_nonce_url,
        'updates_page'    => admin_url( 'update-core.php' ),
        'unsaved_changes' => false,
    ) );
}
