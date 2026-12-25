<?php
/**
 * Plugin Name: HN Product Custom Wizard
 * Description: Plugin thiết kế sản phẩm chuyên nghiệp.
 * Version: 1.0
 * Author: Homenest#DEVHLK2903
 */

if (!defined('ABSPATH'))
    exit;

define('HN_PRO_HASH', '053265389ae4ebb1bc42eff18bf13fab');

// Define Custom Upload Paths
$upload = wp_upload_dir();
define('HN_WIZARD_UPLOAD_DIR', $upload['basedir'] . '/huy-product-wizard');
define('HN_WIZARD_UPLOAD_URL', $upload['baseurl'] . '/huy-product-wizard');
define('HN_WIZARD_FONT_DIR', HN_WIZARD_UPLOAD_DIR . '/fonts');
define('HN_WIZARD_FONT_URL', HN_WIZARD_UPLOAD_URL . '/fonts');


/**
 * Kiểm tra phiên bản PRO
 * return true nếu đã kích hoạt PRO (qua wp-config hoặc password)
 */
function hn_is_pro()
{

    // 2. Kiểm tra License Key từ Database
    $license_key = get_option('hn_wizard_license_key', '');
    if (!empty($license_key) && md5($license_key) === HN_PRO_HASH) {
        return true;
    }

    return false;
}

/**
 * Helper: Convert Hex to RGB
 */
function hn_hex2rgb($hex)
{
    $hex = str_replace("#", "", $hex);
    if (strlen($hex) == 3) {
        $r = hexdec(substr($hex, 0, 1) . substr($hex, 0, 1));
        $g = hexdec(substr($hex, 1, 1) . substr($hex, 1, 1));
        $b = hexdec(substr($hex, 2, 1) . substr($hex, 2, 1));
    }
    else {
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
    }
    return "$r, $g, $b";
}
// Nạp file cấu hình admin (menu, settings) tách riêng cho dễ quản lý
require_once plugin_dir_path(__FILE__) . 'hn-UI-in-wp.php';
// Nạp file auto setup (tự động tạo FileBird folders, WooCommerce attributes)
require_once plugin_dir_path(__FILE__) . 'hn-auto-setup.php';
// Hook khi plugin được activate - chạy auto setup
register_activation_hook(__FILE__, function () {
    // Chờ một chút để các plugin khác (WooCommerce, FileBird) đã load xong

    add_option('hn_wizard_activation_pending', true);



    // Xóa cache kiểm tra plugin để đảm bảo check lại mới nhất

    delete_transient('hn_required_plugins_status');

});



// Hook khi plugin deactivate - xóa cache để lần sau kích hoạt check lại từ đầu

register_deactivation_hook(__FILE__, function () {

    delete_transient('hn_required_plugins_status');

});



/* ==========================================================================
 1. KIỂM TRA ĐIỀU KIỆN & THÔNG BÁO PLUGIN PHỤ THUỘC
 ========================================================================== */



/**
 * Kiểm tra các plugin phụ thuộc cần thiết
 * @return array Mảng các plugin thiếu: ['required' => [...], 'recommended' => [...]]
 */

function hn_check_required_plugins()
{
    // Không cache kết quả để đảm bảo check chính xác realtime
    // Việc check class_exists rất nhẹ, không gây ảnh hưởng hiệu năng

    $missing = array(
        'required' => array(),
        'recommended' => array(),
    );



    // === PLUGIN BẮT BUỘC ===

    // 1. WooCommerce (bắt buộc)

    if (!class_exists('WooCommerce')) {

        $missing['required'][] = array(

            'name' => 'WooCommerce',

            'slug' => 'woocommerce',

            'url' => 'https://wordpress.org/plugins/woocommerce/',

            'message' => 'Plugin này cần WooCommerce để quản lý sản phẩm và biến thể.',

        );

    }



    // 2. FileBird (bắt buộc cho chức năng đồng bộ icon)

    // Rút gọn check class

    if (!class_exists('\FileBird\Classes\Helpers') && !class_exists('FileBird\Classes\Helpers')) {

        $missing['required'][] = array(

            'name' => 'FileBird',

            'slug' => 'filebird',

            'url' => 'https://wordpress.org/plugins/filebird/',

            'message' => 'Plugin này cần FileBird để quản lý icon và đồng bộ với Media Library.',

        );

    }



    // === PLUGIN KHUYẾN NGHỊ (không bắt buộc nhưng nên có) ===

    // 3. Secure Custom Fields (SCF) - dùng cho custom fields như 'content', 'time_finished'

    if (!hn_has_scf()) {

        $missing['recommended'][] = array(

            'name' => 'Secure Custom Fields (SCF)',

            'slug' => 'secure-custom-fields',

            'url' => 'https://wordpress.org/plugins/secure-custom-fields/',

            'message' => 'Nếu không có SCF, các trường tùy chỉnh như "Nội dung hướng dẫn canh chỉnh" và "Thời gian hoàn thiện" sẽ không hoạt động. Plugin vẫn có thể dùng Custom Fields mặc định của WordPress.',

        );

    }



    return $missing;
}



/**
 * Kiểm tra xem Secure Custom Fields (SCF) có đang kích hoạt không
 * @return bool
 */

function hn_has_scf()
{

    // Kiểm tra theo nhiều cách để đảm bảo phát hiện được SCF

    // 1. Kiểm tra class/function của SCF

    if (class_exists('SCF') || function_exists('scf') || function_exists('scf_get_field') || defined('SCF_VERSION')) {

        return true;

    }



    // 2. Kiểm tra plugin đang active theo slug phổ biến

    if (!function_exists('is_plugin_active')) {

        require_once ABSPATH . 'wp-admin/includes/plugin.php';

    }



    $candidate_slugs = array(

        'secure-custom-fields/secure-custom-fields.php',

        'secure-custom-fields/secure-custom-fields-main.php',

        'scf/secure-custom-fields.php',

    );



    foreach ($candidate_slugs as $slug) {

        if (is_plugin_active($slug)) {

            return true;

        }

    }



    // 3. Quét danh sách plugin theo tên

    if (function_exists('get_plugins')) {

        $all = get_plugins();

        foreach ($all as $path => $data) {

            $name = isset($data['Name']) ? strtolower($data['Name']) : '';

            if (strpos($name, 'secure custom fields') !== false || strpos($name, 'scf') !== false) {

                if (is_plugin_active($path)) {

                    return true;

                }

            }

        }

    }



    return false;

}



/**
 * Helper function để lấy custom field từ SCF hoặc fallback về post meta
 * @param string $key Tên field
 * @param int $post_id ID của post
 * @param bool $single Lấy single value hay array (cho post meta)
 * @return mixed
 */

function hn_get_field($key, $post_id = null, $single = true)
{

    // Ưu tiên SCF nếu có

    if (function_exists('scf_get_field')) {

        $value = scf_get_field($key, $post_id);

        if ($value !== null && $value !== '') {

            return $value;

        }

    }



    // Fallback về post meta mặc định của WordPress

    if ($post_id === null) {

        global $post;

        $post_id = $post ? $post->ID : 0;

    }



    if ($post_id) {

        return get_post_meta($post_id, $key, $single);

    }



    return '';

}



/**
 * Hiển thị thông báo admin về plugin thiếu
 */

add_action('admin_notices', function () {

    // Chỉ hiển thị cho admin

    if (!current_user_can('manage_options')) {

        return;

    }



    $missing = hn_check_required_plugins();



    // Nếu không thiếu gì thì không hiển thị

    if (empty($missing['required']) && empty($missing['recommended'])) {

        return;

    }



    // Thông báo plugin BẮT BUỘC

    if (!empty($missing['required'])) {

?>

        <div class="notice notice-error is-dismissible">

            <h3 style="margin-top: 12px; margin-bottom: 8px;">

                <span style="color: #d63638;">⚠️ HN Product Wizard:</span> Thiếu plugin bắt buộc

            </h3>

            <p style="margin-bottom: 12px; font-weight: 600;">

                Plugin này cần các plugin sau để hoạt động đầy đủ:

            </p>

            <ul style="list-style: disc; margin-left: 24px; margin-bottom: 12px;">

                <?php foreach ($missing['required'] as $plugin): ?>

                    <li style="margin-bottom: 8px;">

                        <strong><?php echo esc_html($plugin['name']); ?></strong>

                        <?php if (!empty($plugin['url'])): ?>

                            <a href="<?php echo esc_url($plugin['url']); ?>" target="_blank" rel="noopener" style="margin-left: 8px;">

                                (Cài đặt tại đây)

                            </a>

                        <?php
            endif; ?>

                        <br>

                        <span style="color: #646970; font-size: 13px;"><?php echo esc_html($plugin['message']); ?></span>

                    </li>

                <?php
        endforeach; ?>

            </ul>

            <p style="margin-top: 12px; padding: 10px; background: #fff3cd; border-left: 4px solid #ffc107; border-radius: 4px;">

                <strong>Lưu ý:</strong> Vui lòng cài đặt và kích hoạt tất cả plugin bắt buộc trước khi sử dụng HN Product Wizard.

            </p>

        </div>

        <?php

    }



    // Thông báo plugin KHUYẾN NGHỊ (không bắt buộc)

    if (!empty($missing['recommended'])) {

?>

        <div class="notice notice-warning is-dismissible">

            <h3 style="margin-top: 12px; margin-bottom: 8px;">

                <span style="color: #dba617;">💡 HN Product Wizard:</span> Plugin khuyến nghị

            </h3>

            <p style="margin-bottom: 12px;">

                Các plugin sau không bắt buộc nhưng sẽ giúp plugin hoạt động tốt hơn:

            </p>

            <ul style="list-style: disc; margin-left: 24px; margin-bottom: 12px;">

                <?php foreach ($missing['recommended'] as $plugin): ?>

                    <li style="margin-bottom: 8px;">

                        <strong><?php echo esc_html($plugin['name']); ?></strong>

                        <?php if (!empty($plugin['url'])): ?>

                            <a href="<?php echo esc_url($plugin['url']); ?>" target="_blank" rel="noopener" style="margin-left: 8px;">

                                (Cài đặt tại đây)

                            </a>

                        <?php
            endif; ?>

                        <br>

                        <span style="color: #646970; font-size: 13px;"><?php echo esc_html($plugin['message']); ?></span>

                    </li>

                <?php
        endforeach; ?>

            </ul>

        </div>

        <?php

    }

});



/**
 * Kiểm tra và ngăn chặn plugin chạy nếu thiếu plugin bắt buộc
 */

add_action('plugins_loaded', function () {

    $missing = hn_check_required_plugins();



    // Nếu thiếu plugin bắt buộc, không chạy các hook chính

    if (!empty($missing['required'])) {

        // Không chạy shortcode và các chức năng chính

        // (Admin notices đã được hiển thị ở trên)

        return;

    }



// Nếu đủ plugin bắt buộc, tiếp tục chạy bình thường

// (Các hook khác sẽ được đăng ký như bình thường)

});






/* ==========================================================================
 3. QUẢN TRỊ BIẾN THỂ (ADMIN VARIATION FIELDS)
 ========================================================================== */

// Thêm các ô nhập liệu vào từng biến thể sản phẩm

add_action('woocommerce_product_after_variable_attributes', 'hn_variation_extra_fields', 10, 3);

function hn_variation_extra_fields($loop, $variation_data, $variation)
{



    // Parent product ID & design style
    $parent_id = $variation->post_parent;
    $design_style = get_post_meta($parent_id, '_hn_design_style', true) ?: 'direct';

    $front_style = ($design_style === 'patch') ? 'display: none;' : '';
    $back_style  = ($design_style === 'patch') ? 'display: none;' : '';
    $patch_style = ($design_style === 'patch') ? '' : 'display: none;';

    // Ảnh base front / back / patch

    $front_id = get_post_meta($variation->ID, '_hn_front_base_image_id', true);

    $back_id = get_post_meta($variation->ID, '_hn_back_base_image_id', true);

    $patch_id = get_post_meta($variation->ID, '_hn_patch_base_image_id', true);



    $front_url = $front_id ? wp_get_attachment_thumb_url($front_id) : '';

    $back_url = $back_id ? wp_get_attachment_thumb_url($back_id) : '';

    $patch_url = $patch_id ? wp_get_attachment_thumb_url($patch_id) : '';



    // Fixed slots

    $front_slots = get_post_meta($variation->ID, '_hn_fixed_slots_front', true);

    $back_slots = get_post_meta($variation->ID, '_hn_fixed_slots_back', true);



    if (!is_array($front_slots)) {
        $front_slots = array();
    }

    if (!is_array($back_slots)) {
        $back_slots = array();
    }



    // Bắt buộc để dùng media uploader

    wp_enqueue_media();

?>

    <div class="form-row form-row-full hn-variation-extra">



        <div class="hn-variation-base-images">

            <p class="form-field hn-front-image-field" style="<?php echo esc_attr($front_style); ?>">

                <label><?php esc_html_e('Front Base Image', 'your-text'); ?></label>

                <span class="wrap-hn-variation-image">

                    <img src="<?php echo esc_url($front_url); ?>"

                         style="max-width:60px; max-height:60px; <?php echo $front_url ? '' : 'display:none;'; ?>"

                         class="hn-front-preview" />

                    <input type="hidden"

                           class="hn-front-id-field"

                           name="hn_front_base_image_id[<?php echo esc_attr($variation->ID); ?>]"

                           value="<?php echo esc_attr($front_id); ?>" />

                    <button type="button" class="button hn-upload-front">

                        <?php echo $front_id ? 'Đổi ảnh front' : 'Chọn ảnh front'; ?>

                    </button>

                    <button type="button" class="button hn-remove-front" style="color: #b32d2d; <?php echo $front_id ? '' : 'display:none;'; ?>">

                        Xóa

                    </button>

                </span>

            </p>



            <?php if (hn_is_pro()): ?>

            <p class="form-field hn-back-image-field" style="<?php echo esc_attr($back_style); ?>">

                <label><?php esc_html_e('Back Base Image', 'your-text'); ?></label>

                <span class="wrap-hn-variation-image">

                    <img src="<?php echo esc_url($back_url); ?>"

                         style="max-width:60px; max-height:60px; <?php echo $back_url ? '' : 'display:none;'; ?>"

                         class="hn-back-preview" />

                    <input type="hidden"

                           class="hn-back-id-field"

                           name="hn_back_base_image_id[<?php echo esc_attr($variation->ID); ?>]"

                           value="<?php echo esc_attr($back_id); ?>" />

                    <button type="button" class="button hn-upload-back">

                        <?php echo $back_id ? 'Đổi ảnh back' : 'Chọn ảnh back'; ?>

                    </button>

                    <button type="button" class="button hn-remove-back" style="color: #b32d2d; <?php echo $back_id ? '' : 'display:none;'; ?>">

                        Xóa

                    </button>

                </span>

            </p>

            <?php
    endif; ?>

            <p class="form-field" style="margin-top: 15px; display: block;">
                <label><?php esc_html_e('Graphics Biến thể (Nền trong suốt)', 'your-text'); ?></label>
                <span class="wrap-hn-variation-graphics" style="display: block; margin-top: 5px;">
                    <?php
                    $graphics_meta = get_post_meta($variation->ID, '_hn_variation_graphics', true);
                    $graphics_ids = !empty($graphics_meta) ? explode(',', $graphics_meta) : [];
                    ?>
                    <input type="hidden"
                           class="hn-graphics-ids-field"
                           name="hn_variation_graphics[<?php echo esc_attr($variation->ID); ?>]"
                           value="<?php echo esc_attr($graphics_meta); ?>" />
                    
                    <div class="hn-graphics-preview-list" style="margin-bottom: 8px; display: flex; flex-wrap: wrap; gap: 8px;">
                        <?php foreach ($graphics_ids as $gid):
                            $gurl = wp_get_attachment_thumb_url($gid);
                            if ($gurl): ?>
                                <div class="hn-graphic-preview-item" data-id="<?php echo esc_attr($gid); ?>" style="position: relative; width: 60px; height: 60px; border: 1px solid #ddd; background: #f9f9f9; display: flex; align-items: center; justify-content: center; padding: 2px; box-sizing: border-box;">
                                    <img src="<?php echo esc_url($gurl); ?>" style="max-width: 100%; max-height: 100%; object-fit: contain;" />
                                    <span class="hn-remove-graphic" style="position: absolute; top: -5px; right: -5px; background: red; color: white; width: 16px; height: 16px; border-radius: 50%; text-align: center; line-height: 14px; font-size: 10px; cursor: pointer; font-weight: bold;" title="Xóa">×</span>
                                </div>
                            <?php endif;
                        endforeach; ?>
                    </div>

                    <button type="button" class="button hn-upload-graphics">
                        <?php esc_html_e('Chọn Graphics', 'your-text'); ?>
                    </button>
                </span>
            </p>

        </div>

        <div class="hn-variation-custom-colors" style="margin-top: 15px; margin-bottom: 15px; padding-top: 15px; border-top: 1px solid #eee;">
            <p class="form-field hn-fixed-text-color-field" style="display: inline-block; margin-right: 20px; margin-bottom: 10px;">
                <label><?php esc_html_e('Màu chữ cố định', 'your-text'); ?></label>
                <?php
                $color_terms = get_terms([
                    'taxonomy' => 'pa_color-text',
                    'hide_empty' => false,
                ]);
                $selected_color = get_post_meta($variation->ID, '_hn_fixed_text_color', true);
                ?>
                <select name="hn_fixed_text_color[<?php echo esc_attr($variation->ID); ?>]" style="width: 150px;">
                    <option value=""><?php esc_html_e('-- Mặc định --', 'your-text'); ?></option>
                    <?php if (!is_wp_error($color_terms) && !empty($color_terms)): ?>
                        <?php foreach ($color_terms as $term): 
                            $hex = get_term_meta($term->term_id, 'pa_color_text_hex', true);
                            $val = !empty($hex) ? trim($hex) : '';
                            if (!$val) {
                                $val = $term->slug;
                            }
                            $label = $term->name . ($hex ? ' (' . $hex . ')' : '');
                        ?>
                            <option value="<?php echo esc_attr($val); ?>" <?php selected($selected_color, $val); ?>>
                                <?php echo esc_html($label); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </p>

            <p class="form-field hn-patch-bg-color-field" style="display: inline-block; margin-bottom: 10px;">
                <label><?php esc_html_e('Màu nền Patch (HEX)', 'your-text'); ?></label>
                <input type="text" 
                       name="hn_patch_bg_color[<?php echo esc_attr($variation->ID); ?>]" 
                       value="<?php echo esc_attr(get_post_meta($variation->ID, '_hn_patch_bg_color', true)); ?>" 
                       placeholder="Ví dụ: #000000" 
                       style="width: 120px;" />
            </p>
            <span class="description" style="display:block; margin-top:5px; color:#666;"><?php esc_html_e('Màu chữ cố định sẽ khóa khách thêu chỉ màu này. Màu nền Patch dùng trên canvas (không vẽ khi xuất ảnh).', 'your-text'); ?></span>
        </div>

        <?php if (hn_is_pro()): ?>

        <div class="hn-variation-fixed-slots" data-side="front">

            <h4>Fixed Slots – Front</h4>

            <input type="hidden" name="hn_fixed_slots_front_exists[<?php echo esc_attr($variation->ID); ?>]" value="1" />

            <table class="widefat striped hn-slots-table">

                <thead>

                <tr>

                    <th>Slot ID</th>

                    <th>Slot Button</th>

                    <th class="hn-col-num">X pos</th>

                    <th class="hn-col-num">Y pos</th>

                    <th class="hn-col-num">Max size</th>

                    <th class="hn-col-num hn-col-angle">Angle (°)</th>

                    <th class="hn-col-num hn-col-maxchar">Max char</th>

                    <th class="hn-col-text">Text Content</th>

                    <th class="hn-col-image">Image</th>

                    <th>Fixed?</th> <th></th>

                </tr>

                </thead>

                <tbody>

                <?php if (!empty($front_slots)): ?>

                    <?php foreach ($front_slots as $index => $slot):

                $slot = wp_parse_args($slot, array(

                    'slot_id' => '',

                    'slot_button' => 'text',

                    'x_pos' => '',

                    'y_pos' => '',

                    'max_size' => '',

                    'angle' => 0,

                    'max_char' => '',

                    'text_content' => '',

                    'image_id' => '',

                    'is_fixed' => 'yes', // MẶC ĐỊNH LÀ YES

                ));

                $img_id = $slot['image_id'];

                $img_url = $img_id ? wp_get_attachment_thumb_url($img_id) : '';

?>

                        <tr class="hn-slot-row" data-side="front" data-index="<?php echo esc_attr($index); ?>">

                            <td>

                                <input type="text"

                                       name="hn_fixed_slots_front[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][slot_id]"

                                       value="<?php echo esc_attr($slot['slot_id']); ?>" />

                            </td>

                            <td>

                                <select class="hn-slot-type"

                                        name="hn_fixed_slots_front[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][slot_button]">

                                    <option value="text"  <?php selected($slot['slot_button'], 'text'); ?>>Text</option>

                                    <option value="image" <?php selected($slot['slot_button'], 'image'); ?>>Image</option>

                                </select>

                            </td>

                            <td class="hn-col-num">

                                <input type="number"

                                       name="hn_fixed_slots_front[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][x_pos]"

                                       value="<?php echo esc_attr($slot['x_pos']); ?>" />

                            </td>

                            <td class="hn-col-num">

                                <input type="number"

                                       name="hn_fixed_slots_front[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][y_pos]"

                                       value="<?php echo esc_attr($slot['y_pos']); ?>" />

                            </td>

                            <td class="hn-col-num">

                                <input type="number"

                                       name="hn_fixed_slots_front[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][max_size]"

                                       value="<?php echo esc_attr($slot['max_size']); ?>" />

                            </td>



                            <td class="hn-slot-angle-cell hn-col-num hn-col-angle">

                                <input type="number"

                                       name="hn_fixed_slots_front[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][angle]"

                                       value="<?php echo esc_attr($slot['angle']); ?>" />

                            </td>



                            <td class="hn-slot-maxchar-cell hn-col-num hn-col-maxchar">

                                <input type="number"

                                       name="hn_fixed_slots_front[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][max_char]"

                                       value="<?php echo esc_attr($slot['max_char']); ?>" />

                            </td>



                            <td class="hn-slot-text-cell hn-col-text">

                                <input type="text"

                                       name="hn_fixed_slots_front[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][text_content]"

                                       value="<?php echo esc_attr($slot['text_content']); ?>" />

                            </td>



                            <td class="hn-slot-image-cell hn-col-image">

                                <img src="<?php echo esc_url($img_url); ?>"

                                     class="hn-slot-image-preview"

                                     style="max-width:60px; max-height:60px; <?php echo $img_url ? '' : 'display:none;'; ?>" />

                                <input type="hidden"

                                       class="hn-slot-image-id"

                                       name="hn_fixed_slots_front[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][image_id]"

                                       value="<?php echo esc_attr($img_id); ?>" />

                                <button type="button" class="button hn-slot-image-upload">Chọn ảnh</button>

                            </td>



                            <td> <input type="checkbox" name="hn_fixed_slots_front[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][is_fixed]" value="yes" <?php checked($slot['is_fixed'], 'yes'); ?> />

                            </td>



                            <td><button type="button" class="button hn-remove-slot">X</button></td>

                        </tr>

                    <?php
            endforeach; ?>

                <?php
        endif; ?>

                </tbody>

            </table>

            <p>

                <button type="button"

                        class="button hn-add-slot"

                        data-side="front"

                        data-variation="<?php echo esc_attr($variation->ID); ?>">

                    + Thêm slot front

                </button>

            </p>

        </div>



        <div class="hn-variation-fixed-slots" data-side="back">

            <h4>Fixed Slots – Back</h4>

            <input type="hidden" name="hn_fixed_slots_back_exists[<?php echo esc_attr($variation->ID); ?>]" value="1" />

            <table class="widefat striped hn-slots-table">

                <thead>

                <tr>

                    <th>Slot ID</th>

                    <th>Slot Button</th>

                    <th class="hn-col-num">X pos</th>

                    <th class="hn-col-num">Y pos</th>

                    <th class="hn-col-num">Max size</th>

                    <th class="hn-col-num hn-col-angle">Angle (°)</th>

                    <th class="hn-col-num hn-col-maxchar">Max char</th>

                    <th class="hn-col-text">Text Content</th>

                    <th class="hn-col-image">Image</th>

                    <th>Fixed?</th> <th></th>

                </tr>

                </thead>

                <tbody>

                <?php if (!empty($back_slots)): ?>

                    <?php foreach ($back_slots as $index => $slot):

                $slot = wp_parse_args($slot, array(

                    'slot_id' => '',

                    'slot_button' => 'text',

                    'x_pos' => '',

                    'y_pos' => '',

                    'max_size' => '',

                    'angle' => 0,

                    'max_char' => '',

                    'text_content' => '',

                    'image_id' => '',

                    'is_fixed' => 'yes', // MẶC ĐỊNH LÀ YES

                ));

                $img_id = $slot['image_id'];

                $img_url = $img_id ? wp_get_attachment_thumb_url($img_id) : '';

?>

                        <tr class="hn-slot-row" data-side="back" data-index="<?php echo esc_attr($index); ?>">

                            <td>

                                <input type="text"

                                       name="hn_fixed_slots_back[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][slot_id]"

                                       value="<?php echo esc_attr($slot['slot_id']); ?>" />

                            </td>

                            <td>

                                <select class="hn-slot-type"

                                        name="hn_fixed_slots_back[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][slot_button]">

                                    <option value="text"  <?php selected($slot['slot_button'], 'text'); ?>>Text</option>

                                    <option value="image" <?php selected($slot['slot_button'], 'image'); ?>>Image</option>

                                </select>

                            </td>

                            <td class="hn-col-num">

                                <input type="number"

                                       name="hn_fixed_slots_back[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][x_pos]"

                                       value="<?php echo esc_attr($slot['x_pos']); ?>" />

                            </td>

                            <td class="hn-col-num">

                                <input type="number"

                                       name="hn_fixed_slots_back[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][y_pos]"

                                       value="<?php echo esc_attr($slot['y_pos']); ?>" />

                            </td>

                            <td class="hn-col-num">

                                <input type="number"

                                       name="hn_fixed_slots_back[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][max_size]"

                                       value="<?php echo esc_attr($slot['max_size']); ?>" />

                            </td>



                            <td class="hn-slot-angle-cell hn-col-num hn-col-angle">

                                <input type="number"

                                       name="hn_fixed_slots_back[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][angle]"

                                       value="<?php echo esc_attr($slot['angle']); ?>" />

                            </td>



                            <td class="hn-slot-maxchar-cell hn-col-num hn-col-maxchar">

                                <input type="number"

                                       name="hn_fixed_slots_back[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][max_char]"

                                       value="<?php echo esc_attr($slot['max_char']); ?>" />

                            </td>



                            <td class="hn-slot-text-cell hn-col-text">

                                <input type="text"

                                       name="hn_fixed_slots_back[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][text_content]"

                                       value="<?php echo esc_attr($slot['text_content']); ?>" />

                            </td>



                            <td class="hn-slot-image-cell hn-col-image">

                                <img src="<?php echo esc_url($img_url); ?>"

                                     class="hn-slot-image-preview"

                                     style="max-width:60px; max-height:60px; <?php echo $img_url ? '' : 'display:none;'; ?>" />

                                <input type="hidden"

                                       class="hn-slot-image-id"

                                       name="hn_fixed_slots_back[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][image_id]"

                                       value="<?php echo esc_attr($img_id); ?>" />

                                <button type="button" class="button hn-slot-image-upload">Chọn ảnh</button>

                            </td>



                            <td> <input type="checkbox" name="hn_fixed_slots_back[<?php echo esc_attr($variation->ID); ?>][<?php echo esc_attr($index); ?>][is_fixed]" value="yes" <?php checked($slot['is_fixed'], 'yes'); ?> />

                            </td>



                            <td><button type="button" class="button hn-remove-slot">X</button></td>

                        </tr>

                    <?php
            endforeach; ?>

                <?php
        endif; ?>

                </tbody>

            </table>

            <p>

                <button type="button"

                        class="button hn-add-slot"

                        data-side="back"

                        data-variation="<?php echo esc_attr($variation->ID); ?>">

                    + Thêm slot back

                </button>

            </p>

        </div>



        </div>

        <?php
    endif; ?>



    </div>

    <?php

}



// Lưu dữ liệu khi bấm Save Changes trong sản phẩm

add_action('woocommerce_save_product_variation', 'hn_save_variation_extra', 10, 2);

