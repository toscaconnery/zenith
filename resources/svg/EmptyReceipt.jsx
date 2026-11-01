export default function EmptyReceipt({ size = 84 }) {

  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 120 120"
      fill="none"
      aria-hidden="true"
    >
      <circle cx="60" cy="60" r="40" fill="#f0fdfa" />

      <path
        d="M43 21h34a7 7 0 0 1 7 7v67l-8-5-8 5-8-5-8 5-8-5-8 5V28a7 7 0 0 1 7-7z"
        fill="#ffffff"
        stroke="#cbd5e1"
        strokeWidth="3"
        strokeLinejoin="round"
      />

      <path d="M45 37h30" stroke="#94a3b8" strokeWidth="3.5" strokeLinecap="round" />
      <path d="M45 48h30" stroke="#e2e8f0" strokeWidth="2.8" strokeLinecap="round" />
      <path d="M45 56h20" stroke="#e2e8f0" strokeWidth="2.8" strokeLinecap="round" />

      <path
        d="M45 70h30"
        stroke="#94a3b8"
        strokeWidth="2.4"
        strokeLinecap="round"
        strokeDasharray="4 5"
      />
      <path
        d="M45 79h18"
        stroke="#cbd5e1"
        strokeWidth="2.4"
        strokeLinecap="round"
        strokeDasharray="4 5"
      />
    </svg>
  );
}
