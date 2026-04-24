// script.js - Main application logic for Arvo

// DOM Elements
const loginModal = document.getElementById('loginModal');
const loginForm = document.getElementById('loginForm');
const registerForm = document.getElementById('registerForm');
const showRegister = document.getElementById('showRegister');
const showLogin = document.getElementById('showLogin');
const logoutBtn = document.getElementById('logoutBtn');
const mainContent = document.getElementById('mainContent');
const navLinks = document.querySelectorAll('.nav-link');
const pages = document.querySelectorAll('.page');
const themeToggle = document.getElementById('themeToggle');

// Modal Elements
const editScheduleModal = document.getElementById('editScheduleModal');
const editNoteModal = document.getElementById('editNoteModal');
const editGoalModal = document.getElementById('editGoalModal');
const eventModal = document.getElementById('eventModal');
const closeEventModal = document.getElementById('closeEventModal');

// Calendar Elements
const currentMonthElement = document.getElementById('currentMonth');
const calendarDaysElement = document.getElementById('calendarDays');
const prevMonthBtn = document.getElementById('prevMonth');
const nextMonthBtn = document.getElementById('nextMonth');

// Global variables
let currentUser = null;
let currentDate = new Date();
let currentMonth = currentDate.getMonth();
let currentYear = currentDate.getFullYear();
let editingScheduleId = null;
let editingNoteId = null;
let editingGoalId = null;

// Safe JSON parser: checks content-type and handles HTML/error pages gracefully
function parseJSONSafe(res) {
    const contentType = res.headers.get('content-type') || '';
    if (!res.ok) {
        // Try to parse JSON error body, otherwise return text
        if (contentType.includes('application/json')) {
            return res.json().then(errObj => Promise.reject({ status: res.status, body: errObj }));
        }
        return res.text().then(text => Promise.reject(new Error(`HTTP ${res.status}: ${text.slice(0,300)}`)));
    }

    if (contentType.includes('application/json')) {
        return res.json();
    }

    return res.text().then(text => Promise.reject(new Error('Expected JSON response but got HTML/text: ' + text.slice(0,300))));
}

// Initialize the application
document.addEventListener('DOMContentLoaded', function() {
    initApp();
});

function initApp() {
    loadTheme();

    const savedUser = localStorage.getItem("arvo_user");

    if (savedUser) {
        // Validate login with backend
        fetch("backend/profile/get_profile.php")
            .then(parseJSONSafe)
            .then(data => {
                if (data.status === "success") {
                    showMainApp();
                    loadDashboardData();
                    showPage("dashboard");
                } else {
                    showLoginModal();
                }
            })
            .catch(() => showLoginModal());
    } else {
        showLoginModal();
    }

    if (!window.location.hash) {
    window.location.hash = "#dashboard";
    }

    setupEventListeners();

    const today = new Date().toISOString().split('T')[0];
    document.getElementById('scheduleDate').value = today;
    document.getElementById('goalDeadline').value = today;

    document.getElementById('progressValue').textContent = '0%';
}

function setupEventListeners() {
    // Login/Register forms
    loginForm.addEventListener('submit', handleLogin);
    registerForm.addEventListener('submit', handleRegister);
    showRegister.addEventListener('click', showRegisterForm);
    showLogin.addEventListener('click', showLoginForm);
    logoutBtn.addEventListener('click', handleLogout);

    // Navbar dropdown toggle
    document.querySelectorAll('.drop-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const dropdown = e.target.closest('.dropdown').querySelector('.dropdown-content');
            dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
        });
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.dropdown')) {
            document.querySelectorAll('.dropdown-content').forEach(dropdown => {
                dropdown.style.display = 'none';
            });
        }
    });
    
    // Theme toggle
    themeToggle.addEventListener('click', toggleTheme);

    // Navigation
    navLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const pageName = e.currentTarget.getAttribute('data-page');
            showPage(pageName);
            setActiveNavLink(pageName);
        });
    });

    // Schedule form
    document.getElementById('scheduleForm').addEventListener('submit', handleAddSchedule);
    
    // Edit Schedule Modal
    document.getElementById('editScheduleForm').addEventListener('submit', handleUpdateSchedule);
    document.getElementById('closeEditScheduleModal').addEventListener('click', () => {
        editScheduleModal.classList.add('hidden');
    });
    
    // Notes form
    document.getElementById('notesForm').addEventListener('submit', handleAddNote);
    
    // Edit Note Modal
    document.getElementById('editNoteForm').addEventListener('submit', handleUpdateNote);
    document.getElementById('closeEditNoteModal').addEventListener('click', () => {
        editNoteModal.classList.add('hidden');
    });
    
    // Goals form
    document.getElementById('goalsForm').addEventListener('submit', handleAddGoal);
    document.getElementById('goalProgress').addEventListener('input', (e) => {
        document.getElementById('progressValue').textContent = `${e.target.value}%`;
    });
    
    // Edit Goal Modal
    document.getElementById('editGoalForm').addEventListener('submit', handleUpdateGoal);
    document.getElementById('editGoalProgress').addEventListener('input', (e) => {
        document.getElementById('editProgressValue').textContent = `${e.target.value}%`;
    });
    document.getElementById('closeEditGoalModal').addEventListener('click', () => {
        editGoalModal.classList.add('hidden');
    });
    
    // Profile form
    document.getElementById('profileForm').addEventListener('submit', handleUpdateProfile);

    // Password form
    document.getElementById('passwordForm').addEventListener('submit', handleChangePassword);
    
    // Schedule filters
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const filter = e.currentTarget.getAttribute('data-filter');
            filterSchedules(filter);
            setActiveFilter(e.currentTarget);
        });
    });
    
    // Note search
    document.getElementById('noteSearch').addEventListener('input', searchNotes);
    
    // Quick action buttons
    document.querySelectorAll('.btn-hero, .btn-hero-outline, .quick-actions button, .view-all').forEach(button => {
        button.addEventListener('click', (e) => {
            e.preventDefault();
            const pageName = button.getAttribute('data-page');
            if (pageName) {
                showPage(pageName);
                setActiveNavLink(pageName);
            }
        });
    });
    
    // Calendar navigation
    prevMonthBtn.addEventListener('click', () => {
        currentMonth--;
        if (currentMonth < 0) {
            currentMonth = 11;
            currentYear--;
        }
        renderCalendar();
    });
    
    nextMonthBtn.addEventListener('click', () => {
        currentMonth++;
        if (currentMonth > 11) {
            currentMonth = 0;
            currentYear++;
        }
        renderCalendar();
    });
    
    // Event modal
    closeEventModal.addEventListener('click', () => {
        eventModal.classList.add('hidden');
    });

    // Export data button
    document.getElementById('exportData').addEventListener('click', handleExportData);
    
    // Delete account button
    document.getElementById('deleteAccount').addEventListener('click', handleDeleteAccount);
    
    // Initialize dropdown items
    document.querySelectorAll('.dropdown-content a[data-page]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const pageName = e.currentTarget.getAttribute('data-page');
            if (pageName === 'profile') {
                showPage(pageName);
                setActiveNavLink(pageName);
            }
        });
    });

    // Footer link handlers
    document.querySelectorAll('.footer-link[data-page]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const pageName = e.currentTarget.getAttribute('data-page');
            showPage(pageName);
            setActiveNavLink(pageName);
        });
    });
}

