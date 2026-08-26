<?php
/**
 * Plugin Name: 5Pints Ticker
 * Description: Announcement / Maintenance ticker.
 * Version: 4.1.8
 * Author: 5pints
 * Author URI: https://fivepints.com
 */

if (!defined('ABSPATH')) {
    exit;
}

class FivePints_Ticker {

    const OPTION_NAME = 'fivepints_ticker_settings';
    const MENU_SLUG    = 'fivepints-ticker';
    const SETTINGS_GROUP = 'fivepints_ticker_settings_group';

    public function __construct()
    {
        add_action('admin_menu', [$this, 'admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin']);
        add_filter('upload_mimes', [$this, 'allow_font_mimes']);

        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend']);
        add_action('wp_footer', [$this, 'render_ticker']);
    }

    /**
     * Uses each asset's own modification time as its version string, so
     * browsers and any caching plugins/CDN automatically fetch a fresh copy
     * whenever the file changes — no more manually bumping a hardcoded
     * version number (and forgetting to, which silently serves stale CSS/JS).
     */
    private function asset_version($relative_path)
    {
        $path = plugin_dir_path(__FILE__) . $relative_path;
        $mtime = file_exists($path) ? filemtime($path) : false;

        return $mtime ? (string) $mtime : '4.0.0';
    }

    /**
     * Font files (woff/woff2/ttf/otf) aren't in WordPress's default allowed
     * upload list on every install, so the Custom Font uploader needs this.
     */
    public function allow_font_mimes($mimes)
    {
        $mimes['woff']  = 'font/woff';
        $mimes['woff2'] = 'font/woff2';
        $mimes['ttf']   = 'font/ttf';
        $mimes['otf']   = 'font/otf';

        return $mimes;
    }

    /**
     * Default settings, used whenever a value hasn't been saved yet.
     */
    private function get_defaults()
    {
        return [
            'maintenance_mode'         => 'Off',
            'ticker_display_mode'      => 'all',
            'ticker_specific_pages'    => [],
            'ticker_position'          => 'top',
            'marquee_speed'            => 1,
            'ticker_direction'         => 'right',
            'marquee_bg_color'         => '#000000',
            'marquee_icon_color'       => '',
            'marquee_text_color'       => '#ffffff',
            'marquee_link_color'       => '',
            'marquee_link_hover_color' => '',
            'show_ticker_toggle'       => 'On',
            'ticker_toggle_icon_color' => '',
            'ticker_height'            => 36,
            'ticker_font_size'         => 14,
            'custom_font_url'          => '',
			'slide_type'			   => 'text',
			'image_grayscale_hover'	   => 'Off',
            'items'                    => [],
        ];
    }

    /**
     * Reads settings and normalizes each item to the current schema,
     * migrating older data saved by previous plugin versions:
     * - "text_information" (WYSIWYG HTML) -> "text_title" (plain text)
     * - bare Font Awesome class name -> full <i class="..."></i> markup
     */
    private function normalize_item($item)
    {
        $item = is_array($item) ? $item : [];

        if (!isset($item['text_title'])) {
            $item['text_title'] = isset($item['text_information'])
                ? wp_strip_all_tags($item['text_information'])
                : '';
        }

        if (!isset($item['text_icon'])) {
            $item['text_icon'] = '';
        } elseif ($item['text_icon'] !== '' && strpos($item['text_icon'], '<') === false) {
            // Legacy bare class name (e.g. "fa-solid fa-bullhorn").
            $item['text_icon'] = '<i class="' . esc_attr(trim($item['text_icon'])) . '"></i>';
        }

        if (!isset($item['text_link_label'])) {
            $item['text_link_label'] = '';
        }

        if (!isset($item['text_link'])) {
            $item['text_link'] = '';
        }

        if (!isset($item['enable_icon'])) {
            $item['enable_icon'] = 0;
        }

        if (!isset($item['image_url'])) {
            $item['image_url'] = '';
        }

        if (!isset($item['image_link'])) {
            $item['image_link'] = '';
        }

        return $item;
    }

    private function get_settings()
    {
        $settings = get_option(self::OPTION_NAME, []);

        if (!is_array($settings)) {
            $settings = [];
        }

        $settings = wp_parse_args($settings, $this->get_defaults());

        if (!empty($settings['items']) && is_array($settings['items'])) {
            $settings['items'] = array_map([$this, 'normalize_item'], $settings['items']);
        }

        return $settings;
    }

    /**
     * 1. Admin Menu
     */
    public function admin_menu()
    {
        add_menu_page(
            '5Pints Ticker',
            '5Pints Ticker',
            'manage_options',
            self::MENU_SLUG,
            [$this, 'settings_page'],
            'dashicons-megaphone',
            80
        );
    }

