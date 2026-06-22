import React, { useState, useEffect } from 'react';
import axios from 'axios';
import { useAuth } from '../../context/AuthContext';

const CustomerList = () => {
    const { user } = useAuth();
    const [customers, setCustomers] = useState([]);
    const [pagination, setPagination] = useState({
        current_page: 1,
        last_page: 1,
        total: 0,
        per_page: 10
    });
    const [search, setSearch] = useState('');
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [successMessage, setSuccessMessage] = useState('');

    // Modal view states
    const [showAddModal, setShowAddModal] = useState(false);
    const [showEditModal, setShowEditModal] = useState(false);
    const [showViewModal, setShowViewModal] = useState(false);

    const [selectedCustomer, setSelectedCustomer] = useState(null);

    // Form inputs state
    const [formData, setFormData] = useState({
        name: '',
        phone: '',
        email: '',
        address: '',
        aadhaar: ''
    });
    const [photoFile, setPhotoFile] = useState(null);
    const [photoPreview, setPhotoPreview] = useState(null);

    const [formErrors, setFormErrors] = useState({});
    const [saving, setSaving] = useState(false);

    // Permission check helper
    const hasPermission = (permission) => {
        if (!user) return false;
        if (user.role === 'admin' || user.role === 'super_admin') return true;
        return user.permissions?.includes(permission) || false;
    };

    useEffect(() => {
        if (hasPermission('customers.read')) {
            fetchCustomers(1);
        }
    }, [search]);

    const fetchCustomers = async (page = 1) => {
        try {
            setLoading(true);
            const response = await axios.get('/customers', {
                params: {
                    page,
                    search,
                    per_page: 10
                }
            });
            if (response.data.success) {
                setCustomers(response.data.data.data);
                setPagination({
                    current_page: response.data.data.current_page,
                    last_page: response.data.data.last_page,
                    total: response.data.data.total,
                    per_page: response.data.data.per_page
                });
            }
        } catch (e) {
            setError(e.response?.data?.message || 'Failed to fetch customers.');
        } finally {
            setLoading(false);
        }
    };

    const handleSearchChange = (e) => {
        setSearch(e.target.value);
    };

    const handleInputChange = (e) => {
        const { id, value } = e.target;
        setFormData(prev => ({ ...prev, [id]: value }));
    };

    const handlePhotoChange = (e) => {
        const file = e.target.files[0];
        if (file) {
            if (file.size > 2 * 1024 * 1024) {
                setFormErrors(prev => ({ ...prev, photo: 'File size must be less than 2MB.' }));
                return;
            }
            setPhotoFile(file);
            setPhotoPreview(URL.createObjectURL(file));
            setFormErrors(prev => ({ ...prev, photo: null }));
        }
    };

    const resetForm = () => {
        setFormData({
            name: '',
            phone: '',
            email: '',
            address: '',
            aadhaar: ''
        });
        setPhotoFile(null);
        setPhotoPreview(null);
        setFormErrors({});
    };

    const handleAddClick = () => {
        resetForm();
        setShowAddModal(true);
    };

    const handleEditClick = (customer) => {
        setSelectedCustomer(customer);
        setFormData({
            name: customer.name,
            phone: customer.phone,
            email: customer.email || '',
            address: customer.address || '',
            aadhaar: customer.aadhaar || ''
        });
        setPhotoFile(null);
        setPhotoPreview(customer.photo_url || null);
        setFormErrors({});
        setShowEditModal(true);
    };

    const handleViewClick = (customer) => {
        setSelectedCustomer(customer);
        setShowViewModal(true);
    };

    const validateForm = () => {
        const errors = {};
        if (!formData.name.trim()) errors.name = 'Name is required.';
        if (!formData.phone.trim()) {
            errors.phone = 'Phone number is required.';
        } else if (!/^\d{10,15}$/.test(formData.phone)) {
            errors.phone = 'Phone must be between 10 and 15 digits.';
        }
        if (formData.email && !/\S+@\S+\.\S+/.test(formData.email)) {
            errors.email = 'Invalid email address.';
        }
        if (formData.aadhaar && !/^\d{12}$/.test(formData.aadhaar)) {
            errors.aadhaar = 'Aadhaar card number must be exactly 12 digits.';
        }
        setFormErrors(errors);
        return Object.keys(errors).length === 0;
    };

    const handleSubmitAdd = async (e) => {
        e.preventDefault();
        if (!validateForm()) return;

        setSaving(true);
        try {
            const data = new FormData();
            data.append('name', formData.name);
            data.append('phone', formData.phone);
            data.append('email', formData.email);
            data.append('address', formData.address);
            data.append('aadhaar', formData.aadhaar);
            if (photoFile) {
                data.append('photo', photoFile);
            }

            const response = await axios.post('/customers', data, {
                headers: {
                    'Content-Type': 'multipart/form-data'
                }
            });

            if (response.data.success) {
                setSuccessMessage('Customer registered successfully!');
                setShowAddModal(false);
                fetchCustomers(1);
            }
        } catch (err) {
            if (err.response?.data?.errors) {
                const errors = {};
                Object.keys(err.response.data.errors).forEach(key => {
                    errors[key] = err.response.data.errors[key][0];
                });
                setFormErrors(errors);
            } else {
                setError(err.response?.data?.message || 'Failed to register customer.');
            }
        } finally {
            setSaving(false);
        }
    };

    const handleSubmitEdit = async (e) => {
        e.preventDefault();
        if (!validateForm()) return;

        setSaving(true);
        try {
            const data = new FormData();
            data.append('_method', 'PUT'); // Laravel request method spoofing for multipart data
            data.append('name', formData.name);
            data.append('phone', formData.phone);
            data.append('email', formData.email);
            data.append('address', formData.address);
            data.append('aadhaar', formData.aadhaar);
            if (photoFile) {
                data.append('photo', photoFile);
            }

            const response = await axios.post(`/customers/${selectedCustomer.id}`, data, {
                headers: {
                    'Content-Type': 'multipart/form-data'
                }
            });

            if (response.data.success) {
                setSuccessMessage('Customer details updated successfully!');
                setShowEditModal(false);
                fetchCustomers(pagination.current_page);
            }
        } catch (err) {
            if (err.response?.data?.errors) {
                const errors = {};
                Object.keys(err.response.data.errors).forEach(key => {
                    errors[key] = err.response.data.errors[key][0];
                });
                setFormErrors(errors);
            } else {
                setError(err.response?.data?.message || 'Failed to update customer details.');
            }
        } finally {
            setSaving(false);
        }
    };

    const handleDeleteClick = async (id) => {
        if (!confirm('Are you sure you want to delete this customer? All historical links will be preserved but the profile will be removed.')) return;

        try {
            const response = await axios.delete(`/customers/${id}`);
            if (response.data.success) {
                setSuccessMessage('Customer profile deleted successfully.');
                fetchCustomers(pagination.current_page);
            }
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to delete customer.');
        }
    };

    // Render Access Denied if user lacks permission
    if (!hasPermission('customers.read')) {
        return (
            <div className="container py-5">
                <div className="card card-premium text-center p-5">
                    <i className="bi bi-shield-slash-fill text-danger mb-3" style={{ fontSize: '48px' }}></i>
                    <h3 className="fw-bold">Access Denied</h3>
                    <p className="text-muted">You do not have permission to view the Customer Directory. Please contact your administrator.</p>
                </div>
            </div>
        );
    }

    return (
        <div className="container-fluid py-2">
            
            {/* Header section */}
            <div className="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 pb-3 border-bottom gap-3" style={{ borderColor: 'var(--border-color)' }}>
                <div>
                    <h3 className="fw-bold mb-1">
                        <i className="bi bi-people-fill text-warning me-2"></i> Customer Directory
                    </h3>
                    <small className="text-secondary">Manage gold loan borrowers, chit group subscribers, and retail customers</small>
                </div>
                {hasPermission('customers.create') && (
                    <button onClick={handleAddClick} className="btn btn-warning fw-semibold text-dark d-flex align-items-center gap-2">
                        <i className="bi bi-person-plus-fill"></i> Add Customer
                    </button>
                )}
            </div>

            {/* Alerts */}
            {successMessage && (
                <div className="alert alert-success alert-dismissible fade show border-0 bg-success bg-opacity-10 text-success rounded-3 mb-4" role="alert">
                    <i className="bi bi-check-circle-fill me-2"></i> {successMessage}
                    <button type="button" className="btn-close" style={{ filter: 'var(--theme-filter, none)' }} onClick={() => setSuccessMessage('')}></button>
                </div>
            )}

            {error && (
                <div className="alert alert-danger alert-dismissible fade show border-0 bg-danger bg-opacity-10 text-danger rounded-3 mb-4" role="alert">
                    <i className="bi bi-exclamation-triangle-fill me-2"></i> {error}
                    <button type="button" className="btn-close" style={{ filter: 'var(--theme-filter, none)' }} onClick={() => setError('')}></button>
                </div>
            )}

            {/* Filters / Search Bar */}
            <div className="card card-premium p-3 mb-4">
                <div className="row g-2 align-items-center">
                    <div className="col-12 col-md-6">
                        <div className="input-group">
                            <span className="input-group-text bg-transparent border-end-0 text-muted" style={{ borderColor: 'var(--border-color)' }}>
                                <i className="bi bi-search"></i>
                            </span>
                            <input 
                                type="text" 
                                className="form-control border-start-0" 
                                placeholder="Search by name, phone, email, Aadhaar..." 
                                value={search}
                                onChange={handleSearchChange}
                            />
                            {search && (
                                <button className="btn btn-outline-secondary border-start-0 border-end-0" type="button" onClick={() => setSearch('')} style={{ borderColor: 'var(--border-color)' }}>
                                    <i className="bi bi-x"></i>
                                </button>
                            )}
                        </div>
                    </div>
                    <div className="col-6 col-md-3 ms-auto text-end">
                        <span className="text-secondary small">Total Customers: <strong>{pagination.total}</strong></span>
                    </div>
                </div>
            </div>

            {/* Customer List table */}
            {loading ? (
                <div className="d-flex align-items-center justify-content-center py-5">
                    <div className="spinner-border text-warning" role="status">
                        <span className="visually-hidden">Loading customers...</span>
                    </div>
                </div>
            ) : customers.length === 0 ? (
                <div className="card card-premium text-center p-5">
                    <i className="bi bi-people text-muted mb-3" style={{ fontSize: '48px' }}></i>
                    <h4>No customers found</h4>
                    <p className="text-muted mb-4">No records match your search query or you haven't added any customers yet.</p>
                    {hasPermission('customers.create') && (
                        <button onClick={handleAddClick} className="btn btn-warning fw-semibold text-dark mx-auto d-flex align-items-center gap-2" style={{ width: 'max-content' }}>
                            <i className="bi bi-person-plus-fill"></i> Add First Customer
                        </button>
                    )}
                </div>
            ) : (
                <>
                    <div className="table-responsive card card-premium p-3 mb-4">
                        <table className="table table-hover align-middle m-0" style={{ color: 'var(--text-primary)' }}>
                            <thead>
                                <tr style={{ borderColor: 'var(--border-color)', color: 'var(--text-secondary)' }}>
                                    <th style={{ fontSize: '0.85rem' }}>Avatar</th>
                                    <th style={{ fontSize: '0.85rem' }}>Name</th>
                                    <th style={{ fontSize: '0.85rem' }}>Phone</th>
                                    <th style={{ fontSize: '0.85rem' }}>Email</th>
                                    <th style={{ fontSize: '0.85rem' }}>Aadhaar</th>
                                    <th style={{ fontSize: '0.85rem' }} className="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {customers.map(cust => (
                                    <tr key={cust.id} style={{ borderColor: 'var(--border-color)' }}>
                                        <td>
                                            {cust.photo_url ? (
                                                <img 
                                                    src={cust.photo_url} 
                                                    alt={cust.name} 
                                                    className="rounded-circle border"
                                                    style={{ width: '36px', height: '36px', objectFit: 'cover', borderColor: 'var(--border-color)' }}
                                                />
                                            ) : (
                                                <div className="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center fw-bold" style={{ width: '36px', height: '36px', fontSize: '14px' }}>
                                                    {cust.name.substring(0, 1).toUpperCase()}
                                                </div>
                                            )}
                                        </td>
                                        <td>
                                            <strong className="text-white" style={{ color: 'var(--text-primary) !important' }}>{cust.name}</strong>
                                        </td>
                                        <td>{cust.phone}</td>
                                        <td className="text-muted">{cust.email || '-'}</td>
                                        <td className="text-muted font-monospace">{cust.aadhaar ? `XXXX-XXXX-${cust.aadhaar.slice(-4)}` : '-'}</td>
                                        <td className="text-end">
                                            <div className="d-flex justify-content-end gap-2">
                                                <button onClick={() => handleViewClick(cust)} className="btn btn-sm btn-outline-secondary" style={{ color: 'var(--text-secondary)', borderColor: 'var(--border-color)' }}>
                                                    <i className="bi bi-eye"></i> View
                                                </button>
                                                {hasPermission('customers.update') && (
                                                    <button onClick={() => handleEditClick(cust)} className="btn btn-sm btn-outline-secondary" style={{ color: 'var(--text-secondary)', borderColor: 'var(--border-color)' }}>
                                                        <i className="bi bi-pencil-square"></i>
                                                    </button>
                                                )}
                                                {hasPermission('customers.delete') && (
                                                    <button onClick={() => handleDeleteClick(cust.id)} className="btn btn-sm btn-outline-danger">
                                                        <i className="bi bi-trash3-fill"></i>
                                                    </button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {pagination.last_page > 1 && (
                        <nav className="d-flex justify-content-between align-items-center px-2">
                            <span className="text-secondary small">
                                Page <strong>{pagination.current_page}</strong> of <strong>{pagination.last_page}</strong>
                            </span>
                            <ul className="pagination mb-0 gap-1">
                                <li className={`page-item ${pagination.current_page === 1 ? 'disabled' : ''}`}>
                                    <button 
                                        className="page-link bg-transparent text-secondary border-secondary" 
                                        onClick={() => fetchCustomers(pagination.current_page - 1)}
                                        disabled={pagination.current_page === 1}
                                        style={{ borderColor: 'var(--border-color) !important' }}
                                    >
                                        Previous
                                    </button>
                                </li>
                                <li className={`page-item ${pagination.current_page === pagination.last_page ? 'disabled' : ''}`}>
                                    <button 
                                        className="page-link bg-transparent text-secondary border-secondary" 
                                        onClick={() => fetchCustomers(pagination.current_page + 1)}
                                        disabled={pagination.current_page === pagination.last_page}
                                        style={{ borderColor: 'var(--border-color) !important' }}
                                    >
                                        Next
                                    </button>
                                </li>
                            </ul>
                        </nav>
                    )}
                </>
            )}

            {/* ────────── ADD CUSTOMER MODAL ────────── */}
            {showAddModal && (
                <div className="modal fade show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1060 }}>
                    <div className="modal-dialog modal-dialog-centered">
                        <div className="modal-content card-premium">
                            <div className="modal-header" style={{ borderColor: 'var(--border-color)' }}>
                                <h5 className="modal-title fw-bold"><i className="bi bi-person-plus-fill text-warning me-2"></i> Add Customer Profile</h5>
                                <button type="button" className="btn btn-sm text-secondary" onClick={() => setShowAddModal(false)}>
                                    <i className="bi bi-x-lg fs-5"></i>
                                </button>
                            </div>
                            <form onSubmit={handleSubmitAdd}>
                                <div className="modal-body" style={{ maxHeight: '450px', overflowY: 'auto' }}>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Customer Name *</label>
                                        <input type="text" id="name" className={`form-control ${formErrors.name ? 'is-invalid' : ''}`} placeholder="Ramanathan M" value={formData.name} onChange={handleInputChange} />
                                        {formErrors.name && <div className="invalid-feedback">{formErrors.name}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Mobile Number *</label>
                                        <input type="tel" id="phone" className={`form-control ${formErrors.phone ? 'is-invalid' : ''}`} placeholder="9845012345" value={formData.phone} onChange={handleInputChange} />
                                        {formErrors.phone && <div className="invalid-feedback">{formErrors.phone}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Email Address</label>
                                        <input type="email" id="email" className={`form-control ${formErrors.email ? 'is-invalid' : ''}`} placeholder="ramanathan@gmail.com" value={formData.email} onChange={handleInputChange} />
                                        {formErrors.email && <div className="invalid-feedback">{formErrors.email}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Aadhaar Card (12 Digits)</label>
                                        <input type="text" id="aadhaar" maxLength="12" className={`form-control ${formErrors.aadhaar ? 'is-invalid' : ''}`} placeholder="123456789012" value={formData.aadhaar} onChange={handleInputChange} />
                                        {formErrors.aadhaar && <div className="invalid-feedback">{formErrors.aadhaar}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Address</label>
                                        <textarea id="address" className="form-control" rows="2" placeholder="12, Main Street, Gandhinagar, Chennai" value={formData.address} onChange={handleInputChange}></textarea>
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Profile Photo (Max 2MB)</label>
                                        <input type="file" id="photo" accept="image/*" className={`form-control ${formErrors.photo ? 'is-invalid' : ''}`} onChange={handlePhotoChange} />
                                        {formErrors.photo && <div className="text-danger small mt-1">{formErrors.photo}</div>}
                                        {photoPreview && (
                                            <div className="mt-2 text-center position-relative border rounded p-2" style={{ borderColor: 'var(--border-color)' }}>
                                                <img src={photoPreview} alt="Preview" style={{ maxHeight: '120px', objectFit: 'contain' }} className="rounded" />
                                                <button type="button" className="btn btn-sm btn-danger position-absolute top-0 end-0 m-2" onClick={() => { setPhotoFile(null); setPhotoPreview(null); }}>
                                                    <i className="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        )}
                                    </div>
                                </div>
                                <div className="modal-footer" style={{ borderColor: 'var(--border-color)' }}>
                                    <button type="button" className="btn btn-outline-secondary" onClick={() => setShowAddModal(false)}>Cancel</button>
                                    <button type="submit" className="btn btn-warning fw-semibold text-dark" disabled={saving}>
                                        {saving ? 'Saving...' : 'Register Customer'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            )}

            {/* ────────── EDIT CUSTOMER MODAL ────────── */}
            {showEditModal && (
                <div className="modal fade show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1060 }}>
                    <div className="modal-dialog modal-dialog-centered">
                        <div className="modal-content card-premium">
                            <div className="modal-header" style={{ borderColor: 'var(--border-color)' }}>
                                <h5 className="modal-title fw-bold"><i className="bi bi-pencil-square text-warning me-2"></i> Edit Customer details</h5>
                                <button type="button" className="btn btn-sm text-secondary" onClick={() => setShowEditModal(false)}>
                                    <i className="bi bi-x-lg fs-5"></i>
                                </button>
                            </div>
                            <form onSubmit={handleSubmitEdit}>
                                <div className="modal-body" style={{ maxHeight: '450px', overflowY: 'auto' }}>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Customer Name *</label>
                                        <input type="text" id="name" className={`form-control ${formErrors.name ? 'is-invalid' : ''}`} value={formData.name} onChange={handleInputChange} />
                                        {formErrors.name && <div className="invalid-feedback">{formErrors.name}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Mobile Number *</label>
                                        <input type="tel" id="phone" className={`form-control ${formErrors.phone ? 'is-invalid' : ''}`} value={formData.phone} onChange={handleInputChange} />
                                        {formErrors.phone && <div className="invalid-feedback">{formErrors.phone}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Email Address</label>
                                        <input type="email" id="email" className={`form-control ${formErrors.email ? 'is-invalid' : ''}`} value={formData.email} onChange={handleInputChange} />
                                        {formErrors.email && <div className="invalid-feedback">{formErrors.email}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Aadhaar Card (12 Digits)</label>
                                        <input type="text" id="aadhaar" maxLength="12" className={`form-control ${formErrors.aadhaar ? 'is-invalid' : ''}`} value={formData.aadhaar} onChange={handleInputChange} />
                                        {formErrors.aadhaar && <div className="invalid-feedback">{formErrors.aadhaar}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Address</label>
                                        <textarea id="address" className="form-control" rows="2" value={formData.address} onChange={handleInputChange}></textarea>
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Replace Photo (Max 2MB)</label>
                                        <input type="file" id="photo" accept="image/*" className={`form-control ${formErrors.photo ? 'is-invalid' : ''}`} onChange={handlePhotoChange} />
                                        {formErrors.photo && <div className="text-danger small mt-1">{formErrors.photo}</div>}
                                        {photoPreview && (
                                            <div className="mt-2 text-center position-relative border rounded p-2" style={{ borderColor: 'var(--border-color)' }}>
                                                <img src={photoPreview} alt="Preview" style={{ maxHeight: '120px', objectFit: 'contain' }} className="rounded" />
                                                <button type="button" className="btn btn-sm btn-danger position-absolute top-0 end-0 m-2" onClick={() => { setPhotoFile(null); setPhotoPreview(null); }}>
                                                    <i className="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        )}
                                    </div>
                                </div>
                                <div className="modal-footer" style={{ borderColor: 'var(--border-color)' }}>
                                    <button type="button" className="btn btn-outline-secondary" onClick={() => setShowEditModal(false)}>Cancel</button>
                                    <button type="submit" className="btn btn-warning fw-semibold text-dark" disabled={saving}>
                                        {saving ? 'Saving...' : 'Save Changes'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            )}

            {/* ────────── VIEW CUSTOMER DETAILS MODAL ────────── */}
            {showViewModal && selectedCustomer && (
                <div className="modal fade show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1060 }}>
                    <div className="modal-dialog modal-dialog-centered">
                        <div className="modal-content card-premium">
                            <div className="modal-header border-0 pb-0">
                                <h5 className="modal-title fw-bold">Customer Profile</h5>
                                <button type="button" className="btn btn-sm text-secondary" onClick={() => setShowViewModal(false)}>
                                    <i className="bi bi-x-lg fs-5"></i>
                                </button>
                            </div>
                            <div className="modal-body pt-0">
                                <div className="text-center mb-4">
                                    {selectedCustomer.photo_url ? (
                                        <img 
                                            src={selectedCustomer.photo_url} 
                                            alt={selectedCustomer.name} 
                                            className="rounded-circle border p-1 mb-2" 
                                            style={{ width: '100px', height: '100px', objectFit: 'cover', borderColor: 'var(--accent) !important' }}
                                        />
                                    ) : (
                                        <div className="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center fw-bold mx-auto mb-2" style={{ width: '100px', height: '100px', fontSize: '32px' }}>
                                            {selectedCustomer.name.substring(0, 1).toUpperCase()}
                                        </div>
                                    )}
                                    <h4 className="fw-bold mb-1 text-white">{selectedCustomer.name}</h4>
                                    <span className="badge bg-secondary bg-opacity-20 text-warning font-monospace">ID: #CUST-{selectedCustomer.id}</span>
                                </div>

                                <div className="d-flex flex-column gap-3">
                                    <div className="border-bottom pb-2" style={{ borderColor: 'var(--border-color)' }}>
                                        <small className="text-muted d-block mb-1">Mobile Number</small>
                                        <span className="text-white fw-semibold">
                                            <i className="bi bi-phone me-2 text-warning"></i>{selectedCustomer.phone}
                                        </span>
                                    </div>
                                    <div className="border-bottom pb-2" style={{ borderColor: 'var(--border-color)' }}>
                                        <small className="text-muted d-block mb-1">Email Address</small>
                                        <span className="text-white">
                                            <i className="bi bi-envelope me-2 text-warning"></i>{selectedCustomer.email || 'Not Provided'}
                                        </span>
                                    </div>
                                    <div className="border-bottom pb-2" style={{ borderColor: 'var(--border-color)' }}>
                                        <small className="text-muted d-block mb-1">Aadhaar UIDAI Number</small>
                                        <span className="text-white font-monospace fw-semibold">
                                            <i className="bi bi-card-heading me-2 text-warning"></i>
                                            {selectedCustomer.aadhaar ? `${selectedCustomer.aadhaar.slice(0, 4)}-${selectedCustomer.aadhaar.slice(4, 8)}-${selectedCustomer.aadhaar.slice(8, 12)}` : 'Not Registered'}
                                        </span>
                                    </div>
                                    <div>
                                        <small className="text-muted d-block mb-1">Residential Address</small>
                                        <span className="text-white" style={{ fontSize: '0.9rem', lineHeight: '1.4' }}>
                                            <i className="bi bi-geo-alt me-2 text-warning"></i>{selectedCustomer.address || 'No Address Logged'}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div className="modal-footer border-0">
                                <button type="button" className="btn btn-warning w-100 fw-semibold text-dark" onClick={() => setShowViewModal(false)}>
                                    Close Profile
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}

        </div>
    );
};

export default CustomerList;
