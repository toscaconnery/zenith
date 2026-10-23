
import { useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
// import SplashScreen from '../../components/SplashScreen';
import SplashScreen from '../components/SplashScreen';

export default function FisheryLaunch() {
  const navigate = useNavigate();

  useEffect(() => {
    document.title = 'Fishery';

    const timer = setTimeout(() => {
      navigate('/fishery/pool', { replace: true });
    }, 1500);

    return () => clearTimeout(timer);
  }, [navigate]);

  return <SplashScreen />;
}
