import { useState, useEffect, useCallback } from 'react';
import { useParams } from 'react-router-dom';
import FisheryHeader from '../../components/FisheryHeader';
import { formatCurrency } from '../../utils/formatter';
// import FisheryCycleInfoTab from '../../components/FisheryComp/Cycle/FisheryCycleInfoTab';
// import FisheryCycleExpenseTab from '../../components/FisheryComp/Cycle/FisheryCycleExpenseTab';
// import FisheryCycleHarvestTab from '../../components/FisheryComp/Cycle/FisheryCycleHarvestTab';
// import FisheryCycleReportTab from '../../components/FisheryComp/Cycle/FisheryCycleReportTab';
import SingleExcelReportDownloadBtn from '../../components/FisheryComp/Report/SingleExcelReportDownloadBtn';

function useIsMobile() {
  const [isMobile, setIsMobile] = useState(() =>
    typeof window !== 'undefined' && window.matchMedia('(max-width: 640px)').matches
  );

  useEffect(() => {
    if (typeof window === 'undefined') return;
    const mq = window.matchMedia('(max-width: 640px)');
    const onChange = (e) => setIsMobile(e.matches);
    mq.addEventListener('change', onChange);
    return () => mq.removeEventListener('change', onChange);
  }, []);

  return isMobile;
}

