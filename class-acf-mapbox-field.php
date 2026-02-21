<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('ACF_Mapbox_Field')) {

    class ACF_Mapbox_Field extends acf_field
    {
        /**
         * Constructor.
         */
        public function __construct($settings = [])
        {
            $this->name = 'mapbox_map';
            $this->label = __('Mapbox Map', 'acf-mapbox-field-plugin');
            $this->category = 'content';
            $this->defaults = [
                'default_lat' => '40.7128',
                'default_lng' => '-74.0060',
                'default_zoom' => '12',
                'map_height' => '400px',
                'api_key' => '',
                'map_style' => 'mapbox://styles/mapbox/light-v11',
                'enable_second_marker' => 0,
                'default_lat2' => '40.7128',
                'default_lng2' => '-74.0060',
            ];
            parent::__construct();
        }

        /**
         * Render field settings (for field group admin).
         */
        public function render_field_settings($field)
        {
            acf_render_field_setting($field, [
                'label' => __('Default Latitude', 'acf-mapbox-field-plugin'),
                'type' => 'text',
                'name' => 'default_lat',
            ]);

            acf_render_field_setting($field, [
                'label' => __('Default Longitude', 'acf-mapbox-field-plugin'),
                'type' => 'text',
                'name' => 'default_lng',
            ]);

            acf_render_field_setting($field, [
                'label' => __('Default Zoom', 'acf-mapbox-field-plugin'),
                'type' => 'number',
                'name' => 'default_zoom',
            ]);

            acf_render_field_setting($field, [
                'label' => __('Map Height', 'acf-mapbox-field-plugin'),
                'type' => 'text',
                'name' => 'map_height',
            ]);

            acf_render_field_setting($field, [
                'label' => __('Map Style', 'acf-mapbox-field-plugin'),
                'instructions' => __('Enter a Mapbox style URL (e.g., mapbox://styles/mapbox/light-v11).', 'acf-mapbox-field-plugin'),
                'type' => 'text',
                'name' => 'map_style',
            ]);

            acf_render_field_setting($field, [
                'label' => __('Enable Second Marker', 'acf-mapbox-field-plugin'),
                'instructions' => __('Allow setting two markers on the map.', 'acf-mapbox-field-plugin'),
                'type' => 'true_false',
                'name' => 'enable_second_marker',
                'ui' => 1,
            ]);

            acf_render_field_setting($field, [
                'label' => __('Second Marker Default Latitude', 'acf-mapbox-field-plugin'),
                'type' => 'text',
                'name' => 'default_lat2',
                'conditional_logic' => [
                    [
                        [
                            'field' => 'enable_second_marker',
                            'operator' => '==',
                            'value' => 1,
                        ],
                    ],
                ],
            ]);

            acf_render_field_setting($field, [
                'label' => __('Second Marker Default Longitude', 'acf-mapbox-field-plugin'),
                'type' => 'text',
                'name' => 'default_lng2',
                'conditional_logic' => [
                    [
                        [
                            'field' => 'enable_second_marker',
                            'operator' => '==',
                            'value' => 1,
                        ],
                    ],
                ],
            ]);

            $is_defined = defined('MAPBOX_ACCESS_TOKEN') && MAPBOX_ACCESS_TOKEN;
            acf_render_field_setting($field, [
                'label' => __('Mapbox Access Token', 'acf-mapbox-field-plugin'),
                'instructions' => $is_defined ? __('Managed via wp-config.php (MAPBOX_ACCESS_TOKEN).', 'acf-mapbox-field-plugin') : __('Recommended: define MAPBOX_ACCESS_TOKEN in wp-config.php.', 'acf-mapbox-field-plugin'),
                'type' => 'text',
                'name' => 'api_key',
                'value' => $is_defined ? MAPBOX_ACCESS_TOKEN : (isset($field['api_key']) ? $field['api_key'] : ''),
                'readonly' => $is_defined,
                'disabled' => $is_defined,
                'wrapper' => [
                    'style' => $is_defined ? 'user-select: none; pointer-events: none; opacity: 0.7;' : ''
                ]
            ]);
        }

        /**
         * Render the field input (on post edit screen).
         */
        public function render_field($field)
        {
            $value = wp_parse_args($field['value'], [
                'lat' => $field['default_lat'],
                'lng' => $field['default_lng'],
                'zoom' => $field['default_zoom'],
                'address' => '',
                'lat2' => !empty($field['default_lat2']) ? $field['default_lat2'] : $field['default_lat'],
                'lng2' => !empty($field['default_lng2']) ? $field['default_lng2'] : $field['default_lng'],
                'address2' => '',
            ]);

            $access_token = defined('MAPBOX_ACCESS_TOKEN') && MAPBOX_ACCESS_TOKEN ? MAPBOX_ACCESS_TOKEN : (!empty($field['api_key']) ? $field['api_key'] : '');

            $config = [
                'accessToken' => $access_token,
                'style' => $field['map_style'],
                'zoom' => $field['default_zoom'],
                'hasSecondMarker' => !empty($field['enable_second_marker']),
                'center' => [
                    'lat' => (float) $value['lat'],
                    'lng' => (float) $value['lng']
                ],
                'center2' => [
                    'lat' => (float) $value['lat2'],
                    'lng' => (float) $value['lng2']
                ]
            ];

            echo '<div class="acf-mapbox-field-wrapper" data-config=\'' . json_encode($config) . '\'>';

            // Primary search
            echo '<div class="acf-mapbox-search-wrapper">';
            echo '<label>' . __('Primary Location', 'acf-mapbox-field-plugin') . '</label>';
            echo '<mapbox-search-box access-token="' . esc_attr($access_token) . '" class="acf-mapbox-address-search" value="' . esc_attr($value['address']) . '" placeholder="' . esc_attr__('Search for address...', 'acf-mapbox-field-plugin') . '"></mapbox-search-box>';
            echo '</div>';

            // Secondary search
            if (!empty($field['enable_second_marker'])) {
                echo '<div class="acf-mapbox-search-wrapper">';
                echo '<label>' . __('Secondary Location', 'acf-mapbox-field-plugin') . '</label>';
                echo '<mapbox-search-box access-token="' . esc_attr($access_token) . '" class="acf-mapbox-address-search-2" value="' . esc_attr($value['address2']) . '" placeholder="' . esc_attr__('Search for second address...', 'acf-mapbox-field-plugin') . '"></mapbox-search-box>';
                echo '</div>';
            }

            // Map container
            echo '<div class="acf-mapbox-map-container" style="height:' . esc_attr($field['map_height']) . ';"></div>';

            // Hidden inputs
            $name = esc_attr($field['name']);
            echo '<input type="hidden" name="' . $name . '[lat]" class="acf-mapbox-lat-input" value="' . esc_attr($value['lat']) . '" />';
            echo '<input type="hidden" name="' . $name . '[lng]" class="acf-mapbox-lng-input" value="' . esc_attr($value['lng']) . '" />';
            echo '<input type="hidden" name="' . $name . '[zoom]" class="acf-mapbox-zoom-input" value="' . esc_attr($value['zoom']) . '" />';
            echo '<input type="hidden" name="' . $name . '[address]" class="acf-mapbox-address-input" value="' . esc_attr($value['address']) . '" />';

            if (!empty($field['enable_second_marker'])) {
                echo '<input type="hidden" name="' . $name . '[lat2]" class="acf-mapbox-lat2-input" value="' . esc_attr($value['lat2']) . '" />';
                echo '<input type="hidden" name="' . $name . '[lng2]" class="acf-mapbox-lng2-input" value="' . esc_attr($value['lng2']) . '" />';
                echo '<input type="hidden" name="' . $name . '[address2]" class="acf-mapbox-address2-input" value="' . esc_attr($value['address2']) . '" />';
            }

            echo '</div>';
        }

        /**
         * Sanitize and structure the value before saving.
         */
        public function update_value($value, $post_id, $field)
        {
            if (!is_array($value))
                return $value;

            $out = [
                'lat' => isset($value['lat']) ? (float) $value['lat'] : '',
                'lng' => isset($value['lng']) ? (float) $value['lng'] : '',
                'zoom' => isset($value['zoom']) ? (int) $value['zoom'] : '',
                'address' => isset($value['address']) ? sanitize_text_field($value['address']) : '',
            ];

            if (!empty($field['enable_second_marker'])) {
                $out['lat2'] = isset($value['lat2']) ? (float) $value['lat2'] : '';
                $out['lng2'] = isset($value['lng2']) ? (float) $value['lng2'] : '';
                $out['address2'] = isset($value['address2']) ? sanitize_text_field($value['address2']) : '';
            }

            return $out;
        }

        public function load_value($value, $post_id, $field)
        {
            $value = maybe_unserialize($value);
            if (!is_array($value))
                $value = [];
            return wp_parse_args($value, [
                'lat' => $field['default_lat'],
                'lng' => $field['default_lng'],
                'zoom' => $field['default_zoom'],
                'address' => '',
            ]);
        }

        public function format_value($value, $post_id, $field)
        {
            if (!is_array($value))
                return $value;
            $value['lat'] = floatval($value['lat']);
            $value['lng'] = floatval($value['lng']);
            $value['zoom'] = intval($value['zoom']);
            if (isset($value['lat2'])) {
                $value['lat2'] = floatval($value['lat2']);
                $value['lng2'] = floatval($value['lng2']);
            }
            return $value;
        }
    }


    class ACF_Mapbox_Geocoder_Field extends acf_field
    {
        public function __construct($settings = [])
        {
            $this->name = 'mapbox_geocoder';
            $this->label = __('Mapbox Geocoder', 'acf-mapbox-field-plugin');
            $this->category = 'content';
            $this->defaults = [
                'api_key' => '',
            ];
            parent::__construct();
        }

        public function render_field_settings($field)
        {
            $is_defined = defined('MAPBOX_ACCESS_TOKEN') && MAPBOX_ACCESS_TOKEN;
            acf_render_field_setting($field, [
                'label' => __('Mapbox Access Token', 'acf-mapbox-field-plugin'),
                'instructions' => $is_defined ? __('Managed via wp-config.php (MAPBOX_ACCESS_TOKEN).', 'acf-mapbox-field-plugin') : __('Recommended: define MAPBOX_ACCESS_TOKEN in wp-config.php.', 'acf-mapbox-field-plugin'),
                'type' => 'text',
                'name' => 'api_key',
                'value' => $is_defined ? MAPBOX_ACCESS_TOKEN : (isset($field['api_key']) ? $field['api_key'] : ''),
                'readonly' => $is_defined,
                'disabled' => $is_defined,
                'wrapper' => [
                    'style' => $is_defined ? 'user-select: none; pointer-events: none; opacity: 0.7;' : ''
                ]
            ]);
        }

        public function render_field($field)
        {
            $value = wp_parse_args($field['value'], [
                'address' => '',
                'lat' => '',
                'lng' => '',
                'zoom' => 12,
            ]);

            $access_token = defined('MAPBOX_ACCESS_TOKEN') && MAPBOX_ACCESS_TOKEN ? MAPBOX_ACCESS_TOKEN : (!empty($field['api_key']) ? $field['api_key'] : '');

            echo '<div class="acf-mapbox-geocoder-wrapper">';
            echo '<mapbox-search-box access-token="' . esc_attr($access_token) . '" value="' . esc_attr($value['address']) . '"></mapbox-search-box>';

            $name = esc_attr($field['name']);
            echo '<input type="hidden" name="' . $name . '[address]" class="acf-mapbox-address-input" value="' . esc_attr($value['address']) . '" />';
            echo '<input type="hidden" name="' . $name . '[lat]" class="acf-mapbox-lat-input" value="' . esc_attr($value['lat']) . '" />';
            echo '<input type="hidden" name="' . $name . '[lng]" class="acf-mapbox-lng-input" value="' . esc_attr($value['lng']) . '" />';
            echo '<input type="hidden" name="' . $name . '[zoom]" class="acf-mapbox-zoom-input" value="' . esc_attr($value['zoom']) . '" />';
            echo '</div>';
        }

        public function update_value($value, $post_id, $field)
        {
            if (!is_array($value))
                return $value;
            return [
                'address' => sanitize_text_field($value['address']),
                'lat' => is_numeric($value['lat']) ? floatval($value['lat']) : '',
                'lng' => is_numeric($value['lng']) ? floatval($value['lng']) : '',
                'zoom' => is_numeric($value['zoom']) ? intval($value['zoom']) : 12,
            ];
        }

        public function load_value($value, $post_id, $field)
        {
            $value = maybe_unserialize($value);
            if (!is_array($value))
                return ['address' => '', 'lat' => '', 'lng' => '', 'zoom' => 12];
            return $value;
        }
    }
}