function hn_save_variation_extra($variation_id, $i)
{

    // Ảnh base front
    if (isset($_POST['hn_front_base_image_id'])) {
        $front_id = isset($_POST['hn_front_base_image_id'][$variation_id]) ? intval($_POST['hn_front_base_image_id'][$variation_id]) : 0;
        if ($front_id > 0) {
            update_post_meta($variation_id, '_hn_front_base_image_id', $front_id);
        } else {
            delete_post_meta($variation_id, '_hn_front_base_image_id');
        }
    }

    // Ảnh base back
    if (isset($_POST['hn_back_base_image_id'])) {
        $back_id = isset($_POST['hn_back_base_image_id'][$variation_id]) ? intval($_POST['hn_back_base_image_id'][$variation_id]) : 0;
        if ($back_id > 0) {
            update_post_meta($variation_id, '_hn_back_base_image_id', $back_id);
        } else {
            delete_post_meta($variation_id, '_hn_back_base_image_id');
        }
    }

    // Ảnh base patch
    if (isset($_POST['hn_patch_base_image_id'])) {
        $patch_id = isset($_POST['hn_patch_base_image_id'][$variation_id]) ? intval($_POST['hn_patch_base_image_id'][$variation_id]) : 0;
        if ($patch_id > 0) {
            update_post_meta($variation_id, '_hn_patch_base_image_id', $patch_id);
        } else {
            delete_post_meta($variation_id, '_hn_patch_base_image_id');
        }
    }

    // Fixed text color
    if (isset($_POST['hn_fixed_text_color'])) {
        $color = isset($_POST['hn_fixed_text_color'][$variation_id]) ? sanitize_text_field($_POST['hn_fixed_text_color'][$variation_id]) : '';
        if (!empty($color)) {
            update_post_meta($variation_id, '_hn_fixed_text_color', $color);
        } else {
            delete_post_meta($variation_id, '_hn_fixed_text_color');
        }
    }

    // Patch background color
    if (isset($_POST['hn_patch_bg_color'])) {
        $bg_color = isset($_POST['hn_patch_bg_color'][$variation_id]) ? sanitize_text_field($_POST['hn_patch_bg_color'][$variation_id]) : '';
        if (!empty($bg_color)) {
            update_post_meta($variation_id, '_hn_patch_bg_color', $bg_color);
        } else {
            delete_post_meta($variation_id, '_hn_patch_bg_color');
        }
    }

    // Graphics biến thể
    if (isset($_POST['hn_variation_graphics'])) {
        $graphics = isset($_POST['hn_variation_graphics'][$variation_id]) ? sanitize_text_field($_POST['hn_variation_graphics'][$variation_id]) : '';
        if (!empty($graphics)) {
            update_post_meta($variation_id, '_hn_variation_graphics', $graphics);
        } else {
            delete_post_meta($variation_id, '_hn_variation_graphics');
        }
    }



    // Fixed slots FRONT
    if (isset($_POST['hn_fixed_slots_front_exists'][$variation_id])) {
        if (isset($_POST['hn_fixed_slots_front'][$variation_id]) && is_array($_POST['hn_fixed_slots_front'][$variation_id])) {
            $slots = array();
            foreach ($_POST['hn_fixed_slots_front'][$variation_id] as $slot) {
                if (empty($slot['slot_id']) && empty($slot['x_pos']) && empty($slot['y_pos'])) {
                    continue;
                }
                $slots[] = array(
                    'slot_id' => sanitize_text_field($slot['slot_id'] ?? ''),
                    'slot_button' => (isset($slot['slot_button']) && $slot['slot_button'] === 'image') ? 'image' : 'text',
                    'x_pos' => isset($slot['x_pos']) ? floatval($slot['x_pos']) : '',
                    'y_pos' => isset($slot['y_pos']) ? floatval($slot['y_pos']) : '',
                    'max_size' => isset($slot['max_size']) ? floatval($slot['max_size']) : '',
                    'angle' => isset($slot['angle']) ? floatval($slot['angle']) : 0,
                    'max_char' => isset($slot['max_char']) ? intval($slot['max_char']) : '',
                    'text_content' => sanitize_text_field($slot['text_content'] ?? ''),
                    'image_id' => isset($slot['image_id']) ? intval($slot['image_id']) : '',
                    'is_fixed' => (isset($slot['is_fixed']) && $slot['is_fixed'] === 'yes') ? 'yes' : 'no',
                );
            }
            update_post_meta($variation_id, '_hn_fixed_slots_front', $slots);
        } else {
            delete_post_meta($variation_id, '_hn_fixed_slots_front');
        }
    }

    // Fixed slots BACK
    if (isset($_POST['hn_fixed_slots_back_exists'][$variation_id])) {
        if (isset($_POST['hn_fixed_slots_back'][$variation_id]) && is_array($_POST['hn_fixed_slots_back'][$variation_id])) {
            $slots = array();
            foreach ($_POST['hn_fixed_slots_back'][$variation_id] as $slot) {
                if (empty($slot['slot_id']) && empty($slot['x_pos']) && empty($slot['y_pos'])) {
                    continue;
                }
                $slots[] = array(
                    'slot_id' => sanitize_text_field($slot['slot_id'] ?? ''),
                    'slot_button' => (isset($slot['slot_button']) && $slot['slot_button'] === 'image') ? 'image' : 'text',
                    'x_pos' => isset($slot['x_pos']) ? floatval($slot['x_pos']) : '',
                    'y_pos' => isset($slot['y_pos']) ? floatval($slot['y_pos']) : '',
                    'max_size' => isset($slot['max_size']) ? floatval($slot['max_size']) : '',
                    'angle' => isset($slot['angle']) ? floatval($slot['angle']) : 0,
                    'max_char' => isset($slot['max_char']) ? intval($slot['max_char']) : '',
                    'text_content' => sanitize_text_field($slot['text_content'] ?? ''),
                    'image_id' => isset($slot['image_id']) ? intval($slot['image_id']) : '',
                    'is_fixed' => (isset($slot['is_fixed']) && $slot['is_fixed'] === 'yes') ? 'yes' : 'no',
                );
            }
            update_post_meta($variation_id, '_hn_fixed_slots_back', $slots);
        } else {
            delete_post_meta($variation_id, '_hn_fixed_slots_back');
        }
    }

}



// CSS/JS cho trang Admin để chạy bộ chọn ảnh Media

add_action('admin_footer-post.php', 'hn_variation_images_js');

add_action('admin_footer-post-new.php', 'hn_variation_images_js');

function hn_variation_images_js()
{

    $screen = get_current_screen();

    if (empty($screen) || $screen->post_type !== 'product') {

        return;

    }

?>

    <style>

        .hn-slots-table th.hn-col-num,

        .hn-slots-table td.hn-col-num { width: 80px; }



        .hn-slots-table th.hn-col-angle,

        .hn-slots-table td.hn-col-angle { width: 80px; }



        .wc-metaboxes-wrapper .wc-metabox table td input { min-width: 0 !important; }



        .hn-slots-table th.hn-col-hidden,

        .hn-slots-table td.hn-col-hidden { display: none; }



        .hn-disabled-field { opacity: 0.4; }

        /* Dynamic toggle for front/back base images */
        #variable_product_options[data-design-style="patch"] .hn-front-image-field,
        #variable_product_options[data-design-style="patch"] .hn-back-image-field {
            display: none !important;
        }

        #variable_product_options:not([data-design-style="patch"]) .hn-front-image-field,
        #variable_product_options:not([data-design-style="patch"]) .hn-back-image-field {
            display: block !important;
        }

    </style>



    <script>

    jQuery(function($){



        // Mark variation "dirty" để Woo chắc chắn lưu

        function hnMarkVariationDirty($el){

            var $variation = $el.closest('.woocommerce_variation');

            $variation.addClass('variation-needs-update');

            $('#variable_product_options').trigger('woocommerce_variations_input_changed');

        }



        // ================== BASE IMAGE FRONT/BACK ==================

        function hn_open_media_base(button, type){

            var frame = wp.media({

                title: type === 'front' ? 'Chọn ảnh Front' : (type === 'back' ? 'Chọn ảnh Back' : 'Chọn ảnh Patch'),

                button: { text: 'Dùng ảnh này' },

                multiple: false

            });



            frame.on('select', function(){

                var attachment = frame.state().get('selection').first().toJSON();

                var $variation = button.closest('.woocommerce_variation');



                if (type === 'front') {

                    var $hidden = $variation.find('.hn-front-id-field');

                    $hidden.val(attachment.id).trigger('change');

                    $variation.find('.hn-front-preview')

                        .attr('src', attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url)

                        .show();

                    $variation.find('.hn-upload-front').text('Đổi ảnh front');
                    $variation.find('.hn-remove-front').show();

                    hnMarkVariationDirty($hidden);

                } else if (type === 'back') {

                    var $hiddenB = $variation.find('.hn-back-id-field');

                    $hiddenB.val(attachment.id).trigger('change');

                    $variation.find('.hn-back-preview')

                        .attr('src', attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url)

                        .show();

                    $variation.find('.hn-upload-back').text('Đổi ảnh back');
                    $variation.find('.hn-remove-back').show();

                    hnMarkVariationDirty($hiddenB);

                } else if (type === 'patch') {

                    var $hiddenP = $variation.find('.hn-patch-id-field');

                    $hiddenP.val(attachment.id).trigger('change');

                    $variation.find('.hn-patch-preview')

                        .attr('src', attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url)

                        .show();

                    $variation.find('.hn-upload-patch').text('Đổi ảnh patch');
                    $variation.find('.hn-remove-patch').show();

                    hnMarkVariationDirty($hiddenP);

                }

            });



            frame.open();

        }



        $(document).on('click', '.hn-upload-front', function(e){

            e.preventDefault();

            hn_open_media_base($(this), 'front');

        });

        $(document).on('click', '.hn-remove-front', function(e){
            e.preventDefault();
            var $btn = $(this);
            var $variation = $btn.closest('.woocommerce_variation');
            var $hidden = $variation.find('.hn-front-id-field');
            $hidden.val('').trigger('change');
            $variation.find('.hn-front-preview').attr('src', '').hide();
            $variation.find('.hn-upload-front').text('Chọn ảnh front');
            $btn.hide();
            hnMarkVariationDirty($hidden);
        });

        $(document).on('click', '.hn-upload-back', function(e){

            e.preventDefault();

            hn_open_media_base($(this), 'back');

        });

        $(document).on('click', '.hn-remove-back', function(e){
            e.preventDefault();
            var $btn = $(this);
            var $variation = $btn.closest('.woocommerce_variation');
            var $hidden = $variation.find('.hn-back-id-field');
            $hidden.val('').trigger('change');
            $variation.find('.hn-back-preview').attr('src', '').hide();
            $variation.find('.hn-upload-back').text('Chọn ảnh back');
            $btn.hide();
            hnMarkVariationDirty($hidden);
        });

        $(document).on('click', '.hn-upload-patch', function(e){

            e.preventDefault();

            hn_open_media_base($(this), 'patch');

        });

        $(document).on('click', '.hn-remove-patch', function(e){
            e.preventDefault();
            var $btn = $(this);
            var $variation = $btn.closest('.woocommerce_variation');
            var $hidden = $variation.find('.hn-patch-id-field');
            $hidden.val('').trigger('change');
            $variation.find('.hn-patch-preview').attr('src', '').hide();
            $variation.find('.hn-upload-patch').text('Chọn ảnh patch');
            $btn.hide();
            hnMarkVariationDirty($hidden);
        });

        function hn_open_media_graphics(button) {
            var $variation = button.closest('.woocommerce_variation');
            var $hidden = $variation.find('.hn-graphics-ids-field');

            var frame = wp.media({
                title: 'Chọn Graphics (Nền trong suốt)',
                button: { text: 'Chọn các ảnh này' },
                multiple: true
            });

            // Tự động tích chọn sẵn các ảnh đã chọn trước đó khi mở thư viện ảnh
            frame.on('open', function() {
                var selection = frame.state().get('selection');
                var ids = $hidden.val() ? $hidden.val().split(',') : [];
                ids.forEach(function(id) {
                    if (id) {
                        var attachment = wp.media.attachment(id);
                        attachment.fetch();
                        selection.add(attachment ? [attachment] : []);
                    }
                });
            });

            frame.on('select', function(){
                var selection = frame.state().get('selection');
                var ids = [];
                var previewHtml = '';

                selection.each(function(attachment){
                    attachment = attachment.toJSON();
                    ids.push(attachment.id);

                    var thumbUrl = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
                    previewHtml += '<div class="hn-graphic-preview-item" data-id="' + attachment.id + '" style="position: relative; width: 60px; height: 60px; border: 1px solid #ddd; background: #f9f9f9; display: flex; align-items: center; justify-content: center; padding: 2px; box-sizing: border-box;">';
                    previewHtml += '<img src="' + thumbUrl + '" style="max-width: 100%; max-height: 100%; object-fit: contain;" />';
                    previewHtml += '<span class="hn-remove-graphic" style="position: absolute; top: -5px; right: -5px; background: red; color: white; width: 16px; height: 16px; border-radius: 50%; text-align: center; line-height: 14px; font-size: 10px; cursor: pointer; font-weight: bold;" title="Xóa">×</span>';
                    previewHtml += '</div>';
                });

                $hidden.val(ids.join(',')).trigger('change');
                $variation.find('.hn-graphics-preview-list').html(previewHtml);
                hnMarkVariationDirty($hidden);
            });

            frame.open();
        }

        $(document).on('click', '.hn-upload-graphics', function(e){
            e.preventDefault();
            hn_open_media_graphics($(this));
        });

        $(document).on('click', '.hn-remove-graphic', function(e){
            e.preventDefault();
            var $item = $(this).closest('.hn-graphic-preview-item');
            var idToRemove = String($item.data('id'));
            var $variation = $(this).closest('.woocommerce_variation');
            var $hidden = $variation.find('.hn-graphics-ids-field');
            
            var ids = $hidden.val() ? $hidden.val().split(',') : [];
            ids = ids.filter(function(id){
                return String(id) !== idToRemove;
            });
            
            $hidden.val(ids.join(',')).trigger('change');
            $item.remove();
            hnMarkVariationDirty($hidden);
        });







        // ================== SLOT IMAGE ==================

        function hn_open_media_slot(button){

            var frame = wp.media({

                title: 'Chọn ảnh slot',

                button: { text: 'Dùng ảnh này' },

                multiple: false

            });



            frame.on('select', function(){

                var attachment = frame.state().get('selection').first().toJSON();

                var $row = button.closest('.hn-slot-row');



                var $hidden = $row.find('.hn-slot-image-id');

                $hidden.val(attachment.id).trigger('change');



                $row.find('.hn-slot-image-preview')

                    .attr('src', attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url)

                    .show();



                hnMarkVariationDirty($hidden);

            });



            frame.open();

        }



        $(document).on('click', '.hn-slot-image-upload', function(e){

            e.preventDefault();

            hn_open_media_slot($(this));

        });



        // ============ UPDATE 1 ROW ============

        // FIX:

        // - Image dùng Image + Angle

        // - Text dùng Text + MaxChar + Angle

        // - Không bao giờ "disable" hidden image_id (disabled => không submit => mất data)

        function hnUpdateSlotRow($row){

            var type = $row.find('.hn-slot-type').val();



            var $maxCharCell = $row.find('.hn-slot-maxchar-cell');

            var $textCell    = $row.find('.hn-slot-text-cell');

            var $imgCell     = $row.find('.hn-slot-image-cell');

            var $angleCell   = $row.find('.hn-slot-angle-cell');



            var $maxCharInput = $maxCharCell.find('input');

            var $textInput    = $textCell.find('input');

            var $imgButton    = $imgCell.find('.hn-slot-image-upload');

            var $imgHidden    = $imgCell.find('.hn-slot-image-id');

            var $angleInput   = $angleCell.find('input');



            // Angle luôn hiển thị + luôn enable

            $angleCell.css('visibility','visible');

            $angleInput.prop('disabled', false).removeClass('hn-disabled-field');



            if (type === 'image') {

                // IMAGE: show Image, hide Text + Max char

                $imgCell.css('visibility','visible');

                $imgButton.prop('disabled', false).removeClass('hn-disabled-field');



                // hidden luôn enable để submit

                $imgHidden.prop('disabled', false).removeClass('hn-disabled-field');



                $maxCharCell.css('visibility','hidden');

                $textCell.css('visibility','hidden');



                $maxCharInput.prop('disabled', true).addClass('hn-disabled-field');

                $textInput.prop('disabled', true).addClass('hn-disabled-field');



            } else {

                // TEXT: hide Image UI, show Text + Max char

                $imgCell.css('visibility','hidden');

                $imgButton.prop('disabled', true).addClass('hn-disabled-field');



                // hidden KHÔNG disable (để tránh mất submit), nhưng clear value để khỏi lưu rác

                $imgHidden.prop('disabled', false).removeClass('hn-disabled-field');

                if ($imgHidden.val()) {

                    $imgHidden.val('');

                    $row.find('.hn-slot-image-preview').hide().attr('src','');

                    hnMarkVariationDirty($imgHidden);

                }



                $maxCharCell.css('visibility','visible');

                $textCell.css('visibility','visible');



                $maxCharInput.prop('disabled', false).removeClass('hn-disabled-field');

                $textInput.prop('disabled', false).removeClass('hn-disabled-field');

            }

        }



        // ============ UPDATE THEAD ============

        // FIX: Angle luôn show

        function hnUpdateHeaders($table){

            var hasText  = false;

            var hasImage = false;



            $table.find('.hn-slot-row').each(function(){

                var t = $(this).find('.hn-slot-type').val();

                if (t === 'text')  { hasText = true; }

                if (t === 'image') { hasImage = true; }

            });



            var $thead = $table.find('thead tr');



            // Angle luôn show

            $thead.find('.hn-col-angle').removeClass('hn-col-hidden');

            $table.find('tbody .hn-slot-angle-cell').removeClass('hn-col-hidden');



            // Text columns

            if (!hasText) {

                $thead.find('.hn-col-maxchar, .hn-col-text').addClass('hn-col-hidden');

                $table.find('tbody .hn-slot-maxchar-cell, tbody .hn-slot-text-cell').addClass('hn-col-hidden');

            } else {

                $thead.find('.hn-col-maxchar, .hn-col-text').removeClass('hn-col-hidden');

                $table.find('tbody .hn-slot-maxchar-cell, tbody .hn-slot-text-cell').removeClass('hn-col-hidden');

            }



            // Image column

            if (!hasImage) {

                $thead.find('.hn-col-image').addClass('hn-col-hidden');

                $table.find('tbody .hn-slot-image-cell').addClass('hn-col-hidden');

            } else {

                $thead.find('.hn-col-image').removeClass('hn-col-hidden');

                $table.find('tbody .hn-slot-image-cell').removeClass('hn-col-hidden');

            }

        }



        function hnRefreshTable($table){

            $table.find('.hn-slot-row').each(function(){

                hnUpdateSlotRow($(this));

            });

            hnUpdateHeaders($table);

        }



        function hnRefreshAllSlotTables(){

            $('.hn-slots-table').each(function(){

                hnRefreshTable($(this));

            });

        }



        // Woo detect thay đổi input (an toàn)

        $(document).on('change input', '.hn-variation-extra input, .hn-variation-extra select', function(){

            hnMarkVariationDirty($(this));

        });



        $(document).on('change', '.hn-slot-type', function(){

            var $row   = $(this).closest('.hn-slot-row');

            var $table = $row.closest('.hn-slots-table');

            hnUpdateSlotRow($row);

            hnUpdateHeaders($table);

            hnMarkVariationDirty($(this));

        });



        // Thêm slot

        function hnGetNextIndex($table){

            var max = -1;

            $table.find('.hn-slot-row').each(function(){

                var i = parseInt($(this).data('index') || 0, 10);

                if (!isNaN(i) && i > max) max = i;

            });

            return max + 1;

        }



        $(document).on('click', '.hn-add-slot', function(e){

            e.preventDefault();



            var $btn      = $(this);

            var side      = $btn.data('side');

            var variation = $btn.data('variation');

            var $wrapper  = $btn.closest('.hn-variation-fixed-slots');

            var $table    = $wrapper.find('.hn-slots-table');

            var $tbody    = $table.find('tbody');



            var index = hnGetNextIndex($table);



			// Tìm trong hn_variation_images_js, đoạn rowHtml của nút hn-add-slot:

			var rowHtml =

				'<tr class="hn-slot-row" data-side="'+side+'" data-index="'+index+'">' +

					'<td><input type="text" name="hn_fixed_slots_'+side+'['+variation+']['+index+'][slot_id]" /></td>' +

					'<td>' +

						'<select class="hn-slot-type" name="hn_fixed_slots_'+side+'['+variation+']['+index+'][slot_button]">' +

							'<option value="text">Text</option>' +

							'<option value="image">Image</option>' +

						'</select>' +

					'</td>' +

					'<td class="hn-col-num"><input type="number" name="hn_fixed_slots_'+side+'['+variation+']['+index+'][x_pos]" /></td>' +

					'<td class="hn-col-num"><input type="number" name="hn_fixed_slots_'+side+'['+variation+']['+index+'][y_pos]" /></td>' +

					'<td class="hn-col-num"><input type="number" name="hn_fixed_slots_'+side+'['+variation+']['+index+'][max_size]" /></td>' +

					'<td class="hn-slot-angle-cell hn-col-num hn-col-angle">' +

						'<input type="number" name="hn_fixed_slots_'+side+'['+variation+']['+index+'][angle]" />' +

					'</td>' +

					'<td class="hn-slot-maxchar-cell hn-col-num hn-col-maxchar">' +

						'<input type="number" name="hn_fixed_slots_'+side+'['+variation+']['+index+'][max_char]" />' +

					'</td>' +

					'<td class="hn-slot-text-cell hn-col-text">' +

						'<input type="text" name="hn_fixed_slots_'+side+'['+variation+']['+index+'][text_content]" />' +

					'</td>' +

					'<td class="hn-slot-image-cell hn-col-image">' +

						'<img src="" class="hn-slot-image-preview" style="max-width:60px; max-height:60px; display:none;" />' +

						'<input type="hidden" class="hn-slot-image-id" name="hn_fixed_slots_'+side+'['+variation+']['+index+'][image_id]" />' +

						'<button type="button" class="button hn-slot-image-upload">Chọn ảnh</button>' +

					'</td>' +

					'<td><input type="checkbox" name="hn_fixed_slots_'+side+'['+variation+']['+index+'][is_fixed]" value="yes" checked /></td>' + // THÊM DÒNG NÀY

					'<td><button type="button" class="button hn-remove-slot">X</button></td>' +

				'</tr>';



            $tbody.append(rowHtml);



            var $newRow = $tbody.find('.hn-slot-row').last();

            hnUpdateSlotRow($newRow);

            hnUpdateHeaders($table);

            hnMarkVariationDirty($newRow);

        });



        // Xoá slot

        $(document).on('click', '.hn-remove-slot', function(e){

            e.preventDefault();

            var $row   = $(this).closest('tr.hn-slot-row');

            var $table = $row.closest('.hn-slots-table');

            $row.remove();

            hnUpdateHeaders($table);

            hnMarkVariationDirty($table);

        });



        // ========= FIX CASE: reload trang / ajax load variations =========

        hnRefreshAllSlotTables();



        // Woo events khi load/add variation

        $(document).on('woocommerce_variations_loaded woocommerce_variations_added', function(){

            hnRefreshAllSlotTables();

        });



        // Khi user expand variation

        $(document).on('click', '.woocommerce_variation .handlediv, .woocommerce_variation h3', function(){

            setTimeout(hnRefreshAllSlotTables, 80);

        });



        // Fallback ajaxComplete (load variations)

        $(document).ajaxComplete(function(e, xhr, settings){

            var url = (settings && settings.url) ? settings.url : '';

            if (url.indexOf('admin-ajax.php') !== -1 && (url.indexOf('load_variations') !== -1 || url.indexOf('woocommerce_load_variations') !== -1)) {

                hnRefreshAllSlotTables();

            }

        });



    });

    </script>

    <?php

}

/* ==========================================================================
 3. TỰ ĐỘNG ĐỒNG BỘ ICON TỪ FILEBIRD
 ========================================================================== */

add_action('admin_init', function () {

    // Chỉ chạy cho admin, tránh chạy trên frontend

    if (!current_user_can('manage_options'))
        return;



    // QUAN TRỌNG: CHỈ CHẠY logic đồng bộ trên trang settings của plugin

    // Việc chạy trên mọi trang admin (kể cả AJAX) sẽ gây chậm/lỗi

    if (!isset($_GET['page']) || $_GET['page'] !== 'huy-product-wizard-settings') {

        return;

    }



    if (wp_doing_ajax())
        return; // Vẫn giữ check này để an toàn tuyệt đối



    // --- CẤU HÌNH (CÓ THỂ TÙY BIẾN BẰNG OPTION / FILTER) ---

    // Cho phép thay đổi bằng option trong Settings hoặc hook filter.

    $folder_id = get_option('hn_icon_folder_id', 4);

    $attribute_name = get_option('hn_icon_attribute_name', 'Icon');

    $attribute_slug = get_option('hn_icon_attribute_slug', 'icon'); // Slug của thuộc tính (không có pa_)



    // Developers có thể override toàn bộ các giá trị trên bằng filter.

    $folder_id = apply_filters('hn_icon_folder_id', $folder_id);

    $attribute_name = apply_filters('hn_icon_attribute_name', $attribute_name);

    $attribute_slug = apply_filters('hn_icon_attribute_slug', $attribute_slug);



    $taxonomy = 'pa_' . $attribute_slug;



    // 1) Tạo thuộc tính (attribute) trong WooCommerce nếu chưa có

    // Phần này không thay đổi

    if (!taxonomy_exists($taxonomy)) {

        if (function_exists('wc_create_attribute')) {

            $exists = false;

            $attributes = wc_get_attribute_taxonomies();

            foreach ($attributes as $a) {

                if ($a->attribute_name === $attribute_slug) {

                    $exists = true;

                    break;

                }

            }

            if (!$exists) {

                $arg = array(

                    'attribute_label' => $attribute_name,

                    'attribute_name' => $attribute_slug,

                    'attribute_type' => 'select',

                    'attribute_orderby' => 'menu_order',

                    'attribute_public' => 1,

                );

                $attr_id = wc_create_attribute($arg);

                delete_transient('wc_attribute_taxonomies');

                do_action('woocommerce_attribute_added', $attr_id);

            }

        }
        else {

            // Fallback nếu wc_create_attribute không tồn tại

            register_taxonomy(

                $taxonomy,

                apply_filters('woocommerce_taxonomy_objects_' . $attribute_slug, array('product')),

                apply_filters('woocommerce_taxonomy_args_' . $attribute_slug, array(

                'labels' => array('name' => $attribute_name),

                'hierarchical' => false,

                'show_ui' => false,

                'query_var' => true,

                'rewrite' => false,

            ))

            );

        }

    }



    // 2) Lấy danh sách ID ảnh từ thư mục FileBird

    if (!class_exists('\FileBird\Classes\Helpers')) {

        error_log('FileBird Helpers class not found. FileBird plugin required.');

        return;

    }

    $ids_in_folder = \FileBird\Classes\Helpers::getAttachmentIdsByFolderId($folder_id);

    if (!is_array($ids_in_folder)) {

        $ids_in_folder = []; // Đảm bảo luôn là một mảng

    }



    // ========================================================================

    // PHẦN MỚI: Dọn dẹp các term không còn ảnh tương ứng trong folder

    // ========================================================================

    $all_terms = get_terms(array(

        'taxonomy' => $taxonomy,

        'hide_empty' => false, // Lấy tất cả term, kể cả những term chưa gán cho sản phẩm nào

    ));



    if (!is_wp_error($all_terms) && !empty($all_terms)) {

        foreach ($all_terms as $term) {

            // Lấy ID ảnh đã được lưu trong term meta

            $linked_attachment_id = get_term_meta($term->term_id, 'thumbnail_id', true);



            // Nếu term có lưu ID ảnh, nhưng ID đó không còn trong folder -> XÓA

            if ($linked_attachment_id && !in_array($linked_attachment_id, $ids_in_folder)) {

                wp_delete_term($term->term_id, $taxonomy);

            }

        }

    }

    // ========================================================================

    // KẾT THÚC PHẦN MỚI

    // ========================================================================



    // Nếu không có file nào trong folder thì dừng lại

    if (empty($ids_in_folder)) {

        return;

    }



    // 3) Duyệt qua các file ảnh trong folder, tạo hoặc cập nhật term

    foreach ($ids_in_folder as $attachment_id) {

        $attachment = get_post($attachment_id);

        if (!$attachment || $attachment->post_type !== 'attachment')
            continue;



        // Lấy tên file không có phần mở rộng để làm tên + slug

        $file_path = get_attached_file($attachment_id);

        $file_basename = pathinfo($file_path, PATHINFO_FILENAME);

        $term_name = sanitize_text_field($file_basename);

        $term_slug = sanitize_title($file_basename);



        // Nếu term chưa tồn tại -> tạo mới

        $existing_term = get_term_by('slug', $term_slug, $taxonomy);

        if (!$existing_term) {

            $insert_result = wp_insert_term($term_name, $taxonomy, array('slug' => $term_slug));

            if (is_wp_error($insert_result)) {

                error_log('Lỗi khi tạo term: ' . $insert_result->get_error_message());

                continue;

            }

            $term_id = $insert_result['term_id'];

        }
        else {

            $term_id = $existing_term->term_id;

        }



        // 4) Gắn attachment làm thumbnail cho term

        update_term_meta($term_id, 'thumbnail_id', $attachment_id);



        // Tùy chọn: lưu đường dẫn file gốc nếu muốn

        $file_url = wp_get_attachment_url($attachment_id);

        update_term_meta($term_id, 'filebird_attachment_url', esc_url_raw($file_url));

    }

});



/* ==========================================================================
 4. HẬU CẦN AJAX & KẾT NỐI GIỎ HÀNG (AJAX & HOOKS)
 ========================================================================== */

// Helper lấy icon

