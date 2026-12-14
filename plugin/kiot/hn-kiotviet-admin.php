<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * =========================================================================
 * 1. ĐĂNG KÝ MENU & ENQUEUE TÀI NGUYÊN ADMIN
 * =========================================================================
 */

add_action( 'admin_menu', 'kiotviet_sync_add_menu', 99 );
function kiotviet_sync_add_menu() {
    add_submenu_page(
        'woocommerce',
        'KiotViet Sync Settings',
        'KiotViet Sync',
        'manage_options',
        'kiotviet-sync-settings',
        'kiotviet_sync_render_settings_page'
    );
}

add_action( 'admin_enqueue_scripts', 'kiotviet_sync_enqueue_admin_styles' );
function kiotviet_sync_enqueue_admin_styles( $hook_suffix ) {
    if ( $hook_suffix !== 'woocommerce_page_kiotviet-sync-settings' ) {
        return;
    }
    
    $css_url  = plugin_dir_url( __FILE__ ) . 'assets/css/kiotviet-admin.css';
    $css_path = plugin_dir_path( __FILE__ ) . 'assets/css/kiotviet-admin.css';
    
    if ( file_exists( $css_path ) ) {
        wp_enqueue_style(
            'kiotviet-sync-admin-settings',
            $css_url,
            array( 'wp-admin', 'buttons', 'forms' ),
            filemtime( $css_path )
        );
    }
}

/**
 * =========================================================================
 * 2. RENDER GIAO DIỆN QUẢN TRỊ TRANG SETTINGS (TABBED UI & LOGS VIEWER)
 * =========================================================================
 */
