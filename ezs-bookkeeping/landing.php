<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/' . ($_SESSION['user_role'] === 'admin' ? 'admin' : 'client') . '/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>EZS Bookkeeping Services — Making Business Easy</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
/* ── Reset & Base ─────────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  --navy:       #07111f;
  --navy-mid:   #0d1f36;
  --blue:       #2e86de;
  --blue-light: #54a0ff;
  --cyan:       #48cae4;
  --gold:       #c9952a;
  --gold-light: #f0b942;
  --white:      #ffffff;
  --off-white:  #e8eef5;
  --text-muted: rgba(255,255,255,0.6);
}

html { scroll-behavior: smooth; }
body {
  font-family: 'DM Sans', sans-serif;
  background: var(--navy);
  color: var(--white);
  overflow-x: hidden;
}

/* Page-wide background image (fixed, subtle) */
body::before {
  content: '';
  position: fixed;
  inset: 0;
  background: url('<?= APP_URL ?>/assets/img/ezs_bg.jpg') center/cover no-repeat;
  opacity: 0.07;
  pointer-events: none;
  z-index: 0;
}
body > * { position: relative; z-index: 1; }

/* ══════════════════════════════════════════════════════════
   NAVBAR
   Two states:
   1. Hero state (top of page):
      • White semi-frosted background — light, clean, premium
      • Logo shows directly — dark text perfectly readable
      • Thin blue bottom border echoes the brand accent
   2. Scrolled state:
      • Pure white — identical to the system dashboard header
      • Stronger blue border + subtle shadow for depth
   ══════════════════════════════════════════════════════════ */
.nav {
  position: fixed;
  top: 0; left: 0; right: 0;
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 5%;
  height: 72px;
  /* Light frosted glass — works beautifully over any hero */
  background: rgba(255, 255, 255, 0.88);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border-bottom: 2px solid rgba(46,134,222,0.25);
  box-shadow: 0 2px 20px rgba(46,134,222,0.08);
  transition: background .35s ease, border-color .35s ease, box-shadow .35s ease;
}
/* Scrolled: fully opaque white — matches system header exactly */
.nav.scrolled {
  background: #ffffff;
  backdrop-filter: none;
  -webkit-backdrop-filter: none;
  border-bottom: 3px solid var(--blue);
  box-shadow: 0 4px 24px rgba(46,134,222,0.12);
}

/* ── Logo ─────────────────────────────────────────────────── */
.nav-logo {
  display: flex;
  align-items: center;
  text-decoration: none;
  flex-shrink: 0;
}
/* No pill needed — white/frosted bg makes logo always visible */
.nav-logo-pill {
  display: flex;
  align-items: center;
  background: transparent;
  padding: 0;
  border-radius: 0;
  box-shadow: none;
  transition: opacity .25s ease, transform .25s ease;
}
.nav-logo-pill:hover { opacity: .85; transform: scale(1.03); }
.nav.scrolled .nav-logo-pill {
  background: transparent;
  padding: 0;
  border-radius: 0;
  box-shadow: none;
}
.nav-logo img {
  height: 48px;
  width: auto;
  object-fit: contain;
  display: block;
}

/* ── Nav Links ────────────────────────────────────────────── */
.nav-links {
  display: flex;
  align-items: center;
  gap: 2.25rem;
  list-style: none;
}
.nav-links a {
  /* Dark text — readable on light frosted bg */
  color: #1e3a5f;
  text-decoration: none;
  font-size: .9rem;
  font-weight: 600;
  letter-spacing: .3px;
  transition: color .25s;
  position: relative;
}
.nav-links a::after {
  content: '';
  position: absolute;
  left: 0; bottom: -5px;
  width: 0; height: 2.5px;
  background: var(--blue);
  border-radius: 2px;
  transition: width .25s;
}
.nav-links a:hover { color: var(--blue); }
.nav-links a:hover::after { width: 100%; }
/* Scrolled — same dark color, just ensure consistency */
.nav.scrolled .nav-links a { color: #1e3a5f; }
.nav.scrolled .nav-links a::after { background: var(--blue); }
.nav.scrolled .nav-links a:hover { color: var(--blue); }

/* ── CTA Buttons ─────────────────────────────────────────── */
.nav-cta { display: flex; align-items: center; gap: .75rem; }

/* Sign In — outlined in blue, dark text on light bg */
.btn-nav-outline {
  padding: .46rem 1.2rem;
  border: 1.5px solid rgba(46,134,222,0.4);
  border-radius: 8px;
  color: var(--blue);
  text-decoration: none;
  font-size: .875rem;
  font-weight: 600;
  transition: all .25s;
  background: rgba(46,134,222,0.04);
}
.btn-nav-outline:hover {
  border-color: var(--blue);
  color: #fff;
  background: var(--blue);
  box-shadow: 0 4px 14px rgba(46,134,222,0.3);
}
/* No change on scroll — already perfect */
.nav.scrolled .btn-nav-outline {
  border-color: rgba(46,134,222,0.4);
  color: var(--blue);
  background: rgba(46,134,222,0.04);
}
.nav.scrolled .btn-nav-outline:hover {
  border-color: var(--blue);
  color: #fff;
  background: var(--blue);
}

/* Get Started — solid blue gradient, always stands out */
.btn-nav-solid {
  padding: .46rem 1.2rem;
  border-radius: 8px;
  background: linear-gradient(135deg, var(--blue), var(--blue-light));
  color: #fff;
  text-decoration: none;
  font-size: .875rem;
  font-weight: 600;
  box-shadow: 0 4px 14px rgba(46,134,222,0.3);
  transition: all .25s;
}
.btn-nav-solid:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 22px rgba(46,134,222,0.5);
  color: #fff;
}

