const passwordToggle = document.querySelector('[data-password-toggle]');
const passwordField = document.getElementById('password');

if (passwordToggle && passwordField) {
    passwordToggle.hidden = false;
    passwordToggle.setAttribute('aria-label', 'Hiện mật khẩu');

    passwordToggle.addEventListener('click', () => {
        const showPassword = passwordField.type === 'password';
        passwordField.type = showPassword ? 'text' : 'password';
        passwordToggle.textContent = showPassword ? 'Ẩn' : 'Hiện';
        passwordToggle.setAttribute('aria-label', showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    });
}
