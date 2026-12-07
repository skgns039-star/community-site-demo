<?php
/**
 * Demo 159785 content setup — run with: n2j-wp wp demo-159785 eval-file setup_content.php
 * Idempotent-ish: skips objects that already exist (by slug / title + language).
 * Hindi copy is simple sentences written for the demo — native review needed before any real use.
 */
if (!function_exists('PLL')) { WP_CLI::error('Polylang not active'); }

/* 1. Languages ------------------------------------------------------------ */
$want = [
    ['locale' => 'en_US', 'name' => 'English', 'slug' => 'en', 'flag' => 'us', 'term_group' => 0],
    ['locale' => 'hi_IN', 'name' => 'हिन्दी', 'slug' => 'hi', 'flag' => 'in', 'term_group' => 1],
    ['locale' => 'ko_KR', 'name' => '한국어', 'slug' => 'ko', 'flag' => 'kr', 'term_group' => 2],
];
$have = wp_list_pluck(PLL()->model->get_languages_list(), 'slug');
foreach ($want as $l) {
    if (!in_array($l['slug'], $have, true)) {
        $r = PLL()->model->languages->add($l + ['no_default_cat' => true]);
        if (is_wp_error($r)) { WP_CLI::warning($l['slug'] . ': ' . $r->get_error_message()); } else { WP_CLI::log('language ' . $l['slug']); }
    }
}
PLL()->model->clean_languages_cache();
$o = PLL()->options;
foreach ([
    'default_lang' => 'en', 'force_lang' => 1, 'hide_default' => true, 'browser' => false,
    'rewrite' => true, 'redirect_lang' => true, /* true = translated front page at /hi/ and /ko/ */ 'post_types' => ['n2j_event'], 'taxonomies' => [],
] as $k => $v) {
    $e = $o->set($k, $v);
    if ($e->has_errors()) { WP_CLI::warning("$k: " . $e->get_error_message()); }
}
$o->save();
update_option('WPLANG', '');
// Existing (untranslated) content → English
PLL()->model->set_language_in_mass();

/* helpers ------------------------------------------------------------------ */
function d159_find($type, $title, $lang) {
    $q = get_posts(['post_type' => $type, 'title' => $title, 'post_status' => 'any', 'numberposts' => 1, 'lang' => $lang, 'suppress_filters' => false]);
    return $q ? $q[0]->ID : 0;
}
function d159_post($type, $lang, $title, $content, $slug = '', $extra = []) {
    $id = d159_find($type, $title, $lang);
    $arr = ['post_type' => $type, 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $content] + $extra;
    if ($slug) { $arr['post_name'] = $slug; }
    if ($id) { $arr['ID'] = $id; wp_update_post($arr); } else { $id = wp_insert_post($arr); }
    pll_set_post_language($id, $lang);
    return $id;
}
function d159_tr($type, $items, $extra = [], $meta = []) { // $items = [lang => [title, content, slug]]
    $ids = [];
    foreach ($items as $lang => $it) {
        $ids[$lang] = d159_post($type, $lang, $it[0], $it[1], $it[2] ?? '', $extra[$lang] ?? []);
        foreach ($meta as $k => $v) { update_post_meta($ids[$lang], $k, is_array($v) ? $v[$lang] : $v); }
    }
    pll_save_post_translations($ids);
    return $ids;
}

/* 2. Clean defaults -------------------------------------------------------- */
foreach (['hello-world', 'sample-page'] as $s) {
    foreach (get_posts(['name' => $s, 'post_type' => ['post', 'page'], 'post_status' => 'any', 'numberposts' => -1, 'lang' => '']) as $p) { wp_delete_post($p->ID, true); }
}

/* 3. Notices category (translated) ----------------------------------------- */
$cats = [];
foreach (['en' => ['Notices', 'notices'], 'hi' => ['सूचनाएँ', 'notices-hi'], 'ko' => ['공지사항', 'notices-ko']] as $lang => [$name, $slug]) {
    $t = get_term_by('slug', $slug, 'category');
    $cats[$lang] = $t ? $t->term_id : wp_insert_term($name, 'category', ['slug' => $slug])['term_id'];
    pll_set_term_language($cats[$lang], $lang);
}
pll_save_term_translations($cats);
update_option('default_category', $cats['en']);

