<?php
/*
Plugin Name: ACF Mapbox Integration
Plugin URI: https://thekitchen.agency
Description: Adds a custom Advanced Custom Fields (ACF) Pro field type for Mapbox maps.
Version: 1.1.0
Author: thekitchen.agency
Author URI: https://thekitchen.agency
License: GPL2+
Text Domain: acf-mapbox-field-plugin
Domain Path: /languages
*/

// Exit if accessed directly.
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('ACF_Mapbox_Field_Plugin')) {

    class ACF_Mapbox_Field_Plugin
    {
        /**
         * Plugin version.
         */
        const VERSION = '1.1.0';

        /**
         * Constructor.
         */
        public function __construct()
        {
            // Define constants.
            $this->define_constants();

            // Register field type.
            add_action('acf/include_field_types', [$this, 'register_field_type']);
            add_action('acf/register_fields', [$this, 'register_field_type']); // For ACF < 5

            // Enqueue admin assets.
            add_action('acf/input/admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);

            // Enqueue frontend assets
            add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);

            // Register shortcode
            add_shortcode('acf_mapbox', [$this, 'mapbox_shortcode']);
        }

        /**
         * Define plugin constants.
         */
        private function define_constants()
        {
            if (!defined('ACF_MAPBOX_FIELD_PLUGIN_VERSION')) {
                define('ACF_MAPBOX_FIELD_PLUGIN_VERSION', self::VERSION);
            }
            if (!defined('ACF_MAPBOX_FIELD_PLUGIN_DIR')) {
                define('ACF_MAPBOX_FIELD_PLUGIN_DIR', plugin_dir_path(__FILE__));
            }
            if (!defined('ACF_MAPBOX_FIELD_PLUGIN_URL')) {
                define('ACF_MAPBOX_FIELD_PLUGIN_URL', plugin_dir_url(__FILE__));
            }
        }

        /**
         * Register the custom ACF field type.
         */
        public function register_field_type($version = false)
        {
            include_once ACF_MAPBOX_FIELD_PLUGIN_DIR . 'class-acf-mapbox-field.php';
            new ACF_Mapbox_Field;
            new ACF_Mapbox_Geocoder_Field;
        }

        /**
         * Enqueue Mapbox and custom admin assets only on ACF field pages.
         */
        public function enqueue_admin_assets()
        {
            // Mapbox GL JS & CSS
            wp_enqueue_script('mapbox-gl-js', 'https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js', [], '2.15.0', true);
            wp_enqueue_style('mapbox-gl-css', 'https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css', [], '2.15.0');

            // Mapbox SearchBox JS
            wp_enqueue_script('mapbox-searchbox-js', 'https://api.mapbox.com/search-js/v1.1.0/web.js', [], '1.1.0', true);

            // Custom admin assets
            wp_enqueue_style('acf-mapbox-admin', ACF_MAPBOX_FIELD_PLUGIN_URL . 'admin-mapbox-acf.css', [], self::VERSION);
            wp_enqueue_script('acf-mapbox-admin', ACF_MAPBOX_FIELD_PLUGIN_URL . 'admin-mapbox-acf.js', ['jquery', 'mapbox-gl-js', 'mapbox-searchbox-js'], self::VERSION, true);

            // Pass data to JS
            $access_token = defined('MAPBOX_ACCESS_TOKEN') ? MAPBOX_ACCESS_TOKEN : '';
            wp_localize_script('acf-mapbox-admin', 'mapbox_field_data', [
                'accessToken' => $access_token,
            ]);
        }

        /**
         * Enqueue Mapbox and custom assets on the frontend.
         */
        public function enqueue_frontend_assets()
        {
            // Register assets, but don't enqueue them immediately site-wide
            wp_register_script('mapbox-gl-js', 'https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js', [], '2.15.0', true);
            wp_register_style('mapbox-gl-css', 'https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css', [], '2.15.0');

            wp_register_style('acf-mapbox-frontend', ACF_MAPBOX_FIELD_PLUGIN_URL . 'frontend-mapbox-acf.css', ['mapbox-gl-css'], self::VERSION);
            wp_register_script('acf-mapbox-frontend', ACF_MAPBOX_FIELD_PLUGIN_URL . 'frontend-mapbox-acf.js', ['jquery', 'mapbox-gl-js'], self::VERSION, true);

            $access_token = defined('MAPBOX_ACCESS_TOKEN') ? MAPBOX_ACCESS_TOKEN : '';
            wp_localize_script('acf-mapbox-frontend', 'mapbox_field_data', [
                'accessToken' => $access_token,
            ]);
        }

        /**
         * Shortcode to display a Mapbox map.
         */
        public function mapbox_shortcode($atts)
        {
            $atts = shortcode_atts([
                'field' => '',
                'post_id' => get_the_ID(),
                'lat' => '',
                'lng' => '',
                'zoom' => '12',
                'style' => 'mapbox://styles/mapbox/satellite-streets-v12',
                'height' => '400px',
                'width' => '100%',
                'markers' => '', // JSON string of markers
                'markers_key' => '', // Key for transient/option
            ], $atts, 'acf_mapbox');

            $markers = [];

            // 1. Try markers_key
            if (!empty($atts['markers_key'])) {
                $markers = get_transient($atts['markers_key']);
                if (!is_array($markers)) {
                    $markers = [];
                }
            }

            // 2. Try JSON markers attribute
            if (empty($markers) && !empty($atts['markers'])) {
                $decoded = json_decode($atts['markers'], true);
                if (is_array($decoded)) {
                    $markers = $decoded;
                }
            }

            // 3. Try ACF field if specified
            if (empty($markers) && !empty($atts['field'])) {
                $value = get_field($atts['field'], $atts['post_id']);
                if ($value && is_array($value)) {
                    // Check if it's a single marker or multiple
                    if (isset($value['lat'], $value['lng'])) {
                        $markers[] = $value;
                        if (isset($value['lat2'], $value['lng2'])) {
                            $markers[] = [
                                'lat' => $value['lat2'],
                                'lng' => $value['lng2'],
                                'address' => $value['address2'] ?? '',
                            ];
                        }
                    }
                }
            }

            // 4. Default to lat/lng if provided
            if (empty($markers) && !empty($atts['lat']) && !empty($atts['lng'])) {
                $markers[] = [
                    'lat' => $atts['lat'],
                    'lng' => $atts['lng'],
                ];
            }

            if (empty($markers)) {
                return '<!-- ACF Mapbox: No valid coordinates or markers found -->';
            }

            // Enqueue frontend assets only when shortcode is used
            wp_enqueue_style('acf-mapbox-frontend');
            wp_enqueue_script('acf-mapbox-frontend');

            $config = [
                'markers' => $markers,
                'zoom' => (int) $atts['zoom'],
                'style' => $atts['style'],
            ];

            $map_id = 'acf-mapbox-map-' . uniqid();

            ob_start();
            ?>
            <div id="<?php echo esc_attr($map_id); ?>" class="acf-mapbox-map-frontend"
                style="height: <?php echo esc_attr($atts['height']); ?>; width: <?php echo esc_attr($atts['width']); ?>;"
                data-config='<?php echo json_encode($config); ?>'>
            </div>
            <?php
            return ob_get_clean();
        }
    }

    // Initialize the plugin.
    new ACF_Mapbox_Field_Plugin;
}

/*
================================================================================
INSTRUCTIONS:
================================================================================
1. Obtain a Mapbox Access Token at https://account.mapbox.com/access-tokens/.
2. For security, define your token in wp-config.php:
   define('MAPBOX_ACCESS_TOKEN', 'your_token_here');
3. After activating this plugin, add a new field of type "Mapbox Map" to your ACF Field Group.
4. To display a map on the frontend, use one of the following shortcodes:
   [acf_mapbox lat="40.7128" lng="-74.0060" zoom="14" address="New York, NY"]
   [acf_mapbox field="your_field_name" post_id="123"]
   - 'lat' and 'lng' (required for direct mode)
   - 'zoom' and 'address' are optional
   - 'field' is required for ACF mode (the ACF field name)
   - 'post_id' is optional (defaults to current post)
   - 'height', 'width' are optional (defaults: 400px, 100%)
*/
