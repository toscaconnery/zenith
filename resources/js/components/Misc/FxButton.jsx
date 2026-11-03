export default function FxButton({label, action, icon, type='default', additionalClass='', big=false}) {
  let buttonClass = "fishery-dx-button"
  if (type === "green") {
    buttonClass += " fishery-mng-btn"
  }
  if (type === "danger") {
    buttonClass += " fishery-danger-button"
  }
  if (big) {
    buttonClass += " btn-big-pad"
  }
  if (additionalClass) {
    buttonClass += ` ${additionalClass}`
  }
  return (
    <div className={buttonClass} onClick={action}>
      {icon ? <div>{icon}</div> : null}
      {label}
    </div>
  );
}