/* ── Mobile hamburger ─────────────────────────────────────── */
.nav-hamburger {
  display: none;
  flex-direction: column;
  gap: 5px;
  cursor: pointer;
  padding: 4px;
  background: none;
  border: none;
}
.nav-hamburger span {
  display: block;
  width: 24px; height: 2px;
  background: #1e3a5f;
  border-radius: 2px;
  transition: background .35s;
}
.nav.scrolled .nav-hamburger span { background: #1e3a5f; }

/* ── Mobile dropdown menu ─────────────────────────────────── */
.nav-mobile {
  display: none;
  position: fixed;
  top: 72px; left: 0; right: 0;
  background: #ffffff;
  border-bottom: 3px solid var(--blue);
  box-shadow: 0 8px 24px rgba(0,0,0,0.1);
  z-index: 999;
  padding: 1.25rem 5%;
  flex-direction: column;
  gap: .75rem;
}
.nav-mobile.open { display: flex; }
.nav-mobile a {
  color: #1e3a5f;
  text-decoration: none;
  font-size: .95rem;
  font-weight: 500;
  padding: .5rem 0;
  border-bottom: 1px solid #f1f5f9;
}
.nav-mobile a:last-child { border-bottom: none; }
.nav-mobile a:hover { color: var(--blue); }

/* ══════════════════════════════════════════════════════════
   HERO
   ══════════════════════════════════════════════════════════ */
.hero {
  position: relative;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}
.hero-bg {
  position: absolute; inset: 0;
  background: url('<?= APP_URL ?>/assets/img/ezs_bg.jpg') center/cover no-repeat;
  transform: scale(1.05);
  animation: slowZoom 20s ease-in-out infinite alternate;
}
@keyframes slowZoom {
  from { transform: scale(1.05); }
  to   { transform: scale(1.12); }
}
.hero-overlay {
  position: absolute; inset: 0;
  background: linear-gradient(135deg,
    rgba(7,17,31,0.96) 0%,
    rgba(13,31,54,0.87) 42%,
    rgba(7,17,31,0.74) 68%,
    rgba(7,17,31,0.93) 100%
  );
}
.hero-orb {
  position: absolute;
  width: 600px; height: 600px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(46,134,222,0.12) 0%, transparent 70%);
  top: -100px; right: -100px;
  animation: orbFloat 8s ease-in-out infinite;
  pointer-events: none;
}
.hero-orb-2 {
  position: absolute;
  width: 400px; height: 400px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(72,202,228,0.08) 0%, transparent 70%);
  bottom: 100px; left: -80px;
  animation: orbFloat 12s ease-in-out infinite reverse;
  pointer-events: none;
}
@keyframes orbFloat {
  0%,100% { transform: translate(0,0) scale(1); }
  50%      { transform: translate(30px,-30px) scale(1.08); }
}
.hero-grid {
  position: absolute; inset: 0;
  background-image:
    linear-gradient(rgba(46,134,222,0.04) 1px, transparent 1px),
    linear-gradient(90deg, rgba(46,134,222,0.04) 1px, transparent 1px);
  background-size: 60px 60px;
  pointer-events: none;
}

/* Hero content */
.hero-content {
  position: relative;
  z-index: 5;
  flex: 1;
  display: flex;
  align-items: center;
  padding: 8rem 5% 4%;
  gap: 4rem;
}
.hero-left { flex: 1; max-width: 620px; }

.hero-eyebrow {
  display: inline-flex;
  align-items: center;
  gap: .5rem;
  padding: .35rem .9rem;
  background: rgba(46,134,222,0.12);
  border: 1px solid rgba(46,134,222,0.25);
  border-radius: 999px;
  font-size: .78rem;
  font-weight: 600;
  color: var(--blue-light);
  letter-spacing: .8px;
  text-transform: uppercase;
  margin-bottom: 1.5rem;
  animation: fadeSlideUp .6s ease both;
}

.hero-h1 {
  font-family: 'Playfair Display', serif;
  font-size: clamp(2.6rem, 5vw, 4.2rem);
  font-weight: 900;
  line-height: 1.1;
  margin-bottom: 1.25rem;
  animation: fadeSlideUp .7s .1s ease both;
}
.hero-h1 .accent {
  background: linear-gradient(135deg, var(--blue-light), var(--cyan));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}
