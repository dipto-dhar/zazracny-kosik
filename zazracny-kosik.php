<?php
/*
Plugin Name: Zazracny Kosik Pro
Description: 5 Step AJAX WooCommerce Configurator - Developed by Dipto Dhar
Version: 6.0
Author: Dipto Dhar
*/

if (!defined('ABSPATH')) exit;

define('D_KOSIK_URL', plugin_dir_url(__FILE__));

/* =========================================================
LOAD ASSETS
========================================================= */
add_action('wp_enqueue_scripts', function () {

    wp_enqueue_style('d-kosik-style', D_KOSIK_URL . 'style.css', [], '6.1');
    wp_enqueue_script('d-kosik-script', D_KOSIK_URL . 'script.js', ['jquery'], '6.1', true);

    wp_localize_script('d-kosik-script', 'd_kosik', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'wc_ajax'  => WC_AJAX::get_endpoint("%%endpoint%%"),
        'nonce'    => wp_create_nonce('d_kosik_nonce')
    ]);
});

/* =========================================================
REGISTER CPTs
========================================================= */
add_action('init', function () {

    register_post_type('d_event', [
        'label' => 'Events',
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-star-filled',
        'supports' => ['title', 'editor', 'thumbnail'],
    ]);

    register_post_type('d_text_option', [
        'label' => 'Text Options',
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-edit',
        'supports' => ['title'],
    ]);

    register_post_type('d_gift', [
        'label' => 'Gifts',
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-gift',
        'supports' => ['title', 'thumbnail'],
    ]);

});

/* =========================================================
META BOXES
========================================================= */
add_action('add_meta_boxes', function () {

    add_meta_box('d_price_box', 'Gift Settings', function ($post) {

        $price = get_post_meta($post->ID, '_d_price', true);
        $woo_product = get_post_meta($post->ID, '_d_linked_product', true);

        ?>
        <p>
            <label>Price (€)</label><br>
            <input type="number" step="0.01" name="d_price" value="<?php echo esc_attr($price); ?>">
        </p>

        <p>
            <label>Linked Woo Product ID</label><br>
            <input type="number" name="d_linked_product" value="<?php echo esc_attr($woo_product); ?>">
        </p>
        <?php

    }, ['d_gift','d_text_option']);

});

/* =========================================================
SAVE META
========================================================= */
add_action('save_post', function ($post_id) {

    if (isset($_POST['d_price'])) {
        update_post_meta($post_id, '_d_price', sanitize_text_field($_POST['d_price']));
    }

    if (isset($_POST['d_linked_product'])) {
        update_post_meta($post_id, '_d_linked_product', intval($_POST['d_linked_product']));
    }

});