function kiotviet_sync_render_settings_page() {
    // Xử lý lưu cài đặt
    if ( isset( $_POST['kiotviet_sync_save_settings_nonce'] ) && wp_verify_nonce( $_POST['kiotviet_sync_save_settings_nonce'], 'kiotviet_sync_save_settings' ) ) {
        update_option( 'kiotviet_client_id', sanitize_text_field( $_POST['kiotviet_client_id'] ) );
        update_option( 'kiotviet_client_secret', sanitize_text_field( $_POST['kiotviet_client_secret'] ) );
        update_option( 'kiotviet_retailer', sanitize_text_field( $_POST['kiotviet_retailer'] ) );
        update_option( 'kiotviet_branch_id', sanitize_text_field( $_POST['kiotviet_branch_id'] ) );
        update_option( 'kiotviet_sku_prefix', sanitize_text_field( $_POST['kiotviet_sku_prefix'] ) );
        
        $enable_stock   = isset( $_POST['kiotviet_enable_stock_sync'] ) ? 1 : 0;
        $enable_product = isset( $_POST['kiotviet_enable_product_sync'] ) ? 1 : 0;
        $enable_order   = isset( $_POST['kiotviet_enable_order_sync'] ) ? 1 : 0;
        
        update_option( 'kiotviet_enable_stock_sync', $enable_stock );
        update_option( 'kiotviet_enable_product_sync', $enable_product );
        update_option( 'kiotviet_enable_order_sync', $enable_order );
        
        $statuses = isset( $_POST['kiotviet_sync_statuses'] ) ? array_map( 'sanitize_text_field', $_POST['kiotviet_sync_statuses'] ) : array();
        update_option( 'kiotviet_sync_statuses', $statuses );
        
        echo '<div class="notice notice-success is-dismissible"><p><strong>Đã lưu cấu hình KiotViet thành công!</strong></p></div>';
        
        delete_transient( 'kiotviet_access_token' );
        delete_option( 'kiotviet_default_branch_id' );
    }
    
    $client_id      = get_option( 'kiotviet_client_id', '' );
    $client_secret  = get_option( 'kiotviet_client_secret', '' );
    $retailer       = get_option( 'kiotviet_retailer', '' );
    $branch_id      = get_option( 'kiotviet_branch_id', '' );
    $sku_prefix     = get_option( 'kiotviet_sku_prefix', '' );
    $enable_stock   = get_option( 'kiotviet_enable_stock_sync', 1 );
    $enable_product = get_option( 'kiotviet_enable_product_sync', 1 );
    $enable_order   = get_option( 'kiotviet_enable_order_sync', 0 );
    $sync_statuses  = get_option( 'kiotviet_sync_statuses', array( 'processing' ) );
    
    $available_statuses = array(
        'pending'    => 'Chờ thanh toán (Pending)',
        'processing' => 'Đang xử lý (Processing)',
        'on-hold'    => 'Tạm giữ (On-hold)',
        'completed'  => 'Đã hoàn thành (Completed)',
    );
    
    $logs = get_option( 'kiotviet_sync_logs', array() );
    ?>
    <div class="wrap kiotviet-sync-wrap">
        <h1 style="font-size: 24px; font-weight: 600; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <span class="dashicons dashicons-update" style="font-size: 28px; width:28px; height:28px; color: #0085ba;"></span>
            HN KiotViet Sync Premium
        </h1>
        
        <!-- Tab Navigation -->
        <h2 class="nav-tab-wrapper wp-clearfix" style="margin-bottom: 20px;">
            <a href="#tab-settings" class="nav-tab nav-tab-active" onclick="kiotvietSwitchTab(event, 'tab-settings')">Cấu hình kết nối</a>
            <a href="#tab-logs" class="nav-tab" onclick="kiotvietSwitchTab(event, 'tab-logs')">Lịch sử đồng bộ (Logs)</a>
        </h2>
        
        <!-- TAB 1: SETTINGS -->
        <div id="tab-settings" class="kiotviet-tab-content">
            <div class="card" style="background: #fff; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); padding: 20px; border-radius: 4px; margin-bottom: 20px;">
                <form method="post" action="">
                    <?php wp_nonce_field( 'kiotviet_sync_save_settings', 'kiotviet_sync_save_settings_nonce' ); ?>
                    
                    <table class="form-table" role="presentation">
                        <tbody>
                            <tr>
                                <th scope="row"><label for="kiotviet_client_id">Client ID</label></th>
                                <td>
                                    <input name="kiotviet_client_id" type="text" id="kiotviet_client_id" value="<?php echo esc_attr( $client_id ); ?>" class="regular-text" required placeholder="Ví dụ: 8e5f2b87-...">
                                    <p class="description">Lấy từ KiotViet -> Thiết lập cửa hàng -> Thiết lập kết nối API.</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="kiotviet_client_secret">Mã bảo mật (Client Secret)</label></th>
                                <td>
                                    <input name="kiotviet_client_secret" type="password" id="kiotviet_client_secret" value="<?php echo esc_attr( $client_secret ); ?>" class="regular-text" required placeholder="••••••••••••••••">
                                    <p class="description">Mã bảo mật ứng dụng lấy tại Thiết lập kết nối API KiotViet.</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="kiotviet_retailer">Tên gian hàng (Retailer)</label></th>
                                <td>
                                    <input name="kiotviet_retailer" type="text" id="kiotviet_retailer" value="<?php echo esc_attr( $retailer ); ?>" class="regular-text" required placeholder="Ví dụ: mystore">
                                    <p class="description">Tên cửa hàng viết liền không dấu trong URL quản trị (Ví dụ: URL là <code>https://<strong>homenest</strong>.kiotviet.vn</code> thì nhập là <code>homenest</code>).</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="kiotviet_branch_id">Mã chi nhánh (Branch ID)</label></th>
                                <td>
                                    <input name="kiotviet_branch_id" type="text" id="kiotviet_branch_id" value="<?php echo esc_attr( $branch_id ); ?>" class="regular-text" placeholder="Ví dụ: 640105">
                                    <p class="description">Nhập mã chi nhánh muốn đồng bộ. Bấm nút "Kiểm tra kết nối" bên dưới để quét danh sách ID chi nhánh.</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="kiotviet_sku_prefix">Lọc theo tiền tố SKU</label></th>
                                <td>
                                    <input name="kiotviet_sku_prefix" type="text" id="kiotviet_sku_prefix" value="<?php echo esc_attr( $sku_prefix ); ?>" class="regular-text" placeholder="Ví dụ: WEBMIRA-EMB-">
                                    <p class="description">Chỉ đồng bộ sản phẩm/biến thể có mã SKU bắt đầu bằng tiền tố này (Ví dụ: <code>WEBMIRA-EMB-</code>). Để trống nếu muốn đồng bộ toàn bộ.</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Tính năng hoạt động</th>
                                <td>
                                    <fieldset>
                                        <label style="display: block; margin-bottom: 12px;">
                                            <input name="kiotviet_enable_stock_sync" type="checkbox" value="1" <?php checked( $enable_stock, 1 ); ?>>
                                            <strong>Đồng bộ tồn kho (Stock)</strong>
                                            <p class="description" style="margin: 3px 0 0 0;">Tự động đồng bộ số lượng tồn kho giữa 2 hệ thống.</p>
                                        </label>
                                        <label style="display: block; margin-bottom: 12px;">
                                            <input name="kiotviet_enable_product_sync" type="checkbox" value="1" <?php checked( $enable_product, 1 ); ?>>
                                            <strong>Đồng bộ sản phẩm mới (Product & Variation)</strong>
                                            <p class="description" style="margin: 3px 0 0 0;">Tự động tạo và cập nhật tên, mô tả, giá, ảnh, thuộc tính sản phẩm từ KiotViet sang WooCommerce.</p>
                                        </label>
                                        <label style="display: block; margin-bottom: 12px;">
                                            <input name="kiotviet_enable_order_sync" type="checkbox" id="kiotviet_toggle_order_sync" value="1" <?php checked( $enable_order, 1 ); ?>>
                                            <strong>Đồng bộ đơn hàng (Order/Invoice)</strong>
                                            <p class="description" style="margin: 3px 0 0 0;">Tự động đẩy đơn hàng &amp; ghi chú thiết kế từ WooCommerce sang KiotViet.</p>
                                        </label>
                                    </fieldset>
                                </td>
                            </tr>
                            
                            <tr class="kiotviet-order-sync-row" style="display: none;">
                                <th scope="row">Trạng thái đơn hàng đồng bộ</th>
                                <td>
                                    <fieldset>
                                        <?php foreach ( $available_statuses as $slug => $label ) : ?>
                                            <label style="display: block; margin-bottom: 8px;">
                                                <input name="kiotviet_sync_statuses[]" type="checkbox" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, $sync_statuses, true ) ); ?>>
                                                <?php echo esc_html( $label ); ?>
                                            </label>
                                        <?php endforeach; ?>
                                        <p class="description">Đơn hàng WooCommerce sẽ tự động đẩy sang KiotViet khi chuyển sang các trạng thái này.</p>
                                    </fieldset>
                                </td>
                            </tr>
                            
                            <!-- ĐỒNG BỘ TỰ ĐỘNG (WEBHOOK) -->
                            <tr>
                                <th scope="row">Đồng bộ tự động 2 chiều (Webhook)</th>
                                <td>
                                    <?php
                                    $webhook_registered = get_option( 'kiotviet_webhook_registered', false );
                                    $webhook_url        = get_rest_url( null, '/kiotviet-sync/v1/webhook' );
                                    ?>
                                    <div style="display: flex; flex-direction: column; gap: 8px;">
                                        <div>
                                            Trạng thái: 
                                            <?php if ( $webhook_registered ) : ?>
                                                <span style="color: #46b450; font-weight: bold;">✓ Đang hoạt động (Đã kết nối Webhook theo các tính năng đã bật)</span>
                                            <?php else : ?>
                                                <span style="color: #cca300; font-weight: bold;">⚠ Chưa kích hoạt</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="webhook-url-box">
                                            Webhook URL: <?php echo esc_url( $webhook_url ); ?>
                                        </div>
                                        <div style="margin-top: 5px;">
                                            <button type="button" id="kiotviet_reg_webhook_btn" class="button button-secondary">
                                                <span class="spinner-inline-webhook" style="display: none; margin-right: 5px;">⏳</span>
                                                Kích hoạt đồng bộ tự động 2 chiều (Đăng ký Webhook)
                                            </button>
                                        </div>
                                        <p class="description">Khi kích hoạt, các sự kiện biến động (tồn kho, đơn hàng, sản phẩm) của tính năng đã chọn sẽ tự động cập nhật thời gian thực về Website.</p>
                                    </div>
                                </td>
                            </tr>

                            <!-- ĐỒNG BỘ THỦ CÔNG -->
                            <tr>
                                <th scope="row">Đồng bộ tồn kho thủ công</th>
                                <td>
                                    <button type="button" id="kiotviet_manual_sync_btn" class="button button-secondary">
                                        <span class="spinner-inline-manual" style="display: none; margin-right: 5px;">⏳</span>
                                        Đồng bộ toàn bộ tồn kho từ KiotViet về WooCommerce
                                    </button>
                                    <div id="kiotviet_manual_sync_progress" style="display:none; margin-top: 10px; padding: 10px; background: #fafafa; border: 1px dashed #ccc; border-radius: 4px;">
                                        <p id="kiotviet_manual_sync_status" style="margin: 0; font-weight: bold; font-size: 12px; color: #333;"></p>
                                        <div style="width: 100%; background: #ddd; height: 10px; border-radius: 5px; margin-top: 8px; overflow: hidden;">
                                            <div id="kiotviet_manual_sync_bar" style="width: 0%; background: #007cba; height: 100%; transition: width 0.3s;"></div>
                                        </div>
                                    </div>
                                    <p class="description">Đồng bộ thủ công số lượng tồn kho của toàn bộ sản phẩm và biến thể từ KiotViet về Website dựa trên mã SKU.</p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">Đồng bộ sản phẩm thủ công</th>
                                <td>
                                    <button type="button" id="kiotviet_manual_sync_products_btn" class="button button-secondary">
                                        <span class="spinner-inline-manual-products" style="display: none; margin-right: 5px;">⏳</span>
                                        Đồng bộ toàn bộ sản phẩm &amp; biến thể từ KiotViet về WooCommerce
                                    </button>
                                    <div id="kiotviet_manual_sync_products_progress" style="display:none; margin-top: 10px; padding: 10px; background: #fafafa; border: 1px dashed #ccc; border-radius: 4px;">
                                        <p id="kiotviet_manual_sync_products_status" style="margin: 0; font-weight: bold; font-size: 12px; color: #333;"></p>
                                        <div style="width: 100%; background: #ddd; height: 10px; border-radius: 5px; margin-top: 8px; overflow: hidden;">
                                            <div id="kiotviet_manual_sync_products_bar" style="width: 0%; background: #007cba; height: 100%; transition: width 0.3s;"></div>
                                        </div>
                                    </div>
                                    <p class="description">Tải và tự động tạo mới/cập nhật toàn bộ sản phẩm chính, thuộc tính, hình ảnh và tất cả biến thể con (Size, Màu sắc...) từ KiotViet sang WooCommerce.</p>
                                </td>
                            </tr>
                            
                            <!-- CHẠY THỬ NGHIỆM ĐƠN HÀNG MÔ PHỎNG -->
                            <tr class="kiotviet-order-sync-row" style="display: none;">
                                <th scope="row">Chạy thử nghiệm mô phỏng (Mock Test)</th>
                                <td>
                                    <button type="button" id="kiotviet_mock_test_btn" class="button button-secondary" style="background: #eef9ff; color: #004085; border-color: #b8ecff;">
                                        <span class="spinner-inline-mock" style="display: none; margin-right: 5px;">⏳</span>
                                        Tạo &amp; đồng bộ đơn hàng test (Có ghi chú Wizard)
                                    </button>
                                    <p class="description">Hệ thống sẽ tự động tạo một sản phẩm ảo (SKU: <code>TEST-WIZARD-SKU</code>), một đơn hàng ảo kèm đầy đủ ghi chú thiết kế (màu thêu, nội dung thêu, ảnh thiết kế) và đẩy thử sang KiotViet của khách để kiểm tra toàn bộ luồng hoạt động.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <div style="margin-top: 20px; display: flex; gap: 10px; align-items: center;">
                        <input type="submit" name="submit" id="submit" class="button button-primary" value="Lưu thay đổi">
                        <button type="button" id="kiotviet_test_conn_btn" class="button button-secondary">
                            <span class="spinner-inline" style="display: none; margin-right: 5px;">⏳</span>
                            Kiểm tra kết nối & Lấy chi nhánh
                        </button>
                    </div>
                </form>
            </div>
            
            <div id="kiotviet_test_result" style="display: none; padding: 15px; border-radius: 4px; margin-top: 15px;"></div>
        </div>
        
        <!-- TAB 2: LOGS VIEWER -->
        <div id="tab-logs" class="kiotviet-tab-content" style="display: none;">
            <div class="card" style="background: #fff; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); padding: 20px; border-radius: 4px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h2 style="margin: 0; font-size: 16px;">Nhật ký hoạt động (50 bản ghi gần nhất)</h2>
                    <button type="button" id="kiotviet_clear_logs_btn" class="button button-link-delete" style="color: #b32d2e;">Xoá sạch nhật ký</button>
                </div>
                
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th style="width: 20%;">Thời gian</th>
                            <th style="width: 15%;">Đơn hàng / Sản phẩm</th>
                            <th style="width: 15%;">Trạng thái</th>
                            <th style="width: 50%;">Nội dung chi tiết</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $logs ) ) : ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #999;">Chưa có hoạt động đồng bộ nào được ghi nhận.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $logs as $log ) : ?>
                                <tr>
                                    <td><?php echo esc_html( $log['timestamp'] ); ?></td>
                                    <td>
                                        <?php 
                                        if ( $log['order_id'] > 0 ) : 
                                            $link_id = $log['order_id'];
                                            if ( get_post_type( $link_id ) === 'product_variation' ) {
                                                $parent_var_post = get_post( $link_id );
                                                $parent_id = $parent_var_post ? (int) $parent_var_post->post_parent : 0;
                                                if ( $parent_id ) {
                                                    $link_id = $parent_id;
                                                }
                                            }
                                            $edit_link = get_edit_post_link( $link_id );
                                            if ( $edit_link ) :
                                            ?>
                                                <a href="<?php echo esc_url( $edit_link ); ?>" target="_blank">
                                                    #<?php echo esc_html( $log['order_id'] ); ?>
                                                </a>
                                            <?php else : ?>
                                                #<?php echo esc_html( $log['order_id'] ); ?>
                                            <?php 
                                            endif;
                                        else : 
                                        ?>
                                            N/A
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ( $log['type'] === 'success' ) : ?>
                                            <span style="background: #e7f6ec; color: #0f5132; padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: bold;">Thành công</span>
                                        <?php elseif ( $log['type'] === 'error' ) : ?>
                                            <span style="background: #fdf2f2; color: #9c1c1c; padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: bold;">Lỗi</span>
                                        <?php else : ?>
                                            <span style="background: #eef9ff; color: #004085; padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: bold;">Thông tin</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html( $log['message'] ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script type="text/javascript">
    function kiotvietSwitchTab(evt, tabId) {
        evt.preventDefault();
        jQuery('.kiotviet-sync-wrap .nav-tab').removeClass('nav-tab-active');
        jQuery(evt.currentTarget).addClass('nav-tab-active');
        jQuery('.kiotviet-sync-wrap .kiotviet-tab-content').hide();
        jQuery('#' + tabId).show();
    }
    
    jQuery(document).ready(function($) {
        // Toggle hiển thị cấu hình đơn hàng dựa trên checkbox đồng bộ đơn hàng
        function toggleOrderSyncFields() {
            if ($('#kiotviet_toggle_order_sync').is(':checked')) {
                $('.kiotviet-order-sync-row').show();
            } else {
                $('.kiotviet-order-sync-row').hide();
            }
        }
        $('#kiotviet_toggle_order_sync').on('change', toggleOrderSyncFields);
        toggleOrderSyncFields(); // Chạy khi load trang

        // AJAX test kết nối
        $('#kiotviet_test_conn_btn').on('click', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $spinner = $btn.find('.spinner-inline');
            var $result = $('#kiotviet_test_result');
            
            $btn.prop('disabled', true);
            $spinner.show();
            $result.hide().removeClass('notice notice-success notice-error');
            
            var data = {
                action: 'kiotviet_test_connection',
                security: '<?php echo wp_create_nonce( "kiotviet_sync_nonce" ); ?>',
                client_id: $('#kiotviet_client_id').val(),
                client_secret: $('#kiotviet_client_secret').val(),
                retailer: $('#kiotviet_retailer').val()
            };
            
            $.post(ajaxurl, data, function(response) {
                $btn.prop('disabled', false);
                $spinner.hide();
                
                $result.show();
                if (response.success) {
                    $result.addClass('notice notice-success').html('<p style="font-weight:bold;color:#46b450;margin:0 0 10px 0;">✓ ' + response.data.message + '</p>');
                    if (response.data.branches && response.data.branches.length > 0) {
                        var listHtml = '<p><strong>Danh sách chi nhánh hoạt động:</strong></p><ul style="list-style:disc;padding-left:20px;margin:5px 0;">';
                        $.each(response.data.branches, function(i, br) {
                            listHtml += '<li><strong>' + br.name + '</strong> - ID: <code>' + br.id + '</code></li>';
                        });
                        listHtml += '</ul><p style="font-size:12px;color:#666;margin:10px 0 0 0;">Bạn hãy sao chép Mã chi nhánh (ID) dán vào ô "Mã chi nhánh" bên trên.</p>';
                        $result.append(listHtml);
                    }
                } else {
                    $result.addClass('notice notice-error').html('<p style="font-weight:bold;color:#dc3232;margin:0;">✗ Lỗi kết nối: ' + response.data.message + '</p>');
                }
            }).fail(function(xhr, status, error) {
                $btn.prop('disabled', false);
                $spinner.hide();
                var errHtml = '<p style="font-weight:bold;color:#dc3232;margin:0;">✗ Lỗi mạng hoặc máy chủ không phản hồi.</p>';
                errHtml += '<p style="font-size:12px;color:#666;margin:5px 0 0 0;">HTTP Status: ' + xhr.status + ' (' + xhr.statusText + ')</p>';
                if (xhr.responseText) {
                    errHtml += '<pre style="font-size:11px;background:#f9f9f9;padding:5px;border:1px solid #ccc;margin-top:5px;max-height:100px;overflow:auto;">' + xhr.responseText.substring(0, 300) + '...</pre>';
                }
                $result.show().addClass('notice notice-error').html(errHtml);
            });
        });

        // AJAX đăng ký Webhook
        $('#kiotviet_reg_webhook_btn').on('click', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $spinner = $btn.find('.spinner-inline-webhook');
            
            $btn.prop('disabled', true);
            $spinner.show();
            
            var data = {
                action: 'kiotviet_register_webhook',
                security: '<?php echo wp_create_nonce( "kiotviet_sync_nonce" ); ?>'
            };
            
            $.post(ajaxurl, data, function(response) {
                $btn.prop('disabled', false);
                $spinner.hide();
                
                if (response.success) {
                    alert('✓ ' + response.data.message);
                    location.reload();
                } else {
                    alert('✗ Thất bại: ' + response.data.message);
                }
            }).fail(function(xhr, status, error) {
                $btn.prop('disabled', false);
                $spinner.hide();
                var msg = '✗ Lỗi mạng hoặc máy chủ không phản hồi.\n';
                msg += 'HTTP Status: ' + xhr.status + ' (' + xhr.statusText + ')\n';
                if (xhr.responseText) {
                    msg += 'Chi tiết: ' + xhr.responseText.substring(0, 200) + '...';
                }
                alert(msg);
            });
        });

        // AJAX đồng bộ thủ công
        $('#kiotviet_manual_sync_btn').on('click', function(e) {
            e.preventDefault();
            if(!confirm('Bạn có chắc muốn đồng bộ tồn kho thủ công của tất cả sản phẩm? Quá trình này có thể mất vài phút.')) return;
            
            var $btn = $(this);
            var $spinner = $btn.find('.spinner-inline-manual');
            var $progress = $('#kiotviet_manual_sync_progress');
            var $status = $('#kiotviet_manual_sync_status');
            var $bar = $('#kiotviet_manual_sync_bar');
            
            $btn.prop('disabled', true);
            $spinner.show();
            $progress.show();
            $bar.css('width', '0%');
            
            var page = 0;
            var totalProcessed = 0;
            
            function syncNextPage() {
                $status.text('Đang đồng bộ trang ' + (page + 1) + '...');
                $.post(ajaxurl, {
                    action: 'kiotviet_manual_sync_stock',
                    security: '<?php echo wp_create_nonce( "kiotviet_sync_nonce" ); ?>',
                    page: page
                }, function(response) {
                    if (response.success) {
                        totalProcessed += response.data.total_processed;
                        $status.text(response.data.message);
                        
                        var pct = Math.min(100, (page + 1) * 10);
                        if (!response.data.has_more) {
                            pct = 100;
                        }
                        $bar.css('width', pct + '%');
                        
                        if (response.data.has_more) {
                            page++;
                            syncNextPage();
                        } else {
                            $btn.prop('disabled', false);
                            $spinner.hide();
                            $status.text('✓ ' + response.data.message + ' (Tổng cộng đã kiểm tra ' + totalProcessed + ' sản phẩm).');
                            alert('✓ ' + response.data.message);
                        }
                    } else {
                        $btn.prop('disabled', false);
                        $spinner.hide();
                        $status.text('✗ Lỗi: ' + response.data.message);
                        alert('✗ Lỗi đồng bộ: ' + response.data.message);
                    }
                }).fail(function(xhr, status, error) {
                    $btn.prop('disabled', false);
                    $spinner.hide();
                    var msg = 'HTTP Status: ' + xhr.status + ' (' + xhr.statusText + ')\n';
                    if (xhr.responseText) {
                        msg += 'Phản hồi từ server: ' + xhr.responseText.substring(0, 1000);
                    }
                    $status.html('<span style="color:#dc3232;font-weight:bold;">✗ Lỗi đồng bộ (Click vào ô dưới để copy lỗi):</span><br><textarea style="width:100%;height:120px;margin-top:10px;font-family:monospace;font-size:12px;background:#fff8f8;border:1px solid #dc3232;padding:10px;border-radius:4px;" readonly onclick="this.select()">' + msg + '</textarea>');
                });
            }
            
            syncNextPage();
        });

        // AJAX đồng bộ sản phẩm thủ công
        $('#kiotviet_manual_sync_products_btn').on('click', function(e) {
            e.preventDefault();
            if(!confirm('Bạn có chắc muốn đồng bộ sản phẩm thủ công từ KiotViet về Web? Quá trình này sẽ tạo mới/cập nhật sản phẩm, biến thể, hình ảnh và có thể mất vài phút.')) return;
            
            var $btn = $(this);
            var $spinner = $btn.find('.spinner-inline-manual-products');
            var $progress = $('#kiotviet_manual_sync_products_progress');
            var $status = $('#kiotviet_manual_sync_products_status');
            var $bar = $('#kiotviet_manual_sync_products_bar');
            
            $btn.prop('disabled', true);
            $spinner.show();
            $progress.show();
            $bar.css('width', '0%');
            
            var page = 0;
            var totalProcessed = 0;
            
            function syncNextProductsPage() {
                $status.text('Đang đồng bộ sản phẩm trang ' + (page + 1) + '...');
                $.post(ajaxurl, {
                    action: 'kiotviet_manual_sync_products',
                    security: '<?php echo wp_create_nonce( "kiotviet_sync_nonce" ); ?>',
                    page: page
                }, function(response) {
                    if (response.success) {
                        totalProcessed += response.data.total_processed;
                        $status.text(response.data.message);
                        
                        var pct = Math.min(100, (page + 1) * 10);
                        if (!response.data.has_more) {
                            pct = 100;
                        }
                        $bar.css('width', pct + '%');
                        
                        if (response.data.has_more) {
                            page++;
                            syncNextProductsPage();
                        } else {
                            $btn.prop('disabled', false);
                            $spinner.hide();
                            $status.text('✓ ' + response.data.message + ' (Tổng cộng đã kiểm tra ' + totalProcessed + ' sản phẩm).');
                            alert('✓ ' + response.data.message);
                            location.reload();
                        }
                    } else {
                        $btn.prop('disabled', false);
                        $spinner.hide();
                        $status.text('✗ Lỗi: ' + response.data.message);
                        alert('✗ Lỗi đồng bộ: ' + response.data.message);
                    }
                }).fail(function(xhr, status, error) {
                    $btn.prop('disabled', false);
                    $spinner.hide();
                    var msg = 'HTTP Status: ' + xhr.status + ' (' + xhr.statusText + ')\n';
                    if (xhr.responseText) {
                        var resp = xhr.responseText;
                        var fatalIndex = resp.indexOf('FATAL PHP:');
                        if (fatalIndex !== -1) {
                            msg += resp.substring(fatalIndex);
                        } else {
                            msg += 'Phản hồi từ server: ' + resp.substring(0, 1000);
                        }
                    }
                    $status.html('<span style="color:#dc3232;font-weight:bold;">✗ Lỗi đồng bộ (Click vào ô dưới để copy lỗi):</span><br><textarea style="width:100%;height:150px;margin-top:10px;font-family:monospace;font-size:12px;background:#fff8f8;border:1px solid #dc3232;padding:10px;border-radius:4px;" readonly onclick="this.select()">' + msg + '</textarea>');
                });
            }
            
            syncNextProductsPage();
        });

        // AJAX test mock order
        $('#kiotviet_mock_test_btn').on('click', function(e) {
            e.preventDefault();
            if(!confirm('Hệ thống sẽ tạo 1 đơn hàng ảo trên web và đẩy sang KiotViet của khách. Bạn có muốn tiếp tục?')) return;
            
            var $btn = $(this);
            var $spinner = $btn.find('.spinner-inline-mock');
            
            $btn.prop('disabled', true);
            $spinner.show();
            
            var data = {
                action: 'kiotviet_mock_test_order',
                security: '<?php echo wp_create_nonce( "kiotviet_sync_nonce" ); ?>'
            };
            
            $.post(ajaxurl, data, function(response) {
                $btn.prop('disabled', false);
                $spinner.hide();
                
                if (response.success) {
                    alert('✓ ' + response.data.message);
                    location.reload();
                } else {
                    alert('✗ Thất bại: ' + response.data.message);
                }
            }).fail(function(xhr, status, error) {
                $btn.prop('disabled', false);
                $spinner.hide();
                var msg = '✗ Lỗi mạng hoặc máy chủ không phản hồi.\n';
                msg += 'HTTP Status: ' + xhr.status + ' (' + xhr.statusText + ')\n';
                if (xhr.responseText) {
                    msg += 'Chi tiết: ' + xhr.responseText.substring(0, 200) + '...';
                }
                alert(msg);
            });
        });

        // AJAX xoá logs
        $('#kiotviet_clear_logs_btn').on('click', function(e) {
            e.preventDefault();
            if(!confirm('Bạn có chắc muốn xoá toàn bộ lịch sử đồng bộ?')) return;
            var $btn = $(this);
            $btn.prop('disabled', true);
            
            var data = {
                action: 'kiotviet_clear_logs',
                security: '<?php echo wp_create_nonce( "kiotviet_sync_nonce" ); ?>'
            };
            
            $.post(ajaxurl, data, function(response) {
                $btn.prop('disabled', false);
                if (response.success) {
                    location.reload();
                }
            });
        });
    });
    </script>
    <?php
}

