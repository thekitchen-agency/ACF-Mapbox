# Usage Guide - ACF Mapbox Field Plugin

This guide demonstrates the "clean usage" of the refactored plugin, moving logic away from templates and into the integrated shortcode and field settings.

## 1. Global Setup (Recommended)
Instead of entering the Mapbox Access Token in every field, define it once in your `wp-config.php`:

```php
// wp-config.php
define( 'MAPBOX_ACCESS_TOKEN', 'pk.your_token_here' );
```

## 2. Setting up the Field (ACF)
In your ACF Field Group:
1.  Add a new field of type **Mapbox Map**.
2.  (Optional) Set a custom **Map Style** URL (e.g., `mapbox://styles/mapbox/dark-v11`).
3.  (Optional) Enable **Second Marker** if you need to track a "Start" and "End" location.

## 3. Frontend Usage (Shortcodes)
The shortcode is the cleanest way to render your maps. It automatically handles asset enqueuing and configuration.

### A. Basic Usage
Displays the map from a specific ACF field on the current post.
```text
[acf_mapbox field="my_location_field"]
```

### B. Customizing Dimensions & Zoom
```text
[acf_mapbox field="my_location_field" height="500px" zoom="15"]
```

### C. Displaying Multiple Markers (Repeater)
If you have a repeater field `locations_list` where each row has a Mapbox Map field named `location`, a title, and an image:
```text
[acf_mapbox markers_key="locations_list" marker_title="title" marker_image="image"]
```

### D. Manual Usage (No ACF required)
You can also use the shortcode with direct coordinates:
```text
[acf_mapbox lat="40.7128" lng="-74.0060" marker_title="New York City"]
```

### E. Overriding Style
```text
[acf_mapbox field="location" style="mapbox://styles/mapbox/navigation-night-v1"]
```

## 4. PHP Template Usage (Dynamic)
If you prefer using PHP in your theme files while still keeping the rendering clean:

```php
<?php
// Simple single location
echo do_shortcode('[acf_mapbox field="my_location_field"]');

// Complex dynamic markers
$markers = [
    [
        'lat' => 40.7128,
        'lng' => -74.0060,
        'title' => 'Point A'
    ],
    [
        'lat' => 34.0522,
        'lng' => -118.2437,
        'title' => 'Point B'
    ]
];
$markers_json = esc_attr(json_encode($markers));
echo do_shortcode("[acf_mapbox markers='{$markers_json}' style='mapbox://styles/mapbox/outdoors-v12']");
?>
```

## 5. CSS Customization
The maps now use the class `.acf-mapbox-map-frontend`. You can further refine the appearance in your theme:

```css
.acf-mapbox-map-frontend {
    border: 2px solid #333;
    border-radius: 20px;
    /* The plugin adds default shadows, but you can override them here */
}
```
