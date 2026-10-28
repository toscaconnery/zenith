import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
    Fish,
    Waves,
    ShoppingBag,
    Scale,
    ArrowRight,
    FileText,
    FileSpreadsheet,
    Download,
    Check,
    Smartphone,
    Zap,
    Store,
} from 'lucide-react';
import Header from '../components/Header';
import '../css/home.css';

/* ------------------------------------------------------------------ */
/* Content data                                                        */
/* ------------------------------------------------------------------ */

const pillars = [
    {
        title: 'Pool',
        text: "Keep track of your ponds and cultivation cycles, from stocking fish to monitoring each cycle's progress.",
        icon: Waves,
    },
    {
        title: 'Feed',
        text: 'Record feed purchases, quantities and expenses to keep your operational costs under control.',
        icon: ShoppingBag,
    },
    {
        title: 'Harvest',
        text: 'Log harvest quantities, weights and selling prices to track production and monitor your fishery income.',
        icon: Scale,
    },
];

// Sample figures for the dashboard preview only (not real data).
const stats = [
    { label: 'Active ponds', value: 8, tone: 'cyan', icon: Waves },
    { label: 'Fish stocked', value: 12000, tone: 'green', icon: Fish },
    { label: 'Feed used (kg)', value: 1284, tone: 'pink', icon: ShoppingBag },
    { label: 'Harvest (kg)', value: 2048, tone: 'violet', icon: Scale },
];

/* ------------------------------------------------------------------ */
/* Small helpers                                                       */
/* ------------------------------------------------------------------ */

function easeOutExpo(x) {
    return x === 1 ? 1 : 1 - Math.pow(2, -10 * x);
}

/* ------------------------------------------------------------------ */
/* Page                                                                */
/* ------------------------------------------------------------------ */

