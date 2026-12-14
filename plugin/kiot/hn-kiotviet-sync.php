<?php
/*
 * Plugin Name: HN KiotViet Sync Premium
 * Plugin URI: https://homenest.vn
 * Description: Đồng bộ đơn hàng (kèm ghi chú thiết kế tùy chọn từ HN Product Custom Wizard) và đồng bộ tồn kho, trạng thái đơn hàng tự động 2 chiều qua API/Webhook của KiotViet.
 * Version: 1.0.1
 * Author: Homenest#DEVHLK2903
 * Author URI: https://homenest.vn
 * Text Domain: hn-kiotviet-sync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Tải các thành phần quản trị Admin
 */
if ( is_admin() ) {
    require_once plugin_dir_path( __FILE__ ) . 'hn-kiotviet-admin.php';
}

/**
 * 1. HÀM GHI NHẬT KÝ ĐỒNG BỘ (LOGS)
 */
function kiotviet_sync_log( $message, $order_id = 0, $type = 'info' ) {
    error_log( "[KiotViet Sync] {$type}: {$message}" . ($order_id ? " (Order #{$order_id})" : "") );
    
    $logs = get_option( 'kiotviet_sync_logs', array() );
    if ( ! is_array( $logs ) ) {
        $logs = array();
    }
    
    array_unshift( $logs, array(
        'timestamp' => current_time( 'mysql' ),
        'order_id'  => $order_id,
        'type'      => $type,
        'message'   => $message,
    ) );
    
    // Giới hạn lưu tối đa 50 logs gần nhất để tối ưu database
    $logs = array_slice( $logs, 0, 50 );
    update_option( 'kiotviet_sync_logs', $logs );
}

/**
 * Helper: Đăng ký Webhook KiotViet theo Type
 */
function kiotviet_register_webhook_type( $type, $access_token, $retailer, $webhook_url ) {
    $payload = array(
        'Webhook' => array(
            'Type'        => $type,
            'Url'         => $webhook_url,
            'IsActive'    => true,
            'Description' => 'WooCommerce Sync Webhook - ' . $type,
        ),
    );
    
    $url = 'https://public.kiotapi.com/webhooks';
    $response = wp_remote_post( $url, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $access_token,
            'Retailer'      => $retailer,
            'Content-Type'  => 'application/json',
        ),
        'body'    => json_encode( $payload ),
        'timeout' => 15,
    ) );
    
    if ( is_wp_error( $response ) ) {
        return $response;
    }
    
    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    
    if ( $code === 200 || $code === 201 ) {
        return true;
    } else {
        $data = json_decode( $body, true );
        $error_msg = '';
        if ( isset( $data['message'] ) ) {
            $error_msg = $data['message'];
        } elseif ( isset( $data['responseStatus']['message'] ) ) {
            $error_msg = $data['responseStatus']['message'];
        }
        
        $is_already_exists = false;
        if ( ! empty( $error_msg ) ) {
            $error_msg_lower = mb_strtolower( $error_msg, 'UTF-8' );
            if ( strpos( $error_msg_lower, 'already exists' ) !== false || 
                 strpos( $error_msg_lower, 'đã tồn tại' ) !== false || 
                 strpos( $error_msg_lower, 'tồn tại' ) !== false ) {
                $is_already_exists = true;
            }
        }
        
        if ( $is_already_exists ) {
            return true;
        }
        return new WP_Error( 'kiotviet_error', "Lỗi KiotViet (HTTP {$code}): {$body}" );
    }
}

/**
 * Xóa các Webhook cũ của các tính năng cần đồng bộ để tránh xung đột URL
 */
function kiotviet_delete_conflicting_webhooks( $access_token, $retailer ) {
    $url = 'https://public.kiotapi.com/webhooks';
    $response = wp_remote_get( $url, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $access_token,
            'Retailer'      => $retailer,
            'Content-Type'  => 'application/json',
        ),
        'timeout' => 15,
    ) );
    
    if ( is_wp_error( $response ) ) {
        return;
    }
    
    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    
    if ( $code !== 200 ) {
        return;
    }
    
    $data = json_decode( $body, true );
    $webhooks = isset( $data['data'] ) ? $data['data'] : array();
    
    if ( empty( $webhooks ) ) {
        return;
    }
    
    $types_to_clean = array( 'stock.update', 'product.update', 'order.update' );
    
    foreach ( $webhooks as $webhook ) {
        $id   = isset( $webhook['id'] ) ? $webhook['id'] : '';
        $type = isset( $webhook['type'] ) ? $webhook['type'] : '';
        
        if ( empty( $id ) || empty( $type ) ) {
            continue;
        }
        
        if ( in_array( $type, $types_to_clean, true ) ) {
            wp_remote_request( "https://public.kiotapi.com/webhooks/{$id}", array(
                'method'  => 'DELETE',
                'headers' => array(
                    'Authorization' => 'Bearer ' . $access_token,
                    'Retailer'      => $retailer,
                ),
                'timeout' => 15,
            ) );
        }
    }
}

/**
 * 7. ĐĂNG KÝ REST ROUTE NHẬN SỰ KIỆN WEBHOOK
 */
add_action( 'rest_api_init', 'kiotviet_sync_register_routes' );
function kiotviet_sync_register_routes() {
    register_rest_route( 'kiotviet-sync/v1', '/webhook', array(
        array(
            'methods'             => 'POST',
            'callback'            => 'kiotviet_sync_webhook_callback',
            'permission_callback' => '__return_true',
        ),
        array(
            'methods'             => 'GET',
            'callback'            => 'kiotviet_sync_webhook_get_handler',
            'permission_callback' => '__return_true',
        ),
    ) );
}

/**
 * Phản hồi thân thiện khi truy cập Webhook bằng phương thức GET (trình duyệt)
 */
function kiotviet_sync_webhook_get_handler( WP_REST_Request $request ) {
    return new WP_REST_Response( array(
        'status'  => 'success',
        'message' => 'HN KiotViet Webhook Endpoint is active. Only POST requests containing webhook payloads are accepted.',
        'details' => array(
            'plugin'  => 'HN KiotViet Sync Premium',
            'version' => '1.0.1',
            'author'  => 'Homenest'
        )
    ), 200 );
}



/**
 * 8. XỬ LÝ DỮ LIỆU TỒN KHO & ĐƠN HÀNG TỪ WEBHOOK
 */
