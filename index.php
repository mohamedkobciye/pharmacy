<?php
session_start();
include_once 'hms/include/config.php';

/* ---------------------------------------------------------------------
 | Contact form
 * ------------------------------------------------------------------- */
if (isset($_POST['submit'])) {
    hms_verify_csrf();
    $name = hms_post('fullname');
    $email = hms_post('emailid');
    $mobile = hms_post('mobileno');
    $message = hms_post('description');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9+\-\s]{7,20}$/', $mobile) || $message === '') {
        hms_flash('danger', 'Please enter valid contact details.');
    } else {
        hms_execute(
            $con,
            'INSERT INTO tblcontactus(fullname, email, contactno, message) VALUES(?, ?, ?, ?)',
            'ssss',
            array($name, $email, $mobile, $message)
        );
        $queryId = mysqli_insert_id($con);
        hms_notify($con, 'admin', null, 'New contact query', $name . ' submitted a contact query.');
        hms_log_audit($con, 'public', 0, 'contact_query_created', 'tblcontactus', $queryId, 'New public contact query.');
        hms_flash('success', 'Thank you. Your message has been sent - our team will contact you soon.');
        hms_redirect('index.php#contact');
    }
}

$flash = hms_get_flash();

/* About / contact text comes from Admin > Pages; the brand file is the fallback. */
$about = hms_fetch_one($con, "SELECT * FROM tblpage WHERE PageType = 'aboutus'");
$contact = hms_fetch_one($con, "SELECT * FROM tblpage WHERE PageType = 'contactus'");
$phone = trim((string) ($contact['MobileNumber'] ?? '')) ?: HMS_BRAND_PHONE;
$email = trim((string) ($contact['Email'] ?? '')) ?: HMS_BRAND_EMAIL;
$address = trim(strip_tags((string) ($contact['PageDescription'] ?? ''))) ?: HMS_BRAND_ADDRESS;
$aboutText = trim(strip_tags((string) ($about['PageDescription'] ?? '')));

/* Live figures from the system itself */
function baynax_count($con, $sql)
{
    $row = hms_fetch_one($con, $sql);
    return $row ? (int) array_values($row)[0] : 0;
}
$stats = array(
    'medicines' => hms_table_exists($con, 'medicines') ? baynax_count($con, "SELECT COUNT(*) FROM medicines WHERE status = 'Active'") : 0,
    'categories' => hms_table_exists($con, 'medicine_categories') ? baynax_count($con, "SELECT COUNT(*) FROM medicine_categories WHERE status = 'Active'") : 0,
    'pharmacists' => hms_table_exists($con, 'staff') ? baynax_count($con, "SELECT COUNT(*) FROM staff s JOIN roles r ON r.id = s.role_id WHERE r.slug = 'pharmacist' AND s.status = 'Active'") : 0,
);

$services = array(
    array('bi-prescription2', 'Prescriptions', 'We fill prescriptions from any doctor, clinic or hospital - checked by a pharmacist before they are handed over.'),
    array('bi-capsule', 'Everyday Medicines', 'Pain relief, cough and cold, allergy, stomach and skin treatments you can buy without a prescription.'),
    array('bi-arrow-repeat', 'Chronic Medicine Refills', 'Regular medicines for diabetes, blood pressure, asthma and more - kept in stock so you never run out.'),
    array('bi-gender-female', 'Mother & Baby', 'Baby milk, nappies, vitamins for pregnancy, and gentle care products for mothers and newborns.'),
    array('bi-bandaid', 'First Aid', 'Bandages, antiseptics, plasters and everything for small cuts, burns and sprains at home.'),
    array('bi-heart-pulse', 'Vitamins & Supplements', 'Multivitamins, iron, calcium and supplements for every age.'),
    array('bi-box2-heart', 'Medical Supplies', 'Gloves, syringes, thermometers, blood pressure and sugar machines for home care.'),
    array('bi-chat-heart', 'Pharmacist Advice', 'Free advice on how to take your medicine, side effects, and what not to mix it with.'),
);