.hero-h1 .gold-accent {
  background: linear-gradient(135deg, var(--gold), var(--gold-light));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.hero-desc {
  font-size: 1.05rem;
  color: var(--text-muted);
  line-height: 1.75;
  max-width: 500px;
  margin-bottom: 2.25rem;
  font-weight: 300;
  animation: fadeSlideUp .7s .2s ease both;
}

.hero-buttons {
  display: flex;
  gap: 1rem;
  flex-wrap: wrap;
  margin-bottom: 3rem;
  animation: fadeSlideUp .7s .3s ease both;
}
.btn-primary-hero {
  display: inline-flex;
  align-items: center;
  gap: .6rem;
  padding: .85rem 2rem;
  background: linear-gradient(135deg, var(--blue), var(--blue-light));
  color: #fff;
  text-decoration: none;
  border-radius: 10px;
  font-size: .95rem;
  font-weight: 600;
  box-shadow: 0 6px 24px rgba(46,134,222,0.4);
  transition: all .25s;
}
.btn-primary-hero:hover {
  transform: translateY(-3px);
  box-shadow: 0 12px 32px rgba(46,134,222,0.55);
  color: #fff;
}
.btn-secondary-hero {
  display: inline-flex;
  align-items: center;
  gap: .6rem;
  padding: .85rem 2rem;
  background: rgba(255,255,255,0.06);
  color: #fff;
  text-decoration: none;
  border-radius: 10px;
  font-size: .95rem;
  font-weight: 500;
  border: 1.5px solid rgba(255,255,255,0.18);
  backdrop-filter: blur(8px);
  transition: all .25s;
}
.btn-secondary-hero:hover {
  background: rgba(255,255,255,0.12);
  border-color: rgba(255,255,255,0.35);
  transform: translateY(-2px);
  color: #fff;
}

.trust-row {
  display: flex;
  align-items: center;
  gap: 1.5rem;
  flex-wrap: wrap;
  animation: fadeSlideUp .7s .4s ease both;
}
.trust-item {
  display: flex; align-items: center; gap: .45rem;
  font-size: .8rem; color: var(--text-muted);
}
.trust-item i { color: var(--gold); font-size: .85rem; }
.trust-divider { width: 1px; height: 16px; background: rgba(255,255,255,0.15); }

/* Hero right card */
.hero-right {
  flex: 0 0 360px;
  animation: fadeSlideLeft .8s .2s ease both;
}
.hero-card {
  background: rgba(255,255,255,0.04);
  backdrop-filter: blur(24px);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 20px;
  padding: 2rem;
  box-shadow: 0 24px 64px rgba(0,0,0,0.4), 0 0 0 1px rgba(46,134,222,0.1);
  position: relative;
  overflow: hidden;
}
.hero-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 3px;
  background: linear-gradient(90deg, var(--blue), var(--cyan), var(--gold));
}
.card-title {
  font-family: 'Playfair Display', serif;
  font-size: 1.2rem;
  font-weight: 700;
  margin-bottom: 1.5rem;
}
.service-item {
  display: flex; align-items: center; gap: .85rem;
  padding: .7rem 0;
  border-bottom: 1px solid rgba(255,255,255,0.06);
  transition: transform .2s;
}
.service-item:last-of-type { border-bottom: none; }
.service-item:hover { transform: translateX(4px); }
.service-icon {
  width: 38px; height: 38px;
  border-radius: 9px;
  display: grid; place-items: center;
  font-size: .95rem; flex-shrink: 0;
}
.service-icon.blue   { background: rgba(46,134,222,0.15); color: var(--blue-light); }
.service-icon.cyan   { background: rgba(72,202,228,0.12); color: var(--cyan); }
.service-icon.gold   { background: rgba(201,149,42,0.15); color: var(--gold-light); }
.service-icon.green  { background: rgba(46,213,115,0.12); color: #2ed573; }
.service-icon.purple { background: rgba(162,89,255,0.12); color: #a259ff; }
.service-name { font-size: .875rem; font-weight: 500; }
.service-desc { font-size: .75rem; color: var(--text-muted); }
.card-footer-badge {
  margin-top: 1.25rem;
  padding: .65rem 1rem;
  background: rgba(46,134,222,0.1);
  border: 1px solid rgba(46,134,222,0.2);
  border-radius: 10px;
  display: flex; align-items: center; gap: .6rem;
  font-size: .8rem; color: var(--blue-light);
}
.badge-dot {
  width: 8px; height: 8px;
  background: #2ed573; border-radius: 50%;
  box-shadow: 0 0 8px #2ed573;
  animation: pulse 2s infinite; flex-shrink: 0;
}
@keyframes pulse {
  0%,100% { opacity:1; transform:scale(1); }
  50%      { opacity:.6; transform:scale(1.3); }
}

/* Stats bar */
.stats-bar {
  position: relative; z-index: 5;
  background: rgba(255,255,255,0.03);
  border-top: 1px solid rgba(255,255,255,0.07);
  backdrop-filter: blur(10px);
  padding: 1.5rem 5%;
  display: flex; justify-content: center;
}
.stat-item {
  flex: 1; max-width: 200px;
  text-align: center;
  padding: 0 1.5rem;
  position: relative;
}
.stat-item:not(:last-child)::after {
  content: '';
  position: absolute; right: 0; top: 10%;
  height: 80%; width: 1px;
  background: rgba(255,255,255,0.1);
}
.stat-num {
  font-family: 'Playfair Display', serif;
  font-size: 1.9rem; font-weight: 700;
  background: linear-gradient(135deg, var(--blue-light), var(--cyan));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  line-height: 1;
}
.stat-lbl { font-size: .75rem; color: var(--text-muted); margin-top: .3rem; }

/* ══════════════════════════════════════════════════════════
   SECTIONS
   ══════════════════════════════════════════════════════════ */
.section { padding: 6rem 5%; position: relative; }
.section-dark { background: var(--navy-mid); }

.section-label {
  display: inline-flex; align-items: center; gap: .5rem;
  font-size: .72rem; font-weight: 700;
  letter-spacing: 1.5px; text-transform: uppercase;
  color: var(--blue-light); margin-bottom: 1rem;
}
.section-label::before {
  content: ''; width: 24px; height: 2px;
  background: var(--blue-light); border-radius: 2px;
}
.section-heading {
  font-family: 'Playfair Display', serif;
  font-size: clamp(1.8rem, 3vw, 2.8rem);
  font-weight: 700; line-height: 1.2; margin-bottom: 1rem;
}
.section-sub {
  font-size: .95rem; color: var(--text-muted);
  line-height: 1.7; max-width: 540px; font-weight: 300;
}

/* Services grid */
.services-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 1.5rem; margin-top: 3.5rem;
}
.svc-card {
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,255,255,0.07);
  border-radius: 16px; padding: 1.75rem;
  transition: all .3s ease; position: relative; overflow: hidden;
}
.svc-card::after {
  content: ''; position: absolute; inset: 0;
  background: linear-gradient(135deg, rgba(46,134,222,0.05), transparent);
  opacity: 0; transition: opacity .3s;
}
.svc-card:hover {
  transform: translateY(-6px);
  border-color: rgba(46,134,222,0.3);
  box-shadow: 0 16px 40px rgba(0,0,0,0.3), 0 0 0 1px rgba(46,134,222,0.1);
}
.svc-card:hover::after { opacity: 1; }
.svc-icon {
  width: 52px; height: 52px; border-radius: 12px;
  display: grid; place-items: center;
  font-size: 1.3rem; margin-bottom: 1.25rem;
}
.svc-card h3 { font-size: 1rem; font-weight: 600; margin-bottom: .5rem; }
.svc-card p { font-size: .85rem; color: var(--text-muted); line-height: 1.65; }