/* =========================================================
SHORTCODE
========================================================= */
add_shortcode('zazracny_kosik', function ($atts) {

    $atts = shortcode_atts(['product_id' => 0], $atts);
    $product = wc_get_product($atts['product_id']);
    if (!$product) return 'Invalid product.';

    ob_start();

    $base_price = $product->get_price();
?>

<div class="d-container" data-product="<?php echo esc_attr($product->get_id()); ?>">

<!-- HEADER -->
<div class="d-header">
    <h1>KOŠÍK</h1>
    <div class="d-progress">
        <div class="d-progress-step active" data-step="1">KROK 1<br><span>Vyberte udalosť</span></div>
        <div class="d-progress-arrow">›</div>
        <div class="d-progress-step" data-step="2">KROK 2<br><span>Zvoľte textový obsah</span></div>
        <div class="d-progress-arrow">›</div>
        <div class="d-progress-step" data-step="3">KROK 3<br><span>Vyberte si darček</span></div>
        <div class="d-progress-arrow">›</div>
        <div class="d-progress-step" data-step="4">KROK 4<br><span>Adresa doručenia</span></div>
        <div class="d-progress-arrow">›</div>
        <div class="d-progress-step" data-step="5">KROK 5<br><span>Platba a doručenie</span></div>
    </div>
</div>

<div class="d-layout">
<div class="d-main">

<!-- ===================== STEP 1 ===================== -->
<div class="d-step active" data-step="1">

<?php
$events = get_posts(['post_type'=>'d_event','numberposts'=>-1,'orderby'=>'menu_order','order'=>'ASC']);
foreach($events as $event):
    $thumb = get_the_post_thumbnail($event->ID, [120,120]);
    $desc  = get_the_excerpt($event->ID);
    if (!$desc) $desc = wp_trim_words(get_post_field('post_content', $event->ID), 20, '...');
?>
<div class="d-option" data-type="event" data-value="<?php echo esc_attr($event->post_title); ?>">
    <?php if ($thumb): ?>
    <div class="d-option-thumb"><?php echo $thumb; ?></div>
    <?php endif; ?>
    <div class="d-option-content">
        <div class="d-option-label"><?php echo esc_html($event->post_title); ?></div>
        <?php if ($desc): ?>
        <div class="d-option-desc"><?php echo esc_html($desc); ?></div>
        <?php endif; ?>
    </div>
    <button class="d-option-select-btn" type="button">Vybrať ›</button>
</div>
<?php endforeach; ?>

<button class="d-continue-btn d-next" type="button">Pokračovať na texty ›</button>
</div>

<!-- ===================== STEP 2 ===================== -->
<div class="d-step" data-step="2">

<div class="d-text-selection-wrapper">
    <div class="d-text-options">
        <div class="d-text-mode mode-own" data-mode="own">
            <div class="d-option-label">Mám vlastný text</div>
            <span class="d-text-arrow">›</span>
        </div>
        <div class="d-text-mode mode-write" data-mode="write">
            <div class="d-option-label">Napíšte mi text vy</div>
            <span class="d-text-arrow">›</span>
        </div>
    </div>

    <div id="d-own-text-area" class="d-text-area-content" style="display:none;">
        <div class="d-textarea-card">
            <label>Sem napíšte text listu</label>
            <textarea id="d-letter-text" placeholder="Milá Janka,&#10;&#10;Viem, že tento rok bol pre teba neobvyklý atď..."></textarea>
            <div class="d-textarea-footer">
                <span id="d-save-time"></span>
                <span><span id="d-word-count">0</span>/350 slov</span>
            </div>
        </div>
    </div>

    <div id="d-write-text-area" class="d-text-area-content" style="display:none;">
        <div class="d-info-box">
            Náš tím napíše pre vás krásny, personalizovaný text na mieru. Kontaktujeme vás po objednávke s ďalšími detailmi.
        </div>
    </div>
</div>

<div class="d-nav">
    <button class="d-prev" type="button">Späť</button>
    <button class="d-next" id="d-step2-next" type="button" disabled>Pokračovať na Darčeky ›</button>
</div>
</div>

<!-- ===================== STEP 3 ===================== -->
<div class="d-step" data-step="3">

<p class="d-gifts-title">Darčeky na doplnenie</p>

<?php
$gifts = get_posts(['post_type'=>'d_gift','numberposts'=>-1,'orderby'=>'menu_order','order'=>'ASC']);
foreach($gifts as $gift):
    $price = get_post_meta($gift->ID,'_d_price',true);
    $link  = get_post_meta($gift->ID,'_d_linked_product',true);
    $thumb = get_the_post_thumbnail($gift->ID, [120,100]);
    $is_free = (!$price || floatval($price) == 0);
?>
<div class="d-gift" data-id="<?php echo esc_attr($link); ?>" data-price="<?php echo esc_attr($price ?: 0); ?>">
    <div class="d-gift-thumb"><?php echo $thumb ?: '<div style="width:100px;height:88px;background:#333;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:10px;color:#999;">obrázok</div>'; ?></div>
    <div class="d-gift-label"><?php echo esc_html($gift->post_title); ?></div>
    <?php if ($is_free): ?>
    <button class="d-gift-free-btn" type="button">Zdarma ›</button>
    <?php else: ?>
    <button class="d-gift-price-btn" type="button">Pridať za <?php echo number_format(floatval($price),2,'.',''); ?> +</button>
    <?php endif; ?>
</div>
<?php endforeach; ?>

<button class="d-continue-btn d-next" type="button">Pokračovať na doručenie ›</button>
</div>

<!-- ===================== STEP 4 ===================== -->
<div class="d-step" data-step="4">
<input type="text" id="billing_first_name" placeholder="Meno">
<input type="text" id="billing_last_name" placeholder="Priezvisko">
<input type="text" id="billing_address_1" placeholder="Adresa">
<input type="text" id="billing_city" placeholder="Mesto">
<input type="text" id="billing_postcode" placeholder="PSČ">
<input type="text" id="billing_phone" placeholder="Telefón">
<input type="email" id="billing_email" placeholder="Email" required>
<div class="d-nav">
    <button class="d-prev" type="button">Späť</button>
    <button class="d-next" type="button">Pokračovať na platbu ›</button>
</div>
</div>

<!-- ===================== STEP 5 ===================== -->
<div class="d-step" data-step="5">
<form name="checkout" method="post" class="checkout">
<div id="payment" class="woocommerce-checkout-payment">
<?php
$available_gateways = WC()->payment_gateways()->get_available_payment_gateways();
if (!empty($available_gateways)) : ?>
<ul class="wc_payment_methods payment_methods methods">
<?php foreach ($available_gateways as $gateway) : ?>
<li class="wc_payment_method payment_method_<?php echo esc_attr($gateway->id); ?>">
    <input type="radio" name="payment_method" value="<?php echo esc_attr($gateway->id); ?>" <?php checked($gateway->chosen, true); ?> />
    <label><?php echo $gateway->get_title(); echo $gateway->get_icon(); ?></label>
    <?php if ($gateway->has_fields()) $gateway->payment_fields(); ?>
</li>
<?php endforeach; ?>
</ul>
<?php else : ?>
<p>Žiadne platobné metódy nie sú dostupné.</p>
<?php endif; ?>
</div>
<button type="submit" class="button alt">Zaplatiť teraz</button>
</form>
</div>

</div><!-- /.d-main -->

<!-- ===================== SIDEBAR ===================== -->
<div class="d-sidebar">

    <!-- Product / letter card -->
    <div class="d-sidebar-card">
        <span class="d-handmade-badge">Hand-Made</span>
        <div class="d-letter-preview">
            s milým, ahoj a Ty si to prijala ako skutočnú hrdinku. Tak tiež dokáže usmiernit, aj keď má v úsmeve diernu nasupo...
        </div>
        <div class="d-sidebar-product-title">Kaligrafický list písaný rukou</div>
        <div class="d-sidebar-stars">★★★★★ <span>5/5</span></div>
        <hr class="d-sidebar-divider">
        <p class="d-sidebar-contents-title">Obsah balíku</p>
        <div class="d-sidebar-item">
            <span>Ručne písaný list</span>
            <span class="d-sidebar-check">&#10003;</span>
        </div>
        <div class="d-sidebar-item">
            <span>Farebná tlač A4</span>
            <span class="d-sidebar-check">&#10003;</span>
        </div>
        <div class="d-sidebar-item">
            <span>Obálka s pečaťou</span>
            <span class="d-sidebar-check">&#10003;</span>
        </div>
        <div class="d-sidebar-price-row">
            <span class="d-sidebar-price-label">Cena</span>
            <span class="d-sidebar-price-value"><?php echo number_format(floatval($base_price),2,'.',''); ?>€</span>
        </div>
    </div>

    <!-- Selected gift preview (dynamic) -->
    <div id="d-sidebar-selected-gifts"></div>

    <!-- Default upsell gift (first free gift) -->
    <?php
    $upsell_gifts = get_posts(['post_type'=>'d_gift','numberposts'=>1,'meta_key'=>'_d_price','meta_value'=>0,'meta_compare'=>'<=']);
    if (!$upsell_gifts) $upsell_gifts = get_posts(['post_type'=>'d_gift','numberposts'=>1]);
    if ($upsell_gifts):
        $ug = $upsell_gifts[0];
        $ug_thumb = get_the_post_thumbnail($ug->ID, [72,66]);
        $ug_desc  = wp_trim_words(get_post_field('post_content', $ug->ID), 10, '...');
    ?>
    <div class="d-sidebar-gift-card">
        <div class="d-sidebar-gift-inner">
            <?php if ($ug_thumb): ?>
            <div style="width:72px;height:66px;border-radius:10px;overflow:hidden;flex-shrink:0;"><?php echo $ug_thumb; ?></div>
            <?php endif; ?>
            <div class="d-sidebar-gift-info">
                <div class="d-sidebar-gift-name">+ Darček navyše</div>
                <div class="d-sidebar-gift-desc"><?php echo esc_html($ug->post_title); ?><?php if ($ug_desc): ?>, <?php echo esc_html($ug_desc); ?><?php endif; ?></div>
            </div>
        </div>
        <div class="d-sidebar-gift-price-row">
            <span class="d-sidebar-gift-price-label">Cena</span>
            <button class="d-sidebar-gift-free-btn" type="button">Zdarma ›</button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Total -->
    <div class="d-sidebar-total-block" id="d-sidebar-total-block" style="display:none;">
        <div class="d-sidebar-total-excl" id="d-sidebar-total-excl"></div>
        <div class="d-sidebar-total-row">
            <span class="d-total-label">Cena</span>
            <span class="d-total-value">€ <span id="d-total-price"><?php echo number_format(floatval($base_price),2,'.',''); ?></span></span>
        </div>
    </div>

</div><!-- /.d-sidebar -->

</div><!-- /.d-layout -->
</div><!-- /.d-container -->

<?php
return ob_get_clean();
});

