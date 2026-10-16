import { useState, useEffect } from "react";
import { useParams } from "react-router-dom";
import FisheryHeader from "../../components/FisheryHeader";
import { formatCurrency } from "../../utils/formatter";
import SingleExcelReportDownloadBtn from "../../components/FisheryComp/Report/SingleExcelReportDownloadBtn";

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
  const [period, setPeriod] = useState(null);
  const [poolCycle, setPoolCycle] = useState([]);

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
        const fetchedPeriod = periodJson.data;

        setPeriod(fetchedPeriod);
        setPoolCycle(fetchedPeriod?.pool_cycles ?? []);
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

  const countTotalHarvestWeight = (harvest, harvestItems = []) => {
    if (!harvest) return 0;

    const weightScaleConst = {
      besar: Number(harvest.adult_scale ?? 0),
      salai: Number(harvest.smoked_scale ?? 0),
      langsir: Number(harvest.transfer_scale ?? 0),
    };

    return harvestItems.reduce((sum, item) => {
      const scale = weightScaleConst[item.category] ?? 0;

      return (
        sum + Number(item.scale_count ?? 0) * scale + Number(item.extra_kg ?? 0)
      );
    }, 0);
  };

  const countTotalHarvestValue = (harvest, harvestItems = []) => {
    if (!harvest) return 0;

    const weightScaleConst = {
      besar: Number(harvest.adult_scale ?? 0),
      salai: Number(harvest.smoked_scale ?? 0),
      langsir: Number(harvest.transfer_scale ?? 0),
    };

    const priceConst = {
      besar: Number(harvest.adult_price ?? 0),
      salai: Number(harvest.smoked_price ?? 0),
      langsir: Number(harvest.transfer_price ?? 0),
    };

    return harvestItems.reduce((sum, item) => {
      const scale = weightScaleConst[item.category] ?? 0;
      const price = priceConst[item.category] ?? 0;

      const weight =
        Number(item.scale_count ?? 0) * scale + Number(item.extra_kg ?? 0);

      return sum + weight * price;
    }, 0);
  };

  // =========================================
  // Calculate pool statistics ONCE
  // =========================================

  const poolCycleStats = poolCycle.map((item) => {
    const feedWeight = countTotalFeedWeight(item.expenses);
    const expense = countTotalExpense(item.expenses);

    const harvestWeight = countTotalHarvestWeight(
      item.harvest,
      item.harvest_items,
    );

    const harvestValue = countTotalHarvestValue(
      item.harvest,
      item.harvest_items,
    );

    const profit = harvestValue - expense;

    const fcr = feedWeight > 0 ? (harvestWeight / feedWeight) * 100 : 0;

    return {
      id: item.id,
      label: item.label,
      feedWeight,
      expense,
      harvestWeight,
      harvestValue,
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

  const getMaintenancePeriod = (poolCycles = []) => {
    if (!poolCycles.length) {
      return {
        label: "-",
        hasUnfinishedCycle: false,
      };
    }

    const seedDates = poolCycles
      .map((cycle) => cycle.seed_date)
      .filter(Boolean)
      .map((date) => new Date(date).getTime())
      .filter(Number.isFinite);

    const endDates = poolCycles
      .map((cycle) => cycle.end_date)
      .filter(Boolean)
      .map((date) => new Date(date).getTime())
      .filter(Number.isFinite);

    const earliestSeed = seedDates.length
      ? new Date(Math.min(...seedDates))
      : null;

    const latestEnd = endDates.length ? new Date(Math.max(...endDates)) : null;

    const formatMonthYear = (date) =>
      date.toLocaleDateString("id-ID", {
        month: "long",
        year: "numeric",
        timeZone: "Asia/Jakarta",
      });

    let label = "-";

    if (earliestSeed && latestEnd) {
      label = `${formatMonthYear(earliestSeed)?.toUpperCase()} S.D ${formatMonthYear(latestEnd)?.toUpperCase()}`;
    } else if (earliestSeed) {
      label = `${formatMonthYear(earliestSeed)} S.D -`;
    }

    return {
      label,
      hasUnfinishedCycle: poolCycles.some((cycle) => cycle.end_date == null),
    };
  };

  const maintenancePeriod = getMaintenancePeriod(
    period?.pool_cycles ?? []
  );


  // =========================================
  // Render
  // =========================================

  return (
    <>
      <FisheryHeader backTo="/fishery/cycle" />

      <div className="fishery-page-wide">
        <div className="fishery-header">
          <h2 className="underline">{period?.label}</h2>
        </div>

        <div className="fishery-header mb-20">
          <h3>PERIODE PEMELIHARAAN {maintenancePeriod.label}</h3>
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
                            {formatCurrency(pool.feedWeight)}
                          </span>
                        </div>

                        <div className="flex items-start justify-between gap-3">
                          <span className="shrink-0 text-gray-600">Biaya</span>
                          <span className="text-right font-medium">
                            {formatCurrency(pool.expense)}
                          </span>
                        </div>

                        <div className="flex items-start justify-between gap-3">
                          <span className="shrink-0 text-gray-600">Panen</span>
                          <span className="text-right font-medium">
                            {formatCurrency(pool.harvestWeight)}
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
                          {totals.total_jumlah_pakan} KG
                        </span>
                      </div>

                      <div className="flex items-start justify-between gap-3">
                        <span className="shrink-0 text-gray-600">Biaya</span>
                        <span className="text-right font-medium">
                          {formatCurrency(totals.total_jumlah_biaya)}
                        </span>
                      </div>

                      <div className="flex items-start justify-between gap-3">
                        <span className="shrink-0 text-gray-600">Panen</span>
                        <span className="text-right font-medium">
                          {totals.total_jumlah_panen} KG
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
                      <th className="text-right">Jumlah Pakan (KG)</th>
                      <th className="text-right">JUMLAH BIAYA (RP)</th>
                      <th className="text-right">JUMLAH PANEN (KG)</th>
                      <th className="text-right">NILAI PANEN (RP)</th>
                      <th className="text-right">KEUNTUNGAN (RP)</th>
                      <th className="text-right">FCR (%)</th>
                    </tr>
                  </thead>

                  <tbody>
                    {poolCycleStats.map((item) => (
                      <tr key={item.id}>
                        <td>{item.label}</td>

                        <td className="text-right">{item.feedWeight} KG</td>

                        <td className="text-right">
                          {formatCurrency(item.expense)}
                        </td>

                        <td className="text-right">{item.harvestWeight} KG</td>

                        <td className="text-right">
                          {formatCurrency(item.harvestValue)}
                        </td>

                        <td className="text-right">
                          {formatCurrency(item.profit)}
                        </td>

                        <td className="text-right fishery-table-total">
                          {item.fcr.toFixed(2)}%
                        </td>
                      </tr>
                    ))}
                  </tbody>

                  <tfoot>
                    <tr>
                      <td>JUMLAH</td>

                      <td className="text-right fishery-table-grand-label">
                        {totals.total_jumlah_pakan} KG
                      </td>

                      <td className="text-right fishery-table-grand-label">
                        {formatCurrency(totals.total_jumlah_biaya)}
                      </td>

                      <td className="text-right fishery-table-grand-label">
                        {totals.total_jumlah_panen} KG
                      </td>

                      <td className="text-right fishery-table-grand-label">
                        {formatCurrency(totals.total_nilai_panen)}
                      </td>

                      <td className="text-right fishery-table-grand-label">
                        {formatCurrency(totals.total_keuntungan)}
                      </td>

                      <td></td>
                    </tr>
                  </tfoot>
                </table>
              )}
            </div>
          </div>
        </div>
      </div>
    </>
  );
}