/* Why Us */
.why-grid {
  display: grid; grid-template-columns: 1fr 1fr;
  gap: 4rem; align-items: center; margin-top: 2rem;
}
.why-image-wrap {
  position: relative; border-radius: 20px;
  overflow: hidden; aspect-ratio: 4/3;
  box-shadow: 0 24px 60px rgba(0,0,0,0.4);
}
.why-image-wrap img {
  width: 100%; height: 100%;
  object-fit: cover; filter: brightness(.75) saturate(1.1);
}
.why-image-wrap::after {
  content: ''; position: absolute; inset: 0;
  background: linear-gradient(135deg, rgba(46,134,222,0.2), rgba(7,17,31,0.4));
}
.img-chip {
  position: absolute; bottom: 1.5rem; left: 1.5rem;
  z-index: 2;
  background: rgba(7,17,31,0.85);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(46,134,222,0.3);
  border-radius: 12px; padding: .75rem 1.1rem;
  display: flex; align-items: center; gap: .75rem;
}
.chip-num {
  font-family: 'Playfair Display', serif;
  font-size: 1.5rem; font-weight: 700; color: var(--gold-light);
}
.chip-lbl { font-size: .72rem; color: var(--text-muted); line-height: 1.3; }

.why-points { display: flex; flex-direction: column; gap: 1.25rem; margin-top: 2rem; }
.why-point {
  display: flex; gap: 1rem; align-items: flex-start;
  padding: 1rem 1.25rem;
  background: rgba(255,255,255,0.02);
  border: 1px solid rgba(255,255,255,0.06);
  border-radius: 12px; transition: all .2s;
}
.why-point:hover {
  background: rgba(46,134,222,0.06);
  border-color: rgba(46,134,222,0.2);
  transform: translateX(4px);
}
.why-point-icon {
  width: 40px; height: 40px; border-radius: 10px;
  background: rgba(46,134,222,0.12); color: var(--blue-light);
  display: grid; place-items: center; font-size: 1rem; flex-shrink: 0;
}
.why-point h4 { font-size: .9rem; font-weight: 600; margin-bottom: .2rem; }
.why-point p  { font-size: .8rem; color: var(--text-muted); line-height: 1.5; }

/* CTA Banner */
.cta-banner {
  position: relative; padding: 5rem 5%;
  text-align: center; overflow: hidden;
}
.cta-banner::before {
  content: ''; position: absolute; inset: 0;
  background: radial-gradient(ellipse 80% 60% at 50% 50%, rgba(46,134,222,0.12) 0%, transparent 70%);
  pointer-events: none;
}
.cta-banner h2 {
  font-family: 'Playfair Display', serif;
  font-size: clamp(1.8rem, 3.5vw, 3rem);
  font-weight: 700; margin-bottom: 1rem;
}
.cta-banner p {
  font-size: 1rem; color: var(--text-muted);
  margin-bottom: 2.5rem;
  max-width: 480px; margin-left: auto; margin-right: auto;
}
.cta-buttons {
  display: flex; gap: 1rem;
  justify-content: center; flex-wrap: wrap;
}

/* Footer */
footer {
  background: rgba(0,0,0,0.4);
  border-top: 1px solid rgba(255,255,255,0.07);
  padding: 2rem 5%;
  display: flex; align-items: center;
  justify-content: space-between; flex-wrap: wrap; gap: 1rem;
}
.footer-logo img {
  height: 40px; width: auto; object-fit: contain;
  background: #fff; border-radius: 8px; padding: 4px 10px;
}
.footer-text { font-size: .8rem; color: var(--text-muted); }
.footer-links { display: flex; gap: 1.5rem; }
.footer-links a {
  font-size: .8rem; color: var(--text-muted);
  text-decoration: none; transition: color .2s;
}
.footer-links a:hover { color: var(--blue-light); }

/* ── Animations ───────────────────────────────────────────── */
@keyframes fadeSlideUp {
  from { opacity:0; transform:translateY(28px); }
  to   { opacity:1; transform:translateY(0); }
}
@keyframes fadeSlideLeft {
  from { opacity:0; transform:translateX(40px); }
  to   { opacity:1; transform:translateX(0); }
}
.reveal {
  opacity:0; transform:translateY(30px);
  transition: opacity .7s ease, transform .7s ease;
}
.reveal.visible { opacity:1; transform:translateY(0); }
.reveal-delay-1 { transition-delay:.1s; }
.reveal-delay-2 { transition-delay:.2s; }
.reveal-delay-3 { transition-delay:.3s; }
.reveal-delay-4 { transition-delay:.4s; }

