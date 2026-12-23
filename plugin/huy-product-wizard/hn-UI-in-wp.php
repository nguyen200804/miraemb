<?php
/**
 * Admin settings page for HN Product Custom Wizard
 */

if (!defined('ABSPATH')) {
    exit;
}

// FIX: Define fallback for hn_is_pro to prevent Fatal Error
if (!function_exists('hn_is_pro')) {
    function hn_is_pro()
    {
        return false;
    }
}

/**
 * Enqueue CSS và JS cho admin page
 */
add_action('admin_enqueue_scripts', function ($hook_suffix) {
    // Chỉ load trên trang settings của plugin
    if ($hook_suffix !== 'toplevel_page_huy-product-wizard-settings') {
        return;
    }

    // Enqueue jQuery (sẵn có trong WordPress)
    wp_enqueue_script('jquery');

    // Enqueue Media Uploader
    wp_enqueue_media();

    // Enqueue CSS cho admin settings page
    $css_url = plugin_dir_url(__FILE__) . 'assets/css/admin-settings.css';
    $css_path = plugin_dir_path(__FILE__) . 'assets/css/admin-settings.css';
    if (file_exists($css_path)) {
        wp_enqueue_style(
            'huy-product-wizard-admin-settings',
            $css_url,
            array(),
            filemtime($css_path)
        );
    }

    // Enqueue JS cho admin settings page
    $js_url = plugin_dir_url(__FILE__) . 'assets/js/admin-settings.js';
    $js_path = plugin_dir_path(__FILE__) . 'assets/js/admin-settings.js';
    if (file_exists($js_path)) {
        wp_enqueue_script(
            'huy-product-wizard-admin-settings',
            $js_url,
            array('jquery'),
            filemtime($js_path),
            true
        );
    }
});

/**
 * Đăng ký menu "HN Product Wizard" trong sidebar admin.
 */
add_action('admin_menu', function () {
    add_menu_page(
        'HN Product Wizard',
        'HN Product Wizard',
        'manage_options',
        'huy-product-wizard-settings',
        'hn_render_settings_page',
        'dashicons-art',
        58
    );
});

/**
 * Đăng ký các option & field cho trang cấu hình.
 */
