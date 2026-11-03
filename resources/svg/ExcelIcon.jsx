export default function ExcelIcon({ size = 64, className = "", ...props }) {
  return (
    <svg
      xmlns="http://www.w3.org/2000/svg"
      width={size}
      height={size}
      viewBox="0 0 24 24"
      fill="none"
      aria-hidden="true"
      className={className}
      {...props}
    >
      <rect x="7" y="2" width="15" height="20" rx="2" fill="#21A366" />
      <path d="M13 2h7a2 2 0 0 1 2 2v3h-9V2Z" fill="#33C481" />
      <path d="M2 6.5A1.5 1.5 0 0 1 3.5 5h10A1.5 1.5 0 0 1 15 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-10A1.5 1.5 0 0 1 2 17.5v-11Z" fill="#107C41" />
      <path
        d="m5.1 8.5 2.1 3.2 2.1-3.2h2l-3.1 4.4 3.2 4.6h-2.1l-2.1-3.3-2.1 3.3H3l3.2-4.6-3.1-4.4h2Z"
        fill="#fff"
      />
    </svg>
  );
}
