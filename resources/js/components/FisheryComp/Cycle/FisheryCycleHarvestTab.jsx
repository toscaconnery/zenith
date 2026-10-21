import { useState, useEffect } from 'react';
import SpinnerLoader from '../../Misc/SpinnerLoader';
import HarvestByCategory from './HarvestByCategory';
import NewHarvestModal from './NewHarvestModal';
import FxButton from '../../Misc/FxButton';
import Plus from '../../../../svg/Plus';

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
    console.log('-- final received', updatedHarvestItems)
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
                  <>
                    <div>THIS CYCLE HAS NO HARVEST</div>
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
