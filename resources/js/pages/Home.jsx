import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
    Link as LinkIcon,
    Wallet,
    Fish,
    Trees,
    Shield,
    Zap,
    BadgeCheck,
    Sparkles,
    ArrowRight,
} from 'lucide-react';
import Header from '../components/Header';
import '../css/home.css';

/* ------------------------------------------------------------------ */
/* Content data                                                        */
/* ------------------------------------------------------------------ */

const tools = [
    {
        title: 'Fishery',
        short: 'Fishery',
        text: 'Stock your ponds, plan the cycles, and keep feed on budget with a clear pool-by-pool view of the whole operation.',
        path: '/fishery/pool',
        tone: 'cyan',
        icon: Fish,
    },
    // {
    //     title: 'Link Shortener',
    //     short: 'Linky',
    //     text: 'Paste a long URL, get a neat short link you can share anywhere — and keep every one of them in your Linky list.',
    //     path: '/linky/shorten',
    //     tone: 'violet',
    //     icon: LinkIcon,
    // },
    // {
    //     title: 'Expense Ledger',
    //     short: 'Ledger',
    //     text: 'Log every expense in seconds. Your totals stay sane, your entries stay searchable, and your budget stays visible.',
    //     path: '/expense-ledger',
    //     tone: 'pink',
    //     icon: Wallet,
    // },
    // {
    //     title: 'Plantations',
    //     short: 'Farm',
    //     text: 'Follow your farm from the first sapling to the final harvest — add plots, edit details, and inspect every tree.',
    //     path: '/farm',
    //     tone: 'green',
    //     icon: Trees,
    // },
    
];

const pillars = [
    {
        title: 'Private by default',
        text: 'Your data stays yours. Sign in and everything lives behind your account — nobody else sees your numbers.',
        icon: Shield,
    },
    {
        title: 'Fast everywhere',
        text: 'A lean toolset that loads in a blink, whether you are on a desktop or out in the field on a phone.',
        icon: Zap,
    },
    {
        title: 'Free forever',
        text: 'No plans, no paywalls, no trial clocks. Just focused tools that work when you need them.',
        icon: BadgeCheck,
    },
];

const stats = [
    { label: 'Links shortened', value: 2048, tone: 'violet', icon: LinkIcon },
    { label: 'Expenses tracked', value: 1284, tone: 'pink', icon: Wallet },
    { label: 'Ponds stocked', value: 8, tone: 'cyan', icon: Fish },
    { label: 'Saplings planted', value: 1024, tone: 'green', icon: Trees },
];

/* ------------------------------------------------------------------ */
/* Small helpers                                                       */
/* ------------------------------------------------------------------ */

function easeOutExpo(x) {
    return x === 1 ? 1 : 1 - Math.pow(2, -10 * x);
}

function trackSpotlight(event) {
    const rect = event.currentTarget.getBoundingClientRect();
    event.currentTarget.style.setProperty('--mx', `${event.clientX - rect.left}px`);
    event.currentTarget.style.setProperty('--my', `${event.clientY - rect.top}px`);
}

