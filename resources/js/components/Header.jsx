import { useState, useEffect } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { toast } from 'sonner';

function useIsMobile() {
  const [isMobile, setIsMobile] = useState(() =>
    typeof window !== 'undefined' && window.matchMedia('(max-width: 640px)').matches
  );

  useEffect(() => {
    if (typeof window === 'undefined') return;
    const mq = window.matchMedia('(max-width: 640px)');
    const onChange = (e) => setIsMobile(e.matches);
    mq.addEventListener('change', onChange);
    return () => mq.removeEventListener('change', onChange);
  }, []);

  return isMobile;
}


const navLinks = [
  // { label: 'About', path: '/about' },
  { label: 'Dashboard', path: '/fishery' },
  // { label: 'Link Shortener', path: '/linky/shorten' },
  // { label: 'Linky List', path: '/linky/list' },
  // { label: 'Expense Ledger', path: '/expense-ledger' },
  // { label: 'My Plantations', path: '/farm' },
];

function getUserName() {
  const token = localStorage.getItem('token');
  if (!token) return null;
  try {
    const payload = JSON.parse(atob(token.split('.')[1]));
    return payload.name || null;
  } catch {
    return null;
  }
}

export default function Header() {
  const navigate = useNavigate();
  const [menuOpen, setMenuOpen] = useState(false);
  const [loggedIn, setLoggedIn] = useState(!!localStorage.getItem('token'));
  const [userName, setUserName] = useState(getUserName());
  
  const isMobile = useIsMobile();

  useEffect(() => {
    const handleAuth = () => {
      const hasToken = !!localStorage.getItem('token');
      setLoggedIn(hasToken);
      setUserName(getUserName());
    };
    window.addEventListener('authChanged', handleAuth);
    return () => window.removeEventListener('authChanged', handleAuth);
  }, []);

  const handleLogout = () => {
    localStorage.removeItem('token');
    window.dispatchEvent(new Event('authChanged'));
    toast.success('Logged out');
    navigate('/');
  };

  const closeMenu = () => setMenuOpen(false);

  return (
    <nav className="navbar">
      <div className="navbar-inner">
        <Link to="/" className="navbar-brand" onClick={closeMenu}>
          FisheryLog
        </Link>

        {/* Hamburger toggle */}
        <button
          className={`navbar-toggle ${menuOpen ? 'open' : ''}`}
          onClick={() => setMenuOpen(!menuOpen)}
          aria-label="Toggle menu"
        >
          <span />
          <span />
          <span />
        </button>

        {/* Nav links + auth */}
        <div className={`navbar-right ${menuOpen ? 'open' : ''}`}>
          {
            isMobile ? (
              <>
                <div className="navbar-links">
                  {navLinks.map((link) => (
                    <Link
                      key={link.path}
                      to={link.path}
                      className="navbar-link"
                      onClick={closeMenu}
                    >
                      {link.label}
                    </Link>
                  ))}
                  {loggedIn ? (
                    <>
                      <div
                        key={'logout-link'}
                        className="navbar-link"
                        onClick={() => { handleLogout(); closeMenu()}}
                      >
                        Logout
                      </div>
                    </>
                  ) : (
                    <>
                      <Link
                        key={'register-link'}
                        to={'/fishery/register'}
                        className="navbar-link"
                        onClick={closeMenu}
                      >
                        Register
                      </Link>
                      <Link
                        key={'login-link'}
                        to={'/fishery/login'}
                        className="navbar-link"
                        onClick={closeMenu}
                      >
                        Login
                      </Link>
                    </>
                  )}
                </div>
              </>
            ) : (
              <>
                <div className="navbar-links">
                  {navLinks.map((link) => (
                    <Link
                      key={link.path}
                      to={link.path}
                      className="navbar-link"
                      onClick={closeMenu}
                    >
                      {link.label}
                    </Link>
                  ))}
                </div>

                <div className="navbar-auth">
                  {loggedIn ? (
                    <div className="navbar-user">
                      <span className="navbar-username">{userName}</span>
                      <button onClick={() => { handleLogout(); closeMenu(); }} className="navbar-logout">
                        Logout
                      </button>
                    </div>
                  ) : (
                    <div className="navbar-auth-links items-start">
                      <Link to="/fishery/register" className="navbar-register" onClick={closeMenu}>
                        Register
                      </Link>
                      <Link to="/fishery/login" className="navbar-login" onClick={closeMenu}>
                        Login
                      </Link>
                    </div>
                  )}
                </div>
              </>
            )
          }
          {/* <div className="navbar-links">
            {navLinks.map((link) => (
              <Link
                key={link.path}
                to={link.path}
                className="navbar-link"
                onClick={closeMenu}
              >
                {link.label}
              </Link>
            ))}
          </div>

          <div className="navbar-auth">
            {loggedIn ? (
              <div className="navbar-user">
                <span className="navbar-username">{userName}</span>
                <button onClick={() => { handleLogout(); closeMenu(); }} className="navbar-logout">
                  Logout
                </button>
              </div>
            ) : (
              <div className="navbar-auth-links items-start">
                <Link to="/fishery/register" className="navbar-register" onClick={closeMenu}>
                  Register
                </Link>
                <Link to="/fishery/login" className="navbar-login" onClick={closeMenu}>
                  Login
                </Link>
              </div>
            )}
          </div> */}

        </div>
      </div>
    </nav>
  );
}