// Theme Functions
function loadTheme() {
    const theme = localStorage.getItem('arvo-theme') || 'light';
    document.documentElement.setAttribute('data-theme', theme);
    updateThemeButton(theme);
}

function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    const newTheme = currentTheme === 'light' ? 'dark' : 'light';
    
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('arvo-theme', newTheme);
    updateThemeButton(newTheme);
}

function updateThemeButton(theme) {
    const icon = themeToggle.querySelector('i');
    const text = theme === 'light' ? 'Mode Gelap' : 'Mode Terang';
    
    icon.className = theme === 'light' ? 'fas fa-moon' : 'fas fa-sun';
    themeToggle.innerHTML = `<i class="${icon.className}"></i> ${text}`;
}

// Authentication functions
function handleLogin(e) {
    e.preventDefault();

    const formData = new FormData(loginForm);

    fetch("backend/login.php", {
        method: "POST",
        body: formData
    })
    .then(parseJSONSafe)
    .then(data => {
        if (data.status === "success") {
            // simpan user ke localStorage
            localStorage.setItem("arvo_user", JSON.stringify(data.user));
            showMainApp();
            window.location.hash = "#dashboard";
            loadDashboardData();
            showNotification("Login berhasil!", "success");
        } else {
            showNotification(data.message, "error");
        }
    });
}

function handleRegister(e) {
    e.preventDefault();

    const formData = new FormData(registerForm);

    fetch("backend/register.php", {
        method: "POST",
        body: formData
    })
    .then(parseJSONSafe)
    .then(data => {
        if (data.status === "success") {
            showNotification("Registrasi berhasil!", "success");
            showLoginForm(e);
        } else {
            showNotification(data.message, "error");
        }
    });
}

function handleLogout() {
    localStorage.removeItem("arvo_user");

    fetch("backend/logout.php").catch(() => {});
    
    showLoginModal();
    showNotification("Anda telah logout", "info");
}

// UI Functions
function showLoginModal() {
    loginModal.style.display = 'flex';
    mainContent.classList.add('hidden');

    showLoginForm({preventDefault: () => {}});
}

function showMainApp() {
    loginModal.style.display = 'none';
    mainContent.classList.remove('hidden');
}

function showLoginForm(e) {
    e.preventDefault();
    loginForm.classList.remove('hidden');
    registerForm.classList.add('hidden');

    // Reset forms
    loginForm.reset();
    registerForm.reset();
}

function showRegisterForm(e) {
    e.preventDefault();
    loginForm.classList.add('hidden');
    registerForm.classList.remove('hidden');

    // Reset forms
    loginForm.reset();
    registerForm.reset();
}

function showPage(pageName) {
    console.log('Menampilkan halaman:', pageName);
    
    // Sembunyikan semua halaman
    pages.forEach(page => {
        page.classList.remove('active');
    });
    
    // Tampilkan halaman yang dipilih
    const pageElement = document.getElementById(pageName);
    if (pageElement) {
        pageElement.classList.add('active');
        
        // Scroll ke atas
        window.scrollTo({ top: 0, behavior: 'smooth' });
        
        // Load page-specific data
        switch(pageName) {
            case 'dashboard':
                loadDashboardData();
                break;
            case 'schedule':
                loadSchedules();
                // Reset filter ke "Semua"
                document.querySelectorAll('.filter-btn').forEach(btn => {
                    btn.classList.remove('active');
                });
                const allFilterBtn = document.querySelector('.filter-btn[data-filter="all"]');
                if (allFilterBtn) {
                    allFilterBtn.classList.add('active');
                    filterSchedules('all');
                }
                break;
            case 'calendar':
                renderCalendar();
                break;
            case 'notes':
                loadNotes();
                // Reset pencarian
                const noteSearch = document.getElementById('noteSearch');
                if (noteSearch) noteSearch.value = '';
                break;
            case 'goals':
                loadGoals();
                break;
            case 'profile':
                loadProfile();
                break;
        }
    }
}

function setActiveNavLink(pageName) {
    console.log('Set active nav untuk:', pageName);
    
    // Remove active class from all nav links
    navLinks.forEach(link => {
        link.classList.remove('active');
    });
    
    // Add active class to clicked nav link
    const activeLink = document.querySelector(`.nav-link[data-page="${pageName}"]`);
    if (activeLink) {
        activeLink.classList.add('active');
    }

    // Also set active for dropdown items if on profile page
    if (pageName === 'profile') {
        const profileDropdownItem = document.querySelector('.dropdown-content a[data-page="profile"]');
        if (profileDropdownItem) {
            document.querySelectorAll('.dropdown-content a').forEach(item => {
                item.classList.remove('active');
            });
            profileDropdownItem.classList.add('active');
        }
    }
}

function setActiveFilter(activeFilter) {
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    activeFilter.classList.add('active');
}

// Data Management Functions
function handleAddSchedule(e) {
    e.preventDefault();

    const user = JSON.parse(localStorage.getItem("arvo_user"));
    if (!user) {
        showNotification("Silakan login terlebih dahulu!", "error");
        return;
    }

    const formData = new FormData(e.target);

    fetch("backend/schedule/add_schedule.php", {
        method: "POST",
        body: formData
    })
    .then(parseJSONSafe)
    .then(data => {
        if (data.status === "success") {
            showNotification("Jadwal berhasil ditambahkan!", "success");
            e.target.reset();
            loadSchedules();
            renderCalendar();
            loadDashboardData();
        } else {
            showNotification(data.message || "Gagal menambahkan jadwal", "error");
        }
    })
    .catch(err => {
        console.error("Error adding schedule:", err);
        showNotification("Terjadi kesalahan: " + (err.message || err), "error");
    });
}

