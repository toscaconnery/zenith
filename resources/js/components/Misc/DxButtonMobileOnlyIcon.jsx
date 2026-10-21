export default function DxButtonMobileOnlyIcon({label, action, icon}) {
  return (
    <div className="fishery-harvest-conf-btn fishery-harvest-weight-btn" onClick={action}>
      <div className="mobile-only">
        {icon}
      </div>
      {label}
    </div>
  );
}