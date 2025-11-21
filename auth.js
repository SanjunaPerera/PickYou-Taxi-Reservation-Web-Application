// Auth tabs functionality
const authTabs = document.querySelectorAll('.auth-tab');
authTabs.forEach(tab => {
    tab.addEventListener('click', function () {
        const tabName = this.getAttribute('data-tab');
        
        // Remove active class from all tabs in this container
        this.parentElement.querySelectorAll('.auth-tab').forEach(t => {
            t.classList.remove('active');
        });
        
        // Add active class to clicked tab
        this.classList.add('active');
        
        // Hide all forms in this container
        this.closest('.auth-card').querySelectorAll('.auth-form').forEach(form => {
            form.classList.remove('active');
        });
        
        // Show the selected form
        if (tabName === 'passenger') {
            document.getElementById('passengerLoginForm').classList.add('active');
        } else if (tabName === 'driver') {
            document.getElementById('driverLoginForm').classList.add('active');
        } else if (tabName === 'admin') {
            document.getElementById('adminLoginForm').classList.add('active');
        } else if (tabName === 'passengerReg') {
            document.getElementById('passengerRegisterForm').classList.add('active');
        } else if (tabName === 'driverReg') {
            document.getElementById('driverRegisterForm').classList.add('active');
        }
    });
});

// Password confirmation validation
document.getElementById('passengerRegisterForm')?.addEventListener('submit', function(e) {
    const password = document.getElementById('passengerRegPassword').value;
    const confirmPassword = document.getElementById('passengerConfirmPassword').value;
    
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match!');
        return false;
    }
});

document.getElementById('driverRegisterForm')?.addEventListener('submit', function(e) {
    const password = document.getElementById('driverRegPassword').value;
    const confirmPassword = document.getElementById('driverConfirmPassword').value;
    
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match!');
        return false;
    }
});

// Forgot password functionality
document.getElementById('forgotPassword')?.addEventListener('click', function (e) {
    e.preventDefault();
    const email = prompt('Please enter your email address:');
    if (email) {
        alert(`Password reset instructions have been sent to ${email}`);
    }
});

document.getElementById('forgotDriverPassword')?.addEventListener('click', function (e) {
    e.preventDefault();
    const email = prompt('Please enter your email address:');
    if (email) {
        alert(`Password reset instructions have been sent to ${email}`);
    }
});