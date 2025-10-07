<?php
/**
 * Admin Settings Klasse für AS Force Language Plugin
 * 
 * @package AS_Force_Language
 * @since 1.3.0
 */

// Direkte Dateizugriffe verhindern
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * ASFL_Admin_Settings Klasse
 */
class ASFL_Admin_Settings {
    
    /**
     * Option Name
     * 
     * @var string
     */
    private $option_name = 'asfl_settings';
    
    /**
     * Konstruktor
     */
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'settings_init' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
    }
    
    /**
     * Admin-Menü hinzufügen
     */
    public function add_admin_menu() {
        add_options_page(
            __( 'Force Language für Gäste', 'as-force-language' ),
            __( 'Force Language', 'as-force-language' ),
            'manage_options',
            'as-force-language',
            array( $this, 'settings_page' )
        );
    }
    
    /**
     * Settings initialisieren
     */
    public function settings_init() {
        register_setting(
            'asfl_settings_group',
            $this->option_name,
            array( $this, 'sanitize_settings' )
        );
        
        add_settings_section(
            'asfl_main_section',
            __( 'Haupteinstellungen', 'as-force-language' ),
            array( $this, 'section_callback' ),
            'as-force-language'
        );
        
        add_settings_field(
            'target_language',
            __( 'Zielsprache', 'as-force-language' ),
            array( $this, 'target_language_callback' ),
            'as-force-language',
            'asfl_main_section'
        );
        
        add_settings_field(
            'whitelist_urls',
            __( 'Whitelist URLs', 'as-force-language' ),
            array( $this, 'whitelist_urls_callback' ),
            'as-force-language',
            'asfl_main_section'
        );
        
        add_settings_field(
            'enable_redirect',
            __( 'Weiterleitung aktivieren', 'as-force-language' ),
            array( $this, 'enable_redirect_callback' ),
            'as-force-language',
            'asfl_main_section'
        );
        
        // Debug-Information Feld hinzufügen
        add_settings_field(
            'debug_info',
            __( 'Debug-Information', 'as-force-language' ),
            array( $this, 'debug_info_callback' ),
            'as-force-language',
            'asfl_main_section'
        );
    }
    
    /**
     * Admin-Scripts einbinden
     * 
     * @param string $hook Der aktuelle Admin-Page-Hook
     */
    public function enqueue_admin_scripts( $hook ) {
        if ( 'settings_page_as-force-language' !== $hook ) {
            return;
        }
        
        wp_add_inline_style( 'wp-admin', '
            .asfl-settings-form .form-table th {
                width: 200px;
            }
            .asfl-whitelist-item {
                margin-bottom: 5px;
            }
            .asfl-whitelist-item input {
                width: 300px;
            }
            .asfl-add-url {
                margin-top: 10px;
            }
            .asfl-remove-url {
                color: #dc3232;
                text-decoration: none;
                margin-left: 10px;
            }
            .asfl-remove-url:hover {
                color: #a00;
            }
            .asfl-notice {
                background: #fff3cd;
                border: 1px solid #ffc107;
                border-radius: 4px;
                padding: 12px;
                margin: 20px 0;
            }
            .asfl-debug-info {
                background: #f1f1f1;
                padding: 10px;
                border-radius: 4px;
                font-family: monospace;
                font-size: 12px;
            }
            .asfl-status {
                display: inline-block;
                padding: 2px 8px;
                border-radius: 3px;
                font-weight: bold;
                margin-left: 10px;
            }
            .asfl-status.active {
                background: #7ad03a;
                color: white;
            }
            .asfl-status.inactive {
                background: #dd3333;
                color: white;
            }
        ' );
        
        wp_add_inline_script( 'jquery', '
            jQuery(document).ready(function($) {
                // URL hinzufügen
                $(".asfl-add-url").on("click", function(e) {
                    e.preventDefault();
                    var container = $("#asfl-whitelist-container");
                    var index = container.find(".asfl-whitelist-item").length;
                    var html = \'<div class="asfl-whitelist-item">\' +
                        \'<input type="text" name="asfl_settings[whitelist_urls][]" value="" placeholder="\' + 
                        $(this).data("placeholder") + \'" />\' +
                        \'<a href="#" class="asfl-remove-url">\' + $(this).data("remove-text") + \'</a>\' +
                        \'</div>\';
                    container.append(html);
                });
                
                // URL entfernen
                $(document).on("click", ".asfl-remove-url", function(e) {
                    e.preventDefault();
                    $(this).parent(".asfl-whitelist-item").remove();
                });
            });
        ' );
    }
    
    /**
     * Section Callback
     */
    public function section_callback() {
        echo '<p>' . esc_html__( 'Konfigurieren Sie die automatische Sprachweiterleitung für nicht eingeloggte Benutzer.', 'as-force-language' ) . '</p>';
    }
    
    /**
     * Target Language Field Callback
     */
    public function target_language_callback() {
        $options = get_option( $this->option_name );
        $value = isset( $options['target_language'] ) ? $options['target_language'] : 'uk';
        
        // Versuche verfügbare Sprachen von TranslatePress zu holen
        $available_languages = $this->get_translatepress_languages();
        
        if ( ! empty( $available_languages ) ) {
            ?>
            <select id="target_language" 
                    name="<?php echo esc_attr( $this->option_name ); ?>[target_language]">
                <?php foreach ( $available_languages as $lang_code => $lang_name ) : ?>
                    <option value="<?php echo esc_attr( $lang_code ); ?>" 
                            <?php selected( $value, $lang_code ); ?>>
                        <?php echo esc_html( $lang_name . ' (' . $lang_code . ')' ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="description">
                <?php esc_html_e( 'Wählen Sie die Zielsprache aus den verfügbaren TranslatePress-Sprachen.', 'as-force-language' ); ?>
            </p>
            <?php
        } else {
            ?>
            <input type="text" 
                   id="target_language" 
                   name="<?php echo esc_attr( $this->option_name ); ?>[target_language]" 
                   value="<?php echo esc_attr( $value ); ?>" 
                   placeholder="uk" />
            <p class="description">
                <?php esc_html_e( 'Geben Sie den Sprachcode ein (z.B. uk für Ukrainisch, de für Deutsch, en für Englisch).', 'as-force-language' ); ?>
                <?php if ( ! function_exists( 'asfl_is_translatepress_active' ) || ! asfl_is_translatepress_active() ) : ?>
                    <br><span style="color: #d63638;">
                        <?php esc_html_e( 'TranslatePress ist nicht aktiv. Die Sprachliste kann nicht geladen werden.', 'as-force-language' ); ?>
                    </span>
                <?php endif; ?>
            </p>
            <?php
        }
    }
    
    /**
     * Holt die verfügbaren Sprachen von TranslatePress
     * 
     * @return array
     */
    private function get_translatepress_languages() {
        $languages = array();
        
        // Prüfe ob TranslatePress aktiv ist
        if ( ! function_exists( 'asfl_is_translatepress_active' ) || ! asfl_is_translatepress_active() ) {
            return $languages;
        }
        
        // Versuche TranslatePress Einstellungen zu holen
        $trp_settings = get_option( 'trp_settings' );
        
        if ( $trp_settings && isset( $trp_settings['translation_languages'] ) ) {
            $language_codes = $trp_settings['translation_languages'];
            
            // Sprach-Namen Array (kann erweitert werden)
            $language_names = array(
                'uk' => 'Українська',
                'en_US' => 'English (US)',
                'en_GB' => 'English (UK)',
                'de_DE' => 'Deutsch',
                'fr_FR' => 'Français',
                'es_ES' => 'Español',
                'it_IT' => 'Italiano',
                'pl_PL' => 'Polski',
                'ru_RU' => 'Русский',
                'nl_NL' => 'Nederlands',
                'pt_PT' => 'Português',
                'ro_RO' => 'Română',
                'hu_HU' => 'Magyar',
                'cs_CZ' => 'Čeština',
                'sk_SK' => 'Slovenčina',
                'bg_BG' => 'Български',
                'hr' => 'Hrvatski',
                'sr_RS' => 'Српски',
                'sl_SI' => 'Slovenščina',
                'lt_LT' => 'Lietuvių',
                'lv' => 'Latviešu',
                'et' => 'Eesti',
                'fi' => 'Suomi',
                'sv_SE' => 'Svenska',
                'da_DK' => 'Dansk',
                'no' => 'Norsk'
            );
            
            foreach ( $language_codes as $code ) {
                $name = isset( $language_names[ $code ] ) ? $language_names[ $code ] : $code;
                $languages[ $code ] = $name;
            }
        }
        
        return $languages;
    }
    
    /**
     * Whitelist URLs Field Callback
     */
    public function whitelist_urls_callback() {
        $options = get_option( $this->option_name );
        $whitelist = isset( $options['whitelist_urls'] ) ? $options['whitelist_urls'] : array();
        ?>
        <div id="asfl-whitelist-container">
            <?php if ( ! empty( $whitelist ) ) : ?>
                <?php foreach ( $whitelist as $url ) : ?>
                    <div class="asfl-whitelist-item">
                        <input type="text" 
                               name="<?php echo esc_attr( $this->option_name ); ?>[whitelist_urls][]" 
                               value="<?php echo esc_attr( $url ); ?>" 
                               placeholder="<?php esc_attr_e( 'z.B. wp-login.php', 'as-force-language' ); ?>" />
                        <a href="#" class="asfl-remove-url"><?php esc_html_e( 'Entfernen', 'as-force-language' ); ?></a>
                    </div>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="asfl-whitelist-item">
                    <input type="text" 
                           name="<?php echo esc_attr( $this->option_name ); ?>[whitelist_urls][]" 
                           value="" 
                           placeholder="<?php esc_attr_e( 'z.B. wp-login.php', 'as-force-language' ); ?>" />
                    <a href="#" class="asfl-remove-url"><?php esc_html_e( 'Entfernen', 'as-force-language' ); ?></a>
                </div>
            <?php endif; ?>
        </div>
        <button type="button" 
                class="button asfl-add-url" 
                data-placeholder="<?php esc_attr_e( 'z.B. wp-login.php', 'as-force-language' ); ?>"
                data-remove-text="<?php esc_attr_e( 'Entfernen', 'as-force-language' ); ?>">
            <?php esc_html_e( 'URL hinzufügen', 'as-force-language' ); ?>
        </button>
        <p class="description">
            <?php esc_html_e( 'URLs, die von der automatischen Weiterleitung ausgeschlossen werden sollen. Geben Sie Teile der URL ein.', 'as-force-language' ); ?>
        </p>
        <?php
    }
    
    /**
     * Enable Redirect Field Callback
     */
    public function enable_redirect_callback() {
        $options = get_option( $this->option_name );
        $enabled = isset( $options['enable_redirect'] ) ? $options['enable_redirect'] : 1;
        ?>
        <label for="enable_redirect">
            <input type="checkbox" 
                   id="enable_redirect" 
                   name="<?php echo esc_attr( $this->option_name ); ?>[enable_redirect]" 
                   value="1" 
                   <?php checked( 1, $enabled ); ?> />
            <?php esc_html_e( 'Automatische Weiterleitung für Gäste aktivieren', 'as-force-language' ); ?>
        </label>
        <p class="description">
            <?php esc_html_e( 'Wenn deaktiviert, wird nur die Standardsprache geändert, aber keine Weiterleitung durchgeführt.', 'as-force-language' ); ?>
        </p>
        <?php
    }
    
    /**
     * Debug Info Field Callback
     */
    public function debug_info_callback() {
        $translatepress_active = function_exists( 'asfl_is_translatepress_active' ) && asfl_is_translatepress_active();
        $active_plugins = get_option( 'active_plugins', array() );
        $translatepress_found = array();
        
        foreach ( $active_plugins as $plugin ) {
            if ( stripos( $plugin, 'translatepress' ) !== false ) {
                $translatepress_found[] = $plugin;
            }
        }
        ?>
        <div class="asfl-debug-info">
            <p>
                <strong><?php esc_html_e( 'TranslatePress Status:', 'as-force-language' ); ?></strong>
                <span class="asfl-status <?php echo $translatepress_active ? 'active' : 'inactive'; ?>">
                    <?php echo $translatepress_active ? esc_html__( 'Aktiv', 'as-force-language' ) : esc_html__( 'Inaktiv', 'as-force-language' ); ?>
                </span>
            </p>
            <?php if ( ! empty( $translatepress_found ) ) : ?>
                <p>
                    <strong><?php esc_html_e( 'Gefundene TranslatePress Plugins:', 'as-force-language' ); ?></strong><br>
                    <?php foreach ( $translatepress_found as $plugin ) : ?>
                        - <?php echo esc_html( $plugin ); ?><br>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>
            <p>
                <strong><?php esc_html_e( 'Verfügbare Funktionen:', 'as-force-language' ); ?></strong><br>
                - trp_version: <?php echo function_exists( 'trp_version' ) ? '✓' : '✗'; ?><br>
                - trp_get_languages: <?php echo function_exists( 'trp_get_languages' ) ? '✓' : '✗'; ?><br>
                - TRP_Translate_Press Klasse: <?php echo class_exists( 'TRP_Translate_Press' ) ? '✓' : '✗'; ?>
            </p>
        </div>
        <?php
    }
    
    /**
     * Settings sanitizen
     * 
     * @param array $input Die Eingabewerte
     * @return array Die sanitized Werte
     */
    public function sanitize_settings( $input ) {
        $sanitized = array();
        
        // Target Language
        if ( isset( $input['target_language'] ) ) {
            $sanitized['target_language'] = sanitize_text_field( $input['target_language'] );
        }
        
        // Whitelist URLs
        if ( isset( $input['whitelist_urls'] ) && is_array( $input['whitelist_urls'] ) ) {
            $sanitized['whitelist_urls'] = array_filter( array_map( 'sanitize_text_field', $input['whitelist_urls'] ) );
        }
        
        // Enable Redirect
        $sanitized['enable_redirect'] = isset( $input['enable_redirect'] ) ? 1 : 0;
        
        return $sanitized;
    }
    
    /**
     * Settings Page rendern
     */
    public function settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        // Prüfen ob TranslatePress aktiv ist
        $translatepress_active = function_exists( 'asfl_is_translatepress_active' ) && asfl_is_translatepress_active();
        
        if ( ! $translatepress_active ) {
            ?>
            <div class="wrap">
                <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
                <div class="notice notice-error">
                    <p><?php esc_html_e( 'TranslatePress Plugin ist nicht aktiv. Dieses Plugin benötigt TranslatePress um zu funktionieren.', 'as-force-language' ); ?></p>
                    <p><?php esc_html_e( 'Bitte aktivieren Sie eines der folgenden Plugins:', 'as-force-language' ); ?></p>
                    <ul style="list-style: disc; margin-left: 20px;">
                        <li>TranslatePress - Multilingual</li>
                        <li>TranslatePress - Developer</li>
                        <li>TranslatePress - Business</li>
                    </ul>
                </div>
                
                <form action="options.php" method="post" class="asfl-settings-form">
                    <?php
                    settings_fields( 'asfl_settings_group' );
                    do_settings_sections( 'as-force-language' );
                    submit_button( __( 'Einstellungen speichern', 'as-force-language' ) );
                    ?>
                </form>
            </div>
            <?php
            return;
        }
        
        // Erfolgs-/Fehlermeldungen anzeigen
        if ( isset( $_GET['settings-updated'] ) ) {
            add_settings_error( 
                'asfl_messages', 
                'asfl_message', 
                __( 'Einstellungen gespeichert.', 'as-force-language' ), 
                'updated' 
            );
        }
        
        settings_errors( 'asfl_messages' );
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            
            <div class="asfl-notice">
                <strong><?php esc_html_e( 'Status:', 'as-force-language' ); ?></strong> 
                <?php esc_html_e( 'TranslatePress ist aktiv und das Plugin ist einsatzbereit.', 'as-force-language' ); ?>
            </div>
            
            <form action="options.php" method="post" class="asfl-settings-form">
                <?php
                settings_fields( 'asfl_settings_group' );
                do_settings_sections( 'as-force-language' );
                submit_button( __( 'Einstellungen speichern', 'as-force-language' ) );
                ?>
            </form>
        </div>
        <?php
    }
}