function openEditScheduleModal(id) {

    const user = JSON.parse(localStorage.getItem("arvo_user"));

    fetch("backend/schedule/get_schedule.php?id=" + id)
    .then(parseJSONSafe)
    .then(data => {
        if (data.status !== "success" || !data.schedule) {
            showNotification("Gagal memuat data jadwal untuk diedit", "error");
            return;
        }

        const sch = data.schedule;

        editingScheduleId = id;
        const elId = document.getElementById("editScheduleId");
        if (elId) elId.value = sch.id || id;
        document.getElementById("editScheduleTitle").value = sch.title || "";
        document.getElementById("editScheduleDate").value = sch.date || "";
        document.getElementById("editScheduleTime").value = sch.time || "";
        document.getElementById("editScheduleType").value = sch.type || "";
        document.getElementById("editSchedulePriority").value = sch.priority || "";
        document.getElementById("editScheduleDescription").value = sch.description || "";
        document.getElementById("editScheduleCompleted").checked = sch.completed == 1;

        editScheduleModal.classList.remove("hidden");
    })
    .catch(err => {
        console.error('Error loading schedule for edit:', err);
        showNotification('Gagal memuat jadwal: ' + (err.message || err), 'error');
    });
}

// Jadikan fungsi openEditScheduleModal tersedia secara global
window.openEditScheduleModal = openEditScheduleModal;

function handleUpdateSchedule(e) {
    e.preventDefault();
    // Build FormData with backend-expected field names
    const formData = new FormData();
    const id = document.getElementById('editScheduleId') ? document.getElementById('editScheduleId').value : '';
    formData.append('id', id);
    formData.append('title', document.getElementById('editScheduleTitle').value || '');
    formData.append('date', document.getElementById('editScheduleDate').value || '');
    formData.append('time', document.getElementById('editScheduleTime').value || '');
    formData.append('type', document.getElementById('editScheduleType').value || '');
    formData.append('priority', document.getElementById('editSchedulePriority').value || '');
    formData.append('description', document.getElementById('editScheduleDescription').value || '');
    formData.append('completed', document.getElementById('editScheduleCompleted').checked ? 1 : 0);

    fetch("backend/schedule/edit_schedule.php", {
        method: "POST",
        body: formData
    })
    .then(parseJSONSafe)
    .then(data => {
        if (data.status === "success") {
            showNotification("Jadwal berhasil diperbarui!", "success");
            editScheduleModal.classList.add("hidden");
            loadSchedules();
            renderCalendar();
            loadDashboardData();
        } else {
            showNotification(data.message || "Gagal memperbarui jadwal", "error");
        }
    })
    .catch(err => {
        console.error('Error updating schedule:', err);
        showNotification('Terjadi kesalahan: ' + (err.message || err), 'error');
    });
}

function toggleScheduleCompleted(id) {
    const formData = new FormData();
    formData.append("id", id);

    fetch("backend/schedule/toggle_completed.php", {
        method: "POST",
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        loadSchedules();
        loadDashboardData();
        showNotification("Status jadwal diperbarui", "success");
    });
}

function handleAddNote(e) {
    e.preventDefault();

    const user = JSON.parse(localStorage.getItem("arvo_user"));
    if (!user) {
        showNotification("Silakan login terlebih dahulu!", "error");
        return;
    }

    const formData = new FormData(e.target);

    fetch("backend/notes/add_note.php", {
        method: "POST",
        body: formData
    })
    .then(parseJSONSafe)
    .then(data => {
        if (data.status === "success") {
            showNotification("Notulensi berhasil ditambahkan!", "success");
            e.target.reset();
            loadNotes();
            loadDashboardData();
        } else {
            showNotification(data.message || "Gagal menambahkan notulensi", "error");
        }
    })
    .catch(err => {
        console.error("Error adding note:", err);
        showNotification("Terjadi kesalahan: " + (err.message || err), "error");
    });
}

function openEditNoteModal(noteId) {

    fetch("backend/notes/get_note.php?id=" + noteId)
    .then(parseJSONSafe)
    .then(data => {
        if (data.status !== "success" || !data.note) {
            showNotification("Gagal memuat notulensi untuk diedit", "error");
            return;
        }

        const note = data.note;

        editingNoteId = noteId;

        const elId = document.getElementById("editNoteId"); if (elId) elId.value = note.id || noteId;
        document.getElementById("editNoteTitle").value = note.title || "";
        document.getElementById("editNoteCategory").value = note.category || "";
        document.getElementById("editNoteContent").value = note.content || "";

        editNoteModal.classList.remove("hidden");
    })
    .catch(err => {
        console.error('Error loading note for edit:', err);
        showNotification('Gagal memuat notulensi: ' + (err.message || err), 'error');
    });
}

// Jadikan fungsi openEditNoteModal tersedia secara global
window.openEditNoteModal = openEditNoteModal;

function handleUpdateNote(e) {
    e.preventDefault();
    // Build FormData mapping to backend fields
    const formData = new FormData();
    const id = document.getElementById('editNoteId') ? document.getElementById('editNoteId').value : '';
    formData.append('id', id);
    formData.append('title', document.getElementById('editNoteTitle').value || '');
    formData.append('category', document.getElementById('editNoteCategory').value || '');
    formData.append('content', document.getElementById('editNoteContent').value || '');

    fetch("backend/notes/edit_note.php", {
        method: "POST",
        body: formData
    })
    .then(parseJSONSafe)
    .then(data => {
        if (data.status === "success") {
            showNotification("Notulensi berhasil diperbarui!", "success");
            editNoteModal.classList.add("hidden");
            loadNotes();
            loadDashboardData();
        } else {
            showNotification(data.message || "Gagal memperbarui notulensi", "error");
        }
    })
    .catch(err => {
        console.error('Error updating note:', err);
        showNotification('Terjadi kesalahan: ' + (err.message || err), 'error');
    });
}

