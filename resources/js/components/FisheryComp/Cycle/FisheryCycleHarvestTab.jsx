import { useState, useEffect } from 'react';
import { convertTimbangToKg } from '../../../utils/converter';
import HarvestItemModal from './HarvestItemModal';
import HarvestPriceModal from './HarvestPriceModal';
import HarvestWeightScaleModal from './HarvestWeightScaleModal';
import { Weight, Coins } from 'lucide-react';

const CATEGORY_LABELS = {
  besar: 'Panen Besar',
  salai: 'Panen Salai',
  langsir: 'Panen Langsir',
};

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

export default function FisheryCycleHarvestTab({
  cycleId,
  harvest,
  harvestItems,
  onHarvestLoaded,
  onHarvestItemsLoaded,
}) {
  // const [loading, setLoading] = useState(harvest === null);
  const [harvestLoading, setHarvestLoading] = useState(harvest === null);
  const [harvestItemLoading, setHarvestItemLoading] = useState(harvestItems === null);

  const [itemModal, setItemModal] = useState({
    category: null, // "besar" | "salai" | "langsir"
    harvest: null,  // still needed?
    harvestItem: null,
  });

  const [priceModal, setPriceModal] = useState({
    category: null, // "besar" | "salai" | "langsir"
    price: null,
  });

  const [weightModal, setWeightModal] = useState({
    category: null, // "besar" | "salai" | "langsir"
    weight: null,
  })

  const isMobile = useIsMobile();

  useEffect(() => {
    if (harvest !== null) return;

    const loadHarvest = async () => {
      try {
        const res = await fetch(`/api/v1/fishery/harvest/${cycleId}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        });
        const json = await res.json();
        onHarvestLoaded(json.data || []);
      } catch (err) {
        console.error(err);
      } finally {
        setHarvestLoading(false);
      }
    };

    loadHarvest();
  }, [harvest, cycleId, onHarvestLoaded]);

  useEffect(() => {
    if (harvest == null) return;
    if (!harvest?.pool_cycle_id) return;
    if (harvestItems !== null) return;

    const loadHarvestItems = async () => {
      try {
        const res = await fetch(`/api/v1/fishery/harvest-item/${cycleId}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        });
        const json = await res.json();
        onHarvestItemsLoaded(json.data || []);

      } catch (err) {
        console.error(err);
      } finally {
        setHarvestItemLoading(false);
      }
    }

    loadHarvestItems();
  }, [harvest, harvestItems, onHarvestItemsLoaded])

  const harvestItemList = harvestItems || [];

  const adultHarvests = harvestItemList.filter((h) => h.category === 'besar');
  const smokedHarvests = harvestItemList.filter((h) => h.category === 'salai');
  const transferHarvests = harvestItemList.filter((h) => h.category === 'langsir');

  function openModal({category, existing}) {
    setItemModal({ category: category, harvest: existing, harvestItem: existing });
  }

  function closeModal() {
    setItemModal({ category: null, harvest: null, harvestItem: null });
  }

  function openPriceModal({category, price}) {
    setPriceModal({
      category: category,
      price: price
    })
  }

  function openWeightModal({category, weight}) {
    setWeightModal({
      category: category,
      weight: weight
    })
  }

  function closePriceModal() {
    setPriceModal({ category: null, price: null })
  }

  function closeWeightModal() {
    setWeightModal({ category: null, weight: null })
  }

  function upsertHarvestItem(updatedHarvest) {
    const current = harvestItems || [];
    const exists = current.some((h) => h.id === updatedHarvest.id);

    if (exists) {
      onHarvestItemsLoaded(
        current.map((h) => (h.id === updatedHarvest.id ? updatedHarvest : h))
      );
    } else {
      onHarvestItemsLoaded([...current, updatedHarvest]);
    }
  }

  function updateHarvestPrice(updatedHarvestPrice) {
    const newHarvestData = {
      ...harvest,
      ...updatedHarvestPrice
    }
    onHarvestLoaded(newHarvestData);
  }

  function updateHarvestWeightScale(updatedHarvestWeightScale) {
    const newHarvestData = {
      ...harvest,
      ...updatedHarvestWeightScale
    }

    onHarvestLoaded(newHarvestData)
  }

  function formatHarvestDay(dateStr) {
    if (!dateStr) return '-';
    return new Intl.DateTimeFormat('id-ID', {
      weekday: 'short',
      day: '2-digit',
      month: '2-digit',
      year: '2-digit',
    }).format(new Date(dateStr));
  }

  function totalHarvestKg(h, category, harvest) {
    return convertTimbangToKg(Number(h.scale_count), category, harvest) + Number(h.extra_kg);
  }

  function sortByDate(items) {
    return [...items].sort(
      (a, b) => new Date(a.harvest_date) - new Date(b.harvest_date)
    );
  }

  

  function getCategoryPrice(category) {
    if (harvest !== null) {
      if (category == 'besar') {
        return harvest.adult_price;
      }
      if (category == 'salai') {
        return harvest.smoked_price;
      }
      if (category == 'langsir') {
        return harvest.transfer_price;
      }
    }
    return '';
  }

  function getCategoryWeightScale(category) {
    if (harvest !== null) {
      if (category == 'besar') {
        return harvest.adult_scale;
      }
      if (category == 'salai') {
        return harvest.smoked_scale;
      }
      if (category == 'langsir') {
        return harvest.transfer_scale;
      }
    }
    return '';
  }

  function renderCategorySection(category, items) {
    const title = CATEGORY_LABELS[category];
    const price = getCategoryPrice(category);
    const weight = getCategoryWeightScale(category);

    const totalTimbang = items.reduce((sum, h) => sum + Number(h.scale_count), 0);
    const totalExtraKg = items.reduce((sum, h) => sum + Number(h.extra_kg), 0);
    const totalAllKg = items.reduce((sum, h) => sum + totalHarvestKg(h, category, harvest), 0);

    return (
      <div className="fishery-detail-section fishery-detail-harvest-section">
        <div className="fishery-section-header-title">
          <h2 className="fishery-detail-section-title">{title}</h2>
        </div>
        <div className="fishery-section-header">
          <div>
            <div className="fishery-harvest-conf-btn-container">
              <div className="fishery-harvest-price-label">Harga</div>
              <div className="fishery-harvest-conf-btn" onClick={() => openPriceModal({category: category, price: price})}>
                <div className="mobile-only"><Coins size={13} strokeWidth={2.4} /></div>
                RP.{price}
              </div>
            </div>
            <div className="fishery-harvest-conf-btn-container ml-5">
              
              <div className="fishery-harvest-conf-btn fishery-harvest-weight-btn" onClick={() => openWeightModal({category: category, weight: weight})}>
                <div className="mobile-only"><Weight size={13} strokeWidth={3} /></div>
                {weight} KG
              </div>
            </div>
          </div>
          <button className="fishery-add-btn" onClick={() => openModal({category: category, existing: null})}>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round">
              <line x1="12" y1="5" x2="12" y2="19" />
              <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            Pembeli
          </button>
        </div>
        <div className="fishery-info-card">
          {items.length === 0 ? (
            <div className="fishery-detail-row">
              <span className="fishery-detail-label">Belum ada panen tercatat.</span>
            </div>
          ) : (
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
                    {sortByDate(items).map((h) => (
                      <tr key={h.id} onClick={() => openModal({category: category, existing: h})} style={{ cursor: 'pointer' }}>
                        <td>
                          <div className="fishery-table-cell-name">{h.name}</div>
                          <div className="fishery-table-cell-date">{formatHarvestDay(h.harvest_date)}</div>
                        </td>
                        <td className="text-right">
                          <div className="table-inner-cell-number-container">
                            <div className="text-bold">{h.scale_count}</div> 
                            <div className="ml-3">Timbang</div>
                          </div>
                          <div className="table-inner-cell-number-container">
                            <div className="text-bold">{h.extra_kg}</div> 
                            <div className="ml-3">KG</div>
                          </div>
                        </td>
                        <td className="text-right fishery-table-total">{totalHarvestKg(h, category, harvest)} KG</td>
                      </tr>
                    ))}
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
                            <div className="text-bold">{totalTimbang}</div> 
                            <div className="ml-3">Timbang</div>
                          </div>
                          <div className="table-inner-cell-number-container">
                            <div className="text-bold">{totalExtraKg}</div> 
                            <div className="ml-3">KG</div>
                          </div>
                        </td>
                      <td className="text-right fishery-table-grand-total underline">{totalAllKg} KG</td>
                    </tr>
                  </tfoot>
                </table>
              ) : (
                <table className="fishery-table">
                  <thead>
                    <tr>
                      <th>Hari/Tgl</th>
                      <th>Pembeli</th>
                      <th className="text-right">Jml timbang</th>
                      <th className="text-right">Jml KG</th>
                      <th className="text-right">Total KG</th>
                    </tr>
                  </thead>
                  <tbody>
                    {sortByDate(items).map((h) => (
                      <tr key={h.id} onClick={() => openModal({category: category, existing: h})} style={{ cursor: 'pointer' }}>
                        <td>{formatHarvestDay(h.harvest_date)}</td>
                        <td>{h.name}</td>
                        <td className="text-right">{h.scale_count} Timbang</td>
                        <td className="text-right">{h.extra_kg} KG</td>
                        <td className="text-right fishery-table-total">{totalHarvestKg(h, category, harvest)} KG</td>
                      </tr>
                    ))}
                  </tbody>
                  <tfoot>
                    <tr>
                      <td colSpan="2" className="text-right fishery-table-grand-label">Total</td>
                      <td className="text-right fishery-table-grand-total">
                        {totalTimbang} Timbang
                      </td>
                      <td className="text-right fishery-table-grand-total">
                        {totalExtraKg} KG
                      </td>
                      <td className="text-right fishery-table-grand-total underline">
                        {totalAllKg} KG
                      </td>
                    </tr>
                  </tfoot>
                </table>
              )}
            </div>
          )}
        </div>
      </div>
    );
  }

  return (
    <>
      {harvestLoading ? (
        <div className="fishery-detail-section">
          <div className="fishery-info-card">
            <p className="fishery-empty">Loading harvest data...</p>
          </div>
        </div>
      ) : (
        <>
          <>
            {harvest?.pool_cycle_id ? (
              <>
                {
                  harvestItemLoading ? (
                    <p>Loading Harvest Item...</p>
                  ) : (
                    <>
                      {renderCategorySection('besar', adultHarvests)}
                      {renderCategorySection('salai', smokedHarvests)}
                      {renderCategorySection('langsir', transferHarvests)}
                    </>
                  )
                }
              </>
            ) : (
              <>
                <div>HARVEST NOT EXISTS</div>
              </>
            )}
          </>
        </>
      )}

      <HarvestItemModal
        open={itemModal.category !== null}
        // harvest={itemModal.harvest}
        harvestItem={itemModal.harvestItem}
        harvestId={harvest?.id}
        cycleId={cycleId}
        onClose={closeModal}
        onSaved={upsertHarvestItem}
        category={itemModal.category}
      />

      <HarvestPriceModal
        open={priceModal.category !== null}
        price={priceModal.price}
        harvest={harvest}
        cycleId={cycleId}
        onClose={closePriceModal}
        onSaved={updateHarvestPrice}
        category={priceModal.category}
      />

      <HarvestWeightScaleModal
        open={weightModal.category !== null}
        weight={weightModal.weight}
        harvest={harvest}
        cycleId={cycleId}
        onClose={closeWeightModal}
        onSaved={updateHarvestWeightScale}
        category={weightModal.category}
      />

    </>
  );
}
