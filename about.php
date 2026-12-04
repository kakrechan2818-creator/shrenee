<?php
include "header.php";
?>

<style>
    /* ===================================================
       ABOUT PAGE CUSTOM STYLES
       =================================================== */
    .about-hero {
        background: linear-gradient(rgba(11,11,11,0.7), rgba(11,11,11,0.95)), url('img/about.jpg');
        background-size: cover;
        background-position: center;
        padding: 90px 5% 50px 5%;
        text-align: center;
        border-bottom: 1px solid var(--border-gold);
    }

    .about-hero h1 {
        font-family: 'Cinzel', serif;
        font-size: 3rem;
        color: var(--gold-primary);
        margin-bottom: 15px;
    }

    .about-hero p {
        color: var(--text-light);
        max-width: 750px;
        margin: 0 auto;
        font-size: 1.05rem;
    }

    .about-content {
        padding: 80px 5%;
        max-width: 1200px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 50px;
        align-items: center;
    }

    .about-img-box {
        position: relative;
    }

    .about-img-box img {
        width: 100%;
        border-radius: 12px;
        border: 1px solid var(--border-gold);
        box-shadow: 0 10px 30px rgba(0,0,0,0.8);
    }

    .about-text h2 {
        font-family: 'Cinzel', serif;
        font-size: 2.2rem;
        color: var(--gold-primary);
        margin-bottom: 20px;
    }

    .about-text p {
        color: #ccc;
        line-height: 1.8;
        margin-bottom: 20px;
        font-size: 0.95rem;
    }

    /* Core Values / Features */
    .features-grid {
        padding: 40px 5% 80px 5%;
        max-width: 1200px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 25px;
    }

    .feature-card {
        background: var(--bg-dark-card);
        border: 1px solid var(--border-gold);
        border-radius: 10px;
        padding: 30px 20px;
        text-align: center;
        backdrop-filter: blur(10px);
        transition: 0.3s;
    }

    .feature-card:hover {
        transform: translateY(-5px);
        border-color: var(--gold-primary);
        box-shadow: 0 10px 25px rgba(212, 175, 55, 0.2);
    }

    .feature-card i {
        font-size: 2.5rem;
        color: var(--gold-primary);
        margin-bottom: 15px;
    }

    .feature-card h3 {
        font-family: 'Cinzel', serif;
        color: #fff;
        margin-bottom: 10px;
        font-size: 1.2rem;
    }

    .feature-card p {
        color: #aaa;
        font-size: 0.85rem;
        line-height: 1.6;
    }
</style>

<section class="about-hero">
    <h1>About ShreNee Hotel & Resort</h1>
    <p>Redefining luxury hospitality with unmatched elegance, royal dining, and world-class comfort in Ahmedabad.</p>
</section>

<!-- Story Section -->
<div class="about-content">
    <div class="about-img-box">
        <img src="img/bg1.jpg">
    </div>
    <div class="about-text">
        <h2>A Legacy of Luxury & Royal Hospitality</h2>
        <p>Welcome to <strong>ShreNee Hotel & Resort</strong>, where timeless architecture meets modern grandeur. Designed for travelers seeking ultimate comfort, our resort offers an exceptional escape with state-of-the-art amenities and personal hospitality.</p>
        <p>Whether you are here for business, family vacation, or romantic getaways, our dedicated staff ensures every moment of your stay is remarkable.</p>
        <a href="rooms.php" class="btn-reserve" style="display:inline-block; text-decoration:none;">Explore Our Rooms</a>
    </div>
</div>

<!-- Key Pillars Section -->
<section style="background: rgba(0,0,0,0.4); border-top: 1px solid var(--border-gold);">
    <div style="text-align:center; padding-top: 50px;">
        <h2 style="font-family:'Cinzel', serif; color: var(--gold-primary); font-size: 2rem;">Why Choose Us</h2>
    </div>
    <div class="features-grid">
        <div class="feature-card">
            <i class="fa-solid fa-crown"></i>
            <h3>Royal Ambience</h3>
            <p>Thoughtfully crafted interiors with high-end luxury aesthetic and premium comfort.</p>
        </div>

        <div class="feature-card">
            <i class="fa-solid fa-utensils"></i>
            <h3>Gourmet Dining</h3>
            <p>Multicuisine master chefs delivering authentic flavors right to your plate or room.</p>
        </div>

        <div class="feature-card">
            <i class="fa-solid fa-bell-concierge"></i>
            <h3>24/7 Room Service</h3>
            <p>Round-the-clock concierge and prompt room management services for your comfort.</p>
        </div>

        <div class="feature-card">
            <i class="fa-solid fa-shield-halved"></i>
            <h3>Safe & Hygienic</h3>
            <p>Highest standards of hygiene, sanitization, and 24-hour security monitoring.</p>
        </div>
    </div>
</section>
<?php
include "footer.php";
?>
