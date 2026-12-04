<?php
include "header.php";
?>

<style>
    /* ===================================================
       GALLERY PAGE CUSTOM STYLES
       =================================================== */
    .gallery-hero {
        background: linear-gradient(rgba(11,11,11,0.75), rgba(11,11,11,0.95)), url('https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?auto=format&fit=crop&w=1500&q=80');
        background-size: cover;
        background-position: center;
        padding: 90px 5% 50px 5%;
        text-align: center;
        border-bottom: 1px solid var(--border-gold);
    }

    .gallery-hero h1 {
        font-family: 'Cinzel', serif;
        font-size: 3rem;
        color: var(--gold-primary);
        margin-bottom: 15px;
    }

    .gallery-hero p {
        color: var(--text-light);
        max-width: 700px;
        margin: 0 auto;
        font-size: 1.05rem;
    }

    /* Filter Buttons */
    .gallery-filters {
        padding: 40px 5% 20px 5%;
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 15px;
    }

    .gal-btn {
        background: var(--bg-dark-card);
        border: 1px solid var(--border-gold);
        color: var(--text-light);
        padding: 10px 24px;
        border-radius: 30px;
        font-size: 0.9rem;
        cursor: pointer;
        transition: 0.3s;
        outline: none !important;
    }

    .gal-btn.active, .gal-btn:hover {
        background: var(--gold-gradient);
        color: #000;
        font-weight: 600;
        border-color: transparent;
        box-shadow: 0 4px 15px rgba(212, 175, 55, 0.4);
    }

    /* Gallery Grid */
    .gallery-container {
        padding: 20px 5% 80px 5%;
        max-width: 1300px;
        margin: 0 auto;
    }

    .gallery-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 25px;
    }

    .gallery-item {
        position: relative;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid var(--border-gold);
        height: 250px;
        backdrop-filter: blur(10px);
        transition: 0.4s ease;
    }

    .gallery-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .gallery-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(to top, rgba(0,0,0,0.9), transparent 60%);
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        padding: 20px;
        opacity: 0;
        transition: 0.4s ease;
    }

    .gallery-overlay h3 {
        font-family: 'Cinzel', serif;
        color: var(--gold-primary);
        font-size: 1.2rem;
        margin-bottom: 4px;
    }

    .gallery-overlay p {
        color: #ccc;
        font-size: 0.85rem;
    }

    .gallery-item:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(212, 175, 55, 0.3);
        border-color: var(--gold-primary);
    }

    .gallery-item:hover img {
        transform: scale(1.1);
    }

    .gallery-item:hover .gallery-overlay {
        opacity: 1;
    }
</style>

<section class="gallery-hero">
    <h1>Our Visual Experience</h1>
    <p>Explore the royal ambiance, luxurious suites, fine dining, and tranquil spaces of ShreNee Hotel & Resort.</p>
</section>

<!-- Category Filter Buttons -->
<div class="gallery-filters">
    <button class="gal-btn active" onclick="filterGallery('all')">All Moments</button>
    <button class="gal-btn" onclick="filterGallery('rooms')">Rooms & Suites</button>
    <button class="gal-btn" onclick="filterGallery('dining')">Fine Dining</button>
    <button class="gal-btn" onclick="filterGallery('amenities')">Amenities & Pool</button>
    <button class="gal-btn" onclick="filterGallery('events')">Events & Banquet</button>
</div>

<!-- Gallery Grid Section -->
<div class="gallery-container">
    <div class="gallery-grid">

        <!-- Item 1: Rooms -->
        <div class="gallery-item" data-category="rooms">
            <img src="https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?auto=format&fit=crop&w=800&q=80" alt="Presidential Suite">
            <div class="gallery-overlay">
                <h3>Presidential Suite</h3>
                <p>Master bedroom with private jacuzzi view</p>
            </div>
        </div>

        <!-- Item 2: Dining -->
        <div class="gallery-item" data-category="dining">
            <img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=800&q=80" alt="Royal Dining Hall">
            <div class="gallery-overlay">
                <h3>Royal Dining Hall</h3>
                <p>Multi-cuisine gourmet experience</p>
            </div>
        </div>

        <!-- Item 3: Amenities -->
        <div class="gallery-item" data-category="amenities">
            <img src="https://images.unsplash.com/photo-1576013551627-0cc20b96c2a7?auto=format&fit=crop&w=800&q=80" alt="Infinity Swimming Pool">
            <div class="gallery-overlay">
                <h3>Infinity Pool</h3>
                <p>Temperature controlled rooftop pool</p>
            </div>
        </div>

        <!-- Item 4: Rooms -->
        <div class="gallery-item" data-category="rooms">
            <img src="https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&w=800&q=80" alt="Executive Lounge Suite">
            <div class="gallery-overlay">
                <h3>Executive Suite</h3>
                <p>Luxury interior with living area</p>
            </div>
        </div>

        <!-- Item 5: Events -->
        <div class="gallery-item" data-category="events">
            <img src="https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=800&q=80" alt="Grand Banquet Hall">
            <div class="gallery-overlay">
                <h3>Grand Banquet Hall</h3>
                <p>Perfect venue for corporate & wedding events</p>
            </div>
        </div>

        <!-- Item 6: Dining -->
        <div class="gallery-item" data-category="dining">
            <img src="https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=800&q=80" alt="Mocktail & Coffee Bar">
            <div class="gallery-overlay">
                <h3>Signature Lounge Bar</h3>
                <p>Exquisite mocktails & artisan coffees</p>
            </div>
        </div>

    </div>
</div>

<script>
    function filterGallery(category) {
        let items = document.querySelectorAll('.gallery-item');
        let buttons = document.querySelectorAll('.gal-btn');

        buttons.forEach(btn => btn.classList.remove('active'));
        event.target.classList.add('active');

        items.forEach(item => {
            if (category === 'all' || item.getAttribute('data-category') === category) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    }
</script>
<?php
include "footer.php";
?>
