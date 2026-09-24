import { useState, useEffect } from 'react';
import { formatDateIDN } from '../../../utils/formatter';
import { FileChartColumn } from 'lucide-react';

export default function FisheryCycleReportTab({cycleId, cycle, pool, onDataLoaded}) {

  const [loading, setLoading] = useState(!(cycle && pool));

  useEffect(() => {
    // If we already have the data, no need to fetch again
    if (cycle && pool) {
      setLoading(false);
      return;
    }

    const loadData = async () => {
      try {
        // Fetch cycle data
        const cycleRes = await fetch(`/api/v1/fishery/cycle/${cycleId}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        });
        const cycleJson = await cycleRes.json();
        const fetchedCycle = cycleJson.data;

        // Fetch pool data using the cycle's pool_id
        const poolRes = await fetch(`/api/v1/fishery/pool/${fetchedCycle.pool_id}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        });
        const poolJson = await poolRes.json();
        const fetchedPool = poolJson.data;
        console.log('🚀🚀🚀🚀', fetchedPool)

        // Pass both up to the parent so it can cache them
        onDataLoaded({
          cycle: fetchedCycle,
          pool: fetchedPool,
        });
      } catch (error) {
        console.error(error);
      } finally {
        setLoading(false);
      }
    };

    loadData();
  }, [cycle, pool, cycleId, onDataLoaded]);

  if (loading) {
    return <p className="fishery-empty">Loading...</p>;
  }

  const downloadKeuntunganReport = async () => {
    try {
      console.log('trying to download report')
      const response = await fetch(`/api/v1/fishery/report/profit/${cycleId}`, {
        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
      });
      
      if (!response.ok) throw new Error('Failed to download');

      // Convert response to blob
      const blob = await response.blob();
      
      // Create a temporary link element
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `Profit_${cycle.label}.xlsx`; // Or set based on headers
      
      // Append to body, click, and remove
      document.body.appendChild(a);
      a.click();
      a.remove();
      
      // Clean up the object URL
      window.URL.revokeObjectURL(url);
    } catch (error) {
      console.error('Download error:', error);
    }
  }

  const downloadBiayaReport = async () => {
    try {
      console.log('trying to download report')
      const response = await fetch(`/api/v1/fishery/report/expense/${cycleId}`, {
        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
      });
      
      if (!response.ok) throw new Error('Failed to download');

      // Convert response to blob
      const blob = await response.blob();
      
      // Create a temporary link element
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `Biaya_${cycle.label}.xlsx`; // Or set based on headers
      
      // Append to body, click, and remove
      document.body.appendChild(a);
      a.click();
      a.remove();
      
      // Clean up the object URL
      window.URL.revokeObjectURL(url);
    } catch (error) {
      console.error('Download error:', error);
    }
  }

  const downloadPanenReport = async () => {
    try {
      console.log('trying to download report')
      const response = await fetch(`/api/v1/fishery/report/harvest/${cycleId}`, {
        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
      });
      
      if (!response.ok) throw new Error('Failed to download');

      // Convert response to blob
      const blob = await response.blob();
      
      // Create a temporary link element
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `Panen_${cycle.label}.xlsx`; // Or set based on headers
      
      // Append to body, click, and remove
      document.body.appendChild(a);
      a.click();
      a.remove();
      
      // Clean up the object URL
      window.URL.revokeObjectURL(url);
    } catch (error) {
      console.error('Download error:', error);
    }
  }

  return (
    <>
      {
        cycle ? (
          <>
            <div className="fishery-detail-section">
              <div className="fishery-section-header">
                <div></div>
                <div>
                  <button className="fishery-add-btn mr-10" onClick={() => downloadBiayaReport()}>
                    <FileChartColumn size={15}/>
                    Biaya
                  </button>
                  <button className="fishery-add-btn mr-10" onClick={() => downloadPanenReport()}>
                    <FileChartColumn size={15}/>
                    Panen
                  </button>
                  <button className="fishery-add-btn mr-10" onClick={() => downloadKeuntunganReport()}>
                    <FileChartColumn size={15}/>
                    Keuntungan
                  </button>
                </div>
              </div>
              <h2 className="fishery-detail-section-title">Biaya</h2>
              <div className="fishery-info-card">
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Bibit</span>
                  <span className="fishery-detail-value">Rp {Number(cycle.seed_price).toLocaleString('id-ID')}</span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Umum</span>
                  <span className="fishery-detail-value">Rp {Number(cycle.seed_price).toLocaleString('id-ID')}</span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Pakan</span>
                  <span className="fishery-detail-value">Rp {Number(cycle.seed_price).toLocaleString('id-ID')}</span>
                </div>
              </div>
            </div>

            <div className="fishery-detail-section">
              <h2 className="fishery-detail-section-title">Panen</h2>
              <div className="fishery-info-card">
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Besar</span>
                  <span className="fishery-detail-value">1.300 kg</span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Salai</span>
                  <span className="fishery-detail-value">1.300 kg</span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Langsir</span>
                  <span className="fishery-detail-value">1.300 kg</span>
                </div>
              </div>
            </div>

            <div className="fishery-detail-section">
              <h2 className="fishery-detail-section-title">Keuntungan</h2>
              <div className="fishery-info-card">
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Penjualan</span>
                  <span className="fishery-detail-value">Rp {Number(cycle.seed_price).toLocaleString('id-ID')}</span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Modal</span>
                  <span className="fishery-detail-value">Rp {Number(cycle.seed_price).toLocaleString('id-ID')}</span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Keuntungan</span>
                  <span className="fishery-detail-value">Rp {Number(cycle.seed_price).toLocaleString('id-ID')}</span>
                </div>
              </div>
            </div>
          </> 
        ) : (
          <></>
        )
      }
    </>
  );
}