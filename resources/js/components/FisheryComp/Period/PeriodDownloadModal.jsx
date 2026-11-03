import PeriodExcelReportDownloadBtn from '../Report/PeriodExcelReportDownloadBtn';

export default function PeriodDownloadModal({
  open,
  periodId,
  onClose,
}) {
  if (!open) return null;

  return (
    <div className="fishery-modal-overlay" onClick={onClose}>
      <div className="fishery-modal" onClick={e => e.stopPropagation()}>
        <div className="fishery-modal-header mb-2">
          <h2>Download Dokumen</h2>
          <button className="fishery-modal-close" onClick={onClose}>&times;</button>
        </div>
        <div className="grid grid-cols-2 gap-3">
          <PeriodExcelReportDownloadBtn
            periodId={periodId}
            type="expense"
            label="Biaya"
          />
          <PeriodExcelReportDownloadBtn
            periodId={periodId}
            type="harvest"
            label="Panen"
          />

          <PeriodExcelReportDownloadBtn
            periodId={periodId}
            type="recap"
            label="Rekap"
          />

          <PeriodExcelReportDownloadBtn
            periodId={periodId}
            type="summary"
            label="Ringkasan"
          />
          <PeriodExcelReportDownloadBtn
            periodId={periodId}
            type="all"
            label="Lengkap"
          />
        </div>

      </div>
    </div>
  );
}