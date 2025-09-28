/**
 * SIGH-Q - Sistema Integral de Gestión Hospitalaria
 * Archivo JavaScript Principal con Conexión a Base de Datos
 * Hospital de Quillabamba
 */

// ===============================================
// CONFIGURACIÓN GLOBAL Y VARIABLES
// ===============================================

// Configuración de la API (backend PHP)
const API_BASE_URL = 'http://localhost/sighq/api/';
const API_ENDPOINTS = {
    login: 'auth/login.php',
    dashboard: 'dashboard/stats.php',
    patients: 'patients/',
    appointments: 'appointments/',
    doctors: 'doctors/',
    specialties: 'specialties/'
};

// Variables globales
let currentUser = null;
let currentModule = 'dashboard';
let patientsData = [];
let appointmentsData = [];

// ===============================================
// CLASE PRINCIPAL DEL SISTEMA
// ===============================================

class SIGHQSystem {
    constructor() {
        this.initializeSystem();
        this.setupEventListeners();
        this.checkAuthStatus();
    }

    /**
     * Inicializa el sistema y sus componentes
     */
    initializeSystem() {
        console.log('🏥 Iniciando Sistema SIGH-Q...');
        this.showLoginModule();
        
        // Configurar fechas mínimas en formularios
        this.setMinDates();
        
        // Inicializar tooltips de Bootstrap si están disponibles
        this.initializeTooltips();
    }

    /**
     * Configura todos los event listeners del sistema
     */
    setupEventListeners() {
        // Event listeners para el login
        document.getElementById('loginForm')?.addEventListener('submit', (e) => this.handleLogin(e));
        document.getElementById('logoutBtn')?.addEventListener('click', () => this.handleLogout());
        
        // Event listeners para navegación
        document.querySelectorAll('[data-module]').forEach(link => {
            link.addEventListener('click', (e) => this.switchModule(e));
        });
        
        // Event listeners para formularios
        document.getElementById('patientForm')?.addEventListener('submit', (e) => this.handlePatientSubmit(e));
        document.getElementById('appointmentForm')?.addEventListener('submit', (e) => this.handleAppointmentSubmit(e));
        
        // Event listeners para búsqueda y filtros
        document.getElementById('searchPatient')?.addEventListener('input', (e) => this.searchPatients(e.target.value));
        document.getElementById('filterDate')?.addEventListener('change', (e) => this.filterAppointments());
        document.getElementById('filterStatus')?.addEventListener('change', (e) => this.filterAppointments());
        
        // Event listener para toggle del sidebar
        document.getElementById('sidebarToggle')?.addEventListener('click', () => this.toggleSidebar());
        
        // Event listeners para exportación
        document.getElementById('exportDashboardBtn')?.addEventListener('click', () => this.exportDashboard());
    }

    /**
     * Verifica el estado de autenticación del usuario
     */
    checkAuthStatus() {
        const token = localStorage.getItem('sighq_token');
        const userData = localStorage.getItem('sighq_user');
        
        if (token && userData) {
            currentUser = JSON.parse(userData);
            this.showMainSystem();
            this.loadDashboardData();
        }
    }

    // ===============================================
    // MÉTODOS DE AUTENTICACIÓN
    // ===============================================

    /**
     * Maneja el proceso de login
     */
    async handleLogin(event) {
        event.preventDefault();
        
        const formData = new FormData(event.target);
        const credentials = {
            username: formData.get('username') || document.getElementById('username').value,
            password: formData.get('password') || document.getElementById('password').value
        };

        try {
            this.showLoading('Verificando credenciales...');
            
            const response = await this.makeAPICall('POST', API_ENDPOINTS.login, credentials);
            
            if (response.success) {
                // Guardar datos de autenticación
                localStorage.setItem('sighq_token', response.token);
                localStorage.setItem('sighq_user', JSON.stringify(response.user));
                currentUser = response.user;
                
                // Actualizar interfaz
                document.getElementById('currentUser').textContent = response.user.nombre_completo;
                
                this.showMainSystem();
                this.loadDashboardData();
                
                this.showSuccess('¡Bienvenido al sistema SIGH-Q!');
            } else {
                this.showError(response.message || 'Credenciales incorrectas');
            }
        } catch (error) {
            console.error('Error en login:', error);
            this.showError('Error de conexión. Por favor, intente nuevamente.');
        } finally {
            this.hideLoading();
        }
    }

    /**
     * Maneja el proceso de logout
     */
    handleLogout() {
        if (confirm('¿Está seguro que desea cerrar sesión?')) {
            localStorage.removeItem('sighq_token');
            localStorage.removeItem('sighq_user');
            currentUser = null;
            this.showLoginModule();
            this.showInfo('Sesión cerrada correctamente');
        }
    }

    // ===============================================
    // MÉTODOS DE NAVEGACIÓN Y MÓDULOS
    // ===============================================

    /**
     * Cambia entre módulos del sistema
     */
    switchModule(event) {
        event.preventDefault();
        
        const moduleType = event.currentTarget.getAttribute('data-module');
        
        // Actualizar navegación activa
        document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
        event.currentTarget.classList.add('active');
        
        // Ocultar todos los módulos
        document.querySelectorAll('.module-content').forEach(module => {
            module.style.display = 'none';
        });
        
        // Mostrar módulo seleccionado
        document.getElementById(`${moduleType}Module`).style.display = 'block';
        currentModule = moduleType;
        
        // Cargar datos específicos del módulo
        this.loadModuleData(moduleType);
    }