export default function FisheryPeriodDetail() {
  const { id } = useParams();

  const [activeTab, setActiveTab] = useState('info');
  const [loading, setLoading] = useState(true);
  const [period, setPeriod] = useState(null);

  const [poolCycle, setPoolCycle] = useState([]);

  useEffect(() => {
    document.title = 'Detail Periode';
  }, [])

  useEffect(() => {
    const loadData = async () => {
      try {
        // fetch periodData
        const periodRes = await fetch(`/api/v1/fishery/period/${id}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        })
        const periodJson = await periodRes.json();
        const fetchedPeriod = periodJson.data;
        console.log('---- fetched period', fetchedPeriod);
        setPeriod(fetchedPeriod);

        console.log('🔥', fetchedPeriod?.pool_cycles)
        setPoolCycle(fetchedPeriod?.pool_cycles)
        // Fetch cycle data
        // const cycleRes = await fetch(`/api/v1/fishery/cycle/${cycleId}`, {
        //   headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        // });
        // const cycleJson = await cycleRes.json();
        // const fetchedCycle = cycleJson.data;

        // const feedRes = await fetch(`/api/v1/fishery/cycle/feeds-used/${cycleId}`, {
        //   headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        // })
        // const feedJson = await feedRes.json();

        // const totalFeedWeight = feedJson.data.reduce((sumWeight, item) => sumWeight + (item.volume * item.feed.weight), 0);

        // Pass both up to the parent so it can cache them
        // onDataLoaded({
        //   cycle: fetchedCycle,
        //   pool: fetchedCycle.pool,
        //   feed: feedJson.data,
        //   feedWeight: totalFeedWeight,
        // });
      } catch (error) {
        console.error(error);
      } finally {
        setLoading(false);
      }
    };

    loadData();
  }, [id]);

  const isMobile = useIsMobile();

  const countFeedTotalWeight = (exp) => {
    const feedExpense = exp.filter(e => (e.category === 'pakan'));
    console.log('--- filtered feed expense', feedExpense);
    const feedWeight = feedExpense.reduce((sum, p) => sum + (Number(p.feed.weight) * Number(p.volume)), 0);
    console.log('🟩', feedWeight)
    return feedWeight;
  }

  const countExpense = (exp) => {
    const expense = exp.reduce((sum, p) => sum + (Number(p.amount)), 0);
    console.log('expense total ', expense)
    return expense;
  }

  const ItemRowDesktop = ({item}) => {

    const feed = countFeedTotalWeight(item.expenses);
    const expense = countExpense(item.expenses);
    return (<>
      <tr onClick={() => {}} style={{ cursor: 'pointer' }}>
        <td>{item.label}</td>
        <td className="text-right">{feed} KG</td>
        <td className="text-right">{formatCurrency(expense)}</td>
        <td className="text-right">ABC</td>
        <td className="text-right">ABC</td>
        <td className="text-right">ABC</td>
        <td className="text-right fishery-table-total">ABC</td>
      </tr>
    </>)
  }

  return (
    <>
      <FisheryHeader backTo="/fishery/cycle"/>
      <div className="fishery-page-wide">
        <div className="fishery-header">
          <h2 className="underline">{period?.label}</h2>
          
        </div>
        <div className="fishery-header mb-20">
          <h3>PERIODE PEMELIHARAAN BULAN NOVEMBER 2025 S.D JUNI 2026</h3>
        </div>

        <div className="fishery-detail-section">
          <div className="fishery-section-header">
            <div></div>
            <div>
              <SingleExcelReportDownloadBtn cycleId={1} cycle={null} type={'expense'} label={'Biaya'}/>
              <SingleExcelReportDownloadBtn cycleId={1} cycle={null} type={'harvest'} label={'Panen'}/>
              <SingleExcelReportDownloadBtn cycleId={1} cycle={null} type={'profit'} label={'Keuntungan Cek'}/>  
            </div>
          </div>
          <h2 className="fishery-detail-section-title">Info Siklus</h2>
          
          <div className="fishery-info-card">
            <div className="fishery-table-wrap">
              {isMobile ? (
                <table className="fishery-table fishery-table-harvest-mobile">
                  <thead>
                    <tr>
                      <th>Pembeli / Tanggal</th>
                      <th className="text-right">Timbang / KG</th>
                      <th className="text-right">Total KG</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr key={'x'} onClick={() => {}} style={{ cursor: 'pointer' }}>
                      <td>
                        <div className="fishery-table-cell-name">DEF</div>
                        <div className="fishery-table-cell-date">DEF</div>
                      </td>
                      <td className="text-right">
                        <div className="table-inner-cell-number-container">
                          <div className="text-bold">DEF</div> 
                          <div className="ml-3">Timbang</div>
                        </div>
                        <div className="table-inner-cell-number-container">
                          <div className="text-bold">DEF</div> 
                          <div className="ml-3">KG</div>
                        </div>
                      </td>
                      <td className="text-right fishery-table-total">DEF</td>
                    </tr>
                  </tbody>
                  <tfoot>
                    <tr>
                      <td className="text-right fishery-table-grand-label">Total</td>
                      {/* <td className="text-right fishery-table-grand-total">
                        <div>{totalTimbang} Timbang</div>
                        <div className="fishery-table-grand-sub">{totalExtraKg} KG</div>
                      </td> */}
                      <td className="text-right">
                          <div className="table-inner-cell-number-container">
                            <div className="text-bold">DEF</div> 
                            <div className="ml-3">Timbang</div>
                          </div>
                          <div className="table-inner-cell-number-container">
                            <div className="text-bold">DEF</div> 
                            <div className="ml-3">KG</div>
                          </div>
                        </td>
                      <td className="text-right fishery-table-grand-total underline">DEF KG</td>
                    </tr>
                  </tfoot>
                </table>
              ) : (
                <table className="fishery-table">
                  <thead>
                    <tr>
                      <th>Kolam</th>
                      <th className="text-right">Jumlah Pakan (KG)</th>
                      <th className="text-right">JUMLAH BIAYA (RP)</th>
                      <th className="text-right">JUMLAH PANEN (KG)</th>
                      <th className="text-right">NILAI PANEN (RP)</th>
                      <th className="text-right">KEUNTUNGAN (RP)</th>
                      <th className="text-right">FCR (%)</th>
                    </tr>
                  </thead>
                  <tbody>
                    {
                      poolCycle.map((item) => (
                        <ItemRowDesktop item={item} key={item.id}/>
                      ))
                    }
                  </tbody>
                  <tfoot>
                    <tr>
                      <td colSpan="2" className="text-right fishery-table-grand-label">Total</td>
                      <td className="text-right fishery-table-grand-total">
                        ABC Timbang
                      </td>
                      <td className="text-right fishery-table-grand-total">
                        ABC KG
                      </td>
                      <td className="text-right fishery-table-grand-total underline">
                        ABC KG
                      </td>
                    </tr>
                  </tfoot>
                </table>
              )}
            </div>
          </div>

          {/* <div className="fishery-info-card">
            <div className="fishery-detail-row">
              <span className="fishery-detail-label">Tanggal Masuk Bibit</span>
              <span className="fishery-detail-value">12 Juni 2001</span>
            </div>
            <div className="fishery-detail-row">
              <span className="fishery-detail-label">Jumlah Bibit</span>
              <span className="fishery-detail-value">12000 ekor</span>
            </div>
            <div className="fishery-detail-row">
              <span className="fishery-detail-label">Biaya Bibit</span>
              <span className="fishery-detail-value">Rp 122222222</span>
            </div>
          </div> */}

        </div>

        {/* <div className="fishery-detail-section">
          <h2 className="fishery-detail-section-title">Pakan</h2>
          <div className="fishery-info-card">
            <div className="fishery-detail-row">
              <span className="fishery-detail-label">Pakan tenggelam</span>
              <span className="fishery-detail-value">{10000 || '0'} Kg</span>
            </div>
            <div className="fishery-detail-row">
              <span className="fishery-detail-label">Pakan apung</span>
              <span className="fishery-detail-value">{10000 || '0'} Kg</span>
            </div>
          </div>
        </div> */}

 

        {/* {activeTab === 'info' && (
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
        )} */}

        {/* {activeTab === 'biaya' && (
          <>
            <FisheryCycleExpenseTab
              cycleId={id}
              expenses={tabData.expenses}
              onDataLoaded={handleExpensesDataLoaded}
            />
          </>
        )} */}

        {/* {activeTab === 'panen' && (
          <>
            <FisheryCycleHarvestTab
              cycleId={id}
              harvest={tabData.harvest}
              harvestItems={tabData.harvestItems}
              onHarvestLoaded={handleHarvestDataLoaded}
              onHarvestItemsLoaded={handleHarvestItemsDataLoaded}
            />
          </>
        )} */}

        {/* {activeTab === 'laporan' && (
          <>
            <FisheryCycleReportTab
              cycleId={id}
              pool={tabData.info.pool}
              cycle={tabData.info.cycle}
              onDataLoaded={handleInfoDataLoaded}
            />
          </>
        )} */}

      </div>
    </>
  );
}