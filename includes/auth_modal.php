<!-- includes/auth_modal.php -->
<div id="auth-modal" class="modal-backdrop">
    <div class="modal-content">
        <div class="modal-close" onclick="closeAuthModal()">
            <i class="fa-solid fa-xmark"></i>
        </div>
        
        <div class="p-8">
            <div class="text-center mb-8">
                <div class="w-12 h-12 bg-indigo-600 rounded-2xl flex items-center justify-center text-white mx-auto mb-4 shadow-lg shadow-indigo-100">
                    <i class="fa-solid fa-bolt-lightning text-xl"></i>
                </div>
                <h3 id="modal-title" class="font-heading font-black text-2xl text-slate-900">Welcome Back</h3>
                <p id="modal-subtitle" class="text-slate-500 text-sm mt-1">Sign in to your INES complaint account</p>
            </div>

            <div class="auth-tabs">
                <div id="tab-login" class="auth-tab active" onclick="switchAuthTab('login')">Login</div>
                <div id="tab-register" class="auth-tab" onclick="switchAuthTab('register')">Register</div>
            </div>

            <div id="auth-error" class="auth-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span id="error-message"></span>
            </div>

            <!-- Login Form -->
            <form id="login-form" onsubmit="handleAuthSubmit(event, 'login')" class="space-y-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Email Address</label>
                    <input type="email" name="email" required class="input-field w-full py-3.5 px-5 rounded-2xl text-sm" placeholder="you@student.ines.ac.rw">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Password</label>
                    <input type="password" name="password" required class="input-field w-full py-3.5 px-5 rounded-2xl text-sm" placeholder="••••••••">
                </div>
                <button type="submit" class="btn-primary w-full text-white font-bold py-4 rounded-2xl shadow-lg mt-4 flex items-center justify-center gap-2">
                    <span>Sign In</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </button>
            </form>

            <!-- Register Form -->
            <form id="register-form" onsubmit="handleAuthSubmit(event, 'register')" class="space-y-4 hidden">
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Full Name</label>
                    <input type="text" name="full_name" required class="input-field w-full py-3 px-5 rounded-2xl text-sm" placeholder="John Doe">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">University Email</label>
                    <input type="email" name="email" required class="input-field w-full py-3 px-5 rounded-2xl text-sm" placeholder="you@student.ines.ac.rw">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Student ID</label>
                        <input type="text" name="student_id" class="input-field w-full py-3 px-5 rounded-2xl text-sm" placeholder="STU123">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Department</label>
                        <input type="text" name="department" class="input-field w-full py-3 px-5 rounded-2xl text-sm" placeholder="CS">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Password</label>
                        <input type="password" name="password" required class="input-field w-full py-3 px-5 rounded-2xl text-sm" placeholder="••••••••">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Confirm</label>
                        <input type="password" name="confirm_password" required class="input-field w-full py-3 px-5 rounded-2xl text-sm" placeholder="••••••••">
                    </div>
                </div>
                <button type="submit" class="btn-primary w-full text-white font-bold py-4 rounded-2xl shadow-lg mt-4 flex items-center justify-center gap-2">
                    <span>Create Account</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function openAuthModal(type = 'login') {
    const modal = document.getElementById('auth-modal');
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        switchAuthTab(type);
    }
}

function closeAuthModal() {
    const modal = document.getElementById('auth-modal');
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

function switchAuthTab(type) {
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');
    const tabLogin = document.getElementById('tab-login');
    const tabRegister = document.getElementById('tab-register');
    const title = document.getElementById('modal-title');
    const subtitle = document.getElementById('modal-subtitle');
    const errorDiv = document.getElementById('auth-error');

    if (!loginForm || !registerForm) return;

    errorDiv.style.display = 'none';

    if (type === 'login') {
        loginForm.classList.remove('hidden');
        registerForm.classList.add('hidden');
        tabLogin.classList.add('active');
        tabRegister.classList.remove('active');
        title.innerText = 'Welcome Back';
        subtitle.innerText = 'Sign in to your INES Voice account';
    } else {
        loginForm.classList.add('hidden');
        registerForm.classList.remove('hidden');
        tabLogin.classList.remove('active');
        tabRegister.classList.add('active');
        title.innerText = 'Create Account';
        subtitle.innerText = 'Join the official student platform';
    }
}

async function handleAuthSubmit(event, action) {
    event.preventDefault();
    const form = event.target;
    const formData = new FormData(form);
    formData.append('action', action);

    const errorDiv = document.getElementById('auth-error');
    const errorMessage = document.getElementById('error-message');
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalBtnContent = submitBtn.innerHTML;

    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i> Processing...';
    errorDiv.style.display = 'none';

    try {
        const response = await fetch('/complaintSystem/auth/auth_ajax.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();

        if (result.success) {
            window.location.href = '/complaintSystem/' + result.redirect;
        } else {
            errorMessage.innerText = result.message;
            errorDiv.style.display = 'flex';
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnContent;
        }
    } catch (error) {
        errorMessage.innerText = 'Something went wrong. Please try again.';
        errorDiv.style.display = 'flex';
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnContent;
    }
}

// Handle auto-open via URL parameter
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const authType = urlParams.get('auth');
    if (authType === 'login' || authType === 'register') {
        openAuthModal(authType);
    }
});
</script>