/* ── Responsive ───────────────────────────────────────────── */
@media (max-width: 992px) {
  .hero-content { flex-direction: column; padding-top: 6rem; }
  .hero-right { flex: none; width: 100%; max-width: 440px; margin: 0 auto; }
  .why-grid { grid-template-columns: 1fr; }
  .why-image-wrap { display: none; }
}
@media (max-width: 768px) {
  .nav-links, .nav-cta { display: none; }
  .nav-hamburger { display: flex; }
  .stats-bar { flex-wrap: wrap; }
  .stat-item { min-width: 45%; }
  .stat-item::after { display: none; }
}
@media (max-width: 480px) {
  .hero-buttons, .cta-buttons { flex-direction: column; align-items: stretch; }
  .btn-primary-hero, .btn-secondary-hero { justify-content: center; }
}
</style>
</head>
<body>

<!-- ══════════════════════════════════════════════════════════ -->
<!-- NAVBAR                                                     -->
<!-- ══════════════════════════════════════════════════════════ -->
<nav class="nav" id="mainNav">
  <!-- Logo -->
  <a href="#" class="nav-logo">
    <div class="nav-logo-pill">
      <img src="<?= APP_URL ?>/assets/img/ezs_logo.png" alt="EZS Bookkeeping Services">
    </div>
  </a>

  <!-- Desktop links -->
  <ul class="nav-links">
    <li><a href="#services">Services</a></li>
    <li><a href="#why-us">Why Us</a></li>
    <li><a href="#contact">Contact</a></li>
  </ul>

  <!-- CTA buttons -->
  <div class="nav-cta">
    <a href="<?= APP_URL ?>/index.php" class="btn-nav-outline">Sign In</a>
    <a href="<?= APP_URL ?>/index.php?tab=register" class="btn-nav-solid">Get Started</a>
  </div>

  <!-- Mobile hamburger -->
  <button class="nav-hamburger" id="hamburgerBtn" aria-label="Menu">
    <span></span><span></span><span></span>
  </button>
</nav>

<!-- Mobile menu -->
<div class="nav-mobile" id="mobileMenu">
  <a href="#services" onclick="closeMobile()">Services</a>
  <a href="#why-us" onclick="closeMobile()">Why Us</a>
  <a href="#contact" onclick="closeMobile()">Contact</a>
  <a href="<?= APP_URL ?>/index.php">Sign In</a>
  <a href="<?= APP_URL ?>/index.php?tab=register" style="color:var(--blue);font-weight:600">Get Started →</a>
</div>

<!-- ══════════════════════════════════════════════════════════ -->
<!-- HERO                                                       -->
<!-- ══════════════════════════════════════════════════════════ -->
<section class="hero">
  <div class="hero-bg"></div>
  <div class="hero-overlay"></div>
  <div class="hero-grid"></div>
  <div class="hero-orb"></div>
  <div class="hero-orb-2"></div>

  <div class="hero-content">
    <!-- Left -->
    <div class="hero-left">
      <div class="hero-eyebrow">
        <i class="bi bi-shield-check-fill"></i>
        Trusted Bookkeeping Partner
      </div>
      <h1 class="hero-h1">
        Your Finances,<br>
        <span class="accent">Managed</span> with<br>
        <span class="gold-accent">Precision.</span>
      </h1>
      <p class="hero-desc">
        EZS Bookkeeping Services delivers professional financial management for businesses of all sizes. Submit requests, track progress, and access your documents — all in one secure platform.
      </p>
      <div class="hero-buttons">
        <a href="<?= APP_URL ?>/index.php?tab=register" class="btn-primary-hero">
          <i class="bi bi-person-plus-fill"></i> Create Free Account
        </a>
        <a href="<?= APP_URL ?>/index.php" class="btn-secondary-hero">
          <i class="bi bi-box-arrow-in-right"></i> Sign In
        </a>
      </div>
      <div class="trust-row">
        <div class="trust-item"><i class="bi bi-shield-fill-check"></i> Secure & Encrypted</div>
        <div class="trust-divider"></div>
        <div class="trust-item"><i class="bi bi-clock-fill"></i> Fast Turnaround</div>
        <div class="trust-divider"></div>
        <div class="trust-item"><i class="bi bi-star-fill"></i> Professional Team</div>
      </div>
    </div>

    <!-- Right: Services card -->
    <div class="hero-right">
      <div class="hero-card">
        <div class="card-title">Our Services</div>
        <div class="service-item">
          <div class="service-icon blue"><i class="bi bi-journal-bookmarks-fill"></i></div>
          <div><div class="service-name">Bookkeeping</div><div class="service-desc">Daily & monthly records</div></div>
        </div>
        <div class="service-item">
          <div class="service-icon gold"><i class="bi bi-file-earmark-text-fill"></i></div>
          <div><div class="service-name">Tax Preparation and Compliance</div><div class="service-desc">Compliance guaranteed</div></div>
        </div>
        <div class="service-item">
          <div class="service-icon green"><i class="bi bi-graph-up-arrow"></i></div>
          <div><div class="service-name">Financial Statement Preparation</div><div class="service-desc">Clear & insightful reports</div></div>
        </div>
        <div class="service-item">
          <div class="service-icon purple"><i class="bi bi-briefcase-fill"></i></div>
          <div><div class="service-name">Business Registration</div><div class="service-desc">Start your business right</div></div>
        </div>
        <div class="card-footer-badge">
          <div class="badge-dot"></div>
          System online — submit a request anytime
        </div>
      </div>
    </div>
  </div>

  <!-- Stats bar -->
  <div class="stats-bar">
    <div class="stat-item"><div class="stat-num">50+</div><div class="stat-lbl">Clients Served</div></div>
    <div class="stat-item"><div class="stat-num">3+</div><div class="stat-lbl">Years Experience</div></div>
  </div>
</section>

