import React, { useState, useEffect } from 'react';
import axios from 'axios';
import { useAuth } from '../../context/AuthContext';

const StaffList = () => {
    const { user } = useAuth();
    const [staffList, setStaffList] = useState([]);
    const [permissions, setPermissions] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [successMessage, setSuccessMessage] = useState('');

    // Modal forms state
    const [showAddModal, setShowAddModal] = useState(false);
    const [showEditModal, setShowEditModal] = useState(false);
    const [showPermsModal, setShowPermsModal] = useState(false);

    const [selectedStaff, setSelectedStaff] = useState(null);

    // Form fields
    const [formData, setFormData] = useState({
        name: '',
        email: '',
        phone: '',
        password: '',
        role: 'staff'
    });

    const [editData, setEditData] = useState({
        name: '',
        email: '',
        phone: '',
        role: 'staff',
        status: 'active'
    });

    const [selectedPermIds, setSelectedPermIds] = useState([]);
    const [formErrors, setFormErrors] = useState({});
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        fetchStaff();
        fetchSystemPermissions();
    }, []);

    const fetchStaff = async () => {
        try {
            setLoading(true);
            const response = await axios.get('/staff');
            if (response.data.success) {
                setStaffList(response.data.data);
            }
        } catch (e) {
            setError(e.response?.data?.message || 'Failed to load staff list.');
        } finally {
            setLoading(false);
        }
    };

    const fetchSystemPermissions = async () => {
        try {
            const response = await axios.get('/staff/permissions');
            if (response.data.success) {
                setPermissions(response.data.data);
            }
        } catch (e) {
            console.error('Error fetching permissions:', e);
        }
    };

    const handleAddClick = () => {
        setFormData({ name: '', email: '', phone: '', password: '', role: 'staff' });
        setFormErrors({});
        setShowAddModal(true);
    };

    const handleEditClick = (staff) => {
        setSelectedStaff(staff);
        setEditData({
            name: staff.name,
            email: staff.email,
            phone: staff.phone,
            role: staff.role,
            status: staff.status
        });
        setFormErrors({});
        setShowEditModal(true);
    };

    const handlePermsClick = (staff) => {
        setSelectedStaff(staff);
        const permIds = staff.permissions ? staff.permissions.map(p => p.id) : [];
        setSelectedPermIds(permIds);
        setShowPermsModal(true);
    };

    const handleInputChange = (e) => {
        const { id, value } = e.target;
        setFormData(prev => ({ ...prev, [id]: value }));
    };

    const handleEditInputChange = (e) => {
        const { id, value } = e.target;
        setEditData(prev => ({ ...prev, [id]: value }));
    };

    const handleCheckboxChange = (permId) => {
        setSelectedPermIds(prev => 
            prev.includes(permId) 
                ? prev.filter(id => id !== permId) 
                : [...prev, permId]
        );
    };

    const validateForm = (data, isEdit = false) => {
        const errors = {};
        if (!data.name) errors.name = 'Name is required.';
        if (!data.email) {
            errors.email = 'Email is required.';
        } else if (!/\S+@\S+\.\S+/.test(data.email)) {
            errors.email = 'Invalid email address.';
        }
        if (!data.phone) {
            errors.phone = 'Phone number is required.';
        } else if (!/^\d{10}$/.test(data.phone)) {
            errors.phone = 'Phone number must be exactly 10 digits.';
        }
        if (!isEdit && !data.password) {
            errors.password = 'Password is required.';
        } else if (!isEdit && data.password.length < 8) {
            errors.password = 'Password must be at least 8 characters.';
        }
        setFormErrors(errors);
        return Object.keys(errors).length === 0;
    };

    const handleAddStaffSubmit = async (e) => {
        e.preventDefault();
        if (!validateForm(formData)) return;

        setSaving(true);
        try {
            const response = await axios.post('/staff', formData);
            if (response.data.success) {
                setSuccessMessage('Staff member added successfully!');
                setShowAddModal(false);
                fetchStaff();
            }
        } catch (err) {
            if (err.response?.data?.errors) {
                const mapped = {};
                Object.keys(err.response.data.errors).forEach(k => {
                    mapped[k] = err.response.data.errors[k][0];
                });
                setFormErrors(mapped);
            } else {
                setError(err.response?.data?.message || 'Failed to add staff.');
            }
        } finally {
            setSaving(false);
        }
    };

    const handleEditStaffSubmit = async (e) => {
        e.preventDefault();
        if (!validateForm(editData, true)) return;

        setSaving(true);
        try {
            const response = await axios.put(`/staff/${selectedStaff.id}`, editData);
            if (response.data.success) {
                setSuccessMessage('Staff details updated successfully!');
                setShowEditModal(false);
                fetchStaff();
            }
        } catch (err) {
            if (err.response?.data?.errors) {
                const mapped = {};
                Object.keys(err.response.data.errors).forEach(k => {
                    mapped[k] = err.response.data.errors[k][0];
                });
                setFormErrors(mapped);
            } else {
                setError(err.response?.data?.message || 'Failed to update staff.');
            }
        } finally {
            setSaving(false);
        }
    };

    const handleSavePermissions = async () => {
        setSaving(true);
        try {
            const response = await axios.put(`/staff/${selectedStaff.id}/permissions`, {
                permissions: selectedPermIds
            });
            if (response.data.success) {
                setSuccessMessage('Permissions updated successfully!');
                setShowPermsModal(false);
                fetchStaff();
            }
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to update permissions.');
        } finally {
            setSaving(false);
        }
    };

    const handleDeleteStaff = async (id) => {
        if (!confirm('Are you sure you want to delete this staff member?')) return;

        try {
            const response = await axios.delete(`/staff/${id}`);
            if (response.data.success) {
                setSuccessMessage('Staff member deleted successfully.');
                fetchStaff();
            }
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to delete staff member.');
        }
    };

    // Group permissions by module helper
    const groupedPermissions = permissions.reduce((acc, perm) => {
        if (!acc[perm.module]) {
            acc[perm.module] = [];
        }
        acc[perm.module].push(perm);
        return acc;
    }, {});

    return (
        <div className="container-fluid py-2">
            
            {/* Header */}
            <div className="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom" style={{ borderColor: 'var(--border-color)' }}>
                <div>
                    <h3 className="fw-bold m-0">
                        <i className="bi bi-people-fill text-warning me-2"></i> Manage Staff
                    </h3>
                    <small className="text-secondary">Create employee accounts and assign access permissions</small>
                </div>
                <button onClick={handleAddClick} className="btn btn-warning fw-semibold text-dark d-flex align-items-center gap-2">
                    <i className="bi bi-person-plus-fill"></i> Add Staff User
                </button>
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

            {/* Loading / Content */}
            {loading ? (
                <div className="d-flex align-items-center justify-content-center py-5">
                    <div className="spinner-border text-warning" role="status">
                        <span className="visually-hidden">Loading staff list...</span>
                    </div>
                </div>
            ) : staffList.length === 0 ? (
                <div className="card card-premium text-center p-5">
                    <i className="bi bi-people text-muted mb-3" style={{ fontSize: '48px' }}></i>
                    <h4>No staff accounts found</h4>
                    <p className="text-muted mb-4">You have not created any staff accounts for your business yet.</p>
                    <button onClick={handleAddClick} className="btn btn-warning fw-semibold text-dark mx-auto d-flex align-items-center gap-2" style={{ width: 'max-content' }}>
                        <i className="bi bi-person-plus-fill"></i> Create First Staff Account
                    </button>
                </div>
            ) : (
                <div className="table-responsive card card-premium p-3">
                    <table className="table table-hover align-middle m-0" style={{ color: 'var(--text-primary)' }}>
                        <thead>
                            <tr style={{ borderColor: 'var(--border-color)', color: 'var(--text-secondary)' }}>
                                <th style={{ fontSize: '0.85rem' }}>Name</th>
                                <th style={{ fontSize: '0.85rem' }}>Email</th>
                                <th style={{ fontSize: '0.85rem' }}>Phone</th>
                                <th style={{ fontSize: '0.85rem' }}>Role</th>
                                <th style={{ fontSize: '0.85rem' }}>Status</th>
                                <th style={{ fontSize: '0.85rem' }} className="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            {staffList.map(staff => (
                                <tr key={staff.id} style={{ borderColor: 'var(--border-color)' }}>
                                    <td>
                                        <div className="d-flex align-items-center gap-2">
                                            <div className="d-flex align-items-center justify-content-center bg-warning bg-opacity-10 rounded-circle" style={{ width: '32px', height: '32px' }}>
                                                <i className="bi bi-person-fill text-warning"></i>
                                            </div>
                                            <strong className="text-white" style={{ color: 'var(--text-primary) !important' }}>{staff.name}</strong>
                                        </div>
                                    </td>
                                    <td>{staff.email}</td>
                                    <td>{staff.phone}</td>
                                    <td>
                                        <span className={`badge ${staff.role === 'admin' ? 'bg-danger text-light' : 'bg-secondary text-light'}`}>
                                            {staff.role === 'admin' ? 'Company Admin' : 'Staff'}
                                        </span>
                                    </td>
                                    <td>
                                        <span className={`badge ${staff.status === 'active' ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-10 text-muted'}`}>
                                            {staff.status === 'active' ? 'Active' : 'Inactive'}
                                        </span>
                                    </td>
                                    <td className="text-end">
                                        <div className="d-flex justify-content-end gap-2">
                                            {staff.role === 'staff' && (
                                                <button onClick={() => handlePermsClick(staff)} className="btn btn-sm btn-outline-warning d-flex align-items-center gap-1">
                                                    <i className="bi bi-shield-lock-fill"></i> Permissions
                                                </button>
                                            )}
                                            <button onClick={() => handleEditClick(staff)} className="btn btn-sm btn-outline-secondary" style={{ color: 'var(--text-secondary)', borderColor: 'var(--border-color)' }}>
                                                <i className="bi bi-pencil-square"></i>
                                            </button>
                                            <button onClick={() => handleDeleteStaff(staff.id)} className="btn btn-sm btn-outline-danger">
                                                <i className="bi bi-trash3-fill"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            {/* ────────── ADD STAFF MODAL ────────── */}
            {showAddModal && (
                <div className="modal fade show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1060 }}>
                    <div className="modal-dialog modal-dialog-centered">
                        <div className="modal-content card-premium">
                            <div className="modal-header" style={{ borderColor: 'var(--border-color)' }}>
                                <h5 className="modal-title fw-bold"><i className="bi bi-person-plus-fill text-warning me-2"></i> Add Staff Account</h5>
                                <button type="button" className="btn btn-sm text-secondary" onClick={() => setShowAddModal(false)}>
                                    <i className="bi bi-x-lg fs-5"></i>
                                </button>
                            </div>
                            <form onSubmit={handleAddStaffSubmit}>
                                <div className="modal-body">
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Full Name</label>
                                        <input type="text" id="name" className={`form-control ${formErrors.name ? 'is-invalid' : ''}`} placeholder="Karthik R" value={formData.name} onChange={handleInputChange} />
                                        {formErrors.name && <div className="invalid-feedback">{formErrors.name}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Login Email</label>
                                        <input type="email" id="email" className={`form-control ${formErrors.email ? 'is-invalid' : ''}`} placeholder="karthik@mybusiness.com" value={formData.email} onChange={handleInputChange} />
                                        {formErrors.email && <div className="invalid-feedback">{formErrors.email}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Mobile Number</label>
                                        <input type="tel" id="phone" maxLength="10" className={`form-control ${formErrors.phone ? 'is-invalid' : ''}`} placeholder="9876543210" value={formData.phone} onChange={handleInputChange} />
                                        {formErrors.phone && <div className="invalid-feedback">{formErrors.phone}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Password</label>
                                        <input type="password" id="password" className={`form-control ${formErrors.password ? 'is-invalid' : ''}`} placeholder="Min. 8 characters" value={formData.password} onChange={handleInputChange} />
                                        {formErrors.password && <div className="invalid-feedback">{formErrors.password}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">System Role</label>
                                        <select id="role" className="form-select" value={formData.role} onChange={handleInputChange}>
                                            <option value="staff">Staff User (Restricted Permissions)</option>
                                            <option value="admin">Company Admin (Full Access)</option>
                                        </select>
                                    </div>
                                </div>
                                <div className="modal-footer" style={{ borderColor: 'var(--border-color)' }}>
                                    <button type="button" className="btn btn-outline-secondary" onClick={() => setShowAddModal(false)}>Cancel</button>
                                    <button type="submit" className="btn btn-warning fw-semibold text-dark" disabled={saving}>
                                        {saving ? 'Creating...' : 'Create Account'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            )}

            {/* ────────── EDIT STAFF MODAL ────────── */}
            {showEditModal && (
                <div className="modal fade show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1060 }}>
                    <div className="modal-dialog modal-dialog-centered">
                        <div className="modal-content card-premium">
                            <div className="modal-header" style={{ borderColor: 'var(--border-color)' }}>
                                <h5 className="modal-title fw-bold"><i className="bi bi-pencil-square text-warning me-2"></i> Edit Staff Account</h5>
                                <button type="button" className="btn btn-sm text-secondary" onClick={() => setShowEditModal(false)}>
                                    <i className="bi bi-x-lg fs-5"></i>
                                </button>
                            </div>
                            <form onSubmit={handleEditStaffSubmit}>
                                <div className="modal-body">
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Full Name</label>
                                        <input type="text" id="name" className={`form-control ${formErrors.name ? 'is-invalid' : ''}`} value={editData.name} onChange={handleEditInputChange} />
                                        {formErrors.name && <div className="invalid-feedback">{formErrors.name}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Login Email</label>
                                        <input type="email" id="email" className={`form-control ${formErrors.email ? 'is-invalid' : ''}`} value={editData.email} onChange={handleEditInputChange} />
                                        {formErrors.email && <div className="invalid-feedback">{formErrors.email}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Mobile Number</label>
                                        <input type="tel" id="phone" maxLength="10" className={`form-control ${formErrors.phone ? 'is-invalid' : ''}`} value={editData.phone} onChange={handleEditInputChange} />
                                        {formErrors.phone && <div className="invalid-feedback">{formErrors.phone}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">System Role</label>
                                        <select id="role" className="form-select" value={editData.role} onChange={handleEditInputChange}>
                                            <option value="staff">Staff User</option>
                                            <option value="admin">Company Admin</option>
                                        </select>
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Status</label>
                                        <select id="status" className="form-select" value={editData.status} onChange={handleEditInputChange}>
                                            <option value="active">Active (Can Login)</option>
                                            <option value="inactive">Inactive (Blocked)</option>
                                        </select>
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

            {/* ────────── PERMISSIONS MODAL ────────── */}
            {showPermsModal && (
                <div className="modal fade show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1060 }}>
                    <div className="modal-dialog modal-dialog-centered modal-lg">
                        <div className="modal-content card-premium">
                            <div className="modal-header" style={{ borderColor: 'var(--border-color)' }}>
                                <h5 className="modal-title fw-bold">
                                    <i className="bi bi-shield-lock-fill text-warning me-2"></i> Manage Permissions: {selectedStaff?.name}
                                </h5>
                                <button type="button" className="btn-sm btn text-secondary" onClick={() => setShowPermsModal(false)}>
                                    <i className="bi bi-x-lg fs-5"></i>
                                </button>
                            </div>
                            <div className="modal-body" style={{ maxHeight: '450px', overflowY: 'auto' }}>
                                <p className="text-secondary small mb-4">Toggle switches to configure the employee's authorization boundary.</p>
                                
                                <div className="row g-3">
                                    {Object.keys(groupedPermissions).map(module => (
                                        <div key={module} className="col-md-6">
                                            <div className="card h-100 p-3" style={{ backgroundColor: 'rgba(255,255,255,0.02)', border: '1px solid var(--border-color)', borderRadius: 'var(--radius-sm)' }}>
                                                <h6 className="text-warning text-uppercase fw-bold border-bottom pb-2 mb-3 text-capitalize" style={{ fontSize: '12px', borderColor: 'var(--border-color)' }}>
                                                    {module}
                                                </h6>
                                                <div className="d-flex flex-column gap-2">
                                                    {groupedPermissions[module].map(perm => (
                                                        <div key={perm.id} className="form-check form-switch">
                                                            <input 
                                                                className="form-check-input animate-switch" 
                                                                type="checkbox" 
                                                                role="switch" 
                                                                id={`perm_${perm.id}`}
                                                                checked={selectedPermIds.includes(perm.id)}
                                                                onChange={() => handleCheckboxChange(perm.id)}
                                                            />
                                                            <label className="form-check-label text-secondary small" htmlFor={`perm_${perm.id}`} style={{ cursor: 'pointer' }}>
                                                                {perm.display_name}
                                                            </label>
                                                        </div>
                                                    ))}
                                                </div>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                            <div className="modal-footer" style={{ borderColor: 'var(--border-color)' }}>
                                <button type="button" className="btn btn-outline-secondary" onClick={() => setShowPermsModal(false)}>Cancel</button>
                                <button type="button" onClick={handleSavePermissions} className="btn btn-warning fw-semibold text-dark" disabled={saving}>
                                    {saving ? 'Saving...' : 'Save Permissions'}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}

        </div>
    );
};

export default StaffList;