/**
 * =========================================================================
 * 3. HÀM XỬ LÝ CÁC YÊU CẦU AJAX TỪ ADMIN
 * =========================================================================
 */

add_action( 'wp_ajax_kiotviet_test_connection', 'kiotviet_ajax_test_connection_handler' );
function kiotviet_ajax_test_connection_handler() {
    check_ajax_referer( 'kiotviet_sync_nonce', 'security' );
    
    $client_id     = isset( $_POST['client_id'] ) ? sanitize_text_field( $_POST['client_id'] ) : '';
    $client_secret = isset( $_POST['client_secret'] ) ? sanitize_text_field( $_POST['client_secret'] ) : '';
    $retailer      = isset( $_POST['retailer'] ) ? sanitize_text_field( $_POST['retailer'] ) : '';
    
    if ( empty( $client_id ) || empty( $client_secret ) || empty( $retailer ) ) {
        wp_send_json_error( array( 'message' => 'Vui lòng điền đầy đủ thông tin để kiểm tra.' ) );
    }
    
    $token_url = 'https://id.kiotviet.vn/connect/token';
    $response = wp_remote_post( $token_url, array(
        'headers' => array( 'Content-Type' => 'application/x-www-form-urlencoded' ),
        'body'    => array(
            'scopes'        => 'PublicApi.Access',
            'grant_type'    => 'client_credentials',
            'client_id'     => $client_id,
            'client_secret' => $client_secret,
        ),
        'timeout' => 15,
    ) );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error( array( 'message' => 'Lỗi kết nối: ' . $response->get_error_message() ) );
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );

    if ( $code !== 200 ) {
        wp_send_json_error( array( 'message' => 'Lỗi xác thực (HTTP ' . $code . '): ' . $body ) );
    }

    $data = json_decode( $body, true );
    $access_token = isset( $data['access_token'] ) ? $data['access_token'] : '';

    if ( empty( $access_token ) ) {
        wp_send_json_error( array( 'message' => 'Không tìm thấy Access Token.' ) );
    }

    $branches_url = 'https://public.kiotapi.com/branches';
    $br_response = wp_remote_get( $branches_url, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $access_token,
            'Retailer'      => $retailer,
            'Content-Type'  => 'application/json',
        ),
        'timeout' => 15,
    ) );

    if ( is_wp_error( $br_response ) ) {
        wp_send_json_success( array( 'message' => 'Kết nối thành công nhưng không lấy được chi nhánh: ' . $br_response->get_error_message(), 'branches' => [] ) );
    }

    $br_code = wp_remote_retrieve_response_code( $br_response );
    $br_body = wp_remote_retrieve_body( $br_response );

    if ( $br_code !== 200 ) {
        wp_send_json_success( array( 'message' => 'Kết nối thành công nhưng không lấy được chi nhánh (HTTP ' . $br_code . '): ' . $br_body, 'branches' => [] ) );
    }

    $br_data = json_decode( $br_body, true );
    $branches = isset( $br_data['data'] ) ? $br_data['data'] : array();

    $branch_list = array();
    foreach ( $branches as $branch ) {
        $branch_list[] = array(
            'id'   => $branch['id'],
            'name' => $branch['branchName'],
        );
    }

    global $wpdb;
    $diag_results = $wpdb->get_results( "
        SELECT p.ID, p.post_title, p.post_type, p.post_status, pm.meta_value as sku 
        FROM $wpdb->posts p 
        LEFT JOIN $wpdb->postmeta pm ON p.ID = pm.post_id 
        WHERE pm.meta_key = '_sku' AND pm.meta_value LIKE '%WEBMIRA-EMB-Test%'
    " );
    
    $diag_message = '';
    if ( ! empty( $diag_results ) ) {
        $diag_message .= " | Chẩn đoán SKU: Tìm thấy " . count($diag_results) . " sản phẩm liên quan: ";
        foreach ( $diag_results as $res ) {
            $diag_message .= " [ID #{$res->ID}: SKU '{$res->sku}', Loại: {$res->post_type}, Trạng thái: {$res->post_status}]";
        }
    } else {
        $diag_message .= " | Chẩn đoán SKU: Không tìm thấy sản phẩm nào trùng SKU 'WEBMIRA-EMB-Test'.";
    }
    
    // Gọi KiotViet API để chẩn đoán xem SKU WEBMIRA-EMB-Test trả về dữ liệu gì
    $kv_diag = "";
    if ( ! empty( $access_token ) ) {
        $diag_url = 'https://public.kiotapi.com/products/code/' . urlencode( 'WEBMIRA-EMB-Test' );
        $diag_response = wp_remote_get( $diag_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $access_token,
                'Retailer'      => $retailer,
                'Content-Type'  => 'application/json',
            ),
            'timeout' => 15,
        ) );
        if ( is_wp_error( $diag_response ) ) {
            $kv_diag = " | Lỗi kết nối KiotViet: " . $diag_response->get_error_message();
        } else {
            $diag_code = wp_remote_retrieve_response_code( $diag_response );
            $diag_body = wp_remote_retrieve_body( $diag_response );
            if ( $diag_code === 200 ) {
                $diag_data = json_decode( $diag_body, true );
                $kv_diag = " | KiotViet API: ID: " . ($diag_data['id'] ?? 'null') . ", Code: " . ($diag_data['code'] ?? 'null') . ", masterCode: " . ($diag_data['masterCode'] ?? 'null') . ", masterProductId: " . ($diag_data['masterProductId'] ?? 'null');
            } else {
                $kv_diag = " | KiotViet API trả về HTTP {$diag_code}";
            }
        }
        
        // Chẩn đoán Trang 11 (currentItem = 110)
        $p11_url = 'https://public.kiotapi.com/products?pageSize=10&currentItem=110';
        $p11_response = wp_remote_get( $p11_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $access_token,
                'Retailer'      => $retailer,
                'Content-Type'  => 'application/json',
            ),
            'timeout' => 15,
        ) );
        if ( ! is_wp_error( $p11_response ) && wp_remote_retrieve_response_code( $p11_response ) === 200 ) {
            $p11_data = json_decode( wp_remote_retrieve_body( $p11_response ), true );
            $p11_products = $p11_data['data'] ?? array();
            $kv_diag .= " | SP Trang 11: ";
            foreach ( $p11_products as $dp ) {
                $kv_diag .= " [ID #{$dp['id']}: '{$dp['name']}' ({$dp['code']})]";
            }
        } else {
            $kv_diag .= " | Lỗi lấy sản phẩm Trang 11.";
        }
    }
    
    // Đọc thêm 5 dòng logs gần nhất từ Database
    $logs = get_option( 'kiotviet_sync_logs', array() );
    if ( ! empty( $logs ) ) {
        $kv_diag .= " | Logs gần nhất: ";
        $count = 0;
        foreach ( $logs as $l ) {
            if ( $count++ >= 5 ) break;
            $kv_diag .= " [{$l['type']}: {$l['message']}]";
        }
    }

    // Đọc các dòng lỗi Fatal gần nhất từ debug.log hoặc php_error.log
    $error_log_content = "";
    $debug_log_path = WP_CONTENT_DIR . '/debug.log';
    if ( file_exists( $debug_log_path ) && is_readable( $debug_log_path ) ) {
        $file = @file( $debug_log_path );
        if ( ! empty( $file ) ) {
            $error_log_content .= " | debug.log: ";
            $lines = array_slice( $file, -8 );
            foreach ( $lines as $line ) {
                $error_log_content .= trim( $line ) . " || ";
            }
        }
    }
    
    $ini_log_path = ini_get( 'error_log' );
    if ( ! empty( $ini_log_path ) && file_exists( $ini_log_path ) && is_readable( $ini_log_path ) ) {
        $file = @file( $ini_log_path );
        if ( ! empty( $file ) ) {
            $error_log_content .= " | php_error.log: ";
            $lines = array_slice( $file, -8 );
            foreach ( $lines as $line ) {
                $error_log_content .= trim( $line ) . " || ";
            }
        }
    }

    // Quét thêm các tệp error_log cục bộ trong thư mục WordPress (rất phổ biến trên cPanel/DirectAdmin)
    $local_log_paths = array(
        ABSPATH . 'error_log',
        ABSPATH . 'wp-admin/error_log',
        plugin_dir_path( __FILE__ ) . 'error_log',
    );
    foreach ( $local_log_paths as $path ) {
        if ( file_exists( $path ) && is_readable( $path ) ) {
            $file = @file( $path );
            if ( ! empty( $file ) ) {
                $error_log_content .= " | " . basename( dirname( $path ) ) . "/" . basename( $path ) . ": ";
                $lines = array_slice( $file, -8 );
                foreach ( $lines as $line ) {
                    $error_log_content .= trim( $line ) . " || ";
                }
            }
        }
    }

    $diag_message .= $kv_diag . $error_log_content;

    wp_send_json_success( array(
        'message'  => 'Kết nối KiotViet thành công!' . $diag_message,
        'branches' => $branch_list,
    ) );
}