function hn_get_product_icons_from_attribute($product_id, $folder_id = 0, $limit = null, $attribute_slug = 'icon')
{
    if (empty($product_id))
        return [];
    if (empty($attribute_slug))
        $attribute_slug = 'icon';

    $taxonomy = 'pa_' . $attribute_slug;

    $icons = [];



    // Lấy terms gắn với sản phẩm
    $terms = wp_get_post_terms($product_id, $taxonomy);

    if (is_wp_error($terms) || empty($terms)) {
        return [];
    }



    global $wpdb;

    // Lấy danh sách attachment IDs trong folder (để dùng fallback tìm file nếu cần)

    $folder_ids_map = [];

    if ($folder_id) {

        $sql = $wpdb->prepare("SELECT attachment_id FROM {$wpdb->prefix}fbv_attachment_folder WHERE folder_id = %d", $folder_id);

        $folder_ids_map = $wpdb->get_col($sql);

        if (!is_array($folder_ids_map))
            $folder_ids_map = [];

    }



    foreach ($terms as $term) {

        if ($limit !== null && count($icons) >= (int)$limit)
            break;



        $term_id = $term->term_id;

        $term_name = $term->name;

        $term_slug = $term->slug;



        // 1) Thử meta 'thumbnail_id' (attachment id)

        $thumb_id = get_term_meta($term_id, 'thumbnail_id', true);



        // 2) Nếu không, thử meta filebird_attachment_url (url)

        $fb_url = '';

        if (!$thumb_id) {

            $fb_url = get_term_meta($term_id, 'filebird_attachment_url', true);

            // một số plugin lưu meta khác (swatch_image, image, icon)

            if (empty($fb_url)) {

                $possible_keys = array('swatch_image', 'image', 'icon', 'term_image');

                foreach ($possible_keys as $k) {

                    $v = get_term_meta($term_id, $k, true);

                    if ($v) {

                        // nếu numeric -> attachment id

                        if (is_numeric($v)) {

                            $thumb_id = (int)$v;

                            break;

                        }

                        if (filter_var($v, FILTER_VALIDATE_URL)) {

                            $fb_url = $v;

                            break;

                        }

                    }

                }

            }

        }



        // 3) Nếu vẫn không có attachment id nhưng có folder mapping -> tìm attachment trong folder có post_name = term_slug (fallback)

        if (!$thumb_id && empty($fb_url) && !empty($folder_ids_map)) {

            // tìm trong danh sách ids của folder, ưu tiên match post_name = slug

            if (!empty($folder_ids_map)) {

                $placeholders = implode(',', array_fill(0, count($folder_ids_map), '%d'));

                $sql = "

                    SELECT p.ID

                    FROM {$wpdb->posts} p

                    WHERE p.post_type = 'attachment'

                      AND p.post_status = 'inherit'

                      AND p.post_name = %s

                      AND p.ID IN ($placeholders)

                    LIMIT 1

                ";

                $prepare_args = array_merge([$term_slug], $folder_ids_map);

                $prepared = $wpdb->prepare($sql, $prepare_args);

                $found = $wpdb->get_var($prepared);

                if ($found) {

                    $thumb_id = (int)$found;

                }
                else {

                    // Nếu không tìm theo post_name, thử tìm theo title chứa term name (fuzzy)

                    $like = '%' . $wpdb->esc_like($term_name) . '%';

                    $placeholders2 = implode(',', array_fill(0, count($folder_ids_map), '%d'));

                    $sql2 = "

                        SELECT p.ID

                        FROM {$wpdb->posts} p

                        WHERE p.post_type = 'attachment'

                          AND p.post_status = 'inherit'

                          AND p.post_title LIKE %s

                          AND p.ID IN ($placeholders2)

                        ORDER BY p.post_date DESC

                        LIMIT 1

                    ";

                    $prepare_args2 = array_merge([$like], $folder_ids_map);

                    $prepared2 = $wpdb->prepare($sql2, $prepare_args2);

                    $found2 = $wpdb->get_var($prepared2);

                    if ($found2)
                        $thumb_id = (int)$found2;

                }

            }

        }



        // Build url từ thumb_id hoặc fb_url

        $full_url = '';

        $thumb_url = '';



        if ($thumb_id) {

            $full_url = wp_get_attachment_image_url($thumb_id, 'full');

            $thumb_url = wp_get_attachment_image_url($thumb_id, 'thumbnail') ?: $full_url;

        }
        elseif ($fb_url) {

            $full_url = esc_url_raw($fb_url);

            $thumb_url = $full_url;

        }
        else {

            // không tìm được gì -> skip

            continue;

        }



        // đảm bảo có url trước khi push

        if ($full_url) {

            $icons[] = array(

                'full' => $full_url,

                'thumb' => $thumb_url,

                'id' => $thumb_id ?: 0,

                'title' => $term_name,

                'term_id' => $term_id,

                'term_slug' => $term_slug,

            );

        }

    }



    return $icons;

}

/* ==========================================================================
 NHẬT KÝ UPLOAD CANVAS (xem trong admin: HN Product Wizard → Nhật ký upload)
 ========================================================================== */

// Ghi 1 dòng log (tối đa 300 dòng gần nhất, option không autoload)
function hn_upload_log_add($entry)
{
    $entry = array_merge(['time' => current_time('mysql')], (array) $entry);
    $log = get_option('hn_upload_log', []);
    if (!is_array($log)) {
        $log = [];
    }
    $log[] = $entry;
    update_option('hn_upload_log', array_slice($log, -300), false);
    error_log('[HN upload log] ' . wp_json_encode($entry, JSON_UNESCAPED_UNICODE));
}

// Ngữ cảnh của request hiện tại (không lưu IP thô)
function hn_upload_log_ctx()
{
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(mb_substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 200)) : '';
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $kb = (isset($_FILES['canvas_image']['size']) && $_FILES['canvas_image']['size']) ? round($_FILES['canvas_image']['size'] / 1024) : '?';
    return [
        'ua' => $ua,
        'client' => substr(wp_hash($ip), 0, 8),
        'kb' => $kb,
        'content_length' => isset($_SERVER['CONTENT_LENGTH']) ? (int) $_SERVER['CONTENT_LENGTH'] : 0,
    ];
}

add_action('admin_menu', function () {
    add_submenu_page(
        'huy-product-wizard-settings',
        'Nhật ký upload',
        'Nhật ký upload',
        'manage_options',
        'hn-upload-log',
        'hn_render_upload_log_page'
    );
}, 20);

