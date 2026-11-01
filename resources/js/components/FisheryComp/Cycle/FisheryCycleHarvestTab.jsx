import { useState, useEffect } from 'react';
import SpinnerLoader from '../../Misc/SpinnerLoader';
import HarvestByCategory from './HarvestByCategory';
import NewHarvestModal from './NewHarvestModal';
import FxButton from '../../Misc/FxButton';
import EmptyState from '../../Misc/EmptyState';
import Plus from '../../../../svg/Plus';
import LandingNet from '../../../../svg/LandingNet';
import ConnectionDown from '../../../../svg/ConnectionDown';

export default function FisheryCycleHarvestTab({
  cycleId,
  harvests,
  harvestItems,
  onHarvestsLoaded,
  onHarvestItemsLoaded,
}) {
  const [harvestsLoading, setHarvestsLoading] = useState(harvests === null);

  const [newHarvestModal, setNewHarvestModal] = useState({
    open: false
  })

  useEffect(() => {
    if (harvests !== null) return;

    const loadHarvests = async () => {
      try {
        const res = await fetch(`/api/v1/fishery/harvest/${cycleId}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        });
        const json = await res.json();
        onHarvestsLoaded(json.data || []);
      } catch (err) {
        console.error(err);
      } finally {
        setHarvestsLoading(false);
      }
    };

    loadHarvests();
  }, [harvests, cycleId, onHarvestsLoaded]);


  function openNewHarvestModal() {
    setNewHarvestModal({open:true});
  }

  function closeNewHarvestModal() {
    setNewHarvestModal({open:false});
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

  function updateHarvestsData(newData) {
    const newHarvestsData = [
      ...harvests,
      newData
    ]
    onHarvestsLoaded(newHarvestsData)
  }

  function updateHarvestPrice(updatedHarvestPrice) {
    const newHarvestData = harvests.map(item =>
      item.id === updatedHarvestPrice.id
        ? { ...item, price: updatedHarvestPrice.price }
        : item
    );
    onHarvestsLoaded(newHarvestData);
  }

  function updateHarvestScale(updatedHarvestScale) {
    const newHarvestData = harvests.map(item =>
      item.id === updatedHarvestScale.id
        ? { ...item, scale: updatedHarvestScale.scale }
        : item
    );
    onHarvestsLoaded(newHarvestData);
  }

  function updateHarvestItems(updatedHarvestItems, harvestId) {
    const newHarvestsData = harvests.map(h =>
      h.id === harvestId
        ? { ...h, harvest_items: updatedHarvestItems }
        : h
    )
    onHarvestsLoaded(newHarvestsData);
  }

  return (
    <>
      {harvestsLoading ? (
        <SpinnerLoader text={'Loading harvest data...'}/>
      ) : (
        <>

          <div className="fishery-section-header">
            <div></div>
            <div>
              <FxButton
                label={"Panen"}
                action={openNewHarvestModal}
                icon={<Plus size={16}/>}
              />
            </div>
          </div>

          {harvests != null ? (
            <>
              {
                harvests?.length ? (
                  <>      
                    {
                      harvests?.map((h) => {
                        // render new category section here
                        return (
                          <HarvestByCategory
                            key={`harvest-by-category-${h.id}`}
                            cycleId={cycleId}
                            harvest={h}
                            onHarvestPriceUpdate={updateHarvestPrice}
                            onHarvestScaleUpdate={updateHarvestScale}
                            onHarvestItemsUpdate={updateHarvestItems}
                          />
                        )
                      })
                    }
                  </>
                ) : (
                  <div className="fishery-info-card">
                    <EmptyState
                      illustration={<LandingNet size={116} />}
                      title={'Belum ada panen tercatat.'}
                      description={'Tekan tombol Panen untuk mencatat panen pertama pada siklus ini.'}
                    />
                  </div>
                )
              }
            </>
          ) : (
            <div className="fishery-info-card">
              <EmptyState
                illustration={<ConnectionDown size={112} />}
                title={'Gagal memuat data panen.'}
                description={'Periksa koneksi internet Anda, lalu muat ulang halaman ini.'}
              />
            </div>
          )}

        </>
      )}

      <NewHarvestModal 
        open={newHarvestModal.open}
        cycleId={cycleId}
        onClose={closeNewHarvestModal}
        onSaved={updateHarvestsData}
      />

    </>
  );
}