$pharmacyPoints = array(
    array('bi-shield-check', 'Genuine stock', 'Every box comes from a licensed supplier and is recorded with its batch number and expiry date.'),
    array('bi-calendar-x', 'Never out of date', 'Our system refuses to sell expired stock - what you take home is always in date.'),
    array('bi-chat-heart', 'Clear instructions', 'Our pharmacists explain how and when to take every medicine.'),
    array('bi-tags', 'Fair, clear prices', 'Every item comes from one price list, with a printed receipt for every purchase.'),
);

/* Photos: drop pictures into assets/images/baynax-gallery and they appear here. */
$galleryImages = array();
$galleryDir = __DIR__ . '/assets/images/baynax-gallery';
if (is_dir($galleryDir)) {
    $found = glob($galleryDir . '/*.{jpg,jpeg,png,JPG,JPEG,PNG,webp}', GLOB_BRACE);
    foreach ((array) $found as $path) {
        if (is_file($path)) {
            $galleryImages[] = basename($path);
        }
    }
    sort($galleryImages);
}

function baynax_initials($name)
{
    $name = trim(preg_replace('/^(dr|drs|dr\.)\s+/i', '', (string) $name));
    $parts = preg_split('/\s+/', $name);
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $out .= strtoupper(substr($p, 0, 1));
    }
    return $out !== '' ? $out : 'DR';
}
$brandName = HMS_BRAND_NAME;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?php echo hms_e($brandName); ?> - genuine medicines, prescriptions from any doctor, everyday health products and friendly pharmacist advice.">
    <title><?php echo hms_e($brandName); ?> | <?php echo hms_e(HMS_BRAND_SLOGAN); ?></title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png?v=3">
    <link rel="apple-touch-icon" href="assets/images/baynax-logo.png?v=3">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <?php echo hms_brand_css(); ?>
    <style>
        :root { --teal:#0f8a7e; --teal-dark:#0b6f66; --deep:#053b3a; --green:#22c55e; --mint:#ecf8f4; --ink:#10302e; --muted:#5b6b69; }
        body { font-family: Inter, system-ui, -apple-system, "Segoe UI", sans-serif; color: var(--ink); background:#fff; }
        a { text-decoration:none; }
        .topstrip { background: var(--deep); color:#cdeee5; font-size:13px; }
        .topstrip i { color: var(--green); }
        .navbar { box-shadow: 0 6px 24px rgba(5,59,58,.08); }
        .navbar-brand img { height:48px; }
        .nav-link { font-weight:600; color: var(--ink) !important; }
        .nav-link:hover { color: var(--teal) !important; }
        .btn-brand { background: var(--teal); color:#fff; border:0; font-weight:700; }
        .btn-brand:hover { background: var(--teal-dark); color:#fff; }
        .btn-green { background: var(--green); color:#053b1f; border:0; font-weight:700; }
        .btn-green:hover { background:#16a34a; color:#fff; }
        .hero { position:relative; color:#fff; background: url('assets/images/baynax-hero.jpg') center/cover no-repeat; overflow:hidden; }
        .hero:after { content:""; position:absolute; inset:0; background: linear-gradient(90deg, rgba(5,59,58,.92) 0%, rgba(5,59,58,.55) 60%, rgba(5,59,58,.25) 100%); }
        .hero .container { position:relative; z-index:1; }
        .hero h1 { font-weight:800; font-size: clamp(34px, 5vw, 58px); line-height:1.08; }
        .hero .lead { color:#d7f0e8; max-width:560px; }
        .eyebrow { display:inline-flex; align-items:center; gap:8px; font-size:12px; font-weight:800; letter-spacing:.16em; text-transform:uppercase; color: var(--teal); }
        .hero .eyebrow { color:#86efac; }
        .hero-card { background: rgba(255,255,255,.96); color: var(--ink); border-radius: 22px; padding: 24px; box-shadow: 0 30px 70px rgba(0,0,0,.25); }
        .hero-card .row-item { display:flex; gap:14px; align-items:center; padding:12px 0; border-bottom:1px dashed #d3ebe4; }
        .hero-card .row-item:last-child { border-bottom:0; }
        .icon-bubble { width:48px; height:48px; flex:0 0 48px; border-radius:14px; display:inline-flex; align-items:center; justify-content:center; background: var(--mint); color: var(--teal); font-size:22px; }
        .icon-bubble.green { background:#dcfce7; color:#15803d; }
        .icon-bubble.red { background:#fee2e2; color:#dc2626; }
        .stats { margin-top:-46px; position:relative; z-index:2; }
        .stat-box { background:#fff; border-radius:18px; padding:20px; box-shadow: 0 18px 44px rgba(5,59,58,.12); border:1px solid #e3f1ec; }
        .stat-box strong { font-size:30px; color: var(--deep); display:block; line-height:1; }
        .stat-box span { color: var(--muted); font-size:14px; }
        section { padding: 84px 0; }
        .section-title h2 { font-weight:800; color: var(--deep); font-size: clamp(28px,3.5vw,40px); }
        .section-title p { color: var(--muted); max-width:640px; }
        .service-card { height:100%; background:#fff; border:1px solid #e3f1ec; border-radius:18px; padding:24px; transition:.2s; }
        .service-card:hover { transform: translateY(-4px); box-shadow: 0 18px 40px rgba(5,59,58,.10); border-color:#bfe5da; }
        .service-card h3 { font-size:18px; font-weight:800; margin:16px 0 8px; color: var(--deep); }
        .service-card p { color: var(--muted); font-size:14px; margin:0; }
        .service-card.pharmacy { background: linear-gradient(135deg,#053b3a,#0f8a7e); color:#fff; border:0; }
        .service-card.pharmacy h3 { color:#fff; } .service-card.pharmacy p { color:#d7f0e8; }
        .service-card.pharmacy .icon-bubble { background: rgba(255,255,255,.15); color:#86efac; }
        .pharmacy-band { background: linear-gradient(135deg, #ecf8f4 0%, #f5fcf9 100%); }
        .pharmacy-visual { background: linear-gradient(135deg,#053b3a,#0f8a7e); border-radius: 28px; color:#fff; padding: 34px; position:relative; overflow:hidden; }
        .pharmacy-visual:before { content:""; position:absolute; right:-60px; top:-60px; width:240px; height:240px; border-radius:50%; background: rgba(134,239,172,.15); }
        .pharmacy-visual .big-icon { font-size:64px; color:#86efac; }
        .hours { background: rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.18); border-radius:14px; padding:14px 16px; }
        .point { display:flex; gap:14px; margin-bottom:22px; }
        .point h4 { font-size:17px; font-weight:800; margin:0 0 4px; color: var(--deep); }
        .point p { color: var(--muted); margin:0; font-size:14px; }
        .doctor-card { background:#fff; border:1px solid #e3f1ec; border-radius:18px; padding:24px 18px; text-align:center; height:100%; }
        .doctor-avatar { width:84px; height:84px; border-radius:50%; margin:0 auto 14px; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:26px; color:#fff; background: linear-gradient(135deg,#0f8a7e,#22c55e); box-shadow: 0 12px 26px rgba(15,138,126,.3); }
        .doctor-card h5 { font-weight:800; color: var(--deep); margin-bottom:4px; }
        .doctor-card small { color: var(--teal); font-weight:700; }
        .steps { counter-reset: step; }
        .step { position:relative; background:#fff; border-radius:18px; padding:26px 22px 22px; border:1px solid #e3f1ec; height:100%; }
        .step:before { counter-increment: step; content: counter(step); position:absolute; top:-18px; left:22px; width:38px; height:38px; border-radius:12px; background: var(--teal); color:#fff; font-weight:800; display:flex; align-items:center; justify-content:center; box-shadow: 0 10px 20px rgba(15,138,126,.3); }
        .step h5 { font-weight:800; color: var(--deep); margin-top:8px; }
        .step p { color: var(--muted); font-size:14px; margin:0; }
        .bg-mint { background: var(--mint); }
        .gallery-img { width:100%; height:240px; object-fit:cover; border-radius:16px; }
        .cta { background: linear-gradient(135deg,#053b3a,#0f8a7e); color:#fff; border-radius: 26px; padding: 40px; }
        .contact-card { background:#fff; border:1px solid #e3f1ec; border-radius:18px; padding:22px; height:100%; }
        .form-control { border-radius:12px; padding:12px 14px; }
        footer { background: #042b2a; color:#a9cfc6; }
        footer h6 { color:#fff; font-weight:800; }
        footer a { color:#a9cfc6; } footer a:hover { color:#fff; }
        .floating-call { position:fixed; right:18px; bottom:18px; z-index:30; }
        @media (max-width: 991.98px) { section { padding: 60px 0; } .stats { margin-top: 24px; } }
    </style>
</head>
<body>

<div class="topstrip py-2 d-none d-md-block">
    <div class="container d-flex justify-content-between">
        <div><i class="bi bi-clock me-1"></i> <?php echo hms_e(HMS_BRAND_HOURS); ?></div>
        <div class="d-flex gap-4">
            <span><i class="bi bi-telephone me-1"></i> <?php echo hms_e($phone); ?></span>
            <span><i class="bi bi-envelope me-1"></i> <?php echo hms_e($email); ?></span>
        </div>
    </div>
</div>

<nav class="navbar navbar-expand-lg bg-white sticky-top py-2">
    <div class="container">
        <a class="navbar-brand" href="index.php"><img src="assets/images/baynax-logo-full.png?v=3" alt="<?php echo hms_e($brandName); ?>"></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item"><a class="nav-link" href="#services">Products &amp; Services</a></li>
                <li class="nav-item"><a class="nav-link" href="#pharmacy">Why Us</a></li>
                <li class="nav-item"><a class="nav-link" href="#visit">How It Works</a></li>
                <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
                <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                <li class="nav-item ms-lg-2 mt-2 mt-lg-0"><a class="btn btn-brand rounded-pill px-4" href="hms/login.php"><i class="bi bi-box-arrow-in-right me-1"></i> Staff Login</a></li>
            </ul>
        </div>
    </div>
</nav>

<?php if ($flash) { $type = $flash['type'] === 'error' ? 'danger' : $flash['type']; ?>
    <div class="container mt-3"><div class="alert alert-<?php echo hms_e($type); ?> alert-dismissible fade show"><?php echo hms_e($flash['message']); ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div></div>
<?php } ?>

<header class="hero">
    <div class="container py-5">
        <div class="row align-items-center g-5 py-lg-5">
            <div class="col-lg-7 pb-5">
                <div class="eyebrow mb-3"><i class="bi bi-plus-circle-fill"></i> <?php echo hms_e(HMS_BRAND_SLOGAN); ?></div>
                <h1>Genuine medicines, explained clearly.</h1>
                <p class="lead mt-4">At <?php echo hms_e($brandName); ?> our pharmacists fill your prescription from any doctor, help you choose the right everyday medicine and tell you exactly how to take it.</p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a class="btn btn-green btn-lg rounded-pill px-4" href="tel:<?php echo hms_e(preg_replace('/[^0-9+]/', '', $phone)); ?>"><i class="bi bi-telephone-fill me-2"></i>Call <?php echo hms_e($phone); ?></a>
                    <a class="btn btn-outline-light btn-lg rounded-pill px-4" href="#services">What We Offer</a>
                </div>
            </div>
            <div class="col-lg-5 pb-5">
                <div class="hero-card">
                    <h5 class="fw-bold mb-2" style="color:var(--deep)">We are here for you</h5>
                    <div class="row-item"><span class="icon-bubble red"><i class="bi bi-prescription2"></i></span><div><strong>Prescriptions from any doctor</strong><div class="small text-muted">Any clinic or hospital - bring it in</div></div></div>
                    <div class="row-item"><span class="icon-bubble green"><i class="bi bi-clock"></i></span><div><strong>Open every day</strong><div class="small text-muted"><?php echo hms_e(HMS_BRAND_HOURS); ?></div></div></div>
                    <div class="row-item"><span class="icon-bubble"><i class="bi bi-receipt"></i></span><div><strong>A receipt for every purchase</strong><div class="small text-muted">Cash, Telesom, Somtel or bank</div></div></div>
                </div>
            </div>
        </div>
    </div>
</header>

<div class="container stats">
    <div class="row g-3">
        <div class="col-6 col-lg-3"><div class="stat-box"><strong><?php echo max(1, $stats['medicines']); ?>+</strong><span>Medicines and products</span></div></div>
        <div class="col-6 col-lg-3"><div class="stat-box"><strong><?php echo max(1, $stats['categories']); ?></strong><span>Product categories</span></div></div>
        <div class="col-6 col-lg-3"><div class="stat-box"><strong>7</strong><span>Days a week</span></div></div>
        <div class="col-6 col-lg-3"><div class="stat-box"><strong><?php echo max(1, $stats['pharmacists']); ?></strong><span>Pharmacists on duty</span></div></div>
    </div>
</div>

<section id="services">
    <div class="container">
        <div class="section-title text-center mb-5">
            <div class="eyebrow justify-content-center"><i class="bi bi-grid"></i> What we offer</div>
            <h2 class="mt-2">Everything your family needs to stay well</h2>
            <p class="mx-auto">Prescription medicines, everyday treatments and health products - with a pharmacist ready to help you choose.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($services as $s) { $isPharmacy = $s[1] === 'Pharmacy'; ?>
                <div class="col-sm-6 col-lg-3">
                    <div class="service-card<?php echo $isPharmacy ? ' pharmacy' : ''; ?>">
                        <span class="icon-bubble"><i class="bi <?php echo hms_e($s[0]); ?>"></i></span>
                        <h3><?php echo hms_e($s[1]); ?></h3>
                        <p><?php echo hms_e($s[2]); ?></p>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>
</section>

<section id="pharmacy" class="pharmacy-band">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-5">
                <div class="pharmacy-visual">
                    <div class="big-icon"><i class="bi bi-capsule-pill"></i></div>
                    <h3 class="fw-bold mt-3"><?php echo hms_e(HMS_BRAND_SHORT === 'BAYNAX' ? 'Baynax' : HMS_BRAND_SHORT); ?> Pharmacy</h3>
                    <p class="mt-2" style="color:#d7f0e8">Bring your prescription from any doctor or clinic, or simply tell us how you feel - our pharmacist will find the right medicine and explain how to take it.</p>
                    <div class="hours mt-4"><i class="bi bi-clock me-2" style="color:#86efac"></i><?php echo hms_e(HMS_BRAND_HOURS); ?></div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="section-title mb-4">
                    <div class="eyebrow"><i class="bi bi-capsule"></i> Why choose us</div>
                    <h2 class="mt-2">Medicines you can trust</h2>
                </div>
                <div class="row">
                    <?php foreach ($pharmacyPoints as $pt) { ?>
                        <div class="col-md-6">
                            <div class="point"><span class="icon-bubble green"><i class="bi <?php echo hms_e($pt[0]); ?>"></i></span><div><h4><?php echo hms_e($pt[1]); ?></h4><p><?php echo hms_e($pt[2]); ?></p></div></div>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="visit" class="bg-mint">
    <div class="container">
        <div class="section-title text-center mb-5">
            <div class="eyebrow justify-content-center"><i class="bi bi-signpost-2"></i> Your visit</div>
            <h2 class="mt-2">How it works</h2>
        </div>
        <div class="row g-4 steps">
            <div class="col-md-6 col-lg-3"><div class="step"><h5>Bring your prescription</h5><p>Or tell the pharmacist your symptoms and they will suggest the right treatment.</p></div></div>
            <div class="col-md-6 col-lg-3"><div class="step"><h5>We check and prepare</h5><p>The pharmacist checks the dose and picks stock that is well within its expiry date.</p></div></div>
            <div class="col-md-6 col-lg-3"><div class="step"><h5>Pay your way</h5><p>Cash, Telesom, Somtel or bank - you always get a printed receipt.</p></div></div>
            <div class="col-md-6 col-lg-3"><div class="step"><h5>Take home with advice</h5><p>We explain how and when to take each medicine before you leave.</p></div></div>
        </div>
    </div>
</section>

<section id="about">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <div class="eyebrow"><i class="bi bi-info-circle"></i> About us</div>
                <h2 class="fw-bold mt-2" style="color:var(--deep)">About <?php echo hms_e($brandName); ?></h2>
                <p class="mt-3 text-muted" style="line-height:1.8"><?php echo hms_e($aboutText !== '' ? $aboutText : $brandName . ' is a community pharmacy offering genuine medicines at fair prices, with pharmacists who take the time to explain how to take every medicine.'); ?></p>
            </div>
            <div class="col-lg-6">
                <div class="row g-3">
                    <div class="col-6"><div class="contact-card"><span class="icon-bubble"><i class="bi bi-shield-check"></i></span><h6 class="fw-bold mt-3">Tracked stock</h6><p class="small text-muted mb-0">Every batch is recorded with its expiry date, from supplier to shelf.</p></div></div>
                    <div class="col-6"><div class="contact-card"><span class="icon-bubble green"><i class="bi bi-cash-coin"></i></span><h6 class="fw-bold mt-3">Clear billing</h6><p class="small text-muted mb-0">Printed receipts for every payment - Cash, Telesom, Somtel or bank.</p></div></div>
                    <div class="col-6"><div class="contact-card"><span class="icon-bubble"><i class="bi bi-people"></i></span><h6 class="fw-bold mt-3">Caring team</h6><p class="small text-muted mb-0">Friendly pharmacists who listen and explain.</p></div></div>
                    <div class="col-6"><div class="contact-card"><span class="icon-bubble green"><i class="bi bi-lightning-charge"></i></span><h6 class="fw-bold mt-3">Quick service</h6><p class="small text-muted mb-0">Fast, computerised counter - in and out in minutes.</p></div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if ($galleryImages) { ?>
<section id="gallery" class="bg-mint">
    <div class="container">
        <div class="section-title text-center mb-5"><div class="eyebrow justify-content-center"><i class="bi bi-images"></i> Gallery</div><h2 class="mt-2">Inside <?php echo hms_e($brandName); ?></h2></div>
        <div class="row g-3">
            <?php foreach (array_slice($galleryImages, 0, 9) as $img) { ?>
                <div class="col-sm-6 col-lg-4"><img class="gallery-img" loading="lazy" src="assets/images/baynax-gallery/<?php echo hms_e(rawurlencode($img)); ?>" alt="<?php echo hms_e($brandName); ?>"></div>
            <?php } ?>
        </div>
    </div>
</section>
<?php } ?>

<section id="contact">
    <div class="container">
        <div class="cta d-flex flex-wrap align-items-center justify-content-between gap-3 mb-5">
            <div><h3 class="fw-bold mb-1">Need a medicine now?</h3><div style="color:#d7f0e8">Call us to check it is in stock, or simply walk in - we are open every day.</div></div>
            <a class="btn btn-green btn-lg rounded-pill px-4" href="tel:<?php echo hms_e(preg_replace('/[^0-9+]/', '', $phone)); ?>"><i class="bi bi-telephone-fill me-2"></i><?php echo hms_e($phone); ?></a>
        </div>
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="row g-3">
                    <div class="col-md-4"><div class="contact-card"><span class="icon-bubble"><i class="bi bi-geo-alt"></i></span><div class="small text-muted mt-3">Address</div><strong><?php echo hms_e($address); ?></strong></div></div>
                    <div class="col-md-4"><div class="contact-card"><span class="icon-bubble"><i class="bi bi-telephone"></i></span><div class="small text-muted mt-3">Phone</div><strong><?php echo hms_e($phone); ?></strong></div></div>
                    <div class="col-md-4"><div class="contact-card"><span class="icon-bubble"><i class="bi bi-envelope"></i></span><div class="small text-muted mt-3">Email</div><strong class="text-break"><?php echo hms_e($email); ?></strong></div></div>
                    <div class="col-12"><div class="contact-card"><span class="icon-bubble green"><i class="bi bi-clock"></i></span><div class="small text-muted mt-3">Opening hours</div><strong><?php echo hms_e(HMS_BRAND_HOURS); ?></strong></div></div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="contact-card">
                    <h3 class="h5 fw-bold mb-3" style="color:var(--deep)">Send us a message</h3>
                    <form method="post">
                        <?php echo hms_csrf_field(); ?>
                        <div class="mb-3"><input class="form-control" name="fullname" placeholder="Full name" required></div>
                        <div class="mb-3"><input class="form-control" type="email" name="emailid" placeholder="Email address" required></div>
                        <div class="mb-3"><input class="form-control" type="tel" name="mobileno" placeholder="Phone number" required></div>
                        <div class="mb-3"><textarea class="form-control" name="description" rows="4" placeholder="How can we help?" required></textarea></div>
                        <button class="btn btn-brand rounded-pill px-4" type="submit" name="submit"><i class="bi bi-send me-2"></i>Send message</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="pt-5 pb-4">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <img src="assets/images/baynax-logo-full-light.png?v=3" alt="<?php echo hms_e($brandName); ?>" style="height:52px">
                <p class="small mt-3"><?php echo hms_e(HMS_BRAND_SLOGAN); ?>. A community pharmacy - prescriptions, everyday medicines and health products.</p>
            </div>
            <div class="col-6 col-lg-2"><h6>Pharmacy</h6><ul class="list-unstyled small lh-lg"><li><a href="#services">Products &amp; services</a></li><li><a href="#visit">How it works</a></li><li><a href="#about">About us</a></li></ul></div>
            <div class="col-6 col-lg-2"><h6>Customers</h6><ul class="list-unstyled small lh-lg"><li><a href="#pharmacy">Prescriptions</a></li><li><a href="#pharmacy">Medicines</a></li><li><a href="#contact">Opening hours</a></li></ul></div>
            <div class="col-lg-3"><h6>Staff</h6><p class="small">Pharmacists and the owner sign in to the pharmacy system here.</p><a class="btn btn-brand btn-sm rounded-pill px-3" href="hms/login.php"><i class="bi bi-box-arrow-in-right me-1"></i> Staff Login</a></div>
        </div>
        <hr style="border-color:rgba(255,255,255,.12)">
        <div class="small d-flex flex-wrap justify-content-between gap-2"><span>&copy; <?php echo date('Y'); ?> <?php echo hms_e($brandName); ?>. All rights reserved.</span><span><?php echo hms_e($address); ?></span></div>
    </div>
</footer>

<a class="btn btn-green rounded-pill shadow floating-call d-lg-none" href="tel:<?php echo hms_e(preg_replace('/[^0-9+]/', '', $phone)); ?>"><i class="bi bi-telephone-fill"></i> Call</a>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
