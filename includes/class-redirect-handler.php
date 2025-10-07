<?php
/**
 * Redirect Handler Klasse für AS Force Language Plugin
 * 
 * @package AS_Force_Language
 * @since 1.3.0
 */

// Direkte Dateizugriffe verhindern
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * ASFL_Redirect_Handler Klasse
 */
class ASFL_Redirect_Handler {
    
    /**
     * Plugin-Optionen
     * 
     * @var array
     */
    private $options;
    
    /**
     * Konstruktor
     */
    public function __construct() {
        $this->options = get_option( 'asfl_settings', array() );
        
        // Nur Hook registrieren wenn Redirect aktiviert ist
        if ( $this->is_redirect_enabled() ) {
            add_action( 'template_redirect', array( $this, 'handle_redirect' ) );
        }
    }
    
    /**
     * Prüft ob Redirect aktiviert ist
     * 
     * @return bool
     */
    private function is_redirect_enabled() {
        return ! isset( $this->options['enable_redirect'] ) || $this->options['enable_redirect'];
    }
    
    /**
     * Haupt-Redirect-Handler
     * 
     * @return void
     */
    public function handle_redirect() {
        // Backend-Bereich ignorieren
        if ( is_admin() ) {
            return;
        }
        
        // AJAX-Requests ignorieren
        if ( wp_doing_ajax() ) {
            return;
        }
        
        // REST API Requests ignorieren
        if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
            return;
        }
        
        // XML-RPC Requests ignorieren
        if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
            return;
        }
        
        // Nur für Gäste
        if ( is_user_logged_in() ) {
            return;
        }
        
        // Aktuelle URL abrufen und sanitizen
        $current_url = $this->get_current_url();
        
        // Prüfen ob URL in der Whitelist ist
        if ( $this->is_whitelisted_url( $current_url ) ) {
            return;
        }
        
        // Zielsprache abrufen
        $target_language = $this->get_target_language();
        
        // Prüfen ob bereits auf der Zielsprache
        if ( $this->is_already_on_target_language( $current_url, $target_language ) ) {
            return;
        }
        
        // Weiterleitung durchführen
        $this->perform_redirect( $target_language );
    }
    
    /**
     * Holt die aktuelle URL
     * 
     * @return string
     */
    private function get_current_url() {
        if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
            return '';
        }
        
        return esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
    }
    
    /**
     * Prüft ob die URL in der Whitelist ist
     * 
     * @param string $url Die zu prüfende URL
     * @return bool
     */
    private function is_whitelisted_url( $url ) {
        $whitelist = isset( $this->options['whitelist_urls'] ) ? $this->options['whitelist_urls'] : array();
        
        // Standard-Whitelist hinzufügen
        $default_whitelist = array(
            'wp-login.php',
            'wp-admin',
            'wp-cron.php',
            'wp-json',
            'xmlrpc.php',
            'wp-activate.php',
            'wp-signup.php'
        );
        
        $whitelist = array_merge( $default_whitelist, $whitelist );
        
        foreach ( $whitelist as $whitelisted ) {
            if ( empty( $whitelisted ) ) {
                continue;
            }
            
            // Prüfen ob die URL den Whitelist-Eintrag enthält
            if ( stripos( $url, $whitelisted ) !== false ) {
                return true;
            }
        }
        
        // Spezielle WordPress-Seiten prüfen
        if ( $this->is_special_wordpress_page() ) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Prüft auf spezielle WordPress-Seiten
     * 
     * @return bool
     */
    private function is_special_wordpress_page() {
        // Fehlerseiten
        if ( is_404() ) {
            return true;
        }
        
        // Robots.txt
        if ( is_robots() ) {
            return true;
        }
        
        // Favicon
        if ( is_favicon() ) {
            return true;
        }
        
        // Feed
        if ( is_feed() ) {
            return true;
        }
        
        // Trackback
        if ( is_trackback() ) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Holt die Zielsprache
     * 
     * @return string
     */
    private function get_target_language() {
        $target = isset( $this->options['target_language'] ) ? $this->options['target_language'] : 'uk';
        return sanitize_text_field( $target );
    }
    
    /**
     * Prüft ob bereits auf der Zielsprache
     * 
     * @param string $url Die aktuelle URL
     * @param string $target_language Die Zielsprache
     * @return bool
     */
    private function is_already_on_target_language( $url, $target_language ) {
        // Pattern für Sprachpräfix in der URL
        $pattern = '#^/' . preg_quote( $target_language, '#' ) . '(/|$)#';
        
        return preg_match( $pattern, $url );
    }
    
    /**
     * Führt die Weiterleitung durch
     * 
     * @param string $target_language Die Zielsprache
     * @return void
     */
    private function perform_redirect( $target_language ) {
        // Neue URL mit Sprachpräfix erstellen
        $redirect_url = home_url( '/' . $target_language . '/' );
        
        // Query-String beibehalten falls vorhanden
        if ( ! empty( $_SERVER['QUERY_STRING'] ) ) {
            $query_string = sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) );
            $redirect_url = add_query_arg( $_SERVER['QUERY_STRING'], '', $redirect_url );
        }
        
        // Path nach dem Domain beibehalten
        $current_path = $this->get_current_path_without_language();
        if ( ! empty( $current_path ) ) {
            $redirect_url = trailingslashit( home_url( '/' . $target_language ) ) . ltrim( $current_path, '/' );
        }
        
        // Cache-Header setzen um unnötige Redirects zu vermeiden
        nocache_headers();
        
        // Weiterleitung durchführen
        wp_safe_redirect( $redirect_url, 301 );
        exit;
    }
    
    /**
     * Holt den aktuellen Pfad ohne Sprachpräfix
     * 
     * @return string
     */
    private function get_current_path_without_language() {
        $current_url = $this->get_current_url();
        
        // Home URL entfernen
        $home_path = parse_url( home_url(), PHP_URL_PATH );
        if ( $home_path ) {
            $current_url = str_replace( $home_path, '', $current_url );
        }
        
        // Mögliche Sprachpräfixe entfernen (2-3 Zeichen Sprachcodes)
        $current_url = preg_replace( '#^/[a-z]{2,3}/#i', '/', $current_url );
        
        return $current_url;
    }
    
    /**
     * Debug-Logging (optional)
     * 
     * @param string $message Die Log-Nachricht
     * @return void
     */
    private function log_debug( $message ) {
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
            error_log( 'ASFL Debug: ' . $message );
        }
    }
}