/* 4. Pages ----------------------------------------------------------------- */
$H = fn($s) => "<!-- wp:html -->\n" . $s . "\n<!-- /wp:html -->";
$home = [
 'en' => ['Home', $H('<section class="d159-hero"><h1>Welcome to Sample Community Association</h1><p>Connecting our community in Korea through culture, events and mutual support.</p><div class="d159-btns"><a class="d159-btn" href="/membership/">Become a member</a><a class="d159-btn ghost" href="/events/">Upcoming events</a></div></section>
<section class="d159-section"><div class="d159-grid">
<div class="d159-box"><div class="d159-ico">1</div><h3>Community</h3><p>Meet members and friends, and help new arrivals settle in.</p></div>
<div class="d159-box"><div class="d159-ico">2</div><h3>Culture &amp; events</h3><p>Festivals, classes and meetups throughout the year.</p></div>
<div class="d159-box"><div class="d159-ico">3</div><h3>Information</h3><p>Useful notices about life, work and study in Korea.</p></div>
</div></section>
<section class="d159-section"><h2>Upcoming events</h2>[d159_events n="3"]</section>
<section class="d159-section"><h2>Latest notices</h2>[d159_notices n="3"]</section>'), 'home'],
 'hi' => ['होम', $H('<section class="d159-hero"><h1>सैंपल कम्युनिटी एसोसिएशन में आपका स्वागत है</h1><p>संस्कृति, कार्यक्रमों और आपसी सहयोग के माध्यम से कोरिया में हमारे समुदाय को जोड़ना।</p><div class="d159-btns"><a class="d159-btn" href="/hi/membership-hi/">सदस्य बनें</a><a class="d159-btn ghost" href="/hi/events-hi/">आगामी कार्यक्रम</a></div></section>
<section class="d159-section"><div class="d159-grid">
<div class="d159-box"><div class="d159-ico">1</div><h3>समुदाय</h3><p>सदस्यों और मित्रों से मिलें, और नए आने वाले लोगों को यहाँ बसने में मदद करें।</p></div>
<div class="d159-box"><div class="d159-ico">2</div><h3>संस्कृति और कार्यक्रम</h3><p>पूरे वर्ष उत्सव, कक्षाएँ और मिलन समारोह।</p></div>
<div class="d159-box"><div class="d159-ico">3</div><h3>जानकारी</h3><p>कोरिया में जीवन, काम और पढ़ाई से जुड़ी उपयोगी सूचनाएँ।</p></div>
</div></section>
<section class="d159-section"><h2>आगामी कार्यक्रम</h2>[d159_events n="3"]</section>
<section class="d159-section"><h2>नवीनतम सूचनाएँ</h2>[d159_notices n="3"]</section>'), 'home-hi'],
 'ko' => ['홈', $H('<section class="d159-hero"><h1>샘플 커뮤니티 협회에 오신 것을 환영합니다</h1><p>문화·행사·서로 돕기로 한국에 사는 우리 공동체를 잇습니다.</p><div class="d159-btns"><a class="d159-btn" href="/ko/membership-ko/">회원 가입</a><a class="d159-btn ghost" href="/ko/events-ko/">다가오는 행사</a></div></section>
<section class="d159-section"><div class="d159-grid">
<div class="d159-box"><div class="d159-ico">1</div><h3>공동체</h3><p>회원·친구들과 만나고, 새로 온 분들의 정착을 돕습니다.</p></div>
<div class="d159-box"><div class="d159-ico">2</div><h3>문화와 행사</h3><p>축제·강좌·모임이 일 년 내내 열립니다.</p></div>
<div class="d159-box"><div class="d159-ico">3</div><h3>생활 정보</h3><p>한국 생활·일·공부에 필요한 공지를 나눕니다.</p></div>
</div></section>
<section class="d159-section"><h2>다가오는 행사</h2>[d159_events n="3"]</section>
<section class="d159-section"><h2>최근 공지</h2>[d159_notices n="3"]</section>'), 'home-ko'],
];
$pages = [];
$pages['home'] = d159_tr('page', $home);

$pages['about'] = d159_tr('page', [
 'en' => ['About', $H('<p>Sample Community Association is a non-profit community association. We organise cultural festivals, help new members settle in, and share useful information.</p>
<h2>Our mission</h2><ul><li>Bring members and friends together</li><li>Celebrate and share our culture in Korea</li><li>Support members with information and volunteering</li></ul>
<h2>Committee</h2><p>President · Secretary · Treasurer · Events team (sample roles)</p>'), 'about'],
 'hi' => ['हमारे बारे में', $H('<p>सैंपल कम्युनिटी एसोसिएशन एक गैर-लाभकारी सामुदायिक संस्था है। हम सांस्कृतिक उत्सवों का आयोजन करते हैं, नए सदस्यों को यहाँ बसने में मदद करते हैं और उपयोगी जानकारी साझा करते हैं।</p>
<h2>हमारा उद्देश्य</h2><ul><li>सदस्यों और मित्रों को एक साथ लाना</li><li>कोरिया में अपनी संस्कृति का उत्सव मनाना और उसे साझा करना</li><li>जानकारी और स्वयंसेवा के माध्यम से सदस्यों की सहायता करना</li></ul>
<h2>समिति</h2><p>अध्यक्ष · सचिव · कोषाध्यक्ष · कार्यक्रम टीम (नमूना पद)</p>'), 'about-hi'],
 'ko' => ['소개', $H('<p>샘플 커뮤니티 협회는 비영리 공동체 단체입니다. 문화 축제를 열고, 새 회원의 정착을 돕고, 유용한 정보를 나눕니다.</p>
<h2>우리의 목표</h2><ul><li>회원과 친구들이 함께 모이는 자리</li><li>한국에서 우리 문화를 즐기고 나누기</li><li>정보 안내와 자원봉사로 회원 돕기</li></ul>
<h2>운영진</h2><p>회장 · 총무 · 재무 · 행사팀 (예시 직책)</p>'), 'about-ko'],
]);

$fee = fn($t1, $d1, $t2, $d2, $note) => $H('<div class="d159-fees"><div class="d159-fee"><h3>' . $t1 . '</h3><div class="amt">₩50,000</div><p>' . $d1 . '</p></div><div class="d159-fee hl"><h3>' . $t2 . '</h3><div class="amt">₩300,000</div><p>' . $d2 . '</p></div></div><div class="d159-note">' . $note . '</div>') . "\n<!-- wp:shortcode -->\n[pms-register]\n<!-- /wp:shortcode -->";
$pages['membership'] = d159_tr('page', [
 'en' => ['Membership', '<!-- wp:paragraph --><p>Join the association online. Choose a membership type, create your account and pay the fee.</p><!-- /wp:paragraph -->' . $fee('Regular member', 'Annual fee · 1 year', 'Life member', 'One-time fee', 'This demo uses a <b>test payment</b> only — no real money is charged. Korean card payments (PortOne) will be connected after the association signs a PG contract.'), 'membership'],
 'hi' => ['सदस्यता', '<!-- wp:paragraph --><p>ऑनलाइन संस्था से जुड़ें। सदस्यता का प्रकार चुनें, अपना खाता बनाएँ और शुल्क का भुगतान करें।</p><!-- /wp:paragraph -->' . $fee('साधारण सदस्य', 'वार्षिक शुल्क · 1 वर्ष', 'आजीवन सदस्य', 'एकमुश्त शुल्क', 'यह डेमो केवल <b>परीक्षण भुगतान</b> का उपयोग करता है — कोई वास्तविक राशि नहीं ली जाती। संस्था के भुगतान गेटवे (PG) अनुबंध के बाद कोरियाई कार्ड भुगतान (PortOne) जोड़ा जाएगा।'), 'membership-hi'],
 'ko' => ['회원가입', '<!-- wp:paragraph --><p>온라인으로 협회에 가입하세요. 회원 종류를 고르고, 계정을 만들고, 회비를 내면 됩니다.</p><!-- /wp:paragraph -->' . $fee('정회원', '연회비 · 1년', '평생회원', '1회 납부', '이 시연은 <b>시험 결제</b>만 씁니다 — 실제 돈은 나가지 않습니다. 국내 카드 결제(포트원)는 단체가 PG 계약을 맺은 뒤 연결합니다.'), 'membership-ko'],
]);

$evp = fn($intro) => '<!-- wp:paragraph --><p>' . $intro . '</p><!-- /wp:paragraph -->' . "\n<!-- wp:shortcode -->\n[d159_events n=\"20\"]\n<!-- /wp:shortcode -->";
$pages['events'] = d159_tr('page', [
 'en' => ['Events', $evp('Upcoming events of the association. Click an event for the date, venue and details.'), 'events'],
 'hi' => ['कार्यक्रम', $evp('संस्था के आगामी कार्यक्रम। दिनांक, स्थान और विवरण देखने के लिए किसी कार्यक्रम पर क्लिक करें।'), 'events-hi'],
 'ko' => ['행사', $evp('협회의 다가오는 행사입니다. 행사를 누르면 날짜·장소·내용을 볼 수 있습니다.'), 'events-ko'],
]);

$acct = "<!-- wp:shortcode -->\n[pms-account]\n<!-- /wp:shortcode -->";
$pages['account'] = d159_tr('page', [
 'en' => ['My Account', $acct, 'my-account'], 'hi' => ['मेरा खाता', $acct, 'my-account-hi'], 'ko' => ['내 계정', $acct, 'my-account-ko'],
]);
$login = "<!-- wp:shortcode -->\n[pms-login]\n<!-- /wp:shortcode -->";
$pages['login'] = d159_tr('page', [
 'en' => ['Log in', $login, 'login'], 'hi' => ['लॉग इन', $login, 'login-hi'], 'ko' => ['로그인', $login, 'login-ko'],
]);

$pages['contact'] = d159_tr('page', [
 'en' => ['Contact', $H('<p>We usually reply within 2 working days.</p><ul><li><b>Email</b> · info@example.org</li><li><b>Address</b> · Sample Community Center, Seoul, Korea</li><li><b>Office hours</b> · Saturday 10:00 – 14:00</li></ul><div class="d159-note">A contact form (saved to the admin screen and emailed to the office) can be added here.</div>'), 'contact'],
 'hi' => ['संपर्क', $H('<p>हम आमतौर पर 2 कार्यदिवसों के भीतर उत्तर देते हैं।</p><ul><li><b>ईमेल</b> · info@example.org</li><li><b>पता</b> · सैंपल कम्युनिटी सेंटर, सियोल, कोरिया</li><li><b>कार्यालय समय</b> · शनिवार 10:00 – 14:00</li></ul><div class="d159-note">यहाँ एक संपर्क फ़ॉर्म जोड़ा जा सकता है (संदेश एडमिन स्क्रीन पर सहेजे जाएँगे और कार्यालय को ईमेल किए जाएँगे)।</div>'), 'contact-hi'],
 'ko' => ['문의', $H('<p>보통 영업일 2일 안에 답장드립니다.</p><ul><li><b>이메일</b> · info@example.org</li><li><b>주소</b> · 서울 샘플 커뮤니티 센터</li><li><b>사무실 운영</b> · 토요일 10:00 – 14:00</li></ul><div class="d159-note">여기에 문의 폼(관리자 화면 저장 + 사무실 메일 알림)을 붙일 수 있습니다.</div>'), 'contact-ko'],
]);

/* 5. Events ---------------------------------------------------------------- */
$ev = [
  ['2027-01-10', '15:00 – 17:00', ['en' => 'Sample Community Center, Seoul', 'hi' => 'सैंपल कम्युनिटी सेंटर, सियोल', 'ko' => '서울 샘플 커뮤니티 센터'],
   'en' => ['New Members Welcome Meetup', 'Meet the committee and other new members. Light snacks and a short introduction to the association.', 'welcome-meetup-2027'],
   'hi' => ['नए सदस्यों का स्वागत मिलन', 'समिति और अन्य नए सदस्यों से मिलें। हल्का नाश्ता और संस्था का संक्षिप्त परिचय।', 'welcome-meetup-2027-hi'],
   'ko' => ['신입 회원 환영 모임', '운영진과 다른 새 회원을 만나는 자리입니다. 간단한 다과와 협회 소개가 있습니다.', 'welcome-meetup-2027-ko']],
  ['2027-01-24', '18:00 – 21:00', ['en' => 'Sample Hall, Seoul', 'hi' => 'सैंपल हॉल, सियोल', 'ko' => '서울 샘플 홀'],
   'en' => ['Annual Cultural Festival', 'Music, dance and food from our community. Families and friends are welcome.', 'cultural-festival-2027'],
   'hi' => ['वार्षिक सांस्कृतिक उत्सव', 'हमारे समुदाय का संगीत, नृत्य और भोजन। परिवार और मित्रों का स्वागत है।', 'cultural-festival-2027-hi'],
   'ko' => ['연례 문화 축제', '우리 공동체의 음악·춤·음식을 즐기는 날입니다. 가족과 친구 모두 환영합니다.', 'cultural-festival-2027-ko']],
  ['2027-02-07', '10:00 – 12:00', ['en' => 'Online (video call)', 'hi' => 'ऑनलाइन (वीडियो कॉल)', 'ko' => '온라인 (화상)'],
   'en' => ['Korean Language Class for Beginners', 'A free beginner class for members: Hangul, greetings and everyday phrases.', 'korean-class-2027'],
   'hi' => ['शुरुआती लोगों के लिए कोरियाई भाषा कक्षा', 'सदस्यों के लिए निःशुल्क शुरुआती कक्षा: हंगुल, अभिवादन और रोज़मर्रा के वाक्य।', 'korean-class-2027-hi'],
   'ko' => ['초급 한국어 교실', '회원 대상 무료 초급반: 한글, 인사말, 생활 표현을 배웁니다.', 'korean-class-2027-ko']],
];
foreach ($ev as $e) {
    [$date, $time, $venue] = $e;
    $items = [];
    foreach (['en', 'hi', 'ko'] as $l) { $items[$l] = [$e[$l][0], '<!-- wp:paragraph --><p>' . $e[$l][1] . '</p><!-- /wp:paragraph -->', $e[$l][2]]; }
    d159_tr('n2j_event', $items, [], ['_event_date' => $date, '_event_time' => $time, '_event_venue' => $venue]);
}

/* 6. Notices (posts) ------------------------------------------------------- */
$no = [
  ['2026-12-01 10:00:00',
   'en' => ['Membership fees for 2027 are now open', 'You can now pay the 2027 membership fee online on the Membership page.', 'fees-2027'],
   'hi' => ['2027 के लिए सदस्यता शुल्क का भुगतान अब शुरू हो गया है', 'अब आप सदस्यता पेज पर 2027 का सदस्यता शुल्क ऑनलाइन जमा कर सकते हैं।', 'fees-2027-hi'],
   'ko' => ['2027년 회비 납부를 시작합니다', '회원가입 페이지에서 2027년 회비를 온라인으로 낼 수 있습니다.', 'fees-2027-ko']],
  ['2026-12-03 10:00:00',
   'en' => ['Volunteers needed for the Annual Cultural Festival', 'We are looking for volunteers for stage, food and welcome desk. Please contact the office.', 'volunteers-festival'],
   'hi' => ['वार्षिक सांस्कृतिक उत्सव के लिए स्वयंसेवकों की आवश्यकता है', 'हमें मंच, भोजन और स्वागत डेस्क के लिए स्वयंसेवक चाहिए। कृपया कार्यालय से संपर्क करें।', 'volunteers-festival-hi'],
   'ko' => ['연례 문화 축제 자원봉사자 모집', '무대·음식·안내 데스크 자원봉사자를 찾습니다. 사무실로 연락해 주세요.', 'volunteers-festival-ko']],
  ['2026-12-05 10:00:00',
   'en' => ['Office closed on the public holiday', 'The office will be closed on the public holiday. Online membership and payments stay open.', 'office-holiday'],
   'hi' => ['सार्वजनिक अवकाश पर कार्यालय बंद रहेगा', 'सार्वजनिक अवकाश के दिन कार्यालय बंद रहेगा। ऑनलाइन सदस्यता और भुगतान खुले रहेंगे।', 'office-holiday-hi'],
   'ko' => ['공휴일 사무실 휴무 안내', '공휴일에는 사무실이 쉽니다. 온라인 가입과 회비 납부는 그대로 됩니다.', 'office-holiday-ko']],
];
foreach ($no as $n) {
    $items = []; $extra = [];
    foreach (['en', 'hi', 'ko'] as $l) {
        $items[$l] = [$n[$l][0], '<!-- wp:paragraph --><p>' . $n[$l][1] . '</p><!-- /wp:paragraph -->', $n[$l][2]];
        $extra[$l] = ['post_date' => $n[0], 'post_category' => [$cats[$l]]];
    }
    d159_tr('post', $items, $extra);
}

/* 7. Front page ------------------------------------------------------------ */
update_option('show_on_front', 'page');
update_option('page_on_front', $pages['home']['en']);
update_option('blogname', 'Sample Community Association');
update_option('blogdescription', '');
update_option('date_format', 'Y-m-d');
foreach ($pages['home'] as $id) {
    update_post_meta($id, 'site-post-title', 'disabled');
    update_post_meta($id, 'ast-site-content-layout', 'normal-width-container');
    update_post_meta($id, 'site-content-style', 'unboxed');
}

/* 8. Paid Member Subscriptions --------------------------------------------- */
$plans = [
  ['Regular member (annual)', 50000, 1, 'year', 'Regular member — annual membership fee.'],
  ['Life member', 300000, 0, 'day', 'Life member — one-time membership fee, no expiry.'],
];
$plan_ids = [];
foreach ($plans as $i => [$title, $price, $dur, $unit, $desc]) {
    $id = d159_find('pms-subscription', $title, '');
    if (!$id) {
        $id = wp_insert_post(['post_type' => 'pms-subscription', 'post_status' => 'active', 'post_title' => $title, 'menu_order' => $i]);
    }
    foreach ([
        'pms_subscription_plan_description' => $desc, 'pms_subscription_plan_price' => $price,
        'pms_subscription_plan_status' => 'active', 'pms_subscription_plan_duration' => $dur,
        'pms_subscription_plan_duration_unit' => $unit, 'pms_subscription_plan_user_role' => 'subscriber',
        'pms_subscription_plan_recurring' => 0, 'pms_subscription_plan_sign_up_fee' => 0,
        'pms_subscription_plan_trial_duration' => 0, 'pms_subscription_plan_trial_duration_unit' => 'day',
        'pms_subscription_plan_top_parent' => $id, 'pms_subscription_plan_type' => 'regular',
        'pms_subscription_plan_allow_renew' => 'yes',
    ] as $k => $v) { update_post_meta($id, $k, $v); }
    $plan_ids[] = $id;
}
$gs = get_option('pms_general_settings', []);
$gs = array_merge(is_array($gs) ? $gs : [], [
    'register_page' => $pages['membership']['en'], 'account_page' => $pages['account']['en'],
    'login_page' => $pages['login']['en'], 'lost_password_page' => -1,
    'automatically_log_in' => 1, 'use_pms_css' => 1,
]);
update_option('pms_general_settings', $gs);
$ps = get_option('pms_payments_settings', []);
$ps = array_merge(is_array($ps) ? $ps : [], [
    'currency' => 'KRW', 'currency_position' => 'before', 'test_mode' => 1,
    'active_pay_gates' => ['manual'], 'default_payment_gateway' => 'manual',
]);
update_option('pms_payments_settings', $ps);

/* 9. Menus per language ---------------------------------------------------- */
$labels = [
  'en' => ['Home', 'About', 'Events', 'Notices', 'Membership', 'Contact', 'My Account'],
  'hi' => ['होम', 'हमारे बारे में', 'कार्यक्रम', 'सूचनाएँ', 'सदस्यता', 'संपर्क', 'मेरा खाता'],
  'ko' => ['홈', '소개', '행사', '공지', '회원가입', '문의', '내 계정'],
];
$locs = [];
foreach ($labels as $lang => $lb) {
    $name = "Main menu ($lang)";
    $m = wp_get_nav_menu_object($name);
    if ($m) { foreach (wp_get_nav_menu_items($m->term_id) ?: [] as $it) { wp_delete_post($it->ID, true); } $mid = $m->term_id; }
    else { $mid = wp_create_nav_menu($name); }
    $add = fn($a) => wp_update_nav_menu_item($mid, 0, $a + ['menu-item-status' => 'publish']);
    $add(['menu-item-title' => $lb[0], 'menu-item-object' => 'page', 'menu-item-object-id' => $pages['home'][$lang], 'menu-item-type' => 'post_type']);
    $add(['menu-item-title' => $lb[1], 'menu-item-object' => 'page', 'menu-item-object-id' => $pages['about'][$lang], 'menu-item-type' => 'post_type']);
    $add(['menu-item-title' => $lb[2], 'menu-item-object' => 'page', 'menu-item-object-id' => $pages['events'][$lang], 'menu-item-type' => 'post_type']);
    $add(['menu-item-title' => $lb[3], 'menu-item-object' => 'category', 'menu-item-object-id' => $cats[$lang], 'menu-item-type' => 'taxonomy']);
    $add(['menu-item-title' => $lb[4], 'menu-item-object' => 'page', 'menu-item-object-id' => $pages['membership'][$lang], 'menu-item-type' => 'post_type']);
    $add(['menu-item-title' => $lb[5], 'menu-item-object' => 'page', 'menu-item-object-id' => $pages['contact'][$lang], 'menu-item-type' => 'post_type']);
    $add(['menu-item-title' => $lb[6], 'menu-item-object' => 'page', 'menu-item-object-id' => $pages['account'][$lang], 'menu-item-type' => 'post_type']);
    // Language switcher lives in the top bar (mu-plugin), visible on phones without opening the menu.
    $locs[$lang] = $mid;
}
$theme = get_stylesheet();
$e = $o->set('nav_menus', [$theme => ['primary' => $locs, 'mobile_menu' => $locs]]);
if ($e->has_errors()) { WP_CLI::warning('nav_menus: ' . $e->get_error_message()); }
$o->save();
set_theme_mod('nav_menu_locations', ['primary' => $locs['en'], 'mobile_menu' => $locs['en']]);

/* 10. Astra global settings ------------------------------------------------ */
$as = get_option('astra-settings', []);
$as = array_merge(is_array($as) ? $as : [], [
    'site-sidebar-layout' => 'no-sidebar', 'single-page-sidebar-layout' => 'no-sidebar', 'single-post-sidebar-layout' => 'no-sidebar',
    'archive-post-sidebar-layout' => 'no-sidebar', 'display-site-tagline-responsive' => ['desktop' => 0, 'tablet' => 0, 'mobile' => 0],
    'footer-copyright-editor' => 'Copyright © [current_year] Sample Community Association · Demo site',
    'blog-meta' => ['date'], 'ast-dynamic-single-post-metadata' => ['date'],
    'theme-color' => '#e76f51', 'link-color' => '#1d3557', 'text-color' => '#1b2a3a',
]);
update_option('astra-settings', $as);

flush_rewrite_rules(true);
WP_CLI::success('pages ' . wp_json_encode($pages) . ' plans ' . wp_json_encode($plan_ids));
