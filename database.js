// database.js - Database simulation for Arvo

class Database {
    constructor() {
        this.users = JSON.parse(localStorage.getItem('arvo_users')) || [];
        this.schedules = JSON.parse(localStorage.getItem('arvo_schedules')) || [];
        this.notes = JSON.parse(localStorage.getItem('arvo_notes')) || [];
        this.goals = JSON.parse(localStorage.getItem('arvo_goals')) || [];
        this.currentUser = JSON.parse(localStorage.getItem('arvo_currentUser')) || null;
        
        // Initialize with demo data if empty
        this.initializeDemoData();
    }

    initializeDemoData() {
        if (this.users.length === 0) {
            const demoUser = {
                id: 'demo-user-001',
                username: 'demo',
                email: 'demo@arvo.com',
                password: 'demo123',
                name: 'Demo User',
                institution: 'Universitas Arvo',
                major: 'Teknik Informatika',
                bio: 'Pengguna demo Arvo - Your Journey to Growth',
                role: 'Mahasiswa',
                createdAt: new Date().toISOString()
            };
            this.users.push(demoUser);
            this.saveUsers();
        }
        
        // Add demo goals if empty
        if (this.goals.length === 0 && this.users.length > 0) {
            const demoGoals = [
                {
                    id: 'goal-001',
                    userId: 'demo-user-001',
                    type: 'semester',
                    title: 'Target IPK Semester',
                    description: 'Mencapai IPK minimal 3.5 di semester ini',
                    targetValue: '3.5',
                    deadline: new Date(new Date().setMonth(new Date().getMonth() + 4)).toISOString().split('T')[0],
                    progress: 45,
                    createdAt: new Date().toISOString()
                },
                {
                    id: 'goal-002',
                    userId: 'demo-user-001',
                    type: 'career',
                    title: 'Magang di Perusahaan IT',
                    description: 'Dapatkan pengalaman magang di perusahaan IT terkemuka',
                    targetValue: null,
                    deadline: new Date(new Date().setMonth(new Date().getMonth() + 6)).toISOString().split('T')[0],
                    progress: 20,
                    createdAt: new Date().toISOString()
                }
            ];
            demoGoals.forEach(goal => this.goals.push(goal));
            this.saveGoals();
        }
    }

    // User methods
    addUser(user) {
        this.users.push(user);
        this.saveUsers();
    }

    getUser(username) {
        return this.users.find(user => user.username === username);
    }

    getUserById(userId) {
        return this.users.find(user => user.id === userId);
    }

    saveUsers() {
        localStorage.setItem('arvo_users', JSON.stringify(this.users));
    }

    // Schedule methods
    addSchedule(schedule) {
        this.schedules.push(schedule);
        this.saveSchedules();
    }

    getUserSchedules(userId) {
        return this.schedules.filter(schedule => schedule.userId === userId);
    }

    getTodaySchedules(userId) {
        const today = new Date().toISOString().split('T')[0];
        return this.getUserSchedules(userId).filter(schedule => schedule.date === today);
    }

    getSchedule(scheduleId) {
        return this.schedules.find(schedule => schedule.id === scheduleId);
    }

    deleteSchedule(scheduleId) {
        this.schedules = this.schedules.filter(schedule => schedule.id !== scheduleId);
        this.saveSchedules();
    }

    updateSchedule(scheduleId, updates) {
        const index = this.schedules.findIndex(schedule => schedule.id === scheduleId);
        if (index !== -1) {
            this.schedules[index] = { ...this.schedules[index], ...updates };
            this.saveSchedules();
        }
    }

    saveSchedules() {
        localStorage.setItem('arvo_schedules', JSON.stringify(this.schedules));
    }

    // Notes methods
    addNote(note) {
        this.notes.push(note);
        this.saveNotes();
    }

    getUserNotes(userId) {
        return this.notes.filter(note => note.userId === userId);
    }

    getNote(noteId) {
        return this.notes.find(note => note.id === noteId);
    }

    deleteNote(noteId) {
        this.notes = this.notes.filter(note => note.id !== noteId);
        this.saveNotes();
    }

    updateNote(noteId, updates) {
        const index = this.notes.findIndex(note => note.id === noteId);
        if (index !== -1) {
            this.notes[index] = { ...this.notes[index], ...updates };
            this.saveNotes();
        }
    }

    saveNotes() {
        localStorage.setItem('arvo_notes', JSON.stringify(this.notes));
    }

    // Goals methods
    addGoal(goal) {
        this.goals.push(goal);
        this.saveGoals();
    }

    getUserGoals(userId) {
        return this.goals.filter(goal => goal.userId === userId);
    }

    getGoal(goalId) {
        return this.goals.find(goal => goal.id === goalId);
    }