    /**
     * Carga datos específicos según el módulo
     */
    async loadModuleData(moduleType) {
        switch (moduleType) {
            case 'dashboard':
                await this.loadDashboardData();
                break;
            case 'patients':
                await this.loadPatientsData();
                break;
            case 'appointments':
                await this.loadAppointmentsData();
                break;
        }
    }

    /**
     * Muestra el módulo de login
     */
    showLoginModule() {
        document.getElementById('loginModule').style.display = 'flex';
        document.getElementById('mainSystem').style.display = 'none';
    }

    /**
     * Muestra el sistema principal
     */
    showMainSystem() {
        document.getElementById('loginModule').style.display = 'none';
        document.getElementById('mainSystem').style.display = 'block';
    }

    // ===============================================
    // MÉTODOS DEL DASHBOARD
    // ===============================================

    /**
     * Carga los datos del dashboard
     */
    async loadDashboardData() {
        try {
            const response = await this.makeAPICall('GET', API_ENDPOINTS.dashboard);
            
            if (response.success) {
                this.updateDashboardStats(response.data.stats);
                this.updateRecentAppointments(response.data.recent_appointments);
                this.updateNotifications(response.data.notifications);
            }
        } catch (error) {
            console.error('Error cargando dashboard:', error);
            this.loadDashboardFallback();
        }
    }