    /**
     * 2. Register Settings (native WP Settings API)
     */
    public function register_settings()
    {
        register_setting(
            self::SETTINGS_GROUP,
            self::OPTION_NAME,
            [
                'type'              => 'array',
                'sanitize_callback' => [$this, 'sanitize_settings'],
            ]
        );
    }

    public function sanitize_settings($input)
    {
        $input = is_array($input) ? $input : [];
        $output = [];

        $output['maintenance_mode'] = (isset($input['maintenance_mode']) && $input['maintenance_mode'] === 'On')
            ? 'On'
            : 'Off';

        $output['ticker_display_mode'] = (isset($input['ticker_display_mode']) && $input['ticker_display_mode'] === 'specific')
            ? 'specific'
            : 'all';

        $pages = [];
        if (!empty($input['ticker_specific_pages']) && is_array($input['ticker_specific_pages'])) {
            $pages = array_map('intval', $input['ticker_specific_pages']);
        }
        $output['ticker_specific_pages'] = $pages;

        $output['ticker_position'] = (isset($input['ticker_position']) && $input['ticker_position'] === 'bottom')
            ? 'bottom'
            : 'top';

        $speed = isset($input['marquee_speed']) ? intval($input['marquee_speed']) : 1;
        $output['marquee_speed'] = min(3, max(1, $speed));

        $output['ticker_direction'] = (isset($input['ticker_direction']) && $input['ticker_direction'] === 'right')
            ? 'right'
            : 'left';

        foreach (['marquee_bg_color', 'marquee_icon_color', 'marquee_text_color', 'marquee_link_color', 'marquee_link_hover_color', 'ticker_toggle_icon_color'] as $color_field) {
            $output[$color_field] = $this->sanitize_color($input[$color_field] ?? '');
        }

        $output['show_ticker_toggle'] = (isset($input['show_ticker_toggle']) && $input['show_ticker_toggle'] === 'Off')
            ? 'Off'
            : 'On';

        $output['ticker_height'] = min(150, max(20, intval($input['ticker_height'] ?? 36)));

        $output['ticker_font_size'] = min(60, max(8, intval($input['ticker_font_size'] ?? 14)));

        $output['custom_font_url'] = !empty($input['custom_font_url'])
            ? esc_url_raw(trim($input['custom_font_url']))
            : '';

        $output['slide_type'] = (isset($input['slide_type']) && $input['slide_type'] === 'image')
            ? 'image'
            : 'text';

        $output['image_grayscale_hover'] = (isset($input['image_grayscale_hover']) && $input['image_grayscale_hover'] === 'On')
            ? 'On'
            : 'Off';

        $items = [];

        if (!empty($input['items']) && is_array($input['items'])) {
            foreach ($input['items'] as $item) {

                if (!is_array($item)) {
                    continue;
                }

                $text_icon       = $this->sanitize_icon_html($item['text_icon'] ?? '');
                $text_title      = sanitize_text_field($item['text_title'] ?? '');
                $text_link_label = sanitize_text_field($item['text_link_label'] ?? '');
                $text_link       = !empty($item['text_link']) ? esc_url_raw(trim($item['text_link'])) : '';
                $image_url       = !empty($item['image_url']) ? esc_url_raw(trim($item['image_url'])) : '';
                $image_link      = !empty($item['image_link']) ? esc_url_raw(trim($item['image_link'])) : '';

                // Skip completely empty rows.
                if ($text_icon === '' && $text_title === '' && $text_link_label === '' && $image_url === '') {
                    continue;
                }

                $items[] = [
                    'enable_icon'     => !empty($item['enable_icon']) ? 1 : 0,
                    'text_icon'       => $text_icon,
                    'text_title'      => $text_title,
                    'text_link_label' => $text_link_label,
                    'text_link'       => $text_link,
                    'image_url'       => $image_url,
                    'image_link'      => $image_link,
                ];
            }
        }

        $output['items'] = $items;

        return $output;
    }

    /**
     * Allowed markup for pasted Font Awesome icon HTML — covers both the
     * "Copy HTML" (<i>/<span>) and "Copy SVG" (<svg><path>) options.
     */
    private function get_icon_allowed_tags()
    {
        return [
            'i'    => ['class' => true, 'aria-hidden' => true],
            'span' => ['class' => true, 'aria-hidden' => true],
            'svg'  => [
                'class'       => true,
                'viewbox'     => true,
                'viewBox'     => true,
                'xmlns'       => true,
                'aria-hidden' => true,
                'focusable'   => true,
                'role'        => true,
                'width'       => true,
                'height'      => true,
            ],
            'path' => ['d' => true, 'fill' => true],
        ];
    }