add_action( 'wp_ajax_kiotviet_register_webhook', 'kiotviet_ajax_register_webhook_handler' );
function kiotviet_ajax_register_webhook_handler() {
    check_ajax_referer( 'kiotviet_sync_nonce', 'security' );
    
    $client_id     = get_option( 'kiotviet_client_id' );
    $client_secret = get_option( 'kiotviet_client_secret' );
    $retailer      = get_option( 'kiotviet_retailer' );
    
    if ( empty( $client_id ) || empty( $client_secret ) || empty( $retailer ) ) {
        wp_send_json_error( array( 'message' => 'Vui lòng lưu cấu hình trước khi đăng ký Webhook.' ) );
    }
    
    $access_token = kiotviet_get_access_token();
    if ( ! $access_token ) {
        wp_send_json_error( array( 'message' => 'Không thể lấy Access Token.' ) );
    }
    
    $webhook_url = get_rest_url( null, '/kiotviet-sync/v1/webhook' );
    
    // Quét sạch các webhook cũ bị lỗi/trỏ sang URL khác trước khi đăng ký
    kiotviet_delete_conflicting_webhooks( $access_token, $retailer );
    
    $enable_stock   = get_option( 'kiotviet_enable_stock_sync', 1 );
    $enable_product = get_option( 'kiotviet_enable_product_sync', 1 );
    $enable_order   = get_option( 'kiotviet_enable_order_sync', 0 );
    
    $registered_types = array();
    
    // Register stock.update
    if ( $enable_stock ) {
        $stock_res = kiotviet_register_webhook_type( 'stock.update', $access_token, $retailer, $webhook_url );
        if ( is_wp_error( $stock_res ) ) {
            wp_send_json_error( array( 'message' => 'Lỗi đăng ký webhook tồn kho: ' . $stock_res->get_error_message() ) );
        }
        $registered_types[] = 'Tồn kho';
    }
    
    // Register product.update
    if ( $enable_product ) {
        $product_res = kiotviet_register_webhook_type( 'product.update', $access_token, $retailer, $webhook_url );
        if ( is_wp_error( $product_res ) ) {
            wp_send_json_error( array( 'message' => 'Lỗi đăng ký webhook sản phẩm: ' . $product_res->get_error_message() ) );
        }
        $registered_types[] = 'Sản phẩm';
    }
    
    // Register order.update
    if ( $enable_order ) {
        $order_res = kiotviet_register_webhook_type( 'order.update', $access_token, $retailer, $webhook_url );
        if ( is_wp_error( $order_res ) ) {
            wp_send_json_error( array( 'message' => 'Lỗi đăng ký webhook đơn hàng: ' . $order_res->get_error_message() ) );
        }
        $registered_types[] = 'Đơn hàng';
    }
    
    if ( empty( $registered_types ) ) {
        wp_send_json_error( array( 'message' => 'Vui lòng tích chọn ít nhất 1 tính năng để đăng ký Webhook.' ) );
    }
    
    update_option( 'kiotviet_webhook_registered', true );
    $success_msg = "Kích hoạt Webhook (" . implode(', ', $registered_types) . ") thành công.";
    
    // Quét danh sách Webhook thực tế trên KiotViet để ghi log kiểm chứng
    $get_url = 'https://public.kiotapi.com/webhooks';
    $get_res = wp_remote_get( $get_url, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $access_token,
            'Retailer'      => $retailer,
            'Content-Type'  => 'application/json',
        ),
        'timeout' => 15,
    ) );
    if ( ! is_wp_error( $get_res ) && wp_remote_retrieve_response_code( $get_res ) === 200 ) {
        $get_body = wp_remote_retrieve_body( $get_res );
        $get_data = json_decode( $get_body, true );
        $wh_list = isset( $get_data['data'] ) ? $get_data['data'] : array();
        $wh_details = array();
        foreach ( $wh_list as $wh ) {
            $wh_details[] = $wh['type'] . ' -> ' . $wh['url'] . ' (' . ($wh['isActive'] ? 'Active' : 'Inactive') . ')';
        }
        if ( ! empty( $wh_details ) ) {
            $success_msg .= " | Thực tế trên KiotViet: " . implode( ' | ', $wh_details );
        }
    }
    
    kiotviet_sync_log( $success_msg, 0, 'success' );
    wp_send_json_success( array( 'message' => 'Đã kích hoạt đồng bộ tự động cho các tính năng: ' . implode(', ', $registered_types) . '!' ) );
}