add_action('admin_init', function () {
    if (!current_user_can('manage_options')) {
        return;
    }

    // === GROUP 1: ADVANCED SETTINGS (hn_pw_advanced_settings) ===
    register_setting('hn_pw_advanced_settings', 'hn_icon_folder_id', array(
        'type' => 'integer',
        'sanitize_callback' => 'absint',
        'default' => 4,
    ));

    // Register License Key Setting (Keep in main or separate? logic uses custom handle, but let's keep in advanced for consistency if needed, or main)
    register_setting('hn_pw_settings', 'hn_wizard_license_key', array(
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => '',
    ));

    register_setting('hn_pw_advanced_settings', 'hn_icon_attribute_name', array(
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => 'Icon',
    ));

    register_setting('hn_pw_advanced_settings', 'hn_icon_attribute_slug', array(
        'type' => 'string',
        'sanitize_callback' => 'sanitize_title',
        'default' => 'icon',
    ));

    // Advanced Settings - Extra Icon Pricing
    register_setting('hn_pw_advanced_settings', 'hn_extra_icon_free_limit', array(
        'type' => 'integer',
        'sanitize_callback' => 'absint',
        'default' => 2,
    ));

    register_setting('hn_pw_advanced_settings', 'hn_extra_icon_price', array(
        'type' => 'integer',
        'sanitize_callback' => 'absint',
        'default' => 10000,
    ));

    // Advanced Settings - Font
    register_setting('hn_pw_advanced_settings', 'hn_font_attribute_name', ['type' => 'string', 'default' => 'Font', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_advanced_settings', 'hn_font_attribute_slug', ['type' => 'string', 'default' => 'font', 'sanitize_callback' => 'sanitize_title']);

    // Advanced Settings - Color Text
    register_setting('hn_pw_advanced_settings', 'hn_colortext_folder_id', ['type' => 'integer', 'default' => 0, 'sanitize_callback' => 'absint']);
    register_setting('hn_pw_advanced_settings', 'hn_colortext_attribute_name', ['type' => 'string', 'default' => 'Color Text', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_advanced_settings', 'hn_colortext_attribute_slug', ['type' => 'string', 'default' => 'color-text', 'sanitize_callback' => 'sanitize_title']);

    // Advanced Settings - Variation
    register_setting('hn_pw_advanced_settings', 'hn_variation_attribute_name', ['type' => 'string', 'default' => 'Kiểu hiển thị', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_advanced_settings', 'hn_variation_attribute_slug', ['type' => 'string', 'default' => 'kieu-hien-thi', 'sanitize_callback' => 'sanitize_title']);
    register_setting('hn_pw_advanced_settings', 'hn_variation_term_1', ['type' => 'string', 'default' => 'Text', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_advanced_settings', 'hn_variation_term_2', ['type' => 'string', 'default' => 'Text + Icon', 'sanitize_callback' => 'sanitize_text_field']);

    // === GROUP 2: INTERFACE SETTINGS (hn_pw_interface_settings) ===
    // Button Texts
    register_setting('hn_pw_interface_settings', 'hn_btn_start', ['type' => 'string', 'default' => 'BẮT ĐẦU THIẾT KẾ', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_interface_settings', 'hn_btn_back', ['type' => 'string', 'default' => '⟵ Quay lại', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_interface_settings', 'hn_btn_next', ['type' => 'string', 'default' => 'Tiếp theo', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_interface_settings', 'hn_btn_finish', ['type' => 'string', 'default' => 'Hoàn tất thiết kế', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_interface_settings', 'hn_tab_icons_label', ['type' => 'string', 'default' => 'Icon có sẵn', 'sanitize_callback' => 'sanitize_text_field']);


    // New Button Texts (Step 3 & 4)
    register_setting('hn_pw_interface_settings', 'hn_btn_step3_front', ['type' => 'string', 'default' => 'Mặt trước', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_interface_settings', 'hn_btn_step3_back', ['type' => 'string', 'default' => 'Mặt sau', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_interface_settings', 'hn_btn_step3_add_text', ['type' => 'string', 'default' => 'Thêm Text', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_interface_settings', 'hn_btn_step3_add_icon', ['type' => 'string', 'default' => 'Thêm Icon', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_interface_settings', 'hn_btn_back_edit', ['type' => 'string', 'default' => '⟵ Quay lại sửa', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_interface_settings', 'hn_btn_add_to_cart', ['type' => 'string', 'default' => 'Thêm vào giỏ hàng', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_interface_settings', 'hn_btn_checkout', ['type' => 'string', 'default' => 'Thanh toán', 'sanitize_callback' => 'sanitize_text_field']);

    // Notes
    register_setting('hn_pw_interface_settings', 'hn_note_price', ['type' => 'string', 'default' => '(*) Giá sản phẩm chưa bao gồm phí ship', 'sanitize_callback' => 'wp_kses_post']);
    register_setting('hn_pw_interface_settings', 'hn_note_demo', ['type' => 'string', 'default' => '(*) Demo sản phẩm chỉ mang tính tương đối để hình dung font chữ, màu chữ, icon. Vị trí và kích cỡ thực tế sẽ được căn chỉnh theo tỉ lệ của sản phẩm và độ dài của chữ, đảm bảo tính thẩm mỹ của hình.', 'sanitize_callback' => 'wp_kses_post']);
    register_setting('hn_pw_interface_settings', 'hn_note_step4', ['type' => 'string', 'default' => '', 'sanitize_callback' => 'wp_kses_post']);
    register_setting('hn_pw_interface_settings', 'hn_time_finished_text', ['type' => 'string', 'default' => '(*) Đơn hàng sẽ được hoàn thiện sau khoảng {time} ngày (Chưa kể thời gian ship)', 'sanitize_callback' => 'wp_kses_post']);

    // Colors
    register_setting('hn_pw_interface_settings', 'hn_custom_css_btn', array(
        'type' => 'string',
        'sanitize_callback' => 'wp_strip_all_tags', // Don't strip too much if user wants full CSS, but safety first
        'default' => '',
    ));

    register_setting('hn_pw_interface_settings', 'hn_color_primary', ['type' => 'string', 'default' => '#452a15', 'sanitize_callback' => 'sanitize_hex_color']);
    register_setting('hn_pw_interface_settings', 'hn_color_accent', ['type' => 'string', 'default' => '#e9d2c7', 'sanitize_callback' => 'sanitize_hex_color']);

    // Layout Settings
    register_setting('hn_pw_interface_settings', 'hn_wizard_layout_style', ['type' => 'string', 'default' => 'floating', 'sanitize_callback' => 'sanitize_text_field']);
    register_setting('hn_pw_interface_settings', 'hn_show_tb_font', ['type' => 'boolean', 'default' => true]);
    register_setting('hn_pw_interface_settings', 'hn_show_tb_color', ['type' => 'boolean', 'default' => true]);
    register_setting('hn_pw_interface_settings', 'hn_show_tb_size', ['type' => 'boolean', 'default' => true]);
    register_setting('hn_pw_interface_settings', 'hn_show_tb_delete', ['type' => 'boolean', 'default' => true]);
    register_setting('hn_pw_interface_settings', 'hn_toolbar_custom_css', ['type' => 'string', 'default' => '', 'sanitize_callback' => 'wp_strip_all_tags']);

    // Register Step 2 Styling Settings
    register_setting('hn_pw_interface_settings', 'hn_step2_card_bg', ['type' => 'string', 'default' => '#c9c6bf', 'sanitize_callback' => 'sanitize_hex_color']);
    register_setting('hn_pw_interface_settings', 'hn_opt_selected_bg', ['type' => 'string', 'default' => '#000000', 'sanitize_callback' => 'sanitize_hex_color']);
    register_setting('hn_pw_interface_settings', 'hn_opt_selected_text', ['type' => 'string', 'default' => '#ffffff', 'sanitize_callback' => 'sanitize_hex_color']);
    // Unselected Option Styling
    register_setting('hn_pw_interface_settings', 'hn_opt_bg', ['type' => 'string', 'default' => '#ffffff', 'sanitize_callback' => 'sanitize_hex_color']);
    register_setting('hn_pw_interface_settings', 'hn_opt_text', ['type' => 'string', 'default' => '#000000', 'sanitize_callback' => 'sanitize_hex_color']);

    // Messages
    add_settings_section(
        'hn_pw_main_section',
        __('Quản lý icon', 'huy-product-wizard'),
        function () {
    ?>
            <div style="background: #e3f2fd; border-left: 4px solid #2271b1; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
                <p style="margin: 0 0 10px 0; font-weight: 600; color: #1d2327;">
                    <?php esc_html_e('ℹ️ Thông tin:', 'huy-product-wizard'); ?>
                </p>
                <p style="margin: 0; color: #646970; line-height: 1.6;">
                    <?php esc_html_e('Các cài đặt dưới đây chỉ dùng khi bạn muốn tùy chỉnh tên/slug khác với mặc định. Nếu đã chạy "Setup tự động", bạn KHÔNG CẦN thay đổi các giá trị này.', 'huy-product-wizard'); ?>
                </p>
            </div>
            <?php
        }
            ,
            'huy-product-wizard-settings'
        );





        // ===== HƯỚNG DẪN SHORTCODE (Đã chuyển sang tab riêng) =====
        // Phần code hướng dẫn shortcode đã được xóa ở đây để chuyển sang tab "Hướng dẫn sử dụng"
    



        // ===== HANDLE ACTIONS: SAVE LICENSE KEY (New Location) =====
        if (isset($_POST['hn_save_license_nonce']) && wp_verify_nonce($_POST['hn_save_license_nonce'], 'hn_save_license_action')) {
            if (isset($_POST['hn_save_license_key_submit'])) {
                $new_key = isset($_POST['hn_wizard_license_key']) ? sanitize_text_field($_POST['hn_wizard_license_key']) : '';
                update_option('hn_wizard_license_key', $new_key);
                add_settings_error('hn_pw_settings', 'hn_license_success', __('Đã lưu mã kích hoạt PRO thành công!', 'huy-product-wizard'), 'success');
            }
        }


        // ===== HANDLE ACTIONS: CREATE TERM =====
        if (isset($_POST['hn_create_term_nonce']) && wp_verify_nonce($_POST['hn_create_term_nonce'], 'hn_create_term_action')) {
            if (isset($_POST['hn_create_term_submit'])) {
                $taxonomy = sanitize_text_field($_POST['term_taxonomy']);
                $name = sanitize_text_field($_POST['term_name']);
                // Nếu không nhập slug, tự động tạo từ tên
                $slug = !empty($_POST['term_slug']) ? sanitize_title($_POST['term_slug']) : sanitize_title($name);

                if ($taxonomy && $name) {
                    if (!taxonomy_exists($taxonomy)) {
                        add_settings_error('hn_pw_settings', 'hn_term_error', __('Taxonomy không tồn tại. Hãy chạy Setup tự động trước.', 'huy-product-wizard'), 'error');
                    }
                    else {
                        $result = wp_insert_term($name, $taxonomy, array('slug' => $slug));
                        if (is_wp_error($result)) {
                            add_settings_error('hn_pw_settings', 'hn_term_error', __('Lỗi khi tạo attribute: ', 'huy-product-wizard') . $result->get_error_message(), 'error');
                        }
                        else {
                            add_settings_error('hn_pw_settings', 'hn_term_success', __('Đã tạo thành công attribute: ', 'huy-product-wizard') . $name, 'success');
                        }
                    }
                }
            }
        }

    // ===== SECTION 2: FONT – UPLOAD FILE FONT RIÊNG (Đã xóa để dùng tab Font riêng) =====
    // Phần code upload font cũ đã được xóa.
    
    
});

/**
 * Render nội dung trang settings.
 */
/**
 * Helper function: Lấy FileBird folder ID từ tên folder
 */
if (!function_exists('hn_get_filebird_folder_id_by_name')) {
    function hn_get_filebird_folder_id_by_name($folder_name, $parent_id = 0)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'fbv';

        // Thử lấy folder từ FileBird API trước
        if (class_exists('\FileBird\Classes\Helpers')) {
            try {
                $all_folders = \FileBird\Classes\Helpers::getFolders();
                if (is_array($all_folders)) {
                    foreach ($all_folders as $fb_folder) {
                        if (isset($fb_folder->name) && $fb_folder->name === $folder_name &&
                        isset($fb_folder->parent) && (int)$fb_folder->parent === $parent_id) {
                            return isset($fb_folder->id) ? (int)$fb_folder->id : null;
                        }
                    }
                }
            }
            catch (\Throwable $e) {
            // Fallback to DB
            }
            catch (\Exception $e) {
            // Fallback to DB
            }
        }

        // Fallback: Query từ database - bắt lỗi nếu table không tồn tại
        try {
            // Suppress errors và kiểm tra bằng cách query thử
            $wpdb->suppress_errors = true;
            $query = $wpdb->prepare(
                "SELECT id, name, created_by, parent FROM {$table_name} WHERE name = %s AND parent = %d ORDER BY id DESC LIMIT 1",
                $folder_name,
                $parent_id
            );

            $folder = $wpdb->get_row($query);
            $wpdb->suppress_errors = false;

            if ($folder && isset($folder->id)) {
                return (int)$folder->id;
            }
        }
        catch (Exception $e) {
            $wpdb->suppress_errors = false;
            // Log error nếu debug mode
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Huy Wizard: Error getting FileBird folder: ' . $e->getMessage());
            }
        }
        catch (Error $e) {
            $wpdb->suppress_errors = false;
            // Log error nếu debug mode
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Huy Wizard: Error getting FileBird folder: ' . $e->getMessage());
            }
        }

        return null;
    }
}

function hn_render_settings_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }
?>
    <div class="wrap">
        <h1 style="margin-bottom: 10px; font-size: 28px; font-weight: 600; color: #1d2327;">
            <?php esc_html_e('HN Product Wizard – Cấu hình', 'huy-product-wizard'); ?>
        </h1>
        <p class="description" style="margin-bottom: 25px; color: #646970; font-size: 14px;">
            <?php esc_html_e('Quản lý và cấu hình plugin thiết kế sản phẩm tùy chỉnh', 'huy-product-wizard'); ?>
        </p>
        
        <?php
    // Hiển thị thông báo sau khi setup lại
    if (isset($_GET['hn_setup_done'])) {
?>
            <div class="notice notice-success is-dismissible" style="margin: 20px 0; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <p style="margin: 0; padding: 5px 0;"><strong>✅ Setup hoàn tất!</strong> Các dữ liệu đã được tạo/cập nhật thành công.</p>
            </div>
            <?php
    }
?>

        <!-- Tab Navigation -->
        <nav class="nav-tab-wrapper wp-clearfix" style="margin: 20px 0 0 0; border-bottom: 1px solid #c3c4c7;">
            <a href="#tab-setup" class="nav-tab nav-tab-active" data-tab="setup">
                <?php esc_html_e('Setup tự động', 'huy-product-wizard'); ?>
            </a>
            <a href="#tab-icons" class="nav-tab" data-tab="icons">
                <?php esc_html_e('Quản lý icon', 'huy-product-wizard'); ?>
            </a>
            <a href="#tab-fonts" class="nav-tab" data-tab="fonts">
                <?php esc_html_e('Quản lý Font', 'huy-product-wizard'); ?>
            </a>
            <a href="#tab-color-text" class="nav-tab" data-tab="color-text">
                <?php esc_html_e('Color Text', 'huy-product-wizard'); ?>
            </a>
            <a href="#tab-interface" class="nav-tab" data-tab="interface">
                <?php esc_html_e('Cấu hình Giao diện', 'huy-product-wizard'); ?>
            </a>
            <a href="#tab-guide" class="nav-tab" data-tab="guide">
                <?php esc_html_e('Hướng dẫn sử dụng', 'huy-product-wizard'); ?>
            </a>
            <a href="#tab-advanced" class="nav-tab" data-tab="advanced">
                <?php esc_html_e('Cài đặt nâng cao', 'huy-product-wizard'); ?>
            </a>
        </nav>

        <!-- Tab Content: Quản lý icon -->
        <div id="tab-icons" class="hn-tab-content" style="display: none;">
            <div class="card">
                <h2><?php esc_html_e('Quản lý Icon', 'huy-product-wizard'); ?></h2>
                <p class="description">
                    <?php esc_html_e('Trạng thái đồng bộ giữa WooCommerce Attribute và FileBird Folder.', 'huy-product-wizard'); ?>
                </p>



                <?php
    // Logic lấy dữ liệu Dashboard
    // Lấy ID của folder Icon (Dynamic)
    $icon_folder_id = get_option('hn_icon_folder_id', 0);
    if (!$icon_folder_id) {
        // Try root first
        $icon_folder_id = hn_get_filebird_folder_id_by_name('Icon', 0);
        // If not found, try anywhere (auto)
        if (!$icon_folder_id) {
            $icon_folder_id = hn_get_filebird_folder_id_by_name('Icon', null);
        }
    }
    $icon_slug_raw = get_option('hn_icon_attribute_slug', 'icon');
    if (empty($icon_slug_raw)) {
        $icon_slug_raw = 'icon';
    }
    $icon_attr_slug = 'pa_' . sanitize_title($icon_slug_raw);

    // 1. Lấy Terms
    $icon_terms = array();
    if (taxonomy_exists($icon_attr_slug)) {
        $terms = get_terms(array(
            'taxonomy' => $icon_attr_slug,
            'hide_empty' => false,
        ));
        if (!is_wp_error($terms)) {
            $icon_terms = $terms;
        }
    }


    // 2. Lấy Images từ FileBird Folder (Chỉ lấy SVG)
    $icon_images = array();
    global $wpdb;
    $table_name = $wpdb->prefix . 'fbv_attachment_folder';
    $wpdb->suppress_errors = true;
    $att_ids = $wpdb->get_col($wpdb->prepare(
        "SELECT attachment_id FROM {$table_name} WHERE folder_id = %d",
        $icon_folder_id
    ));
    $wpdb->suppress_errors = false;

    if (!empty($att_ids)) {
        // 1.1 Lấy Meta 'hn_icon_text' cho tất cả terms để performance tốt hơn
        // Hoặc lấy trong loop cũng được vì số lượng không quá lớn.
        // Để đơn giản, ta lấy trong loop hiển thị.

        $q_icon = new WP_Query(array(
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'posts_per_page' => -1,
            'post__in' => $att_ids,
            'post_mime_type' => 'image', // Cho phép mọi loại ảnh (Ưu tiên SVG)
        ));
        if ($q_icon->have_posts()) {
            foreach ($q_icon->posts as $p) {
                $slug = sanitize_title($p->post_name);
                $url = wp_get_attachment_image_url($p->ID, 'thumbnail'); // Thumbnail của SVG thường là chính nó
                $full_url = wp_get_attachment_image_url($p->ID, 'full');
                if ($url) {
                    $icon_images[$slug] = array('thumb' => $url, 'full' => $full_url, 'id' => $p->ID);
                }
            }
        }
        wp_reset_postdata();
    }
?>

                <!-- Form: Tạo Attribute Thủ Công -->
                <div style="margin: 20px 0; padding: 15px; background: #fff; border: 1px solid #ccd0d4; border-left: 4px solid #2271b1; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                    <h3 style="margin: 0 0 10px; font-size: 14px;"><?php esc_html_e('➕ Thêm mới Icon (Attribute)', 'huy-product-wizard'); ?></h3>
                    <form method="post" style="display: flex; gap: 10px; align-items: flex-end;">
                        <?php wp_nonce_field('hn_create_term_action', 'hn_create_term_nonce'); ?>
                        <input type="hidden" name="term_taxonomy" value="<?php echo esc_attr($icon_attr_slug); ?>">
                        
                        <div style="flex: 1;">
                           <label style="display: block; margin-bottom: 5px; font-size: 12px; font-weight: 500;"><?php esc_html_e('Tên Icon (Ví dụ: Trái tim)', 'huy-product-wizard'); ?></label>
                           <input type="text" name="term_name" required class="regular-text" style="width: 100%;" placeholder="<?php esc_attr_e('Nhập tên icon...', 'huy-product-wizard'); ?>">
                        </div>
                        
                        <div style="flex: 1;">
                           <label style="display: block; margin-bottom: 5px; font-size: 12px; font-weight: 500;"><?php esc_html_e('Slug (Tùy chọn)', 'huy-product-wizard'); ?></label>
                           <input type="text" name="term_slug" class="regular-text" style="width: 100%;" placeholder="<?php esc_attr_e('trai-tim', 'huy-product-wizard'); ?>">
                        </div>
                        
                        <button type="submit" name="hn_create_term_submit" class="button button-primary">
                            <?php esc_html_e('Thêm mới', 'huy-product-wizard'); ?>
                        </button>
                    </form>
                </div>
                
                <!-- Action Bar: Delete Actions -->
                <div style="margin: 10px 0; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="button hn-delete-selected-btn" data-type="icon">
                        🗑 <?php esc_html_e('Xóa mục đã chọn', 'huy-product-wizard'); ?>
                    </button>
                    <button type="button" class="button button-link-delete hn-delete-all-btn" data-type="icon" style="color: #b32d2e; border-color: #b32d2e;">
                        ⚠️ <?php esc_html_e('Xóa tất cả Icon', 'huy-product-wizard'); ?>
                    </button>
                </div>
                <div style="text-align: right; margin-bottom: 10px;">
                    <p class="description" style="margin: 0; font-size: 11px;">
                        <?php esc_html_e('Cẩn thận: Hành động này sẽ xóa attribute Icon và hình ảnh trong folder Icon.', 'huy-product-wizard'); ?>
                    </p>
                </div>

                <!-- Dashboard Table -->
                <div style="margin: 20px 0;">
                    <?php if (empty($icon_terms)): ?>
                        <div class="notice notice-warning inline"><p>
                            ⚠️ <?php esc_html_e('Chưa có Attribute Icon (', 'huy-product-wizard'); ?><code><?php echo esc_html($icon_attr_slug); ?></code><?php esc_html_e(') hoặc chưa có Term nào.', 'huy-product-wizard'); ?>
                            <br><?php esc_html_e('Hãy chạy Setup tự động hoặc tạo Attribute trong WooCommerce.', 'huy-product-wizard'); ?>
                        </p></div>
                    <?php
    else: ?>
                        <form method="post" action="">
                            <?php wp_nonce_field('hn_save_icon_text_action', 'hn_save_icon_text_nonce'); ?>
                            
                            <div style="margin-bottom: 10px; text-align: right;">
                                <button type="submit" name="hn_save_icon_text_submit" class="button button-primary">
                                    <?php esc_html_e('💾 Lưu Icon Text', 'huy-product-wizard'); ?>
                                </button>
                            </div>

                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th style="width: 3%;"><input type="checkbox" class="hn-check-all" data-target=".hn-check-item-icon"></th>
                                    <th style="width: 20%;"><?php esc_html_e('Tên Icon (Attribute)', 'huy-product-wizard'); ?></th>
                                    <th style="width: 15%;"><?php esc_html_e('Slug', 'huy-product-wizard'); ?></th>
                                    <!-- <th style="width: 25%;"><?php esc_html_e('Icon Text (Hiển thị)', 'huy-product-wizard'); ?></th> -->
                                    <th style="width: 27%;"><?php esc_html_e('Trạng thái Ảnh (FileBird)', 'huy-product-wizard'); ?></th>
                                    <th style="width: 10%;"><?php esc_html_e('Thao tác', 'huy-product-wizard'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($icon_terms as $term):
            $slug = $term->slug;
            $has_img = isset($icon_images[$slug]);
?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="hn-check-item hn-check-item-icon" 
                                                   value="<?php echo esc_attr($term->term_id); ?>" 
                                                   data-slug="<?php echo esc_attr($slug); ?>"
                                                   data-taxonomy="<?php echo esc_attr($icon_attr_slug); ?>">
                                        </td>
                                        <td><strong><?php echo esc_html($term->name); ?></strong></td>
                                        <td><code><?php echo esc_html($slug); ?></code></td>
                                        <!-- <td>
                                            <?php
            // Lấy saved text
            $icon_text = get_term_meta($term->term_id, 'hn_icon_text', true);
?>
                                            <input type="text" name="icon_text[<?php echo esc_attr($term->term_id); ?>]" 
                                                   value="<?php echo esc_attr($icon_text); ?>" 
                                                   class="regular-text" style="width: 100%;" 
                                                   placeholder="<?php esc_html_e('Nhập text hiển thị...', 'huy-product-wizard'); ?>">
                                        </td> -->
                                        <td>
                                            <?php if ($has_img): ?>
                                                <div style="display: flex; align-items: center; gap: 10px;">
                                                    <img src="<?php echo esc_url($icon_images[$slug]['full']); ?>" 
                                                         style="width: 50px; height: auto; object-fit: contain; border: 1px solid #ddd; border-radius: 4px; background: #fff;">
                                                    <span style="color: #00a32a; font-weight: 500;">✓ Sẵn sàng</span>
                                                </div>
                                                <div style="margin-top: 5px; display: flex; gap: 5px;">
                                                    <button type="button" class="button button-small hn-replace-image-btn"
                                                            data-term-slug="<?php echo esc_attr($slug); ?>"
                                                            data-attachment-id="<?php echo esc_attr($icon_images[$slug]['id'] ?? 0); // Need to expose ID from array ?>"
                                                            data-folder-id="<?php echo esc_attr($icon_folder_id); ?>">
                                                        🔄 <?php esc_html_e('Thay ảnh', 'huy-product-wizard'); ?>
                                                    </button>
                                                    <button type="button" class="button button-small hn-delete-image-btn" style="color: #b32d2e; border-color: #b32d2e;"
                                                            data-attachment-id="<?php echo esc_attr($icon_images[$slug]['id'] ?? 0); ?>">
                                                        ❌ <?php esc_html_e('Xóa', 'huy-product-wizard'); ?>
                                                    </button>
                                                </div>
                                            <?php
            else: ?>
                                                <span style="color: #d63638; font-weight: 500;">✗ Thiếu ảnh</span><br>
                                                <small style="color: #646970;">
                                                    <?php esc_html_e('Cần upload file ảnh (ưu tiên SVG) tên "', 'huy-product-wizard'); ?><strong><?php echo esc_html($slug); ?></strong><?php esc_html_e('" vào folder Icon (ID: ', 'huy-product-wizard'); ?><?php echo esc_html($icon_folder_id); ?>)
                                                </small>
                                                <div style="margin-top: 5px;">
                                                    <button type="button" class="button button-small hn-upload-media-btn" data-folder-id="<?php echo esc_attr($icon_folder_id); ?>">
                                                        📤 <?php esc_html_e('Upload (Media)', 'huy-product-wizard'); ?>
                                                    </button>
                                                </div>
                                            <?php
            endif; ?>
                                        </td>
                                        <td>
                                            <button type="button" class="button button-small button-link-delete hn-delete-term-btn"
                                                    data-term-id="<?php echo esc_attr($term->term_id); ?>"
                                                    data-term-slug="<?php echo esc_attr($slug); ?>"
                                                    data-taxonomy="<?php echo esc_attr($icon_attr_slug); ?>"
                                                    style="color: #b32d2e;">
                                                <?php esc_html_e('Xóa', 'huy-product-wizard'); ?>
                                            </button>
                                        </td>
                                    </tr>
                                <?php
        endforeach; ?>
                            </tbody>
                            </tbody>
                        </table>
                        
                        <div style="margin-top: 10px; text-align: right;">
                             <button type="submit" name="hn_save_icon_text_submit" class="button button-primary">
                                <?php esc_html_e('💾 Lưu Icon Text', 'huy-product-wizard'); ?>
                            </button>
                        </div>
                        </form>
                        <p class="description" style="margin-top: 10px;">
                            <?php esc_html_e('Lưu ý: Ưu tiên **SVG** để đổi màu tốt nhất. Hệ thống tự động map dựa trên slug.', 'huy-product-wizard'); ?>
                        </p>
                    <?php
    endif; ?>
                </div>

                <!-- Orphan Images Section: Ảnh có trong folder nhưng chưa có Attribute -->
                <?php
    // Tìm ảnh chưa có attribute map
    $orphan_images = array();
    $term_slugs = array();
    foreach ($icon_terms as $t) {
        $term_slugs[] = $t->slug;
    }

    foreach ($icon_images as $slug => $img_data) {
        if (!in_array($slug, $term_slugs)) {
            $orphan_images[$slug] = $img_data;
        }
    }

    if (!empty($orphan_images)):
?>
                    <div style="margin: 30px 0; padding-top: 20px; border-top: 1px solid #ddd;">
                        <h3><?php esc_html_e('⚠️ Ảnh chưa có Attribute (Orphan Images)', 'huy-product-wizard'); ?></h3>
                        <p class="description"><?php esc_html_e('Các ảnh dưới đây nằm trong folder Icon nhưng chưa có Attribute tương ứng. Bạn có thể tạo nhanh Attribute từ ảnh.', 'huy-product-wizard'); ?></p>
                        
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th style="width: 10%;"><?php esc_html_e('Ảnh', 'huy-product-wizard'); ?></th>
                                    <th style="width: 30%;"><?php esc_html_e('Tên file (Slug)', 'huy-product-wizard'); ?></th>
                                    <th style="width: 60%;"><?php esc_html_e('Hành động', 'huy-product-wizard'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orphan_images as $slug => $img):
            // Tạo tên readable từ slug (bỏ gạch ngang, uppercase)
            $suggest_name = ucwords(str_replace(array('-', '_'), ' ', $slug));
?>
                                    <tr>
                                        <td>
                                           <img src="<?php echo esc_url($img['full']); ?>" style="width: 50px; height: auto; object-fit: contain; border: 1px solid #ddd; background: #fff;"> 
                                        </td>
                                        <td>
                                            <code><?php echo esc_html($slug); ?></code>
                                        </td>
                                        <td>
                                            <form method="post">
                                                <?php wp_nonce_field('hn_create_term_action', 'hn_create_term_nonce'); ?>
                                                <input type="hidden" name="term_taxonomy" value="<?php echo esc_attr($icon_attr_slug); ?>">
                                                <input type="hidden" name="term_slug" value="<?php echo esc_attr($slug); ?>">
                                                <input type="hidden" name="term_name" value="<?php echo esc_attr($suggest_name); ?>">
                                                <button type="submit" name="hn_create_term_submit" class="button button-small"
                                                        title="<?php esc_attr_e('Tạo attribute: ', 'huy-product-wizard');
            echo esc_attr($suggest_name); ?>">
                                                    ➕ <?php esc_html_e('Tạo Attribute "', 'huy-product-wizard'); ?><?php echo esc_html($suggest_name); ?>"
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php
        endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php
    endif; ?>



            </div>
        </div>

        <!-- Tab Content: Quản lý Font -->
        <div id="tab-fonts" class="hn-tab-content" style="display: none;">
            <div class="card">
                <h2><?php esc_html_e('Quản lý Font chữ (fonts_text)', 'huy-product-wizard'); ?></h2>
                <p class="description">
                    <?php esc_html_e('Thư mục này chứa các file font mặc định của plugin. Hệ thống sẽ tự động ghép nối với Attribute và Ảnh dựa trên tên file.', 'huy-product-wizard'); ?>
                </p>

                <?php
    // 1. Setup paths (New: Uploads Folder)
    $font_dir = HN_WIZARD_FONT_DIR;
    $font_url = HN_WIZARD_FONT_URL;

    // --- OPTIONAL: AUTO MIGRATION FROM OLD FOLDER ---
    $old_font_dir = plugin_dir_path(__FILE__) . 'fonts_text';
    if (file_exists($old_font_dir) && is_dir($old_font_dir)) {
        // Create new dir if not exists
        if (!file_exists($font_dir)) {
            wp_mkdir_p($font_dir);
        }

        // Scan old files
        $old_files = glob($old_font_dir . '/*.{woff2,woff,otf,ttf,WOFF2,WOFF,OTF,TTF}', GLOB_BRACE);
        if (!empty($old_files)) {
            $moved_count = 0;
            foreach ($old_files as $old_file) {
                $filename = basename($old_file);
                $new_file = $font_dir . '/' . $filename;
                if (!file_exists($new_file)) {
                    if (rename($old_file, $new_file)) {
                        $moved_count++;
                    }
                }
            }
            if ($moved_count > 0) {
                echo '<div class="notice notice-success is-dismissible"><p>✅ Đã tự động di chuyển ' . $moved_count . ' font từ thư mục cũ sang thư mục Uploads mới an toàn.</p></div>';
            }
        }
    }
    // -----------------------------------------------

    if (!file_exists($font_dir)) {
        wp_mkdir_p($font_dir);
    // Add .htaccess to prevent listing? optional
    }

    // 2. Handle Upload
    if (isset($_POST['hn_upload_font']) && current_user_can('manage_options')) {
        // Security: Verify Nonce
        check_admin_referer('hn_upload_font_file');

        if (!empty($_FILES['font_file']['name'])) {
            $file = $_FILES['font_file'];
            $allowed_ext = array('woff2', 'woff', 'otf', 'ttf', 'WOFF2', 'WOFF', 'OTF', 'TTF');
            $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (in_array($file_ext, $allowed_ext)) {
                $target_file = $font_dir . '/' . sanitize_file_name($file['name']);

                // Initialize WP_Filesystem
                global $wp_filesystem;
                if (empty($wp_filesystem)) {
                    require_once ABSPATH . 'wp-admin/includes/file.php';
                    WP_Filesystem();
                }

                // Read uploaded file content
                $file_content = file_get_contents($file['tmp_name']);

                // Use WP_Filesystem to write file
                if ($wp_filesystem->put_contents($target_file, $file_content, FS_CHMOD_FILE)) {
                    echo '<div class="notice notice-success is-dismissible"><p>✅ Đã upload file font: ' . esc_html($file['name']) . '</p></div>';
                }
                else {
                    echo '<div class="notice notice-error is-dismissible"><p>❌ Lỗi khi upload file (WP_Filesystem).</p></div>';
                }
            }
            else {
                echo '<div class="notice notice-error is-dismissible"><p>❌ Chỉ chấp nhận file: .woff2, .woff, .otf, .ttf</p></div>';
            }
        }
    }

    // 3. Handle Delete
    if (isset($_GET['hn_delete_font']) && current_user_can('manage_options')) {
        check_admin_referer('hn_delete_font');
        $file_to_delete = sanitize_file_name($_GET['hn_delete_font']);
        $file_path = $font_dir . '/' . $file_to_delete;

        if (file_exists($file_path) && strpos(realpath($file_path), realpath($font_dir)) === 0) {
            // Initialize WP_Filesystem
            global $wp_filesystem;
            if (empty($wp_filesystem)) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
                WP_Filesystem();
            }

            if ($wp_filesystem->delete($file_path)) {
                // 1. Delete Attribute (pa_font)
                $slug_to_remove = sanitize_title(pathinfo($file_to_delete, PATHINFO_FILENAME));
                if (taxonomy_exists('pa_font')) {
                    $term = get_term_by('slug', $slug_to_remove, 'pa_font');
                    if ($term) {
                        wp_delete_term($term->term_id, 'pa_font');
                    }
                }

                // 2. Delete Font Image (from FileBird folder 'Font Images')
                $fb_font_folder_id = hn_get_filebird_folder_id_by_name('Font Images');
                if ($fb_font_folder_id) {
                    global $wpdb;
                    $table_fb = $wpdb->prefix . 'fbv_attachment_folder';
                    // Check if we can use the same logic as hn_delete_term_action or just query
                    // We need to check if table exists or just suppress errors as done below
                    $wpdb->suppress_errors = true;
                    $img_ids = $wpdb->get_col($wpdb->prepare(
                        "SELECT attachment_id FROM {$table_fb} WHERE folder_id = %d",
                        $fb_font_folder_id
                    ));
                    $wpdb->suppress_errors = false;

                    if (!empty($img_ids)) {
                        $q_img = new WP_Query(array(
                            'post_type' => 'attachment',
                            'post_status' => 'inherit',
                            'post__in' => $img_ids,
                            'name' => $slug_to_remove, // Search by slug
                            'fields' => 'ids',
                            'posts_per_page' => 1
                        ));

                        if ($q_img->have_posts()) {
                            wp_delete_attachment($q_img->posts[0], true);
                        }
                    }
                }

                echo '<div class="notice notice-success is-dismissible"><p>✅ Đã xóa file: ' . esc_html($file_to_delete) . ', attribute và ảnh minh họa.</p></div>';
            }
            else {
                echo '<div class="notice notice-error is-dismissible"><p>❌ Không thể xóa file (WP_Filesystem).</p></div>';
            }
        }
    }

    // 4. Prepare Verification Data
    // 4.1 Get pa_font terms
    $pa_font_terms = array(); // slug => name
    if (taxonomy_exists('pa_font')) {
        $terms = get_terms(array('taxonomy' => 'pa_font', 'hide_empty' => false));
        if (!is_wp_error($terms)) {
            foreach ($terms as $t) {
                $pa_font_terms[$t->slug] = $t->name;
            }
        }
    }

    // 4.2 Get Font Images from FileBird
    $font_images = array(); // slug => url
    $fb_folder_id = hn_get_filebird_folder_id_by_name('Font Images', 0); // Try root
    if (!$fb_folder_id)
        $fb_folder_id = hn_get_filebird_folder_id_by_name('Font Images', null); // Try anywhere

    if ($fb_folder_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'fbv_attachment_folder';
        $wpdb->suppress_errors = true;
        $att_ids = $wpdb->get_col($wpdb->prepare(
            "SELECT attachment_id FROM {$table_name} WHERE folder_id = %d",
            $fb_folder_id
        ));
        $wpdb->suppress_errors = false;

        if (!empty($att_ids) && is_array($att_ids)) {
            $q = new WP_Query(array(
                'post_type' => 'attachment',
                'post_status' => 'inherit',
                'posts_per_page' => -1,
                'post__in' => $att_ids,
            ));
            if ($q->have_posts()) {
                foreach ($q->posts as $p) {
                    $slug = sanitize_title($p->post_name);
                    $url = wp_get_attachment_image_url($p->ID, 'thumbnail');
                    $full_url = wp_get_attachment_image_url($p->ID, 'full');
                    if ($url) {
                        $font_images[$slug] = array('thumb' => $url, 'full' => $full_url);
                    }
                }
            }
            wp_reset_postdata();
        }
    }

    // 5. List Files & Verify
    $font_files = array();
    if (is_dir($font_dir)) {
        $files = glob($font_dir . '/*.{woff2,woff,otf,ttf,WOFF2,WOFF,OTF,TTF}', GLOB_BRACE);
        foreach ($files as $file) {
            $filename = basename($file);
            $slug = pathinfo($filename, PATHINFO_FILENAME); // Get name without extension
            $slug = sanitize_title($slug); // Ensure slug format

            $font_files[] = array(
                'name' => $filename,
                'slug' => $slug,
                'size' => filesize($file),
                'url' => $font_url . '/' . $filename,
            );
        }
    }
?>

                <!-- Form: Tạo Attribute Thủ Công (Đã xóa theo yêu cầu) -->

                <!-- Upload Form -->
                <div style="margin: 20px 0; padding: 15px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px;">
                    <h3 style="margin-top: 0;"><?php esc_html_e('Upload font mới', 'huy-product-wizard'); ?></h3>
                    <form method="post" enctype="multipart/form-data">
                        <?php wp_nonce_field('hn_upload_font_file'); ?>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="file" name="font_file" accept=".woff2,.woff,.otf,.ttf" required />
                            <button type="submit" name="hn_upload_font" class="button button-primary">
                                <?php esc_html_e('Upload Font', 'huy-product-wizard'); ?>
                            </button>
                        </div>
                        <p class="description"><?php esc_html_e('Chấp nhận: .woff2, .woff, .otf, .ttf', 'huy-product-wizard'); ?></p>
                    </form>
                </div>

                <!-- Files Table -->
                <div style="margin-top: 20px;">
                    <h3><?php esc_html_e('Danh sách font hiện có', 'huy-product-wizard'); ?></h3>
                    
                    <!-- Action Bar: Delete Actions -->
                    <div style="margin: 10px 0; display: flex; justify-content: flex-end; gap: 10px;">
                        <button type="button" class="button hn-delete-selected-btn" data-type="font">
                            🗑 <?php esc_html_e('Xóa mục đã chọn', 'huy-product-wizard'); ?>
                        </button>
                        <button type="button" class="button button-link-delete hn-delete-all-btn" data-type="font" style="color: #b32d2e; border-color: #b32d2e;">
                            ⚠️ <?php esc_html_e('Xóa tất cả Font', 'huy-product-wizard'); ?>
                        </button>
                    </div>
                    <div style="text-align: right; margin-bottom: 10px;">
                        <p class="description" style="margin: 0; font-size: 11px;">
                            <?php esc_html_e('Cẩn thận: Xóa file font upload và attribute Font.', 'huy-product-wizard'); ?>
                        </p>
                    </div>

                    <?php if (empty($font_files)): ?>
                        <div class="notice notice-info inline"><p><?php esc_html_e('Chưa có file font nào.', 'huy-product-wizard'); ?></p></div>
                    <?php
    else: ?>
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th style="width: 3%;"><input type="checkbox" class="hn-check-all" data-target=".hn-check-item-font"></th>
                                    <th style="width: 22%;"><?php esc_html_e('Tên file', 'huy-product-wizard'); ?></th>
                                    <th style="width: 25%;"><?php esc_html_e('Attribute (pa_font)', 'huy-product-wizard'); ?></th>
                                    <th style="width: 25%;"><?php esc_html_e('Ảnh minh họa (FileBird)', 'huy-product-wizard'); ?></th>
                                    <th style="width: 25%;"><?php esc_html_e('Thao tác', 'huy-product-wizard'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($font_files as $font):
            $has_term = isset($pa_font_terms[$font['slug']]);
            $has_img = isset($font_images[$font['slug']]);
?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="hn-check-item hn-check-item-font" 
                                                   value="<?php echo esc_attr($font['name']); ?>" >
                                        </td>
                                        <td>
                                            <strong><?php echo esc_html($font['name']); ?></strong><br>
                                            <small style="color: #646970;"><?php echo esc_html(size_format($font['size'], 2)); ?></small><br>
                                            <code style="font-size: 11px;">Slug: <?php echo esc_html($font['slug']); ?></code>
                                        </td>
                                        

                                        <!-- Check Attribute -->
                                        <td>
                                            <?php if ($has_term): ?>
                                                <span style="color: #00a32a; font-weight: 500;">✓ Có</span><br>
                                                <small><?php echo esc_html($pa_font_terms[$font['slug']]); ?></small>
                                            <?php
            else: ?>
                                                <span style="color: #d63638; font-weight: 500;">✗ Thiếu Attribute</span><br>
                                                <form method="post" style="margin-top: 5px;">
                                                    <?php wp_nonce_field('hn_create_term_action', 'hn_create_term_nonce'); ?>
                                                    <input type="hidden" name="term_taxonomy" value="pa_font">
                                                    <input type="hidden" name="term_slug" value="<?php echo esc_attr($font['slug']); ?>">
                                                    <input type="hidden" name="term_name" value="<?php echo esc_attr($font['name']); ?>">
                                                    <button type="submit" name="hn_create_term_submit" class="button button-small" 
                                                            title="<?php esc_attr_e('Tạo tự động attribute với slug: ', 'huy-product-wizard');
                echo esc_attr($font['slug']); ?>">
                                                        ➕ <?php esc_html_e('Tạo Attribute', 'huy-product-wizard'); ?>
                                                    </button>
                                                </form>
                                            <?php
            endif; ?>
                                        </td>

                                        <!-- Check Image -->
                                        <td>
                                            <?php if ($has_img): ?>
                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                    <img src="<?php echo esc_url($font_images[$font['slug']]['full']); ?>" 
                                                         style="width: 90px; height: auto; object-fit: cover; border-radius: 4px; border: 1px solid #ddd;" />
                                                    <div>
                                                        <span style="color: #00a32a; font-weight: 500;">✓ Có ảnh</span><br>
                                                        <a href="<?php echo esc_url($font_images[$font['slug']]['full']); ?>" target="_blank" style="font-size: 11px;">Xem</a>
                                                    </div>
                                                </div>
                                            <?php
            else: ?>
                                                <span style="color: #d63638; font-weight: 500;">✗ Không có ảnh</span><br>
                                                <small style="color: #646970;">
                                                    <?php esc_html_e('Cần ảnh slug: ', 'huy-product-wizard'); ?>
                                                    <strong><?php echo esc_html($font['slug']); ?></strong>
                                                </small>
                                                <?php
                $upload_link = admin_url('upload.php?mode=list');
                if ($fb_folder_id) {
                // FileBird adds 'folder' query arg. Check FileBird docs/url if uncertain, but usually it filters by folder ID or user can select it.
                // Since we can't deep-link to a folder easily without complex URL params (which differ by FB version), just link to Media Lib.
                }
?>
                                                <div style="margin-top: 5px;">
                                                    <button type="button" class="button button-small hn-upload-media-btn" data-folder-id="<?php echo esc_attr($fb_folder_id); ?>">
                                                        📤 <?php esc_html_e('Upload (Media)', 'huy-product-wizard'); ?>
                                                    </button>
                                                </div>
                                            <?php
            endif; ?>
                                        </td>

                                        <td>
                                            <a href="<?php echo esc_url($font['url']); ?>" target="_blank" class="button button-small">
                                                <?php esc_html_e('Download', 'huy-product-wizard'); ?>
                                            </a>
                                            <a href="<?php echo esc_url(wp_nonce_url(
                add_query_arg('hn_delete_font', $font['name'], admin_url('admin.php?page=huy-product-wizard-settings')),
                'hn_delete_font'
            )); ?>" 
                                               class="button button-small button-link-delete"
                                               onclick="return confirm('<?php esc_attr_e('Bạn có chắc muốn xóa file này?', 'huy-product-wizard'); ?>');">
                                                <?php esc_html_e('Xóa', 'huy-product-wizard'); ?>
                                            </a>
                                        </td>
                                    </tr>
                                <?php
        endforeach; ?>
                            </tbody>
                        </table>
                        <p class="description" style="margin-top: 10px;">
                            <?php esc_html_e('Tổng cộng: ', 'huy-product-wizard'); ?>
                            <strong><?php echo count($font_files); ?></strong> 
                            <?php esc_html_e('file font', 'huy-product-wizard'); ?>
                        </p>
                    <?php
    endif; ?>
                </div>
                
                <div style="margin-top: 20px; padding: 15px; background: #fff3cd; border-left: 4px solid #ffb900; border-radius: 4px;">
                     <h4 style="margin-top: 0; margin-bottom: 10px;"><?php esc_html_e('💡 Cơ chế hoạt động:', 'huy-product-wizard'); ?></h4>
                     <ul style="margin: 0; padding-left: 20px; list-style: disc;">
                         <li>
                             <strong>Slug đồng bộ:</strong> <?php esc_html_e('Lấy tên file font (bỏ đuôi) làm slug chuẩn.', 'huy-product-wizard'); ?>
                             <br><em><?php esc_html_e('Ví dụ: file "arial-bold.woff2" -> slug "arial-bold".', 'huy-product-wizard'); ?></em>
                         </li>
                         <li>
                             <strong>Attribute:</strong> <?php esc_html_e('Plugin sẽ tìm trong WooCommerce Attribute "Font" (pa_font) xem có term nào slug trùng không.', 'huy-product-wizard'); ?>
                         </li>
                         <li>
                             <strong>Ảnh minh họa:</strong> <?php esc_html_e('Plugin sẽ tìm trong FileBird folder "Font Images" xem có ảnh nào tên trùng slug không.', 'huy-product-wizard'); ?>
                         </li>
                     </ul>
                </div>
                
                <?php if (!$fb_folder_id): ?>
                    <div class="notice notice-error inline" style="margin-top: 15px;">
                        <p>
                            <strong>⚠️ <?php esc_html_e('Lỗi:', 'huy-product-wizard'); ?></strong>
                            <?php esc_html_e('Không tìm thấy FileBird folder "Font Images". Hãy chạy "Setup tự động" để tạo folder này.', 'huy-product-wizard'); ?>
                        </p>
                    </div>
                <?php
    endif; ?>
            </div>
        </div>

        <!-- Tab Content: Setup tự động (Mặc định hiển thị) -->
        <div id="tab-setup" class="hn-tab-content" style="display: block;">
            <div class="card">
                <h2><?php esc_html_e('Setup tự động', 'huy-product-wizard'); ?></h2>

                <!-- SECTION: LICENSE KEY (Moved here) -->
                <div style="margin-bottom: 20px; padding: 15px; background: #fff; border: 1px solid #dcdcde; border-left: 4px solid #72aee6; border-radius: 4px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                    <h3 style="margin-top: 0; font-size: 16px; margin-bottom: 15px;">
                        🔑 <?php esc_html_e('Kích hoạt tính năng PRO', 'huy-product-wizard'); ?>
                    </h3>
                    <form method="post" action="">
                        <?php wp_nonce_field('hn_save_license_action', 'hn_save_license_nonce'); ?>
                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <label for="hn_wizard_license_key" style="font-weight: 500;">
                                <?php esc_html_e('Mã kích hoạt:', 'huy-product-wizard'); ?>
                            </label>
                            <?php
    $license_key = get_option('hn_wizard_license_key', '');
    $is_pro = hn_is_pro();
?>
                            <input type="password" name="hn_wizard_license_key" id="hn_wizard_license_key" 
                                   value="<?php echo esc_attr($license_key); ?>" 
                                   class="regular-text" 
                                   placeholder="<?php esc_attr_e('Nhập mã khóa...', 'huy-product-wizard'); ?>" 
                                   style="min-width: 300px;">
                            
                            <button type="submit" name="hn_save_license_key_submit" class="button button-primary">
                                <?php esc_html_e('Lưu & Kích hoạt', 'huy-product-wizard'); ?>
                            </button>

                            <?php if ($is_pro): ?>
                                <span style="color: #00a32a; font-weight: bold; display: flex; align-items: center; gap: 5px; background: #edfaef; padding: 5px 10px; border-radius: 20px; border: 1px solid #c3e6cb;">
                                    <span class="dashicons dashicons-yes" style="font-size: 18px; width: 18px; height: 18px;"></span>
                                    <?php esc_html_e('Đã kích hoạt PRO', 'huy-product-wizard'); ?>
                                </span>
                            <?php
    elseif (!empty($license_key)): ?>
                                <span style="color: #d63638; font-weight: bold; display: flex; align-items: center; gap: 5px;">
                                    <span class="dashicons dashicons-no-alt"></span>
                                    <?php esc_html_e('Mã không hợp lệ', 'huy-product-wizard'); ?>
                                </span>
                            <?php
    else: ?>
                                <span style="color: #646970; font-style: italic;">
                                    <?php esc_html_e('(Nhập mã để mở khóa tính năng 2 mặt & layer)', 'huy-product-wizard'); ?>
                                </span>
                            <?php
    endif; ?>
                        </div>
                    </form>
                </div>
                <p>
                    <?php esc_html_e('Nút này sẽ tự động tạo các dữ liệu cần thiết:', 'huy-product-wizard'); ?>
                </p>
                <ul style="list-style: disc; margin-left: 24px; margin-bottom: 20px;">
                    <li><?php esc_html_e('FileBird folders: Icon, Font Images, Color Text Images', 'huy-product-wizard'); ?></li>
                    <li><?php esc_html_e('WooCommerce attributes: Icon, Font, Color Text', 'huy-product-wizard'); ?></li>
                </ul>
                
                <?php
    // Kiểm tra plugin dependencies
    $filebird_active = false;
    global $wpdb;
    $table_name = $wpdb->prefix . 'fbv';
    if ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name || class_exists('\FileBird\Classes\Helpers')) {
        $filebird_active = true;
    }
    $woocommerce_active = class_exists('WooCommerce');
?>
                
                <div style="margin: 20px 0; padding: 15px; background: #f0f0f1; border-radius: 4px;">
                    <h3 style="margin-top: 0;"><?php esc_html_e('Trạng thái Plugin:', 'huy-product-wizard'); ?></h3>
                    <ul style="list-style: none; margin: 0; padding: 0;">
                        <li style="margin: 8px 0;">
                            <?php if ($filebird_active): ?>
                                <span style="color: #00a32a;">✓</span> FileBird: <?php esc_html_e('Đã kích hoạt', 'huy-product-wizard'); ?>
                            <?php
    else: ?>
                                <span style="color: #d63638;">✗</span> FileBird: <?php esc_html_e('Chưa kích hoạt', 'huy-product-wizard'); ?>
                            <?php
    endif; ?>
                        </li>
                        <li style="margin: 8px 0;">
                            <?php if ($woocommerce_active): ?>
                                <span style="color: #00a32a;">✓</span> WooCommerce: <?php esc_html_e('Đã kích hoạt', 'huy-product-wizard'); ?>
                            <?php
    else: ?>
                                <span style="color: #d63638;">✗</span> WooCommerce: <?php esc_html_e('Chưa kích hoạt', 'huy-product-wizard'); ?>
                            <?php
    endif; ?>
                        </li>
                    </ul>
                </div>
                
                <?php
    // Kiểm tra xem đã chạy setup chưa
    $setup_results = get_option('hn_wizard_setup_results', array());
    $has_run_setup = !empty($setup_results);
?>
                
                <?php if (!$has_run_setup): ?>
                    <div style="margin: 20px 0; padding: 15px; background: #fff3cd; border-left: 4px solid #ffb900; border-radius: 4px;">
                        <p style="margin: 0;">
                            <strong>⚠️ Chưa chạy Setup tự động!</strong><br>
                            <?php esc_html_e('Bạn cần chạy Setup tự động lần đầu để tạo các FileBird folders và WooCommerce attributes cần thiết.', 'huy-product-wizard'); ?>
                        </p>
                    </div>
                <?php
    endif; ?>
                
                <p>
                    <a href="<?php echo esc_url(wp_nonce_url(
        add_query_arg('hn_rerun_setup', '1', admin_url('admin.php?page=huy-product-wizard-settings')),
        'hn_rerun_setup'
    )); ?>" 
                       class="button button-primary button-large"
                       onclick="return confirm('<?php esc_attr_e('Bạn có chắc muốn chạy setup? Các dữ liệu đã tồn tại sẽ không bị ghi đè.', 'huy-product-wizard'); ?>');">
                        <?php echo $has_run_setup ? esc_html__('🔄 Chạy lại Setup tự động', 'huy-product-wizard') : esc_html__('🚀 Chạy Setup tự động', 'huy-product-wizard'); ?>
                    </a>
                </p>
                <p class="description">
                    <?php esc_html_e('Lưu ý: Setup chỉ tạo các dữ liệu chưa tồn tại, không ghi đè dữ liệu hiện có.', 'huy-product-wizard'); ?>
                </p>
                
                <?php
    // Hiển thị kết quả setup nếu có
    // Debug: Log để kiểm tra
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log("Huy Wizard: Setup results in admin: " . print_r($setup_results, true));
    }

    // Luôn hiển thị kết quả nếu có, kể cả khi rỗng để user biết
    $has_results = !empty($setup_results) && (
        !empty($setup_results['filebird_folders']) ||
        !empty($setup_results['woo_attributes']) ||
        !empty($setup_results['errors'])
        );

    if ($has_results):
?>
                    <hr style="margin: 30px 0;">
                    <h3><?php esc_html_e('Kết quả Setup:', 'huy-product-wizard'); ?></h3>
                    <?php if (!empty($setup_results['filebird_folders'])): ?>
                        <div style="margin: 15px 0;">
                            <strong><?php esc_html_e('FileBird Folders:', 'huy-product-wizard'); ?></strong>
                            <ul style="list-style: disc; margin-left: 24px; margin-top: 10px;">
                                <?php foreach ($setup_results['filebird_folders'] as $folder): ?>
                                    <?php if (isset($folder['status']) && $folder['status'] === 'info'): ?>
                                        <li style="color: #2271b1;">
                                            <em><?php echo esc_html($folder['message'] ?? $folder['name']); ?></em>
                                        </li>
                                    <?php
                else: ?>
                                        <li>
                                            <strong><?php echo esc_html($folder['name']); ?></strong>
                                            <?php if (!empty($folder['id'])): ?>
                                                (ID: <?php echo esc_html($folder['id']); ?>)
                                            <?php
                    endif; ?>
                                            - 
                                            <?php
                    if ($folder['status'] === 'created') {
                        echo '<span style="color: #00a32a;">✓ Đã tạo mới</span>';
                    }
                    elseif ($folder['status'] === 'exists') {
                        echo '<span style="color: #2271b1;">✓ Đã tồn tại</span>';
                    }
?>
                                            
                                            <?php if (isset($folder['debug_info'])): ?>
                                                <div style="margin-left: 20px; margin-top: 5px; padding: 8px; background: #f0f0f1; border-radius: 4px; font-size: 12px;">
                                                    <strong>Thông tin Debug:</strong><br>
                                                    • Created By (DB): <?php echo esc_html($folder['created_by'] ?? 'N/A'); ?><br>
                                                    • Current User ID: <?php echo esc_html($folder['debug_info']['current_user'] ?? 'N/A'); ?><br>
                                                    • Hiển thị trong FileBird API: 
                                                    <?php if (isset($folder['verified_by_api']) && $folder['verified_by_api']): ?>
                                                        <span style="color: #00a32a;">✓ Có</span>
                                                    <?php
                        else: ?>
                                                        <span style="color: #d63638;">✗ Không</span>
                                                        <?php
                            $show_troubleshoot = false;
                            if (isset($folder['debug_info']['is_user_folders']) && $folder['debug_info']['is_user_folders']) {
                                $show_troubleshoot = true;
                                echo '<br>⚠️ FileBird đang bật "Each user has his own folders".';
                            }
                            if (isset($folder['debug_info']['created_by_db']) && isset($folder['debug_info']['current_user'])) {
                                if ($folder['debug_info']['created_by_db'] != $folder['debug_info']['current_user'] && $folder['debug_info']['created_by_db'] != 0) {
                                    $show_troubleshoot = true;
                                    echo '<br>⚠️ Folder được tạo bởi user ID ' . esc_html($folder['debug_info']['created_by_db']) . ' nhưng bạn đang đăng nhập với user ID ' . esc_html($folder['debug_info']['current_user']) . '.';
                                }
                            }
                            if ($show_troubleshoot || isset($folder['debug_info']['note'])) {
                                echo '<br><br><strong>💡 Cách khắc phục:</strong><br>';
                                echo '1. Refresh trang Media Library (F5)<br>';
                                echo '2. Kiểm tra FileBird Settings → "Each user has his own folders"<br>';
                                echo '3. Nếu folder được tạo bởi user khác, bạn cần đăng nhập bằng user đó hoặc tắt "Each user has his own folders"<br>';
                                echo '4. Clear cache nếu đang dùng plugin cache';
                            }
?>
                                                    <?php
                        endif; ?>
                                                    <?php if (isset($folder['method'])): ?>
                                                        <br>• Phương thức tạo: <?php echo esc_html($folder['method']); ?>
                                                    <?php
                        endif; ?>
                                                </div>
                                            <?php
                    endif; ?>
                                        </li>
                                    <?php
                endif; ?>
                                <?php
            endforeach; ?>
                            </ul>
                        </div>
                    <?php
        endif; ?>
                    
                    <?php if (!empty($setup_results['woo_attributes'])): ?>
                        <div style="margin: 15px 0;">
                            <strong><?php esc_html_e('WooCommerce Attributes:', 'huy-product-wizard'); ?></strong>
                            <ul style="list-style: disc; margin-left: 24px; margin-top: 10px;">
                                <?php foreach ($setup_results['woo_attributes'] as $attr): ?>
                                    <li>
                                        <strong><?php echo esc_html($attr['name']); ?></strong>
                                        (pa_<?php echo esc_html($attr['slug']); ?>)
                                        <?php if (!empty($attr['id'])): ?>
                                            (ID: <?php echo esc_html($attr['id']); ?>)
                                        <?php
                endif; ?>
                                        - 
                                        <?php
                if ($attr['status'] === 'created') {
                    echo '<span style="color: #00a32a;">✓ Đã tạo mới</span>';
                }
                elseif ($attr['status'] === 'created_fallback') {
                    echo '<span style="color: #dba617;">⚠ Đã tạo (fallback)</span>';
                }
                elseif ($attr['status'] === 'created_db_direct') {
                    echo '<span style="color: #dba617;">⚠ Đã tạo (DB direct)</span>';
                }
                else {
                    echo '<span style="color: #2271b1;">✓ Đã tồn tại</span>';
                }
?>
                                        
                                        <?php if (isset($attr['debug_info'])): ?>
                                            <div style="margin-left: 20px; margin-top: 5px; padding: 8px; background: #f0f0f1; border-radius: 4px; font-size: 12px;">
                                                <strong>Thông tin Debug:</strong><br>
                                                • Phương thức: <?php echo esc_html($attr['debug_info']['method'] ?? 'N/A'); ?><br>
                                                <?php if (isset($attr['debug_info']['error_original'])): ?>
                                                    • Lỗi ban đầu: <span style="color: #d63638;"><?php echo esc_html($attr['debug_info']['error_original']); ?></span><br>
                                                <?php
                    endif; ?>
                                            </div>
                                        <?php
                endif; ?>
                                    </li>
                                <?php
            endforeach; ?>
                            </ul>
                        </div>
                    <?php
        endif; ?>
                    
                    <?php if (!empty($setup_results['errors'])): ?>
                        <div style="margin: 15px 0; padding: 10px; background: #fcf0f1; border-left: 4px solid #d63638; border-radius: 4px;">
                            <strong style="color: #d63638;"><?php esc_html_e('Lỗi:', 'huy-product-wizard'); ?></strong>
                            <ul style="list-style: disc; margin-left: 24px; margin-top: 10px;">
                                <?php foreach ($setup_results['errors'] as $error): ?>
                                    <li style="color: #d63638;"><?php echo esc_html($error); ?></li>
                                <?php
            endforeach; ?>
                            </ul>
                        </div>
                    <?php
        endif; ?>
                <?php
    else: ?>
                    <!-- Hiển thị thông báo nếu chưa có kết quả -->
                    <div style="margin: 20px 0; padding: 15px; background: #f0f0f1; border-radius: 4px;">
                        <p style="margin: 0; color: #646970;">
                            <?php esc_html_e('Chưa có kết quả setup. Vui lòng nhấn nút "Chạy Setup tự động" ở trên để bắt đầu.', 'huy-product-wizard'); ?>
                        </p>
                    </div>
                <?php
    endif; ?>
                
                <?php
    // Hiển thị thông tin debug về WooCommerce attributes hiện có
    if (class_exists('WooCommerce') && function_exists('wc_get_attribute_taxonomies')):
        $existing_attrs = wc_get_attribute_taxonomies();
        if (!empty($existing_attrs)):
?>
                    <hr style="margin: 30px 0;">
                    <h3><?php esc_html_e('WooCommerce Attributes hiện có trong hệ thống:', 'huy-product-wizard'); ?></h3>
                    <div style="margin: 15px 0;">
                        <table class="wp-list-table widefat fixed striped" style="margin-top: 10px;">
                            <thead>
                                <tr>
                                    <th style="width: 30%;"><?php esc_html_e('Tên', 'huy-product-wizard'); ?></th>
                                    <th style="width: 20%;"><?php esc_html_e('Slug', 'huy-product-wizard'); ?></th>
                                    <th style="width: 15%;"><?php esc_html_e('ID', 'huy-product-wizard'); ?></th>
                                    <th style="width: 35%;"><?php esc_html_e('Taxonomy', 'huy-product-wizard'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($existing_attrs as $attr): ?>
                                    <tr>
                                        <td><strong><?php echo esc_html($attr->attribute_label); ?></strong></td>
                                        <td><code><?php echo esc_html($attr->attribute_name); ?></code></td>
                                        <td><?php echo esc_html($attr->attribute_id); ?></td>
                                        <td><code>pa_<?php echo esc_html($attr->attribute_name); ?></code></td>
                                    </tr>
                                <?php
            endforeach; ?>
                            </tbody>
                        </table>
                        <p class="description" style="margin-top: 10px;">
                            <?php esc_html_e('Tổng cộng: ', 'huy-product-wizard'); ?>
                            <strong><?php echo count($existing_attrs); ?></strong> 
                            <?php esc_html_e('attributes', 'huy-product-wizard'); ?>
                        </p>
                    </div>
                <?php
        else: ?>
                    <hr style="margin: 30px 0;">
                    <div style="margin: 15px 0; padding: 10px; background: #fff3cd; border-left: 4px solid #ffb900; border-radius: 4px;">
                        <p style="margin: 0;">
                            <strong>⚠️ Chưa có WooCommerce attributes nào trong hệ thống.</strong><br>
                            <?php esc_html_e('Nếu bạn đã chạy setup nhưng không thấy attributes ở đây, có thể do:', 'huy-product-wizard'); ?>
                            <ul style="margin-left: 24px; margin-top: 10px;">
                                <li><?php esc_html_e('WooCommerce chưa được kích hoạt đầy đủ', 'huy-product-wizard'); ?></li>
                                <li><?php esc_html_e('Cache của WooCommerce chưa được clear', 'huy-product-wizard'); ?></li>
                                <li><?php esc_html_e('Cần refresh lại trang admin', 'huy-product-wizard'); ?></li>
                            </ul>
                        </p>
                    </div>
                <?php
        endif;
    endif; ?>
            </div>
        </div>

        <!-- Tab Content: Interface Settings -->
        <div id="tab-interface" class="hn-tab-content" style="display: none;">
            <div class="card">
                <h2><?php esc_html_e('Cấu hình Giao diện', 'huy-product-wizard'); ?></h2>
                <p class="description">
                    <?php esc_html_e('Tùy chỉnh văn bản và màu sắc giao diện Wizard.', 'huy-product-wizard'); ?>
                </p>

                <form method="post" action="options.php">
                    <?php settings_fields('hn_pw_interface_settings'); ?>
                    
                    <table class="form-table" role="presentation">
                        <!-- BUTTONS -->
                        <tr>
                            <th scope="row" colspan="2" style="background: #f0f0f1; padding: 10px; font-weight: bold;">
                                <?php esc_html_e('1. Nhãn nút bấm (Button Labels)', 'huy-product-wizard'); ?>
                            </th>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_btn_start"><?php esc_html_e('Nút Bắt đầu', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_btn_start" type="text" id="hn_btn_start" value="<?php echo esc_attr(get_option('hn_btn_start', 'BẮT ĐẦU THIẾT KẾ')); ?>" class="regular-text" />
                                <p class="description"><?php esc_html_e('Nút ở Bước 1.', 'huy-product-wizard'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_btn_back"><?php esc_html_e('Nút Quay lại', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_btn_back" type="text" id="hn_btn_back" value="<?php echo esc_attr(get_option('hn_btn_back', '⟵ Quay lại')); ?>" class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_btn_next"><?php esc_html_e('Nút Tiếp theo', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_btn_next" type="text" id="hn_btn_next" value="<?php echo esc_attr(get_option('hn_btn_next', 'Tiếp theo')); ?>" class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_btn_finish"><?php esc_html_e('Nút Hoàn tất', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_btn_finish" type="text" id="hn_btn_finish" value="<?php echo esc_attr(get_option('hn_btn_finish', 'Hoàn tất thiết kế')); ?>" class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_tab_icons_label"><?php esc_html_e('Nhãn Tab Icon (Popup)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_tab_icons_label" type="text" id="hn_tab_icons_label" value="<?php echo esc_attr(get_option('hn_tab_icons_label', 'Icon có sẵn')); ?>" class="regular-text" />
                                <p class="description"><?php esc_html_e('Tên tab trong popup chọn Icon (Bước 3).', 'huy-product-wizard'); ?></p>
                            </td>
                        </tr>

                        <!-- NEW BUTTONS STEP 3 & 4 -->
                        <tr>
                            <th scope="row"><label for="hn_btn_step3_front"><?php esc_html_e('Nút Mặt trước (Step 3)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_btn_step3_front" type="text" id="hn_btn_step3_front" value="<?php echo esc_attr(get_option('hn_btn_step3_front', 'Mặt trước')); ?>" class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_btn_step3_back"><?php esc_html_e('Nút Mặt sau (Step 3)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_btn_step3_back" type="text" id="hn_btn_step3_back" value="<?php echo esc_attr(get_option('hn_btn_step3_back', 'Mặt sau')); ?>" class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_btn_step3_add_text"><?php esc_html_e('Nút Thêm Text (Step 3)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_btn_step3_add_text" type="text" id="hn_btn_step3_add_text" value="<?php echo esc_attr(get_option('hn_btn_step3_add_text', 'Thêm Text')); ?>" class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_btn_step3_add_icon"><?php esc_html_e('Nút Thêm Icon (Step 3)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_btn_step3_add_icon" type="text" id="hn_btn_step3_add_icon" value="<?php echo esc_attr(get_option('hn_btn_step3_add_icon', 'Thêm Icon')); ?>" class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_btn_back_edit"><?php esc_html_e('Nút Quay lại sửa (Step 4)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_btn_back_edit" type="text" id="hn_btn_back_edit" value="<?php echo esc_attr(get_option('hn_btn_back_edit', '⟵ Quay lại sửa')); ?>" class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_btn_add_to_cart"><?php esc_html_e('Nút Thêm vào giỏ (Step 4)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_btn_add_to_cart" type="text" id="hn_btn_add_to_cart" value="<?php echo esc_attr(get_option('hn_btn_add_to_cart', 'Thêm vào giỏ hàng')); ?>" class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_btn_checkout"><?php esc_html_e('Nút Thanh toán (Step 4)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_btn_checkout" type="text" id="hn_btn_checkout" value="<?php echo esc_attr(get_option('hn_btn_checkout', 'Thanh toán')); ?>" class="regular-text" />
                            </td>
                        </tr>


                        <!-- STEP 2 STYLING -->
                        <tr>
                            <th scope="row" colspan="2" style="background: #f0f0f1; padding: 10px; font-weight: bold; margin-top: 20px;">
                                <?php esc_html_e('Màu sắc Step 2 (Step 2 Colors)', 'huy-product-wizard'); ?>
                            </th>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_step2_card_bg"><?php esc_html_e('Màu nền khung phải (Right Card Bg)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_step2_card_bg" type="color" id="hn_step2_card_bg" value="<?php echo esc_attr(get_option('hn_step2_card_bg', '#c9c6bf')); ?>" style="height: 30px; width: 50px; cursor: pointer; vertical-align: middle;" />
                                <input name="hn_step2_card_bg_text" type="text" value="<?php echo esc_attr(get_option('hn_step2_card_bg', '#c9c6bf')); ?>" class="regular-text" style="width: 100px; vertical-align: middle;" onchange="document.getElementById('hn_step2_card_bg').value = this.value;" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_opt_selected_bg"><?php esc_html_e('Màu nền Option được chọn', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_opt_selected_bg" type="color" id="hn_opt_selected_bg" value="<?php echo esc_attr(get_option('hn_opt_selected_bg', '#000000')); ?>" style="height: 30px; width: 50px; cursor: pointer; vertical-align: middle;" />
                                <input name="hn_opt_selected_bg_text" type="text" value="<?php echo esc_attr(get_option('hn_opt_selected_bg', '#000000')); ?>" class="regular-text" style="width: 100px; vertical-align: middle;" onchange="document.getElementById('hn_opt_selected_bg').value = this.value;" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_opt_selected_text"><?php esc_html_e('Màu chữ Option được chọn', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_opt_selected_text" type="color" id="hn_opt_selected_text" value="<?php echo esc_attr(get_option('hn_opt_selected_text', '#ffffff')); ?>" style="height: 30px; width: 50px; cursor: pointer; vertical-align: middle;" />
                                <input name="hn_opt_selected_text_text" type="text" value="<?php echo esc_attr(get_option('hn_opt_selected_text', '#ffffff')); ?>" class="regular-text" style="width: 100px; vertical-align: middle;" onchange="document.getElementById('hn_opt_selected_text').value = this.value;" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_opt_bg"><?php esc_html_e('Màu nền Option (Chưa chọn)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_opt_bg" type="color" id="hn_opt_bg" value="<?php echo esc_attr(get_option('hn_opt_bg', '#ffffff')); ?>" style="height: 30px; width: 50px; cursor: pointer; vertical-align: middle;" />
                                <input name="hn_opt_bg_text" type="text" value="<?php echo esc_attr(get_option('hn_opt_bg', '#ffffff')); ?>" class="regular-text" style="width: 100px; vertical-align: middle;" onchange="document.getElementById('hn_opt_bg').value = this.value;" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_opt_text"><?php esc_html_e('Màu chữ Option (Chưa chọn)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_opt_text" type="color" id="hn_opt_text" value="<?php echo esc_attr(get_option('hn_opt_text', '#000000')); ?>" style="height: 30px; width: 50px; cursor: pointer; vertical-align: middle;" />
                                <input name="hn_opt_text_text" type="text" value="<?php echo esc_attr(get_option('hn_opt_text', '#000000')); ?>" class="regular-text" style="width: 100px; vertical-align: middle;" onchange="document.getElementById('hn_opt_text').value = this.value;" />
                            </td>
                        </tr>

                        <!-- MESSAGES -->
                        <tr>
                            <th scope="row" colspan="2" style="background: #f0f0f1; padding: 10px; font-weight: bold; margin-top: 20px;">
                                <?php esc_html_e('2. Thông báo & Ghi chú (Messages)', 'huy-product-wizard'); ?>
                            </th>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_note_price"><?php esc_html_e('Ghi chú giá cả', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <textarea name="hn_note_price" id="hn_note_price" rows="2" class="large-text code"><?php echo esc_textarea(get_option('hn_note_price', '(*) Giá sản phẩm chưa bao gồm phí ship')); ?></textarea>
                                <p class="description"><?php esc_html_e('Hiển thị dưới giá sản phẩm ở Bước 1.', 'huy-product-wizard'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_note_demo"><?php esc_html_e('Ghi chú Demo', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <textarea name="hn_note_demo" id="hn_note_demo" rows="3" class="large-text code"><?php echo esc_textarea(get_option('hn_note_demo', '(*) Demo sản phẩm chỉ mang tính tương đối để hình dung font chữ, màu chữ, icon. Vị trí và kích cỡ thực tế sẽ được căn chỉnh theo tỉ lệ của sản phẩm và độ dài của chữ, đảm bảo tính thẩm mỹ của hình.')); ?></textarea>
                                <p class="description"><?php esc_html_e('Hiển thị ở Bước 3 (Thiết kế).', 'huy-product-wizard'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_note_step4"><?php esc_html_e('Ghi chú Bước 4', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <textarea name="hn_note_step4" id="hn_note_step4" rows="3" class="large-text code" placeholder="<?php esc_attr_e('Nhập nội dung ghi chú cho Bước 4...', 'huy-product-wizard'); ?>"><?php echo esc_textarea(get_option('hn_note_step4', '')); ?></textarea>
                                <p class="description"><?php esc_html_e('Hiển thị dưới phần "Thông tin thiết kế" ở Bước 4 (Tùy chọn).', 'huy-product-wizard'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_time_finished_text"><?php esc_html_e('Thời gian hoàn thiện (Bước 4)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <textarea name="hn_time_finished_text" id="hn_time_finished_text" rows="2" class="large-text code"><?php echo esc_textarea(get_option('hn_time_finished_text', '(*) Đơn hàng sẽ được hoàn thiện sau khoảng {time} ngày (Chưa kể thời gian ship)')); ?></textarea>
                                <p class="description"><?php esc_html_e('Dùng {time} để điền số ngày từ custom field sản phẩm. Ví dụ: "Hoàn thiện sau khoảng {time} ngày".', 'huy-product-wizard'); ?></p>
                            </td>
                        </tr>

                        <!-- NEW: TOOLBAR & LAYOUT CUSTOMIZATION -->
                        <tr>
                            <th scope="row" colspan="2" style="background: #f0f0f1; padding: 10px; font-weight: bold;">
                                <?php esc_html_e('3. Tùy biến Toolbar & Bố cục (Layout)', 'huy-product-wizard'); ?>
                            </th>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_wizard_layout_style"><?php esc_html_e('Kiểu giao diện Wizard', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <?php $layout = get_option('hn_wizard_layout_style', 'floating'); ?>
                                <select name="hn_wizard_layout_style" id="hn_wizard_layout_style">
                                    <option value="floating" <?php selected($layout, 'floating'); ?>><?php esc_html_e('Toolbar nổi (Mặc định)', 'huy-product-wizard'); ?></option>
                                    <option value="panel" <?php selected($layout, 'panel'); ?>><?php esc_html_e('Bảng điều khiển tĩnh (Mẫu mới)', 'huy-product-wizard'); ?></option>
                                </select>
                                <p class="description"><?php esc_html_e('Chọn kiểu hiển thị các nút chức năng trên Canvas.', 'huy-product-wizard'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e('Hiển thị các nút chức năng', 'huy-product-wizard'); ?></th>
                            <td>
                                <fieldset>
                                    <label><input type="checkbox" name="hn_show_tb_font" value="1" <?php checked(get_option('hn_show_tb_font', 1)); ?> /> <?php esc_html_e('Chọn Font chữ', 'huy-product-wizard'); ?></label><br>
                                    <label><input type="checkbox" name="hn_show_tb_color" value="1" <?php checked(get_option('hn_show_tb_color', 1)); ?> /> <?php esc_html_e('Chọn Màu chữ', 'huy-product-wizard'); ?></label><br>
                                    <label><input type="checkbox" name="hn_show_tb_size" value="1" <?php checked(get_option('hn_show_tb_size', 1)); ?> /> <?php esc_html_e('Ô Kích thước', 'huy-product-wizard'); ?></label><br>
                                    <label><input type="checkbox" name="hn_show_tb_delete" value="1" <?php checked(get_option('hn_show_tb_delete', 1)); ?> /> <?php esc_html_e('Nút Xóa', 'huy-product-wizard'); ?></label>
                                </fieldset>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_toolbar_custom_css"><?php esc_html_e('CSS riêng cho Toolbar/Panel', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <textarea name="hn_toolbar_custom_css" id="hn_toolbar_custom_css" rows="5" cols="50" class="large-text code" placeholder=".text-toolbar { ... }"><?php echo esc_textarea(get_option('hn_toolbar_custom_css', '')); ?></textarea>
                                <p class="description"><?php esc_html_e('Viết CSS tại đây nếu bác muốn tinh chỉnh riêng giao diện của thanh công cụ.', 'huy-product-wizard'); ?></p>
                            </td>
                        </tr>

                        <!-- COLORS -->
                        <tr>
                            <th scope="row" colspan="2" style="background: #f0f0f1; padding: 10px; font-weight: bold;">
                                <?php esc_html_e('4. Màu sắc chính (Theme Colors)', 'huy-product-wizard'); ?>
                            </th>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_color_primary"><?php esc_html_e('Màu chính (Primary)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_color_primary" type="text" id="hn_color_primary" value="<?php echo esc_attr(get_option('hn_color_primary', '#452a15')); ?>" class="regular-text" placeholder="#452a15" />
                                <p class="description"><?php esc_html_e('Màu của tiêu đề, nút bấm chính, viền active step.', 'huy-product-wizard'); ?> (Default: <code>#452a15</code>)</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_color_accent"><?php esc_html_e('Màu phụ (Accent)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <input name="hn_color_accent" type="text" id="hn_color_accent" value="<?php echo esc_attr(get_option('hn_color_accent', '#e9d2c7')); ?>" class="regular-text" placeholder="#e9d2c7"/>
                                <p class="description"><?php esc_html_e('Màu nền phụ, background các nút nhỏ.', 'huy-product-wizard'); ?> (Default: <code>#e9d2c7</code>)</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_custom_css_btn"><?php esc_html_e('Custom CSS Button (.hn-btn)', 'huy-product-wizard'); ?></label></th>
                            <td>
                                <textarea name="hn_custom_css_btn" id="hn_custom_css_btn" rows="5" class="large-text code" placeholder=".hn-btn { ... }"><?php echo esc_textarea(get_option('hn_custom_css_btn', '')); ?></textarea>
                                <p class="description">
                                    <?php esc_html_e('Viết CSS tùy chỉnh cho nút bấm.', 'huy-product-wizard'); ?><br>
                                    <code>.hn-btn</code> : Nút chính (Mua hàng, Tiếp theo)<br>
                                    <code>.hn-btn.secondary</code> : Nút phụ (Quay lại, Upload)<br>
                                    Ví dụ: <code>.hn-btn { border-radius: 30px; }</code>
                                </p>
                            </td>
                        </tr>
                    </table>

                    <?php submit_button(); ?>
                </form>
            </div>
        </div>

        <!-- Tab Content: Color Text -->
        <div id="tab-color-text" class="hn-tab-content" style="display: none;">
            <div class="card">
                <h2><?php esc_html_e('Quản lý Color Text', 'huy-product-wizard'); ?></h2>
                <p class="description">
                    <?php esc_html_e('Quản lý các màu text trong attribute pa_color-text. Kiểm tra ảnh tương ứng trong FileBird và nhập mã màu hex cho từng màu.', 'huy-product-wizard'); ?>
                </p>

                <?php
    // Xử lý save mã màu Color Text
    if (isset($_POST['hn_save_color_text_hex']) && current_user_can('manage_options')) {
        check_admin_referer('hn_save_color_text_hex');

        if (!empty($_POST['color_text_hex']) && is_array($_POST['color_text_hex'])) {
            $saved_count = 0;
            foreach ($_POST['color_text_hex'] as $term_id => $hex_value) {
                $term_id = absint($term_id);
                if (!$term_id)
                    continue;

                $hex_value = sanitize_text_field($hex_value);

                if (!empty($hex_value)) {
                    // Validate và format hex color
                    $hex_value = trim($hex_value);
                    if (preg_match('/^#?[0-9a-fA-F]{3,6}$/', $hex_value)) {
                        // Đảm bảo có dấu #
                        $hex_value = strpos($hex_value, '#') === 0 ? strtolower($hex_value) : '#' . strtolower($hex_value);
                        // Expand 3 ký tự thành 6 (ví dụ: #f00 -> #ff0000)
                        if (strlen($hex_value) === 4) {
                            $hex_code = substr($hex_value, 1);
                            $hex_value = '#' . $hex_code[0] . $hex_code[0] . $hex_code[1] . $hex_code[1] . $hex_code[2] . $hex_code[2];
                        }
                        update_term_meta($term_id, 'pa_color_text_hex', $hex_value);
                        $saved_count++;
                    }
                    else {
                        // Invalid format, xóa giá trị
                        delete_term_meta($term_id, 'pa_color_text_hex');
                    }
                }
                else {
                    // Nếu rỗng, xóa meta
                    delete_term_meta($term_id, 'pa_color_text_hex');
                }
            }

            if ($saved_count > 0) {
                echo '<div class="notice notice-success is-dismissible"><p>✅ Đã lưu mã màu cho ' . esc_html($saved_count) . ' màu.</p></div>';
            }
        }
    }

    // Lấy tất cả terms trong pa_color-text
    // Kiểm tra taxonomy có tồn tại không trước khi query
    $color_text_terms = array();
    if (taxonomy_exists('pa_color-text')) {
        $terms_result = get_terms(array(
            'taxonomy' => 'pa_color-text',
            'hide_empty' => false,
        ));

        // Handle lỗi từ get_terms
        if (is_wp_error($terms_result)) {
            $color_text_terms = array();
        }
        else {
            $color_text_terms = $terms_result;
        }
    }

    // Lấy danh sách ảnh từ FileBird folder "Color Text Images"
    $color_text_imgs = array(); // slug => url
    $filebird_folder_id = null;

    try {
        $filebird_folder_id = hn_get_filebird_folder_id_by_name('Color Text Images', 0);
        if (!$filebird_folder_id)
            $filebird_folder_id = hn_get_filebird_folder_id_by_name('Color Text Images', null);
    }
    catch (Exception $e) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Huy Wizard: Error getting FileBird folder ID: ' . $e->getMessage());
        }
    }
    catch (Error $e) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Huy Wizard: Error getting FileBird folder ID: ' . $e->getMessage());
        }
    }

    global $wpdb;
    if ($filebird_folder_id) {
        try {
            // Fallback: query trực tiếp từ database (method getAttachmentIdsByFolderId() không tồn tại)
            $table_name = $wpdb->prefix . 'fbv_attachment_folder';

            // Suppress errors và thử query
            $wpdb->suppress_errors = true;
            $ct_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT attachment_id FROM {$table_name} WHERE folder_id = %d",
                $filebird_folder_id
            ));
            $wpdb->suppress_errors = false;

            // Kiểm tra xem có lỗi không (table không tồn tại)
            if ($wpdb->last_error) {
                // Table không tồn tại hoặc có lỗi, bỏ qua
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('Huy Wizard: FileBird attachment table error: ' . $wpdb->last_error);
                }
            }
            elseif (!empty($ct_ids) && is_array($ct_ids)) {
                $q = new WP_Query(array(
                    'post_type' => 'attachment',
                    'post_status' => 'inherit',
                    'posts_per_page' => -1,
                    'post__in' => $ct_ids,
                    'orderby' => 'post__in',
                ));
                if ($q->have_posts()) {
                    foreach ($q->posts as $att) {
                        $slug = sanitize_title($att->post_name);
                        $url = wp_get_attachment_image_url($att->ID, 'thumbnail');
                        if ($url) {
                            $color_text_imgs[$slug] = array(
                                'url' => $url,
                                'full_url' => wp_get_attachment_image_url($att->ID, 'full'),
                                'attachment_id' => $att->ID,
                            );
                        }
                    }
                }
                wp_reset_postdata();
            }
        }
        catch (Exception $e) {
            $wpdb->suppress_errors = false;
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Huy Wizard: Error querying FileBird attachments: ' . $e->getMessage());
            }
        }
        catch (Error $e) {
            $wpdb->suppress_errors = false;
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Huy Wizard: Error querying FileBird attachments: ' . $e->getMessage());
            }
        }
    }
?>

                <!-- Form: Tạo Attribute Thủ Công -->
                <div style="margin: 20px 0; padding: 15px; background: #fff; border: 1px solid #ccd0d4; border-left: 4px solid #2271b1; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                    <h3 style="margin: 0 0 10px; font-size: 14px;"><?php esc_html_e('➕ Thêm mới Color Text (Attribute)', 'huy-product-wizard'); ?></h3>
                    <form method="post" style="display: flex; gap: 10px; align-items: flex-end;">
                        <?php wp_nonce_field('hn_create_term_action', 'hn_create_term_nonce'); ?>
                        <input type="hidden" name="term_taxonomy" value="pa_color-text">
                        
                        <div style="flex: 1;">
                           <label style="display: block; margin-bottom: 5px; font-size: 12px; font-weight: 500;"><?php esc_html_e('Tên Màu/Text (Ví dụ: Đỏ, Xanh)', 'huy-product-wizard'); ?></label>
                           <input type="text" name="term_name" required class="regular-text" style="width: 100%;" placeholder="<?php esc_attr_e('Nhập tên màu...', 'huy-product-wizard'); ?>">
                        </div>
                        
                        <div style="flex: 1;">
                           <label style="display: block; margin-bottom: 5px; font-size: 12px; font-weight: 500;"><?php esc_html_e('Slug (Tùy chọn)', 'huy-product-wizard'); ?></label>
                           <input type="text" name="term_slug" class="regular-text" style="width: 100%;" placeholder="<?php esc_attr_e('do, xanh', 'huy-product-wizard'); ?>">
                        </div>
                        
                        <button type="submit" name="hn_create_term_submit" class="button button-primary">
                            <?php esc_html_e('Thêm mới', 'huy-product-wizard'); ?>
                        </button>
                    </form>
                </div>

                <?php if (empty($color_text_terms)): ?>
                    <div style="margin: 20px 0; padding: 15px; background: #fff3cd; border-left: 4px solid #ffb900; border-radius: 4px;">
                        <p style="margin: 0;">
                            <strong>⚠️ Chưa có term nào trong attribute pa_color-text.</strong><br>
                            <?php esc_html_e('Vui lòng chạy "Setup tự động" để tạo attribute, sau đó thêm các term màu text trong WooCommerce → Products → Attributes → Color Text.', 'huy-product-wizard'); ?>
                        </p>
                    </div>
                <?php
    else: ?>
                    <form method="post" action="">
                        <?php wp_nonce_field('hn_save_color_text_hex'); ?>
                        
                        <!-- Action Bar: Delete Actions -->
                        <div style="margin: 10px 0; display: flex; justify-content: flex-end; gap: 10px;">
                            <button type="button" class="button hn-delete-selected-btn" data-type="color_text">
                                🗑 <?php esc_html_e('Xóa mục đã chọn', 'huy-product-wizard'); ?>
                            </button>
                            <button type="button" class="button button-link-delete hn-delete-all-btn" data-type="color_text" style="color: #b32d2e; border-color: #b32d2e;">
                                ⚠️ <?php esc_html_e('Xóa tất cả Color Text', 'huy-product-wizard'); ?>
                            </button>
                        </div>
                        
                        <table class="wp-list-table widefat fixed striped" style="margin-top: 20px;">
                            <thead>
                                <tr>
                                    <th style="width: 5%;"><input type="checkbox" class="hn-check-all" data-target=".hn-check-item-color"></th>
                                    <th style="width: 5%;"><?php esc_html_e('ID', 'huy-product-wizard'); ?></th>
                                    <th style="width: 20%;"><?php esc_html_e('Tên màu', 'huy-product-wizard'); ?></th>
                                    <th style="width: 15%;"><?php esc_html_e('Slug', 'huy-product-wizard'); ?></th>
                                    <th style="width: 20%;"><?php esc_html_e('Ảnh trong FileBird', 'huy-product-wizard'); ?></th>
                                    <th style="width: 15%;"><?php esc_html_e('Mã màu Hex', 'huy-product-wizard'); ?></th>
                                    <th style="width: 10%;"><?php esc_html_e('Preview', 'huy-product-wizard'); ?></th>
                                    <th style="width: 10%;"><?php esc_html_e('Thao tác', 'huy-product-wizard'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($color_text_terms as $term):
            $term_id = $term->term_id;
            $term_slug = $term->slug;
            $term_name = $term->name;

            // Check xem có ảnh tương ứng không
            $has_image = isset($color_text_imgs[$term_slug]);
            $image_data = $has_image ? $color_text_imgs[$term_slug] : null;

            // Lấy mã màu hiện tại
            $current_hex = get_term_meta($term_id, 'pa_color_text_hex', true);
?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="hn-check-item hn-check-item-color" 
                                                   value="<?php echo esc_attr($term_id); ?>" 
                                                   data-slug="<?php echo esc_attr($term_slug); ?>"
                                                   data-taxonomy="pa_color-text">
                                        </td>
                                        <td><?php echo esc_html($term_id); ?></td>
                                        <td><strong><?php echo esc_html($term_name); ?></strong></td>
                                        <td><code><?php echo esc_html($term_slug); ?></code></td>
                                        <td>
                                            <?php if ($has_image && $image_data): ?>
                                                <div style="display: flex; align-items: center; gap: 10px;">
                                                    <img src="<?php echo esc_url($image_data['full_url']); ?>" 
                                                         alt="<?php echo esc_attr($term_name); ?>" 
                                                         style="width: 50px; height: auto; object-fit: cover; border-radius: 4px; border: 1px solid #ddd;" />
                                                    <div>
                                                        <span style="color: #00a32a;">✓ Có ảnh</span><br>
                                                        <a href="<?php echo esc_url($image_data['full_url']); ?>" 
                                                           target="_blank" 
                                                           style="font-size: 11px; color: #2271b1;">
                                                            <?php esc_html_e('Xem ảnh', 'huy-product-wizard'); ?>
                                                        </a>
                                                        <div style="margin-top: 5px; display: flex; gap: 5px;">
                                                            <button type="button" class="button button-small hn-replace-image-btn"
                                                                    data-term-slug="<?php echo esc_attr($term_slug); ?>"
                                                                    data-attachment-id="<?php echo esc_attr($image_data['attachment_id']); ?>"
                                                                    data-folder-id="<?php echo esc_attr($filebird_folder_id); ?>">
                                                                🔄 <?php esc_html_e('Thay', 'huy-product-wizard'); ?>
                                                            </button>
                                                            <button type="button" class="button button-small hn-delete-image-btn" style="color: #b32d2e; border-color: #b32d2e;"
                                                                    data-attachment-id="<?php echo esc_attr($image_data['attachment_id']); ?>">
                                                                ❌ <?php esc_html_e('Xóa', 'huy-product-wizard'); ?>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php
            else: ?>
                                                <span style="color: #d63638;">✗ Không có ảnh</span><br>
                                                <small style="color: #646970; font-size: 11px;">
                                                    <?php esc_html_e('Cần upload ảnh có slug "', 'huy-product-wizard'); ?>
                                                    <code><?php echo esc_html($term_slug); ?></code>
                                                    <?php esc_html_e('" vào FileBird folder "Color Text Images"', 'huy-product-wizard'); ?>
                                                    <?php if ($filebird_folder_id): ?>
                                                        (ID: <?php echo esc_html($filebird_folder_id); ?>)
                                                    <?php
                endif; ?>
                                                </small>
                                                <div style="margin-top: 5px;">
                                                    <button type="button" class="button button-small hn-upload-media-btn" data-folder-id="<?php echo esc_attr($filebird_folder_id); ?>">
                                                        📤 <?php esc_html_e('Upload (Media)', 'huy-product-wizard'); ?>
                                                    </button>
                                                </div>
                                            <?php
            endif; ?>
                                        </td>
                                        <td>
                                            <input type="text" 
                                                   name="color_text_hex[<?php echo esc_attr($term_id); ?>]" 
                                                   id="color_text_hex_<?php echo esc_attr($term_id); ?>"
                                                   value="<?php echo esc_attr($current_hex); ?>" 
                                                   placeholder="#ffffff" 
                                                   pattern="#?[0-9a-fA-F]{3,6}"
                                                   style="width: 120px; font-family: monospace;" />
                                            <p class="description" style="margin: 5px 0 0 0; font-size: 11px;">
                                                <?php esc_html_e('Ví dụ: #ff0000 hoặc ff0000', 'huy-product-wizard'); ?>
                                            </p>
                                        </td>
                                        <td>
                                            <?php if (!empty($current_hex)):
                $preview_hex = $current_hex;
                // Đảm bảo có dấu #
                if (strpos($preview_hex, '#') !== 0) {
                    $preview_hex = '#' . $preview_hex;
                }
?>
                                                <div style="display: flex; align-items: center; gap: 10px;">
                                                    <div style="width: 50px; height: auto; background-color: <?php echo esc_attr($preview_hex); ?>; border: 1px solid #ddd; border-radius: 4px;"></div>
                                                    <code style="font-size: 12px;"><?php echo esc_html($current_hex); ?></code>
                                                </div>
                                            <?php
            else: ?>
                                                <span style="color: #646970; font-style: italic; font-size: 12px;">
                                                    <?php esc_html_e('Chưa có mã màu', 'huy-product-wizard'); ?>
                                                </span>
                                            <?php
            endif; ?>
                                        </td>
                                        <td>
                                            <button type="button" class="button button-small button-link-delete hn-delete-term-btn"
                                                    data-term-id="<?php echo esc_attr($term->term_id); ?>"
                                                    data-term-slug="<?php echo esc_attr($term_slug); ?>"
                                                    data-taxonomy="pa_color-text"
                                                    style="color: #b32d2e;">
                                                <?php esc_html_e('Xóa', 'huy-product-wizard'); ?>
                                            </button>
                                        </td>
                                    </tr>
                                <?php
        endforeach; ?>
                            </tbody>
                        </table>
                        
                        <p style="margin-top: 20px;">
                            <button type="submit" name="hn_save_color_text_hex" class="button button-primary button-large">
                                <?php esc_html_e('💾 Lưu tất cả mã màu', 'huy-product-wizard'); ?>
                            </button>
                        </p>
                    </form>

                    <div style="margin-top: 30px; padding: 15px; background: #f0f0f1; border-radius: 4px;">
                        <h3 style="margin-top: 0;"><?php esc_html_e('Thông tin:', 'huy-product-wizard'); ?></h3>
                        <ul style="list-style: disc; margin-left: 24px;">
                            <li>
                                <strong><?php esc_html_e('Tổng số terms:', 'huy-product-wizard'); ?></strong> 
                                <?php echo count($color_text_terms); ?>
                            </li>
                            <li>
                                <strong><?php esc_html_e('Số ảnh trong FileBird folder:', 'huy-product-wizard'); ?></strong> 
                                <?php echo count($color_text_imgs); ?>
                            </li>
                            <li>
                                <strong><?php esc_html_e('FileBird folder:', 'huy-product-wizard'); ?></strong> 
                                <?php if ($filebird_folder_id): ?>
                                    <code><?php echo esc_html($filebird_folder_id); ?></code> (Color Text Images)
                                <?php
        else: ?>
                                    <span style="color: #d63638;">✗ Không tìm thấy folder "Color Text Images"</span>
                                    <br><small style="color: #646970;"><?php esc_html_e('Vui lòng chạy "Setup tự động" để tạo folder.', 'huy-product-wizard'); ?></small>
                                <?php
        endif; ?>
                            </li>
                        </ul>
                        <p style="margin-top: 15px; padding: 10px; background: #fff3cd; border-left: 4px solid #ffb900; border-radius: 4px;">
                            <strong>💡 <?php esc_html_e('Lưu ý:', 'huy-product-wizard'); ?></strong><br>
                            <?php esc_html_e('• Tên file ảnh trong FileBird folder phải khớp với slug của term để tự động map.', 'huy-product-wizard'); ?><br>
                            <?php esc_html_e('• Ví dụ: term có slug "xanh-baby" thì ảnh phải có tên "xanh-baby.jpg" (hoặc .png, .gif...).', 'huy-product-wizard'); ?><br>
                            <?php esc_html_e('• Mã màu hex sẽ được dùng để hiển thị màu text trong wizard.', 'huy-product-wizard'); ?>
                        </p>
                    </div>
                <?php
    endif; ?>
            </div>
        </div>

        <!-- Tab Content: Hướng dẫn sử dụng -->
        <div id="tab-guide" class="hn-tab-content" style="display: none;">
            
            <!-- SECTION: KÍCH HOẠT PRO -->
            <div style="background: #fff; border: 1px solid #dcdcde; border-left: 4px solid #72aee6; border-radius: 8px; padding: 25px; margin-top: 15px;">
                <h3 style="margin-top: 0; color: #1d2327; font-size: 20px; margin-bottom: 15px;">
                    <?php esc_html_e('1. Kích hoạt Chế độ PRO', 'huy-product-wizard'); ?>
                </h3>
                <p style="font-size: 14px; margin-bottom: 15px;">
                    <?php esc_html_e('Mặc định plugin chạy ở chế độ **Free** (chỉ 1 mặt, không có Fixed Slots). Để bật đầy đủ tính năng 2 mặt và thiết kế nâng cao, bạn cần kích hoạt chế độ PRO.', 'huy-product-wizard'); ?>
                </p>
                <div style="background: #f0f0f1; padding: 15px; border-radius: 4px;">
                    <strong style="display:block; margin-bottom: 10px;"><?php esc_html_e('Cách kích hoạt:', 'huy-product-wizard'); ?></strong>
                    <ul style="list-style: disc; margin-left: 20px;">
                        <li><?php esc_html_e('Nhập **Mã kích hoạt PRO** tại tab "Setup tự động" và lưu lại.', 'huy-product-wizard'); ?></li>
                    </ul>
                </div>
            </div>

            <!-- SECTION: CUSTOM SHORTCODES -->
            <div style="background: #fff; border: 1px solid #dcdcde; border-left: 4px solid #00a32a; border-radius: 8px; padding: 25px; margin-top: 20px;">
                <h3 style="margin-top: 0; color: #1d2327; font-size: 20px; margin-bottom: 15px;">
                    <?php esc_html_e('2. Tùy biến nội dung các bước (Custom Shortcodes)', 'huy-product-wizard'); ?>
                </h3>
                <p style="font-size: 14px; margin-bottom: 15px;">
                    <?php esc_html_e('Bạn có thể chèn thêm nội dung tùy chỉnh (HTML, Text, Banner...) vào bên dưới mỗi bước của Wizard bằng cách khai báo Shortcode trong file functions.php của theme.', 'huy-product-wizard'); ?>
                </p>
                
                <table class="widefat striped" style="border: 1px solid #c3c4c7;">
                    <thead>
                        <tr>
                            <th style="font-weight: 600;">Shortcode</th>
                            <th style="font-weight: 600;">Vị trí hiển thị</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>[hn_wizard_step_1]</code></td>
                            <td><?php esc_html_e('Bước 1 (Thông tin SP) - Dưới phần mô tả', 'huy-product-wizard'); ?></td>
                        </tr>
                        <tr>
                            <td><code>[hn_wizard_step_2]</code></td>
                            <td><?php esc_html_e('Bước 2 (Chọn biến thể) - Dưới các nút điều hướng', 'huy-product-wizard'); ?></td>
                        </tr>
                        <tr>
                            <td><code>[hn_wizard_step_3]</code></td>
                            <td><?php esc_html_e('Bước 3 (Thiết kế) - Dưới khu vực canvas', 'huy-product-wizard'); ?></td>
                        </tr>
                    </tbody>
                </table>

                <p style="margin-top: 15px; margin-bottom: 10px;"><strong><?php esc_html_e('Ví dụ code trong functions.php:', 'huy-product-wizard'); ?></strong></p>
                <div style="background: #1e1e1e; color: #d4d4d4; padding: 15px; border-radius: 4px; font-family: 'Courier New', monospace; font-size: 13px; overflow-x: auto;">
add_shortcode('hn_wizard_step_1', function() {
    return '&lt;div style=&quot;background:#e7f5ff; padding:10px; border-radius:4px;&quot;&gt;
                &lt;strong&gt;Lưu ý:&lt;/strong&gt; Vui lòng đọc kỹ hướng dẫn đo size trước khi chọn.
            &lt;/div&gt;';
});
                </div>
            </div>

            <!-- SECTION: SHORTCODE CHÍNH (CŨ) -->
            <div style="background: #f6f7f7; border: 1px solid #dcdcde; border-left: 4px solid #2271b1; border-radius: 8px; padding: 25px; margin-top: 20px;">
                <h3 style="margin-top: 0; color: #1d2327; font-size: 20px; margin-bottom: 15px;"><?php esc_html_e('3. Hướng dẫn sử dụng Main Shortcode', 'huy-product-wizard'); ?></h3>
                
                <h4 style="margin-top: 0; color: #1d2327; font-size: 16px; margin-bottom: 10px;"><?php esc_html_e('Shortcode hiển thị plugin:', 'huy-product-wizard'); ?></h4>
                
                <div style="margin-bottom: 25px;">
                    <div style="background: #fff; padding: 15px 20px; border-radius: 6px; margin-bottom: 15px; border: 1px solid #dcdcde;">
                        <code style="background: #f6f7f7; padding: 8px 12px; border-radius: 6px; font-size: 16px; display: inline-block; color: #d63384; font-weight: 600;">
                            [product_custom_tabs]
                        </code>
                    </div>
                    <p style="margin: 0; color: #646970; line-height: 1.6;">
                        <?php esc_html_e('Shortcode này hiển thị wizard thiết kế sản phẩm tùy chỉnh trên trang sản phẩm WooCommerce.', 'huy-product-wizard'); ?>
                    </p>
                    
                    <div style="background: #fff; padding: 20px; border-left: 4px solid #2271b1; border-radius: 6px; margin: 20px 0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                        <strong style="display: block; margin-bottom: 10px;"><?php esc_html_e('Các tham số tùy chọn:', 'huy-product-wizard'); ?></strong>
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #f0f0f1;">
                                    <th style="padding: 8px; text-align: left; border: 1px solid #ddd;"><?php esc_html_e('Tham số', 'huy-product-wizard'); ?></th>
                                    <th style="padding: 8px; text-align: left; border: 1px solid #ddd;"><?php esc_html_e('Mô tả', 'huy-product-wizard'); ?></th>
                                    <th style="padding: 8px; text-align: left; border: 1px solid #ddd;"><?php esc_html_e('Mặc định', 'huy-product-wizard'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style="padding: 8px; border: 1px solid #ddd;"><code>icon_folder_name</code></td>
                                    <td style="padding: 8px; border: 1px solid #ddd;"><?php esc_html_e('Tên folder FileBird chứa icon', 'huy-product-wizard'); ?></td>
                                    <td style="padding: 8px; border: 1px solid #ddd;"><code>Icon</code></td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px; border: 1px solid #ddd;"><code>icon_limit</code></td>
                                    <td style="padding: 8px; border: 1px solid #ddd;"><?php esc_html_e('Số lượng icon tối đa hiển thị', 'huy-product-wizard'); ?></td>
                                    <td style="padding: 8px; border: 1px solid #ddd;"><code>500</code></td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px; border: 1px solid #ddd;"><code>font_dir</code></td>
                                    <td style="padding: 8px; border: 1px solid #ddd;"><?php esc_html_e('Đường dẫn thư mục chứa font (server path)', 'huy-product-wizard'); ?></td>
                                    <td style="padding: 8px; border: 1px solid #ddd;"><?php esc_html_e('Tự động', 'huy-product-wizard'); ?></td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px; border: 1px solid #ddd;"><code>font_url</code></td>
                                    <td style="padding: 8px; border: 1px solid #ddd;"><?php esc_html_e('URL thư mục chứa font (public URL)', 'huy-product-wizard'); ?></td>
                                    <td style="padding: 8px; border: 1px solid #ddd;"><?php esc_html_e('Tự động', 'huy-product-wizard'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div style="background: #fff; padding: 15px; border-left: 4px solid #00a32a; margin: 15px 0;">
                        <strong style="display: block; margin-bottom: 10px;"><?php esc_html_e('Ví dụ sử dụng:', 'huy-product-wizard'); ?></strong>
                        <div style="background: #1e1e1e; color: #d4d4d4; padding: 12px; border-radius: 4px; font-family: 'Courier New', monospace; font-size: 13px; overflow-x: auto; margin: 10px 0;">
                            <div style="margin-bottom: 8px;">
                                <span style="color: #569cd6;"><?php esc_html_e('// Cách đơn giản nhất (dùng mặc định):', 'huy-product-wizard'); ?></span><br>
                                <span style="color: #ce9178;">[product_custom_tabs]</span>
                            </div>
                            <div style="margin-bottom: 8px;">
                                <span style="color: #569cd6;"><?php esc_html_e('// Với tham số tùy chỉnh:', 'huy-product-wizard'); ?></span><br>
                                <span style="color: #ce9178;">[product_custom_tabs icon_folder_name="Icon" icon_limit="100"]</span>
                            </div>
                            <div>
                                <span style="color: #569cd6;"><?php esc_html_e('// Đầy đủ tham số:', 'huy-product-wizard'); ?></span><br>
                                <span style="color: #ce9178;">[product_custom_tabs icon_folder_name="Icon" icon_limit="200" font_dir="/path/to/fonts" font_url="https://example.com/fonts"]</span>
                            </div>
                        </div>
                    </div>

                    <div style="background: #fff8e1; padding: 20px; border-left: 4px solid #ffb900; border-radius: 6px; margin: 20px 0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                        <strong style="display: block; margin-bottom: 15px; color: #1d2327; font-size: 16px;"><?php esc_html_e('📍 Nên dán ở đâu?', 'huy-product-wizard'); ?></strong>
                        <ul style="margin: 10px 0; padding-left: 20px;">
                            <li style="margin-bottom: 8px;">
                                <strong><?php esc_html_e('Trong Single Product Template:', 'huy-product-wizard'); ?></strong><br>
                                <span style="color: #646970; font-size: 13px;">
                                    <?php esc_html_e('Vào ', 'huy-product-wizard'); ?>
                                    <code>WooCommerce → Settings → Products → Single product page</code>
                                    <?php esc_html_e(' hoặc chỉnh sửa template file ', 'huy-product-wizard'); ?>
                                    <code>single-product.php</code>
                                    <?php esc_html_e(' trong theme của bạn.', 'huy-product-wizard'); ?>
                                </span>
                            </li>
                            <li style="margin-bottom: 8px;">
                                <strong><?php esc_html_e('Trong Product Description:', 'huy-product-wizard'); ?></strong><br>
                                <span style="color: #646970; font-size: 13px;">
                                    <?php esc_html_e('Dán shortcode vào phần "Mô tả ngắn" hoặc "Mô tả" của sản phẩm trong WordPress Admin → Products → Edit Product.', 'huy-product-wizard'); ?>
                                </span>
                            </li>
                            <li style="margin-bottom: 8px;">
                                <strong><?php esc_html_e('Trong Page Builder (Elementor, Gutenberg, etc.):', 'huy-product-wizard'); ?></strong><br>
                                <span style="color: #646970; font-size: 13px;">
                                    <?php esc_html_e('Sử dụng widget "Shortcode" và dán ', 'huy-product-wizard'); ?>
                                    <code>[product_custom_tabs]</code>
                                    <?php esc_html_e(' vào đó. Đảm bảo đang ở trong Single Product template.', 'huy-product-wizard'); ?>
                                </span>
                            </li>
                            <li>
                                <strong><?php esc_html_e('Trong Custom Template:', 'huy-product-wizard'); ?></strong><br>
                                <span style="color: #646970; font-size: 13px;">
                                    <?php esc_html_e('Nếu bạn có custom template, dán shortcode vào bất kỳ đâu trong template, nhưng phải đảm bảo đang ở trong context của WooCommerce product (', 'huy-product-wizard'); ?>
                                    <code>is_product()</code>
                                    <?php esc_html_e(' phải trả về true).', 'huy-product-wizard'); ?>
                                </span>
                            </li>
                        </ul>
                    </div>

                    <div style="background: #e3f2fd; padding: 20px; border-left: 4px solid #2271b1; border-radius: 6px; margin: 20px 0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                        <strong style="display: block; margin-bottom: 15px; color: #1d2327; font-size: 16px;"><?php esc_html_e('⚠️ Lưu ý quan trọng:', 'huy-product-wizard'); ?></strong>
                        <ul style="margin: 10px 0; padding-left: 20px;">
                            <li style="margin-bottom: 5px;">
                                <?php esc_html_e('Shortcode chỉ hoạt động trên trang Single Product của WooCommerce.', 'huy-product-wizard'); ?>
                            </li>
                            <li style="margin-bottom: 5px;">
                                <?php esc_html_e('Đảm bảo đã chạy "Setup tự động" để tạo các FileBird folders và WooCommerce attributes cần thiết.', 'huy-product-wizard'); ?>
                            </li>
                            <li style="margin-bottom: 5px;">
                                <?php esc_html_e('Sản phẩm phải có các attributes: Icon, Font, Color Text để wizard hoạt động đầy đủ.', 'huy-product-wizard'); ?>
                            </li>
                            <li>
                                <?php esc_html_e('Nếu không thấy wizard hiển thị, kiểm tra console browser (F12) để xem lỗi JavaScript.', 'huy-product-wizard'); ?>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab Content: Cài đặt nâng cao -->
        <div id="tab-advanced" class="hn-tab-content" style="display: none;">
            <div style="background: #fff; padding: 20px; border: 1px solid #c3c4c7; border-radius: 4px; margin-top: 20px;">
                <h2 style="font-size: 1.3em; margin: 0 0 20px 0; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                    <?php esc_html_e('Cấu hình Attribute WooCommerce', 'huy-product-wizard'); ?>
                </h2>
                
                <form method="post" action="options.php">
                    <?php settings_fields('hn_pw_advanced_settings'); ?>
                    
                    <div style="background: #e7f5ff; border-left: 4px solid #00a32a; padding: 15px; margin-bottom: 25px;">
                        <p style="margin: 0;">
                            <strong><?php esc_html_e('LƯU Ý QUAN TRỌNG:', 'huy-product-wizard'); ?></strong><br>
                            <?php esc_html_e('Các cài đặt dưới đây quyết định Tên và Slug của các Attributes được tạo ra khi bạn chạy "Setup tự động".', 'huy-product-wizard'); ?><br>
                            <?php esc_html_e('• Nếu bạn đổi TÊN mà giữ nguyên SLUG: Hệ thống sẽ tự động đổi lại tên hiển thị (Label) cho attribute cũ.', 'huy-product-wizard'); ?><br>
                            <?php esc_html_e('• Nếu bạn đổi SLUG: Hệ thống sẽ tạo ra một attribute hoàn toàn mới. Attribute cũ vẫn còn nhưng plugin sẽ dùng attribute mới.', 'huy-product-wizard'); ?>
                        </p>
                    </div>

                    <!-- SECTION 1: ICON -->
                    <h3 style="background: #f0f0f1; padding: 10px; margin-bottom: 15px; border-radius: 4px;">1. Attribute: ICON</h3>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="hn_icon_folder_id">FileBird Folder ID</label></th>
                            <td>
                                <input name="hn_icon_folder_id" type="number" id="hn_icon_folder_id" value="<?php echo esc_attr(get_option('hn_icon_folder_id', 4)); ?>" class="small-text">
                                <p class="description">ID thư mục chứa ảnh Icon trong FileBird.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_icon_attribute_name">Tên hiển thị (Name)</label></th>
                            <td>
                                <?php $val = get_option('hn_icon_attribute_name');
    if (empty($val))
        $val = 'Icon'; ?>
                                <input name="hn_icon_attribute_name" type="text" id="hn_icon_attribute_name" value="<?php echo esc_attr($val); ?>" class="regular-text">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_icon_attribute_slug">Slug kỹ thuật</label></th>
                            <td>
                                <?php $val = get_option('hn_icon_attribute_slug');
    if (empty($val))
        $val = 'icon'; ?>
                                <input name="hn_icon_attribute_slug" type="text" id="hn_icon_attribute_slug" value="<?php echo esc_attr($val); ?>" class="regular-text">
                                <p class="description">Mặc định: <code>icon</code>.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_extra_icon_free_limit">Số icon miễn phí mặc định</label></th>
                            <td>
                                <input name="hn_extra_icon_free_limit" type="number" min="0" step="1" id="hn_extra_icon_free_limit" value="<?php echo esc_attr(get_option('hn_extra_icon_free_limit', 2)); ?>" class="small-text">
                                <p class="description">Số lượng icon miễn phí trước khi bắt đầu tính phí. Mặc định: <code>2</code> (tính phí từ icon thứ 3 trở đi).</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_extra_icon_price">Giá mỗi icon thêm (VNĐ)</label></th>
                            <td>
                                <input name="hn_extra_icon_price" type="number" min="0" step="1000" id="hn_extra_icon_price" value="<?php echo esc_attr(get_option('hn_extra_icon_price', 10000)); ?>" class="regular-text">
                                <p class="description">Số tiền cộng thêm cho mỗi icon vượt quá giới hạn miễn phí. Mặc định: <code>10000</code> (10.000đ). Nhập <code>0</code> để tắt tính phí.</p>
                            </td>
                        </tr>
                    </table>

                    <hr style="margin: 25px 0; border: 0; border-top: 1px solid #ddd;">

                    <!-- SECTION 2: FONT -->
                    <h3 style="background: #f0f0f1; padding: 10px; margin-bottom: 15px; border-radius: 4px;">2. Attribute: FONT</h3>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="hn_font_attribute_name">Tên hiển thị (Name)</label></th>
                            <td>
                                <?php $val = get_option('hn_font_attribute_name');
    if (empty($val))
        $val = 'Font'; ?>
                                <input name="hn_font_attribute_name" type="text" id="hn_font_attribute_name" value="<?php echo esc_attr($val); ?>" class="regular-text">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_font_attribute_slug">Slug kỹ thuật</label></th>
                            <td>
                                <?php $val = get_option('hn_font_attribute_slug');
    if (empty($val))
        $val = 'font'; ?>
                                <input name="hn_font_attribute_slug" type="text" id="hn_font_attribute_slug" value="<?php echo esc_attr($val); ?>" class="regular-text">
                                <p class="description">Mặc định: <code>font</code>.</p>
                            </td>
                        </tr>
                    </table>

                    <hr style="margin: 25px 0; border: 0; border-top: 1px solid #ddd;">

                    <!-- SECTION 3: COLOR TEXT -->
                    <h3 style="background: #f0f0f1; padding: 10px; margin-bottom: 15px; border-radius: 4px;">3. Attribute: COLOR TEXT</h3>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="hn_colortext_folder_id">FileBird Folder ID</label></th>
                            <td>
                                <input name="hn_colortext_folder_id" type="number" id="hn_colortext_folder_id" value="<?php echo esc_attr(get_option('hn_colortext_folder_id', 0)); ?>" class="small-text">
                                <p class="description">Nếu = 0, plugin sẽ tự tìm folder theo tên "Color Text Images".</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_colortext_attribute_name">Tên hiển thị (Name)</label></th>
                            <td>
                                <?php $val = get_option('hn_colortext_attribute_name');
    if (empty($val))
        $val = 'Color Text'; ?>
                                <input name="hn_colortext_attribute_name" type="text" id="hn_colortext_attribute_name" value="<?php echo esc_attr($val); ?>" class="regular-text">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_colortext_attribute_slug">Slug kỹ thuật</label></th>
                            <td>
                                <?php $val = get_option('hn_colortext_attribute_slug');
    if (empty($val))
        $val = 'color-text'; ?>
                                <input name="hn_colortext_attribute_slug" type="text" id="hn_colortext_attribute_slug" value="<?php echo esc_attr($val); ?>" class="regular-text">
                                <p class="description">Mặc định: <code>color-text</code>.</p>
                            </td>
                        </tr>
                    </table>

                    <hr style="margin: 25px 0; border: 0; border-top: 1px solid #ddd;">

                    <!-- SECTION 4: VARIATION (MODE) -->
                    <h3 style="background: #f0f0f1; padding: 10px; margin-bottom: 15px; border-radius: 4px;">4. Attribute: KIỂU HIỂN THỊ (Variation)</h3>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="hn_variation_attribute_name">Tên hiển thị (Name)</label></th>
                            <td>
                                <?php $val = get_option('hn_variation_attribute_name');
    if (empty($val))
        $val = 'Kiểu hiển thị'; ?>
                                <input name="hn_variation_attribute_name" type="text" id="hn_variation_attribute_name" value="<?php echo esc_attr($val); ?>" class="regular-text">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_variation_attribute_slug">Slug kỹ thuật</label></th>
                            <td>
                                <?php $val = get_option('hn_variation_attribute_slug');
    if (empty($val))
        $val = 'kieu-hien-thi'; ?>
                                <input name="hn_variation_attribute_slug" type="text" id="hn_variation_attribute_slug" value="<?php echo esc_attr($val); ?>" class="regular-text">
                                <p class="description">Mặc định: <code>kieu-hien-thi</code>.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_variation_term_1">Tên Term 1 (Mặc định: Text)</label></th>
                            <td>
                                <input name="hn_variation_term_1" type="text" id="hn_variation_term_1" value="<?php echo esc_attr(get_option('hn_variation_term_1', 'Text')); ?>" class="regular-text">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="hn_variation_term_2">Tên Term 2 (Mặc định: Text + Icon)</label></th>
                            <td>
                                <input name="hn_variation_term_2" type="text" id="hn_variation_term_2" value="<?php echo esc_attr(get_option('hn_variation_term_2', 'Text + Icon')); ?>" class="regular-text">
                                <p class="description">Lưu ý: Nếu đổi tên Term ở đây, bạn cần chạy lại "Setup tự động" để plugin tạo Term mới.</p>
                            </td>
                        </tr>
                    </table>
                    
                    <div style="margin-top: 30px;">
                        <?php submit_button(__('Lưu cấu hình', 'huy-product-wizard'), 'primary', 'submit', false); ?>
                    </div>
                </form>
            </div>
        </div>

    </div>
    <?php
}