<!-- ══════════════════════════════════════════════════════════ -->
<!-- SERVICES                                                  -->
<!-- ══════════════════════════════════════════════════════════ -->
<section class="section section-dark" id="services">
  <div class="reveal">
    <div class="section-label">What We Offer</div>
    <h2 class="section-heading">Complete Bookkeeping<br>Solutions for Your Business</h2>
    <p class="section-sub">From daily entries to annual reports — we handle every aspect of your financial records so you can focus on growing your business.</p>
  </div>
  <div class="services-grid">
    <?php
    $services = [
      ['bi-journal-bookmarks-fill','rgba(46,134,222,0.15)','#54a0ff','Bookkeeping',
       'Systematic recording of all financial transactions — income, expenses, and everything in between.'],
      ['bi-file-earmark-text-fill','rgba(201,149,42,0.15)','#f0b942','Tax Preparation and Compliance',
       'Full tax filing support ensuring compliance and maximizing your deductions legally.'],
      ['bi-graph-up-arrow','rgba(46,213,115,0.12)','#2ed573','Financial Statement Preparation',
       'Professional balance sheets, income statements, and cash flow reports.'],
      ['bi-briefcase-fill','rgba(162,89,255,0.12)','#a259ff','Business Registration',
       'Expert assistance in registering your new business and ensuring all legal requirements are met.'],
    ];
    foreach ($services as [$icon, $bg, $color, $title, $desc]):
    ?>
    <div class="svc-card reveal">
      <div class="svc-icon" style="background:<?= $bg ?>;color:<?= $color ?>">
        <i class="bi <?= $icon ?>"></i>
      </div>
      <h3><?= $title ?></h3>
      <p><?= $desc ?></p>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ══════════════════════════════════════════════════════════ -->
<!-- WHY US                                                    -->
<!-- ══════════════════════════════════════════════════════════ -->
<section class="section" id="why-us">
  <div class="why-grid">
    <div class="why-image-wrap reveal">
      <img src="<?= APP_URL ?>/assets/img/ezs_bg.jpg" alt="EZS Bookkeeping">
      <div class="img-chip">
        <div class="chip-num">3+</div>
        <div class="chip-lbl">Years of<br>Excellence</div>
      </div>
    </div>
    <div>
      <div class="reveal">
        <div class="section-label">Why Choose Us</div>
        <h2 class="section-heading">A Partner You Can<br>Actually Trust</h2>
        <p class="section-sub">We combine professional expertise with a modern digital platform — giving you real-time visibility into your finances.</p>
      </div>
      <div class="why-points">
        <?php
        $points = [
          ['bi-shield-lock-fill','Secure Document Management','Upload and access your financial documents anytime through our encrypted portal.'],
          ['bi-clock-history','Real-Time Request Tracking','Monitor the status of every service request from submission to completion.'],
          ['bi-person-check-fill','Dedicated Account Support','Every client gets personalized attention from our experienced bookkeeping team.'],
          ['bi-bell-fill','Instant Notifications','Receive updates the moment your request is reviewed, approved, or completed.'],
        ];
        foreach ($points as $i => [$icon, $title, $desc]):
        ?>
        <div class="why-point reveal reveal-delay-<?= $i + 1 ?>">
          <div class="why-point-icon"><i class="bi <?= $icon ?>"></i></div>
          <div><h4><?= $title ?></h4><p><?= $desc ?></p></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- ══════════════════════════════════════════════════════════ -->
<!-- CTA BANNER                                                -->
<!-- ══════════════════════════════════════════════════════════ -->
<section class="section-dark cta-banner" id="contact">
  <div class="reveal">
    <h2>Ready to Simplify<br>Your Bookkeeping?</h2>
    <p>Join businesses who trust EZS Bookkeeping Services with their financial records.</p>
    <div class="cta-buttons">
      <a href="<?= APP_URL ?>/index.php?tab=register" class="btn-primary-hero">
        <i class="bi bi-person-plus-fill"></i> Create Free Account
      </a>
      <a href="<?= APP_URL ?>/index.php" class="btn-secondary-hero">
        <i class="bi bi-box-arrow-in-right"></i> Sign In
      </a>
    </div>
    </div>
  </div>
</section>

<!-- ══════════════════════════════════════════════════════════ -->
<!-- APPOINTMENT CTA                                            -->
<!-- ══════════════════════════════════════════════════════════ -->
<section class="section" style="background:var(--navy-mid); padding-top: 2rem; border-bottom: 1px solid rgba(255,255,255,0.05);">
  <div class="reveal" style="text-align: center;">
    <div style="width:70px;height:70px;border-radius:16px;background:rgba(201,149,42,0.15);color:var(--gold);display:grid;place-items:center;font-size:2rem;margin:0 auto 1.5rem;"><i class="bi bi-calendar-event"></i></div>
    <h2 style="font-family:'Playfair Display',serif;font-size:clamp(1.8rem, 3vw, 2.5rem);font-weight:700;margin-bottom:1rem;">Have Questions?</h2>
    <p style="color:var(--text-muted);max-width:500px;margin:0 auto 2rem;line-height:1.6;">Whether you are starting a new business or looking to streamline your current accounting process, we are here to help.</p>
    <button onclick="document.getElementById('appointmentModal').style.display='flex'" style="display:inline-flex;align-items:center;gap:.6rem;padding:.85rem 2rem;background:linear-gradient(135deg, var(--gold), var(--gold-light));color:#fff;border:none;border-radius:10px;font-size:.95rem;font-weight:600;box-shadow:0 6px 24px rgba(201,149,42,0.4);transition:all .25s;cursor:pointer;" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 12px 32px rgba(201,149,42,0.55)';" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 6px 24px rgba(201,149,42,0.4)';">
      <i class="bi bi-calendar-plus"></i> Set an Appointment!
    </button>
  </div>
</section>

