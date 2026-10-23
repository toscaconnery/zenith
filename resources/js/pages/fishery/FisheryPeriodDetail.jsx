import { useState, useEffect } from "react";
import { useParams } from "react-router-dom";
import FisheryHeader from "../../components/FisheryHeader";
import { formatCurrency, formatNumber } from "../../utils/formatter";
import SingleExcelReportDownloadBtn from "../../components/FisheryComp/Report/SingleExcelReportDownloadBtn";
import SpinnerLoader from "../../components/Misc/SpinnerLoader";

function useIsMobile() {
  const [isMobile, setIsMobile] = useState(
    () =>
      typeof window !== "undefined" &&
      window.matchMedia("(max-width: 640px)").matches,
  );

  useEffect(() => {
    if (typeof window === "undefined") return;

    const mq = window.matchMedia("(max-width: 640px)");
    const onChange = (e) => setIsMobile(e.matches);

    mq.addEventListener("change", onChange);

    return () => mq.removeEventListener("change", onChange);
  }, []);

  return isMobile;
}

export default function FisheryPeriodDetail() {
  const { id } = useParams();

  const [loading, setLoading] = useState(true);
  const [periodLabel, setPeriodLabel] = useState('');
  const [poolCycles, setPoolCycles] = useState([]);

  const isMobile = useIsMobile();

  useEffect(() => {
    document.title = "Detail Periode";
  }, []);

  useEffect(() => {
    const loadData = async () => {
      try {
        const periodRes = await fetch(`/api/v1/fishery/period/${id}`, {
          headers: {
            Authorization: `Bearer ${localStorage.getItem("token")}`,
          },
        });

        if (!periodRes.ok) {
          throw new Error(`Failed to fetch period: ${periodRes.status}`);
        }

        const periodJson = await periodRes.json();
        console.log('period json', periodJson)
        const fetchedPeriod = periodJson.data;

        setPeriodLabel(fetchedPeriod?.label);
        setPoolCycles(fetchedPeriod?.pool_cycles ?? []);
      } catch (error) {
        console.error(error);
      } finally {
        setLoading(false);
      }
    };

    loadData();
  }, [id]);

  // =========================================
  // Calculation functions
  // =========================================

  const countTotalFeedWeight = (expenses = []) => {
    return expenses
      .filter((e) => e.category === "pakan")
      .reduce((sum, expense) => {
        return (
          sum + Number(expense.feed?.weight ?? 0) * Number(expense.volume ?? 0)
        );
      }, 0);
  };

  const countTotalExpense = (expenses = []) => {
    return expenses.reduce((sum, expense) => {
      return sum + Number(expense.amount ?? 0);
    }, 0);
  };

  const countHarvests = (harvests) => {
    if (!harvests?.length) {
      return { weight: 0, value: 0 };
    }

    const count = harvests.reduce(
      (acc, harvest) => {
        const price = Number(harvest.price) || 0;
        const scale = Number(harvest.scale) || 0;

        const weight = harvest.harvest_items.reduce((sum, item) => {
          return sum + (
            (Number(item.scale_count) || 0) * scale +
            (Number(item.extra_kg) || 0)
          );
        }, 0);

        const totalPrice = weight * price;

        return {
          weight: acc.weight + weight,
          value: acc.value + totalPrice,
        };
      },
      { weight: 0, value: 0 }
    );

    return count;
  };

  // =========================================
  // Calculate pool statistics ONCE
  // =========================================

  const poolCycleStats = poolCycles.map((item) => {
    const feedWeight = countTotalFeedWeight(item.expenses);
    const expense = countTotalExpense(item.expenses);

    const harvestsData = countHarvests(item.harvests);
    const harvestWeight = harvestsData.weight;
    const harvestValue = harvestsData.value;

    const profit = harvestValue - expense;

    const fcr = feedWeight > 0 ? (harvestWeight / feedWeight) * 100 : 0;

    return {
      id: item.id,
      label: item.label,
      feedWeight,
      expense,
      harvestWeight: harvestsData.weight,
      harvestValue: harvestsData.value,
      profit,
      fcr,
    };
  });

  // =========================================
  // Calculate period grand totals
  // =========================================

  const totals = poolCycleStats.reduce(
    (sum, item) => ({
      total_jumlah_pakan: sum.total_jumlah_pakan + item.feedWeight,

      total_jumlah_biaya: sum.total_jumlah_biaya + item.expense,

      total_jumlah_panen: sum.total_jumlah_panen + item.harvestWeight,

      total_nilai_panen: sum.total_nilai_panen + item.harvestValue,

      total_keuntungan: sum.total_keuntungan + item.profit,
    }),
    {
      total_jumlah_pakan: 0,
      total_jumlah_biaya: 0,
      total_jumlah_panen: 0,
      total_nilai_panen: 0,
      total_keuntungan: 0,
    },
  );

  const totalFcr = totals.total_jumlah_pakan > 0 ? (totals.total_jumlah_panen / totals.total_jumlah_pakan) * 100 : 0;

  


  // =========================================
  // Render
  // =========================================

  return (
    <>
      <FisheryHeader backTo="/fishery/cycle" />

      <div className="fishery-page-wide">
        <div className="fishery-header mb-3">
          <h2 className="underline">{periodLabel}</h2>
        </div>

        <div className="fishery-detail-section">
          <div className="fishery-section-header">
            <div></div>

            <div>
              <SingleExcelReportDownloadBtn
                cycleId={1}
                cycle={null}
                type="expense"
                label="Biaya"
              />

              <SingleExcelReportDownloadBtn
                cycleId={1}
                cycle={null}
                type="harvest"
                label="Panen"
              />

              <SingleExcelReportDownloadBtn
                cycleId={1}
                cycle={null}
                type="profit"
                label="Keuntungan Cek"
              />
            </div>
          </div>

          <div className="fishery-info-card mobile-no-border">
            <div className="fishery-table-wrap">
              
              {loading ? (
                <>
                  <SpinnerLoader text={"Loading..."}/>
                </>
              ) : (
                <>

                  {isMobile ? (
                    <div className="space-y-3">
                      {poolCycleStats.map((pool) => (
                        <div
                          key={pool.id}
                          className="rounded-lg border border-gray-200 bg-white p-3 shadow-sm"
                        >
                          <h3 className="mb-3 border-b border-gray-200 pb-2 font-semibold text-gray-900">
                            {pool.label}
                          </h3>

                          <div className="space-y-2 text-sm">
                            <div className="flex items-start justify-between gap-3">
                              <span className="shrink-0 text-gray-600">Pakan</span>
                              <span className="text-right font-medium">
                                {formatNumber(pool.feedWeight)} KG
                              </span>
                            </div>

                            <div className="flex items-start justify-between gap-3">
                              <span className="shrink-0 text-gray-600">Panen</span>
                              <span className="text-right font-medium">
                                {formatNumber(pool.harvestWeight)} KG
                              </span>
                            </div>

                            <div className="flex items-start justify-between gap-3">
                              <span className="shrink-0 text-gray-600">Biaya</span>
                              <span className="text-right font-medium">
                                {formatCurrency(pool.expense)}
                              </span>
                            </div>

                            

                            <div className="flex items-start justify-between gap-3">
                              <span className="shrink-0 text-gray-600">
                                Nilai Panen
                              </span>
                              <span className="text-right font-medium">
                                {formatCurrency(pool.harvestValue)}
                              </span>
                            </div>

                            <div className="flex items-start justify-between gap-3">
                              <span className="shrink-0 text-gray-600">
                                FCR
                              </span>
                              <span className="text-right font-medium">
                                {pool.fcr.toFixed(2)}%
                              </span>
                            </div>

                            <div className="flex items-start justify-between gap-3 border-t border-gray-100 pt-2">
                              <span className="shrink-0 font-semibold text-gray-700">
                                Keuntungan
                              </span>
                              <span className="text-right font-semibold text-gray-900">
                                {formatCurrency(pool.profit)}
                              </span>
                            </div>
                          </div>
                        </div>
                      ))}

                      {/* Total */}
                      <div className="rounded-lg border border-gray-300 bg-gray-50 p-3">
                        <h3 className="mb-3 border-b border-gray-200 pb-2 font-semibold text-gray-900">
                          Total
                        </h3>

                        <div className="space-y-2 text-sm">

                          <div className="flex items-start justify-between gap-3">
                            <span className="shrink-0 text-gray-600">Pakan</span>
                            <span className="text-right font-medium">
                              {formatNumber(totals.total_jumlah_pakan)} KG
                            </span>
                          </div>

                          <div className="flex items-start justify-between gap-3">
                            <span className="shrink-0 text-gray-600">Panen</span>
                            <span className="text-right font-medium">
                              {formatNumber(totals.total_jumlah_panen)} KG
                            </span>
                          </div>

                          <div className="flex items-start justify-between gap-3">
                            <span className="shrink-0 text-gray-600">Biaya</span>
                            <span className="text-right font-medium">
                              {formatCurrency(totals.total_jumlah_biaya)}
                            </span>
                          </div>

                          <div className="flex items-start justify-between gap-3">
                            <span className="shrink-0 text-gray-600">
                              Nilai Panen
                            </span>
                            <span className="text-right font-medium">
                              {formatCurrency(totals.total_nilai_panen)}
                            </span>
                          </div>

                          <div className="flex items-start justify-between gap-3">
                            <span className="shrink-0 text-gray-600">
                              FCR
                            </span>
                            <span className="text-right font-medium">
                              {totalFcr.toFixed(2)}%
                            </span>
                          </div>

                          <div className="flex items-start justify-between gap-3 border-t border-gray-200 pt-2">
                            <span className="shrink-0 font-semibold text-gray-700">
                              Keuntungan
                            </span>
                            <span className="text-right font-semibold text-gray-900">
                              {formatCurrency(totals.total_keuntungan)}
                            </span>
                          </div>
                        </div>
                      </div>
                    </div>
                  ) : (
                    <table className="fishery-table">
                      <thead>
                        <tr>
                          <th>Kolam</th>
                          <th className="text-right">JUMLAH PAKAN</th>
                          <th className="text-right">JUMLAH BIAYA</th>
                          <th className="text-right">JUMLAH PANEN</th>
                          <th className="text-right">NILAI PANEN</th>
                          <th className="text-right">KEUNTUNGAN</th>
                          <th className="text-right">FCR</th>
                        </tr>
                      </thead>

                      <tbody>
                        {poolCycleStats.map((pool) => (
                          <tr key={pool.id}>
                            <td>{pool.label}</td>

                            <td className="text-right">
                              {formatNumber(pool.feedWeight)} KG
                            </td>

                            <td className="text-right">
                              {formatCurrency(pool.expense)}
                            </td>

                            <td className="text-right">
                              {formatNumber(pool.harvestWeight)} KG
                            </td>

                            <td className="text-right">
                              {formatCurrency(pool.harvestValue)}
                            </td>

                            <td className="text-right">
                              {formatCurrency(pool.profit)}
                            </td>

                            <td className="text-right fishery-table-total">
                              {pool.fcr.toFixed(2)}%
                            </td>
                          </tr>
                        ))}
                      </tbody>

                      <tfoot>
                        <tr>
                          <td>JUMLAH</td>

                          <td className="text-right fishery-table-grand-label">
                            {formatNumber(totals.total_jumlah_pakan)} KG
                          </td>

                          <td className="text-right fishery-table-grand-label">
                            {formatCurrency(totals.total_jumlah_biaya)}
                          </td>

                          <td className="text-right fishery-table-grand-label">
                            {formatNumber(totals.total_jumlah_panen)} KG
                          </td>

                          <td className="text-right fishery-table-grand-label">
                            {formatCurrency(totals.total_nilai_panen)}
                          </td>

                          <td className="text-right fishery-table-grand-label">
                            {formatCurrency(totals.total_keuntungan)}
                          </td>

                          <td className="text-right">{totalFcr.toFixed(2)}%</td>
                        </tr>
                      </tfoot>
                    </table>
                  )}
                </>
              )}
            </div>
          </div>
        </div>
      </div>
    </>
  );
}