function handleAddGoal(e) {
    e.preventDefault();

    const user = JSON.parse(localStorage.getItem("arvo_user"));
    if (!user) {
        showNotification("Silakan login terlebih dahulu!", "error");
        return;
    }

    const formData = new FormData(e.target);

    fetch("backend/goals/add_goal.php", {
        method: "POST",
        body: formData
    })
    .then(parseJSONSafe)
    .then(data => {
        if (data.status === "success") {
            showNotification("Target berhasil disimpan!", "success");
            e.target.reset();
            loadGoals();
            loadDashboardData();
        } else {
            showNotification(data.message || "Gagal menambahkan target", "error");
        }
    })
    .catch(err => {
        console.error("Error adding goal:", err);
        showNotification("Terjadi kesalahan: " + err.message, "error");
    });
}

function openEditGoalModal(goalId) {

    fetch("backend/goals/get_goal.php?id=" + goalId)
    .then(parseJSONSafe)
    .then(data => {
        if (data.status !== "success" || !data.goal) {
            showNotification("Gagal memuat target untuk diedit", "error");
            return;
        }

        const goal = data.goal;

        editingGoalId = goalId;

        const elId = document.getElementById("editGoalId"); if (elId) elId.value = goal.id || goalId;
        document.getElementById("editGoalTitle").value = goal.title || "";
        document.getElementById("editGoalDescription").value = goal.description || "";
        document.getElementById("editGoalProgress").value = goal.progress || 0;
        document.getElementById("editProgressValue").textContent = `${goal.progress || 0}%`;

        editGoalModal.classList.remove("hidden");
    })
    .catch(err => {
        console.error('Error loading goal for edit:', err);
        showNotification('Gagal memuat target: ' + (err.message || err), 'error');
    });
}

// Jadikan fungsi openEditGoalModal tersedia secara global
window.openEditGoalModal = openEditGoalModal;

function handleUpdateGoal(e) {
    e.preventDefault();
    // Build FormData mapping to backend fields
    const formData = new FormData();
    const id = document.getElementById('editGoalId') ? document.getElementById('editGoalId').value : '';
    formData.append('id', id);
    formData.append('title', document.getElementById('editGoalTitle').value || '');
    formData.append('description', document.getElementById('editGoalDescription').value || '');
    formData.append('progress', document.getElementById('editGoalProgress').value || 0);
    // optional fields if present
    const deadlineEl = document.getElementById('editGoalDeadline');
    if (deadlineEl) formData.append('deadline', deadlineEl.value || '');
    const typeEl = document.getElementById('editGoalType');
    if (typeEl) formData.append('type', typeEl.value || '');

    fetch("backend/goals/edit_goal.php", {
        method: "POST",
        body: formData
    })
    .then(parseJSONSafe)
    .then(data => {
        if (data.status === "success") {
            showNotification("Target berhasil diperbarui!", "success");
            editGoalModal.classList.add("hidden");
            loadGoals();
            loadDashboardData();
        } else {
            showNotification(data.message || "Gagal memperbarui target", "error");
        }
    })
    .catch(err => {
        console.error('Error updating goal:', err);
        showNotification('Terjadi kesalahan: ' + (err.message || err), 'error');
    });
}

function handleUpdateProfile(e) {
    e.preventDefault();

    const formData = new FormData();
    formData.append("profileName", document.getElementById("profileName").value);
    formData.append("profileEmail", document.getElementById("profileEmail").value);
    formData.append("profileInstitution", document.getElementById("profileInstitution").value);
    formData.append("profileMajor", document.getElementById("profileMajor").value);
    formData.append("profileBio", document.getElementById("profileBio").value);

    fetch("backend/profile/update_profile.php", {
        method: "POST",
        body: formData
    })
    .then(parseJSONSafe)
    .then(data => {
        if (data.status === "success") {
            showNotification("Profil berhasil diperbarui!", "success");
        } else {
            showNotification(data.message || "Gagal memperbarui profil", "error");
        }
    })
    .catch(err => {
        console.error('Error updating profile:', err);
        showNotification('Terjadi kesalahan: ' + (err.message || err), 'error');
    });
}

function handleChangePassword(e) {
    e.preventDefault();

    const formData = new FormData();
    formData.append("currentPassword", document.getElementById("currentPassword").value);
    formData.append("newPassword", document.getElementById("newPassword").value);
    formData.append("confirmPassword", document.getElementById("confirmPassword").value);

    fetch("backend/profile/change_password.php", {
        method: "POST",
        body: formData
    })
    .then(parseJSONSafe)
    .then(data => {
        if (data.status === "success") {
            showNotification("Password berhasil diganti!", "success");
        } else {
            showNotification(data.message || "Gagal mengganti password", "error");
        }
    })
    .catch(err => {
        console.error('Error changing password:', err);
        showNotification('Terjadi kesalahan: ' + (err.message || err), 'error');
    });
}

function handleExportData() {
    const user = JSON.parse(localStorage.getItem("arvo_user"));
    if (!user) {
        showNotification("Silakan login terlebih dahulu!", "error");
        return;
    }

    // Langsung download file export dari backend
    window.location.href = "backend/export_data.php?user_id=" + user.id;

    showNotification("Data sedang diunduh...", "info");
}

function handleDeleteAccount() {
    const user = JSON.parse(localStorage.getItem("arvo_user"));
    if (!user) {
        showNotification("Silakan login terlebih dahulu!", "error");
        return;
    }
    if (!confirm("Apakah Anda yakin ingin menghapus akun Anda? Tindakan ini tidak dapat dibatalkan.")) {
        return;
    }

    const formData = new FormData();

    fetch("backend/delete_account.php", {
        method: "POST",
        body: formData
    })
    .then(parseJSONSafe)
    .then(data => {
        if (data.status === "success") {
            localStorage.removeItem("arvo_user");
            showLoginModal();
            showNotification("Akun Anda telah dihapus.", "info");
        } else {
            showNotification(data.message || "Gagal menghapus akun", "error");
        }
    })
    .catch(err => {
        console.error('Error deleting account:', err);
        showNotification('Terjadi kesalahan: ' + (err.message || err), 'error');
    });
}

