<?php
/**
 * Plugin Name: OHB Compatibility Matrix
 * Plugin URI: https://github.com/G1FEF/ohb-compatibility-matrix
 * Update URI: https://github.com/G1FEF/ohb-compatibility-matrix
 * Description: Compare HamClock releases using [compatibility-matrix].
 * Version: 1.1.1
 * Author: G1FEF
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */

namespace OHB\CompatibilityMatrix;

defined( 'ABSPATH' ) || exit;

(require __DIR__ . '/github-updates.php')(__FILE__);

const SOURCE = 'https://github.com/openhamclock/hamclock/blob/main/doc/compatibility.json';
const RAW = 'https://raw.githubusercontent.com/openhamclock/hamclock/main/doc/compatibility.json';
const CACHE = 'ohb_matrix_v1';
const LOCK = 'ohb_matrix_refresh';
const ASSET = 'ohb-compatibility-matrix';
const GROUPS = array( 'devices_tested' => 'Devices', 'os_tested' => 'Operating systems' );

function valid_channels( $channels ) {
    if ( ! is_array( $channels ) || ! isset( $channels['stable'], $channels['beta'] ) ) {
        return false;
    }
    foreach ( $channels as $key => $channel ) {
        if ( ! is_string( $key ) || ! is_array( $channel ) ) {
            return false;
        }
        foreach ( array( 'version', 'updated', 'release_url' ) as $field ) {
            if ( ! is_string( $channel[ $field ] ?? null ) ) {
                return false;
            }
        }
        foreach ( GROUPS as $group => $label ) {
            if ( empty( $channel[ $group ] ) || ! is_array( $channel[ $group ] ) ) {
                return false;
            }
            foreach ( $channel[ $group ] as $row ) {
                if ( ! is_array( $row ) || empty( $row['name'] ) || empty( $row['status'] )
                    || count( array_filter( $row, 'is_string' ) ) !== count( $row ) ) {
                    return false;
                }
            }
        }
    }
    return true;
}

function matrix_data() {
    static $result;
    if ( isset( $result ) ) {
        return $result;
    }
    // Keep the last good response even after it becomes due for a refresh.
    $result = get_option( CACHE, array() );
    if ( time() - ( $result['fetched'] ?? 0 ) <= HOUR_IN_SECONDS ) {
        return $result;
    }

    // A short lease also limits retries during an upstream outage.
    $until = get_option( LOCK, false );
    if ( false !== $until && $until < time() ) {
        delete_option( LOCK );
    }
    if ( ! add_option( LOCK, time() + 60, '', false ) ) {
        return $result;
    }
    $response = wp_safe_remote_get( RAW, array( 'timeout' => 6, 'limit_response_size' => 1048576 ) );
    if ( 200 === wp_remote_retrieve_response_code( $response ) ) {
        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( valid_channels( $data['channels'] ?? null ) ) {
            $result = array( 'fetched' => time(), 'channels' => $data['channels'] );
            update_option( CACHE, $result, false );
            delete_option( LOCK );
        }
    }
    return $result;
}

function rows_for( $channels, $group ) {
    $rows = array();
    foreach ( $channels as $key => $channel ) {
        foreach ( $channel[ $group ] as $item ) {
            $name = $item['name'];
            // Stable includes NAS examples in the title. Preserve them in its details.
            if ( 'NAS & Home Servers (Synology, TrueNAS, unRAID)' === $name ) {
                $name = 'NAS & Home Servers';
                $item['examples'] = 'Synology, TrueNAS, unRAID';
            }
            $rows[ $name ][ $key ] = $item;
        }
    }
    return $rows;
}

