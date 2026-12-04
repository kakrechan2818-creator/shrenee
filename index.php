<?php
include "header.php";
?>

<style>
    /* ===================================================
        HOME PAGE CUSTOM STYLES
        =================================================== */

    /* 1. HERO SLIDER SECTION */
    .hero-slider {
        position: relative;
        width: 100%;
        height: 85vh;
        overflow: hidden;
     
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .slide {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        transition: opacity 1s ease-in-out;
        background-size: cover;
        background-position: center;
    }

    .slide.active {
        opacity: 1;
    }

    .slide-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(180deg, rgba(11,11,11,0.6) 0%, rgba(11,11,11,0.95) 100%);
    }

    .hero-content {
        position: relative;
        z-index: 2;
        text-align: center;
        max-width: 900px;
        width: 100%;
        padding: 0 20px;
        margin: auto;
        transform: translateY(-40px);
    }

    .hero-content h1 {
        font-family: 'Cinzel', serif;
        font-size: 3.5rem;
        color: var(--gold-primary);
        margin-bottom: 15px;
        text-shadow: 0 4px 15px rgba(0,0,0,0.8);
    }

    .hero-content p {
        font-size: 1.2rem;
        color: var(--text-light);
        margin-bottom: 30px;
        letter-spacing: 1px;
    }

    /* Quick Search Bar */
    .search-bar {
        background: var(--bg-dark-card);
        backdrop-filter: blur(15px);
        border: 1px solid var(--border-gold);
        border-radius: 8px;
        padding: 20px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    }

    .input-group {
        display: flex;
        flex-direction: column;
        text-align: left;
    }

    .input-group label {
        font-size: 0.8rem;
        color: var(--gold-light);
        margin-bottom: 5px;
        text-transform: uppercase;
    }

    .input-group input, .input-group select {
        background: rgba(0,0,0,0.6);
        border: 1px solid var(--border-gold);
        color: #fff;
        padding: 10px;
        border-radius: 4px;
        font-size: 0.9rem;
        outline: none !important;
        transition: 0.3s;
    }

    /* Date picker calendar icon white color */
    .input-group input[type="date"]::-webkit-calendar-picker-indicator {
        filter: invert(1);
        cursor: pointer;
    }

    .input-group input:focus, .input-group select:focus {
        border-color: var(--gold-primary);
        box-shadow: 0 0 8px rgba(212, 175, 55, 0.4);
    }

    .btn-search {
        background: var(--gold-gradient);
        color: #000;
        font-weight: 600;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        padding: 12px;
        text-transform: uppercase;
        align-self: flex-end;
        transition: 0.3s;
        outline: none !important;
    }

    .btn-search:hover {
        box-shadow: 0 0 15px rgba(212, 175, 55, 0.6);
        transform: translateY(-2px);
    }

    /* 2. SECTION TITLE */
    .section-padding {
        padding: 80px 5%;
    }

    .section-title {
        text-align: center;
        margin-bottom: 50px;
    }

    .section-title h2 {
        font-family: 'Cinzel', serif;
        font-size: 2.5rem;
        color: var(--gold-primary);
        position: relative;
        display: inline-block;
    }

    .section-title h2::after {
        content: '';
        display: block;
        width: 60%;
        height: 2px;
        background: var(--gold-gradient);
        margin: 10px auto 0;
    }

    .section-title p {
        color: #aaa;
        margin-top: 10px;
    }

    /* 3. ROOM CATEGORIES (GLASS CARDS) */
    .rooms-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 30px;
    }

    .room-card {
        background: var(--bg-dark-card);
        border: 1px solid var(--border-gold);
        border-radius: 10px;
        overflow: hidden;
        transition: 0.4s ease;
    }

    .room-card:hover {
        transform: translateY(-8px);
        border-color: var(--gold-primary);
        box-shadow: 0 10px 30px rgba(212, 175, 55, 0.2);
    }

    .room-img {
        width: 100%;
        height: 220px;
        object-fit: cover;
    }

    .room-info {
        padding: 20px;
    }

    .room-info h3 {
        font-family: 'Cinzel', serif;
        color: #fff;
        font-size: 1.4rem;
        margin-bottom: 10px;
    }

    .room-price {
        font-size: 1.2rem;
        color: var(--gold-primary);
        font-weight: 600;
        margin-bottom: 15px;
    }

    .room-features {
        display: flex;
        gap: 15px;
        color: #aaa;
        font-size: 0.85rem;
        margin-bottom: 20px;
    }

    .btn-card {
        display: block;
        text-align: center;
        background: transparent;
        border: 1px solid var(--gold-primary);
        color: var(--gold-primary);
        padding: 10px;
        border-radius: 4px;
        text-decoration: none;
        font-weight: 500;
        transition: 0.3s;
        outline: none !important;
    }

    .btn-card:hover {
        background: var(--gold-gradient);
        color: #000;
    }

    /* 4. LIVE STATS COUNTER */
    .stats-section {
        background: linear-gradient(rgba(0,0,0,0.85), rgba(0,0,0,0.85)), url('img/bg3.jpg');
        background-size: cover;
        background-attachment: fixed;
        padding: 60px 5%;
        border-top: 1px solid var(--border-gold);
        border-bottom: 1px solid var(--border-gold);
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 30px;
        text-align: center;
    }

    .stat-box i {
        font-size: 2.5rem;
        color: var(--gold-primary);
        margin-bottom: 10px;
    }

    .stat-box h3 {
        font-size: 2.2rem;
        color: #fff;
        margin-bottom: 5px;
    }

    .stat-box p {
        color: var(--gold-light);
        font-size: 0.9rem;
    }

    /* BACK TO TOP BUTTON */
    .back-to-top {
        position: fixed;
        bottom: 30px;
        right: 30px;
        background: var(--gold-gradient);
        color: #000;
        width: 45px;
        height: 45px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        cursor: pointer;
        border: none;
        box-shadow: 0 4px 15px rgba(0,0,0,0.5);
        opacity: 0;
        visibility: hidden;
        transition: 0.3s;
        z-index: 999;
        outline: none !important;
    }

    .back-to-top.show {
        opacity: 1;
        visibility: visible;
    }

    @media (max-width: 768px) {
        .hero-content h1 { font-size: 2.2rem; }
        .hero-content p { font-size: 1rem; }
    }
