<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
    line-height: 1.5;
    font-weight: 400;
}

body {
    margin: 0;
    min-height: 100vh;
    background-color: #f5f5f5;
    color: #333;
}

.header {
    background: linear-gradient(135deg, #4a9dae 0%, #5aafbe 100%);
    padding: 0;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.header-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 16px 32px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
}

.logo-circle {
    width: 48px;
    height: 48px;
    background: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.logo-text {
    font-size: 24px;
    font-weight: 700;
    color: white;
    letter-spacing: 0.5px;
}

.nav {
    display: flex;
    gap: 32px;
    align-items: center;
    flex: 1;
    justify-content: center;
}

.nav-link {
    color: white;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    letter-spacing: 0.5px;
    transition: opacity 0.3s;
    white-space: nowrap;
}

.nav-link:hover {
    opacity: 0.8;
}

.nav-link.dropdown {
    display: flex;
    align-items: center;
    gap: 4px;
}


.arrow {
    font-size: 10px;
}

.user-icon {
    width: 40px;
    height: 40px;
    cursor: pointer;
    transition: transform 0.3s;
}

.user-icon:hover {
    transform: scale(1.05);
}

.welcome-section {
    background: linear-gradient(135deg, #2c7080 0%, #3a8595 100%);
    padding: 64px 32px;
    margin-bottom: 48px;
    position: relative;
    overflow: hidden;
}

/* NEW: Welcome section enhancement */
.welcome-section::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 400px;
    height: 400px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
}

.welcome-text {
    color: white;
    font-size: 36px;
    font-weight: 400;
    letter-spacing: 0.5px;
    position: relative;
    z-index: 1;
}

/* NEW: Welcome subtitle */
.welcome-subtitle {
    color: rgba(255, 255, 255, 0.9);
    font-size: 16px;
    margin-top: 8px;
    margin-left: 4px;
    position: relative;
    z-index: 1;
}

.container {
    max-width: 1400px;
    margin: 0 auto;
}

.main-content {
    padding: 0 32px 64px;
}

.main-title {
    font-size: 32px;
    font-weight: 600;
    margin-bottom: 32px;
    color: #1a1a1a;
}

.cards-grid {
    display: flex;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 20px;
    flex-wrap: wrap;
}

.card {
    background: white;
    border-radius: 12px;
    padding: 14px;
    min-height: 140px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    transition: 0.3s;
    display: flex;
    height: 200px;
}

.card:hover {
    transform: translateY(-4px);
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.12);
}

.card-title {
    font-size: 20px;
    font-weight: 600;
    color: #1a1a1a;
    margin-bottom: 24px;
}

.card-icon {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
}

.card-calendar {
    grid-column: span 2;
    min-height: 400px;
}

.card-link {
    text-decoration: none;
    /* removes underline */
    color: inherit;
    /* keeps text color */
    display: block;
    /* allows the card to take full width */
    flex: 1 1 200px;
}

.card-link .card {
    cursor: pointer;
    /* shows pointer on hover */
    transition: transform 0.2s;
}

.card-link .card:hover {
    transform: translateY(-5px);
    /* subtle hover effect */
}




.calendar-header {
    margin-bottom: 24px;
}

.menu-toggle {
    display: none;
    flex-direction: column;
    gap: 5px;
    cursor: pointer;
}

.menu-toggle span {
    width: 26px;
    height: 3px;
    background: white;
    border-radius: 2px;
}

/* Mobile Menu */
@media (max-width: 900px) {
    .menu-toggle {
        display: flex;
    }

    .nav {
        position: absolute;
        top: 65px;
        left: 0;
        width: 100%;
        background: #1f4f3b;
        flex-direction: column;
        display: none;
        padding: 12px 0;
    }

    .nav.show {
        display: flex;
    }

    .nav-link {
        width: 100%;
        padding: 12px 20px;
    }

    .header-container {
        position: relative;
    }
}

.sidebar {
    width: 250px;
    background: #4a9dae;
    color: white;
    display: flex;
    flex-direction: column;
    padding: 20px;
    transition: transform 0.3s ease;
    min-height: 100vh;
}

.sidebar h1 {
    font-size: 25px;
    margin-bottom: 5px;
    color: #ffffff;
}

.sidebar h2 {
    font-size: 22px;
    margin-bottom: 5px;
    color: #ffffff;
}

.sidebar a {
    color: white;
    text-decoration: none;
    margin: 0px 0;
    font-weight: 500;
    padding: 8px 12px;
    border-radius: 6px;
    transition: background 0.3s;
}

.sidebar a:hover {
    background: rgba(116, 20, 20, 0.2);
}

.sidebar-toggle {
    display: none;
    font-size: 24px;
    cursor: pointer;
    position: fixed;
    top: 16px;
    left: 16px;
    color: #3b82f6;
    background: white;
    border-radius: 6px;
    padding: 4px 10px;
    z-index: 1000;
}

@media (max-width: 900px) {
    .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        transform: translateX(-100%);
        z-index: 999;
    }

    .sidebar.show {
        transform: translateX(0);
    }

    .sidebar-toggle {
        display: block;
    }
}



