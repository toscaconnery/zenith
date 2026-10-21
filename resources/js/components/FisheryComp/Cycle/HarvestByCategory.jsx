import { useState, useEffect } from 'react';
import { formatCurrency, formatNumber } from '../../../utils/formatter';
import HarvestPriceModal from './HarvestPriceModal';
import HarvestScaleModal from './HarvestScaleModal';
import HarvestItemModal from './HarvestItemModal';
import { Weight, Coins } from 'lucide-react';
import FxButton from '../../Misc/FxButton';
import Plus from '../../../../svg/Plus';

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

export default function HarvestByCategory({
  cycleId,
  harvest,
  onHarvestPriceUpdate,
  onHarvestScaleUpdate,
  onHarvestItemsUpdate,
}) {

  const [itemModal, setItemModal] = useState({
    open: false,
    harvest: null,
    harvestItem: null,
  });

  const [priceModal, setPriceModal] = useState({
    open: false,
    price: null,
  });

  const [scaleModal, setScaleModal] = useState({
    open: false,
    scale: null,
  })

  const isMobile = useIsMobile();

  const harvestItems = harvest?.harvest_items || [];

  function openItemModal({harvest, harvestItem}) {
    setItemModal({ open: true, harvest: harvest, harvestItem: harvestItem });
  }

  function closeItemModal() {
    setItemModal({ open: false, harvest: null, harvestItem: null})
  }

  function openPriceModal({price}) {
    setPriceModal({
      open: true,
      price: price
    })
  }

  function openScaleModal({scale}) {
    setScaleModal({
      open: true,
      scale: scale
    })
  }

  function closePriceModal() {
    setPriceModal({ open: false, price: null })
  }

  function closeScaleModal() {
    setScaleModal({ open: false, scale: null })
  }

  function updateHarvestPrice(updatedHarvestPrice) {
    const newHarvestData = {
      ...harvest,
      ...updatedHarvestPrice
    }
    onHarvestPriceUpdate(newHarvestData);
  }

  function updateHarvestScale(updatedHarvestScale) {
    const newHarvestData = {
      ...harvest,
      ...updatedHarvestScale
    }
    onHarvestScaleUpdate(newHarvestData)
  }

  function upsertHarvestItem(updatedHarvest) {
    const current = harvestItems || [];
    const exists = current.some((h) => h.id === updatedHarvest.id);
    let newHarvestItemList = [];
    if (exists) {
      newHarvestItemList = current.map((h) => (h.id === updatedHarvest.id ? updatedHarvest : h))
    } else {
      newHarvestItemList = [
        ...current,
        updatedHarvest
      ]
    }
    onHarvestItemsUpdate(newHarvestItemList, harvest.id)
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

  function totalHarvestKg(h, harvest) {
    const total = h.scale_count * harvest.scale + Number(h.extra_kg)
    return total;
  }

  function sortByDate(items) {
    return [...items].sort(
      (a, b) => new Date(a.harvest_date) - new Date(b.harvest_date)
    );
  }
  const title = harvest.label;
  const price = harvest.price;
  const scale = harvest.scale;

  const totalTimbang = harvestItems.reduce((sum, h) => sum + Number(h.scale_count), 0);
  const totalExtraKg = harvestItems.reduce((sum, h) => sum + Number(h.extra_kg), 0);
  const totalAllKg = harvestItems.reduce((sum, h) => sum + totalHarvestKg(h, harvest), 0);

  return (
    <>
      <div className="fishery-detail-section fishery-detail-harvest-section">
        <div className="fishery-section-header-title">
          <h2 className="fishery-detail-section-title">{title}</h2>
        </div>
        <div className="fishery-section-header">
          <div>
            <div className="fishery-harvest-conf-btn-container">
              <div className="fishery-harvest-price-label">Harga</div>
              <FxButton
                label={formatCurrency(harvest.price)}
                action={() => openPriceModal({ price: price})}
                icon={<Coins size={13} strokeWidth={2.4} />}
              />
            </div>
            <div className="fishery-harvest-conf-btn-container ml-5">       
              <FxButton
                label={`${harvest.scale} KG`}
                action={() => openScaleModal({scale: scale})}
                icon={<Weight size={13} strokeWidth={3} />}
              />
            </div>
          </div>
          <FxButton
            label={"Pembeli"} 
            action={() => openItemModal({harvest: harvest, harvestItem: null})}
            icon={<Plus size={16}/>}
          />
        </div>
        <div className="fishery-info-card">
          {harvestItems.length === 0 ? (
            <div className="fishery-detail-row">
              <span className="fishery-detail-label">Belum ada panen tercatat.</span>
            </div>
          ) : (
            <div className="fishery-table-wrap">
              {isMobile ? (
                <table className="fishery-table fishery-table-harvest-mobile">
                  <thead>
                    <tr>
                      <th>Pembeli / Tgl</th>
                      <th className="text-right">Tmbng</th>
                      <th className="text-right">KG</th>
                      <th className="text-right">Total</th>
                    </tr>
                  </thead>
                  <tbody>
                    {sortByDate(harvestItems).map((h) => (
                      <tr key={h.id} onClick={() => openItemModal({harvest: harvest, harvestItem: h})} style={{ cursor: 'pointer' }}>
                        <td>
                          <div className="fishery-table-cell-name">{h.name}</div>
                          <div className="fishery-table-cell-date">{formatHarvestDay(h.harvest_date)}</div>
                        </td>
                        <td className="text-right">
                          <div className="flex gap-1 justify-end">
                            <div className="font-bold">{h.scale_count}</div>
                            <div className="font-medium">T</div>
                          </div>
                        </td>
                        <td className="text-right">
                          <div className="flex gap-1 justify-end">
                            <div className="font-bold">{h.extra_kg}</div>
                            <div className="font-medium">Kg</div>
                          </div>
                        </td>
                        <td className="text-right">
                          <div className="flex gap-1 justify-end">
                            <div className="font-bold text-emerald-700">{totalHarvestKg(h, harvest)}</div>
                            <div className="font-medium text-emerald-700">Kg</div>
                          </div>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                  <tfoot>
                    <tr>
                      <td className="text-right fishery-table-grand-label">Total</td>
                      <td className="text-right fishery-table-grand-total">
                        <div className="flex gap-1 justify-end">
                          <div className="font-bold">{formatNumber(totalTimbang)}</div>
                          <div className="font-medium">T</div>
                        </div>
                      </td>
                      <td className="text-right fishery-table-grand-total">
                        <div className="flex gap-1 justify-end">
                          <div className="font-bold">{formatNumber(totalExtraKg)}</div>
                          <div className="font-medium">Kg</div>
                        </div>
                      </td>
                      <td className="text-right fishery-table-grand-total">
                        <div className="flex gap-1 justify-end">
                          <div className="font-bold">{`${formatNumber(totalAllKg)}`}</div>
                          <div className="font-medium">Kg</div>
                        </div>
                      </td>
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
                    {sortByDate(harvestItems).map((h) => (
                      <tr key={h.id} onClick={() => openItemModal({harvest: harvest, harvestItem: h})} style={{ cursor: 'pointer' }}>
                        <td>{formatHarvestDay(h.harvest_date)}</td>
                        <td>{h.name}</td>
                        <td className="text-right">{h.scale_count} Timbang</td>
                        <td className="text-right">{h.extra_kg} KG</td>
                        <td className="text-right fishery-table-total">{totalHarvestKg(h, harvest)} KG</td>
                      </tr>
                    ))}
                  </tbody>
                  <tfoot>
                    <tr>
                      <td colSpan="2" className="text-right fishery-table-grand-label">Total</td>
                      <td className="text-right fishery-table-grand-total">
                        {formatNumber(totalTimbang)} Timbang
                      </td>
                      <td className="text-right fishery-table-grand-total">
                        {formatNumber(totalExtraKg)} KG
                      </td>
                      <td className="text-right fishery-table-grand-total underline">
                        {formatNumber(totalAllKg)} KG
                      </td>
                    </tr>
                  </tfoot>
                </table>
              )}
            </div>
          )}
        </div>
      </div>

      <HarvestPriceModal
        open={priceModal.open}
        price={priceModal.price}
        harvest={harvest}
        cycleId={cycleId}
        onClose={closePriceModal}
        onSaved={updateHarvestPrice}
      />

      <HarvestScaleModal
        open={scaleModal.open}
        scale={scaleModal.scale}
        harvest={harvest}
        cycleId={cycleId}
        onClose={closeScaleModal}
        onSaved={updateHarvestScale}
      />
      

      <HarvestItemModal
        open={itemModal.open}
        harvest={itemModal.harvest}
        harvestItem={itemModal.harvestItem}
        cycleId={cycleId}
        onClose={closeItemModal}
        onSaved={upsertHarvestItem}
      />
    </>
  );
}
