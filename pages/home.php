<div class="hero">
  <h1>Welcome To EventEase</h1>
  <p>
    This page is going to help you understand the workflow of our service,
    how it can be usable, and its features. We require your attention.
  </p>
</div>

<div class="icon-strip">
  <div class="item"><div class="circle">🎪</div></div>
  <div class="item"><div class="circle">📍</div></div>
  <div class="item"><div class="circle">🔗</div></div>
  <div class="item"><div class="circle">🎉</div></div>
</div>

<section>
  <div class="center-copy">
    <h2>Welcome To EventEase</h2>
    <p>
      This page is going to help you understand the workflow of our
      service, how it can be usable, and its features. We require your
      attention.
    </p>
  </div>
</section>

<div class="why">
  <h2>WHY CHOOSE US ?</h2>
  <div class="tabs" id="whyTabs">
    <span class="tab-btn" data-tab="food">Food</span>
    <span class="tab-btn active" data-tab="venue">Venue</span>
    <span class="tab-btn" data-tab="decor">Decor</span>
    <span class="tab-btn" data-tab="music">Music</span>
    <span class="tab-btn" data-tab="guest">Guest</span>
  </div>

  <div id="tab-food" class="tab-content">
    <p>
      We partner with top-rated caterers to deliver exquisite cuisine
      tailored to your event. From formal plated dinners to casual buffet
      spreads, our culinary team ensures every guest leaves satisfied.
    </p>
  </div>
  <div id="tab-venue" class="tab-content active">
    <p>
      Discover stunning venues that match your vision. Whether you prefer
      an elegant ballroom, a scenic outdoor garden, or a modern loft space,
      we have the perfect setting for your special occasion.
    </p>
  </div>
  <div id="tab-decor" class="tab-content">
    <p>
      Transform any space into a breathtaking experience. Our design team
      specializes in custom themes, floral arrangements, lighting setups,
      and meticulous attention to every detail.
    </p>
  </div>
  <div id="tab-music" class="tab-content">
    <p>
      Set the mood with live bands, DJs, or curated playlists. We work with
      talented musicians across genres to create the perfect soundtrack for
      your event.
    </p>
  </div>
  <div id="tab-guest" class="tab-content">
    <p>
      From invitation design to RSVP tracking and onsite coordination, we
      ensure your guests feel welcomed and cared for throughout the entire
      event.
    </p>
  </div>

  <div class="gallery">
    <img
      src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?q=80&w=500&auto=format&fit=crop"
      alt=""
    />
    <img
      src="https://images.unsplash.com/photo-1555244162-803834f70033?q=80&w=500&auto=format&fit=crop"
      alt=""
    />
    <img
      src="https://images.unsplash.com/photo-1519167758481-83f550bb49b3?q=80&w=500&auto=format&fit=crop"
      alt=""
    />
  </div>
  <button class="view-all">View All</button>
</div>

<section>
  <div class="center-copy">
    <h2>Our Impact</h2>
    <p>Numbers speak louder than words — here's what we've achieved so far.</p>
  </div>
  <div class="stats">
    <div class="stat-card">
      <img
        src="https://images.unsplash.com/photo-1519741497674-611481863552?q=80&w=500&auto=format&fit=crop"
        alt=""
      />
      <div class="overlay"></div>
      <div class="info">
        <div class="num">6</div>
        <div class="label">Years of Experience</div>
      </div>
    </div>
    <div class="stat-card">
      <img
        src="https://images.unsplash.com/photo-1470337458703-46ad1756a187?q=80&w=500&auto=format&fit=crop"
        alt=""
      />
      <div class="overlay"></div>
      <div class="info">
        <div class="num">500+</div>
        <div class="label">Events Delivered</div>
      </div>
    </div>
    <div class="stat-card">
      <img
        src="https://images.unsplash.com/photo-1478147427282-58a87a120781?q=80&w=500&auto=format&fit=crop"
        alt=""
      />
      <div class="overlay"></div>
      <div class="info">
        <div class="num">50+</div>
        <div class="label">Partner Venues</div>
      </div>
    </div>
  </div>
</section>

<script>
  document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
      document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
    });
  });
</script>