add_action( 'wp_ajax_kiotviet_manual_sync_products', 'kiotviet_ajax_manual_sync_products_handler' );
function kiotviet_ajax_manual_sync_products_handler() {
    @set_time_limit( 300 );
    @ini_set( 'memory_limit', '512M' );
    
    // Đăng ký shutdown function để bắt lỗi Fatal PHP và trả về chi tiết cho AJAX (có xoá bộ đệm HTML thừa)
    register_shutdown_function( function() {
        $error = error_get_last();
        if ( $error !== null && in_array( $error['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR ) ) ) {
            while ( ob_get_level() > 0 ) {
                ob_end_clean();
            }
            header( 'HTTP/1.1 500 Internal Server Error' );
            echo "FATAL PHP: " . $error['message'] . " in " . basename( $error['file'] ) . ":" . $error['line'];
            exit;
        }
    } );
    
    check_ajax_referer( 'kiotviet_sync_nonce', 'security' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Bạn không có quyền thực hiện hành động này.' ) );
    }
    
    $page = isset( $_POST['page'] ) ? intval( $_POST['page'] ) : 0;
    $pageSize = 10;
    $currentItem = $page * $pageSize;
    
    $client_id     = get_option( 'kiotviet_client_id' );
    $client_secret = get_option( 'kiotviet_client_secret' );
    $retailer      = get_option( 'kiotviet_retailer' );
    
    if ( empty( $client_id ) || empty( $client_secret ) || empty( $retailer ) ) {
        wp_send_json_error( array( 'message' => 'Vui lòng lưu cấu hình trước khi đồng bộ.' ) );
    }
    
    $access_token = kiotviet_get_access_token();
    if ( ! $access_token ) {
        wp_send_json_error( array( 'message' => 'Không thể lấy Access Token.' ) );
    }
    
    $url = "https://public.kiotapi.com/products?pageSize={$pageSize}&currentItem={$currentItem}";
    $response = wp_remote_get( $url, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $access_token,
            'Retailer'      => $retailer,
            'Content-Type'  => 'application/json',
        ),
        'timeout' => 30,
    ) );
    
    if ( is_wp_error( $response ) ) {
        wp_send_json_error( array( 'message' => $response->get_error_message() ) );
    }
    
    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    
    if ( $code !== 200 ) {
        wp_send_json_error( array( 'message' => "Lỗi KiotViet (HTTP {$code}): {$body}" ) );
    }
    
    $data = json_decode( $body, true );
    $products = isset( $data['data'] ) ? $data['data'] : array();
    
    if ( empty( $products ) ) {
        wp_send_json_success( array(
            'message'        => 'Đã hoàn thành đồng bộ sản phẩm từ KiotViet về Website!',
            'has_more'       => false,
            'sync_count'     => 0,
            'total_processed'=> 0,
        ) );
    }
    
    $sync_count = 0;
    foreach ( $products as $product_data ) {
        $kv_product_id = intval( $product_data['id'] );
        if ( $kv_product_id ) {
            hn_sync_kiotviet_product_by_id( $kv_product_id );
            $sync_count++;
        }
    }
    
    $msg = "Trang " . ($page + 1) . ": Đã đồng bộ " . $sync_count . " sản phẩm từ KiotViet về Website.";
    kiotviet_sync_log( $msg, 0, 'info' );
    
    wp_send_json_success( array(
        'message'        => $msg,
        'has_more'       => count( $products ) >= $pageSize,
        'sync_count'     => $sync_count,
        'total_processed'=> count( $products ),
    ) );
}

