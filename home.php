<?php
require_once "classes/database.php";
require_once "classes/auth.php";
require_once "classes/user.php";
require_once "classes/room.php";
require_once "classes/booking.php";
require_once "classes/mailer.php";
require_once "classes/pagination.php";
require_once "classes/adminlogger.php";
require_once "functions.php";
// Logged-in users can browse this page too; no redirect.
?>
<?php echo page_head("Grand Reserve Hotel"); ?>

<?php echo render_topbar('home'); ?>

<div class="home-hero" style="background-image:linear-gradient(135deg, rgba(26,58,46,0.93) 0%, rgba(45,90,69,0.86) 55%, rgba(74,154,116,0.6) 100%), url('images/hotel.png')">
    <div class="home-hero-eyebrow">Est. 1978 &middot; Valenzuela City, Philippines</div>
    <div class="home-hero-title">Where Comfort Meets<br><span>Grand Tradition</span></div>
    <div class="home-hero-sub">A landmark of warm Filipino hospitality for over four decades. Discover a stay worth remembering.</div>
</div>

<div class="home-stats">
    <div class="stat-item">
        <div class="stat-num">48</div>
        <div class="stat-label">Years of Service</div>
    </div>
    <div class="stat-item">
        <div class="stat-num">7</div>
        <div class="stat-label">Room Types</div>
    </div>
    <div class="stat-item">
        <div class="stat-num">3</div>
        <div class="stat-label">Generations of Family</div>
    </div>
    <div class="stat-item">
        <div class="stat-num">24/7</div>
        <div class="stat-label">Front Desk Service</div>
    </div>
</div>

<div class="home-section">
    <div class="home-section-label">Our Story</div>
    <div class="home-section-title">A Legacy of Hospitality Since 1978</div>
    <div class="story-split">
        <div class="home-section-body">
            <p>Grand Reserve was founded in 1978 by the Reyes family as a small guesthouse along the main boulevard of Valenzuela City. What began as twelve rooms and a modest dining hall grew over the decades into one of the most recognized hospitality names in the Metro North area. The family's guiding principle was straightforward: treat every guest the way you would want your own family treated.</p>
            <p>Through the years, Grand Reserve expanded its footprint across three floors, adding executive suites, family rooms, and a penthouse wing in the late 1990s. The hotel survived the economic downturns of the early 2000s by staying true to its roots: personal service, clean and comfortable rooms, and fair pricing. Guests who stayed as children returned as adults, and in many cases brought their own children along.</p>
            <p>Today, Grand Reserve is managed by the third generation of the founding family. The hotel has been modernized with online reservation capability, digital payment verification, and climate-controlled rooms throughout, while preserving the warmth and character that long-time guests recognize the moment they walk through the lobby.</p>
        </div>
        <div class="story-image">
            <img src="images/story.jpg" alt="Grand Reserve entrance">
        </div>
    </div>
</div>

<hr class="home-divider">

