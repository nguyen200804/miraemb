<?php
/**
 * Auto Setup cho HN Product Custom Wizard
 * Tự động tạo FileBird folders, WooCommerce attributes và các dữ liệu cần thiết
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Hàm chính để setup tự động
 */
function hn_auto_setup_plugin() {
    $results = array(
        'filebird_folders' => array(),
        'woo_attributes'   => array(),
        'scf_fields'       => array(),
        'errors'           => array(),
    );

    // ============================================
    // 1. TẠO FILEBIRD FOLDERS
    // ============================================
    global $wpdb;
    
    // Kiểm tra FileBird có tồn tại không
    $filebird_active = false;
    $table_name = $wpdb->prefix . 'fbv';
    
    // Kiểm tra table tồn tại
    if ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name) {
        $filebird_active = true;
    } else {
        // Thử kiểm tra class
        if (class_exists('\FileBird\Classes\Helpers') || class_exists('FileBird\Classes\Helpers')) {
            $filebird_active = true;
        }
    }
    
    if ($filebird_active) {
        $folders_to_create = array(
            array(
                'name'     => 'Icon',
                'parent'   => 0,
            ),
            array(
                'name'     => 'Font Images',
                'parent'   => 0,
            ),
            array(
                'name'     => 'Color Text Images',
                'parent'   => 0,
            ),
        );

        // Kiểm tra setting "Each user has his own folders"
        $is_user_folders = get_option('fbv_folder_per_user', '0') === '1';
        
        // Lấy user ID hiện tại - ưu tiên user đang đăng nhập
        $current_user_id = get_current_user_id();
        
        // Nếu không có user ID (chạy từ cron/activation), thử lấy từ admin user
        if ($current_user_id == 0) {
            // Nếu đang chạy từ admin (có $_GET['hn_rerun_setup']), lấy user từ nonce
            if (isset($_GET['hn_rerun_setup']) && isset($_REQUEST['_wpnonce'])) {
                // Thử lấy user từ WordPress
                if (is_user_logged_in()) {
                    $current_user_id = get_current_user_id();
                }
            }
            
            // Nếu vẫn là 0, dùng user đầu tiên có quyền admin (fallback)
            if ($current_user_id == 0) {
                $admin_users = get_users(array('role' => 'administrator', 'number' => 1));
                if (!empty($admin_users)) {
                    $current_user_id = $admin_users[0]->ID;
                } else {
                    $current_user_id = 0; // Cuối cùng mới dùng 0
                }
            }
        }

        foreach ($folders_to_create as $folder_data) {
            $folder_name = $folder_data['name'];
            $parent_id   = $folder_data['parent'];

            // Kiểm tra folder đã tồn tại chưa - kiểm tra kỹ hơn
            $existing_folders = array();
            $found = false;
            $folder_id = null;
            
            if ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name) {
                // Method 1: Thử dùng FileBird API để lấy danh sách folder (chính xác nhất)
                if (class_exists('\FileBird\Classes\Helpers')) {
                    try {
                        // Thử lấy tất cả folder từ FileBird
                        if (method_exists('\FileBird\Classes\Helpers', 'getFolders')) {
                            $all_folders = \FileBird\Classes\Helpers::getFolders();
                            if (is_array($all_folders)) {
                                foreach ($all_folders as $fb_folder) {
                                    if (isset($fb_folder->name) && $fb_folder->name === $folder_name && 
                                        isset($fb_folder->parent) && (int)$fb_folder->parent === $parent_id) {
                                        $found = true;
                                        $folder_id = isset($fb_folder->id) ? (int)$fb_folder->id : null;
                                        break;
                                    }
                                }
                            }
                        }
                    } catch (Exception $e) {
                        error_log("Huy Wizard: FileBird getFolders failed: " . $e->getMessage());
                    }
                }
                
                // Method 2: Query trực tiếp database nếu API không có
                if (!$found) {
                    // Query tất cả folder có tên này (không phân biệt created_by để debug)
                    $all_matching = $wpdb->get_results($wpdb->prepare(
                        "SELECT id, name, created_by, parent FROM {$table_name} WHERE name = %s",
                        $folder_name
                    ));
                    
                    if (!empty($all_matching)) {
                        // Tìm folder phù hợp với parent và created_by
                        foreach ($all_matching as $match) {
                            $match_parent = isset($match->parent) ? (int)$match->parent : 0;
                            $match_created_by = isset($match->created_by) ? (int)$match->created_by : null;
                            
                            if ($match_parent === $parent_id) {
                                // Nếu user folders bật, phải match created_by
                                if ($is_user_folders) {
                                    if ($match_created_by === $current_user_id) {
                                        $found = true;
                                        $folder_id = (int)$match->id;
                                        break;
                                    }
                                } else {
                                    // Nếu không bật, chấp nhận created_by = 0 hoặc current_user_id
                                    if ($match_created_by === 0 || $match_created_by === $current_user_id || $match_created_by === null) {
                                        $found = true;
                                        $folder_id = (int)$match->id;
                                        break;
                                    }
                                }
                            }
                        }
                    }
                }
            }

            if (!$found) {
                $folder_id = null;
                $creation_method = '';
                
                // Method 1: Thử dùng API của FileBird (nhiều cách)
                if (class_exists('\FileBird\Classes\Helpers')) {
                    // Thử newFolder (static method)
                    if (method_exists('\FileBird\Classes\Helpers', 'newFolder')) {
                        try {
                            $result = \FileBird\Classes\Helpers::newFolder($folder_name, $parent_id);
                            if ($result && is_numeric($result)) {
                                $folder_id = (int) $result;
                                $creation_method = 'newFolder API';
                            }
                        } catch (Exception $e) {
                            error_log("Huy Wizard: FileBird newFolder failed for {$folder_name}: " . $e->getMessage());
                        } catch (Error $e) {
                            error_log("Huy Wizard: FileBird newFolder error for {$folder_name}: " . $e->getMessage());
                        }
                    }
                    
                    // Thử setFolder nếu newFolder không có
                    if (!$folder_id && method_exists('\FileBird\Classes\Helpers', 'setFolder')) {
                        try {
                            $result = \FileBird\Classes\Helpers::setFolder($folder_name, $parent_id);
                            if ($result && is_numeric($result)) {
                                $folder_id = (int) $result;
                                $creation_method = 'setFolder API';
                            }
                        } catch (Exception $e) {
                            error_log("Huy Wizard: FileBird setFolder failed for {$folder_name}: " . $e->getMessage());
                        } catch (Error $e) {
                            error_log("Huy Wizard: FileBird setFolder error for {$folder_name}: " . $e->getMessage());
                        }
                    }
                    
                    // Thử tạo instance và gọi method
                    if (!$folder_id) {
                        try {
                            $helper = new \FileBird\Classes\Helpers();
                            if (method_exists($helper, 'newFolder')) {
                                $result = $helper->newFolder($folder_name, $parent_id);
                                if ($result && is_numeric($result)) {
                                    $folder_id = (int) $result;
                                    $creation_method = 'newFolder instance';
                                }
                            }
                        } catch (Exception $e) {
                            error_log("Huy Wizard: FileBird instance newFolder failed for {$folder_name}: " . $e->getMessage());
                        } catch (Error $e) {
                            // Ignore
                        }
                    }
                }
                
                // Method 2: Insert trực tiếp vào database
                if (!$folder_id && $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name) {
                    $insert_data = array(
                        'name'   => $folder_name,
                        'parent' => $parent_id,
                    );
                    
                    // Nếu setting "Each user has his own folders" bật, thêm created_by
                    if ($is_user_folders) {
                        $insert_data['created_by'] = $current_user_id;
                    } else {
                        // Nếu tắt, tạo folder cho user 0 (shared)
                        $insert_data['created_by'] = 0;
                    }
                    
                    // Kiểm tra format của table
                    $table_structure = $wpdb->get_results("DESCRIBE {$table_name}");
                    $has_created_by = false;
                    foreach ($table_structure as $column) {
                        if ($column->Field === 'created_by') {
                            $has_created_by = true;
                            break;
                        }
                    }
                    
                    if (!$has_created_by) {
                        // Nếu không có cột created_by, chỉ insert name và parent
                        unset($insert_data['created_by']);
                        $inserted = $wpdb->insert(
                            $table_name,
                            $insert_data,
                            array('%s', '%d')
                        );
                    } else {
                        $inserted = $wpdb->insert(
                            $table_name,
                            $insert_data,
                            array('%s', '%d', '%d')
                        );
                    }

                    if ($inserted) {
                        $folder_id = (int) $wpdb->insert_id;
                        $creation_method = 'Direct DB insert';
                    } else {
                        $error_msg = $wpdb->last_error ?: 'Unknown database error';
                        error_log("Huy Wizard: Failed to insert folder {$folder_name}. Error: {$error_msg}. SQL: " . $wpdb->last_query);
                    }
                }

                if ($folder_id) {
                    // Clear cache của FileBird - clear tất cả các biến thể có thể
                    $cache_keys = array(
                        'fbv_folders',
                        'fbv_all_folders',
                        'fbv_folders_0',
                        'fbv_folders_' . $current_user_id,
                        'fbv_folders_' . ($is_user_folders ? $current_user_id : '0'),
                    );
                    foreach ($cache_keys as $key) {
                        delete_transient($key);
                        wp_cache_delete($key);
                    }
                    
                    // Clear toàn bộ cache của FileBird
                    if (function_exists('wp_cache_flush_group')) {
                        wp_cache_flush_group('filebird');
                    }
                    
                    // Trigger action để FileBird refresh (thử nhiều action có thể)
                    do_action('fbv_after_create_folder', $folder_id);
                    do_action('fbv_folder_created', $folder_id);
                    do_action('filebird_folder_created', $folder_id);
                    
                    // Nếu FileBird có method refresh, gọi nó
                    if (class_exists('\FileBird\Classes\Helpers')) {
                        if (method_exists('\FileBird\Classes\Helpers', 'clearCache')) {
                            try {
                                \FileBird\Classes\Helpers::clearCache();
                            } catch (Exception $e) {
                                // Ignore
                            }
                        }
                    }
                    
                    // Verify folder đã được tạo trong database
                    $verify_folder = $wpdb->get_row($wpdb->prepare(
                        "SELECT id, name, parent, created_by FROM {$table_name} WHERE id = %d",
                        $folder_id
                    ));
                    
                    if ($verify_folder) {
                        // Verify lại bằng FileBird API nếu có - đợi một chút để cache được clear
                        $verified_by_api = false;
                        if (class_exists('\FileBird\Classes\Helpers') && method_exists('\FileBird\Classes\Helpers', 'getFolders')) {
                            // Thử nhiều lần với delay nhỏ để đảm bảo cache được clear
                            for ($i = 0; $i < 3; $i++) {
                                try {
                                    // Clear cache trước khi verify
                                    if (method_exists('\FileBird\Classes\Helpers', 'clearCache')) {
                                        \FileBird\Classes\Helpers::clearCache();
                                    }
                                    
                                    $all_folders = \FileBird\Classes\Helpers::getFolders();
                                    if (is_array($all_folders)) {
                                        foreach ($all_folders as $fb_folder) {
                                            if (isset($fb_folder->id) && (int)$fb_folder->id === $folder_id) {
                                                $verified_by_api = true;
                                                break 2; // Break cả 2 vòng lặp
                                            }
                                        }
                                    }
                                    
                                    // Nếu chưa tìm thấy, đợi một chút rồi thử lại
                                    if (!$verified_by_api && $i < 2) {
                                        usleep(100000); // 0.1 giây
                                    }
                                } catch (Exception $e) {
                                    // Ignore và thử lại
                                    if ($i < 2) {
                                        usleep(100000);
                                    }
                                }
                            }
                        }
                        
                        $results['filebird_folders'][] = array(
                            'name'    => $folder_name,
                            'id'      => $folder_id,
                            'status'  => 'created',
                            'method'  => $creation_method,
                            'created_by' => isset($verify_folder->created_by) ? (int)$verify_folder->created_by : 'N/A',
                            'verified_by_api' => $verified_by_api,
                            'debug_info' => array(
                                'db_exists' => true,
                                'api_visible' => $verified_by_api,
                                'created_by_db' => isset($verify_folder->created_by) ? (int)$verify_folder->created_by : null,
                                'current_user' => $current_user_id,
                                'is_user_folders' => $is_user_folders,
                            ),
                        );
                    } else {
                        $results['errors'][] = "Folder {$folder_name} được tạo nhưng không tìm thấy trong database (ID: {$folder_id}).";
                    }
                } else {
                    $error_detail = "Không thể tạo folder FileBird: {$folder_name}.";
                    if (!$wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name) {
                        $error_detail .= " Table {$table_name} không tồn tại.";
                    } elseif (!class_exists('\FileBird\Classes\Helpers')) {
                        $error_detail .= " FileBird Helpers class không tồn tại.";
                    }
                    $error_detail .= " Kiểm tra WordPress debug log để biết chi tiết.";
                    $results['errors'][] = $error_detail;
                }
            } else {
                // Verify folder tồn tại bằng FileBird API - thử nhiều lần để đảm bảo
                $verified_by_api = false;
                if (class_exists('\FileBird\Classes\Helpers') && method_exists('\FileBird\Classes\Helpers', 'getFolders')) {
                    // Clear cache trước khi verify
                    if (method_exists('\FileBird\Classes\Helpers', 'clearCache')) {
                        try {
                            \FileBird\Classes\Helpers::clearCache();
                        } catch (Exception $e) {
                            // Ignore
                        }
                    }
                    
                    // Clear transients
                    delete_transient('fbv_folders');
                    delete_transient('fbv_all_folders');
                    delete_transient('fbv_folders_' . $current_user_id);
                    delete_transient('fbv_folders_' . ($is_user_folders ? $current_user_id : '0'));
                    
                    try {
                        $all_folders = \FileBird\Classes\Helpers::getFolders();
                        if (is_array($all_folders)) {
                            foreach ($all_folders as $fb_folder) {
                                if (isset($fb_folder->id) && (int)$fb_folder->id === $folder_id) {
                                    $verified_by_api = true;
                                    break;
                                }
                            }
                        }
                    } catch (Exception $e) {
                        error_log("Huy Wizard: Error verifying folder {$folder_name} (ID: {$folder_id}) via API: " . $e->getMessage());
                    }
                }
                
                // Lấy thông tin folder từ DB
                $folder_info = $wpdb->get_row($wpdb->prepare(
                    "SELECT id, name, parent, created_by FROM {$table_name} WHERE id = %d",
                    $folder_id
                ));
                
                // Nếu folder không hiển thị trong API nhưng có trong DB, có thể do:
                // 1. FileBird đang ở chế độ "Each user has his own folders" và folder được tạo bởi user khác
                // 2. Cache chưa được clear
                // 3. Folder cần được refresh trong FileBird
                
                $results['filebird_folders'][] = array(
                    'name'    => $folder_name,
                    'id'      => $folder_id,
                    'status'  => 'exists',
                    'created_by' => isset($folder_info->created_by) ? (int)$folder_info->created_by : 'N/A',
                    'verified_by_api' => $verified_by_api,
                    'debug_info' => array(
                        'db_exists' => !empty($folder_info),
                        'api_visible' => $verified_by_api,
                        'created_by_db' => isset($folder_info->created_by) ? (int)$folder_info->created_by : null,
                        'current_user' => $current_user_id,
                        'is_user_folders' => $is_user_folders,
                        'note' => !$verified_by_api && !empty($folder_info) ? 'Folder có trong DB nhưng không hiển thị trong API. Có thể do FileBird cache hoặc "Each user has his own folders" setting.' : null,
                    ),
                );
            }

            // Cập nhật option folder ID để sử dụng ở admin settings
            if ($folder_id) {
                if ($folder_name === 'Icon') {
                    update_option('hn_icon_folder_id', $folder_id);
                } elseif ($folder_name === 'Font Images') {
                    update_option('hn_font_folder_id', $folder_id);
                } elseif ($folder_name === 'Color Text Images') {
                    update_option('hn_colortext_folder_id', $folder_id);
                }
            }
        }
        
        // Thông báo nếu setting "Each user has his own folders" đang bật
        if ($is_user_folders) {
            $results['filebird_folders'][] = array(
                'name'    => 'Lưu ý',
                'id'      => null,
                'status'  => 'info',
                'message' => 'FileBird đang bật "Each user has his own folders". Folder chỉ hiển thị cho user hiện tại.',
            );
        }
    } else {
        $results['errors'][] = 'FileBird chưa được cài đặt hoặc kích hoạt. Vui lòng cài đặt FileBird plugin trước.';
    }

    // ============================================
    // 2. TẠO WOOCOMMERCE ATTRIBUTES
    // ============================================
    if (class_exists('WooCommerce')) {
        $icon_name = get_option('hn_icon_attribute_name');
        if (empty($icon_name)) $icon_name = 'Icon';
        $icon_slug = get_option('hn_icon_attribute_slug');
        if (empty($icon_slug)) $icon_slug = 'icon';

        $font_name = get_option('hn_font_attribute_name');
        if (empty($font_name)) $font_name = 'Font';
        $font_slug = get_option('hn_font_attribute_slug');
        if (empty($font_slug)) $font_slug = 'font';

        $color_name = get_option('hn_colortext_attribute_name');
        if (empty($color_name)) $color_name = 'Color Text';
        $color_slug = get_option('hn_colortext_attribute_slug');
        if (empty($color_slug)) $color_slug = 'color-text';

        $var_name = get_option('hn_variation_attribute_name');
        if (empty($var_name)) $var_name = 'Kiểu hiển thị';
        $var_slug = get_option('hn_variation_attribute_slug');
        if (empty($var_slug)) $var_slug = 'kieu-hien-thi';

        $attributes_to_create = array(
            array(
                'name'  => $icon_name,
                'slug'  => $icon_slug,
                'type'  => 'select',
            ),
            array(
                'name'  => $font_name,
                'slug'  => $font_slug,
                'type'  => 'select',
            ),
            array(
                'name'  => $color_name,
                'slug'  => $color_slug,
                'type'  => 'select',
            ),
            // Configurable Variation Attribute
            array(
                'name'  => $var_name,
                'slug'  => $var_slug,
                'type'  => 'select',
            ),
        );

        foreach ($attributes_to_create as $attr_data) {
            $attr_name = $attr_data['name'];
            $attr_slug = $attr_data['slug'];
            $attr_type = $attr_data['type'];
            $taxonomy  = 'pa_' . $attr_slug;

            // Kiểm tra attribute đã tồn tại chưa (kiểm tra cả taxonomy và trong WooCommerce)
            $attr_exists_in_wc = false;
            if (function_exists('wc_get_attribute_taxonomies')) {
                $existing_wc_attrs = wc_get_attribute_taxonomies();
                foreach ($existing_wc_attrs as $wc_attr) {
                    if ($wc_attr->attribute_name === $attr_slug) {
                        $attr_exists_in_wc = true;
                        break;
                    }
                }
            }
            
            if (taxonomy_exists($taxonomy) || $attr_exists_in_wc) {
                // UPDATE LOGIC: Nếu attribute đã tồn tại, kiểm tra xem tên hiển thị (Label) có thay đổi không
                // Nếu User đổi tên trong Setting nhưng giữ nguyên Slug, ta sẽ cập nhật lại Label.
                
                $should_update = false;
                $attr_id_to_update = 0;
                $current_label = '';
                
                if (function_exists('wc_get_attribute_taxonomies')) {
                    $existing_wc_attrs = wc_get_attribute_taxonomies();
                    foreach ($existing_wc_attrs as $wc_attr) {
                        if ($wc_attr->attribute_name === $attr_slug) {
                            $attr_id_to_update = $wc_attr->attribute_id;
                            $current_label = $wc_attr->attribute_label;
                            break;
                        }
                    }
                }
                
                if ($attr_id_to_update && $current_label !== $attr_name && function_exists('wc_update_attribute')) {
                    // Update Attribute Name
                    $args = array(
                        'name'         => $attr_name,
                        'slug'         => $attr_slug,
                        'type'         => $attr_type,
                        'order_by'     => 'menu_order',
                        'has_archives' => true,
                    );
                    
                    $updated = wc_update_attribute($attr_id_to_update, $args);
                    
                    if ($updated && !is_wp_error($updated)) {
                         $results['woo_attributes'][] = array(
                            'name'   => $attr_name,
                            'slug'   => $attr_slug,
                            'status' => 'updated_label',
                            'old_name' => $current_label,
                            'debug_info' => array(
                                'id' => $attr_id_to_update,
                                'method' => 'wc_update_attribute'
                            ),
                        );
                        // Clear cache attribute
                        delete_transient('wc_attribute_taxonomies');
                        wp_cache_delete('wc_attribute_taxonomies', 'woocommerce');
                        flush_rewrite_rules(false);
                        continue;
                    } 
                }

                $results['woo_attributes'][] = array(
                    'name'   => $attr_name,
                    'slug'   => $attr_slug,
                    'status' => 'exists',
                    'debug_info' => array(
                        'taxonomy_exists' => taxonomy_exists($taxonomy),
                        'in_wc_attributes' => $attr_exists_in_wc,
                        'checked_update' => true
                    ),
                );
                continue;
            }

            // Tạo attribute mới
            $attr_created = false;
            $attr_error = null;
            
            if (function_exists('wc_create_attribute')) {
                // Đảm bảo attribute_name và attribute_label không rỗng
                if (empty($attr_slug) || empty($attr_name)) {
                    $results['errors'][] = "Không thể tạo attribute: {$attr_name} - thiếu thông tin name/slug.";
                    continue;
                }
                
                // Sanitize attribute_name theo chuẩn WooCommerce
                // WooCommerce yêu cầu attribute_name không có tiền tố pa_ và chỉ chứa chữ cái, số, dấu gạch ngang
                // Không dùng sanitize_title vì nó có thể làm mất một số ký tự
                $clean_slug = sanitize_key($attr_slug); // sanitize_key là tốt nhất cho attribute_name
                
                // Đảm bảo không rỗng sau khi sanitize
                if (empty($clean_slug)) {
                    $results['errors'][] = "Không thể tạo attribute: {$attr_name} - slug không hợp lệ sau khi sanitize.";
                    continue;
                }
                
                // Đảm bảo attribute_label không rỗng
                $clean_label = sanitize_text_field($attr_name);
                if (empty($clean_label)) {
                    $results['errors'][] = "Không thể tạo attribute: {$attr_name} - label không hợp lệ.";
                    continue;
                }
                
                // Format args theo chuẩn WooCommerce
                // @see wc_create_attribute arguments: name, slug, type, order_by, has_archives
                $args = array(
                    'name'         => $clean_label, // Label hiển thị (args key là 'name')
                    'slug'         => $clean_slug,  // Slug (args key là 'slug')
                    'type'         => $attr_type,
                    'order_by'     => 'menu_order',
                    'has_archives' => true,
                );

                // Thử tạo attribute
                $attr_id = wc_create_attribute($args);
                
                // Debug logging
                error_log("Huy Wizard: Attempting to create attribute {$attr_name} (slug: {$clean_slug}). Result: " . print_r($attr_id, true));

                if ($attr_id && !is_wp_error($attr_id) && is_numeric($attr_id)) {
                    // Xóa cache của WooCommerce
                    delete_transient('wc_attribute_taxonomies');
                    wp_cache_delete('wc_attribute_taxonomies', 'woocommerce');
                    
                    // Đảm bảo taxonomy được register
                    if (!taxonomy_exists($taxonomy)) {
                        // Register taxonomy theo cách WooCommerce yêu cầu
                        $taxonomy_args = apply_filters('woocommerce_taxonomy_args_' . $clean_slug, array(
                            'hierarchical' => false,
                            'show_ui'      => false,
                            'query_var'    => true,
                            'rewrite'      => false,
                            'labels'       => array(
                                'name' => $attr_name,
                            ),
                        ));
                        
                        register_taxonomy(
                            $taxonomy,
                            apply_filters('woocommerce_taxonomy_objects_' . $clean_slug, array('product')),
                            $taxonomy_args
                        );
                    }
                    
                    // Trigger action
                    do_action('woocommerce_attribute_added', $attr_id);
                    
                    // Flush rewrite rules
                    flush_rewrite_rules(false);
                    
                    // Verify attribute đã được tạo
                    $verify_attr = wc_get_attribute($attr_id);
                    $taxonomy_exists_check = taxonomy_exists($taxonomy);
                    
                    if ($verify_attr || $taxonomy_exists_check) {
                        $attr_created = true;
                        $results['woo_attributes'][] = array(
                            'name'   => $attr_name,
                            'slug'   => $attr_slug,
                            'id'     => $attr_id,
                            'status' => 'created',
                            'debug_info' => array(
                                'method' => 'wc_create_attribute',
                                'verified' => !empty($verify_attr),
                                'taxonomy_exists' => $taxonomy_exists_check,
                            ),
                        );
                    } else {
                        $attr_error = "Attribute được tạo (ID: {$attr_id}) nhưng không tìm thấy khi verify.";
                        error_log("Huy Wizard: {$attr_error}");
                    }
                } else {
                    // Lấy thông tin lỗi
                    if (is_wp_error($attr_id)) {
                        $attr_error = $attr_id->get_error_message();
                        error_log("Huy Wizard: wc_create_attribute failed for {$attr_name}. Error: {$attr_error}");
                    } else {
                        $attr_error = "wc_create_attribute returned false or invalid value: " . print_r($attr_id, true);
                        error_log("Huy Wizard: {$attr_error}");
                    }
                }
            } else {
                $attr_error = "Function wc_create_attribute không tồn tại. WooCommerce có thể chưa được load đầy đủ.";
                error_log("Huy Wizard: {$attr_error}");
            }
            
            // Nếu không tạo được bằng wc_create_attribute, thử tạo trực tiếp trong database
            if (!$attr_created && !taxonomy_exists($taxonomy)) {
                global $wpdb;
                
                // Kiểm tra xem có bảng woocommerce_attribute_taxonomies không
                $attr_table = $wpdb->prefix . 'woocommerce_attribute_taxonomies';
                $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$attr_table}'") == $attr_table;
                
                if ($table_exists) {
                    // Kiểm tra attribute đã tồn tại trong bảng chưa
                    $existing_attr = $wpdb->get_row($wpdb->prepare(
                        "SELECT * FROM {$attr_table} WHERE attribute_name = %s",
                        $clean_slug
                    ));
                    
                    if (!$existing_attr) {
                        // Insert trực tiếp vào bảng woocommerce_attribute_taxonomies
                        $insert_data = array(
                            'attribute_name'    => $clean_slug,
                            'attribute_label'   => sanitize_text_field($attr_name),
                            'attribute_type'    => $attr_type,
                            'attribute_orderby' => 'menu_order',
                            'attribute_public'  => 1,
                        );
                        
                        $inserted = $wpdb->insert(
                            $attr_table,
                            $insert_data,
                            array('%s', '%s', '%s', '%s', '%d')
                        );
                        
                        if ($inserted) {
                            $new_attr_id = $wpdb->insert_id;
                            
                            // Xóa cache của WooCommerce
                            delete_transient('wc_attribute_taxonomies');
                            
                            // Đảm bảo WooCommerce nhận diện attribute mới
                            // WooCommerce cần reload attributes từ database
                            if (function_exists('wc_get_attribute_taxonomies')) {
                                // Clear cache và reload
                                wp_cache_delete('wc_attribute_taxonomies', 'woocommerce');
                            }
                            
                            // Register taxonomy theo cách WooCommerce yêu cầu
                            // Sử dụng filters của WooCommerce để đảm bảo tương thích
                            $taxonomy_args = apply_filters('woocommerce_taxonomy_args_' . $clean_slug, array(
                                'hierarchical' => false,
                                'show_ui'      => false,
                                'query_var'    => true,
                                'rewrite'      => false,
                                'labels'       => array(
                                    'name' => $attr_name,
                                ),
                            ));
                            
                            register_taxonomy(
                                $taxonomy,
                                apply_filters('woocommerce_taxonomy_objects_' . $clean_slug, array('product')),
                                $taxonomy_args
                            );
                            
                            // Trigger action để WooCommerce nhận biết
                            do_action('woocommerce_attribute_added', $new_attr_id);
                            
                            // Flush rewrite rules để đảm bảo taxonomy được nhận diện
                            flush_rewrite_rules(false);
                            
                            $attr_created = true;
                            $results['woo_attributes'][] = array(
                                'name'   => $attr_name,
                                'slug'   => $attr_slug,
                                'id'     => $new_attr_id,
                                'status' => 'created_db_direct',
                                'debug_info' => array(
                                    'method' => 'Direct DB insert',
                                    'error_original' => $attr_error,
                                    'taxonomy_registered' => taxonomy_exists($taxonomy),
                                ),
                            );
                            
                            error_log("Huy Wizard: Created attribute {$attr_name} by direct DB insert (ID: {$new_attr_id}). Taxonomy exists: " . (taxonomy_exists($taxonomy) ? 'yes' : 'no'));
                        } else {
                            $db_error = $wpdb->last_error ?: 'Unknown database error';
                            $results['errors'][] = "Không thể tạo attribute {$attr_name} bằng direct DB insert. Error: {$db_error}";
                            error_log("Huy Wizard: Direct DB insert failed for {$attr_name}. Error: {$db_error}");
                        }
                    } else {
                        // Attribute đã tồn tại trong DB
                        $attr_created = true;
                        $results['woo_attributes'][] = array(
                            'name'   => $attr_name,
                            'slug'   => $attr_slug,
                            'id'     => isset($existing_attr->attribute_id) ? $existing_attr->attribute_id : null,
                            'status' => 'exists',
                        );
                    }
                } else {
                    // Bảng không tồn tại - không thể tạo attribute
                    $results['errors'][] = "Không thể tạo attribute {$attr_name}: Bảng {$attr_table} không tồn tại. WooCommerce có thể chưa được cài đặt đúng cách.";
                    if ($attr_error) {
                        $results['errors'][] = "Lỗi ban đầu: {$attr_error}";
                    }
                }
            } elseif (!$attr_created && taxonomy_exists($taxonomy)) {
                // Taxonomy đã tồn tại
                $results['woo_attributes'][] = array(
                    'name'   => $attr_name,
                    'slug'   => $attr_slug,
                    'status' => 'exists',
                );
            } elseif (!$attr_created) {
                // Không tạo được và không tồn tại
                $results['errors'][] = "Không thể tạo attribute: {$attr_name} (pa_{$attr_slug}).";
                if ($attr_error) {
                    $results['errors'][] = "Chi tiết lỗi: {$attr_error}";
                }
            }
        }
    } else {
        $results['errors'][] = 'WooCommerce chưa được cài đặt hoặc kích hoạt.';
    }

    // ============================================
    // 2b. TẠO TERMS MẶC ĐỊNH CHO VARIATION ATTRIBUTE
    // ============================================
    if (class_exists('WooCommerce')) {
        $var_slug_raw = get_option('hn_variation_attribute_slug', 'kieu-hien-thi');
        $var_taxonomy = 'pa_' . sanitize_key($var_slug_raw); // sanitize_key chuẩn hơn sanitize_title cho slug
        
        $term_1 = get_option('hn_variation_term_1', 'Text');
        $term_2 = get_option('hn_variation_term_2', 'Text + Icon');
        
        $terms_to_create = array($term_1, $term_2);
        
        // Double check taxonomy exists
        if (taxonomy_exists($var_taxonomy)) {
            foreach ($terms_to_create as $term_name) {
                // Kiểm tra term đã tồn tại chưa
                $exists = term_exists($term_name, $var_taxonomy);
                
                if (!$exists) {
                    $res = wp_insert_term($term_name, $var_taxonomy);
                    
                    if (!is_wp_error($res)) {
                         $results['woo_attributes'][] = array(
                            'name'   => $term_name,
                            'slug'   => isset($res['term_id']) ? get_term($res['term_id'])->slug : '',
                            'status' => 'term_created',
                            'parent_attr' => $var_taxonomy
                        );
                    } else {
                        error_log("Huy Wizard: Error creating term {$term_name}: " . $res->get_error_message());
                    }
                }
            }
        }
    }

    // ============================================
    // 3. RELOAD WOOCOMMERCE ATTRIBUTES
    // ============================================
    // Đảm bảo WooCommerce nhận diện các attributes mới tạo
    if (class_exists('WooCommerce') && !empty($results['woo_attributes'])) {
        // Clear tất cả cache liên quan
        delete_transient('wc_attribute_taxonomies');
        wp_cache_delete('wc_attribute_taxonomies', 'woocommerce');
        
        // Reload attributes từ database
        if (function_exists('wc_get_attribute_taxonomies')) {
            // Force reload bằng cách clear cache và gọi lại function
            $reloaded_attrs = wc_get_attribute_taxonomies();
            error_log("Huy Wizard: Reloaded " . count($reloaded_attrs) . " WooCommerce attributes after setup");
        }
        
        // Flush rewrite rules một lần nữa để đảm bảo
        flush_rewrite_rules(false);
    }

    // ============================================
    // 4. GHI NHẬN ĐÃ SETUP
    // ============================================
    update_option('hn_wizard_auto_setup_done', true);
    update_option('hn_wizard_auto_setup_time', current_time('mysql'));

    return $results;
}

