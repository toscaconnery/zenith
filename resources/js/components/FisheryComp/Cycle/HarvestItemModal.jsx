import { useState, useEffect } from 'react';
import { toast } from 'sonner';

const getDefaultForm = () => ({
  harvest_date: new Date().toISOString().split('T')[0],
  name: '',
  scale_count: 0,
  extra_kg: 0,
});

export default function HarvestItemModal({
  open,
  harvestItem,
  cycleId,
  harvestId,
  onClose,
  onSaved,
  category,
}) {
  const [form, setForm] = useState(getDefaultForm());
  const [error, setError] = useState('');
  const isEdit = !!harvestItem;
  const editId = harvestItem ? harvestItem.id : null;

  useEffect(() => {
    if (!open) return;

    if (harvestItem) {
      setForm({
        harvest_date: new Date(harvestItem.harvest_date)
          .toISOString()
          .split('T')[0],
        name: harvestItem.name,
        scale_count: Number(harvestItem.scale_count),
        extra_kg: Number(harvestItem.extra_kg),
      });
    } else {
      setForm(getDefaultForm());
    }

    setError('');
  }, [open, harvestItem]);

  async function handleSubmit(e) {
    e.preventDefault();

    console.log(' A ', form.name)
    console.log(' D ', form.scale_count)
    console.log(' C ', form.extra_kg)
    console.log(' D ', form.harvest_date)


    if (
      !form.name.trim() ||
      Number.isNaN(form.scale_count) ||
      Number.isNaN(form.extra_kg)) 
    {
      setError('Semua field harus diisi.');
      return;
    }

    try {
      if (harvestItem) {
        console.log('>> harvest : ', harvestItem.volume)
      }

      console.log('AAAAAA', {
        harvest_id: harvestId,
        category: category,
        pool_cycle_id: cycleId,
        harvest_date: form.harvest_date,
        name: form.name,
        scale_count: form.scale_count,
        extra_kg: form.extra_kg
      })

      const res = await fetch(
        isEdit
          ? '/api/v1/fishery/harvest-item/edit'
          : '/api/v1/fishery/harvest-item/add',
        {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Authorization: `Bearer ${localStorage.getItem('token')}`,
          },
          body: JSON.stringify({
            harvest_id: harvestId,
            category: category,
            pool_cycle_id: cycleId,
            harvest_date: form.harvest_date,
            name: form.name,
            scale_count: form.scale_count,
            extra_kg: form.extra_kg
          }),
        }
      );

      const json = await res.json();

      console.log('DATA AFTER ITEM CREATION:', json)

      if (!json.success) {
        setError(json.message || 'Gagal menyimpan data panen.');
        toast.error(json.message || 'Gagal menyimpan data panen.');
        return;
      }

      const updatedHarvestItem = {
        id: harvestItem ? harvestItem.id : json.data.harvestItemId,
        pool_cycle_id: parseInt(cycleId),
        harvest_id: harvestId,
        category: category,
        harvest_date: form.harvest_date,
        name: form.name,
        scale_count: Number(form.scale_count),
        extra_kg: Number(form.extra_kg),
      }

      onSaved(updatedHarvestItem);
      onClose();

      toast.success(
        isEdit
          ? 'Data panen berhasil diperbarui.'
          : 'Data panen berhasil ditambahkan.'
      );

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
          <h2>{editId ? 'Edit Pembeli' : 'Tambah Pembeli'}</h2>
          <button className="fishery-modal-close" onClick={onClose}>&times;</button>
        </div>
        <form className="fishery-form" onSubmit={handleSubmit}>
          {error && <p className="fishery-error">{error}</p>}

          <div className="fishery-form-group">
            <label htmlFor="harvest-date">Hari/Tgl</label>
            <input
              id="harvest-date"
              type="date"
              value={form.harvest_date}
              onChange={e => setForm({ ...form, harvest_date: e.target.value })}
              required
            />
          </div>

          <div className="fishery-form-group">
            <label htmlFor="harvest-name">Pembeli</label>
            <input
              id="harvest-name"
              type="text"
              value={form.name}
              onChange={e => setForm({ ...form, name: e.target.value })}
              placeholder="mis. Daniel"
              required
            />
          </div>

          <div className="fishery-form-row">
            <div className="fishery-form-group">
              <label htmlFor="harvest-units">Jumlah timbang</label>
              <input
                id="harvest-units"
                type="number"
                min="0"
                value={form.scale_count}
                onChange={e => {
                  const cleanValue = e.target.value.replace(/^0+(?=\d)/, '');
                  setForm({ ...form, scale_count: cleanValue });
                }}
                placeholder="mis. 6"
                required
              />
            </div>
            <div className="fishery-form-group">
              <label htmlFor="harvest-kg">Jumlah KG</label>
              <input
                id="harvest-kg"
                type="number"
                min="0"
                value={form.extra_kg}
                onChange={e => {
                  const cleanValue = e.target.value.replace(/^0+(?=\d)/, '');
                  setForm({ ...form, extra_kg: cleanValue });
                }}
                placeholder="mis. 15"
                required
              />
            </div>
          </div>

          <div className="fishery-form-actions">
            <button type="button" className="fishery-btn-secondary" onClick={onClose}>
              Batal
            </button>
            <button type="submit" className="fishery-add-btn">
              {editId ? 'Perbarui' : 'Simpan'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}