<div class="home-section">
    <div class="home-section-label">Accommodations</div>
    <div class="home-section-title">Find the Room That Fits Your Stay</div>
    <div class="home-section-body">
        <p>From a simple single room to our top floor Penthouse, every room is air conditioned, WiFi ready, and cared for the same way. Tap any room below to see what's included.</p>
    </div>
    <div class="room-grid">
        <div class="room-card" onclick="openModal('roomSingle')">
            <div class="room-card-img"><img src="images/single.png" alt="Single Room"></div>
            <div class="room-card-body">
                <div class="room-card-name">Single Room</div>
                <div class="room-card-desc">Cozy and efficient, ideal for the solo traveler.</div>
                <div class="room-card-link">View Details &rarr;</div>
            </div>
        </div>
        <div class="room-card" onclick="openModal('roomDouble')">
            <div class="room-card-img"><img src="images/double.png" alt="Double Room"></div>
            <div class="room-card-body">
                <div class="room-card-name">Double Room</div>
                <div class="room-card-desc">Spacious comfort built for two.</div>
                <div class="room-card-link">View Details &rarr;</div>
            </div>
        </div>
        <div class="room-card" onclick="openModal('roomDeluxe')">
            <div class="room-card-img"><img src="images/deluxe.png" alt="Deluxe Room"></div>
            <div class="room-card-body">
                <div class="room-card-name">Deluxe Room</div>
                <div class="room-card-desc">Extra space and upgraded comfort.</div>
                <div class="room-card-link">View Details &rarr;</div>
            </div>
        </div>
        <div class="room-card" onclick="openModal('roomSuite')">
            <div class="room-card-img"><img src="images/suite.png" alt="Suite"></div>
            <div class="room-card-body">
                <div class="room-card-name">Suite</div>
                <div class="room-card-desc">A separate living area for added privacy.</div>
                <div class="room-card-link">View Details &rarr;</div>
            </div>
        </div>
        <div class="room-card" onclick="openModal('roomFamily')">
            <div class="room-card-img"><img src="images/family.png" alt="Family Room"></div>
            <div class="room-card-body">
                <div class="room-card-name">Family Room</div>
                <div class="room-card-desc">Built to comfortably fit the whole family.</div>
                <div class="room-card-link">View Details &rarr;</div>
            </div>
        </div>
        <div class="room-card" onclick="openModal('roomExecutive')">
            <div class="room-card-img"><img src="images/executive.png" alt="Executive Room"></div>
            <div class="room-card-body">
                <div class="room-card-name">Executive Room</div>
                <div class="room-card-desc">Tailored for the business traveler.</div>
                <div class="room-card-link">View Details &rarr;</div>
            </div>
        </div>
        <div class="room-card" onclick="openModal('roomPenthouse')">
            <div class="room-card-img"><img src="images/penthouse.png" alt="Penthouse"></div>
            <div class="room-card-body">
                <div class="room-card-name">Penthouse</div>
                <div class="room-card-desc">Our most exclusive accommodation.</div>
                <div class="room-card-link">View Details &rarr;</div>
            </div>
        </div>
    </div>
</div>

<hr class="home-divider">

<div class="home-section">
    <div class="home-section-label">Gallery</div>
    <div class="home-section-title">A Glimpse of Grand Reserve</div>
    <div class="home-section-body">
        <p>The carved wooden reception desk and the framed photographs of Valenzuela City across the decades are still there, because some things should stay exactly as they are.</p>
    </div>
    <div class="gallery-feature" onclick="openModal('photoModal')" style="cursor: pointer;">
        <img src="images/hotel.png" alt="Grand Reserve main entrance">
    </div>
</div>

<hr class="home-divider">

<div class="home-section">
    <div class="home-section-label">What We Offer</div>
    <div class="home-section-title">Everything You Need for a Comfortable Stay</div>
    <div class="amenities-grid">
        <div class="amenity-item">
            <div class="amenity-icon">🍽️</div>
            <div class="amenity-name">In-House Dining</div>
            <div class="amenity-desc">Our restaurant serves Filipino and continental breakfast, lunch, and dinner. Room service available until midnight.</div>
        </div>
        <div class="amenity-item">
            <div class="amenity-icon">📶</div>
            <div class="amenity-name">Free WiFi</div>
            <div class="amenity-desc">High-speed internet access throughout the property, included in every room rate at no extra charge.</div>
        </div>
        <div class="amenity-item">
            <div class="amenity-icon">🚗</div>
            <div class="amenity-name">Free Parking</div>
            <div class="amenity-desc">Covered parking available for all registered guests. Security guard on duty 24 hours.</div>
        </div>
        <div class="amenity-item">
            <div class="amenity-icon">❄️</div>
            <div class="amenity-name">Air Conditioned</div>
            <div class="amenity-desc">All rooms are fully air-conditioned with individual temperature control for your comfort.</div>
        </div>
        <div class="amenity-item">
            <div class="amenity-icon">🛎️</div>
            <div class="amenity-name">24-Hour Front Desk</div>
            <div class="amenity-desc">Our front desk staff is available around the clock to assist with any request or concern.</div>
        </div>
        <div class="amenity-item">
            <div class="amenity-icon">🧳</div>
            <div class="amenity-name">Airport Transfer</div>
            <div class="amenity-desc">We're happy to arrange airport transfers upon request, just notify the front desk a day ahead.</div>
        </div>
    </div>
