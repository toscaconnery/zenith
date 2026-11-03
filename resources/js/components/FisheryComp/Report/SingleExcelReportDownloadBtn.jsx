import { FileChartColumn } from 'lucide-react';
import FxButton from '../../Misc/FxButton';
import ExcelIcon from '../../../../svg/ExcelIcon'

export default function SingleExcelReportDownloadBtn({
  cycleId,
  cycle,
  type,
  label,
  additionalClass=null
}) {

  const checkExcelFormat = async () => {
    try {
      console.log('OKOOKOK')
      const dataRes = await fetch(`/api/v1/fishery/report/excel-dummy/recap/${cycleId}`, {
        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
      })
      const dataJson = await dataRes.json();
      console.log('--- data json', dataJson)
      
    } catch (error) {
      console.error('Download error:', error);
    }
  }
  
  const downloadExcelReport = async ({type}) => {
    try {
      let path = `/api/v1/fishery/report/excel/${type}/${cycleId}`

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
    <FxButton
      label={label}
      icon={<ExcelIcon size={15}/>}
      action={() => downloadExcelReport({type})}
      // action={() => checkExcelFormat()}
      additionalClass={additionalClass}
      type={"green"}
    />
  );
}