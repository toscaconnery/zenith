export default function LandingNet({ size = 120 }) {

  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 120 120"
      fill="none"
      aria-hidden="true"
    >
      <circle cx="54" cy="40" r="34" fill="#f0fdfa" />

      <g transform="rotate(-16 60 60)">
        <line x1="60" y1="57" x2="60" y2="96" stroke="#0f766e" strokeWidth="5.5" strokeLinecap="round" />
        <line x1="55" y1="83" x2="65" y2="83" stroke="#5eead4" strokeWidth="2.2" strokeLinecap="round" />
        <line x1="55" y1="90" x2="65" y2="90" stroke="#5eead4" strokeWidth="2.2" strokeLinecap="round" />

        <ellipse cx="60" cy="38" rx="26" ry="20" stroke="#0d9488" strokeWidth="4" />

        <g stroke="#5eead4" strokeWidth="1.4" strokeLinecap="round" opacity="0.7">
          <path d="M48 22Q46 38 48 54" />
          <path d="M60 20Q60 38 60 55" />
          <path d="M72 22Q74 38 72 54" />
          <path d="M38 30Q60 26 82 30" />
          <path d="M38 46Q60 50 82 46" />
        </g>

        <ellipse
          cx="60"
          cy="38"
          rx="13"
          ry="8.5"
          stroke="#14b8a6"
          strokeWidth="2"
          strokeDasharray="3.5 4.5"
          strokeLinecap="round"
        />
      </g>

      <path
        d="M12 95c5.5-5 11-5 16.5 0s11 5 16.5 0 11-5 16.5 0 11 5 16.5 0 11-5 16.5 0"
        stroke="#99f6e4"
        strokeWidth="2.5"
        strokeLinecap="round"
      />
      <path
        d="M30 105c5-4.5 10-4.5 15 0s10 4.5 15 0 10-4.5 15 0"
        stroke="#ccfbf1"
        strokeWidth="2.5"
        strokeLinecap="round"
      />
    </svg>
  );
}