.division-grid {
    display: flex;
    gap: 20px;
    /* space between cards */
    flex-wrap: wrap;
    /* allow stacking on smaller screens */
    margin: 20px 0;
}

.division-card {
    flex: 1 1 calc(50% - 10px);
    /* two cards side by side */
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    text-align: center;
    transition: box-shadow 0.3s ease;
}

.division-card:hover {
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.12);
}

.division-card h3 {
    margin-bottom: 10px;
    color: #1e3a8a;
}

.division-card p {
    margin: 4px 0;
    color: #333;
    font-size: 14px;
}

/* Responsive: stack on mobile */
@media (max-width: 768px) {
    .division-card {
        flex: 1 1 100%;
        /* full width */
    }
}

.page-wrapper {
    max-width: 1200px;
    margin: 40px auto;
    padding: 20px;
}

/* Header */
.page-header {
    text-align: center;
    margin-bottom: 40px;
}

.page-header h2 {
    margin-bottom: 10px;
}

.page-header p {
    color: #666;
}

/* Two Containers Wrapper */
.form-wrapper {
    display: flex;
    gap: 30px;
    flex-wrap: wrap;
}

/* Individual Container */
.form-container {
    flex: 1;
    min-width: 500px;
    background: #ffffff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
}

.form-container h3 {
    margin-bottom: 20px;
}

/* Grid Layout */
.grid-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

/* Form Fields */
.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    font-weight: 600;
    margin-bottom: 6px;
}

/* NEW: Required field indicator */
.form-group label .required {
    color: #ef4444;
    margin-left: 2px;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 14px;
    box-sizing: border-box;
}

/* NEW: Enhanced form inputs */
.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #4a9dae;
    box-shadow: 0 0 0 3px rgba(74, 157, 174, 0.1);
}

/* Submit Button */
.submit-section {
    text-align: center;
    margin-top: 30px;
}

.submit-btn {
    background: #2196F3;
    color: white;
    padding: 12px 30px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
}

.submit-btn:hover {
    background: #1976D2;
}

/* ONE main container */
.form-wrapper {
    display: block;
}

.form-container {
    max-width: 1100px;
    margin: 40px auto;
}

/* Inner split layout */
.inner-layout {
    display: flex;
    gap: 40px;
    margin-top: 20px;
}

/* Left form bigger */
.left-section {
    flex: 2;
}

/* Right calendar smaller */
.right-section {
    flex: 1;
}

/* Responsive */
@media (max-width: 900px) {
    .inner-layout {
        flex-direction: column;
    }
}

.available {
    background: #d1fae5;
    cursor: pointer;
}

.inuse {
    background: #fde68a;
}

.exclusive {
    background: #fecaca;
}

#map {
    width: 100%;
    height: 300px;
    margin-top: 10px;
    border-radius: 10px;
}

#searchLocation {
    width: 100%;
    padding: 10px;
    margin-top: 0px;
    border-radius: 6px;
    border: 1px solid #ccc;
    box-sizing: border-box;
}

.vehicle-details {
    display: flex;
    align-items: center;
    gap: 10px;
}

.vehicle-details input {
    flex: 1;
}


.time-range {
    display: flex;
    align-items: center;
    gap: 10px;
}

.time-range input {
    flex: 1;
}

.simple-calendar {
    width: 350px;
    background: #ffffff;
    padding: 20px;
    border-radius: 12px;
}

.calendar-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.calendar-header button {
    background: #e2e8f0;
    border: none;
    padding: 5px 10px;
    border-radius: 6px;
    cursor: pointer;
}

.calendar-days,
.calendar-dates {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    text-align: center;
    gap: 5px;
}

.calendar-days div {
    font-weight: 600;
    font-size: 13px;
}

.calendar-dates div {
    padding: 8px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
}

/* Status Colors */
.status.booked {
    background-color: #ff4d4d;
    color: white;
    padding: 4px 8px;
    border-radius: 5px;
}

.status.in-use {
    background-color: orange;
    color: white;
    padding: 4px 8px;
    border-radius: 5px;
}

.available {
    background-color: #e7f7e7;
}

.inuse {
    background-color: orange;
    color: white;
}

.booked {
    background-color: #ff4d4d;
    color: white;
}

.status.done {
    background-color: green;
    color: white;
    padding: 4px 8px;
    border-radius: 5px;
}

/* Left side - main info */
.card-main {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.officer-name {
    font-size: 1.1em;
    font-weight: 600;
    color: #333;
}

.vehicle-info {
    font-size: 0.95em;
    color: #666;
}

/* Right side - action buttons */
.card-actions {
    display: flex;
    gap: 8px;
    align-items: center;
}

.approve-btn,
.reject-btn,
.view-btn {
    padding: 6px 14px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 0.85em;
    font-weight: 500;
}

.approve-btn {
    background: #2d5f3f;
    color: white;
}

.reject-btn {
    background: #dc3545;
    color: white;
}

.view-btn {
    background: #6c757d;
    color: white;
}

/* Modal overlay - centered on screen */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    /* Flexbox to center modal */
    display: none;
    /* flex when shown via JS */
    justify-content: center;
    align-items: center;
}

