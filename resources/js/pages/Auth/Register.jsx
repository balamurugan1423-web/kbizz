import React, { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';

const Register = () => {
    const { register } = useAuth();
    const navigate = useNavigate();

    // Form fields state
    const [formData, setFormData] = useState({
        company_name: '',
        company_type: '',
        company_phone: '',
        company_email: '',
        gst_no: '',
        address: '',
        name: '',
        phone: '',
        email: '',
        password: '',
        password_confirmation: ''
    });

    const [errors, setErrors] = useState({});
    const [apiError, setApiError] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [showPassword, setShowPassword] = useState(false);

    const handleInputChange = (e) => {
        const { id, value } = e.target;
        setFormData(prev => ({
            ...prev,
            [id]: value
        }));
    };

    const validate = () => {
        const tempErrors = {};
        
        // Business details
        if (!formData.company_name) tempErrors.company_name = 'Business name is required.';
        if (!formData.company_type) tempErrors.company_type = 'Please select a business type.';
        if (!formData.company_phone) {
            tempErrors.company_phone = 'Business phone is required.';
        } else if (!/^\d{10}$/.test(formData.company_phone)) {
            tempErrors.company_phone = 'Phone number must be exactly 10 digits.';
        }
        if (!formData.company_email) {
            tempErrors.company_email = 'Business email is required.';
        } else if (!/\S+@\S+\.\S+/.test(formData.company_email)) {
            tempErrors.company_email = 'Invalid email address.';
        }

        // Admin details
        if (!formData.name) tempErrors.name = 'Your name is required.';
        if (!formData.phone) {
            tempErrors.phone = 'Your phone number is required.';
        } else if (!/^\d{10}$/.test(formData.phone)) {
            tempErrors.phone = 'Phone number must be exactly 10 digits.';
        }
        if (!formData.email) {
            tempErrors.email = 'Login email is required.';
        } else if (!/\S+@\S+\.\S+/.test(formData.email)) {
            tempErrors.email = 'Invalid email address.';
        }
        if (!formData.password) {
            tempErrors.password = 'Password is required.';
        } else if (formData.password.length < 8) {
            tempErrors.password = 'Password must be at least 8 characters.';
        }
        if (formData.password !== formData.password_confirmation) {
            tempErrors.password_confirmation = 'Passwords do not match.';
        }

        setErrors(tempErrors);
        return Object.keys(tempErrors).length === 0;
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setApiError('');
        setErrors({});

        if (!validate()) return;

        setSubmitting(true);
        const result = await register(formData);
        setSubmitting(false);

        if (result.success) {
            navigate('/dashboard');
        } else {
            if (result.errors) {
                // Map laravel nested validation errors
                const mappedErrors = {};
                Object.keys(result.errors).forEach(key => {
                    mappedErrors[key] = result.errors[key][0];
                });
                setErrors(mappedErrors);
            } else {
                setApiError(result.message);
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

            <div className="card bg-dark text-light border-secondary shadow-lg overflow-hidden w-100" style={{ maxWidth: '950px', borderRadius: '24px', zIndex: 1 }}>
                <div className="row g-0">
                    
                    {/* Left Brand Panel */}
                    <div className="col-md-4 d-none d-md-flex flex-column justify-content-between p-5" style={{ background: '#13161e', borderRight: '1px solid rgba(255,255,255,0.07)' }}>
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
                                        <i className="bi bi-rocket-takeoff"></i>
                                    </div>
                                    <div>
                                        <strong className="d-block text-white" style={{ fontSize: '13px' }}>Fast Onboarding</strong>
                                        <small className="text-muted">Register and start billing in seconds.</small>
                                    </div>
                                </li>
                                <li className="d-flex align-items-start gap-3">
                                    <div className="d-flex align-items-center justify-content-center bg-dark text-warning rounded-2" style={{ width: '32px', height: '32px', flexShrink: 0 }}>
                                        <i className="bi bi-shield-check"></i>
                                    </div>
                                    <div>
                                        <strong className="d-block text-white" style={{ fontSize: '13px' }}>Secure & Isolated</strong>
                                        <small className="text-muted">Your company's database is scoped securely.</small>
                                    </div>
                                </li>
                            </ul>
                        </div>

                        <div className="d-flex align-items-center gap-3 p-3 rounded-3" style={{ background: 'rgba(200,137,10,0.06)', border: '1px solid rgba(200,137,10,0.2)' }}>
                            <i className="bi bi-gift-fill text-warning fs-3"></i>
                            <div>
                                <strong className="text-white d-block" style={{ fontSize: '12px' }}>14-Day Free Trial</strong>
                                <small className="text-muted" style={{ fontSize: '10px' }}>Full access, basic plan features.</small>
                            </div>
                        </div>
                    </div>

                    {/* Right Form Panel */}
                    <div className="col-md-8 p-4 p-md-5">
                        <div className="d-flex justify-content-between mb-4 bg-dark border border-secondary rounded-3 p-1">
                            <Link to="/login" className="btn btn-link text-decoration-none text-muted flex-grow-1 fw-bold">
                                <i className="bi bi-box-arrow-in-right me-1"></i> Sign In
                            </Link>
                            <button className="btn btn-warning flex-grow-1 text-dark fw-bold rounded-2">
                                <i className="bi bi-person-plus me-1"></i> Free Trial
                            </button>
                        </div>

                        <div className="mb-4">
                            <h3 className="fw-bold" style={{ fontFamily: "'Outfit', sans-serif" }}>Start your free trial ✨</h3>
                            <p className="text-muted">Set up your business in under 2 minutes</p>
                        </div>

                        {apiError && (
                            <div className="alert alert-danger d-flex align-items-center gap-2 border-0 bg-opacity-10 bg-danger text-danger rounded-3" role="alert">
                                <i className="bi bi-exclamation-triangle-fill"></i>
                                <div>{apiError}</div>
                            </div>
                        )}

                        <form onSubmit={handleSubmit} noValidate style={{ maxHeight: '480px', overflowY: 'auto', paddingRight: '10px' }}>
                            
                            {/* Business Details Section */}
                            <div className="text-warning text-uppercase fw-bold mb-3 d-flex align-items-center gap-2" style={{ fontSize: '11px', letterSpacing: '0.05em' }}>
                                <i className="bi bi-shop"></i> Business Details
                                <hr className="flex-grow-1 border-secondary opacity-25" />
                            </div>

                            <div className="row">
                                <div className="col-md-12 mb-3">
                                    <label className="form-label text-muted" style={{ fontSize: '11px' }}>Business Name</label>
                                    <input 
                                        type="text" 
                                        className={`form-control bg-dark text-white border-secondary ${errors.company_name ? 'is-invalid' : ''}`}
                                        placeholder="Sri Murugan Stores"
                                        id="company_name"
                                        value={formData.company_name}
                                        onChange={handleInputChange}
                                        required
                                    />
                                    {errors.company_name && <div className="invalid-feedback">{errors.company_name}</div>}
                                </div>

                                <div className="col-md-6 mb-3">
                                    <label className="form-label text-muted" style={{ fontSize: '11px' }}>Business Type</label>
                                    <select 
                                        className={`form-select bg-dark text-white border-secondary ${errors.company_type ? 'is-invalid' : ''}`}
                                        id="company_type"
                                        value={formData.company_type}
                                        onChange={handleInputChange}
                                        required
                                    >
                                        <option value="">Select type...</option>
                                        <option value="gold_loan">Gold Loan</option>
                                        <option value="textile">Textile Shop</option>
                                        <option value="medical">Medical Shop</option>
                                        <option value="restaurant">Restaurant</option>
                                        <option value="grocery">Grocery Store</option>
                                        <option value="chit">Chit Fund</option>
                                        <option value="auto">Auto Spare Parts</option>
                                    </select>
                                    {errors.company_type && <div className="invalid-feedback">{errors.company_type}</div>}
                                </div>

                                <div className="col-md-6 mb-3">
                                    <label className="form-label text-muted" style={{ fontSize: '11px' }}>Business Phone</label>
                                    <input 
                                        type="tel" 
                                        className={`form-control bg-dark text-white border-secondary ${errors.company_phone ? 'is-invalid' : ''}`}
                                        placeholder="9876543210"
                                        id="company_phone"
                                        maxLength="10"
                                        value={formData.company_phone}
                                        onChange={handleInputChange}
                                        required
                                    />
                                    {errors.company_phone && <div className="invalid-feedback">{errors.company_phone}</div>}
                                </div>

                                <div className="col-md-12 mb-3">
                                    <label className="form-label text-muted" style={{ fontSize: '11px' }}>Business Email</label>
                                    <input 
                                        type="email" 
                                        className={`form-control bg-dark text-white border-secondary ${errors.company_email ? 'is-invalid' : ''}`}
                                        placeholder="business@example.com"
                                        id="company_email"
                                        value={formData.company_email}
                                        onChange={handleInputChange}
                                        required
                                    />
                                    {errors.company_email && <div className="invalid-feedback">{errors.company_email}</div>}
                                </div>

                                <div className="col-md-6 mb-3">
                                    <label className="form-label text-muted" style={{ fontSize: '11px' }}>GST Number (Optional)</label>
                                    <input 
                                        type="text" 
                                        className={`form-control bg-dark text-white border-secondary ${errors.gst_no ? 'is-invalid' : ''}`}
                                        placeholder="33ABCDE1234F1Z5"
                                        id="gst_no"
                                        maxLength="20"
                                        style={{ textTransform: 'uppercase' }}
                                        value={formData.gst_no}
                                        onChange={handleInputChange}
                                    />
                                </div>

                                <div className="col-md-6 mb-3">
                                    <label className="form-label text-muted" style={{ fontSize: '11px' }}>Address (Optional)</label>
                                    <input 
                                        type="text" 
                                        className="form-control bg-dark text-white border-secondary"
                                        placeholder="Chennai, Tamil Nadu"
                                        id="address"
                                        value={formData.address}
                                        onChange={handleInputChange}
                                    />
                                </div>
                            </div>

                            {/* Owner details */}
                            <div className="text-warning text-uppercase fw-bold mb-3 mt-3 d-flex align-items-center gap-2" style={{ fontSize: '11px', letterSpacing: '0.05em' }}>
                                <i className="bi bi-person-badge"></i> Admin User Account
                                <hr className="flex-grow-1 border-secondary opacity-25" />
                            </div>

                            <div className="row">
                                <div className="col-md-6 mb-3">
                                    <label className="form-label text-muted" style={{ fontSize: '11px' }}>Your Name</label>
                                    <input 
                                        type="text" 
                                        className={`form-control bg-dark text-white border-secondary ${errors.name ? 'is-invalid' : ''}`}
                                        placeholder="Murugan K"
                                        id="name"
                                        value={formData.name}
                                        onChange={handleInputChange}
                                        required
                                    />
                                    {errors.name && <div className="invalid-feedback">{errors.name}</div>}
                                </div>

                                <div className="col-md-6 mb-3">
                                    <label className="form-label text-muted" style={{ fontSize: '11px' }}>Your Phone</label>
                                    <input 
                                        type="tel" 
                                        className={`form-control bg-dark text-white border-secondary ${errors.phone ? 'is-invalid' : ''}`}
                                        placeholder="9876543210"
                                        id="phone"
                                        maxLength="10"
                                        value={formData.phone}
                                        onChange={handleInputChange}
                                        required
                                    />
                                    {errors.phone && <div className="invalid-feedback">{errors.phone}</div>}
                                </div>

                                <div className="col-md-12 mb-3">
                                    <label className="form-label text-muted" style={{ fontSize: '11px' }}>Login Email</label>
                                    <input 
                                        type="email" 
                                        className={`form-control bg-dark text-white border-secondary ${errors.email ? 'is-invalid' : ''}`}
                                        placeholder="you@example.com"
                                        id="email"
                                        value={formData.email}
                                        onChange={handleInputChange}
                                        required
                                    />
                                    {errors.email && <div className="invalid-feedback">{errors.email}</div>}
                                </div>

                                <div className="col-md-6 mb-3">
                                    <label className="form-label text-muted" style={{ fontSize: '11px' }}>Password</label>
                                    <div className="input-group">
                                        <input 
                                            type={showPassword ? 'text' : 'password'} 
                                            className={`form-control bg-dark text-white border-secondary ${errors.password ? 'is-invalid' : ''}`}
                                            placeholder="Min. 8 characters"
                                            id="password"
                                            value={formData.password}
                                            onChange={handleInputChange}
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

                                <div className="col-md-6 mb-3">
                                    <label className="form-label text-muted" style={{ fontSize: '11px' }}>Confirm Password</label>
                                    <input 
                                        type="password" 
                                        className={`form-control bg-dark text-white border-secondary ${errors.password_confirmation ? 'is-invalid' : ''}`}
                                        placeholder="Repeat password"
                                        id="password_confirmation"
                                        value={formData.password_confirmation}
                                        onChange={handleInputChange}
                                        required
                                    />
                                    {errors.password_confirmation && <div className="invalid-feedback">{errors.password_confirmation}</div>}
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
                                        Creating Account...
                                    </>
                                ) : (
                                    <>
                                        <i className="bi bi-rocket-takeoff"></i>
                                        Start Free Trial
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

export default Register;