function resetSpotlight(event) {
    event.currentTarget.style.setProperty('--mx', '50%');
    event.currentTarget.style.setProperty('--my', '40%');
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

    const scrollToTools = () => {
        document.getElementById('tools')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    return (
        <div className="home-page">
            <Header />

            <main>
                {/* ---------------------------------------------------- */}
                {/* HERO                                                */}
                {/* ---------------------------------------------------- */}
                <section className="hero" aria-label="Welcome to Lagrange">
                    <div className="hero-orb hero-orb--a" aria-hidden="true" />
                    <div className="hero-orb hero-orb--b" aria-hidden="true" />

                    <div className="hm-wrap">
                        <div className="hero-main">
                            <span className="hero-badge">
                                <span className="hero-badge__dot" aria-hidden="true" />
                                Your all-in-one toolbox, built for daily life
                            </span>

                            <h1 className="hero-title">
                                Every tool you need,
                                <br />
                                <span className="gradient">none you don’t.</span>
                            </h1>

                            <p className="hero-sub">
                                Link shortener, expense ledger, plantations and fishery —{' '}
                                <strong>Lagrange</strong> keeps your whole operation organised in one
                                calm place.
                            </p>

                            <div className="hero-actions">
                                <button type="button" className="hm-btn hm-btn--primary" onClick={scrollToTools}>
                                    Explore the tools
                                    <ArrowRight size={18} strokeWidth={2.4} aria-hidden="true" />
                                </button>
                                <Link to="/auth/register" className="hm-btn hm-btn--ghost">
                                    Get started — it’s free
                                </Link>
                            </div>

                            <p className="hero-foot">No setup · No noise · Everything yours</p>
                        </div>

                        {/* Live dashboard preview */}
                        <div className="hero-visual">
                            <div className="hero-chip hero-chip--tl" aria-hidden="true">
                                <BadgeCheck size={14} strokeWidth={2.4} /> 2,048 links live
                            </div>
                            <div className="hero-chip hero-chip--br" aria-hidden="true">
                                <Sparkles size={14} strokeWidth={2.4} /> 13-day streak
                            </div>

                            <figure className="hero-card" aria-label="Lagrange dashboard preview">
                                <div className="hero-card__bar">
                                    <span className="hero-card__dots" aria-hidden="true">
                                        <span className="hero-card__dot" />
                                        <span className="hero-card__dot" />
                                        <span className="hero-card__dot" />
                                    </span>
                                    <span className="hero-card__title">lagrange — dashboard</span>
                                    <span className="hero-card__live">
                                        <span className="hero-card__pulse" aria-hidden="true" />
                                        live
                                    </span>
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
                                    last sync 12s ago — all systems nominal
                                    <span className="hero-card__cursor" aria-hidden="true" />
                                </div>
                            </figure>
                        </div>
                    </div>
                </section>

                {/* ---------------------------------------------------- */}
                {/* TOOLS                                                */}
                {/* ---------------------------------------------------- */}
                <section id="tools" className="tools reveal">
                    <div className="hm-wrap">
                        <div className="hm-center">
                            <span className="hm-eyebrow">One toolbox, four superpowers</span>
                            <h2 className="section-title">
                                Tools that pull <span className="gradient">their weight.</span>
                            </h2>
                            <p className="section-sub">
                                Every tool is a focused page with a single job — no clutter, no cruft,
                                no settings you’ll never open.
                            </p>
                        </div>

                        <div className="tools-grid">
                            {tools.map((tool) => (
                                <Link
                                    to={tool.path}
                                    className="tool-card"
                                    key={tool.path}
                                    onMouseMove={trackSpotlight}
                                    onMouseLeave={resetSpotlight}
                                >
                                    <span
                                        className={`tool-card__icon tool-card__icon--${tool.tone}`}
                                        aria-hidden="true"
                                    >
                                        <tool.icon size={21} strokeWidth={2.1} />
                                    </span>
                                    <h3 className="tool-card__title">{tool.title}</h3>
                                    <p className="tool-card__text">{tool.text}</p>
                                    <span className="tool-card__link">
                                        Open {tool.short}
                                        <ArrowRight
                                            className="tool-card__arrow"
                                            size={15}
                                            strokeWidth={2.4}
                                            aria-hidden="true"
                                        />
                                    </span>
                                </Link>
                            ))}
                        </div>
                    </div>
                </section>

                {/* ---------------------------------------------------- */}
                {/* PILLARS                                              */}
                {/* ---------------------------------------------------- */}
                <section className="pillars reveal">
                    <div className="hm-wrap">
                        <div className="hm-center">
                            <span className="hm-eyebrow">Built the way a toolbox should be</span>
                            <h2 className="section-title">
                                Private. <span className="gradient">Fast.</span> Free.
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
                {/* CTA                                                  */}
                {/* ---------------------------------------------------- */}
                <section className="cta-zone reveal">
                    <div className="hm-wrap">
                        <div className="cta">
                            <h2 className="cta-title">Ready to tidy up your toolset?</h2>
                            <p className="cta-sub">
                                Create your account and start with the link shortener — the rest will
                                follow in a few clicks.
                            </p>
                            <div className="cta-actions">
                                <Link to="/auth/register" className="hm-btn hm-btn--light">
                                    Create free account
                                </Link>
                                <Link to="/auth/login" className="hm-btn hm-btn--outline-light">
                                    I already have one
                                </Link>
                            </div>
                        </div>
                    </div>
                </section>
            </main>

            {/* -------------------------------------------------------- */}
            {/* FOOTER                                                   */}
            {/* -------------------------------------------------------- */}
            {/* <footer className="footer">
                <div className="hm-wrap">
                    <div className="footer-grid">
                        <div>
                            <p className="footer-brand">Lagrange</p>
                            <p className="footer-tag">
                                A personal toolset for links, ledgers, and the land you work.
                            </p>
                        </div>

                        <div className="footer-links">
                            <p className="footer-col-title">Tools</p>
                            <Link to="/linky/shorten">Link Shortener</Link>
                            <Link to="/expense-ledger">Expense Ledger</Link>
                            <Link to="/farm">Plantations</Link>
                            <Link to="/fishery">Fishery</Link>
                        </div>

                        <div>
                            <p className="footer-col-title">Status</p>
                            <span className="footer-status">
                                <span className="footer-status__pulse" aria-hidden="true" />
                                All systems operational
                            </span>
                        </div>
                    </div>

                    <p className="footer-bottom">
                        © {new Date().getFullYear()} Lagrange — crafted with Laravel &amp; React
                    </p>
                </div>
            </footer> */}
        </div>
    );
}