<!-- ══════════════════════════════════════════════════════════ -->
<!-- APPOINTMENT MODAL                                          -->
<!-- ══════════════════════════════════════════════════════════ -->
<div id="appointmentModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.6);align-items:center;justify-content:center;padding:1rem;">
  <div style="background:#fff;border-radius:16px;width:100%;max-width:520px;max-height:90vh;overflow-y:auto;box-shadow:0 24px 64px rgba(0,0,0,0.35);">
    <!-- Header -->
    <div style="padding:1.5rem 1.75rem 1rem;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;">
      <div>
        <h4 style="margin:0;font-size:1.2rem;font-weight:700;color:#0d1b2e;"><i class="bi bi-calendar-plus me-2" style="color:#c9952a;"></i>Set an Appointment</h4>
        <p style="margin:.25rem 0 0;font-size:.82rem;color:#64748b;">Fill in the details and we'll confirm your schedule.</p>
      </div>
      <button onclick="closeAppointmentModal()" style="border:none;background:none;font-size:1.4rem;color:#94a3b8;cursor:pointer;line-height:1;">&times;</button>
    </div>
    <!-- Body -->
    <div style="padding:1.5rem 1.75rem;" id="apptFormWrap">
      <div id="apptAlert" style="display:none;padding:.75rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:.875rem;"></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.85rem;">
        <div style="grid-column:1/-1;">
          <label style="display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.3rem;">Full Name <span style="color:#e53e3e">*</span></label>
          <input type="text" id="apptName" placeholder="Juan Dela Cruz" maxlength="100" style="width:100%;padding:.6rem .85rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.9rem;outline:none;box-sizing:border-box;" onfocus="this.style.borderColor='#c9952a'" onblur="this.style.borderColor='#e2e8f0'">
        </div>
        <div style="grid-column:1/-1;">
          <label style="display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.3rem;">Email Address <span style="color:#e53e3e">*</span></label>
          <input type="email" id="apptEmail" placeholder="you@example.com" style="width:100%;padding:.6rem .85rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.9rem;outline:none;box-sizing:border-box;" onfocus="this.style.borderColor='#c9952a'" onblur="this.style.borderColor='#e2e8f0'">
        </div>
        <div>
          <label style="display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.3rem;">Phone Number</label>
          <input type="tel" id="apptPhone" placeholder="+63 9XX XXX XXXX" style="width:100%;padding:.6rem .85rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.9rem;outline:none;box-sizing:border-box;" onfocus="this.style.borderColor='#c9952a'" onblur="this.style.borderColor='#e2e8f0'">
        </div>
        <div>
          <label style="display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.3rem;">Preferred Date <span style="color:#e53e3e">*</span></label>
          <input type="date" id="apptDate" style="width:100%;padding:.6rem .85rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.9rem;outline:none;box-sizing:border-box;" onfocus="this.style.borderColor='#c9952a'" onblur="this.style.borderColor='#e2e8f0'">
        </div>
        <div>
          <label style="display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.3rem;">Preferred Time <span style="color:#e53e3e">*</span></label>
          <select id="apptTime" style="width:100%;padding:.6rem .85rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.9rem;outline:none;background:#fff;box-sizing:border-box;" onfocus="this.style.borderColor='#c9952a'" onblur="this.style.borderColor='#e2e8f0'">
            <option value="">Select time...</option>
            <option>8:00 AM</option><option>9:00 AM</option><option>10:00 AM</option>
            <option>11:00 AM</option><option>1:00 PM</option><option>2:00 PM</option>
            <option>3:00 PM</option><option>4:00 PM</option>
          </select>
        </div>
        <div>
          <label style="display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.3rem;">Service Needed</label>
          <select id="apptService" style="width:100%;padding:.6rem .85rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.9rem;outline:none;background:#fff;box-sizing:border-box;" onfocus="this.style.borderColor='#c9952a'" onblur="this.style.borderColor='#e2e8f0'">
            <option value="">Select service...</option>
            <option>Bookkeeping</option>
            <option>Financial Statement Preparation</option>
            <option>Tax Preparation and Compliance</option>
            <option>Business Registration</option>
            <option>Other</option>
          </select>
        </div>
        <div style="grid-column:1/-1;">
          <label style="display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.3rem;">Message / Notes</label>
          <textarea id="apptMessage" rows="3" placeholder="Briefly describe what you need help with..." style="width:100%;padding:.6rem .85rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.9rem;outline:none;resize:vertical;box-sizing:border-box;" onfocus="this.style.borderColor='#c9952a'" onblur="this.style.borderColor='#e2e8f0'"></textarea>
        </div>
      </div>
      <div style="margin-top:1.25rem;display:flex;gap:.75rem;">
        <button onclick="closeAppointmentModal()" style="flex:1;padding:.7rem;border:1.5px solid #e2e8f0;border-radius:8px;background:#fff;font-size:.9rem;font-weight:600;color:#64748b;cursor:pointer;">Cancel</button>
        <button onclick="submitAppointment()" id="apptSubmitBtn" style="flex:2;padding:.7rem;border:none;border-radius:8px;background:linear-gradient(135deg,#c9952a,#e6b84a);color:#fff;font-size:.9rem;font-weight:600;cursor:pointer;"><i class="bi bi-send me-1"></i>Submit Request</button>
      </div>
    </div>
  </div>
</div>
<script>
function closeAppointmentModal() {
  document.getElementById('appointmentModal').style.display = 'none';
  document.getElementById('apptAlert').style.display = 'none';
}
// Close on backdrop click
document.getElementById('appointmentModal').addEventListener('click', function(e) {
  if (e.target === this) closeAppointmentModal();
});
// Set min date to today
(function() {
  var d = new Date();
  var pad = n => String(n).padStart(2,'0');
  document.getElementById('apptDate').min = d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate());
})();