    private function sanitize_icon_html($html)
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        return wp_kses($html, $this->get_icon_allowed_tags());
    }

    private function sanitize_color($color)
    {
        $color = trim((string) $color);

        if ($color === '') {
            return '';
        }

        if (preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $color)) {
            return $color;
        }

        if (preg_match('/^rgba?\(\s*[\d.]+\s*,\s*[\d.]+\s*,\s*[\d.]+\s*(,\s*[\d.]+\s*)?\)$/', $color)) {
            return $color;
        }

        return '';
    }

    /**
     * 3. Admin Assets
     */
    public function enqueue_admin($hook)
    {
        if ($hook !== 'toplevel_page_' . self::MENU_SLUG) {
            return;
        }

        wp_enqueue_style('wp-color-picker');

        wp_enqueue_style(
            '5pints-ticker-admin',
            plugin_dir_url(__FILE__) . 'assets/admin.css',
            [],
            $this->asset_version('assets/admin.css')
        );

        wp_enqueue_script(
            '5pints-ticker-admin',
            plugin_dir_url(__FILE__) . 'assets/admin.js',
            ['jquery', 'wp-color-picker'],
            $this->asset_version('assets/admin.js'),
            true
        );

        wp_localize_script('5pints-ticker-admin', 'FivePintsTickerAdmin', [
            'nextIndex' => count($this->get_settings()['items']),
        ]);

        wp_enqueue_media();
    }

    /**
     * Renders a color field with an accompanying opacity slider.
     * The visible color-picker input has no name (it's just the UI);
     * the actual submitted value lives in the hidden .fpt-color-value input,
     * combined by JS into a hex or rgba() string.
     */
    private function render_color_field($option, $key, $value)
    {
        $field_id = 'fpt-color-' . $key;
        ?>
        <div class="fpt-color-control">
            <input
                type="hidden"
                class="fpt-color-value"
                name="<?php echo esc_attr($option); ?>[<?php echo esc_attr($key); ?>]"
                value="<?php echo esc_attr($value); ?>"
            >
            <input type="text" class="fpt-color-picker" id="<?php echo esc_attr($field_id); ?>">
            <label class="fpt-alpha-label">
                Opacity
                <input type="range" class="fpt-alpha-range" min="0" max="100" step="1">
                <span class="fpt-alpha-value">100%</span>
            </label>
        </div>
        <?php
    }

    /**
     * Renders a set of radio choices as a segmented control.
     * $choices is value => label, e.g. ['On' => 'Show', 'Off' => 'Hide'].
     */
    private function render_segmented($option, $key, $choices, $current, $input_class = '')
    {
        ?>
        <div class="fpt-segmented">
            <?php foreach ($choices as $value => $label) : ?>
                <label class="fpt-segmented-option">
                    <input
                        type="radio"
                        class="<?php echo esc_attr($input_class); ?>"
                        name="<?php echo esc_attr($option); ?>[<?php echo esc_attr($key); ?>]"
                        value="<?php echo esc_attr($value); ?>"
                        <?php checked($current, $value); ?>
                    >
                    <span><?php echo esc_html($label); ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <?php
    }

    /**
     * 4. Settings Page
     */
    public function settings_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $settings = $this->get_settings();
        $pages    = get_pages(['sort_column' => 'post_title']);
        $option   = self::OPTION_NAME;
        ?>
        <div class="wrap fivepints-ticker-settings">

            <div class="fpt-page-header">
                <div class="fpt-page-header-icon">
                    <span class="dashicons dashicons-megaphone"></span>
                </div>
                <div>
                    <h1>5Pints Ticker</h1>
                    <p class="fpt-page-subtitle">Configure the announcement ticker shown across your site.</p>
                </div>
            </div>

            <form method="post" action="options.php" class="fpt-form">
                <?php settings_fields(self::SETTINGS_GROUP); ?>

                <details class="fpt-card" open>
                    <summary class="fpt-card-header">
                        <span class="dashicons dashicons-visibility"></span>
                        <h2>Display</h2>
                        <span class="dashicons dashicons-arrow-down-alt2 fpt-card-chevron"></span>
                    </summary>
                    <div class="fpt-card-body">

                        <div class="fpt-field">
                            <label class="fpt-field-label">Visibility</label>
                            <div class="fpt-field-control">
                                <?php $this->render_segmented($option, 'maintenance_mode', ['On' => 'On', 'Off' => 'Off'], $settings['maintenance_mode']); ?>
                            </div>
                        </div>

                        <div class="fpt-field">
                            <label class="fpt-field-label">Display on these pages</label>
                            <div class="fpt-field-control">
                                <?php $this->render_segmented($option, 'ticker_display_mode', ['all' => 'All Pages', 'specific' => 'Specific Pages Only'], $settings['ticker_display_mode'], 'fpt-display-mode'); ?>
                            </div>
                        </div>

                        <div class="fpt-field fpt-specific-pages-row" <?php echo $settings['ticker_display_mode'] === 'specific' ? '' : 'style="display:none;"'; ?>>
                            <label class="fpt-field-label">Select Pages</label>
                            <div class="fpt-field-control">
                                <select name="<?php echo esc_attr($option); ?>[ticker_specific_pages][]" multiple size="6" class="fpt-select">
                                    <?php foreach ($pages as $page) : ?>
                                        <option value="<?php echo esc_attr($page->ID); ?>" <?php selected(in_array($page->ID, $settings['ticker_specific_pages'], true)); ?>>
                                            <?php echo esc_html($page->post_title); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="fpt-description">Hold Ctrl/Cmd to select multiple pages.</p>
                            </div>
                        </div>

                        <div class="fpt-field">
                            <label class="fpt-field-label">Position</label>
                            <div class="fpt-field-control">
                                <?php $this->render_segmented($option, 'ticker_position', ['top' => 'Top of Page', 'bottom' => 'Bottom of Page'], $settings['ticker_position']); ?>
                            </div>
                        </div>

                    </div>
                </details>

                <details class="fpt-card" open>
                    <summary class="fpt-card-header">
                        <span class="dashicons dashicons-list-view"></span>
                        <h2>Items <span class="fpt-card-header-count" id="fpt-items-count"><?php echo count($settings['items']); ?></span></h2>
                        <span class="dashicons dashicons-arrow-down-alt2 fpt-card-chevron"></span>
                    </summary>
                    <div class="fpt-card-body">

                        <div class="fpt-field">
                            <label class="fpt-field-label">Slide Content</label>
                            <div class="fpt-field-control">
                                <?php $this->render_segmented($option, 'slide_type', ['text' => 'Text & Icon', 'image' => 'Images'], $settings['slide_type'], 'fpt-slide-type'); ?>
                                <p class="fpt-description">Choose whether each slide shows text/icon content or an image.</p>
                            </div>
                        </div>

                        <div class="fpt-field fpt-image-grayscale-row" <?php echo $settings['slide_type'] === 'image' ? '' : 'style="display:none;"'; ?>>
                            <label class="fpt-field-label">Grayscale Until Hover</label>
                            <div class="fpt-field-control">
                                <?php $this->render_segmented($option, 'image_grayscale_hover', ['On' => 'On', 'Off' => 'Off'], $settings['image_grayscale_hover']); ?>
                                <p class="fpt-description">Images display in grayscale and reveal full color on hover — like a logo carousel.</p>
                            </div>
                        </div>

                        <div id="fpt-items-repeater" data-slide-type="<?php echo esc_attr($settings['slide_type']); ?>">
                            <?php if (!empty($settings['items'])) : ?>
                                <?php foreach ($settings['items'] as $index => $item) : ?>
                                    <?php $this->render_item_row($option, $index, $item); ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <button type="button" class="fpt-add-row-button" id="fpt-add-row">
                            <span class="dashicons dashicons-plus-alt2"></span>
                            Add Item
                        </button>

                    </div>
                </details>

                <details class="fpt-card" open>
                    <summary class="fpt-card-header">
                        <span class="dashicons dashicons-leftright"></span>
                        <h2>Marquee</h2>
                        <span class="dashicons dashicons-arrow-down-alt2 fpt-card-chevron"></span>
                    </summary>
                    <div class="fpt-card-body">

                        <div class="fpt-field">
                            <label class="fpt-field-label">Speed</label>
                            <div class="fpt-field-control">
                                <input type="number" min="1" max="3" name="<?php echo esc_attr($option); ?>[marquee_speed]" value="<?php echo esc_attr($settings['marquee_speed']); ?>" class="fpt-number-input">
                                <p class="fpt-description">1 – Slow. 2 – Moderate. 3 – Fast</p>
                            </div>
                        </div>

                        <div class="fpt-field">
                            <label class="fpt-field-label">Height</label>
                            <div class="fpt-field-control">
                                <input type="number" min="20" max="150" name="<?php echo esc_attr($option); ?>[ticker_height]" value="<?php echo esc_attr($settings['ticker_height']); ?>" class="fpt-number-input">
                                <p class="fpt-description">Height of the ticker bar, in pixels.</p>
                            </div>
                        </div>

                        <div class="fpt-field">
                            <label class="fpt-field-label">Font Size</label>
                            <div class="fpt-field-control">
                                <input type="number" min="8" max="60" name="<?php echo esc_attr($option); ?>[ticker_font_size]" value="<?php echo esc_attr($settings['ticker_font_size']); ?>" class="fpt-number-input">
                                <p class="fpt-description">Size of the ticker text, in pixels.</p>
                            </div>
                        </div>

                        <div class="fpt-field">
                            <label class="fpt-field-label">Custom Font</label>
                            <div class="fpt-field-control">
                                <div class="fpt-font-upload">
                                    <input
                                        type="hidden"
                                        id="fpt-custom-font-url"
                                        name="<?php echo esc_attr($option); ?>[custom_font_url]"
                                        value="<?php echo esc_attr($settings['custom_font_url']); ?>"
                                    >
                                    <button type="button" class="fpt-upload-font-button" id="fpt-upload-font">
                                        <span class="dashicons dashicons-upload"></span>
                                        <?php echo $settings['custom_font_url'] ? 'Change Font' : 'Upload Font'; ?>
                                    </button>
                                    <span class="fpt-font-filename" id="fpt-font-filename">
                                        <?php echo $settings['custom_font_url'] ? esc_html(basename(wp_parse_url($settings['custom_font_url'], PHP_URL_PATH))) : 'No font selected'; ?>
                                    </span>
                                    <button type="button" class="fpt-remove-font-button" id="fpt-remove-font" <?php echo $settings['custom_font_url'] ? '' : 'style="display:none;"'; ?>>
                                        <span class="dashicons dashicons-no-alt"></span>
                                    </button>
                                </div>
                                <p class="fpt-description">Upload a .woff2, .woff, .ttf, or .otf file. Leave empty to use the theme's default font.</p>
                            </div>
                        </div>

                        <div class="fpt-field">
                            <label class="fpt-field-label">Direction</label>
                            <div class="fpt-field-control">
                                <?php $this->render_segmented($option, 'ticker_direction', ['right' => 'Right to Left', 'left' => 'Left to Right'], $settings['ticker_direction']); ?>
                            </div>
                        </div>

                        <div class="fpt-field">
                            <label class="fpt-field-label">Background Color</label>
                            <div class="fpt-field-control"><?php $this->render_color_field($option, 'marquee_bg_color', $settings['marquee_bg_color']); ?></div>
                        </div>

                        <div class="fpt-field">
                            <label class="fpt-field-label">Icon Color</label>
                            <div class="fpt-field-control"><?php $this->render_color_field($option, 'marquee_icon_color', $settings['marquee_icon_color']); ?></div>
                        </div>

                        <div class="fpt-field">
                            <label class="fpt-field-label">Text Color</label>
                            <div class="fpt-field-control"><?php $this->render_color_field($option, 'marquee_text_color', $settings['marquee_text_color']); ?></div>
                        </div>

                        <div class="fpt-field">
                            <label class="fpt-field-label">Link Color</label>
                            <div class="fpt-field-control"><?php $this->render_color_field($option, 'marquee_link_color', $settings['marquee_link_color']); ?></div>
                        </div>

                        <div class="fpt-field">
                            <label class="fpt-field-label">Link Hover Color</label>
                            <div class="fpt-field-control"><?php $this->render_color_field($option, 'marquee_link_hover_color', $settings['marquee_link_hover_color']); ?></div>
                        </div>

                    </div>
                </details>

                <details class="fpt-card" open>
                    <summary class="fpt-card-header">
                        <span class="dashicons dashicons-hidden"></span>
                        <h2>Toggle Button</h2>
                        <span class="dashicons dashicons-arrow-down-alt2 fpt-card-chevron"></span>
                    </summary>
                    <div class="fpt-card-body">

                        <div class="fpt-field">
                            <label class="fpt-field-label">Show Toggle Button</label>
                            <div class="fpt-field-control">
                                <?php $this->render_segmented($option, 'show_ticker_toggle', ['On' => 'Show', 'Off' => 'Hide'], $settings['show_ticker_toggle']); ?>
                                <p class="fpt-description">The small tab (<code>#ticker-toggle</code>) that lets visitors collapse the ticker. Hiding it means the ticker can't be dismissed.</p>
                            </div>
                        </div>

                        <div class="fpt-field">
                            <label class="fpt-field-label">Toggle Icon Color</label>
                            <div class="fpt-field-control">
                                <?php $this->render_color_field($option, 'ticker_toggle_icon_color', $settings['ticker_toggle_icon_color']); ?>
                                <p class="fpt-description">Colors the chevron icon inside the toggle tab. The tab's background always matches the ticker's Background Color above.</p>
                            </div>
                        </div>

                    </div>
                </details>

                <div class="fpt-submit-bar">
                    <?php submit_button('Save Changes', 'primary', 'submit', false); ?>
                </div>

            </form>
        </div>

        <script type="text/template" id="fpt-row-template">
            <?php $this->render_item_row($option, '__INDEX__', ['enable_icon' => 0, 'text_icon' => '', 'text_title' => '', 'text_link_label' => '', 'text_link' => '', 'image_url' => '', 'image_link' => '']); ?>
        </script>
        <?php
    }

    /**
     * Renders a single repeater row.
     */
    private function render_item_row($option, $index, $item)
    {
        $row_id = 'fpt-item-' . $index;
        ?>
        <div class="fpt-item-row" data-index="<?php echo esc_attr($index); ?>" id="<?php echo esc_attr($row_id); ?>">
            <div class="fpt-item-row-header">
                <span class="fpt-item-badge"><!--Item--></span>
                <button type="button" class="fpt-remove-row" aria-label="Remove item">
                    <span class="dashicons dashicons-trash"></span>
                </button>
            </div>

            <div class="fpt-item-row-body">

                <div class="fpt-field fpt-mode-text">
                    <label class="fpt-field-label">Display Icon</label>
                    <div class="fpt-field-control">
                        <label class="fpt-checkbox">
                            <input type="checkbox" name="<?php echo esc_attr($option); ?>[items][<?php echo esc_attr($index); ?>][enable_icon]" value="1" <?php checked(!empty($item['enable_icon'])); ?>>
                            Enable icon for this item
                        </label>
                    </div>
                </div>

                <div class="fpt-field fpt-mode-text">
                    <label class="fpt-field-label">Icon HTML</label>
                    <div class="fpt-field-control">
                        <input type="text" class="fpt-text-input" placeholder='&lt;i class="fa-solid fa-bullhorn"&gt;&lt;/i&gt;' name="<?php echo esc_attr($option); ?>[items][<?php echo esc_attr($index); ?>][text_icon]" value="<?php echo esc_attr($item['text_icon'] ?? ''); ?>">
                        <p class="fpt-description">Go to <a href="https://fontawesome.com/search" target="_blank">Font Awesome</a>, open an icon, and paste its "Copy HTML" (or "Copy SVG") code here — e.g. <code>&lt;i class="fa-solid fa-bullhorn"&gt;&lt;/i&gt;</code>.</p>
                    </div>
                </div>

                <div class="fpt-field fpt-mode-text">
                    <label class="fpt-field-label">Text Title</label>
                    <div class="fpt-field-control">
                        <input type="text" class="fpt-text-input fpt-text-input-wide" name="<?php echo esc_attr($option); ?>[items][<?php echo esc_attr($index); ?>][text_title]" value="<?php echo esc_attr($item['text_title'] ?? ''); ?>">
                    </div>
                </div>

                <div class="fpt-field fpt-mode-text">
                    <label class="fpt-field-label">Link Text</label>
                    <div class="fpt-field-control">
                        <input type="text" class="fpt-text-input fpt-text-input-wide" placeholder="e.g. Learn More" name="<?php echo esc_attr($option); ?>[items][<?php echo esc_attr($index); ?>][text_link_label]" value="<?php echo esc_attr($item['text_link_label'] ?? ''); ?>">
                        <p class="fpt-description">Optional. This text (not the Text Title) becomes clickable when a Text Link is set below.</p>
                    </div>
                </div>

                <div class="fpt-field fpt-mode-text">
                    <label class="fpt-field-label">Text Link (Optional)</label>
                    <div class="fpt-field-control">
                        <input type="text" class="fpt-text-input fpt-text-input-wide" placeholder="https://example.com OR /example" name="<?php echo esc_attr($option); ?>[items][<?php echo esc_attr($index); ?>][text_link]" value="<?php echo esc_attr($item['text_link'] ?? ''); ?>">
                        <p class="fpt-description">If set, the Link Text above becomes a clickable link.</p>
                    </div>
                </div>
				
				<div class="fpt-field fpt-mode-image">
                    <label class="fpt-field-label">Image</label>
                    <div class="fpt-field-control">
                        <div class="fpt-image-upload">
                            <input
                                type="hidden"
                                class="fpt-image-url-input"
                                name="<?php echo esc_attr($option); ?>[items][<?php echo esc_attr($index); ?>][image_url]"
                                value="<?php echo esc_attr($item['image_url'] ?? ''); ?>"
                            >
                            <span class="fpt-image-preview" <?php echo !empty($item['image_url']) ? '' : 'style="display:none;"'; ?>>
                                <?php if (!empty($item['image_url'])) : ?>
                                    <img src="<?php echo esc_url($item['image_url']); ?>" alt="">
                                <?php endif; ?>
                            </span>
                            <button type="button" class="fpt-upload-image-button">
                                <span class="dashicons dashicons-format-image"></span>
                                <?php echo !empty($item['image_url']) ? 'Change Image' : 'Upload Image'; ?>
                            </button>
                            <button type="button" class="fpt-remove-image-button" <?php echo !empty($item['image_url']) ? '' : 'style="display:none;"'; ?>>
                                <span class="dashicons dashicons-no-alt"></span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="fpt-field fpt-mode-image">
                    <label class="fpt-field-label">Image Link (Optional)</label>
                    <div class="fpt-field-control">
                        <input type="text" class="fpt-text-input fpt-text-input-wide" placeholder="https://example.com OR /example" name="<?php echo esc_attr($option); ?>[items][<?php echo esc_attr($index); ?>][image_link]" value="<?php echo esc_attr($item['image_link'] ?? ''); ?>">
                        <p class="fpt-description">If set, clicking the image opens this link in a new tab.</p>
                    </div>
                </div>

            </div>
        </div>
        <?php
    }

    /**
     * 5. Enqueue Frontend Styles
     */
    public function enqueue_frontend()
    {
        wp_enqueue_style(
            '5pints-ticker',
            plugin_dir_url(__FILE__) . '5pints-ticker.css',
            [],
            $this->asset_version('5pints-ticker.css')
        );

        wp_enqueue_style(
            '5pints-fontawesome',
            plugin_dir_url(__FILE__) . 'fontawesome/css/all.min.css',
            [],
            '7.0.1'
        );

        wp_add_inline_style('5pints-ticker', $this->get_dynamic_css($this->get_settings()));
    }

    /**
     * Builds the CSS that can't live in the static stylesheet because it
     * depends on saved settings: bar height, font size, and an optional
     * @font-face for the uploaded custom font. The static stylesheet reads
     * these through CSS custom properties (with the original hardcoded
     * values as fallbacks), so nothing breaks if this is ever empty.
     */
    private function get_dynamic_css($settings)
    {
        $height    = intval($settings['ticker_height']);
        $font_size = intval($settings['ticker_font_size']);
        $font_var  = 'inherit';
        $css       = '';

        if (!empty($settings['custom_font_url'])) {
            $font_url = esc_url_raw($settings['custom_font_url']);
            $path     = wp_parse_url($font_url, PHP_URL_PATH);
            $ext      = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));

            $format_map = [
                'woff2' => 'woff2',
                'woff'  => 'woff',
                'ttf'   => 'truetype',
                'otf'   => 'opentype',
            ];
            $format = $format_map[$ext] ?? 'woff2';

            $css .= "@font-face{font-family:'FPTCustomFont';src:url('" . esc_url($font_url) . "') format('" . $format . "');font-weight:normal;font-style:normal;font-display:swap;}";
            $font_var = "'FPTCustomFont', sans-serif";
        }

        $css .= ":root{--fpt-ticker-height:{$height}px;--fpt-font-size:{$font_size}px;--fpt-font-family:{$font_var};}";

        return $css;
    }

    /**
     * 6. Render Ticker Frontend
     */
    public function render_ticker()
    {
        $settings = $this->get_settings();

        if ($settings['maintenance_mode'] !== 'On' || empty($settings['items'])) {
            return;
        }

        if ($settings['ticker_display_mode'] === 'specific') {
            $current_page_id = get_queried_object_id();

            if (empty($settings['ticker_specific_pages']) || !in_array($current_page_id, $settings['ticker_specific_pages'], true)) {
                return;
            }
        }

		$messages         	= $settings['items'];
		$marquee_speed		= $settings['marquee_speed'];
		$direction        	= $settings['ticker_direction'];
		$bg_color         	= $settings['marquee_bg_color'] ?: '#000000';
		$icon_color       	= $settings['marquee_icon_color'];
		$text_color       	= $settings['marquee_text_color'] ?: '#ffffff';
		$link_color       	= $settings['marquee_link_color'];
		$link_hover_color 	= $settings['marquee_link_hover_color'];
		$ticker_position  	= $settings['ticker_position'];
        $show_toggle       	= $settings['show_ticker_toggle'] !== 'Off';
        $toggle_icon_color 	= $settings['ticker_toggle_icon_color'] ?: $icon_color;
        $slide_type        	= $settings['slide_type'] === 'image' ? 'image' : 'text';
        $image_grayscale   	= $settings['image_grayscale_hover'] === 'On';
        ?>

        <?php if ($show_toggle) : ?>
            <div id="ticker-toggle" style="background-color: <?php echo esc_attr($bg_color); ?>; color: <?php echo esc_attr($toggle_icon_color); ?>;">
                <i class="fa-solid fa-chevron-down"></i>
            </div>
        <?php endif; ?>
        <div class="announcement-ticker" style="background-color: <?php echo esc_attr($bg_color); ?>;" data-ticker-position="<?php echo esc_attr($ticker_position); ?>">
            <div class="announcement-marquee" data-speed="<?php echo esc_attr($marquee_speed); ?>" data-direction="<?php echo esc_attr($direction); ?>">

                <div class="announcement-marquee-inner">
                    <?php foreach ($messages as $msg) : ?>
                        <?php if ($slide_type === 'image') : ?>
                            <?php if (empty($msg['image_url'])) : ?>
                                <?php continue; ?>
                            <?php endif; ?>
                            <div class="fpt-image-slide<?php echo $image_grayscale ? ' fpt-grayscale' : ''; ?>">
                                <?php if (!empty($msg['image_link'])) : ?>
                                    <a href="<?php echo esc_url($msg['image_link']); ?>" target="_blank" rel="noopener noreferrer">
                                        <img src="<?php echo esc_url($msg['image_url']); ?>" alt="">
                                    </a>
                                <?php else : ?>
                                    <img src="<?php echo esc_url($msg['image_url']); ?>" alt="">
                                <?php endif; ?>
                            </div>
                        <?php else : ?>
                            <?php if (empty($msg['text_title']) && empty($msg['text_link_label']) && empty($msg['text_icon'])) : ?>
                                <?php continue; ?>
                            <?php endif; ?>
                            <div>
                                <?php if (!empty($msg['enable_icon']) && !empty($msg['text_icon'])) : ?>
                                    <div style="color: <?php echo esc_attr($icon_color); ?>;"><?php echo wp_kses($msg['text_icon'], $this->get_icon_allowed_tags()); ?></div>
                                <?php endif; ?>

                                <div class="fpt-item-text" style="color: <?php echo esc_attr($text_color); ?>; --link-color:<?php echo esc_attr($link_color); ?>; --link-hover-color:<?php echo esc_attr($link_hover_color); ?>;">
                                    <?php if (!empty($msg['text_title'])) : ?>
                                        <span><?php echo esc_html($msg['text_title']); ?></span>
                                    <?php endif; ?>

                                    <?php if (!empty($msg['text_link_label'])) : ?>
                                        <?php if (!empty($msg['text_link'])) : ?>
                                            <a href="<?php echo esc_url($msg['text_link']); ?>"><?php echo esc_html($msg['text_link_label']); ?></a>
                                        <?php else : ?>
                                            <span><?php echo esc_html($msg['text_link_label']); ?></span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

            </div>
        </div>

        <script>
        document.addEventListener("DOMContentLoaded", function() {
            const tickerToggle = document.getElementById('ticker-toggle');
            const ticker = document.querySelector('.announcement-ticker');

            if (tickerToggle) {
                tickerToggle.addEventListener('click', () => {
                    document.body.classList.toggle('ticker-toggled');
                });
            }

            if (ticker) {
                <?php if ($ticker_position === 'bottom') : ?>
                    document.querySelector('body').classList.add('ticker-bottom');
                <?php else : ?>
                    if (tickerToggle) {
                        document.body.prepend(tickerToggle);
                    }
                    document.body.prepend(ticker);
                    document.querySelector('body').classList.add('ticker-top');
                <?php endif; ?>
            }

            const marquees = document.querySelectorAll(".announcement-marquee");

            marquees.forEach(function(element) {

				// SPEED: Duration of one complete marquee cycle in seconds
				const speedSetting = parseInt(element.dataset.speed, 10);

				const speedMap = {
					1: 130, // Slow
					2: 110, // Moderate
					3: 80,  // Fast
					4: 40   // Fastest
				};

				const duration = speedMap[speedSetting] || 110;

				// DIRECTION: left or right
				const direction = element.dataset.direction || "left";

				let tick = 0;

				// DUPLICATE CONTENT
				element.innerHTML += element.innerHTML;
				element.innerHTML += element.innerHTML;

				const innerTags = element.querySelectorAll(".announcement-marquee-inner");

				innerTags.forEach((inner, index) => {
					inner.style.left = inner.offsetWidth * index + "px";
				});

				let paused = false;

				element.addEventListener("mouseenter", () => paused = true);
				element.addEventListener("mouseleave", () => paused = false);

				let lastTime = performance.now();

				const animateTicker = function(currentTime) {

					// Calculate time since the previous frame
					const deltaTime = currentTime - lastTime;
					lastTime = currentTime;

					if (!paused) {

						// Use the actual marquee width
						const width = innerTags[0].offsetWidth;

						// Pixels to move during this frame.
						// duration = seconds for one complete cycle.
						const pixelsPerSecond = width / duration;
						const movement = pixelsPerSecond * (deltaTime / 1000);

						// LEFT → tick increases
						// RIGHT → tick decreases
						tick += direction === "right"
							? -movement
							: movement;

						innerTags.forEach((inner, index) => {

							const innerWidth = inner.offsetWidth;

							// Keep ticker looping smoothly
							const normalizedMarqueeX =
								((tick % innerWidth) + innerWidth) % innerWidth;

							const pos =
								innerWidth * (index - 1) + normalizedMarqueeX;

							inner.style.left = pos + "px";
						});
					}

					requestAnimationFrame(animateTicker);
				};

				requestAnimationFrame(animateTicker);
			});

        });
        </script>
        <?php
    }
}

new FivePints_Ticker();
