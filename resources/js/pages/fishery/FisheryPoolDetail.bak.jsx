import { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';

import FisheryHeader from '../../components/FisheryHeader';
import FxButton from '../../components/Misc/FxButton';
import FisheryCycleDetailNew from './FisheryCycleDetailNew';
import { UserPlus } from 'lucide-react';


export default function FisheryPoolDetail() {
  const navigate = useNavigate();
  const { id } = useParams();
  const [pool, setPool] = useState(null);
  const [loading, setLoading] = useState(true);

  const [poolCycles, setPoolCycles] = useState([]);

  const [activeCycleId, setActiveCycleId] = useState(null);

  const [cycleId, setCycleId] = useState(null);

  const [activeTab, setActiveTab] = useState('info');

  const [tabData, setTabData] = useState({
    info: {
      cycle: null,
      pool: null,
      feed: null,
      feedWeight: null,
    },
    expenses: null,
    harvest: null,
    harvests: null,
    harvestItems: null,
    report: null,
  });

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
            // console.log('==== ongoing : ', activePoolCycle)
          }
        }
        console.log('---- ddd ', data)
      })
      .catch(console.error)
      .finally(() => setLoading(false));
  }, [id])

  useEffect(() => {
    console.log('> pool cycles check', poolCycles)
  }, [poolCycles])

  useEffect(() => {
    document.title = 'Detail Kolam';
  }, [])

  const goToAssignUserToPoolPage = () => {

  }


  return (
    <>
      <FisheryHeader backTo="/fishery/pool"/>
      <div className="fishery-page">
        <div className="fishery-header mb-20">
          <h1>{pool?.name}</h1>
          {/* <p>{pool?.status === 'active' ? 'Kolam aktif' : 'Kolam nonaktif'}</p> */}
        </div>

        {loading ? (
          <p className="fishery-empty">Loading...</p>
        ) : pool?.name ? (
          <div className="fishery-grid">
            <div className="fishery-card-detail">
              {/* <div className="fishery-row-div">
                <span>Nama</span>
                <span>{pool.name}</span>
              </div>

              <div className="fishery-row-div">
                <span>Dibuat pada</span>
                <span>{new Date(pool.created_at).toLocaleDateString('id-ID')}</span>
              </div> */}

              <FxButton
                label={"Tambahkan hak akses"}
                action={() => navigate(`/fishery/pool/assign/${id}`)}
                icon={<UserPlus size={15}/>}
                additionalClass={"mt-2"}
                // type={"danger"}
              />

            </div>

            {
              activeCycleId ? (<>
                <FisheryCycleDetailNew cycleId={activeCycleId} />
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
