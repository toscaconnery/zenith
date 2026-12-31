import { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';

import FisheryHeader from '../../components/FisheryHeader';
import FxButton from '../../components/Misc/FxButton';
import FisheryCycleDetail from './FisheryCycleDetail';
import { UserPlus } from 'lucide-react';

export default function FisheryPoolDetail() {
  const navigate = useNavigate();
  const { id } = useParams();
  const [pool, setPool] = useState(null);
  const [loading, setLoading] = useState(true);
  const [poolCycles, setPoolCycles] = useState([]);
  const [activeCycleId, setActiveCycleId] = useState(null);

  useEffect(() => {
    fetch(`/api/v1/fishery/pool/${id}`, {
      headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          setPool(data.data);

          if (data.data?.pool_cycles?.length > 0) {
            setPoolCycles(data.data.pool_cycles)

            // find active pool cycle
            const findActivePoolCycle =  data.data.pool_cycles.find((c) => (c.status === 'ongoing'))
            setActiveCycleId(findActivePoolCycle.id)
          }
        }
      })
      .catch(console.error)
      .finally(() => setLoading(false));
  }, [id])

  useEffect(() => {
    document.title = 'Detail Kolam';
  }, [])

  return (
    <>
      <FisheryHeader backTo="/fishery/pool"/>
      <div className="fishery-page">
        <div className="fishery-header mb-20">
          <h1>{pool?.name}</h1>
        </div>

        {loading ? (
          <p className="fishery-empty">Loading...</p>
        ) : pool?.name ? (
          <div className="fishery-grid">
            <FxButton
              label={"Tambahkan hak akses"}
              action={() => navigate(`/fishery/pool/assign/${id}`)}
              icon={<UserPlus size={15}/>}
              additionalClass={"mt-2"}
            />

            {
              activeCycleId ? (<>
                <FisheryCycleDetail cycleId={activeCycleId} />
              </>) : (<></>)
            }

          </div>
        ) : (
          <p className="fishery-empty">Kolam tidak ditemukan.</p>
        )}

      </div>
    </>
  );
}