// Xuất nhật ký upload ra file CSV (theo bộ lọc hiện tại, toàn bộ dòng)
add_action('admin_post_hn_export_upload_log', 'hn_export_upload_log');
function hn_export_upload_log()
{
    if (!current_user_can('manage_options')) {
        wp_die('Không đủ quyền.');
    }
    check_admin_referer('hn_upload_log_export');

    $filter = isset($_GET['src']) ? sanitize_key(wp_unslash($_GET['src'])) : '';
    $log = get_option('hn_upload_log', []);
    $log = is_array($log) ? array_reverse($log) : [];

    $cols = [
        'time' => 'Thời gian', 'source' => 'Nguồn', 'level' => 'Mức', 'event' => 'Sự kiện', 'msg' => 'Chi tiết',
        'kb' => 'KB', 'ms' => 'ms', 'secs' => 'giây', 'tries' => 'Lần thử', 'net' => 'Mạng', 'inapp' => 'Trong app',
        'online' => 'Online', 'screen' => 'Màn hình', 'dpr' => 'DPR', 'mem' => 'RAM', 'client' => 'Mã khách (băm)',
        'path' => 'Trang', 'resp' => 'Response', 'ua' => 'User-Agent',
    ];

    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="upload-log-' . gmdate('Ymd-His') . '.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM để Excel đọc đúng tiếng Việt
    fputcsv($out, array_values($cols));

    foreach ($log as $r) {
        if (($filter && ($r['source'] ?? '') !== $filter) || !hn_upload_log_match_q($r, isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '')) {
            continue;
        }
        $row = [];
        foreach (array_keys($cols) as $k) {
            $v = isset($r[$k]) ? (string) $r[$k] : '';
            // Chống CSV injection khi mở bằng Excel
            if ($v !== '' && strpos('=+-@' . "\t" . "\r", $v[0]) !== false) {
                $v = "'" . $v;
            }
            $row[] = $v;
        }
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

// Xuất nhật ký upload ra file log.txt (chỉ quản trị viên, có nonce; tôn trọng bộ lọc nguồn)
add_action('admin_post_hn_export_upload_log_txt', 'hn_export_upload_log_txt');
function hn_export_upload_log_txt()
{
    if (!current_user_can('manage_options')) {
        wp_die('Không đủ quyền.', 403);
    }
    check_admin_referer('hn_export_upload_log_txt');

    $src = isset($_GET['src']) ? sanitize_key(wp_unslash($_GET['src'])) : '';
    $q_txt = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
    $log = get_option('hn_upload_log', []);
    $log = is_array($log) ? array_reverse($log) : [];

    $out = "NHẬT KÝ UPLOAD CANVAS - " . home_url() . "\r\n";
    $out .= "Xuất lúc: " . current_time('Y-m-d H:i:s') . ($src ? " (lọc nguồn: $src)" : '') . "\r\n";
    $out .= str_repeat('=', 60) . "\r\n\r\n";

    $labels = [
        'time' => 'Thời gian', 'source' => 'Nguồn', 'level' => 'Mức', 'event' => 'Sự kiện',
        'msg' => 'Chi tiết', 'kb' => 'KB', 'ms' => 'ms', 'secs' => 'Giây', 'tries' => 'Số lần thử',
        'net' => 'Mạng', 'inapp' => 'Trình duyệt trong app', 'online' => 'Trạng thái mạng',
        'screen' => 'Màn hình', 'dpr' => 'DPR', 'mem' => 'RAM(GB)', 'client' => 'Mã khách (băm IP)',
        'content_length' => 'Content-Length', 'path' => 'Trang', 'resp' => 'Response', 'ua' => 'User-Agent',
    ];

    $n = 0;
    foreach ($log as $r) {
        if (($src && ($r['source'] ?? '') !== $src) || !hn_upload_log_match_q($r, $q_txt)) {
            continue;
        }
        $n++;
        $out .= "#$n\r\n";
        foreach ($labels as $k => $label) {
            if (isset($r[$k]) && $r[$k] !== '') {
                $v = preg_replace('/\s+/', ' ', (string) $r[$k]);
                $out .= $label . ': ' . $v . "\r\n";
            }
        }
        $out .= str_repeat('-', 60) . "\r\n";
    }
    if (!$n) {
        $out .= "(Chưa có dữ liệu)\r\n";
    }

    nocache_headers();
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="upload-log-' . gmdate('Ymd-His') . '.txt"');
    header('X-Content-Type-Options: nosniff');
    echo "\xEF\xBB\xBF" . $out; // BOM để Notepad hiển thị đúng tiếng Việt
    exit;
}

// Chuỗi "Mạng / app" của 1 dòng log (dùng cho hiển thị và tìm kiếm)
function hn_upload_log_netapp_text($r)
{
    $extra = [];
    if (isset($r['net'])) {
        $extra[] = 'mạng: ' . $r['net'];
    }
    if (isset($r['inapp'])) {
        $extra[] = 'app: ' . $r['inapp'];
    }
    if (isset($r['online'])) {
        $extra[] = $r['online'];
    }
    if (isset($r['tries'])) {
        $extra[] = $r['tries'] . ' lần thử';
    }
    if (isset($r['screen'])) {
        $extra[] = 'màn hình ' . $r['screen'] . ' dpr ' . ($r['dpr'] ?? '?');
    }
    if (isset($r['mem'])) {
        $extra[] = 'RAM ' . $r['mem'] . 'GB';
    }
    if (isset($r['client'])) {
        $extra[] = 'id ' . $r['client'];
    }
    return implode(' | ', $extra);
}

// Lọc theo từ khóa trong cột "Mạng / app" (và User-Agent, để gõ được "instagram", "iphone"...); nhiều từ cách nhau bằng khoảng trắng = phải khớp tất cả
function hn_upload_log_match_q($r, $q)
{
    $q = trim((string) $q);
    if ($q === '') {
        return true;
    }
    $hay = mb_strtolower(hn_upload_log_netapp_text($r) . ' ' . ($r['ua'] ?? ''));
    foreach (preg_split('/\s+/', mb_strtolower($q)) as $term) {
        if ($term !== '' && mb_strpos($hay, $term) === false) {
            return false;
        }
    }
    return true;
}

function hn_render_upload_log_page()
{
    if (!current_user_can('manage_options')) {
        wp_die('Không đủ quyền.');
    }

    if (isset($_POST['hn_upload_log_action'])) {
        check_admin_referer('hn_upload_log_admin');
        $act = sanitize_text_field(wp_unslash($_POST['hn_upload_log_action']));
        if ($act === 'clear') {
            update_option('hn_upload_log', [], false);
        } elseif ($act === 'save') {
            update_option('hn_upload_log_all', !empty($_POST['hn_upload_log_all']) ? 1 : 0, false);
        }
        echo '<div class="notice notice-success is-dismissible"><p>Đã cập nhật.</p></div>';
    }

    $log = get_option('hn_upload_log', []);
    $log = is_array($log) ? array_reverse($log) : [];
    $filter = isset($_GET['src']) ? sanitize_key(wp_unslash($_GET['src'])) : '';
    $q = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';

    $counts = ['client_fail' => 0, 'attempt_fail' => 0, 'inapp' => 0, 'no_file' => 0, 'slow' => 0, 'bad_nonce' => 0];
    foreach ($log as $r) {
        if (($r['event'] ?? '') === 'client_fail') {
            $counts['client_fail']++;
            if (($r['inapp'] ?? '') === 'yes') {
                $counts['inapp']++;
            }
        }
        if (($r['event'] ?? '') === 'attempt_fail') {
            $counts['attempt_fail']++;
        }
        if (($r['event'] ?? '') === 'no_file') {
            $counts['no_file']++;
        }
        if (($r['level'] ?? '') === 'slow') {
            $counts['slow']++;
        }
        if (($r['event'] ?? '') === 'bad_nonce') {
            $counts['bad_nonce']++;
        }
    }
    $base = admin_url('admin.php?page=hn-upload-log');
    $base_q = $q !== '' ? add_query_arg('q', $q, $base) : $base;
    ?>
    <div class="wrap">
        <h1>Nhật ký upload canvas</h1>
        <p>Ghi lại các lần upload thiết kế gặp lỗi hoặc chậm (&ge; 4 giây). Tối đa 300 dòng gần nhất.
            <strong>client</strong> = trình duyệt của khách báo lỗi sau khi thử lại hết lần;
            <strong>server</strong> = server ghi nhận.</p>

        <p>
            <strong>Tổng hợp:</strong>
            Khách báo lỗi cuối cùng: <?php echo (int) $counts['client_fail']; ?> |
            Lần thử thất bại (kể cả đã tự phục hồi): <?php echo (int) $counts['attempt_fail']; ?>
            (trình duyệt trong app: <?php echo (int) $counts['inapp']; ?>) |
            Server không nhận được file: <?php echo (int) $counts['no_file']; ?> |
            Upload chậm: <?php echo (int) $counts['slow']; ?> |
            Nonce hết hạn: <?php echo (int) $counts['bad_nonce']; ?>
        </p>
        <p><em>Gợi ý: nếu có "khách báo lỗi" mà server <u>không</u> có dòng tương ứng thì request không tới được server
                (mạng của khách hoặc bot protection của hosting). Nếu server có dòng "no_file" thì body bị cắt giữa chừng.</em></p>

        <form method="post" style="margin:10px 0;">
            <?php wp_nonce_field('hn_upload_log_admin'); ?>
            <label>
                <input type="checkbox" name="hn_upload_log_all" value="1" <?php checked(get_option('hn_upload_log_all'), 1); ?>>
                Ghi cả các lần upload thành công (để đối chiếu; nhớ tắt khi không cần)
            </label>
            <button class="button" name="hn_upload_log_action" value="save">Lưu</button>
            <button class="button" name="hn_upload_log_action" value="clear"
                onclick="return confirm('Xóa toàn bộ nhật ký?');">Xóa nhật ký</button>
            <a class="button button-primary"
                href="<?php echo esc_url(wp_nonce_url(add_query_arg(['action' => 'hn_export_upload_log', 'src' => $filter, 'q' => $q], admin_url('admin-post.php')), 'hn_upload_log_export')); ?>">Xuất CSV<?php echo $filter ? ' (' . esc_html($filter) . ')' : ''; ?></a>
        </form>

        <p>
            Lọc:
            <a href="<?php echo esc_url($base_q); ?>">Tất cả</a> |
            <a href="<?php echo esc_url(add_query_arg('src', 'client', $base_q)); ?>">Client</a> |
            <a href="<?php echo esc_url(add_query_arg('src', 'server', $base_q)); ?>">Server</a>
            &nbsp;
            <a class="button" href="<?php echo esc_url(wp_nonce_url(add_query_arg(['action' => 'hn_export_upload_log_txt', 'src' => $filter, 'q' => $q], admin_url('admin-post.php')), 'hn_export_upload_log_txt')); ?>">Xuất log.txt</a>
        </p>

        <form method="get" style="margin:8px 0;">
            <input type="hidden" name="page" value="hn-upload-log">
            <?php if ($filter) { ?><input type="hidden" name="src" value="<?php echo esc_attr($filter); ?>"><?php } ?>
            <input type="search" name="q" value="<?php echo esc_attr($q); ?>" style="min-width:340px;"
                placeholder="Tìm trong cột Mạng / app (vd: instagram, app: yes, 4g, id f25764d4, offline)">
            <button class="button">Tìm</button>
            <?php if ($q !== '') { ?>
                <a class="button" href="<?php echo esc_url($filter ? add_query_arg('src', $filter, $base) : $base); ?>">Xóa tìm kiếm</a>
            <?php } ?>
        </form>

        <table class="widefat striped">
            <thead>
                <tr>
                    <th>Thời gian</th>
                    <th>Nguồn</th>
                    <th>Mức</th>
                    <th>Sự kiện</th>
                    <th>Chi tiết</th>
                    <th>KB</th>
                    <th>ms/giây</th>
                    <th>Mạng / app</th>
                    <th>Response</th>
                    <th>Thiết bị (User-Agent)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $rows = array_values(array_filter($log, function ($r) use ($filter, $q) {
                    return (!$filter || (($r['source'] ?? '') === $filter)) && hn_upload_log_match_q($r, $q);
                }));
                $per_page = 20;
                $total_rows = count($rows);
                $total_pages = max(1, (int) ceil($total_rows / $per_page));
                $paged = isset($_GET['paged']) ? max(1, (int) $_GET['paged']) : 1;
                $paged = min($paged, $total_pages);
                $rows = array_slice($rows, ($paged - 1) * $per_page, $per_page);
                $shown = 0;
                foreach ($rows as $r) {
                    $shown++;
                    $time = isset($r['ms']) ? (int) $r['ms'] . ' ms' : (isset($r['secs']) ? (int) $r['secs'] . ' s' : '');
                    $netapp = hn_upload_log_netapp_text($r);
                    ?>
                    <tr>
                        <td><?php echo esc_html($r['time'] ?? ''); ?></td>
                        <td><?php echo esc_html($r['source'] ?? ''); ?></td>
                        <td><?php echo esc_html($r['level'] ?? ''); ?></td>
                        <td><?php echo esc_html($r['event'] ?? ''); ?></td>
                        <td><?php echo esc_html($r['msg'] ?? ''); ?></td>
                        <td><?php echo esc_html($r['kb'] ?? ''); ?></td>
                        <td><?php echo esc_html($time); ?></td>
                        <td><?php echo esc_html($netapp); ?></td>
                        <td style="max-width:300px;word-break:break-all;font-family:monospace;font-size:11px;"><?php echo esc_html($r['resp'] ?? ''); ?></td>
                        <td style="max-width:260px;word-break:break-all;"><?php echo esc_html($r['ua'] ?? ''); ?></td>
                    </tr>
                <?php } ?>
                <?php if (!$shown) { ?>
                    <tr><td colspan="10">Chưa có dữ liệu.</td></tr>
                <?php } ?>
            </tbody>
        </table>

        <?php
        $pager = paginate_links([
            'base' => add_query_arg('paged', '%#%', $filter ? add_query_arg('src', $filter, $base_q) : $base_q),
            'format' => '',
            'current' => $paged,
            'total' => $total_pages,
            'prev_text' => '&laquo;',
            'next_text' => '&raquo;',
        ]);
        ?>
        <div class="tablenav bottom">
            <div class="tablenav-pages">
                <span class="displaying-num"><?php echo (int) $total_rows; ?> dòng — trang <?php echo (int) $paged; ?>/<?php echo (int) $total_pages; ?></span>
                <?php if ($pager) { echo '<span class="pagination-links">' . $pager . '</span>'; } ?>
            </div>
        </div>
    </div>
    <?php
}

// Upload ảnh từ Canvas và ảnh User

add_action('wp_ajax_upload_canvas_image', 'hn_upload_canvas_image_handler');

add_action('wp_ajax_nopriv_upload_canvas_image', 'hn_upload_canvas_image_handler');

function hn_upload_canvas_image_handler()
{
    $hn_t0 = microtime(true);



    // Kiểm tra nonce

    if (empty($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field($_POST['_wpnonce']), 'hn_upload_canvas')) {

        hn_upload_log_add(['source' => 'server', 'level' => 'warn', 'event' => 'bad_nonce', 'msg' => 'Nonce hết hạn/không hợp lệ (đã trả nonce mới)', 'resp' => '{"success":false,"code":"bad_nonce","nonce":"(nonce mới)"}'] + hn_upload_log_ctx());
        // Kèm nonce mới để client tự gửi lại (tab mở lâu làm nonce hết hạn)
        wp_send_json(['success' => false, 'msg' => 'Nonce không hợp lệ', 'code' => 'bad_nonce', 'nonce' => wp_create_nonce('hn_upload_canvas')]);

    }



    // Chống upload trùng khi client retry: cùng request_id -> trả lại kết quả đã có
    $hn_req_id = isset($_POST['request_id']) ? preg_replace('/[^a-zA-Z0-9\-]/', '', substr((string) wp_unslash($_POST['request_id']), 0, 40)) : '';
    $hn_req_key = $hn_req_id !== '' ? 'hn_upreq_' . md5($hn_req_id) : '';
    if ($hn_req_key) {
        $cached = get_transient($hn_req_key);
        if (is_array($cached)) {
            hn_upload_log_add(['source' => 'server', 'level' => 'info', 'event' => 'duplicate', 'msg' => 'Request trùng (client retry) - trả lại kết quả cũ', 'resp' => mb_substr(wp_json_encode($cached, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 500)] + hn_upload_log_ctx());
            wp_send_json($cached);
        }
    }

    if (empty($_FILES['canvas_image']) || !isset($_FILES['canvas_image']['tmp_name'])) {

        hn_upload_log_add(['source' => 'server', 'level' => 'error', 'event' => 'no_file', 'msg' => 'Không nhận được file canvas_image (body có thể bị cắt giữa chừng)', 'resp' => '{"success":false,"msg":"Không có file canvas_image"}'] + hn_upload_log_ctx());
        wp_send_json(['success' => false, 'msg' => 'Không có file canvas_image']);

    }



    // Chuẩn bị môi trường upload

    if (!function_exists('wp_handle_upload')) {

        require_once ABSPATH . 'wp-admin/includes/file.php';

    }

    if (!function_exists('wp_generate_attachment_metadata')) {

        require_once ABSPATH . 'wp-admin/includes/image.php';

    }



    // Lưu file tạm

    // Endpoint công khai (nopriv) -> chỉ cho phép ảnh PNG/JPEG/WebP
    $overrides = ['test_form' => false, 'mimes' => ['png' => 'image/png', 'jpg|jpeg' => 'image/jpeg', 'webp' => 'image/webp']];

    $movefile = wp_handle_upload($_FILES['canvas_image'], $overrides);



    if (isset($movefile['error'])) {

        hn_upload_log_add(['source' => 'server', 'level' => 'error', 'event' => 'upload_error', 'msg' => 'Upload lỗi: ' . $movefile['error'], 'resp' => wp_json_encode(['success' => false, 'msg' => 'Upload lỗi: ' . $movefile['error']], JSON_UNESCAPED_UNICODE)] + hn_upload_log_ctx());
        wp_send_json(['success' => false, 'msg' => 'Upload lỗi: ' . $movefile['error']]);

    }



    // Tạo attachment trong Media Library

    $file_url = $movefile['url'];

    $file_path = $movefile['file'];

    $file_type = wp_check_filetype(basename($file_path), null);



    $attachment = [

        'guid' => $file_url,

        'post_mime_type' => !empty($movefile['type']) ? $movefile['type'] : (!empty($file_type['type']) ? $file_type['type'] : 'image/png'),

        'post_title' => sanitize_file_name(basename($file_path)),

        'post_content' => '',

        'post_status' => 'inherit'

    ];



    $attach_id = wp_insert_attachment($attachment, $file_path);



    if (is_wp_error($attach_id)) {

        hn_upload_log_add(['source' => 'server', 'level' => 'error', 'event' => 'attachment_error', 'msg' => 'Không thể tạo attachment'] + hn_upload_log_ctx());
        wp_send_json(['success' => false, 'msg' => 'Không thể tạo attachment']);

    }



    // Sinh metadata (thumbnail, sizes…)

    // Bỏ qua tạo thumbnail để response nhanh hơn (tránh timeout/ngắt kết nối trên mạng di động -> "Load failed")
    @set_time_limit(120);
    add_filter('intermediate_image_sizes_advanced', '__return_empty_array', 99);
    $attach_data = wp_generate_attachment_metadata($attach_id, $file_path);
    remove_filter('intermediate_image_sizes_advanced', '__return_empty_array', 99);

    wp_update_attachment_metadata($attach_id, $attach_data);

    // Đồng bộ lên AWS S3 ngay lập tức nếu plugin WP Offload Media đang hoạt động
    global $as3cf;
    if (isset($as3cf) && method_exists($as3cf, 'upload_attachment_to_s3')) {
        $as3cf->upload_attachment_to_s3($attach_id);
    }



    // 🔥 Thêm LINK để Step 4 click mở ảnh
    $final_url = wp_get_attachment_url($attach_id);
    if (!$final_url) {
        $final_url = $file_url;
    }

    $attachment_link = get_attachment_link($attach_id); // permalink của media
    if (!$attachment_link) {
        $attachment_link = $final_url; // fallback
    }

    $thumb_url = wp_get_attachment_thumb_url($attach_id);
    if (!$thumb_url) {
        $thumb_url = $final_url; // fallback
    }

    // Trả JSON đầy đủ
    $hn_resp = [
        'success' => true,
        'url' => $final_url, // ảnh full-size (AWS S3 URL nếu có plugin offload)
        'attachment_id' => $attach_id,
        'link' => $attachment_link,
        'thumb' => $thumb_url,
    ];
    if ($hn_req_key) {
        set_transient($hn_req_key, $hn_resp, 10 * MINUTE_IN_SECONDS);
    }
    $hn_ms = (int) round((microtime(true) - $hn_t0) * 1000);
    if ($hn_ms >= 4000 || get_option('hn_upload_log_all')) {
        hn_upload_log_add(['source' => 'server', 'level' => $hn_ms >= 4000 ? 'slow' : 'ok', 'event' => 'upload_ok', 'ms' => $hn_ms, 'msg' => 'Upload thành công, attachment #' . $attach_id, 'resp' => mb_substr(wp_json_encode($hn_resp, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 500)] + hn_upload_log_ctx());
    }
    wp_send_json($hn_resp);

}



// Ghi log lỗi upload canvas từ phía khách (để tìm nguyên nhân "Load failed")
add_action('wp_ajax_hn_log_upload_error', 'hn_log_upload_error_handler');
add_action('wp_ajax_nopriv_hn_log_upload_error', 'hn_log_upload_error_handler');
function hn_log_upload_error_handler()
{
    if (empty($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'hn_upload_canvas')) {
        wp_send_json(['success' => false]);
    }

    // Giới hạn tần suất: 10 bản tin / giờ / IP (không lưu IP thô, chỉ lưu băm)
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $key = 'hn_uperr_' . substr(wp_hash($ip), 0, 16);
    $count = (int) get_transient($key);
    if ($count >= 40) {
        wp_send_json(['success' => false]);
    }
    set_transient($key, $count + 1, HOUR_IN_SECONDS);

    $raw = isset($_POST['data']) ? substr((string) wp_unslash($_POST['data']), 0, 1500) : '';
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        wp_send_json(['success' => false]);
    }

    // Chỉ giữ các trường cho phép, ép kiểu và cắt độ dài
    $allowed = ['ua', 'inapp', 'net', 'kb', 'tries', 'secs', 'online', 'msg', 'dpr', 'screen', 'mem', 'path', 'resp'];
    $entry = ['time' => current_time('mysql')];
    foreach ($allowed as $k) {
        if (isset($data[$k]) && (is_scalar($data[$k]))) {
            $entry[$k] = sanitize_text_field(mb_substr((string) $data[$k], 0, 300));
        }
    }

    error_log('[HN upload canvas error] ' . wp_json_encode($entry, JSON_UNESCAPED_UNICODE));

    $entry['source'] = 'client';
    $entry['client'] = substr(wp_hash($ip), 0, 8);
    $evt = (isset($data['event']) && $data['event'] === 'attempt_fail') ? 'attempt_fail' : 'client_fail';
    $entry['level'] = $evt === 'attempt_fail' ? 'warn' : 'error';
    $entry['event'] = $evt;
    unset($entry['time']);
    hn_upload_log_add($entry);

    wp_send_json(['success' => true]);
}

add_action('wp_ajax_hn_upload_user_image', 'hn_upload_user_image');

add_action('wp_ajax_nopriv_hn_upload_user_image', 'hn_upload_user_image');

function hn_upload_user_image()
{

    check_ajax_referer('hn_upload_canvas', '_wpnonce');

    // hoặc nếu $uploadNonce bạn tạo bằng wp_create_nonce('something'), hãy dùng cùng key đó



    if (empty($_FILES['file']) || !isset($_FILES['file']['tmp_name'])) {

        wp_send_json(array(

            'success' => false,

            'msg' => 'Không nhận được file upload.'

        ));

    }



    $file = $_FILES['file'];



    // Giới hạn loại file cơ bản

    $allowed = array('image/jpeg', 'image/png', 'image/webp', 'image/gif');

    if (!in_array($file['type'], $allowed, true)) {

        wp_send_json(array(

            'success' => false,

            'msg' => 'Định dạng không hợp lệ. Chỉ cho phép JPG, PNG, WEBP, GIF.'

        ));

    }



    // Ghi vào thư mục uploads & đính vào Media Library

    $uploaded = wp_handle_upload($file, array('test_form' => false));

    if (isset($uploaded['error'])) {

        wp_send_json(array(

            'success' => false,

            'msg' => $uploaded['error'],

        ));

    }



    $attachment_id = wp_insert_attachment(array(

        'post_mime_type' => $uploaded['type'],

        'post_title' => sanitize_file_name($file['name']),

        'post_content' => '',

        'post_status' => 'inherit',

    ), $uploaded['file']);



    require_once ABSPATH . 'wp-admin/includes/image.php';

    $attach_data = wp_generate_attachment_metadata($attachment_id, $uploaded['file']);

    wp_update_attachment_metadata($attachment_id, $attach_data);

    // Đồng bộ lên AWS S3 ngay lập tức nếu plugin WP Offload Media đang hoạt động
    global $as3cf;
    if (isset($as3cf) && method_exists($as3cf, 'upload_attachment_to_s3')) {
        $as3cf->upload_attachment_to_s3($attachment_id);
    }



    $url = wp_get_attachment_url($attachment_id);



    wp_send_json(array(

        'success' => true,

        'url' => $url,

        'attachment_id' => $attachment_id,

    ));

}



// Helper lấy cấu hình phụ thu icon theo sản phẩm và điều kiện thuộc tính biến thể
function hn_get_extra_icon_config($product_id, $variation_id = 0)
{
    $prod_enabled = (get_post_meta($product_id, '_hn_extra_icon_enable', true) === 'yes');
    $raw_prod_limit = get_post_meta($product_id, '_hn_extra_icon_free_limit', true);
    $prod_limit = ($raw_prod_limit === '' || $raw_prod_limit === false) ? 2 : absint($raw_prod_limit);
    $raw_prod_price = get_post_meta($product_id, '_hn_extra_icon_price', true);
    $prod_price = ($raw_prod_price === '' || $raw_prod_price === false) ? 10000 : absint($raw_prod_price);

    if (!$prod_enabled) {
        return [
            'enabled'    => false,
            'free_limit' => $prod_limit,
            'price'      => 0,
        ];
    }

    $cond_attr = get_post_meta($product_id, '_hn_extra_icon_cond_attr', true);
    $cond_terms = get_post_meta($product_id, '_hn_extra_icon_cond_terms', true);
    if (!is_array($cond_terms)) {
        $cond_terms = [];
    }

    if (!empty($cond_attr) && !empty($cond_terms) && $variation_id > 0 && function_exists('wc_get_product')) {
        $pvar = wc_get_product($variation_id);
        if ($pvar) {
            $var_attrs = $pvar->get_variation_attributes();
            $attr_key = 'attribute_' . sanitize_title($cond_attr);
            $var_val = isset($var_attrs[$attr_key]) ? $var_attrs[$attr_key] : '';
            if ($var_val !== '' && !in_array($var_val, $cond_terms, true)) {
                return [
                    'enabled'    => false,
                    'free_limit' => $prod_limit,
                    'price'      => 0,
                ];
            }
        }
    }

    return [
        'enabled'    => true,
        'free_limit' => $prod_limit,
        'price'      => $prod_price,
    ];
}

// Thêm vào giỏ hàng AJAX

add_action('wp_ajax_hn_ajax_add_to_cart', 'hn_ajax_add_to_cart_handler_v2');

add_action('wp_ajax_nopriv_hn_ajax_add_to_cart', 'hn_ajax_add_to_cart_handler_v2');

function hn_ajax_add_to_cart_handler_v2()
{

    if (!isset($_POST['product_id']) || !isset($_POST['variation_id'])) {

        wp_send_json_error(['message' => 'Thiếu thông tin sản phẩm.']);

        wp_die();

    }



    $product_id = intval($_POST['product_id']);

    $variation_id = intval($_POST['variation_id']);

    $quantity = 1;

    $custom_data = [];



    // Lặp qua MỌI DỮ LIỆU được gửi lên từ JavaScript

    foreach ($_POST as $key => $value) {

        // Chỉ lấy những key bắt đầu bằng '_custom_'

        // BAO GỒM CẢ: _custom_design_url, _custom_pa_color, VÀ _custom_design_data_json

        if (strpos($key, '_custom_') === 0) {

            $custom_data[$key] = wp_unslash($value); // Dùng wp_unslash để giữ nguyên JSON

        }

    }

    // Tính phụ thu thêm icon theo cấu hình sản phẩm + điều kiện biến thể (mặc định không phụ thu)
    $extra_icon_cfg = hn_get_extra_icon_config($product_id, $variation_id);
    $free_icon_limit = $extra_icon_cfg['free_limit'];
    $extra_icon_unit_price = $extra_icon_cfg['enabled'] ? $extra_icon_cfg['price'] : 0;
    $posted_icon_count = isset($_POST['_custom_total_icon_count']) ? absint($_POST['_custom_total_icon_count']) : 0;
    $json_icon_count = 0;

    if (!empty($custom_data['_custom_design_data_json'])) {
        $parsed_design = json_decode($custom_data['_custom_design_data_json'], true);
        if (is_array($parsed_design)) {
            foreach ($parsed_design as $d_key => $d_val) {
                if (preg_match('/^Icon\s+\d+\s+\(Tên\)$/', $d_key)) {
                    $json_icon_count++;
                }
            }
        }
    }

    $total_icon_count = max($posted_icon_count, $json_icon_count);
    $extra_icon_count = max(0, $total_icon_count - $free_icon_limit);
    $extra_icon_fee = ($extra_icon_unit_price > 0) ? ($extra_icon_count * $extra_icon_unit_price) : 0;

    if ($extra_icon_count > 0 && $extra_icon_fee > 0) {
        $custom_data['_hn_extra_icon_count'] = $extra_icon_count;
        $custom_data['_hn_extra_icon_fee'] = $extra_icon_fee;
        $custom_data['_hn_extra_icon_unit_price'] = $extra_icon_unit_price;
    }

    $cart_item_key = WC()->cart->add_to_cart($product_id, $quantity, $variation_id, [], $custom_data);



    if ($cart_item_key) {

        wp_send_json_success(['message' => 'Đã thêm vào giỏ.', 'cart_key' => $cart_item_key]);

    }
    else {

        wp_send_json_error(['message' => 'Không thể thêm sản phẩm vào giỏ.']);

    }

    wp_die();

}



// Hiển thị thiết kế trong Giỏ hàng & Lưu vào đơn hàng

add_filter('woocommerce_get_item_data', 'hn_display_design_in_cart_v2', 10, 2);

function hn_display_design_in_cart_v2($item_data, $cart_item)
{



    foreach ($cart_item as $key => $value) {



        // Ảnh thiết kế (compat cũ)

        if ($key === '_custom_design_url' && !empty($value)) {

            $item_data[] = [

                'key' => 'Ảnh Thiết Kế',

                'value' => '<a href="' . esc_url($value) . '" target="_blank" style="color: #6c4a36; font-weight: 700;">Xem ảnh</a>'

            ];

        }



        // 🔥 MẶT TRƯỚC
        if ($key === '_custom_design_front_url' && !empty($value)) {
            $has_back = !empty($cart_item['_custom_design_back_url']);
            if ($has_back) {
                $item_data[] = [
                    'key' => 'Ảnh Thiết Kế (Mặt trước)',
                    'value' => '<a href="' . esc_url($value) . '" target="_blank" style="color: #6c4a36; font-weight: 700;">Xem ảnh</a>'
                ];
            }
        }



        // 🔥 MẶT SAU

        if ($key === '_custom_design_back_url' && !empty($value)) {

            $item_data[] = [

                'key' => 'Ảnh Thiết Kế (Mặt sau)',

                'value' => '<a href="' . esc_url($value) . '" target="_blank" style="color: #6c4a36; font-weight: 700;">Xem ảnh</a>'

            ];

        }

        // 🔥 CHI TIẾT MIẾNG THÊU (PATCH)
        if ($key === '_custom_design_patch_url' && !empty($value)) {
            $item_data[] = [
                'key' => 'Ảnh Thiết Kế (Chi tiết miếng thêu)',
                'value' => '<a href="' . esc_url($value) . '" target="_blank" style="color: #6c4a36; font-weight: 700;">Xem ảnh</a>'
            ];
        }



        // JSON design_data: giữ nguyên như bạn đã sửa (URL tự detect link)

        if ($key === '_custom_design_data_json') {

            $design_data = json_decode($value, true);

            if (is_array($design_data)) {

                foreach ($design_data as $design_key => $design_value) {

                    $label = sanitize_text_field($design_key);



                    if (filter_var($design_value, FILTER_VALIDATE_URL)) {

                        $display_value = '<a href="' . esc_url($design_value) . '" target="_blank" style="color:#6c4a36;">Xem ảnh</a>';

                    }
                    else {

                        $display_value = esc_html($design_value);

                    }



                    $item_data[] = [

                        'key' => $label,

                        'value' => $display_value,

                    ];

                }

            }

        }

    }

    if (!empty($cart_item['_hn_extra_icon_count']) && !empty($cart_item['_hn_extra_icon_fee'])) {
        $item_data[] = [
            'key' => 'Phụ thu thêm icon',
            'value' => sprintf(
                '+%d icon (+%s)',
                intval($cart_item['_hn_extra_icon_count']),
                wc_price(floatval($cart_item['_hn_extra_icon_fee']))
            ),
        ];
    }

    return $item_data;

}

add_action('woocommerce_before_calculate_totals', 'hn_apply_extra_icon_fee_to_cart', 20, 1);

function hn_apply_extra_icon_fee_to_cart($cart)
{
    if (is_admin() && !defined('DOING_AJAX')) {
        return;
    }
    if (!$cart || !method_exists($cart, 'get_cart')) {
        return;
    }

    foreach ($cart->get_cart() as $cart_item) {
        if (!empty($cart_item['_hn_extra_icon_fee']) && floatval($cart_item['_hn_extra_icon_fee']) > 0) {
            $target_id = !empty($cart_item['variation_id']) ? intval($cart_item['variation_id']) : intval($cart_item['product_id']);
            $base_product = wc_get_product($target_id);
            if ($base_product && $base_product->get_price() !== '') {
                $base_price = floatval($base_product->get_price());
                $cart_item['data']->set_price($base_price + floatval($cart_item['_hn_extra_icon_fee']));
            }
        }
    }
}



add_action('woocommerce_checkout_create_order_line_item', 'hn_add_design_to_order_item_v2', 10, 4);

function hn_add_design_to_order_item_v2($item, $cart_item_key, $values, $order)
{



    foreach ($values as $key => $value) {



        if (strpos($key, '_custom_') !== 0)
            continue;



        /** -------------------------
         * 1) JSON DATA (Font, Text…)
         * ------------------------- */

        if ($key === '_custom_design_data_json') {



            $design_data = json_decode(wp_unslash($value), true);



            if (is_array($design_data)) {

                foreach ($design_data as $design_key => $design_value) {



                    $label = sanitize_text_field($design_key);



                    // Nếu là URL thì đổi thành "Xem ảnh"

                    if (filter_var($design_value, FILTER_VALIDATE_URL)) {

                        $display_value = '<a href="' . esc_url($design_value) . '" target="_blank" style="color:#6c4a36;">Xem ảnh</a>';

                    }
                    else {

                        $display_value = sanitize_text_field($design_value);

                    }



                    // Lưu meta vào order item

                    $item->add_meta_data($label, $display_value, true);

                }

            }

        }



        /** -------------------------
         * 2) OLD DESIGN URL
         * ------------------------- */

        elseif ($key === '_custom_design_url') {



            $item->add_meta_data(

                'Ảnh Thiết Kế',

                '<a href="' . esc_url($value) . '" target="_blank" style="color:#6c4a36;font-weight:700;">Xem ảnh</a>',

                true

            );

        }



        /** -------------------------
         * 3) MẶT TRƯỚC
         * ------------------------- */

        elseif ($key === '_custom_design_front_url' && !empty($value)) {

            $has_back = !empty($values['_custom_design_back_url']);
            if ($has_back) {
                $item->add_meta_data(
                    'Ảnh Thiết Kế (Mặt trước)',
                    '<a href="' . esc_url($value) . '" target="_blank">Xem ảnh</a>',
                    true
                );
            }

        }



        /** -------------------------
         * 4) MẶT SAU
         * ------------------------- */

        elseif ($key === '_custom_design_back_url' && !empty($value)) {

            $item->add_meta_data(

                'Ảnh Thiết Kế (Mặt sau)',

                '<a href="' . esc_url($value) . '" target="_blank">Xem ảnh</a>',

                true

            );

        }

        /** -------------------------
         * 5) CHI TIẾT MIẾNG THÊU (PATCH)
         * ------------------------- */
        elseif ($key === '_custom_design_patch_url' && !empty($value)) {
            $item->add_meta_data(
                'Ảnh Thiết Kế (Chi tiết miếng thêu)',
                '<a href="' . esc_url($value) . '" target="_blank">Xem ảnh</a>',
                true
            );
        }

    }

    if (!empty($values['_hn_extra_icon_count']) && !empty($values['_hn_extra_icon_fee'])) {
        $item->add_meta_data(
            'Phụ thu thêm icon',
            sprintf(
                '+%d icon (+%s)',
                intval($values['_hn_extra_icon_count']),
                wp_strip_all_tags(wc_price(floatval($values['_hn_extra_icon_fee'])))
            ),
            true
        );
    }

}

// AJAX upload image

add_action('wp_ajax_upload_custom_image', function () {

    check_ajax_referer('upload_custom_image_nonce', 'nonce');

    if (!current_user_can('edit_posts'))
        wp_send_json_error(['message' => 'No permission']);

    if (!isset($_FILES['custom_image']))
        wp_send_json_error(['message' => 'No file']);



    require_once ABSPATH . 'wp-admin/includes/file.php';

    $upload = wp_handle_upload($_FILES['custom_image'], ['test_form' => false]);

    if ($upload && !isset($upload['error'])) {

        $attachment = [

            'guid' => $upload['url'],

            'post_mime_type' => $upload['type'],

            'post_title' => sanitize_file_name($_FILES['custom_image']['name']),

            'post_content' => '',

            'post_status' => 'inherit'

        ];

        $attach_id = wp_insert_attachment($attachment, $upload['file']);

        require_once ABSPATH . 'wp-admin/includes/image.php';

        wp_update_attachment_metadata($attach_id, wp_generate_attachment_metadata($attach_id, $upload['file']));

        // Đồng bộ lên AWS S3 ngay lập tức nếu plugin WP Offload Media đang hoạt động
        global $as3cf;
        if (isset($as3cf) && method_exists($as3cf, 'upload_attachment_to_s3')) {
            $as3cf->upload_attachment_to_s3($attach_id);
        }

        $s3_url = wp_get_attachment_url($attach_id);
        wp_send_json_success(['url' => $s3_url ? $s3_url : $upload['url']]);

    }
    else
        wp_send_json_error(['message' => $upload['error']]);

});

/* ==========================================================================
 5. SHORTCODE CHÍNH (GIAO DIỆN NGƯỜI DÙNG)
 ========================================================================== */

add_shortcode('product_custom_tabs', function ($atts) {

    $atts = shortcode_atts([

        'icon_folder_name' => 'Icon',
        'icon_limit' => 500,
        'font_dir' => HN_WIZARD_FONT_DIR,
        'font_url' => HN_WIZARD_FONT_URL,
    ], $atts, 'product_custom_tabs');

    // ===== LẤY CẤU HÌNH GIAO DIỆN =====
    $hn_btn_start = get_option('hn_btn_start', 'BẮT ĐẦU THIẾT KẾ');
    $hn_btn_back = get_option('hn_btn_back', '⟵ Quay lại');
    $hn_btn_next = get_option('hn_btn_next', 'Tiếp theo');
    $hn_btn_finish = get_option('hn_btn_finish', 'Hoàn tất thiết kế');

    $hn_note_price = get_option('hn_note_price', '(*) Giá sản phẩm chưa bao gồm phí ship');
    $hn_note_demo = get_option('hn_note_demo', '');
    $hn_note_step4 = get_option('hn_note_step4', '');

    $hn_color_primary = get_option('hn_color_primary', '#452a15');
    $hn_color_accent = get_option('hn_color_accent', '#e9d2c7');

    // Layout config
    $hn_layout_style = get_option('hn_wizard_layout_style', 'floating');
    $hn_show_tb_font = get_option('hn_show_tb_font', 1);
    $hn_show_tb_color = get_option('hn_show_tb_color', 1);
    $hn_show_tb_size = get_option('hn_show_tb_size', 1);
    $hn_show_tb_delete = get_option('hn_show_tb_delete', 1);
    $hn_toolbar_custom_css = get_option('hn_toolbar_custom_css', '');

    if (!function_exists('is_product')) {

        return 'WooCommerce chưa sẵn sàng.';

    }

    global $product;

    global $wpdb;

    if (!$product)
        return 'Không có sản phẩm';

    // =================== DỮ LIỆU CHO STEP 1 (MỚI) ===================

    $product_id = $product->get_id();

    $product_name = $product->get_name();

    $product_price_html = $product->get_price_html();

    $product_short_desc = $product->get_short_description();

    $mask_id = get_post_meta($product_id, 'design_mask_url', true); // Lấy ID

    // Lấy nội dung overlay hướng dẫn & giới hạn ký tự từ meta sản phẩm
    $hn_adjust_rule_text = get_post_meta($product_id, '_hn_adjust_rule', true);
    $text_max_length = (int)get_post_meta($product_id, '_hn_text_max_length', true);

    $design_style = get_post_meta($product_id, '_hn_design_style', true) ?: 'direct';

    $design_mask_url = ''; // Giá trị mặc định



    if ($mask_id) {

        // CHUYỂN ĐỔI ID SANG URL ĐẦY ĐỦ TRƯỚC KHI TRUYỀN XUỐNG JS

        $design_mask_url = wp_get_attachment_image_url($mask_id, 'full');

    }

    // Lấy ảnh chính và gallery

    $gallery_urls = [];

    $main_image_id = $product->get_image_id();

    if ($main_image_id) {

        $gallery_urls[] = wp_get_attachment_image_url($main_image_id, 'full');

    }

    $gallery_ids = $product->get_gallery_image_ids();

    foreach ($gallery_ids as $gid) {

        $gallery_urls[] = wp_get_attachment_image_url($gid, 'full');

    }

    $gallery_urls = array_unique(array_filter($gallery_urls));



    // Lấy sản phẩm liên quan theo taxonomy 'collection'

    $related_products = [];

    $collection_terms = wp_get_post_terms($product_id, 'collection', ['fields' => 'ids']); // <-- LƯU Ý: Đổi 'collection' nếu slug taxonomy của bạn khác



    if (!is_wp_error($collection_terms) && !empty($collection_terms)) {

        $args = [

            'post_type' => 'product',

            'posts_per_page' => 4,

            'post__not_in' => [$product_id],

            'tax_query' => [

                [

                    'taxonomy' => 'collection',

                    'field' => 'term_id',

                    'terms' => $collection_terms,

                ],

            ],

        ];

        $q = new WP_Query($args);

        if ($q->have_posts()) {

            while ($q->have_posts()) {

                $q->the_post();

                $related_product = wc_get_product(get_the_ID());

                $related_products[] = [

                    'name' => $related_product->get_name(),

                    'url' => get_permalink($related_product->get_id()),

                    'image' => $related_product->get_image(),

                ];

            }

        }

        wp_reset_postdata();

    }

    // =================== KẾT THÚC DỮ LIỆU STEP 1 ===================

    $icon_colorable_meta = get_post_meta($product_id, '_hn_icon_colorable', true);
    if ($icon_colorable_meta === '') {
        $is_colorable_product = !in_array($product->get_slug(), ['tui-cop-da', 'leather-vanity-bag-s']);
    }
    else {
        $is_colorable_product = ($icon_colorable_meta === 'yes');
    }

    $variations = $product->get_available_variations();

    if ($product->is_type('variable') && empty($variations)) {

        return 'Sản phẩm biến thể này chưa có biến thể hợp lệ để thiết kế.';

    }

    $variation_map = [];

    $has_two_sides = false;

    // Lấy danh sách slug thuộc tính của biến thể (ví dụ: ['pa_color', 'pa_size'])

    $product_attributes = $product->get_variation_attributes();

    $attribute_slugs = array_keys($product_attributes);



    $variation_map = [];

    foreach ($variations as $variation) {

        $vid = $variation['variation_id'];

        $variation_attrs = $variation['attributes']; // Mảng attribute_pa_color => 'slug-mau-xanh'



        $key_parts = []; // Dùng để tạo key, ví dụ: ['Xanh', 'Nhỏ']

        $attributes_info = []; // Dùng để lưu trữ, ví dụ: ['pa_color' => 'Xanh', 'pa_size' => 'Nhỏ']



        // Lặp qua các slug thuộc tính mà sản phẩm này có

        foreach ($attribute_slugs as $tax_slug) { // $tax_slug là 'pa_color', 'pa_size'...

            $attr_key = 'attribute_' . $tax_slug; // 'attribute_pa_color'

            $value_slug = $variation_attrs[$attr_key] ?? '';



            $term = $value_slug ? get_term_by('slug', $value_slug, $tax_slug) : null;

            $term_name = ($term && !is_wp_error($term)) ? $term->name : ($value_slug ?: '');



            $key_parts[] = $term_name;

            $attributes_info[$tax_slug] = $term_name;

        }



        // Tạo key: "Xanh|Nhỏ"

        $key = implode('|', $key_parts);



        // Sản phẩm biến thể

        $pvar = wc_get_product($vid);

        $image_id = $pvar ? $pvar->get_image_id() : 0;

        $base_img = $image_id ? wp_get_attachment_image_url($image_id, 'full') : '';



        // LẤY ẢNH FRONT/BACK THEO META MỚI DO BẠN LƯU Ở ADMIN

        $front_id = (int)get_post_meta($vid, '_hn_front_base_image_id', true);

        $back_id = (int)get_post_meta($vid, '_hn_back_base_image_id', true);

        $patch_id = (int)get_post_meta($vid, '_hn_patch_base_image_id', true);



        $front_url = $front_id ? wp_get_attachment_image_url($front_id, 'full') : '';

        $back_url = $back_id ? wp_get_attachment_image_url($back_id, 'full') : '';

        $patch_url = $patch_id ? wp_get_attachment_image_url($patch_id, 'full') : '';



        // Chuẩn hoá FRONT

        if (is_array($front_field) && !empty($front_field['ID'])) {

            $front_url = wp_get_attachment_image_url($front_field['ID'], 'full');

        }
        elseif (is_numeric($front_field)) {

            $front_url = wp_get_attachment_image_url((int)$front_field, 'full');

        }
        elseif (is_string($front_field) && filter_var($front_field, FILTER_VALIDATE_URL)) {

            $front_url = $front_field;

        }



        // Chuẩn hoá BACK

        if (is_array($back_field) && !empty($back_field['ID'])) {

            $back_url = wp_get_attachment_image_url($back_field['ID'], 'full');

        }
        elseif (is_numeric($back_field)) {

            $back_url = wp_get_attachment_image_url((int)$back_field, 'full');

        }
        elseif (is_string($back_field) && filter_var($back_field, FILTER_VALIDATE_URL)) {

            $back_url = $back_field;

        }



        // Fallback:

        //  - Nếu không set front → dùng ảnh variation gốc

        //  - Nếu không set back → dùng front

        if (!$front_url) {

            $front_url = $base_img;

        }

        if (!$back_url) {

            $back_url = $front_url;

        }

        if (!$patch_url) {

            $patch_url = $front_url;

        }
        // LẤY SLOT CHO TỪNG MẶT CỦA VARIATION (TỪ META MỚI)
        $slots_front_raw = get_post_meta($vid, '_hn_fixed_slots_front', true);
        $slots_front = maybe_unserialize($slots_front_raw);
        if (!is_array($slots_front)) {

            $slots_front = [];
        }


        // Chuẩn hoá & map image_id → image.url để JS dùng
        foreach ($slots_front as &$slot) {

            $slot['slot_id'] = $slot['slot_id'] ?? '';

            $slot['slot_button'] = $slot['slot_button'] ?? '';

            $slot['x_pos'] = isset($slot['x_pos']) ? floatval($slot['x_pos']) : 0;

            $slot['y_pos'] = isset($slot['y_pos']) ? floatval($slot['y_pos']) : 0;

            $slot['max_size'] = isset($slot['max_size']) ? floatval($slot['max_size']) : 0;

            $slot['angle'] = isset($slot['angle']) ? floatval($slot['angle']) : 0;

            $slot['max_char'] = $slot['max_char'] ?? '';

            $slot['text_content'] = $slot['text_content'] ?? '';

            $slot['image_id'] = isset($slot['image_id']) ? intval($slot['image_id']) : 0;

            $slot['is_fixed'] = (isset($slot['is_fixed']) && $slot['is_fixed'] === 'no') ? false : true;

            // Nếu là slot image thì convert image_id → image['url'] cho JS

            if ($slot['slot_button'] === 'image' && !empty($slot['image_id'])) {

                $slot['image'] = [

                    'id' => $slot['image_id'],

                    'url' => wp_get_attachment_image_url($slot['image_id'], 'full'),

                ];

            }
        }
        unset($slot);


        // Nếu sau này bạn có thêm meta _hn_fixed_slots_back thì xử lý tương tự:
        $slots_back_raw = get_post_meta($vid, '_hn_fixed_slots_back', true);
        $slots_back = maybe_unserialize($slots_back_raw);
        if (!is_array($slots_back)) {

            $slots_back = [];
        }



        foreach ($slots_back as &$slot) {

            $slot['slot_id'] = $slot['slot_id'] ?? '';

            $slot['slot_button'] = $slot['slot_button'] ?? '';

            $slot['x_pos'] = isset($slot['x_pos']) ? floatval($slot['x_pos']) : 0;

            $slot['y_pos'] = isset($slot['y_pos']) ? floatval($slot['y_pos']) : 0;

            $slot['max_size'] = isset($slot['max_size']) ? floatval($slot['max_size']) : 0;

            $slot['angle'] = isset($slot['angle']) ? floatval($slot['angle']) : 0;

            $slot['max_char'] = $slot['max_char'] ?? '';

            $slot['text_content'] = $slot['text_content'] ?? '';

            $slot['image_id'] = isset($slot['image_id']) ? intval($slot['image_id']) : 0;

            $slot['is_fixed'] = (isset($slot['is_fixed']) && $slot['is_fixed'] === 'no') ? false : true;



            if ($slot['slot_button'] === 'image' && !empty($slot['image_id'])) {

                $slot['image'] = [

                    'id' => $slot['image_id'],

                    'url' => wp_get_attachment_image_url($slot['image_id'], 'full'),

                ];

            }

        }

        unset($slot);





        // --- LOGIC FREE / PRO ---

        if (!hn_is_pro()) {

            $slots_front = [];

            $slots_back = [];

            // Bản Free không có mặt sau

            $back_url = '';

        }

        // ------------------------



        $graphics_meta = get_post_meta($vid, '_hn_variation_graphics', true);
        $graphics_ids = !empty($graphics_meta) ? explode(',', $graphics_meta) : [];
        $graphics_list = [];
        foreach ($graphics_ids as $gid) {
            $gurl = wp_get_attachment_image_url($gid, 'full');
            if ($gurl) {
                $graphics_list[] = [
                    'id' => intval($gid),
                    'full' => $gurl,
                    'title' => get_the_title($gid) ?: 'Graphic'
                ];
            }
        }

        $var_extra_cfg = hn_get_extra_icon_config($product_id, $vid);

        // Cấu trúc mới của variation_map

        $variation_map[$key] = [

            'id' => $vid,

            'image_url' => $base_img, // Ảnh variation dùng cho Bước 2

            'bg_front' => $front_url, // Ảnh nền mặt trước cho canvas

            'bg_back' => $back_url, // Ảnh nền mặt sau (sẵn để dùng sau này)

            'bg_patch' => $patch_url, // Ảnh nền miếng thêu rời

            'price_html' => $variation['price_html'],

            'price' => $pvar ? floatval($pvar->get_price()) : 0,

            'extra_icon_free_limit' => $var_extra_cfg['free_limit'],

            'extra_icon_price' => $var_extra_cfg['enabled'] ? $var_extra_cfg['price'] : 0,

            'attributes' => $attributes_info, // Lưu tất cả thuộc tính động

            'slots_front' => $slots_front,

            'slots_back' => $slots_back,

            'fixed_text_color' => ($design_style === 'patch') ? (get_post_meta($vid, '_hn_fixed_text_color', true) ?: '') : '',

            'patch_bg_color' => get_post_meta($vid, '_hn_patch_bg_color', true) ?: '',

            'graphics' => $graphics_list,

            'is_in_stock' => isset($variation['is_in_stock']) ? $variation['is_in_stock'] : ($pvar ? $pvar->is_in_stock() : true),

        ];



        foreach ($variation_map as $v) {

            // Nếu bg_back khác bg_front (và có tồn tại) thì coi là sản phẩm 2 mặt thật sự

            if (!empty($v['bg_back']) && $v['bg_back'] !== $v['bg_front']) {

                $has_two_sides = true;

                break;

            }

        }

    }

    // Kiểm tra xem có ít nhất một biến thể hợp lệ (có ảnh nền thiết kế)
    $has_valid_variation = false;
    foreach ($variation_map as $v) {
        if (!empty($v['bg_front']) || !empty($v['bg_patch']) || !empty($v['image_url'])) {
            $has_valid_variation = true;
            break;
        }
    }

    if ($product->is_type('variable') && !$has_valid_variation) {
        return '<div class="hn-wizard-error" style="padding: 20px; background: #fff3cd; border-left: 4px solid #ffc107; color: #856404; margin: 20px 0; border-radius: 4px;">
            <strong>⚠️ Cấu hình sản phẩm chưa hoàn tất:</strong> Sản phẩm biến thể này chưa được cấu hình ảnh nền thiết kế (mặt trước/mặt sau/miếng thêu) cho bất kỳ biến thể nào. Vui lòng vào trang quản trị WooCommerce chỉnh sửa biến thể để thiết lập.
        </div>';
    }

    // MỚI: Lấy thông tin (Tên) của các thuộc tính để pass cho JS

    $js_attributes_list = [];

    foreach ($attribute_slugs as $tax_slug) {

        $js_attributes_list[] = [

            'slug' => $tax_slug, // 'pa_color'

            'name' => wc_attribute_label($tax_slug) // 'Màu'

        ];

    }

    // ========= CẤU HÌNH DYNAMIC =========

    $icon_folder_id = get_option('hn_icon_folder_id', 0);
    if (!$icon_folder_id) {
        $icon_folder_id = hn_get_filebird_folder_id_by_name('Icon', 0); // Try root
        if (!$icon_folder_id) {
            $icon_folder_id = hn_get_filebird_folder_id_by_name('Icon', null); // Try anywhere
        }
    }

    $icon_attr_slug = get_option('hn_icon_attribute_slug', 'icon');
    if (empty($icon_attr_slug)) {
        $icon_attr_slug = 'icon';
    }

    $icon_tax = 'pa_' . $icon_attr_slug;



    // ========= MỚI: Lấy danh sách icon THEO THUỘC TÍNH SẢN PHẨM =========

    $icon_urls = hn_get_product_icons_from_attribute(

        $product->get_id(), // Lấy icon của sản phẩm hiện tại

        $icon_folder_id, // ID của folder FileBird (Dynamic)

        intval($atts['icon_limit']), // Tôn trọng giới hạn từ shortcode

        $icon_attr_slug // Slug của thuộc tính (không có "pa_")

    );

    // Map icon URLs to their trusted titles for front-end validation
    $icon_map = [];
    if (!empty($icon_urls)) {
        foreach ($icon_urls as $ico) {
            if (!empty($ico['full'])) {
                $icon_map[$ico['full']] = $ico['title'];
                // Clean scheme (protocol relative) to avoid protocol mismatch
                $clean_url = preg_replace('/^https?:/', '', $ico['full']);
                $icon_map[$clean_url] = $ico['title'];
            }
        }
    }



    // ========= MỚI: LẤY ẢNH FONT (FileBird folder ID dynamic) ========= 
    $font_imgs = []; // slug => url 
    $font_folder_id = hn_get_filebird_folder_id_by_name('Font Images', 0);
    if (!$font_folder_id)
        $font_folder_id = hn_get_filebird_folder_id_by_name('Font Images', null);

    if ($font_folder_id) {
        // Lấy danh sách ID ảnh trong folder
        $font_ids = $wpdb->get_col($wpdb->prepare("SELECT attachment_id FROM {$wpdb->prefix}fbv_attachment_folder WHERE folder_id = %d", $font_folder_id));

        if (!empty($font_ids)) {
            $q = new WP_Query([
                'post_type' => 'attachment',
                'post_status' => 'inherit',
                'posts_per_page' => -1,
                'post__in' => $font_ids,
                'orderby' => 'post__in'
            ]);
            if ($q->have_posts()) {
                foreach ($q->posts as $att) {
                    $slug = sanitize_title($att->post_name);
                    $url = wp_get_attachment_image_url($att->ID, 'full');
                    if ($url)
                        $font_imgs[$slug] = $url;
                }
            }
            wp_reset_postdata();
        }
    }

    // ========= COLOR TEXT IMAGES (FileBird folder ID dynamic) ========= 
    $color_text_imgs = []; // slug => ['url'=>..., 'hex'=>...] 
    $ct_folder_id = hn_get_filebird_folder_id_by_name('Color Text Images', 0);
    if (!$ct_folder_id)
        $ct_folder_id = hn_get_filebird_folder_id_by_name('Color Text Images', null);

    if ($ct_folder_id) {
        // Lấy danh sách ID ảnh trong folder
        $ct_ids = $wpdb->get_col($wpdb->prepare("SELECT attachment_id FROM {$wpdb->prefix}fbv_attachment_folder WHERE folder_id = %d", $ct_folder_id));

        if (!empty($ct_ids)) {
            $q = new WP_Query([
                'post_type' => 'attachment',
                'post_status' => 'inherit',
                'posts_per_page' => -1,
                'post__in' => $ct_ids,
                'orderby' => 'post__in'
            ]);
            if ($q->have_posts()) {
                foreach ($q->posts as $att) {
                    $slug = sanitize_title($att->post_name);
                    $url = wp_get_attachment_image_url($att->ID, 'full');
                    if (!$url)
                        continue;

                    $color_text_imgs[$slug] = [
                        'url' => $url,
                        'id' => $att->ID
                    ];
                }
            }
            wp_reset_postdata();
        }
    }


    // Bảng màu text fallback (chỉ dùng khi không có mã màu trong term meta)

    // Có thể override bằng filter để thương mại hoá, tái sử dụng trên nhiều site

    $COLOR_TEXT_HEX_MAP = apply_filters('hn_color_text_hex_map', [], $product);



    // Ảnh fallback minh hoạ màu – nên để trống hoặc cấu hình lại qua filter cho từng site

    $COLOR_TEXT_IMG_FALLBACK_DEFAULT = [

        // ví dụ: slug => URL ảnh minh hoạ 

        // 'xanh-baby' => 'https://example.com/path/to/xanh-baby.png',

    ];

    $COLOR_TEXT_IMG_FALLBACK = apply_filters('hn_color_text_img_fallback', $COLOR_TEXT_IMG_FALLBACK_DEFAULT, $product);

    // ========= COLOR TEXT PALETTE (theo attribute của sản phẩm) ========= 

    $color_text_palette = []; // [{name, slug, hex, url}] 

    $prod_attrs = $product->get_attributes();

    if (isset($prod_attrs['pa_color-text']) && $prod_attrs['pa_color-text']->is_taxonomy()) {

        $ct_term_ids = array_map(

            'intval',

            (array)$prod_attrs['pa_color-text']->get_options());

        if (!empty($ct_term_ids)) {

            $terms_ct = get_terms([

                'taxonomy' => 'pa_color-text',

                'hide_empty' => false,

                'include' => $ct_term_ids,

            ]);

            if (is_wp_error($terms_ct) || empty($terms_ct)) {
                // GLOBAL FALLBACK: Nếu sản phẩm không có color-text riêng, lấy tất cả terms
                $terms_ct = get_terms([
                    'taxonomy' => 'pa_color-text',
                    'hide_empty' => false,
                ]);
            }

            if (!is_wp_error($terms_ct) && $terms_ct) {
                foreach ($terms_ct as $t) {

                    $slug = $t->slug;

                    $term_id = $t->term_id;



                    // Lấy màu hex từ term meta (bắt buộc phải nhập trong admin)

                    $term_hex = get_term_meta($term_id, 'pa_color_text_hex', true);



                    // Validate và format mã màu

                    if (!empty($term_hex)) {

                        // Loại bỏ khoảng trắng và đảm bảo có dấu #

                        $term_hex = trim($term_hex);

                        if (preg_match('/^#?[0-9a-fA-F]{3,6}$/', $term_hex)) {

                            $term_hex = strpos($term_hex, '#') === 0 ? strtolower($term_hex) : '#' . strtolower($term_hex);

                            // Nếu là 3 ký tự, expand thành 6 ký tự (ví dụ: #f00 -> #ff0000)

                            if (strlen($term_hex) === 4) {

                                $hex_code = substr($term_hex, 1);

                                $term_hex = '#' . $hex_code[0] . $hex_code[0] . $hex_code[1] . $hex_code[1] . $hex_code[2] . $hex_code[2];

                            }

                        }
                        else {

                            $term_hex = null; // Invalid format

                        }

                    }



                    // Ưu tiên: 1) Term meta, 2) Bảng màu fallback (nếu có), 3) Mặc định trắng

                    $hex = $term_hex ?? ($COLOR_TEXT_HEX_MAP[$slug] ?? null) ?? '#ffffff';



                    // URL ảnh: ưu tiên ảnh trong folder, nếu không có thì dùng fallback thủ công

                    $url = $color_text_imgs[$slug]['url'] ?? ($COLOR_TEXT_IMG_FALLBACK[$slug] ?? null);



                    $color_text_palette[] = [

                        'name' => $t->name,

                        'slug' => $slug,

                        'hex' => $hex,

                        'url' => $url,

                    ];

                }

            }

        }

    }

    $ajax_url = admin_url('admin-ajax.php');

    $nonce = wp_create_nonce('hn_upload_canvas');

    // ===== FONT BOOTSTRAP (rút gọn từ mira_font_bootstrap) =====

    $norm = function ($s) {

            $s = remove_accents($s);

            $s = strtolower($s);

            $s = preg_replace('~[^a-z0-9\-]+~', '-', $s);

            return trim($s, '-');

        }
            ;



        // =================== THAY ĐỔI BẮT ĐẦU TỪ ĐÂY ===================
    


        // MỚI: Khai báo danh sách các font hệ thống không cần file.
    
        // key là slug của thuộc tính, value là giá trị font-family trong CSS.
    
        $system_fonts_base = [

            'times-new-roman' => '"Times New Roman", Times, serif',

            'arial' => 'Arial, Helvetica, sans-serif',

            'georgia' => 'Georgia, serif',

            'verdana' => 'Verdana, Geneva, sans-serif',

            'courier-new' => '"Courier New", Courier, monospace',

        ];



        // Bổ sung thêm font system từ admin (option hn_custom_system_fonts)
    
        $custom_fonts_raw = get_option('hn_custom_system_fonts', '');

        if (is_string($custom_fonts_raw) && $custom_fonts_raw !== '') {

            $lines = preg_split('~\r\n|\r|\n~', $custom_fonts_raw);

            foreach ($lines as $line) {

                $line = trim($line);

                if ($line === '' || strpos($line, '=') === false) {

                    continue;

                }

                list($slug, $family) = array_map('trim', explode('=', $line, 2));

                if ($slug !== '' && $family !== '') {

                    $slug = sanitize_title($slug);

                    $system_fonts_base[$slug] = $family;

                }

            }

        }



        // Cho phép override thêm bằng filter để từng website định nghĩa bộ font riêng bằng code nếu muốn
    
        $system_fonts = apply_filters('hn_system_fonts', $system_fonts_base);



        // =================== THAY ĐỔI KẾT THÚC TẠI ĐÂY =====================
    


        $prio = ['woff2', 'woff', 'otf', 'ttf'];
        $dir_fonts = rtrim($atts['font_dir'], '/');
        $url_fonts = rtrim($atts['font_url'], '/');

        // MỚI: Luôn lấy files từ thư mục upload làm ưu tiên, sau đó tới thư mục plugin
        $files_upload = is_dir(HN_WIZARD_FONT_DIR) ? glob(HN_WIZARD_FONT_DIR . '/*.{woff2,woff,otf,ttf,WOFF2,WOFF,OTF,TTF}', GLOB_BRACE) : [];
        $files_legacy = is_dir($dir_fonts) ? glob($dir_fonts . '/*.{woff2,woff,otf,ttf,WOFF2,WOFF,OTF,TTF}', GLOB_BRACE) : [];

        // Gộp và map url cho chuẩn
        $all_font_files = [];
        foreach ($files_upload as $f) {
            $all_font_files[basename($f)] = [
                'path' => $f,
                'url' => HN_WIZARD_FONT_URL . '/' . rawurlencode(basename($f))
            ];
        }
        foreach ($files_legacy as $f) {
            if (!isset($all_font_files[basename($f)])) {
                $all_font_files[basename($f)] = [
                    'path' => $f,
                    'url' => $url_fonts . '/' . rawurlencode(basename($f))
                ];
            }
        }

        $terms_font = [];

        $attrs = $product->get_attributes();

        if (isset($attrs['pa_font']) && $attrs['pa_font']->is_taxonomy()) {

            // Trả về mảng term_id được gán cho sản phẩm ở tab Attributes
    
            $font_term_ids = array_map(

                'intval',

                (array)$attrs['pa_font']->get_options());

            if (!empty($font_term_ids)) {
                $terms_font = get_terms([
                    'taxonomy' => 'pa_font',
                    'hide_empty' => false,
                    'include' => $font_term_ids,
                ]);
                if (is_wp_error($terms_font))
                    $terms_font = [];
            }
        }

        if (empty($terms_font)) {
            // GLOBAL FALLBACK: Nếu sản phẩm không có font riêng, lấy tất cả font từ taxonomy
            $all_font_terms = get_terms([
                'taxonomy' => 'pa_font',
                'hide_empty' => false,
            ]);
            if (!is_wp_error($all_font_terms) && !empty($all_font_terms)) {
                $terms_font = $all_font_terms;
            }
            else {
                // SELF-HEALING: Nếu không có cả term trong taxonomy, tự tạo "virtual terms" từ files
                $virtual_terms = [];
                foreach ($all_font_files as $base => $info) {
                    $filename = pathinfo($info['path'], PATHINFO_FILENAME);
                    $normalized = $norm($filename);
                    // Loại bỏ chỉ số số ở đầu (VD: 1-arial -> arial) giống logic khớp file bên dưới
                    $slug = preg_replace('~^[0-9]+-~', '', $normalized);

                    if (!isset($virtual_terms[$slug])) {
                        $virtual_terms[$slug] = (object)[
                            'slug' => $slug,
                            'name' => ucwords(str_replace(['-', '_'], ' ', $slug))
                        ];
                    }
                }
                $terms_font = array_values($virtual_terms);
            }
        }


        $by_slug = [];



        // 1) Font mặc định & Upload: duyệt danh sách files gộp
        foreach ($all_font_files as $base => $info) {
            $path = $info['path'];
            $url = $info['url'];
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (!in_array($ext, $prio, true))
                continue;

            $filename = pathinfo($path, PATHINFO_FILENAME);
            $normalized = $norm($filename);
            $normalized_no_index = preg_replace('~^[0-9]+-~', '', $normalized);

            foreach ($terms_font as $t) {
                $slug = $t->slug;
                if ($normalized_no_index === $slug || strpos($normalized_no_index, $slug) !== false) {
                    $by_slug[$slug] = $by_slug[$slug] ?? [];
                    $by_slug[$slug][$ext] = $url;
                }
            }
        }



        // 2) Font upload từ admin: map slug pa_font => attachment id (option hn_font_files)
    
        $uploaded_map = get_option('hn_font_files', []);

        if (is_array($uploaded_map) && !empty($uploaded_map)) {

            foreach ($uploaded_map as $slug => $attachment_id) {

                $slug = sanitize_title($slug);

                $attachment_id = absint($attachment_id);

                if (!$slug || !$attachment_id)
                    continue;



                $file_path = get_attached_file($attachment_id);

                $file_url = wp_get_attachment_url($attachment_id);

                if (!$file_path || !$file_url)
                    continue;



                $ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));

                if (!in_array($ext, $prio, true))
                    continue;



                // Nếu trùng slug với font trong thư mục, file upload sẽ ghi đè cho đúng extension đó
    
                if (!isset($by_slug[$slug])) {

                    $by_slug[$slug] = [];

                }

                $by_slug[$slug][$ext] = $file_url;

            }

        }

        // Sinh CSS @font-face (Logic này không đổi, nó sẽ tự bỏ qua font hệ thống)
    
        $fontface_css = [];

        foreach ($terms_font as $t) {

            $slug = $t->slug;

            if (empty($by_slug[$slug]))
                continue;

            $srcs = [];

            foreach ($prio as $ext) {

                if (!empty($by_slug[$slug][$ext])) {

                    $fmt = ($ext === 'ttf' ? 'truetype' : ($ext === 'otf' ? 'opentype' : $ext));

                    $srcs[] = "url('" . $by_slug[$slug][$ext] . "') format('{$fmt}')";

                }

            }

            if ($srcs) {

                $fontface_css[] = "@font-face{font-family:'{$slug}';src: " . implode(', ', $srcs) . ";

			font-weight:normal;

			font-style:normal;

			font-display:swap;

			}";

            }

        }



        // =================== THAY ĐỔI BẮT ĐẦU TỪ ĐÂY ===================
    


        $js_font_map = [];

        foreach ($terms_font as $t) {

            $slug = $t->slug;

            // Ưu tiên kiểm tra xem có phải font hệ thống không
    
            if (isset($system_fonts[$slug])) {

                // Nếu là font hệ thống, dùng giá trị CSS đã khai báo
    
                $js_font_map[$slug] = $system_fonts[$slug];

            }

            // Nếu không phải font hệ thống, xử lý như cũ (kiểm tra file)
    
            elseif (!empty($by_slug[$slug])) {

                // Nếu là font tùy chỉnh có file, dùng slug làm font-family
    
                $js_font_map[$slug] = $slug;

            }

        }



        // =================== THAY ĐỔI KẾT THÚC TẠI ĐÂY =====================
    




        // Lấy font mặc định: option ĐẦU TIÊN của sản phẩm (thuộc tính pa_font)
    
        $default_font_slug = '';

        if ($product) {

            $attrs = $product->get_attributes();

            if (isset($attrs['pa_font']) && $attrs['pa_font']->is_taxonomy()) {

                // trả về mảng term_id — lấy phần tử đầu
    
                $opts = $attrs['pa_font']->get_options();

                if (!empty($opts)) {

                    $first = array_values($opts)[0];

                    $term = is_numeric($first) ? get_term((int)$first, 'pa_font') : get_term_by('slug', $first, 'pa_font');

                    if ($term && !is_wp_error($term))

                        $default_font_slug = $term->slug;

                }

            }

        }

        $has_vanilla_color = false;

        if (isset($attrs['pa_color']) && $attrs['pa_color']->is_taxonomy()) {

            $color_term_ids = (array)$attrs['pa_color']->get_options();

            if (!empty($color_term_ids)) {

                foreach ($color_term_ids as $term_id) {

                    $term = get_term($term_id, 'pa_color');

                    if ($term && !is_wp_error($term) && $term->slug === 'vanilla') {

                        $has_vanilla_color = true;

                        break; // Đã tìm thấy, không cần lặp nữa
    
                    }

                }

            }

        }

        // Lấy adjustRuleText từ SCF hoặc post meta
    
        $adjust_rule_text = hn_get_field('content', $product_id);

        $adjust_rule_text = is_string($adjust_rule_text) ? trim($adjust_rule_text) : '';

        $global_color_map = [];
        $all_color_terms = get_terms([
            'taxonomy' => 'pa_color-text',
            'hide_empty' => false,
        ]);
        if (!is_wp_error($all_color_terms) && !empty($all_color_terms)) {
            foreach ($all_color_terms as $term) {
                $global_color_map[strtolower(trim($term->slug))] = $term->name;
                $hex = get_term_meta($term->term_id, 'pa_color_text_hex', true);
                if (!empty($hex)) {
                    $global_color_map[strtolower(trim($hex))] = $term->name;
                }
            }
        }

        $cart_url = wc_get_cart_url();

        $hn_config = [

            'designStyle' => $design_style,

            'directDesignMode' => ($design_style === 'direct') ? (get_post_meta($product_id, '_hn_direct_design_mode', true) ?: 'free') : 'free',
            'patchX' => floatval(get_post_meta($product_id, '_hn_patch_x', true) ?: 0),
            'patchY' => floatval(get_post_meta($product_id, '_hn_patch_y', true) ?: 0),
            'patchW' => floatval(get_post_meta($product_id, '_hn_patch_w', true) ?: 0),
            'patchH' => floatval(get_post_meta($product_id, '_hn_patch_h', true) ?: 0),
            'patchBorderRadius' => floatval(get_post_meta($product_id, '_hn_patch_border_radius', true) ?: 0),
            'patchRatioLock' => get_post_meta($product_id, '_hn_patch_ratio_lock', true) === 'yes',
            'patchRatioW' => floatval(get_post_meta($product_id, '_hn_patch_ratio_w', true) ?: 550),
            'patchRatioH' => floatval(get_post_meta($product_id, '_hn_patch_ratio_h', true) ?: 300),

            'variationMap' => $variation_map,

            'productAttributes' => $js_attributes_list,

            'productName' => $product->get_name(),

            'ajaxUrl' => $ajax_url,

            'uploadNonce' => $nonce,

            'checkoutUrl' => wc_get_checkout_url(),

            'cartUrl' => $cart_url,

            'variableProductId' => (string)$product_id,



            'fonts' => $js_font_map,

            'defaultFont' => $default_font_slug ?: null,



            'fontThumbs' => $font_imgs,

            'colorTextThumbs' => $color_text_imgs,

            'colorTextPalette' => array_values($color_text_palette),



            'iconsColorable' => $is_colorable_product,

            'hasVanillaColor' => $has_vanilla_color,

            'designMaskUrl' => $design_mask_url,

            'hasTwoSides' => hn_is_pro() ? (bool)$has_two_sides : false,



            'colorTextHexMap' => $COLOR_TEXT_HEX_MAP,

            'colorTextFromPHP' => $color_text_palette,

            'adjustRuleText' => $hn_adjust_rule_text,



            // ========= CẤU HÌNH DYNAMIC CHO JS =========
    
            'genderSlug' => get_option('hn_gender_attr_slug', 'pa_gioi-tinh'),

            'genderModes' => apply_filters('hn_gender_modes_config', [

                ['key' => 'doi', 'label' => 'Đôi nam nữ', 'group' => 'Đôi nam nữ', 'slugs' => ['pa_doi-size-nam', 'pa_doi-size-nu']],

                ['key' => 'nam', 'label' => 'Nam', 'group' => 'Đơn', 'slugs' => ['pa_don-size-nam']],

                ['key' => 'nu', 'label' => 'Nữ', 'group' => 'Đơn', 'slugs' => ['pa_don-size-nu']]

            ]),

            'specialColorSlugs' => apply_filters('hn_special_color_slugs', ['nhu-trang-guong', 'trang']),

            // [NEW] Variation Terms Config for JS
            'variationTermText' => get_option('hn_variation_term_1', 'Text'),
            'variationTermTextIcon' => get_option('hn_variation_term_2', 'Text + Icon'),

            // Giới hạn ký tự text (0/null = không giới hạn)
            'textMaxLength' => $text_max_length > 0 ? $text_max_length : null,

            'globalColorTextMap' => $global_color_map,

            'icons' => $icon_map,

            'extraIconFreeLimit' => (get_post_meta($product_id, '_hn_extra_icon_free_limit', true) === '' || get_post_meta($product_id, '_hn_extra_icon_free_limit', true) === false) ? 2 : absint(get_post_meta($product_id, '_hn_extra_icon_free_limit', true)),

            'extraIconPrice' => (get_post_meta($product_id, '_hn_extra_icon_enable', true) === 'yes') ? ((get_post_meta($product_id, '_hn_extra_icon_price', true) === '' || get_post_meta($product_id, '_hn_extra_icon_price', true) === false) ? 10000 : absint(get_post_meta($product_id, '_hn_extra_icon_price', true))) : 0,

        ];



        // Cho phép các theme/plugin khác tinh chỉnh toàn bộ config JS trước khi đẩy ra frontend
    
        $hn_config = apply_filters('hn_wizard_config', $hn_config, $product);

        wp_enqueue_style(
            'hn-product-wizard-css',
            plugins_url('/assets/css/wizard.css', __FILE__),
            array(),
            time()
        );

        // [FIX] Add Dynamic CSS Variables via wp_add_inline_style
        $primary_rgb = hn_hex2rgb($hn_color_primary);
        $custom_css = "
        :root, .hn-product-wizard, body {
            --primary: {$hn_color_primary} !important;
            --primary-rgb: {$primary_rgb} !important;
            --c-10: {$hn_color_primary} !important;
            --c-20: {$hn_color_primary} !important;
            --accent: {$hn_color_accent} !important;
            --c-05: {$hn_color_accent} !important;
        }
        /* Override gradient button */
        .hn-product-wizard .hn-btn:not(.secondary) {
            background: linear-gradient(-45deg, {$hn_color_primary} 0%, #c4c2c0 50%, {$hn_color_primary} 100%);
        }
        /* FIX CACHE: Force override for Step 1 hover state */
        .step-panel[data-step='1'] .step-buttons .hn-btn:hover {
            background: {$hn_color_primary} !important;
            border-color: {$hn_color_primary} !important;
            color: #fff !important;
        }
        
        /* FORCE INLINE OVERRIDE TO PREVENT GRAPHICS OVERFLOW AND ENABLE HORIZONTAL SCROLL */
        .step-panel[data-step='3'] .hn-card {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
        }
        .step-panel[data-step='3'] .hn-card > * {
            min-width: 0 !important;
            max-width: 100% !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }
        #hn-static-panel-wrap {
            min-width: 0 !important;
            max-width: 100% !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }
        .layout-panel {
            display: grid !important;
            grid-template-columns: minmax(0, 1fr) !important;
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
        }
        .hn-panel-graphics-section {
            max-width: 100% !important;
            width: 100% !important;
            box-sizing: border-box !important;
            justify-self: stretch !important;
        }
        .panel-graphics-grid {
            display: flex !important;
            gap: 12px !important;
            margin-top: 10px !important;
            overflow-x: auto !important;
            overflow-y: hidden !important;
            padding: 4px 4px 8px 4px !important;
            scrollbar-width: thin !important;
            max-width: 100% !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }
        .panel-graphic-item {
            width: 76px !important;
            height: 76px !important;
            flex: 0 0 76px !important;
        }
        @media (max-width: 768px) {
            .panel-graphics-grid {
                gap: 8px !important;
            }
            .panel-graphic-item {
                width: 66px !important;
                height: 66px !important;
                flex: 0 0 66px !important;
            }
        }

        /* STYLING FOR AFFILIATE SHARE LINK NEXT TO PRODUCT TITLE */
        .hn-btn-share-affiliate {
            display: inline-flex !important;
            align-items: center !important;
            color: var(--primary, #452a15) !important;
            font-size: 13px !important;
            font-weight: 600 !important;
            text-decoration: none !important;
            transition: opacity 0.2s ease !important;
            cursor: pointer !important;
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 0 !important;
            opacity: 0.85 !important;
            line-height: 1 !important;
        }
        .hn-btn-share-affiliate:hover {
            opacity: 1 !important;
            text-decoration: underline !important;
            color: var(--primary, #452a15) !important;
        }
    ";

        // [NEW] Append Custom Button CSS from Admin
        $custom_css_btn = get_option('hn_custom_css_btn', '');
        if (!empty($custom_css_btn)) {
            $custom_css .= "\n" . wp_strip_all_tags($custom_css_btn);
        }

        // [NEW] Append Custom Toolbar CSS from Admin
        if (!empty($hn_toolbar_custom_css)) {
            $custom_css .= "\n/* Custom Toolbar CSS */\n" . wp_strip_all_tags($hn_toolbar_custom_css);
        }

        // [NEW] Step 2 Custom Styling (Bg & Selected Option)
        $hn_step2_card_bg = get_option('hn_step2_card_bg', '#c9c6bf');
        $hn_opt_selected_bg = get_option('hn_opt_selected_bg', '#000000');
        $hn_opt_selected_text = get_option('hn_opt_selected_text', '#ffffff');
        $hn_opt_bg = get_option('hn_opt_bg', '#ffffff');
        $hn_opt_text = get_option('hn_opt_text', '#000000');

        $custom_css .= "
        /* Step 2 Right Card Background */
        .step-panel[data-step='2'] .hn-two-col >div:last-child .hn-card {
            background: {$hn_step2_card_bg} !important;
            padding: 14px !important;
        }
        /* Base Option Style (Unselected) */
        .hn-product-wizard .opt {
            background: {$hn_opt_bg} !important;
            color: {$hn_opt_text} !important;
            border-color: {$hn_opt_text} !important;
        }
        /* Selected Option Style */
        .opt.selected {
            background: {$hn_opt_selected_bg} !important;
            border-color: transparent !important;
            color: {$hn_opt_selected_text} !important;
        }
        /* Disabled Option Style */
        .opt.hn-disabled {
            opacity: 0.3 !important;
            position: relative;
            pointer-events: none !important;
        }
    ";

        wp_add_inline_style('hn-product-wizard-css', $custom_css);

        // Shim upload (giới hạn kích thước ảnh xuất, timeout + retry) - nạp trước JS chính
        // Shim upload (giới hạn kích thước ảnh xuất, timeout + retry) - JS tĩnh, nhúng inline, không chứa dữ liệu người dùng
        wp_register_script('hn-upload-shim', false, array(), '1.0.0', true);
        wp_enqueue_script('hn-upload-shim');
        wp_add_inline_script('hn-upload-shim', <<<'HN_SHIM_JS'
/**
 * Mira – Upload shim (phải nạp TRƯỚC miraJS.obf.js)
 *
 * Sửa lỗi "Có lỗi khi upload canvas: Load failed" trên một số thiết bị (iPhone/Safari, mạng di động):
 *  1. Canvas xuất ảnh = kích thước * devicePixelRatio * scale * 2  -> iPhone (dpr 3) ra PNG rất lớn (nhiều MB),
 *     upload dễ bị ngắt. Ta giới hạn cạnh dài tối đa của ảnh xuất ra trong toBlob().
 *  2. fetch upload không có timeout/retry -> thêm timeout + tự thử lại khi lỗi mạng (TypeError "Load failed").
 *  3. Ép URL admin-ajax về cùng origin với trang (tránh www / non-www gây CORS -> "Load failed").
 */
(function () {
    'use strict';

    var MAX_SIDE = 2000;          // px, cạnh dài tối đa của ảnh upload
    var MAX_PIXELS = 4000000;     // ~4MP
    var MAX_BYTES = 900 * 1024;   // dung lượng mục tiêu của ảnh upload
    var MIN_SIDE = 900;
    var TIMEOUTS = [10000, 15000, 25000]; // timeout tăng dần theo lần thử (kết nối treo thì hủy sớm, mở kết nối mới)
    var MAX_RETRY = 2;            // tổng 3 lần thử

    // ---- 1. toBlob: thu nhỏ ảnh, tối đa 3 lần mã hóa PNG ----
    var origToBlob = HTMLCanvasElement.prototype.toBlob;
    if (origToBlob) {
        HTMLCanvasElement.prototype.toBlob = function (cb, type, quality) {
            var src = this, w = src.width, h = src.height, tries = 0;
            if (!(w > 0 && h > 0)) { return origToBlob.call(src, cb, type, quality); }
            var ratio = Math.min(1, MAX_SIDE / Math.max(w, h), Math.sqrt(MAX_PIXELS / (w * h)));

            function render(r, done) {
                if (r >= 1) { return origToBlob.call(src, done, type, quality); }
                var c = document.createElement('canvas');
                c.width = Math.max(1, Math.round(w * r));
                c.height = Math.max(1, Math.round(h * r));
                var ctx = c.getContext('2d');
                ctx.imageSmoothingEnabled = true;
                try { ctx.imageSmoothingQuality = 'high'; } catch (e) { }
                ctx.drawImage(src, 0, 0, c.width, c.height);
                origToBlob.call(c, done, type, quality);
            }

            function step(r) {
                tries++;
                try {
                    render(r, function (blob) {
                        if (!blob) { return origToBlob.call(src, cb, type, quality); }
                        if (blob.size > MAX_BYTES && tries < 3) {
                            // dung lượng PNG xấp xỉ tỉ lệ với số pixel -> ước lượng bước nhảy
                            var nr = r * Math.sqrt(MAX_BYTES / blob.size) * 0.92;
                            if (Math.max(w, h) * nr >= MIN_SIDE) { return step(nr); }
                        }
                        cb(blob);
                    });
                } catch (err) {
                    origToBlob.call(src, cb, type, quality);
                }
            }
            step(ratio);
        };
    }

    // ---- 2. fetch upload: cùng origin + timeout + retry (gồm cả lỗi đọc response) + tự làm mới nonce ----
    var origFetch = window.fetch;
    if (!origFetch) return;

    function isCanvasUpload(opts) {
        try {
            var b = opts && opts.body;
            if (!(b instanceof FormData)) return false;
            var a = b.get('action');
            return a === 'upload_canvas_image' || a === 'hn_upload_user_image';
        } catch (e) { return false; }
    }

    function sameOrigin(url) {
        try {
            var u = new URL(url, location.href);
            if (u.origin !== location.origin) { return location.origin + u.pathname + u.search; }
        } catch (e) { }
        return url;
    }

    function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

    // Thu nhỏ ảnh trong FormData còn ~55% mỗi cạnh (lần thử cuối)
    function shrinkBody(fd) {
        return new Promise(function (resolve) {
            try {
                var file = fd.get('canvas_image');
                if (!file || !file.size) { return resolve(fd); }
                var img = new Image();
                var objUrl = URL.createObjectURL(file);
                img.onload = function () {
                    try {
                        var r = 0.55;
                        var c = document.createElement('canvas');
                        c.width = Math.max(1, Math.round(img.width * r));
                        c.height = Math.max(1, Math.round(img.height * r));
                        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                        URL.revokeObjectURL(objUrl);
                        origToBlob.call(c, function (blob) {
                            if (!blob) { return resolve(fd); }
                            var nf = new FormData();
                            fd.forEach(function (v, k) {
                                if (k === 'canvas_image') { nf.append(k, blob, file.name || 'design.png'); }
                                else { nf.append(k, v); }
                            });
                            resolve(nf);
                        }, 'image/png');
                    } catch (e) { resolve(fd); }
                };
                img.onerror = function () { URL.revokeObjectURL(objUrl); resolve(fd); };
                img.src = objUrl;
            } catch (e) { resolve(fd); }
        });
    }

    function describe(err, n, body, t0) {
        try {
            var f = body && body.get && body.get('canvas_image');
            var kb = f && f.size ? Math.round(f.size / 1024) + 'KB' : '?';
            err.message = (err.message || 'Lỗi mạng') + ' [' + kb + ', ' + (n + 1) + ' lần thử, ' +
                Math.round((Date.now() - t0) / 1000) + 's, ' + (navigator.onLine ? 'online' : 'offline') + ']';
        } catch (e) { }
        return err;
    }

    // Gửi báo cáo lỗi (nhỏ, một lần) về server để tìm nguyên nhân từ máy khách
    function reportFailure(err, n, body, t0, url, lastResp, evt) {
        try {
            if (!navigator.sendBeacon) return;
            var f = body && body.get && body.get('canvas_image');
            var ua = navigator.userAgent || '';
            var c = navigator.connection || {};
            var d = {
                ua: ua.substring(0, 200),
                inapp: /FBAN|FBAV|Instagram|Zalo|Line\/|MicroMessenger|TikTok|; wv\)/i.test(ua) ? 'yes' : 'no',
                net: (c.effectiveType || '?') + '/' + (c.downlink || '?') + 'Mbps' + (c.saveData ? '/saveData' : ''),
                kb: f && f.size ? Math.round(f.size / 1024) : '?',
                tries: n + 1,
                secs: Math.round((Date.now() - t0) / 1000),
                online: navigator.onLine ? 'online' : 'offline',
                msg: String(err && err.message || '').substring(0, 200),
                dpr: window.devicePixelRatio || 1,
                screen: screen.width + 'x' + screen.height,
                mem: navigator.deviceMemory || '?',
                path: location.pathname,
                resp: String(lastResp || '').substring(0, 300),
                event: evt || 'client_fail'
            };
            var fd = new FormData();
            fd.append('action', 'hn_log_upload_error');
            fd.append('_wpnonce', body.get('_wpnonce') || '');
            fd.append('data', JSON.stringify(d));
            navigator.sendBeacon(url, fd);
        } catch (e) { }
    }

    // Thông báo thân thiện thay cho "Có lỗi khi upload canvas: Load failed ..."
    var origAlert = window.alert;
    window.alert = function (msg) {
        try {
            if (typeof msg === 'string' && msg.indexOf('Có lỗi khi upload canvas') === 0) {
                var detail = (msg.match(/\[[^\]]*\]\s*$/) || [''])[0];
                return origAlert.call(window,
                    'Kết nối mạng không ổn định nên chưa lưu được thiết kế. ' +
                    'Vui lòng kiểm tra mạng rồi bấm "Hoàn tất thiết kế" lại (thiết kế của bạn vẫn được giữ nguyên).' +
                    (detail ? '\n\n' + detail : ''));
            }
        } catch (e) { }
        return origAlert.apply(window, arguments);
    };

    window.fetch = function (input, opts) {
        if (typeof input !== 'string' || !isCanvasUpload(opts)) {
            return origFetch.apply(this, arguments);
        }
        var url = sameOrigin(input);
        var self = this;
        var t0 = Date.now();
        var nonceRefreshed = false;
        var lastResp = '';

        // Mã yêu cầu duy nhất: giữ nguyên qua các lần retry để server không tạo ảnh trùng
        try {
            if (!opts.body.get('request_id')) {
                var rid = (window.crypto && crypto.randomUUID) ? crypto.randomUUID()
                    : (Date.now().toString(36) + Math.random().toString(36).slice(2, 12));
                opts.body.set('request_id', rid);
            }
        } catch (e) { }

        function attempt(n, body) {
            var ctrl = ('AbortController' in window) ? new AbortController() : null;
            var timer = ctrl ? setTimeout(function () { ctrl.abort(); }, TIMEOUTS[Math.min(n, TIMEOUTS.length - 1)]) : null;
            var o = Object.assign({}, opts, { credentials: 'same-origin', body: body });
            if (ctrl) o.signal = ctrl.signal;

            function retry(err) {
                if (n < MAX_RETRY) {
                    // Ghi lại cả lần thử thất bại (kể cả khi lần sau thành công)
                    reportFailure(err, n, body, t0, url, lastResp, 'attempt_fail');
                    // Lần thử cuối: gửi bản ảnh thu nhỏ
                    var next = (n + 1 === MAX_RETRY) ? shrinkBody(body) : Promise.resolve(body);
                    return wait(800 * (n + 1)).then(function () { return next; })
                        .then(function (b) { return attempt(n + 1, b); });
                }
                var fin = describe(err, n, body, t0);
                try { fin.__hnFinal = true; } catch (e) { }
                reportFailure(fin, n, body, t0, url, lastResp);
                throw fin;
            }

            // Đọc cả body trong cùng một lần thử để lỗi đọc response cũng được retry
            return origFetch.call(self, url, o).then(function (res) {
                return res.text().then(function (text) {
                    lastResp = 'HTTP ' + res.status + ' ' + String(text).replace(/\s+/g, ' ').substring(0, 300);
                    if (timer) clearTimeout(timer);
                    if (res.status >= 502 && res.status <= 504) {
                        return retry(new Error('HTTP ' + res.status));
                    }
                    // Nonce hết hạn (tab mở lâu): server trả nonce mới, tự gửi lại 1 lần
                    if (!nonceRefreshed) {
                        try {
                            var j = JSON.parse(text);
                            if (j && j.code === 'bad_nonce' && j.nonce) {
                                nonceRefreshed = true;
                                body.set('_wpnonce', j.nonce);
                                return attempt(n, body);
                            }
                        } catch (e) { }
                    }
                    return new Response(text, { status: res.status, statusText: res.statusText, headers: res.headers });
                });
            }, function (err) {
                if (timer) clearTimeout(timer);
                lastResp = 'Không nhận được response: ' + (err && err.message ? err.message : err);
                return retry(err);
            }).catch(function (err) {
                // lỗi đọc body (res.text) -> retry
                if (timer) clearTimeout(timer);
                if (err && err.__hnFinal) { throw err; }
                return retry(err);
            });
        }
        return attempt(0, opts.body);
    };
})();
HN_SHIM_JS
        );

        // Enqueue JS
        wp_enqueue_script(
            'hn-product-wizard',
            plugins_url('/assets/js/miraJS.obf.js', __FILE__),
            array('jquery', 'hn-upload-shim'),
            time(),
            true
        );

        // Inject Pro status for JS obfuscation
        wp_localize_script('hn-product-wizard', 'HN_Wizard_Config', array(
            'is_pro' => hn_is_pro() ? 'yes' : 'no',
            'license_key' => get_option('hn_wizard_license_key', '') // Pass key for JS check
        ));



        wp_localize_script('hn-product-wizard', 'HN_WIZARD', $hn_config);

        // Tự động tính toán đường dẫn chia sẻ Affiliate thông qua SliceWP
        $affiliate_share_url = '';
        if ( function_exists( 'slicewp_get_setting' ) ) {
            $page_id = absint( slicewp_get_setting( 'page_affiliate_account', 0 ) );
            $aff_account_url = $page_id ? get_permalink( $page_id ) : site_url( '/affiliate-account/' );
            
            if ( is_user_logged_in() ) {
                $current_user_id = get_current_user_id();
                if ( function_exists( 'slicewp_is_user_affiliate' ) && slicewp_is_user_affiliate( $current_user_id ) ) {
                    // Đã đăng nhập và là affiliate -> Link trực tiếp đến tab tạo link kèm tham số tự sinh
                    $product_url = get_permalink($product_id);
                    $affiliate_share_url = add_query_arg( array(
                        'affiliate-account-tab' => 'affiliate_links',
                        'slicewp_url' => urlencode( $product_url )
                    ), $aff_account_url );
                } else {
                    // Đã đăng nhập nhưng chưa phải affiliate -> Chuyển qua trang đăng ký/dashboard
                    $affiliate_share_url = $aff_account_url;
                }
            } else {
                // Chưa đăng nhập -> Chuyển qua trang đăng nhập/đăng ký affiliate
                $affiliate_share_url = $aff_account_url;
            }
        }

        ob_start();
    ?>

<?php if (!empty($fontface_css)): ?>
<style id="mira-fontfaces"><?php echo implode("\n", $fontface_css); ?></style>
<?php
        endif; ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>




<div class="hn-product-wizard custom-product-tabs">

	<div class="hn-header">

		<div>

			<div class="hn-title">Thiết kế & Mua hàng <?php echo esc_html($product_name); ?></div>

		</div>

	</div>



	<?php

        // Tạo label động cho bước 2: "Chọn Màu & Size"
    
        $step2_label = 'Chọn biến thể';
        if (!empty($js_attributes_list)) {
            $attr_names = array_column($js_attributes_list, 'name');
            // Nối các tên bằng " & "
            $step2_label = 'Chọn ' . implode(' & ', $attr_names);
        }
    ?>

	<div class="hn-steps">
		<div class="hn-step active" data-step="1"><div class="dot">1</div><div class="label">Thông tin SP</div></div>
		<div class="hn-step" data-step="2"><div class="dot">2</div><div class="label"><?php echo esc_html($step2_label); ?></div></div>
		<div class="hn-step" data-step="3"><div class="dot">3</div><div class="label">Thiết kế</div></div>
		<div class="hn-step" data-step="4"><div class="dot">4</div><div class="label">Mua hàng</div></div>
	</div>



	<div class="hn-progress"><div class="bar" id="hn-progress-bar"></div></div>



	<div class="step-panel active" data-step="1">

		<div class="hn-two-col">

			<div class="hn-card">

				<?php if (!empty($gallery_urls)): ?>

				<div id="product-gallery-slider" style="position: relative;">

					<div style="--swiper-navigation-color: var(--primary);" class="swiper main-product-slider">

						<div class="swiper-wrapper">

							<?php foreach ($gallery_urls as $url): ?>

								<div class="swiper-slide">

									<img src="<?php echo esc_url($url); ?>" alt="<?php echo esc_attr($product_name); ?>">

								</div>

							<?php
            endforeach; ?>

						</div>

						<div class="swiper-button-next"></div>

						<div class="swiper-button-prev"></div>

						<div class="swiper-pagination"></div>

					</div>

				</div>

				<?php
        else: ?>

				<div class="hn-empty">Sản phẩm này chưa có hình ảnh.</div>

				<?php
        endif; ?>

			</div>

			<div class="hn-card">

				<div class="product-info">
					<div class="product-title-wrap" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; flex-wrap: wrap; gap: 8px;">
						<h3 style="margin: 0;"><?php echo esc_html($product_name); ?></h3>
						<?php if (!empty($affiliate_share_url)): ?>
							<a href="<?php echo esc_url($affiliate_share_url); ?>" class="hn-btn-share-affiliate" target="_blank" title="Chia sẻ sản phẩm để kiếm tiền">
								<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" style="display:inline-block; margin-right: 4px; vertical-align: middle;">
									<path stroke-linecap="round" stroke-linejoin="round" d="M8.684 10.742l5.632-2.816m0 8.148l-5.632-2.816M19 12a3 3 0 11-6 0 3 3 0 016 0zM7 6a3 3 0 11-6 0 3 3 0 016 0zm0 12a3 3 0 11-6 0 3 3 0 016 0z" />
								</svg>
								<span style="vertical-align: middle;">Chia sẻ sản phẩm</span>
							</a>
						<?php endif; ?>
					</div>					

					<div class="price">

						<span class="sub">Giá sản phẩm:</span> <?php echo $product_price_html; ?> <span class="sub">(*)</span>

					</div>

					<p class="price-note"><?php echo nl2br(wp_kses_post($hn_note_price)); ?></p>

				</div>



				<div class="step-buttons">

					<button class="hn-btn next-step" data-next="2"><?php echo esc_html($hn_btn_start); ?></button>

				</div>



				<div class="product-full-content">

					<?php

        $content = get_the_content();

        echo apply_filters('the_content', $content);

    ?>

				</div>

			</div>

		</div>

        <?php if (shortcode_exists('hn_wizard_step_1')): ?>

            <div class="hn-custom-shortcode-step-1">

                <?php echo do_shortcode('[hn_wizard_step_1]'); ?>

            </div>

        <?php
        endif; ?>

	</div>



	<div class="step-panel" data-step="2">

		<div class="hn-two-col">

			<div class="hn-card">

				<div class="hn-section-title">Ảnh biến thể</div>



				<div class="hn-side-toggle" id="hn-side-toggle-step2">

					<button type="button" 

							class="hn-side-btn active" 

							data-side="front">Mặt trước</button>

					<button type="button" 

							class="hn-side-btn" 

							data-side="back">Mặt sau</button>

				</div>



				<div class="hn-img-frame">

					<img id="step1-variant-img" class="hn-img" src="" alt="Ảnh sản phẩm biến thể">

				</div>

			</div>

			<div>

				<?php foreach ($js_attributes_list as $index => $attr): ?>

					<div class="hn-card" style="margin-top: 12px;">

						<div class="hn-section-title">

							<?php echo esc_html($attr['name']); ?>

						</div>

						<div 

							class="options-grid" 

							id="options-<?php echo esc_attr($attr['slug']); ?>" 

							data-attribute-slug="<?php echo esc_attr($attr['slug']); ?>">

							<?php // JavaScript sẽ điền các lựa chọn vào đây ?>

						</div>

					</div>

				<?php
        endforeach; ?>

				<div id="step2-price-display">



				</div>

				<div class="step-buttons">

					<button class="hn-btn secondary back-step" data-back="1"><?php echo esc_html($hn_btn_back); ?></button>

					<button class="hn-btn next-step" data-next="3"><?php echo esc_html($hn_btn_next); ?></button>

				</div>

				<div class="hn-help">Mẹo: Có thể đổi màu/size ở Bước 2 nếu muốn.</div>

			</div>

		</div>

        <?php if (shortcode_exists('hn_wizard_step_2')): ?>

            <div class="hn-custom-shortcode-step-2" style="margin-top:10px;">

                <?php echo do_shortcode('[hn_wizard_step_2]'); ?>

            </div>

        <?php
        endif; ?>

	</div>



	<div class="step-panel" data-step="3">
		<div class="hn-two-col">
			<div class="hn-card">
				<div class="hn-section-title">Bước 2: Thiết kế trên canvas</div>
				 <!-- NÚT MẶT TRƯỚC / MẶT SAU Ở STEP 3 -->
				<div class="hn-side-toggle" id="hn-side-toggle-step3">
					<button type="button"
							class="hn-side-btn active"
							data-side="front" style="<?php echo(get_option('hn_btn_step3_front', 'Mặt trước') === '') ? 'display:none!important;' : ''; ?>"><?php echo esc_html(get_option('hn_btn_step3_front', 'Mặt trước')); ?></button>
					<button type="button"
							class="hn-side-btn"
							data-side="back" style="<?php echo(get_option('hn_btn_step3_back', 'Mặt sau') === '') ? 'display:none!important;' : ''; ?>"><?php echo esc_html(get_option('hn_btn_step3_back', 'Mặt sau')); ?></button>
				</div>

				<div id="canvas-wrapper">
					<canvas id="product-canvas"></canvas>
					<div id="hn-adjust-rule"<?php echo empty($hn_adjust_rule_text) ? ' hidden' : ''; ?>><?php echo nl2br(esc_html($hn_adjust_rule_text)); ?></div>
				</div>
			</div>

			<div class="hn-card">
				<div id="fixed-slots-interface" style="margin-top: 15px; padding: 10px; display: none;"></div>
                
                <!-- STATIC PANEL WRAP (INSIDE CARD) -->
                <div id="hn-static-panel-wrap" style="<?php echo($hn_layout_style === 'panel') ? 'display:block;' : 'display:none;'; ?>">

                    <div id="hn-static-design-panel" class="layout-panel">
                        <!-- GRAPHICS SELECTION SECTION (Dành riêng cho Patch Mode khi biến thể có Graphics) -->
                        <div class="panel-section hn-panel-graphics-section" id="hn-panel-graphics-section" style="display: none;">
                            <p class="panel-hint">Chọn họa tiết nền cho mác</p>
                            <div id="panel-graphics-grid" class="panel-graphics-grid">
                                <!-- Sẽ được render động bằng JS -->
                            </div>
                            <p class="panel-hint-en">Select background pattern for the patch</p>
                        </div>
                        <div class="panel-section section-input">
                            <div class="input-dashed-wrapper">
                                <input id="txt-input-panel" class="panel-txt-input" type="text" placeholder="Nhập nội dung chữ..." value="">
                            </div>
                            <!-- Nút Xóa -->
                            <?php if ($hn_show_tb_delete): ?>
                                <button id="panel-delete-btn" class="panel-square-btn danger" title="Xóa">
                                    <div class="btn-icon">🗑</div>
                                </button>
                            <?php
        endif; ?>
                        </div>

                        <div class="panel-section section-triggers">
                            <button id="panel-add-text" class="panel-control-btn" type="button">Thêm Text</button>
                            <?php if (!empty($icon_urls)): ?>
                            <button id="panel-add-icon" class="panel-control-btn" type="button">Thêm Icon</button>
                            <?php
        endif; ?>
                        </div>

                        <div class="panel-section section-colors">
                            <p class="panel-hint">Ấn để chọn màu chỉ thêu ứng dụng cho chữ và icon</p>
                            <div id="panel-color-grid" class="panel-color-grid">
                                <?php foreach ($color_text_palette as $color_opt): ?>
                                    <div class="panel-color-item" data-hex="<?php echo esc_attr($color_opt['hex']); ?>" title="<?php echo esc_attr($color_opt['name']); ?>">
                                        <div class="color-swatch-wrapper">
                                            <?php if ($color_opt['url']): ?>
                                                <img src="<?php echo esc_url($color_opt['url']); ?>" alt="<?php echo esc_attr($color_opt['name']); ?>">
                                            <?php
            else: ?>
                                                <div class="color-box" style="background-color: <?php echo esc_attr($color_opt['hex']); ?>;"></div>
                                            <?php
            endif; ?>
                                        </div>
                                        <span class="color-name"><?php echo esc_html($color_opt['name']); ?></span>
                                    </div>
                                <?php
        endforeach; ?>
                            </div>
                            <p class="panel-hint-en">Tap to select embroidery thread colors for text and icons</p>
                        </div>
                    </div>
                </div>
                
                <!-- HIDDEN CORE CONTROLS (DONT REMOVE) -->
				<div id="free-design-controls" style="<?php echo($hn_layout_style === 'panel') ? 'visibility:hidden;height:0;overflow:hidden;margin:0!important;padding:0!important;border:none!important;' : 'display:none;'; ?>">
                    <!-- GRAPHICS SELECTION ROW (Non-panel) -->
                    <div id="hn-nonpanel-graphics-section" class="hn-nonpanel-graphics-section" style="display: none;">
                        <p>Chọn họa tiết nền:</p>
                        <div id="nonpanel-graphics-grid" class="panel-graphics-grid">
                            <!-- Sẽ được render động bằng JS -->
                        </div>
                    </div>
					<div class="hn-form-row"><input id="txt-input" type="text" placeholder="Nhập nội dung văn bản"></div>
					<div class="step-buttons">
						<button id="btn-add-text">Thêm Text</button>
						<?php if (!empty($icon_urls)): ?>
						<button id="btn-open-image-source">Thêm Icon</button>
						<?php
        endif; ?>
					</div>
				</div>
                <div id="text-toolbar" style="display:none!important;">
                    <div class="tb-row">
                        <button id="tb-font-trigger"></button>
                        <button id="tb-color-trigger" title="Màu sắc">
                            <span id="tb-color-dot" style="display:block; width:16px; height:16px; border-radius:50%; background:#000; border:1px solid #ddd;"></span>
                        </button>
                        <input id="tb-size" type="number" value="24" title="Kích thước">
                        <button id="tb-delete" title="Xóa">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        </button>
                        <button id="tb-close" title="Đóng Toolbar">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                        </button>
                    </div>
                    <div id="tb-font-popover" class="tb-popover" hidden><div class="tb-pop-body"><div id="tb-font-grid" class="tb-list" role="listbox"></div></div></div>
                    <div id="tb-color-popover" class="tb-popover" hidden><div class="tb-pop-body"><div id="tb-color-grid" class="tb-list" role="listbox"></div></div></div>
                    <div id="tb-icon-color-popover" class="tb-popover" hidden><div class="tb-pop-body"><div id="tb-icon-color-grid" class="tb-list"></div></div></div>
                </div>

				<div class="step-buttons">
					<button class="hn-btn secondary back-step" data-back="2"><?php echo esc_html($hn_btn_back); ?></button>
					<button class="hn-btn next-step" data-next="4" id="btn-done-design"><?php echo esc_html($hn_btn_finish); ?></button>
				</div>
                <div class="hn-help" style="margin-top: 5px; font-style: italic; opacity: 0.8;"><?php echo wp_kses_post($hn_note_demo); ?></div>
				<div id="hn-uploading" style="display: none;"><div class="hn-spinner"></div> Đang tạo ảnh thiết kế & upload...</div>
				<div class="hn-help">Kéo thả để di chuyển; dùng 2 ngón để phóng to/thu nhỏ.</div>
			</div>
		</div>

        <?php if (shortcode_exists('hn_wizard_step_3')): ?>

            <div class="hn-custom-shortcode-step-3" style="margin-top:10px;">

                <?php echo do_shortcode('[hn_wizard_step_3]'); ?>

            </div>

        <?php
        endif; ?>

	</div>



	<div class="step-panel" data-step="4">

		<div class="hn-two-col">

			<div class="hn-card">

				<div class="hn-section-title">Ảnh đã thiết kế</div>

				<div class="hn-two-sides">

					<div class="hn-img-frame">

						<div class="hn-side-label">Mặt trước</div>

						<a id="step4-front-link" href="#" target="_blank" rel="noopener noreferrer" style="display:block; width: 100%; max-width: 475px;">

							<img id="step4-front-img" class="hn-img" src="" alt="Ảnh thiết kế mặt trước" style="display:block; width: 100%;">

						</a>

					</div>

					<?php if ($has_two_sides): ?>

					<div class="hn-img-frame">

						<div class="hn-side-label">Mặt sau</div>

						<a id="step4-back-link" href="#" target="_blank" rel="noopener noreferrer" style="display:block; width: 100%; max-width: 475px;">

							<img id="step4-back-img" class="hn-img" src="" alt="Ảnh thiết kế mặt sau" style="display:block; width: 100%;">

						</a>

					</div>

					<?php
        endif; ?>

					<?php if ($design_style === 'patch'): ?>

					<div class="hn-img-frame" id="step4-patch-container">

						<div class="hn-side-label">Chi tiết miếng thêu</div>

						<a id="step4-patch-link" href="#" target="_blank" rel="noopener noreferrer" style="display:block; width: 100%; max-width: 475px;">

							<img id="step4-patch-img" class="hn-img" src="" alt="Chi tiết miếng thêu" style="display:block; width: 100%;">

						</a>

					</div>

					<?php
        endif; ?>

				</div>

				<div id="design-summary" class="hn-card" style="margin-top:14px;padding:12px 14px">

					<div class="hn-section-title" style="margin-top:0">Thông tin thiết kế</div>

					<dl style="margin:0;display:grid;grid-template-columns:1fr 2fr;gap:6px 12px;font-size:14px">

						<dt style="color:#6c4a36">Sản phẩm</dt><dd id="sum-product">—</dd>

					</dl>

					<p style="margin-top: 10px;">

						<?php $time_finished = hn_get_field('time_finished'); ?>

						<?php if ($time_finished): ?>

							<?php
            $text_template = get_option('hn_time_finished_text', '(*) Đơn hàng sẽ được hoàn thiện sau khoảng {time} ngày (Chưa kể thời gian ship)');
            echo wp_kses_post(str_replace('{time}', esc_html($time_finished), $text_template)) . '<br>';
    ?>

						<?php
        endif; ?>
					</p>
					
					<!-- HIỂN THỊ GHI CHÚ TỪ CẤU HÌNH -->
					<div class="hn-notes" style="margin-top: 10px; border-top: 1px solid #eee; padding-top: 10px;">
						<?php if (!empty($hn_note_step4)): ?>
							<p style="margin-bottom: 5px;"><?php echo nl2br(wp_kses_post($hn_note_step4)); ?></p>
						<?php
        else: ?>
							<!-- Fallback nếu chưa cấu hình Step 4: Dùng chung với Step 1 & 3 -->
							<?php if (!empty($hn_note_demo)): ?>
								<p style="margin-bottom: 5px;"><?php echo nl2br(wp_kses_post($hn_note_demo)); ?></p>
							<?php
            endif; ?>
							<?php if (!empty($hn_note_price)): ?>
								<p style="margin-bottom: 0;"><?php echo nl2br(wp_kses_post($hn_note_price)); ?></p>
							<?php
            endif; ?>
						<?php
        endif; ?>
					</div>

				</div>

				<div class="step-buttons">

					<button class="hn-btn secondary back-step" data-back="3" style="<?php echo(get_option('hn_btn_back_edit', '⟵ Quay lại sửa') === '') ? 'display:none!important;' : ''; ?>"><?php echo esc_html(get_option('hn_btn_back_edit', '⟵ Quay lại sửa')); ?></button>

					<button class="hn-btn secondary" id="btn-add-to-cart-only" type="button" style="<?php echo(get_option('hn_btn_add_to_cart', 'Thêm vào giỏ hàng') === '') ? 'display:none!important;' : ''; ?>"><?php echo esc_html(get_option('hn_btn_add_to_cart', 'Thêm vào giỏ hàng')); ?></button>

					<button class="hn-btn" id="btn-add-to-cart-and-checkout" type="button" style="<?php echo(get_option('hn_btn_checkout', 'Thanh toán') === '') ? 'display:none!important;' : ''; ?>"><?php echo esc_html(get_option('hn_btn_checkout', 'Thanh toán')); ?></button>

				</div>

				<p style="margin-top: 10px;">

					Qúy khách vui lòng <strong>kiểm tra kỹ thông tin đơn hàng</strong> trước khi tiến hành thanh toán. 

				</p>

			</div>

		</div>

	</div>

</div>



<div class="hn-modal-backdrop" id="img-source-backdrop"></div>

<div class="hn-modal" id="img-source-modal" aria-hidden="true">

	<div class="hn-modal-box">

		<div class="hn-modal-head">

			<div class="hn-modal-title">Chọn Icon</div>

			<button class="hn-modal-close" type="button" id="img-source-close">×</button>

		</div>

		<div class="hn-modal-tabs">

			<button class="hn-tab-btn active" data-tab="icons" type="button"><?php echo esc_html(get_option('hn_tab_icons_label', 'Icon có sẵn')); ?></button>

		</div>

		<div class="hn-modal-body">

			<div class="hn-tab-panel" id="tab-icons">

				<?php if (!empty($icon_urls)): ?>

				<div class="hn-icons-grid" id="icons-grid">

					<?php foreach ($icon_urls as $ico): ?>

					<div class="hn-icon-item" data-full="<?php echo esc_url($ico['full']); ?>" title="<?php echo esc_attr($ico['title']); ?>">

						<img src="<?php echo esc_url($ico['full']); ?>" alt="<?php echo esc_attr($ico['title']); ?>">

					</div>

					<?php
            endforeach; ?>

				</div>

				<?php
        else: ?>

				<div class="hn-empty">Không tìm thấy icon nào cho sản phẩm này.</div>

				<?php
        endif; ?>

			</div>

		</div>

	</div>

</div>



<?php return ob_get_clean();
    });