// Data Loading Functions
function loadDashboardData() {
    const user = JSON.parse(localStorage.getItem("arvo_user"));
    if (!user) return;

    // Update navbar username
    const navUser = document.getElementById("navUsername");
    if (navUser) navUser.textContent = user.username;

    // Update greeting
    const userGreeting = document.getElementById("userGreeting");
    if (userGreeting) userGreeting.textContent = `Welcome, ${user.username}!`;

    // Update hero section username
    const userNameElement = document.getElementById("userName");
    if (userNameElement) userNameElement.textContent = user.username;

    // Load statistik via backend
    fetch("backend/get_stats.php")
        .then(parseJSONSafe)
        .then(data => {
            if (data.status === "success") {
                document.getElementById("totalSchedules").textContent = data.total_schedules;
                document.getElementById("totalNotes").textContent = data.total_notes;
                document.getElementById("completedTasks").textContent = data.completed_tasks;
                document.getElementById("activeDays").textContent = data.active_days;
                document.getElementById("highPriorityTasks").textContent = data.high_priority;
                document.getElementById("goalsProgress").textContent = data.goals_progress + "%";

                loadTodayActivities();
            }
        });

    // Today's date
    const todayDateElement = document.getElementById("todayDate");
    if (todayDateElement) {
        todayDateElement.textContent = formatDate(new Date());
    }

    loadMiniCalendar();
    setDailyQuote();
}

function loadSchedules() {
    const user = JSON.parse(localStorage.getItem("arvo_user"));
    if (!user) return;

    fetch("backend/schedule/get_schedule.php")
        .then(parseJSONSafe)
        .then(data => {
            const schedules = data.schedules || [];
            const scheduleList = document.getElementById("scheduleList");

            if (!scheduleList) return;

            if (schedules.length === 0) {
                scheduleList.innerHTML = `
                    <div class="no-activities">
                        <i class="fas fa-calendar-plus"></i>
                        <p>Belum ada jadwal</p>
                        <p class="text-muted">Tambahkan jadwal pertama Anda!</p>
                    </div>`;
                return;
            }

            // Sort logic
            schedules.sort((a, b) => {
                if (a.completed !== b.completed) return a.completed ? 1 : -1;
                const order = { high: 0, medium: 1, low: 2 };
                if (order[a.priority] !== order[b.priority]) return order[a.priority] - order[b.priority];
                return a.date.localeCompare(b.date) || a.time.localeCompare(b.time);
            });

            scheduleList.innerHTML = schedules.map(s => `
                <div class="schedule-item ${s.completed ? 'completed' : ''}" data-type="${s.type}">
                    <div class="schedule-header">
                        <h4>${s.title}
                        ${s.completed ? '<i class="fas fa-check-circle" style="color: green;"></i>' : ''}
                        </h4>
                        <span class="schedule-date">${formatDate(new Date(s.date))} • ${formatTime(s.time)}</span>
                        <span class="priority-badge">${getPriorityLabel(s.priority)}</span>
                    </div>

                    <div class="schedule-type ${s.type}">${getTypeLabel(s.type)}</div>
                    ${s.description ? `<p class="schedule-description">${s.description}</p>` : ''}

                    <div class="schedule-actions">
                        <button onclick="toggleScheduleCompleted(${s.id})" class="btn-outline btn-small">
                            ${s.completed ? "Batal Selesai" : "Tandai Selesai"}
                        </button>
                        <button onclick="openEditScheduleModal(${s.id})" class="btn-outline btn-small">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button onclick="deleteSchedule(${s.id})" class="btn-outline btn-small">
                            <i class="fas fa-trash"></i> Hapus
                        </button>
                    </div>
                </div>
            `).join('');
        });
}

function loadNotes() {
    fetch("backend/notes/get_note.php")
        .then(parseJSONSafe)
        .then(data => {
            const notes = data.notes || [];
            const notesList = document.getElementById("notesList");
            const noteCount = document.getElementById("noteCount");

            if (!notesList || !noteCount) return;

            noteCount.textContent = `${notes.length} notulensi ditemukan`;

            if (notes.length === 0) {
                notesList.innerHTML = `
                    <div class="no-activities">
                        <i class="fas fa-sticky-note"></i>
                        <p>Belum ada notulensi</p>
                        <p class="text-muted">Buat notulensi pertama Anda!</p>
                    </div>`;
                return;
            }

            notes.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));

            notesList.innerHTML = notes.map(n => `
                <div class="note-item" data-category="${n.category}">
                    <div class="note-header">
                        <h4>${n.title}</h4>
                        <span class="note-category">${getCategoryLabel(n.category)}</span>
                    </div>
                    <div class="note-date">${formatDateTime(new Date(n.created_at))}</div>
                    <div class="note-content">${n.content}</div>
                    <div class="note-actions">
                        <button onclick="openEditNoteModal(${n.id})" class="btn-outline btn-small">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button onclick="deleteNote(${n.id})" class="btn-outline btn-small">
                            <i class="fas fa-trash"></i> Hapus
                        </button>
                    </div>
                </div>
            `).join('');
        });
}

function loadGoals() {
    fetch("backend/goals/get_goal.php")
        .then(parseJSONSafe)
        .then(data => {
            const goals = data.goals || [];
            const goalsList = document.getElementById("goalsList");

            if (!goalsList) return;

            if (goals.length === 0) {
                goalsList.innerHTML = `
                    <div class="no-activities">
                        <i class="fas fa-bullseye"></i>
                        <p>Belum ada target</p>
                        <p class="text-muted">Buat target pertama Anda!</p>
                    </div>`;
                return;
            }

            goalsList.innerHTML = goals.map(g => `
                <div class="goal-item">
                    <div class="goal-header">
                        <div class="goal-title">${g.title}</div>
                        <span class="goal-type ${g.type}">${getGoalTypeLabel(g.type)}</span>
                    </div>

                    <div class="goal-description">${g.description}</div>

                    ${g.deadline ? `<div class="goal-deadline">Tenggat: ${formatDate(new Date(g.deadline))}</div>` : ''}

                    <div class="goal-progress-container">
                        <div class="goal-progress-info">
                            <span>Progress: ${g.progress}%</span>
                        </div>

                        <div class="progress-bar">
                            <div class="progress-fill" style="width:${g.progress}%"></div>
                        </div>
                    </div>

                    <div class="goal-actions">
                        <button onclick="openEditGoalModal(${g.id})" class="btn-outline btn-small">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button onclick="deleteGoal(${g.id})" class="btn-outline btn-small">
                            <i class="fas fa-trash"></i> Hapus
                        </button>
                    </div>
                </div>
            `).join('');
        });
}

