import { useState, useEffect } from 'react';
import { Navigate, Outlet } from 'react-router-dom';

/**
 * Guards a route (or group of child routes) behind authentication.
 *
 * - When used as a parent route element: `<Route path="/fishery" element={<RequireAuth />}>`
 *   it renders an <Outlet /> for the matched child route.
 * - When used to wrap a single page:
 *   `<Route path="..." element={<RequireAuth><Page /></RequireAuth>} />`
 *
 * If the user is not logged in (no token in localStorage) they are redirected
 * to /auth/login. Listens for the "authChanged" window event so logging out
 * anywhere in the app immediately protects these routes again.
 */
export default function RequireAuth({ children }) {
  const [loggedIn, setLoggedIn] = useState(() => !!localStorage.getItem('token'));

  useEffect(() => {
    const handleAuth = () => setLoggedIn(!!localStorage.getItem('token'));
    window.addEventListener('authChanged', handleAuth);
    return () => window.removeEventListener('authChanged', handleAuth);
  }, []);

  if (!loggedIn) {
    return <Navigate to="/fishery/login" replace />;
  }

  return children || <Outlet />;
}