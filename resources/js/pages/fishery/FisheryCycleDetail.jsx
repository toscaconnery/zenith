import { useState, useEffect, useCallback } from 'react';
import { useParams } from 'react-router-dom';
import FisheryHeader from '../../components/FisheryHeader';
import FisheryCycleInfoTab from '../../components/FisheryComp/Cycle/FisheryCycleInfoTab';
import FisheryCycleExpenseTab from '../../components/FisheryComp/Cycle/FisheryCycleExpenseTab';
import FisheryCycleHarvestTab from '../../components/FisheryComp/Cycle/FisheryCycleHarvestTab';
import FisheryCycleReportTab from '../../components/FisheryComp/Cycle/FisheryCycleReportTab';

export default function FisheryCycleDetail() {
  const { id } = useParams();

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
    document.title = 'Detail Siklus Budidaya';
  }, [])

  const updateTabData = useCallback((tab, data) => {
    setTabData(prev => ({
      ...prev,
      [tab]: data,
    }));
  }, []);

  const handleInfoDataLoaded = useCallback((data) => {
    updateTabData('info', data);
  }, [updateTabData]);

  const handleExpensesDataLoaded = useCallback((data) => {
    updateTabData('expenses', data)
  }, [updateTabData])

  // const handleHarvestDataLoaded = useCallback((data) => {
  //   updateTabData('harvest', data)
  // }, [updateTabData])

  const handleHarvestsDataLoaded = useCallback((data) => {
    updateTabData('harvests', data)
  }, [updateTabData])

  const handleHarvestItemsDataLoaded = useCallback((data) => {
    updateTabData('harvestItems', data)
  }, [updateTabData])

  // const handleReportDataLoaded = useCallback((data) => {
  //   updateTabData('report', data)
  // }, [updateTabData])

  const handleFeedUpdated = useCallback((updatedExpense, feedDefinitions) => {
    setTabData((prev) => {
      const currentFeed = prev.info.feed ?? [];

      const selectedFeed = feedDefinitions.find(
        (f) => Number(f.id) === Number(updatedExpense.feed_id)
      );

      if (!selectedFeed) return prev;

      const existingIndex = currentFeed.findIndex(
        (item) => Number(item.expense_id ?? item.id) === Number(updatedExpense.id)
      );

      const updatedFeedItem = {
        ...updatedExpense,
        volume: Number(updatedExpense.volume),
        feed: selectedFeed,
      };

      const updatedFeed =
        existingIndex >= 0
          ? currentFeed.map((item, index) =>
              index === existingIndex ? updatedFeedItem : item
            )
          : [...currentFeed, updatedFeedItem];

      const feedWeight = updatedFeed.reduce(
        (sum, item) =>
          sum + Number(item.volume) * Number(item.feed?.weight ?? 0),
        0
      );

      return {
        ...prev,
        info: {
          ...prev.info,
          feed: updatedFeed,
          feedWeight,
        },
      };
    });
  }, []);

  return (
    <>
      <FisheryHeader backTo="/fishery/cycle"/>
      <div className="fishery-page">
        <div className="fishery-header mb-20">
          <h2 className="underline">{tabData.info.cycle?.label}</h2>
        </div>

        {
          tabData.info.cycle?.end_date && (
            <>
              <div className="cycle-completed-info">Siklus budidaya ini telah diselesaikan.</div>
            </>
          )
        }

        <div className="fishery-tabs">
          <button
            className={`fishery-tab ${activeTab === 'info' ? 'fishery-tab--active' : ''}`}
            onClick={() => setActiveTab('info')}
          >
            Info
          </button>
          <button
            className={`fishery-tab ${activeTab === 'biaya' ? 'fishery-tab--active' : ''}`}
            onClick={() => setActiveTab('biaya')}
          >
            Biaya Operasional
          </button>
          <button
            className={`fishery-tab ${activeTab === 'panen' ? 'fishery-tab--active' : ''}`}
            onClick={() => setActiveTab('panen')}
          >
            Panen
          </button>
          <button
            className={`fishery-tab ${activeTab === 'laporan' ? 'fishery-tab--active' : ''}`}
            onClick={() => setActiveTab('laporan')}
          >
            Laporan
          </button>
        </div>

        {activeTab === 'info' && (
          <>
            <FisheryCycleInfoTab
              cycleId={id}
              pool={tabData.info.pool}
              cycle={tabData.info.cycle}
              feed={tabData.info.feed}
              feedWeight={tabData.info.feedWeight}
              onDataLoaded={handleInfoDataLoaded}
            />
          </>
        )}

        {activeTab === 'biaya' && (
          <>
            <FisheryCycleExpenseTab
              cycleId={id}
              expenses={tabData.expenses}
              onDataLoaded={handleExpensesDataLoaded}
              onFeedUpdated={handleFeedUpdated}
            />
          </>
        )}

        {activeTab === 'panen' && (
          <>
            <FisheryCycleHarvestTab
              cycleId={id}
              harvests={tabData.harvests}
              harvestItems={tabData.harvestItems}
              onHarvestsLoaded={handleHarvestsDataLoaded}
              onHarvestItemsLoaded={handleHarvestItemsDataLoaded}
            />
          </>
        )}

        {activeTab === 'laporan' && (
          <>
            <FisheryCycleReportTab
              cycleId={id}
              pool={tabData.info.pool}
              cycle={tabData.info.cycle}
              onDataLoaded={handleInfoDataLoaded}
            />
          </>
        )}

      </div>
    </>
  );
}