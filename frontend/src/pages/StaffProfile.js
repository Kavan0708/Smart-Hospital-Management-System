import React, { useState, useEffect } from 'react';
import { api } from '../services/api';
import { useAuth } from '../context/AuthContext';
import {
    User, Mail, Phone, Calendar, Clock, Shield, Camera,
    CheckCircle, XCircle, Briefcase, Activity, FileText,
    Users, Layout, Clipboard, Star, AlertTriangle, ShieldCheck,
    ChevronRight, MapPin, Building
} from 'lucide-react';
import { motion, AnimatePresence } from 'framer-motion';

const StaffProfile = () => {
    const { user: authUser } = useAuth();
    const [data, setData] = useState(null);
    const [loading, setLoading] = useState(true);
    const [activeSection, setActiveSection] = useState('Overview');

    useEffect(() => {
        fetchStaffProfile();
    }, []);

    const fetchStaffProfile = async () => {
        setLoading(true);
        try {
            const params = new URLSearchParams(window.location.search);
            const targetId = params.get('id');
            const url = targetId ? `staff/profile.php?id=${targetId}` : 'staff/profile.php';

            const res = await api.get(url);
            if (res.status === 'success') {
                setData(res.data);
            }
        } catch (error) {
            console.error("Failed to fetch staff profile", error);
        } finally {
            setLoading(false);
        }
    };

    if (loading) return (
        <div className="container py-5 text-center">
            <div className="spinner-border text-primary" role="status">
                <span className="visually-hidden">Loading...</span>
            </div>
            <p className="mt-3 text-muted">Synchronizing staff dashboard...</p>
        </div>
    );

    if (!data) return <div className="p-5 text-center">Staff profile not found</div>;

    const { profile, attendance, responsibilities, permissions } = data;
    const initials = (profile.first_name?.[0] || '') + (profile.last_name?.[0] || '');

    const sections = [
        { id: 'Overview', icon: Layout },
        { id: 'Attendance', icon: Clock },
    ];

    return (
        <div className="container-fluid py-4 fade-in">
            <div className="row g-4">
                {/* Left Sidebar: Identity Card */}
                <div className="col-xl-3">
                    <div className="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                        <div className="bg-primary p-5 text-center position-relative">
                            <div className="position-absolute top-100 start-50 translate-middle">
                                <div className="rounded-circle border border-4 border-white shadow-lg bg-white d-flex align-items-center justify-content-center fw-bold text-primary"
                                    style={{ width: '120px', height: '120px', fontSize: '2.5rem' }}>
                                    {initials}
                                </div>
                                <button className="btn btn-sm btn-light rounded-circle position-absolute bottom-0 end-0 shadow-sm p-2 border">
                                    <Camera size={16} />
                                </button>
                            </div>
                        </div>
                        <div className="card-body pt-5 mt-4 text-center">
                            <h4 className="fw-bold text-dark mb-1">{profile.first_name} {profile.last_name}</h4>
                            <p className="text-muted small mb-3">{profile.designation || 'Staff Member'} • {profile.department || 'General'}</p>
                            <div className="d-flex justify-content-center gap-2 mb-4">
                                <span className="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3">
                                    ID: #{profile.staff_id || 'TEMP'}
                                </span>
                                <span className={`badge ${profile.status === 'Active' ? 'bg-success' : 'bg-danger'} bg-opacity-10 ${profile.status === 'Active' ? 'text-success' : 'text-danger'} rounded-pill px-3`}>
                                    {profile.status}
                                </span>
                            </div>

                            <div className="text-start border-top pt-4">
                                <div className="d-flex align-items-center gap-3 mb-3">
                                    <div className="bg-light p-2 rounded-circle text-primary"><Mail size={16} /></div>
                                    <div>
                                        <div className="small text-muted">Email</div>
                                        <div className="small fw-bold">{profile.email}</div>
                                    </div>
                                </div>
                                <div className="d-flex align-items-center gap-3 mb-3">
                                    <div className="bg-light p-2 rounded-circle text-primary"><Phone size={16} /></div>
                                    <div>
                                        <div className="small text-muted">Phone</div>
                                        <div className="small fw-bold">{profile.phone || 'N/A'}</div>
                                    </div>
                                </div>
                                <div className="d-flex align-items-center gap-3 mb-3">
                                    <div className="bg-light p-2 rounded-circle text-primary"><Clock size={16} /></div>
                                    <div>
                                        <div className="small text-muted">Shift</div>
                                        <div className="small fw-bold">{profile.shift || 'Not Assigned'}</div>
                                    </div>
                                </div>
                                <div className="d-flex align-items-center gap-3">
                                    <div className="bg-light p-2 rounded-circle text-primary"><Calendar size={16} /></div>
                                    <div>
                                        <div className="small text-muted">Joined Date</div>
                                        <div className="small fw-bold">{new Date(profile.created_at).toLocaleDateString()}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="card border-0 shadow-sm rounded-4 p-2">
                        {sections.map(s => (
                            <button
                                key={s.id}
                                className={`btn border-0 w-100 text-start d-flex align-items-center gap-3 p-3 rounded-3 mb-1 transition-all ${activeSection === s.id ? 'bg-primary text-white shadow-sm' : 'hover-bg-light text-muted'}`}
                                onClick={() => setActiveSection(s.id)}
                            >
                                <s.icon size={18} />
                                <span className="fw-medium">{s.id}</span>
                                {activeSection === s.id && <ChevronRight size={16} className="ms-auto" />}
                            </button>
                        ))}
                    </div>
                </div>

                {/* Right Content Area */}
                <div className="col-xl-9">
                    <AnimatePresence mode="wait">
                        {activeSection === 'Overview' && (
                            <motion.div key="overview" initial={{ opacity: 0, x: 20 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -20 }}>
                                <div className="row g-4">
                                    {/* Stats Cards */}
                                    <div className="col-md-12">
                                        <div className="card border-0 shadow-sm rounded-4 p-5 bg-white text-center">
                                            <div className="d-flex justify-content-center mb-3">
                                                <div className="bg-success bg-opacity-10 p-4 rounded-circle text-success"><Activity size={32} /></div>
                                            </div>
                                            <h1 className="fw-bold text-dark mb-1">{attendance.today ? 'Checked In' : 'Not Present'}</h1>
                                            <p className="text-muted fw-bold text-uppercase small tracking-widest mb-0">Daily Attendance Status</p>
                                        </div>
                                    </div>

                                    {/* Detailed Sections */}

                                    {/* Sidebar Area */}
                                    <div className="col-lg-12">
                                        <div className="card border-0 shadow-sm rounded-4 p-4 mb-4">
                                            <h6 className="fw-bold text-muted text-uppercase small tracking-widest mb-4">Active Shift Details</h6>
                                            <div className="d-flex flex-column gap-3">
                                                <div className="d-flex justify-content-between">
                                                    <span className="text-muted small">Assigned Shift</span>
                                                    <span className="fw-bold text-primary small">{profile.shift || 'N/A'}</span>
                                                </div>
                                                <div className="d-flex justify-content-between">
                                                    <span className="text-muted small">Check-in Time</span>
                                                    <span className="fw-bold text-dark small">{attendance.today ? attendance.today.check_in_time : '--:--'}</span>
                                                </div>
                                                <div className="d-flex justify-content-between">
                                                    <span className="text-muted small">Check-out Time</span>
                                                    <span className="fw-bold text-dark small">{attendance.today?.check_out_time || '--:--'}</span>
                                                </div>
                                                <div className="d-flex justify-content-between">
                                                    <span className="text-muted small">Attendance Method</span>
                                                    <span className="badge bg-light text-dark small">{attendance.today?.method || 'Automatic'}</span>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </motion.div>
                        )}

                        {activeSection === 'Attendance' && (
                            <motion.div key="attendance" initial={{ opacity: 0, x: 20 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -20 }}>
                                <div className="card border-0 shadow-sm rounded-4 p-4">
                                    <h5 className="fw-bold text-dark mb-4">Monthly Attendance Log</h5>
                                    <div className="row g-4 mb-4">
                                        <div className="col-md-12">
                                            <div className="p-5 bg-primary bg-opacity-10 rounded-4 text-center">
                                                <div className="h1 display-3 fw-bold text-primary mb-0">{attendance.monthly_count}</div>
                                                <div className="text-muted fw-bold text-uppercase small tracking-widest">Total Days Present (This Month)</div>
                                            </div>
                                        </div>
                                    </div>
                                    <p className="text-muted text-center pt-4">Complete attendance history is available in the HR portal.</p>
                                </div>
                            </motion.div>
                        )}

                    </AnimatePresence>
                </div>
            </div>

            <style>{`
                .hover-bg-light:hover { background-color: #f8f9fa; }
                .tracking-widest { letter-spacing: 0.15em; }
                .custom-table th { font-weight: 800; text-transform: uppercase; font-size: 0.75rem; color: #6c757d; border: none; }
                .custom-table td { border-color: #f8f9fa; }
                .transition-all { transition: all 0.3s ease; }
            `}</style>
        </div>
    );
};

export default StaffProfile;