/* When modal is active, use flex */
.modal.active {
    display: flex !important;
}

/* Modal content - auto width based on content */
.modal-content {
    background: #fff;
    padding: 25px 30px;
    border-radius: 10px;
    /* Auto width based on content, with min/max limits */
    width: auto;
    min-width: 350px;
    max-width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
}

/* NEW: Enhanced modal content */
.modal-content.grid-modal {
    border-radius: 16px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    padding: 0;
    overflow: hidden;
}

/* Centered heading */
.modal-content h3 {
    text-align: center;
    margin: 0 0 20px 0;
    color: #2d5f3f;
    font-size: 1.3em;
}

/* NEW: Enhanced modal header */
.modal-header {
    background: linear-gradient(135deg, #2c7080 0%, #4a9dae 100%);
    color: white;
    padding: 20px 24px;
    font-size: 20px;
    font-weight: 600;
    border-radius: 16px 16px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header .close-btn {
    background: none;
    border: none;
    color: white;
    font-size: 24px;
    cursor: pointer;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: background 0.3s;
}

.modal-header .close-btn:hover {
    background: rgba(255, 255, 255, 0.2);
}

/* Modal body with centered layout */
.modal-body {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

/* Each detail row */
.detail-row {
    display: flex;
    justify-content: center;
    /* Center the row content */
    align-items: flex-start;
    gap: 15px;
    flex-wrap: wrap;
}

/* Label styling */
.detail-row .label {
    font-weight: 600;
    color: #555;
    min-width: 80px;
    text-align: right;
    flex-shrink: 0;
}

/* Value styling */
.detail-row .value {
    color: #333;
    flex: 1;
    min-width: 200px;
    max-width: 400px;
    word-wrap: break-word;
}

/* Close button */
.close {
    position: absolute;
    right: 15px;
    top: 10px;
    font-size: 24px;
    cursor: pointer;
    color: #999;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: 0.2s;
}

.close:hover {
    color: #333;
    background: #f0f0f0;
}

.close {
    position: absolute;
    right: 15px;
    top: 10px;
    font-size: 24px;
    cursor: pointer;
    color: #999;
}

.close:hover {
    color: #333;
}

.card-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
}

.office {
    font-size: 12px;
    background: #e6f4ea;
    padding: 3px 8px;
    border-radius: 5px;
    color: #2d5f3f;
}

.card-body p {
    margin: 4px 0;
    font-size: 14px;
}

.card-actions {
    margin-top: 10px;
    display: flex;
    gap: 10px;
}

.approve-btn {
    flex: 1;
    background: #28a745;
    color: white;
    border: none;
    padding: 8px;
    border-radius: 5px;
    cursor: pointer;
}

.reject-btn {
    flex: 1;
    background: #dc3545;
    color: white;
    border: none;
    padding: 8px;
    border-radius: 5px;
    cursor: pointer;
}

.history-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14.5px;
}

.history-table th,
.history-table td {
    padding: 10px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

.history-table th {
    background: #2d5f3f;
    color: white;
}

.status.approved {
    background: green;
    color: white;
    padding: 4px 8px;
    border-radius: 5px;
}

.status.rejected {
    background: red;
    color: white;
    padding: 4px 8px;
    border-radius: 5px;
}

/* Legend */
.calendar-legend {
    margin-top: 15px;
    display: flex;
    justify-content: space-between;
    font-size: 12px;
}

.available-box {
    background: #d1fae5;
    padding: 5px 8px;
    border-radius: 5px;
}

.inuse-box {
    background: #fde68a;
    padding: 5px 8px;
    border-radius: 5px;
}

.exclusive-box {
    background: #fecaca;
    padding: 5px 8px;
    border-radius: 5px;
}


.calendar-box {
    margin-bottom: 10px;
}

/* NEW: Enhanced calendar box */
.calendar-box {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #f0f9ff;
    padding: 10px 16px;
    border-radius: 8px;
    border: 2px solid #bae6fd;
}

.calendar-box label {
    font-weight: 600;
    color: #0369a1;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.calendar-box input[type="date"] {
    border: none;
    background: transparent;
    font-family: inherit;
    color: #0c4a6e;
    font-weight: 600;
    cursor: pointer;
    font-size: 14px;
}

.refresh-btn {
    background: #64748b;
    color: white;
    border: none;
    padding: 8px 14px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    transition: .2s;
}

.refresh-btn:hover {
    background: #475569;
}

.table-controls {
    display: flex;
    gap: 10px;
    margin-bottom: 10px;
}

/* NEW: Enhanced table controls */
.table-controls input,
.table-controls select {
    padding: 10px 16px;
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    font-size: 14px;
    transition: all 0.3s;
    background: white;
}

.table-controls input:focus,
.table-controls select:focus {
    outline: none;
    border-color: #4a9dae;
    box-shadow: 0 0 0 3px rgba(74, 157, 174, 0.1);
}

.table-controls input {
    min-width: 280px;
}

.table-container {
    overflow-x: auto;
    margin-top: 20px;
}

/* NEW: Enhanced table container */
.table-container {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    overflow: hidden;
}

.status {
    padding: 4px 12px;
    border-radius: 6px;
    color: white;
    font-size: 12px;
}



table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    font-size: 14px;
}

#statusTable {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    font-size: 13px;
}

