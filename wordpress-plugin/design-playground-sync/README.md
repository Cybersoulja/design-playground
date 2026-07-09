# Design Playground Sync — WordPress Plugin

Connect your WordPress site to Design Playground. Store and sync design tokens (colors, typography, spacing) across WordPress instances.

## Features

✅ **Connect to Design Playground API** — Sync with your design system  
✅ **Pull Design Tokens** — Import colors, typography, and spacing into WordPress  
✅ **Push WordPress Settings** — Export current WordPress design to Design Playground  
✅ **Bidirectional Sync** — Pull and push design tokens as needed  
✅ **Design Token Management** — View and manage all active design tokens  
✅ **Sync History** — Track all synchronization events  
✅ **REST API** — Programmatic sync via WordPress REST API  

## Installation

### Manual Installation

1. Download or clone this plugin to `wp-content/plugins/design-playground-sync/`
2. Activate the plugin in WordPress admin panel
3. Go to **Design Playground** menu in WordPress admin
4. Configure your Design Playground API endpoint

### Via Composer

```bash
composer require oneseco-media/design-playground-sync
```

## Quick Start

### 1. Configure API Endpoint

In WordPress admin, go to **Design Playground** and enter your Design Playground URL:
- Default: `https://design-playground.pages.dev`
- Custom domain: `https://your-domain.com`

Click **Update & Test Connection** to verify connectivity.

### 2. Pull Design Tokens from Design Playground

Click **⬇ Pull from Design Playground** to:
- Fetch the latest design configuration
- Extract colors, typography, and spacing
- Apply tokens to your WordPress theme
- Store for future reference

### 3. Push WordPress Settings to Design Playground

Click **⬆ Push to Design Playground** to:
- Export your current WordPress design tokens
- Create a new config in Design Playground
- Enable other WordPress sites to pull your settings

## How It Works

### Design Token Flow

```
Design Playground KV Store
         ↓
  Design Config
  ├─ Colors
  ├─ Typography
  └─ Spacing
         ↓
   WordPress Site
  (stored in theme mods)
         ↓
   CSS Variables
  (applied via wp_head)
```

### Token Types

#### Colors
Extracted from `state.theme.colors`:
```json
{
  "colors": {
    "primary": "#0073aa",
    "secondary": "#005a87",
    "success": "#46b450"
  }
}
```

#### Typography
Extracted from `state.theme.typography`:
```json
{
  "typography": {
    "fontFamily": "system-ui, -apple-system, sans-serif",
    "headingFontFamily": "Georgia, serif",
    "fontSize": "16px",
    "lineHeight": "1.5"
  }
}
```

#### Spacing
Extracted from `state.theme.spacing`:
```json
{
  "spacing": {
    "xs": "4px",
    "sm": "8px",
    "md": "16px",
    "lg": "24px",
    "xl": "32px"
  }
}
```

## REST API

### Get Current Config

```bash
curl https://yoursite.com/wp-json/dps/v1/config \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Save Config

```bash
curl -X POST https://yoursite.com/wp-json/dps/v1/config \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "colors": {"primary": "#0073aa"},
    "typography": {"fontSize": "16px"},
    "spacing": {"md": "16px"}
  }'
```

### Sync Tokens

```bash
curl -X POST https://yoursite.com/wp-json/dps/v1/sync \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "theme": {
      "colors": {"primary": "#0073aa"},
      "typography": {"fontSize": "16px"},
      "spacing": {"md": "16px"}
    }
  }'
```

## Hooks & Filters

### Actions

**`dps_sync_complete`** — Fired after sync completes
```php
add_action('dps_sync_complete', function($direction, $config_id, $tokens) {
    error_log("Synced $direction with config $config_id");
}, 10, 3);
```

**`dps_config_saved`** — Fired after config is saved
```php
add_action('dps_config_saved', function($config) {
    // Custom action after config saved
}, 10, 1);
```

### Filters

**`dps_tokens_before_apply`** — Modify tokens before applying to theme
```php
add_filter('dps_tokens_before_apply', function($tokens) {
    // Transform tokens before application
    return $tokens;
});
```

**`dps_css_variables`** — Customize CSS variable output
```php
add_filter('dps_css_variables', function($css) {
    // Modify generated CSS
    return $css;
});
```

## Customization

### Apply Tokens via Theme Code

```php
<?php
// In your theme's functions.php

// Get current tokens
$tokens = get_theme_mod('dps_colors', []);

foreach ($tokens as $name => $value) {
    echo "Color: $name = $value\n";
}
?>
```

### Generate Custom CSS

```php
<?php
$tokens = DPS_Design_Tokens::get_instance()->get_current_tokens();
$css = DPS_Design_Tokens::get_instance()->generate_css($tokens);
?>
<style><?php echo $css; ?></style>
```

### Access Tokens in Block Code

```php
<?php
// Inside a custom Gutenberg block
$colors = get_theme_mod('dps_colors', []);
$primary = $colors['primary'] ?? '#000';
?>
<div style="color: <?php echo esc_attr($primary); ?>">
    <!-- Your content -->
</div>
```

## Configuration

### Option: `dps_api_endpoint`
URL of your Design Playground instance
```php
update_option('dps_api_endpoint', 'https://design.example.com');
```

### Option: `dps_design_config`
Current design configuration
```php
$config = get_option('dps_design_config', []);
```

### Option: `dps_last_sync`
Timestamp of last sync
```php
$last_sync = get_option('dps_last_sync', '');
```

## Troubleshooting

### Connection Fails
- Verify API endpoint is correct
- Check CORS headers are enabled on Design Playground
- Ensure Design Playground is deployed and accessible

### Tokens Not Applying
- Check theme mods are saved: `get_theme_mod('dps_colors')`
- Verify theme supports design tokens
- Check browser console for CSS errors

### API Returns 403 Forbidden
- Ensure you're logged in with admin rights
- Check WordPress REST API is enabled
- Verify user has `manage_options` capability

### Sync Takes Too Long
- Check network latency to Design Playground
- Verify server-side caching is not interfering
- Check WordPress debug logs for errors

## Database Schema

The plugin creates a sync log table:

```sql
CREATE TABLE wp_dps_sync_log (
    id BIGINT(20) PRIMARY KEY AUTO_INCREMENT,
    direction VARCHAR(10),           -- 'pull' or 'push'
    config_id VARCHAR(20),           -- Design Playground config ID
    success TINYINT(1),              -- 1 for success, 0 for failure
    message TEXT,                    -- Log message
    sync_time DATETIME               -- When sync occurred
);
```

View sync history:
```php
$history = DPS_Sync_Manager::get_instance()->get_sync_history(20);
```

## Security

- All API calls are authenticated with WordPress nonces
- API tokens are stored securely in WordPress options
- SQL queries use prepared statements
- All input is sanitized and escaped
- REST API requires `manage_options` capability

## Support

- GitHub: [oneseco-media/design-playground-sync](https://github.com/oneseco-media/design-playground-sync)
- Email: support@oneseco.com
- Docs: [Design Playground Docs](https://github.com/oneseco-media/design-playground#wordpress-plugin-bridge)

## License

GPL v2 or later. See [LICENSE](LICENSE) file.

## Changelog

### 1.0.0
- Initial release
- Pull/push sync
- Design token management
- Admin interface
- REST API
- Sync history logging
