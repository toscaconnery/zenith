import SingleExcelReportDownloadBtn from '../Report/SingleExcelReportDownloadBtn';

export default function CycleDownloadModal({ open, cycleId, cycle, onClose }) {
  if (!open) return null;

  return (
    <div className="fishery-modal-overlay" onClick={onClose}>
      <div className="fishery-modal" onClick={e => e.stopPropagation()}>
        <div className="fishery-modal-header mb-2">
          <h2>Download Dokumen</h2>
          <button className="fishery-modal-close" onClick={onClose}>&times;</button>
        </div>

        <div className="grid grid-cols-2 gap-3">
          <SingleExcelReportDownloadBtn
            cycleId={cycleId}
            cycle={cycle}
            type="expense"
            label="Biaya"
            additionalClass="w-full"
          />
          <SingleExcelReportDownloadBtn
            cycleId={cycleId}
            cycle={cycle}
            type="harvest"
            label="Panen"
            additionalClass="w-full"
          />
          <SingleExcelReportDownloadBtn
            cycleId={cycleId}
            cycle={cycle}
            type="recap"
            label="Rekap"
            additionalClass="w-full"
          />
          <SingleExcelReportDownloadBtn
            cycleId={cycleId}
            cycle={cycle}
            type="summary"
            label="Ringkasan"
            additionalClass="w-full"
          />
        </div>
      </div>
    </div>
  );
}
