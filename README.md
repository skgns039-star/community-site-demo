# Community Site Demo — English · हिन्दी · 한국어

A demo website for a **community association**: three languages (English default, Hindi, Korean), events, notices, online membership sign-up and a **test payment** that shows up in the admin screen.

**Sample organisation and sample text only. No real payment, no real personal data.**

| | Link | What you can do |
|---|---|---|
| 👀 View | https://skgns039-star.github.io/community-site-demo/ | Browse every page in 3 languages on phone or PC (view-only copy) |
| 🧪 Try it live | [Open in WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/skgns039-star/community-site-demo/main/blueprint.json) | A real WordPress starts inside your browser (first load ~1 min). Switch language, sign up, pay with the test method, then check the admin |

### Try-it-live steps
1. Click **हिन्दी** / **한국어** in the top bar to switch language.
2. You start logged in as the sandbox admin. To sign up like a new visitor, first log out (top bar **Howdy, admin → Log Out**). Then **Membership** → choose Regular or Life member → fill in the form → *Test payment (demo)* → Register.
3. Log out of the new member account (My Account → Log out), open **/wp-login.php** and log in with the sandbox admin **admin / password** (Playground's built-in account, only inside your own temporary copy) → **Paid Member Subscriptions → Payments**: the sign-up appears as *Pending* → **Complete payment**.
4. **Events → Add New**: the *Languages* box on the right links the English, Hindi and Korean versions.

Every visitor gets a private, temporary copy; nothing is saved on a server and closing the tab deletes it.

### What is inside
- `docs/` — static export served by GitHub Pages (sign-up / log-in forms are replaced with a link to the live demo). All pages are `noindex`.
- `blueprint.json` — WordPress Playground recipe: Astra theme, Polylang and Paid Member Subscriptions (all free from wordpress.org), then `playground/setup_content.php` builds languages, pages, events, notices, membership plans and menus.
- `playground/demo159785-site.php` — small must-use plugin: event post type, language bar, fonts, translated member-screen text, test-payment label.

Hindi text is example copy and needs native review before real use.

---

## 한국어 안내

**커뮤니티 단체** 홈페이지 시연입니다. 영어(기본)·힌디어·한국어 3개 언어, 행사·공지, 온라인 회원가입, 관리자 화면에 기록되는 **시험 결제**를 보여 줍니다.

**샘플 단체·샘플 문구입니다. 실제 결제·실제 개인정보는 없습니다.**

| | 링크 | 할 수 있는 것 |
|---|---|---|
| 👀 보기 | https://skgns039-star.github.io/community-site-demo/ | 휴대폰·PC에서 3개 언어 전 페이지 둘러보기(보기용 사본) |
| 🧪 직접 시험해 보기 | [WordPress Playground로 열기](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/skgns039-star/community-site-demo/main/blueprint.json) | 브라우저 안에서 진짜 워드프레스가 뜹니다(첫 로딩 약 1분). 언어 전환·회원가입·시험 결제·관리자 확인 |

### 직접 시험 순서
1. 위 띠의 **हिन्दी** / **한국어** 를 눌러 언어를 바꿉니다.
2. 처음엔 시험용 관리자로 로그인된 상태입니다. 새 방문자처럼 가입하려면 먼저 로그아웃(맨 위 **Howdy, admin → Log Out**). 그다음 **회원가입** → 정회원·평생회원 선택 → 정보 입력 → *시험 결제(데모)* → 가입.
3. 새 회원 계정에서 로그아웃(내 계정 → 로그아웃) 뒤 주소 끝에 **/wp-login.php** → 시험용 관리자 **admin / password** (Playground 기본 계정, 내 브라우저 안 임시 사이트에만 있음) → **Paid Member Subscriptions → Payments** 에서 가입 건이 *대기* → **Complete payment**.
4. **Events → Add New**: 오른쪽 *언어* 상자에서 영어·힌디어·한국어 판을 연결합니다.

방문자마다 따로 생기는 임시 사이트라 서버에 저장되지 않고, 탭을 닫으면 사라집니다. 힌디어 문구는 예시이며 실제 사용 전 원어민 검수가 필요합니다.
