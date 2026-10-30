import { useState, useEffect } from 'react';
import { convertTimbangToKg } from '../../../utils/converter';
import SingleExcelReportDownloadBtn from '../Report/SingleExcelReportDownloadBtn';
import SpinnerLoader from '../../Misc/SpinnerLoader';

export default function FisheryCycleReportTab({cycleId, cycle, pool, onDataLoaded}) {
  const [loading, setLoading] = useState(!(cycle && pool));

  const [expenseLoading, setExpenseLoading] = useState(true);
  const [seedExpense, setSeedExpense] = useState(0);
  const [generalExpense, setGeneralExpense] = useState(0);
  const [feedExpense, setFeedExpense] = useState(0);

  const [harvestLoading, setHarvestLoading] = useState(true);
  const [harvests, setHarvests] = useState([]);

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

  useEffect(() => {
    try {
      const loadData = async () => {
        const reportFetch = await fetch(`/api/v1/fishery/report/general/${cycleId}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        });
        const reportJson = await reportFetch.json();
        const reportData = reportJson.data;
        calculateExpense(reportData.expenses);
        const harvestsData = reportData.harvests;
        const processedHarvestsData = harvestsData.map((harvest) => {
          return {
            ...harvest,
            total_harvest_weight: harvest.harvest_items.reduce((sum, item) => sum + ((item.scale_count * harvest.scale) + item.extra_kg), 0)
          }
        })
        setHarvests(processedHarvestsData);
        setHarvestLoading(false);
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

  const totalExpense = seedExpense + generalExpense + feedExpense;
  const totalHarvestSale = harvests.reduce((total, harvest) => total + (harvest.total_harvest_weight * harvest.price), 0);
  const profit = totalHarvestSale - totalExpense;

  const HarvestRow = ({harvest}) => {
    const scale = harvest.scale;
    const totalHarvestWeight = harvest.harvest_items.reduce((sum, item) => sum + ((item.scale_count * scale) + item.extra_kg), 0);
    const totalHarvestPrice = totalHarvestWeight * harvest.price;
    return (
      <div className="fishery-detail-row">
        <span className="fishery-detail-label">{harvest.label}</span>
        <span className="fishery-detail-value">
          <div>{Number(totalHarvestWeight).toLocaleString('id-ID')} KG</div>
          <div className="expense-unit font-sm">{harvest ? `RP. ${Number(totalHarvestPrice).toLocaleString('id-ID')}` : ''}</div>
        </span>
      </div>
    )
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
                  <SingleExcelReportDownloadBtn cycleId={cycleId} cycle={cycle} type={'expense'} label={'Biaya'}/>
                  <SingleExcelReportDownloadBtn cycleId={cycleId} cycle={cycle} type={'harvest'} label={'Panen'}/> 
                  <SingleExcelReportDownloadBtn cycleId={cycleId} cycle={cycle} type={'recap'} label={'Rekap'}/> 
                  <SingleExcelReportDownloadBtn cycleId={cycleId} cycle={cycle} type={'summary'} label={'Ringkasan'}/> 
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
                {
                  harvestLoading ? (
                    <>
                      <SpinnerLoader text={"Loading"}/>
                    </>
                  ) : (
                    <>
                      {
                        harvests.map((h) => (
                          <HarvestRow key={h.id} harvest={h}/>
                        ))
                      }
                    </>
                  )
                }                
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