add_action( 'wp_ajax_kiotviet_manual_sync_stock', 'kiotviet_ajax_manual_sync_stock_handler' );
function kiotviet_ajax_manual_sync_stock_handler() {
    @set_time_limit( 300 );
    @ini_set( 'memory_limit', '512M' );
    check_ajax_referer( 'kiotviet_sync_nonce', 'security' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Bạn không có quyền thực hiện hành động này.' ) );
    }
    
    $page = isset( $_POST['page'] ) ? intval( $_POST['page'] ) : 0;
    $pageSize = 50;
    $currentItem = $page * $pageSize;
    
    $client_id     = get_option( 'kiotviet_client_id' );
    $client_secret = get_option( 'kiotviet_client_secret' );
    $retailer      = get_option( 'kiotviet_retailer' );
    $branch_id     = get_option( 'kiotviet_branch_id' );
    
    if ( empty( $client_id ) || empty( $client_secret ) || empty( $retailer ) ) {
        wp_send_json_error( array( 'message' => 'Vui lòng lưu cấu hình trước khi đồng bộ.' ) );
    }
    
    $access_token = kiotviet_get_access_token();
    if ( ! $access_token ) {
        wp_send_json_error( array( 'message' => 'Không thể lấy Access Token.' ) );
    }
    
    if ( empty( $branch_id ) ) {
        $branch_id = kiotviet_get_default_branch_id( $access_token, $retailer );
    }
    
    if ( ! $branch_id ) {
        wp_send_json_error( array( 'message' => 'Không lấy được chi nhánh mặc định.' ) );
    }
    
    $url = "https://public.kiotapi.com/products?includeInventory=true&branchId={$branch_id}&pageSize={$pageSize}&currentItem={$currentItem}";
    $response = wp_remote_get( $url, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $access_token,
            'Retailer'      => $retailer,
            'Content-Type'  => 'application/json',
        ),
        'timeout' => 20,
    ) );
    
    if ( is_wp_error( $response ) ) {
        wp_send_json_error( array( 'message' => $response->get_error_message() ) );
    }
    
    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    
    if ( $code !== 200 ) {
        wp_send_json_error( array( 'message' => "Lỗi KiotViet (HTTP {$code}): {$body}" ) );
    }
    
    $data = json_decode( $body, true );
    $products = isset( $data['data'] ) ? $data['data'] : array();
    
    if ( empty( $products ) ) {
        wp_send_json_success( array(
            'message'        => 'Đã hoàn thành đồng bộ tồn kho toàn bộ sản phẩm!',
            'has_more'       => false,
            'sync_count'     => 0,
            'total_processed'=> 0,
        ) );
    }
    
    $sync_count = 0;
    $updated_skus = array();
    
    foreach ( $products as $product_data ) {
        $sku = isset( $product_data['code'] ) ? sanitize_text_field( $product_data['code'] ) : '';
        if ( empty( $sku ) ) {
            continue;
        }
        
        $on_hand = 0;
        $inventories = isset( $product_data['inventories'] ) ? $product_data['inventories'] : array();
        foreach ( $inventories as $inv ) {
            if ( isset( $inv['branchId'] ) && intval( $inv['branchId'] ) === intval( $branch_id ) ) {
                $on_hand = floatval( $inv['onHand'] );
                break;
            }
        }
        
        $product_id = wc_get_product_id_by_sku( $sku );
        if ( $product_id ) {
            $product = wc_get_product( $product_id );
            if ( $product ) {
                $old_stock = $product->get_stock_quantity();
                if ( $old_stock !== $on_hand ) {
                    $product->set_manage_stock( true );
                    $product->set_stock_quantity( $on_hand );
                    $product->save();
                    $updated_skus[] = "SKU '{$sku}': {$old_stock} -> {$on_hand}";
                    $sync_count++;
                }
            }
        }
    }
    
    $msg = "Trang " . ($page + 1) . ": Đã kiểm tra " . count($products) . " sản phẩm, cập nhật tồn kho {$sync_count} sản phẩm.";
    if ( ! empty( $updated_skus ) ) {
        kiotviet_sync_log( $msg . " Chi tiết: " . implode( ', ', $updated_skus ), 0, 'success' );
    } else {
        kiotviet_sync_log( $msg, 0, 'info' );
    }
    
    wp_send_json_success( array(
        'message'        => $msg,
        'has_more'       => count( $products ) >= $pageSize,
        'sync_count'     => $sync_count,
        'total_processed'=> count( $products ),
    ) );
}