/**
 * AJAX Handler: Xóa attachment
 */

add_action('wp_ajax_hn_delete_attachment', 'hn_delete_attachment_action');

function hn_delete_attachment_action()
{

    if (!current_user_can('upload_files')) {

        wp_send_json_error('Không có quyền.');

    }



    $id = isset($_POST['id']) ? absint($_POST['id']) : 0;

    if (!$id) {

        wp_send_json_error('Thiếu ID.');

    }



    if (wp_delete_attachment($id, true)) {

        wp_send_json_success('Đã xóa thành công.');

    }
    else {

        wp_send_json_error('Không thể xóa file.');

    }

}



/**
 * AJAX Handler: Thay thế attachment (Xóa cũ + Rename mới + Move folder)
 */

add_action('wp_ajax_hn_replace_attachment', 'hn_replace_attachment_action');

function hn_replace_attachment_action()
{

    if (!current_user_can('upload_files')) {

        wp_send_json_error('Không có quyền.');

    }



    $old_id = isset($_POST['old_id']) ? absint($_POST['old_id']) : 0;

    $new_id = isset($_POST['new_id']) ? absint($_POST['new_id']) : 0;

    $target_slug = isset($_POST['target_slug']) ? sanitize_title($_POST['target_slug']) : '';

    $folder_id = isset($_POST['folder_id']) ? absint($_POST['folder_id']) : 0;



    if (!$new_id || !$target_slug) {

        wp_send_json_error('Thiếu thông tin (ID mới hoặc Slug).');

    }



    // 1. Xóa ảnh cũ (nếu có)

    if ($old_id) {

        wp_delete_attachment($old_id, true);

    }



    // 2. Rename slug của ảnh mới để khớp với logic plugin (slug phải trùng tên file/slug attribute)

    // Lưu ý: Plugin map theo sanitize_title(post_name)

    wp_update_post(array(

        'ID' => $new_id,

        'post_name' => $target_slug

    ));



    // 3. Di chuyển ảnh mới vào folder FileBird (nếu có folder ID)

    if ($folder_id) {

        global $wpdb;

        $table_name = $wpdb->prefix . 'fbv_attachment_folder';



        // Kiểm tra table tồn tại

        if ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name) {

            // Delete old mapping if any

            $wpdb->delete($table_name, array('attachment_id' => $new_id));



            // Insert new mapping

            $wpdb->insert(

                $table_name,

                array(

                'attachment_id' => $new_id,

                'folder_id' => $folder_id,

                'created_by' => get_current_user_id() // Gán cho user hiện tại

            )

            );



        // Clear cache FileBird logic (optional but good practice)

        // Đơn giản là update transient hoặc hook nếu biết, ở đây làm trực tiếp DB là đủ cho hiển thị

        }

    }



    wp_send_json_success('Đã thay thế thành công.');

}





