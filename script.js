jQuery(function ($) {

    /* ==============================
       GLOBAL STATE
    ============================== */

    let state = {
        step: 1,
        product_id: $('.d-container').data('product'),
        base_price: parseFloat($('#d-total-price').text()) || 0,
        event: null,
        text: '',
        text_mode: null,
        gifts: [],
        gift_total: 0,
        billing_first_name: '',
        billing_last_name: '',
        billing_address_1: '',
        billing_city: '',
        billing_postcode: '',
        billing_phone: ''
    };

    /* ==============================
       STEP ENGINE
    ============================== */

    function showStep(step) {

        state.step = step;

        $('.d-step').removeClass('active').hide();
        $('.d-step[data-step="' + step + '"]').addClass('active').fadeIn(200);

        $('.d-progress-step').removeClass('active done');
        for (let i = 1; i < step; i++) {
            $('.d-progress-step[data-step="' + i + '"]').addClass('done');
        }
        $('.d-progress-step[data-step="' + step + '"]').addClass('active');

        $('html, body').animate({ scrollTop: $('.d-container').offset().top - 80 }, 300);

        // Show total on step 3+
        if (step >= 3) {
            updateTotal();
            $('#d-sidebar-total-block').show();
        }
    }

    $(document).on('click', '.d-next', function () {
        if ($(this).prop('disabled')) return;
        if (state.step === 4) {
            if (!validateAddress()) return;
            // Save address data
            state.billing_first_name = $('#billing_first_name').val();
            state.billing_last_name = $('#billing_last_name').val();
            state.billing_address_1 = $('#billing_address_1').val();
            state.billing_city = $('#billing_city').val();
            state.billing_postcode = $('#billing_postcode').val();
            state.billing_phone = $('#billing_phone').val();
        }
        showStep(state.step + 1);
    });

    $(document).on('click', '.d-prev', function () {
        showStep(state.step - 1);
    });

    /* ==============================
       EVENT SELECTION
    ============================== */

    $(document).on('click', '.d-option-select-btn', function (e) {
        e.stopPropagation();
        var $option = $(this).closest('.d-option[data-type="event"]');
        $('.d-option[data-type="event"]').removeClass('selected');
        $option.addClass('selected');
        state.event = $option.data('value');
        $('.d-option[data-type="event"] .d-option-select-btn').text('Vybrať ›');
        $(this).text('Vybraté ✓');
    });

    $(document).on('click', '.d-option[data-type="event"]', function (e) {
        if ($(e.target).closest('.d-option-select-btn').length) { return; }
        $('.d-option[data-type="event"]').removeClass('selected');
        $(this).addClass('selected');
        state.event = $(this).data('value');
        $('.d-option[data-type="event"] .d-option-select-btn').text('Vybrať ›');
        $(this).find('.d-option-select-btn').text('Vybraté ✓');
    });

    /* ==============================
       TEXT MODE SELECTION
    ============================== */

    $(document).on('click', '.d-text-mode', function () {

        $('.d-text-mode').removeClass('selected');
        $(this).addClass('selected');

        let mode = $(this).data('mode');
        state.text_mode = mode;

        if (mode === 'own') {
            $('#d-own-text-area').slideDown(200);
            $('#d-write-text-area').slideUp(200);
            // Only enable continue if text has been typed
            if (state.text.length > 0) {
                $('#d-step2-next').prop('disabled', false);
            }
        } else {
            $('#d-write-text-area').slideDown(200);
            $('#d-own-text-area').slideUp(200);
            state.text = '[Napíšte mi text vy]';
            $('#d-step2-next').prop('disabled', false);
        }
    });

    /* ==============================
       TEXTAREA INPUT + WORD COUNT
    ============================== */

    $('#d-letter-text').on('input', function () {

        state.text = $(this).val();

        // Word count
        let words = state.text.trim() === '' ? 0 : state.text.trim().split(/\s+/).length;
        $('#d-word-count').text(words);

        // Save timestamp
        let now = new Date();
        let hh = String(now.getHours()).padStart(2,'0');
        let mm = String(now.getMinutes()).padStart(2,'0');
        $('#d-save-time').text('Uložené ' + hh + ':' + mm);

        // Enable continue once typing starts
        if (state.text.length > 0) {
            $('#d-step2-next').prop('disabled', false);
        }
    });

    /* ==============================
       GIFTS SYSTEM
    ============================== */

    function toggleGift($gift) {
        var gift_id = $gift.data('id');
        var price   = parseFloat($gift.data('price')) || 0;
        var is_free = (price === 0);

        $gift.toggleClass('selected');

        if ($gift.hasClass('selected')) {
            state.gifts.push(gift_id);
            state.gift_total += price;
            if (is_free) {
                $gift.find('.d-gift-free-btn').text('Pridane ✓');
            } else {
                $gift.find('.d-gift-price-btn').text('Pridane za ' + price.toFixed(2) + ' -');
            }
        } else {
            state.gifts = state.gifts.filter(function(id) { return id !== gift_id; });
            state.gift_total -= price;
            if (is_free) {
                $gift.find('.d-gift-free-btn').text('Zdarma');
            } else {
                $gift.find('.d-gift-price-btn').text('Pridat za ' + price.toFixed(2) + ' +');
            }
        }

        updateTotal();
    }

    $(document).on('click', '.d-gift-price-btn, .d-gift-free-btn', function (e) {
        e.stopPropagation();
        toggleGift($(this).closest('.d-gift'));
    });

    $(document).on('click', '.d-gift', function (e) {
        if ($(e.target).closest('.d-gift-price-btn, .d-gift-free-btn').length) { return; }
        toggleGift($(this));
    });

    function updateTotal() {
        let total = state.base_price + state.gift_total;
        $('#d-total-price').text(total.toFixed(2));
    }

    /* ==============================
       ADDRESS VALIDATION
    ============================== */

    function validateAddress() {

        let required = [
            '#billing_first_name',
            '#billing_last_name',
            '#billing_address_1',
            '#billing_city',
            '#billing_postcode',
            '#billing_phone'
        ];

        let valid = true;

        required.forEach(function (field) {
            if ($(field).val().trim() === '') {
                $(field).addClass('d-error');
                valid = false;
            } else {
                $(field).removeClass('d-error');
            }
        });

        if (!valid) {
            alert('Prosím vyplňte všetky povinné polia.');
        }

        return valid;
    }

    /* ==============================
       CREATE CART (AJAX)
    ============================== */

    function createCart(callback) {

        if (!state.product_id) {
            alert('Chyba: Product ID nie je dostupné.');
            console.error('createCart: Product ID missing');
            return;
        }

        console.log('createCart: Starting with state:', state);

        $.post(d_kosik.ajax_url, {
            action: 'd_create_order',
            nonce: d_kosik.nonce,
            product_id: state.product_id,
            event: state.event,
            text: state.text,
            gifts: state.gifts
        })
        .done(function (response) {
            console.log('createCart: Response received:', response);
            if (response.success) {
                console.log('createCart: SUCCESS - Cart created');
                callback();
            } else {
                console.error('createCart: FAILED -', response.data);
                alert('Chyba pri vytváraní košíka: ' + (response.data?.message || 'Neznáma chyba'));
            }
        })
        .fail(function (jqXHR, textStatus, errorThrown) {
            console.error('createCart: AJAX FAILED:', {jqXHR, textStatus, errorThrown});
            console.error('Response text:', jqXHR.responseText);
            alert('Chyba servera pri vytváraní košíka: ' + textStatus);
        });
    }

    /* ==============================
       FINAL PAYMENT SUBMIT
    ============================== */

    $(document).on('submit', 'form.checkout', function (e) {

        e.preventDefault();

        console.log('=== Checkout form submitted ===');
        console.log('State:', state);

        if (!state.event) {
            console.error('checkout: Event not selected');
            alert('Prosím vyberte udalosť.');
            showStep(1);
            return;
        }

        console.log('checkout: Creating cart before checkout...');

        createCart(function () {

            console.log('checkout: Cart created, proceeding to checkout');
            console.log('checkout: Address data -', {
                first_name: state.billing_first_name,
                last_name: state.billing_last_name,
                address: state.billing_address_1,
                city: state.billing_city,
                postcode: state.billing_postcode,
                phone: state.billing_phone
            });

            // Prepare checkout data with billing address - send directly, not wrapped in post_data
            let checkoutParams = $.param({
                'billing_first_name': state.billing_first_name,
                'billing_last_name': state.billing_last_name,
                'billing_address_1': state.billing_address_1,
                'billing_city': state.billing_city,
                'billing_postcode': state.billing_postcode,
                'billing_phone': state.billing_phone,
                'billing_email': state.billing_email || '',
                'billing_country': 'SK',
                'payment_method': $('input[name="payment_method"]:checked').val()
            });

            console.log('checkout: Checkout params:', checkoutParams);
            console.log('checkout: WC AJAX URL:', d_kosik.wc_ajax.replace('%%endpoint%%', 'checkout'));

            $.ajax({
                type: 'POST',
                url: d_kosik.wc_ajax.replace('%%endpoint%%', 'checkout'),
                data: checkoutParams,
                dataType: 'json',
                success: function (result) {
                    console.log('checkout: AJAX success response:', result);
                    if (result.result === 'success') {
                        console.log('checkout: SUCCESS - Redirecting to:', result.redirect);
                        window.location = result.redirect;
                    } else {
                        console.log('checkout: FAILED - result.result is not success:', result.result);
                        console.log('Full result object:', JSON.stringify(result, null, 2));
                        if (result.messages) {
                            console.log('checkout: Messages:', result.messages);
                            $('.woocommerce-NoticeGroup').remove();
                            $('.d-step[data-step="5"]').prepend(result.messages);
                        } else if (result.error) {
                            console.error('checkout: Error message:', result.error);
                            alert('Chyba pri spracovaní objednávky: ' + result.error);
                        } else {
                            alert('Chyba pri spracovaní objednávky: Neznáma chyba');
                        }
                    }
                },
                error: function (xhr, status, error) {
                    console.error('checkout: AJAX ERROR', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText,
                        responseJSON: xhr.responseJSON,
                        statusCode: xhr.status
                    });
                    alert('Chyba servera: ' + error);
                }
            });
        });
    });

});