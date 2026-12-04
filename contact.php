<?php
include "header.php";
?>

<style>
    /* ===================================================
       CONTACT PAGE CUSTOM STYLES
       =================================================== */
    .contact-hero {
        padding: 60px 5% 30px 5%;
        text-align: center;
    }

    .contact-hero h1 {
        font-family: 'Cinzel', serif;
        font-size: 2.8rem;
        color: var(--gold-primary);
        margin-bottom: 10px;
    }

    .contact-hero p {
        color: var(--text-light);
        font-size: 1rem;
    }

    .contact-container {
        padding: 30px 5% 80px 5%;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 40px;
        max-width: 1300px;
        margin: 0 auto;
    }

    /* Info Cards Left Side */
    .info-box-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .info-card {
        background: var(--bg-dark-card);
        border: 1px solid var(--border-gold);
        border-radius: 10px;
        padding: 25px;
        display: flex;
        align-items: center;
        gap: 20px;
        backdrop-filter: blur(12px);
        transition: 0.3s;
    }

    .info-card:hover {
        border-color: var(--gold-primary);
        transform: translateX(5px);
        box-shadow: 0 5px 20px rgba(212, 175, 55, 0.2);
    }

    .info-icon {
        width: 55px;
        height: 55px;
        background: rgba(212, 175, 55, 0.1);
        border: 1px solid var(--border-gold);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        color: var(--gold-primary);
        flex-shrink: 0;
    }

    .info-text h3 {
        color: #fff;
        font-size: 1.1rem;
        margin-bottom: 5px;
    }

    .info-text p, .info-text a {
        color: #aaa;
        font-size: 0.9rem;
        text-decoration: none;
        transition: 0.3s;
        outline: none !important;
    }

    .info-text a:hover {
        color: var(--gold-primary);
    }

    /* Form Right Side */
    .contact-form-card {
        background: var(--bg-dark-card);
        border: 1px solid var(--border-gold);
        border-radius: 12px;
        padding: 35px;
        backdrop-filter: blur(12px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.8);
    }

    .contact-form-card h2 {
        font-family: 'Cinzel', serif;
        color: var(--gold-primary);
        margin-bottom: 20px;
        font-size: 1.8rem;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        color: var(--gold-light);
        font-size: 0.85rem;
        margin-bottom: 8px;
        text-transform: uppercase;
    }

    .form-group input, .form-group textarea {
        width: 100%;
        background: rgba(0,0,0,0.7);
        border: 1px solid var(--border-gold);
        color: #fff;
        padding: 12px;
        border-radius: 6px;
        font-size: 0.95rem;
        outline: none !important;
        transition: 0.3s;
    }

    .form-group textarea {
        height: 120px;
        resize: vertical;
    }

    .form-group input:focus, .form-group textarea:focus {
        border-color: var(--gold-primary);
        box-shadow: 0 0 10px rgba(212, 175, 55, 0.4);
    }

    .btn-send-message {
        width: 100%;
        background: var(--gold-gradient);
        color: #000;
        font-weight: 700;
        border: none;
        padding: 14px;
        border-radius: 6px;
        font-size: 0.95rem;
        text-transform: uppercase;
        cursor: pointer;
        transition: 0.3s;
        outline: none !important;
    }

    .btn-send-message:hover {
        box-shadow: 0 0 20px rgba(212, 175, 55, 0.6);
        transform: translateY(-2px);
    }

  
    
   
</style>

<section class="contact-hero">
    <h1>Contact ShreNee Hotel & Resort</h1>
    <p>We are here to assist you 24/7. Reach out to us for bookings and inquiries.</p>
</section>

<div class="contact-container">
    <!-- Contact Info Cards -->
    <div class="info-box-grid">
        <div class="info-card">
            <div class="info-icon"><i class="fa-solid fa-location-dot"></i></div>
            <div class="info-text">
                <h3>Our Location</h3>
                <p>Near ISKON TEMPLE, 150ft Road, Rajkot, Gujarat - 360015</p>
            </div>
        </div>

        <div class="info-card">
            <div class="info-icon"><i class="fa-solid fa-phone"></i></div>
            <div class="info-text">
                <h3>Phone & Whatsapp</h3>
                <p><a href="tel:+919876543210">+91 98765 43210</a></p>
                <p><a href="https://wa.me/919876543210" target="_blank"><i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp</a></p>
            </div>
        </div>

        <div class="info-card">
            <div class="info-icon"><i class="fa-solid fa-envelope"></i></div>
            <div class="info-text">
                <h3>Email Address</h3>
                <p><a href="mailto:info@shreneelounge.com">info@shreneelounge.com</a></p>
                <p><a href="mailto:support@shreneelounge.com">support@shreneelounge.com</a></p>
            </div>
        </div>

        <div class="info-card">
            <div class="info-icon"><i class="fa-solid fa-clock"></i></div>
            <div class="info-text">
                <h3>Working Hours</h3>
                <p>Reception: 24 / 7 Available</p>
                <p>Restaurant: 07:00 AM - 11:00 PM</p>
            </div>
        </div>
    </div>

    <!-- Contact Form -->
    <div class="contact-form-card">
        <h2>Send Us A Message</h2>
        <form action="contact_process.php" method="POST">
            <div class="form-group">
                <label>Your Name</label>
                <input type="text" name="name" required placeholder="Enter full name">
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="Enter email">
            </div>

            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" name="phone" required placeholder="Enter phone number">
            </div>

            <div class="form-group">
                <label>Subject</label>
                <input type="text" name="subject" required placeholder="Subject of message">
            </div>

            <div class="form-group">
                <label>Message</label>
                <textarea name="message" required placeholder="Write your message here..."></textarea>
            </div>

            <button type="submit" class="btn-send-message">Send Message</button>
        </form>
    </div>
</div>


<?php
include "footer.php";
?>