</style>

<!-- 1. HERO SLIDER & QUICK BOOKING FORM -->
<section class="hero-slider">
    <!-- Slide 1 -->
    <div class="slide active" style="background-image: url('img/bg1.jpg');">
        <div class="slide-overlay"></div>
    </div>
    <!-- Slide 2 -->
    <div class="slide" style="background-image: url('img/bg2.jpg');">
        <div class="slide-overlay"></div>
    </div>

    <div class="hero-content">
        <h1>Experience Royal Luxury</h1>
        <p>Welcome to ShreNee Hotel & Resort - Where Elegance Meets Comfort</p>

        <!-- Quick Search Bar (Updated to action="check.php") -->
        <form action="check.php" method="GET" class="search-bar">
            <div class="input-group">
                <label>Check-In</label>
                <input type="date" name="check_in" id="searchCheckIn" min="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="input-group">
                <label>Check-Out</label>
                <input type="date" name="check_out" id="searchCheckOut" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
            </div>
            <div class="input-group">
                <label>Room Category</label>
                <select name="type">
                    <option value="all">All Rooms</option>
                    <option value="standard">Standard</option>
                    <option value="deluxe">Deluxe</option>
                    <option value="super_deluxe">Super Deluxe</option>
                    <option value="executive">Executive</option>
                    <option value="presidential">Presidential</option>
                </select>
            </div>
            <button type="submit" class="btn-search"><i class="fa-solid fa-magnifying-glass"></i> Check</button>
        </form>
        <script>
            const searchCheckIn = document.getElementById('searchCheckIn');
            const searchCheckOut = document.getElementById('searchCheckOut');
            searchCheckIn.addEventListener('change', () => {
                const minCheckout = new Date(searchCheckIn.value + 'T00:00:00');
                minCheckout.setDate(minCheckout.getDate() + 1);
                searchCheckOut.min = [minCheckout.getFullYear(), String(minCheckout.getMonth() + 1).padStart(2, '0'), String(minCheckout.getDate()).padStart(2, '0')].join('-');
                if (searchCheckOut.value && searchCheckOut.value < searchCheckOut.min) searchCheckOut.value = '';
            });
        </script>
    </div>
