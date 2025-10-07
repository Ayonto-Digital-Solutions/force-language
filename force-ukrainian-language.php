<?php
/**
 * Plugin Name: AS Force Ukrainian Language for Guests
 * Plugin URI: https://akkusys.de
 * Description: Alle nicht eingeloggten Benutzer werden automatisch auf eine konfigurierbare Sprachversion weitergeleitet.
 * Version: 1.3.2
 * Author: Marc Mirschel
 * Author URI: https://mirschel.biz
 * License: GPL2
 * Text Domain: as-force-language
 * Domain Path: /languages
 */

// Direkte Dateizugriffe verhindern
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin-Konstanten definieren
define( 'ASFL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ASFL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ASFL_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'ASFL_VERSION', '1.3.2' );

/**
 * Plugin-Textdomain laden
 */
function asfl_load_textdomain() {
    load_plugin_textdomain( 'as-force-language', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'plugins_loaded', 'asfl_load_textdomain' );

// Klassen einbinden
require_once ASFL_PLUGIN_DIR . 'includes/class-admin-settings.php';
require_once ASFL_PLUGIN_DIR . 'includes/class-redirect-handler.php';

/**
 * Plugin-Initialisierung
 */
function asfl_init() {
    // Admin-Settings initialisieren
    if ( is_admin() ) {
        new ASFL_Admin_Settings();
    }
    
    // Redirect-Handler initialisieren
    new ASFL_Redirect_Handler();
}
add_action( 'init', 'asfl_init' );

/**
 * Prüft ob TranslatePress aktiv ist
 * 
 * @return bool
 */
function asfl_is_translatepress_active() {
    // Prüfe verschiedene TranslatePress Plugin-Varianten
    $translatepress_plugins = array(
        'translatepress-multilingual/index.php',
        'translatepress-business/index.php',
        'translatepress-developer/index.php',
        'translatepress/index.php'
    );
    
    foreach ( $translatepress_plugins as $plugin ) {
        if ( is_plugin_active( $plugin ) ) {
            return true;
        }
    }
    
    // Alternative Prüfung über Klassen
    if ( class_exists( 'TRP_Translate_Press' ) || 
         class_exists( 'TranslatePress' ) || 
         class_exists( 'TRP_Plugin' ) ) {
        return true;
    }
    
    // Prüfung über Funktionen (ohne trp_version, da diese nicht immer existiert)
    if ( function_exists( 'trp_get_languages' ) || 
         function_exists( 'trp_translate' ) ) {
        return true;
    }
    
    return false;
}

/**
 * Setzt die Standardsprache für nicht eingeloggte Benutzer
 * 
 * @param string $default_lang Die Standardsprache
 * @return string Die möglicherweise modifizierte Standardsprache
 */
function asfl_force_language_for_guests( $default_lang ) {
    if ( ! is_user_logged_in() ) {
        $options = get_option( 'asfl_settings', array() );
        $target_language = isset( $options['target_language'] ) ? sanitize_text_field( $options['target_language'] ) : 'uk';
        $default_lang = $target_language;
    }
    return $default_lang;
}

/**
 * TranslatePress Filter registrieren
 */
function asfl_register_translatepress_filters() {
    // Prüfe ob TranslatePress aktiv ist
    if ( ! asfl_is_translatepress_active() ) {
        return;
    }
    
    // Filter für verschiedene TranslatePress-Versionen registrieren
    add_filter( 'trp_get_default_language', 'asfl_force_language_for_guests', 100 );
    add_filter( 'trp_default_language', 'asfl_force_language_for_guests', 100 );
    
    // Zusätzliche Filter für verschiedene TranslatePress-Varianten
    add_filter( 'translatepress_default_language', 'asfl_force_language_for_guests', 100 );
    add_filter( 'tp_default_language', 'asfl_force_language_for_guests', 100 );
    
    // Filter für die Spracherkennung
    add_filter( 'trp_detect_language', 'asfl_force_language_detection', 100, 2 );
    
    // Filter für Browser-Spracherkennung deaktivieren für Gäste
    add_filter( 'trp_allow_language_detection', 'asfl_disable_browser_detection_for_guests', 100 );
    
    // Filter für die aktuelle Sprache
    add_filter( 'trp_current_language', 'asfl_force_current_language', 100 );
}
add_action( 'plugins_loaded', 'asfl_register_translatepress_filters', 20 );

/**
 * Erzwingt die Spracherkennung für Gäste
 * 
 * @param string $detected_language Die erkannte Sprache
 * @param mixed $trp_settings Die TranslatePress Einstellungen
 * @return string Die möglicherweise modifizierte Sprache
 */
function asfl_force_language_detection( $detected_language, $trp_settings ) {
    if ( ! is_user_logged_in() ) {
        $options = get_option( 'asfl_settings', array() );
        $target_language = isset( $options['target_language'] ) ? sanitize_text_field( $options['target_language'] ) : 'uk';
        return $target_language;
    }
    return $detected_language;
}

/**
 * Deaktiviert Browser-Spracherkennung für Gäste
 * 
 * @param bool $allow Ob Spracherkennung erlaubt ist
 * @return bool
 */
function asfl_disable_browser_detection_for_guests( $allow ) {
    if ( ! is_user_logged_in() ) {
        return false;
    }
    return $allow;
}

/**
 * Erzwingt die aktuelle Sprache für Gäste
 * 
 * @param string $current_language Die aktuelle Sprache
 * @return string
 */
function asfl_force_current_language( $current_language ) {
    if ( ! is_user_logged_in() && ! is_admin() ) {
        $options = get_option( 'asfl_settings', array() );
        $target_language = isset( $options['target_language'] ) ? sanitize_text_field( $options['target_language'] ) : 'uk';
        return $target_language;
    }
    return $current_language;
}

/**
 * Hook in TranslatePress Init
 */
function asfl_hook_into_translatepress() {
    // Prüfe ob TRP_Translate_Press Klasse existiert
    if ( class_exists( 'TRP_Translate_Press' ) ) {
        global $TRP_LANGUAGE;
        
        if ( ! is_user_logged_in() && ! is_admin() ) {
            $options = get_option( 'asfl_settings', array() );
            $target_language = isset( $options['target_language'] ) ? sanitize_text_field( $options['target_language'] ) : 'uk';
            
            // Setze globale Sprach-Variable wenn verfügbar
            if ( isset( $TRP_LANGUAGE ) ) {
                $TRP_LANGUAGE = $target_language;
            }
            
            // Setze Cookie für TranslatePress
            if ( ! isset( $_COOKIE['trp_language'] ) || $_COOKIE['trp_language'] !== $target_language ) {
                setcookie( 'trp_language', $target_language, time() + 30 * DAY_IN_SECONDS, '/', '', is_ssl(), true );
            }
        }
    }
}
add_action( 'init', 'asfl_hook_into_translatepress', 5 );

/**
 * Aktivierungs-Hook: Standard-Optionen setzen
 */
function asfl_activate() {
    $default_options = array(
        'target_language' => 'uk',
        'whitelist_urls' => array(
            'wp-login.php',
            'wp-admin',
            'wp-cron.php',
            'wp-json',
            'xmlrpc.php'
        ),
        'enable_redirect' => 1
    );
    
    // Nur setzen, wenn noch keine Optionen existieren
    if ( false === get_option( 'asfl_settings' ) ) {
        add_option( 'asfl_settings', $default_options );
    }
}
register_activation_hook( __FILE__, 'asfl_activate' );

/**
 * Settings-Link in der Plugin-Liste hinzufügen
 * 
 * @param array $links Bestehende Links
 * @return array Modifizierte Links
 */
function asfl_add_settings_link( $links ) {
    $settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=as-force-language' ) ) . '">' . 
                    esc_html__( 'Einstellungen', 'as-force-language' ) . '</a>';
    array_unshift( $links, $settings_link );
    return $links;
}
add_filter( 'plugin_action_links_' . ASFL_PLUGIN_BASENAME, 'asfl_add_settings_link' );

/**
 * Admin Notice wenn TranslatePress nicht aktiv ist
 */
function asfl_admin_notices() {
    if ( ! asfl_is_translatepress_active() ) {
        $screen = get_current_screen();
        // Nur auf Plugin-Seiten und unserer Settings-Seite anzeigen
        if ( $screen && ( $screen->id === 'plugins' || $screen->id === 'settings_page_as-force-language' ) ) {
            ?>
            <div class="notice notice-warning is-dismissible">
                <p>
                    <strong><?php esc_html_e( 'AS Force Language für Gäste:', 'as-force-language' ); ?></strong>
                    <?php esc_html_e( 'TranslatePress Plugin ist nicht aktiv. Bitte aktivieren Sie TranslatePress, damit dieses Plugin funktionieren kann.', 'as-force-language' ); ?>
                </p>
            </div>
            <?php
        }
    }
}
add_action( 'admin_notices', 'asfl_admin_notices' );