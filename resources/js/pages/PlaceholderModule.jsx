import React from 'react';
import { Link } from 'react-router-dom';

const PlaceholderModule = ({ title, icon }) => {
    return (
        <div className="container-fluid py-4">
            {/* Header */}
            <div className="d-flex align-items-center gap-3 mb-4">
                <div className="d-flex align-items-center justify-content-center bg-warning bg-opacity-10 text-warning rounded-3" style={{ width: '48px', height: '48px' }}>
                    <i className={`bi ${icon} fs-3`}></i>
                </div>
                <div>
                    <h3 className="mb-0 fw-bold">{title}</h3>
                    <nav aria-label="breadcrumb">
                        <ol className="breadcrumb mb-0" style={{ fontSize: '0.85rem' }}>
                            <li className="breadcrumb-item"><Link to="/dashboard" className="text-warning text-decoration-none">Home</Link></li>
                            <li className="breadcrumb-item active text-muted" aria-current="page">{title}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            {/* Main Premium Card */}
            <div className="card card-premium p-5 text-center">
                <div className="py-5" style={{ maxWidth: '500px', margin: '0 auto' }}>
                    <div className="mb-4 d-inline-flex align-items-center justify-content-center bg-warning bg-opacity-10 text-warning rounded-circle" style={{ width: '96px', height: '96px' }}>
                        <i className={`bi ${icon}`} style={{ fontSize: '48px' }}></i>
                    </div>
                    <h2 className="fw-bold mb-3">Module Under Construction</h2>
                    <p className="text-secondary mb-4">
                        The **{title}** module is currently scheduled for development in an upcoming phase. We are designing it to help you manage your business processes efficiently.
                    </p>
                    <div className="d-flex justify-content-center gap-3">
                        <Link to="/dashboard" className="btn btn-warning px-4 py-2 fw-semibold">
                            <i className="bi bi-speedometer2 me-2"></i> Go to Dashboard
                        </Link>
                        <Link to="/staff" className="btn btn-outline-secondary px-4 py-2">
                            <i className="bi bi-people me-2"></i> Manage Staff
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    );
};

export default PlaceholderModule;
