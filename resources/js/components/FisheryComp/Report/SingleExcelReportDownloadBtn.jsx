import { FileChartColumn } from 'lucide-react';

export default function SingleExcelReportDownloadBtn({
  cycleId,
  cycle,
  type,
  label
}) {
  
  const downloadExcelReport = async ({type}) => {
    try {
      let path = `/api/v1/fishery/report/excel/${type}/${cycleId}`

      const response = await fetch(path, {
        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
      });
      
      if (!response.ok) throw new Error('Failed to download');

      // Convert response to blob
      const blob = await response.blob();
      
      // Create a temporary link element
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `${label} ${cycle.label}.xlsx`;
      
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
    <button className="fishery-add-btn mr-10" onClick={() => downloadExcelReport({type})}>
      <FileChartColumn size={15}/>
      {label}
    </button>
  );
}