function loadProfile() {
    fetch("backend/profile/get_profile.php")
        .then(parseJSONSafe)
        .then(data => {
            if (data.status !== "success") {
                showNotification("Gagal memuat profil!", "error");
                return;
            }

            // Response dari backend adalah {status, user: {...}}
            const user = data.user; // Penting! Backend mengembalikan "user" bukan "profile"
            
            if (!user) {
                showNotification("Data profil tidak lengkap!", "error");
                return;
            }

            document.getElementById("profileName").value = user.username || "";
            document.getElementById("profileEmail").value = user.email || "";
            document.getElementById("profileInstitution").value = user.institution || "";
            document.getElementById("profileMajor").value = user.major || "";
            document.getElementById("profileBio").value = user.bio || "";
        })
        .catch(err => {
            console.error("Error loading profile:", err);
            showNotification("Gagal memuat profil: " + err.message, "error");
        });
}

function loadTodayActivities() {
    const user = JSON.parse(localStorage.getItem("arvo_user"));
    if (!user) return;

    const today = new Date().toISOString().split("T")[0]; // format YYYY-MM-DD
    const activitiesList = document.getElementById("todayActivities");

    if (!activitiesList) return;

    // Ambil semua jadwal user
    fetch("backend/schedule/get_schedule.php")
        .then(parseJSONSafe)
        .then(data => {
            if (data.status !== "success") {
                activitiesList.innerHTML = `
                    <div class="no-activities">
                        <i class="fas fa-times-circle"></i>
                        <p>Gagal memuat jadwal hari ini</p>
                    </div>`;
                return;
            }

            // Filter jadwal hari ini
            const todaySchedules = data.schedules.filter(s => s.date === today);

            // Jika kosong
            if (todaySchedules.length === 0) {
                activitiesList.innerHTML = `
                    <div class="no-activities">
                        <i class="fas fa-calendar-check"></i>
                        <p>Tidak ada kegiatan hari ini</p>
                    </div>`;
                return;
            }

            // Sort berdasarkan waktu
            todaySchedules.sort((a, b) => a.time.localeCompare(b.time));

            // Render list
            activitiesList.innerHTML = todaySchedules.map(schedule => {
                const priorityClass = `priority-${schedule.priority}`;
                const priorityText =
                    schedule.priority === "high" ? "Tinggi" :
                    schedule.priority === "medium" ? "Sedang" : "Rendah";

                return `
                    <div class="activity-item ${schedule.completed ? "completed" : ""}">
                        <div class="activity-time">${formatTime(schedule.time)}</div>

                        <div class="activity-details">
                            <div class="activity-title">
                                ${schedule.title}
                                ${
                                    schedule.completed
                                        ? '<i class="fas fa-check-circle" style="color:#4CAF50;"></i>'
                                        : ""
                                }
                                <span class="priority-badge ${priorityClass}">${priorityText}</span>
                            </div>

                            <div class="activity-type">${getTypeLabel(schedule.type)}</div>
                        </div>
                    </div>
                `;
            }).join('');
        });
}

// Calendar Functions
function renderCalendar() {
    if (!currentMonthElement || !calendarDaysElement) return;

    const user = JSON.parse(localStorage.getItem("arvo_user"));
    if (!user) return;

    // Update month header
    const monthNames = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    // PASTIKAN currentMonth dan currentYear sudah didefinisikan
    if (typeof currentMonth === 'undefined') {
        const now = new Date();
        currentMonth = now.getMonth();
        currentYear = now.getFullYear();
    }

    currentMonthElement.textContent = `${monthNames[currentMonth]} ${currentYear}`;

    // Calculate calendar layout
    const firstDay = new Date(currentYear, currentMonth, 1);
    const lastDay = new Date(currentYear, currentMonth + 1, 0);
    const totalDays = lastDay.getDate();
    const firstDayIndex = firstDay.getDay() === 0 ? 6 : firstDay.getDay() - 1; // Adjust for Monday=0

    // Fetch schedules from backend
    fetch("backend/schedule/get_schedule.php")
        .then(parseJSONSafe)
        .then(data => {
            let schedules = [];
            if (data.status === "success" && data.schedules) {
                schedules = data.schedules;
            }

            // Build calendar HTML
            let calendarHTML = '';

            // Previous month days
            const prevMonthLastDay = new Date(currentYear, currentMonth, 0).getDate();
            for (let i = firstDayIndex; i > 0; i--) {
                calendarHTML += `<div class="calendar-day other-month"><div class="day-number">${prevMonthLastDay - i + 1}</div></div>`;
            }

            // Today checker
            const today = new Date();
            const isToday = (day) =>
                today.getDate() === day &&
                today.getMonth() === currentMonth &&
                today.getFullYear() === currentYear;

            // Current month days
            for (let day = 1; day <= totalDays; day++) {
                const dateStr = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                const daySchedules = schedules.filter(s => s.date === dateStr);

                let className = "calendar-day";
                if (isToday(day)) className += " today";
                if (daySchedules.length > 0) className += " has-event";

                calendarHTML += `
                    <div class="${className}" data-date="${dateStr}">
                        <div class="day-number">${day}</div>
                        ${daySchedules.length > 0 ? `
                            <div class="event-dots">
                                ${daySchedules.map(s => `<div class="event-dot ${s.type}"></div>`).join('')}
                            </div>` : ''}
                    </div>
                `;
            }

            // Next month days
            const totalCells = 42;
            const remainingCells = totalCells - (firstDayIndex + totalDays);
            for (let i = 1; i <= remainingCells; i++) {
                calendarHTML += `<div class="calendar-day other-month"><div class="day-number">${i}</div></div>`;
            }

            calendarDaysElement.innerHTML = calendarHTML;

            // Add day click event
            document.querySelectorAll('.calendar-day:not(.other-month)').forEach(day => {
                day.addEventListener('click', () => {
                    const date = day.getAttribute("data-date");
                    showEventsForDate(date);
                });
            });
        })
        .catch(err => {
            console.error('Error fetching schedules:', err);
            // Render calendar tanpa event jika fetch gagal
            let calendarHTML = '';
            const prevMonthLastDay = new Date(currentYear, currentMonth, 0).getDate();
            for (let i = firstDayIndex; i > 0; i--) {
                calendarHTML += `<div class="calendar-day other-month"><div class="day-number">${prevMonthLastDay - i + 1}</div></div>`;
            }
            const today = new Date();
            const isToday = (day) =>
                today.getDate() === day &&
                today.getMonth() === currentMonth &&
                today.getFullYear() === currentYear;
            for (let day = 1; day <= totalDays; day++) {
                let className = "calendar-day";
                if (isToday(day)) className += " today";
                const dateStr = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                calendarHTML += `<div class="${className}" data-date="${dateStr}"><div class="day-number">${day}</div></div>`;
            }
            const totalCells = 42;
            const remainingCells = totalCells - (firstDayIndex + totalDays);
            for (let i = 1; i <= remainingCells; i++) {
                calendarHTML += `<div class="calendar-day other-month"><div class="day-number">${i}</div></div>`;
            }
            calendarDaysElement.innerHTML = calendarHTML;
        });
}

