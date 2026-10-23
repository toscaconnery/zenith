import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import SplashScreen from '../../components/SplashScreen';

export default function Fishery() {
  const navigate = useNavigate();
  const [showSplash, setShowSplash] = useState(true);

  useEffect(() => {
    document.title = 'Fishery';

    const timer = setTimeout(() => {
      setShowSplash(false);
      navigate('/fishery/pool', { replace: true });
    }, 4000);

    return () => clearTimeout(timer);
  }, [navigate]);

  return showSplash ? <SplashScreen /> : null;
}