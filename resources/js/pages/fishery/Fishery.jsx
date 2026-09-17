import { useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import FisheryHeader from '../../components/FisheryHeader';


export default function Fishery() {
  const navigate = useNavigate();

  useEffect(() => {
    document.title = 'Fishery';
    navigate('/fishery/pool');
  }, [])

  return (
    <>
      <FisheryHeader />
      <div>Fishery Main Page</div>
    </>
  );
}
