import { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { toast } from 'sonner';
import { ArrowLeft, Mail, AlertCircle } from 'lucide-react';

export default function AuthForgotPassword() {
  const navigate = useNavigate();
  const [form, setForm] = useState({
    email: '',
  });
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState(false);

  const handleChange = (e) => {
    const { name, value } = e.target;
    setForm((prev) => ({ ...prev, [name]: value }));
    if (error) setError('');
    if (success) setSuccess(false);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    
    if (!form.email) return;

    setLoading(true);
    setError('');
    setSuccess(false);

    try {
      const res = await fetch('/api/v1/auth/forgot-password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(form),
      });

      const data = await res.json().catch(() => ({}));
      
      if (!res.ok) {
        throw new Error(data.message || data.error || 'Failed to send reset email');
      }
      
      setSuccess(true);
      toast.success(data.message || 'Password reset email sent!');
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="auth-page">
      <Link to="/" className="auth-back">
        <ArrowLeft size={15} strokeWidth={2.4} aria-hidden="true" />
        Back to home
      </Link>

      <div className="auth-container">
        <div className="auth-card">
          <header className="auth-hero">
            <span className="auth-eyebrow">Patinvo</span>
            <h1>
              Forgot your <span className="gradient">password</span>?
            </h1>
            <p>We'll send you a link to reset it.</p>
          </header>

          {error && (
            <div className="auth-error">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <circle cx="12" cy="12" r="10" />
                <line x1="15" y1="9" x2="9" y2="15" />
                <line x1="9" y1="9" x2="15" y2="15" />
              </svg>
              {error}
            </div>
          )}

          {success && (
            <div className="auth-success">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <polyline points="20 6 9 17 4 12" />
              </svg>
              If an account exists with that email, we've sent you a password reset link.
              <button
                type="button"
                onClick={() => {
                  setSuccess(false);
                  navigate('/fishery/login');
                }}
                className="retry-button"
              >
                Back to login
              </button>
            </div>
          )}

          <form className="auth-form" onSubmit={handleSubmit} noValidate>
            <div className="form-group">
              <label htmlFor="email">Email</label>
              <div className="auth-input">
                <Mail size={17} strokeWidth={2} aria-hidden="true" />
                <input
                  id="email"
                  type="email"
                  name="email"
                  value={form.email}
                  onChange={handleChange}
                  placeholder="you@example.com"
                  autoComplete="email"
                  required
                />
              </div>
              <span className="input-description">
                Enter the email address associated with your account
              </span>
            </div>

            <button
              type="submit"
              className="btn-submit"
              disabled={loading}
            >
              {loading ? (
                <span className="btn-loading">
                  <span className="spinner" />
                  Sending email...
                </span>
              ) : (
                'Send reset link'
              )}
            </button>
          </form>

          <p className="auth-switch">
            Remember your password?{' ' }
            <Link to="/fishery/login">Sign in</Link>
          </p>
        </div>
      </div>
    </div>
  );
}