function showApptAlert(msg, type) {
  var el = document.getElementById('apptAlert');
  el.style.display = 'block';
  el.style.background = type === 'success' ? '#f0fdf4' : '#fef2f2';
  el.style.border     = '1px solid ' + (type === 'success' ? '#86efac' : '#fca5a5');
  el.style.color      = type === 'success' ? '#15803d' : '#b91c1c';
  el.innerHTML        = (type === 'success' ? '<i class="bi bi-check-circle-fill me-1"></i>' : '<i class="bi bi-exclamation-triangle-fill me-1"></i>') + msg;
}

function submitAppointment() {
  var name    = document.getElementById('apptName').value.trim();
  var email   = document.getElementById('apptEmail').value.trim();
  var date    = document.getElementById('apptDate').value;
  var time    = document.getElementById('apptTime').value;
  var phone   = document.getElementById('apptPhone').value.trim();
  var service = document.getElementById('apptService').value;
  var message = document.getElementById('apptMessage').value.trim();

  if (!name)  { showApptAlert('Please enter your full name.', 'error'); return; }
  if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { showApptAlert('Please enter a valid email address.', 'error'); return; }
  if (!date)  { showApptAlert('Please select a preferred date.', 'error'); return; }
  if (!time)  { showApptAlert('Please select a preferred time.', 'error'); return; }

  var btn = document.getElementById('apptSubmitBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Submitting...';

  var fd = new FormData();
  fd.append('action',  'set_appointment');
  fd.append('name',    name);
  fd.append('email',   email);
  fd.append('phone',   phone);
  fd.append('date',    date);
  fd.append('time',    time);
  fd.append('service', service);
  fd.append('message', message);

  fetch('<?= APP_URL ?>/appointment.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        document.getElementById('apptFormWrap').innerHTML =
          '<div style="text-align:center;padding:2rem 1rem;">' +
          '<div style="font-size:3rem;color:#c9952a;margin-bottom:1rem;"><i class="bi bi-calendar-check-fill"></i></div>' +
          '<h5 style="color:#0d1b2e;font-weight:700;margin-bottom:.5rem;">Appointment Request Sent!</h5>' +
          '<p style="color:#64748b;font-size:.9rem;">Thank you, <strong>' + name + '</strong>! We\'ve received your request for <strong>' + date + '</strong> at <strong>' + time + '</strong>. We\'ll confirm via email shortly.</p>' +
          '<button onclick="closeAppointmentModal()" style="margin-top:1rem;padding:.65rem 2rem;border:none;border-radius:8px;background:linear-gradient(135deg,#c9952a,#e6b84a);color:#fff;font-size:.9rem;font-weight:600;cursor:pointer;">Close</button>' +
          '</div>';
      } else {
        showApptAlert(data.message || 'Something went wrong. Please try again.', 'error');
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-send me-1"></i>Submit Request';
      }
    })
    .catch(() => {
      showApptAlert('Network error. Please check your connection and try again.', 'error');
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-send me-1"></i>Submit Request';
    });
}
</script>

<!-- ══════════════════════════════════════════════════════════ -->
<!-- FOOTER                                                    -->
<!-- ══════════════════════════════════════════════════════════ -->
<footer>
  <div class="footer-logo">
    <img src="<?= APP_URL ?>/assets/img/ezs_logo.png" alt="EZS Bookkeeping">
  </div>
  <div class="footer-text">
    &copy; <?= date('2023') ?> EZS Bookkeeping Services. Making business easy.
  </div>
  <div class="footer-links">
    <a href="<?= APP_URL ?>/index.php">Login</a>
    <a href="<?= APP_URL ?>/index.php?tab=register">Register</a>
  </div>
</footer>

<script>
// ── Scroll-aware navbar ──────────────────────────────────────
const nav = document.getElementById('mainNav');
function onScroll() {
  nav.classList.toggle('scrolled', window.scrollY > 80);
}
window.addEventListener('scroll', onScroll, { passive: true });
onScroll();

// ── Mobile hamburger ─────────────────────────────────────────
const hamburger   = document.getElementById('hamburgerBtn');
const mobileMenu  = document.getElementById('mobileMenu');
hamburger.addEventListener('click', () => {
  mobileMenu.classList.toggle('open');
});
function closeMobile() {
  mobileMenu.classList.remove('open');
}

// ── Scroll reveal ────────────────────────────────────────────
const revealObs = new IntersectionObserver((entries) => {
  entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('visible'); });
}, { threshold: 0.12 });
document.querySelectorAll('.reveal').forEach(el => revealObs.observe(el));

// ── Stats count-up ───────────────────────────────────────────
function countUp(el, target, suffix, duration = 1500) {
  let start = 0;
  const step = target / (duration / 16);
  const timer = setInterval(() => {
    start = Math.min(start + step, target);
    el.textContent = Math.floor(start) + suffix;
    if (start >= target) clearInterval(timer);
  }, 16);
}
const statsObs = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.querySelectorAll('.stat-num').forEach(n => {
        const raw    = n.textContent;
        const num    = parseFloat(raw.replace(/[^0-9.]/g, ''));
        const suffix = raw.replace(/[0-9.]/g, '');
        n.textContent = '0' + suffix;
        countUp(n, num, suffix);
      });
      statsObs.unobserve(entry.target);
    }
  });
}, { threshold: 0.5 });
const statsBar = document.querySelector('.stats-bar');
if (statsBar) statsObs.observe(statsBar);

// ── Smooth scroll ────────────────────────────────────────────
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const target = document.querySelector(a.getAttribute('href'));
    if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
  });
});
</script>
</body>
</html>