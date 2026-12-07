<?php
/**
 * Plugin Name: Demo 159785 — Sample Community Association site helpers
 * Description: Events post type, multilingual fonts/styles, Polylang ↔ Paid Member Subscriptions page mapping, test-payment label. Demo only (local).
 */
if (!defined('ABSPATH')) { exit; }

/* ---------- Small i18n helper (3 languages, current Polylang language) ---------- */
function d159_lang() {
    return function_exists('pll_current_language') ? (pll_current_language('slug') ?: 'en') : 'en';
}
function d159_t($en, $hi, $ko) {
    $l = d159_lang();
    return $l === 'hi' ? $hi : ($l === 'ko' ? $ko : $en);
}

/* ---------- Events post type ---------- */
add_action('init', function () {
    register_post_type('n2j_event', [
        'labels' => [
            'name' => 'Events', 'singular_name' => 'Event', 'add_new_item' => 'Add New Event',
            'edit_item' => 'Edit Event', 'all_items' => 'All Events',
        ],
        'public' => true,
        'has_archive' => false, // Events pages per language list the events ([d159_events])
        'rewrite' => ['slug' => 'event', 'with_front' => false],
        'menu_icon' => 'dashicons-calendar-alt',
        'menu_position' => 5,
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail'],
        'show_in_rest' => false, // classic edit screen: Polylang 'Languages' box + date/venue box side by side
    ]);
});

add_action('add_meta_boxes', function () {
    add_meta_box('d159_event', 'Event details (date · venue)', function ($post) {
        wp_nonce_field('d159_event', 'd159_event_nonce');
        $date = get_post_meta($post->ID, '_event_date', true);
        $time = get_post_meta($post->ID, '_event_time', true);
        $venue = get_post_meta($post->ID, '_event_venue', true);
        echo '<p><label>Date <input type="date" name="d159_event_date" value="' . esc_attr($date) . '"></label> ';
        echo '<label>Time <input type="text" name="d159_event_time" placeholder="18:00 – 21:00" value="' . esc_attr($time) . '"></label></p>';
        echo '<p><label>Venue <input type="text" class="widefat" name="d159_event_venue" value="' . esc_attr($venue) . '"></label></p>';
    }, 'n2j_event', 'normal', 'high');
});
add_action('save_post_n2j_event', function ($id) {
    if (!isset($_POST['d159_event_nonce']) || !wp_verify_nonce($_POST['d159_event_nonce'], 'd159_event')) { return; }
    if (!current_user_can('edit_post', $id)) { return; }
    foreach (['date', 'time', 'venue'] as $k) {
        if (isset($_POST['d159_event_' . $k])) {
            update_post_meta($id, '_event_' . $k, sanitize_text_field(wp_unslash($_POST['d159_event_' . $k])));
        }
    }
});
// Admin list column
add_filter('manage_n2j_event_posts_columns', function ($c) { $c['event_date'] = 'Event date'; return $c; });
add_action('manage_n2j_event_posts_custom_column', function ($col, $id) {
    if ($col === 'event_date') { echo esc_html(get_post_meta($id, '_event_date', true)); }
}, 10, 2);



function d159_event_meta_html($id) {
    $date = get_post_meta($id, '_event_date', true);
    $time = get_post_meta($id, '_event_time', true);
    $venue = get_post_meta($id, '_event_venue', true);
    $h = '<ul class="d159-event-meta">';
    if ($date) {
        $h .= '<li><span>' . esc_html(d159_t('Date', 'दिनांक', '날짜')) . '</span> ' . esc_html(date_i18n(get_option('date_format'), strtotime($date))) . ($time ? ' · ' . esc_html($time) : '') . '</li>';
    }
    if ($venue) {
        $h .= '<li><span>' . esc_html(d159_t('Venue', 'स्थान', '장소')) . '</span> ' . esc_html($venue) . '</li>';
    }
    return $h . '</ul>';
}
add_filter('the_content', function ($c) {
    if (get_post_type() === 'n2j_event' && in_the_loop()) {
        return d159_event_meta_html(get_the_ID()) . $c;
    }
    return $c;
});


// Members never see the WordPress toolbar on the public site
add_filter('show_admin_bar', function ($show) { return current_user_can('edit_posts') ? $show : false; });