function kiotviet_sync_webhook_callback( WP_REST_Request $request ) {
    $raw_body = $request->get_body();
    $headers = $request->get_headers();
    
    // Log debug to local file
    $log_file = dirname( __FILE__ ) . '/webhook-debug.txt';
    $log_data = "--- NEW WEBHOOK " . date('Y-m-d H:i:s') . " ---\n";
    $log_data .= "HEADERS: " . print_r( $headers, true ) . "\n";
    $log_data .= "BODY: " . $raw_body . "\n";
    file_put_contents( $log_file, $log_data, FILE_APPEND );
    
    $payload = json_decode( $raw_body, true );
    if ( empty( $payload ) || ! isset( $payload['Notifications'] ) ) {
        file_put_contents( $log_file, "ERROR: Notifications key not found in payload\n", FILE_APPEND );
        return new WP_REST_Response( array( 'status' => 'error', 'message' => 'Dữ liệu không hợp lệ' ), 400 );
    }
    
    $processed_stock = 0;
    $processed_orders = 0;
    
    $config_branch = get_option( 'kiotviet_branch_id' );
    if ( empty( $config_branch ) ) {
        $config_branch = get_option( 'kiotviet_default_branch_id' );
    }
    
    $enable_stock   = get_option( 'kiotviet_enable_stock_sync', 1 );
    $enable_product = get_option( 'kiotviet_enable_product_sync', 1 );
    $enable_order   = get_option( 'kiotviet_enable_order_sync', 0 );
    
    foreach ( $payload['Notifications'] as $notification ) {
        $action = isset( $notification['Action'] ) ? $notification['Action'] : '';
        file_put_contents( $log_file, "PROCESSING ACTION: " . $action . "\n", FILE_APPEND );
        
        try {
            // 8.1. Webhook cập nhật tồn kho
            if ( strpos( $action, 'stock.update' ) === 0 && $enable_stock ) {
                $data_list = isset( $notification['Data'] ) ? $notification['Data'] : array();
                foreach ( $data_list as $data ) {
                    $branch_id    = isset( $data['BranchId'] ) ? intval( $data['BranchId'] ) : 0;
                    $product_code = isset( $data['ProductCode'] ) ? sanitize_text_field( $data['ProductCode'] ) : '';
                    
                    // Chỉ đồng bộ tồn kho của chi nhánh đã thiết lập
                    if ( ! empty( $config_branch ) && $branch_id !== intval( $config_branch ) ) {
                        continue;
                    }
                    
                    $on_hand = null;
                    if ( isset( $data['onHand'] ) ) {
                        $on_hand = floatval( $data['onHand'] );
                    } elseif ( isset( $data['OnHand'] ) ) {
                        $on_hand = floatval( $data['OnHand'] );
                    }
                    
                    if ( $on_hand === null || empty( $product_code ) ) {
                        continue;
                    }
                    
                    // Tìm sản phẩm trong WooCommerce
                    $product_id = wc_get_product_id_by_sku( $product_code );
                    if ( $product_id ) {
                        $product = wc_get_product( $product_id );
                        if ( $product ) {
                            $old_stock = $product->get_stock_quantity();
                            if ( $old_stock !== $on_hand ) {
                                $product->set_manage_stock( true );
                                $product->set_stock_quantity( $on_hand );
                                $product->save();
                                
                                kiotviet_sync_log( "Cập nhật tồn kho tự động: SKU '{$product_code}' thay đổi từ {$old_stock} sang {$on_hand} (Chi nhánh: {$branch_id}).", $product_id, 'success' );
                                $processed_stock++;
                            }
                        }
                    } else {
                        kiotviet_sync_log( "Nhận tồn kho cho SKU '{$product_code}' nhưng không tìm thấy sản phẩm tương ứng trên Website.", 0, 'info' );
                    }
                }
            }
            
            // 8.2. Webhook cập nhật trạng thái đơn hàng
            if ( strpos( $action, 'order.update' ) === 0 && $enable_order ) {
                $data_list = isset( $notification['Data'] ) ? $notification['Data'] : array();
                foreach ( $data_list as $data ) {
                    $kv_order_id   = isset( $data['Id'] ) ? $data['Id'] : 0;
                    $kv_order_code = isset( $data['Code'] ) ? sanitize_text_field( $data['Code'] ) : '';
                    $status        = isset( $data['Status'] ) ? intval( $data['Status'] ) : 0;
                    
                    $wc_order = null;
                    
                    // 1. Tìm theo _kiotviet_order_id
                    if ( ! empty( $kv_order_id ) ) {
                        $orders = wc_get_orders( array(
                            'meta_key'   => '_kiotviet_order_id',
                            'meta_value' => $kv_order_id,
                            'limit'      => 1,
                        ) );
                        if ( ! empty( $orders ) ) {
                            $wc_order = $orders[0];
                        }
                    }
                    
                    // 2. Tìm theo ReferralId (chính là WooCommerce Order ID được lưu khi đồng bộ)
                    if ( ! $wc_order && isset( $data['ReferralId'] ) && is_numeric( $data['ReferralId'] ) ) {
                        $wc_order = wc_get_order( intval( $data['ReferralId'] ) );
                    }
                    
                    // 3. Tìm theo _kiotviet_order_code
                    if ( ! $wc_order && ! empty( $kv_order_code ) ) {
                        $orders = wc_get_orders( array(
                            'meta_key'   => '_kiotviet_order_code',
                            'meta_value' => $kv_order_code,
                            'limit'      => 1,
                        ) );
                        if ( ! empty( $orders ) ) {
                            $wc_order = $orders[0];
                        }
                    }
                    
                    if ( $wc_order ) {
                        $old_status = $wc_order->get_status();
                        $updated = false;
                        $status_note = '';
                        
                        // Xử lý chuyển đổi trạng thái
                        if ( $status === 3 ) { // Hoàn thành trên KiotViet
                            if ( $old_status !== 'completed' ) {
                                $wc_order->update_status( 'completed', 'Đơn hàng đã hoàn thành trên KiotViet (Đồng bộ Webhook).' );
                                $updated = true;
                                $status_note = 'Hoàn thành';
                            }
                        } elseif ( $status === 4 ) { // Đã hủy trên KiotViet
                            if ( $old_status !== 'cancelled' ) {
                                $wc_order->update_status( 'cancelled', 'Đơn hàng đã bị hủy trên KiotViet (Đồng bộ Webhook).' );
                                $updated = true;
                                $status_note = 'Đã hủy';
                            }
                        }
                        
                        if ( $updated ) {
                            kiotviet_sync_log( "Cập nhật trạng thái đơn hàng tự động: Đơn hàng #{$wc_order->get_id()} (KiotViet: {$kv_order_code}) chuyển trạng thái thành '{$status_note}'.", $wc_order->get_id(), 'success' );
                            $processed_orders++;
                        }
                    } else {
                        kiotviet_sync_log( "Nhận thông tin cập nhật đơn KiotViet '{$kv_order_code}' (Status: {$status}) nhưng không tìm thấy đơn tương ứng trên WooCommerce.", 0, 'info' );
                    }
                }
            }
            
            // 8.3. Webhook cập nhật sản phẩm
            if ( strpos( $action, 'product.update' ) === 0 && $enable_product ) {
                $data_list = isset( $notification['Data'] ) ? $notification['Data'] : array();
                foreach ( $data_list as $data ) {
                    $kv_product_id = isset( $data['Id'] ) ? intval( $data['Id'] ) : 0;
                    if ( $kv_product_id ) {
                        file_put_contents( $log_file, "SYNCING PRODUCT ID: " . $kv_product_id . "\n", FILE_APPEND );
                        hn_sync_kiotviet_product_by_id( $kv_product_id );
                    }
                }
            }
        } catch ( Exception $e ) {
            file_put_contents( $log_file, "EXCEPTION DURING ACTION {$action}: " . $e->getMessage() . "\n", FILE_APPEND );
        }
    }
    
    return new WP_REST_Response( array( 
        'status' => 'success', 
        'processed_stock' => $processed_stock,
        'processed_orders' => $processed_orders
    ), 200 );
}


/**
 * 9. HÀM TRA CỨU ACCESS TOKEN (CÓ CACHE)
 */
function kiotviet_get_access_token() {
    $token = get_transient( 'kiotviet_access_token' );
    if ( $token ) {
        return $token;
    }

    $client_id     = get_option( 'kiotviet_client_id' );
    $client_secret = get_option( 'kiotviet_client_secret' );

    if ( empty( $client_id ) || empty( $client_secret ) ) {
        return false;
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
        error_log( 'KiotViet Auth Error: ' . $response->get_error_message() );
        return false;
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );

    if ( $code !== 200 ) {
        return false;
    }

    $data = json_decode( $body, true );
    $access_token = isset( $data['access_token'] ) ? $data['access_token'] : '';
    $expires_in   = isset( $data['expires_in'] ) ? intval( $data['expires_in'] ) : 86400;

    if ( ! empty( $access_token ) ) {
        set_transient( 'kiotviet_access_token', $access_token, $expires_in - 300 );
        return $access_token;
    }

    return false;
}