/**
 * Hook khi plugin được activate
 * Lưu ý: Hook này sẽ được đăng ký trong file chính huy-plugin-main.php
 * Vì register_activation_hook cần đường dẫn file chính của plugin
 */

/**
 * Chạy setup sau khi plugins_loaded
 */
add_action('plugins_loaded', function() {
    if (get_option('hn_wizard_activation_pending', false)) {
        delete_option('hn_wizard_activation_pending');
        
        // Chạy setup tự động
        $setup_results = hn_auto_setup_plugin();
        
        // Lưu kết quả để hiển thị trong admin
        update_option('hn_wizard_setup_results', $setup_results, false);
        
        // Set flag để hiển thị notice
        set_transient('hn_wizard_show_setup_notice', true, 300); // 5 phút
    }
}, 20); // Priority 20 để chạy sau các plugin khác

/**
 * Thêm nút "Setup lại" trong trang settings
 */
add_action('admin_init', function() {
    if (isset($_GET['hn_rerun_setup']) && current_user_can('manage_options')) {
        check_admin_referer('hn_rerun_setup');
        
        $setup_results = hn_auto_setup_plugin();
        
        // Debug: Log kết quả setup
        error_log("Huy Wizard: Setup results: " . print_r($setup_results, true));
        
        // Lưu kết quả
        $saved = update_option('hn_wizard_setup_results', $setup_results, false);
        error_log("Huy Wizard: Setup results saved: " . ($saved ? 'true' : 'false'));
        
        // Verify saved
        $verify = get_option('hn_wizard_setup_results', array());
        error_log("Huy Wizard: Verified saved results: " . print_r($verify, true));
        
        wp_redirect(add_query_arg(array(
            'page' => 'huy-product-wizard-settings',
            'hn_setup_done' => '1',
            'tab' => 'setup',
        ), admin_url('admin.php')));
        exit;
    }
});