/* =========================================================
LOGGING FUNCTION
========================================================= */
function d_kosik_log($message) {
    $log_file = WP_CONTENT_DIR . '/zazracny-kosik-debug.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] " . (is_array($message) || is_object($message) ? json_encode($message) : $message) . "\n";
    error_log($log_message, 3, $log_file);
}

/* =========================================================
CAPTURE WC CHECKOUT DATA
========================================================= */
add_action('woocommerce_checkout_process', function() {
    d_kosik_log('=== WooCommerce Checkout Process Started ===');
    d_kosik_log('POST data: ' . json_encode($_POST));
    d_kosik_log('Cart contents count: ' . WC()->cart->get_cart_contents_count());
    d_kosik_log('Cart total: ' . WC()->cart->get_total());
}, 1);

/* Capture checkout errors */
add_action('woocommerce_after_checkout_validation', function($posted_data, $errors) {
    d_kosik_log('=== Checkout Validation ===');
    d_kosik_log('Errors count: ' . count($errors->get_error_messages()));
    foreach($errors->get_error_messages() as $error) {
        d_kosik_log('Validation Error: ' . $error);
    }
}, 10, 2);

/* =========================================================
AJAX CREATE CART
========================================================= */
add_action('wp_ajax_d_create_order','d_create_order');
add_action('wp_ajax_nopriv_d_create_order','d_create_order');