function render_status( $item ) {
    if ( ! $item ) {
        echo '<span class="ohb-muted">Not listed</span>';
        return;
    }
    $fields = array(
        'min_version' => 'Minimum', 'target_version' => 'Target',
        'provider' => 'Provider', 'examples' => 'Examples', 'distribution' => 'Distribution',
    );
    ?>
    <details>
        <summary><span class="<?php echo 'Supported' === $item['status'] ? 'ohb-supported' : ''; ?>"><?php echo esc_html( $item['status'] ); ?></span></summary>
        <?php foreach ( $fields as $key => $label ) : ?>
            <?php if ( ! empty( $item[ $key ] ) ) : ?>
                <div><strong><?php echo esc_html( $label ); ?></strong> <?php echo esc_html( $item[ $key ] ); ?></div>
            <?php endif; ?>
        <?php endforeach; ?>
        <div><?php echo esc_html( $item['notes'] ?? '' ); ?></div>
        <?php if ( ! empty( $item['url'] ) && esc_url( $item['url'], array( 'https', 'http' ) ) ) : ?>
            <a href="<?php echo esc_url( $item['url'], array( 'https', 'http' ) ); ?>">More information</a>
        <?php endif; ?>
    </details>
    <?php
}

function styles() {
    wp_enqueue_style( ASSET, plugins_url( 'matrix.css', __FILE__ ), array(), '1.1.1' );
}

add_action( 'wp_enqueue_scripts', static function () {
    if ( is_singular() && has_shortcode( get_post_field( 'post_content', get_queried_object_id() ), 'compatibility-matrix' ) ) {
        styles();
    }
} );

function shortcode() {
    $data = matrix_data();
    if ( empty( $data['channels'] ) ) {
        return '<p>Compatibility data is temporarily unavailable. <a href="' . esc_url( SOURCE ) . '">View the data on GitHub</a>.</p>';
    }
    $channels = $data['channels'];
    wp_enqueue_script( ASSET, plugins_url( 'matrix.js', __FILE__ ), array(), '1.1.1', true );
    ob_start();
    // Builders can insert the shortcode outside the original post content.
    if ( ! wp_style_is( ASSET, 'done' ) ) {
        styles();
        wp_print_styles( array( ASSET ) );
    }
    ?>
    <section class="ohb-matrix" aria-label="HamClock compatibility">
        <div class="ohb-tools">
            <div>
                <h2>HamClock compatibility</h2>
                Select a status for requirements and test notes.
            </div>
            <input hidden type="search" aria-label="Search compatibility" placeholder="Search devices and systems">
        </div>
        <?php if ( time() - $data['fetched'] > HOUR_IN_SECONDS ) : ?>
            <div>Showing saved data from <?php echo esc_html( wp_date( 'j M Y H:i T', $data['fetched'] ) ); ?>. A refresh is pending.</div>
        <?php endif; ?>
        <div role="status" class="ohb-count"></div>
        <?php foreach ( GROUPS as $group => $label ) : ?>
            <table>
                <caption><?php echo esc_html( $label ); ?></caption>
                <thead><tr>
                    <th scope="col"><?php echo 'os_tested' === $group ? 'Operating system' : 'Device'; ?></th>
                    <?php foreach ( $channels as $key => $channel ) : ?>
                        <th scope="col">
                            <?php echo esc_html( ucfirst( $key ) ); ?>
                            <a href="<?php echo esc_url( $channel['release_url'], array( 'https' ) ); ?>"><?php echo esc_html( $channel['version'] ); ?></a>
                            <small>Updated <?php echo esc_html( $channel['updated'] ); ?></small>
                        </th>
                    <?php endforeach; ?>
                </tr></thead>
                <tbody>
                <?php foreach ( rows_for( $channels, $group ) as $name => $items ) : ?>
                    <tr>
                        <th scope="row">
                            <?php echo esc_html( $name ); ?>
                            <small><?php echo esc_html( reset( $items )['category'] ?? '' ); ?></small>
                        </th>
                        <?php foreach ( $channels as $key => $channel ) : ?>
                            <td><strong class="ohb-channel"><?php echo esc_html( ucfirst( $key ) ); ?></strong>
                                <?php render_status( $items[ $key ] ?? null ); ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endforeach; ?>
        <a href="<?php echo esc_url( SOURCE ); ?>">View compatibility data on GitHub</a>
    </section>
    <?php
    return ob_get_clean();
}

add_shortcode( 'compatibility-matrix', __NAMESPACE__ . '\\shortcode' );
