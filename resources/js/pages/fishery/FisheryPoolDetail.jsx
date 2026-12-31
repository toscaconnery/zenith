import { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';

import FisheryHeader from '../../components/FisheryHeader';
import FxButton from '../../components/Misc/FxButton';
import FisheryCycleDetail from './FisheryCycleDetail';
import { Settings } from 'lucide-react';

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
      <div className="fishery-page pt-2">
        <div className="fishery-header">
          <h1>{pool?.name}</h1>
          <div className="mr-2 mt-2 bg-sky-200 p-1 rounded-md"
            onClick={() => navigate(`/fishery/pool/configs/${id}`)}
          >
            <Settings size={18} />
          </div>
        </div>

        {loading ? (
          <p className="fishery-empty">Loading...</p>
        ) : pool?.name ? (
          <div className="fishery-grid">
            {/* <div className="w-48">
              <FxButton
                label={"Konfigurasi"}
                action={() => navigate(`/fishery/pool/configs/${id}`)}
                icon={<Settings size={15} />}
                additionalClass={"mt-2"}
              />
            </div> */}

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
