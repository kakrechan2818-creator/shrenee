<style>
    /* ===================================================
       FOOTER STYLES
       =================================================== */
    footer {
        background: #050505;
        border-top: 1px solid var(--border-gold);
        padding: 60px 5% 20px 5%;
        margin-top: 50px;
    }

    .footer-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 40px;
        max-width: 1300px;
        margin: 0 auto;
        padding-bottom: 40px;
        border-bottom: 1px solid rgba(255,255,255,0.08);
    }

    .footer-box h3 {
        font-family: 'Cinzel', serif;
        color: var(--gold-primary);
        font-size: 1.2rem;
        margin-bottom: 20px;
    }

    .footer-box p {
        color: #aaa;
        font-size: 0.88rem;
        line-height: 1.6;
    }

    .footer-links {
        list-style: none;
    }

    .footer-links li {
        margin-bottom: 10px;
    }

    .footer-links a {
        color: var(--text-light);
        text-decoration: none;
        font-size: 0.9rem;
        transition: 0.3s;
    }

    .footer-links a:hover {
        color: var(--gold-primary);
        padding-left: 5px;
    }

    .social-icons {
        display: flex;
        gap: 15px;
        margin-top: 15px;
    }

    .social-icons a {
        width: 38px;
        height: 38px;
        border: 1px solid var(--border-gold);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--gold-primary);
        text-decoration: none;
        transition: 0.3s;
    }

    .social-icons a:hover {
        background: var(--gold-gradient);
        color: #000;
    }

    .copyright {
        text-align: center;
        padding-top: 20px;
        font-size: 0.85rem;
        color: #777;
    }
</style>

<footer>
    <div class="footer-grid">
        <div class="footer-box">
            <a href="index.php" class="logo" style="display:inline-block; margin-bottom: 15px;">ShreNee Hotel & Resort</a>
            <p>Experience the ultimate luxury staycation in Ahmedabad with fine dining, modern suites, and royal treatment.</p>
            <div class="social-icons">
                <a href="https://www.facebook.com/login/"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="https://www.instagram.com/"><i class="fa-brands fa-instagram"></i></a>
                <a href="https://x.com/"><i class="fa-brands fa-twitter"></i></a>
                <a href="https://www.youtube.com/"><i class="fa-brands fa-youtube"></i></a>
            </div>
        </div>

        <div class="footer-box">
            <h3>Quick Links</h3>
            <ul class="footer-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About Us</a></li>
                <li><a href="rooms.php">Rooms & Suites</a></li>
                <li><a href="food.php">Restaurant Menu</a></li>
                <li><a href="offers.php">Exclusive Offers</a></li>
            </ul>
        </div>

        <div class="footer-box">
            <h3>Guest Support</h3>
            <ul class="footer-links">
                <li><a href="contact.php">Contact & Location</a></li>
                <li><a href="reserve.php">Book Room Now</a></li>
                <li><a href="my_booking.php">My Reservations</a></li>
                <li><a href="login.php">Guest Login</a></li>
            </ul>
        </div>

        <div class="footer-box">
            <h3>Contact Us</h3>
            <p><i class="fa-solid fa-location-dot" style="color:var(--gold-primary);"></i> 150ft road, Rajkot, Gujarat</p>
            <p style="margin-top: 10px;"><i class="fa-solid fa-phone" style="color:var(--gold-primary);"></i> +91 98765 43210</p>
            <p style="margin-top: 10px;"><i class="fa-solid fa-envelope" style="color:var(--gold-primary);"></i> info@shreneelounge.com</p>
        </div>
    </div>

    <div class="copyright">
        &copy; <?= date('Y'); ?> ShreNee Hotel & Resort. All Rights Reserved. Designed for Luxury Experience.
    </div>
</footer>

</body>
</html>
