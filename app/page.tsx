const services = [
  { icon: "♡", title: "Wellness & prevention", text: "Routine checkups, vaccines, and personalized preventive care." },
  { icon: "✚", title: "Medical care", text: "Thoughtful diagnostics and treatment when your pet needs it." },
  { icon: "✂", title: "Grooming", text: "Gentle grooming to keep your companion comfortable and happy." },
];

export default function Home() {
  return (
    <main>
      <nav className="nav container">
        <a className="brand" href="#"><span className="brand-mark">✿</span> PawCare<span>+</span></a>
        <div className="nav-links"><a href="#services">Our services</a><a href="#about">About us</a><a className="nav-cta" href="mailto:hello@pawcare.example">Book a visit <span>↗</span></a></div>
      </nav>

      <section className="hero container">
        <div className="hero-copy">
          <p className="eyebrow"><span className="dot" /> YOUR PET&apos;S HAPPY PLACE</p>
          <h1>Big love.<br /><em>Healthy paws.</em></h1>
          <p className="lead">Exceptional veterinary care, with a little extra love in every visit.</p>
          <div className="hero-actions"><a className="button button-dark" href="mailto:hello@pawcare.example">Schedule a visit <span>↗</span></a><a className="text-link" href="#services">Explore our care <span>↓</span></a></div>
          <div className="trust"><div className="avatars"><span>🐶</span><span>🐱</span><span>🐾</span></div><p><strong>Care that feels like family</strong><br />For every wag, purr &amp; little nose.</p></div>
        </div>
        <div className="hero-art" aria-label="Illustration of a happy pet">
          <div className="sun" />
          <div className="art-label label-top">Gentle care<br />every day <span>✦</span></div>
          <div className="pet-illustration"><div className="ear ear-left" /><div className="ear ear-right" /><div className="head"><div className="eye eye-left" /><div className="eye eye-right" /><div className="muzzle"><div className="nose" /><div className="mouth" /></div><div className="cheek cheek-left" /><div className="cheek cheek-right" /></div><div className="body" /><div className="paw paw-one" /><div className="paw paw-two" /></div>
          <div className="art-label label-bottom"><span>✿</span> Kind hands.<br />Healthy hearts.</div>
        </div>
      </section>

      <section className="stats container"><div><strong>1:1</strong><span>Personal attention</span></div><div><strong>♥</strong><span>Compassion first</span></div><div><strong>365</strong><span>Days of caring</span></div></section>

      <section className="services container" id="services">
        <div className="section-heading"><div><p className="eyebrow">HERE FOR THE WHOLE JOURNEY</p><h2>Care for every<br /><em>kind of companion.</em></h2></div><p>From first vaccinations to senior-pet snuggles, we’re by your side through every stage.</p></div>
        <div className="service-grid">{services.map((service) => <article className="service-card" key={service.title}><div className="service-icon">{service.icon}</div><h3>{service.title}</h3><p>{service.text}</p><a href="mailto:hello@pawcare.example" aria-label={`Book ${service.title}`}>Learn more ↗</a></article>)}</div>
      </section>

      <section className="about container" id="about"><div className="about-badge">Paws<br />welcome<br /><span>♡</span></div><div><p className="eyebrow">A LITTLE ABOUT US</p><h2>More than a clinic.<br /><em>A caring community.</em></h2><p>We believe great veterinary care starts with listening—to you and to the animals who make your life brighter.</p><a className="button button-dark" href="mailto:hello@pawcare.example">Meet our team <span>↗</span></a></div></section>

      <footer className="footer"><div className="container footer-inner"><a className="brand" href="#"><span className="brand-mark">✿</span> PawCare<span>+</span></a><p>Made with love for the ones who love us back.</p><span>© {new Date().getFullYear()} PawCare Veterinary Clinic</span></div></footer>
    </main>
  );
}