add_action( 'wp_ajax_kiotviet_clear_logs', 'kiotviet_ajax_clear_logs_handler' );
function kiotviet_ajax_clear_logs_handler() {
    check_ajax_referer( 'kiotviet_sync_nonce', 'security' );
    update_option( 'kiotviet_sync_logs', array() );
    wp_send_json_success( array( 'message' => 'Đã xoá nhật ký thành công!' ) );
}

add_action( 'wp_ajax_kiotviet_mock_test_order', 'kiotviet_ajax_mock_test_order_handler' );
function kiotviet_ajax_mock_test_order_handler() {
    check_ajax_referer( 'kiotviet_sync_nonce', 'security' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Bạn không có quyền thực hiện hành động này.' ) );
    }

    $client_id     = get_option( 'kiotviet_client_id' );
    $client_secret = get_option( 'kiotviet_client_secret' );
    $retailer      = get_option( 'kiotviet_retailer' );

    if ( empty( $client_id ) || empty( $client_secret ) || empty( $retailer ) ) {
        wp_send_json_error( array( 'message' => 'Vui lòng lưu cấu hình trước khi test.' ) );
    }

    $product_id = wc_get_product_id_by_sku( 'TEST-WIZARD-SKU' );
    if ( ! $product_id ) {
        $product = new WC_Product_Simple();
        $product->set_name( 'Sản phẩm mẫu Test Wizard' );
        $product->set_status( 'publish' );
        $product->set_sku( 'TEST-WIZARD-SKU' );
        $product->set_price( '100000' );
        $product->set_regular_price( '100000' );
        $product_id = $product->save();
        if ( ! $product_id ) {
            wp_send_json_error( array( 'message' => 'Không thể tạo sản phẩm test trên WooCommerce.' ) );
        }
    }

    try {
        $order = wc_create_order();
        if ( is_wp_error( $order ) ) {
            wp_send_json_error( array( 'message' => 'Không thể tạo đơn hàng ảo: ' . $order->get_error_message() ) );
        }

        $wc_product = wc_get_product( $product_id );
        $order->add_product( $wc_product, 1, array(
            'subtotal' => $wc_product->get_price(),
            'total'    => $wc_product->get_price(),
        ) );

        foreach ( $order->get_items() as $item_id => $item ) {
            $item->add_meta_data( 'Màu sắc thêu', 'Chỉ đỏ nhạt' );
            $item->add_meta_data( 'Nội dung chữ thêu', 'HN Product Wizard Test' );
            $item->add_meta_data( 'Font chữ thêu', 'Outfit Bold' );
            $item->add_meta_data( 'Ảnh phác thảo thiết kế', 'https://homenest.vn/demo-design.png' );
            $item->save();
        }

        $order->set_billing_first_name( 'Nguyễn Văn' );
        $order->set_billing_last_name( 'Test' );
        $order->set_billing_phone( '0987654321' );
        $order->set_billing_address_1( '123 Đường Thử Nghiệm' );
        $order->set_billing_city( 'Hồ Chí Minh' );
        $order->set_billing_state( 'SG' );

        $order->calculate_totals();
        $order->update_status( 'processing', 'Đơn hàng test hệ thống đồng bộ KiotViet.' );
        $order_id = $order->save();

        if ( ! $order_id ) {
            wp_send_json_error( array( 'message' => 'Không thể lưu đơn hàng ảo.' ) );
        }

        kiotviet_sync_order_to_kiotviet( $order_id );

        $kv_code = get_post_meta( $order_id, '_kiotviet_order_code', true );
        if ( $kv_code ) {
            wp_send_json_success( array(
                'message' => "Đã tạo đơn hàng test #{$order_id} thành công và đồng bộ sang KiotViet! Mã đơn KiotViet: {$kv_code}. Bạn có thể vào trang quản trị KiotViet tìm mã đơn này để kiểm tra.",
            ) );
        } else {
            wp_send_json_error( array(
                'message' => "Đã tạo đơn hàng test #{$order_id} nhưng đồng bộ sang KiotViet thất bại. Vui lòng kiểm tra tab 'Logs' để xem chi tiết lỗi.",
            ) );
        }

    } catch ( Exception $e ) {
        wp_send_json_error( array( 'message' => 'Lỗi phát sinh: ' . $e->getMessage() ) );
    }
}