/**
 * 10. HÀM LẤY CHI NHÁNH MẶC ĐỊNH
 */
function kiotviet_get_default_branch_id( $access_token, $retailer ) {
    $branch_id = get_option( 'kiotviet_branch_id' );
    if ( ! empty( $branch_id ) ) {
        return intval( $branch_id );
    }

    $cached_branch_id = get_option( 'kiotviet_default_branch_id' );
    if ( ! empty( $cached_branch_id ) ) {
        return intval( $cached_branch_id );
    }

    $branches_url = 'https://public.kiotapi.com/branches';
    $response = wp_remote_get( $branches_url, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $access_token,
            'Retailer'      => $retailer,
            'Content-Type'  => 'application/json',
        ),
        'timeout' => 15,
    ) );

    if ( is_wp_error( $response ) ) {
        return 0;
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );

    if ( $code === 200 ) {
        $data = json_decode( $body, true );
        $branches = isset( $data['data'] ) ? $data['data'] : array();
        if ( ! empty( $branches ) && isset( $branches[0]['id'] ) ) {
            $default_id = intval( $branches[0]['id'] );
            update_option( 'kiotviet_default_branch_id', $default_id );
            return $default_id;
        }
    }

    return 0;
}

/**
 * 11. HÀM TRA CỨU INTERNAL PRODUCT ID CỦA KIOTVIET THEO SKU (CÓ CACHE)
 */
function hn_get_kiotviet_product_id_by_sku( $sku, $product_or_variation_id, $access_token, $retailer ) {
    if ( empty( $sku ) ) {
        return 0;
    }

    $kiotviet_product_id = get_post_meta( $product_or_variation_id, '_kiotviet_product_id', true );
    if ( ! empty( $kiotviet_product_id ) ) {
        return intval( $kiotviet_product_id );
    }

    $url = 'https://public.kiotapi.com/products/code/' . urlencode( $sku );
    $headers = array(
        'Authorization' => 'Bearer ' . $access_token,
        'Retailer'      => $retailer,
        'Content-Type'  => 'application/json',
    );

    $response = wp_remote_get( $url, array(
        'headers' => $headers,
        'timeout' => 15,
    ) );

    if ( is_wp_error( $response ) ) {
        return 0;
    }

    $body = wp_remote_retrieve_body( $response );
    $code = wp_remote_retrieve_response_code( $response );

    if ( $code === 200 ) {
        $product_data = json_decode( $body, true );
        if ( isset( $product_data['id'] ) ) {
            $kv_id = intval( $product_data['id'] );
            update_post_meta( $product_or_variation_id, '_kiotviet_product_id', $kv_id );
            return $kv_id;
        }
    }

    return 0;
}

/**
 * 12. BIÊN DỊCH CUSTOM METADATA CỦA WIZARD THÀNH GHI CHÚ
 */
if ( ! function_exists( 'hn_compile_kiotviet_item_note' ) ) {
    function hn_compile_kiotviet_item_note( $item ) {
        $notes = array();
        foreach ( $item->get_meta_data() as $meta ) {
            $meta_data = $meta->get_data();
            $key       = $meta_data['key'];
            $value     = $meta_data['value'];

            if ( strpos( $key, '_' ) === 0 ) {
                continue;
            }

            $ignored_keys = array(
                'position', 'subtotal', 'subtotal_tax', 'total', 'total_tax',
                'tax_class', 'tax_status', 'qty', 'product_id', 'variation_id'
            );
            if ( in_array( strtolower( $key ), $ignored_keys, true ) ) {
                continue;
            }

            $clean_val = '';
            if ( is_array( $value ) || is_object( $value ) ) {
                $clean_val = json_encode( $value, JSON_UNESCAPED_UNICODE );
            } else {
                if ( preg_match( '/href="([^"]+)"/', $value, $matches ) ) {
                    $clean_val = $matches[1];
                } else {
                    $clean_val = strip_tags( $value );
                }
            }

            $clean_key = html_entity_decode( $key, ENT_QUOTES, 'UTF-8' );
            $clean_val = html_entity_decode( $clean_val, ENT_QUOTES, 'UTF-8' );
            $notes[] = "- " . $clean_key . ": " . $clean_val;
        }
        return implode( "\n", $notes );
    }
}

/**
 * 13. HÀM CHÍNH ĐỒNG BỘ ĐƠN HÀNG SANG KIOTVIET
 */