/**
 * AJAX Handler: Gán folder FileBird cho attachment (Dùng cho nút Upload)
 */

add_action('wp_ajax_hn_assign_folder', 'hn_assign_folder_action');

function hn_assign_folder_action()
{

    if (!current_user_can('upload_files')) {

        wp_send_json_error('Không có quyền.');

    }



    $id = isset($_POST['id']) ? absint($_POST['id']) : 0;

    $folder_id = isset($_POST['folder_id']) ? absint($_POST['folder_id']) : 0;



    if (!$id || !$folder_id) {

        wp_send_json_error('Thiếu ID hoặc Folder ID.');

    }



    global $wpdb;

    $table_name = $wpdb->prefix . 'fbv_attachment_folder';



    // Kiểm tra table tồn tại

    if ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name) {

        // Kiểm tra xem đã nằm trong folder đó chưa

        $current_folder = $wpdb->get_var($wpdb->prepare(

            "SELECT folder_id FROM {$table_name} WHERE attachment_id = %d",

            $id

        ));



        if ($current_folder != $folder_id) {

            // Delete old mapping if any

            $wpdb->delete($table_name, array('attachment_id' => $id));



            // Insert new mapping

            $wpdb->insert(

                $table_name,

                array(

                'attachment_id' => $id,

                'folder_id' => $folder_id,

                'created_by' => get_current_user_id()

            )

            );



            // BẮT BUỘC: Xóa cache FileBird để cập nhật ngay

            $current_user_id = get_current_user_id();

            $cache_keys = array('fbv_folders', 'fbv_all_folders', 'fbv_folders_' . $current_user_id);

            foreach ($cache_keys as $key) {

                delete_transient($key);

                wp_cache_delete($key);

            }

            if (function_exists('wp_cache_flush_group')) {

                wp_cache_flush_group('filebird');

            }

            do_action('fbv_after_set_folder', $id, $folder_id);



            wp_send_json_success('Đã gán folder thành công.');

        }
        else {

            wp_send_json_success('Đã nằm trong folder này rồi.');

        }

    }
    else {

        wp_send_json_error('Không tìm thấy bảng FileBird.');

    }

}



