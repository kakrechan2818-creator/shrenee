<?php
include "header.php";
?>

<style>
    /* ===================================================
       OFFERS PAGE CUSTOM STYLES
       =================================================== */
    .offers-hero {
        background: linear-gradient(rgba(11,11,11,0.75), rgba(11,11,11,0.95)), url('https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1500&q=80');
        background-size: cover;
        background-position: center;
        padding: 90px 5% 50px 5%;
        text-align: center;
        border-bottom: 1px solid var(--border-gold);
    }

    .offers-hero h1 {
        font-family: 'Cinzel', serif;
        font-size: 3rem;
        color: var(--gold-primary);
        margin-bottom: 15px;
    }

    .offers-hero p {
        color: var(--text-light);
        max-width: 700px;
        margin: 0 auto;
        font-size: 1.05rem;
    }

    .offers-container {
        padding: 60px 5% 80px 5%;
        max-width: 1300px;
        margin: 0 auto;
    }

    .offers-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 35px;
    }

    .offer-card {
        background: var(--bg-dark-card);
        border: 1px solid var(--border-gold);
        border-radius: 12px;
        overflow: hidden;
        backdrop-filter: blur(12px);
        transition: 0.4s ease;
        position: relative;
    }

    .offer-card:hover {
        transform: translateY(-8px);
        border-color: var(--gold-primary);
        box-shadow: 0 12px 30px rgba(212, 175, 55, 0.25);
    }

    .offer-img-box {
        position: relative;
        height: 200px;
        overflow: hidden;
    }

    .offer-img-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .offer-discount-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        background: var(--gold-gradient);
        color: #000;
        font-weight: 700;
        font-size: 0.85rem;
        padding: 6px 14px;
        border-radius: 20px;
        text-transform: uppercase;
        box-shadow: 0 4px 10px rgba(0,0,0,0.5);
    }

    .offer-content {
        padding: 25px;
    }

    .offer-content h3 {
        font-family: 'Cinzel', serif;
        color: #fff;
        font-size: 1.4rem;
        margin-bottom: 10px;
    }

    .offer-content p {
        color: #aaa;
        font-size: 0.88rem;
        margin-bottom: 20px;
        line-height: 1.6;
    }

    /* Coupon Box */
    .coupon-code-box {
        background: rgba(0,0,0,0.6);
        border: 1px dashed var(--border-gold);
        padding: 10px 15px;
        border-radius: 6px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .coupon-code-box span {
        color: var(--gold-light);
        font-size: 0.8rem;
    }

    .coupon-code-box strong {
        color: var(--gold-primary);
        font-size: 1.05rem;
        letter-spacing: 1px;
    }

    .btn-claim-offer {
        display: block;
        width: 100%;
        text-align: center;
        background: var(--gold-gradient);
        color: #000;
        font-weight: 600;
        padding: 12px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 0.9rem;
        text-transform: uppercase;
        transition: 0.3s;
        outline: none !important;
    }

    .btn-claim-offer:hover {
        box-shadow: 0 0 15px rgba(212, 175, 55, 0.6);
    }
</style>

<section class="offers-hero">
    <h1>Exclusive Deals & Packages</h1>
    <p>Unlock unmatched value with our handpicked seasonal packages and promo codes.</p>
</section>

<div class="offers-container">
    <div class="offers-grid">

        <!-- Offer 1: Early Bird -->
        <div class="offer-card">
            <div class="offer-img-box">
                <img src="https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=600&q=80" alt="Early Bird Booking">
                <span class="offer-discount-badge">25% OFF</span>
            </div>
            <div class="offer-content">
                <h3>Early Bird Discount</h3>
                <p>Book your stay at least 15 days in advance and enjoy flat 25% off on all Suite categories with complimentary breakfast.</p>
                <div class="coupon-code-box">
                    <span>Use Promo Code:</span>
                    <strong>EARLY25</strong>
                </div>
                <a href="reserve.php?promo=EARLY25" class="btn-claim-offer">Claim Offer</a>
            </div>
        </div>

        <!-- Offer 2: Honeymoon Special -->
        <div class="offer-card">
            <div class="offer-img-box">
                <img src="https://images.unsplash.com/photo-1578683010236-d716f9a3f461?auto=format&fit=crop&w=600&q=80" alt="Honeymoon Special">
                <span class="offer-discount-badge">Royal Couple</span>
            </div>
            <div class="offer-content">
                <h3>Romantic Honeymoon Escape</h3>
                <p>Includes Presidential Suite stay, candlelight dinner at our rooftop dining, room flower decoration, and free cake.</p>
                <div class="coupon-code-box">
                    <span>Use Promo Code:</span>
                    <strong>ROMANCE30</strong>
                </div>
                <a href="reserve.php?promo=ROMANCE30" class="btn-claim-offer">Claim Offer</a>
            </div>
        </div>

        <!-- Offer 3: Weekend Getaway -->
        <div class="offer-card">
            <div class="offer-img-box">
                <img src="https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?auto=format&fit=crop&w=600&q=80" alt="Weekend Getaway">
                <span class="offer-discount-badge">15% OFF</span>
            </div>
            <div class="offer-content">
                <h3>Weekend Getaway Package</h3>
                <p>Unwind over the weekend with free access to pool, late checkout up to 3 PM, and 15% discount on food orders.</p>
                <div class="coupon-code-box">
                    <span>Use Promo Code:</span>
                    <strong>WEEKEND15</strong>
                </div>
                <a href="reserve.php?promo=WEEKEND15" class="btn-claim-offer">Claim Offer</a>
            </div>
        </div>

    </div>
</div>
<?php
include "footer.php";
?>