function kiotviet_sync_order_to_kiotviet( $order_id ) {
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return;
    }

    $kv_order_id = $order->get_meta( '_kiotviet_order_id', true );
    if ( ! empty( $kv_order_id ) ) {
        return;
    }

    $retailer = get_option( 'kiotviet_retailer' );
    if ( empty( $retailer ) ) {
        $msg = 'Đồng bộ thất bại: Chưa cấu hình tên gian hàng KiotViet.';
        $order->add_order_note( $msg );
        kiotviet_sync_log( $msg, $order_id, 'error' );
        return;
    }

    $access_token = kiotviet_get_access_token();
    if ( ! $access_token ) {
        $msg = 'Đồng bộ thất bại: Không thể lấy Access Token từ KiotViet.';
        $order->add_order_note( $msg );
        kiotviet_sync_log( $msg, $order_id, 'error' );
        return;
    }

    $branch_id = kiotviet_get_default_branch_id( $access_token, $retailer );
    if ( ! $branch_id ) {
        $msg = 'Đồng bộ thất bại: Không lấy được ID chi nhánh.';
        $order->add_order_note( $msg );
        kiotviet_sync_log( $msg, $order_id, 'error' );
        return;
    }

    $order_details   = array();
    $missing_skus    = array();
    $not_found_in_kv = array();

    foreach ( $order->get_items() as $item_id => $item ) {
        $product = $item->get_product();
        if ( ! $product ) {
            continue;
        }

        $sku = $product->get_sku();
        if ( empty( $sku ) ) {
            $sku = $product->is_type( 'variation' ) ? 'VAR-' . $product->get_id() : 'PROD-' . $product->get_id();
            $missing_skus[] = $product->get_name() . ' (ID: ' . $product->get_id() . ')';
        }

        $kv_product_id = hn_get_kiotviet_product_id_by_sku( $sku, $product->get_id(), $access_token, $retailer );
        if ( ! $kv_product_id ) {
            $not_found_in_kv[] = '"' . $product->get_name() . '" (SKU: ' . $sku . ')';
            continue;
        }

        $qty           = floatval( $item->get_quantity() );
        $line_subtotal = floatval( $item->get_subtotal() );
        $line_total    = floatval( $item->get_total() );
        
        $price    = $line_subtotal / $qty;
        $discount = ( $line_subtotal - $line_total ) / $qty;
        $note     = hn_compile_kiotviet_item_note( $item );

        $order_details[] = array(
            'productId'   => $kv_product_id,
            'productCode' => $sku,
            'productName' => $product->get_name(),
            'quantity'    => $qty,
            'price'       => $price,
            'discount'    => $discount,
            'note'        => $note,
        );
    }

    if ( ! empty( $not_found_in_kv ) ) {
        $msg = 'Đồng bộ thất bại: Không tìm thấy sản phẩm có SKU tương ứng bên KiotViet: ' . implode( ', ', $not_found_in_kv );
        $order->add_order_note( $msg );
        kiotviet_sync_log( $msg, $order_id, 'error' );
        return;
    }

    if ( empty( $order_details ) ) {
        $msg = 'Đồng bộ thất bại: Đơn hàng không có sản phẩm hợp lệ.';
        $order->add_order_note( $msg );
        kiotviet_sync_log( $msg, $order_id, 'error' );
        return;
    }

    $customer_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
    if ( empty( $customer_name ) ) {
        $customer_name = 'Khách mua hàng';
    }

    $customer_phone = $order->get_billing_phone();
    $customer_phone = preg_replace( '/[^0-9+]/', '', $customer_phone );

    $billing_address      = trim( $order->get_billing_address_1() . ' ' . $order->get_billing_address_2() );
    $customer_address     = array_filter( array( $billing_address, $order->get_billing_city(), $order->get_billing_state() ) );
    $customer_address_str = implode( ', ', $customer_address );

    $customer_payload = array(
        'name'          => $customer_name,
        'contactNumber' => $customer_phone,
        'address'       => $customer_address_str,
    );

    $fees_total = 0;
    foreach ( $order->get_fees() as $fee ) {
        $fees_total += $fee->get_total();
    }

    $description = sprintf(
        "Đơn hàng WooCommerce #%s\nPhương thức thanh toán: %s\n",
        $order->get_order_number(),
        $order->get_payment_method_title()
    );
    if ( $order->get_customer_note() ) {
        $description .= "Ghi chú: " . $order->get_customer_note() . "\n";
    }

    $total_payment = 0;
    if ( $order->is_paid() || ! in_array( $order->get_payment_method(), array( 'cod' ), true ) ) {
        $total_payment = floatval( $order->get_total() );
    }

    $delivery_detail = null;
    $shipping_total  = floatval( $order->get_shipping_total() );
    if ( $shipping_total > 0 ) {
        $delivery_detail = array( 'price' => $shipping_total );
        if ( $order->get_payment_method() === 'cod' ) {
            $delivery_detail['usingPriceCod'] = true;
        }
    }

    $payload = array(
        'branchId'     => $branch_id,
        'customer'     => $customer_payload,
        'orderDetails' => $order_details,
        'description'  => $description,
        'referralId'   => strval( $order->get_id() ),
        'discount'     => floatval( $order->get_discount_total() ),
        'totalPayment' => $total_payment,
    );

    if ( $fees_total > 0 ) {
        $payload['surcharge'] = floatval( $fees_total );
    }
    if ( $delivery_detail ) {
        $payload['deliveryDetail'] = $delivery_detail;
    }

    $payload = apply_filters( 'kiotviet_sync_order_payload', $payload, $order );

    $orders_url = 'https://public.kiotapi.com/orders';
    $headers = array(
        'Authorization' => 'Bearer ' . $access_token,
        'Retailer'      => $retailer,
        'Content-Type'  => 'application/json',
    );

    $response = wp_remote_post( $orders_url, array(
        'headers' => $headers,
        'body'    => json_encode( $payload ),
        'timeout' => 15,
    ) );

    if ( is_wp_error( $response ) ) {
        $msg = 'Gửi đơn thất bại: ' . $response->get_error_message();
        $order->add_order_note( $msg );
        kiotviet_sync_log( $msg, $order_id, 'error' );
        return;
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );

    if ( $code === 200 || $code === 201 ) {
        $response_data = json_decode( $body, true );
        if ( isset( $response_data['id'] ) ) {
            $kv_id   = $response_data['id'];
            $kv_code = isset( $response_data['code'] ) ? $response_data['code'] : '';
            
            $order->update_meta_data( '_kiotviet_order_id', $kv_id );
            if ( $kv_code ) {
                $order->update_meta_data( '_kiotviet_order_code', $kv_code );
            }
            $order->save();

            $note_msg = 'Đồng bộ thành công sang KiotViet. Mã đơn KiotViet: ' . $kv_code;
            if ( ! empty( $missing_skus ) ) {
                $note_msg .= ' (Lưu ý sản phẩm thiếu SKU nên đồng bộ theo ID: ' . implode( ', ', $missing_skus ) . ')';
            }
            $order->add_order_note( $note_msg );
            kiotviet_sync_log( "Đồng bộ đơn hàng thành công. Mã đơn KiotViet: " . $kv_code, $order_id, 'success' );
        }
    } else {
        $msg = 'Lỗi tạo đơn trên KiotViet (HTTP ' . $code . '): ' . $body;
        $order->add_order_note( $msg );
        kiotviet_sync_log( $msg, $order_id, 'error' );
    }
}

/**
 * 14. HOOK TỰ ĐỘNG ĐỒNG BỘ ĐƠN HÀNG KHI CHUYỂN TRẠNG THÁI
 */
add_action( 'woocommerce_order_status_changed', 'kiotviet_sync_order_on_status_change', 20, 4 );
function kiotviet_sync_order_on_status_change( $order_id, $old_status, $new_status, $order ) {
    if ( ! get_option( 'kiotviet_enable_order_sync', 0 ) ) {
        return;
    }
    $sync_statuses = get_option( 'kiotviet_sync_statuses', array( 'processing' ) );
    if ( empty( $sync_statuses ) || ! in_array( $new_status, $sync_statuses, true ) ) {
        return;
    }
    kiotviet_sync_order_to_kiotviet( $order_id );
}

/**
 * 15. NÚT ĐỒNG BỘ THỦ CÔNG TRONG CHI TIẾT ĐƠN HÀNG (ADMIN PANEL)
 */
add_filter( 'woocommerce_order_actions', 'kiotviet_sync_add_order_action', 20, 1 );
function kiotviet_sync_add_order_action( $actions ) {
    if ( ! get_option( 'kiotviet_enable_order_sync', 0 ) ) {
        return $actions;
    }
    global $theorder, $post;
    $order = null;
    if ( is_a( $theorder, 'WC_Order' ) ) {
        $order = $theorder;
    } elseif ( $post && 'shop_order' === get_post_type( $post->ID ) ) {
        $order = wc_get_order( $post->ID );
    }

    if ( ! $order ) {
        return $actions;
    }

    $kv_order_id = $order->get_meta( '_kiotviet_order_id', true );
    if ( empty( $kv_order_id ) ) {
        $actions['kiotviet_sync_order'] = 'Đồng bộ sang KiotViet';
    } else {
        $actions['kiotviet_sync_order_force'] = 'Đồng bộ lại sang KiotViet (Bắt buộc)';
    }
    return $actions;
}

add_action( 'woocommerce_order_action_kiotviet_sync_order', 'kiotviet_sync_manual_trigger' );
function kiotviet_sync_manual_trigger( $order ) {
    if ( ! get_option( 'kiotviet_enable_order_sync', 0 ) ) {
        return;
    }
    kiotviet_sync_order_to_kiotviet( $order->get_id() );
}

add_action( 'woocommerce_order_action_kiotviet_sync_order_force', 'kiotviet_sync_manual_trigger_force' );
function kiotviet_sync_manual_trigger_force( $order ) {
    if ( ! get_option( 'kiotviet_enable_order_sync', 0 ) ) {
        return;
    }
    $order_id = $order->get_id();
    delete_post_meta( $order_id, '_kiotviet_order_id' );
    delete_post_meta( $order_id, '_kiotviet_order_code' );
    kiotviet_sync_order_to_kiotviet( $order_id );
}

/**
 * =========================================================================
 * ĐỒNG BỘ SẢN PHẨM & BIẾN THỂ TỪ KIOTVIET
 * =========================================================================
 */

/**
 * Tìm ID sản phẩm hoặc biến thể trên website theo ID KiotViet
 */
function hn_find_product_by_kv_id( $kv_product_id ) {
    $args = array(
        'post_type'      => array( 'product', 'product_variation' ),
        'post_status'    => 'any',
        'posts_per_page' => 1,
        'meta_query'     => array(
            array(
                'key'     => '_kiotviet_product_id',
                'value'   => $kv_product_id,
                'compare' => '=',
            ),
        ),
        'fields' => 'ids',
    );
    $posts = get_posts( $args );
    return ! empty( $posts ) ? intval( $posts[0] ) : 0;
}

/**
 * Tìm ID sản phẩm cha (không phải biến thể) theo ID KiotViet
 */