/**
 * AJAX Handler: Xóa Term (Icon/Color Text) và ảnh đi kèm
 */

add_action('wp_ajax_hn_delete_term', 'hn_delete_term_action');

function hn_delete_term_action()
{

    if (!current_user_can('manage_options') && !current_user_can('upload_files')) {

        wp_send_json_error('Không có quyền.');

    }



    $term_id = isset($_POST['term_id']) ? absint($_POST['term_id']) : 0;

    $term_slug = isset($_POST['term_slug']) ? sanitize_text_field($_POST['term_slug']) : '';

    $taxonomy = isset($_POST['taxonomy']) ? sanitize_text_field($_POST['taxonomy']) : '';



    if (!$term_id || !$taxonomy) {

        wp_send_json_error('Thông tin không hợp lệ.');

    }



    // 1. Xóa Term

    $result = wp_delete_term($term_id, $taxonomy);

    if (is_wp_error($result)) {

        wp_send_json_error('Lỗi khi xóa attribute: ' . $result->get_error_message());

    }



    // 2. Tìm và xóa ảnh tương ứng (Clean up)

    if ($term_slug) {

        $folder_id = 0;

        if ($taxonomy === 'pa_icon' || strpos($taxonomy, 'icon') !== false) {

            $folder_id = get_option('hn_icon_folder_id', 0);

            if (!$folder_id)
                $folder_id = hn_get_filebird_folder_id_by_name('Icon');

        }
        elseif ($taxonomy === 'pa_color-text' || strpos($taxonomy, 'color-text') !== false) {

            $folder_id = get_option('hn_colortext_folder_id', 0);

            if (!$folder_id)
                $folder_id = hn_get_filebird_folder_id_by_name('Color Text Images');

        }



        if ($folder_id) {

            global $wpdb;

            $table_name = $wpdb->prefix . 'fbv_attachment_folder';



            // Tìm attachment trong folder này có slug trùng

            // Note: Cần query DB vì không có hàm get trực tiếp dễ dàng

            // Lấy ID ảnh trong folder

            $attachment_ids = $wpdb->get_col($wpdb->prepare(

                "SELECT attachment_id FROM {$table_name} WHERE folder_id = %d",

                $folder_id

            ));



            if ($attachment_ids) {

                $args = array(

                    'post_type' => 'attachment',

                    'post_status' => 'inherit',

                    'post__in' => $attachment_ids,

                    'name' => $term_slug, // Tìm theo slug

                    'posts_per_page' => 1,

                    'fields' => 'ids'

                );



                $query = new WP_Query($args);

                if ($query->have_posts()) {

                    $img_id = $query->posts[0];

                    wp_delete_attachment($img_id, true); // Force delete

                }

            }

        }

    }



    wp_send_json_success('Đã xóa thành công.');



}



if (!function_exists('hn_get_filebird_folder_id_by_name')) {

    function hn_get_filebird_folder_id_by_name($name, $parent_id = 0)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'fbv';

        if ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") != $table_name) {
            return 0;
        }

        if ($parent_id === null) {
            // Search anywhere
            $sql = "SELECT id FROM {$table_name} WHERE name = %s LIMIT 1";
            $id = $wpdb->get_var($wpdb->prepare($sql, $name));
        }
        else {
            // Search with specific parent
            $sql = "SELECT id FROM {$table_name} WHERE name = %s AND parent = %d LIMIT 1";
            $id = $wpdb->get_var($wpdb->prepare($sql, $name, $parent_id));
        }

        return $id ? (int)$id : 0;
    }

}

/**
 * AJAX Handler: Xóa TẤT CẢ item (Delete All)
 * Áp dụng cho Icon, Font, Color Text
 */
add_action('wp_ajax_hn_delete_all_items', 'hn_delete_all_items_action');
function hn_delete_all_items_action()
{
    if (!current_user_can('manage_options') && !current_user_can('upload_files')) {
        wp_send_json_error('Không có quyền.');
    }

    $type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : '';
    if (!in_array($type, array('icon', 'font', 'color_text'))) {
        wp_send_json_error('Loại dữ liệu không hợp lệ.');
    }

    // 1. Xác định Taxonomy và Folder
    $taxonomy = '';
    $folder_name = '';
    $settings_slug = ''; // Config slug for Icon

    switch ($type) {
        case 'icon':
            $settings_slug = get_option('hn_icon_attribute_slug', 'icon');
            if (empty($settings_slug))
                $settings_slug = 'icon';
            $taxonomy = 'pa_' . sanitize_title($settings_slug);
            $folder_name = 'Icon';
            break;
        case 'font':
            $taxonomy = 'pa_font';
            $folder_name = 'Font Images';
            break;
        case 'color_text':
            $taxonomy = 'pa_color-text';
            $folder_name = 'Color Text Images';
            break;
    }

    // 2. Xóa Terms (Attributes)
    if ($taxonomy && taxonomy_exists($taxonomy)) {
        $terms = get_terms(array(
            'taxonomy' => $taxonomy,
            'hide_empty' => false,
            'fields' => 'ids'
        ));

        if (!is_wp_error($terms) && !empty($terms)) {
            foreach ($terms as $term_id) {
                wp_delete_term($term_id, $taxonomy);
            }
        }
    }

    // 3. Xóa Images trong FileBird Folder
    $folder_id = 0;
    // Lấy ID folder đặc thù nếu có trong option
    if ($type === 'icon') {
        $folder_id = get_option('hn_icon_folder_id', 0);
    }
    // Nếu chưa có ID thì tìm theo tên
    if (!$folder_id && $folder_name) {
        $folder_id = hn_get_filebird_folder_id_by_name($folder_name);
    }

    if ($folder_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'fbv_attachment_folder';

        // Check table exists
        if ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name) {
            $att_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT attachment_id FROM {$table_name} WHERE folder_id = %d",
                $folder_id
            ));

            if (!empty($att_ids)) {
                foreach ($att_ids as $att_id) {
                    wp_delete_attachment($att_id, true); // Force delete
                }
            }
        }
    }

    // 4. Xóa Custom Font Files (Chỉ cho Font)
    if ($type === 'font') {
        $font_dir = HN_WIZARD_FONT_DIR;
        if (is_dir($font_dir)) {
            // Dùng WP_Filesystem để xóa file an toàn
            global $wp_filesystem;
            if (empty($wp_filesystem)) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
                WP_Filesystem();
            }

            $files = glob($font_dir . '/*');
            if ($files) {
                foreach ($files as $file) {
                    if (is_file($file)) {
                        $wp_filesystem->delete($file);
                    }
                }
            }
        }
    }

    wp_send_json_success('Đã xóa tất cả dữ liệu ' . $type);
}

/**
 * AJAX Handler: Xóa CÁC ITEM ĐƯỢC CHỌN (Bulk Delete)
 */
add_action('wp_ajax_hn_delete_bulk_items', 'hn_delete_bulk_items_action');
function hn_delete_bulk_items_action()
{
    if (!current_user_can('manage_options') && !current_user_can('upload_files')) {
        wp_send_json_error('Không có quyền.');
    }

    $type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : '';
    $items = isset($_POST['items']) ? $_POST['items'] : [];

    if (empty($items) || !is_array($items)) {
        wp_send_json_error('Không có mục nào được chọn.');
    }

    if ($type === 'font') {
        // --- XỬ LÝ FONT ---
        global $wp_filesystem;
        if (empty($wp_filesystem)) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }

        $font_dir = HN_WIZARD_FONT_DIR;
        $fb_font_folder_id = hn_get_filebird_folder_id_by_name('Font Images');

        foreach ($items as $filename) {
            $file_to_delete = sanitize_file_name($filename);
            $file_path = $font_dir . '/' . $file_to_delete;

            // Xóa file
            if (file_exists($file_path)) {
                $wp_filesystem->delete($file_path);
            }

            // Xóa term pa_font
            $slug_to_remove = sanitize_title(pathinfo($file_to_delete, PATHINFO_FILENAME));
            if (taxonomy_exists('pa_font')) {
                $term = get_term_by('slug', $slug_to_remove, 'pa_font');
                if ($term) {
                    wp_delete_term($term->term_id, 'pa_font');
                }
            }

            // Xóa ảnh
            if ($fb_font_folder_id) {
                // ... Logic tìm ảnh trong folder Font Images có slug = $slug_to_remove ...
                // Code lặp lại hơi nhiều, nhưng vì tìm attachment theo folder + slug hơi phức tạp nên copy lại cho chắc
                global $wpdb;
                $table_name = $wpdb->prefix . 'fbv_attachment_folder';
                $att_ids = $wpdb->get_col($wpdb->prepare(
                    "SELECT attachment_id FROM {$table_name} WHERE folder_id = %d",
                    $fb_font_folder_id
                ));
                if (!empty($att_ids)) {
                    $args = array(
                        'post_type' => 'attachment',
                        'post_status' => 'inherit',
                        'post__in' => $att_ids,
                        'name' => $slug_to_remove,
                        'posts_per_page' => 1,
                        'fields' => 'ids'
                    );
                    $query = new WP_Query($args);
                    if ($query->have_posts()) {
                        wp_delete_attachment($query->posts[0], true);
                    }
                }
            }
        }

    }
    else {
        // --- XỬ LÝ ICON & COLOR TEXT ---
        // items là array of objects {id, slug, taxonomy}

        $icon_folder_id = 0;
        $color_folder_id = 0;

        foreach ($items as $item) {
            $term_id = isset($item['id']) ? absint($item['id']) : 0;
            $term_slug = isset($item['slug']) ? sanitize_text_field($item['slug']) : '';
            $taxonomy = isset($item['taxonomy']) ? sanitize_text_field($item['taxonomy']) : '';

            // 1. Xóa Term
            if ($term_id && $taxonomy) {
                wp_delete_term($term_id, $taxonomy);
            }

            // 2. Xóa Ảnh
            if ($term_slug) {
                $folder_id = 0;
                if ($type === 'icon') {
                    if (!$icon_folder_id) {
                        $icon_folder_id = get_option('hn_icon_folder_id', 0);
                        if (!$icon_folder_id)
                            $icon_folder_id = hn_get_filebird_folder_id_by_name('Icon');
                    }
                    $folder_id = $icon_folder_id;
                }
                else {
                    if (!$color_folder_id) {
                        $color_folder_id = get_option('hn_colortext_folder_id', 0);
                        if (!$color_folder_id)
                            $color_folder_id = hn_get_filebird_folder_id_by_name('Color Text Images');
                    }
                    $folder_id = $color_folder_id;
                }

                if ($folder_id) {
                    global $wpdb;
                    $table_name = $wpdb->prefix . 'fbv_attachment_folder';

                    // Optimization: Thay vì query mỗi item, có thể làm batch, nhưng ở đây làm an toàn từng item
                    // Tìm attachment ID trong folder này có slug này
                    $att_ids = $wpdb->get_col($wpdb->prepare(
                        "SELECT attachment_id FROM {$table_name} WHERE folder_id = %d",
                        $folder_id
                    ));

                    if (!empty($att_ids)) {
                        $args = array(
                            'post_type' => 'attachment',
                            'post_status' => 'inherit',
                            'post__in' => $att_ids,
                            'name' => $term_slug,
                            'posts_per_page' => 1,
                            'fields' => 'ids'
                        );
                        $query = new WP_Query($args);
                        if ($query->have_posts()) {
                            wp_delete_attachment($query->posts[0], true);
                        }
                    }
                }
            }
        }
    }

    wp_send_json_success('Đã xóa các mục đã chọn.');
}

/**
 * Helper function: Lấy FileBird folder ID từ tên folder (Dynamic)
 */
if (!function_exists('hn_get_filebird_folder_id_by_name')) {
    function hn_get_filebird_folder_id_by_name($name, $parent_id = 0)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'fbv';

        if ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") != $table_name) {
            return 0;
        }

        if ($parent_id === null) {
            // Search anywhere
            $sql = "SELECT id FROM {$table_name} WHERE name = %s LIMIT 1";
            $id = $wpdb->get_var($wpdb->prepare($sql, $name));
        }
        else {
            // Search with specific parent
            $sql = "SELECT id FROM {$table_name} WHERE name = %s AND parent = %d LIMIT 1";
            $id = $wpdb->get_var($wpdb->prepare($sql, $name, $parent_id));
        }

        return $id ? (int)$id : 0;
    }
}


/* ==========================================================================
 HN WIZARD: PRODUCT META BOX - Nội dung hướng dẫn & Giới hạn ký tự
 ========================================================================== */

/**
 * Thêm meta box vào trang Edit Product
 */
add_action('add_meta_boxes', function () {
    add_meta_box(
        'hn_wizard_product_settings',
        '🎨 HN Wizard – Cài đặt sản phẩm',
        'hn_wizard_product_meta_box_cb',
        'product',
        'normal',
        'high'
    );
});