/**
 * Hiển thị notice sau khi setup
 */
add_action('admin_notices', function() {
    if (!current_user_can('manage_options')) {
        return;
    }

    // Notice sau khi activate
    if (get_transient('hn_wizard_show_setup_notice')) {
        delete_transient('hn_wizard_show_setup_notice');
        $results = get_option('hn_wizard_setup_results', array());
        
        ?>
        <div class="notice notice-success is-dismissible">
            <h3 style="margin-top: 12px; margin-bottom: 8px;">
                ✅ HN Product Wizard đã được setup tự động
            </h3>
            <p>Plugin đã tự động tạo các dữ liệu cần thiết:</p>
            <ul style="list-style: disc; margin-left: 24px; margin-bottom: 12px;">
                <?php if (!empty($results['filebird_folders'])): ?>
                    <li><strong>FileBird Folders:</strong>
                        <?php foreach ($results['filebird_folders'] as $folder): ?>
                            <?php if (isset($folder['status']) && $folder['status'] === 'info'): ?>
                                <br>&nbsp;&nbsp;⚠️ <em><?php echo esc_html($folder['message'] ?? $folder['name']); ?></em>
                            <?php else: ?>
                                <br>&nbsp;&nbsp;• <?php echo esc_html($folder['name']); ?> 
                                <?php if (!empty($folder['id'])): ?>
                                    (ID: <?php echo esc_html($folder['id']); ?>) 
                                <?php endif; ?>
                                - <?php 
                                    if ($folder['status'] === 'created') {
                                        echo 'Đã tạo mới';
                                    } elseif ($folder['status'] === 'exists') {
                                        echo 'Đã tồn tại';
                                    } else {
                                        echo esc_html($folder['status'] ?? 'N/A');
                                    }
                                ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </li>
                <?php endif; ?>
                <?php if (!empty($results['woo_attributes'])): ?>
                    <li><strong>WooCommerce Attributes:</strong>
                        <?php foreach ($results['woo_attributes'] as $attr): ?>
                            <br>&nbsp;&nbsp;• <?php echo esc_html($attr['name']); ?> (pa_<?php echo esc_html($attr['slug']); ?>) 
                            - <?php echo esc_html($attr['status'] === 'created' ? 'Đã tạo mới' : 'Đã tồn tại'); ?>
                        <?php endforeach; ?>
                    </li>
                <?php endif; ?>
                <?php if (!empty($results['errors'])): ?>
                    <li style="color: #d63638;"><strong>Cảnh báo:</strong>
                        <?php foreach ($results['errors'] as $error): ?>
                            <br>&nbsp;&nbsp;• <?php echo esc_html($error); ?>
                        <?php endforeach; ?>
                    </li>
                <?php endif; ?>
            </ul>
            <p>
                <a href="<?php echo esc_url(admin_url('admin.php?page=huy-product-wizard-settings')); ?>" class="button button-primary">
                    Xem cấu hình
                </a>
                <a href="<?php echo esc_url(admin_url('upload.php')); ?>" class="button" style="margin-left: 10px;">
                    Mở Media Library
                </a>
            </p>
            <?php if (!empty($results['filebird_folders'])): ?>
                <?php 
                $has_info = false;
                foreach ($results['filebird_folders'] as $folder) {
                    if (isset($folder['status']) && $folder['status'] === 'info') {
                        $has_info = true;
                        break;
                    }
                }
                ?>
                <?php if ($has_info): ?>
                    <p style="margin-top: 15px; padding: 10px; background: #e7f3ff; border-left: 4px solid #2271b1; border-radius: 4px;">
                        <strong>💡 Lưu ý về FileBird:</strong><br>
                        Nếu bạn không thấy folder trong Media Library, hãy thử:<br>
                        1. Refresh lại trang Media Library (F5)<br>
                        2. Kiểm tra FileBird Settings → "Each user has his own folders" (nếu bật, folder chỉ hiển thị cho user tạo ra nó)<br>
                        3. Clear cache nếu đang dùng plugin cache
                    </p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php
    }
});
