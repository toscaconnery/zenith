import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { formatDateIDN, formatDateShort } from '../../utils/formatter';
import FisheryHeader from '../../components/FisheryHeader';


export default function FisheryCycleList() {
  const navigate = useNavigate();
  const [cycles, setCycles] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetch('/api/v1/fishery/cycle/list', {
      headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
    })
      .then(res => res.json())
      .then(data => {
        console.log('..... data : ', data)
        // const sorted = data.data.sort((a, b) => a.name.localeCompare(b.name));
        const sorted = data.data.sort((a, b) => {
          // 1. Sort by status: "ongoing" comes first
          if (a.status === "ongoing" && b.status !== "ongoing") return -1;
          if (a.status !== "ongoing" && b.status === "ongoing") return 1;

          // 2. If status is the same, sort by seed_date 
          // (Using descending order: newest dates first. Change to `> 0` for oldest first)
          return new Date(b.seed_date) - new Date(a.seed_date);
        });

        // if (data.success) setCycles(data.data);
        if (data.success) setCycles(sorted);
        
      })
      .catch(console.error)
      .finally(() => setLoading(false));
  }, []);

  useEffect(() => {
    document.title = 'Daftar Siklus Budidaya';
  }, [])

  const StatusChip = ({status}) => {
    return (
      <>
        <div 
          className={`fishery-cycle-status ${status === 'finished' ? 'fishery-cycle-status-finished' : 'fishery-cycle-status-ongoing'}`}>
          {status === 'finished' ? 'Selesai' : 'Berjalan'}
        </div>
      </>
    )
  }

  const FisheryCycleCard = ({cycleData}) => {
    const additionalCardClass = cycleData?.end_date ? 'cycle-card-finished' : '';
    return (
        <div key={cycleData.id} className={`fishery-card ${additionalCardClass}`} onClick={() => navigate(`/fishery/cycle/${cycleData.id}`)}>
          <h3 className="fishery-card-title">{cycleData.label}</h3>
          <div className="fishery-row-div">
            <div className="fishery-card-area">{formatDateShort(cycleData.seed_date)}</div>
          </div>
          <div className="fishery-row-div">
            <StatusChip status={cycleData.status}/>
          </div>
        </div>
    )
  }

  return (
    <>
      <FisheryHeader />
      <div className="fishery-page">
        <div className="fishery-header">
          <h1>Siklus Budidaya Ikan</h1>
        </div>

        <div className="fishery-header-button">
          <button className="fishery-add-btn" onClick={() => navigate('/fishery/cycle/add')}>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round">
              <line x1="12" y1="5" x2="12" y2="19" />
              <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
          </button>
        </div>

        {loading ? (
          <p className="fishery-empty">Loading...</p>
        ) : cycles.length === 0 ? (
          <p className="fishery-empty">Belum ada siklus budidaya. Silahkan tambah siklus budidaya baru.</p>
        ) : (
          <div className="fishery-grid">
            {cycles.map(c => (
              <FisheryCycleCard cycleData={c} key={c.id}/>
            ))}
          </div>
        )}
      </div>
    </>
  );
}