function showEventsForDate(date) {
    const user = JSON.parse(localStorage.getItem("arvo_user"));
    if (!user) return;

    fetch("backend/schedule/get_schedule.php")
        .then(parseJSONSafe)
        .then(data => {
            let schedules = [];
            if (data.status === "success") {
                schedules = data.schedules.filter(s => s.date === date)
                    .sort((a, b) => a.time.localeCompare(b.time));
            }

            const modalTitle = document.getElementById("eventModalTitle");
            const modalBody = document.getElementById("eventModalBody");

            if (schedules.length === 0) {
                modalTitle.textContent = `Tidak ada kegiatan pada ${formatDate(new Date(date))}`;
                modalBody.innerHTML = `
                    <div class="no-activities">
                        <i class="fas fa-calendar-times"></i>
                        <p>Tidak ada kegiatan pada tanggal ini</p>
                    </div>`;
            } else {
                modalTitle.textContent = `Kegiatan pada ${formatDate(new Date(date))}`;
                modalBody.innerHTML = `
                    <div class="event-list">
                        ${schedules.map(schedule => `
                            <div class="event-item" data-type="${schedule.type}">
                                <h4>${schedule.title} 
                                    ${schedule.completed ? '<i class="fas fa-check-circle" style="color:#4CAF50;"></i>' : ''}
                                </h4>

                                <div class="schedule-type ${schedule.type}">
                                    ${getTypeLabel(schedule.type)}
                                </div>

                                <p><strong>Waktu:</strong> ${formatTime(schedule.time)}</p>
                                <p><strong>Prioritas:</strong> ${getPriorityLabel(schedule.priority)}</p>

                                ${schedule.description ? `
                                    <p><strong>Deskripsi:</strong> ${schedule.description}</p>` : ""}
                            </div>
                        `).join("")}
                    </div>
                `;
            }

            eventModal.classList.remove("hidden");
        });
}

// Analytics Functions
function updateAnalytics() {
    fetch("backend/schedule/get_schedule.php")
        .then(parseJSONSafe)
        .then(data => {
            if (data.status !== "success") return;

            const schedules = data.schedules;
            const totalSchedules = schedules.length;
            const categories = ['kuliah', 'organisasi', 'tugas', 'pribadi'];

            categories.forEach(category => {
                const count = schedules.filter(s => s.type === category).length;
                const percent = totalSchedules > 0 ? Math.round((count / totalSchedules) * 100) : 0;

                const countElement = document.getElementById(`${category}Count`);
                if (countElement) countElement.textContent = count;

                const fillElement = document.getElementById(`${category}Fill`);
                if (fillElement) {
                    fillElement.style.width = `${percent}%`;
                    fillElement.setAttribute("data-percent", percent);
                }
            });
        });
}

// Utility Functions
function updateProgress() {

    Promise.all([
        fetch("backend/schedule/get_schedule.php").then(parseJSONSafe),
        fetch("backend/notes/get_note.php").then(parseJSONSafe),
        fetch("backend/goals/get_goal.php").then(parseJSONSafe)
    ])
    .then(([sch, nt, gl]) => {
        const schedules = sch.status === "success" ? sch.schedules : [];
        const notes = nt.status === "success" ? nt.notes : [];
        const goals = gl.status === "success" ? gl.goals : [];

        const totalSchedules = schedules.length;
        const completedSchedules = schedules.filter(s => s.completed == 1).length;
        const progress = totalSchedules ? Math.round((completedSchedules / totalSchedules) * 100) : 0;

        document.getElementById("overallProgress").style.width = `${progress}%`;
        document.getElementById("progressText").textContent = `${progress}% Progress Keseluruhan`;
        document.getElementById("completedSchedules").textContent = `${completedSchedules}/${totalSchedules}`;
        document.getElementById("activeNotes").textContent = notes.length;
        document.getElementById("activeDaysCount").textContent = calculateActiveDays(schedules);
        document.getElementById("semesterProgress").textContent = calculateGoalsProgress(goals);
    });
}

function calculateActiveDays(schedules) {
    const uniqueDays = new Set(schedules.map(s => s.date));
    return uniqueDays.size;
}

function calculateGoalsProgress(goals) {
    if (goals.length === 0) return '0%';
    
    const totalProgress = goals.reduce((sum, goal) => sum + (goal.progress || 0), 0);
    const averageProgress = Math.round(totalProgress / goals.length);
    return `${averageProgress}%`;
}

function filterSchedules(filter) {
    const scheduleItems = document.querySelectorAll('.schedule-item');
    
    scheduleItems.forEach(item => {
        const type = item.getAttribute('data-type');
        const isCompleted = item.classList.contains('completed');
        const priorityElement = item.querySelector('.priority-badge');
        const priority = priorityElement ? priorityElement.textContent : '';
        
        let show = false;
        
        switch (filter) {
            case 'all':
                show = true;
                break;
            case 'kuliah':
            case 'organisasi':
            case 'tugas':
            case 'pribadi':
                show = type === filter;
                break;
            case 'high':
                show = priority === 'Tinggi';
                break;
            case 'completed':
                show = isCompleted;
                break;
            case 'incomplete':
                show = !isCompleted;
                break;
            default:
                show = true;
        }
        
        item.style.display = show ? 'block' : 'none';
    });
}

