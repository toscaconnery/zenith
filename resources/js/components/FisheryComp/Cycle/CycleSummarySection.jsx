import { useState, useEffect } from 'react';
import SpinnerLoader from '../../Misc/SpinnerLoader';

export default function CycleSummarySection({ cycleId }) {
  const [summary, setSummary] = useState(null);

  useEffect(() => {
    let cancelled = false;

    const loadData = async () => {
      try {
        const res = await fetch(`/api/v1/fishery/report/general/${cycleId}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        });
        const json = await res.json();

        if (cancelled) return;

        const expenses = json.data.expenses;
        const sumByCategory = (category) => expenses
          .filter((expense) => expense.category === category)
          .reduce((total, item) => total + parseFloat(item.amount), 0);

        const harvests = json.data.harvests.map((harvest) => ({
          ...harvest,
          total_harvest_weight: harvest.harvest_items.reduce(
            (sum, item) => sum + ((item.scale_count * harvest.scale) + item.extra_kg), 0
          ),
        }));

        setSummary({
          seedExpense: sumByCategory('bibit'),
          generalExpense: sumByCategory('umum'),
          feedExpense: sumByCategory('pakan'),
          harvests,
        });
      } catch (error) {
        console.error(error);
      }
    };

    loadData();

    return () => {
      cancelled = true;
    };
  }, [cycleId]);

  if (!summary) {
    return <SpinnerLoader text={"Loading"} />;
  }

  const { seedExpense, generalExpense, feedExpense, harvests } = summary;
  const totalExpense = seedExpense + generalExpense + feedExpense;
  const totalHarvestSale = harvests.reduce(
    (total, harvest) => total + (harvest.total_harvest_weight * harvest.price), 0
  );
  const profit = totalHarvestSale - totalExpense;

  const rupiah = (value) => `Rp ${Number(value).toLocaleString('id-ID')}`;

  return (
    <>
      <div className="fishery-detail-section">
        <h2 className="fishery-detail-section-title">Biaya</h2>
        <div className="fishery-info-card">
          <div className="fishery-detail-row">
            <span className="fishery-detail-label">Bibit</span>
            <span className="fishery-detail-value">{rupiah(seedExpense)}</span>
          </div>
          <div className="fishery-detail-row">
            <span className="fishery-detail-label">Umum</span>
            <span className="fishery-detail-value">{rupiah(generalExpense)}</span>
          </div>
          <div className="fishery-detail-row">
            <span className="fishery-detail-label">Pakan</span>
            <span className="fishery-detail-value">{rupiah(feedExpense)}</span>
          </div>
        </div>
      </div>

      <div className="fishery-detail-section">
        <h2 className="fishery-detail-section-title">Panen</h2>
        <div className="fishery-info-card">
          {
            harvests.length === 0 ? (
              <p className="fishery-empty">Belum ada panen.</p>
            ) : (
              harvests.map((harvest) => (
                <div className="fishery-detail-row" key={harvest.id}>
                  <span className="fishery-detail-label">{harvest.label}</span>
                  <span className="fishery-detail-value">
                    <div>{Number(harvest.total_harvest_weight).toLocaleString('id-ID')} KG</div>
                    <div className="expense-unit font-sm">
                      RP. {Number(harvest.total_harvest_weight * harvest.price).toLocaleString('id-ID')}
                    </div>
                  </span>
                </div>
              ))
            )
          }
        </div>
      </div>

      <div className="fishery-detail-section">
        <h2 className="fishery-detail-section-title">Perhitungan Laba Rugi</h2>
        <div className="fishery-info-card">
          <div className="fishery-detail-row">
            <span className="fishery-detail-label">Penjualan</span>
            <span className="fishery-detail-value sell-green-text">{rupiah(totalHarvestSale)}</span>
          </div>
          <div className="fishery-detail-row">
            <span className="fishery-detail-label">Modal</span>
            <span className="fishery-detail-value expense-red-text">{rupiah(totalExpense)}</span>
          </div>
          <div className="fishery-detail-row">
            <span className="fishery-detail-label">Keuntungan</span>
            {
              profit > 0 ? (
                <span className="fishery-detail-value profit-green-text underline">{rupiah(profit)}</span>
              ) : (
                <span className="fishery-detail-value loss-red-text underline">{rupiah(profit)}</span>
              )
            }
          </div>
        </div>
      </div>
    </>
  );
}