</section>

<!-- 2. FEATURED ROOMS SECTION -->
<section class="section-padding">
    <div class="section-title">
        <h2>Luxury Accommodations</h2>
        <p>Explore our carefully designed suites for your maximum comfort</p>
    </div>

    <div class="rooms-grid">
        <!-- Room Card 1 -->
        <div class="room-card">
            <img src="img/delux.jpg" alt="Deluxe Room" class="room-img">
            <div class="room-info">
                <h3>Deluxe Room</h3>
                <div class="room-price">&#8377; 3,500 <span style="font-size:0.8rem; color:#aaa;">/ Night</span></div>
                <div class="room-features">
                    <span><i class="fa-solid fa-bed"></i> King Bed</span>
                    <span><i class="fa-solid fa-wifi"></i> Free WiFi</span>
                    <span><i class="fa-solid fa-snowflake"></i> AC</span>
                </div>
                <a href="reserve.php?room=deluxe" class="btn-card">Book Now</a>
            </div>
        </div>

        <!-- Room Card 2 -->
        <div class="room-card">
            <img src="img/Executive.jpg" alt="Executive Room" class="room-img">
            <div class="room-info">
                <h3>Executive Suite</h3>
                <div class="room-price">&#8377; 5,500 <span style="font-size:0.8rem; color:#aaa;">/ Night</span></div>
                <div class="room-features">
                    <span><i class="fa-solid fa-bed"></i> Super King</span>
                    <span><i class="fa-solid fa-utensils"></i> Breakfast</span>
                    <span><i class="fa-solid fa-tv"></i> Smart TV</span>
                </div>
                <a href="reserve.php?room=executive" class="btn-card">Book Now</a>
            </div>
        </div>

        <!-- Room Card 3 -->
        <div class="room-card">
            <img src="img/Presidential.jpg" alt="Presidential Suite" class="room-img">
            <div class="room-info">
                <h3>Presidential Suite</h3>
                <div class="room-price">&#8377; 12,000 <span style="font-size:0.8rem; color:#aaa;">/ Night</span></div>
                <div class="room-features">
                    <span><i class="fa-solid fa-bath"></i> Jacuzzi</span>
                    <span><i class="fa-solid fa-martini-glass"></i> Mini Bar</span>
                    <span><i class="fa-solid fa-mountain-sun"></i> Balcony</span>
                </div>
                <a href="reserve.php?room=presidential" class="btn-card">Book Now</a>
            </div>
        </div>
    </div>
</section>

<!-- 3. LIVE COUNTER SECTION -->
<section class="stats-section">
    <div class="stats-grid">
        <div class="stat-box">
            <i class="fa-solid fa-hotel"></i>
            <h3>50+</h3>
            <p>Luxury Rooms</p>
        </div>
        <div class="stat-box">
            <i class="fa-solid fa-users"></i>
            <h3>15,000+</h3>
            <p>Happy Guests</p>
        </div>
        <div class="stat-box">
            <i class="fa-solid fa-award"></i>
            <h3>12+</h3>
            <p>Awards Won</p>
        </div>
        <div class="stat-box">
            <i class="fa-solid fa-star"></i>
            <h3>4.9/5</h3>
            <p>User Rating</p>
        </div>
    </div>
</section>

<!-- BACK TO TOP BUTTON -->
<button class="back-to-top" id="backToTop" onclick="scrollToTop()">
    <i class="fa-solid fa-arrow-up"></i>
</button>

<script>
    // Hero Slider Animation
    let slides = document.querySelectorAll('.slide');
    let currentSlide = 0;
    setInterval(() => {
        slides[currentSlide].classList.remove('active');
        currentSlide = (currentSlide + 1) % slides.length;
        slides[currentSlide].classList.add('active');
    }, 5000);

    // Back to top scroll listener
    const backToTop = document.getElementById('backToTop');
    window.addEventListener('scroll', () => {
        if (window.scrollY > 300) {
            backToTop.classList.add('show');
        } else {
            backToTop.classList.remove('show');
        }
    });

    function scrollToTop() {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
</script>
<script src="script.js"></script>
<?php
include "footer.php";
?>