function d_create_order(){

d_kosik_log('=== d_create_order called ===');
d_kosik_log('POST data: ' . json_encode($_POST));

check_ajax_referer('d_kosik_nonce','nonce');

if(empty($_POST['product_id']) || empty($_POST['event'])){
    d_kosik_log('ERROR: Missing required fields - product_id=' . $_POST['product_id'] . ', event=' . $_POST['event']);
    wp_send_json_error(['message' => 'Missing required fields']);
    return;
}

WC()->cart->empty_cart();
d_kosik_log('Cart emptied');

$product_id=intval($_POST['product_id']);
$event=sanitize_text_field($_POST['event']);
$text=sanitize_textarea_field($_POST['text']);
$gifts=isset($_POST['gifts']) ? (array)$_POST['gifts'] : [];

d_kosik_log('Parameters - product_id: ' . $product_id . ', event: ' . $event . ', gifts count: ' . count($gifts));

try {
    $product = wc_get_product($product_id);
    if (!$product) {
        d_kosik_log('ERROR: Product not found - product_id: ' . $product_id);
        wp_send_json_error(['message' => 'Product not found']);
        return;
    }

    d_kosik_log('Product found: ' . $product->get_name());

    $cart_item_data = [
        'Event' => $event,
        'Text' => $text
    ];

    $added = WC()->cart->add_to_cart($product_id, 1, 0, [], $cart_item_data);
    d_kosik_log('Main product added to cart: ' . ($added ? 'SUCCESS' : 'FAILED'));

    if (!empty($gifts)) {
        foreach ($gifts as $gift_id) {
            if ($gift_id) {
                $gift_product = wc_get_product(intval($gift_id));
                if ($gift_product) {
                    $gift_added = WC()->cart->add_to_cart(intval($gift_id), 1);
                    d_kosik_log('Gift added: ' . $gift_id . ' - ' . ($gift_added ? 'SUCCESS' : 'FAILED'));
                } else {
                    d_kosik_log('Gift product not found: ' . $gift_id);
                }
            }
        }
    }

    d_kosik_log('Cart total: ' . WC()->cart->get_total());
    d_kosik_log('Cart items count: ' . WC()->cart->get_cart_contents_count());

    wp_send_json_success(['message' => 'Cart created successfully', 'cart_count' => WC()->cart->get_cart_contents_count()]);
} catch (Exception $e) {
    d_kosik_log('EXCEPTION: ' . $e->getMessage());
    wp_send_json_error(['message' => $e->getMessage()]);
}
}