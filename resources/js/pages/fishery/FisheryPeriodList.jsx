import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import FisheryHeader from '../../components/FisheryHeader';
import FxButton from '../../components/Misc/FxButton';
import { Plus } from 'lucide-react';

export default function FisheryPeriodList() {
  const navigate = useNavigate();
  const [periods, setPeriods] = useState([]);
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

  function getExtremeDates(items) {
    if (!Array.isArray(items) || items.length === 0) {
      return { earliestSeedDate: null, latestEndDate: null };
    }

    let earliestSeedDate = null;
    let latestEndDate = null;

    for (const item of items) {
      if (item.seed_date) {
        const dateOnly = item.seed_date.split("T")[0];
        if (!earliestSeedDate || dateOnly < earliestSeedDate) {
          earliestSeedDate = dateOnly;
        }
      }

      if (item.end_date) {
        const dateOnly = item.end_date.split("T")[0];
        if (!latestEndDate || dateOnly > latestEndDate) {
          latestEndDate = dateOnly;
        }
      }
    }
    return { earliestSeedDate, latestEndDate };
  }

  const ItemCard = ({period}) => {
    const poolCycles = period?.pool_cycles;
    const timeRange = getExtremeDates(poolCycles);

    return (
      <div className="fishery-card" onClick={() => navigate(`/fishery/period/${period.id}`)}>
        <h3 className="fishery-card-title">{period.label}</h3>
        {/* <div className="fishery-row-div">
          <div className="fishery-card-area period-date-range-card">{timeRange.earliestSeedDate} - {timeRange?.latestEndDate}</div>
        </div> */}
      </div>
    )
  }

  return (
    <>
      <FisheryHeader />
      <div className="fishery-page">
        <div className="fishery-header">
          <h1>Laporan Periode Kolam</h1>
        </div>

        <div className="fishery-header-button">
          <FxButton
            label=""
            icon={<Plus size={18}/>}
            action={() => navigate('/fishery/period/add')}
            big={true}
          />
        </div>

        <div className="mb-2">
          <p>Laporan beberapa kolam dalam satu periode akan ditampilkan disini.</p>
        </div>

        {loading ? (
          <p className="fishery-empty">Loading...</p>
        ) : periods.length === 0 ? (
          <p className="fishery-empty">Belum ada daftar periode. Silahkan tambah data periode baru.</p>
        ) : (
          <div className="fishery-grid">
            {periods.map(p => (
              <ItemCard period={p} key={p.id}/>
            ))}
          </div>
        )}
      </div>
    </>
  );
}