function searchNotes() {
    const searchTerm = document.getElementById('noteSearch').value.toLowerCase();
    const noteItems = document.querySelectorAll('.note-item');
    let visibleCount = 0;
    
    noteItems.forEach(item => {
        const titleElement = item.querySelector('h4');
        const contentElement = item.querySelector('.note-content');
        
        const title = titleElement ? titleElement.textContent.toLowerCase() : '';
        const content = contentElement ? contentElement.textContent.toLowerCase() : '';
        
        if (title.includes(searchTerm) || content.includes(searchTerm)) {
            item.style.display = 'block';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });
    
    const noteCountElement = document.getElementById('noteCount');
    if (noteCountElement) noteCountElement.textContent = `${visibleCount} notulensi ditemukan`;
}

function loadMiniCalendar() {
    const today = new Date();
    const weekDays = document.getElementById('weekCalendar');

    if (!weekDays) {
        console.warn("Element weekCalendar tidak ditemukan");
        return;
    }

    // Tampilkan hari-hari dalam seminggu
    let html = "";
    const dayNames = ['Ming', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    fetch("backend/schedule/get_schedule.php")
        .then(parseJSONSafe)
        .then(data => {
            const schedules = data.status === "success" ? data.schedules : [];
            let html = "";

            for (let i = -3; i <= 3; i++) {
                const date = new Date(today);
                date.setDate(today.getDate() + i);

                const dateStr = date.toISOString().split("T")[0];
                const dayName = dayNames[date.getDay()];
                const dayNumber = date.getDate();
                const hasEvent = schedules.some(s => s.date === dateStr);

                const isToday = i === 0;

                let className = "week-day";
                if (isToday) className += " today";
                if (hasEvent) className += " has-event";

                html += `
                    <div class="${className}" data-date="${dateStr}">
                        <span class="day-name">${dayName}</span>
                        <span class="day-date">${dayNumber}</span>
                    </div>
                `;
            }

            if (html) {
                weekDays.innerHTML = html;
            } else {
                weekDays.innerHTML = '<p>Tidak ada data minggu ini</p>';
            }

            // Click Event
            document.querySelectorAll(".week-day.has-event").forEach(day => {
                day.addEventListener("click", () => {
                    const date = day.getAttribute("data-date");
                    showPage("calendar");
                    setActiveNavLink("calendar");

                    const d = new Date(date);
                    currentMonth = d.getMonth();
                    currentYear = d.getFullYear();
                    renderCalendar();

                    setTimeout(() => showEventsForDate(date), 100);
                });
            });
        })
        .catch(err => {
            console.error('Error loading mini calendar:', err);
            weekDays.innerHTML = '<p>Tidak dapat memuat kalender minggu ini</p>';
        })
}

function setDailyQuote() {
    const quotes = [
        { text: "The only way to do great work is to love what you do.", author: "Steve Jobs" },
        { text: "Don't watch the clock; do what it does. Keep going.", author: "Sam Levenson" },
        { text: "Believe you can and you're halfway there.", author: "Theodore Roosevelt" },
        { text: "The future depends on what you do today.", author: "Mahatma Gandhi" },
        { text: "It always seems impossible until it's done.", author: "Nelson Mandela" },
        { text: "Success is not final, failure is not fatal: it is the courage to continue that counts.", author: "Winston Churchill" },
        { text: "The way to get started is to quit talking and begin doing.", author: "Walt Disney" },
        { text: "Your time is limited, so don't waste it living someone else's life.", author: "Steve Jobs" }
    ];
    
    const randomQuote = quotes[Math.floor(Math.random() * quotes.length)];
    const dailyQuoteElement = document.getElementById('dailyQuote');
    if (dailyQuoteElement) dailyQuoteElement.textContent = `"${randomQuote.text}"`;
    
    const quoteAuthorElement = document.querySelector('.quote-author');
    if (quoteAuthorElement) quoteAuthorElement.textContent = `- ${randomQuote.author}`;
}

function showNotification(message, type) {
    // Remove existing notifications
    document.querySelectorAll('.notification').forEach(notification => notification.remove());
    
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <span>${message}</span>
        <button onclick="this.parentElement.remove()">&times;</button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

// Helper Functions
function formatDate(date) {
    if (!date) return '';
    try {
        return date.toLocaleDateString('id-ID', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    } catch (e) {
        return '';
    }
}

function formatDateTime(date) {
    if (!date) return '';
    try {
        return date.toLocaleDateString('id-ID', {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    } catch (e) {
        return '';
    }
}

function formatTime(timeStr) {
    if (!timeStr) return '';
    const [hours, minutes] = timeStr.split(':');
    return `${hours}:${minutes}`;
}

function getTypeLabel(type) {
    const labels = {
        'kuliah': 'Kuliah',
        'organisasi': 'Organisasi',
        'tugas': 'Tugas',
        'pribadi': 'Pribadi'
    };
    return labels[type] || type;
}

function getCategoryLabel(category) {
    const labels = {
        'kuliah': 'Kuliah',
        'organisasi': 'Organisasi',
        'pribadi': 'Pribadi',
        'lainnya': 'Lainnya'
    };
    return labels[category] || category;
}

function getPriorityLabel(priority) {
    const labels = {
        'low': 'Rendah',
        'medium': 'Sedang',
        'high': 'Tinggi'
    };
    return labels[priority] || priority;
}

function getGoalTypeLabel(type) {
    const labels = {
        'semester': 'Target Semester',
        'academic': 'Target Akademik',
        'career': 'Target Karir',
        'personal': 'Target Pribadi'
    };
    return labels[type] || type;
}

function generateId() {
    return Date.now().toString(36) + Math.random().toString(36).substr(2);
}

// Global functions for delete operations
window.deleteSchedule = function(id){
    if (!confirm("Hapus jadwal ini?")) return;

    const formData = new FormData();
    formData.append("id", id);

    fetch("backend/schedule/delete_schedule.php", {
        method: "POST",
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        loadSchedules();
        loadDashboardData();
        showNotification("Jadwal dihapus", "success");
    });
}

window.deleteNote = function(id){
    if (!confirm("Hapus notulensi ini?")) return;

    const formData = new FormData();
    formData.append("id", id);

    fetch("backend/notes/delete_note.php", {
        method: "POST",
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        loadNotes();
        loadDashboardData();
        showNotification("Notulensi dihapus", "success");
    });
}

window.deleteGoal = function(id){
    if (!confirm("Hapus target ini?")) return;

    const formData = new FormData();
    formData.append("id", id);

    fetch("backend/goals/delete_goal.php", {
        method: "POST",
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        loadGoals();
        loadDashboardData();
        showNotification("Target dihapus", "success");
    });
}