</div>

<hr class="home-divider">

<div class="home-section">
    <div class="home-section-label">Location</div>
    <div class="home-section-title">Conveniently Located in Valenzuela City</div>
    <div class="home-section-body">
        <p>Grand Reserve is located along the main commercial strip of Valenzuela City, making it an ideal base for business travelers and leisure guests alike. The hotel is 10 minutes from the Valenzuela City Hall, 20 minutes from SM City Valenzuela, and approximately 40 minutes from Ninoy Aquino International Airport via the NLEX and EDSA corridor depending on traffic.</p>
        <p>Public jeepney and UV Express routes pass directly in front of the hotel. For guests arriving by private vehicle, our staff will assist with parking upon arrival.</p>
    </div>
</div>

<div class="home-cta">
    <div class="home-cta-title">Ready to Make a Reservation?</div>
    <div class="home-cta-sub">Browse rooms now.</div>
    <div class="home-hero-actions">
        <a href="rooms.php" class="btn-hero-primary">Reserve Room</a>
    </div>
</div>

<?php echo site_footer(); ?>

<div class="modal-overlay" id="roomSingle">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal('roomSingle')">&times;</button>
        <div class="modal-title">Single Room</div>
        <div class="modal-body">Our Single Rooms offer a comfortable bed, a private bathroom, and a work desk, all within a smart compact layout. Perfect for business travelers or guests staying solo, every Single Room includes free WiFi and individual air conditioning control.</div>
    </div>
</div>

<div class="modal-overlay" id="roomDouble">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal('roomDouble')">&times;</button>
        <div class="modal-title">Double Room</div>
        <div class="modal-body">Double Rooms feature two comfortable beds, with extra room to move and unwind. Ideal for friends, colleagues, or family traveling together, each room comes with a private bathroom and a quiet seating nook by the window.</div>
    </div>
</div>

<div class="modal-overlay" id="roomDeluxe">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal('roomDeluxe')">&times;</button>
        <div class="modal-title">Deluxe Room</div>
        <div class="modal-body">Our Deluxe Rooms add upgraded furnishings and a larger bathroom, set in a quiet corner away from the main hallway traffic. A great choice for guests who want a little more room to relax during a longer stay.</div>
    </div>
</div>

<div class="modal-overlay" id="roomSuite">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal('roomSuite')">&times;</button>
        <div class="modal-title">Suite</div>
        <div class="modal-body">Suites include a distinct living area separate from the bedroom, perfect for entertaining guests or simply having more breathing room. Each Suite comes with a mini fridge and a dining nook.</div>
    </div>
</div>

<div class="modal-overlay" id="roomFamily">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal('roomFamily')">&times;</button>
        <div class="modal-title">Family Room</div>
        <div class="modal-body">Family Rooms are designed with extra beds and floor space to comfortably fit parents and children together. Many of our long-time guests started out as children staying in these very rooms with their own families.</div>
    </div>
</div>

<div class="modal-overlay" id="roomExecutive">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal('roomExecutive')">&times;</button>
        <div class="modal-title">Executive Room</div>
        <div class="modal-body">Executive Rooms come with a dedicated work desk and a quiet workspace area near the lobby. A practical choice for guests attending meetings or conferences nearby.</div>
    </div>
</div>

<div class="modal-overlay" id="roomPenthouse">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal('roomPenthouse')">&times;</button>
        <div class="modal-title">Penthouse</div>
        <div class="modal-body">Located on our top wing, the Penthouse offers the highest level of comfort at Grand Reserve, with a private terrace and a full living and dining area. Added during our 1990s expansion, it remains our most requested room for special occasions.</div>
    </div>
</div>

<div class="modal-overlay modal-photo-overlay" id="photoModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal('photoModal')">&times;</button>
        <img src="images/hotel.png" alt="Grand Reserve main entrance">
    </div>
</div>

<script>
function openModal(id) {
    document.getElementById(id).classList.add('show');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('show');
}
window.onclick = function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('show');
    }
}
</script>

</body>
</html>