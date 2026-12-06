<?php
$pageTitle = 'Certifications & Quality';
require_once __DIR__ . '/../../includes/header.php';
?>
<main class="container kb-main">
    <div class="kb-legal-wrap">
        <div class="kb-page-head">
            <div>
                <span class="kb-badge badge-mint" style="margin-bottom:8px;">&#10003; Verified Standards</span>
                <h1 class="kb-title">Certifications &amp; Food Safety</h1>
                <p class="kb-sub">Our commitment to clean brewing, transparent ingredients, and café compliance.</p>
            </div>
            <a href="menu.php" class="kb-btn kb-btn-pink kb-btn-sm">Explore Menu &rarr;</a>
        </div>

        <section class="kb-cert-grid">
            <article class="kb-cert-card">
                <span class="kb-badge badge-mint" style="align-self:flex-start;">Sanitary &amp; Hygiene</span>
                <h2 class="kb-card-title">LGU Sanitary Permit</h2>
                <p style="font-size:0.9rem; color:var(--ink-muted);">Daily sanitization of espresso wands, blenders, prep counters, and cold storage temperatures monitored per shift.</p>
                <span class="mono" style="font-size:0.78rem; color:var(--ink-subtle); margin-top:auto;">Permit Ref: SP-2026-KPB-001</span>
            </article>

            <article class="kb-cert-card">
                <span class="kb-badge badge-peach" style="align-self:flex-start;">Business Compliance</span>
                <h2 class="kb-card-title">DTI &amp; Mayor&rsquo;s Permit</h2>
                <p style="font-size:0.9rem; color:var(--ink-muted);">Registered Philippine specialty café &amp; bakery operating in accordance with local health and food-handling ordinances.</p>
                <span class="mono" style="font-size:0.78rem; color:var(--ink-subtle); margin-top:auto;">Reg. Ref: DTI-KPB-2026</span>
            </article>

            <article class="kb-cert-card">
                <span class="kb-badge badge-butter" style="align-self:flex-start;">Ingredient Standards</span>
                <h2 class="kb-card-title">Ethically Sourced Beans &amp; Uji Matcha</h2>
                <p style="font-size:0.9rem; color:var(--ink-muted);">100% single-origin &amp; signature Arabica blends roasted in small batches, paired with ceremonial-grade Uji matcha.</p>
                <span class="mono" style="font-size:0.78rem; color:var(--ink-subtle); margin-top:auto;">Batch Tested Monthly</span>
            </article>
        </section>

        <article class="kb-card" style="margin-top:20px;">
            <h2 class="kb-card-title" style="margin-bottom:8px;">Allergen &amp; Dietary Notice</h2>
            <p style="font-size:0.92rem; color:var(--ink-muted); line-height:1.65;">
                Our kitchen handles <strong>dairy milk, oat milk, tree nuts/hazelnut glazes, wheat/gluten, eggs, and soy</strong>. While our crew cleans equipment carefully between orders, cross-contact may still occur. Please leave a note in your checkout instructions or inform our barista if you have severe food allergies.
            </p>
        </article>
    </div>
</main>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>