function hn_wizard_product_meta_box_cb($post)
{
    wp_nonce_field('hn_wizard_product_meta_nonce', 'hn_wizard_product_meta_nonce');

    $adjust_rule = get_post_meta($post->ID, '_hn_adjust_rule', true);
    $text_max = get_post_meta($post->ID, '_hn_text_max_length', true);

    $icon_colorable = get_post_meta($post->ID, '_hn_icon_colorable', true);
    if ($icon_colorable === '') {
        // Mặc định là có, giữ tương thích cũ cho 2 form cũ
        $slug = get_post_field('post_name', $post->ID);
        $icon_colorable = in_array($slug, ['tui-cop-da', 'leather-vanity-bag-s']) ? 'no' : 'yes';
    }

    $design_style = get_post_meta($post->ID, '_hn_design_style', true) ?: 'direct';
    $direct_design_mode = get_post_meta($post->ID, '_hn_direct_design_mode', true) ?: 'free';
    $show_coords_row = ($design_style === 'patch' || ($design_style === 'direct' && $direct_design_mode === 'bounded'));
    $extra_icon_enable = get_post_meta($post->ID, '_hn_extra_icon_enable', true) === 'yes' ? 'yes' : 'no';
    $extra_icon_free_limit = get_post_meta($post->ID, '_hn_extra_icon_free_limit', true);
    if ($extra_icon_free_limit === '' || $extra_icon_free_limit === false) {
        $extra_icon_free_limit = 2;
    }
    $extra_icon_price = get_post_meta($post->ID, '_hn_extra_icon_price', true);
    if ($extra_icon_price === '' || $extra_icon_price === false) {
        $extra_icon_price = 10000;
    }
    $extra_icon_cond_attr = get_post_meta($post->ID, '_hn_extra_icon_cond_attr', true) ?: '';
    $extra_icon_cond_terms = get_post_meta($post->ID, '_hn_extra_icon_cond_terms', true);
    if (!is_array($extra_icon_cond_terms)) {
        $extra_icon_cond_terms = [];
    }

    // Lấy danh sách thuộc tính biến thể của sản phẩm để làm điều kiện phụ thu
    $product_var_attrs_map = [];
    if (function_exists('wc_get_product')) {
        $prod_for_attrs = wc_get_product($post->ID);
        if ($prod_for_attrs && $prod_for_attrs->is_type('variable')) {
            $var_attrs_raw = $prod_for_attrs->get_variation_attributes();
            foreach ($var_attrs_raw as $attr_name => $options) {
                $attr_label = wc_attribute_label($attr_name, $prod_for_attrs);
                $term_items = [];
                foreach ((array)$options as $opt_slug) {
                    $term_label = $opt_slug;
                    if (taxonomy_exists($attr_name)) {
                        $term_obj = get_term_by('slug', $opt_slug, $attr_name);
                        if ($term_obj && !is_wp_error($term_obj)) {
                            $term_label = $term_obj->name;
                        }
                    }
                    $term_items[] = [
                        'slug' => $opt_slug,
                        'name' => $term_label,
                    ];
                }
                $product_var_attrs_map[$attr_name] = [
                    'label' => $attr_label,
                    'terms' => $term_items,
                ];
            }
        }
    }
    $patch_x = get_post_meta($post->ID, '_hn_patch_x', true) ?: '';
    $patch_y = get_post_meta($post->ID, '_hn_patch_y', true) ?: '';
    $patch_w = get_post_meta($post->ID, '_hn_patch_w', true) ?: '';
    $patch_h = get_post_meta($post->ID, '_hn_patch_h', true) ?: '';
    $patch_border_radius = get_post_meta($post->ID, '_hn_patch_border_radius', true) ?: '';
    $patch_ratio_lock = get_post_meta($post->ID, '_hn_patch_ratio_lock', true);
    if ($patch_ratio_lock === '') {
        $patch_ratio_lock = 'yes';
    }
    $patch_ratio_w = get_post_meta($post->ID, '_hn_patch_ratio_w', true) ?: '550';
    $patch_ratio_h = get_post_meta($post->ID, '_hn_patch_ratio_h', true) ?: '300';

    // Lấy ảnh từ biến thể đầu tiên để làm nền căn chỉnh (thay vì ảnh đại diện marketing)
    $product_image_url = '';
    if (function_exists('wc_get_product')) {
        $product_obj = wc_get_product($post->ID);
        if ($product_obj && $product_obj->is_type('variable')) {
            $variations = $product_obj->get_available_variations();
            if (!empty($variations)) {
                $first_vid = $variations[0]['variation_id'];
                $front_id = (int)get_post_meta($first_vid, '_hn_front_base_image_id', true);
                if ($front_id) {
                    $product_image_url = wp_get_attachment_image_url($front_id, 'large');
                } else {
                    $image_id = (int)get_post_meta($first_vid, '_thumbnail_id', true);
                    if ($image_id) {
                        $product_image_url = wp_get_attachment_image_url($image_id, 'large');
                    }
                }
            }
        }
    }
    
    if (!$product_image_url) {
        $product_image_id = get_post_thumbnail_id($post->ID);
        $product_image_url = $product_image_id ? wp_get_attachment_image_url($product_image_id, 'large') : '';
    }
?>
    <style>
        .hn-meta-table { width: 100%; border-collapse: collapse; }
        .hn-meta-table th { width: 220px; padding: 10px 12px; text-align: left; font-weight: 600; vertical-align: top; }
        .hn-meta-table td { padding: 8px 12px; }
        .hn-meta-table tr + tr th, .hn-meta-table tr + tr td { border-top: 1px solid #f0f0f0; }
        .hn-meta-table input[type=text], .hn-meta-table input[type=number] { width: 100%; max-width: 400px; }
        .hn-meta-desc { color: #777; font-size: 12px; margin-top: 4px; }
    </style>
    <table class="hn-meta-table">
        <tr>
            <th><label for="hn_adjust_rule">📝 Nội dung hướng dẫn<br><small style="color:#999;font-weight:400">(hiển thị overlay trên canvas)</small></label></th>
            <td>
                <textarea id="hn_adjust_rule" name="hn_adjust_rule" rows="3"
                          placeholder="VD: Bạn chỉ được nhập tối đa 12 ký tự"
                          class="regular-text"><?php echo esc_textarea($adjust_rule); ?></textarea>
                <p class="hn-meta-desc">Để trống nếu không cần hiển thị thông báo trên canvas.</p>
            </td>
        </tr>
        <tr>
            <th><label for="hn_text_max_length">🔢 Giới hạn ký tự text</label></th>
            <td>
                <input type="number" id="hn_text_max_length" name="hn_text_max_length"
                       value="<?php echo esc_attr($text_max); ?>"
                       min="0" max="999" style="width:100px">
                <p class="hn-meta-desc">Số ký tự tối đa người dùng có thể nhập. Nhập <strong>0</strong> hoặc để trống = không giới hạn.</p>
            </td>
        </tr>
        <tr>
            <th><label for="hn_icon_colorable">🎨 Cho phép đổi màu Icon</label></th>
            <td>
                <input type="checkbox" id="hn_icon_colorable" name="hn_icon_colorable" value="yes" <?php checked($icon_colorable, 'yes'); ?>>
                <label for="hn_icon_colorable">Bật tính năng cho phép khách hàng đổi màu icon trơn</label>
            </td>
        </tr>
        <tr>
            <th><label for="hn_extra_icon_enable">💰 Phụ thu thêm icon</label></th>
            <td>
                <label style="display:inline-flex; align-items:center; gap:6px; font-weight:500;">
                    <input type="checkbox" id="hn_extra_icon_enable" name="hn_extra_icon_enable" value="yes" <?php checked($extra_icon_enable, 'yes'); ?>>
                    Bật tính phụ thu khi khách hàng thêm vượt quá số icon miễn phí (Mặc định: không phụ thu)
                </label>
                <div class="hn-extra-icon-fields" style="margin-top:10px; display:<?php echo ($extra_icon_enable === 'yes') ? 'block' : 'none'; ?>;">
                    <div style="display:flex; gap:16px; flex-wrap:wrap; align-items:flex-end;">
                        <div>
                            <label for="hn_extra_icon_free_limit" style="display:block; font-size:11px; margin-bottom:3px;">Số icon miễn phí</label>
                            <input type="number" id="hn_extra_icon_free_limit" name="hn_extra_icon_free_limit" min="0" step="1" value="<?php echo esc_attr($extra_icon_free_limit); ?>" style="width:90px;">
                        </div>
                        <div>
                            <label for="hn_extra_icon_price" style="display:block; font-size:11px; margin-bottom:3px;">Giá mỗi icon thêm (VNĐ)</label>
                            <input type="number" id="hn_extra_icon_price" name="hn_extra_icon_price" min="0" step="1000" value="<?php echo esc_attr($extra_icon_price); ?>" style="width:130px;">
                        </div>
                        <?php if (!empty($product_var_attrs_map)): ?>
                        <div>
                            <label for="hn_extra_icon_cond_attr" style="display:block; font-size:11px; margin-bottom:3px;">Điều kiện áp dụng (Thuộc tính)</label>
                            <select id="hn_extra_icon_cond_attr" name="hn_extra_icon_cond_attr" style="min-width:200px;">
                                <option value="">Tất cả biến thể (Không giới hạn)</option>
                                <?php foreach ($product_var_attrs_map as $attr_key => $attr_info): ?>
                                    <option value="<?php echo esc_attr($attr_key); ?>" <?php selected($extra_icon_cond_attr, $attr_key); ?>><?php echo esc_html($attr_info['label']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($product_var_attrs_map)): ?>
                    <div id="hn-extra-icon-cond-terms-wrap" style="margin-top:10px; padding:8px 10px; background:#f9f9f9; border:1px solid #e2e4e7; border-radius:4px; display:<?php echo !empty($extra_icon_cond_attr) ? 'block' : 'none'; ?>;">
                        <span style="display:block; font-size:11px; font-weight:600; margin-bottom:6px; color:#444;">Chỉ tính phụ thu khi biến thể thuộc các giá trị sau:</span>
                        <div id="hn-extra-icon-cond-terms-list" style="display:flex; gap:12px; flex-wrap:wrap;"></div>
                    </div>
                    <?php endif; ?>
                </div>
                <p class="hn-meta-desc">Ví dụ: Miễn phí <strong>2</strong> icon đầu, từ icon thứ 3 trở đi cộng thêm <strong>10000</strong>đ/icon.</p>
            </td>
        </tr>
        <tr>
            <th><label for="hn_design_style">📐 Kiểu thiết kế</label></th>
            <td>
                <select id="hn_design_style" name="hn_design_style">
                    <option value="direct" <?php selected($design_style, 'direct'); ?>>Thiết kế trực tiếp trên sản phẩm (Mặc định)</option>
                    <option value="patch" <?php selected($design_style, 'patch'); ?>>Thiết kế trên miếng thêu rời rồi ghép (Patch Mode)</option>
                </select>
                <p class="hn-meta-desc">Chọn "Thiết kế trên miếng thêu rời" cho sản phẩm có nhãn thêu phụ kiện.</p>
            </td>
        </tr>
        <tr class="hn-direct-mode-row" <?php echo ($design_style !== 'direct') ? 'style="display:none;"' : ''; ?>>
            <th><label for="hn_direct_design_mode">📏 Phạm vi thiết kế</label></th>
            <td>
                <select id="hn_direct_design_mode" name="hn_direct_design_mode">
                    <option value="free" <?php selected($direct_design_mode, 'free'); ?>>Thiết kế tự do (Mặc định)</option>
                    <option value="bounded" <?php selected($direct_design_mode, 'bounded'); ?>>Thiết kế theo giới hạn khung hình</option>
                </select>
                <p class="hn-meta-desc">Chọn "Thiết kế theo giới hạn khung hình" để giới hạn vùng khách hàng được phép đặt chữ và icon.</p>
            </td>
        </tr>
        <tr class="hn-patch-coords-row" <?php echo (!$show_coords_row) ? 'style="display:none;"' : ''; ?>>
            <th><label id="hn-coords-row-label"><?php echo ($design_style === 'patch') ? '📍 Tọa độ & kích thước nhãn thêu (%)' : '📍 Tọa độ & kích thước khung giới hạn (%)'; ?></label></th>
            <td>
                <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:12px; align-items: flex-end;">
                    <div>
                        <label style="display:block; font-size:11px;">Tọa độ X (%)</label>
                        <input type="number" step="0.01" name="hn_patch_x" value="<?php echo esc_attr($patch_x); ?>" style="width:80px;" placeholder="Ví dụ: 35">
                    </div>
                    <div>
                        <label style="display:block; font-size:11px;">Tọa độ Y (%)</label>
                        <input type="number" step="0.01" name="hn_patch_y" value="<?php echo esc_attr($patch_y); ?>" style="width:80px;" placeholder="Ví dụ: 60">
                    </div>
                    <div>
                        <label style="display:block; font-size:11px;">Chiều rộng (%)</label>
                        <input type="number" step="0.01" name="hn_patch_w" value="<?php echo esc_attr($patch_w); ?>" style="width:80px;" placeholder="Ví dụ: 30">
                    </div>
                    <div>
                        <label style="display:block; font-size:11px;">Chiều cao (%)</label>
                        <input type="number" step="0.01" name="hn_patch_h" value="<?php echo esc_attr($patch_h); ?>" style="width:80px;" placeholder="Ví dụ: 15">
                    </div>
                    <div>
                        <label style="display:block; font-size:11px;">Bo góc (px)</label>
                        <input type="number" step="1" name="hn_patch_border_radius" value="<?php echo esc_attr($patch_border_radius); ?>" style="width:80px;" placeholder="Ví dụ: 12">
                    </div>
                    <div class="hn-patch-only-field" style="border-left: 1px solid #ccc; padding-left: 10px; display: <?php echo ($design_style !== 'patch') ? 'none' : 'flex'; ?>; gap: 10px; align-items: flex-end;">
                        <div>
                            <label style="display:block; font-size:11px; font-weight: 600;">Khóa tỉ lệ</label>
                            <input type="checkbox" name="hn_patch_ratio_lock" value="yes" <?php checked($patch_ratio_lock, 'yes'); ?> style="margin: 9px 0;">
                        </div>
                        <div>
                            <label style="display:block; font-size:11px;">Tỉ lệ Rộng</label>
                            <input type="number" step="1" name="hn_patch_ratio_w" value="<?php echo esc_attr($patch_ratio_w); ?>" style="width:65px;" placeholder="550">
                        </div>
                        <div style="align-self: center; padding-bottom: 5px; font-weight: bold; color: #666;">x</div>
                        <div>
                            <label style="display:block; font-size:11px;">Tỉ lệ Cao</label>
                            <input type="number" step="1" name="hn_patch_ratio_h" value="<?php echo esc_attr($patch_ratio_h); ?>" style="width:65px;" placeholder="300">
                        </div>
                    </div>
                </div>
                <p class="hn-meta-desc" style="margin-bottom:15px;">Tọa độ tương đối theo tỉ lệ phần trăm so với chiều rộng/chiều cao của ảnh túi.</p>

                <?php if ($product_image_url): ?>
                <div class="hn-patch-zoom-controls" style="margin-top: 10px; margin-bottom: 8px; display: flex; align-items: center; gap: 8px;">
                    <span style="font-weight: 600; font-size: 12px; color: #555;">🔍 Phóng to ảnh mẫu:</span>
                    <button type="button" class="button button-primary btn-hn-zoom" data-zoom="350" style="padding: 0 8px; font-size: 11px; height: 26px; line-height: 24px;">350px</button>
                    <button type="button" class="button button-secondary btn-hn-zoom" data-zoom="550" style="padding: 0 8px; font-size: 11px; height: 26px; line-height: 24px;">550px</button>
                    <button type="button" class="button button-secondary btn-hn-zoom" data-zoom="800" style="padding: 0 8px; font-size: 11px; height: 26px; line-height: 24px;">800px</button>
                </div>
                <div id="hn-patch-visual-container" style="position:relative; display:inline-block; max-width:100%; border:1px solid #ccc; background:#f5f5f5; border-radius: 4px; overflow: hidden; margin-top: 5px;">
                    <img id="hn-patch-visual-bg" src="<?php echo esc_url($product_image_url); ?>" style="display:block; max-width:350px; height:auto; user-select:none; pointer-events:none;" />
                    <div id="hn-patch-visual-overlay" style="position:absolute; border:2px dashed #007cba; background:rgba(0, 124, 186, 0.25); cursor:move; display:flex; align-items:center; justify-content:center; box-sizing:border-box;">
                        <span id="hn-visual-overlay-label" style="font-size:9px; color:#fff; background:#007cba; padding:1px 3px; border-radius:2px; user-select:none; font-weight:bold; line-height: 1;"><?php echo ($design_style === 'patch') ? 'Miếng thêu' : 'Khung thiết kế'; ?></span>
                        <!-- Resize Handle -->
                        <div class="hn-resize-handle" style="position:absolute; width:8px; height:8px; background:#fff; border:1px solid #007cba; bottom:-4px; right:-4px; cursor:nwse-resize; box-sizing:border-box; border-radius:50%;"></div>
                    </div>
                </div>
                <p class="hn-meta-desc">💡 <strong>Mẹo kéo thả:</strong> Bạn có thể rê chuột/chạm kéo miếng màu xanh trên ảnh để định vị. Kéo chấm tròn nhỏ ở góc dưới-phải miếng xanh để phóng to/thu nhỏ.</p>
                <?php else: ?>
                <p class="hn-meta-desc" style="color:#b32d2d; font-weight:600; padding:6px; background:#fbebeb; border-radius:4px; display:inline-block; margin-top: 5px;">⚠️ Vui lòng cài đặt Ảnh đại diện sản phẩm (Featured Image) ở cột bên phải trước để có thể sử dụng bộ kéo thả căn chỉnh trực quan này.</p>
                <?php endif; ?>
            </td>
        </tr>
    </table>
    <script>
    jQuery(function($){
        var $styleSelect = $('#hn_design_style');
        var $directModeSelect = $('#hn_direct_design_mode');
        var $directModeRow = $('.hn-direct-mode-row');
        var $coordsRow = $('.hn-patch-coords-row');
        
        function toggleFixedSlots() {
            var val = $styleSelect.val() || 'direct';
            $('#variable_product_options').attr('data-design-style', val);
            if (val === 'patch') {
                $('.hn-variation-fixed-slots').hide();
            } else {
                $('.hn-variation-fixed-slots').show();
            }
        }

        function updateDesignModeUI() {
            var styleVal = $styleSelect.val() || 'direct';
            var directVal = $directModeSelect.val() || 'free';
            toggleFixedSlots();

            if (styleVal === 'direct') {
                $directModeRow.show();
                $('.hn-patch-only-field').hide();
                $('#hn-coords-row-label').text('📍 Tọa độ & kích thước khung giới hạn (%)');
                $('#hn-visual-overlay-label').text('Khung thiết kế');
                if (directVal === 'bounded') {
                    $coordsRow.show();
                    initVisualSelector();
                } else {
                    $coordsRow.hide();
                }
            } else {
                $directModeRow.hide();
                $('.hn-patch-only-field').css('display', '');
                $('#hn-coords-row-label').text('📍 Tọa độ & kích thước nhãn thêu (%)');
                $('#hn-visual-overlay-label').text('Miếng thêu');
                $coordsRow.show();
                initVisualSelector();
            }
        }

        $styleSelect.on('change', updateDesignModeUI);
        $directModeSelect.on('change', updateDesignModeUI);
        updateDesignModeUI();

        $('#hn_extra_icon_enable').on('change', function(){
            if ($(this).is(':checked')) {
                $('.hn-extra-icon-fields').show();
            } else {
                $('.hn-extra-icon-fields').hide();
            }
        });

        var hnVarAttrsMap = <?php echo wp_json_encode($product_var_attrs_map); ?>;
        var hnSavedCondTerms = <?php echo wp_json_encode(array_values($extra_icon_cond_terms)); ?>;
        function renderExtraIconCondTerms() {
            var attrKey = $('#hn_extra_icon_cond_attr').val() || '';
            var $wrap = $('#hn-extra-icon-cond-terms-wrap');
            var $list = $('#hn-extra-icon-cond-terms-list');
            if (!$wrap.length || !$list.length) return;
            $list.empty();
            if (!attrKey || !hnVarAttrsMap[attrKey] || !hnVarAttrsMap[attrKey].terms.length) {
                $wrap.hide();
                return;
            }
            hnVarAttrsMap[attrKey].terms.forEach(function(t){
                var checked = hnSavedCondTerms.indexOf(t.slug) !== -1 ? ' checked' : '';
                var $lbl = $('<label style="display:inline-flex;align-items:center;gap:4px;font-size:12px;cursor:pointer;"></label>');
                var $cb = $('<input type="checkbox" name="hn_extra_icon_cond_terms[]"' + checked + '>').val(t.slug);
                $lbl.append($cb).append($('<span></span>').text(t.name));
                $list.append($lbl);
            });
            $wrap.show();
        }
        $('#hn_extra_icon_cond_attr').on('change', function(){
            hnSavedCondTerms = [];
            renderExtraIconCondTerms();
        });
        renderExtraIconCondTerms();

        // Run when WooCommerce variation panel is loaded/reloaded via AJAX
        $(document).on('woocommerce_variations_loaded woocommerce_variations_added', function(){
            toggleFixedSlots();
        });

        function initVisualSelector() {
            var $container = $('#hn-patch-visual-container');
            var $bg = $('#hn-patch-visual-bg');
            var $overlay = $('#hn-patch-visual-overlay');
            var $handle = $('.hn-resize-handle');
            
            if (!$container.length || !$overlay.length || !$bg.length) return;
            
            var $inX = $('input[name="hn_patch_x"]');
            var $inY = $('input[name="hn_patch_y"]');
            var $inW = $('input[name="hn_patch_w"]');
            var $inH = $('input[name="hn_patch_h"]');
            var $inR = $('input[name="hn_patch_border_radius"]');
            var $inRatioLock = $('input[name="hn_patch_ratio_lock"]');
            var $inRatioW = $('input[name="hn_patch_ratio_w"]');
            var $inRatioH = $('input[name="hn_patch_ratio_h"]');

            function getRatio() {
                var rw = parseFloat($inRatioW.val()) || 550;
                var rh = parseFloat($inRatioH.val()) || 300;
                return rw / rh;
            }

            function isLocked() {
                return ($styleSelect.val() === 'patch') && $inRatioLock.is(':checked');
            }

            function clampInputs(changedField) {
                var bgEl = $bg[0];
                var containerW = (bgEl && bgEl.naturalWidth) ? bgEl.naturalWidth : ($container.width() || 1);
                var containerH = (bgEl && bgEl.naturalHeight) ? bgEl.naturalHeight : ($container.height() || 1);
                
                var x = Math.max(0, Math.min(100, parseFloat($inX.val()) || 0));
                var y = Math.max(0, Math.min(100, parseFloat($inY.val()) || 0));
                var w = Math.max(0, parseFloat($inW.val()) || 0);
                var h = Math.max(0, parseFloat($inH.val()) || 0);
                
                if (isLocked()) {
                    var r = getRatio();
                    if (changedField === 'x' || changedField === 'y' || changedField === 'ratio' || changedField === 'lock') {
                        if (x + w > 100) x = 100 - w;
                        if (x < 0) { x = 0; w = 100; }
                        var hPercent = w * (containerW / containerH) / r;
                        if (y + hPercent > 100) {
                            hPercent = 100 - y;
                            if (hPercent < 0) { hPercent = 0; }
                            w = hPercent * (containerH / containerW) * r;
                            if (x + w > 100) {
                                x = 100 - w;
                                if (x < 0) {
                                    x = 0;
                                    w = 100;
                                    hPercent = w * (containerW / containerH) / r;
                                    y = 100 - hPercent;
                                    if (y < 0) y = 0;
                                }
                            }
                        }
                        h = hPercent;
                    } else if (changedField === 'w') {
                        if (x + w > 100) w = 100 - x;
                        var hPercent = w * (containerW / containerH) / r;
                        if (y + hPercent > 100) {
                            hPercent = 100 - y;
                            w = hPercent * (containerH / containerW) * r;
                        }
                        h = hPercent;
                    } else if (changedField === 'h') {
                        if (y + h > 100) h = 100 - y;
                        var wPercent = h * (containerH / containerW) * r;
                        if (x + wPercent > 100) {
                            wPercent = 100 - x;
                            h = wPercent * (containerW / containerH) / r;
                        }
                        w = wPercent;
                    }
                } else {
                    if (changedField === 'x') {
                        if (x + w > 100) x = 100 - w;
                    } else if (changedField === 'y') {
                        if (y + h > 100) y = 100 - h;
                    } else if (changedField === 'w') {
                        if (x + w > 100) w = 100 - x;
                    } else if (changedField === 'h') {
                        if (y + h > 100) y = 100 - y;
                    }
                }
                
                $inX.val(x.toFixed(2));
                $inY.val(y.toFixed(2));
                $inW.val(w.toFixed(2));
                $inH.val(h.toFixed(2));
            }

            function initVisualValues() {
                clampInputs('lock');
                updateOverlayFromInputs();
            }

            if ($bg[0].complete) {
                setTimeout(initVisualValues, 300);
            } else {
                $bg.on('load', function(){
                    initVisualValues();
                });
            }

            // Zoom controls
            $('.btn-hn-zoom').off('click').on('click', function(e) {
                e.preventDefault();
                var size = $(this).data('zoom');
                $bg.css('max-width', size + 'px');
                $('.btn-hn-zoom').removeClass('button-primary').addClass('button-secondary');
                $(this).removeClass('button-secondary').addClass('button-primary');
                setTimeout(updateOverlayFromInputs, 80);
            });

            function updateOverlayFromInputs() {
                var containerW = $container.width();
                var containerH = $container.height();
                if (containerW <= 0 || containerH <= 0) return;
                
                var x = parseFloat($inX.val()) || 0;
                var y = parseFloat($inY.val()) || 0;
                var w = parseFloat($inW.val()) || 15;
                var h = parseFloat($inH.val()) || 15;
                var r = parseFloat($inR.val()) || 0;
                
                $overlay.css({
                    left: (x / 100 * containerW) + 'px',
                    top: (y / 100 * containerH) + 'px',
                    width: (w / 100 * containerW) + 'px',
                    height: (h / 100 * containerH) + 'px',
                    borderRadius: (r * (containerW / 520)) + 'px'
                });
            }

            $inX.on('input change', function(){
                clampInputs('x');
                updateOverlayFromInputs();
            });

            $inY.on('input change', function(){
                clampInputs('y');
                updateOverlayFromInputs();
            });

            $inR.on('input change', function(){
                var r = Math.max(0, parseFloat($(this).val()) || 0);
                $(this).val(r);
                updateOverlayFromInputs();
            });

            $inW.on('input change', function(e) {
                if (e.originalEvent) {
                    clampInputs('w');
                } else {
                    updateOverlayFromInputs();
                }
            });

            $inH.on('input change', function(e) {
                if (e.originalEvent) {
                    clampInputs('h');
                } else {
                    updateOverlayFromInputs();
                }
            });

            $($inRatioW.add($inRatioH)).on('input change', function() {
                clampInputs('ratio');
                updateOverlayFromInputs();
            });

            $inRatioLock.on('change', function() {
                clampInputs('lock');
                updateOverlayFromInputs();
            });

            var isDragging = false;
            var isResizing = false;
            var startX, startY, startLeft, startTop, startWidth, startHeight;

            $overlay.on('mousedown', function(e) {
                if ($(e.target).hasClass('hn-resize-handle')) return;
                e.preventDefault();
                isDragging = true;
                
                startX = e.clientX;
                startY = e.clientY;
                startLeft = parseFloat($overlay.css('left')) || 0;
                startTop = parseFloat($overlay.css('top')) || 0;
                
                $(document).on('mousemove.hn_drag', doDrag);
                $(document).on('mouseup.hn_drag', stopDrag);
            });

            function doDrag(e) {
                if (!isDragging) return;
                var dx = e.clientX - startX;
                var dy = e.clientY - startY;
                
                var containerW = $container.width();
                var containerH = $container.height();
                var overlayW = $overlay.outerWidth();
                var overlayH = $overlay.outerHeight();
                
                var newLeft = Math.max(0, Math.min(containerW - overlayW, startLeft + dx));
                var newTop = Math.max(0, Math.min(containerH - overlayH, startTop + dy));
                
                $overlay.css({
                    left: newLeft + 'px',
                    top: newTop + 'px'
                });
                
                $inX.val(((newLeft / containerW) * 100).toFixed(2));
                $inY.val(((newTop / containerH) * 100).toFixed(2));
            }

            function stopDrag() {
                isDragging = false;
                $(document).off('.hn_drag');
            }

            $handle.on('mousedown', function(e) {
                e.preventDefault();
                e.stopPropagation();
                isResizing = true;
                
                startX = e.clientX;
                startY = e.clientY;
                startWidth = $overlay.outerWidth();
                startHeight = $overlay.outerHeight();
                startLeft = parseFloat($overlay.css('left')) || 0;
                startTop = parseFloat($overlay.css('top')) || 0;
                
                $(document).on('mousemove.hn_resize', doResize);
                $(document).on('mouseup.hn_resize', stopResize);
            });

            function doResize(e) {
                if (!isResizing) return;
                var dx = e.clientX - startX;
                var dy = e.clientY - startY;
                
                var containerW = $container.width();
                var containerH = $container.height();
                
                var newWidth, newHeight;
                if (isLocked()) {
                    var r = getRatio();
                    newWidth = startWidth + dx;
                    newHeight = newWidth / r;
                    
                    var maxW = containerW - startLeft;
                    var maxH = containerH - startTop;
                    
                    if (newWidth > maxW) {
                        newWidth = maxW;
                        newHeight = newWidth / r;
                    }
                    if (newHeight > maxH) {
                        newHeight = maxH;
                        newWidth = newHeight * r;
                    }
                    if (newWidth < 15) {
                        newWidth = 15;
                        newHeight = newWidth / r;
                    }
                    if (newHeight < 15) {
                        newHeight = 15;
                        newWidth = newHeight * r;
                    }
                } else {
                    newWidth = Math.max(15, Math.min(containerW - startLeft, startWidth + dx));
                    newHeight = Math.max(15, Math.min(containerH - startTop, startHeight + dy));
                }
                
                $overlay.css({
                    width: newWidth + 'px',
                    height: newHeight + 'px'
                });
                
                $inW.val(((newWidth / containerW) * 100).toFixed(2));
                $inH.val(((newHeight / containerH) * 100).toFixed(2));
            }

            function stopResize() {
                isResizing = false;
                $(document).off('.hn_resize');
            }

            $(window).on('resize.hn_visual', function(){
                updateOverlayFromInputs();
            });
        }
    });
    </script>
    <?php
}

/**
 * Lưu giá trị khi save product - dùng WooCommerce hook chính xác
 */
add_action('woocommerce_process_product_meta', function ($post_id) {
    if (!isset($_POST['hn_wizard_product_meta_nonce']))
        return;
    if (!wp_verify_nonce($_POST['hn_wizard_product_meta_nonce'], 'hn_wizard_product_meta_nonce'))
        return;

    // Lưu nội dung hướng dẫn
    $adjust_rule = isset($_POST['hn_adjust_rule']) ? sanitize_textarea_field($_POST['hn_adjust_rule']) : '';
    update_post_meta($post_id, '_hn_adjust_rule', $adjust_rule);

    // Lưu giới hạn ký tự
    $text_max = isset($_POST['hn_text_max_length']) ? absint($_POST['hn_text_max_length']) : 0;
    update_post_meta($post_id, '_hn_text_max_length', $text_max);

    // Lưu cấu hình màu icon
    $icon_colorable = isset($_POST['hn_icon_colorable']) ? 'yes' : 'no';
    update_post_meta($post_id, '_hn_icon_colorable', $icon_colorable);

    // Lưu cấu hình phụ thu thêm icon riêng cho sản phẩm
    $extra_icon_enable = isset($_POST['hn_extra_icon_enable']) ? 'yes' : 'no';
    update_post_meta($post_id, '_hn_extra_icon_enable', $extra_icon_enable);
    $extra_icon_free_limit = isset($_POST['hn_extra_icon_free_limit']) ? absint($_POST['hn_extra_icon_free_limit']) : 2;
    update_post_meta($post_id, '_hn_extra_icon_free_limit', $extra_icon_free_limit);
    $extra_icon_price = isset($_POST['hn_extra_icon_price']) ? absint($_POST['hn_extra_icon_price']) : 10000;
    update_post_meta($post_id, '_hn_extra_icon_price', $extra_icon_price);
    $extra_icon_cond_attr = isset($_POST['hn_extra_icon_cond_attr']) ? sanitize_text_field($_POST['hn_extra_icon_cond_attr']) : '';
    update_post_meta($post_id, '_hn_extra_icon_cond_attr', $extra_icon_cond_attr);
    $extra_icon_cond_terms = (isset($_POST['hn_extra_icon_cond_terms']) && is_array($_POST['hn_extra_icon_cond_terms']))
        ? array_values(array_map('sanitize_text_field', $_POST['hn_extra_icon_cond_terms']))
        : [];
    update_post_meta($post_id, '_hn_extra_icon_cond_terms', $extra_icon_cond_terms);

    // Lưu kiểu thiết kế và tọa độ thêu miếng thêu rời
    $design_style = isset($_POST['hn_design_style']) ? sanitize_text_field($_POST['hn_design_style']) : 'direct';
    update_post_meta($post_id, '_hn_design_style', $design_style);

    $direct_design_mode = isset($_POST['hn_direct_design_mode']) ? sanitize_text_field($_POST['hn_direct_design_mode']) : 'free';
    if (!in_array($direct_design_mode, ['free', 'bounded'], true)) {
        $direct_design_mode = 'free';
    }
    update_post_meta($post_id, '_hn_direct_design_mode', $direct_design_mode);

    $patch_x = isset($_POST['hn_patch_x']) ? sanitize_text_field($_POST['hn_patch_x']) : '';
    update_post_meta($post_id, '_hn_patch_x', $patch_x);

    $patch_y = isset($_POST['hn_patch_y']) ? sanitize_text_field($_POST['hn_patch_y']) : '';
    update_post_meta($post_id, '_hn_patch_y', $patch_y);

    $patch_w = isset($_POST['hn_patch_w']) ? sanitize_text_field($_POST['hn_patch_w']) : '';
    update_post_meta($post_id, '_hn_patch_w', $patch_w);

    $patch_h = isset($_POST['hn_patch_h']) ? sanitize_text_field($_POST['hn_patch_h']) : '';
    update_post_meta($post_id, '_hn_patch_h', $patch_h);

    $patch_border_radius = isset($_POST['hn_patch_border_radius']) ? sanitize_text_field($_POST['hn_patch_border_radius']) : '';
    update_post_meta($post_id, '_hn_patch_border_radius', $patch_border_radius);

    $patch_ratio_lock = isset($_POST['hn_patch_ratio_lock']) ? 'yes' : 'no';
    update_post_meta($post_id, '_hn_patch_ratio_lock', $patch_ratio_lock);

    $patch_ratio_w = isset($_POST['hn_patch_ratio_w']) ? sanitize_text_field($_POST['hn_patch_ratio_w']) : '';
    update_post_meta($post_id, '_hn_patch_ratio_w', $patch_ratio_w);

    $patch_ratio_h = isset($_POST['hn_patch_ratio_h']) ? sanitize_text_field($_POST['hn_patch_ratio_h']) : '';
    update_post_meta($post_id, '_hn_patch_ratio_h', $patch_ratio_h);
}, 10, 1);

// Fallback: cũng lưu qua save_post để chắc chắn
add_action('save_post_product', function ($post_id) {
    if (!isset($_POST['hn_wizard_product_meta_nonce']))
        return;
    if (!wp_verify_nonce($_POST['hn_wizard_product_meta_nonce'], 'hn_wizard_product_meta_nonce'))
        return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
        return;
    if (!current_user_can('edit_post', $post_id))
        return;

    $adjust_rule = isset($_POST['hn_adjust_rule']) ? sanitize_textarea_field($_POST['hn_adjust_rule']) : '';
    update_post_meta($post_id, '_hn_adjust_rule', $adjust_rule);

    $text_max = isset($_POST['hn_text_max_length']) ? absint($_POST['hn_text_max_length']) : 0;
    update_post_meta($post_id, '_hn_text_max_length', $text_max);

    // Lưu cấu hình màu icon
    if (isset($_POST['hn_wizard_product_meta_nonce'])) {
        $icon_colorable = isset($_POST['hn_icon_colorable']) ? 'yes' : 'no';
        update_post_meta($post_id, '_hn_icon_colorable', $icon_colorable);

        $extra_icon_enable = isset($_POST['hn_extra_icon_enable']) ? 'yes' : 'no';
        update_post_meta($post_id, '_hn_extra_icon_enable', $extra_icon_enable);
        $extra_icon_free_limit = isset($_POST['hn_extra_icon_free_limit']) ? absint($_POST['hn_extra_icon_free_limit']) : 2;
        update_post_meta($post_id, '_hn_extra_icon_free_limit', $extra_icon_free_limit);
        $extra_icon_price = isset($_POST['hn_extra_icon_price']) ? absint($_POST['hn_extra_icon_price']) : 10000;
        update_post_meta($post_id, '_hn_extra_icon_price', $extra_icon_price);
        $extra_icon_cond_attr = isset($_POST['hn_extra_icon_cond_attr']) ? sanitize_text_field($_POST['hn_extra_icon_cond_attr']) : '';
        update_post_meta($post_id, '_hn_extra_icon_cond_attr', $extra_icon_cond_attr);
        $extra_icon_cond_terms = (isset($_POST['hn_extra_icon_cond_terms']) && is_array($_POST['hn_extra_icon_cond_terms']))
            ? array_values(array_map('sanitize_text_field', $_POST['hn_extra_icon_cond_terms']))
            : [];
        update_post_meta($post_id, '_hn_extra_icon_cond_terms', $extra_icon_cond_terms);

        $design_style = isset($_POST['hn_design_style']) ? sanitize_text_field($_POST['hn_design_style']) : 'direct';
        update_post_meta($post_id, '_hn_design_style', $design_style);

        $direct_design_mode = isset($_POST['hn_direct_design_mode']) ? sanitize_text_field($_POST['hn_direct_design_mode']) : 'free';
        if (!in_array($direct_design_mode, ['free', 'bounded'], true)) {
            $direct_design_mode = 'free';
        }
        update_post_meta($post_id, '_hn_direct_design_mode', $direct_design_mode);

        $patch_x = isset($_POST['hn_patch_x']) ? sanitize_text_field($_POST['hn_patch_x']) : '';
        update_post_meta($post_id, '_hn_patch_x', $patch_x);

        $patch_y = isset($_POST['hn_patch_y']) ? sanitize_text_field($_POST['hn_patch_y']) : '';
        update_post_meta($post_id, '_hn_patch_y', $patch_y);

        $patch_w = isset($_POST['hn_patch_w']) ? sanitize_text_field($_POST['hn_patch_w']) : '';
        update_post_meta($post_id, '_hn_patch_w', $patch_w);

        $patch_h = isset($_POST['hn_patch_h']) ? sanitize_text_field($_POST['hn_patch_h']) : '';
        update_post_meta($post_id, '_hn_patch_h', $patch_h);

        $patch_border_radius = isset($_POST['hn_patch_border_radius']) ? sanitize_text_field($_POST['hn_patch_border_radius']) : '';
        update_post_meta($post_id, '_hn_patch_border_radius', $patch_border_radius);

        $patch_ratio_lock = isset($_POST['hn_patch_ratio_lock']) ? 'yes' : 'no';
        update_post_meta($post_id, '_hn_patch_ratio_lock', $patch_ratio_lock);

        $patch_ratio_w = isset($_POST['hn_patch_ratio_w']) ? sanitize_text_field($_POST['hn_patch_ratio_w']) : '';
        update_post_meta($post_id, '_hn_patch_ratio_w', $patch_ratio_w);

        $patch_ratio_h = isset($_POST['hn_patch_ratio_h']) ? sanitize_text_field($_POST['hn_patch_ratio_h']) : '';
        update_post_meta($post_id, '_hn_patch_ratio_h', $patch_ratio_h);
    }
});

/**
 * TỐI ƯU HÓA ẢNH THIẾT KẾ (CANVAS/PATCH) ĐỂ TIẾT KIỆM DUNG LƯỢNG
 */
// 1. Chặn WordPress tự động tạo size ảnh con cho ảnh thiết kế và patch
add_filter('intermediate_image_sizes_advanced', 'hn_disable_sub_sizes_for_designs', 10, 3);

function hn_disable_sub_sizes_for_designs($sizes, $metadata, $attachment_id) {
    $file = get_attached_file($attachment_id);
    if ($file) {
        $filename = basename($file);
        if (strpos($filename, 'design-') === 0 || strpos($filename, 'patch-') === 0) {
            return array(); // Trả về mảng rỗng để không tạo size con nào khác
        }
    }
    return $sizes;
}

// 2. Chặn WordPress tự động scale nhỏ ảnh lớn đối với các file ảnh thiết kế
add_filter('big_image_size_threshold', 'hn_disable_scaled_for_designs', 99, 4);
function hn_disable_scaled_for_designs($threshold, $imagesize, $file, $attachment_id) {
    if ($file) {
        $filename = basename($file);
        if (strpos($filename, 'design-') === 0 || strpos($filename, 'patch-') === 0) {
            return false; // Trả về false để giữ nguyên ảnh gốc, không tạo ảnh đuôi -scaled.png
        }
    }
    return $threshold;
}