export default function Home() {
    const [display, setDisplay] = useState(stats.map(() => 0));

    // Animate the dashboard stats in on first paint.
    useEffect(() => {
        let start;
        let raf;

        const tick = (now) => {
            if (start === undefined) start = now;
            const t = Math.min((now - start) / 1100, 1);
            const eased = easeOutExpo(t);
            setDisplay(stats.map((stat) => Math.round(stat.value * eased)));
            if (t < 1) raf = requestAnimationFrame(tick);
        };

        raf = requestAnimationFrame(tick);
        return () => cancelAnimationFrame(raf);
    }, []);

    // Reveal sections as they scroll into view.
    useEffect(() => {
        const targets = document.querySelectorAll('.reveal');
        if (typeof IntersectionObserver === 'undefined') {
            targets.forEach((el) => el.classList.add('is-in'));
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-in');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.15, rootMargin: '0px 0px -8% 0px' }
        );

        targets.forEach((el) => observer.observe(el));
        return () => observer.disconnect();
    }, []);

    // PWA install: capture the browser's install prompt (Chrome/Edge/Android).
    const [installEvent, setInstallEvent] = useState(null);
    const [installed, setInstalled] = useState(false);

    useEffect(() => {
        const onPrompt = (event) => {
            event.preventDefault();
            setInstallEvent(event);
        };
        const onInstalled = () => {
            setInstalled(true);
            setInstallEvent(null);
        };

        window.addEventListener('beforeinstallprompt', onPrompt);
        window.addEventListener('appinstalled', onInstalled);
        return () => {
            window.removeEventListener('beforeinstallprompt', onPrompt);
            window.removeEventListener('appinstalled', onInstalled);
        };
    }, []);

    const handleInstall = async () => {
        if (!installEvent) return;
        installEvent.prompt();
        await installEvent.userChoice;
        setInstallEvent(null);
    };

    const scrollToFeatures = () => {
        document.getElementById('features')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    return (
        <div className="home-page">
            <Header />

            <main>
                {/* ---------------------------------------------------- */}
                {/* HERO                                                */}
                {/* ---------------------------------------------------- */}
                <section className="hero" aria-label="Welcome to Patinvo">
                    <div className="hero-orb hero-orb--a" aria-hidden="true" />
                    <div className="hero-orb hero-orb--b" aria-hidden="true" />

                    <div className="hm-wrap">
                        <div className="hero-main">
                            <span className="hero-badge floating-on-water">
                                <span className="hero-badge__dot" aria-hidden="true" />
                                Better-managed ponds. Better livelihoods for farmers.
                            </span>

                            <h1 className="hero-title">
                                Manage your fishery,
                                <br />
                                <span className="gradient">with clarity.</span>
                            </h1>

                            <p className="hero-sub">
                                Track fish growth, feed expenses, harvests and income — <strong>Patinvo</strong> keeps your fishery operations organised in one place.
                            </p>

                            <div className="hero-actions">
                                <button type="button" className="hm-btn hm-btn--primary" onClick={scrollToFeatures}>
                                    See how it works
                                    <ArrowRight size={18} strokeWidth={2.4} aria-hidden="true" />
                                </button>
                                <Link to="/fishery/register" className="hm-btn hm-btn--ghost">
                                    Get started — it’s free
                                </Link>
                            </div>

                            <p className="hero-foot">Simple tracking · Clear records · Better decisions</p>
                        </div>

                        {/* Dashboard preview (sample data) */}
                        <div className="hero-visual">
                            <figure className="hero-card" aria-label="Patinvo dashboard preview">
                                <div className="hero-card__bar">
                                    <span className="hero-card__dots" aria-hidden="true">
                                        <span className="hero-card__dot" />
                                        <span className="hero-card__dot" />
                                        <span className="hero-card__dot" />
                                    </span>
                                    <span className="hero-card__title">Patinvo — dashboard</span>
                                    <span className="hero-card__live">sample</span>
                                </div>

                                <div className="hero-card__body">
                                    {stats.map((stat, index) => (
                                        <div className="hero-card__stat" key={stat.label}>
                                            <span
                                                className={`hero-card__tile hero-card__tile--${stat.tone}`}
                                                aria-hidden="true"
                                            >
                                                <stat.icon size={18} strokeWidth={2.2} />
                                            </span>
                                            <div className="hero-card__meta">
                                                <span className="hero-card__value">
                                                    {display[index].toLocaleString('en-US')}
                                                </span>
                                                <span className="hero-card__label">{stat.label}</span>
                                            </div>
                                        </div>
                                    ))}
                                </div>

                                <div className="hero-card__log">
                                    <span className="hero-card__prompt" aria-hidden="true">›</span>
                                    sample data — your own numbers appear once you add a pool
                                    <span className="hero-card__cursor" aria-hidden="true" />
                                </div>
                            </figure>
                        </div>
                    </div>
                </section>

                {/* ---------------------------------------------------- */}
                {/* FEATURES (Pool / Feed / Harvest)                     */}
                {/* ---------------------------------------------------- */}
                <section id="features" className="pillars reveal">
                    <div className="hm-wrap">
                        <div className="hm-center">
                            <span className="hm-eyebrow">Everything your fishery needs</span>
                            <h2 className="section-title">
                                Pool. <span className="gradient">Feed.</span> Harvest.
                            </h2>
                        </div>

                        <div className="pillars-grid">
                            {pillars.map((pillar) => (
                                <div className="pillar" key={pillar.title}>
                                    <span className="pillar__icon" aria-hidden="true">
                                        <pillar.icon size={19} strokeWidth={2.2} />
                                    </span>
                                    <div>
                                        <h3 className="pillar__title">{pillar.title}</h3>
                                        <p className="pillar__text">{pillar.text}</p>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>

                {/* ---------------------------------------------------- */}
                {/* REPORTS (PDF + Excel)                                */}
                {/* ---------------------------------------------------- */}
                <section id="reports" className="reports reveal" aria-label="Reports">
                    <div className="hm-wrap">
                        <div className="reports-inner">
                            {/* File-like visual (decorative, sample content) */}
                            <div className="reports-visual" aria-hidden="true">
                                <div className="file-card file-card--xlsx">
                                    <div className="file-card__head">
                                        <span className="file-card__icon">
                                            <FileSpreadsheet size={18} strokeWidth={2.2} />
                                        </span>
                                        <span className="file-card__name">Feed-Expenses-Oct.xlsx</span>
                                    </div>
                                    <div className="file-card__sheet">
                                        {[
                                            ['Date', 'Feed', 'Cost'],
                                            ['02 Oct', 'Pellet 2mm', '450.000'],
                                            ['09 Oct', 'Pellet 3mm', '520.000'],
                                            ['16 Oct', 'Pellet 3mm', '520.000'],
                                        ].map((row, r) =>
                                            row.map((cell, c) => (
                                                <span
                                                    key={`${r}-${c}`}
                                                    className={`file-card__cell${r === 0 ? ' file-card__cell--head' : ''}`}
                                                >
                                                    {cell}
                                                </span>
                                            ))
                                        )}
                                    </div>
                                </div>

                                <div className="file-card file-card--pdf">
                                    <div className="file-card__head">
                                        <span className="file-card__icon">
                                            <FileText size={18} strokeWidth={2.2} />
                                        </span>
                                        <span className="file-card__name">Pool-A-Cycle-3-Report.pdf</span>
                                    </div>
                                    <div className="file-card__doc">
                                        <span className="file-card__line file-card__line--title" />
                                        <span className="file-card__line" />
                                        <span className="file-card__line file-card__line--short" />
                                        <div className="file-card__bars">
                                            <span style={{ height: '38%' }} />
                                            <span style={{ height: '62%' }} />
                                            <span style={{ height: '48%' }} />
                                            <span style={{ height: '80%' }} />
                                            <span style={{ height: '70%' }} />
                                        </div>
                                    </div>
                                </div>

                                <span className="reports-chip">
                                    <Download size={14} strokeWidth={2.4} />
                                    Ready to download
                                </span>
                            </div>

                            <div className="reports-main">
                                <span className="hm-eyebrow">Simplify your job</span>
                                <h2 className="section-title">
                                    Reports for your pool, <span className="gradient">ready in seconds.</span>
                                </h2>
                                <p className="reports-sub">
                                    Turn your records into clean PDF and Excel reports — no formulas, no copy-pasting.
                                    Pick a pool, choose a period, and download.
                                </p>

                                <ul className="reports-list">
                                    <li>
                                        <span className="reports-list__tick" aria-hidden="true">
                                            <Check size={14} strokeWidth={3} />
                                        </span>
                                        <span><strong>PDF</strong> for sharing and printing</span>
                                    </li>
                                    <li>
                                        <span className="reports-list__tick" aria-hidden="true">
                                            <Check size={14} strokeWidth={3} />
                                        </span>
                                        <span><strong>Excel</strong> for your own analysis</span>
                                    </li>
                                    <li>
                                        <span className="reports-list__tick" aria-hidden="true">
                                            <Check size={14} strokeWidth={3} />
                                        </span>
                                        <span>Stocking, feed, harvest and income in one report</span>
                                    </li>
                                </ul>

                                <div className="hero-actions">
                                    <Link to="/fishery/register" className="hm-btn hm-btn--primary">
                                        Try it free
                                        <ArrowRight size={18} strokeWidth={2.4} aria-hidden="true" />
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {/* ---------------------------------------------------- */}
                {/* INSTALLABLE (PWA)                                    */}
                {/* ---------------------------------------------------- */}
                <section id="install" className="install reveal" aria-label="Install on your phone">
                    <div className="hm-wrap">
                        <div className="install-inner">
                            <div className="install-main">
                                <span className="hm-eyebrow">Built for the field</span>
                                <h2 className="section-title">
                                    Your fishery in your pocket, <span className="gradient">one tap away.</span>
                                </h2>
                                <p className="install-sub">
                                    Patinvo is made for phones. Record feed, check your ponds and log a harvest
                                    right at the pond side — then add it to your home screen and open it like any other app.
                                </p>

                                <ul className="install-list">
                                    <li>
                                        <span className="install-list__icon" aria-hidden="true">
                                            <Smartphone size={18} strokeWidth={2.2} />
                                        </span>
                                        <div>
                                            <strong>Mobile friendly</strong>
                                            <span>Big, clear screens that are easy to use outdoors.</span>
                                        </div>
                                    </li>
                                    <li>
                                        <span className="install-list__icon" aria-hidden="true">
                                            <Zap size={18} strokeWidth={2.2} />
                                        </span>
                                        <div>
                                            <strong>Install in seconds</strong>
                                            <span>Add it to your home screen straight from the browser.</span>
                                        </div>
                                    </li>
                                    <li>
                                        <span className="install-list__icon" aria-hidden="true">
                                            <Store size={18} strokeWidth={2.2} />
                                        </span>
                                        <div>
                                            <strong>No app store needed</strong>
                                            <span>No download queue, no storage hog, always up to date.</span>
                                        </div>
                                    </li>
                                </ul>

                                <div className="install-actions">
                                    {installEvent && (
                                        <button type="button" className="hm-btn hm-btn--primary" onClick={handleInstall}>
                                            Install app
                                            <Download size={18} strokeWidth={2.4} aria-hidden="true" />
                                        </button>
                                    )}
                                    {installed && (
                                        <span className="install-done">
                                            <Check size={16} strokeWidth={3} aria-hidden="true" /> App installed
                                        </span>
                                    )}
                                    {!installEvent && !installed && (
                                        <p className="install-hint">
                                            <strong>Android (Chrome):</strong> menu ⋮ → <em>Install app</em>.{' '}
                                            <strong>iPhone (Safari):</strong> Share → <em>Add to Home Screen</em>.
                                        </p>
                                    )}
                                </div>
                            </div>

                            {/* Phone mockup (decorative) */}
                            <div className="install-visual" aria-hidden="true">
                                <div className="phone">
                                    <div className="phone__notch" />
                                    <div className="phone__screen">
                                        <div className="phone__app">
                                            <div className="phone__app-bar">
                                                <Fish size={14} strokeWidth={2.4} /> Patinvo
                                            </div>
                                            <div className="phone__app-rows">
                                                <span />
                                                <span />
                                                <span className="short" />
                                            </div>
                                        </div>

                                        <div className="phone__sheet">
                                            <span className="phone__sheet-icon">
                                                <img src="/fishery-192.png" alt="Logo" />
                                            </span>
                                            <div className="phone__sheet-text">
                                                <strong>Add Patinvo</strong>
                                                <span>to your Home Screen</span>
                                            </div>
                                            <span className="phone__sheet-btn">Add</span>
                                        </div>
                                    </div>
                                </div>

                                <span className="install-chip">
                                    <Check size={14} strokeWidth={3} />
                                    Opens full screen
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                {/* ---------------------------------------------------- */}
                {/* CTA                                                  */}
                {/* ---------------------------------------------------- */}
                <section className="cta-zone reveal mb-6">
                    <div className="hm-wrap">
                        <div className="cta">
                            <h2 className="cta-title">Ready to put your ponds in order?</h2>
                            <p className="cta-sub">
                                Create your account and record your first pool, feed purchase and
                                harvest in a few minutes.
                            </p>
                            <div className="cta-actions">
                                <Link to="/fishery/register" className="hm-btn hm-btn--light">
                                    Create free account
                                </Link>
                                <Link to="/fishery/login" className="hm-btn hm-btn--outline-light">
                                    I already have one
                                </Link>
                            </div>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    );
}