th,
td {
    padding: 12px 10px;
    text-align: left;
    border-bottom: 1px solid #e5e7eb;
}

th {
    background: #5aafbe;
    color: white;
    font-weight: 600;
}

tr:hover {
    background: #f3f4f6;
}

.modal {
    display: none;
    position: fixed;
    z-index: 999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
}

/* NEW: Modal backdrop blur */
.modal {
    backdrop-filter: blur(4px);
}

.modal-content {
    background: white;
    padding: 20px;
    width: 400px;
    margin: 10% auto;
    border-radius: 10px;
}

/* NEW: Enhanced modal actions */
.modal-actions {
    margin-top: 24px;
    display: flex;
    gap: 12px;
    justify-content: flex-end;
}

.modal-actions button {
    padding: 12px 24px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
}

.modal-actions button[type="submit"] {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
    border: none;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

.modal-actions button[type="submit"]:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
}

.btn-close {
    background: #f3f4f6;
    color: #4b5563;
    border: 2px solid #e5e7eb;
}

.btn-close:hover {
    background: #e5e7eb;
}

.action-dropdown {
    padding: 5px;
    border-radius: 5px;
    border: 1px solid #ccc;
}

.action-btn {
    background: #2d5f3f;
    color: white;
    border: none;
    padding: 5px 10px;
    border-radius: 5px;
    cursor: pointer;
}

.action-btn:hover {
    background: #1f4630;
}

/* Buttons */
.action-btn {
    padding: 6px 12px;
    margin: 0 2px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    color: white;
    transition: 0.2s;
}

/* NEW: Enhanced action buttons */
.action-btn {
    width: 36px;
    height: 36px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
    margin: 0 2px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.action-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

.action-btn.view {
    background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
}

.action-btn.edit {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
}

.action-btn.delete {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
}

/* NEW: Add button enhancement */
.action-btn.add {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
    transition: all 0.3s;
    font-size: 14px;
    width: auto;
    height: auto;
}

.action-btn.add:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
}

.action-btn.view {
    background: #39eb25;
    /* blue */
}

.action-btn.view:hover {
    background: #39eb25;
}

.action-btn.edit {
    background: #1955d5;
    /* blue */
}

.action-btn.edit:hover {
    background: #2563eb;
}

.action-btn.delete {
    background: #ef4444;
    /* red */
}

.action-btn.delete:hover {
    background: #ef4444;
}

.btn-close {
    background: #ef4444;
    /* red */
}

/* Status labels */
.status {
    padding: 4px 8px;
    border-radius: 6px;
    font-weight: 500;
    color: white;
    text-align: center;
    display: inline-block;
    min-width: 70px;
}

.in-use {
    background: orange;
}

.status.ongoing {
    background: #0087e0;
    /* blue */
}

.status.done {
    background: #10b981;
    /* green */
}

.status.pending {
    background: #f63b3b;
    /* blue */
}

/* NEW: Enhanced status badges */
.status {
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.status::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

.status.pending {
    background: #fef3c7;
    color: #92400e;
}

.status.ongoing {
    background: #dbeafe;
    color: #1e40af;
}

.status.done {
    background: #d1fae5;
    color: #065f46;
}

/* NEW: Assignment status indicators */
.assignment-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
}

.assignment-status.assigned {
    background: #d1fae5;
    color: #065f46;
}

.assignment-status.unassigned {
    background: #fee2e2;
    color: #991b1b;
}

.modal {
    display: none;
    /* hidden by default */
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0, 0, 0, 0.5);
    /* dark overlay */
}

.modal-content {
    background-color: #fff;
    margin: 10% auto;
    padding: 24px;
    border-radius: 12px;
    width: 50%;
    max-width: 800px;
    display: flex;
    flex-direction: column;
}



.grid-modal .modal-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    margin-top: 16px;
}

.grid-modal .form-group {
    display: flex;
    flex-direction: column;
}

.grid-modal label {
    font-weight: 500;
    margin-bottom: 4px;
}

.grid-modal input,
.grid-modal select {
    padding: 8px;
    border-radius: 6px;
    border: 1px solid #ccc;
    font-size: 14px;
}

.modal-actions {
    margin-top: 20px;
    display: flex;
    justify-content: flex-end;
    gap: 12px;
}

.modal input,
.modal select {
    width: 100%;
    padding: 8px 12px;
    margin-bottom: 12px;
    border-radius: 6px;
    border: 1px solid #d1d5db;
}

.modal button {
    width: 100%;
    padding: 10px;
    border: none;
    border-radius: 6px;
    font-weight: 600;
    color: white;
    cursor: pointer;
}

.btn-close {
    background: #ef4444;
    margin-top: 0px;
}



