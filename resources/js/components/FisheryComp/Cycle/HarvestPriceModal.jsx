import { useState, useEffect } from 'react';
import { toast } from 'sonner';

const getDefaultForm = () => ({
  price: ''
});

export default function HarvestPriceModal({
  open,
  price,
  harvest,
  cycleId,
  onClose,
  onSaved,
}) {
  const [form, setForm] = useState(getDefaultForm());
  const [error, setError] = useState('');

  useEffect(() => {
    if (!open) return;

    setForm({
      price: !price || Number(price) === 0 ? '' : price
    });

    setError('');
  }, [open, price]);

  async function handleSubmit(e) {
    e.preventDefault();

    if (
      form.price === '' ||
      !Number.isFinite(Number(form.price)) ||
      Number(form.price) < 0
    ) {
      setError('Masukkan harga ikan yang valid.');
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
        price: numberPrice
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
          <h2>Update harga panen ikan</h2>
          <button className="fishery-modal-close" onClick={onClose}>&times;</button>
        </div>
        <h3 className="mb-2 font-bold">{harvest.label}</h3>
        <form className="fishery-form" onSubmit={handleSubmit}>
          {error && <p className="fishery-error">{error}</p>}

          <div className="fishery-form-row">
            <div className="fishery-form-group">
              <label htmlFor="harvest-units">Harga ikan per kg</label>
              <input
                className="plain-number"
                id="harvest-units"
                type="number"
                min="0"
                value={form.price}
                onChange={e => {
                  const value = e.target.value;
                  setForm({
                    ...form,
                    price: value === '' ? '' : value.replace(/^0+(?=\d)/, '')
                  });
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