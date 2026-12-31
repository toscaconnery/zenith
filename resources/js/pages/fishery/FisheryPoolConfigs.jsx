import { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';

import FisheryHeader from '../../components/FisheryHeader';
import FxButton from '../../components/Misc/FxButton';
import FisheryCycleDetail from './FisheryCycleDetail';
import { UserPlus } from 'lucide-react';

export default function FisheryPoolConfigs() {
  const navigate = useNavigate();
  const { id } = useParams();
  const [pool, setPool] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetch(`/api/v1/fishery/pool/${id}`, {
      headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          setPool(data.data);
        }
      })
      .catch(console.error)
      .finally(() => setLoading(false));
  }, [id])

  useEffect(() => {
    document.title = 'Konfigurasi Kolam';
  }, [])

  return (
    <>
      <FisheryHeader backTo="/fishery/pool"/>
      <div className="fishery-page">
        <div className="fishery-header mb-20">
          <h1>Konfigurasi {pool?.name}</h1>
        </div>

        <div className="fishery-grid">
          <div className="w-48">
            <FxButton
              label={"Tambahkan hak akses"}
              action={() => navigate(`/fishery/pool/assign/${id}`)}
              icon={<UserPlus size={15} />}
              additionalClass={"mt-2"}
            />
          </div>
        </div>
      </div>
    </>
  );
}
