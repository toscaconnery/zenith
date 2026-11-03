import FxButton from '../../Misc/FxButton';
import ExcelIcon from '../../../../svg/ExcelIcon';
import PeriodReportButton from '../../Misc/PeriodReportButton';

export default function PeriodExcelReportDownloadBtn({
  periodId,
  type,
  label
}) {
  
  const downloadExcelReport = async ({type}) => {
    try {
      let path = `/api/v1/fishery/report/excel/period/${type}/${periodId}`
      // let paxh = `/api/v1/fishery/report/excel/period/all/{periodId}`

      const response = await fetch(path, {
        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
      });

      if (!response.ok) throw new Error('Failed to download');

      // Convert response to blob
      const blob = await response.blob();

      console.log('--- blob format:', blob.type, 'size:', blob.size, 'bytes')

      
      // Create a temporary link element
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `${label}.xlsx`;
      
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
    <PeriodReportButton
      label={label}
      icon={<ExcelIcon size={15}/>}
      action={() => downloadExcelReport({type})}
      // type={'green'}
    />
  );
}