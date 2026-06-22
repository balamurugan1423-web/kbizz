import React, { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';

const Login = () => {
    const { login } = useAuth();
    const navigate = useNavigate();

    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [showPassword, setShowPassword] = useState(false);
    
    const [errors, setErrors] = useState({});
    const [authError, setAuthError] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const validate = () => {
        const tempErrors = {};
        if (!email) {
            tempErrors.email = 'Email address is required.';
        } else if (!/\S+@\S+\.\S+/.test(email)) {
            tempErrors.email = 'Please enter a valid email address.';
        }
        if (!password) {
            tempErrors.password = 'Password is required.';
        }
        setErrors(tempErrors);
        return Object.keys(tempErrors).length === 0;
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setAuthError('');
        setErrors({});

        if (!validate()) return;

        setSubmitting(true);
        const result = await login(email, password);
        setSubmitting(false);

        if (result.success) {
            navigate('/dashboard');
        } else {
            if (result.errors) {
                setErrors(result.errors);
            } else {
                setAuthError(result.message);
            }
        }
    };

    return (
        <div className="d-flex align-items-center justify-content-center min-vh-100 bg-dark text-light py-5 px-3" style={{
            backgroundImage: 'linear-gradient(135deg, #0d0f14 0%, #1a1e29 100%)',
            position: 'relative',
            overflow: 'hidden'
        }}>
            {/* Background Blob */}
            <div style={{
                position: 'absolute',
                width: '600px',
                height: '600px',
                borderRadius: '50%',
                background: 'radial-gradient(circle, rgba(200, 137, 10, 0.08) 0%, transparent 70%)',
                top: '-150px',
                left: '-150px',
                pointerEvents: 'none',
                zIndex: 0
            }}></div>

            <div className="card bg-dark text-light border-secondary shadow-lg overflow-hidden w-100" style={{ maxWidth: '900px', borderRadius: '24px', zIndex: 1 }}>
                <div className="row g-0">
                    
                    {/* Left Brand Panel */}
                    <div className="col-md-5 d-none d-md-flex flex-column justify-content-between p-5" style={{ background: '#13161e', borderRight: '1px solid rgba(255,255,255,0.07)' }}>
                        <div>
                            <div className="d-flex align-items-center gap-3 mb-4">
                                <div className="d-flex align-items-center justify-content-center bg-warning text-dark rounded-3" style={{ width: '48px', height: '48px', fontSize: '22px', boxShadow: '0 0 20px rgba(200,137,10,0.3)' }}>
                                    <i className="bi bi-briefcase-fill"></i>
                                </div>
                                <div>
                                    <h4 className="fw-bold m-0" style={{ fontFamily: "'Outfit', sans-serif" }}>K<span className="text-warning">Bizz</span></h4>
                                    <small className="text-muted text-uppercase tracking-wider" style={{ fontSize: '10px' }}>Smart Business, Simple Software</small>
                                </div>
                            </div>

                            <ul className="list-unstyled d-flex flex-column gap-3 mt-4">
                                <li className="d-flex align-items-start gap-3">
                                    <div className="d-flex align-items-center justify-content-center bg-dark text-warning rounded-2" style={{ width: '32px', height: '32px', flexShrink: 0 }}>
                                        <i className="bi bi-receipt-cutoff"></i>
                                    </div>
                                    <div>
                                        <strong className="d-block text-white" style={{ fontSize: '14px' }}>GST Invoicing</strong>
                                        <small className="text-muted">Generate professional bills instantly</small>
                                    </div>
                                </li>
                                <li className="d-flex align-items-start gap-3">
                                    <div className="d-flex align-items-center justify-content-center bg-dark text-warning rounded-2" style={{ width: '32px', height: '32px', flexShrink: 0 }}>
                                        <i className="bi bi-gem"></i>
                                    </div>
                                    <div>
                                        <strong className="d-block text-white" style={{ fontSize: '14px' }}>Gold Loan Manager</strong>
                                        <small className="text-muted">Track pledges, interest &amp; closures</small>
                                    </div>
                                </li>
                                <li className="d-flex align-items-start gap-3">
                                    <div className="d-flex align-items-center justify-content-center bg-dark text-warning rounded-2" style={{ width: '32px', height: '32px', flexShrink: 0 }}>
                                        <i className="bi bi-people-fill"></i>
                                    </div>
                                    <div>
                                        <strong className="d-block text-white" style={{ fontSize: '14px' }}>Chit Fund Module</strong>
                                        <small className="text-muted">Members, collections &amp; auctions</small>
                                    </div>
                                </li>
                            </ul>
                        </div>

                        <div className="d-flex align-items-center gap-3 p-3 rounded-3" style={{ background: 'rgba(200,137,10,0.06)', border: '1px solid rgba(200,137,10,0.2)' }}>
                            <i className="bi bi-gift-fill text-warning fs-3"></i>
                            <div>
                                <strong className="text-white d-block" style={{ fontSize: '13px' }}>14-Day Free Trial</strong>
                                <small className="text-muted" style={{ fontSize: '11px' }}>No credit card required</small>
                            </div>
                        </div>
                    </div>

                    {/* Right Form Panel */}
                    <div className="col-md-7 p-4 p-md-5">
                        <div className="d-flex justify-content-between mb-4 bg-dark border border-secondary rounded-3 p-1">
                            <button className="btn btn-warning flex-grow-1 text-dark fw-bold rounded-2">
                                <i className="bi bi-box-arrow-in-right me-1"></i> Sign In
                            </button>
                            <Link to="/register" className="btn btn-link text-decoration-none text-muted flex-grow-1 fw-bold">
                                <i className="bi bi-person-plus me-1"></i> Free Trial
                            </Link>
                        </div>

                        <div className="mb-4">
                            <h3 className="fw-bold" style={{ fontFamily: "'Outfit', sans-serif" }}>Welcome back 👋</h3>
                            <p className="text-muted">Sign in to manage your business</p>
                        </div>

                        {authError && (
                            <div className="alert alert-danger d-flex align-items-center gap-2 border-0 bg-opacity-10 bg-danger text-danger rounded-3" role="alert">
                                <i className="bi bi-exclamation-triangle-fill"></i>
                                <div>{authError}</div>
                            </div>
                        )}

                        <form onSubmit={handleSubmit} noValidate>
                            
                            <div className="mb-3 position-relative">
                                <label className="form-label text-muted" style={{ fontSize: '12px' }}>Email Address label</label>
                                <div className="input-group">
                                    <span className="input-group-text bg-secondary border-secondary text-muted"><i className="bi bi-envelope"></i></span>
                                    <input 
                                        type="email" 
                                        className={`form-control bg-dark text-white border-secondary ${errors.email ? 'is-invalid' : ''}`} 
                                        placeholder="you@example.com"
                                        value={email}
                                        onChange={(e) => setEmail(e.target.value)}
                                        required
                                    />
                                    {errors.email && <div className="invalid-feedback">{errors.email}</div>}
                                </div>
                            </div>

                            <div className="mb-3">
                                <label className="form-label text-muted" style={{ fontSize: '12px' }}>Password</label>
                                <div className="input-group">
                                    <span className="input-group-text bg-secondary border-secondary text-muted"><i className="bi bi-lock"></i></span>
                                    <input 
                                        type={showPassword ? 'text' : 'password'} 
                                        className={`form-control bg-dark text-white border-secondary ${errors.password ? 'is-invalid' : ''}`} 
                                        placeholder="Enter your password"
                                        value={password}
                                        onChange={(e) => setPassword(e.target.value)}
                                        required
                                    />
                                    <button 
                                        type="button" 
                                        className="btn btn-outline-secondary border-secondary text-muted"
                                        onClick={() => setShowPassword(!showPassword)}
                                    >
                                        <i className={`bi ${showPassword ? 'bi-eye-slash' : 'bi-eye'}`}></i>
                                    </button>
                                    {errors.password && <div className="invalid-feedback">{errors.password}</div>}
                                </div>
                            </div>

                            <button 
                                type="submit" 
                                className="btn btn-warning w-100 fw-bold py-3 mt-3 d-flex align-items-center justify-content-center gap-2 text-dark"
                                style={{ boxShadow: '0 6px 20px rgba(200,137,10,0.2)' }}
                                disabled={submitting}
                            >
                                {submitting ? (
                                    <>
                                        <div className="spinner-border spinner-border-sm text-dark" role="status"></div>
                                        Signing In...
                                    </>
                                ) : (
                                    <>
                                        <i className="bi bi-box-arrow-in-right"></i>
                                        Sign In
                                    </>
                                )}
                            </button>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    );
};

export default Login;
