import { useState, useEffect } from 'react';
import { toast } from 'sonner';

const getDefaultForm = () => ({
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

  useEffect(() => {
    if (!open) return;

    if (price) {
      setForm({
        price: price
      });
    } else {
      setForm(getDefaultForm());
    }

    setError('');
  }, [open, price]);

  async function handleSubmit(e) {
    e.preventDefault();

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
          }),
        }
      );

      const json = await res.json();

      if (!json.success) {
        setError(json.message || 'Gagal menyimpan harga panen.');
        toast.error(json.message || 'Gagal menyimpan harga panen.');
        return;
      }

      const numberPrice = Number(form.price);
      const updatedHarvest = {
        adult_price: category === 'besar' ? numberPrice : harvest.adult_price,
        smoked_price: category === 'salai' ? numberPrice : harvest.smoked_price,
        transfer_price: category === 'langsir' ? numberPrice : harvest.transfer_price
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