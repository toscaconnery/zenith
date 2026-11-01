export default function ConnectionDown({ size = 112 }) {

  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 120 120"
      fill="none"
      aria-hidden="true"
    >
      <circle cx="60" cy="64" r="44" fill="#fef2f2" />

      <circle cx="60" cy="84" r="4.5" fill="#ef4444" />
      <path d="M45 78.5A16 16 0 0 1 75 78.5" stroke="#f87171" strokeWidth="4.5" strokeLinecap="round" />
      <path d="M33.7 74.4A28 28 0 0 1 86.3 74.4" stroke="#fca5a5" strokeWidth="4.5" strokeLinecap="round" />

      <path d="M22.4 70.3A40 40 0 0 1 46.3 46.4" stroke="#fca5a5" strokeWidth="4.5" strokeLinecap="round" />
      <path d="M73.7 46.4A40 40 0 0 1 97.6 70.3" stroke="#fca5a5" strokeWidth="4.5" strokeLinecap="round" />

      <circle cx="60" cy="44" r="9.5" fill="#dc2626" />
      <path d="M60 38.5v8" stroke="#ffffff" strokeWidth="2.6" strokeLinecap="round" />
      <circle cx="60" cy="49.5" r="1.6" fill="#ffffff" />
    </svg>
  );
}
