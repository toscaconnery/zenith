import { useState, useEffect } from 'react';
import { useNavigate, useLocation } from 'react-router-dom';
import { FishSymbol, ArrowBigLeft, LogOut, User } from 'lucide-react';

export default function FisheryHeader({ backTo, compact }) {
  const navigate = useNavigate();

  const location = useLocation();
  const currentPath = location.pathname;

  const [user, setUser] = useState(null);

  const loadUser = async () => {
    const token = localStorage.getItem('token');
    if (!token) {
      setUser(null);
      return;
    }

    try {
      const res = await fetch('/api/v1/auth/user', {
        headers: { Authorization: `Bearer ${token}` },
      });

      if (!res.ok) {
        // Token is invalid or expired
        localStorage.removeItem('token');
        setUser(null);
        return;
      }

      setUser(await res.json());
    } catch {
      setUser(null);
    }
  };

  useEffect(() => {
    loadUser();

    const handleAuth = () => loadUser();
    window.addEventListener('authChanged', handleAuth);

    return () => window.removeEventListener('authChanged', handleAuth);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const handleLogout = () => {
    localStorage.removeItem('token');
    setUser(null);
    window.dispatchEvent(new Event('authChanged'));
  };


  return (
    <nav className="fishery-navbar">
      <div className="fishery-navbar-inner">
        {backTo && (
          <button className="fishery-navbar-icon" onClick={() => navigate(backTo)}>
            <ArrowBigLeft />
          </button>
        )}
        {!backTo && (
          <button className="fishery-navbar-icon" onClick={() => {}}>
            <FishSymbol />
          </button>
        )}
        <div className="fishery-navbar-links">
          <button 
            className={`fishery-navbar-link ${
              currentPath.startsWith('/fishery/pool') ? 'fishery-navbar-active' : ''
            }`} 
            onClick={() => navigate('/fishery/pool')}
          >
            Kolam
          </button>
          <button 
            className={`fishery-navbar-link ${
              currentPath.startsWith('/fishery/feed') ? 'fishery-navbar-active' : ''
            }`} 
            onClick={() => navigate('/fishery/feed')}
          >
            Pakan
          </button>
          {/* <button 
            className={`fishery-navbar-link ${
              currentPath.startsWith('/fishery/cycle') ? 'fishery-navbar-active' : ''
            }`} 
            onClick={() => navigate('/fishery/cycle')}
          >
            Siklus
          </button> */}
          <button 
            className={`fishery-navbar-link ${
              currentPath.startsWith('/fishery/period') ? 'fishery-navbar-active' : ''
            }`} 
            onClick={() => navigate('/fishery/period')}
          >
            Periode
          </button>
        </div>

        {user && (
          <div className="fishery-navbar-user">
            <button className="fishery-navbar-profile fishery-navbar-btn-icon" onClick={() => navigate('/fishery/user/profile')}>
              <User size={12} />
              <span>{user?.name?.trim().split(' ')[0]}</span>
            </button>
            <button className="fishery-navbar-logout fishery-navbar-btn-icon" onClick={handleLogout}>
              <LogOut className="navbar-logout-iconx" size={14} />
              {/* <span>Logout</span> */}
            </button>
          </div>
        )}
      </div>
    </nav>
  );
}