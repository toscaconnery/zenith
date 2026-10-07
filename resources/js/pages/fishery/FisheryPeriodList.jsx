import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import FisheryHeader from '../../components/FisheryHeader';


export default function FisheryPeriodList() {
  const navigate = useNavigate();
  const [periods, setPeriods] = useState([
    {label: 'Kolam Rumah', start: '19/06/2026', end: '29/10/2026'},
    {label: 'Kolam Agro', start: '03/04/2026', end: '17/09/2026'}
  ])
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetch('/api/v1/fishery/period/list', {
      headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          setPeriods(data.data);
        }
      })
      .catch(console.error)
      .finally(() => setLoading(false));
  }, []);

  useEffect(() => {
    document.title = 'Daftar Periode';
  }, []);

  return (
    <>
      <FisheryHeader />
      <div className="fishery-page">
        <div className="fishery-header">
          <h1>Laporan Periode Kolam</h1>
        </div>

        <div className="fishery-header-button">
          <button className="fishery-add-btn" onClick={() => navigate('/fishery/pool/add')}>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round">
              <line x1="12" y1="5" x2="12" y2="19" />
              <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
          </button>
        </div>

        {loading ? (
          <p className="fishery-empty">Loading...</p>
        ) : periods.length === 0 ? (
          <p className="fishery-empty">Belum ada daftar periode. Silahkan tambah data periode baru.</p>
        ) : (
          <div className="fishery-grid">
            {periods.map(p => (
              <div key={p.id} className="fishery-card" onClick={() => navigate(`/fishery/pool/${p.id}`)}>
                <h3 className="fishery-card-title">{p.label}</h3>
                <div className="fishery-row-div">
                  <div className="fishery-card-area period-date-range-card">{p.start} - {p.end}</div>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </>
  );
}