function hn_find_parent_product_by_kv_id( $master_id ) {
    $args = array(
        'post_type'      => 'product',
        'post_status'    => 'any',
        'posts_per_page' => 1,
        'meta_query'     => array(
            array(
                'key'     => '_kiotviet_product_id',
                'value'   => $master_id,
                'compare' => '=',
            ),
        ),
        'fields' => 'ids',
    );
    $posts = get_posts( $args );
    return ! empty( $posts ) ? intval( $posts[0] ) : 0;
}

/**
 * Tìm ID sản phẩm hoặc biến thể trên website theo SKU KiotViet (lưu trong meta key _kiotviet_product_code)
 */
function hn_find_product_by_kiotviet_code( $kiotviet_code ) {
    if ( empty( $kiotviet_code ) ) {
        return 0;
    }
    $args = array(
        'post_type'      => array( 'product', 'product_variation' ),
        'post_status'    => 'any',
        'posts_per_page' => 1,
        'meta_query'     => array(
            array(
                'key'     => '_kiotviet_product_code',
                'value'   => $kiotviet_code,
                'compare' => '=',
            ),
        ),
        'fields' => 'ids',
    );
    $posts = get_posts( $args );
    return ! empty( $posts ) ? intval( $posts[0] ) : 0;
}

/**
 * Tìm ID sản phẩm cha (không phải biến thể) theo SKU KiotViet (lưu trong meta key _kiotviet_product_code)
 */
function hn_find_parent_product_by_kiotviet_code( $kiotviet_code ) {
    if ( empty( $kiotviet_code ) ) {
        return 0;
    }
    $args = array(
        'post_type'      => 'product',
        'post_status'    => 'any',
        'posts_per_page' => 1,
        'meta_query'     => array(
            array(
                'key'     => '_kiotviet_product_code',
                'value'   => $kiotviet_code,
                'compare' => '=',
            ),
        ),
        'fields' => 'ids',
    );
    $posts = get_posts( $args );
    return ! empty( $posts ) ? intval( $posts[0] ) : 0;
}

/**
 * Bộ lọc giới hạn thời gian tải ảnh tối đa 5 giây để tránh treo tiến trình
 */
function hn_set_image_download_timeout( $args ) {
    $args['timeout'] = 5;
    return $args;
}

/**
 * Hàm tải ảnh từ URL ngoài và thiết lập cho sản phẩm WooCommerce (có đồng bộ AWS S3)
 */
function hn_sideload_product_images( $product_id, $image_urls ) {
    if ( empty( $image_urls ) || ! is_array( $image_urls ) ) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $gallery_ids = array();
    $featured_id = 0;

    foreach ( $image_urls as $index => $url ) {
        if ( empty( $url ) ) {
            continue;
        }

        // Kiểm tra xem ảnh này đã được tải về thư viện trước đó chưa để tránh trùng lặp bằng truy vấn SQL trực tiếp cực nhanh
        global $wpdb;
        $attach_id = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_kiotviet_source_image_url' AND meta_value = %s LIMIT 1",
            $url
        ) );

        if ( $attach_id > 0 ) {
            // Đã tồn tại
        } else {
            // Tải và lưu ảnh vào WooCommerce với giới hạn thời gian tải tối đa 5 giây
            add_filter( 'http_request_args', 'hn_set_image_download_timeout' );
            $attach_id = media_sideload_image( $url, $product_id, null, 'id' );
            remove_filter( 'http_request_args', 'hn_set_image_download_timeout' );
            if ( ! is_wp_error( $attach_id ) && is_numeric( $attach_id ) ) {
                update_post_meta( $attach_id, '_kiotviet_source_image_url', $url );
                
                // Đồng bộ ngay lập tức lên AWS S3 nếu dùng plugin WP Offload Media
                global $as3cf;
                if ( ! empty( $as3cf ) && method_exists( $as3cf, 'upload_attachment_to_s3' ) ) {
                    $as3cf->upload_attachment_to_s3( $attach_id );
                }
            } else {
                continue;
            }
        }

        if ( $attach_id ) {
            if ( $index === 0 ) {
                $featured_id = $attach_id;
            } else {
                $gallery_ids[] = $attach_id;
            }
        }
    }

    $product = wc_get_product( $product_id );
    if ( $product ) {
        if ( $featured_id ) {
            $product->set_image_id( $featured_id );
        }
        if ( ! empty( $gallery_ids ) ) {
            $product->set_gallery_image_ids( $gallery_ids );
        }
        $product->save();
    }
}

/**
 * Bản đồ ánh xạ tên thuộc tính KiotViet sang WooCommerce Global Attribute (Taxonomy)
 */
function hn_map_kiotviet_attribute_name( $kv_attr_name ) {
    $clean_kv = sanitize_text_field( $kv_attr_name );
    if ( function_exists( 'remove_accents' ) ) {
        $clean_kv = remove_accents( $clean_kv );
    }
    $clean_kv = strtolower( trim( $clean_kv ) );
    $clean_kv = str_replace( array( '_', '-' ), ' ', $clean_kv );
    
    // Quét qua các thuộc tính toàn cục hiện có trên WooCommerce
    $taxonomies = wc_get_attribute_taxonomies();
    if ( empty( $taxonomies ) ) {
        return false;
    }
    
    foreach ( $taxonomies as $tax ) {
        $tax_name  = $tax->attribute_name; // Ví dụ: 'size', 'mau', 'color'
        $tax_label = $tax->attribute_label; // Ví dụ: 'Size', 'Màu sắc', 'Kích thước'
        
        $clean_tax_name = strtolower( trim( $tax_name ) );
        $clean_tax_label = strtolower( trim( $tax_label ) );
        
        if ( function_exists( 'remove_accents' ) ) {
            $clean_tax_name  = remove_accents( $clean_tax_name );
            $clean_tax_label = remove_accents( $clean_tax_label );
        }
        
        $clean_tax_name  = str_replace( array( '_', '-' ), ' ', $clean_tax_name );
        $clean_tax_label = str_replace( array( '_', '-' ), ' ', $clean_tax_label );
        
        // 1. So khớp chính xác hoàn toàn (Ví dụ: 'color' === 'color')
        if ( $clean_kv === $clean_tax_name || $clean_kv === $clean_tax_label ) {
            return 'pa_' . $tax_name;
        }
        
        // 2. So khớp một phần (Ví dụ: 'mau sac' chứa 'mau' hoặc ngược lại)
        if ( strpos( $clean_kv, $clean_tax_name ) !== false || strpos( $clean_tax_name, $clean_kv ) !== false ) {
            return 'pa_' . $tax_name;
        }
        if ( strpos( $clean_kv, $clean_tax_label ) !== false || strpos( $clean_tax_label, $clean_kv ) !== false ) {
            return 'pa_' . $tax_name;
        }
    }
    
    return false;
}

/**
 * Thêm thuộc tính và tùy chọn giá trị vào sản phẩm cha
 */