/* Flex layout: sidebar + content */
.flex-container {
    display: flex;
    gap: 20px;
}

.flex-container>.main-content-inner {
    flex: 1;
}

/* Responsive adjustments */
@media(max-width: 900px) {
    .flex-container {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        min-height: auto;
    }
}

.view-modal-content {
    width: 400px;
    max-width: 90%;
    text-align: left;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.view-details p {
    font-size: 16px;
    line-height: 1.4;
    padding: 6px 0;
    border-bottom: 1px solid #e0e0e0;
}

.view-details p:last-child {
    border-bottom: none;
}

.view-details strong {
    color: #333;
}

.profile-item.full {
    grid-column: span 2;
}

.profile-card {
    width: 100%;
    max-width: 720px;
    background: #fff;
    border-radius: 18px;
    overflow: hidden;
    animation: scaleUp .25s ease;
}

/* Header */
.profile-header {
    background: linear-gradient(135deg, #1e3a8a, #2563eb);
    padding: 22px;
    display: flex;
    align-items: center;
    gap: 18px;
    color: white;
}

.avatar {
    width: 70px;
    height: 70px;
    background: rgba(255, 255, 255, .15);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.avatar img {
    width: 40px;
}

.profile-main h2 {
    margin: 0;
    font-size: 22px;
}

.profile-main p {
    margin: 3px 0;
    font-size: 14px;
    opacity: .9;
}

/* Body */
.profile-body {
    padding: 22px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
}

.info-item {
    background: #f8fafc;
    padding: 12px 14px;
    border-radius: 10px;
    font-size: 14px;
}

.info-item span {
    color: #64748b;
    font-size: 12px;
}

.info-item strong {
    display: block;
    margin-top: 3px;
    color: #1e293b;
}

.info-block {
    margin-top: 18px;
    background: #f1f5f9;
    padding: 14px 16px;
    border-radius: 10px;
}

.info-block span {
    font-size: 12px;
    color: #64748b;
}

.info-block p {
    margin-top: 5px;
    font-weight: 500;
    color: #0f172a;
}

/* Animation */
@keyframes scaleUp {
    from {
        transform: scale(.95);
        opacity: 0;
    }

    to {
        transform: scale(1);
        opacity: 1;
    }
}

/* NEW: Slide in animation for stats */
@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* NEW: Pulse animation for alerts */
@keyframes pulse {

    0%,
    100% {
        opacity: 1;
    }

    50% {
        opacity: 0.7;
    }
}

.alert-pulse {
    animation: pulse 2s infinite;
}

#adminUpdateModal input {
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 6px;
    width: 100%;
    font-size: 14px;
}

.printable {
    width: 210mm;
    min-height: 297mm;
    padding: 30px;
    background: #fff;
    color: #000;
}

.print-header {
    text-align: center;
    line-height: 1.3;
}

.print-header h3,
.print-header h4,
.print-header h5 {
    margin: 3px;
}

.print-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 15px;
}

.print-table td {
    border: 1px solid #000;
    padding: 6px 8px;
    font-size: 14px;
}

.section-title {
    margin-top: 20px;
    font-weight: bold;
    border-bottom: 2px solid #000;
    padding-bottom: 5px;
}

.signature-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    margin-top: 50px;
    text-align: center;
}

.btn-print {
    background: #2563eb;
    color: #fff;
    padding: 8px 16px;
    border-radius: 6px;
    border: none;
    cursor: pointer;
}

@media print {
    body * {
        visibility: hidden;
    }

    .printable,
    .printable * {
        visibility: visible;
    }

    .printable {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }

    .no-print {
        display: none;
    }
}

.modal-header {
    font-size: 20px;
    font-weight: 600;
    margin-bottom: 16px;
}

.footer {
    background: linear-gradient(135deg, #4a9dae 0%, #5aafbe 100%);
    color: #fff;
    margin-top: 40px;
    padding: 15px 0;
}

.footer-container {
    max-width: 1200px;
    margin: auto;
    padding: 0 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
    flex-wrap: wrap;
    gap: 10px;
}

.footer-left {
    line-height: 1.4;
}

.footer-right {
    opacity: 0.85;
}

/* Responsive footer */
@media (max-width: 600px) {
    .footer-container {
        flex-direction: column;
        text-align: center;
    }
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    font-weight: 500;
}

.legend-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
}

.legend-dot.ored {
    background-color: #f59e0b;
}

.legend-dot.ms {
    background-color: #10b981;
}

.legend-dot.ts {
    background-color: #3b82f6;
}

.calendar-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.calendar-month {
    font-size: 24px;
    font-weight: 600;
    color: #1a1a1a;
}

.calendar-buttons {
    display: flex;
    gap: 8px;
    align-items: center;
}

