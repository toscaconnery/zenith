import { useState, useEffect } from 'react';
import { formatDateIDN, formatNumber } from '../../../utils/formatter';
import SingleExcelReportDownloadBtn from '../Report/SingleExcelReportDownloadBtn';
import EndCycleBtn from './EndCycleBtn';
import { getCycleDuration } from '../../../utils/time';

export default function FisheryCycleInfoTab({cycleId, cycle, pool, onDataLoaded, feed, feedWeight}) {

  const [loading, setLoading] = useState(!(cycle && pool));
  // const [totalFeed, setTotalFeed] = useState(feedWeight);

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

        const feedRes = await fetch(`/api/v1/fishery/cycle/feeds-used/${cycleId}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        })
        const feedJson = await feedRes.json();

        const totalFeedWeight = feedJson.data.reduce((sumWeight, item) => sumWeight + (item.volume * item.feed.weight), 0);

        // Pass both up to the parent so it can cache them
        onDataLoaded({
          cycle: fetchedCycle,
          pool: fetchedCycle.pool,
          feed: feedJson.data,
          feedWeight: totalFeedWeight,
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

  function formatFeedWeight (totalWeight) {
    let total = totalWeight
    let unit = 'KG'

    if (totalWeight >= 10000) {
      total = totalWeight / 1000
      unit = 'Ton'
    }
    
    return {
      total,
      unit
    }
  }

  function countFeedType(feedData, type) {
    const sum = feedData
                  .filter((item) => (item?.feed?.type === type))
                  .reduce((sumWeight, item) => sumWeight + (item.volume * item.feed.weight), 0);
    return sum;
  }

  const displayedFeedWeight = formatFeedWeight(feedWeight);
  const sinkingFeedWeight = countFeedType(feed, 'sink');
  const floatingFeedWeight = countFeedType(feed, 'float');
  const cycleDuration = getCycleDuration(cycle);

  return (
    <>
      {
        cycle ? (
          <>
            <div className="fishery-stats-cycle">
              <div className="fishery-stat-card fishery-stat-cycle-card">
                <div className="stat-value">{displayedFeedWeight.total} {displayedFeedWeight.unit}</div>
                <div className="stat-label">Pakan</div>
              </div>
              <div className="fishery-stat-card fishery-stat-cycle-card">
                <div className="stat-value">{cycleDuration.months}</div>
                <div className="stat-label">Bulan</div>
              </div>
            </div>

            <div className="fishery-detail-section">
              <div className="fishery-section-header">
                <div></div>
                <div>
                  <SingleExcelReportDownloadBtn cycleId={cycleId} cycle={cycle} type={'expense'} label={'Biaya'}/>
                  <SingleExcelReportDownloadBtn cycleId={cycleId} cycle={cycle} type={'harvest'} label={'Panen'}/>
                  <SingleExcelReportDownloadBtn cycleId={cycleId} cycle={cycle} type={'profit'} label={'Keuntungan Cek'}/>  
                </div>
              </div>
              <h2 className="fishery-detail-section-title">Info Siklus</h2>
              <div className="fishery-info-card">
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Tanggal Masuk Bibit</span>
                  <span className="fishery-detail-value">{formatDateIDN(cycle.seed_date)}</span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Jumlah Bibit</span>
                  <span className="fishery-detail-value">{formatNumber(cycle.seed_count)} ekor</span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Biaya Bibit</span>
                  <span className="fishery-detail-value">Rp {Number(cycle.seed_price * cycle.seed_count).toLocaleString('id-ID')}</span>
                </div>
              </div>
            </div>

            <div className="fishery-detail-section">
              <h2 className="fishery-detail-section-title">Pakan</h2>
              <div className="fishery-info-card">
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Pakan tenggelam</span>
                  <span className="fishery-detail-value">{sinkingFeedWeight || '0'} Kg</span>
                </div>
                <div className="fishery-detail-row">
                  <span className="fishery-detail-label">Pakan apung</span>
                  <span className="fishery-detail-value">{floatingFeedWeight || '0'} Kg</span>
                </div>
              </div>
            </div>

            {
              cycle?.status === 'ongoing' &&
              <div className="fishery-detail-section">
                <div className="fishery-section-header">
                  <div></div>
                  <div>
                    <EndCycleBtn cycleId={cycleId} />
                  </div>
                </div>
              </div>
            }

          </> 
        ) : (
          <></>
        )
      }
    </>
  );
}