/* ---------- Home page lists ---------- */
add_shortcode('d159_events', function ($a) {
    $a = shortcode_atts(['n' => 3], $a);
    $q = new WP_Query(['post_type' => 'n2j_event', 'posts_per_page' => (int) $a['n'], 'meta_key' => '_event_date', 'orderby' => 'meta_value', 'order' => 'ASC']);
    $h = '<div class="d159-cards">';
    while ($q->have_posts()) {
        $q->the_post();
        $date = get_post_meta(get_the_ID(), '_event_date', true);
        $ts = $date ? strtotime($date) : 0;
        $h .= '<a class="d159-card d159-event" href="' . esc_url(get_permalink()) . '">';
        if ($ts) {
            $h .= '<span class="d159-date"><b>' . esc_html(date_i18n('j', $ts)) . '</b>' . esc_html(date_i18n('M Y', $ts)) . '</span>';
        }
        $h .= '<span class="d159-card-body"><strong>' . esc_html(get_the_title()) . '</strong><em>' . esc_html(get_post_meta(get_the_ID(), '_event_venue', true)) . '</em></span></a>';
    }
    wp_reset_postdata();
    return $h . '</div>';
});
add_shortcode('d159_notices', function ($a) {
    $a = shortcode_atts(['n' => 3], $a);
    $q = new WP_Query(['post_type' => 'post', 'posts_per_page' => (int) $a['n']]);
    $h = '<ul class="d159-notices">';
    while ($q->have_posts()) {
        $q->the_post();
        $h .= '<li><a href="' . esc_url(get_permalink()) . '"><time>' . esc_html(get_the_date()) . '</time> ' . esc_html(get_the_title()) . '</a></li>';
    }
    wp_reset_postdata();
    return $h . '</ul>';
});

/* ---------- Paid Member Subscriptions: per-language pages + demo labels ---------- */
add_filter('option_pms_general_settings', function ($s) {
    if (!is_array($s) || !function_exists('pll_get_post') || is_admin()) { return $s; }
    foreach (['register_page', 'login_page', 'account_page', 'lost_password_page'] as $k) {
        if (!empty($s[$k]) && $s[$k] != '-1') {
            $tr = pll_get_post((int) $s[$k]);
            if ($tr) { $s[$k] = $tr; }
        }
    }
    return $s;
});
add_filter('pms_payment_gateway_manual_display_name_user', function () {
    return d159_t('Test payment (demo — no real charge)', 'परीक्षण भुगतान (डेमो — कोई वास्तविक शुल्क नहीं)', '시험 결제 (데모 — 실제 결제 없음)');
});
add_filter('pms_payment_gateway_manual_display_name_admin', function () { return 'Test / Offline payment (demo)'; });

/* ---------- Fonts & styles ---------- */
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('d159-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Noto+Sans+Devanagari:wght@400;600;700&family=Noto+Sans+KR:wght@400;600;700&display=swap', [], null);
    wp_register_style('d159', false, [], '1');
    wp_enqueue_style('d159');
    wp_add_inline_style('d159', d159_css());
}, 20);

