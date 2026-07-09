<?php
/**
 * Design Tokens Manager
 * 
 * Extracts and applies design tokens (colors, typography, spacing)
 */

if (!defined('ABSPATH')) {
    exit;
}

class DPS_Design_Tokens {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {}

    /**
     * Parse design tokens from config state
     */
    public function parse_tokens($state) {
        $tokens = [
            'colors' => $this->extract_colors($state),
            'typography' => $this->extract_typography($state),
            'spacing' => $this->extract_spacing($state),
        ];

        return $tokens;
    }

    /**
     * Extract color tokens
     */
    private function extract_colors($state) {
        $colors = [];

        if (isset($state['theme']['colors'])) {
            foreach ($state['theme']['colors'] as $name => $value) {
                $colors[sanitize_key($name)] = sanitize_hex_color($value);
            }
        }

        // Fallback to CSS variables if present
        if (isset($state['cssVariables'])) {
            foreach ($state['cssVariables'] as $var => $value) {
                if (strpos($var, 'color') !== false) {
                    $colors[$var] = $value;
                }
            }
        }

        return $colors;
    }

    /**
     * Extract typography tokens
     */
    private function extract_typography($state) {
        $typography = [];

        if (isset($state['theme']['typography'])) {
            $t = $state['theme']['typography'];
            $typography = [
                'font_family_base' => sanitize_text_field($t['fontFamily'] ?? 'system-ui'),
                'font_family_heading' => sanitize_text_field($t['headingFontFamily'] ?? 'system-ui'),
                'font_size_base' => sanitize_text_field($t['fontSize'] ?? '16px'),
                'line_height_base' => sanitize_text_field($t['lineHeight'] ?? '1.5'),
            ];
        }

        return $typography;
    }

    /**
     * Extract spacing tokens
     */
    private function extract_spacing($state) {
        $spacing = [];

        if (isset($state['theme']['spacing'])) {
            $s = $state['theme']['spacing'];
            $spacing = [
                'spacing_xs' => sanitize_text_field($s['xs'] ?? '4px'),
                'spacing_sm' => sanitize_text_field($s['sm'] ?? '8px'),
                'spacing_md' => sanitize_text_field($s['md'] ?? '16px'),
                'spacing_lg' => sanitize_text_field($s['lg'] ?? '24px'),
                'spacing_xl' => sanitize_text_field($s['xl'] ?? '32px'),
            ];
        }

        return $spacing;
    }

    /**
     * Apply tokens to WordPress theme
     */
    public function apply_to_theme($tokens) {
        $result = [];

        // Apply colors to theme mod
        if (!empty($tokens['colors'])) {
            set_theme_mod('dps_colors', $tokens['colors']);
            $result['colors_applied'] = count($tokens['colors']);
        }

        // Apply typography
        if (!empty($tokens['typography'])) {
            set_theme_mod('dps_typography', $tokens['typography']);
            $result['typography_applied'] = true;
        }

        // Apply spacing
        if (!empty($tokens['spacing'])) {
            set_theme_mod('dps_spacing', $tokens['spacing']);
            $result['spacing_applied'] = true;
        }

        return $result;
    }

    /**
     * Get current tokens from WordPress
     */
    public function get_current_tokens() {
        return [
            'colors' => get_theme_mod('dps_colors', []),
            'typography' => get_theme_mod('dps_typography', []),
            'spacing' => get_theme_mod('dps_spacing', []),
        ];
    }

    /**
     * Generate CSS from tokens
     */
    public function generate_css($tokens) {
        $css = ":root {\n";

        // Color variables
        if (isset($tokens['colors']) && is_array($tokens['colors'])) {
            foreach ($tokens['colors'] as $name => $value) {
                $css .= "  --color-" . str_replace('_', '-', $name) . ": $value;\n";
            }
        }

        // Typography variables
        if (isset($tokens['typography']) && is_array($tokens['typography'])) {
            if (!empty($tokens['typography']['font_family_base'])) {
                $css .= "  --font-base: " . $tokens['typography']['font_family_base'] . ";\n";
            }
            if (!empty($tokens['typography']['font_size_base'])) {
                $css .= "  --font-size-base: " . $tokens['typography']['font_size_base'] . ";\n";
            }
            if (!empty($tokens['typography']['line_height_base'])) {
                $css .= "  --line-height-base: " . $tokens['typography']['line_height_base'] . ";\n";
            }
        }

        // Spacing variables
        if (isset($tokens['spacing']) && is_array($tokens['spacing'])) {
            foreach ($tokens['spacing'] as $name => $value) {
                $css .= "  --" . str_replace('spacing_', '', $name) . ": $value;\n";
            }
        }

        $css .= "}\n";

        return $css;
    }

    /**
     * Export tokens as JSON
     */
    public function export_tokens($tokens) {
        return json_encode($tokens, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