.action-btn {
    background: transparent;
    border: none;
    padding: 3px;
    cursor: pointer;
    border-radius: 6px;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.action-btn img {
    width: 22px;
    height: 22px;
    display: block;
}

.action-btn:hover {
    transform: scale(1.15);
    box-shadow: 0 3px 6px rgba(0, 0, 0, 0.2);
}

.action-btn:active {
    transform: scale(0.95);
}


.btn-today {
    background: white;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    padding: 6px 16px;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.3s;
    color: #4b5563;
}

.btn-today:hover {
    background: #f3f4f6;
}

.btn-nav {
    background: #5aafbe;
    border: none;
    border-radius: 6px;
    padding: 6px 12px;
    font-size: 16px;
    cursor: pointer;
    transition: all 0.3s;
    color: white;
    font-weight: 600;
}

.btn-nav:hover {
    background: #4a9dae;
}

.calendar {
    overflow-x: auto;
}

.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 2px;
    min-width: 600px;
}

.calendar-day-header {
    padding: 12px;
    text-align: center;
    font-weight: 600;
    font-size: 14px;
    color: #6b7280;
    background: #f9fafb;
}

.calendar-day {
    padding: 8px;
    min-height: 80px;
    border: 1px solid #e5e7eb;
    background: white;
    position: relative;
}

.calendar-day.other-month {
    background: #f9fafb;
    color: #9ca3af;
}

.day-number {
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 4px;
}

.day-events {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.event-bar {
    height: 20px;
    border-radius: 3px;
    font-size: 11px;
    padding: 2px 6px;
    color: white;
    font-weight: 500;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.event-mandatory {
    background: #10b981;
}

.event-monitoring {
    background: #3b82f6;
}

@media (max-width: 1024px) {
    .nav {
        gap: 16px;
    }

    .nav-link {
        font-size: 13px;
    }

    .card-calendar {
        grid-column: span 1;
    }
}

@media (max-width: 768px) {
    .header-container {
        flex-wrap: wrap;
        gap: 16px;
    }

    .nav {
        order: 3;
        width: 100%;
        justify-content: flex-start;
        flex-wrap: wrap;
        gap: 12px;
    }

    .welcome-section {
        padding: 40px 24px;
    }

    .welcome-text {
        font-size: 28px;
    }

    .main-content {
        padding: 0 16px 48px;
    }

    .cards-grid {
        grid-template-columns: 1fr;
    }

    .card-calendar {
        grid-column: span 1;
    }
}


.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    justify-content: center;
    align-items: center;
}

.modal.active {
    display: flex;
}

.modal-content {
    background: white;
    padding: 25px;
    border-radius: 8px;
    width: 90%;
    max-width: 600px;
    max-height: 80vh;
    overflow-y: auto;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
}

/* Details Grid for View Modal */
.details-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin: 20px 0;
}

.details-grid p {
    margin: 0;
    padding: 8px;
    background: #f5f5f5;
    border-radius: 4px;
}

.details-grid strong {
    color: #2d5f3f;
    display: block;
    margin-bottom: 4px;
}

/* Action Buttons */
.action-btn {
    padding: 6px 12px;
    margin: 2px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
}

.view-btn {
    background: #5a9fae;
    color: white;
}

.openModal {
    background: #2d5f3f;
    color: white;
}

.modal-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 20px;
}

.approve-btn {
    background: #2d5f3f;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

.reject-btn {
    background: #dc3545;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

/* NEW: Statistics Dashboard Cards */
.stats-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 20px;
    margin-bottom: 32px;
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    border-left: 4px solid;
    transition: transform 0.3s, box-shadow 0.3s;
    position: relative;
    overflow: hidden;
    animation: slideIn 0.4s ease-out;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
}

.stat-card.total {
    border-left-color: #4a9dae;
}

.stat-card.pending {
    border-left-color: #f59e0b;
}

.stat-card.ongoing {
    border-left-color: #3b82f6;
}

.stat-card.done {
    border-left-color: #10b981;
}

.stat-card.unassigned {
    border-left-color: #ef4444;
}

.stat-card.today {
    border-left-color: #2c7080;
}

.stat-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 12px;
}

.stat-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    color: white;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
}