    updateGoal(goalId, updates) {
        const index = this.goals.findIndex(goal => goal.id === goalId);
        if (index !== -1) {
            this.goals[index] = { ...this.goals[index], ...updates };
            this.saveGoals();
        }
    }

    deleteGoal(goalId) {
        this.goals = this.goals.filter(goal => goal.id !== goalId);
        this.saveGoals();
    }

    saveGoals() {
        localStorage.setItem('arvo_goals', JSON.stringify(this.goals));
    }

    // Current user methods
    setCurrentUser(user) {
        this.currentUser = user;
        localStorage.setItem('arvo_currentUser', JSON.stringify(user));
    }

    clearCurrentUser() {
        this.currentUser = null;
        localStorage.removeItem('arvo_currentUser');
    }

    updateUserProfile(updatedUser) {
        const index = this.users.findIndex(user => user.id === updatedUser.id);
        if (index !== -1) {
            this.users[index] = updatedUser;
            this.saveUsers();
            if (this.currentUser && this.currentUser.id === updatedUser.id) {
                this.setCurrentUser(updatedUser);
            }
        }
    }

    deleteUserAccount(userId) {
        // Remove user data
        this.users = this.users.filter(user => user.id !== userId);
        this.schedules = this.schedules.filter(schedule => schedule.userId !== userId);
        this.notes = this.notes.filter(note => note.userId !== userId);
        this.goals = this.goals.filter(goal => goal.userId !== userId);
        
        // Save changes
        this.saveUsers();
        this.saveSchedules();
        this.saveNotes();
        this.saveGoals();
        
        // Clear current user if it's the deleted user
        if (this.currentUser && this.currentUser.id === userId) {
            this.clearCurrentUser();
        }
    }

    // Utility methods
    exportUserData(userId) {
        const user = this.getUserById(userId);
        const userSchedules = this.getUserSchedules(userId);
        const userNotes = this.getUserNotes(userId);
        const userGoals = this.getUserGoals(userId);
        
        return {
            user,
            schedules: userSchedules,
            notes: userNotes,
            goals: userGoals,
            exportDate: new Date().toISOString(),
            totalRecords: userSchedules.length + userNotes.length + userGoals.length
        };
    }

    // Analytics methods
    getUserStats(userId) {
        const schedules = this.getUserSchedules(userId);
        const notes = this.getUserNotes(userId);
        const goals = this.getUserGoals(userId);
        
        const completedSchedules = schedules.filter(s => s.completed).length;
        const highPrioritySchedules = schedules.filter(s => s.priority === 'high').length;
        const uniqueScheduleDays = new Set(schedules.map(s => s.date)).size;
        
        // Calculate goals progress
        let goalsProgress = 0;
        if (goals.length > 0) {
            const totalProgress = goals.reduce((sum, goal) => sum + (goal.progress || 0), 0);
            goalsProgress = Math.round(totalProgress / goals.length);
        }
        
        // Calculate category distribution
        const categories = ['kuliah', 'organisasi', 'tugas', 'pribadi'];
        const categoryStats = {};
        categories.forEach(category => {
            categoryStats[category] = schedules.filter(s => s.type === category).length;
        });
        
        return {
            totalSchedules: schedules.length,
            totalNotes: notes.length,
            totalGoals: goals.length,
            completedSchedules,
            highPrioritySchedules,
            activeDays: uniqueScheduleDays,
            goalsProgress,
            categoryStats
        };
    }
}

// Utility functions
function generateId() {
    return Date.now().toString(36) + Math.random().toString(36).substr(2);
}

function formatDate(date) {
    return date.toLocaleDateString('id-ID', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

function formatTime(time) {
    if (!time) return '';
    return time.substring(0, 5);
}

function formatDateTime(date) {
    if (!date) return '';
    return date.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function getTypeLabel(type) {
    const labels = {
        kuliah: 'Kuliah',
        organisasi: 'Organisasi',
        tugas: 'Tugas',
        pribadi: 'Pribadi'
    };
    return labels[type] || type;
}

function getCategoryLabel(category) {
    const labels = {
        kuliah: 'Kuliah',
        organisasi: 'Organisasi',
        pribadi: 'Pribadi',
        lainnya: 'Lainnya'
    };
    return labels[category] || category;
}

function getPriorityLabel(priority) {
    const labels = {
        low: 'Rendah',
        medium: 'Sedang',
        high: 'Tinggi'
    };
    return labels[priority] || priority;
}

function getGoalTypeLabel(type) {
    const labels = {
        semester: 'Target Semester',
        academic: 'Target Akademik',
        career: 'Target Karir',
        personal: 'Target Pribadi'
    };
    return labels[type] || type;
}