function hn_add_attribute_to_parent( $parent_product, $attr_name, $attr_value ) {
    $attributes = $parent_product->get_attributes();
    
    // Kiểm tra xem có ánh xạ được sang thuộc tính toàn cục (Global Attribute pa_) không
    $taxonomy = hn_map_kiotviet_attribute_name( $attr_name );
    
    if ( $taxonomy && taxonomy_exists( $taxonomy ) ) {
        $slug = $taxonomy;
        
        // Tự động xóa thuộc tính tùy chỉnh trùng tên cũ (nếu có) để tránh bị nhân đôi (Ví dụ: COLOR vs Color)
        $old_custom_slug = sanitize_title( $attr_name );
        foreach ( $attributes as $key => $attr_obj ) {
            if ( ! is_a( $attr_obj, 'WC_Product_Attribute' ) ) {
                unset( $attributes[ $key ] );
                continue;
            }
            if ( 
                strtolower( $key ) === strtolower( $old_custom_slug ) || 
                strtolower( $key ) === strtolower( $attr_name ) ||
                strtolower( $attr_obj->get_name() ) === strtolower( $attr_name ) ||
                ( ! $attr_obj->is_taxonomy() && strtolower( remove_accents( $attr_obj->get_name() ) ) === strtolower( remove_accents( $attr_name ) ) )
            ) {
                unset( $attributes[ $key ] );
            }
        }
        
        // Đảm bảo term tồn tại trong hệ thống
        $term = term_exists( $attr_value, $taxonomy );
        if ( ! $term ) {
            $new_term = wp_insert_term( $attr_value, $taxonomy );
            $term_id = ( ! is_wp_error( $new_term ) && isset( $new_term['term_id'] ) ) ? intval( $new_term['term_id'] ) : 0;
        } else {
            $term_id = is_array( $term ) ? intval( $term['term_id'] ) : intval( $term );
        }
        
        // Gắn liên kết term cho sản phẩm cha
        if ( $term_id ) {
            wp_set_object_terms( $parent_product->get_id(), $term_id, $taxonomy, true );
        }
        
        $options = array();
        $changed = false;
        if ( isset( $attributes[ $slug ] ) && is_a( $attributes[ $slug ], 'WC_Product_Attribute' ) ) {
            $options = $attributes[ $slug ]->get_options();
        }
        if ( ! in_array( $term_id, $options, true ) ) {
            $options[] = $term_id;
            $changed = true;
        }
        
        if ( $changed || ! isset( $attributes[ $slug ] ) ) {
            $attribute = new WC_Product_Attribute();
            $tax_name_clean = str_replace( 'pa_', '', $taxonomy );
            $attribute->set_id( wc_attribute_taxonomy_id_by_name( $tax_name_clean ) );
            $attribute->set_name( $taxonomy );
            $attribute->set_options( $options );
            $attribute->set_position( count( $attributes ) );
            $attribute->set_visible( true );
            $attribute->set_variation( true );
            $attributes[ $slug ] = $attribute;
            
            $parent_product->set_attributes( $attributes );
            $parent_product->save();
        }
    } else {
        // Bỏ qua không tạo thuộc tính tùy chỉnh cục bộ, chỉ ghi log cảnh báo
        kiotviet_sync_log( "Bỏ qua thuộc tính '{$attr_name}': Không tìm thấy thuộc tính toàn cục tương ứng (như pa_color hoặc pa_size) trên WooCommerce.", 0, 'info' );
    }
}

/**
 * Đồng bộ sản phẩm cha (Simple hoặc Variable)
 */
function hn_sync_kiotviet_parent_product( $product_data, $stock, $price, $is_active, $category_name, $images ) {
    $sku           = isset( $product_data['code'] ) ? sanitize_text_field( $product_data['code'] ) : '';
    $name          = isset( $product_data['name'] ) ? sanitize_text_field( $product_data['name'] ) : '';
    $description   = isset( $product_data['description'] ) ? wp_kses_post( $product_data['description'] ) : '';
    $kv_product_id = intval( $product_data['id'] );
    $has_variants  = isset( $product_data['hasVariants'] ) ? (bool)$product_data['hasVariants'] : false;

    // 1. Kiểm tra tồn tại qua meta key
    $product_id = hn_find_parent_product_by_kv_id( $kv_product_id );

    // 2. Kiểm tra tồn tại qua SKU nếu chưa tìm thấy qua meta key
    if ( ! $product_id && ! empty( $sku ) ) {
        $product_id = wc_get_product_id_by_sku( $sku );
        // Thử tìm với SKU hậu tố -parent (nếu là dữ liệu cũ của plugin)
        if ( ! $product_id ) {
            $product_id = wc_get_product_id_by_sku( $sku . '-parent' );
        }
    }

    // 3. Phân loại sản phẩm WooCommerce
    $product_type = $has_variants ? 'variable' : 'simple';

    if ( $product_id ) {
        if ( get_post_status( $product_id ) === 'trash' ) {
            wp_untrash_post( $product_id );
            kiotviet_sync_log( "Khôi phục sản phẩm cha từ thùng rác do hàng hóa đang hoạt động trên KiotViet: ID #{$product_id}", $product_id, 'info' );
        }
        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return;
        }

        // Nếu loại sản phẩm thay đổi (ví dụ từ simple thành variable), xóa sản phẩm cũ để tạo mới
        if ( $product->get_type() !== $product_type ) {
            wp_delete_post( $product_id, true );
            $product_id = 0;
        }
    }

    if ( ! $product_id ) {
        if ( $product_type === 'variable' ) {
            $product = new WC_Product_Variable();
        } else {
            $product = new WC_Product_Simple();
        }
    }

    // Thiết lập SKU: Nếu là Variable Product (Sản phẩm biến thể), bỏ trống SKU cha để nhường SKU gốc cho biến thể con đầu tiên
    if ( $product_type === 'variable' ) {
        $old_sku = $product->get_sku();
        if ( ! empty( $old_sku ) ) {
            $product->set_sku( '' );
            wp_cache_delete( $old_sku, 'product_sku' );
        }
    } else {
        $old_sku = $product->get_sku();
        if ( $old_sku !== $sku ) {
            $product->set_sku( $sku );
            if ( ! empty( $old_sku ) ) {
                wp_cache_delete( $old_sku, 'product_sku' );
            }
            wp_cache_delete( $sku, 'product_sku' );
        }
    }

    // Cập nhật thông tin chung
    $product->set_name( $name );
    $product->set_description( $description );
    $product->set_status( $is_active ? 'publish' : 'draft' );
    $product->update_meta_data( '_kiotviet_product_id', $kv_product_id );
    $product->update_meta_data( '_kiotviet_product_code', $sku );

    // Đồng bộ chuyên mục (Category)
    if ( ! empty( $category_name ) ) {
        $term = get_term_by( 'name', $category_name, 'product_cat' );
        if ( ! $term ) {
            $new_term = wp_insert_term( $category_name, 'product_cat' );
            if ( ! is_wp_error( $new_term ) && isset( $new_term['term_id'] ) ) {
                $product->set_category_ids( array( $new_term['term_id'] ) );
            }
        } else {
            $product->set_category_ids( array( $term->term_id ) );
        }
    }

    if ( $product_type === 'simple' ) {
        $product->set_price( $price );
        $product->set_regular_price( $price );
        $product->set_manage_stock( true );
        $product->set_stock_quantity( $stock );
    } else {
        $product->set_manage_stock( false );
        $product->set_stock_quantity( null );
    }

    $product_id = $product->save();

    if ( $product_id ) {
        kiotviet_sync_log( "Đã đồng bộ sản phẩm chính: '{$name}' (SKU: {$sku}, Type: {$product_type})", $product_id, 'success' );
        
        // Đồng bộ hình ảnh
        if ( ! empty( $images ) ) {
            hn_sideload_product_images( $product_id, $images );
        }
    }
    return $product_id;
}

/**
 * Đồng bộ sản phẩm biến thể (Variation)
 */