    /**
     * Actualiza las estadísticas del dashboard
     */
    updateDashboardStats(stats) {
        const statsContainer = document.getElementById('dashboardStats');
        
        const statsCards = [
            {
                title: 'Total Pacientes',
                value: stats.total_pacientes || 0,
                icon: 'fa-users',
                color: 'primary',
                change: '+5.2%'
            },
            {
                title: 'Citas Hoy',
                value: stats.citas_hoy || 0,
                icon: 'fa-calendar-day',
                color: 'success',
                change: '+12.3%'
            },
            {
                title: 'Citas Pendientes',
                value: stats.citas_pendientes || 0,
                icon: 'fa-clock',
                color: 'warning',
                change: '-2.1%'
            },
            {
                title: 'Doctores Activos',
                value: stats.doctores_activos || 0,
                icon: 'fa-user-md',
                color: 'info',
                change: '0%'
            }
        ];

        statsContainer.innerHTML = statsCards.map(card => `
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-${card.color} shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-${card.color} text-uppercase mb-1">
                                    ${card.title}
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">${card.value}</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas ${card.icon} fa-2x text-gray-300"></i>
                            </div>
                        </div>
                        <div class="row no-gutters align-items-center mt-2">
                            <div class="col-auto">
                                <span class="text-xs text-muted">${card.change} desde el mes pasado</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
    }

    /**
     * Actualiza las citas recientes en el dashboard
     */
    updateRecentAppointments(appointments) {
        const tableBody = document.getElementById('recentAppointmentsTable');
        
        if (!appointments || appointments.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No hay citas recientes</td></tr>';
            return;
        }

        tableBody.innerHTML = appointments.slice(0, 5).map(appointment => `
            <tr>
                <td>${this.formatDate(appointment.fecha_cita)} ${appointment.hora_cita}</td>
                <td>${appointment.paciente}</td>
                <td>${appointment.doctor}</td>
                <td>
                    <span class="badge bg-${this.getStatusColor(appointment.estado)}">
                        ${appointment.estado}
                    </span>
                </td>
            </tr>
        `).join('');
    }

    /**
     * Actualiza las notificaciones del dashboard
     */
    updateNotifications(notifications) {
        const notificationsList = document.getElementById('notificationsList');
        
        if (!notifications || notifications.length === 0) {
            notificationsList.innerHTML = '<p class="text-muted">No hay notificaciones pendientes</p>';
            return;
        }

        notificationsList.innerHTML = notifications.map(notification => `
            <div class="alert alert-${notification.type} alert-dismissible fade show" role="alert">
                <i class="fas ${notification.icon} me-2"></i>
                <strong>${notification.title}:</strong> ${notification.message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `).join('');
    }

    /**
     * Carga datos de respaldo para el dashboard cuando no hay conexión
     */
    loadDashboardFallback() {
        const fallbackStats = {
            total_pacientes: 150,
            citas_hoy: 12,
            citas_pendientes: 45,
            doctores_activos: 8
        };

        const fallbackAppointments = [
            {
                fecha_cita: new Date().toISOString().split('T')[0],
                hora_cita: '09:00',
                paciente: 'Juan Pérez García',
                doctor: 'Dr. García',
                estado: 'Programada'
            },
            {
                fecha_cita: new Date().toISOString().split('T')[0],
                hora_cita: '10:30',
                paciente: 'Ana Sánchez López',
                doctor: 'Dra. López',
                estado: 'En_Curso'
            }
        ];

        this.updateDashboardStats(fallbackStats);
        this.updateRecentAppointments(fallbackAppointments);
        
        this.showWarning('Mostrando datos de ejemplo - Verifique la conexión a la base de datos');
    }

    // ===============================================
    // MÉTODOS DE GESTIÓN DE PACIENTES
    // ===============================================

    /**
     * Carga los datos de pacientes
     */
    async loadPatientsData() {
        try {
            const response = await this.makeAPICall('GET', API_ENDPOINTS.patients);
            
            if (response.success) {
                patientsData = response.data;
                this.updatePatientsTable(patientsData);
                this.updatePatientSelectOptions();
            }
        } catch (error) {
            console.error('Error cargando pacientes:', error);
            this.loadPatientsFallback();
        }
    }

    /**
     * Actualiza la tabla de pacientes
     */
    updatePatientsTable(patients) {
        const tableBody = document.getElementById('patientsTable');
        
        if (!patients || patients.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No hay pacientes registrados</td></tr>';
            return;
        }

        tableBody.innerHTML = patients.map(patient => `
            <tr>
                <td>${patient.id}</td>
                <td>${patient.nombre_completo}</td>
                <td>${patient.dni}</td>
                <td>${this.formatDate(patient.fecha_nacimiento)}</td>
                <td>${patient.telefono || 'N/A'}</td>
                <td>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-primary" onclick="sighq.editPatient(${patient.id})" title="Editar">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-outline-info" onclick="sighq.viewPatientHistory(${patient.id})" title="Ver Historial">
                            <i class="fas fa-file-medical"></i>
                        </button>
                        <button type="button" class="btn btn-outline-danger" onclick="sighq.deletePatient(${patient.id})" title="Eliminar">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    /**
     * Busca pacientes por nombre o DNI
     */
    searchPatients(query) {
        if (!query.trim()) {
            this.updatePatientsTable(patientsData);
            return;
        }

        const filteredPatients = patientsData.filter(patient => 
            patient.nombre_completo.toLowerCase().includes(query.toLowerCase()) ||
            patient.dni.includes(query)
        );

        this.updatePatientsTable(filteredPatients);
    }

    /**
     * Abre el modal para crear/editar paciente
     */
    openPatientModal(patientId = null) {
        const modal = document.getElementById('patientModal');
        const form = document.getElementById('patientForm');
        const title = document.getElementById('patientModalTitle');
        
        form.reset();
        
        if (patientId) {
            title.textContent = 'Editar Paciente';
            this.loadPatientData(patientId);
        } else {
            title.textContent = 'Nuevo Paciente';
            document.getElementById('patientId').value = '';
        }
    }

    /**
     * Carga datos de un paciente específico para edición
     */
    async loadPatientData(patientId) {
        try {
            this.showLoading('Cargando datos del paciente...');
            
            const response = await this.makeAPICall('GET', `patients/${patientId}`);
            
            if (response.success) {
                const patient = response.data;
                
                document.getElementById('patientId').value = patient.id;
                document.getElementById('patientName').value = patient.nombre_completo;
                document.getElementById('patientDni').value = patient.dni;
                document.getElementById('patientBirthDate').value = patient.fecha_nacimiento;
                document.getElementById('patientGender').value = patient.genero;
                document.getElementById('patientPhone').value = patient.telefono || '';
                document.getElementById('patientEmail').value = patient.email || '';
                document.getElementById('patientAddress').value = patient.direccion || '';
            } else {
                this.showError(response.message || 'Error al cargar los datos del paciente');
            }
        } catch (error) {
            console.error('Error cargando datos del paciente:', error);
            this.showError('Error de conexión al cargar los datos del paciente');
        } finally {
            this.hideLoading();
        }
    }

    /**
     * Maneja el envío del formulario de pacientes
     */
    async handlePatientSubmit(event) {
        event.preventDefault();
        
        const formData = new FormData(event.target);
        const patientId = document.getElementById('patientId').value;
        
        const patientData = {
            nombre_completo: document.getElementById('patientName').value,
            dni: document.getElementById('patientDni').value,
            fecha_nacimiento: document.getElementById('patientBirthDate').value,
            genero: document.getElementById('patientGender').value,
            telefono: document.getElementById('patientPhone').value,
            email: document.getElementById('patientEmail').value,
            direccion: document.getElementById('patientAddress').value
        };

        // Validar datos del lado cliente
        if (!this.validatePatientData(patientData)) {
            return;
        }

        try {
            this.showLoading(patientId ? 'Actualizando paciente...' : 'Guardando paciente...');
            
            const method = patientId ? 'PUT' : 'POST';
            const endpoint = patientId ? `patients/${patientId}` : 'patients/';
            
            const response = await this.makeAPICall(method, endpoint, patientData);
            
            if (response.success) {
                this.showSuccess(patientId ? 'Paciente actualizado correctamente' : 'Paciente registrado correctamente');
                
                // Cerrar modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('patientModal'));
                if (modal) {
                    modal.hide();
                }
                
                // Recargar datos
                await this.loadPatientsData();
            } else {
                this.showError(response.message || 'Error al guardar el paciente');
            }
        } catch (error) {
            console.error('Error guardando paciente:', error);
            this.showError('Error de conexión al guardar el paciente');
        } finally {
            this.hideLoading();
        }
    }

    /**
     * Valida datos del paciente en el cliente
     */
    validatePatientData(data) {
        if (!data.nombre_completo.trim()) {
            this.showError('El nombre completo es obligatorio');
            return false;
        }
        
        if (!data.dni.trim() || !/^\d{8}$/.test(data.dni)) {
            this.showError('El DNI debe tener exactamente 8 dígitos');
            return false;
        }
        
        if (!data.fecha_nacimiento) {
            this.showError('La fecha de nacimiento es obligatoria');
            return false;
        }
        
        if (!data.genero) {
            this.showError('El género es obligatorio');
            return false;
        }
        
        if (data.email && !this.validateEmail(data.email)) {
            this.showError('El formato del email no es válido');
            return false;
        }
        
        return true;
    }

    /**
     * Elimina un paciente
     */
    async deletePatient(patientId) {
        const patient = patientsData.find(p => p.id === patientId);
        
        if (!patient) {
            this.showError('Paciente no encontrado');
            return;
        }

        if (!confirm(`¿Está seguro que desea eliminar al paciente ${patient.nombre_completo}?\n\nEsta acción no se puede deshacer.`)) {
            return;
        }

        try {
            this.showLoading('Eliminando paciente...');
            
            const response = await this.makeAPICall('DELETE', `patients/${patientId}`);
            
            if (response.success) {
                this.showSuccess('Paciente eliminado correctamente');
                await this.loadPatientsData();
            } else {
                this.showError(response.message || 'Error al eliminar el paciente');
            }
        } catch (error) {
            console.error('Error eliminando paciente:', error);
            this.showError('Error de conexión al eliminar el paciente');
        } finally {
            this.hideLoading();
        }
    }

    /**
     * Editar paciente
     */
    editPatient(patientId) {
        this.openPatientModal(patientId);
        const modal = new bootstrap.Modal(document.getElementById('patientModal'));
        modal.show();
    }

    /**
     * Carga datos de respaldo para pacientes
     */
    loadPatientsFallback() {
        const fallbackPatients = [
            {
                id: 1,
                nombre_completo: 'Juan Pérez García',
                dni: '12345678',
                fecha_nacimiento: '1985-03-15',
                genero: 'Masculino',
                telefono: '984111111',
                email: 'juan.perez@email.com'
            },
            {
                id: 2,
                nombre_completo: 'Ana Sánchez López',
                dni: '87654321',
                fecha_nacimiento: '1992-07-22',
                genero: 'Femenino',
                telefono: '984222222',
                email: 'ana.sanchez@email.com'
            }
        ];

        patientsData = fallbackPatients;
        this.updatePatientsTable(fallbackPatients);
        this.updatePatientSelectOptions();
        
        this.showWarning('Mostrando datos de ejemplo - Verifique la conexión a la base de datos');
    }

    // ===============================================
    // MÉTODOS DE GESTIÓN DE CITAS
    // ===============================================

    /**
     * Carga los datos de citas médicas
     */
    async loadAppointmentsData() {
        try {
            const response = await this.makeAPICall('GET', API_ENDPOINTS.appointments);
            
            if (response.success) {
                appointmentsData = response.data;
                this.updateAppointmentsTable(appointmentsData);
            }
        } catch (error) {
            console.error('Error cargando citas:', error);
            this.loadAppointmentsFallback();
        }
    }

    /**
     * Actualiza la tabla de citas
     */
    updateAppointmentsTable(appointments) {
        const tableBody = document.getElementById('appointmentsTable');
        
        if (!appointments || appointments.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No hay citas programadas</td></tr>';
            return;
        }

        tableBody.innerHTML = appointments.map(appointment => `
            <tr>
                <td>${this.formatDate(appointment.fecha_cita)}</td>
                <td>${appointment.hora_cita}</td>
                <td>${appointment.paciente}</td>
                <td>${appointment.doctor}</td>
                <td>${appointment.especialidad}</td>
                <td>
                    <span class="badge bg-${this.getStatusColor(appointment.estado)}">
                        ${appointment.estado}
                    </span>
                </td>
                <td>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-primary" onclick="sighq.editAppointment(${appointment.id})" title="Editar">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-outline-success" onclick="sighq.completeAppointment(${appointment.id})" title="Completar">
                            <i class="fas fa-check"></i>
                        </button>
                        <button type="button" class="btn btn-outline-danger" onclick="sighq.cancelAppointment(${appointment.id})" title="Cancelar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    /**
     * Filtra las citas por fecha y estado
     */
    filterAppointments() {
        const dateFilter = document.getElementById('filterDate').value;
        const statusFilter = document.getElementById('filterStatus').value;
        
        let filteredAppointments = [...appointmentsData];
        
        // Filtrar por fecha
        if (dateFilter) {
            const today = new Date();
            const todayStr = today.toISOString().split('T')[0];
            
            filteredAppointments = filteredAppointments.filter(appointment => {
                const appointmentDate = appointment.fecha_cita;
                
                switch (dateFilter) {
                    case 'today':
                        return appointmentDate === todayStr;
                    case 'tomorrow':
                        const tomorrow = new Date(today);
                        tomorrow.setDate(tomorrow.getDate() + 1);
                        return appointmentDate === tomorrow.toISOString().split('T')[0];
                    case 'week':
                        const weekFromNow = new Date(today);
                        weekFromNow.setDate(weekFromNow.getDate() + 7);
                        return appointmentDate >= todayStr && appointmentDate <= weekFromNow.toISOString().split('T')[0];
                    default:
                        return true;
                }
            });
        }
        
        // Filtrar por estado
        if (statusFilter) {
            filteredAppointments = filteredAppointments.filter(appointment => 
                appointment.estado === statusFilter
            );
        }
        
        this.updateAppointmentsTable(filteredAppointments);
    }

    /**
     * Abre el modal para crear/editar cita
     */
    openAppointmentModal(appointmentId = null) {
        const modal = document.getElementById('appointmentModal');
        const form = document.getElementById('appointmentForm');
        const title = document.getElementById('appointmentModalTitle');
        
        form.reset();
        
        if (appointmentId) {
            title.textContent = 'Editar Cita';
            this.loadAppointmentData(appointmentId);
        } else {
            title.textContent = 'Nueva Cita';
            document.getElementById('appointmentId').value = '';
            // Establecer fecha mínima como hoy
            document.getElementById('appointmentDate').min = new Date().toISOString().split('T')[0];
        }
    }

    /**
     * Carga datos de una cita específica para edición
     */
    async loadAppointmentData(appointmentId) {
        try {
            const response = await this.makeAPICall('GET', `${API_ENDPOINTS.appointments}${appointmentId}`);
            
            if (response.success) {
                const appointment = response.data;
                
                document.getElementById('appointmentId').value = appointment.id;
                document.getElementById('appointmentPatient').value = appointment.paciente_id;
                document.getElementById('appointmentDoctor').value = appointment.doctor;
                document.getElementById('appointmentDate').value = appointment.fecha_cita;
                document.getElementById('appointmentTime').value = appointment.hora_cita;
                document.getElementById('appointmentSpecialty').value = appointment.especialidad;
                document.getElementById('appointmentStatus').value = appointment.estado;
                document.getElementById('appointmentNotes').value = appointment.observaciones || '';
            }
        } catch (error) {
            console.error('Error cargando datos de la cita:', error);
            this.showError('Error al cargar los datos de la cita');
        }
    }

    /**
     * Maneja el envío del formulario de citas
     */
    async handleAppointmentSubmit(event) {
        event.preventDefault();
        
        const formData = new FormData(event.target);
        const appointmentId = document.getElementById('appointmentId').value;
        
        const appointmentData = {
            paciente_id: formData.get('appointmentPatient') || document.getElementById('appointmentPatient').value,
            doctor: formData.get('appointmentDoctor') || document.getElementById('appointmentDoctor').value,
            fecha_cita: formData.get('appointmentDate') || document.getElementById('appointmentDate').value,
            hora_cita: formData.get('appointmentTime') || document.getElementById('appointmentTime').value,
            especialidad: formData.get('appointmentSpecialty') || document.getElementById('appointmentSpecialty').value,
            estado: formData.get('appointmentStatus') || document.getElementById('appointmentStatus').value,
            observaciones: formData.get('appointmentNotes') || document.getElementById('appointmentNotes').value
        };

        // Validar que no sea una fecha pasada
        const appointmentDateTime = new Date(`${appointmentData.fecha_cita}T${appointmentData.hora_cita}`);
        if (appointmentDateTime < new Date() && !appointmentId) {
            this.showError('No se pueden programar citas en fechas pasadas');
            return;
        }

        try {
            this.showLoading('Guardando cita...');
            
            const endpoint = appointmentId ? 
                `${API_ENDPOINTS.appointments}${appointmentId}` : 
                API_ENDPOINTS.appointments;
                
            const method = appointmentId ? 'PUT' : 'POST';
            
            const response = await this.makeAPICall(method, endpoint, appointmentData);
            
            if (response.success) {
                this.showSuccess(appointmentId ? 'Cita actualizada correctamente' : 'Cita programada correctamente');
                
                // Cerrar modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('appointmentModal'));
                modal.hide();
                
                // Recargar datos
                await this.loadAppointmentsData();
                if (currentModule === 'dashboard') {
                    await this.loadDashboardData();
                }
            } else {
                this.showError(response.message || 'Error al guardar la cita');
            }
        } catch (error) {
            console.error('Error guardando cita:', error);
            this.showError('Error de conexión al guardar la cita');
        } finally {
            this.hideLoading();
        }
    }

    /**
     * Completa una cita
     */
    async completeAppointment(appointmentId) {
        if (!confirm('¿Desea marcar esta cita como completada?')) {
            return;
        }

        try {
            const response = await this.makeAPICall('PUT', `${API_ENDPOINTS.appointments}${appointmentId}`, {
                estado: 'Completada'
            });
            
            if (response.success) {
                this.showSuccess('Cita marcada como completada');
                await this.loadAppointmentsData();
                if (currentModule === 'dashboard') {
                    await this.loadDashboardData();
                }
            } else {
                this.showError('Error al completar la cita');
            }
        } catch (error) {
            console.error('Error completando cita:', error);
            this.showError('Error de conexión');
        }
    }

    /**
     * Cancela una cita
     */
    async cancelAppointment(appointmentId) {
        if (!confirm('¿Está seguro que desea cancelar esta cita?')) {
            return;
        }

        try {
            const response = await this.makeAPICall('PUT', `${API_ENDPOINTS.appointments}${appointmentId}`, {
                estado: 'Cancelada'
            });
            
            if (response.success) {
                this.showSuccess('Cita cancelada correctamente');
                await this.loadAppointmentsData();
                if (currentModule === 'dashboard') {
                    await this.loadDashboardData();
                }
            } else {
                this.showError('Error al cancelar la cita');
            }
        } catch (error) {
            console.error('Error cancelando cita:', error);
            this.showError('Error de conexión');
        }
    }

    /**
     * Carga datos de respaldo para citas
     */
    loadAppointmentsFallback() {
        const today = new Date();
        const tomorrow = new Date(today);
        tomorrow.setDate(tomorrow.getDate() + 1);

        const fallbackAppointments = [
            {
                id: 1,
                fecha_cita: today.toISOString().split('T')[0],
                hora_cita: '09:00',
                paciente: 'Juan Pérez García',
                doctor: 'Dr. García',
                especialidad: 'Medicina General',
                estado: 'Programada'
            },
            {
                id: 2,
                fecha_cita: today.toISOString().split('T')[0],
                hora_cita: '10:30',
                paciente: 'Ana Sánchez López',
                doctor: 'Dra. López',
                especialidad: 'Cardiología',
                estado: 'En_Curso'
            },
            {
                id: 3,
                fecha_cita: tomorrow.toISOString().split('T')[0],
                hora_cita: '08:30',
                paciente: 'Pedro Mamani Quispe',
                doctor: 'Dr. Martínez',
                especialidad: 'Traumatología',
                estado: 'Programada'
            }
        ];

        appointmentsData = fallbackAppointments;
        this.updateAppointmentsTable(fallbackAppointments);
        
        this.showWarning('Mostrando datos de ejemplo - Verifique la conexión a la base de datos');
    }

    // ===============================================
    // MÉTODOS AUXILIARES Y UTILIDADES
    // ===============================================

    /**
     * Realiza llamadas a la API con manejo mejorado de errores
     */
    async makeAPICall(method, endpoint, data = null, retries = 2) {
        const url = API_BASE_URL + endpoint;
        const token = localStorage.getItem('sighq_token');
        
        console.log(`🌐 API Call: ${method} ${url}`, data);
        
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            // Agregar timeout
            timeout: 15000
        };

        // Agregar token si existe
        if (token) {
            options.headers['Authorization'] = `Bearer ${token}`;
        }

        // Agregar datos al body si es POST o PUT
        if (data && (method === 'POST' || method === 'PUT')) {
            options.body = JSON.stringify(data);
            console.log('📤 Enviando datos:', options.body);
        }

        try {
            // Crear AbortController para timeout
            const controller = new AbortController();
            options.signal = controller.signal;
            
            const timeoutId = setTimeout(() => controller.abort(), 15000);
            
            const response = await fetch(url, options);
            clearTimeout(timeoutId);
            
            console.log(`📡 Response status: ${response.status}`);
            
            // Verificar si la respuesta es exitosa
            if (!response.ok) {
                let errorMessage = `HTTP ${response.status}`;
                
                try {
                    const errorData = await response.text();
                    console.error('❌ Error response:', errorData);
                    
                    // Intentar parsear como JSON
                    try {
                        const jsonError = JSON.parse(errorData);
                        errorMessage = jsonError.message || errorMessage;
                    } catch (e) {
                        // Si no es JSON, usar el texto como mensaje
                        if (errorData.includes('error') || errorData.includes('Error')) {
                            errorMessage = errorData.substring(0, 100);
                        }
                    }
                } catch (e) {
                    console.error('Error leyendo respuesta de error:', e);
                }
                
                throw new Error(errorMessage);
            }
            
            // Intentar parsear la respuesta como JSON
            const responseText = await response.text();
            console.log('📥 Response text:', responseText);
            
            if (!responseText.trim()) {
                throw new Error('Respuesta vacía del servidor');
            }
            
            try {
                const jsonResponse = JSON.parse(responseText);
                console.log('✅ Response parsed:', jsonResponse);
                return jsonResponse;
            } catch (e) {
                console.error('❌ Error parsing JSON:', e);
                throw new Error(`Respuesta inválida del servidor: ${responseText.substring(0, 100)}`);
            }
            
        } catch (error) {
            console.error(`❌ API Call failed: ${method} ${url}`, error);
            
            // Si es un error de red y aún tenemos reintentos
            if (retries > 0 && (error.name === 'TypeError' || error.message.includes('fetch'))) {
                console.log(`🔄 Reintentando... (${retries} intentos restantes)`);
                await new Promise(resolve => setTimeout(resolve, 1000));
                return this.makeAPICall(method, endpoint, data, retries - 1);
            }
            
            // Manejar diferentes tipos de errores
            if (error.name === 'AbortError') {
                throw new Error('Timeout: La conexión tardó demasiado');
            }
            
            if (error.message.includes('Failed to fetch') || error.message.includes('NetworkError')) {
                throw new Error('Error de conexión: Verifique su conexión a internet y que XAMPP esté ejecutándose');
            }
            
            throw error;
        }
    }

    /**
     * Actualiza las opciones del select de pacientes
     */
    updatePatientSelectOptions() {
        const select = document.getElementById('appointmentPatient');
        
        if (!select) return;
        
        // Mantener la opción por defecto
        select.innerHTML = '<option value="">Seleccionar paciente...</option>';
        
        patientsData.forEach(patient => {
            const option = document.createElement('option');
            option.value = patient.id;
            option.textContent = `${patient.nombre_completo} (${patient.dni})`;
            select.appendChild(option);
        });
    }

    /**
     * Formatea fechas para mostrar
     */
    formatDate(dateString) {
        if (!dateString) return 'N/A';
        
        const date = new Date(dateString);
        return date.toLocaleDateString('es-ES', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        });
    }

    /**
     * Obtiene el color del badge según el estado
     */
    getStatusColor(status) {
        const colors = {
            'Programada': 'primary',
            'En_Curso': 'warning',
            'Completada': 'success',
            'Cancelada': 'danger',
            'No_Asistio': 'secondary'
        };
        
        return colors[status] || 'secondary';
    }

    /**
     * Configura fechas mínimas en los formularios
     */
    setMinDates() {
        const today = new Date().toISOString().split('T')[0];
        const appointmentDate = document.getElementById('appointmentDate');
        
        if (appointmentDate) {
            appointmentDate.min = today;
        }
    }

    /**
     * Inicializa tooltips de Bootstrap
     */
    initializeTooltips() {
        if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        }
    }

    /**
     * Toggle del sidebar para dispositivos móviles
     */
    toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('show');
    }

    /**
     * Exporta datos del dashboard
     */
    exportDashboard() {
        // Implementar exportación a PDF o Excel
        this.showInfo('Función de exportación en desarrollo');
    }

    /**
     * Ver historial médico de un paciente
     */
    async viewPatientHistory(patientId) {
        this.showInfo('Función de historial médico en desarrollo');
    }

    /**
     * Editar paciente
     */
    editPatient(patientId) {
        this.openPatientModal(patientId);
        const modal = new bootstrap.Modal(document.getElementById('patientModal'));
        modal.show();
    }

    /**
     * Editar cita
     */
    editAppointment(appointmentId) {
        this.openAppointmentModal(appointmentId);
        const modal = new bootstrap.Modal(document.getElementById('appointmentModal'));
        modal.show();
    }

    // ===============================================
    // MÉTODOS DE NOTIFICACIONES Y MENSAJES
    // ===============================================

    showLoading(message = 'Cargando...') {
        // Implementar spinner de carga
        console.log('🔄', message);
    }

    hideLoading() {
        // Ocultar spinner de carga
        console.log('✅ Carga completada');
    }

    showSuccess(message) {
        this.showNotification(message, 'success');
    }

    showError(message) {
        this.showNotification(message, 'danger');
    }

    showWarning(message) {
        this.showNotification(message, 'warning');
    }

    showInfo(message) {
        this.showNotification(message, 'info');
    }

    showNotification(message, type = 'info') {
        // Crear notificación toast
        const toastContainer = this.getOrCreateToastContainer();
        
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-white bg-${type} border-0`;
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        toast.setAttribute('aria-atomic', 'true');
        
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        `;
        
        toastContainer.appendChild(toast);
        
        if (typeof bootstrap !== 'undefined' && bootstrap.Toast) {
            const bsToast = new bootstrap.Toast(toast);
            bsToast.show();
            
            // Remover el toast después de que se oculte
            toast.addEventListener('hidden.bs.toast', () => {
                toast.remove();
            });
        } else {
            // Fallback sin Bootstrap
            setTimeout(() => {
                toast.remove();
            }, 5000);
        }
    }

    getOrCreateToastContainer() {
        let container = document.getElementById('toastContainer');
        
        if (!container) {
            container = document.createElement('div');
            container.id = 'toastContainer';
            container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            container.style.zIndex = '9999';
            document.body.appendChild(container);
        }
        
        return container;
    }
}

// ===============================================
// FUNCIONES GLOBALES Y EVENT LISTENERS
// ===============================================

// Instancia global del sistema
let sighq;

// Inicializar el sistema cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    sighq = new SIGHQSystem();
    
    // Hacer funciones disponibles globalmente para los event handlers inline
    window.openPatientModal = (id) => sighq.openPatientModal(id);
    window.openAppointmentModal = (id) => sighq.openAppointmentModal(id);
    window.sighq = sighq;
});

// ===============================================
// FUNCIONES DE VALIDACIÓN
// ===============================================

/**
 * Valida un DNI peruano
 */
function validateDNI(dni) {
    return /^\d{8}$/.test(dni);
}

/**
 * Valida un email
 */
function validateEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

/**
 * Valida un teléfono peruano
 */
function validatePhone(phone) {
    const phoneRegex = /^(\+51|51)?[9]\d{8}$/;
    return phoneRegex.test(phone.replace(/\s/g, ''));
}

/**
 * Valida que una fecha no sea en el pasado
 */
function validateFutureDate(dateString) {
    const inputDate = new Date(dateString);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    
    return inputDate >= today;
}

// ===============================================
// UTILIDADES ADICIONALES
// ===============================================

/**
 * Formatea un número de teléfono para mostrar
 */
function formatPhone(phone) {
    if (!phone) return '';
    
    const cleaned = phone.replace(/\D/g, '');
    if (cleaned.length === 9 && cleaned.startsWith('9')) {
        return `${cleaned.slice(0, 3)} ${cleaned.slice(3, 6)} ${cleaned.slice(6)}`;
    }
    return phone;
}

/**
 * Calcula la edad basada en la fecha de nacimiento
 */
function calculateAge(birthDate) {
    const birth = new Date(birthDate);
    const today = new Date();
    let age = today.getFullYear() - birth.getFullYear();
    const monthDiff = today.getMonth() - birth.getMonth();
    
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
        age--;
    }
    
    return age;
}

/**
 * Genera un color aleatorio para elementos visuales
 */
function generateColor(seed) {
    const colors = [
        '#007bff', '#6c757d', '#28a745', '#dc3545',
        '#ffc107', '#17a2b8', '#6f42c1', '#e83e8c'
    ];
    
    return colors[seed % colors.length];
}

/**
 * Debounce function para optimizar búsquedas
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// ===============================================
// CONFIGURACIÓN DE VALIDACIÓN DE FORMULARIOS
// ===============================================

// Aplicar validación en tiempo real a los formularios
document.addEventListener('DOMContentLoaded', function() {
    // Validación de DNI en tiempo real
    const dniInputs = document.querySelectorAll('input[id*="dni"], input[id*="Dni"]');
    dniInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            const value = e.target.value;
            
            if (value && !validateDNI(value)) {
                e.target.classList.add('is-invalid');
                e.target.classList.remove('is-valid');
            } else if (value) {
                e.target.classList.add('is-valid');
                e.target.classList.remove('is-invalid');
            } else {
                e.target.classList.remove('is-invalid', 'is-valid');
            }
        });
    });
    
    // Validación de email en tiempo real
    const emailInputs = document.querySelectorAll('input[type="email"]');
    emailInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            const value = e.target.value;
            
            if (value && !validateEmail(value)) {
                e.target.classList.add('is-invalid');
                e.target.classList.remove('is-valid');
            } else if (value) {
                e.target.classList.add('is-valid');
                e.target.classList.remove('is-invalid');
            } else {
                e.target.classList.remove('is-invalid', 'is-valid');
            }
        });
    });
    
    // Validación de teléfono en tiempo real
    const phoneInputs = document.querySelectorAll('input[type="tel"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            const value = e.target.value;
            
            if (value && !validatePhone(value)) {
                e.target.classList.add('is-invalid');
                e.target.classList.remove('is-valid');
            } else if (value) {
                e.target.classList.add('is-valid');
                e.target.classList.remove('is-invalid');
            } else {
                e.target.classList.remove('is-invalid', 'is-valid');
            }
        });
    });
    
    // Formateo automático de teléfono
    phoneInputs.forEach(input => {
        input.addEventListener('blur', function(e) {
            if (e.target.value) {
                e.target.value = formatPhone(e.target.value);
            }
        });
    });
});

// ===============================================
// MANEJO DE ERRORES GLOBALES
// ===============================================

// Capturar errores no manejados
window.addEventListener('error', function(e) {
    console.error('Error no manejado:', e.error);
    
    if (sighq) {
        sighq.showError('Se produjo un error inesperado. Por favor, recargue la página.');
    }
});

// Capturar promesas rechazadas no manejadas
window.addEventListener('unhandledrejection', function(e) {
    console.error('Promise rechazada no manejada:', e.reason);
    
    if (sighq) {
        sighq.showError('Error de conexión. Verifique su conexión a internet.');
    }
    
    e.preventDefault();
});

// ===============================================
// CONFIGURACIÓN DE DESARROLLO
// ===============================================

// Solo en modo desarrollo
if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
    // Habilitar logs detallados
    window.SIGHQ_DEBUG = true;
    
    // Función para testing rápido
    window.testSIGHQ = function() {
        console.log('🧪 Iniciando tests del sistema SIGH-Q...');
        
        // Test de validaciones
        console.log('DNI válido:', validateDNI('12345678')); // true
        console.log('DNI inválido:', validateDNI('123')); // false
        console.log('Email válido:', validateEmail('test@email.com')); // true
        console.log('Email inválido:', validateEmail('test')); // false
        console.log('Teléfono válido:', validatePhone('984123456')); // true
        
        // Test de utilidades
        console.log('Edad calculada:', calculateAge('1990-05-15'));
        console.log('Teléfono formateado:', formatPhone('984123456'));
        
        console.log('✅ Tests completados');
    };
}

// ===============================================
// CONFIGURACIÓN DE CACHE PARA OPTIMIZACIÓN
// ===============================================

// Cache simple para datos frecuentemente accedidos
class SimpleCache {
    constructor(ttl = 300000) { // 5 minutos por defecto
        this.cache = new Map();
        this.ttl = ttl;
    }
    
    set(key, value) {
        this.cache.set(key, {
            value: value,
            timestamp: Date.now()
        });
    }
    
    get(key) {
        const item = this.cache.get(key);
        
        if (!item) return null;
        
        if (Date.now() - item.timestamp > this.ttl) {
            this.cache.delete(key);
            return null;
        }
        
        return item.value;
    }
    
    clear() {
        this.cache.clear();
    }
}

// Cache global para el sistema
window.sighqCache = new SimpleCache();

console.log('🏥 Sistema SIGH-Q - JavaScript cargado correctamente');
console.log('📚 Versión: 1.0.0');
console.log('🏢 Hospital de Quillabamba');
console.log('👥 Desarrollado por: Equipo SIGH-Q - Universidad Continental');