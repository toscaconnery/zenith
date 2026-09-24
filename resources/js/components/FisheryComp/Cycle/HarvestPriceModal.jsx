import { useState, useEffect } from 'react';
import { toast } from 'sonner';

const getDefaultForm = () => ({
  // harvest_date: new Date().toISOString().split('T')[0],
  // name: '',
  // scale_count: 0,
  // extra_kg: 0,
  price: 0
});

export default function HarvestPriceModal({
  open,
  price,
  harvest,
  cycleId,
  onClose,
  onSaved,
  category,
}) {
  const [form, setForm] = useState(getDefaultForm());
  const [error, setError] = useState('');
  // const isEdit = !!harvest;
  // const editId = harvest ? harvest.id : null;
  console.log(category)
  console.log('--- harvest : ', harvest)

  useEffect(() => {
    if (!open) return;

    if (price) {
      setForm({
        // harvest_date: new Date(harvest.harvest_date)
        //   .toISOString()
        //   .split('T')[0],
        // name: harvest.name,
        // scale_count: Number(harvest.scale_count),
        // extra_kg: Number(harvest.extra_kg),
        price: price
      });
    } else {
      setForm(getDefaultForm());
    }

    setError('');
  }, [open, price]);

  async function handleSubmit(e) {
    e.preventDefault();

    console.log(' A ', form.price)
    // console.log(' D ', form.scale_count)
    // console.log(' C ', form.extra_kg)
    // console.log(' D ', form.harvest_date)


    if (Number.isNaN(form.price)) 
    {
      setError('Kesalahan pada form.');
      return;
    }

    try {
      const res = await fetch('/api/v1/fishery/harvest-price',
        {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Authorization: `Bearer ${localStorage.getItem('token')}`,
          },
          body: JSON.stringify({
            harvest_id: harvest.id,
            category: category,
            price: form.price,
            pool_cycle_id: cycleId,
            // harvest_date: form.harvest_date,
            // name: form.name,
            // scale_count: form.scale_count,
            // extra_kg: form.extra_kg
          }),
        }
      );

      const json = await res.json();

      if (!json.success) {
        setError(json.message || 'Gagal menyimpan harga panen.');
        toast.error(json.message || 'Gagal menyimpan harga panen.');
        return;
      }

      // const updatedHarvest = {
      //   id: harvest ? harvest.id : json.data.harvestId,
      //   category: category,
      //   harvest_date: form.harvest_date,
      //   name: form.name,
      //   scale_count: Number(form.scale_count),
      //   extra_kg: Number(form.extra_kg),
      // }

      const updatedHarvest = {
        adult_price: category === 'besar' ? form.price : harvest.adult_price,
        smoked_price: category === 'salai' ? form.price : harvest.smoked_price,
        transfer_price: category === 'langsir' ? form.price : harvest.transfer.price
      }


      onSaved(updatedHarvest);
      onClose();

      toast.success('Harga berhasil diperbarui');

    } catch (err) {
      console.error(err);
      setError('Terjadi kesalahan. Silakan coba lagi.');
      toast.error('Terjadi kesalahan. Silakan coba lagi.');
    }
  }

  if (!open) return null;

  return (
    <div className="fishery-modal-overlay" onClick={onClose}>
      <div className="fishery-modal" onClick={e => e.stopPropagation()}>
        <div className="fishery-modal-header">
          <h2>Update harga ikan {category}</h2>
          <button className="fishery-modal-close" onClick={onClose}>&times;</button>
        </div>
        <form className="fishery-form" onSubmit={handleSubmit}>
          {error && <p className="fishery-error">{error}</p>}

          <div className="fishery-form-row">
            <div className="fishery-form-group">
              <label htmlFor="harvest-units">Harga ikan / kg</label>
              <input
                className="plain-number"
                id="harvest-units"
                type="number"
                min="0"
                value={form.price}
                onChange={e => {
                  const cleanValue = e.target.value.replace(/^0+(?=\d)/, '');
                  setForm({ ...form, price: cleanValue });
                }}
                required
              />
            </div>
          </div>

          <div className="fishery-form-actions">
            <button type="button" className="fishery-btn-secondary" onClick={onClose}>
              Batal
            </button>
            <button type="submit" className="fishery-add-btn">
              Simpan
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}