function hn_sync_kiotviet_variation( $product_data, $master_id, $master_code, $stock, $price, $is_active ) {
    $sku           = isset( $product_data['code'] ) ? sanitize_text_field( $product_data['code'] ) : '';
    $name          = isset( $product_data['name'] ) ? sanitize_text_field( $product_data['name'] ) : '';
    $kv_product_id = intval( $product_data['id'] );
    $attributes    = isset( $product_data['attributes'] ) ? $product_data['attributes'] : array();

    // 1. Tìm sản phẩm cha trên website theo ID KiotViet hoặc SKU cha
    $parent_id = 0;
    if ( $master_id > 0 ) {
        $parent_id = hn_find_parent_product_by_kv_id( $master_id );
    }
    if ( ! $parent_id && ! empty( $master_code ) ) {
        $parent_id = hn_find_parent_product_by_kiotviet_code( $master_code );
        if ( ! $parent_id ) {
            $parent_id = wc_get_product_id_by_sku( $master_code );
            if ( ! $parent_id ) {
                $parent_id = wc_get_product_id_by_sku( $master_code . '-parent' );
            }
        }
    }

    // Fallback 1: Nếu biến thể đã tồn tại trong WooCommerce, lấy parent_id trực tiếp từ post_parent của nó
    if ( ! $parent_id ) {
        $existing_var_id = hn_find_product_by_kv_id( $kv_product_id );
        if ( ! $existing_var_id && ! empty( $sku ) ) {
            $existing_post_id = wc_get_product_id_by_sku( $sku );
            if ( $existing_post_id ) {
                $existing_product = wc_get_product( $existing_post_id );
                if ( $existing_product && $existing_product->get_type() === 'product_variation' ) {
                    $existing_var_id = $existing_post_id;
                }
            }
        }
        if ( $existing_var_id ) {
            $parent_var_post = get_post( $existing_var_id );
            $parent_id = $parent_var_post ? (int) $parent_var_post->post_parent : 0;
        }
    }

    // Fallback 2: Nếu chưa tìm thấy parent_id, tìm các biến thể khác cùng nhóm (SKU bắt đầu bằng SKU biến thể này + dấu gạch ngang)
    if ( ! $parent_id && ! empty( $sku ) ) {
        global $wpdb;
        $sibling_sku_pattern = $sku . '-%';
        $sibling_parent_id = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT p.post_parent 
             FROM $wpdb->posts p 
             INNER JOIN $wpdb->postmeta pm ON p.ID = pm.post_id 
             WHERE pm.meta_key = '_sku' AND pm.meta_value LIKE %s AND p.post_type = 'product_variation' AND p.post_parent > 0 LIMIT 1",
            $sibling_sku_pattern
        ) );
        if ( $sibling_parent_id ) {
            $parent_id = $sibling_parent_id;
        }
    }

    // 2. Nếu chưa có sản phẩm cha, tiến hành gọi API KiotViet để tải và tạo sản phẩm cha trước
    if ( ! $parent_id ) {
        $access_token = kiotviet_get_access_token();
        $retailer      = get_option( 'kiotviet_retailer' );
        if ( $access_token && $retailer ) {
            $url = '';
            if ( $master_id > 0 ) {
                $url = 'https://public.kiotapi.com/products/' . $master_id;
            } elseif ( ! empty( $master_code ) ) {
                $url = 'https://public.kiotapi.com/products/code/' . urlencode( $master_code );
            }
            
            if ( ! empty( $url ) ) {
                $response = wp_remote_get( $url, array(
                    'headers' => array(
                        'Authorization' => 'Bearer ' . $access_token,
                        'Retailer'      => $retailer,
                        'Content-Type'  => 'application/json',
                    ),
                    'timeout' => 20,
                ) );
                
                if ( ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 200 ) {
                    $parent_data = json_decode( wp_remote_retrieve_body( $response ), true );
                    if ( ! empty( $parent_data ) ) {
                        // Ép buộc sản phẩm cha phải là biến thể (variable)
                        $parent_data['hasVariants'] = true;
                        
                        $parent_sku          = isset( $parent_data['code'] ) ? sanitize_text_field( $parent_data['code'] ) : '';
                        $parent_name         = isset( $parent_data['name'] ) ? sanitize_text_field( $parent_data['name'] ) : '';
                        $parent_price        = isset( $parent_data['basePrice'] ) ? floatval( $parent_data['basePrice'] ) : 0;
                        $parent_description  = isset( $parent_data['description'] ) ? wp_kses_post( $parent_data['description'] ) : '';
                        $parent_active       = isset( $parent_data['isActive'] ) ? (bool)$parent_data['isActive'] : true;
                        $parent_category     = isset( $parent_data['categoryName'] ) ? sanitize_text_field( $parent_data['categoryName'] ) : '';
                        $parent_images       = isset( $parent_data['images'] ) ? $parent_data['images'] : array();
                        
                        $parent_id = hn_sync_kiotviet_parent_product( $parent_data, 0, $parent_price, $parent_active, $parent_category, $parent_images );
                        
                        // Tìm lại sản phẩm cha sau khi tạo nếu chưa nhận được ID trực tiếp
                        if ( ! $parent_id ) {
                            if ( $master_id > 0 ) {
                                $parent_id = hn_find_parent_product_by_kv_id( $master_id );
                            }
                            if ( ! $parent_id && ! empty( $master_code ) ) {
                                $parent_id = hn_find_parent_product_by_kiotviet_code( $master_code );
                                if ( ! $parent_id ) {
                                    $parent_id = wc_get_product_id_by_sku( $master_code );
                                    if ( ! $parent_id ) {
                                        $parent_id = wc_get_product_id_by_sku( $master_code . '-parent' );
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    if ( ! $parent_id ) {
        kiotviet_sync_log( "Không thể đồng bộ biến thể '{$name}' do không tìm thấy hoặc không thể tạo sản phẩm cha.", 0, 'error' );
        return;
    }

    $parent_product = wc_get_product( $parent_id );
    if ( ! $parent_product ) {
        return;
    }

    // Đảm bảo sản phẩm cha (Variable Product) không có SKU để nhường SKU gốc cho biến thể con đầu tiên
    $parent_sku = $parent_product->get_sku();
    if ( ! empty( $parent_sku ) ) {
        $parent_product->set_sku( '' );
        wp_cache_delete( $parent_sku, 'product_sku' );
    }
    
    // Lưu thông tin định danh KiotViet cho sản phẩm cha để tra cứu nhanh lần sau (nếu không có master_id thì xóa để tránh trùng lặp)
    $parent_product->update_meta_data( '_kiotviet_product_code', $master_code );
    if ( $master_id > 0 ) {
        $parent_product->update_meta_data( '_kiotviet_product_id', $master_id );
    } else {
        $parent_product->delete_meta_data( '_kiotviet_product_id' );
    }
    $parent_product->save();
    
    wp_cache_delete( $parent_id, 'products' );
    delete_transient( 'wc_product_loop' );

    // Đảm bảo loại sản phẩm cha là variable
    if ( $parent_product->get_type() !== 'variable' ) {
        wp_set_object_terms( $parent_id, 'variable', 'product_type' );
        $parent_product = wc_get_product( $parent_id );
    }

    // 3. Cập nhật và lưu các thuộc tính vào sản phẩm cha
    $attr_values = array();
    foreach ( $attributes as $attr ) {
        $attr_name  = sanitize_text_field( $attr['attributeName'] );
        $attr_value = sanitize_text_field( $attr['attributeValue'] );
        $attr_values[] = $attr_value;
        hn_add_attribute_to_parent( $parent_product, $attr_name, $attr_value );
    }

    // 4. Tìm kiếm biến thể trên website (Đảm bảo ID tìm thấy thực sự là loại post 'product_variation')
    $variation_id = hn_find_product_by_kv_id( $kv_product_id );
    if ( $variation_id && get_post_type( $variation_id ) !== 'product_variation' ) {
        $variation_id = 0;
    }

    if ( ! $variation_id && ! empty( $sku ) ) {
        $existing_post_id = wc_get_product_id_by_sku( $sku );
        if ( $existing_post_id ) {
            $existing_product = wc_get_product( $existing_post_id );
            if ( $existing_product && $existing_product->get_type() !== 'product_variation' ) {
                // Xóa sản phẩm trùng SKU cũ không phải biến thể (ví dụ sản phẩm cha bị tạo sai lần trước)
                wp_delete_post( $existing_post_id, true );
                kiotviet_sync_log( "Xóa sản phẩm trùng SKU cũ không phải biến thể để giải phóng SKU: '{$sku}'", 0, 'info' );
                $variation_id = 0;
            } else {
                $variation_id = $existing_post_id;
            }
        }
    }

    if ( $variation_id ) {
        if ( get_post_status( $variation_id ) === 'trash' ) {
            wp_untrash_post( $variation_id );
            kiotviet_sync_log( "Khôi phục biến thể từ thùng rác do hàng hóa đang hoạt động trên KiotViet: ID #{$variation_id}", $variation_id, 'info' );
        }
        $variation = new WC_Product_Variation( $variation_id );
    } else {
        $variation = new WC_Product_Variation();
        $variation->set_parent_id( $parent_id );
        $variation->set_sku( $sku );
    }

    // Cập nhật thông tin chi tiết của biến thể
    $variation->set_name( $parent_product->get_name() . ' - ' . implode( ', ', $attr_values ) );
    $variation->set_status( $is_active ? 'publish' : 'draft' );
    $variation->set_price( $price );
    $variation->set_regular_price( $price );
    $variation->set_manage_stock( true );
    $variation->set_stock_quantity( $stock );
    $variation->update_meta_data( '_kiotviet_product_id', $kv_product_id );
    $variation->update_meta_data( '_kiotviet_product_code', $sku );

    // Gán thuộc tính cụ thể cho biến thể này
    $variation_attributes = array();
    foreach ( $attributes as $attr ) {
        $attr_name  = sanitize_text_field( $attr['attributeName'] );
        $attr_value = sanitize_text_field( $attr['attributeValue'] );
        
        $taxonomy = hn_map_kiotviet_attribute_name( $attr_name );
        if ( $taxonomy && taxonomy_exists( $taxonomy ) ) {
            // Đối với thuộc tính toàn cục (Global Attribute), WooCommerce yêu cầu slug của term
            $term = get_term_by( 'name', $attr_value, $taxonomy );
            if ( $term ) {
                $variation_attributes[ $taxonomy ] = $term->slug;
            } else {
                $variation_attributes[ $taxonomy ] = sanitize_title( $attr_value );
            }
        }
    }
    // Xóa các attribute meta cũ lỗi thời của biến thể này (ví dụ: 'attribute_color' thay vì 'attribute_pa_color')
    if ( $variation_id ) {
        $old_meta_keys = get_post_custom_keys( $variation_id );
        if ( ! empty( $old_meta_keys ) ) {
            foreach ( $old_meta_keys as $meta_key ) {
                if ( strpos( $meta_key, 'attribute_' ) === 0 ) {
                    $attr_slug = str_replace( 'attribute_', '', $meta_key );
                    if ( ! isset( $variation_attributes[ $attr_slug ] ) ) {
                        delete_post_meta( $variation_id, $meta_key );
                    }
                }
            }
        }
    }

    $variation->set_attributes( $variation_attributes );
    $variation_id = $variation->save();

    if ( $variation_id ) {
        kiotviet_sync_log( "Đã đồng bộ biến thể: '{$variation->get_name()}' (SKU: {$sku})", $variation_id, 'success' );
        
        // Đồng bộ hình ảnh riêng biệt của biến thể (nếu có)
        $images = isset( $product_data['images'] ) ? $product_data['images'] : array();
        if ( ! empty( $images ) ) {
            hn_sideload_product_images( $variation_id, $images );
        }
    }
}


/**
 * Hàm chính nhận ID sản phẩm KiotViet, gọi API chi tiết và đồng bộ
 */
function hn_sync_kiotviet_product_by_id( $kv_product_id ) {
    $access_token = kiotviet_get_access_token();
    $retailer      = get_option( 'kiotviet_retailer' );
    $branch_id     = get_option( 'kiotviet_branch_id' );
    
    if ( empty( $branch_id ) ) {
        $branch_id = get_option( 'kiotviet_default_branch_id' );
    }
    
    if ( ! $access_token || ! $retailer ) {
        return;
    }
    
    // Gọi API chi tiết hàng hóa từ KiotViet
    $url = 'https://public.kiotapi.com/products/' . $kv_product_id;
    $response = wp_remote_get( $url, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $access_token,
            'Retailer'      => $retailer,
            'Content-Type'  => 'application/json',
        ),
        'timeout' => 20,
    ) );
    
    if ( is_wp_error( $response ) ) {
        kiotviet_sync_log( "Lỗi kết nối API lấy chi tiết sản phẩm #{$kv_product_id}: " . $response->get_error_message(), 0, 'error' );
        return;
    }
    
    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    
    if ( $code !== 200 ) {
        kiotviet_sync_log( "API lấy chi tiết sản phẩm #{$kv_product_id} trả về lỗi HTTP {$code}: {$body}", 0, 'error' );
        return;
    }
    
    $product_data = json_decode( $body, true );
    if ( empty( $product_data ) ) {
        return;
    }
    
    $product_code = isset( $product_data['code'] ) ? sanitize_text_field( $product_data['code'] ) : '';
    $master_code  = isset( $product_data['masterCode'] ) ? sanitize_text_field( $product_data['masterCode'] ) : '';
    $master_id    = isset( $product_data['masterProductId'] ) ? intval( $product_data['masterProductId'] ) : 0;
    
    // Lọc theo tiền tố SKU
    $sku_prefix = get_option( 'kiotviet_sku_prefix', '' );
    if ( ! empty( $sku_prefix ) ) {
        if ( strpos( $product_code, $sku_prefix ) !== 0 ) {
            kiotviet_sync_log( "Bỏ qua đồng bộ sản phẩm: SKU '{$product_code}' không khớp tiền tố lọc '{$sku_prefix}'.", 0, 'info' );
            return;
        }
    }
    
    // Ghi log bắt đầu đồng bộ để dễ dàng khoanh vùng lỗi crash
    kiotviet_sync_log( "Bắt đầu đồng bộ chi tiết: SKU '{$product_code}' (ID #{$kv_product_id})", 0, 'info' );
    
    $price        = isset( $product_data['basePrice'] ) ? floatval( $product_data['basePrice'] ) : 0;
    $is_active    = isset( $product_data['isActive'] ) ? (bool)$product_data['isActive'] : true;
    $category_name = isset( $product_data['categoryName'] ) ? sanitize_text_field( $product_data['categoryName'] ) : '';
    $images       = isset( $product_data['images'] ) ? $product_data['images'] : array();
    
    // Tìm tồn kho ứng với chi nhánh đã cài đặt
    $stock = 0;
    if ( ! empty( $branch_id ) && isset( $product_data['inventories'] ) ) {
        foreach ( $product_data['inventories'] as $inv ) {
            if ( intval( $inv['branchId'] ) === intval( $branch_id ) ) {
                // Hỗ trợ cả 'onHand' và 'OnHand'
                if ( isset( $inv['onHand'] ) ) {
                    $stock = floatval( $inv['onHand'] );
                } elseif ( isset( $inv['OnHand'] ) ) {
                    $stock = floatval( $inv['OnHand'] );
                }
                break;
            }
        }
    }
    
    $is_variation = ( $master_id > 0 ) || ( ! empty( $master_code ) && $master_code !== $product_code );
    
    if ( $is_variation ) {
        // Đồng bộ biến thể
        hn_sync_kiotviet_variation( $product_data, $master_id, $master_code, $stock, $price, $is_active );
    } else {
        // Đồng bộ sản phẩm chính
        hn_sync_kiotviet_parent_product( $product_data, $stock, $price, $is_active, $category_name, $images );
    }
}
