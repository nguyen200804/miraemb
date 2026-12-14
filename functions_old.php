<?php
/**
 * Theme functions and definitions.
 *
 * For additional information on potential customization options,
 * read the developers' documentation:
 *
 * https://developers.elementor.com/docs/hello-elementor-theme/
 *
 * @package HelloElementorChild
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

define('HELLO_ELEMENTOR_CHILD_VERSION', '2.0.0');

/**
 * Load child theme scripts & styles.
 *
 * @return void
 */
function hello_elementor_child_scripts_styles()
{

    wp_enqueue_style(
        'hello-elementor-child-style',
        get_stylesheet_directory_uri() . '/style.css',
    [
        'hello-elementor-theme-style',
    ],
        HELLO_ELEMENTOR_CHILD_VERSION
    );

}
add_action('wp_enqueue_scripts', 'hello_elementor_child_scripts_styles', 20);






add_shortcode('base_products_grid', function ($atts) {
    $atts = shortcode_atts([
        'category' => '',
        'limit' => 4,
    ], $atts, 'base_products_grid');

    $args = [
        'post_type' => 'product',
        'posts_per_page' => intval($atts['limit']),
    ];

    if ($atts['category']) {
        $args['tax_query'][] = [
            'taxonomy' => 'product_cat',
            'field' => 'slug',
            'terms' => $atts['category']
        ];
    }

    $query = new WP_Query($args);
    if (!$query->have_posts())
        return '<p>Không có sản phẩm base nào.</p>';

    $html = '<div class="base-products-grid">';

    while ($query->have_posts()) {
        $query->the_post();
        $product = wc_get_product(get_the_ID());

        // Ảnh lấy trực tiếp từ sản phẩm
        $image_url = get_the_post_thumbnail_url(get_the_ID(), 'medium');
        $image_html = $image_url
            ? '<img src="' . esc_url($image_url) . '" alt="' . esc_attr($product->get_name()) . '">'
            : '';

        $title = $product->get_name();

        // Lấy taxonomy collection (nếu có)
        $collections = wp_get_post_terms(get_the_ID(), 'collection');
        $collection_name = ($collections && !is_wp_error($collections))
            ? $collections[0]->name
            : '';

        $price = $product->get_price_html();

        $html .= '<div class="base-product-box">';
        $html .= '<div class="bp-image"><a href="' . get_permalink() . '">' . $image_html . '</a></div>';
        $html .= '<div class="bp-text">';
        $html .= '<h3 class="bp-title"><a href="' . get_permalink() . '">' . esc_html($title) . '</a></h3>';
        if ($collection_name)
            $html .= '<div class="bp-collection">' . esc_html($collection_name) . '</div>';
        $html .= '<div class="bp-price">' . $price . '</div>';
        $html .= '</div>';
        $html .= '</div>';
    }

    wp_reset_postdata();
    $html .= '</div>';

    return $html;

});



function custom_marquee_shortcode()
{
    return '<marquee behavior="scroll" direction="left" scrollamount="5" loop="-1">AN UI PHONG CÁCH SẮC ĐẸP ĐỘC ĐÁO CÁ TÍNH THĂM MỸ CHẤT LƯỢNG</marquee>';
}
add_shortcode('marquee_simple', 'custom_marquee_shortcode');







/* ============================================================================
 * Shortcode: [hn_marquee] ... [/hn_marquee]
 * - Nhiều khối nội dung, ngăn bằng separator (mặc định: ||)
 * - Tạo khoảng trống bằng khối rỗng (để trống giữa 2 separator) hoặc &nbsp;
 * - repeat: nhân bản nội dung để chạy dài
 * - speed (px/s), direction (right = phải → trái, left = trái → phải)
 * - pause_on_hover: dừng/không dừng khi hover
 * - bullet: yes|no (tự thêm ký tự đầu dòng), bullet_char: ký tự dấu (mặc định •)
 * - Mặc định màu chữ #B89784, uppercase, chữ to
 * ============================================================================ */

if (!function_exists('hn_marquee_shortcode')) {
    function hn_marquee_shortcode($atts, $content = null)
    {
        $atts = shortcode_atts(
            array(
            'separator' => '||', // ký tự ngăn cách các khối
            'color' => '#B89784', // màu chữ
            'font_size' => '24px', // có thể dùng clamp(...)
            'font_weight' => '700',
            'uppercase' => 'yes', // yes|no
            'letter_spacing' => '0.06em',
            'gap' => '48px', // khoảng cách giữa các khối
            'spacer_width' => '120px', // độ rộng của khối rỗng
            'repeat' => '2', // số lần lặp nội dung
            'speed' => '80', // px/giây
            'direction' => 'right', // right = phải→trái, left = trái→phải
            'pause_on_hover' => 'yes', // yes|no
            'bullet' => 'no', // yes|no: tự thêm dấu trước text
            'bullet_char' => '•', // ký tự dấu
            'bg' => 'transparent',
            'padding' => '10px 0',
        ),
            $atts,
            'hn_marquee'
        );

        // Lấy & làm sạch thuộc tính
        $sep = (string)$atts['separator'];
        $color = sanitize_text_field($atts['color']);
        $font_size = sanitize_text_field($atts['font_size']);
        $font_weight = sanitize_text_field($atts['font_weight']);
        $uppercase = strtolower(sanitize_text_field($atts['uppercase'])) === 'yes';
        $letter_spacing = sanitize_text_field($atts['letter_spacing']);
        $gap = sanitize_text_field($atts['gap']);
        $spacer_width = sanitize_text_field($atts['spacer_width']);
        $repeat = max(1, absint($atts['repeat']));
        $speed = max(10, absint($atts['speed']));
        $direction = (strtolower($atts['direction']) === 'right') ? 'right' : 'left';
        $pause_on_hover = strtolower(sanitize_text_field($atts['pause_on_hover'])) === 'yes';
        $bullet_on = strtolower(sanitize_text_field($atts['bullet'])) === 'yes';
        $bullet_char = sanitize_text_field($atts['bullet_char']);
        $bg = sanitize_text_field($atts['bg']);
        $padding = sanitize_text_field($atts['padding']);

        // Xử lý nội dung
        $raw = trim(do_shortcode((string)$content));
        $parts = array();

        if ($raw !== '') {
            // Tách theo separator, đồng thời chấp nhận xuống dòng như một “ngăn”
            $pattern = '/\s*' . preg_quote($sep, '/') . '\s*|\R+/u';
            $tmp = preg_split($pattern, $raw);
            if (is_array($tmp)) {
                foreach ($tmp as $p) {
                    // GIỮ KHỐI RỖNG: để tạo spacer
                    $t = wp_strip_all_tags($p, false);
                    $t = preg_replace('/&nbsp;+/i', ' ', $t);
                    $t = trim((string)$t);
                    $parts[] = ($t === '') ? '' : $p;
                }
            }
        }

        // Nếu người dùng không nhập gì, tạo mẫu demo
        if (empty($parts)) {
            $parts = array('MARQUEE DEMO', '', 'THÊM NỘI DUNG CỦA BẠN', '', 'FLASH SALE CUỐI TUẦN');
        }

        // Nhân bản nội dung theo repeat
        $items = array();
        for ($i = 0; $i < $repeat; $i++) {
            $items = array_merge($items, $parts);
        }

        $uid = wp_unique_id('hn-marquee-');
        $hover_class = $pause_on_hover ? ' hn-marquee--pauseable' : '';

        // CSS/JS output
        ob_start();
?>
		<div id="<?php echo esc_attr($uid); ?>" class="hn-marquee<?php echo esc_attr($hover_class); ?>" role="region" aria-label="Marquee">
			<div class="hn-marquee__mask">
				<div class="hn-marquee__track" aria-hidden="true">
					<ul class="hn-marquee__row">
						<?php foreach ($items as $txt): ?>
							<?php
            $clean = wp_strip_all_tags($txt, false);
            $clean_nbsp_removed = preg_replace('/&nbsp;+/i', ' ', $clean);
            $clean_trim = trim((string)$clean_nbsp_removed);
            if ($clean_trim === ''): ?>
								<li class="hn-marquee__spacer" aria-hidden="true"></li>
							<?php
            else: ?>
								<li class="hn-marquee__item">
									<span>
										<?php
                if ($bullet_on && $bullet_char !== '') {
                    echo esc_html($bullet_char . ' ');
                }
                echo esc_html($clean);
?>
									</span>
								</li>
							<?php
            endif; ?>
						<?php
        endforeach; ?>

						<!-- Clone row để tạo vòng lặp liền mạch -->
						<?php foreach ($items as $txt): ?>
							<?php
            $clean = wp_strip_all_tags($txt, false);
            $clean_nbsp_removed = preg_replace('/&nbsp;+/i', ' ', $clean);
            $clean_trim = trim((string)$clean_nbsp_removed);
            if ($clean_trim === ''): ?>
								<li class="hn-marquee__spacer" aria-hidden="true"></li>
							<?php
            else: ?>
								<li class="hn-marquee__item">
									<span>
										<?php
                if ($bullet_on && $bullet_char !== '') {
                    echo esc_html($bullet_char . ' ');
                }
                echo esc_html($clean);
?>
									</span>
								</li>
							<?php
            endif; ?>
						<?php
        endforeach; ?>
					</ul>
				</div>
			</div>
		</div>

		<style>
			#<?php echo esc_js($uid); ?>{
				--hn-marquee-bg: <?php echo esc_html($bg); ?>;
				--hn-marquee-padding: <?php echo esc_html($padding); ?>;
				--hn-color: <?php echo esc_html($color); ?>;
				--hn-font-size: <?php echo esc_html($font_size); ?>;
				--hn-font-weight: <?php echo esc_html($font_weight); ?>;
				--hn-letter-spacing: <?php echo esc_html($letter_spacing); ?>;
				--hn-gap: <?php echo esc_html($gap); ?>;
				--hn-spacer-width: <?php echo esc_html($spacer_width); ?>;
				--hn-direction: <?php echo($direction === 'right') ? '1' : '-1'; ?>; /* 1 = phải→trái, -1 = trái→phải */
				--hn-duration: 20s; /* sẽ cập nhật bằng JS theo speed */
			}
			#<?php echo esc_js($uid); ?> .hn-marquee__mask{
				background: var(--hn-marquee-bg);
				padding: var(--hn-marquee-padding);
				overflow: hidden;
				width: 100%;
			}
			#<?php echo esc_js($uid); ?> .hn-marquee__track{
				display: block;
				user-select: none;
				will-change: transform;
			}
			#<?php echo esc_js($uid); ?> .hn-marquee__row{
				display: inline-flex;
				align-items: center;
				gap: var(--hn-gap);
				white-space: nowrap;
				animation: <?php echo esc_js($uid); ?>-scroll var(--hn-duration) linear infinite;
				/* 🔥 Bỏ dấu chấm mặc định của ul/li */
				list-style: none;
				margin: 0;
				padding: 0;
			}
			#<?php echo esc_js($uid); ?>.hn-marquee--pauseable .hn-marquee__row:hover{
				animation-play-state: paused;
			}
			#<?php echo esc_js($uid); ?> .hn-marquee__item span{
				display: inline-block;
				color: var(--hn-color);
				font-size: var(--hn-font-size);
				font-weight: var(--hn-font-weight);
				letter-spacing: var(--hn-letter-spacing);
				text-transform: <?php echo $uppercase ? 'uppercase' : 'none'; ?>;
				line-height: 1.25;
			}
			#<?php echo esc_js($uid); ?> .hn-marquee__spacer{
				display: inline-block;
				width: var(--hn-spacer-width);
				min-height: 1px;
			}
			/* Keyframes: dịch chuyển nửa chiều dài (đã nhân đôi nội dung) theo hướng */
			@keyframes <?php echo esc_js($uid); ?>-scroll{
				from { transform: translateX(0); }
				to   { transform: translateX(calc(var(--hn-direction) * -50%)); }
			}
		</style>

		<script>
		(function(){
			try{
				var root  = document.getElementById('<?php echo esc_js($uid); ?>');
				if(!root) return;
				var row   = root.querySelector('.hn-marquee__row');
				if(!row) return;

				// Tính duration = width / speed (speed = px/giây)
				var speed = <?php echo (int)$speed; ?>;
				function recalc(){
					var width = row.getBoundingClientRect().width / 2; // vì đã nhân đôi items
					if (width && isFinite(width) && width > 0) {
						var dur = width / speed;
						if (dur < 6)  dur = 6;
						if (dur > 60) dur = 60;
						row.style.setProperty('--hn-duration', dur + 's');
					}
				}
				recalc();

				var t;
				window.addEventListener('resize', function(){
					clearTimeout(t);
					t = setTimeout(recalc, 150);
				});
			}catch(e){}
		})();
		</script>
		<?php
        return ob_get_clean();
    }
}
add_shortcode('hn_marquee', 'hn_marquee_shortcode');

add_action('template_redirect', function () {
    if (!is_product())
        return;
    $p = wc_get_product(get_the_ID());
    if (!$p)
        return;

    // đổi theo slug thật của sản phẩm bạn tạo
    $target_slug = 'san-pham-khac';
    $home_url = home_url('/');

    if ($target_slug === get_post_field('post_name', $p->get_id())) {
        wp_safe_redirect($home_url);
        exit;
    }
});
// DÙNG: dán vào functions.php (theme con) hoặc làm plugin nhỏ
// Hiển thị taxonomy theo tên slug
function show_product_taxonomy($atts)
{
    global $product;

    if (!$product)
        return '';

    $atts = shortcode_atts([
        'taxonomy' => 'collection', // mặc định category
    ], $atts, 'product_taxonomy');

    $terms = wp_get_post_terms($product->get_id(), $atts['taxonomy']);

    if (empty($terms) || is_wp_error($terms)) {
        return '';
    }

    $names = wp_list_pluck($terms, 'name');

    return implode(', ', $names);
}
add_shortcode('product_taxonomy', 'show_product_taxonomy');
function fix_cpt_show_in_rest()
{
    global $wp_post_types;
    if (isset($wp_post_types['product_completed'])) {
        $wp_post_types['product_completed']->show_in_rest = true;
    }
}
add_action('init', 'fix_cpt_show_in_rest', 20);
add_shortcode('product_finished_grid', function ($atts) {
    $atts = shortcode_atts(['limit' => 4], $atts, 'product_finished_grid');
    $args = [
        'post_type' => 'product-finished',
        'posts_per_page' => intval($atts['limit']),
        'post_status' => 'publish',
    ];
    $q = new WP_Query($args);
    ob_start();
?>
    <style>
        .product-finished-grid { display: flex; gap: 16px; width: 100%; flex-wrap: wrap; }
        .product-finished-item {
            display: flex; flex-direction: column; gap: 4px;
            flex: 1 1 calc(25% - 12px); max-width: calc(25% - 12px);
            background: linear-gradient(to top, rgba(253, 233, 226, 1) 0%, rgba(253, 233, 226, 0) 100%);
            border-radius: 16px; justify-content: flex-start;
            align-items: center; box-sizing: border-box; text-decoration: none;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            padding-top: 24px;
        }
        /* Chỉ thêm hiệu ứng hover nếu item có gallery */
        .product-finished-item[data-gallery]:hover {
            cursor: pointer; transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.08);
        }
        .thumb-circle { width: 75%; aspect-ratio: 1/1; }
        .thumb-circle img { width: 100%; object-fit: cover; aspect-ratio: 1/1; border-radius: 10000px; }
        .product-finished-title { padding-top: 16px; text-align: center; padding-bottom: 8px; color: #b89784; text-transform: uppercase; font-size: 16px; line-height: 1.4; margin: 0; }
        .product-finished-content { text-align: center; padding-bottom: 24px; font-size: 14px; }
        .product-finished-content p { color: #B89784; margin: 0; }
        .fancybox__backdrop {
			background: rgba(0, 0, 0, 0.7) !important;
		}
        @media (max-width: 1024px) { .product-finished-item { flex: 1 1 calc(33.333% - 12px); max-width: calc(33.333% - 12px); } }
        @media (max-width: 768px) { .product-finished-item { flex: 1 1 calc(50% - 12px); max-width: calc(50% - 12px); } }
        @media (max-width: 480px) { .product-finished-item { flex: 1 1 100%; max-width: 100%; } }
    </style>
    <?php
    if ($q->have_posts()) {
        echo '<div class="product-finished-grid">';
        while ($q->have_posts()) {
            $q->the_post();

            // =================== LOGIC MỚI: GỌN HƠN ===================
            $gallery_images = get_field('list_feedback', get_the_ID());
            $image_urls = [];
            $gallery_json = '';

            if (!empty($gallery_images)) {
                foreach ($gallery_images as $image_data) {
                    // Lấy URL full-size một cách linh hoạt
                    $url = is_array($image_data) ? $image_data['url'] : wp_get_attachment_image_url($image_data, 'full');
                    if ($url) {
                        $image_urls[] = ['src' => $url, 'type' => 'image'];
                    }
                }
                // Chuyển mảng ảnh thành chuỗi JSON để gán vào data attribute
                if (!empty($image_urls)) {
                    $gallery_json = htmlspecialchars(json_encode($image_urls), ENT_QUOTES, 'UTF-8');
                }
            }
?>
            
            <div class="product-finished-item" <?php if ($gallery_json)
                echo 'data-gallery="' . $gallery_json . '"'; ?>>
                <?php
            if (has_post_thumbnail()) {
                echo '<div class="thumb-circle">';
                the_post_thumbnail('medium');
                echo '</div>';
            }
            echo '<h3 class="product-finished-title">' . get_the_title() . '</h3>';
            echo '<div class="product-finished-content"><p><span>Mira – Embroidery Giftshop</span></p></div>';
?>
            </div>
            
            <?php
        // =================== KẾT THÚC LOGIC MỚI ===================
        }
        echo '</div>';
    }
    wp_reset_postdata();
?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Fancybox !== 'undefined' && !document.body.classList.contains('fancybox-initialized-grid')) {
            document.body.classList.add('fancybox-initialized-grid');

            // =================== SỬA ĐỔI: KÍCH HOẠT FANCYBOX BẰNG JAVASCRIPT ===================
            document.querySelectorAll('.product-finished-item[data-gallery]').forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const galleryData = JSON.parse(this.dataset.gallery);
                    if (galleryData && galleryData.length > 0) {
                        Fancybox.show(galleryData, {
                            loop: true,
                            buttons: ["zoom", "slideShow", "thumbs", "close"],
                            thumbs: { autoStart: true },
                        });
                    }
                });
            });
            // =================================================================================
        }
    });
    </script>
    <?php
    return ob_get_clean();
});

function custom_add_quicksand_font()
{
    wp_enqueue_style(
        'custom-quicksand-font',
        'https://fonts.googleapis.com/css2?family=Quicksand:wght@300..700&display=swap',
        false
    );
}
add_action('wp_enqueue_scripts', 'custom_add_quicksand_font');

function mira_enqueue_fancybox()
{
    // Thêm CSS của Fancybox
    wp_enqueue_style('fancybox-css', 'https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css', [], '5.0');

    // Thêm JavaScript của Fancybox
    wp_enqueue_script('fancybox-js', 'https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js', [], '5.0', true);
}
add_action('wp_enqueue_scripts', 'mira_enqueue_fancybox');











// Bước 1: Tải thư viện Swiper.js
add_action('wp_enqueue_scripts', 'huy_enqueue_swiper_for_grid_final_v5');
function huy_enqueue_swiper_for_grid_final_v5()
{
    global $post;
    if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'product_grid_with_slider')) {
        wp_enqueue_style('swiper-css', 'https://unpkg.com/swiper/swiper-bundle.min.css', array(), '8.4.5');
        wp_enqueue_script('swiper-js', 'https://unpkg.com/swiper/swiper-bundle.min.js', array(), '8.4.5', true);
    }
}

// Bước 2: Đăng ký shortcode [product_grid_with_slider]
add_shortcode('product_grid_with_slider', 'huy_create_product_grid_slider_final_v5');
function huy_create_product_grid_slider_final_v5($atts)
{

    $atts = shortcode_atts(array(
        'limit' => '9999', 'columns' => '4', 'category' => '',
        'orderby' => 'date', 'order' => 'DESC',
    ), $atts, 'product_grid_with_slider');

    $args = array(
        'post_type' => 'product', 'post_status' => 'publish',
        'posts_per_page' => intval($atts['limit']),
        'orderby' => $atts['orderby'], 'order' => $atts['order'],
    );

    if (!empty($atts['category'])) {
        $args['tax_query'] = array(array('taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $atts['category']));
    }

    $products_query = new WP_Query($args);
    if (!$products_query->have_posts()) {
        return '<p>Không có sản phẩm nào phù hợp.</p>';
    }

    ob_start();
?>
    <div class="huy-product-grid-wrapper">
		<?php while ($products_query->have_posts()):
        $products_query->the_post(); ?>
			<?php
        global $product;
        $product_id = $product->get_id();
        $featured_image_id = $product->get_image_id();
        $gallery_image_ids = $product->get_gallery_image_ids();
        if ($featured_image_id) {
            $gallery_image_ids = array_diff($gallery_image_ids, [$featured_image_id]);
        }
        $unique_slider_class = 'huy-product-swiper-' . $product_id;
        $unique_wrapper_class = 'huy-wrapper-' . $product_id;

        // Lấy URL ảnh đại diện (nếu có)
        $feat_img_url = $featured_image_id ? wp_get_attachment_image_url($featured_image_id, 'medium_large') : ''; // Lấy URL hoặc chuỗi rỗng
        $placeholder_url = wc_placeholder_img_src('medium_large'); // Lấy URL ảnh placeholder của WC

        // Sử dụng ảnh đại diện hoặc placeholder làm background
        $background_image_url = $feat_img_url ? $feat_img_url : $placeholder_url;
?>
			<div class="huy-dev-product-wrapper">
				<a href="<?php the_permalink(); ?>"
				   class="huy-product-main-img"
				   style="background-image: url('<?php echo esc_url($background_image_url); ?>');">
					<?php /* Để trống bên trong, thẻ a giờ là container */?>
				</a>

				<div class="product-grid-item">
					<div class="huy-product-slider-wrapper <?php echo $unique_wrapper_class; ?>">
						<?php if (!empty($gallery_image_ids)): ?>
							<div class="swiper <?php echo $unique_slider_class; ?>">
								<div class="swiper-wrapper">
									<?php foreach ($gallery_image_ids as $image_id): ?>
										<div class="swiper-slide">
											<a href="<?php the_permalink(); ?>">
												<img src="<?php echo esc_url(wp_get_attachment_image_url($image_id, 'medium_large')); ?>" alt="<?php echo esc_attr(get_post_meta($image_id, '_wp_attachment_image_alt', true)); ?>">
											</a>
										</div>
									<?php
            endforeach; ?>
								</div>
							</div>
							<div class="swiper-pagination"></div>
						<?php
        else: ?>
							<div class="no-gallery-placeholder" style="background-image: url('<?php echo esc_url($background_image_url); ?>');">
								<?php // Placeholder cho gallery cũng dùng background ?>
							</div>
						<?php
        endif; ?>
					</div>

					<div class="product-info-wrapper">
					   <div class="product-grid-custom-info">
						   <?php echo do_shortcode('[product_taxonomy]'); ?>
					   </div>
					   <h3 class="product-grid-title">
						   <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					   </h3>
					</div>
				</div>
			</div>
			<script>
			   document.addEventListener('DOMContentLoaded', function () {
				   const sliderElement = document.querySelector('.<?php echo $unique_slider_class; ?>');
				   if (sliderElement && typeof window.swiper_<?php echo esc_attr($product_id); ?> === 'undefined') {
					   window.swiper_<?php echo esc_attr($product_id); ?> = new Swiper('.<?php echo $unique_slider_class; ?>', {
						   loop: <?php echo !empty($gallery_image_ids) && count($gallery_image_ids) > 1 ? 'true' : 'false'; ?>,
						   pagination: {
							   el: '.<?php echo $unique_wrapper_class; ?> .swiper-pagination',
							   clickable: true,
						   },
					   });
				   }
			   });
			</script>
		<?php
    endwhile; ?>
	</div>
	<style>
		/* ... (Font và .huy-product-grid-wrapper giữ nguyên) ... */
		.huy-product-grid-wrapper { display: flex; flex-wrap: wrap; margin: 0; gap: 6px; width: 100%;}
		.huy-dev-product-wrapper { box-sizing: border-box; margin: 10px 0; flex: 1 1 calc((100% / 2) - 6px);max-width: calc((100% / 2) - 6px); display: flex; flex-wrap: wrap; background: #ebebeb;}

		/* === SỬA CSS CHO ẢNH CHÍNH === */
		.huy-product-main-img {
			width: 50%;
			display: block; /* Quan trọng cho thẻ a */
			background-size: cover; /* Ảnh nền sẽ bao phủ */
			background-position: center center; /* Căn giữa ảnh nền */
			background-repeat: no-repeat;
			border: 1px solid #eee; /* Tùy chọn viền */
			/* Không cần set height hay aspect-ratio ở đây, nó sẽ tự giãn theo flex */
		}
		/* Xóa style cũ cho img bên trong */
		/* .huy-product-main-img img { ... } */
		/* === KẾT THÚC SỬA CSS ẢNH CHÍNH === */

		.product-grid-item { display: flex; flex-direction: column; width: 50%; }

		/* Style cho placeholder của gallery */
		.no-gallery-placeholder {
			width: 100%;
			aspect-ratio: 1/1;
			background-size: cover;
			background-position: center center;
			background-repeat: no-repeat;
			border: 1px solid #eee;
		}


		/* ... (Phần CSS còn lại cho product-info-wrapper, swiper, pagination, responsive giữ nguyên) ... */
		 .product-info-wrapper { text-align: center; padding: 10px 0; flex-grow: 1; display: flex; flex-direction: column; justify-content: center; /* Căn giữa text nếu muốn */}
		 .product-grid-custom-info { font-size: 18px; color: #452a15; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; text-transform: uppercase; margin-bottom: 5px; /* Thêm khoảng cách nếu cần */}
		 .product-grid-title { font-size: 16px; font-weight: 500; margin: 0; color: #452a15; text-transform: uppercase; }
		 .product-grid-title a { text-decoration: none; color: #452a15; }

		 .huy-product-slider-wrapper .swiper { width: 100%; aspect-ratio: 1/1; border: 1px solid #eee; }
		 .huy-product-slider-wrapper .swiper-slide img { display: block; width: 100%; height: 100%; object-fit: cover; }
		 .huy-product-slider-wrapper .swiper-pagination { position: static; text-align: center; margin-top: 8px; height: 12px; display: flex; justify-content: center; align-items: center; gap: 6px; }
		 .huy-product-slider-wrapper .swiper-pagination-bullet { background-color: #d1d1d1; width: 8px; height: 8px; border-radius: 50%; opacity: 1; transition: all 0.3s ease; margin: 0 !important; }
		 .huy-product-slider-wrapper .swiper-pagination-bullet-active { background-color: #8c7367; width: 30px; border-radius: 5px; }

		 @media (max-width: 768px) {
			 .huy-dev-product-wrapper {
				 margin: 3px 0;
				 flex: 1 1 100%;
				 max-width: 100%;
				 align-items: stretch; /* Giữ lại để 2 cột cao bằng nhau */
			 }
			 /* Style cho ảnh chính trên mobile (nếu cần điều chỉnh thêm) */
			 .huy-product-main-img {
				 /* Có thể giữ nguyên hoặc điều chỉnh nếu cần */
			 }

			 .product-grid-custom-info { font-size: 16px; }
			 .product-grid-title { font-size: 14px; }
		 }
		  @media (max-width: 480px) {
			/* CSS cho màn hình nhỏ hơn nếu cần */
		}
	</style>
    <?php
    wp_reset_postdata();
    return ob_get_clean();
}



add_action('wp_enqueue_scripts', 'huy_enqueue_swiper_for_latest_collection');
function huy_enqueue_swiper_for_latest_collection()
{
    global $post;
    if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'collection_scroll')) {
        wp_enqueue_style(
            'swiper-css',
            'https://cdn.jsdelivr.net/npm/swiper@8.4.5/swiper-bundle.min.css',
            array(),
            '10.3.1'
        );

        wp_enqueue_script(
            'swiper-js',
            'https://cdn.jsdelivr.net/npm/swiper@8.4.5/swiper-bundle.min.js',
            array(),
            '10.3.1',
            true
        );
    }
}
add_shortcode('collection_main_image', 'huy_show_collection_gallery_swiper');
function huy_show_collection_gallery_swiper()
{
    if (!function_exists('get_field')) return '';

    // 1. Lấy Collection (Logic như cũ)
    $collections = get_terms(array(
        'taxonomy' => 'collection',
        'hide_empty' => false,
    ));

    $selected_collection = null;
    foreach ($collections as $term) {
        if (get_field('show_on_home', 'collection_' . $term->term_id)) {
            $selected_collection = $term;
            break;
        }
    }

    if (!$selected_collection) {
        $collections = get_terms(array(
            'taxonomy' => 'collection',
            'orderby' => 'term_id',
            'order' => 'DESC',
            'number' => 1,
            'hide_empty' => false,
        ));
        $selected_collection = $collections[0] ?? null;
    }

    if (!$selected_collection) return '';

    // 2. Lấy field Gallery
    $gallery = get_field('img_collection', 'collection_' . $selected_collection->term_id);
    if (empty($gallery) || !is_array($gallery)) return '';

    // 3. Render HTML chuẩn Swiper
    ob_start(); ?>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

    <style>
        .huy-swiper-container { width: 100%; height: auto; position: relative; overflow: hidden; }
        .huy-swiper-container img { width: 100%; height: auto; display: block; object-fit: cover; }
        /* Ẩn icon mặc định của Swiper để dùng icon SVG tùy chỉnh */
.swiper-button-next::after, 
.swiper-button-prev::after {
    display: none !important;
}

/* Đảm bảo nút bấm hiển thị đúng kích thước cho SVG */
.swiper-button-next, 
.swiper-button-prev {
    display: flex;
    align-items: center;
	    color: #333;
    justify-content: center;
}

/* Nếu muốn icon quay đúng chiều cho nút Prev */
.swiper-button-prev svg {
    transform: rotate(180deg);
}
    </style>

    <div class="huy-swiper-container swiper">
        <div class="swiper-wrapper" style="width: 1px;">
            <?php foreach ($gallery as $image): 
                $img_id = is_array($image) ? $image['ID'] : $image;
                ?>
                <div class="swiper-slide">
                    <?php echo wp_get_attachment_image($img_id, 'full'); ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="swiper-pagination"></div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            new Swiper('.huy-swiper-container', {
                loop: true,
                pagination: { el: '.swiper-pagination', clickable: true },
                navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
                autoplay: { delay: 5000 },
            });
        });
    </script>

    <?php
    return ob_get_clean();
}





// Đăng ký shortcode [collection_scroll]
add_shortcode('collection_scroll', 'huy_create_latest_collection_scroll');
function huy_create_latest_collection_scroll($atts)
{

    if (!function_exists('get_field')) {
        return '<p>Lỗi: Yêu cầu plugin Advanced Custom Fields (ACF).</p>';
    }

    $atts = shortcode_atts(array(
        'space_between' => '0', // Khoảng cách giữa item (px)
        'height' => '120', // Chiều cao Mobile (px)
    ), $atts, 'collection_scroll');

    $collections = get_terms(array(
        'taxonomy' => 'collection',
        'hide_empty' => false,
    ));

    $selected_collection = null;

    foreach ($collections as $term) {
        if (get_field('show_on_home', 'collection_' . $term->term_id)) {
            $selected_collection = $term;
            break;
        }
    }

    // Nếu không có collection nào được chọn, fallback về cái mới nhất
    if (!$selected_collection) {
        $collections = get_terms(array(
            'taxonomy' => 'collection',
            'orderby' => 'term_id',
            'order' => 'DESC',
            'number' => 1,
            'hide_empty' => false,
        ));
        $selected_collection = $collections[0] ?? null;
    }

    if (!$selected_collection)
        return '';

    $term_id_prefixed = 'collection_' . $selected_collection->term_id;
    $sub_images = get_field('img_sub_collection', $term_id_prefixed);

    $all_image_ids = array();
    if (!empty($sub_images)) {
        foreach ($sub_images as $sub_image) {
            if (isset($sub_image['ID']))
                $all_image_ids[] = $sub_image['ID'];
        }
    }

    if (empty($all_image_ids)) {
        return '';
    }

    $unique_slider_class = 'huy-latest-collection-scroll-' . $selected_collection->term_id;
    $space_between = intval($atts['space_between']);
    $mobile_height = intval($atts['height']);

    ob_start();
?>
<style>
	.elementor-element-c8613e9 .elementor-shortcode{
		height: 100%;
	}
	.huy-container{
		position: relative;
		margin: 0;
		padding: 0;
		height: 100%;
		width: 100%;
	}
.huy-container .swiper {
      width: 100%;
      height: 100%;
      margin-left: auto;
      margin-right: auto;
	border-top: 1px solid #737373;
	border-left: 1px solid #737373;
    }
	.huy-container .swiper-wrapper{
		width: 100% !important;
		aspect-ratio: 1/1;
	}
    .huy-container .swiper-slide {
      background: #ebebeb;
      height: 50% !important;
		border-right: 1px solid #737373;
		border-bottom: 1px solid #737373;
      /* Center slide text vertically */
      display: flex;
      justify-content: center;
      align-items: center;
		color: white;
    }
	.huy-container .swiper-slide img{
		width: 100%;
		object-fit: cover;
		display: block;
		height: 100%;
	}
	@media(max-width: 768px){
		.huy-container .swiper-slide{
			height: 100% !important;
			width: 25% !important;
		}
		.huy-container .swiper-wrapper{
			aspect-ratio: 4/1;
		}
	}
  </style>
	<div class="huy-container">
		<div class="swiper mySwiper">
		<div class="swiper-wrapper">
            <?php foreach ($all_image_ids as $image_id): ?>
                <div class="swiper-slide">
                    <?php echo wp_get_attachment_image($image_id, 'full'); ?>
                </div>
            <?php
    endforeach; ?>
        </div>
  </div>
</div>
    
<script>
document.addEventListener('DOMContentLoaded', function () {

    var swiper = new Swiper(".mySwiper", {
        slidesPerView: 4, 
        spaceBetween: 0,
		grid: {
        	rows: 1,
		},
        breakpoints: {
            768: {
                slidesPerView: 2,
                grid: {
					rows: 2,
				},
                spaceBetween: 0,
            }
        }
      });

}); // Và đóng nó ở đây
</script>
    <?php
    return ob_get_clean();
}
function ensure_single_show_on_home_term($meta_id, $term_id, $meta_key, $meta_value)
{

    // 1. Chỉ chạy khi đúng trường meta key 'show_on_home'
    if ($meta_key !== 'show_on_home') {
        return;
    }

    // 2. Chỉ chạy khi giá trị mới đang được set là 'true' (hoặc 1, 'on', v.v.)
    // Nếu giá trị là 'false' (hoặc 0), chúng ta không cần làm gì cả.
    if (!$meta_value) {
        return;
    }

    // 3. Lấy thông tin của term vừa cập nhật để biết nó thuộc taxonomy nào
    $current_term = get_term($term_id);
    if (!$current_term || is_wp_error($current_term)) {
        // Không tìm thấy term, không làm gì cả
        return;
    }
    $taxonomy = $current_term->taxonomy;

    // 4. Tìm TẤT CẢ các term khác trong cùng taxonomy
    //    cũng đang có 'show_on_home' = true
    $args = [
        'taxonomy' => $taxonomy,
        'exclude' => [$term_id], // Quan trọng: Loại trừ term hiện tại
        'hide_empty' => false, // Bao gồm cả term rỗng
        'fields' => 'ids', // Chỉ cần lấy ID cho nhanh
        'meta_query' => [
            [
                'key' => 'show_on_home',
                'value' => '1', // Hoặc 'true' tùy cách bạn lưu
                'compare' => '=', // Tìm chính xác
            ],
        ],
    ];

    $other_terms_query = new WP_Term_Query($args);
    $term_ids_to_reset = $other_terms_query->terms;

    // 5. Nếu tìm thấy, lặp qua và set 'show_on_home' = false
    if (!empty($term_ids_to_reset)) {

        // Tạm thời gỡ hook này ra để tránh bị lặp vô hạn
        // khi chúng ta gọi update_term_meta bên trong vòng lặp
        remove_action('updated_term_meta', 'ensure_single_show_on_home_term', 10);
        remove_action('added_term_meta', 'ensure_single_show_on_home_term', 10);

        foreach ($term_ids_to_reset as $other_term_id) {
            // Đặt các term khác thành false
            update_term_meta($other_term_id, 'show_on_home', false);
        }

        // Thêm hook trở lại để nó hoạt động cho lần sau
        add_action('updated_term_meta', 'ensure_single_show_on_home_term', 10, 4);
        add_action('added_term_meta', 'ensure_single_show_on_home_term', 10, 4);
    }
}

// Thêm hàm của chúng ta vào 2 hook:
// 1. 'added_term_meta': Khi trường meta được thêm lần đầu (ví dụ: khi tạo term mới)
// 2. 'updated_term_meta': Khi trường meta được cập nhật (ví dụ: khi chỉnh sửa term)
add_action('added_term_meta', 'ensure_single_show_on_home_term', 10, 4);
add_action('updated_term_meta', 'ensure_single_show_on_home_term', 10, 4);









add_action('wp_enqueue_scripts', 'huy_enqueue_swiper_for_tagged_product');
function huy_enqueue_swiper_for_tagged_product()
{
    global $post;
    if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'latest_product_from_tag')) {
        wp_enqueue_style('swiper-css', 'https://unpkg.com/swiper/swiper-bundle.min.css', array(), '8.4.5');
        wp_enqueue_script('swiper-js', 'https://unpkg.com/swiper/swiper-bundle.min.js', array(), '8.4.5', true);
    }
}
add_shortcode('latest_product_from_tag', 'huy_create_latest_product_from_tag_display_v7');

function huy_create_latest_product_from_tag_display_v7($atts)
{ // Đổi tên hàm v6 -> v7

    if (!function_exists('get_field')) {
        return '<p>Lỗi: Yêu cầu plugin Advanced Custom Fields (ACF).</p>';
    }

    $atts = shortcode_atts(array('tag_id' => ''), $atts, 'latest_product_from_tag');
    if (empty($atts['tag_id'])) {
        return '';
    }

    $args = array(
        'post_type' => 'product', 'posts_per_page' => 1, 'orderby' => 'date', 'order' => 'DESC',
        'tax_query' => array(array('taxonomy' => 'product_tag', 'field' => 'term_id', 'terms' => intval($atts['tag_id']))),
    );
    $latest_product_query = new WP_Query($args);
    if (!$latest_product_query->have_posts()) {
        return '';
    }

    ob_start();

    while ($latest_product_query->have_posts()):
        $latest_product_query->the_post();

        $product_id = get_the_ID(); // Vẫn cần $product_id cho permalink và terms
        $main_image = get_field('img_main', $product_id);
        $gallery_images = get_field('gallery_img', $product_id);
        $unique_slider_class = 'huy-tagged-product-slider-' . $product_id;

        // --- THAY ĐỔI VỊ TRÍ NÀY ---
        // Lấy tiêu đề bằng get_the_title() không tham số, an toàn hơn trong vòng lặp
        $product_title = get_the_title();
        $product_collections = get_the_terms($product_id, 'collection');

?>
        <div class="huy-tagged-product-container">
            <div class="huy-tagged-product-left">
                <?php if ($main_image): ?>
                    <?php echo wp_get_attachment_image($main_image['ID'], 'large'); ?>
                <?php
        endif; ?>
            </div>

            <div class="huy-tagged-product-right">

                <div class="huy-tagged-product-info">
                    <?php
        // Hiển thị collection
        if (!empty($product_collections) && !is_wp_error($product_collections)) {
            echo '<h3 class="huy-product-categories">';
            $collection_links = array();
            foreach ($product_collections as $collection) {
                $collection_links[] = esc_html($collection->name);
            }
            echo implode(' / ', $collection_links);
            echo '</h3>';
        }

        // Hiển thị tiêu đề sản phẩm
        if (!empty($product_title)) {
            echo '<div class="huy-product-title"><a href="' . esc_url(get_permalink($product_id)) . '">' . esc_html($product_title) . '</a></div>';
        }
?>
                </div>

                <?php if ($gallery_images): ?>
                    <div class="swiper <?php echo esc_attr($unique_slider_class); ?>">
                        <div class="swiper-wrapper">
                            <?php foreach ($gallery_images as $image): ?>
                                <div class="swiper-slide">
                                    <?php echo wp_get_attachment_image($image['ID'], 'large'); ?>
                                </div>
                            <?php
            endforeach; ?>
                        </div>
                        <div class="swiper-button-next"></div>
                        <div class="swiper-button-prev"></div>
                        <div class="swiper-pagination"></div>
                    </div>
                <?php
        endif; ?>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                new Swiper('.<?php echo esc_js($unique_slider_class); ?>', {
                    slidesPerView: 1,
                    loop: true,
                    grabCursor: true,
                    pagination: {
                        el: '.<?php echo esc_js($unique_slider_class); ?> .swiper-pagination',
                        clickable: true,
                    },
                    navigation: {
                        // --- THAY ĐỔI COMMENT ---
                        // Xin lỗi, code gốc của bạn đã đúng, tôi nhầm lẫn. Đã khôi phục lại.
                        nextEl: '.<?php echo esc_js($unique_slider_class); ?> .swiper-button-next', 
                        prevEl: '.<?php echo esc_js($unique_slider_class); ?> .swiper-button-prev',
                    },
                });
            });
        </script>
    <?php
    endwhile;
    wp_reset_postdata();

?>
    <style>
		.huy-tagged-product-container, .huy-tagged-product-container * {
			font-family: 'Montserrat', sans-serif !important;
			letter-spacing: -1px !important;
			word-spacing: 2px !important;
			line-height: 1.4 !important;
		}
        .huy-tagged-product-container { display: flex; gap: 0; align-items: stretch;  height: 75vh;}
        .huy-tagged-product-left, .huy-tagged-product-right {; min-width: 0; display: flex; flex-direction: column; }
        .huy-tagged-product-left{ flex: 1 1 55%;}
        
        .huy-tagged-product-right{
            flex: 1 1 45%; 
            background: #ebebeb;
            position: relative; 
        }
		.huy-tagged-product-slider-751 .swiper-slide{
			display: flex;
			justify-content: center;
			 align-items: center;
		}
        .huy-tagged-product-left img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .huy-tagged-product-right .swiper { width: 100%; height: 100%; position: relative; flex-grow: 1; }
        .huy-tagged-product-right .swiper-slide img { width: 75%; height: 100%; object-fit: cover; display: block; }

        .huy-tagged-product-right .swiper-button-next, .huy-tagged-product-right .swiper-button-prev { color: #333; opacity: 0.2; transition: opacity 0.3s ease; }
        .huy-tagged-product-right .swiper:hover .swiper-button-next, .huy-tagged-product-right .swiper:hover .swiper-button-prev { opacity: 0.7; }
        .huy-tagged-product-right .swiper-button-next:after, .huy-tagged-product-right .swiper-button-prev:after { font-size: 25px; }

        .huy-tagged-product-right .swiper-pagination {
            position: absolute; 
            bottom: 8% !important; 
            left: 0;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 6px;
            z-index: 10;
        }
        .huy-tagged-product-right .swiper-pagination-bullet {
            background-color: rgba(255, 255, 255, 0.7); 
            width: 8px;
            height: 8px;
            border-radius: 50%;
            opacity: 1;
            transition: all 0.3s ease;
            margin: 0 !important;
        }
        .huy-tagged-product-right .swiper-pagination-bullet-active {
            background-color: #8c7367;
            width: 30px;
            border-radius: 5px;
        }
        
        /* --- THAY ĐỔI CSS --- */
        .huy-tagged-product-info {
            position: absolute;
            top: 30px; 
            left: 50%; 
            transform: translateX(-50%); 
            z-index: 10; 
            text-align: center; 
            width: 90%; 
            max-width: 500px; 
            padding: 10px 15px;
            backdrop-filter: blur(4px); 
            border-radius: 5px;
            /* ĐÃ XÓA: pointer-events: none; để đảm bảo hiển thị ổn định */
        }
        
        .huy-tagged-product-info .huy-product-categories {
            font-size: 1.5em;
            font-weight: 600;
            margin: 0;
            line-height: 1.3;
            text-transform: uppercase;
        }
        
        .huy-tagged-product-info .huy-product-title {
			font-size: 1.3em;
            font-weight: 500;
            color: #333;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* --- THAY ĐỔI CSS --- */
        .huy-tagged-product-info .huy-product-title a {
            color: #111;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .huy-tagged-product-info .huy-product-title a:hover {
            color: #000;
        }
		@media(max-width: 1350px){
			.huy-tagged-product-right .swiper-slide img { height: auto;}
		}
		@media(max-width: 1024px){
			.huy-tagged-product-container {height: 50vh;}
		}
		@media (max-width: 1200px) {
			.huy-tagged-product-info .huy-product-categories {
				font-size: 1.3em;
			}
			.huy-tagged-product-info .huy-product-title {
				font-size: 1.1em;
			}
		}

		/* Tablet dọc & màn hình trung bình */
		@media (max-width: 992px) {
			.huy-tagged-product-info .huy-product-categories {
				font-size: 1.15em;
			}
			.huy-tagged-product-info .huy-product-title {
				font-size: 1em;
			}
		}

		/* Mobile lớn (≥576px) */
		@media (max-width: 768px) {
			.huy-tagged-product-info .huy-product-categories {
				font-size: 1em;
			}
			.huy-tagged-product-info .huy-product-title {
				font-size: 0.9em;
			}
		}

		/* Mobile nhỏ (≤480px) */
		@media (max-width: 480px) {
			.huy-tagged-product-info .huy-product-categories {
				font-size: 0.9em;
			}
			.huy-tagged-product-info .huy-product-title {
				font-size: 0.8em;
			}
		}

		/* Màn hình rất nhỏ (≤375px) */
		@media (max-width: 375px) {
			.huy-tagged-product-info .huy-product-categories {
				font-size: 0.85em;
			}
			.huy-tagged-product-info .huy-product-title {
				font-size: 0.75em;
			}
		}
    </style>
    <?php
    return ob_get_clean();
}

add_action('wp_enqueue_scripts', 'huy_enqueue_swiper_for_feedback');
function huy_enqueue_swiper_for_feedback()
{
    global $post;
    if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'feedback_gallery_slider')) {
        wp_enqueue_style('swiper-css', 'https://unpkg.com/swiper/swiper-bundle.min.css', array(), '8.4.5');
        wp_enqueue_script('swiper-js', 'https://unpkg.com/swiper/swiper-bundle.min.js', array(), '8.4.5', true);
    }
}

add_shortcode('feedback_gallery_slider', 'huy_create_feedback_gallery_with_popup');
function huy_create_feedback_gallery_with_popup($atts)
{

    if (!function_exists('get_field')) {
        return '<p>Lỗi: Yêu cầu plugin Advanced Custom Fields (ACF).</p>';
    }

    $atts = shortcode_atts([
        'posts_per_page' => 12,
        'slides_per_view' => '4',
        'space_between' => '10',
    ], $atts, 'feedback_gallery_slider');

    $args = [
        'post_type' => 'feedback',
        'posts_per_page' => intval($atts['posts_per_page']),
        'orderby' => 'date',
        'order' => 'DESC',
        'meta_query' => [
            [
                'key' => '_thumbnail_id',
                'compare' => 'EXISTS',
            ],
        ],
    ];
    $feedback_query = new WP_Query($args);

    if (!$feedback_query->have_posts()) {
        return '';
    }

    $feedbacks_data = [];
    while ($feedback_query->have_posts()) {
        $feedback_query->the_post();

        $featured_image_url = get_the_post_thumbnail_url(get_the_ID(), 'large');

        // =================== BẮT ĐẦU THAY ĐỔI LOGIC ===================

        // 1. Chỉ lấy trường Gallery
        $gallery_images = get_field('list_feedback'); // Đây là trường Gallery, trả về mảng các ảnh
        $gallery_data = [];
        $link_product = get_field('link_product');
        // 2. Chỉ xử lý ảnh, tạm thời bỏ qua link
        if (!empty($gallery_images)) {
            foreach ($gallery_images as $image) {
                if (!empty($image['url'])) {
                    $gallery_data[] = [
                        'image_url' => esc_url($image['url']),
                        'product_link' => esc_html($link_product), // Tạm thời đặt link là '#'
                    ];
                }
            }
        }

        // =================== KẾT THÚC THAY ĐỔI LOGIC ===================

        $feedbacks_data[] = [
            'featured_image' => $featured_image_url,
            'gallery' => $gallery_data,
        ];
    }
    wp_reset_postdata();

    if (empty($feedbacks_data)) {
        return '';
    }

    $unique_slider_class = 'huy-feedback-slider-' . uniqid();
    ob_start();
?>
    <div class="huy-feedback-slider-wrapper">
        <div class="swiper <?php echo esc_attr($unique_slider_class); ?>">
            <div class="swiper-wrapper">
                <?php foreach ($feedbacks_data as $feedback): ?>
                    <div class="swiper-slide" 
                         data-featured-img="<?php echo esc_url($feedback['featured_image']); ?>"
                         data-gallery='<?php echo esc_attr(json_encode($feedback['gallery'])); ?>'
                         role="button" 
                         tabindex="0">
                        <img src="<?php echo esc_url($feedback['featured_image']); ?>" alt="Feedback Image">
                    </div>
                <?php
    endforeach; ?>
            </div>
        </div>
    </div>

    <div class="huy-feedback-popup-backdrop" style="display: none;"></div>
    <div class="huy-feedback-popup" style="display: none;">
        <button type="button" class="huy-popup-close">&times;</button>
        <div class="huy-popup-content">
            <div class="huy-popup-left">
                <img id="popup-featured-img" src="" alt="Feedback Featured Image">
            </div>
            <div class="huy-popup-right">
                <div id="popup-gallery-grid" class="huy-popup-right-grid">
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            new Swiper('.<?php echo esc_js($unique_slider_class); ?>', {
                slidesPerView: 1.5,
                spaceBetween: <?php echo intval($atts['space_between']); ?>,
                loop: true,
                centeredSlides: true,
                autoplay: {
                    delay: 3000,
                    disableOnInteraction: false,
                },
                breakpoints: {
                    768: { slidesPerView: 3.5, },
                    1024: { slidesPerView: <?php echo floatval($atts['slides_per_view']); ?>, },
                }
            });

            const sliderWrapper = document.querySelector('.<?php echo esc_js($unique_slider_class); ?>');
            const popup = document.querySelector('.huy-feedback-popup');
            const backdrop = document.querySelector('.huy-feedback-popup-backdrop');
            const closeBtn = document.querySelector('.huy-popup-close');
            const featuredImgEl = document.getElementById('popup-featured-img');
            const galleryGridEl = document.getElementById('popup-gallery-grid');

            const openPopup = (slide) => {
                const featuredImgSrc = slide.dataset.featuredImg;
                const galleryData = JSON.parse(slide.dataset.gallery);

                featuredImgEl.src = featuredImgSrc;
                galleryGridEl.innerHTML = '';

                if (galleryData && galleryData.length > 0) {
                    galleryData.forEach(item => {
                        const link = document.createElement('a');
                        link.href = item.product_link;
                        link.target = '_blank';
                        
                        const img = document.createElement('img');
                        img.src = item.image_url;
                        img.alt = 'Sản phẩm liên quan';
                        
                        link.appendChild(img);
                        galleryGridEl.appendChild(link);
                    });
                } else {
                    galleryGridEl.innerHTML = '<p style="color: #888; text-align: center; grid-column: 1 / -1;">Không có hình ảnh sản phẩm.</p>';
                }
                
                popup.style.display = 'block';
                backdrop.style.display = 'block';
                document.body.style.overflow = 'hidden';
            };

            const closePopup = () => {
                popup.style.display = 'none';
                backdrop.style.display = 'none';
                document.body.style.overflow = '';
            };

            sliderWrapper.addEventListener('click', function(e) {
                const slide = e.target.closest('.swiper-slide');
                if (slide) {
                    openPopup(slide);
                }
            });
            
            closeBtn.addEventListener('click', closePopup);
            backdrop.addEventListener('click', closePopup);
            document.addEventListener('keydown', function(e) {
                if (e.key === "Escape") {
                    closePopup();
                }
            });
        });
    </script>
    <style>
        .huy-feedback-slider-wrapper { padding: 20px 0; overflow: hidden; }
        .huy-feedback-slider-wrapper .swiper-slide {
            text-align: center;
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        .huy-feedback-slider-wrapper .swiper-slide:hover {
            transform: scale(1.05);
        }
        .huy-feedback-slider-wrapper .swiper-slide img {
            display: block;
            width: 100%;
            height: auto;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .huy-feedback-popup-backdrop { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.7); z-index: 9998; }
        .huy-feedback-popup {
			position: fixed;
			top: 50%; left: 50%;
			transform: translate(-50%, -50%);
			width: 90%;
			max-width: 900px;
			max-height: 90vh;
			background-color: #fff;
			border-radius: 12px;
			z-index: 9999;
			/* overflow: auto; Đã xóa */
			padding: 20px;
			display: flex; /* Thêm flex để dễ dàng quản lý chiều cao */
			flex-direction: column;
		}
        .huy-popup-close { position: absolute; top: 10px; right: 15px; background: none; border: none; font-size: 28px; color: #fff; cursor: pointer; line-height: 1; z-index: 99;}
        .huy-popup-content { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .huy-popup-left img { width: 100%; height: auto; object-fit: cover; border-radius: 8px; }
        .huy-popup-right-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; max-height: 60vh; overflow-y: auto; }
        .huy-popup-right-grid img { width: 100%; height: auto; object-fit: cover; border-radius: 6px; border: 1px solid #eee; transition: transform 0.2s ease; }
        .huy-popup-right-grid a:hover img { transform: scale(1.03); }

        @media (max-width: 768px) {
            .huy-popup-content { 
				grid-template-columns: 1fr; 
				width: 100%;
				max-height: calc(90vh - 40px); 
                overflow: hidden;
			}
			.huy-popup-left, .huy-popup-right{width: 100%;}
            .huy-popup-right-grid { 
                /* Chuyển sang flex để ép nó thành 1 HÀNG NGANG */
                display: flex;
                flex-wrap: nowrap; /* Quan trọng: KHÔNG cho xuống hàng */
                
                /* Cho phép CUỘN NGANG và KÉO BẰNG CHUỘT */
                overflow-x: auto;  
                overflow-y: hidden; /* Tắt cuộn dọc */
                
                /* Reset lại cài đặt grid cũ */
                grid-template-columns: none; 
                max-height: none; /* Bỏ giới hạn chiều cao cũ */

                align-items: flex-start;

                /* Ẩn thanh cuộn (cho nó "pro") */
                -ms-overflow-style: none;  /* IE and Edge */
                scrollbar-width: none;  /* Firefox */
				width: 300px;
            }
			.huy-popup-right-grid::-webkit-scrollbar {
                display: none; /* Chrome, Safari, and Opera */
            }

            .huy-popup-right-grid a:last-child {
                margin-right: 0; /* Bỏ margin cho cái cuối */
            }
			.huy-popup-right-grid a {
                /* Dùng flex-basis để set width trong flexbox */
                flex: 0 0 90px; /* Quan trọng: Không co, không giãn, rộng 50px */
                /* THÊM CÁI NÀY VÀO ĐỂ GIẤU PHẦN BỊ TRÀN */
                overflow: hidden; 
                border-radius: 6px; /* Thêm cho đẹp */
            }
            /* THÊM NGUYÊN KHỐI NÀY VÀO (RẤT QUAN TRỌNG) */
            .huy-popup-right-grid a img {
                width: 100%;
                height: 100%;     /* Bắt ảnh phải cao 100% (là 50px) */
                object-fit: cover; /* Giữ tỷ lệ, không bị méo ảnh */
            }
        }
    </style>
    <?php
    return ob_get_clean();
}





add_shortcode('feedback_gallery_grid', 'huy_create_feedback_grid_with_popup');
function huy_create_feedback_grid_with_popup($atts)
{

    if (!function_exists('get_field')) {
        return '<p>Lỗi: Yêu cầu plugin Advanced Custom Fields (ACF).</p>';
    }

    // Các thuộc tính có thể tùy chỉnh
    $atts = shortcode_atts([
        'posts_per_page' => 12, // Số lượng feedback muốn hiển thị
        'columns' => 6, // Số cột mặc định
        'gap' => 15, // Khoảng cách giữa các ảnh (tính bằng pixel)
    ], $atts, 'feedback_gallery_grid');

    // --- Lấy dữ liệu từ nhiều bài post 'feedback' ---
    $args = [
        'post_type' => 'feedback',
        'posts_per_page' => intval($atts['posts_per_page']),
        'orderby' => 'date',
        'order' => 'DESC',
        'meta_query' => [
            [
                'key' => '_thumbnail_id', // Chỉ lấy những post có ảnh đại diện
                'compare' => 'EXISTS',
            ],
        ],
    ];
    $feedback_query = new WP_Query($args);

    if (!$feedback_query->have_posts()) {
        return '';
    }

    $feedbacks_data = [];
    while ($feedback_query->have_posts()) {
        $feedback_query->the_post();

        $featured_image_url = get_the_post_thumbnail_url(get_the_ID(), 'large');

        // =================== BẮT ĐẦU THAY ĐỔI LOGIC ===================

        // 1. Chỉ lấy trường Gallery
        $gallery_images = get_field('list_feedback'); // Đây là trường Gallery, trả về mảng các ảnh
        $gallery_data = [];
        $link_product = get_field('link_product');
        // 2. Chỉ xử lý ảnh, tạm thời bỏ qua link
        if (!empty($gallery_images)) {
            foreach ($gallery_images as $image) {
                if (!empty($image['url'])) {
                    $gallery_data[] = [
                        'image_url' => esc_url($image['url']),
                        'product_link' => esc_html($link_product), // Tạm thời đặt link là '#'
                    ];
                }
            }
        }

        // =================== KẾT THÚC THAY ĐỔI LOGIC ===================

        $feedbacks_data[] = [
            'featured_image' => $featured_image_url,
            'gallery' => $gallery_data,
        ];
    }
    wp_reset_postdata();

    if (empty($feedbacks_data)) {
        return '';
    }

    $unique_grid_class = 'huy-feedback-grid-' . uniqid();
    ob_start();
?>
    <div class="huy-feedback-grid-wrapper <?php echo esc_attr($unique_grid_class); ?>">
        <?php foreach ($feedbacks_data as $feedback): ?>
            <div class="huy-grid-item" 
                 data-featured-img="<?php echo esc_url($feedback['featured_image']); ?>"
                 data-gallery='<?php echo esc_attr(json_encode($feedback['gallery'])); ?>'
                 role="button" 
                 tabindex="0">
                <img src="<?php echo esc_url($feedback['featured_image']); ?>" alt="Feedback Image">
            </div>
        <?php
    endforeach; ?>
    </div>

    <div class="huy-feedback-popup-backdrop" style="display: none;"></div>
    <div class="huy-feedback-popup" style="display: none;">
        <button type="button" class="huy-popup-close">&times;</button>
        <div class="huy-popup-content">
            <div class="huy-popup-left">
                <img id="popup-featured-img-<?php echo esc_attr($unique_grid_class); ?>" src="" alt="Feedback Featured Image">
            </div>
            <div class="huy-popup-right">
                <div id="popup-gallery-grid-<?php echo esc_attr($unique_grid_class); ?>" class="huy-popup-right-grid">
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // =================== THAY ĐỔI: BỎ SWIPER, GÁN SỰ KIỆN CLICK CHO GRID ===================
            const gridWrapper = document.querySelector('.<?php echo esc_js($unique_grid_class); ?>');
            const popup = document.querySelector('.huy-feedback-popup');
            const backdrop = document.querySelector('.huy-feedback-popup-backdrop');
            const closeBtn = document.querySelector('.huy-popup-close');
            // Cập nhật ID để tránh xung đột nếu có nhiều shortcode trên cùng 1 trang
            const featuredImgEl = document.getElementById('popup-featured-img-<?php echo esc_js($unique_grid_class); ?>');
            const galleryGridEl = document.getElementById('popup-gallery-grid-<?php echo esc_js($unique_grid_class); ?>');

            const openPopup = (gridItem) => {
                const featuredImgSrc = gridItem.dataset.featuredImg;
                const galleryData = JSON.parse(gridItem.dataset.gallery);

                featuredImgEl.src = featuredImgSrc;
                galleryGridEl.innerHTML = '';

                if (galleryData && galleryData.length > 0) {
                    galleryData.forEach(item => {
                        const link = document.createElement('a');
                        link.href = item.product_link;
                        link.target = '_blank';
                        
                        const img = document.createElement('img');
                        img.src = item.image_url;
                        img.alt = 'Sản phẩm liên quan';
                        
                        link.appendChild(img);
                        galleryGridEl.appendChild(link);
                    });
                } else {
                    galleryGridEl.innerHTML = '<p style="color: #888; text-align: center; grid-column: 1 / -1;">Không có sản phẩm nào được gắn thẻ.</p>';
                }
                
                popup.style.display = 'block';
                backdrop.style.display = 'block';
                document.body.style.overflow = 'hidden';
            };

            const closePopup = () => {
                popup.style.display = 'none';
                backdrop.style.display = 'none';
                document.body.style.overflow = '';
            };

            gridWrapper.addEventListener('click', function(e) {
                const gridItem = e.target.closest('.huy-grid-item');
                if (gridItem) {
                    openPopup(gridItem);
                }
            });
            
            closeBtn.addEventListener('click', closePopup);
            backdrop.addEventListener('click', closePopup);
            document.addEventListener('keydown', function(e) {
                if (e.key === "Escape") {
                    closePopup();
                }
            });
        });
    </script>
    <style>
        /* =================== THAY ĐỔI: CSS TỪ SLIDER SANG GRID =================== */
        .huy-feedback-grid-wrapper {
            display: grid;
            grid-template-columns: repeat(<?php echo intval($atts['columns']); ?>, 1fr);
            gap: <?php echo intval($atts['gap']); ?>px;
            padding: 20px 0;
        }
        .huy-grid-item {
            text-align: center;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            border-radius: 8px;
            overflow: hidden;
        }
        .huy-grid-item:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .huy-grid-item img {
            display: block;
            width: 100%;
            height: auto;
            object-fit: cover;
        }
        
        /* CSS cho Popup (Giữ nguyên) */
        .huy-feedback-popup-backdrop { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.7); z-index: 9998; }
        .huy-feedback-popup {
			position: fixed;
			top: 50%; left: 50%;
			transform: translate(-50%, -50%);
			width: 90%;
			max-width: 900px;
			max-height: 90vh;
			background-color: #fff;
			border-radius: 12px;
			z-index: 9999;
			/* overflow: auto; Đã xóa */
			padding: 20px;
			display: flex; /* Thêm flex để dễ dàng quản lý chiều cao */
			flex-direction: column;
		}
        .huy-popup-close { position: absolute; top: 10px; right: 15px; background: none; border: none; font-size: 28px; color: #fff; cursor: pointer; line-height: 1; z-index: 99;}
        .huy-popup-content {
			display: grid;
			grid-template-columns: 1fr 1fr;
			gap: 20px;
			overflow-y: auto; /* THÊM DÒNG NÀY */
			overflow-x: hidden;
		}
        .huy-popup-left img { width: 100%; height: auto; object-fit: cover; border-radius: 8px; }
        .huy-popup-right-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; max-height: 80vh; overflow-y: auto; }
        .huy-popup-right-grid img { width: 100%; height: auto; object-fit: cover; border-radius: 6px; border: 1px solid #eee; transition: transform 0.2s ease; }
        .huy-popup-right-grid a:hover img { transform: scale(1.03); }

        /* Responsive */
        @media (max-width: 1024px) {
            .huy-feedback-grid-wrapper { grid-template-columns: repeat(3, 1fr); }
        }
        @media (max-width: 768px) {
            .huy-feedback-grid-wrapper { grid-template-columns: repeat(2, 1fr); }
            .huy-popup-content { grid-template-columns: 1fr; }
            .huy-popup-right-grid { grid-template-columns: repeat(3, 1fr); }
        }
    </style>
    <?php
    return ob_get_clean();
}








add_shortcode('all_product_thumb_galleries', function ($atts) {
    if (!function_exists('wc_get_product'))
        return '';

    // Lấy tất cả sản phẩm
    $products = get_posts([
        'post_type' => 'product',
        'posts_per_page' => -1,
        'post_status' => 'publish',
    ]);

    if (!$products)
        return 'Không tìm thấy sản phẩm nào.';

    ob_start();

    // Load Swiper CSS 1 lần
    echo '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />';

    // Container flex
    echo '<div class="all-products-gallery-flex">';

    foreach ($products as $post) {
        $product_obj = wc_get_product($post->ID);
        if (!$product_obj)
            continue;

        $product_id = $product_obj->get_id();
        $main_image_id = $product_obj->get_image_id();
        $main_image = wp_get_attachment_image_url($main_image_id, 'large');
        $gallery_ids = $product_obj->get_gallery_image_ids();

        if (!$main_image && empty($gallery_ids))
            continue;
?>

        <div class="product-gallery-wrapper" id="product-gallery-<?php echo $product_id; ?>">
			<a href="<?php echo esc_url(get_permalink($product_id)); ?>">
				<h3>
					<?php
        // Backup global product
        global $product;
        $backup_product = $product;

        // Gán product hiện tại cho shortcode
        $product = $product_obj;
        echo do_shortcode('[product_taxonomy]');

        // Restore global product
        $product = $backup_product;
?>
				</h3>

				<p><?php echo esc_html($product_obj->get_name()); ?></p>
			</a>
            <div class="swiper main-swiper" data-product-id="<?php echo $product_id; ?>">
                <div class="swiper-wrapper">
                    <?php if ($main_image): ?>
                        <div class="swiper-slide"><img src="<?php echo esc_url($main_image); ?>" /></div>
                    <?php
        endif; ?>
                    <?php foreach ($gallery_ids as $id):
            $img = wp_get_attachment_image_url($id, 'large'); ?>
                        <div class="swiper-slide"><img src="<?php echo esc_url($img); ?>" /></div>
                    <?php
        endforeach; ?>
                </div>
            </div>

            <div class="swiper thumb-swiper" data-product-id="<?php echo $product_id; ?>">
                <div class="swiper-wrapper">
                    <?php if ($main_image): ?>
                        <div class="swiper-slide"><img src="<?php echo esc_url($main_image); ?>" /></div>
                    <?php
        endif; ?>
                    <?php foreach ($gallery_ids as $id):
            $thumb = wp_get_attachment_image_url($id, 'thumbnail'); ?>
                        <div class="swiper-slide"><img src="<?php echo esc_url($thumb); ?>" /></div>
                    <?php
        endforeach; ?>
                </div>
            </div>
        </div>

        <?php
    }

    echo '</div>'; // end flex container

    // CSS flex + Swiper
?>
    <style>
    .all-products-gallery-flex {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 20px;
    }

    .product-gallery-wrapper {
        box-sizing: border-box;
        margin-bottom: 20px;
        flex: 1 1 calc(48% - 20px);
		max-width: 50%;
		width: 1px;
    }

    @media (max-width: 767px) {
        .product-gallery-wrapper {
            flex: 1 1 100%;
			max-width: 100%;
        }
    }

    .product-gallery-wrapper img {
        width: 100%;
        aspect-ratio: 1/1;
        object-fit: cover;
        display: block;
    }

    .thumb-swiper .swiper-slide {
        margin: 0 !important;
        padding: 8px 6px !important;
        opacity: 0.5;
		border-left: 1px solid #452a15;
		background: #ebebeb;
        cursor: pointer;
    }
    .thumb-swiper .swiper-slide-thumb-active {
        opacity: 1;
    }

    .product-gallery-wrapper .swiper {
        margin: 0 !important;
        padding: 0 !important;
    }
	/* H3 responsive */
	.product-gallery-wrapper h3 {
		font-family: 'Montserrat', sans-serif;
		font-weight: 600;
		font-size: 26px;
		margin-bottom: 8px;
		color: #452A15;
		letter-spacing: -1px !important;
		word-spacing: 3px !important;
		line-height: 1.4 !important;
	}

	@media (max-width: 1023px) {
		.product-gallery-wrapper h3 {
			font-size: 24px;
		}
	}

	@media (max-width: 767px) {
		.product-gallery-wrapper h3 {
			font-size: 22px;
		}
	}

	/* P responsive */
	.product-gallery-wrapper p {
		font-family: 'Montserrat', sans-serif;
		font-weight: 400;
		font-size: 18px;
		margin-bottom: 10px;
		color: #452A15;
		letter-spacing: -1px !important;
		word-spacing: 3px !important;
		line-height: 1.4 !important;
	}

	@media (max-width: 1023px) {
		.product-gallery-wrapper p {
			font-size: 17px;
		}
	}

	@media (max-width: 767px) {
		.product-gallery-wrapper p {
			font-size: 16px;
		}
	}
    </style>

    <!-- Load Swiper JS 1 lần -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        document.querySelectorAll('.product-gallery-wrapper').forEach(wrapper => {
            const mainEl = wrapper.querySelector('.main-swiper');
            const thumbEl = wrapper.querySelector('.thumb-swiper');

            if (!mainEl || mainEl.dataset.swiperInit) return;

            let thumbSwiper = null;
            if (thumbEl) {
                thumbSwiper = new Swiper(thumbEl, {
                    spaceBetween: 10,
                    slidesPerView: 4,
                    freeMode: true,
                    watchSlidesProgress: true,
                });
            }

            new Swiper(mainEl, {
                spaceBetween: 10,
                thumbs: thumbSwiper ? { swiper: thumbSwiper } : undefined,
                slidesPerView: 1,
                loop: false,
            });

            mainEl.dataset.swiperInit = "true";
            if (thumbEl) thumbEl.dataset.swiperInit = "true";
        });
    });
    </script>

    <?php
    return ob_get_clean();
});
add_shortcode('san_pham_cung_collection', function ($atts) {
    // Xử lý các thuộc tính của shortcode, ví dụ: [san_pham_cung_collection limit="4"]
    $atts = shortcode_atts([
        'limit' => 4, // Số lượng sản phẩm hiển thị mặc định
    ], $atts, 'san_pham_cung_collection');

    // Chỉ hoạt động trên trang sản phẩm chi tiết
    if (!is_product()) {
        return '';
    }

    global $product;
    if (!$product) {
        return '';
    }

    $product_id = $product->get_id();

    // Lấy các "term" của taxonomy 'collection' mà sản phẩm này đang thuộc về
    $term_ids = wp_get_post_terms($product_id, 'collection', ['fields' => 'ids']);

    // Nếu sản phẩm không thuộc collection nào, không hiển thị gì cả
    if (is_wp_error($term_ids) || empty($term_ids)) {
        return '';
    }

    // Thiết lập các tham số để truy vấn WP_Query
    $args = [
        'post_type' => 'product',
        'post_status' => 'publish',
        'posts_per_page' => intval($atts['limit']),
        'post__not_in' => [$product_id], // Quan trọng: Loại trừ chính sản phẩm đang xem
        'tax_query' => [
            [
                'taxonomy' => 'collection', // Tên taxonomy của bạn
                'field' => 'term_id',
                'terms' => $term_ids, // Tìm các sản phẩm có cùng term_id
            ],
        ],
    ];

    $related_query = new WP_Query($args);
?>
<Style>
.related-collection-title {
	font-family: 'Montserrat', sans-serif !important;
	letter-spacing: -1px !important;
	word-spacing: 3px !important;
	line-height: 1.4 !important;
	z-index: 0;
}
/* --- CSS cho Shortcode Sản phẩm cùng Collection --- */
.related-collection-wrapper {
	margin-top: 40px;
	margin-bottom: 40px;
}

.related-collection-title {
	font-size: 22px;
	font-weight: 700;
	color: #333;
	margin-bottom: 20px;
}

.related-collection-grid {
	display: grid;
	grid-template-columns: repeat(4, 1fr); /* Hiển thị 4 cột trên màn hình lớn */
	gap: 20px;
}

.related-product-item a {
	text-decoration: none;
	color: #333;
}

.related-product-item img {
	width: 100%;
	height: auto;
	border-radius: 12px;
	border: 1px solid #e4e2e0;
	margin-bottom: 10px;
	transition: transform 0.2s ease;
}

.related-product-item a:hover img {
	transform: scale(1.03);
}


/* Responsive cho màn hình nhỏ hơn */
@media (max-width: 768px) {
	.related-collection-grid {
		grid-template-columns: repeat(2, 1fr); /* Hiển thị 2 cột trên tablet và mobile */
		gap: 15px;
	}
}
</Style> <?PHP
    // Bắt đầu tạo HTML output
    if ($related_query->have_posts()) {
        ob_start(); // Bắt đầu bộ đệm đầu ra

        echo '<div class="related-collection-wrapper">';
        echo '<h3 class="related-collection-title">Sản phẩm tương tự</h3>';
        echo '<div class="related-collection-grid">';

        while ($related_query->have_posts()):
            $related_query->the_post();
            global $post;
            $related_product = wc_get_product($post);
?>
            <div class="related-product-item">
                <a href="<?php echo esc_url(get_permalink()); ?>">
                    <?php echo $related_product->get_image('woocommerce_thumbnail'); // Lấy ảnh sản phẩm ?>
                </a>
            </div>
            <?php
        endwhile;

        echo '</div></div>';

        wp_reset_postdata(); // Khôi phục lại dữ liệu bài viết gốc
        return ob_get_clean(); // Trả về nội dung HTML
    }

    return '';
});
add_filter('woocommerce_get_breadcrumb', 'huy_breadcrumb_home_and_product_only', 20);

function huy_breadcrumb_home_and_product_only($crumbs)
{

    // Chỉ áp dụng trên trang sản phẩm chi tiết và khi có breadcrumb
    if (!is_product() || empty($crumbs) || count($crumbs) <= 1) {
        return $crumbs;
    }

    // Lấy "mẩu" đầu tiên (luôn là Home)
    $home_crumb = $crumbs[0];

    // Lấy "mẩu" cuối cùng (luôn là Tên sản phẩm)
    $product_crumb = array_pop($crumbs);

    // Trả về một mảng mới chỉ chứa 2 "mẩu" đó
    return array($home_crumb, $product_crumb);
}






// =======================================================
// PHẦN 1: TẠO CUSTOM POST TYPE VÀ TRƯỜNG TÙY CHỈNH
// =======================================================

// 1.1. Đăng ký Custom Post Type: Gói Quà (gift_wrap)
if (!function_exists('hn_create_gift_wrap_post_type')) {
    add_action('init', 'hn_create_gift_wrap_post_type');
    function hn_create_gift_wrap_post_type()
    {
        $labels = array(
            'name' => 'Gói Quà',
            'singular_name' => 'Gói Quà',
            'add_new_item' => 'Thêm Gói Quà Mới',
            'edit_item' => 'Chỉnh Sửa Gói Quà',
            'view_item' => 'Xem Gói Quà',
            'all_items' => 'Tất Cả Gói Quà',
        );
        $args = array(
            'labels' => $labels,
            'public' => true,
            'has_archive' => false,
            'menu_icon' => 'dashicons-gift',
            'supports' => array('title'), // Chỉ hỗ trợ Tiêu đề
            'show_in_rest' => true,
        );
        register_post_type('gift_wrap', $args);
    }
}

// 1.2. Thêm Meta Box (Trường tùy chỉnh) cho Giá và Ảnh
if (!function_exists('hn_add_gift_wrap_metabox')) {
    add_action('add_meta_boxes', 'hn_add_gift_wrap_metabox');
    function hn_add_gift_wrap_metabox()
    {
        add_meta_box(
            'gift_wrap_details',
            'Chi Tiết Gói Quà',
            'hn_render_gift_wrap_metabox',
            'gift_wrap',
            'normal',
            'high'
        );
    }
}

// 1.3. Hiển thị form Meta Box
if (!function_exists('hn_render_gift_wrap_metabox')) {
    function hn_render_gift_wrap_metabox($post)
    {
        wp_nonce_field('hn_gift_wrap_nonce', 'hn_gift_wrap_nonce_field');
        $fee = get_post_meta($post->ID, '_gift_wrap_fee', true);
        $image = get_post_meta($post->ID, '_gift_wrap_image', true);

        // 🛑 BỔ SUNG: Lấy giá trị Mô tả
        $description = get_post_meta($post->ID, '_gift_wrap_description', true);

?>
        <p>
            <label for="gift_wrap_fee"><strong>Giá/Phí (VNĐ):</strong></label>
            <input type="number" id="gift_wrap_fee" name="gift_wrap_fee" value="<?php echo esc_attr($fee); ?>" style="width: 100%;">
            <small>Nhập giá trị (ví dụ: 50000). Nhập 0 cho miễn phí.</small>
        </p>
        <p>
            <label for="gift_wrap_image"><strong>URL Ảnh Minh Họa:</strong></label>
            <input type="text" id="gift_wrap_image" name="gift_wrap_image" value="<?php echo esc_url($image); ?>" style="width: 100%;">
            <button class="button" id="upload_gift_image_button">Tải lên/Chọn Ảnh</button>
            <div id="gift_image_preview" style="margin-top:10px;">
                <?php if ($image)
            echo '<img src="' . esc_url($image) . '" style="max-width: 150px; height: auto;">'; ?>
            </div>
        </p>
        
        <p>
            <label for="gift_wrap_description"><strong>Mô Tả Ngắn (Hiển thị trên Checkout):</strong></label>
            <textarea id="gift_wrap_description" name="gift_wrap_description" rows="2" style="width: 100%;"><?php echo esc_textarea($description); ?></textarea>
            <small>Một đoạn mô tả ngắn gọn về gói quà này.</small>
        </p>
        <script>
        jQuery(document).ready(function($){
            // Kiểm tra xem wp.media đã được tải chưa
            if (typeof wp !== 'undefined' && wp.media) {
                $('#upload_gift_image_button').click(function(e) {
                    e.preventDefault();
                    var image = wp.media({ 
                        title: 'Chọn Ảnh Gói Quà',
                        multiple: false
                    }).open()
                    .on('select', function(e){
                        var uploaded_image = image.state().get('selection').first();
                        var image_url = uploaded_image.toJSON().url;
                        $('#gift_wrap_image').val(image_url);
                        $('#gift_image_preview').html('<img src="' + image_url + '" style="max-width: 150px; height: auto;">');
                    });
                });
            }
        });
        </script>
        <?php
    }
}

// 1.4. Lưu dữ liệu Meta Box
if (!function_exists('hn_save_gift_wrap_metabox')) {
    add_action('save_post', 'hn_save_gift_wrap_metabox');
    function hn_save_gift_wrap_metabox($post_id)
    {
        if (!isset($_POST['hn_gift_wrap_nonce_field']) || !wp_verify_nonce($_POST['hn_gift_wrap_nonce_field'], 'hn_gift_wrap_nonce'))
            return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
            return;
        if (!current_user_can('edit_post', $post_id))
            return;

        if (isset($_POST['gift_wrap_fee'])) {
            // Lưu dưới dạng số (float)
            update_post_meta($post_id, '_gift_wrap_fee', floatval($_POST['gift_wrap_fee']));
        }
        if (isset($_POST['gift_wrap_image'])) {
            update_post_meta($post_id, '_gift_wrap_image', esc_url_raw($_POST['gift_wrap_image']));
        }

        // 🛑 BỔ SUNG: Lưu Mô tả Ngắn
        if (isset($_POST['gift_wrap_description'])) {
            update_post_meta($post_id, '_gift_wrap_description', sanitize_textarea_field($_POST['gift_wrap_description']));
        }
    }
}
// KẾT THÚC PHẦN CPT

// =======================================================
// PHẦN 2: WOOCOMMERCE CHECKOUT & TÍNH PHÍ (SỬA ĐỔI CHO CHECKBOX)
// =======================================================

/**
 * Lấy danh sách gói quà từ CPT và chuẩn bị dữ liệu
 */
if (!function_exists('hn_get_all_gift_wrap_options')) {
    function hn_get_all_gift_wrap_options()
    {
        $args = array(
            'post_type' => 'gift_wrap',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
        );
        $gift_wraps = get_posts($args);

        $gift_options_data = [
            'none' => [
                'name' => 'Không gói quà',
                'fee' => 0.00,
                'image' => '',
            ],
        ];

        foreach ($gift_wraps as $wrap) {
            $fee = get_post_meta($wrap->ID, '_gift_wrap_fee', true);
            $image = get_post_meta($wrap->ID, '_gift_wrap_image', true);
            // 🛑 BỔ SUNG: Lấy Mô tả
            $description = get_post_meta($wrap->ID, '_gift_wrap_description', true);

            $key = 'wrap_' . $wrap->ID;

            $gift_options_data[$key] = [
                'name' => $wrap->post_title,
                'fee' => floatval($fee),
                'image' => $image,
                // 🛑 BỔ SUNG: Thêm Mô tả vào mảng data
                'description' => $description,
            ];
        }
        return $gift_options_data;
    }
}

// --- BẮT ĐẦU: CODE GÓI QUÀ CHECKOUT ---

// 2.1. Hiển thị trường Gói Quà trên trang Thanh toán (SỬA CẤU TRÚC HTML)
if (!function_exists('hn_add_gift_wrap_field')) {
    add_action('woocommerce_before_order_notes', 'hn_add_gift_wrap_field', 50);
    function hn_add_gift_wrap_field($checkout)
    {
        if (!is_checkout())
            return;

        $gift_options_data = hn_get_all_gift_wrap_options();
        $chosen_gift_wrap_key = WC()->session->get('chosen_gift_wrap_radio');
        $chosen_gift_wrap_qty = intval(WC()->session->get('chosen_gift_wrap_qty', 1));
        $max_gift_wrap_qty = WC()->cart->get_cart_contents_count();

        // --- 1. KHỐI TIÊU ĐỀ ---
        echo '<div id="hn_gift_wrap_section">';
        echo '<h3 style="margin: 0; padding-bottom: 12px;"><span style="font-size:0.8em;">' . esc_html__('Tùy chọn Gói quà?', 'your-text-domain') . '</span></h3>';
        echo '<p style="font-family: \'Montserrat\', Sans-serif; font-size: 0.9em;">"Chỉ áp dụng cho sản phẩm Túi Lông, Túi Tweed và Khăn len"</p>';

        // --- 2. VÒNG LẶP GÓI QUÀ VÀ INPUT SỐ LƯỢNG (TÍCH HỢP) ---
        echo '<div class="hn-gift-wrap-options-wrapper hn-custom-radio-wrap">';

        // Loại bỏ tùy chọn 'none' khỏi vòng lặp hiển thị nếu tồn tại trong data
        if (isset($gift_options_data['none'])) {
            unset($gift_options_data['none']);
        }

        if (!empty($gift_options_data)) {
            foreach ($gift_options_data as $key => $details) {
                $name = esc_html($details['name']);
                $fee_display = ($details['fee'] > 0) ? wc_price($details['fee']) : '<span style="color:#0a0;">Miễn phí</span>';
                $image_url = esc_url($details['image']);

                // Mặc định ban đầu không có radio nào được 'checked'
                $is_checked = ($chosen_gift_wrap_key === $key);
                $is_checked_html = ($is_checked && !empty($chosen_gift_wrap_key)) ? 'checked="checked"' : '';

                $current_qty = $is_checked ? $chosen_gift_wrap_qty : 1;

                echo '<div class="hn-gift-wrap-single-option" data-wrap-key="' . esc_attr($key) . '">';

                // Input Radio Button
                echo '<input type="radio" class="input-radio hn-gift-wrap-radio-input" value="' . esc_attr($key) . '" name="gift_wrap_selected_key" id="gift_wrap_radio_' . esc_attr($key) . '" ' . $is_checked_html . ' data-fee="' . esc_attr($details['fee']) . '" data-name="' . $name . '">';

                echo '<label for="gift_wrap_radio_' . esc_attr($key) . '" class="hn-gift-wrap-option-card">';

                // Khối ảnh (Trái)
                if ($image_url) {
                    echo '<div class="hn-gift-wrap-image-wrap">';
                    echo '<img src="' . $image_url . '" alt="' . $name . '" />';
                    echo '</div>';
                }

                // Khối Nội dung (Giữa)
                echo '<div class="hn-gift-wrap-content">';

                // THÊM CHỮ "Đóng gói" NHỎ PHÍA TRÊN
                echo '<span class="hn-gift-wrap-category-small">Đóng gói</span>';

                echo '<span class="hn-gift-wrap-name">' . $name . '</span>';
                $description = isset($details['description']) ? esc_html($details['description']) : 'Mô tả chưa được cập nhật.';
                echo '<span class="hn-gift-wrap-description">' . $description . '</span>';
                echo '</div>';

                // Khối Tương tác (Phải) - Bao gồm Số lượng và Giá
                echo '<div class="hn-gift-wrap-interaction-right">';

                // Input Số lượng
                $quantity_style = ($is_checked && !empty($chosen_gift_wrap_key)) ? '' : 'style="opacity:0;"';

                echo '<div class="hn-gift-wrap-quantity-field" ' . $quantity_style . '>';
                woocommerce_quantity_input(array(
                    'input_name' => 'gift_wrap_quantity_input_' . esc_attr($key), // Tên input riêng
                    'input_value' => $current_qty,
                    'max_value' => $max_gift_wrap_qty,
                    'min_value' => '1',
                    'step' => '1',
                ), null, $current_qty);
                echo '</div>';

                // KHỐI MỚI: Bọc Giá và Radio
                echo '<div class="hn-gift-wrap-price-radio-wrap">';

                // Giá
                echo '<span class="hn-gift-wrap-fee">' . $fee_display . '</span>';

                // Nút Radio tùy chỉnh (để tạo thẩm mỹ)
                echo '<span class="hn-custom-radio-ui"></span>';

                echo '</div>'; // End hn-gift-wrap-price-radio-wrap

                echo '</div>'; // End hn-gift-wrap-interaction-right

                echo '</label>';
                echo '</div>'; // End hn-gift-wrap-single-option
            }
        }

        echo '</div>'; // End hn-gift-wrap-options-wrapper (Khối 2)

        // --- 4. TRƯỜNG ẨN (GIỮ NGUYÊN) ---
        $current_fee = WC()->session->get('chosen_gift_wrap_fee', 0);
        $current_name = WC()->session->get('chosen_gift_wrap_name', 'Không gói quà');
        $current_qty = intval(WC()->session->get('chosen_gift_wrap_qty', 1));

        echo '<input type="hidden" name="gift_wrap_fee_amount" id="gift_wrap_fee_amount" value="' . esc_attr($current_fee) . '">';
        echo '<input type="hidden" name="gift_wrap_name_chosen" id="gift_wrap_name_chosen" value="' . esc_attr($current_name) . '">';
        echo '<input type="hidden" name="gift_wrap_radio_custom" id="gift_wrap_radio_custom_temp" value="' . esc_attr($chosen_gift_wrap_key) . '">';
        echo '<input type="hidden" name="gift_wrap_qty_chosen" id="gift_wrap_qty_chosen" value="' . esc_attr($current_qty) . '">';

        echo '</div>'; // End hn_gift_wrap_section
    }
}
// --- HÀM MỚI ĐỂ THÊM CSS VÀ JS VÀO TRANG CHECKOUT ---
if (!function_exists('hn_gift_wrap_checkout_styles')) {
    // Đổi action sang wp_footer để JS chạy sau khi các phần tử HTML đã được tải.
    add_action('wp_footer', 'hn_gift_wrap_checkout_styles', 999);
    function hn_gift_wrap_checkout_styles()
    {

        if (!is_checkout()) {
            return;
        }

        $primary_color = '#6c4a36'; // Màu nâu đậm/chủ đạo

        echo <<<CSS
        <style>
        /* ================================================= */
        /* === TÙY CHỌN GÓI QUÀ (HN GIFT WRAP) - CSS === */
        /* ================================================= */

        #hn_gift_wrap_section {
            padding-bottom: 20px;
            margin-bottom: 20px;
            border-bottom: 1px solid #eee; 
			font-family: 'Montserrat', sans-serif;
        }
        #hn_gift_wrap_section h3 {
             font-weight: 600;
        }
        
        /* 1. Bố cục Card Options */
        .hn-gift-wrap-options-wrapper {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 15px;
            padding-bottom: 15px; 
            margin-bottom: 0;
            width: 100%;
        }

        /* Card styles */
        .hn-gift-wrap-radio-input { display: none !important; }
        .hn-gift-wrap-option-card { 
            position: relative; 
            cursor: pointer; 
            border: 1px solid #ddd; 
            border-radius: 6px; 
            transition: all 0.2s ease; 
            font-family: inherit; 
            display: flex; 
            align-items: center; 
            padding: 10px; 
            min-height: 80px;
        }
        .hn-gift-wrap-option-card:hover { border-color: #ccc; }
        .hn-gift-wrap-single-option{
			align-self: flex-start;
		}
        /* Khối ảnh và nội dung (Trái) */
        .hn-gift-wrap-image-wrap { flex-shrink: 0; width: 55px; height: 55px; margin-right: 12px; border-radius: 4px; overflow: hidden; border: 1px solid #f9f9f9; }
        .hn-gift-wrap-image-wrap img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .hn-gift-wrap-content { display: flex; flex-direction: column; flex-grow: 0; margin-right: 15px; gap: 3px;}
        .hn-gift-wrap-name { font-weight: 600; font-size: 1em; color: #333; }
        
        /* CSS cho chữ "Đóng gói" nhỏ */
        .hn-gift-wrap-category-small {
            font-size: 0.65em;
            color: #888;
            font-weight: 500;
            line-height: 1.2;
            text-transform: uppercase;
        }
		.hn-gift-wrap-description{
			font-size: 0.75em;
			color: #888;
		}
        /* Màu sắc chi tiết */
        .hn-gift-wrap-color-detail { font-size: 0.85em; color: #777; margin-top: 4px; display: flex; align-items: center; }
        .hn-gift-wrap-color-detail .color-swatch { width: 10px; height: 10px; border-radius: 50%; border: 1px solid #ccc; margin-right: 4px; display: block; }

        /* Khối Tương tác (Phải) */
        .hn-gift-wrap-interaction-right {
            display: flex;
            align-items: center; 
            flex-shrink: 0;
            padding-bottom: 0; 
			gap: 18px;
        }

        /* Khối Số lượng */
        .hn-gift-wrap-quantity-field {
            transition: opacity 0.2s ease;
        }

        /* Tùy chỉnh Quantity Input WooCommerce (Giữ nguyên) */
        .hn-gift-wrap-quantity-field .quantity {
            display: flex;
            align-items: center;
            width: auto;
            border: 1px solid #ccc;
            border-radius: 4px;
            overflow: hidden;
        }
        .hn-gift-wrap-quantity-field .quantity .qty {
            width: 40px !important;
            height: 30px !important;
            padding: 5px !important;
            text-align: center !important;
            border: none !important;
            box-shadow: none !important;
            margin: 0;
        }
        .hn-gift-wrap-quantity-field .quantity .minus,
        .hn-gift-wrap-quantity-field .quantity .plus {
            width: 25px;
            height: 30px;
            margin: 0;
            padding: 0;
            background-color: #f8f8f8;
            border: none;
            cursor: pointer;
            line-height: 1;
            font-size: 1.2em;
            color: #555;
            transition: background-color 0.1s;
        }

        /* 🛑 KHỐI BỌC MỚI: Giá và Radio */
        .hn-gift-wrap-price-radio-wrap {
            display: flex;
            align-items: center;
            margin-top: 5px; 
        }
        
        /* Giá (Căn phải và BOLD) */
        .hn-gift-wrap-interaction-right .hn-gift-wrap-fee {
            font-weight: 700; 
            font-size: 1em;
            color: #333;
            margin-right: 8px; /* Khoảng cách giữa giá và radio */
            margin-top: 0;
        }
        
        /* 🛑 Căn chỉnh Radio UI (Bỏ absolute) */
        .hn-custom-radio-ui { 
            position: relative; /* Đảm bảo nó nằm trong dòng chảy (flow) */
            width: 18px; 
            height: 18px; 
            background-color: #fff; 
            border: 1px solid #ccc; 
            border-radius: 50%; 
            z-index: 10; 
            display: flex !important;
            align-items: center; 
            justify-content: center; 
            transition: all 0.2s ease; 
        }
        .hn-custom-radio-ui::after { 
            content: ''; 
            width: 8px; 
            height: 8px; 
            background-color: transparent; 
            border-radius: 50%; 
            transition: all 0.2s ease; 
        }
        
        /* Style khi được chọn (Giữ nguyên) */
        input.hn-gift-wrap-radio-input:checked + label.hn-gift-wrap-option-card { border-color: {$primary_color} !important; }
        input.hn-gift-wrap-radio-input:checked + label.hn-gift-wrap-option-card .hn-custom-radio-ui { background-color: {$primary_color}; border-color: {$primary_color}; }
        input.hn-gift-wrap-radio-input:checked + label.hn-gift-wrap-option-card .hn-custom-radio-ui::after { background-color: #fff; }
        
        </style>
CSS;

        // =======================================================
        // === JAVASCRIPT ĐỂ CHO PHÉP BỎ CHỌN RADIO VÀ ẨN/HIỆN INPUT SỐ LƯỢNG ===
        // =======================================================
        echo <<<JS
        <script type="text/javascript">
            jQuery(function($) {
                var radioName = 'gift_wrap_selected_key';
                var \$radios = \$('input[type="radio"][name="' + radioName + '"]');
                var lastChecked = \$radios.filter(':checked'); 

                // Ẩn Input số lượng của các radio chưa được chọn khi tải trang
                if (lastChecked.length === 0) {
                     \$('.hn-gift-wrap-quantity-field').css('opacity', '0');
                } else {
                     \$('.hn-gift-wrap-quantity-field').css('opacity', '0');
                     lastChecked.closest('.hn-gift-wrap-single-option').find('.hn-gift-wrap-quantity-field').css('opacity', '1');
                }
                
                \$radios.on('click', function() {
                    var \$this = \$(this);
                    
                    if (lastChecked && \$this.is(lastChecked)) {
                        // Bỏ chọn (Unselect)
                        \$this.prop('checked', false);
                        lastChecked = null;
                        
                        // Ẩn Input Số lượng
                        \$this.closest('.hn-gift-wrap-single-option').find('.hn-gift-wrap-quantity-field').css('opacity', '0');

                        // Cập nhật các trường ẩn (hidden fields) để báo hiệu "Không gói quà"
                        \$('#gift_wrap_radio_custom_temp').val('');
                        \$('#gift_wrap_fee_amount').val(0);
                        \$('#gift_wrap_name_chosen').val('Không gói quà');
                        
                    } else {
                        // Chọn mới
                        
                        // Ẩn tất cả Input Số lượng và hiển thị Input Số lượng của option hiện tại
                        \$('.hn-gift-wrap-quantity-field').css('opacity', '0');
                        \$this.closest('.hn-gift-wrap-single-option').find('.hn-gift-wrap-quantity-field').css('opacity', '1');
                        
                        // Cập nhật các trường ẩn (hidden fields)
                        \$('#gift_wrap_radio_custom_temp').val(\$this.val());
                        \$('#gift_wrap_fee_amount').val(\$this.data('fee'));
                        \$('#gift_wrap_name_chosen').val(\$this.data('name'));
                        
                        lastChecked = \$this;
                    }
                    
                    // Kích hoạt cập nhật Checkout để tính lại phí Gói quà
                    \$(document.body).trigger('update_checkout'); 
                });
            });
        </script>
JS;
    }
}

// 2.2. Thêm phí gói quà vào tổng đơn hàng (Total)
if (!function_exists('hn_add_gift_wrap_fee_to_cart')) {
    add_action('woocommerce_cart_calculate_fees', 'hn_add_gift_wrap_fee_to_cart');
    function hn_add_gift_wrap_fee_to_cart($cart)
    {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }

        if (is_null(WC()->session)) {
            WC()->session = new WC_Session_Handler();
            WC()->session->init();
        }

        $fee_amount_total = 0.00;
        $qty = 0;

        // Lấy từ POST (Ajax update checkout)
        if (isset($_POST['gift_wrap_fee_amount']) && isset($_POST['gift_wrap_qty_chosen'])) {
            $fee_amount_single = floatval($_POST['gift_wrap_fee_amount']);
            $qty = intval($_POST['gift_wrap_qty_chosen']);
            $fee_amount_total = $fee_amount_single * $qty; // TÍNH TỔNG PHÍ

            $raw_name = sanitize_text_field($_POST['gift_wrap_name_chosen']);
            $fee_name = $raw_name . ($qty > 1 ? " ({$qty}x)" : ""); // Thêm số lượng vào tên
        }
        // Lấy từ Session (sau khi refresh hoặc chuyển bước)
        elseif (WC()->session->get('chosen_gift_wrap_fee')) {
            $fee_amount_single = floatval(WC()->session->get('chosen_gift_wrap_fee'));
            $qty = intval(WC()->session->get('chosen_gift_wrap_qty', 1)); // Lấy số lượng từ Session
            $fee_amount_total = $fee_amount_single * $qty; // TÍNH TỔNG PHÍ

            $raw_name = sanitize_text_field(WC()->session->get('chosen_gift_wrap_name'));
            $fee_name = $raw_name . ($qty > 1 ? " ({$qty}x)" : ""); // Thêm số lượng vào tên
        }

        if ($fee_amount_total > 0) {
            // Thêm phí (Không tính thuế)
            $cart->add_fee($fee_name, $fee_amount_total, false);
        }
    }
}

// 2.3. Cập nhật Session khi Ajax Checkout update
if (!function_exists('hn_update_gift_wrap_session')) {
    add_action('woocommerce_checkout_update_order_review', 'hn_update_gift_wrap_session');
    function hn_update_gift_wrap_session($posted_data)
    {
        parse_str($posted_data, $posted_data_array);

        if (isset($posted_data_array['gift_wrap_fee_amount'])) {
            WC()->session->set('chosen_gift_wrap_fee', floatval($posted_data_array['gift_wrap_fee_amount']));
        }
        if (isset($posted_data_array['gift_wrap_name_chosen'])) {
            WC()->session->set('chosen_gift_wrap_name', sanitize_text_field($posted_data_array['gift_wrap_name_chosen']));
        }
        if (isset($posted_data_array['gift_wrap_radio_custom'])) {
            WC()->session->set('chosen_gift_wrap_radio', sanitize_text_field($posted_data_array['gift_wrap_radio_custom']));
        }
        if (isset($posted_data_array['gift_wrap_qty_chosen'])) {
            $qty = intval($posted_data_array['gift_wrap_qty_chosen']);
            // Đảm bảo QTY không nhỏ hơn 1 nếu có gói quà được chọn
            if (!empty($posted_data_array['gift_wrap_radio_custom']) && $qty < 1) {
                $qty = 1;
            }
            WC()->session->set('chosen_gift_wrap_qty', $qty);
        }
    }
}

// 2.4. Lưu thông tin Gói Quà vào Order Meta
if (!function_exists('hn_save_gift_wrap_data_to_order')) {
    add_action('woocommerce_checkout_create_order', 'hn_save_gift_wrap_data_to_order');
    function hn_save_gift_wrap_data_to_order($order)
    {
        $fee_per_item = WC()->session->get('chosen_gift_wrap_fee');
        $name = WC()->session->get('chosen_gift_wrap_name');
        $qty = WC()->session->get('chosen_gift_wrap_qty');

        if ($name && $name !== 'Không gói quà' && $fee_per_item !== null && $qty > 0) {
            $order->update_meta_data('_gift_wrap_chosen_name', $name);
            $order->update_meta_data('_gift_wrap_fee_per_item', floatval($fee_per_item));
            $order->update_meta_data('_gift_wrap_quantity', intval($qty));
        }

        // Xóa tất cả các session liên quan
        WC()->session->__unset('chosen_gift_wrap_fee');
        WC()->session->__unset('chosen_gift_wrap_name');
        WC()->session->__unset('chosen_gift_wrap_radio');
        WC()->session->__unset('chosen_gift_wrap_qty');
    }
}

// =======================================================
// PHẦN 3: JAVASCRIPT/JQUERY - XỬ LÝ TƯƠNG TÁC (SỬA ĐỔI CHO CHECKBOX)
// =======================================================

// XÓA HÀM hn_gift_wrap_js_script VÀ THAY THẾ BẰNG CODE NÀY:

if (!function_exists('hn_gift_wrap_js_script')) {
    // 🛑 ĐIỀU CHỈNH: Gán hàm này vào wp_footer với priority 99
    add_action('wp_footer', 'hn_gift_wrap_js_script', 99);
    function hn_gift_wrap_js_script()
    {
        if (!is_checkout()) {
            return;
        }
?>
        <script type="text/javascript">
            jQuery(function($) {
                var radioName = 'gift_wrap_selected_key';
                var $radios = $('input[type="radio"][name="' + radioName + '"]');
                // Khởi tạo trạng thái radio đã chọn cuối cùng (để xử lý unselect)
                var lastChecked = $radios.filter(':checked'); 

                // --- HÀM CẬP NHẬT DỮ LIỆU CHÍNH (FIX LỖI QTY) ---
                function hn_update_gift_wrap_data() {
                    var $checked_radio = $radios.filter(':checked');
                    var fee_per_item = 0;
                    var name = 'Không gói quà';
                    var wrap_key = '';
                    var qty = 1;
                    
                    // Ẩn tất cả Input QTY ban đầu
                    $('.hn-gift-wrap-quantity-field').css('opacity', '0'); 

                    if ($checked_radio.length > 0) {
                        // 1. Lấy dữ liệu từ Radio đã chọn
                        fee_per_item = $checked_radio.data('fee');
                        name = $checked_radio.data('name');
                        wrap_key = $checked_radio.val();
                        
                        // 🛑 SỬA LỖI QTY: TÌM input số lượng ĐÚNG trong cùng Card
                        var $qtyInput = $checked_radio.closest('.hn-gift-wrap-single-option').find('.quantity input.qty');
                        
                        // 2. Lấy giá trị QTY và HIỆN Input
                        if ($qtyInput.length) {
                            qty = parseInt($qtyInput.val()) || 1;
                            // HIỆN input Số lượng ĐÚNG
                            $qtyInput.closest('.hn-gift-wrap-quantity-field').css('opacity', '1');
                        }

                        // Đảm bảo QTY không nhỏ hơn 1
                        if (qty < 1) {
                            qty = 1;
                            if($qtyInput.length) $qtyInput.val(1);
                        }
                    }

                    // 3. Cập nhật các trường ẩn (hidden fields)
                    $('#gift_wrap_fee_amount').val(fee_per_item);
                    $('#gift_wrap_name_chosen').val(name);
                    $('#gift_wrap_radio_custom_temp').val(wrap_key);
                    // 🛑 TRỌNG TÂM LỖI: GÁN QTY ĐÃ LẤY VÀO TRƯỜNG ẨN
                    $('#gift_wrap_qty_chosen').val(qty); 

                    // Kích hoạt cập nhật Checkout
                    $('body').trigger('update_checkout'); 
                }

                // --- LẮNG NGHE SỰ KIỆN (Radio và QTY) ---

                // 1. Lắng nghe click trên Radio để cho phép BỎ CHỌN
                $radios.on('click', function() {
                    var $this = $(this);
                    
                    if (lastChecked && $this.is(lastChecked)) {
                        // Bỏ chọn (Unselect)
                        $this.prop('checked', false);
                        lastChecked = null;
                    } else {
                        // Chọn mới
                        lastChecked = $this;
                    }
                    
                    // Chạy hàm cập nhật chính sau khi chọn/bỏ chọn
                    hn_update_gift_wrap_data();
                });

                // 2. 🛑 SỬA LỖI: Lắng nghe thay đổi trên BẤT KỲ Input Số lượng nào
                $('#hn_gift_wrap_section').on('change keyup', '.quantity input.qty', function() {
                    var $qtyInput = $(this);
                    var $currentRadio = $qtyInput.closest('.hn-gift-wrap-single-option').find('input[type="radio"]');

                    // Nếu người dùng thay đổi số lượng của radio đang được chọn, thì cập nhật.
                    if ($currentRadio.is(':checked')) {
                        // Chỉ cần gọi hàm cập nhật chính để đọc giá trị mới
                        hn_update_gift_wrap_data();
                    }
                });

                // Xử lý trạng thái ban đầu khi tải trang
                hn_update_gift_wrap_data(); 
            });
        </script>
        <?php
    }
}







// Thay thế add_action('wp_footer', function()...) cũ của bạn bằng cái này
add_action('wp_footer', 'hn_new_js_functions', 100);

// --- Trường chỉnh sửa thông báo phí ship (Admin: WooCommerce > Thông báo phí ship) ---
function hn_shipping_notice_default()
{
    return 'Giá sản phẩm tại website chưa bao gồm phí ship, nếu quý khách muốn thanh toán phí ship vui lòng nhắn tin qua <a href="https://www.instagram.com/mira.emb/" target="_blank">IG: Mira.emb</a> kèm mã đơn hàng nha ạ . Mira cảm ơn bạn nhiều ạ !';
}

function hn_get_shipping_notice_html()
{
    $text = get_option('hn_shipping_notice_text', hn_shipping_notice_default());
    $text = wp_kses_post($text);
    $text = wpautop($text); // giữ xuống dòng / đoạn như trong trình soạn thảo
    $text = preg_replace('/<a /i', '<a style="color:#0066cc;text-decoration:underline;font-weight:600;" ', $text);
    return trim($text);
}

add_action('admin_menu', function () {
    add_submenu_page(
        'woocommerce',
        'Thông báo phí ship',
        'Thông báo phí ship',
        'manage_woocommerce',
        'hn-shipping-notice',
        'hn_shipping_notice_settings_page'
    );
});

function hn_shipping_notice_settings_page()
{
    if (!current_user_can('manage_woocommerce')) {
        return;
    }
    if (isset($_POST['hn_shipping_notice_nonce']) && wp_verify_nonce($_POST['hn_shipping_notice_nonce'], 'hn_save_shipping_notice')) {
        update_option('hn_shipping_notice_text', wp_kses_post(wp_unslash($_POST['hn_shipping_notice_text'] ?? '')));
        echo '<div class="notice notice-success is-dismissible"><p>Đã lưu thông báo.</p></div>';
    }
    $value = get_option('hn_shipping_notice_text', hn_shipping_notice_default());
    ?>
    <div class="wrap">
        <h1>Thông báo phí ship (trang thanh toán)</h1>
        <p>Nội dung hiển thị trong khung thông báo ở trang Checkout. Để trống nếu muốn ẩn khung này. Có thể chèn link bằng nút link trong trình soạn thảo.</p>
        <form method="post">
            <?php wp_nonce_field('hn_save_shipping_notice', 'hn_shipping_notice_nonce'); ?>
            <?php wp_editor($value, 'hn_shipping_notice_text', ['textarea_rows' => 8, 'media_buttons' => false, 'teeny' => true]); ?>
            <?php submit_button('Lưu thay đổi'); ?>
        </form>
    </div>
    <?php
}

function hn_new_js_functions()
{
    if (!is_checkout()) {
        return;
    }
?>
    <style>
        /* Thêm một chút CSS để checkbox trông rõ ràng hơn */
        .hn-privacy-checkbox-container {
            margin: 15px 0;
        }
        #hn_accept_terms,
        #hn_accept_shipping_notice {
            margin-right: 10px;
            transform: scale(1.2);
            margin-top: 4px;
            flex-shrink: 0;
            cursor: pointer;
        }
        .hn-shipping-notice {
    margin: 0 0 20px 0;
    padding: 16px 30px !important;
    background: #fff;
    border: 1px solid #f0d9d2;
    border-radius: 8px;
    box-sizing: border-box;
    line-height: 1.6;
    clear: both;
    box-shadow: 0px 0px 10px -5px rgba(0,0,0,0.5);
    border-width: 1px 1px 1px 1px;
}
        .hn-shipping-notice::before {
            display: none;
        }
        .hn-shipping-notice p {
            margin: 0 0 10px 0;
        }
        .hn-shipping-notice p:last-child {
            margin-bottom: 0;
        }
        #place_order:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* --- CSS LỰA CHỌN QUA LẤY TẠI CỬA HÀNG --- */
        .hn-pickup-store-wrapper {
            margin: 15px 0 20px 0;
            padding: 14px 16px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            clear: both;
            box-sizing: border-box;
            transition: all 0.2s ease;
        }
        .hn-pickup-store-wrapper.active {
            background: #f8fafc;
            border-color: #cbd5e1;
        }
        .hn-pickup-checkbox-label {
            display: flex;
            align-items: center;
            cursor: pointer;
            user-select: none;
            margin: 0;
            font-size: 15px;
            font-weight: 600;
            color: #222;
        }
        #hn_pickup_store_checkbox {
            margin: 0 10px 0 0;
            transform: scale(1.25);
            cursor: pointer;
            accent-color: #0066cc;
        }
        .hn-pickup-title {
            font-size: 15px;
            font-weight: 600;
            color: #1a202c;
        }
        .hn-pickup-details-box {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px dashed #e2e8f0;
        }
        .hn-pickup-store-info {
            padding-left: 26px;
            font-size: 14px;
            line-height: 1.6;
            color: #333;
            margin-bottom: 12px;
        }
        .hn-pickup-info-line {
            margin: 3px 0;
        }
        .hn-pickup-info-label {
            color: #4a5568;
        }
        .hn-pickup-info-val {
            font-weight: 600;
            color: #1a202c;
        }
        .hn-pickup-hotline-link {
            color: #0066cc !important;
            text-decoration: underline !important;
            font-weight: 600;
        }
        .hn-pickup-phone-slot {
            margin-top: 10px;
        }
        .hn-pickup-phone-slot #billing_phone_field {
            width: 100% !important;
            float: none !important;
            margin: 0 !important;
            padding: 0 !important;
            clear: both !important;
        }
        /* Khi tick chọn lấy tại shop: Tên của bạn giãn đều 100% */
        .hn-pickup-mode #billing_first_name_field {
            width: 100% !important;
            float: none !important;
        }
        /* Khi tick chọn lấy tại shop: Ẩn các trường địa chỉ giao hàng, phường/xã, tỉnh/thành phố */
        .hn-pickup-mode .hn-pickup-hidden-field,
        .hn-pickup-mode #billing_address_1_field,
        .hn-pickup-mode #billing_address_2_field,
        .hn-pickup-mode #billing_city_field,
        .hn-pickup-mode #billing_state_field,
        .hn-pickup-mode #billing_postcode_field,
        .hn-pickup-mode #billing_country_field,
        .hn-pickup-mode #billing_ward_field,
        .hn-pickup-mode [name="billing_ward"],
        .hn-pickup-mode .devvn-address-field,
        .hn-pickup-mode .woocommerce-shipping-fields,
        .hn-pickup-mode #ship-to-different-address {
            display: none !important;
        }
    </style>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        const $lightbox = $('#hn-product-lightbox');
        const $lightboxImg = $('#hn-lightbox-img');
        
        $(document).on('click', '.hn-open-lightbox', function(e) {
            e.preventDefault();
            let largeImageUrl = $(this).data('full-image'); 
            if (largeImageUrl) {
                $lightboxImg.attr('src', largeImageUrl);
                $lightbox.fadeIn(200);
            }
        });
        
        $('.hn-lightbox-close').on('click', function() { $lightbox.fadeOut(200); });
        
        $lightbox.on('click', function(e) {
            if (e.target.id === 'hn-product-lightbox' || $(e.target).hasClass('hn-lightbox-overlay')) {
                $lightbox.fadeOut(200);
            }
        });
        
        $(document).on('keydown', function(e) {
            if (e.key === "Escape") { $lightbox.fadeOut(100); }
        });

        const labelMap = {
            billing_first_name: 'Tên của bạn',
            billing_phone: 'Số điện thoại',
            billing_email: 'Địa chỉ Email',
            billing_address_1: 'Địa chỉ giao hàng',
            order_comments: 'Ghi chú đơn hàng (nếu có)',
        };
        const placeholderMap = {
            billing_first_name: 'Nhập Tên',
            billing_phone: 'Nhập SĐT của bạn',
            billing_email: 'Nhập Email',
            billing_address_1: 'Số nhà, tên đường, phường/xã...',
            order_comments: 'Ghi chú về đơn hàng của bạn...',
        };
        const tableHeadings = {
            Product: 'Sản phẩm',
            Subtotal: 'Tạm tính',
            Total: 'Tổng cộng',
        };

        function translateCheckout() {
            Object.entries(labelMap).forEach(([id, text]) => {
                const label = document.querySelector(`label[for="${id}"]`);
                if (label && !label.dataset.translated) {
                    label.innerHTML = text + (label.innerHTML.includes('*') ? ' <span class="required">*</span>' : '');
                    label.dataset.translated = "true";
                }
            });
            Object.entries(placeholderMap).forEach(([id, text]) => {
                const input = document.getElementById(id);
                if (input && input.placeholder !== text) input.placeholder = text;
            });
            document.querySelectorAll('th').forEach(th => {
                const newText = tableHeadings[th.textContent.trim()];
                if (newText && th.textContent.trim() !== newText) th.textContent = newText;
            });

            // --- THAY ĐỔI PHẦN CHÍNH SÁCH BẢO MẬT THÀNH CHECKBOX ---
            const privacy = document.querySelector('.woocommerce-privacy-policy-text');
            if (privacy && !privacy.dataset.translated) {
                privacy.innerHTML = `
                    <div class="hn-privacy-checkbox-container">
                        <label style="display: flex; align-items: start; cursor: pointer;">
                            <input type="checkbox" id="hn_accept_terms" />
                            <span>Tôi đã đọc và đồng ý với các <a href="/chinh-sach-bao-mat/" target="_blank">chính sách trên website</a>.</span>
                        </label>
                    </div>
                `;
                privacy.dataset.translated = "true";

                // Thông báo phí ship: khung riêng giống khung "Have a coupon?", không có checkbox
                if (!document.getElementById('hn_shipping_notice_box') && <?php echo wp_json_encode(hn_get_shipping_notice_html() !== ''); ?>) {
                    const notice = document.createElement('div');
                    notice.id = 'hn_shipping_notice_box';
                    notice.className = 'woocommerce-info hn-shipping-notice';
                    notice.innerHTML = <?php echo wp_json_encode(hn_get_shipping_notice_html()); ?>;
                    // Đặt bên ngoài khung thanh toán (ngay trước khung "Quét mã chuyển khoản")
                    const paymentBox = document.querySelector('#payment');
                    if (paymentBox) {
                        paymentBox.insertAdjacentElement('beforebegin', notice);
                    } else {
                        privacy.closest('form, div').insertAdjacentElement('beforebegin', notice);
                    }
                }
                
                // Vô hiệu hóa nút đặt hàng ngay từ đầu
                togglePlaceOrderBtn();
            }

            const btn = document.querySelector('#place_order');
            if (btn && btn.value !== 'Đặt hàng') {
                btn.value = 'Đặt hàng';
                btn.textContent = 'Đặt hàng';
            }

            // Đảm bảo phần Lấy tại cửa hàng được khởi tạo
            setupPickupAtStore();
        }

        // --- HÀM KHỞI TẠO VÀ XỬ LÝ QUA LẤY TẠI CỬA HÀNG ---
        function setupPickupAtStore() {
            const $address1Field = $('#billing_address_1_field');
            if (!$address1Field.length) return;

            if (!$('#hn_pickup_store_wrapper').length) {
                const pickupHtml = `
                    <div class="hn-pickup-store-wrapper" id="hn_pickup_store_wrapper">
                        <div class="hn-pickup-header">
                            <label class="hn-pickup-checkbox-label" for="hn_pickup_store_checkbox">
                                <input type="checkbox" id="hn_pickup_store_checkbox" name="hn_pickup_store" value="1" />
                                <span class="hn-pickup-title">Qua lấy tại cửa hàng</span>
                            </label>
                        </div>
                        <div class="hn-pickup-details-box" id="hn_pickup_details_box" style="display: none;">
                            <div class="hn-pickup-store-info">
                                <div class="hn-pickup-info-line">
                                    <span class="hn-pickup-info-label">địa chỉ :</span>
                                    <span class="hn-pickup-info-val">135 Lê Duẩn, Cửa Nam. Hoàn Kiếm, Hà Nội</span>
                                </div>
                                <div class="hn-pickup-info-line">
                                    <span class="hn-pickup-info-label">hotline :</span>
                                    <a href="tel:0916634896" class="hn-pickup-hotline-link">091 6634896</a>
                                </div>
                            </div>
                            <div class="hn-pickup-phone-slot" id="hn_pickup_phone_slot"></div>
                        </div>
                    </div>
                `;
                $address1Field.before(pickupHtml);
            }
        }

        function getPickupAddressFields() {
            let $fields = $([
                '#billing_address_1_field',
                '#billing_address_2_field',
                '#billing_city_field',
                '#billing_state_field',
                '#billing_postcode_field',
                '#billing_country_field',
                '#billing_ward_field',
                '#billing_province_field',
                '#billing_district_field',
                '.devvn-address-field'
            ].join(', '));

            // Trường name="billing_ward"
            const $ward = $('[name="billing_ward"]');
            if ($ward.length) {
                const $wardRow = $ward.closest('.form-row, p, div.address-field, div[id*="ward"], div[class*="ward"]');
                if ($wardRow.length) {
                    $fields = $fields.add($wardRow);
                } else {
                    $fields = $fields.add($ward.parent());
                }
                $fields = $fields.add($ward);
            }

            // Trường có name="billing_state", "billing_province", hoặc select state
            const $state = $('[name="billing_state"], [name="billing_province"], select.state_select');
            if ($state.length) {
                const $stateRow = $state.closest('.form-row, p, div.address-field, div[id*="state"], div[id*="city"]');
                if ($stateRow.length) {
                    $fields = $fields.add($stateRow);
                } else {
                    $fields = $fields.add($state.parent());
                }
                $fields = $fields.add($state);
            }

            // Tìm trường "Chọn Tỉnh/ Thành phố" theo nội dung chữ (label / option / placeholder)
            $('form.checkout .form-row, .woocommerce-billing-fields .form-row, .woocommerce-billing-fields__field-wrapper .form-row, .woocommerce-address-fields .form-row').each(function() {
                const $row = $(this);
                const rowText = ($row.text() || '').toLowerCase();
                const hasProvinceText = rowText.includes('chọn tỉnh') || rowText.includes('tỉnh/ thành phố') || rowText.includes('tỉnh / thành phố') || rowText.includes('tỉnh/thành phố');
                const hasProvinceOption = $row.find('option').filter(function() {
                    const optText = ($(this).text() || '').toLowerCase();
                    return optText.includes('chọn tỉnh') || optText.includes('tỉnh/ thành phố') || optText.includes('tỉnh / thành phố');
                }).length > 0;
                if (hasProvinceText || hasProvinceOption) {
                    $fields = $fields.add($row);
                }
            });

            return $fields.not('#billing_first_name_field, #billing_phone_field, #billing_email_field, #hn_pickup_store_wrapper, #hn_pickup_store_wrapper *');
        }

        function togglePickupAtStoreState(isTriggerCheckout) {
            const isChecked = $('#hn_pickup_store_checkbox').is(':checked');
            const $wrapper = $('#hn_pickup_store_wrapper');
            const $detailsBox = $('#hn_pickup_details_box');
            const $phoneSlot = $('#hn_pickup_phone_slot');
            const $phoneField = $('#billing_phone_field');
            const $nameField = $('#billing_first_name_field');
            const $form = $('form.checkout');
            const $shippingFields = $('.woocommerce-shipping-fields, #ship-to-different-address');
            const $addressFields = getPickupAddressFields();

            if (isChecked) {
                $wrapper.addClass('active');
                $form.addClass('hn-pickup-mode');
                $addressFields.addClass('hn-pickup-hidden-field').hide();
                $shippingFields.hide();
                $('#ship-to-different-address-checkbox').prop('checked', false);

                if ($phoneSlot.length && $phoneField.length && !$phoneSlot.find('#billing_phone_field').length) {
                    $phoneSlot.append($phoneField);
                }
                $detailsBox.show();

                // Gán tạm địa chỉ shop vào trường ẩn nếu chưa có dữ liệu để vượt qua browser validation
                const $addrInput = $('#billing_address_1');
                if (!$addrInput.val() || $addrInput.data('is_pickup_auto')) {
                    $addrInput.val('135 Lê Duẩn, Cửa Nam. Hoàn Kiếm, Hà Nội').data('is_pickup_auto', true);
                }
                const $cityInput = $('#billing_city');
                if ($cityInput.length && (!$cityInput.val() || $cityInput.data('is_pickup_auto'))) {
                    $cityInput.val('Hà Nội').data('is_pickup_auto', true);
                }
                const $wardInput = $('[name="billing_ward"], #billing_ward');
                if ($wardInput.length) {
                    $wardInput.prop('required', false);
                    if (!$wardInput.val() || $wardInput.data('is_pickup_auto')) {
                        if ($wardInput.is('select')) {
                            const $firstValOpt = $wardInput.find('option[value!=""]:first');
                            if ($firstValOpt.length) {
                                $wardInput.val($firstValOpt.val()).data('is_pickup_auto', true);
                            }
                        } else {
                            $wardInput.val('Cửa Nam').data('is_pickup_auto', true);
                        }
                    }
                }
                const $stateInput = $('#billing_state, [name="billing_state"], [name="billing_province"]');
                if ($stateInput.length) {
                    $stateInput.prop('required', false);
                    if (!$stateInput.val() || $stateInput.data('is_pickup_auto')) {
                        if ($stateInput.is('select')) {
                            const $hanoiOpt = $stateInput.find('option').filter(function() {
                                return ($(this).text() || '').toLowerCase().includes('hà nội') || $(this).val() === 'HN';
                            });
                            if ($hanoiOpt.length) {
                                $stateInput.val($hanoiOpt.val()).data('is_pickup_auto', true);
                            } else {
                                const $firstValOpt = $stateInput.find('option[value!=""]:first');
                                if ($firstValOpt.length) {
                                    $stateInput.val($firstValOpt.val()).data('is_pickup_auto', true);
                                }
                            }
                        } else {
                            $stateInput.val('Hà Nội').data('is_pickup_auto', true);
                        }
                    }
                }
            } else {
                $wrapper.removeClass('active');
                $form.removeClass('hn-pickup-mode');

                if ($nameField.length && $phoneField.length && $phoneSlot.find('#billing_phone_field').length) {
                    $nameField.after($phoneField);
                }
                $detailsBox.hide();
                $addressFields.removeClass('hn-pickup-hidden-field').show();
                $shippingFields.show();

                // Reset trường địa chỉ nếu trước đó được gán tự động
                const $addrInput = $('#billing_address_1');
                if ($addrInput.data('is_pickup_auto')) {
                    $addrInput.val('').removeData('is_pickup_auto');
                }
                const $cityInput = $('#billing_city');
                if ($cityInput.data('is_pickup_auto')) {
                    $cityInput.val('').removeData('is_pickup_auto');
                }
                const $wardInput = $('[name="billing_ward"], #billing_ward');
                if ($wardInput.data('is_pickup_auto')) {
                    $wardInput.val('').removeData('is_pickup_auto');
                }
                const $stateInput = $('#billing_state, [name="billing_state"], [name="billing_province"]');
                if ($stateInput.data('is_pickup_auto')) {
                    $stateInput.val('').removeData('is_pickup_auto');
                }
            }

            if (isTriggerCheckout) {
                $('body').trigger('update_checkout');
            }
        }

        $(document).on('change', '#hn_pickup_store_checkbox', function() {
            togglePickupAtStoreState(true);
        });

        // Hàm kiểm tra trạng thái checkbox để bật/tắt nút Đặt hàng
        function togglePlaceOrderBtn() {
            const isChecked = $('#hn_accept_terms').is(':checked');
            const $btn = $('#place_order');
            if (isChecked) {
                $btn.prop('disabled', false).css('opacity', '1');
            } else {
                $btn.prop('disabled', true).css('opacity', '0.5');
            }
        }

        // Lắng nghe sự kiện thay đổi của checkbox (Ủy quyền sự kiện)
        $(document).on('change', '#hn_accept_terms', function() {
            togglePlaceOrderBtn();
        });

        function syncCustomOrderReview() {
            const sourceTable = document.querySelector('table.woocommerce-checkout-review-order-table');
            const targetDiv = document.querySelector('div.checkout-order-modern');
            if (!sourceTable || !targetDiv) return;
            const targetSummary = targetDiv.querySelector('.order-summary');
            if (!targetSummary) return;

            const sourceSubtotal = sourceTable.querySelector('tr.cart-subtotal td');
            const targetSubtotal = targetSummary.querySelector('.order-row:first-child strong');
            if (sourceSubtotal && targetSubtotal) targetSubtotal.innerHTML = sourceSubtotal.innerHTML;

            const oldDynamicRows = targetSummary.querySelectorAll('.order-row.fee-row, .order-row.deposit-row, .order-row.remaining-row');
            oldDynamicRows.forEach(row => row.remove());

            const sourceFeeRows = sourceTable.querySelectorAll('tbody tr.fee, tfoot tr.fee');
            let lastRow = targetSummary.querySelector('.order-row:first-child'); 

            if (lastRow) {
                sourceFeeRows.forEach(sourceRow => {
                    try {
                        const feeName = sourceRow.querySelector('th').innerText.trim();
                        const feePriceHTML = sourceRow.querySelector('td').innerHTML;
                        if (feeName === 'Thanh toán trước (70%)') {
                            const sourceTotalHTML = sourceTable.querySelector('tr.order-total td')?.innerHTML || feePriceHTML;
                            const depositRow = document.createElement('div');
                            depositRow.className = 'order-row deposit-row';
                            depositRow.innerHTML = `<span>Thanh toán trước (70%)</span><strong>${sourceTotalHTML}</strong>`;
                            lastRow.after(depositRow);
                            lastRow = depositRow;

                            const remainingPriceHTML = feePriceHTML.replace(/[-−]|&minus;|&ndash;/g, '');
                            const remainingRow = document.createElement('div');
                            remainingRow.className = 'order-row remaining-row';
                            remainingRow.innerHTML = `<span>Còn lại (30%)</span><strong>${remainingPriceHTML}</strong>`;
                            lastRow.after(remainingRow);
                            lastRow = remainingRow;
                        } else {
                            const newFeeRow = document.createElement('div');
                            newFeeRow.className = 'order-row fee-row';
                            newFeeRow.innerHTML = `<span>${feeName}</span><strong>${feePriceHTML}</strong>`;
                            lastRow.after(newFeeRow);
                            lastRow = newFeeRow;
                        }
                    } catch (e) { console.error(e); }
                });
            }

            const oldShipping = targetSummary.querySelector('.order-row.shipping-row');
            if (oldShipping) oldShipping.remove();
            const sourceShipping = sourceTable.querySelector('tr.woocommerce-shipping-totals');
            const totalRow = targetSummary.querySelector('.order-row.total');
            if (sourceShipping && totalRow) {
                const shipName = sourceShipping.querySelector('th').innerText.trim();
                const shipPriceHTML = sourceShipping.querySelector('td').innerHTML;
                const newShippingRow = document.createElement('div');
                newShippingRow.className = 'order-row shipping-row';
                newShippingRow.innerHTML = `<span>${shipName}</span><strong>${shipPriceHTML}</strong>`;
                totalRow.before(newShippingRow);
            }

            const sourceTotalHTML = sourceTable.querySelector('tr.order-total td')?.innerHTML || '';
            const targetTotalElement = targetSummary.querySelector('strong.order-total');
            if (sourceTotalHTML && targetTotalElement) targetTotalElement.innerHTML = sourceTotalHTML;
        }

        $('body').on('updated_checkout', function() {
            translateCheckout();
            setupPickupAtStore();
            syncCustomOrderReview();
            const $customOrderModern = jQuery('div.checkout-order-modern');
            const $newCustomReview = jQuery('#order_review .checkout-order-modern');
            if ($newCustomReview.length && $customOrderModern.length && $customOrderModern[0] !== $newCustomReview[0]) {
                $customOrderModern.replaceWith($newCustomReview.clone(true));
            }
            // Gọi lại hàm kiểm tra nút sau khi update checkout
            togglePlaceOrderBtn();
            if ($('#hn_pickup_store_checkbox').is(':checked')) {
                togglePickupAtStoreState(false);
            }
        });

        translateCheckout();
        setupPickupAtStore();
        syncCustomOrderReview(); 
        if ($('#hn_pickup_store_checkbox').is(':checked')) {
            togglePickupAtStoreState(false);
        } 

        $(document.body).on('click', '.hn-remove-item', function(e) {
            e.preventDefault();
            var $button = $(this);
            var cart_item_key = $button.data('cart_item_key');
            var $form = $('form.checkout');
            if (!cart_item_key) return;
            $button.prop('disabled', true).addClass('loading');
            if ($form.length) { $form.block({ message: null, overlayCSS: { background: '#fff', opacity: 0.6 } }); }
            $.ajax({
                type: 'POST',
                url: wc_checkout_params.ajax_url,
                data: { action: 'hn_remove_item_from_cart', cart_item_key: cart_item_key },
                success: function(response) {
                    if ( response && response.success ) { window.location.reload(); }
                },
                complete: function() {
                    if ($form.length) $form.unblock();
                    $button.prop('disabled', false).removeClass('loading');
                }
            });
        });
    });
    </script>
    <?php
}

// KHỐI CODE AJAX VÀ PHP CÒN LẠI CỦA BẠN ĐÃ ĐÚNG.
// CHỈ CẦN ĐẢM BẢO KHÔNG CÓ KHỐI JQUERY DƯ THỪA NÀO XỬ LÝ VIỆC XÓA SẢN PHẨM NỮA.


// Thêm lại bản custom (ĐÃ SỬA)
add_action('woocommerce_checkout_order_review', function () {
?>
    <div class="checkout-order-modern">
        <div class="order-items">
            <?php foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item):
        $_product = $cart_item['data'];
        if (!$_product || !$cart_item['quantity'])
            continue;
        $product_id = $_product->get_id();
        // Lấy URL xóa sản phẩm (quan trọng)
        $remove_url = esc_url(wc_get_cart_remove_url($cart_item_key));
?>
                <div class="order-item">
                    <div class="order-item-thumb">
						<?php
        $full_image_url = wp_get_attachment_image_url($_product->get_image_id(), 'full');
        $thumb_html = $_product->get_image('woocommerce_thumbnail');
?>
						<a href="#" class="hn-open-lightbox" data-full-image="<?php echo esc_url($full_image_url); ?>">
                            <?php echo $thumb_html; ?>
                        </a>
					</div>

                    <div class="order-item-info">
                        <h4 class="order-item-title">
                            <?php echo $_product->get_name(); ?>
                            <span class="order-item-qty">× <?php echo $cart_item['quantity']; ?></span>
                        </h4>
                        <div class="order-item-price">
                            <?php echo WC()->cart->get_product_subtotal($_product, $cart_item['quantity']); ?>
                        </div>
                    </div>
                    
                    <a href="#" 
   class="remove hn-remove-item" 
   data-product_id="<?php echo esc_attr($product_id); ?>"
   data-cart_item_key="<?php echo esc_attr($cart_item_key); ?>" 
   title="<?php esc_attr_e('Remove this item', 'woocommerce'); ?>" 
   style="font-size: 1.5em; text-decoration: none; color: #ff0000; margin-left: auto;">&times;</a>
                    </div>
            <?php
    endforeach; ?>
        </div>

        <div class="order-summary">
            <div class="order-row">
                <span>Tạm tính:</span>
                <strong><?php wc_cart_totals_subtotal_html(); ?></strong>
            </div>

            <?php foreach (WC()->cart->get_fees() as $fee): ?>
                <div class="order-row fee-row">
                    <span><?php echo esc_html($fee->name); ?>:</span>
                    <strong><?php wc_cart_totals_fee_html($fee); ?></strong>
                </div>
            <?php
    endforeach; ?>
            <?php if (WC()->cart->needs_shipping() && WC()->cart->show_shipping()): ?>
            <div class="order-row">
                <span>Phí vận chuyển:</span>
                <strong><?php wc_cart_totals_shipping_html(); ?></strong>
            </div>
            <?php
    endif; ?>
            
            <div class="order-row total">
                <span>Tổng cộng:</span>
                <strong class="order-total"><?php wc_cart_totals_order_total_html(); ?></strong>
            </div>
        </div>
    </div>
    <?php
}, 10);
add_action('wp_head', function () {
    if (is_checkout()): ?>
    <style>
		table.shop_table.woocommerce-checkout-review-order-table{
			display: none !important;
		}
        .checkout-order-modern {
            font-family: 'Montserrat', sans-serif;
        }
        .checkout-order-modern .order-heading {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 20px;
            text-transform: uppercase;
            border-bottom: 2px solid #eee;
            padding-bottom: 8px;
        }
        .order-item {
            display: flex;
            gap: 16px;
            padding: 14px 0;
            border-bottom: 1px solid #f1f1f1;
        }
        .order-item-thumb img {
            width: 56px;
            height: 56px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #ddd;
        }
        .order-item-info {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .order-item-title {
            font-weight: 600;
            font-size: 12px;
            color: #333;
            margin: 0;
        }
        .order-item-qty {
            font-weight: 400;
            color: #777;
            margin-left: 6px;
        }
        .order-item-price {
            font-weight: 500;
            color: #111;
			font-size: 11px;
            margin-top: 4px;
        }
        .order-summary {
            margin-top: 20px;
            font-size: 15px;
        }
        .order-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
        }
        .order-row.total {
            font-size: 18px;
            font-weight: 700;
            border-top: 2px solid #eee;
            margin-top: 10px;
            padding-top: 12px;
        }
/* CSS cho Lightbox Popup */
.hn-lightbox-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.85);
    display: none; /* Mặc định ẩn */
    justify-content: center;
    align-items: center;
    z-index: 99999; /* Đảm bảo nổi trên cùng */
}
.hn-lightbox-content {
    width: 90%;
    height: 90%;
    position: relative;
    padding: 20px;
	background: white;
}
.hn-lightbox-content img {
    max-width: 100%;
    max-height: 100%;
    display: block;
    border-radius: 5px;
}
.hn-lightbox-close {
    position: absolute;
    top: 10px;
    right: 10px;
    color: #fff;
    font-size: 30px;
    font-weight: bold;
    cursor: pointer;
    line-height: 1;
    text-shadow: 0 0 5px rgba(0,0,0,0.5);
}
    </style>
    <?php
    endif;
});
















/**
 * WooCommerce – Thanh toán cọc 70% hoặc toàn bộ
 * (TẠM ẨN - khách muốn 100%)
 */

/* TẠM ẨN add_action('woocommerce_review_order_before_payment', function () {
 if (!is_checkout())
 return; ?> <Style>
 div.deposit-option{
 font-family: "Montserrat", Sans-serif;
 background: var(--sections-background-color, #fff);
 border-color: var(--sections-border-color, #d5d8dc);
 border-radius: var(--sections-border-radius, 3px);
 border-style: var(--sections-border-type, solid);
 box-shadow: 0px 0px 10px -5px rgba(0, 0, 0, 0.5);
 border-width: 1px 1px 1px 1px;
 display: block;
 margin: var(--sections-margin, 0 0 24px 0);
 padding: var(--sections-padding, 16px 30px);
 }
 .deposit-option h3{
 padding-bottom: 12px;
 margin: 0 !important;
 font-size: 20px !important;
 } </Style>
 <div class="deposit-option">
 <h3>Hình thức thanh toán</h3>
 <div>
 <label>
 <input type="radio" name="payment_type" value="deposit" checked>
 Thanh toán cọc 70%
 </label>
 <p class="deposit-note" style="margin:5px 0 10px 25px; font-size:13px; color:#666;">
 Quý khách thanh toán trước 70% giá trị đơn hàng.
 <br>Phần còn lại (30%) sẽ được thanh toán khi nhận hàng.
 </p>
 <label>
 <input type="radio" name="payment_type" value="full">
 Thanh toán toàn bộ (100%)
 </label>
 <p class="full-note" style="margin:5px 0 0 25px; font-size:13px; color:#666; display:none;">
 Quý khách thanh toán toàn bộ giá trị đơn hàng ngay bây giờ.
 </p>
 </div>
 </div>
 <script>
 jQuery(function($){
 $('input[name="payment_type"]').change(function(){
 var val = $(this).val();
 if (val === 'deposit') {
 $('.deposit-note').show();
 $('.full-note').hide();
 } else {
 $('.deposit-note').hide();
 $('.full-note').show();
 }
 $('body').trigger('update_checkout');
 });
 });
 </script>
 <?php }); */


// =======================================================
// PHẦN: TÍNH PHÍ CỌC 70% (TẠM ẨN - KHÁCH MUỐN 100%)
// =======================================================

/* TẠM ẨN - Khách muốn thanh toán 100%, không cọc 70% add_action('woocommerce_cart_calculate_fees', function () {
 if (is_admin() && !defined('DOING_AJAX'))
 return;
 if (!is_checkout())
 return;
 $payment_type = 'deposit'; // 1. Đặt giá trị mặc định
 // 2. Ưu tiên hàng đầu: Lấy từ AJAX post_data (khi user thay đổi lựa chọn)
 if (isset($_POST['post_data'])) {
 parse_str($_POST['post_data'], $posted_data_array);
 if (isset($posted_data_array['payment_type'])) {
 $payment_type = sanitize_text_field($posted_data_array['payment_type']);
 }
 }
 // 3. Ưu tiên thứ 2: Lấy từ Session (khi tải lại trang sau khi đã chọn)
 elseif (WC()->session->get('deposit_type')) {
 $payment_type = WC()->session->get('deposit_type');
 }
 $cart_total = WC()->cart->get_subtotal();
 $deposit_percent = ($payment_type === 'deposit') ? 0.7 : 1.0;
 $deposit_amount = $cart_total * $deposit_percent;
 foreach (WC()->cart->get_fees() as $key => $fee) {
 if ($fee->name === 'Thanh toán trước (70%)') {
 unset(WC()->cart->fees_api()->fees[$key]);
 }
 }
 $adjustment = $deposit_amount - $cart_total;
 if ($adjustment != 0) {
 WC()->cart->add_fee('Thanh toán trước (70%)', $adjustment, false);
 }
 WC()->session->set('deposit_percent', $deposit_percent);
 WC()->session->set('deposit_type', $payment_type); }); */


// Lưu dữ liệu vào đơn hàng (TẠM ẨN - luôn lưu 100%)
add_action('woocommerce_checkout_create_order', function ($order) {
    // TẠM: Luôn lưu 100% (không cọc)
    $order->update_meta_data('_deposit_type', 'full');
    $order->update_meta_data('_deposit_percent', 1.0);
    $order->update_meta_data('_deposit_remaining_percent', 0);
}, 10, 1);


// =======================================================
// PHẦN: XỬ LÝ LỰA CHỌN QUA LẤY TẠI CỬA HÀNG (BACKEND)
// =======================================================

// 1. Cập nhật Session khi checkout update qua AJAX
if (!function_exists('hn_pickup_store_session_update')) {
    add_action('woocommerce_checkout_update_order_review', 'hn_pickup_store_session_update');
    function hn_pickup_store_session_update($posted_data) {
        parse_str($posted_data, $posted_data_array);
        if (!empty($posted_data_array['hn_pickup_store'])) {
            WC()->session->set('hn_pickup_store', '1');
        } else {
            WC()->session->set('hn_pickup_store', '0');
        }
    }
}

// 2. Miễn phí vận chuyển khi khách chọn qua lấy tại cửa hàng
if (!function_exists('hn_pickup_store_free_shipping')) {
    add_filter('woocommerce_package_rates', 'hn_pickup_store_free_shipping', 100, 2);
    function hn_pickup_store_free_shipping($rates, $package) {
        if (WC()->session && WC()->session->get('hn_pickup_store') === '1') {
            foreach ($rates as $rate_id => $rate) {
                $rates[$rate_id]->cost = 0;
                $rates[$rate_id]->taxes = array();
                $rates[$rate_id]->label = 'Nhận tại cửa hàng (Miễn phí)';
            }
        }
        return $rates;
    }
}

// 3. Xử lý gán địa chỉ shop vào dữ liệu checkout khi submit đơn
if (!function_exists('hn_pickup_store_posted_data')) {
    add_filter('woocommerce_checkout_posted_data', 'hn_pickup_store_posted_data');
    function hn_pickup_store_posted_data($data) {
        if (!empty($_POST['hn_pickup_store'])) {
            $data['billing_address_1'] = 'Nhận tại cửa hàng: 135 Lê Duẩn, Cửa Nam';
            $data['billing_city']      = 'Hoàn Kiếm';
            $data['billing_state']     = 'Hà Nội';
            $data['billing_postcode']  = '100000';
            $data['billing_ward']      = 'Cửa Nam';

            $data['shipping_address_1'] = 'Nhận tại cửa hàng: 135 Lê Duẩn, Cửa Nam';
            $data['shipping_city']      = 'Hoàn Kiếm';
            $data['shipping_state']     = 'Hà Nội';
            $data['shipping_postcode']  = '100000';
            $data['shipping_ward']      = 'Cửa Nam';
        }
        return $data;
    }
}

// 4. Bỏ qua các lỗi bắt buộc nhập địa chỉ giao hàng nếu chọn qua lấy tại cửa hàng
if (!function_exists('hn_pickup_store_validation')) {
    add_action('woocommerce_after_checkout_validation', 'hn_pickup_store_validation', 10, 2);
    function hn_pickup_store_validation($data, $errors) {
        if (!empty($_POST['hn_pickup_store'])) {
            $errors->remove('billing_address_1_required');
            $errors->remove('billing_address_2_required');
            $errors->remove('billing_city_required');
            $errors->remove('billing_state_required');
            $errors->remove('billing_postcode_required');
            $errors->remove('billing_ward_required');
            $errors->remove('shipping_address_1_required');
            $errors->remove('shipping_city_required');
            $errors->remove('shipping_state_required');
            $errors->remove('shipping_postcode_required');
            $errors->remove('shipping_ward_required');
        }
    }
}

// 5. Lưu thông tin nhận tại shop vào Order Meta và Ghi chú
if (!function_exists('hn_pickup_store_save_order_data')) {
    add_action('woocommerce_checkout_create_order', 'hn_pickup_store_save_order_data', 20, 2);
    function hn_pickup_store_save_order_data($order, $data) {
        if (!empty($_POST['hn_pickup_store'])) {
            $order->update_meta_data('_hn_is_pickup_store', 'yes');
            $order->set_billing_address_1('Nhận tại cửa hàng: 135 Lê Duẩn, Cửa Nam. Hoàn Kiếm, Hà Nội');
            $order->set_billing_address_2('');
            $order->set_billing_city('Hà Nội');
            $order->set_billing_state('Hoàn Kiếm');
            $order->update_meta_data('_billing_ward', 'Cửa Nam');

            // Ghi chú nội bộ đơn hàng
            $order->add_order_note('Khách hàng chọn: QUA LẤY TẠI CỬA HÀNG (Địa chỉ shop: 135 Lê Duẩn, Cửa Nam. Hoàn Kiếm, Hà Nội - Hotline: 091 6634896).');

            // Bổ sung vào ghi chú khách hàng để KiotViet & Google Sheet đồng bộ chính xác
            $existing_note = $order->get_customer_note();
            $pickup_tag    = '[Khách qua lấy tại shop: 135 Lê Duẩn]';
            if (empty($existing_note)) {
                $order->set_customer_note($pickup_tag);
            } else {
                $order->set_customer_note($existing_note . ' | ' . $pickup_tag);
            }
        }
        if (!empty($_POST['hn_accept_shipping_notice'])) {
            $order->update_meta_data('_hn_accept_shipping_notice', 'yes');
        }
    }
}

// 6. Hiển thị thông tin lấy tại cửa hàng trong trang quản trị đơn hàng (Admin Order)
if (!function_exists('hn_pickup_store_admin_order_display')) {
    add_action('woocommerce_admin_order_data_after_billing_address', 'hn_pickup_store_admin_order_display', 5, 1);
    function hn_pickup_store_admin_order_display($order) {
        if ($order->get_meta('_hn_is_pickup_store') === 'yes') {
            echo '<div style="margin-top: 10px; padding: 10px 12px; background: #e6fffa; border-left: 4px solid #319795; color: #234e52; border-radius: 4px; font-size: 13px;">';
            echo '<p style="margin: 0 0 4px 0;"><strong>🏪 HÌNH THỨC NHẬN HÀNG:</strong> <span style="color: #2b6cb0; font-weight: 700;">QUA LẤY TẠI CỬA HÀNG</span></p>';
            echo '<p style="margin: 0;"><strong>Địa chỉ shop:</strong> 135 Lê Duẩn, Cửa Nam. Hoàn Kiếm, Hà Nội &nbsp;|&nbsp; <strong>Hotline:</strong> 091 6634896</p>';
            echo '</div>';
        }
    }
}

// 7. Hiển thị thông tin trong email đơn hàng gửi khách & admin
if (!function_exists('hn_pickup_store_email_display')) {
    add_action('woocommerce_email_after_order_table', 'hn_pickup_store_email_display', 15, 4);
    function hn_pickup_store_email_display($order, $sent_to_admin, $plain_text, $email) {
        if ($order->get_meta('_hn_is_pickup_store') === 'yes') {
            echo '<div style="margin: 15px 0; padding: 12px 16px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; color: #166534; font-size: 14px;">';
            echo '<p style="margin: 0 0 6px 0; font-weight: bold;">🏪 HÌNH THỨC NHẬN HÀNG: QUA LẤY TẠI CỬA HÀNG</p>';
            echo '<p style="margin: 0 0 4px 0;"><strong>Địa chỉ cửa hàng:</strong> 135 Lê Duẩn, Cửa Nam. Hoàn Kiếm, Hà Nội</p>';
            echo '<p style="margin: 0;"><strong>Hotline liên hệ:</strong> 091 6634896</p>';
            echo '</div>';
        }
    }
}


// Hiển thị trong email đơn hàng (TẠM ẨN - không hiện thông tin cọc khi 100%)
/* TẠM ẨN
add_action('woocommerce_email_after_order_table', function ($order, $sent_to_admin, $plain_text, $email) {
    $deposit_percent = $order->get_meta('_deposit_percent');
    $remaining = $order->get_meta('_deposit_remaining_percent');

    if ($deposit_percent && $deposit_percent < 1) {
        echo '<p><strong>Thông tin thanh toán:</strong><br>';
        echo 'Khách đã thanh toán trước <strong>' . ($deposit_percent * 100) . '%</strong> giá trị đơn hàng.<br>';
        echo 'Số tiền còn lại <strong>' . ($remaining * 100) . '%</strong> sẽ thanh toán khi nhận hàng.</p>';
    }
}, 10, 4);
*/

// Hiển thị trong admin order (TẠM ẨN - không hiện khi 100%)
/* TẠM ẨN
add_action('woocommerce_admin_order_data_after_billing_address', function ($order) {
    $deposit_percent = $order->get_meta('_deposit_percent');
    $remaining_percent = $order->get_meta('_deposit_remaining_percent');

    // Chỉ hiển thị nếu đây là đơn hàng cọc (phần trăm cọc nhỏ hơn 100%)
    if ($deposit_percent && $deposit_percent < 1) {

        // ==========================================================
        // BƯỚC 1: LẤY CÁC THÀNH PHẦN CẦN THIẾT
        // ==========================================================

        $order_subtotal = $order->get_subtotal();
        $shipping_cost = $order->get_shipping_total();
        $gift_wrap_fee = 0;

        // Lấy phí Gói quà (Sử dụng meta đã lưu cho độ tin cậy)
        $gift_wrap_fee_meta = $order->get_meta('_gift_wrap_fee');
        if (!empty($gift_wrap_fee_meta) && is_numeric($gift_wrap_fee_meta)) {
            $gift_wrap_fee = floatval($gift_wrap_fee_meta);
        }

        // ==========================================================
        // BƯỚC 2: TÍNH TOÁN THEO LOGIC CỦA BẠN:
        // Cọc = 70% Subtotal + Gói quà + Vận chuyển
        // Còn lại = 30% Subtotal
        // ==========================================================

        // Tính cọc trên sản phẩm gốc
        $subtotal_deposit = $order_subtotal * $deposit_percent;

        // Tính tiền CỌC phải trả
        $paid_amount = $subtotal_deposit + $gift_wrap_fee + $shipping_cost;

        // Tính tiền CÒN LẠI phải trả
        $remaining_amount = $order_subtotal * $remaining_percent;

        // ==========================================================
        // BƯỚC 3: ĐỊNH DẠNG VÀ HIỂN THỊ TINH GỌN
        // ==========================================================

        $paid_display = wc_price($paid_amount);
        $remaining_display = wc_price($remaining_amount);

        // Tạo chuỗi thông tin chi tiết các phí đã bao gồm trong cọc
        $details = [];
        if ($gift_wrap_fee > 0) {
            $details[] = 'Gói quà (' . wc_price($gift_wrap_fee) . ')';
        }
        if ($shipping_cost > 0) {
            $details[] = 'Vận chuyển (' . wc_price($shipping_cost) . ')';
        }
        $fee_details_str = !empty($details) ? ' + ' . implode(' + ', $details) : '';

        echo '<div class="order-deposit" style="margin-top:10px;padding:10px;background:#f8f9fa;border:1px solid #ddd;">';
        echo '<h4>Thông tin Thanh toán Cọc</h4>';

        // Hiển thị phần đã thanh toán (Cọc)
        echo '<p>Thanh toán NGAY: <strong>' . $paid_display . '</strong></p>';
        echo '<p style="font-size:0.95em; color:#555; margin-top:-8px; margin-left:15px;">(' . ($deposit_percent * 100) . '% Giá trị sản phẩm' . $fee_details_str . ')</p>';

        // Hiển thị phần còn lại (COD) (ĐÃ GỘP LẠI)
        echo '<p>CÒN LẠI (COD): <strong>' . $remaining_display . '</strong> (' . ($remaining_percent * 100) . '% Giá trị sản phẩm)</p>';

        echo '</div>';
    }
});
*/


add_action('wp_ajax_hn_remove_item_from_cart', 'hn_remove_item_from_cart');
add_action('wp_ajax_nopriv_hn_remove_item_from_cart', 'hn_remove_item_from_cart');
function hn_remove_item_from_cart()
{
    if (empty($_POST['cart_item_key'])) {
        wp_send_json_error();
    }

    $cart_item_key = sanitize_text_field($_POST['cart_item_key']);
    WC()->cart->remove_cart_item($cart_item_key);
    wp_send_json_success();
}
// Thêm khối HTML cho Lightbox (đặt ở cuối tệp code của bạn)
add_action('wp_footer', function () {
    if (is_checkout()):
?>
    <div id="hn-product-lightbox" class="hn-lightbox-overlay">
        <span class="hn-lightbox-close">&times;</span>
        <div class="hn-lightbox-content">
            <img id="hn-lightbox-img" src="" alt="Zoomed Product Image">
        </div>
    </div>
    <?php
    endif;
}, 110); // Ưu tiên thấp hơn để nó nằm gần cuối body
//
//
//
//
//
/**
 * Đăng ký shortcode [tra_cuu_don_hang]
 * Phiên bản 4: Cập nhật CSS form chia 2 cột 50% (Desktop)
 */
add_shortcode('tra_cuu_don_hang', 'vna_tra_cuu_don_hang_shortcode_func_v4');

function vna_tra_cuu_don_hang_shortcode_func_v4()
{

    ob_start(); // Bắt đầu bộ đệm đầu ra

    $html_ket_qua = '';
    $order_id_value = '';
    $billing_info_value = '';

    // 1. KIỂM TRA NẾU FORM ĐÃ ĐƯỢC GỬI ĐI
    if (isset($_POST['tra_cuu_order_id']) && isset($_POST['tra_cuu_billing_info']) && wp_verify_nonce($_POST['vna_tra_cuu_nonce_v2'], 'vna_tra_cuu_action_v2')) {

        $order_id = absint(sanitize_text_field($_POST['tra_cuu_order_id']));
        $billing_info = sanitize_text_field(wp_unslash($_POST['tra_cuu_billing_info']));

        $order_id_value = $order_id ? $order_id : '';
        $billing_info_value = $billing_info;

        if (empty($order_id) || empty($billing_info)) {
            $html_ket_qua = '<p class="vna-order-error">Vui lòng nhập cả Mã đơn hàng & Số điện thoại/Email.</p>';
        }
        else {

            // 2. LOGIC TÌM KIẾM VÀ XÁC THỰC
            $order = wc_get_order($order_id);

            if ($order) {
                $order_phone = $order->get_billing_phone();
                $order_email = $order->get_billing_email();

                // Xác thực: SĐT hoặc Email phải khớp
                if (strcasecmp($order_phone, $billing_info) == 0 || strcasecmp($order_email, $billing_info) == 0) {

                    // XÁC THỰC THÀNH CÔNG -> Bắt đầu xây dựng HTML kết quả
                    $order_status_name = wc_get_order_status_name($order->get_status());

                    $html_ket_qua .= '<div class="vna-order-result">';
                    $html_ket_qua .= '<h3>Chi tiết đơn hàng: #' . $order->get_id() . '</h3>';

                    // CỘT 1: THÔNG TIN CHUNG
                    $html_ket_qua .= '<div class="vna-order-grid">';
                    $html_ket_qua .= '<div class="vna-order-col">';
                    $html_ket_qua .= '<h4>Thông tin chung</h4>';
                    $html_ket_qua .= '<ul>';
                    $html_ket_qua .= '<li><strong>Ngày đặt:</strong> ' . $order->get_date_created()->format('d/m/Y H:i') . '</li>';
                    $html_ket_qua .= '<li><strong>Tình trạng:</strong> <mark class="order-status status-' . $order->get_status() . '">' . $order_status_name . '</mark></li>';
                    $html_ket_qua .= '<li><strong>Khách hàng:</strong> ' . $order->get_formatted_billing_full_name() . '</li>';
                    $html_ket_qua .= '<li><strong>Phương thức thanh toán:</strong> ' . $order->get_payment_method_title() . '</li>';
                    $html_ket_qua .= '<li><strong>Tổng tiền:</strong> ' . $order->get_formatted_order_total() . '</li>';

                    $customer_note = $order->get_customer_note();
                    if ($customer_note) {
                        $html_ket_qua .= '<li><strong>Ghi chú của bạn:</strong> ' . esc_html($customer_note) . '</li>';
                    }
                    $html_ket_qua .= '</ul>';
                    $html_ket_qua .= '</div>'; // end col 1

                    // CỘT 2: ĐỊA CHỈ & VẬN CHUYỂN
                    $html_ket_qua .= '<div class="vna-order-col">';

                    $shipping_address = $order->get_formatted_shipping_address();
                    $billing_address = $order->get_formatted_billing_address();
                    $address_to_show = $shipping_address ? $shipping_address : $billing_address;
                    $address_title = $shipping_address ? 'Địa chỉ giao hàng' : 'Địa chỉ thanh toán';

                    $html_ket_qua .= '<h4>' . $address_title . '</h4>';
                    $html_ket_qua .= '<address>' . $address_to_show . '</address>';

                    // Thông tin vận chuyển (Tracking)
                    if (class_exists('WC_Shipment_Tracking_Actions')) {
                        $tracking_items = get_post_meta($order->get_id(), '_wc_shipment_tracking_items', true);
                        if (!empty($tracking_items)) {
                            $html_ket_qua .= '<h4>Thông tin vận chuyển</h4>';
                            $html_ket_qua .= '<ul>';
                            foreach ($tracking_items as $item) {
                                $tracking_number = esc_html($item['tracking_number']);
                                $tracking_provider = esc_html($item['tracking_provider']);
                                $tracking_link = isset($item['formatted_tracking_link']) ? $item['formatted_tracking_link'] : '';

                                $html_ket_qua .= '<li>';
                                $html_ket_qua .= '<strong>' . $tracking_provider . ':</strong> ';
                                if (!empty($tracking_link)) {
                                    $html_ket_qua .= '<a href="' . esc_url($tracking_link) . '" target="_blank">' . $tracking_number . '</a>';
                                }
                                else {
                                    $html_ket_qua .= $tracking_number;
                                }
                                $html_ket_qua .= '</li>';
                            }
                            $html_ket_qua .= '</ul>';
                        }
                    }
                    $html_ket_qua .= '</div>'; // end col 2
                    $html_ket_qua .= '</div>'; // end grid

                    // CHI TIẾT SẢN PHẨM
                    $html_ket_qua .= '<h4>Chi tiết sản phẩm</h4>';
                    $html_ket_qua .= '<table class="vna-order-items">';
                    $html_ket_qua .= '<thead><tr>
                        <th class="product-thumbnail">&nbsp;</th>
                        <th class="product-name">Sản phẩm</th>
                        <th>Số lượng</th>
                        <th>Tổng</th>
                    </tr></thead>';
                    $html_ket_qua .= '<tbody>';
                    foreach ($order->get_items() as $item_id => $item) {
                        $product = $item->get_product();
                        $thumbnail_html = $product ? $product->get_image(array(60, 60)) : '&nbsp;';
                        $product_name = $item->get_name();
                        $quantity = $item->get_quantity();
                        $total = $item->get_total();
                        $variation_id = $item->get_variation_id();
                        $formatted_meta_html = $item->get_formatted_meta_data('', true);
                        $anh_thiet_ke_url = wc_get_order_item_meta($item_id, 'Ảnh Thiết Kế', true);

                        $html_ket_qua .= '<tr>';
                        $html_ket_qua .= '<td class="product-thumbnail">' . $thumbnail_html . '</td>';
                        $html_ket_qua .= '<td class="product-name">';
                        $html_ket_qua .= esc_html($product_name);
                        if ($variation_id) {
                            $html_ket_qua .= '<br><small><strong>Variation ID:</strong> ' . $variation_id . '</small>';
                        }
                        if ($formatted_meta_html) {
                            $html_ket_qua .= $formatted_meta_html;
                        }
                        if ($anh_thiet_ke_url) {
                            $html_ket_qua .= '<div class="vna-custom-meta">';
                            $html_ket_qua .= '<strong>Ảnh Thiết Kế:</strong> <a href="' . esc_url($anh_thiet_ke_url) . '" target="_blank" rel="noopener noreferrer">Xem ảnh</a>';
                            $html_ket_qua .= '</div>';
                        }
                        $html_ket_qua .= '</td>';
                        $html_ket_qua .= '<td>' . esc_html($quantity) . '</td>';
                        $html_ket_qua .= '<td>' . wc_price($total) . '</td>';
                        $html_ket_qua .= '</tr>';
                    }
                    $html_ket_qua .= '</tbody>';
                    $html_ket_qua .= '</table>';

                    // LỊCH SỬ/GHI CHÚ ĐƠN HÀNG
                    $customer_notes = $order->get_customer_order_notes();
                    if ($customer_notes) {
                        $html_ket_qua .= '<h4>Lịch sử đơn hàng</h4>';
                        $html_ket_qua .= '<ul class="vna-order-notes">';
                        foreach ($customer_notes as $note) {
                            $html_ket_qua .= '<li>';
                            $html_ket_qua .= '<div class="note-date">' . $note->comment_date->format('d/m/Y H:i') . '</div>';
                            $html_ket_qua .= '<div class="note-content">' . wpautop(wptexturize($note->comment_content)) . '</div>';
                            $html_ket_qua .= '</li>';
                        }
                        $html_ket_qua .= '</ul>';
                    }
                    $html_ket_qua .= '</div>'; // end .vna-order-result

                }
                else {
                    $html_ket_qua = '<p class="vna-order-error">Mã đơn hàng và Số điện thoại/Email không khớp. Vui lòng kiểm tra lại.</p>';
                }
            }
            else {
                $html_ket_qua = '<p class="vna-order-error">Không tìm thấy đơn hàng với mã này. Vui lòng kiểm tra lại.</p>';
            }
        }
    }

    // 4. HIỂN THỊ FORM TRA CỨU
?>
    
    <style>
        .vna-order-tracking-form { margin-bottom: 20px; padding: 20px; border: 1px solid #e0e0e0; border-radius: 5px; background: #f9f9f9; font-family: 'Montserrat';}
        
        /* === CSS MỚI CHO FORM 2 CỘT === */
   
		.vna-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr; /* Chia 2 cột 50% */
            gap: 20px; /* Khoảng cách giữa 2 cột */
			font-family: 'Montserrat';
        }
        .vna-form-group {
            margin-bottom: 15px; /* Giữ margin-bottom cho responsive */
        }
        .vna-form-row .vna-form-group {
            margin-bottom: 0; /* Bỏ margin-bottom khi nằm trên 1 hàng */
        }
        
        /* Responsive: Khi màn hình nhỏ, quay về 1 cột */
        @media (max-width: 600px) {
            .vna-form-row {
                grid-template-columns: 1fr; /* 1 cột */
                gap: 0; /* Bỏ gap grid */
            }
            .vna-form-row .vna-form-group {
                margin-bottom: 15px; /* Trả lại margin-bottom */
            }
        }
        /* === HẾT CSS MỚI === */
        
        .vna-order-tracking-form label { display: block; font-weight: bold; margin-bottom: 8px; }
        .vna-order-tracking-form input[type="text"],
        .vna-order-tracking-form input[type="tel"],
        .vna-order-tracking-form input[type="email"] { width: 100%; padding: 10px; box-sizing: border-box; }
        .vna-order-tracking-form button { 
            padding: 10px 85px; 
            background-color: #4c3a31; 
            color: white; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            font-size: 1em;
			font-family: 'Montserrat';
            margin-top: 15px; /* Thêm khoảng cách với 2 ô bên trên */
        }
        .vna-order-tracking-form button:hover { background-color: #005177; }
        
        /* CSS cho phần kết quả (giữ nguyên) */
        .vna-order-results-container { margin-top: 30px; }
        .vna-order-result { border: 1px solid #ddd; border-radius: 5px; padding: 25px; background: #fff; }
        .vna-order-result h3 { margin-top: 0; border-bottom: 2px solid #eee; padding-bottom: 10px; }
        .vna-order-result h4 { color: #333; border-bottom: 1px dotted #ccc; padding-bottom: 5px; margin-top: 20px; }
        .vna-order-result ul { list-style-type: none; padding-left: 0; }
        .vna-order-result li { margin-bottom: 10px; line-height: 1.5; }
        .vna-order-result address { font-style: normal; line-height: 1.6; background: #fdfdfd; border: 1px solid #f0f0f0; padding: 10px; border-radius: 4px; }
        @media (min-width: 768px) {
            .vna-order-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        }
        .vna-order-col { min-width: 0; }
        .vna-order-error { color: #D8000C; background-color: #FFD2D2; padding: 12px; border: 1px solid #D8000C; border-radius: 4px; }
        .vna-order-items { width: 100%; border-collapse: collapse; margin-top: 15px; margin-bottom: 20px; }
        .vna-order-items th, .vna-order-items td { border: 1px solid #eee; padding: 10px; text-align: left; vertical-align: top; }
        .vna-order-items th { background-color: #f7f7f7; }
        .vna-order-items th.product-thumbnail,
        .vna-order-items td.product-thumbnail { width: 70px; padding: 8px; text-align: center; }
        .vna-order-items td.product-thumbnail img { width: 60px; height: 60px; object-fit: cover; border-radius: 4px; border: 1px solid #eee; }
        .vNA-order-items td.product-name { line-height: 1.5; }
        .vna-order-items .wc-item-meta { list-style-type: none !important; padding-left: 0 !important; margin-top: 8px; margin-bottom: 5px; font-size: 0.9em; color: #555; }
        .vna-order-items .wc-item-meta li { margin-bottom: 2px !important; padding: 0 !important; line-height: 1.4; }
        .vna-order-items .wc-item-meta p { margin: 0; }
        .vna-order-items .vna-custom-meta { margin-top: 8px; font-size: 0.9em; background: #f7f7f7; padding: 5px 8px; border-radius: 3px; display: inline-block; }
        .vna-order-items .vna-custom-meta a { font-weight: bold; }
        .vna-order-notes { list-style-type: none; padding-left: 0; border: 1px solid #eee; border-radius: 4px; }
        .vna-order-notes li { padding: 12px; border-bottom: 1px solid #eee; margin-bottom: 0; }
        .vna-order-notes li:last-child { border-bottom: none; }
        .vna-order-notes .note-date { font-size: 0.9em; color: #777; font-weight: bold; margin-bottom: 5px; }
        .vna-order-notes .note-content p { margin: 0; padding: 0; }
        mark.order-status { padding: 4px 8px; border-radius: 4px; color: #fff; background: #999; font-weight: bold; }
        mark.status-processing { background: #0073aa; }
        mark.status-on-hold { background: #f0ad4e; }
        mark.status-completed { background: #5cb85c; }
        mark.status-cancelled { background: #d9534f; }
        mark.status-refunded { background: #888; }
        mark.status-pending { background: #f0ad4e; }
    </style>

    <div class="vna-order-tracking-form">
        <h3>Kiểm tra đơn hàng của bạn</h3>
        <p>Để tra cứu, vui lòng nhập Mã đơn hàng & Số điện thoại (hoặc Email) bạn đã sử dụng khi đặt hàng.</p>
        
        <form method="POST" action="">
            <?php wp_nonce_field('vna_tra_cuu_action_v2', 'vna_tra_cuu_nonce_v2'); ?>
            
            <div class="vna-form-row">
                <div class="vna-form-group">
                    <label for="tra_cuu_order_id">Mã đơn hàng:</label>
                    <input type="text" id="tra_cuu_order_id" name="tra_cuu_order_id" value="<?php echo esc_attr($order_id_value); ?>" placeholder="Ví dụ: 12345" required>
                </div>

                <div class="vna-form-group">
                    <label for="tra_cuu_billing_info">Số điện thoại hoặc Email:</label>
                    <input type="text" id="tra_cuu_billing_info" name="tra_cuu_billing_info" value="<?php echo esc_attr($billing_info_value); ?>" placeholder="Ví dụ: 0987654321" required>
                </div>
            </div>
            <button type="submit">Tra Cứu</button>
        </form>
    </div>

    <div class="vna-order-results-container">
        <?php echo $html_ket_qua; // Hiển thị HTML kết quả đã xử lý ở trên ?>
    </div>
    
    <?php
    return ob_get_clean(); // Trả về nội dung HTML
}



// =======================================================
// PHẦN 4: GOOGLE SHEET WEBHOOK (FINAL)
// =======================================================

if (!function_exists('hn_send_order_to_google_sheet')) {

    // Thêm Hook để gửi Webhook khi trạng thái đơn hàng thay đổi (Đồng bộ)
    add_action('woocommerce_thankyou', 'hn_send_order_to_google_sheet', 10, 1); // Gửi lần đầu (sau thanh toán)
    add_action('woocommerce_order_status_changed', 'hn_send_order_to_google_sheet_on_status_change', 10, 3); // Cập nhật trạng thái

    // Bổ sung: đơn tạo từ Checkout Blocks/Store API, đơn tạo thủ công trong admin (page=wc-orders)
    // (woocommerce_thankyou chỉ chạy khi khách quay lại trang cảm ơn nên hay bị sót)
    add_action('woocommerce_checkout_order_processed', 'hn_send_order_to_google_sheet', 20, 1);
    add_action('woocommerce_store_api_checkout_order_processed', function ($order) {
        hn_send_order_to_google_sheet(is_object($order) ? $order->get_id() : $order);
    }, 20, 1);
    add_action('woocommerce_new_order', function ($order_id) {
        // Gửi ở cuối request để đơn đã có đủ item/meta
        add_action('shutdown', function () use ($order_id) {
            hn_send_order_to_google_sheet($order_id);
        });
    }, 20, 1);

    function hn_send_order_to_google_sheet($order_id)
    {
        $order_id = absint($order_id);
        if (!$order_id) {
            return;
        }

        // Chống gửi trùng (nhiều hook cùng kích hoạt) theo đơn + trạng thái
        $__o = wc_get_order($order_id);
        if (!$__o) {
            error_log('Ghi Google Sheet: không tìm thấy order #' . $order_id);
            return;
        }
        $__key = 'hn_gs_' . $order_id . '_' . $__o->get_status();
        if (get_transient($__key)) {
            return;
        }
        set_transient($__key, 1, 20);

        // --- Hàm trích xuất URL từ chuỗi HTML <a> (Helper Function) ---
        $extract_url = function ($html) {
            // Tìm kiếm URL trong href="..."
            if (preg_match('/href="([^"]+)"/', $html, $matches)) {
                return $matches[1];
            }
            return '';
        };

        // 🚀 ĐÃ DÁN URL WEBHOOK CHÍNH XÁC CỦA BẠN 🚀
        // Cập nhật lại URL Webhook của bạn tại đây
        $webhook_url = 'https://script.google.com/macros/s/AKfycbxkEMOn_m_wHCdb7f_e3UiScSqu9oBhtf_nUlLmf8zJpFV-Ochu0SJpbcT-x1fTD0Ea/exec';

        // --- Lấy dữ liệu Order và Tính toán (Giữ nguyên) ---
        $order = wc_get_order($order_id);
        $deposit_percent = $order->get_meta('_deposit_percent') ?: 0.7;
        $remaining_percent = $order->get_meta('_deposit_remaining_percent') ?: 0.3;
        $order_subtotal = $order->get_subtotal();
        $shipping_cost = $order->get_shipping_total();
        $gift_wrap_fee_per_item = floatval($order->get_meta('_gift_wrap_fee_per_item') ?: 0);
        $gift_wrap_qty = intval($order->get_meta('_gift_wrap_quantity') ?: 0);
        $gift_wrap_fee_total = $gift_wrap_fee_per_item * $gift_wrap_qty;
        $subtotal_deposit = $order_subtotal * $deposit_percent;
        $paid_amount = $subtotal_deposit + $gift_wrap_fee_total + $shipping_cost;
        $remaining_amount = $order_subtotal * $remaining_percent;

        // --- Cấu trúc dữ liệu Gửi đi ---
        $data_to_send = array(
            'order_id' => $order->get_id(),
            'order_status' => $order->get_status(),
            'order_date' => $order->get_date_created()->date('Y-m-d H:i:s'),
            'subtotal' => $order_subtotal,
            'total_paid' => $order->get_total(),
            'payment_method_title' => $order->get_payment_method_title(),

            'deposit_type' => $order->get_meta('_deposit_type'),
            'deposit_percent' => $deposit_percent,
            'amount_paid_now' => $paid_amount,
            'amount_remaining' => $remaining_amount,

            'billing_first_name' => $order->get_billing_first_name(),
            'billing_last_name' => $order->get_billing_last_name(),
            'billing_email' => $order->get_billing_email(),
            'billing_phone' => $order->get_billing_phone(),
            'billing_address' => $order->get_billing_address_1(),
            'customer_note' => $order->get_customer_note(),

            'gift_wrap_name' => $order->get_meta('_gift_wrap_chosen_name') ?: 'Không',
            'gift_wrap_fee_per_item' => $gift_wrap_fee_per_item,
            'gift_wrap_quantity' => $gift_wrap_qty,
            'gift_wrap_fee_total' => $gift_wrap_fee_total,

            'items' => [], // Chi tiết sản phẩm + Meta thiết kế đi kèm
            'fees' => [],
        );

        // --- Lấy chi tiết Thiết kế & Sản phẩm (KHÔNG BỊ GHI ĐÈ) ---
        foreach ($order->get_items() as $item_id => $item) {
            $product = $item->get_product();

            $item_design_meta = [
                'Anh_Thiet_Ke_URL' => '', // Lưu URL ảnh thô
                'Design_Details' => [], // Lưu chi tiết Text/Icon
            ];

            $item_data = [
                'name' => $item->get_name(),
                'qty' => $item->get_quantity(),
                'line_total' => $item->get_total(),
                'variation_id' => $item->get_variation_id(),
                'sku' => $product ? $product->get_sku() : '',
            ];

            // Lấy tất cả Meta Data của Item
            foreach ($item->get_meta_data() as $meta) {
                $key = $meta->key;
                $value = $meta->value;

                if (strpos($key, 'Text') !== false || strpos($key, 'Icon') !== false || strpos($key, 'Ảnh Thiết Kế') !== false) {

                    if ($key === 'Ảnh Thiết Kế') {
                        // Trích xuất URL thô
                        $item_design_meta['Anh_Thiet_Ke_URL'] = $extract_url($value);
                    }
                    else {
                        // Lưu chi tiết (Text/Icon)
                        $item_design_meta['Design_Details'][] = strip_tags($key) . ': ' . strip_tags($value);
                    }
                }
            }

            // Gắn Meta thiết kế vào Item hiện tại
            $item_data['design_meta'] = $item_design_meta;

            $data_to_send['items'][] = $item_data;
        }

        // --- Lấy thông tin Phí (Giữ nguyên) ---
        foreach ($order->get_fees() as $fee) {
            $data_to_send['fees'][] = ['name' => $fee->get_name(), 'amount' => $fee->get_amount()];
        }
        foreach ($order->get_shipping_methods() as $shipping) {
            $data_to_send['fees'][] = ['name' => 'Phí Vận Chuyển', 'amount' => $shipping->get_total()];
        }

        // --- Gửi dữ liệu qua wp_remote_post ---
        $response = wp_remote_post($webhook_url, array(
            'method' => 'POST',
            'timeout' => 2,
            'httpversion' => '1.0',
            'blocking' => false,
            'headers' => array('Content-Type' => 'application/json'),
            'body' => json_encode($data_to_send),
            'data_format' => 'body',
        ));

        if (is_wp_error($response)) {
            error_log("Ghi Google Sheet LỖI: " . $response->get_error_message());
        }
    }

    /**
     * Hàm chạy khi trạng thái đơn hàng thay đổi, sử dụng lại hàm logic chính.
     */
    function hn_send_order_to_google_sheet_on_status_change($order_id, $old_status, $new_status)
    {
        // Chỉ kích hoạt khi trạng thái mới là processing, completed hoặc on-hold
        $trigger_statuses = array('pending', 'processing', 'completed', 'on-hold');

        if (in_array($new_status, $trigger_statuses) && function_exists('hn_send_order_to_google_sheet')) {
            hn_send_order_to_google_sheet($order_id);
        }
    }
}
// =======================================================
// PHẦN 5: ĐỒNG BỘ WEBHOOK KHI TRẠNG THÁI ĐƠN HÀNG THAY ĐỔI
// =======================================================

if (!function_exists('hn_sync_order_on_status_change')) {

    // Móc vào hành động khi trạng thái đơn hàng thay đổi
    // Tham số thứ 3 là $new_status (trạng thái mới), chúng ta chỉ gửi đi nếu trạng thái là 'processing' 
    // hoặc 'completed', hoặc bất kỳ trạng thái nào bạn muốn đồng bộ.
    add_action('woocommerce_order_status_changed', 'hn_sync_order_on_status_change', 10, 3);

    /**
     * Chạy lại hàm Webhook của bạn khi trạng thái đơn hàng thay đổi.
     * Sử dụng lại hàm logic hn_send_order_to_google_sheet hiện có.
     *
     * @param int $order_id ID của đơn hàng.
     * @param string $old_status Trạng thái cũ.
     * @param string $new_status Trạng thái mới.
     */
    function hn_sync_order_on_status_change($order_id, $old_status, $new_status)
    {

        // 🚨 QUAN TRỌNG: Kiểm tra trạng thái để tránh gửi Webhook quá nhiều lần
        // Chỉ gửi nếu trạng thái MỚI là Processing (Xử lý) hoặc Completed (Hoàn thành)
        // hoặc khi Admin cập nhật bất kỳ trạng thái nào sau khi đơn hàng đã được tạo.

        $trigger_statuses = array('pending', 'processing', 'completed', 'on-hold', 'cancelled', 'failed', 'refunded');

        // Nếu trạng thái mới là một trong các trạng thái muốn theo dõi, thì chạy hàm gửi
        if (in_array($new_status, $trigger_statuses)) {

            // Hàm này phải được định nghĩa trong cùng file hoặc đã được tải lên trước đó
            if (function_exists('hn_send_order_to_google_sheet')) {
                // Sử dụng lại hàm logic hiện có để gửi dữ liệu đầy đủ
                // Nếu bạn đã đổi tên hàm gốc, hãy cập nhật tên hàm tại đây.
                hn_send_order_to_google_sheet($order_id);
            }
        }
    }
}
//
//									
//																											
/**
 * Đăng ký API Route để dọn dẹp Media rác (ô trắng)
 */
add_action('rest_api_init', function () {
    register_rest_route('v1', '/secure-clean-ghost/', array(
        'methods' => array('GET', 'POST'),
        'callback' => 'handle_secure_clean_media',
        'permission_callback' => '__return_true', // Bạn nên đổi thành: function() { return current_user_can('manage_options'); }
    ));
});

/**
 * Logic xử lý: Kiểm tra sự tồn tại của file vật lý trước khi xóa Metadata
 */
function handle_secure_clean_media($request)
{
    global $wpdb;

    // Bước 1: Tìm tất cả bản ghi Media có tên bắt đầu bằng "design-" bằng SQL trực tiếp
    $query_ids = $wpdb->get_col("
        SELECT ID FROM $wpdb->posts 
        WHERE post_type = 'attachment' 
        AND (post_title LIKE 'design-%' OR post_name LIKE 'design-%')
    ");

    $ghost_ids = array();
    $preview_data = array();

    if (!empty($query_ids)) {
        foreach ($query_ids as $id) {
            // Lấy đường dẫn file vật lý trên server
            $file_path = get_attached_file($id);

            // LOGIC CHỐT CHẶN: Chỉ chọn những ID mà FILE THỰC TẾ KHÔNG TỒN TẠI (Ô trắng)
            if (!file_exists($file_path)) {
                $ghost_ids[] = $id;
                $preview_data[] = array(
                    'id' => $id,
                    'file' => basename($file_path),
                    'path' => $file_path
                );
            }
        }
    }

    // Bước 2: Nếu là lệnh POST (Xác nhận từ Console) -> Thực hiện xóa triệt để
    if ($request->get_method() === 'POST') {
        $count = 0;
        foreach ($ghost_ids as $id) {
            // wp_delete_attachment(id, true) xóa sạch Database và Meta liên quan
            if (wp_delete_attachment($id, true)) {
                $count++;
            }
        }
        return new WP_REST_Response(array(
            'status' => 'success',
            'deleted_count' => $count
        ), 200);
    }

    // Bước 3: Nếu là lệnh GET -> Trả về danh sách để bạn kiểm chứng (Show list)
    return new WP_REST_Response(array(
        'message' => 'Danh sách Ô TRẮNG (File mất - Database còn) bắt đầu bằng design-',
        'count' => count($ghost_ids),
        'items' => $preview_data
    ), 200);
}


// =======================================================
// PHẦN: ẨN GÓI QUÀ KHI KHÔNG CÓ DỮ LIỆU TRONG CPT
// Thay thế hàm hn_add_gift_wrap_field từ function1.php
// bằng wrapper có kiểm tra CPT trống
// =======================================================
add_action('wp', function () {
    // Chỉ áp dụng trên trang checkout
    if (!function_exists('is_checkout') || !is_checkout())
        return;

    // Unhook hàm gốc từ function1.php (priority 50)
    remove_action('woocommerce_before_order_notes', 'hn_add_gift_wrap_field', 50);

    // Đăng ký wrapper mới với cùng priority
    add_action('woocommerce_before_order_notes', function ($checkout) {
            if (!is_checkout())
                return;
            if (!function_exists('hn_get_all_gift_wrap_options'))
                return;

            $gift_options_data = hn_get_all_gift_wrap_options();

            // Nếu không có gói quà nào trong CPT → ẩn toàn bộ section
            $real_options = array_filter($gift_options_data, fn($k) => $k !== 'none', ARRAY_FILTER_USE_KEY);
            if (empty($real_options)) {
                return;
            }

            // Có gói quà → gọi hàm gốc
            if (function_exists('hn_add_gift_wrap_field')) {
                hn_add_gift_wrap_field($checkout);
            }
        }
            , 50);
    });

/* ==========================================================================
 HN WIZARD: BỘ CÔNG CỤ KHẮC PHỤC LỖI ĐƠN HÀNG CŨ (ALL-IN-ONE)
 Chức năng 1: Danh sách đơn lỗi (?fix_old_wizard_orders=1)
 Chức năng 2: App Khôi Phục Font (?hn_font_recovery=1)
 ========================================================================== */

// CHỨC NĂNG 1: DANH SÁCH ĐƠN LỖI (V6)
function hn_fix_old_wizard_orders_list_script() {
    if (!isset($_GET['fix_old_wizard_orders'])) return;
    if (!current_user_can('manage_options')) wp_die('Unauthorized. Bạn phải là admin.');

    global $wpdb;

    echo "<div style='font-family: sans-serif; padding: 20px; max-width: 1000px; margin: 0 auto; line-height: 1.6;'>";
    echo "<h1>📋 Danh sách các Đơn hàng lỗi Font 'Mặc định'</h1>";
    echo "<p>Bấm vào nút <strong>[Tool Khôi Phục App]</strong> để mở giao diện đối chiếu 2 màn hình xịn xò nhé!</p>";

    $results = $wpdb->get_results("
        SELECT order_item_id, meta_key, meta_value 
        FROM {$wpdb->prefix}woocommerce_order_itemmeta 
        WHERE meta_key LIKE 'Text % (Font)' 
        AND (meta_value = 'Mặc định' OR meta_value = 'N/A' OR meta_value = 'n/a')
        ORDER BY order_item_id DESC
    ");

    if (empty($results)) {
        echo "<div style='background: #d4edda; color: #155724; padding: 20px;'>🎉 <strong>CHÚC MỪNG!</strong> Không còn đơn nào lỗi Font nữa!</div></div>";
        exit;
    }

    echo "<table border='1' cellpadding='10' cellspacing='0' style='border-collapse: collapse; width: 100%; text-align: left;'>";
    echo "<tr style='background: #f4f4f4;'><th>Mã Đơn / Trạng Thái</th><th>Tên Sản Phẩm</th><th>Hành động App Trực Quan</th></tr>";

    $count = 0;
    foreach ($results as $row) {
        $item_id = $row->order_item_id;
        $order_id = $wpdb->get_var("SELECT order_id FROM {$wpdb->prefix}woocommerce_order_items WHERE order_item_id = {$item_id}");
        if (!$order_id) continue;

        $order = wc_get_order($order_id);
        if (!$order) continue;
        
        $status = $order->get_status();
        
        // CHỈ LẤY NHỮNG ĐƠN ĐANG XỬ LÝ (PROCESSING) HOẶC ĐÃ HOÀN THÀNH (COMPLETED)
        if (!in_array($status, ['processing', 'completed'])) {
            continue;
        }

        $status_name = wc_get_order_status_name($status);
        if ($status === 'processing') {
            $order_status_html = "<span style='color: #1e8a3a; font-weight: bold;'>⏳ {$status_name}</span>";
        } else {
            $order_status_html = "<span style='color: #1565c0; font-weight: bold;'>✅ {$status_name}</span>";
        }

        $item_name = $wpdb->get_var("SELECT order_item_name FROM {$wpdb->prefix}woocommerce_order_items WHERE order_item_id = {$item_id}");
        $app_link = site_url("?hn_font_recovery=1&hn_order_id={$order_id}");

        echo "<tr>";
        echo "<td><strong>#{$order_id}</strong><br>{$order_status_html}</td>";
        echo "<td>" . esc_html($item_name) . "</td>";
        echo "<td><a href='{$app_link}' target='_blank' style='background: #1a73e8; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px; display: inline-block; font-weight: bold;'>👁️ Mở Tool Khôi Phục (Đơn #{$order_id}) </a></td>";
        echo "</tr>";
        $count++;
    }
    echo "</table><h3>Tổng cộng: Có {$count} sản phẩm cần sửa.</h3></div>";
    exit;
}
add_action('init', 'hn_fix_old_wizard_orders_list_script');


// CHỨC NĂNG 2: APP KHÔI PHỤC FONT TRỰC QUAN (V7 - MULTI TEXT)
function hn_font_recovery_app_script() {
    if (!isset($_GET['hn_font_recovery'])) return;
    if (!current_user_can('manage_options')) wp_die('Unauthorized. Bạn phải là admin.');

    global $wpdb;

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hn_save_font'])) {
        $item_id = intval($_POST['item_id']);
        $new_fonts = isset($_POST['new_fonts']) ? $_POST['new_fonts'] : [];
        
        if ($item_id > 0 && is_array($new_fonts)) {
            $saved_count = 0;
            foreach ($new_fonts as $i => $new_font) {
                $new_font = sanitize_text_field($new_font);
                if (!empty($new_font)) {
                    wc_update_order_item_meta($item_id, "Text {$i} (Font)", $new_font);
                    $saved_count++;
                }
            }
            if ($saved_count > 0) {
                echo "<div style='background: #d4edda; color: #155724; padding: 15px; text-align: center; font-weight: bold;'>✅ Đã cập nhật thành công {$saved_count} Cụm Text cho Order Item #{$item_id}! Hãy điểm tra lại các trường bên dưới hoặc chuyển sang đơn tiếp theo.</div>";
            }
        }
    }

    $font_terms = get_terms(['taxonomy' => 'pa_font', 'hide_empty' => false]);
    $fonts = [];
    if (!is_wp_error($font_terms) && !empty($font_terms)) {
        foreach ($font_terms as $term) {
            $fonts[$term->slug] = $term->name;
        }
    }

    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>App Khôi Phục Custom Font</title>';
    
    $plugin_url = content_url('plugins/huy-product-wizard');
    echo '<link href="' . esc_url($plugin_url . '/assets/css/wizard.css') . '" rel="stylesheet">';
    
    // NẠP ĐẦY ĐỦ CÁC CUSTOM FONT (@FONT-FACE) BẰNG CÁCH SAO CHÉP LOGIC CỦA WIZARD
    $fontface_css = [];
    
    // Móc từ Option Upload của Admin
    $uploaded_map = get_option('hn_font_files', []);
    if (is_array($uploaded_map) && !empty($uploaded_map)) {
        foreach ($uploaded_map as $slug => $attachment_id) {
            $file_url = wp_get_attachment_url($attachment_id);
            if ($file_url) {
                $ext = strtolower(pathinfo($file_url, PATHINFO_EXTENSION));
                $fmt = ($ext === 'ttf' ? 'truetype' : ($ext === 'otf' ? 'opentype' : $ext));
                $fontface_css[] = "@font-face { font-family: '{$slug}'; src: url('{$file_url}') format('{$fmt}'); font-weight: normal; font-style: normal; font-display: auto; }";
            }
        }
    }
    
    // Móc từ Thư mục local của Plugin (nếu có)
    if (defined('HN_WIZARD_FONT_DIR') && defined('HN_WIZARD_FONT_URL')) {
        $files_upload = glob(HN_WIZARD_FONT_DIR . '/*.{woff2,woff,otf,ttf,WOFF2,WOFF,OTF,TTF}', GLOB_BRACE) ?: [];
        foreach ($files_upload as $f) {
            $raw_name = pathinfo($f, PATHINFO_FILENAME);
            $raw_name = sanitize_title(str_replace(['_', '-'], ' ', $raw_name));
            $slug = preg_replace('~^[0-9]+-~', '', $raw_name);
            
            $file_url = HN_WIZARD_FONT_URL . '/' . rawurlencode(basename($f));
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            $fmt = ($ext === 'ttf' ? 'truetype' : ($ext === 'otf' ? 'opentype' : $ext));
            $fontface_css[] = "@font-face { font-family: '{$slug}'; src: url('{$file_url}') format('{$fmt}'); font-weight: normal; font-style: normal; font-display: auto; }";
        }
    }
    
    echo '<style>
        /* INJECT CUSTOM FONTS */
        ' . implode("\n", $fontface_css) . '
        
        body { font-family: sans-serif; background: #f0f2f5; margin: 0; padding: 20px; color: #333; }
        .hn-app { max-width: 1200px; margin: 0 auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden; }
        .hn-header { background: #1a73e8; color: #fff; padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; }
        .hn-search { padding: 30px; text-align: center; border-bottom: 1px solid #eee; background: #fafafa; }
        .hn-search input { padding: 12px; font-size: 16px; border: 1px solid #ccc; width: 250px; }
        .hn-search button { padding: 12px 20px; font-size: 16px; background: #28a745; color: white; border: none; cursor: pointer; }
        .hn-workspace { display: flex; padding: 30px; gap: 30px; }
        .hn-left, .hn-right { flex: 1; }
        .hn-right img { width: 100%; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .hn-text-block { background: #fff; border: 1px solid #ddd; padding: 15px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.02); }
        .hn-preview-box { border: 2px dashed #bbb; border-radius: 8px; padding: 30px 20px; text-align: center; margin: 15px 0; min-height: 80px; display: flex; align-items: center; justify-content: center; overflow: hidden; background: #fdfdfd; }
        .hn-preview-text { font-size: 40px; color: #000; line-height: 1.2; word-break: break-word; }
        select { width: 100%; padding: 10px; font-size: 15px; margin-bottom: 10px; border-radius: 4px; border: 1px solid #ccc; }
        .hn-save-btn { width: 100%; padding: 15px; background: #1a73e8; color: #fff; font-size: 18px; border: none; font-weight: bold; cursor: pointer; border-radius: 4px; transition: 0.2s; }
        .hn-save-btn:hover { background: #1557b0; }
    </style></head><body>';
    
    echo '<div class="hn-app">';
    echo '<div class="hn-header"><h2>👁️ TRẠM KHÔI PHỤC CUSTOM FONT ĐƠN HÀNG</h2><a href="?fix_old_wizard_orders=1" style="color:white; font-weight:bold;">📋 Về Danh sách Đơn lỗi</a></div>';
    
    $search_order_id = isset($_GET['hn_order_id']) ? intval($_GET['hn_order_id']) : '';
    echo '<div class="hn-search"><form method="GET"><input type="hidden" name="hn_font_recovery" value="1">';
    echo 'Tra hóa đơn cần sửa: <input type="number" name="hn_order_id" placeholder="Order ID..." value="' . esc_attr($search_order_id) . '" required> <button type="submit">🔍 Quét & Mở App</button>';
    echo '</form></div>';

    if ($search_order_id > 0) {
        $order = wc_get_order($search_order_id);
        if (!$order) {
            echo "<div style='padding: 30px; text-align: center; color: red;'>Đơn hàng #{$search_order_id} không tồn tại.</div>";
        } else {
            $items = $order->get_items();
            $custom_items_found = 0;
            
            foreach ($items as $item_id => $item) {
                // Kiểm tra xem Item này có Text nào không (Text 1 -> Text 10)
                $texts_in_item = [];
                for ($i = 1; $i <= 10; $i++) {
                    $content = $item->get_meta("Text {$i} (Nội dung)");
                    if (!empty($content)) {
                        $texts_in_item[$i] = [
                            'content' => $content,
                            'font' => $item->get_meta("Text {$i} (Font)") ?: 'Mặc định'
                        ];
                    }
                }
                
                if (!empty($texts_in_item)) {
                    $custom_items_found++;
                    $item_name = $item->get_name();
                    
                    // Lấy Ảnh mạnh mẽ hơn
                    $image_url = "";
                    $possible_img_vals = [
                        $item->get_meta('Ảnh thiết kế (URL)'),
                        $item->get_meta('Ảnh Thiết Kế (Mặt trước)'),
                        $item->get_meta('Ảnh Thiết Kế (URL)'),
                        $item->get_meta('Ảnh Thiết Kế'),
                        $item->get_meta('_custom_design_front_url'),
                        $item->get_meta('_custom_design_url')
                    ];
                    
                    foreach ($possible_img_vals as $val) {
                        if (!empty($val)) {
                            $val = trim($val);
                            if (filter_var($val, FILTER_VALIDATE_URL)) {
                                $image_url = $val; break;
                            } elseif (preg_match('/href=[\'"]([^\'"]+)[\'"]/', $val, $matches)) {
                                $image_url = $matches[1]; break;
                            } elseif (strpos($val, '//') === 0) {
                                $image_url = 'https:' . $val; break;
                            }
                        }
                    }
                    
                    // RENDER TRẠM THAO TÁC CHO 1 SẢN PHẨM CÓ THỂ CHỨA NHIỀU TEXT
                    echo '<div class="hn-workspace" style="border-bottom: 3px solid #eee; padding-bottom: 50px; margin-bottom: 20px;">';
                    
                    echo '<div class="hn-left" style="background: #fafafa; padding: 20px; border-radius: 8px; border: 1px solid #ddd;">';
                    echo '<h3 style="margin-top:0; border-bottom: 2px solid #ccc; padding-bottom: 15px;">✨ Item #'.$item_id.' <br/><span style="font-size:16px; color:#1a73e8;">' . esc_html($item_name) . '</span></h3>';

                    echo '<form method="POST"><input type="hidden" name="item_id" value="'.$item_id.'">';
                    
                    foreach ($texts_in_item as $i => $text_data) {
                        $text_content = $text_data['content'];
                        $current_font = $text_data['font'];
                        
                        echo '<div class="hn-text-block">';
                        echo '<h4 style="margin-top:0; color:#1a73e8; margin-bottom: 5px;">🖋 Cụm Text '.$i.'</h4>';
                        echo '<p style="margin-top:0;"><strong>Trích dữ liệu khách nhập:</strong> <span style="font-size: 16px; color: #000; background: yellow; padding: 2px 5px;">' . esc_html($text_content) . '</span></p>';
                        
                        echo '<div class="hn-preview-box"><div class="hn-preview-text" id="live-preview-'.$item_id.'-'.$i.'">' . esc_html($text_content) . '</div></div>';

                        echo '<label style="font-weight: bold; display:block; margin-bottom:5px;">Lựa chọn Font cho Text '.$i.':</label>';
                        echo '<select name="new_fonts['.$i.']" id="font-selector-'.$item_id.'-'.$i.'" onchange="updateFont_'.$item_id.'_'.$i.'()"><option value="">-- Chọn Font từ thư viện --</option>';
                        foreach ($fonts as $slug => $name) {
                            $selected = ($name == $current_font || $slug == $current_font) ? 'selected' : '';
                            echo '<option value="' . esc_attr($name) . '" data-fontname="' . esc_attr($slug) . '" ' . $selected . '>' . esc_html($name) . '</option>';
                        }
                        echo '</select>';
                        echo '</div>'; // End hn-text-block

                        // JS RIÊNG CHO TỪNG CỤM TEXT
                        echo "
                        <script>
                            function updateFont_{$item_id}_{$i}() {
                                var select = document.getElementById('font-selector-{$item_id}-{$i}');
                                var preview = document.getElementById('live-preview-{$item_id}-{$i}');
                                var selectedOption = select.options[select.selectedIndex];
                                var fontSlug = selectedOption.getAttribute('data-fontname');
                                if (fontSlug) {
                                    preview.style.fontFamily = '\"' + fontSlug + '\", sans-serif';
                                } else {
                                    preview.style.fontFamily = 'sans-serif';
                                }
                            }
                            document.addEventListener('DOMContentLoaded', function() {
                                updateFont_{$item_id}_{$i}(); 
                            });
                        </script>";
                    } // End loop texts

                    echo '<button type="submit" name="hn_save_font" class="hn-save-btn">💾 LƯU MỌI FONT CỦA SP NÀY LÊN ĐƠN</button>';
                    echo '</form></div>';

                    // CỘT BÊN PHẢI CHỨA ẢNH
                    echo '<div class="hn-right"><h3 style="margin-top:0;">🖼️ Ảnh thiết kế liên quan</h3>';
                    if (!empty($image_url)) {
                        echo '<img src="' . esc_url($image_url) . '">';
                    } else {
                        echo '<div style="background: #eee; padding: 50px; text-align: center; color: #999; border-radius: 8px;">Không lưu URL Ảnh mặt trước cho sản phẩm này.</div>';
                    }
                    echo '</div></div>'; // End Workspace
                }
            }

            if ($custom_items_found == 0) {
                echo "<div style='padding: 30px; text-align: center;'>Đơn hàng này không mua Sản phẩm Custom có thiết kế Text nào!</div>";
            }
        }
    }

    echo '</div></body></html>';
    exit;
}
									
									
									
									
/**
 * Công cụ phân tích dung lượng chuyên sâu cho thư mục UPLOADS
 * Chỉ kích hoạt khi gõ thêm đuôi ?check_space=1 và đã đăng nhập Admin
 */
add_action('init', function() {
    if (isset($_GET['check_space']) && $_GET['check_space'] == '1') {
        
        // 1. Kiểm tra quyền bảo mật
        if (!current_user_can('manage_options')) {
            wp_die('Bạn không có quyền truy cập trang này. Vui lòng đăng nhập tài khoản Quản trị.');
        }

        // Tối ưu cấu hình PHP khi quét
        @ini_set('max_execution_time', 600);
        @set_time_limit(600);
        @ini_set('memory_limit', '512M');

        // Helper định dạng dung lượng
        if (!function_exists('hn_uploads_format_size')) {
            function hn_uploads_format_size($bytes) {
                if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
                if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
                if ($bytes >= 1024) return number_format($bytes / 1024, 2) . ' KB';
                return $bytes . ' bytes';
            }
        }

        // Helper quét kích thước thư mục
        if (!function_exists('hn_uploads_get_dir_size')) {
            function hn_uploads_get_dir_size($path) {
                $total_size = 0;
                $path = rtrim($path, '/\\') . DIRECTORY_SEPARATOR;
                if (!is_dir($path)) return 0;
                try {
                    $files = new RecursiveIteratorIterator(
                        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
                        RecursiveIteratorIterator::LEAVES_ONLY,
                        RecursiveIteratorIterator::CATCH_GET_CHILD
                    );
                    foreach ($files as $file) {
                        $total_size += $file->getSize();
                    }
                } catch (Exception $e) { return 0; }
                return $total_size;
            }
        }

        // Helper lấy file nặng nhất
        if (!function_exists('hn_uploads_get_largest_files')) {
            function hn_uploads_get_largest_files($dir, &$file_list, $limit = 50) {
                try {
                    $iterator = new RecursiveIteratorIterator(
                        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
                        RecursiveIteratorIterator::LEAVES_ONLY,
                        RecursiveIteratorIterator::CATCH_GET_CHILD
                    );
                    foreach ($iterator as $file) {
                        if ($file->isFile()) {
                            $file_list[$file->getPathname()] = $file->getSize();
                        }
                    }
                    arsort($file_list);
                    $file_list = array_slice($file_list, 0, $limit, true);
                } catch (Exception $e) {}
            }
        }

        // Tiến hành quét thư mục uploads
        $uploads_dir = wp_upload_dir()['basedir'];
        $total_size = 0;
        $total_files = 0;
        $design_files_count = 0;
        $design_files_size = 0;
        $subfolder_sizes = array();
        $largest_files = array();

        if (is_dir($uploads_dir)) {
            try {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($uploads_dir, FilesystemIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY,
                    RecursiveIteratorIterator::CATCH_GET_CHILD
                );

                foreach ($iterator as $file) {
                    if ($file->isFile()) {
                        $file_size = $file->getSize();
                        $file_path = $file->getPathname();
                        $file_name = $file->getFilename();

                        $total_size += $file_size;
                        $total_files++;

                        // Lọc file thiết kế canvas của khách
                        if (preg_match('/^design-.*\.png$/i', $file_name)) {
                            $design_files_count++;
                            $design_files_size += $file_size;
                        }

                        // Gom nhóm theo năm/tháng
                        $relative_path = str_replace($uploads_dir, '', $file_path);
                        $parts = explode(DIRECTORY_SEPARATOR, ltrim($relative_path, DIRECTORY_SEPARATOR));
                        
                        if (!empty($parts[0])) {
                            $year_folder = $parts[0];
                            if (!isset($subfolder_sizes[$year_folder])) {
                                $subfolder_sizes[$year_folder] = array('total' => 0, 'months' => array());
                            }
                            $subfolder_sizes[$year_folder]['total'] += $file_size;

                            if (isset($parts[1]) && is_numeric($parts[1])) {
                                $month_folder = $parts[1];
                                if (!isset($subfolder_sizes[$year_folder]['months'][$month_folder])) {
                                    $subfolder_sizes[$year_folder]['months'][$month_folder] = 0;
                                }
                                $subfolder_sizes[$year_folder]['months'][$month_folder] += $file_size;
                            }
                        }

                        $largest_files[$file_path] = $file_size;
                    }
                }

                arsort($largest_files);
                $largest_files = array_slice($largest_files, 0, 50, true);

            } catch (Exception $e) {
                wp_die('Lỗi khi quét thư mục: ' . $e->getMessage());
            }
        }

        // Hiển thị giao diện báo cáo
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>Uploads Space Analyzer - WP Tool</title>
            <style>
                body { font-family: sans-serif; background: #f4f6f8; padding: 20px; color: #333; }
                .card { background: #fff; max-width: 1000px; margin: 0 auto; padding: 25px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
                h2 { color: #6c4a36; border-bottom: 2px solid #e1e4e8; padding-bottom: 8px; margin-top: 35px; }
                .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin: 20px 0; }
                .card-stat { background: #fdfaf7; border: 1px solid #f0e6df; padding: 15px; border-radius: 6px; text-align: center; }
                .card-stat .value { font-size: 24px; font-weight: bold; color: #b71c1c; margin-top: 5px; }
                table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
                th, td { padding: 10px 12px; border-bottom: 1px solid #eef1f4; text-align: left; }
                th { background: #f7f9fa; }
                .danger { color: #b71c1c; font-weight: bold; }
                .path { font-family: monospace; background: #f5f5f5; padding: 2px 5px; font-size: 13px; word-break: break-all; }
                .month-row { padding-left: 25px; color: #555; }
            </style>
        </head>
        <body>
            <div class="card">
                <h1>Thống Kê Chi Tiết Thư Mục Uploads</h1>
                
                <div class="summary-grid">
                    <div class="card-stat">
                        <div>Tổng Dung Lượng Uploads</div>
                        <div class="value"><?php echo hn_uploads_format_size($total_size); ?></div>
                    </div>
                    <div class="card-stat">
                        <div>Tổng Số Lượng File</div>
                        <div class="value"><?php echo number_format($total_files); ?> file</div>
                    </div>
                    <div class="card-stat">
                        <div>Số ảnh thiết kế (design-*.png)</div>
                        <div class="value" style="color: #0d47a1;"><?php echo number_format($design_files_count); ?> file</div>
                    </div>
                    <div class="card-stat">
                        <div>Dung lượng ảnh thiết kế</div>
                        <div class="value" style="color: #0d47a1;"><?php echo hn_uploads_format_size($design_files_size); ?></div>
                    </div>
                </div>

                <h2>1. Phân Tích Dung Lượng Theo Thư Mục Năm/Tháng</h2>
                <table>
                    <thead><tr><th>Thư Mục</th><th>Dung Lượng</th></tr></thead>
                    <tbody>
                        <?php 
                        krsort($subfolder_sizes);
                        foreach ($subfolder_sizes as $year => $data): 
                        ?>
                            <tr style="background: #fdfaf7; font-weight: bold;">
                                <td>📁 uploads/<?php echo esc_html($year); ?></td>
                                <td class="danger"><?php echo hn_uploads_format_size($data['total']); ?></td>
                            </tr>
                            <?php 
                            krsort($data['months']);
                            foreach ($data['months'] as $month => $month_size): 
                            ?>
                                <tr>
                                    <td class="month-row">└─ 📁 uploads/<?php echo esc_html($year); ?>/<?php echo esc_html($month); ?></td>
                                    <td><strong><?php echo hn_uploads_format_size($month_size); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <h2>2. Top 50 File Nặng Nhất Trong Thư Mục Uploads</h2>
                <table>
                    <thead><tr><th>Đường dẫn file</th><th>Kích thước</th></tr></thead>
                    <tbody>
                        <?php 
                        foreach($largest_files as $path => $size): 
                            $short_path = str_replace($uploads_dir, '', $path);
                            $file_name = basename($path);
                            $is_design = preg_match('/^design-.*\.png$/i', $file_name);
                            $style = $is_design ? 'background:#ffebee;color:#b71c1c;font-weight:bold;' : '';
                        ?>
                            <tr>
                                <td>
                                    <span class="path" style="<?php echo $style; ?>">/wp-content/uploads<?php echo esc_html($short_path); ?></span>
                                    <?php if ($is_design) echo ' <span style="font-size: 11px; color:#b71c1c;">(Ảnh Canvas khách tự thiết kế)</span>'; ?>
                                </td>
                                <td class="danger"><?php echo hn_uploads_format_size($size); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
});
/**
 * Chèn CSS Luxury Montserrat cho TOÀN BỘ trang Affiliate (Login, Register & Dashboard)
 */
add_action('wp_enqueue_scripts', 'custom_slicewp_account_page_styles');
function custom_slicewp_account_page_styles() {
    if ( is_page( array('affiliate-account', 'affiliate-registration', 'affiliate-reset-password') ) || is_page( array(144654, 144655, 144656) ) ) {
        $custom_css = '
            @import url("https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&display=swap");

            /* Global Typography & Font override */
            #content.site-main,
            #content.site-main *,
            #slicewp-affiliate-account,
            #slicewp-affiliate-account * {
                font-family: "Montserrat", sans-serif !important;
            }

            /* Container Layout */
            #content.site-main {
                max-width: 1200px !important;
                margin: 150px auto 100px auto !important;
                padding: 0 30px !important;
                box-sizing: border-box !important;
            }

            /* Elegant Page Title Styling */
            .page-header {
                text-align: center;
                margin-bottom: 50px !important;
            }

            .page-header .entry-title {
                font-size: 32px !important;
                font-weight: 700 !important;
                letter-spacing: 2px !important;
                text-transform: uppercase !important;
                color: #111111 !important;
                position: relative;
                display: inline-block;
                margin: 0 !important;
            }

            .page-header .entry-title::after {
                content: "";
                display: block;
                width: 60px;
                height: 3px;
                background: #c5a059;
                margin: 15px auto 0;
                border-radius: 2px;
            }

            /* Navigation Tabs */
            .slicewp-nav-tab-wrapper {
                display: flex !important;
                justify-content: center !important;
                flex-wrap: wrap !important;
                gap: 8px !important;
                border-bottom: 1px solid #eae5d9 !important;
                padding-bottom: 15px !important;
                margin-bottom: 45px !important;
                list-style: none !important;
            }

            .slicewp-nav-tab {
                margin: 0 !important;
            }

            .slicewp-nav-tab a {
                display: flex !important;
                align-items: center !important;
                gap: 8px !important;
                padding: 10px 20px !important;
                border-radius: 30px !important;
                color: #555555 !important;
                font-weight: 600 !important;
                font-size: 13px !important;
                letter-spacing: 0.5px !important;
                text-transform: uppercase !important;
                text-decoration: none !important;
                border: 1px solid transparent !important;
                background: transparent !important;
                transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1) !important;
            }

            .slicewp-nav-tab a svg {
                width: 16px !important;
                height: 16px !important;
                stroke: #666666 !important;
                stroke-width: 2px !important;
                transition: all 0.3s ease !important;
            }

            .slicewp-nav-tab:hover a {
                color: #c5a059 !important;
                background: #fdfcf9 !important;
                border-color: #f0e9db !important;
            }

            .slicewp-nav-tab:hover a svg {
                stroke: #c5a059 !important;
            }

            .slicewp-nav-tab.slicewp-active a {
                color: #ffffff !important;
                background: #c5a059 !important;
                border-color: #c5a059 !important;
                box-shadow: 0 4px 12px rgba(197, 160, 89, 0.3) !important;
            }

            .slicewp-nav-tab.slicewp-active a svg {
                stroke: #ffffff !important;
            }

            /* Cards & KPI blocks */
            .slicewp-card {
                background: #ffffff !important;
                border: 1px solid #eae5d9 !important;
                border-radius: 16px !important;
                box-shadow: 0 10px 30px rgba(197, 160, 89, 0.03), 0 1px 3px rgba(0, 0, 0, 0.02) !important;
                padding: 30px !important;
                margin-bottom: 30px !important;
                transition: transform 0.3s ease, box-shadow 0.3s ease !important;
            }

            .slicewp-card:hover {
                transform: translateY(-2px) !important;
                box-shadow: 0 15px 35px rgba(197, 160, 89, 0.06), 0 2px 5px rgba(0, 0, 0, 0.02) !important;
            }

            .slicewp-card-title {
                font-size: 11px !important;
                font-weight: 700 !important;
                text-transform: uppercase !important;
                letter-spacing: 1.5px !important;
                color: #8c857b !important;
                margin-bottom: 12px !important;
            }

            .slicewp-kpi-value {
                font-size: 32px !important;
                font-weight: 700 !important;
                color: #1a1a1a !important;
                margin: 0 0 15px 0 !important;
                display: flex !important;
                align-items: baseline !important;
                gap: 10px !important;
                line-height: 1 !important;
            }

            /* Percentage trend change indicators */
            .slicewp-kpi-direction {
                display: inline-flex !important;
                align-items: center !important;
                gap: 3px !important;
                font-size: 12px !important;
                font-weight: 700 !important;
                padding: 4px 8px !important;
                border-radius: 6px !important;
                vertical-align: middle !important;
            }

            .slicewp-kpi-direction:not(.slicewp-positive):not(.slicewp-negative) {
                display: none !important;
            }

            .slicewp-kpi-direction.slicewp-positive {
                background: #eefdf4 !important;
                color: #16a34a !important;
            }

            .slicewp-kpi-direction.slicewp-positive svg {
                stroke: #16a34a !important;
                width: 12px !important;
                height: 12px !important;
            }

            .slicewp-kpi-direction.slicewp-negative {
                background: #fdf2f2 !important;
                color: #dc2626 !important;
            }

            .slicewp-kpi-direction.slicewp-negative svg {
                stroke: #dc2626 !important;
                width: 12px !important;
                height: 12px !important;
            }

            .slicewp-card-footer {
                border-top: 1px solid #f5f2eb !important;
                padding-top: 15px !important;
                margin-top: 15px !important;
            }

            .slicewp-card-footer a {
                color: #c5a059 !important;
                font-weight: 600 !important;
                font-size: 13px !important;
                text-decoration: none !important;
                display: inline-flex !important;
                align-items: center !important;
                gap: 4px !important;
                transition: all 0.2s ease !important;
            }

            .slicewp-card-footer a::after {
                content: "→" !important;
                font-size: 14px !important;
                transition: transform 0.2s ease !important;
            }

            .slicewp-card-footer a:hover {
                color: #9c7b41 !important;
                text-decoration: none !important;
            }

            .slicewp-card-footer a:hover::after {
                transform: translateX(4px) !important;
            }

            .slicewp-section-heading {
                font-size: 20px !important;
                font-weight: 700 !important;
                letter-spacing: 1px !important;
                text-transform: uppercase !important;
                color: #1a1a1a !important;
                margin: 45px 0 20px 0 !important;
                border-bottom: 2px solid #eae5d9 !important;
                padding-bottom: 8px !important;
            }

            /* Dashboard filter controls & Date Picker */
            .slicewp-affiliate-dashboard-filters {
                margin-bottom: 30px !important;
            }

            .slicewp-affiliate-dashboard-filters form {
                display: flex !important;
                align-items: center !important;
                gap: 12px !important;
                flex-wrap: wrap !important;
                position: relative !important;
            }

            .slicewp-date-picker-wrapper {
                position: relative !important;
                display: inline-flex !important;
                align-items: center !important;
                margin: 0 !important;
                padding: 0 !important;
                vertical-align: middle !important;
                width: auto !important;
                height: 42px !important;
            }

            .slicewp-date-picker-wrapper .slicewp-date-picker-input {
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 8px !important;
                padding: 0 20px !important;
                height: 42px !important;
                box-sizing: border-box !important;
                border: 1px solid #eae5d9 !important;
                border-radius: 30px !important;
                background: #ffffff !important;
                font-size: 13px !important;
                font-weight: 600 !important;
                color: #444444 !important;
                cursor: pointer !important;
                transition: all 0.3s ease !important;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02) !important;
                margin: 0 !important;
                vertical-align: middle !important;
                line-height: normal !important;
                position: relative !important;
                top: 0 !important;
                left: 0 !important;
                transform: none !important;
            }

            .slicewp-date-picker-wrapper .slicewp-date-picker-input:hover {
                border-color: #c5a059 !important;
                background: #fdfcf9 !important;
            }

            slicewp-date-picker-wrapper .slicewp-date-picker-input svg {
                width: 14px !important;
                height: 14px !important;
                fill: #8c857b !important;
                margin: 0 !important;
            }

            .slicewp-date-picker-wrapper .slicewp-date-picker-input .slicewp-date-picker-input-date-range {
                font-weight: 700 !important;
                text-transform: uppercase !important;
                letter-spacing: 0.5px !important;
                color: #444444 !important;
                padding: 0 !important;
            }

            .slicewp-date-picker-wrapper .slicewp-date-picker-input .slicewp-date-picker-input-dates {
                font-size: 11px !important;
                color: #8c857b !important;
                margin-left: 5px !important;
                padding: 0 !important;
                border-left: none !important;
            }

            .slicewp-affiliate-dashboard-filters form button.slicewp-button-primary {
                margin: 0 !important;
                padding: 0 24px !important;
                width: auto !important;
                height: 42px !important;
                box-sizing: border-box !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                vertical-align: middle !important;
                line-height: normal !important;
                position: relative !important;
                top: auto !important;
                bottom: auto !important;
                left: auto !important;
                right: auto !important;
                transform: none !important;
                float: none !important;
                /* Đồng bộ màu sắc với capsule ngày giờ */
                background: #c5a059 !important;
                background-image: none !important;
                border: 1.5px solid #c5a059 !important;
                border-radius: 30px !important;
                color: #ffffff !important;
                font-size: 13px !important;
                font-weight: 700 !important;
                letter-spacing: 0.8px !important;
                text-transform: uppercase !important;
                cursor: pointer !important;
                box-shadow: 0 2px 8px rgba(197, 160, 89, 0.25) !important;
                transition: all 0.25s ease !important;
            }

            .slicewp-affiliate-dashboard-filters form button.slicewp-button-primary:hover {
                background: #b8903f !important;
                border-color: #b8903f !important;
                box-shadow: 0 4px 14px rgba(197, 160, 89, 0.40) !important;
                transform: translateY(-1px) !important;
            }

            .slicewp-affiliate-dashboard-filters form button.slicewp-button-primary:active {
                background: #a07a30 !important;
                border-color: #a07a30 !important;
                transform: translateY(0px) !important;
                box-shadow: 0 1px 4px rgba(197, 160, 89, 0.25) !important;
            }

            .slicewp-affiliate-dashboard-filters .slicewp-field-wrapper {
                margin: 0 !important;
            }

            .slicewp-affiliate-dashboard-filters input[type="text"] {
                padding: 10px 16px !important;
                border: 1px solid #eae5d9 !important;
                border-radius: 30px !important;
                background: #ffffff !important;
                font-size: 13px !important;
                font-weight: 600 !important;
                color: #444444 !important;
                outline: none !important;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02) !important;
                min-width: 250px !important;
                transition: all 0.3s ease !important;
            }

            .slicewp-affiliate-dashboard-filters input[type="text"]:focus {
                border-color: #c5a059 !important;
                box-shadow: 0 0 0 3px rgba(197, 160, 89, 0.15) !important;
            }

            /* Nút ÁP DỤNG trong bộ lọc bảng (tìm kiếm) - đồng bộ với capsule ngày giờ */
            .slicewp-list-table-filters button[type="submit"],
            .slicewp-list-table-filters .slicewp-button-primary {
                margin: 0 !important;
                padding: 0 24px !important;
                height: 42px !important;
                box-sizing: border-box !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                vertical-align: middle !important;
                line-height: normal !important;
                position: relative !important;
                top: auto !important;
                bottom: auto !important;
                left: auto !important;
                right: auto !important;
                transform: none !important;
                float: none !important;
                background: #c5a059 !important;
                background-image: none !important;
                border: 1.5px solid #c5a059 !important;
                border-radius: 30px !important;
                color: #ffffff !important;
                font-size: 13px !important;
                font-weight: 700 !important;
                letter-spacing: 0.8px !important;
                text-transform: uppercase !important;
                cursor: pointer !important;
                box-shadow: 0 2px 8px rgba(197, 160, 89, 0.25) !important;
                transition: all 0.25s ease !important;
                width: auto !important;
            }

            .slicewp-list-table-filters button[type="submit"]:hover,
            .slicewp-list-table-filters .slicewp-button-primary:hover {
                background: #b8903f !important;
                border-color: #b8903f !important;
                box-shadow: 0 4px 14px rgba(197, 160, 89, 0.40) !important;
                transform: translateY(-1px) !important;
            }

            .slicewp-list-table-filters button[type="submit"]:active,
            .slicewp-list-table-filters .slicewp-button-primary:active {
                background: #a07a30 !important;
                border-color: #a07a30 !important;
                transform: translateY(0px) !important;
                box-shadow: 0 1px 4px rgba(197, 160, 89, 0.25) !important;
            }

            /* Chart Styling */
            .slicewp-chart-before {
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
                margin-bottom: 20px !important;
            }

            .slicewp-chart-legend {
                font-size: 12px !important;
                font-weight: 600 !important;
            }

            select.slicewp-chart-time-unit-selector {
                padding: 8px 30px 8px 16px !important;
                border: 1px solid #eae5d9 !important;
                border-radius: 30px !important;
                font-size: 12px !important;
                font-weight: 600 !important;
                color: #444444 !important;
                background-color: #ffffff !important;
                background-image: url("data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 fill=%22none%22 viewBox=%220 0 24 24%22 stroke=%22%23888888%22%3E%3Cpath stroke-linecap=%22round%22 stroke-linejoin=%22round%22 stroke-width=%222%22 d=%22M19 9l-7 7-7-7%22/%3E%3C/svg%3E") !important;
                background-repeat: no-repeat !important;
                background-position: right 12px center !important;
                background-size: 12px !important;
                appearance: none !important;
                cursor: pointer !important;
                outline: none !important;
                transition: all 0.3s ease !important;
                width: auto !important;
            }

            select.slicewp-chart-time-unit-selector:focus {
                border-color: #c5a059 !important;
            }

            /* Tables & Pagination */
            .slicewp-list-table {
                width: 100% !important;
                border-collapse: separate !important;
                border-spacing: 0 !important;
                margin: 20px 0 !important;
                border-radius: 12px !important;
                overflow: hidden !important;
                border: 1px solid #eae5d9 !important;
                background: #ffffff !important;
                box-shadow: 0 4px 20px rgba(197, 160, 89, 0.02) !important;
            }

            .slicewp-list-table thead th {
                background: #faf8f5 !important;
                color: #5a5449 !important;
                font-size: 12px !important;
                font-weight: 700 !important;
                text-transform: uppercase !important;
                letter-spacing: 1px !important;
                padding: 16px 20px !important;
                border-bottom: 1.5px solid #eae5d9 !important;
                text-align: left !important;
            }

            .slicewp-list-table tbody td {
                padding: 16px 20px !important;
                font-size: 14px !important;
                color: #444444 !important;
                border-bottom: 1px solid #f4eff0 !important;
                font-weight: 500 !important;
            }

            .slicewp-list-table tbody tr:last-child td {
                border-bottom: none !important;
            }

            .slicewp-list-table tbody tr:nth-child(even) {
                background: #fdfcfb !important;
            }

            .slicewp-list-table tbody tr:hover {
                background: #fcfaf5 !important;
            }

            .slicewp-toggle-item-details {
                color: #c5a059 !important;
                font-weight: 600 !important;
                text-decoration: none !important;
                display: inline-flex !important;
                align-items: center !important;
                gap: 4px !important;
            }

            .slicewp-toggle-item-details svg {
                width: 12px !important;
                height: 12px !important;
                stroke: #c5a059 !important;
            }

            .slicewp-list-table-after {
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
                flex-wrap: wrap !important;
                gap: 20px !important;
                margin-top: 25px !important;
            }

            .slicewp-list-table-pagination {
                display: flex !important;
                align-items: center !important;
                gap: 15px !important;
                font-size: 13px !important;
                color: #666666 !important;
                font-weight: 500 !important;
            }

            .slicewp-pagination-links {
                display: flex !important;
                align-items: center !important;
                gap: 5px !important;
            }

            .slicewp-pagination-links .slicewp-pagination-link,
            .slicewp-pagination-links a.slicewp-pagination-link {
                width: 32px !important;
                height: 32px !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                border-radius: 50% !important;
                text-decoration: none !important;
                font-weight: 700 !important;
                font-size: 13px !important;
                color: #555555 !important;
                border: 1px solid #eae5d9 !important;
                background: #ffffff !important;
                transition: all 0.2s ease !important;
            }

            .slicewp-pagination-links a.slicewp-pagination-link:hover {
                color: #c5a059 !important;
                border-color: #c5a059 !important;
                background: #fdfbf7 !important;
            }

            .slicewp-pagination-links span.slicewp-pagination-link {
                opacity: 0.4 !important;
                cursor: not-allowed !important;
            }

            .slicewp-pagination-links svg {
                width: 14px !important;
                height: 14px !important;
                stroke: currentColor !important;
                stroke-width: 2px !important;
            }

            .slicewp-list-table-per-page-selector select {
                padding: 6px 30px 6px 12px !important;
                border: 1px solid #eae5d9 !important;
                border-radius: 30px !important;
                font-size: 12px !important;
                font-weight: 600 !important;
                background-color: #ffffff !important;
                background-image: url("data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 fill=%22none%22 viewBox=%220 0 24 24%22 stroke=%22%23888888%22%3E%3Cpath stroke-linecap=%22round%22 stroke-linejoin=%22round%22 stroke-width=%222%22 d=%22M19 9l-7 7-7-7%22/%3E%3C/svg%3E") !important;
                background-repeat: no-repeat !important;
                background-position: right 10px center !important;
                background-size: 10px !important;
                appearance: none !important;
                cursor: pointer !important;
                outline: none !important;
                margin-right: 8px !important;
                width: auto !important;
            }

            /* Forms & Fields (Login, Register, Lost & Reset Password) */
            #slicewp-affiliate-register-form,
            #slicewp-affiliate-login-form,
            #slicewp-affiliate-lost-password-form,
            #slicewp-affiliate-reset-password-form {
                max-width: 500px !important;
                margin: 40px auto !important;
                background: #ffffff !important;
                padding: 40px !important;
                border-radius: 16px !important;
                box-shadow: 0 15px 40px rgba(197, 160, 89, 0.06), 0 1px 3px rgba(0, 0, 0, 0.02) !important;
                border: 1px solid #eae5d9 !important;
                box-sizing: border-box !important;
            }

            #slicewp-affiliate-register-form p,
            #slicewp-affiliate-login-form p,
            #slicewp-affiliate-lost-password-form p,
            #slicewp-affiliate-reset-password-form p {
                font-size: 14px !important;
                line-height: 1.6 !important;
                color: #666666 !important;
                margin-bottom: 25px !important;
            }

            .slicewp-field-wrapper {
                margin-bottom: 24px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }

            .slicewp-field-label-wrapper label {
                font-size: 12px !important;
                font-weight: 700 !important;
                text-transform: uppercase !important;
                letter-spacing: 1px !important;
                color: #4a443c !important;
                margin-bottom: 8px !important;
                display: inline-block !important;
            }

            .slicewp-field-required-marker {
                color: #c5a059 !important;
                font-weight: 700 !important;
            }

            .slicewp-field-wrapper input[type="text"],
            .slicewp-field-wrapper input[type="email"],
            .slicewp-field-wrapper input[type="password"],
            .slicewp-field-wrapper input[type="url"],
            .slicewp-field-wrapper textarea {
                width: 100% !important;
                padding: 12px 18px !important;
                border: 1px solid #eae5d9 !important;
                border-radius: 8px !important;
                font-size: 14px !important;
                font-weight: 500 !important;
                color: #333333 !important;
                background-color: #faf9f6 !important;
                box-sizing: border-box !important;
                transition: all 0.3s ease !important;
                outline: none !important;
            }

            .slicewp-field-wrapper input:focus,
            .slicewp-field-wrapper textarea:focus {
                border-color: #c5a059 !important;
                background-color: #ffffff !important;
                box-shadow: 0 0 0 4px rgba(197, 160, 89, 0.12) !important;
            }

            .slicewp-field-input-password {
                position: relative !important;
                width: 100% !important;
            }

            .slicewp-field-input-password input {
                padding-right: 45px !important;
            }

            .slicewp-show-hide-password {
                position: absolute !important;
                right: 15px !important;
                top: 50% !important;
                transform: translateY(-50%) !important;
                color: #888888 !important;
                display: flex !important;
                align-items: center !important;
            }

            .slicewp-show-hide-password svg {
                width: 18px !important;
                height: 18px !important;
                fill: none !important;
                stroke: currentColor !important;
                stroke-width: 2px !important;
            }

            /* Buttons (Primary and Secondary) */
            .slicewp-form .slicewp-button-primary,
            #slicewp-affiliate-login-form button[type="submit"],
            #slicewp-affiliate-register-form button[type="submit"],
            #slicewp-affiliate-lost-password-form button[type="submit"],
            #slicewp-affiliate-reset-password-form button[type="submit"] {
                width: 100% !important;
                margin-top: 20px !important;
            }

            .slicewp-button-primary {
                width: auto !important;
                background: #111111 !important;
                color: #ffffff !important;
                border: none !important;
                padding: 14px 28px !important;
                font-size: 13px !important;
                font-weight: 700 !important;
                letter-spacing: 1.5px !important;
                text-transform: uppercase !important;
                border-radius: 30px !important;
                cursor: pointer !important;
                transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1) !important;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1) !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 8px !important;
                margin: 0 !important;
            }

            .slicewp-generate-affiliate-link,
            .slicewp-download-creative-image {
                width: auto !important;
                background: #111111 !important;
                color: #ffffff !important;
                border: none !important;
                padding: 14px 28px !important;
                font-size: 13px !important;
                font-weight: 700 !important;
                letter-spacing: 1.5px !important;
                text-transform: uppercase !important;
                border-radius: 30px !important;
                cursor: pointer !important;
                transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1) !important;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1) !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 8px !important;
                margin-top: 15px !important;
            }

            .slicewp-button-primary:hover,
            .slicewp-generate-affiliate-link:hover,
            .slicewp-download-creative-image:hover {
                background: #c5a059 !important;
                color: #ffffff !important;
                transform: translateY(-2px) !important;
                box-shadow: 0 8px 20px rgba(197, 160, 89, 0.3) !important;
            }

            .slicewp-button-secondary-register {
                display: flex !important;
                width: 100% !important;
                align-items: center !important;
                justify-content: center !important;
                background: #ffffff !important;
                color: #111111 !important;
                border: 1px solid #111111 !important;
                padding: 13px 20px !important;
                font-size: 12px !important;
                font-weight: 700 !important;
                letter-spacing: 1px !important;
                text-transform: uppercase !important;
                border-radius: 30px !important;
                text-decoration: none !important;
                transition: all 0.3s ease !important;
                box-sizing: border-box !important;
            }

            .slicewp-button-secondary-register:hover {
                background: #fdfbf7 !important;
                border-color: #c5a059 !important;
                color: #c5a059 !important;
                transform: translateY(-1px) !important;
            }

            .slicewp-lost-password {
                text-align: center !important;
                margin-top: 20px !important;
                margin-bottom: 10px !important;
                width: 100% !important;
            }

            .slicewp-lost-password a {
                color: #8c857b !important;
                font-size: 13px !important;
                font-weight: 600 !important;
                text-decoration: none !important;
                letter-spacing: 0.5px !important;
                transition: all 0.3s ease !important;
                display: inline-block !important;
            }

            .slicewp-lost-password a:hover {
                color: #c5a059 !important;
                text-decoration: none !important;
            }

            .slicewp-or-divider {
                width: 100% !important;
                text-align: center !important;
                margin: 30px 0 20px 0 !important;
                position: relative !important;
                clear: both !important;
            }

            .slicewp-or-divider::before {
                content: "" !important;
                position: absolute !important;
                top: 50% !important;
                left: 0 !important;
                width: 100% !important;
                height: 1px !important;
                background: #eae5d9 !important;
                z-index: 1 !important;
            }

            .slicewp-or-divider span {
                position: relative !important;
                z-index: 2 !important;
                background: #ffffff !important;
                padding: 0 15px !important;
                color: #8c857b !important;
                font-size: 11px !important;
                font-weight: 700 !important;
                text-transform: uppercase !important;
                letter-spacing: 1px !important;
            }

            /* Link generator & Copy actions */
            #slicewp-affiliate-link,
            #slicewp-affiliate-custom-link-input,
            #slicewp-affiliate-custom-link-output {
                margin-bottom: 12px !important;
                font-weight: 600 !important;
                letter-spacing: 0.5px !important;
            }

            .slicewp-field-description p {
                font-size: 13px !important;
                line-height: 1.5 !important;
                color: #777777 !important;
                margin: 5px 0 15px 0 !important;
            }

            .slicewp-section-general-affiliate-link .slicewp-field-wrapper,
            .slicewp-section-affiliate-link-generator .slicewp-affiliate-custom-link-input,
            .slicewp-section-affiliate-link-generator .slicewp-affiliate-custom-link-output {
                margin: 0 !important;
            }

            .slicewp-input-copy {
                width: auto !important;
                margin-top: 10px !important;
                margin-right: 10px !important;
            }

            .slicewp-button-view-qr-code {
                margin-top: 10px !important;
            }

            /* Creatives grid & overlays */
            .slicewp-grid-cols-4 {
                display: grid !important;
                grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)) !important;
                gap: 25px !important;
            }

            .slicewp-card-creative {
                display: flex !important;
                flex-direction: column !important;
                justify-content: space-between !important;
                padding: 20px !important;
            }

            .slicewp-card-creative img {
                max-width: 100% !important;
                height: auto !important;
                border-radius: 8px !important;
                border: 1px solid #eae5d9 !important;
                margin: 0 auto !important;
            }
			.slicewp-creative-type-image .slicewp-card-inner,
			.slicewp-creative-type-image .slicewp-card-footer{
				padding: 0px !important;
				max-height: none !important;
				background: none !important;
			}
            .slicewp-card-creative-actions {
                margin-top: 15px !important;
                padding-top: 12px !important;
            }

            .slicewp-card-creative-actions div {
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
            }

            .slicewp-card-creative-actions a {
                font-size: 12px !important;
                font-weight: 700 !important;
                text-transform: uppercase !important;
                letter-spacing: 0.5px !important;
                color: #c5a059 !important;
                text-decoration: none !important;
                display: inline-flex !important;
                align-items: center !important;
                gap: 4px !important;
                transition: color 0.2s ease !important;
            }

            .slicewp-card-creative-actions a:hover {
                color: #9c7b41 !important;
            }

            .slicewp-card-creative-actions svg {
                width: 14px !important;
                height: 14px !important;
                stroke: currentColor !important;
            }

            .slicewp-global-overlay {
                background: rgba(17, 17, 17, 0.6) !important;
                backdrop-filter: blur(5px) !important;
            }

            .slicewp-global-overlay-inner {
                background: #ffffff !important;
                border-radius: 16px !important;
                box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15) !important;
                border: 1px solid #eae5d9 !important;
                max-width: 600px !important;
                padding: 40px !important;
            }

            .slicewp-global-overlay-close {
                background: #faf9f6 !important;
                color: #333333 !important;
                width: 32px !important;
                height: 32px !important;
                border-radius: 50% !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                transition: all 0.2s ease !important;
                box-shadow: 0 2px 5px rgba(0,0,0,0.05) !important;
            }

            .slicewp-global-overlay-close:hover {
                background: #c5a059 !important;
                color: #ffffff !important;
            }

            .slicewp-creative-affiliate-textarea {
                width: 100% !important;
                min-height: 100px !important;
                padding: 12px !important;
                border: 1.5px solid #eae5d9 !important;
                border-radius: 8px !important;
                background: #faf9f6 !important;
                font-family: monospace !important;
                font-size: 13px !important;
                color: #444444 !important;
                margin-bottom: 20px !important;
            }

            /* Notices / alerts */
            .slicewp-user-notice {
                padding: 15px 20px !important;
                border-radius: 8px !important;
                font-size: 14px !important;
                font-weight: 600 !important;
                margin-bottom: 25px !important;
                border-left: 4px solid transparent !important;
            }

            .slicewp-user-notice.slicewp-error,
            .slicewp-user-notice.error,
            .slicewp-user-notice.warning {
                background: #fdf2f2 !important;
                color: #dc2626 !important;
                border-left-color: #dc2626 !important;
            }

            .slicewp-user-notice.updated,
            .slicewp-user-notice.success {
                background: #eefdf4 !important;
                color: #16a34a !important;
                border-left-color: #16a34a !important;
            }

            /* Responsive design tweaks */
            @media (max-width: 768px) {
                #content.site-main {
                    padding: 0 15px !important;
                    margin-top: 40px !important;
                }
                #slicewp-affiliate-login-form,
                #slicewp-affiliate-register-form,
                #slicewp-affiliate-lost-password-form,
                #slicewp-affiliate-reset-password-form {
                    padding: 25px 20px !important;
                }
                .slicewp-nav-tab-wrapper {
                    justify-content: flex-start !important;
                    overflow-x: auto !important;
                    white-space: nowrap !important;
                    padding-bottom: 10px !important;
                }
            }

            /* 3-column bank details fields grid */
            .bank-info-fields-grid {
                display: grid !important;
                grid-template-columns: repeat(3, 1fr) !important;
                gap: 15px !important;
                margin-top: 15px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }

            @media (max-width: 768px) {
                .bank-info-fields-grid {
                    grid-template-columns: 1fr !important;
                    gap: 12px !important;
                }
            }

            .bank-info-field {
                display: flex !important;
                flex-direction: column !important;
            }

            .bank-info-field label {
                font-size: 11px !important;
                font-weight: 700 !important;
                text-transform: uppercase !important;
                letter-spacing: 1px !important;
                color: #8c857b !important;
                margin-bottom: 6px !important;
                text-align: left !important;
            }

            .bank-info-field input {
                width: 100% !important;
                padding: 12px 18px !important;
                border: 1px solid #eae5d9 !important;
                border-radius: 8px !important;
                font-size: 14px !important;
                font-weight: 500 !important;
                color: #333333 !important;
                background-color: #faf9f6 !important;
                box-sizing: border-box !important;
                transition: all 0.3s ease !important;
                outline: none !important;
            }

            .bank-info-field input:focus {
                border-color: #c5a059 !important;
                background-color: #ffffff !important;
                box-shadow: 0 0 0 4px rgba(197, 160, 89, 0.12) !important;
            }
        ';

        wp_add_inline_style('slicewp-style', $custom_css);
    }
}

// Bơm nút Đăng ký vào bên trong Form Login
add_action('wp_footer', 'force_inject_register_button_slicewp');
function force_inject_register_button_slicewp() {
    ?>
    <script type="text/javascript">
        (function() {
            function injectBtn() {
                var loginForm = document.querySelector('#slicewp-affiliate-login-form');
                if (loginForm && !document.querySelector('.slicewp-button-secondary-register')) {
                    var htmlToAdd = '<div class="slicewp-register-extra-wrapper">' +
                                        '<div class="slicewp-or-divider"><span>HOẶC</span></div>' +
                                        '<a href="/affiliate-registration/" class="slicewp-button-secondary-register">ĐĂNG KÝ TÀI KHOẢN CTV MỚI</a>' +
                                    '</div>';
                    loginForm.insertAdjacentHTML('beforeend', htmlToAdd);
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', injectBtn);
            } else {
                injectBtn();
            }
        })();
    </script>
    <?php
}
									
									
									
// Tắt thông báo và ngăn cập nhật cho riêng SliceWP
add_filter( 'site_transient_update_plugins', 'disable_slicewp_updates' );
function disable_slicewp_updates( $value ) {
    if ( isset( $value->response['slicewp/index.php'] ) ) {
        unset( $value->response['slicewp/index.php'] );
    }
    return $value;
}
// 1. Việt hóa toàn bộ các chuỗi văn bản của SliceWP ở Frontend
add_filter( 'gettext', function( $translated_text, $text, $domain ) {
    if ( $domain !== 'slicewp' ) {
        return $translated_text;
    }

    static $translations = null;
    if ( $translations === null ) {
        $translations = array(
            // Tabs Điều hướng
            'Dashboard'               => 'Tổng quan',
            'Affiliate Links'         => 'Đường dẫn liên kết',
            'Commissions'             => 'Hoa hồng',
            'Visits'                  => 'Lượt click',
            'Creatives'               => 'Banner & Tư liệu',
            'Payouts'                 => 'Lịch sử thanh toán',
            'Settings'                => 'Cài đặt',
            'Logout'                  => 'Đăng xuất',

            // Tổng quan & Tiêu đề
            'Affiliate Account'       => 'Tài khoản CTV',
            'Affiliate Area'          => 'Trang Cộng tác viên',

            // Trang Dashboard (Tổng quan)
            'Conversion Rate'         => 'Tỉ lệ chuyển đổi',
            'Paid Earnings'           => 'Thu nhập đã duyệt',
            'Unpaid Earnings'         => 'Thu nhập chờ duyệt',
            'Paid Commissions'        => 'Hoa hồng đã duyệt',
            'Unpaid Commissions'      => 'Hoa hồng chờ duyệt',
            'Refunded Commissions'    => 'Hoa hồng bị hủy',
            'Earnings'                => 'Doanh thu',
            'Commissions details'     => 'Chi tiết hoa hồng',
            'Apply'                   => 'Áp dụng',
            'All time'                => 'Tất cả thời gian',
            'Today'                   => 'Hôm nay',
            'Yesterday'               => 'Hôm qua',
            'Past 7 days'             => '7 ngày qua',
            'Past 30 days'            => '30 ngày qua',
            'This month'              => 'Tháng này',
            'Last month'              => 'Tháng trước',
            'Custom'                  => 'Tự chọn',
            'Date'                    => 'Ngày',
            'Amount'                  => 'Số tiền',
            'Status'                  => 'Trạng thái',
            'Active'                  => 'Đang hoạt động',
            'Inactive'                => 'Ngưng hoạt động',
            'No data found.'          => 'Chưa có dữ liệu hiển thị.',
            'Program details'         => 'Chi tiết chương trình',
            'Commission Rate'         => 'Tỉ lệ hoa hồng',
            'Commission Rates'        => 'Tỉ lệ hoa hồng',
            'Cookie Duration'         => 'Thời hạn Cookie',
            'Sale'                    => 'Bán hàng',
            '%s rate: %s'             => 'Tỉ lệ %s: %s',
            '%s days'                 => '%s ngày',

            // Trang Affiliate Links (Đường dẫn giới thiệu)
            'Your Affiliate Link'     => 'Đường dẫn giới thiệu của bạn',
            'This is your referral URL. Share it with your audience to earn commissions.' => 'Đây là link tiếp thị chính thức của bạn. Hãy chia sẻ đường dẫn này để nhận hoa hồng giới thiệu.',
            'Copy'                    => 'Sao chép',
            'Copied!'                 => 'Đã sao chép!',
            'View QR Code'            => 'Xem mã QR',
            'Download QR code'        => 'Tải xuống mã QR',
            'QR code for link:'       => 'Mã QR dành cho liên kết:',
            'Generate Affiliate Link' => 'Tạo đường dẫn tiếp thị sản phẩm',
            'Add any URL from this website in the field below to generate a referral link.' => 'Bạn có thể copy bất kỳ link sản phẩm/danh mục nào từ website này dán vào đây để tạo link tiếp thị của riêng bạn.',
            'Paste the link here'     => 'Dán link trang web hoặc link sản phẩm cần chia sẻ vào đây...',
            'Generate'                => 'Tạo liên kết',

            // Banner & tư liệu
            "There aren't any creatives available." => 'Hiện chưa có banner hoặc tư liệu quảng cáo nào.',

            // Các trạng thái & Bảng biểu
            'Paid'                    => 'Đã thanh toán',
            'Unpaid'                  => 'Chờ đối soát',
            'Pending'                 => 'Đang chờ xử lý',
            'Rejected'                => 'Từ chối',
            'Visit'                   => 'Lượt click',
            'Landing URL'             => 'Trang đích',
            'Referrer URL'            => 'Nguồn giới thiệu',
            'Referral URL'            => 'Đường dẫn giới thiệu',
            'Payout'                  => 'Lịch thanh toán',
            'Payout Details'          => 'Chi tiết thanh toán',
            'Description'             => 'Mô tả',
            'The following commissions have been included in this payout.' => 'Các khoản hoa hồng sau đây đã được thanh toán trong kỳ này.',
            'Reference'               => 'Mã tham chiếu',
            'Type'                    => 'Loại',
            'Details'                 => 'Chi tiết',
            'No results found.'       => 'Chưa có kết quả nào.',
            'You have no visits.'     => 'Bạn chưa có lượt click nào.',
            'You have no payouts.'    => 'Bạn chưa có khoản thanh toán nào.',
            'You have no commissions.' => 'Bạn chưa có hoa hồng nào.',
            '1 result'                => '1 kết quả',
            '%d results'              => '%d kết quả',
            '1 commission'            => '1 hoa hồng',
            '%d commissions'          => '%d hoa hồng',
            'results per page'        => 'kết quả mỗi trang',
            'Showing %s-%s of %s results' => 'Hiển thị %s–%s trong tổng số %s kết quả',
            'First page'              => 'Trang đầu',
            'Previous page'           => 'Trang trước',
            'Next page'               => 'Trang sau',
            'Last page'               => 'Trang cuối',

            // Link giới thiệu đã tạo
            'Generated Referral Link' => 'Đường dẫn giới thiệu đã tạo',
            'Share the affiliate referral link below to earn commissions.' => 'Chia sẻ đường dẫn giới thiệu bên dưới để nhận hoa hồng.',
            'Please provide a link!'  => 'Vui lòng nhập đường dẫn!',
            'The provided link is not valid!' => 'Đường dẫn nhập vào không hợp lệ!',

            // Trang Settings (Cài đặt)
            'Account Details'         => 'Thông tin tài khoản',
            'Payment Email'           => 'Thông tin tài khoản Ngân hàng',
            'Payment Email *'         => 'Thông tin tài khoản Ngân hàng *',
            'Website'                 => 'Số điện thoại',
            'Website *'               => 'Số điện thoại *',
            'Save Settings'           => 'Lưu thay đổi',
            'Settings saved.'         => 'Cài đặt đã được lưu thành công.',
            'First Name'              => 'Tên',
            'Last Name'               => 'Họ',
            'Password'                => 'Mật khẩu',
            'New Password'            => 'Mật khẩu mới',
            'Confirm New Password'    => 'Xác nhận mật khẩu mới',
            'Password Confirmation'   => 'Xác nhận mật khẩu',
            'Save'                    => 'Lưu thay đổi',
            'SAVE'                    => 'LƯU THAY ĐỔI',

            // Trang Đăng ký & Đăng nhập
            'Register'                => 'Đăng ký CTV',
            'Login'                   => 'Đăng nhập',
            'Username'                => 'Tên đăng nhập',
            'Email'                   => 'Địa chỉ Email',
            'Remember Me'             => 'Ghi nhớ đăng nhập',
            'Lost your password?'     => 'Bạn quên mật khẩu?',
            'Log In'                  => 'Đăng nhập',
            'Register a new affiliate account' => 'Đăng ký tài khoản CTV mới',
            'Already have an account?' => 'Bạn đã có tài khoản?',
            'Reset Password'          => 'Đặt lại mật khẩu',
            'Get New Password'        => 'Lấy mật khẩu mới',
            'Agree to Our Terms and Conditions' => 'Tôi đồng ý với Điều khoản & Điều kiện hoạt động',
        );
    }

    $trimmed = trim( $text );
    if ( isset( $translations[$trimmed] ) ) {
        return $translations[$trimmed];
    }

    return $translated_text;
}, 20, 3 );

// 2. Bỏ qua kiểm tra dạng Email của SliceWP ở Backend
add_filter( 'slicewp_is_email', function( $is_email, $value ) {
    return true; // Ép SliceWP chấp nhận mọi chuỗi nhập vào
}, 999, 2 );

// 3. Đổi giao diện ô nhập sang 3 ô text riêng biệt (Bank name, Account bank, Name account) và tự động đồng bộ hóa
add_action( 'wp_footer', function() {
    if ( is_page( 'affiliate-account' ) || is_page( 144654 ) ) {
        ?>
        <script type="text/javascript">
            (function() {
                var checkExist = setInterval(function() {
                    var paymentInput = document.getElementById('slicewp-payment-email');
                    if (paymentInput) {
                        clearInterval(checkExist);
                        
                        // Parse values from combined format: "Bank - Account - Name"
                        var currentValue = paymentInput.value || '';
                        var parts = currentValue.split(' - ');
                        var bankName = parts[0] ? parts[0].trim() : '';
                        var bankAccount = parts[1] ? parts[1].trim() : '';
                        var bankOwner = parts[2] ? parts[2].trim() : '';
                        
                        // Hide original input and remove required to prevent browser form warnings
                        paymentInput.style.display = 'none';
                        paymentInput.removeAttribute('required');
                        
                        // Check if grid already exists to avoid double renders
                        if (!document.getElementById('bank-info-grid')) {
                            var isRegisterForm = document.getElementById('slicewp-affiliate-register-form') !== null;
                            var requiredAttr = isRegisterForm ? '' : 'required';
                            
                            var gridHtml = '<div id="bank-info-grid" class="bank-info-fields-grid">' +
                                '<div class="bank-info-field">' +
                                    '<label>Tên ngân hàng</label>' +
                                    '<input type="text" id="bank-name-input" placeholder="Ví dụ: MB" ' + requiredAttr + ' />' +
                                '</div>' +
                                '<div class="bank-info-field">' +
                                    '<label>Số tài khoản</label>' +
                                    '<input type="text" id="bank-account-input" placeholder="Ví dụ: 0986648481" ' + requiredAttr + ' />' +
                                '</div>' +
                                '<div class="bank-info-field">' +
                                    '<label>Tên chủ tài khoản</label>' +
                                    '<input type="text" id="bank-owner-input" placeholder="Ví dụ: LUU KHANG HUY" ' + requiredAttr + ' />' +
                                '</div>' +
                            '</div>';
                            
                            paymentInput.insertAdjacentHTML('afterend', gridHtml);
                            
                            var bankNameInput = document.getElementById('bank-name-input');
                            var bankAccountInput = document.getElementById('bank-account-input');
                            var bankOwnerInput = document.getElementById('bank-owner-input');
                            
                            // Pre-fill initial values
                            bankNameInput.value = bankName;
                            bankAccountInput.value = bankAccount;
                            bankOwnerInput.value = bankOwner;
                            
                            // Synchronize changes to hidden paymentInput field
                            function syncValues() {
                                var n = bankNameInput.value.trim();
                                var a = bankAccountInput.value.trim();
                                var o = bankOwnerInput.value.trim();
                                // Combine values using the ' - ' delimiter
                                paymentInput.value = (n || a || o) ? (n + ' - ' + a + ' - ' + o) : '';
                            }
                            
                            bankNameInput.addEventListener('input', syncValues);
                            bankAccountInput.addEventListener('input', syncValues);
                            bankOwnerInput.addEventListener('input', syncValues);
                        }
                    }
                }, 200);
            })();
        </script>
        <?php
    }
});

/**
 * Force override CSS cho nút ÁP DỤNG trong SliceWP — load sau tất cả (priority 9999)
 * Đảm bảo màu đồng bộ kể cả khi Elementor/Hello Theme override
 */
add_action('wp_head', 'slicewp_force_button_sync_css', 9999);
function slicewp_force_button_sync_css() {
    if ( ! ( is_page( array('affiliate-account', 'affiliate-registration') ) || is_page( array(144654, 144655) ) ) ) {
        return;
    }
    ?>
    <style id="slicewp-button-sync-override">
        /* ===== FORCE SYNC: Nút ÁP DỤNG - Bộ lọc ngày giờ ===== */
        body #slicewp-affiliate-account .slicewp-affiliate-dashboard-filters form button,
        body #slicewp-affiliate-account .slicewp-affiliate-dashboard-filters form button.slicewp-button-primary,
        body .slicewp-affiliate-dashboard-filters form button[type="submit"],
        body .slicewp-affiliate-dashboard-filters form .slicewp-button-primary {
            background: #c5a059 !important;
            background-image: none !important;
            background-color: #c5a059 !important;
            border: 1.5px solid #c5a059 !important;
            border-radius: 30px !important;
            color: #ffffff !important;
            font-size: 13px !important;
            font-weight: 700 !important;
            letter-spacing: 0.8px !important;
            text-transform: uppercase !important;
            height: 42px !important;
            padding: 0 24px !important;
            margin: 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-sizing: border-box !important;
            cursor: pointer !important;
            box-shadow: 0 2px 8px rgba(197, 160, 89, 0.25) !important;
            transition: all 0.25s ease !important;
            position: relative !important;
            top: auto !important; left: auto !important;
            right: auto !important; bottom: auto !important;
            transform: none !important;
            float: none !important;
            width: auto !important;
            line-height: normal !important;
        }

        /* ===== FORCE SYNC: Nút ÁP DỤNG - Bộ lọc tìm kiếm bảng ===== */
        body #slicewp-affiliate-account .slicewp-list-table-filters button,
        body #slicewp-affiliate-account .slicewp-list-table-filters button[type="submit"],
        body #slicewp-affiliate-account .slicewp-list-table-filters .slicewp-button-primary,
        body .slicewp-list-table-filters button[type="submit"],
        body .slicewp-list-table-filters .slicewp-button-primary {
            background: #c5a059 !important;
            background-image: none !important;
            background-color: #c5a059 !important;
            border: 1.5px solid #c5a059 !important;
            border-radius: 30px !important;
            color: #ffffff !important;
            font-size: 13px !important;
            font-weight: 700 !important;
            letter-spacing: 0.8px !important;
            text-transform: uppercase !important;
            height: 42px !important;
            padding: 0 24px !important;
            margin: 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-sizing: border-box !important;
            cursor: pointer !important;
            box-shadow: 0 2px 8px rgba(197, 160, 89, 0.25) !important;
            transition: all 0.25s ease !important;
            position: relative !important;
            top: auto !important; left: auto !important;
            right: auto !important; bottom: auto !important;
            transform: none !important;
            float: none !important;
            width: auto !important;
            line-height: normal !important;
        }

        /* Hover */
        body .slicewp-affiliate-dashboard-filters form button:hover,
        body .slicewp-affiliate-dashboard-filters form button.slicewp-button-primary:hover,
        body .slicewp-list-table-filters button[type="submit"]:hover,
        body .slicewp-list-table-filters .slicewp-button-primary:hover {
            background: #b8903f !important;
            background-color: #b8903f !important;
            border-color: #b8903f !important;
            box-shadow: 0 4px 14px rgba(197, 160, 89, 0.40) !important;
            transform: translateY(-1px) !important;
            color: #ffffff !important;
        }

        /* Active */
        body .slicewp-affiliate-dashboard-filters form button:active,
        body .slicewp-affiliate-dashboard-filters form button.slicewp-button-primary:active,
        body .slicewp-list-table-filters button[type="submit"]:active,
        body .slicewp-list-table-filters .slicewp-button-primary:active {
            background: #a07a30 !important;
            background-color: #a07a30 !important;
            border-color: #a07a30 !important;
            transform: translateY(0px) !important;
            box-shadow: 0 1px 4px rgba(197, 160, 89, 0.25) !important;
        }
    </style>
    <?php
}

// 4. Loại bỏ các trường Họ, Thông tin ngân hàng, Website và How will you promote us khỏi trang đăng ký
add_filter( 'slicewp_register_affiliate_fields', 'custom_slicewp_remove_registration_fields', 99 );
function custom_slicewp_remove_registration_fields( $fields ) {
    foreach ( $fields as &$field ) {
        if ( in_array( $field['name'], array( 'last_name', 'payment_email', 'website', 'promotional_methods' ) ) ) {
            if ( isset( $field['output_conditionals']['form'] ) ) {
                $field['output_conditionals']['form'] = array_diff( $field['output_conditionals']['form'], array( 'affiliate_registration' ) );
            }
        }
    }
    return $fields;
}

// 5. Tùy biến hoa hồng riêng cho từng Cộng tác viên (Affiliate) và Sản phẩm (Product)
add_filter( 'slicewp_calculate_commission_amount', 'custom_slicewp_calculate_affiliate_product_commission', 99, 3 );
function custom_slicewp_calculate_affiliate_product_commission( $commission_amount, $amount, $args ) {
    if ( empty( $args['affiliate_id'] ) || empty( $args['product_id'] ) ) {
        return $commission_amount;
    }

    $affiliate_id = intval( $args['affiliate_id'] );
    $product_id   = intval( $args['product_id'] );
    $quantity     = isset( $args['quantity'] ) ? intval( $args['quantity'] ) : 1;

    // Lấy User ID của Affiliate
    $affiliate = slicewp_get_affiliate( $affiliate_id );
    $user_id = $affiliate ? intval( $affiliate->get( 'user_id' ) ) : 0;

    // --- ĐỘ ƯU TIÊN 1: Cấu hình cụ thể cho CTV đó và Sản phẩm đó (Affiliate + Product) ---
    $custom_rules = get_post_meta( $product_id, '_slicewp_custom_affiliate_commissions', true );
    if ( ! empty( $custom_rules ) && is_array( $custom_rules ) ) {
        foreach ( $custom_rules as $rule ) {
            if ( isset( $rule['affiliate_id'] ) && intval( $rule['affiliate_id'] ) === $affiliate_id ) {
                $type = isset( $rule['type'] ) ? $rule['type'] : 'percentage';
                $value = isset( $rule['value'] ) ? floatval( $rule['value'] ) : 0;

                if ( $type === 'percentage' ) {
                    return round( ( $amount * $value / 100 ), 2 );
                } else {
                    return $value * $quantity;
                }
            }
        }
    }

    // --- ĐỘ ƯU TIÊN 2: Cấu hình chung cho CTV này cho tất cả sản phẩm (Custom rate per Affiliate) ---
    if ( $user_id > 0 ) {
        $user_custom_type  = get_user_meta( $user_id, '_slicewp_custom_affiliate_rate_type', true );
        $user_custom_value = get_user_meta( $user_id, '_slicewp_custom_affiliate_rate', true );
        if ( $user_custom_value !== '' && $user_custom_value !== false && $user_custom_value !== null ) {
            $type = ! empty( $user_custom_type ) ? $user_custom_type : 'percentage';
            $value = floatval( $user_custom_value );

            if ( $type === 'percentage' ) {
                return round( ( $amount * $value / 100 ), 2 );
            } else {
                return $value * $quantity;
            }
        }
    }

    // --- ĐỘ ƯU TIÊN 3: Cấu hình chung cho sản phẩm này cho tất cả CTV (Custom rate per Product) ---
    $product_custom_type  = get_post_meta( $product_id, '_slicewp_product_default_commission_type', true );
    $product_custom_value = get_post_meta( $product_id, '_slicewp_product_default_commission_value', true );
    if ( $product_custom_value !== '' && $product_custom_value !== false && $product_custom_value !== null ) {
        $type = ! empty( $product_custom_type ) ? $product_custom_type : 'percentage';
        $value = floatval( $product_custom_value );

        if ( $type === 'percentage' ) {
            return round( ( $amount * $value / 100 ), 2 );
        } else {
            return $value * $quantity;
        }
    }

    // --- ĐỘ ƯU TIÊN 4: Quay về hoa hồng mặc định của hệ thống ---
    return $commission_amount;
}

// A. GIAO DIỆN & LƯU TRỮ TRÊN TRANG SẢN PHẨM WOOCOMMERCE (Độ ưu tiên 1 và 3)
add_action( 'slicewp_woo_product_data_panel_top', 'custom_slicewp_render_product_affiliate_commission_fields' );
function custom_slicewp_render_product_affiliate_commission_fields() {
    global $post;
    
    // Đọc hoa hồng riêng từng CTV (Độ ưu tiên 1)
    $custom_rules = get_post_meta( $post->ID, '_slicewp_custom_affiliate_commissions', true );
    if ( ! is_array( $custom_rules ) ) {
        $custom_rules = array();
    }
    
    // Đọc hoa hồng mặc định riêng sản phẩm này (Độ ưu tiên 3)
    $prod_val  = get_post_meta( $post->ID, '_slicewp_product_default_commission_value', true );
    $prod_type = get_post_meta( $post->ID, '_slicewp_product_default_commission_type', true );
    if ( empty( $prod_type ) ) {
        $prod_type = 'percentage';
    }
    
    // Lấy toàn bộ danh sách Cộng tác viên đang hoạt động
    $affiliates = slicewp_get_affiliates( array( 'number' => -1, 'status' => 'active' ) );
    ?>
    <div class="slicewp-options-group options_group" style="border-top: 1.5px solid #eae5d9; padding-top: 25px; margin-top: 25px; clear: both;">
        
        <!-- THIẾT LẬP ĐỘ ƯU TIÊN 3: HOA HỒNG MẶC ĐỊNH SẢN PHẨM NÀY -->
        <div style="background: #faf9f6; padding: 18px; border: 1.5px solid #eae5d9; border-radius: 8px; margin-bottom: 25px; box-shadow: 0 2px 6px rgba(0,0,0,0.02);">
            <h5 style="margin: 0 0 5px 0; font-size: 13px; font-weight: 700; text-transform: uppercase; color: #111; letter-spacing: 0.5px;">
                <?php _e( '1. Hoa hồng mặc định của riêng sản phẩm này (cho mọi CTV)', 'slicewp' ); ?>
            </h5>
            <p style="margin: 0 0 15px 0; color: #666; font-size: 12.5px;">
                <?php _e( 'Áp dụng cho mọi cộng tác viên khi bán sản phẩm này (thay vì dùng mức chung toàn hệ thống), trừ những CTV được cài đặt cụ thể ở bảng bên dưới.', 'slicewp' ); ?>
            </p>
            <div style="display: flex; gap: 15px; align-items: center;">
                <div style="flex: 1;">
                    <span style="display: block !important; float: none !important; width: auto !important; margin: 0 0 6px 0 !important; font-weight: 700; font-size: 12px; text-transform: uppercase; color: #555;"><?php _e( 'Giá trị hoa hồng', 'slicewp' ); ?></span>
                    <input type="number" step="0.01" min="0" name="slicewp_product_default_commission_value" value="<?php echo esc_attr( $prod_val ); ?>" style="width: 100%; height: 38px; border-radius: 4px; border: 1px solid #eae5d9; padding: 0 12px; box-sizing: border-box;" placeholder="<?php _e( 'Ví dụ: 10 hoặc 50000 (Để trống để dùng cấu hình mặc định)', 'slicewp' ); ?>" />
                </div>
                <div style="flex: 1;">
                    <span style="display: block !important; float: none !important; width: auto !important; margin: 0 0 6px 0 !important; font-weight: 700; font-size: 12px; text-transform: uppercase; color: #555;"><?php _e( 'Loại hoa hồng', 'slicewp' ); ?></span>
                    <select name="slicewp_product_default_commission_type" style="width: 100%; height: 38px; border-radius: 4px; border: 1px solid #eae5d9; box-sizing: border-box;">
                        <option value="percentage" <?php selected( $prod_type, 'percentage' ); ?>><?php _e( 'Phần trăm (%)', 'slicewp' ); ?></option>
                        <option value="fixed" <?php selected( $prod_type, 'fixed' ); ?>><?php _e( 'Số tiền cố định (đ)', 'slicewp' ); ?></option>
                    </select>
                </div>
            </div>
        </div>

        <!-- THIẾT LẬP ĐỘ ƯU TIÊN 1: HOA HỒNG CHI TIẾT CTV + SẢN PHẨM -->
        <h4 style="font-size: 14px; font-weight: 700; color: #111; margin: 0 0 5px 0; text-transform: uppercase; letter-spacing: 0.5px;">
            <?php _e( '2. Hoa hồng đặc biệt cho từng Cộng tác viên cụ thể', 'slicewp' ); ?>
        </h4>
        <p style="color: #666; font-size: 12.5px; margin: 0 0 15px 0;">
            <?php _e( 'Thiết lập mức hoa hồng riêng biệt cho sản phẩm này áp dụng cho từng CTV nhất định. Cài đặt tại đây có mức ưu tiên cao nhất.', 'slicewp' ); ?>
        </p>
        
        <table class="wp-list-table widefat fixed striped" id="custom-affiliate-commissions-table" style="border: 1px solid #eae5d9; border-radius: 8px; overflow: hidden; margin-bottom: 15px;">
            <thead>
                <tr style="background: #faf9f6;">
                    <th style="width: 45%; padding: 10px 12px; font-weight: 700; color: #333;"><?php _e( 'Cộng tác viên (Affiliate)', 'slicewp' ); ?></th>
                    <th style="width: 25%; padding: 10px 12px; font-weight: 700; color: #333;"><?php _e( 'Loại hoa hồng', 'slicewp' ); ?></th>
                    <th style="width: 20%; padding: 10px 12px; font-weight: 700; color: #333;"><?php _e( 'Giá trị hoa hồng', 'slicewp' ); ?></th>
                    <th style="width: 10%; padding: 10px 12px; text-align: center; font-weight: 700; color: #333;"><?php _e( 'Hành động', 'slicewp' ); ?></th>
                </tr>
            </thead>
            <tbody id="custom-affiliate-commissions-tbody">
                <?php if ( empty( $custom_rules ) ) : ?>
                    <tr class="no-rules-row">
                        <td colspan="4" style="text-align: center; color: #8c857b; padding: 20px; font-style: italic; background: #ffffff;">
                            <?php _e( 'Chưa cấu hình hoa hồng CTV riêng cho sản phẩm này.', 'slicewp' ); ?>
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ( $custom_rules as $index => $rule ) : 
                        $aff_id = isset( $rule['affiliate_id'] ) ? intval( $rule['affiliate_id'] ) : 0;
                        $type = isset( $rule['type'] ) ? $rule['type'] : 'percentage';
                        $val = isset( $rule['value'] ) ? esc_attr( $rule['value'] ) : '';
                        ?>
                        <tr style="background: #ffffff;">
                            <td style="padding: 8px 12px; vertical-align: middle;">
                                <select name="custom_aff_commissions[<?php echo $index; ?>][affiliate_id]" style="width: 100%; height: 35px; border-radius: 4px; border: 1px solid #eae5d9;">
                                    <option value=""><?php _e( '-- Chọn Cộng tác viên --', 'slicewp' ); ?></option>
                                    <?php if ( ! empty( $affiliates ) ) : ?>
                                        <?php foreach ( $affiliates as $affiliate ) : 
                                            $affiliate_user = get_user_by( 'id', $affiliate->get( 'user_id' ) );
                                            $name = $affiliate_user ? $affiliate_user->display_name : 'User ID: ' . $affiliate->get( 'user_id' );
                                            ?>
                                            <option value="<?php echo $affiliate->get( 'id' ); ?>" <?php selected( $aff_id, $affiliate->get( 'id' ) ); ?>>
                                                <?php echo sprintf( '%s (Affiliate ID: %d)', $name, $affiliate->get( 'id' ) ); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </td>
                            <td style="padding: 8px 12px; vertical-align: middle;">
                                <select name="custom_aff_commissions[<?php echo $index; ?>][type]" style="width: 100%; height: 35px; border-radius: 4px; border: 1px solid #eae5d9;">
                                    <option value="percentage" <?php selected( $type, 'percentage' ); ?>><?php _e( 'Phần trăm (%)', 'slicewp' ); ?></option>
                                    <option value="fixed" <?php selected( $type, 'fixed' ); ?>><?php _e( 'Số tiền cố định (đ)', 'slicewp' ); ?></option>
                                </select>
                            </td>
                            <td style="padding: 8px 12px; vertical-align: middle;">
                                <input type="number" step="0.01" min="0" name="custom_aff_commissions[<?php echo $index; ?>][value]" value="<?php echo $val; ?>" style="width: 100%; height: 35px; border-radius: 4px; border: 1px solid #eae5d9; padding: 0 10px;" />
                            </td>
                            <td style="padding: 8px 12px; text-align: center; vertical-align: middle;">
                                <button type="button" class="button remove-custom-commission-row" style="color: #dc2626; border-color: #fca5a5; background: #fef2f2; height: 32px; border-radius: 4px;">
                                    <?php _e( 'Xóa', 'slicewp' ); ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        
        <div style="text-align: right; margin-bottom: 20px;">
            <button type="button" class="button button-primary" id="add-custom-commission-row" style="background: #c5a059 !important; border-color: #c5a059 !important; color: #fff !important; text-shadow: none !important; box-shadow: none !important; border-radius: 4px; font-weight: 600;">
                <?php _e( '+ Thêm Cộng tác viên', 'slicewp' ); ?>
            </button>
        </div>
        
        <script type="text/javascript">
            jQuery(document).ready(function($) {
                var affiliatesOptions = '';
                <?php if ( ! empty( $affiliates ) ) : ?>
                    <?php foreach ( $affiliates as $affiliate ) : 
                        $affiliate_user = get_user_by( 'id', $affiliate->get( 'user_id' ) );
                        $name = $affiliate_user ? esc_js( $affiliate_user->display_name ) : 'User ID: ' . $affiliate->get( 'user_id' );
                        ?>
                        affiliatesOptions += '<option value="<?php echo $affiliate->get( 'id' ); ?>"><?php echo sprintf( '%s (Affiliate ID: %d)', $name, $affiliate->get( 'id' ) ); ?></option>';
                    <?php endforeach; ?>
                <?php endif; ?>

                var rowIndex = <?php echo count( $custom_rules ); ?>;

                $('#add-custom-commission-row').on('click', function(e) {
                    e.preventDefault();
                    $('.no-rules-row').remove();
                    
                    var rowHtml = '<tr style="background: #ffffff;">' +
                        '<td style="padding: 8px 12px; vertical-align: middle;">' +
                            '<select name="custom_aff_commissions[' + rowIndex + '][affiliate_id]" style="width: 100%; height: 35px; border-radius: 4px; border: 1px solid #eae5d9;">' +
                                '<option value="">-- Chọn Cộng tác viên --</option>' +
                                affiliatesOptions +
                            '</select>' +
                        '</td>' +
                        '<td style="padding: 8px 12px; vertical-align: middle;">' +
                            '<select name="custom_aff_commissions[' + rowIndex + '][type]" style="width: 100%; height: 35px; border-radius: 4px; border: 1px solid #eae5d9;">' +
                                '<option value="percentage">Phần trăm (%)</option>' +
                                '<option value="fixed">Số tiền cố định (đ)</option>' +
                            '</select>' +
                        '</td>' +
                        '<td style="padding: 8px 12px; vertical-align: middle;">' +
                            '<input type="number" step="0.01" min="0" name="custom_aff_commissions[' + rowIndex + '][value]" value="" style="width: 100%; height: 35px; border-radius: 4px; border: 1px solid #eae5d9; padding: 0 10px;" />' +
                        '</td>' +
                        '<td style="padding: 8px 12px; text-align: center; vertical-align: middle;">' +
                            '<button type="button" class="button remove-custom-commission-row" style="color: #dc2626; border-color: #fca5a5; background: #fef2f2; height: 32px; border-radius: 4px;">Xóa</button>' +
                        '</td>' +
                    '</tr>';
                    
                    $('#custom-affiliate-commissions-tbody').append(rowHtml);
                    rowIndex++;
                });

                $(document).on('click', '.remove-custom-commission-row', function(e) {
                    e.preventDefault();
                    $(this).closest('tr').remove();
                    if ($('#custom-affiliate-commissions-tbody tr').length === 0) {
                        $('#custom-affiliate-commissions-tbody').append(
                            '<tr class="no-rules-row"><td colspan="4" style="text-align: center; color: #8c857b; padding: 20px; font-style: italic; background: #ffffff;">Chưa cấu hình hoa hồng CTV riêng cho sản phẩm này.</td></tr>'
                        );
                    }
                });
            });
        </script>
    </div>
    <?php
}

// Lưu dữ liệu cấu hình khi lưu WooCommerce Product
add_action( 'save_post_product', 'custom_slicewp_save_product_affiliate_commission_fields', 10, 2 );
function custom_slicewp_save_product_affiliate_commission_fields( $post_id, $post ) {
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    // A1. Lưu hoa hồng mặc định của riêng sản phẩm này (Độ ưu tiên 3)
    if ( isset( $_POST['slicewp_product_default_commission_value'] ) ) {
        $val = $_POST['slicewp_product_default_commission_value'];
        if ( $val === '' ) {
            delete_post_meta( $post_id, '_slicewp_product_default_commission_value' );
            delete_post_meta( $post_id, '_slicewp_product_default_commission_type' );
        } else {
            update_post_meta( $post_id, '_slicewp_product_default_commission_value', floatval( $val ) );
            update_post_meta( $post_id, '_slicewp_product_default_commission_type', sanitize_text_field( $_POST['slicewp_product_default_commission_type'] ) );
        }
    }

    // A2. Lưu hoa hồng chi tiết từng CTV cho sản phẩm (Độ ưu tiên 1)
    if ( isset( $_POST['custom_aff_commissions'] ) && is_array( $_POST['custom_aff_commissions'] ) ) {
        $saved_rules = array();
        foreach ( $_POST['custom_aff_commissions'] as $rule ) {
            $aff_id = isset( $rule['affiliate_id'] ) ? intval( $rule['affiliate_id'] ) : 0;
            $value  = isset( $rule['value'] ) ? floatval( $rule['value'] ) : '';

            // Chỉ lưu nếu chọn CTV và nhập số tiền/tỷ lệ hợp lệ
            if ( $aff_id > 0 && $value !== '' ) {
                $saved_rules[] = array(
                    'affiliate_id' => $aff_id,
                    'type'         => isset( $rule['type'] ) ? sanitize_text_field( $rule['type'] ) : 'percentage',
                    'value'        => $value
                );
            }
        }

        if ( ! empty( $saved_rules ) ) {
            update_post_meta( $post_id, '_slicewp_custom_affiliate_commissions', $saved_rules );
        } else {
            delete_post_meta( $post_id, '_slicewp_custom_affiliate_commissions' );
        }
    } else {
        // Trường hợp người dùng xóa toàn bộ dòng và nhấn cập nhật
        if ( isset( $_POST['action'] ) && $_POST['action'] === 'editpost' ) {
            delete_post_meta( $post_id, '_slicewp_custom_affiliate_commissions' );
        }
    }
}

// B. GIAO DIỆN & LƯU TRỮ TRÊN TRANG HỒ SƠ THÀNH VIÊN / USER PROFILE (Độ ưu tiên 2 - % hoa hồng chung cho mọi sản phẩm của CTV)
add_action( 'show_user_profile', 'custom_slicewp_user_commission_fields' );
add_action( 'edit_user_profile', 'custom_slicewp_user_commission_fields' );
function custom_slicewp_user_commission_fields( $user ) {
    // Chỉ hiển thị đối với người dùng là cộng tác viên
    if ( ! slicewp_is_user_affiliate( $user->ID ) ) {
        return;
    }
    
    $rate = get_user_meta( $user->ID, '_slicewp_custom_affiliate_rate', true );
    $type = get_user_meta( $user->ID, '_slicewp_custom_affiliate_rate_type', true );
    if ( empty( $type ) ) {
        $type = 'percentage';
    }
    ?>
    <div style="margin-top: 30px;">
        <h3><?php _e( 'Cấu hình hoa hồng CTV SliceWP (Chung cho mọi sản phẩm)', 'slicewp' ); ?></h3>
        <table class="form-table">
            <tr>
                <th><label for="slicewp_custom_affiliate_rate"><?php _e( 'Hoa hồng riêng cho mọi sản phẩm', 'slicewp' ); ?></label></th>
                <td>
                    <input type="number" step="0.01" min="0" name="slicewp_custom_affiliate_rate" id="slicewp_custom_affiliate_rate" value="<?php echo esc_attr( $rate ); ?>" class="regular-text" style="width: 150px; height: 35px; vertical-align: middle;" />
                    <select name="slicewp_custom_affiliate_rate_type" style="height: 35px; vertical-align: middle;">
                        <option value="percentage" <?php selected( $type, 'percentage' ); ?>><?php _e( 'Phần trăm (%)', 'slicewp' ); ?></option>
                        <option value="fixed" <?php selected( $type, 'fixed' ); ?>><?php _e( 'Số tiền cố định (đ)', 'slicewp' ); ?></option>
                    </select>
                    <p class="description" style="margin-top: 5px;">
                        <?php _e( 'Nhập tỷ lệ hoa hồng riêng áp dụng cho mọi sản phẩm của riêng CTV này. Để trống để sử dụng tỷ lệ mặc định hệ thống. Cài đặt này có độ ưu tiên thấp hơn cấu hình riêng trong từng trang sản phẩm.', 'slicewp' ); ?>
                    </p>
                </td>
            </tr>
        </table>
    </div>
    <?php
}

add_action( 'personal_options_update', 'custom_slicewp_save_user_commission_fields' );
add_action( 'edit_user_profile_update', 'custom_slicewp_save_user_commission_fields' );
function custom_slicewp_save_user_commission_fields( $user_id ) {
    if ( ! current_user_can( 'edit_user', $user_id ) ) {
        return;
    }
    
    if ( isset( $_POST['slicewp_custom_affiliate_rate'] ) ) {
        $rate = $_POST['slicewp_custom_affiliate_rate'];
        if ( $rate === '' ) {
            delete_user_meta( $user_id, '_slicewp_custom_affiliate_rate' );
            delete_user_meta( $user_id, '_slicewp_custom_affiliate_rate_type' );
        } else {
            update_user_meta( $user_id, '_slicewp_custom_affiliate_rate', floatval( $rate ) );
            update_user_meta( $user_id, '_slicewp_custom_affiliate_rate_type', sanitize_text_field( $_POST['slicewp_custom_affiliate_rate_type'] ) );
        }
    }
}

// 6. Chuyển đổi trường Website thành Số điện thoại cho Cộng tác viên
add_filter( 'slicewp_register_affiliate_fields', 'custom_slicewp_register_phone_field', 99 );
function custom_slicewp_register_phone_field( $fields ) {
    foreach ( $fields as &$field ) {
        if ( $field['name'] === 'website' ) {
            $field['type']        = 'text'; // Đổi sang 'text' để không bị trình duyệt bắt buộc định dạng URL
            $field['label']       = 'Số điện thoại';
            $field['placeholder'] = 'Ví dụ: 0986648481';
        }
    }
    return $fields;
}

// Tự động làm sạch giá trị số điện thoại khi hiển thị từ database (bỏ phần http:// hoặc tel: mà hệ thống tự thêm)
add_filter( 'slicewp_get_affiliates', 'custom_slicewp_clean_affiliate_website_value', 10, 1 );
function custom_slicewp_clean_affiliate_website_value( $affiliates ) {
    if ( empty( $affiliates ) ) {
        return $affiliates;
    }
    foreach ( $affiliates as $affiliate ) {
        if ( is_object( $affiliate ) ) {
            $website = $affiliate->get( 'website' );
            if ( ! empty( $website ) ) {
                if ( strpos( $website, 'tel:' ) === 0 ) {
                    $affiliate->set( 'website', substr( $website, 4 ) );
                } else {
                    // Xử lý dữ liệu cũ nếu lỡ lưu dưới dạng http://
                    $clean_url = preg_replace( '#^https?://#', '', $website );
                    $affiliate->set( 'website', $clean_url );
                }
            }
        }
    }
    return $affiliates;
}

// Can thiệp trước khi lưu để chuyển số điện thoại thành định dạng tel: nhằm qua mặt bộ lọc esc_url() của SliceWP
add_action( 'init', 'custom_slicewp_sanitize_phone_before_save', 5 );
function custom_slicewp_sanitize_phone_before_save() {
    if ( isset( $_POST['website'] ) ) {
        $phone = trim( $_POST['website'] );
        if ( ! empty( $phone ) ) {
            // Loại bỏ tiền tố tel: nếu có để tránh bị lặp
            $phone = preg_replace( '/^tel:/i', '', $phone );
            // Ép lưu dưới dạng tel: để esc_url() không tự động chèn http:// vào đầu chuỗi
            $_POST['website'] = 'tel:' . $phone;
        }
    }
}

// Bắt buộc xác thực trường Số điện thoại (Chỉ cho phép số, dấu cộng/trừ, khoảng trắng, dấu ngoặc và tối thiểu 9 ký tự số)
add_action( 'slicewp_user_action_register_affiliate', 'custom_slicewp_validate_phone_field', 40 );
add_action( 'slicewp_user_action_update_affiliate_settings', 'custom_slicewp_validate_phone_field', 40 );
add_action( 'slicewp_admin_action_add_affiliate', 'custom_slicewp_validate_phone_field', 40 );
add_action( 'slicewp_admin_action_update_affiliate', 'custom_slicewp_validate_phone_field', 40 );
function custom_slicewp_validate_phone_field() {
    if ( isset( $_POST['website'] ) ) {
        $phone = $_POST['website'];
        // Gỡ bỏ tiền tố tel: do hàm init hook đã xử lý sớm
        if ( strpos( $phone, 'tel:' ) === 0 ) {
            $phone = substr( $phone, 4 );
        }
        $phone = trim( $phone );
        
        if ( ! empty( $phone ) ) {
            // Lọc các chữ số
            $digits_only = preg_replace( '/\D/', '', $phone );
            
            // Định dạng cho phép chỉ gồm số, dấu +, -, khoảng trắng và dấu ngoặc ()
            $is_valid_chars = preg_match( '/^[0-9\+\-\(\)\s]+$/', $phone );
            
            // Số điện thoại ở Việt Nam và quốc tế thường có độ dài từ 9 đến 15 chữ số
            if ( ! $is_valid_chars || strlen( $digits_only ) < 9 || strlen( $digits_only ) > 15 ) {
                slicewp_form_errors()->add( 'website', 'Số điện thoại không hợp lệ. Vui lòng chỉ nhập số từ 9 đến 11 chữ số.' );
            }
        }
    }
}


// Tự động điền và tạo link affiliate khi truy cập trang đường dẫn tiếp thị từ liên kết chia sẻ
add_action('wp_footer', function() {
    if (isset($_GET['slicewp_url']) && !empty($_GET['slicewp_url'])) {
        $target_url = esc_url_raw(urldecode($_GET['slicewp_url']));
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var checkExist = setInterval(function() {
                var $input = $('#slicewp-affiliate-custom-link-input');
                var $btn = $('.slicewp-generate-affiliate-link');
                if ($input.length && $btn.length) {
                    clearInterval(checkExist);
                    // Điền link sản phẩm cần chia sẻ vào ô nhập
                    $input.val('<?php echo esc_js($target_url); ?>');
                    // Tự động kích hoạt click để tạo link tiếp thị
                    setTimeout(function() {
                        $btn.click();
                        
                        // Đợi phần tử output xuất hiện và tự động cuộn xuống
                        var checkOutput = setInterval(function() {
                            var $output = $('.slicewp-affiliate-custom-link-output');
                            if ($output.length && $output.is(':visible')) {
                                clearInterval(checkOutput);
                                $('html, body').animate({
                                    scrollTop: $output.offset().top - 150
                                }, 800);
                            }
                        }, 100);
                        
                        // Giới hạn check output tối đa 5 giây
                        setTimeout(function() {
                            clearInterval(checkOutput);
                        }, 5000);
                        
                    }, 500);
                }
            }, 200);
            
            // Giới hạn tối đa 10 giây để tránh lặp vô tận nếu không tìm thấy
            setTimeout(function() {
                clearInterval(checkExist);
            }, 10000);
        });
        </script>
        <?php
    }
});


/**
 * Lấy danh sách các tài khoản Affiliate đang hoạt động để làm options cho dropdown select
 */
function custom_slicewp_get_affiliates_options() {
    $options = array(
        '' => '-- Chọn tài khoản Affiliate --'
    );

    if ( function_exists( 'slicewp_get_affiliates' ) ) {
        $affiliates = slicewp_get_affiliates( array(
            'status' => 'active',
            'number' => -1
        ) );

        if ( ! empty( $affiliates ) && is_array( $affiliates ) ) {
            foreach ( $affiliates as $affiliate ) {
                $affiliate_id = $affiliate->get( 'id' );
                $name         = slicewp_get_affiliate_name( $affiliate );
                $email        = slicewp_get_affiliate_email( $affiliate );

                $label = '#' . $affiliate_id;
                if ( ! empty( $name ) ) {
                    $label .= ' - ' . $name;
                }
                if ( ! empty( $email ) ) {
                    $label .= ' (' . $email . ')';
                }

                $options[ $affiliate_id ] = $label;
            }
        }
    }

    return $options;
}

/**
 * Thêm dropdown select chọn tài khoản Affiliate vào trang cấu hình mã giảm giá (WooCommerce Coupon)
 */
add_action( 'woocommerce_coupon_options', 'custom_slicewp_add_coupon_affiliate_field' );
function custom_slicewp_add_coupon_affiliate_field() {
    $options = custom_slicewp_get_affiliates_options();

    woocommerce_wp_select( array(
        'id'          => 'slicewp_coupon_affiliate_id',
        'label'       => __( 'Liên kết Affiliate (SliceWP)', 'slicewp' ),
        'options'     => $options,
        'description' => __( 'Chọn tài khoản affiliate sẽ nhận được hoa hồng khi khách hàng sử dụng mã giảm giá này.', 'slicewp' ),
        'desc_tip'    => true,
    ) );
}

/**
 * Lưu giá trị Affiliate ID khi admin lưu mã giảm giá
 */
add_action( 'woocommerce_coupon_options_save', 'custom_slicewp_save_coupon_affiliate_field', 10, 2 );
function custom_slicewp_save_coupon_affiliate_field( $post_id, $coupon ) {
    $affiliate_id = isset( $_POST['slicewp_coupon_affiliate_id'] ) ? absint( $_POST['slicewp_coupon_affiliate_id'] ) : 0;
    if ( $affiliate_id > 0 ) {
        $coupon->update_meta_data( 'slicewp_coupon_affiliate_id', $affiliate_id );
    } else {
        $coupon->delete_meta_data( 'slicewp_coupon_affiliate_id' );
    }
    $coupon->save();
}

/**
 * Tự động ghi nhận hoa hồng cho Affiliate khi khách hàng sử dụng mã giảm giá (voucher)
 * Liên kết động voucher với ID tài khoản Affiliate được nhập trong trang cấu hình coupon.
 */
add_filter( 'slicewp_referrer_affiliate_id_woo', 'custom_slicewp_coupon_affiliate_attribution', 10, 2 );
function custom_slicewp_coupon_affiliate_attribution( $affiliate_id, $order_id ) {
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return $affiliate_id;
    }

    // Lấy danh sách các mã coupon đã sử dụng trong đơn hàng
    $coupons = $order->get_coupon_codes();
    if ( empty( $coupons ) ) {
        return $affiliate_id;
    }

    foreach ( $coupons as $coupon_code ) {
        $coupon = new WC_Coupon( $coupon_code );
        if ( ! $coupon ) {
            continue;
        }

        // Lấy Affiliate ID liên kết từ dữ liệu cấu hình coupon
        $mapped_affiliate_id = absint( $coupon->get_meta( 'slicewp_coupon_affiliate_id' ) );

        if ( $mapped_affiliate_id > 0 ) {
            // Kiểm tra xem affiliate ID có hợp lệ và đang hoạt động không
            if ( function_exists( 'slicewp_is_affiliate_valid' ) && slicewp_is_affiliate_valid( $mapped_affiliate_id ) ) {
                return $mapped_affiliate_id;
            }
        }
    }

    return $affiliate_id;
}


/**
 * Sửa lỗi ưu tiên của SliceWP: Ép mức hoa hồng đặc biệt của CTV trên từng sản phẩm (20%)
 * đè lên mức hoa hồng chung của CTV đó trong Hồ sơ cá nhân (30%).
 * Đồng thời sửa lỗi không nhận diện được biến thể (variation) của WooCommerce.
 */
add_filter( 'slicewp_calculate_commission_amount', 'custom_slicewp_force_product_affiliate_rate_priority', 999, 3 );
function custom_slicewp_force_product_affiliate_rate_priority( $commission_amount, $amount, $args ) {
    if ( empty( $args['product_id'] ) || empty( $args['affiliate_id'] ) ) {
        return $commission_amount;
    }

    $product_id   = absint( $args['product_id'] );
    $affiliate_id = absint( $args['affiliate_id'] );

    // Danh sách các ID cần kiểm tra cấu hình hoa hồng
    $check_product_ids = array( $product_id );
    
    // Nếu sản phẩm là biến thể (Variation), lấy thêm ID của sản phẩm cha (Parent) để kiểm tra
    if ( function_exists( 'wc_get_product' ) ) {
        $product = wc_get_product( $product_id );
        if ( $product && $product->is_type( 'variation' ) ) {
            $parent_id = $product->get_parent_id();
            if ( $parent_id > 0 ) {
                $check_product_ids[] = $parent_id;
            }
        }
    }

    // Kiểm tra cấu hình hoa hồng đặc biệt cho CTV cụ thể trên sản phẩm này/cha của nó
    foreach ( $check_product_ids as $id ) {
        $custom_commissions = get_post_meta( $id, '_slicewp_custom_affiliate_commissions', true );
        
        if ( ! empty( $custom_commissions ) && is_array( $custom_commissions ) ) {
            foreach ( $custom_commissions as $rule ) {
                if ( isset( $rule['affiliate_id'] ) && absint( $rule['affiliate_id'] ) === $affiliate_id ) {
                    
                    // Lấy tỷ lệ cấu hồng riêng biệt
                    $rate      = floatval( $rule['value'] );
                    $rate_type = isset( $rule['type'] ) ? $rule['type'] : 'percentage';

                    if ( $rate_type === 'percentage' ) {
                        // Tính theo phần trăm
                        return round( ( $amount * $rate / 100 ), 2 );
                    } else {
                        // Tính theo số tiền cố định (fixed_amount)
                        $quantity = ! empty( $args['quantity'] ) ? absint( $args['quantity'] ) : 1;
                        return $rate * $quantity;
                    }
                }
            }
        }
    }

    return $commission_amount;
}


/**
 * ============================================================================
 * ĐỒNG BỘ HÓA TÀI KHOẢN AFFILIATE VÀ HOA HỒNG SANG GOOGLE SHEETS
 * ============================================================================
 */

// 1. Đăng ký Cài đặt Đường dẫn Google Sheets trong trang Cài đặt chung (General Settings) của WordPress
add_action( 'admin_init', 'custom_slicewp_register_settings' );
function custom_slicewp_register_settings() {
    register_setting( 'general', 'slicewp_google_sheet_webhook_url', array(
        'type'              => 'string',
        'sanitize_callback' => 'esc_url_raw',
        'default'           => '',
    ) );

    add_settings_field(
        'slicewp_google_sheet_webhook_url',
        'Google Sheets Webhook (SliceWP)',
        'custom_slicewp_webhook_field_html',
        'general'
    );
}

// Xử lý đồng bộ thủ công toàn bộ dữ liệu lịch sử
add_action( 'admin_init', 'custom_slicewp_sync_all_existing_data' );
function custom_slicewp_sync_all_existing_data() {
    if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    if ( isset( $_GET['slicewp_sync_all_existing'] ) && $_GET['slicewp_sync_all_existing'] == '1' ) {
        $webhook_url = get_option( 'slicewp_google_sheet_webhook_url', '' );
        if ( empty( $webhook_url ) ) {
            wp_die( 'Vui lòng điền và lưu URL Webhook Google Sheets trước khi đồng bộ!' );
        }

        // Đồng bộ tất cả CTV (Hàm này tự động đồng bộ sang cả tab Affiliates và tab Monthly Payouts)
        if ( function_exists( 'slicewp_get_affiliates' ) ) {
            $affiliates = slicewp_get_affiliates( array( 'number' => -1 ) );
            if ( ! empty( $affiliates ) && is_array( $affiliates ) ) {
                foreach ( $affiliates as $affiliate ) {
                    $id = $affiliate->get( 'id' );
                    custom_slicewp_sync_affiliate_to_sheet( $id );
                    usleep( 50000 ); // Tránh quá tải API (50ms)
                }
            }
        }

        // Chuyển hướng báo thành công
        wp_safe_redirect( admin_url( 'options-general.php?slicewp_sync_success=1' ) );
        exit;
    }
}

// Hiển thị thông báo Admin khi đồng bộ thành công
add_action( 'admin_notices', 'custom_slicewp_sync_admin_notices' );
function custom_slicewp_sync_admin_notices() {
    $screen = get_current_screen();
    if ( $screen && $screen->id === 'options-general' ) {
        if ( isset( $_GET['slicewp_sync_success'] ) ) {
            echo '<div class="notice notice-success is-dismissible"><p>Đồng bộ toàn bộ dữ liệu lịch sử CTV & Hoa hồng sang Google Sheets thành công!</p></div>';
        }
    }
}

// Giao diện hiển thị trường cài đặt và mã Apps Script để copy
function custom_slicewp_webhook_field_html() {
    $url = get_option( 'slicewp_google_sheet_webhook_url', '' );
    ?>
    <input type="url" name="slicewp_google_sheet_webhook_url" id="slicewp_google_sheet_webhook_url" value="<?php echo esc_url( $url ); ?>" class="regular-text" placeholder="https://script.google.com/macros/s/.../exec" style="width: 100%; max-width: 500px;" />
    <p class="description" style="margin-top: 5px;">Dán URL ứng dụng Web App Google Apps Script của bạn tại đây để tự động đồng bộ hoa hồng gộp theo tháng sang Google Sheets.</p>
    
    <?php if ( ! empty( $url ) ): ?>
        <p style="margin-top: 10px; margin-bottom: 15px;">
            <a href="<?php echo esc_url( admin_url( 'options-general.php?slicewp_sync_all_existing=1' ) ); ?>" class="button button-secondary">
                Đồng bộ tất cả dữ liệu lịch sử CTV & Hoa hồng gộp sang Sheets ngay
            </a>
        </p>
    <?php endif; ?>

    <div style="margin-top: 15px; background: #fff; border: 1px solid #ccd0d4; padding: 15px; max-width: 800px; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <h4 style="margin-top: 0; margin-bottom: 8px; font-weight: 600; color: #1d2327;">Mã Google Apps Script mới cần dán vào Google Sheets:</h4>
        <textarea style="width: 100%; height: 160px; font-family: monospace; font-size: 11px; background: #f9f9f9; border: 1px solid #c3c4c7; padding: 8px; border-radius: 4px;" readonly onclick="this.select();"><?php echo esc_textarea( custom_slicewp_get_apps_script_code() ); ?></textarea>
        <p class="description" style="margin-top: 8px; font-size: 11.5px; line-height: 1.5;">
            <strong>LƯU Ý:</strong> Vui lòng sao chép toàn bộ đoạn mã mới này dán đè vào Apps Script cũ trong Google Sheets, sau đó <strong>Triển khai lại (Deploy > New deployment)</strong> và cập nhật URL mới vào ô cấu hình phía trên.
        </p>
    </div>
    <?php
}

// Trả về đoạn mã Google Apps Script động để admin dễ sao chép
function custom_slicewp_get_apps_script_code() {
    return 'function doPost(e) {
  try {
    var data = JSON.parse(e.postData.contents);
    var sheet = SpreadsheetApp.getActiveSpreadsheet();
    
    // 1. ĐỒNG BỘ DANH SÁCH TÀI KHOẢN CTV (Tab Affiliates)
    if (data.action === "sync_affiliate") {
      var tab = sheet.getSheetByName("Affiliates");
      if (!tab) {
        tab = sheet.insertSheet("Affiliates");
        tab.appendRow(["ID CTV", "Họ Tên", "Email Liên Hệ", "Số Điện Thoại", "Thông tin TK Ngân Hàng", "Phương thức TT", "Trạng thái", "Ngày Tạo", "Cập Nhật Cuối"]);
        tab.getRange("A1:I1").setFontWeight("bold").setBackground("#f3f3f3");
      }
      
      var rows = tab.getDataRange().getValues();
      var affiliateId = String(data.affiliate_id);
      var rowIndex = -1;
      
      for (var i = 1; i < rows.length; i++) {
        if (String(rows[i][0]) === affiliateId) {
          rowIndex = i + 1;
          break;
        }
      }
      
      var rowData = [
        data.affiliate_id,
        data.name,
        data.email,
        data.phone,
        data.payment_email,
        data.payout_method,
        data.status,
        data.date_created,
        new Date().toLocaleString("vi-VN", {timeZone: "Asia/Ho_Chi_Minh"})
      ];
      
      if (rowIndex !== -1) {
        tab.getRange(rowIndex, 1, 1, rowData.length).setValues([rowData]);
      } else {
        tab.appendRow(rowData);
      }
      
      return ContentService.createTextOutput(JSON.stringify({status: "success"})).setMimeType(ContentService.MimeType.JSON);
    }
    
    // 2. ĐỒNG BỘ HOA HỒNG GỘP THEO THÁNG (Tab Monthly Payouts)
    if (data.action === "sync_monthly_payout") {
      var tab = sheet.getSheetByName("Monthly Payouts");
      if (!tab) {
        tab = sheet.insertSheet("Monthly Payouts");
        tab.appendRow(["Mã Khóa (Key)", "Tháng", "ID CTV", "Tên CTV", "Email CTV", "Số Điện Thoại", "Thông tin TK Ngân Hàng", "Phương thức TT", "Tổng Chưa TT (Cần trả)", "Tổng Đã TT", "Tổng Chờ Duyệt", "Tổng Bị Từ Chối", "Trạng Thái Thanh Toán", "Cập Nhật Cuối"]);
        tab.getRange("A1:N1").setFontWeight("bold").setBackground("#f3f3f3");
        // Ẩn cột A vì cột A chỉ là Khóa duy nhất (Key) dùng để nhận diện và cập nhật
        tab.hideColumns(1);
      }
      
      var rows = tab.getDataRange().getValues();
      var key = String(data.key);
      var rowIndex = -1;
      
      for (var i = 1; i < rows.length; i++) {
        if (String(rows[i][0]) === key) {
          rowIndex = i + 1;
          break;
        }
      }
      
      var rowData = [
        data.key,
        data.month,
        data.affiliate_id,
        data.name,
        data.email,
        data.phone,
        data.payment_email,
        data.payout_method,
        data.total_unpaid,
        data.total_paid,
        data.total_pending,
        data.total_rejected,
        data.payout_status,
        new Date().toLocaleString("vi-VN", {timeZone: "Asia/Ho_Chi_Minh"})
      ];
      
      if (rowIndex !== -1) {
        tab.getRange(rowIndex, 1, 1, rowData.length).setValues([rowData]);
      } else {
        tab.appendRow(rowData);
      }
      
      return ContentService.createTextOutput(JSON.stringify({status: "success"})).setMimeType(ContentService.MimeType.JSON);
    }
    
    return ContentService.createTextOutput(JSON.stringify({status: "error", message: "Invalid action"})).setMimeType(ContentService.MimeType.JSON);
    
  } catch(error) {
    return ContentService.createTextOutput(JSON.stringify({status: "error", message: error.toString()})).setMimeType(ContentService.MimeType.JSON);
  }
}';
}

/**
 * 2. Hàm xử lý trung tâm: Tính toán số dư hoa hồng theo tháng của CTV và gửi sang Google Sheet
 */
function custom_slicewp_sync_monthly_payout_to_sheet( $affiliate_id, $year_month ) {
    $webhook_url = get_option( 'slicewp_google_sheet_webhook_url', '' );
    if ( empty( $webhook_url ) ) {
        return;
    }

    $affiliate = slicewp_get_affiliate( $affiliate_id );
    if ( ! $affiliate ) {
        return;
    }

    // Tách năm và tháng từ chuỗi YYYY-MM
    list( $year, $month ) = explode( '-', $year_month );
    $date_min = "{$year}-{$month}-01 00:00:00";
    $date_max = date( 'Y-m-t 23:59:59', strtotime( $date_min ) );

    // Lấy tất cả hoa hồng của CTV này trong tháng đó
    $total_unpaid   = 0;
    $total_paid     = 0;
    $total_pending  = 0;
    $total_rejected = 0;

    if ( function_exists( 'slicewp_get_commissions' ) ) {
        $commissions = slicewp_get_commissions( array(
            'affiliate_id' => $affiliate_id,
            'date_min'     => $date_min,
            'date_max'     => $date_max,
            'number'       => -1
        ) );

        if ( ! empty( $commissions ) && is_array( $commissions ) ) {
            foreach ( $commissions as $commission ) {
                $amount = floatval( $commission->get( 'amount' ) );
                $status = $commission->get( 'status' );
                if ( $status === 'unpaid' ) {
                    $total_unpaid += $amount;
                } elseif ( $status === 'paid' ) {
                    $total_paid += $amount;
                } elseif ( $status === 'pending' ) {
                    $total_pending += $amount;
                } elseif ( $status === 'rejected' ) {
                    $total_rejected += $amount;
                }
            }
        }
    }

    $name          = slicewp_get_affiliate_name( $affiliate_id );
    $email         = slicewp_get_affiliate_email( $affiliate_id );
    $payout_method = slicewp_get_affiliate_payout_method( $affiliate_id );
    
    // Lấy thông tin tài khoản ngân hàng (lưu ở payment_email của bảng affiliates)
    $payment_email = $affiliate->get( 'payment_email' );
    
    // Lấy số điện thoại (lưu ở website, đã cấu hình loại bỏ tel:)
    $phone = $affiliate->get( 'website' );
    if ( strpos( $phone, 'tel:' ) === 0 ) {
        $phone = substr( $phone, 4 );
    }

    // Đánh giá trạng thái thanh toán chung của tháng đó
    $payout_status = 'Không có hoa hồng cần trả';
    if ( $total_unpaid > 0 ) {
        $payout_status = 'Chưa thanh toán';
    } elseif ( $total_paid > 0 ) {
        $payout_status = 'Đã thanh toán';
    } elseif ( $total_pending > 0 ) {
        $payout_status = 'Chờ duyệt';
    }

    // Nếu không có bất kỳ hoa hồng nào trong tháng này, không cần đồng bộ sang Sheets
    if ( $total_unpaid == 0 && $total_paid == 0 && $total_pending == 0 && $total_rejected == 0 ) {
        return;
    }

    $data = array(
        'action'         => 'sync_monthly_payout',
        'key'            => "{$affiliate_id}_{$year_month}",
        'month'          => "Tháng {$month}/{$year}",
        'affiliate_id'   => $affiliate_id,
        'name'           => $name,
        'email'          => $email,
        'phone'          => $phone,
        'payment_email'  => $payment_email,
        'payout_method'  => $payout_method,
        'total_unpaid'   => $total_unpaid,
        'total_paid'     => $total_paid,
        'total_pending'  => $total_pending,
        'total_rejected' => $total_rejected,
        'payout_status'  => $payout_status
    );

    wp_remote_post( $webhook_url, array(
        'method'    => 'POST',
        'headers'   => array( 'Content-Type' => 'application/json' ),
        'body'      => json_encode( $data ),
        'blocking'  => false
    ) );
}

/**
 * 3. Đồng bộ khi có tài khoản Affiliate được đăng ký mới hoặc cập nhật hồ sơ
 */
add_action( 'slicewp_insert_affiliates', 'custom_slicewp_sync_affiliate_to_sheet', 20, 1 );
add_action( 'slicewp_update_affiliates', 'custom_slicewp_sync_affiliate_to_sheet', 20, 1 );
function custom_slicewp_sync_affiliate_to_sheet( $affiliate_id ) {
    $webhook_url = get_option( 'slicewp_google_sheet_webhook_url', '' );
    if ( empty( $webhook_url ) ) {
        return;
    }

    $affiliate = slicewp_get_affiliate( $affiliate_id );
    if ( ! $affiliate ) {
        return;
    }

    $name          = slicewp_get_affiliate_name( $affiliate_id );
    $email         = slicewp_get_affiliate_email( $affiliate_id );
    $status        = slicewp_get_affiliate_status( $affiliate_id );
    $payout_method = slicewp_get_affiliate_payout_method( $affiliate_id );
    
    $payment_email = $affiliate->get( 'payment_email' );
    $phone         = $affiliate->get( 'website' );
    if ( strpos( $phone, 'tel:' ) === 0 ) {
        $phone = substr( $phone, 4 );
    }

    // 1. Đồng bộ sang tab master danh sách tài khoản "Affiliates"
    $data = array(
        'action'         => 'sync_affiliate',
        'affiliate_id'   => $affiliate_id,
        'name'           => $name,
        'email'          => $email,
        'phone'          => $phone,
        'payment_email'  => $payment_email,
        'payout_method'  => $payout_method,
        'status'         => $status,
        'date_created'   => $affiliate->get( 'date_created' )
    );

    wp_remote_post( $webhook_url, array(
        'method'    => 'POST',
        'headers'   => array( 'Content-Type' => 'application/json' ),
        'body'      => json_encode( $data ),
        'blocking'  => false
    ) );

    // 2. Đồng bộ sang tab báo cáo tháng "Monthly Payouts" cho tất cả các tháng hoạt động
    $months = array();
    if ( function_exists( 'slicewp_get_commissions' ) ) {
        $commissions = slicewp_get_commissions( array(
            'affiliate_id' => $affiliate_id,
            'number'       => -1
        ) );
        if ( ! empty( $commissions ) && is_array( $commissions ) ) {
            foreach ( $commissions as $commission ) {
                $date = $commission->get( 'date_created' );
                $month_key = date( 'Y-m', strtotime( $date ) );
                $months[$month_key] = true;
            }
        }
    }

    
    foreach ( array_keys( $months ) as $year_month ) {
        custom_slicewp_sync_monthly_payout_to_sheet( $affiliate_id, $year_month );
    }
}

/**
 * 4. Đồng bộ khi có hoa hồng mới được tạo hoặc cập nhật trạng thái
 */
add_action( 'slicewp_insert_commissions', 'custom_slicewp_sync_commission_to_sheet', 20, 1 );
add_action( 'slicewp_update_commissions', 'custom_slicewp_sync_commission_to_sheet', 20, 1 );
function custom_slicewp_sync_commission_to_sheet( $commission_id ) {
    $commission = slicewp_get_commission( $commission_id );
    if ( ! $commission ) {
        return;
    }
    $affiliate_id = $commission->get( 'affiliate_id' );
    $date = $commission->get( 'date_created' );
    $year_month = date( 'Y-m', strtotime( $date ) );
    
    custom_slicewp_sync_monthly_payout_to_sheet( $affiliate_id, $year_month );
}





/**
 * Thêm Menu File Explorer Phân Tích Uploads Chi Tiết Sâu (Drill-down)
 */
add_action('admin_menu', 'custom_uploads_explorer_admin_menu');

function custom_uploads_explorer_admin_menu() {
    add_menu_page(
        'Explorer Uploads', 
        'Dung lượng Uploads',            
        'manage_options',             
        'uploads-storage-explorer',         
        'custom_uploads_explorer_page_html',
        'dashicons-category',        
        91                            
    );
}

// Format Byte
function custom_exp_format_bytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

// Hàm tính dung lượng 1 thư mục chỉ định
function custom_exp_get_dir_size($dir) {
    $size = 0;
    if (!is_dir($dir) || !is_readable($dir)) return $size;
    try {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($files as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }
    } catch (Exception $e) {
        return 0;
    }
    return $size;
}

function custom_uploads_explorer_page_html() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $upload_dir_info = wp_upload_dir();
    $base_uploads_dir = realpath($upload_dir_info['basedir']);

    // Lấy folder tương đối từ URL query (để chống Local File Inclusion)
    $rel_folder = isset($_GET['subfolder']) ? sanitize_text_field($_GET['subfolder']) : '';
    
    // Tối ưu hóa đường dẫn an toàn
    $target_dir = realpath($base_uploads_dir . '/' . $rel_folder);
    if (!$target_dir || strpos($target_dir, $base_uploads_dir) !== 0) {
        $target_dir = $base_uploads_dir;
        $rel_folder = '';
    }

    // Xử lý Breadcrumbs (Đường dẫn bấm ngược lại)
    $breadcrumbs = array();
    $breadcrumbs[] = array('name' => 'Uploads (Gốc)', 'path' => '');
    if (!empty($rel_folder)) {
        $parts = explode('/', trim($rel_folder, '/'));
        $accumulated = '';
        foreach ($parts as $part) {
            $accumulated .= (empty($accumulated) ? '' : '/') . $part;
            $breadcrumbs[] = array('name' => $part, 'path' => $accumulated);
        }
    }

    // Quét thư mục hiện tại (Chỉ quét 1 cấp độ để chạy cực nhanh)
    $sub_folders = array();
    $files_list = array();
    $current_dir_total_size = 0;

    if (is_dir($target_dir) && is_readable($target_dir)) {
        $items = scandir($target_dir);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;

            $item_path = $target_dir . '/' . $item;
            if (is_dir($item_path)) {
                $dir_size = custom_exp_get_dir_size($item_path);
                $sub_folders[] = array(
                    'name' => $item,
                    'rel_path' => trim($rel_folder . '/' . $item, '/'),
                    'size' => $dir_size
                );
                $current_dir_total_size += $dir_size;
            } elseif (is_file($item_path)) {
                $file_size = filesize($item_path);
                $files_list[] = array(
                    'name' => $item,
                    'size' => $file_size,
                    'url'  => $upload_dir_info['baseurl'] . '/' . trim($rel_folder . '/' . $item, '/')
                );
                $current_dir_total_size += $file_size;
            }
        }
    }

    // Sắp xếp Thư mục & File nặng nhất lên đầu
    usort($sub_folders, function($a, $b) { return $b['size'] - $a['size']; });
    usort($files_list, function($a, $b) { return $b['size'] - $a['size']; });

    $page_url = admin_url('admin.php?page=uploads-storage-explorer');
    ?>

    <div class="wrap">
        <h1 style="display: flex; align-items: center; gap: 8px;">
            <span class="dashicons dashicons-category" style="font-size: 30px; width: 30px; height: 30px;"></span> 
            Duyệt Chi Tiết Cây Thư Mục Uploads
        </h1>
        <hr />

        <div style="max-width: 1000px; margin-top: 20px;">
            <!-- Thanh Breadcrumb điều hướng -->
            <div style="background: #fff; padding: 12px 20px; border: 1px solid #c3c4c7; border-radius: 4px; margin-bottom: 20px; font-size: 15px;">
                <strong>Vị trí: </strong>
                <?php 
                $count = count($breadcrumbs);
                foreach ($breadcrumbs as $index => $bc): 
                    if ($index === $count - 1): ?>
                        <span style="color: #2271b1; font-weight: bold;"><?php echo esc_html($bc['name']); ?></span>
                    <?php else: ?>
                        <a href="<?php echo esc_url($page_url . '&subfolder=' . urlencode($bc['path'])); ?>"><?php echo esc_html($bc['name']); ?></a> &raquo; 
                    <?php endif;
                endforeach; 
                ?>
            </div>

            <!-- Khối thông tin thư mục hiện tại -->
            <div class="card" style="max-width: 100%; padding: 15px 20px; margin-bottom: 20px; background: #f6f7f7;">
                <p style="margin: 0;">Dung lượng chứa trong thư mục hiện tại: <strong style="font-size: 18px; color: #d63638;"><?php echo custom_exp_format_bytes($current_dir_total_size); ?></strong></p>
            </div>

            <!-- Bảng Thư mục con -->
            <?php if (!empty($sub_folders)): ?>
                <div class="card" style="max-width: 100%; padding: 20px; margin-bottom: 20px;">
                    <h2 style="margin-top:0;">📁 Thư mục con (Bấm vào để xem sâu hơn)</h2>
                    <table class="widefat striped">
                        <thead>
                            <tr>
                                <th>Tên Thư Mục</th>
                                <th>Tổng Dung Lượng</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sub_folders as $folder): ?>
                                <tr>
                                    <td>
                                        <span class="dashicons dashicons-category" style="color: #8c8f94;"></span> 
                                        <strong><a href="<?php echo esc_url($page_url . '&subfolder=' . urlencode($folder['rel_path'])); ?>" style="font-size: 14px;"><?php echo esc_html($folder['name']); ?>/</a></strong>
                                    </td>
                                    <td><strong style="color: #2271b1;"><?php echo custom_exp_format_bytes($folder['size']); ?></strong></td>
                                    <td>
                                        <a href="<?php echo esc_url($page_url . '&subfolder=' . urlencode($folder['rel_path'])); ?>" class="button button-small button-primary">Xem bên trong &raquo;</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Bảng File trong thư mục hiện tại -->
            <?php if (!empty($files_list)): ?>
                <div class="card" style="max-width: 100%; padding: 20px;">
                    <h2 style="margin-top:0;">📄 Danh sách File (Sắp xếp từ nặng đến nhẹ)</h2>
                    <table class="widefat striped">
                        <thead>
                            <tr>
                                <th>Tên File</th>
                                <th>Dung lượng</th>
                                <th>Xem / Tải về</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($files_list as $file): ?>
                                <tr>
                                    <td>
                                        <span class="dashicons dashicons-media-default" style="color: #8c8f94;"></span> 
                                        <code><?php echo esc_html($file['name']); ?></code>
                                    </td>
                                    <td><strong><?php echo custom_exp_format_bytes($file['size']); ?></strong></td>
                                    <td>
                                        <a href="<?php echo esc_url($file['url']); ?>" target="_blank" class="button button-small">Mở File ↗</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if (empty($sub_folders) && empty($files_list)): ?>
                <div class="notice notice-info inline"><p>Thư mục này trống.</p></div>
            <?php endif; ?>

        </div>
    </div>
    <?php
}
									
									
									
	
									
/**
 * 1. Đăng ký Menu con "Sửa màu đơn hàng" trong sidebar admin dưới HN Product Wizard
 */
add_action('admin_menu', function () {
    add_submenu_page(
        'huy-product-wizard-settings', // Slug của menu cha HN Product Wizard
        'Sửa màu đơn hàng',            // Tiêu đề trang
        'Sửa màu đơn hàng',            // Tên hiển thị menu
        'manage_options',              // Quyền admin
        'hn-migrate-order-colors',     // Slug của menu con
        'hn_render_order_migration_page' // Hàm render giao diện
    );
});

/**
 * Helper quét nhanh database tìm các đơn hàng bị lỗi mã HEX (Tối ưu RAM & Tốc độ)
 */
function hn_scan_affected_orders_helper( $color_map ) {
    global $wpdb;
    
    // Quét trực tiếp trong bảng Order Item Meta để tìm những dòng có chữ "(Màu)"
    $results = $wpdb->get_results("
        SELECT 
            oi.order_id,
            oi.order_item_name,
            oim.meta_key,
            oim.meta_value
        FROM {$wpdb->prefix}woocommerce_order_items oi
        INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id
        WHERE oim.meta_key LIKE '%(Màu)%'
    ");

    $affected_items = [];
    foreach ( $results as $row ) {
        // Tránh lỗi Type Error nếu giá trị không phải chuỗi hoặc số
        if ( ! is_string( $row->meta_value ) && ! is_numeric( $row->meta_value ) ) {
            continue;
        }
        
        $val = trim( $row->meta_value );
        
        // CHỈ QUÉT: nếu giá trị là mã màu HEX bắt đầu bằng dấu # (ví dụ: #ccc, #c06268)
        if ( preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $val) ) {
            $normalized_val = strtolower( $val );
            
            // Nếu tìm thấy tên màu tương ứng trong map
            if ( isset( $color_map[ $normalized_val ] ) ) {
                $affected_items[] = [
                    'order_id'   => $row->order_id,
                    'item_name'  => $row->order_item_name,
                    'meta_key'   => $row->meta_key,
                    'old_val'    => $val,
                    'new_val'    => $color_map[ $normalized_val ],
                ];
            }
        }
    }

    $affected_orders = [];
    if ( ! empty( $affected_items ) ) {
        $grouped = [];
        foreach ( $affected_items as $item ) {
            $grouped[ $item['order_id'] ][] = $item;
        }

        // Chỉ load những Order Object bị lỗi mã màu thực sự
        foreach ( $grouped as $order_id => $items ) {
            $order = wc_get_order( $order_id );
            if ( $order && is_a( $order, 'WC_Order' ) ) {
                $affected_orders[] = [
                    'order_id' => $order_id,
                    'order_number' => $order->get_order_number(),
                    'status' => $order->get_status(),
                    'customer' => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
                    'edit_url' => $order->get_edit_order_url(),
                    'items' => $items,
                ];
            }
        }
    }
    return $affected_orders;
}

/**
 * 2. Hàm render giao diện và xử lý logic quét/cập nhật đơn hàng
 */
function hn_render_order_migration_page() {
    if (!current_user_can('manage_options') || !class_exists('WooCommerce')) {
        return;
    }

    // A. Khởi tạo danh mục ánh xạ mã màu (Slug/HEX -> Tên tiếng Việt)
    $color_map = [];
    $terms = get_terms([
        'taxonomy'   => 'pa_color-text',
        'hide_empty' => false,
    ]);

    if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
        foreach ( $terms as $term ) {
            $color_map[ strtolower( trim( $term->slug ) ) ] = $term->name;
            $hex = get_term_meta( $term->term_id, 'pa_color_text_hex', true );
            if ( ! empty( $hex ) ) {
                $color_map[ strtolower( trim( $hex ) ) ] = $term->name;
            }
        }
    }

    // B. Xử lý khi Admin nhấn nút cập nhật (nạp POST & áp dụng Redirect tránh F5 lặp lại)
    if ( isset( $_POST['hn_migrate_orders_nonce'] ) && wp_verify_nonce( $_POST['hn_migrate_orders_nonce'], 'hn_migrate_orders_action' ) ) {
        $scan_results = hn_scan_affected_orders_helper( $color_map );
        
        // 1. Cập nhật toàn bộ đơn hàng bị lỗi
        if ( isset( $_POST['migrate_all'] ) ) {
            $updated_count = 0;
            foreach ( $scan_results as $o_data ) {
                $order = wc_get_order( $o_data['order_id'] );
                if ( $order ) {
                    $has_order_changes = false;
                    foreach ( $order->get_items() as $item ) {
                        $has_item_changes = false;
                        foreach ( $item->get_meta_data() as $meta ) {
                            if ( strpos( $meta->key, '(Màu)' ) !== false && ( is_string( $meta->value ) || is_numeric( $meta->value ) ) ) {
                                $val = trim( $meta->value );
                                // Chỉ convert nếu là mã màu HEX
                                if ( preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $val) ) {
                                    $val_lower = strtolower( $val );
                                    if ( isset( $color_map[ $val_lower ] ) ) {
                                        $item->update_meta_data( $meta->key, $color_map[ $val_lower ] );
                                        $has_item_changes = true;
                                        $updated_count++;
                                    }
                                }
                            }
                        }
                        if ( $has_item_changes ) {
                            $item->save();
                            $has_order_changes = true;
                        }
                    }
                    if ($has_order_changes) {
                        $order->save();
                    }
                }
            }
            wp_safe_redirect( admin_url( 'admin.php?page=hn-migrate-order-colors&success_all=' . $updated_count ) );
            exit;
            
        // 2. Cập nhật chỉ 1 đơn hàng cụ thể
        } elseif ( isset( $_POST['migrate_order_id'] ) ) {
            $target_order_id = intval( $_POST['migrate_order_id'] );
            $order = wc_get_order( $target_order_id );
            $updated_count = 0;
            if ( $order ) {
                $has_order_changes = false;
                foreach ( $order->get_items() as $item ) {
                    $has_item_changes = false;
                    foreach ( $item->get_meta_data() as $meta ) {
                        if ( strpos( $meta->key, '(Màu)' ) !== false && ( is_string( $meta->value ) || is_numeric( $meta->value ) ) ) {
                            $val = trim( $meta->value );
                            // Chỉ convert nếu là mã màu HEX
                            if ( preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $val) ) {
                                $val_lower = strtolower( $val );
                                if ( isset( $color_map[ $val_lower ] ) ) {
                                    $item->update_meta_data( $meta->key, $color_map[ $val_lower ] );
                                    $has_item_changes = true;
                                    $updated_count++;
                                }
                            }
                        }
                    }
                    if ( $has_item_changes ) {
                        $item->save();
                        $has_order_changes = true;
                    }
                }
                if ($has_order_changes) {
                    $order->save();
                }
            }
            wp_safe_redirect( admin_url( 'admin.php?page=hn-migrate-order-colors&success_single=' . $target_order_id . '&count=' . $updated_count ) );
            exit;
        }
    }

    // C. Hiển thị thông báo sau khi Redirect thành công
    if ( isset( $_GET['success_all'] ) ) {
        $count = intval( $_GET['success_all'] );
        echo '<div class="notice notice-success is-dismissible" style="margin: 20px 0;"><p><strong>✅ Thành công:</strong> Đã chuyển đổi thành công ' . $count . ' mã HEX thành tên màu cho toàn bộ đơn hàng cũ.</p></div>';
    } elseif ( isset( $_GET['success_single'] ) && isset( $_GET['count'] ) ) {
        $order_id = intval( $_GET['success_single'] );
        $count = intval( $_GET['count'] );
        echo '<div class="notice notice-success is-dismissible" style="margin: 20px 0;"><p><strong>✅ Thành công:</strong> Đã sửa lỗi màu HEX cho đơn hàng #' . $order_id . ' (' . $count . ' dòng thay đổi).</p></div>';
    }

    // D. Chạy quét danh sách đơn hàng bị ảnh hưởng thực tế (chỉ quét mã HEX)
    $affected_orders = hn_scan_affected_orders_helper( $color_map );
    ?>
    <div class="wrap">
        <h1 style="margin-bottom: 10px; font-size: 28px; font-weight: 600; color: #1d2327;">
            <?php esc_html_e('Quét và sửa đổi màu đơn hàng cũ', 'huy-product-wizard'); ?>
        </h1>
        <p class="description" style="margin-bottom: 25px; color: #646970; font-size: 14px;">
            <?php esc_html_e('Công cụ kiểm tra các đơn hàng cũ bị lưu mã HEX hoặc Slug thô thay vì tên màu, giúp bạn kiểm duyệt và chuyển đổi hàng loạt.', 'huy-product-wizard'); ?>
        </p>

        <?php if ( empty( $affected_orders ) ) : ?>
            <div class="notice notice-info inline" style="margin: 0; padding: 15px; border-radius: 6px; background: #fff; border-left: 4px solid #72aee6; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <p style="margin: 0; font-weight: 600; font-size: 14px; color: #1d2327;">🎉 Tuyệt vời! Không tìm thấy đơn hàng cũ nào bị lỗi mã màu HEX. Tất cả đã chính xác!</p>
            </div>
        <?php else : ?>
            <!-- Action bar để cập nhật toàn bộ -->
            <div style="margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; background: #fffcf4; border-left: 4px solid #dba617; padding: 20px; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <div>
                    <span style="font-weight: 600; color: #7f5f1a; font-size: 16px;">⚠️ Phát hiện <?php echo count( $affected_orders ); ?> đơn hàng cũ đang hiển thị mã HEX</span>
                    <p style="margin: 5px 0 0 0; color: #646970; font-size: 13px;">Dưới đây là danh sách chi tiết các giá trị mã màu HEX sẽ được convert sang tên màu tương ứng.</p>
                </div>
                <form method="post" onsubmit="return confirm('Bạn có chắc chắn muốn cập nhật tên màu cho toàn bộ đơn hàng bị lỗi không?');">
                    <?php wp_nonce_field('hn_migrate_orders_action', 'hn_migrate_orders_nonce'); ?>
                    <button type="submit" name="migrate_all" class="button button-primary button-large" style="background: #dba617; border-color: #c79510; color: #fff; text-shadow: none; box-shadow: none;">
                        ⚡ Cập nhật tất cả đơn hàng lỗi HEX
                    </button>
                </form>
            </div>

            <!-- Bảng chi tiết so sánh để kiểm tra -->
            <table class="wp-list-table widefat fixed striped posts" style="border-radius: 6px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05); background: #fff;">
                <thead>
                    <tr>
                        <th style="width: 12%; font-weight: 600;">Đơn hàng</th>
                        <th style="width: 18%; font-weight: 600;">Khách hàng</th>
                        <th style="width: 13%; font-weight: 600;">Trạng thái</th>
                        <th style="width: 44%; font-weight: 600;">Chi tiết cập nhật (Mã HEX ➔ Tên màu mới)</th>
                        <th style="width: 13%; font-weight: 600; text-align: right;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $affected_orders as $o_data ) : ?>
                        <tr style="vertical-align: top;">
                            <td>
                                <a href="<?php echo esc_url( $o_data['edit_url'] ); ?>" target="_blank" style="font-weight: 700; font-size: 14px; text-decoration: none;">
                                    #<?php echo esc_html( $o_data['order_number'] ); ?>
                                </a>
                            </td>
                            <td>
                                <strong><?php echo esc_html( $o_data['customer'] ); ?></strong>
                            </td>
                            <td>
                                <span style="display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: 600; text-transform: uppercase; background: #e5e5e5; color: #3c3c3c;">
                                    <?php echo esc_html( wc_get_order_status_name( $o_data['status'] ) ); ?>
                                </span>
                            </td>
                            <td>
                                <ul style="margin: 0; padding-left: 15px; list-style: disc;">
                                    <?php foreach ( $o_data['items'] as $item_info ) : ?>
                                        <li style="margin-bottom: 10px;">
                                            <span style="font-weight: 500; color: #1d2327;"><?php echo esc_html( $item_info['item_name'] ); ?></span>: 
                                            <br>
                                            <code style="font-size: 11px; background: #eaeaea; padding: 2px 4px; border-radius: 3px; color: #d63638;"><?php echo esc_html( $item_info['old_val'] ); ?></code> 
                                            ➔ 
                                            <strong style="color: #00a32a; background: #e3f2fd; padding: 2px 6px; border-radius: 3px; font-size: 12px;"><?php echo esc_html( $item_info['new_val'] ); ?></strong>
                                            <span style="color: #646970; font-size: 11px; margin-left: 5px;">(<?php echo esc_html( $item_info['meta_key'] ); ?>)</span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                            <td style="text-align: right; vertical-align: middle;">
                                <form method="post" onsubmit="return confirm('Cập nhật tên màu cho đơn hàng #<?php echo esc_attr( $o_data['order_number'] ); ?>?');">
                                    <?php wp_nonce_field('hn_migrate_orders_action', 'hn_migrate_orders_nonce'); ?>
                                    <input type="hidden" name="migrate_order_id" value="<?php echo esc_attr( $o_data['order_id'] ); ?>">
                                    <button type="submit" class="button button-secondary button-small" style="font-weight: 600;">
                                        Cập nhật
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php
}
add_filter( 'wc_product_has_unique_sku', '__return_false' );
add_filter( 'wc_product_has_unique_sku', '__return_false' );
									
									
									
									
									


// =======================================================
// GIỚI HẠN GHI CHÚ ĐƠN HÀNG (Customer provided note): TỐI ĐA 30 KÝ TỰ
// =======================================================
if (!defined('HN_ORDER_NOTE_MAX_LENGTH')) {
    define('HN_ORDER_NOTE_MAX_LENGTH', 30);
}

// 1. Giới hạn ngay trên ô nhập (trình duyệt không cho gõ quá 30 ký tự)
add_filter('woocommerce_checkout_fields', 'hn_limit_order_note_field', 99);
function hn_limit_order_note_field($fields)
{
    if (isset($fields['order']['order_comments'])) {
        $fields['order']['order_comments']['custom_attributes']['maxlength'] = HN_ORDER_NOTE_MAX_LENGTH;
    }
    return $fields;
}

// 2. Kiểm tra phía server (chặn trường hợp bị bỏ qua maxlength bằng cách sửa HTML/gửi request tay)
add_action('woocommerce_after_checkout_validation', 'hn_validate_order_note_length', 10, 2);
function hn_validate_order_note_length($data, $errors)
{
    $note = isset($data['order_comments']) ? trim((string)$data['order_comments']) : '';
    if ($note !== '' && mb_strlen($note, 'UTF-8') > HN_ORDER_NOTE_MAX_LENGTH) {
        $errors->add(
            'order_comments_too_long',
            sprintf('Ghi chú đơn hàng chỉ được nhập tối đa %d ký tự.', HN_ORDER_NOTE_MAX_LENGTH)
        );
    }
}

// 3. Bộ đếm ký tự bên dưới ô ghi chú (chạy lại sau mỗi lần WooCommerce load lại checkout bằng AJAX)
add_action('wp_footer', 'hn_order_note_counter_script', 120);
function hn_order_note_counter_script()
{
    if (!function_exists('is_checkout') || !is_checkout()) {
        return;
    }
    ?>
    <script type="text/javascript">
    jQuery(function($) {
        var MAX = <?php echo (int)HN_ORDER_NOTE_MAX_LENGTH; ?>;

        function setupNoteCounter() {
            var $note = $('#order_comments');
            if (!$note.length) return;

            $note.attr('maxlength', MAX);

            var $counter = $('#hn_order_note_counter');
            if (!$counter.length) {
                $counter = $('<small id="hn_order_note_counter" style="display:block;margin-top:4px;color:#888;text-align:right;"></small>');
                $note.after($counter);
            }

            function update() {
                var val = $note.val() || '';
                // Cắt nếu người dùng dán nội dung dài
                if (val.length > MAX) {
                    val = val.substring(0, MAX);
                    $note.val(val);
                }
                $counter.text(val.length + '/' + MAX + ' ký tự');
                $counter.css('color', val.length >= MAX ? '#d9534f' : '#888');
            }

            $note.off('input.hnNote keyup.hnNote').on('input.hnNote keyup.hnNote', update);
            update();
        }

        setupNoteCounter();
        $(document.body).on('updated_checkout', setupNoteCounter);
    });
    </script>
    <?php
}