function d159_css() {
    return <<<'CSS'
:root{--d-ink:#1b2a3a;--d-navy:#1d3557;--d-accent:#e76f51;--d-soft:#f5f3ee;--d-line:#e4e0d8;--d-muted:#5b6673}
body,button,input,select,textarea,.ast-container,.main-header-menu,.entry-content{font-family:Inter,"Noto Sans KR","Noto Sans Devanagari",system-ui,sans-serif!important;color:var(--d-ink)}
html[lang^="hi"] body,html[lang^="hi"] body *:not(.dashicons):not([class*="ast-icon"]){font-family:"Noto Sans Devanagari",Inter,sans-serif!important}
html[lang^="hi"] body{line-height:1.8}
html[lang^="ko"] body,html[lang^="ko"] body *:not(.dashicons):not([class*="ast-icon"]){font-family:"Noto Sans KR",Inter,sans-serif!important;word-break:keep-all}
h1,h2,h3,h4{color:var(--d-navy);letter-spacing:-.01em}
.site-title a,.site-title a:hover{color:var(--d-navy)!important;font-weight:700}
.main-header-bar{border-bottom:1px solid var(--d-line)}
.main-header-menu .menu-link{font-weight:600}
.main-header-menu .pll-parent-menu-item>.menu-link,.main-header-menu .lang-item>.menu-link{color:var(--d-accent)!important}
.lang-item.current-lang>.menu-link{text-decoration:underline;text-underline-offset:4px}
a{color:var(--d-navy)}
.d159-hero{background:linear-gradient(135deg,#1d3557 0%,#2a5d7c 55%,#e76f51 140%);color:#fff;border-radius:20px;padding:72px 48px;position:relative;overflow:hidden;margin:8px 0 40px}
.d159-hero:after{content:"";position:absolute;right:-80px;top:-80px;width:320px;height:320px;border-radius:50%;border:36px solid rgba(255,255,255,.08)}
.d159-hero:before{content:"";position:absolute;right:120px;bottom:-120px;width:240px;height:240px;border-radius:50%;background:rgba(231,111,81,.35)}
.d159-hero h1{color:#fff;font-size:clamp(30px,4.4vw,50px);line-height:1.2;margin:0 0 16px;max-width:760px;position:relative;z-index:1}
.d159-hero p{font-size:clamp(16px,1.6vw,19px);max-width:640px;opacity:.92;position:relative;z-index:1}
.d159-btns{display:flex;flex-wrap:wrap;gap:12px;margin-top:28px;position:relative;z-index:1}
.d159-btn{display:inline-block;padding:14px 26px;border-radius:999px;font-weight:700;text-decoration:none!important;background:var(--d-accent);color:#fff!important}
.d159-btn.ghost{background:transparent;border:2px solid rgba(255,255,255,.8)}
.d159-btn.dark{background:var(--d-navy)}
.d159-section{margin:48px 0}
.d159-section h2{font-size:28px;margin-bottom:18px}
.d159-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
.d159-box{background:var(--d-soft);border:1px solid var(--d-line);border-radius:16px;padding:26px}
.d159-box h3{font-size:20px;margin:10px 0 8px}
.d159-box p{margin:0;color:var(--d-muted)}
.d159-ico{width:44px;height:44px;border-radius:12px;background:var(--d-navy);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:20px}
.d159-box:nth-child(2) .d159-ico{background:var(--d-accent)}
.d159-box:nth-child(3) .d159-ico{background:#2a9d8f}
.d159-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.d159-card{display:flex;gap:16px;align-items:center;padding:18px;border:1px solid var(--d-line);border-radius:16px;background:#fff;text-decoration:none!important;color:var(--d-ink)!important;transition:box-shadow .2s,transform .2s}
.d159-card:hover{box-shadow:0 10px 24px rgba(29,53,87,.12);transform:translateY(-2px)}
.d159-date{flex:0 0 72px;height:72px;border-radius:14px;background:var(--d-navy);color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:12px;text-transform:uppercase}
.d159-date b{font-size:26px;line-height:1}
.d159-card-body strong{display:block;font-size:16px;line-height:1.35}
.d159-card-body em{display:block;font-style:normal;color:var(--d-muted);font-size:14px;margin-top:4px}
.d159-notices{list-style:none;margin:0;padding:0;border-top:1px solid var(--d-line)}
.d159-notices li{border-bottom:1px solid var(--d-line)}
.d159-notices a{display:block;padding:14px 4px;text-decoration:none}
.d159-notices time{display:inline-block;min-width:130px;color:var(--d-muted);font-size:14px}
.d159-event-meta{list-style:none;margin:0 0 24px;padding:16px 20px;background:var(--d-soft);border-radius:12px;border:1px solid var(--d-line)}
.d159-event-meta li{margin:4px 0}.d159-event-meta span{display:inline-block;min-width:70px;font-weight:700;color:var(--d-navy)}
.d159-fees{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin:24px 0}
.d159-fee{border:2px solid var(--d-line);border-radius:16px;padding:24px;background:#fff}
.d159-fee.hl{border-color:var(--d-accent)}
.d159-fee .amt{font-size:30px;font-weight:700;color:var(--d-navy)}
.d159-note{background:#fff7f3;border-left:4px solid var(--d-accent);padding:14px 18px;border-radius:8px;margin:20px 0;font-size:15px}
.d159-demo-bar{background:var(--d-navy);color:#fff;font-size:13px;padding:6px 24px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.d159-langs{display:flex;gap:6px}.d159-langs a{color:#fff!important;text-decoration:none!important;padding:5px 12px;border-radius:999px;border:1px solid rgba(255,255,255,.35);font-weight:600;font-size:14px;line-height:1.2}
.d159-langs a.on{background:var(--d-accent);border-color:var(--d-accent)}.d159-langs a:hover{background:rgba(255,255,255,.15)}
.single-n2j_event .entry-meta,.entry-meta .posted-by,.entry-meta .ast-author-meta{display:none!important}
.entry-content ul.d159-notices{margin-left:0}.d159-notices a{text-decoration:none!important}.d159-notices a:hover{color:var(--d-accent)}
.site-footer .ast-container,.ast-small-footer{padding-left:16px;padding-right:16px}
#pms_register-form,.pms-form{background:var(--d-soft);border:1px solid var(--d-line);border-radius:16px;padding:24px}
.pms-form input[type=submit],.pms-form button,#pms_register-form input[type=submit]{background:var(--d-accent)!important;border-radius:999px!important;padding:12px 28px!important;font-weight:700}
.ast-separate-container .ast-article-single,.ast-separate-container .ast-article-post{border-radius:16px}
@keyframes d159menu{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:none}}@keyframes d159fade{from{opacity:0}to{opacity:1}}
.ast-main-header-nav-open .ast-mobile-header-content,.toggled .ast-mobile-header-content{animation:d159menu .24s cubic-bezier(.2,.7,.2,1) both}
@media (prefers-reduced-motion:reduce){.ast-main-header-nav-open .ast-mobile-header-content,.toggled .ast-mobile-header-content{animation:d159fade .18s linear both}.d159-card{transition:none}}
@media (max-width:921px){.d159-demo-bar{justify-content:center;padding:6px 12px;text-align:center}.d159-grid,.d159-cards{grid-template-columns:1fr}.d159-hero{padding:48px 24px;border-radius:16px}.d159-fees{grid-template-columns:1fr}.d159-notices time{display:block;min-width:0}}
CSS;
}

// Top bar on every page: demo note + language switcher (always visible, also on phones)
add_action('wp_body_open', function () {
    echo '<div class="d159-demo-bar"><span>' . esc_html(d159_t('Demo site — sample content only. Payments are test payments.', 'डेमो साइट — केवल नमूना सामग्री। भुगतान परीक्षण भुगतान हैं।', '시연용 사이트 — 예시 내용입니다. 결제는 시험 결제입니다.')) . '</span>';
    if (function_exists('pll_the_languages')) {
        echo '<nav class="d159-langs" aria-label="Language">';
        foreach (pll_the_languages(['raw' => 1, 'hide_if_no_translation' => 0]) as $l) {
            printf('<a href="%s" lang="%s" hreflang="%s"%s>%s</a>', esc_url($l['url']), esc_attr($l['locale']), esc_attr($l['locale']), $l['current_lang'] ? ' class="on" aria-current="true"' : '', esc_html($l['name']));
        }
        echo '</nav>';
    }
    echo '</div>';
});

// Plan names in the current language (plans are stored once, in English)
add_filter('pms_subscription_plan_output', function ($html) {
    $map = [
        'Regular member (annual)' => d159_t('Regular member (annual)', 'साधारण सदस्य (वार्षिक)', '정회원 (연회비)'),
        'Life member — one-time membership fee, no expiry.' => d159_t('Life member — one-time membership fee, no expiry.', 'आजीवन सदस्य — एकमुश्त सदस्यता शुल्क, कोई समाप्ति नहीं।', '평생회원 — 한 번 내는 회비, 만료 없음.'),
        'Regular member — annual membership fee.' => d159_t('Regular member — annual membership fee.', 'साधारण सदस्य — वार्षिक सदस्यता शुल्क।', '정회원 — 1년 회비.'),
        'Life member' => d159_t('Life member', 'आजीवन सदस्य', '평생회원'),
    ];
    return strtr($html, $map);
});

/* ---------- Front-end strings of Paid Member Subscriptions in hi / ko ----------
 * The plugin ships no Hindi/Korean language pack. A real build would use Loco Translate (free);
 * for the demo the visible form/account strings are mapped here. */
add_filter('gettext_paid-member-subscriptions', function ($tr, $text) {
    static $m = null;
    $l = d159_lang();
    if ($l === 'en' || is_admin()) { return $tr; }
    if ($m === null) {
        $m = [
            'Username *' => ['उपयोगकर्ता नाम *', '아이디 *'],
            'Username' => ['उपयोगकर्ता नाम', '아이디'],
            'E-mail *' => ['ईमेल *', '이메일 *'],
            'E-mail' => ['ईमेल', '이메일'],
            'First Name' => ['पहला नाम', '이름'],
            'Last Name' => ['उपनाम', '성'],
            'Password *' => ['पासवर्ड *', '비밀번호 *'],
            'Repeat Password *' => ['पासवर्ड दोबारा लिखें *', '비밀번호 확인 *'],
            'Register' => ['पंजीकरण करें', '가입하기'],
            'Payment Method' => ['भुगतान का तरीका', '결제 수단'],
            'Subscription Plan' => ['सदस्यता योजना', '회원 종류'],
            'Status' => ['स्थिति', '상태'],
            'Start Date' => ['आरंभ तिथि', '시작일'],
            'Expiration Date' => ['समाप्ति तिथि', '만료일'],
            'Unlimited' => ['असीमित', '무기한'],
            'Actions' => ['कार्रवाई', '관리'],
            'Subscriptions' => ['सदस्यता', '회원 상태'],
            'Edit Profile' => ['प्रोफ़ाइल बदलें', '정보 수정'],
            'Payments' => ['भुगतान', '결제 내역'],
            'Logout' => ['लॉग आउट', '로그아웃'],
            'Amount' => ['राशि', '금액'],
            'Date' => ['दिनांक', '날짜'],
            'Active' => ['सक्रिय', '활성'],
            'Pending' => ['लंबित', '입금 대기'],
            'Completed' => ['पूर्ण', '완료'],
            'Year' => ['वर्ष', '년'],
            'SUCCESS! ' => ['सफल! ', '완료! '],
            'Congratulations, your account has been successfully created.' => ['बधाई हो, आपका खाता सफलतापूर्वक बन गया है।', '계정이 만들어졌습니다. 환영합니다.'],
            'Abandon' => ['रद्द करें', '취소'],
            'Payment History' => ['भुगतान इतिहास', '결제 내역'],
            'Congratulations, you have successfully created an account.' => ['बधाई हो, आपका खाता सफलतापूर्वक बन गया है।', '계정이 만들어졌습니다. 환영합니다.'],
            'Congratulations, you have successfully subscribed to our website.' => ['बधाई हो, आपने सफलतापूर्वक सदस्यता ले ली है।', '회원 가입이 완료되었습니다.'],
        ];
    }
    return isset($m[$text]) ? $m[$text][$l === 'hi' ? 0 : 1] : $tr;
}, 10, 2);

// Show the (single) payment method visibly above the Register button — PMS hides the selector when only one gateway is active.
add_action('pms_register_form_bottom', function () {
    echo '<div class="d159-paybox"><strong>' . esc_html(d159_t('Payment method', 'भुगतान का तरीका', '결제 수단')) . '</strong> ' .
        '<span>◉ ' . esc_html(d159_t('Test payment (demo — no real charge)', 'परीक्षण भुगतान (डेमो — कोई वास्तविक शुल्क नहीं)', '시험 결제 (데모 — 실제 결제 없음)')) . '</span>' .
        '<span class="d159-pg">' . esc_html(d159_t('Card payment (PortOne) — connected after the PG contract', 'कार्ड भुगतान (PortOne) — PG अनुबंध के बाद जोड़ा जाएगा', '카드 결제(포트원) — PG 계약 후 연결')) . '</span></div>';
});
add_action('wp_enqueue_scripts', function () {
    wp_add_inline_style('d159', '.d159-paybox{display:flex;flex-direction:column;gap:6px;margin:18px 0;padding:14px 16px;background:#fff;border:1px dashed var(--d-accent);border-radius:12px}.d159-paybox .d159-pg{color:var(--d-muted);font-size:14px}');
}, 30);

// Demo admin: hide the plugin's floating support-chat bubble (screen clarity only).
add_action('admin_head', function () { echo '<style>#pms-support-chat-widget{display:none!important}</style>'; });
// Payment status counts (All / Completed / Pending) refresh immediately instead of after 30 minutes.
add_filter('pms_payments_count_cache_time', function () { return 1; });
// No author byline (author archives are blocked by the security mu-plugin, so the link would be empty).
add_filter('astra_post_author', '__return_empty_string');