.stat-card.total .stat-icon {
    background: linear-gradient(135deg, #4a9dae 0%, #5aafbe 100%);
}

.stat-card.pending .stat-icon {
    background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
}

.stat-card.ongoing .stat-icon {
    background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
}

.stat-card.done .stat-icon {
    background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
}

.stat-card.unassigned .stat-icon {
    background: linear-gradient(135deg, #ef4444 0%, #f87171 100%);
}

.stat-card.today .stat-icon {
    background: linear-gradient(135deg, #2c7080 0%, #4a9dae 100%);
}

.stat-label {
    font-size: 12px;
    color: #6b7280;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-value {
    font-size: 28px;
    font-weight: 700;
    color: #1f2937;
    line-height: 1;
    margin-top: 6px;
}

.stat-trend {
    font-size: 11px;
    color: #6b7280;
    margin-top: 6px;
    display: flex;
    align-items: center;
    gap: 4px;
}

.stat-trend.positive {
    color: #10b981;
}

.stat-trend.negative {
    color: #ef4444;
}

.stat-trend.warning {
    color: #f59e0b;
}

/* NEW: Progress bar */
.progress-bar-container {
    margin-top: 8px;
}

.progress-bar-bg {
    background: #e5e7eb;
    border-radius: 10px;
    height: 6px;
    overflow: hidden;
}

.progress-bar-fill {
    background: linear-gradient(90deg, #10b981 0%, #34d399 100%);
    height: 100%;
    border-radius: 10px;
    transition: width 0.5s ease;
}

/* NEW: Section header */
.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 2px solid #e5e7eb;
}

.section-title {
    font-size: 24px;
    font-weight: 600;
    color: #1f2937;
    display: flex;
    align-items: center;
    gap: 12px;
}

.section-title i {
    color: #4a9dae;
}

/* NEW: Quick filters */
.quick-filters {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.quick-filter {
    padding: 8px 16px;
    background: white;
    border: 2px solid #e5e7eb;
    border-radius: 20px;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.3s;
    font-weight: 500;
    color: #4b5563;
}

.quick-filter:hover,
.quick-filter.active {
    background: #4a9dae;
    color: white;
    border-color: #4a9dae;
}

/* NEW: Controls wrapper */
.controls-wrapper {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    margin-bottom: 24px;
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    align-items: center;
}

/* NEW: Alert banner */
.alert-banner {
    background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
    border-left: 4px solid #f59e0b;
    padding: 16px 20px;
    border-radius: 8px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.alert-banner.critical {
    background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
    border-left-color: #ef4444;
}

.alert-banner i {
    font-size: 24px;
    color: #f59e0b;
}

.alert-banner.critical i {
    color: #ef4444;
}

.alert-content {
    flex: 1;
}

.alert-title {
    font-weight: 600;
    color: #92400e;
    font-size: 14px;
}

.alert-banner.critical .alert-title {
    color: #991b1b;
}

.alert-text {
    font-size: 13px;
    color: #a16207;
    margin-top: 2px;
}

.alert-banner.critical .alert-text {
    color: #7f1d1d;
}

/* NEW: View modal body sections */
.view-modal-body {
    padding: 24px;
}

.detail-section {
    margin-bottom: 20px;
    padding: 16px;
    background: #f8fafc;
    border-radius: 8px;
    border-left: 4px solid #4a9dae;
}

.detail-section.requestor,
.detail-section.request-info {
    border-left-color: #4a9dae;
}

.detail-section.issue,
.detail-section.issue-info {
    border-left-color: #f59e0b;
    background: #fffbeb;
}

.detail-section.schedule,
.detail-section.schedule-info {
    border-left-color: #10b981;
}

.detail-section.technical,
.detail-section.tech-info {
    border-left-color: #3b82f6;
    background: #eff6ff;
}

.detail-section h4 {
    margin: 0 0 12px 0;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.detail-section.requestor h4,
.detail-section.request-info h4 {
    color: #2c7080;
}

.detail-section.issue h4,
.detail-section.issue-info h4 {
    color: #92400e;
}

.detail-section.schedule h4,
.detail-section.schedule-info h4 {
    color: #065f46;
}

.detail-section.technical h4,
.detail-section.tech-info h4 {
    color: #1e40af;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #e2e8f0;
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-label {
    font-weight: 600;
    color: #64748b;
    font-size: 13px;
}

.detail-value {
    color: #1e293b;
    font-weight: 500;
    font-size: 13px;
    text-align: right;
    max-width: 60%;
}

.detail-value.highlight {
    color: #4a9dae;
    font-weight: 700;
}

.detail-value.warning {
    color: #f59e0b;
    font-weight: 700;
}

.detail-value.success {
    color: #10b981;
    font-weight: 700;
}

/* NEW: Serial grid */
.serial-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid #dbeafe;
}

.serial-item {
    text-align: center;
}

.serial-label {
    font-size: 10px;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
}

.serial-value {
    font-family: 'Courier New', monospace;
    background: white;
    padding: 8px;
    border-radius: 6px;
    font-size: 12px;
    color: #1e40af;
    font-weight: 600;
    border: 1px solid #dbeafe;
}

/* NEW: Empty state */
.empty-state {
    text-align: center;
    padding: 48px 24px;
    color: #6b7280;
}

.empty-state-icon {
    font-size: 64px;
    margin-bottom: 16px;
    opacity: 0.5;
}

.empty-state h3 {
    font-size: 20px;
    color: #374151;
    margin-bottom: 8px;
}

.empty-state p {
    font-size: 14px;
    color: #6b7280;
}

/* NEW: Responsive adjustments */
@media (max-width: 768px) {
    .stats-container {
        grid-template-columns: 1fr;
    }

    .controls-wrapper {
        flex-direction: column;
        align-items: stretch;
    }

    .table-controls input {
        min-width: 100%;
    }

    .section-header {
        flex-direction: column;
        gap: 16px;
        align-items: flex-start;
    }

    .serial-grid {
        grid-template-columns: 1fr;
    }
}

/* ============================================
   VEHICLE REQUEST USER END ENHANCEMENTS
   Integrated from second file - REMOVED REDUNDANT STYLES
   Only unique styles preserved
   ============================================ */

/* Status Flow Indicator - UNIQUE */
.status-flow {
    background: white;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 24px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.status-flow h4 {
    margin: 0 0 16px 0;
    color: #1f2937;
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.flow-steps {
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: relative;
}

.flow-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    position: relative;
    z-index: 1;
}

.flow-step .step-icon {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    background: #e5e7eb;
    color: #9ca3af;
    border: 3px solid #e5e7eb;
    transition: all 0.3s;
}

.flow-step.active .step-icon {
    background: #dbeafe;
    color: #3b82f6;
    border-color: #3b82f6;
}

.flow-step.completed .step-icon {
    background: #d1fae5;
    color: #10b981;
    border-color: #10b981;
}

.flow-step.rejected .step-icon {
    background: #fee2e2;
    color: #ef4444;
    border-color: #ef4444;
}

.flow-step .step-label {
    font-size: 12px;
    font-weight: 600;
    color: #6b7280;
    text-align: center;
}

.flow-step.active .step-label {
    color: #3b82f6;
}

.flow-step.completed .step-label {
    color: #10b981;
}

.flow-step.rejected .step-label {
    color: #ef4444;
}

.flow-line {
    position: absolute;
    top: 24px;
    left: 10%;
    right: 10%;
    height: 3px;
    background: #e5e7eb;
    z-index: 0;
}

.flow-line-progress {
    height: 100%;
    background: linear-gradient(90deg, #10b981 0%, #3b82f6 100%);
    transition: width 0.5s;
}

/* Enhanced Calendar - UNIQUE additions to existing calendar */
.calendar-dates .pending {
    background: #fef3c7;
    color: #92400e;
    border: 2px solid #f59e0b;
}

.calendar-dates .division-approved {
    background: #dbeafe;
    color: #1e40af;
    border: 2px solid #3b82f6;
}

.calendar-dates .fully-approved {
    background: #d1fae5;
    color: #065f46;
    border: 2px solid #10b981;
}

/* Hover Tooltip for Calendar - UNIQUE */
.calendar-tooltip {
    position: fixed;
    background: rgba(31, 41, 55, 0.95);
    color: white;
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 12px;
    z-index: 10000;
    pointer-events: none;
    opacity: 0;
    transition: opacity 0.3s;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
    max-width: 280px;
    backdrop-filter: blur(4px);
}

.calendar-tooltip.visible {
    opacity: 1;
}

.calendar-tooltip .tooltip-header {
    font-weight: 700;
    margin-bottom: 8px;
    color: #4a9dae;
    border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    padding-bottom: 6px;
}

.calendar-tooltip .tooltip-row {
    display: flex;
    justify-content: space-between;
    margin: 4px 0;
    gap: 12px;
}

.calendar-tooltip .tooltip-label {
    color: #9ca3af;
}

.calendar-tooltip .tooltip-value {
    font-weight: 600;
}

.calendar-tooltip .tooltip-status {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 10px;
    text-transform: uppercase;
    font-weight: 700;
    margin-top: 6px;
}

/* Calendar Legend - UNIQUE additions */
.calendar-legend .pending-box {
    background: #fef3c7;
    color: #92400e;
}

.calendar-legend .division-box {
    background: #dbeafe;
    color: #1e40af;
}

.calendar-legend .approved-box {
    background: #d1fae5;
    color: #065f46;
}

/* Request History Table - UNIQUE additions */
.request-history {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    margin-top: 24px;
}

.request-history h3 {
    margin: 0 0 16px 0;
    color: #1f2937;
    font-size: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Status Badge Variants - UNIQUE additions */
.status-badge.pending {
    background: #fef3c7;
    color: #92400e;
}

.status-badge.division-approved {
    background: #dbeafe;
    color: #1e40af;
}

.status-badge.fully-approved {
    background: #d1fae5;
    color: #065f46;
}

.status-badge.rejected {
    background: #fee2e2;
    color: #991b1b;
}

.status-badge.in-use {
    background: #fde68a;
    color: #92400e;
}

.status-badge.done {
    background: #d1fae5;
    color: #065f46;
}

/* Stat Card Variants - UNIQUE additions */
.stat-card.division-approved {
    border-left-color: #3b82f6;
}

.stat-card.admin-approved {
    border-left-color: #10b981;
}

.stat-card.rejected {
    border-left-color: #ef4444;
}

.stat-card.division-approved .stat-icon {
    background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
}

.stat-card.admin-approved .stat-icon {
    background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
}

.stat-card.rejected .stat-icon {
    background: linear-gradient(135deg, #ef4444 0%, #f87171 100%);
}

/* Animation delays for more cards - UNIQUE */
.stat-card:nth-child(5) {
    animation-delay: 0.5s;
}

.stat-card:nth-child(6) {
    animation-delay: 0.6s;
}

/* Responsive additions - UNIQUE */
@media (max-width: 768px) {
    .flow-steps {
        flex-direction: column;
        gap: 16px;
    }

    .flow-line {
        display: none;
    }

    .calendar-dates div {
        min-height: 35px;
        font-size: 12px;
    }
}
</style>