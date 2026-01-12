<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" type="CampusCare-icon" href="../images/2.png">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <title>CampusCare</title>
    <style>
        .roles-section {
            margin-bottom: 30px;
        }
        .roles-section h2 {
            font-size: 20px;
            color: var(--color-primary);
            margin-bottom: 10px;
        }
        .roles-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .roles-table th, .roles-table td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
        }
        .roles-table th {
            background-color: var(--color-primary);
            color: white;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        .add-role-button, .save-button, .delete-button {
            background-color: var(--color-primary);
            color: white;
            padding: 10px 20px;
            text-align: center;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }
        .delete-button {
            background-color: var(--color-danger);
        }
        .input-field {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            font-size: 14px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
    </style>
</head>

<body>

    <div class="container">
        <!-- Sidebar Section -->
<aside>
    <div class="toggle">
        <div class="logo">
            <img src="../images/2.png">
            <h2>Campus<span class="danger">Care</span></h2>
        </div>
        <div class="close" id="close-btn">
            <span class="material-icons-sharp">close</span>
        </div>
    </div>

    <div class="sidebar">
        <!-- Dashboard -->
        <a href="Admin.php">
            <span class="material-icons-sharp">dashboard</span>
            <h3>Dashboard</h3>
        </a>

        <!-- Patient Management -->
<div class="menu-item">
    <a href="" class="menu-link">
        <span class="material-icons-sharp">person_outline</span>
        <h3>Patient Management</h3>
    </a>
    <div class="submenu">
        <a href="managePatient.php">View Patients</a>
        <a href="patient.php">Add New Patient</a>
    </div>
</div>

        <!-- Appointments -->
<a href="appointment.php">
    <span class="material-icons-sharp">calendar_today</span>
    <h3>Appointments</h3>
</a>

        <!-- Medical Records -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">folder_shared</span>
                <h3>Medical Records</h3>
            </a>
            <div class="submenu">
                <a href="viewPatientHistory.php">Patient History</a>
                <a href="viewTreatmentLogs.php">Treatment Logs</a>
            </div>
        </div>

        <!-- Treatment & Services -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">healing</span>
                <h3>Treatment & Services</h3>
            </a>
            <div class="submenu">
                <a href="newTreatment.php">New Treatment</a>
                <a href="commonTreatments.php">Common Treatments</a>
            </div>
        </div>

        <!-- Referrals -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">swap_horiz</span>
                <h3>Referrals</h3>
            </a>
            <div class="submenu">
                <a href="newReferral.php">New Referral</a>
                <a href="referralsHistory.php">Referral History</a>
            </div>
        </div>

        <!-- Reports -->
        <div class="menu-item active">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">assessment</span>
                <h3>Reports</h3>
            </a>
            <div class="submenu">
                <a href="inventoryReports.php">Inventory Reports</a>
                <a href="referralReports.php">Referral Reports</a>
            </div>
        </div>

        <!-- Inventory Management -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">inventory</span>
                <h3>Inventory Management</h3>
            </a>
            <div class="submenu">
                <a href="viewInventory.php">View Inventory</a>
                <a href="updateInventory.php">Update Inventory</a>
            </div>
        </div>

        <!-- Settings -->
        <div class="menu-item active">
            <a href="#" class="menu-link active">
                <span class="material-icons-sharp">settings</span>
                <h3>Settings</h3>
            </a>
            <div class="submenu">
                <a href="userManagement.php" class="active">User Management</a>
                <a href="dataBackup.php">Data Backup</a>
            </div>
        </div>

        <!-- Database Management -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">storage</span>
                <h3>Database Management</h3>
            </a>
            <div class="submenu">
                <a href="createTable.php">Create Table</a>
                <a href="tables.php">Delete Table</a>
                <a href="tables2.php">Modify Table</a>
            </div>
        </div>

        <!-- Help & Support -->
        <div class="menu-item">
            <a href="#" class="menu-link">
                <span class="material-icons-sharp">help_outline</span>
                <h3>Help & Support</h3>
            </a>
            <div class="submenu">
                <a href="userGuide.php">User Guide</a>
                <a href="contactSupport.php">Contact Support</a>
            </div>
        </div>

        <!-- Logout -->
        <a href="../php/logout.php">
            <span class="material-icons-sharp">logout</span>
            <h3>Logout</h3>
        </a>
    </div>
</aside>
<!-- End of Sidebar Section -->

        <!-- Main Content -->
        <main>
            <div class="nav">
                <button id="menu-btn">
                    <span class="material-icons-sharp">
                        menu
                    </span>
                </button>
                <div class="dark-mode"  id="darkModeToggle">
                    <span class="material-icons-sharp light-icon active">
                        light_mode
                    </span>
                    <span class="material-icons-sharp dark-icon">
                        dark_mode
                    </span>
                </div>

                <div class="profile">
                    <div class="info">
                        <p>Hey, <b><?php echo htmlspecialchars($staffDetails['first_name']) . ' ' . htmlspecialchars($staffDetails['last_name']); ?></b></p>
                        <small class="text-muted"><?php echo htmlspecialchars($staffDetails['role']); ?></small>
                    </div>
                    <div class="profile-photo">
                    <img src="../<?php echo htmlspecialchars($staffDetails['image']); ?>" alt="Profile Image">
                    </div>
                </div>

            </div>
            <!-- End of Nav -->
            <h1>Manage User Roles</h1>
            <!-- Recent patients Table -->
            <div class="form-container">
                <!-- Roles Table Section -->
                <div class="roles-section">
                    <h2>Edit Role</h2>
                    <table class="roles-table">
                        <thead>
                            <tr>
                                <th>Role Name</th>
                                <th>Permissions</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- If "Edit" is clicked, the role fields are replaced with a form -->
                            <tr>
                                <td>
                                    <input type="text" id="editRoleName" class="input-field" value="Admin">
                                </td>
                                <td>
                                    <select id="editRolePermissions" class="input-field">
                                        <option value="View Own Health Records">View Own Health Records</option>
                                        <option value="Access to Patient Records, Treatments">Access to Patient Records, Treatments</option>
                                        <option value="Full Access" selected>Full Access</option>
                                    </select>
                                </td>                                
                                <td>
                                    <div class="action-buttons">
                                        <button class="save-button">Save</button>
                                        <button class="cancel-button">Cancel</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        
        </main>
        <!-- End of Main Content -->
    </div>

    <script src="../javascripts/mode.js"></script>
    <script src="../javascripts/index.js"></script>
    <script>
        // Select all edit buttons
        const editButtons = document.querySelectorAll('.edit-button');
    
        // Add a click event listener to each button
        editButtons.forEach(button => {
            button.addEventListener('click', () => {
                // Open the editRoles.php page when the edit button is clicked
                window.location.href = 'editRoles.php';
            });
        });
    </script>
    
</body>

</html>