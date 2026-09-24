import { FileChartColumn } from 'lucide-react';

export default function DownloadExpenseReportButton({
  cycleId,
  cycle
}) {
  const downloadExpenseReport = async () => {
    try {
      const response = await fetch(`/api/v1/fishery/report/excel/expense/${cycleId}`, {
        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
      });
      
      if (!response.ok) throw new Error('Failed to download');

      // Convert response to blob
      const blob = await response.blob();
      
      // Create a temporary link element
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `Biaya ${cycle.label}.xlsx`; // Or set based on headers
      
      // Append to body, click, and remove
      document.body.appendChild(a);
      a.click();
      a.remove();
      
      // Clean up the object URL
      window.URL.revokeObjectURL(url);
    } catch (error) {
      console.error('Download error:', error);
    }
  }


  return (
    <button className="fishery-add-btn mr-10" onClick={() => downloadExpenseReport()}>
      <FileChartColumn size={15}/>
      Biaya
    </button>
  );
}