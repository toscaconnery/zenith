import { useState, useEffect } from 'react';
import { FileChartColumn } from 'lucide-react';
import DownloadExpenseReportButton from '../Report/DownloadExpenseReportButton';

export default function FisheryCycleReportTab({cycleId, cycle, pool, onDataLoaded}) {
  const ADULT_SCALE_WEIGHT = 45;
  const SMOKED_SCALE_WEIGHT = 50;
  const TRANSFER_SCALE_WEIGHT = 45;

  const [loading, setLoading] = useState(!(cycle && pool));

  const [expenseLoading, setExpenseLoading] = useState(true);
  const [seedExpense, setSeedExpense] = useState(0);
  const [generalExpense, setGeneralExpense] = useState(0);
  const [feedExpense, setFeedExpense] = useState(0);

  const [harvestLoading, setHarvestLoading] = useState(true);
  const [adultHarvest, setAdultHarvest] = useState(0);
  const [smokedHarvest, setSmokedHarvest] = useState(0);
  const [transferHarvest, setTransferHarvest] = useState(0);

  const [harvest, setHarvest] = useState(null);

  const calculateExpense = (expenses) => {
    const seed = expenses.filter(e => (e.category === 'bibit'));
    const totalSeed = seed.reduce((sum, item) => sum + parseFloat(item.amount), 0);

    const general = expenses.filter(e => (e.category === 'umum'));
    const totalGeneral = general.reduce((sum, item) => sum + parseFloat(item.amount), 0);

    const feed = expenses.filter(e => (e.category === 'pakan'));
    const totalFeed = feed.reduce((sum, item) => sum + parseFloat(item.amount), 0);

    setSeedExpense(totalSeed);
    setGeneralExpense(totalGeneral);
    setFeedExpense(totalFeed);
    setExpenseLoading(false);
  }

  const calculateHarvest = (harvest) => {
    const adult = harvest.filter(h => (h.category === 'besar'));
    const adultScaleCount = adult.reduce((sum, item) => sum + parseFloat(item.scale_count), 0);
    const adultExtraKg = adult.reduce((sum, item) => sum + parseFloat(item.extra_kg), 0);
    const adultTotal = (adultScaleCount * ADULT_SCALE_WEIGHT) + adultExtraKg;
    
    const smoked = harvest.filter(h => (h.category === 'salai'));
    const smokedScaleCount = smoked.reduce((sum, item) => sum + parseFloat(item.scale_count), 0);
    const smokedExtraKg = smoked.reduce((sum, item) => sum + parseFloat(item.extra_kg), 0);
    const smokedTotal = (smokedScaleCount * SMOKED_SCALE_WEIGHT) + smokedExtraKg;

    const transfer = harvest.filter(h => (h.category === 'langsir'));
    const transferScaleCount = transfer.reduce((sum, item) => sum + parseFloat(item.scale_count), 0);
    const transferExtraKg = transfer.reduce((sum, item) => sum + parseFloat(item.extra_kg), 0);
    const transferTotal = (transferScaleCount * TRANSFER_SCALE_WEIGHT) + transferExtraKg;
    
    setAdultHarvest(adultTotal);
    setSmokedHarvest(smokedTotal);
    setTransferHarvest(transferTotal);

    setHarvestLoading(false);
  }


  useEffect(() => {
    try {
      const loadData = async () => {
        const reportFetch = await fetch(`/api/v1/fishery/report/general/${cycleId}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        });
        const reportJson = await reportFetch.json();
        const reportData = reportJson.data;
        calculateExpense(reportData.expenses);
        calculateHarvest(reportData.harvestItems);
        setHarvest(reportData.harvest);
      }
      loadData();
    } catch (error) {
      console.error(error);
    } finally {
      setLoading(false);
    }
  }, [])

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

  const totalExpense = seedExpense + generalExpense + feedExpense;
  const totalHarvestSale = (adultHarvest * harvest?.adult_price) + (smokedHarvest * harvest?.smoked_price) + (transferHarvest * harvest?.transfer_price);
  const profit = totalHarvestSale - totalExpense;

  return (
    <>
      {
        cycle ? (
          <>
            <div className="fishery-detail-section">
              <div className="fishery-section-header">
                <div></div>
                <div>
                  <DownloadExpenseReportButton cycleId={cycleId} cycle={cycle}/> 
                  {/* <button className="fishery-add-btn mr-10" onClick={() => downloadBiayaReport()}>
                    <FileChartColumn size={15}/>
                    Biaya
                  </button> */}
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
                  <span className="fishery-detail-value">
                    {
                      expenseLoading ? (
                        <div className="spinner-loader"></div>
                      ) : (
                        <>Rp {Number(seedExpense).toLocaleString('id-ID')}</>
                      )
                    }
                  </span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Umum</span>
                  <span className="fishery-detail-value">
                    {
                      expenseLoading ? (
                        <div className="spinner-loader"></div>
                      ) : (
                        <>Rp {Number(generalExpense).toLocaleString('id-ID')}</>
                      )
                    }
                  </span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Pakan</span>
                  <span className="fishery-detail-value">
                    {
                      expenseLoading ? (
                        <div className="spinner-loader"></div>
                      ) : (
                        <>Rp {Number(feedExpense).toLocaleString('id-ID')}</>
                      )
                    }
                  </span>
                </div>
              </div>
            </div>

            <div className="fishery-detail-section">
              <h2 className="fishery-detail-section-title">Panen</h2>
              <div className="fishery-info-card">
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Besar</span>
                  <span className="fishery-detail-value">
                    {
                      harvestLoading ? (
                        <div className="spinner-loader"></div>
                      ) : (
                        <>
                          <div>{Number(adultHarvest).toLocaleString('id-ID')} KG</div>
                          <div className="expense-unit font-sm">{harvest ? `RP. ${Number(harvest.adult_price).toLocaleString('id-ID')} / KG` : ''}</div>
                        </>
                      )
                    }
                  </span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Salai</span>
                  <span className="fishery-detail-value">
                    {
                      harvestLoading ? (
                        <div className="spinner-loader"></div>
                      ) : (
                        <>
                          <div>{Number(smokedHarvest).toLocaleString('id-ID')} KG</div>
                          <div className="expense-unit font-sm">{harvest ? `RP. ${Number(harvest.smoked_price).toLocaleString('id-ID')} / KG` : ''}</div>
                        </>
                      )
                    }
                  </span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Langsir</span>
                  <span className="fishery-detail-value">
                    {
                      harvestLoading ? (
                        <div className="spinner-loader"></div>
                      ) : (
                        <>
                          <div>{Number(transferHarvest).toLocaleString('id-ID')} KG</div>
                          <div className="expense-unit font-sm">{harvest ? `RP. ${Number(harvest.transfer_price).toLocaleString('id-ID')} / KG` : ''}</div>
                        </>
                      )
                    }
                  </span>
                </div>
                
              </div>
            </div>

            <div className="fishery-detail-section">
              <h2 className="fishery-detail-section-title">Perhitungan Laba Rugi</h2>
              <div className="fishery-info-card">
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Penjualan</span>
                  <span className="fishery-detail-value sell-green-text">Rp {Number(totalHarvestSale).toLocaleString('id-ID')}</span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Modal</span>
                  <span className="fishery-detail-value expense-red-text">Rp {Number(totalExpense).toLocaleString('id-ID')}</span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Keuntungan</span>
                  {
                    profit > 0 ? (
                      <span className="fishery-detail-value profit-green-text underline">Rp {Number(profit).toLocaleString('id-ID')}</span>
                    ) : (
                      <span className="fishery-detail-value loss-red-text underline">Rp {Number(profit).toLocaleString('id-ID')}</span>
                    )
                  }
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