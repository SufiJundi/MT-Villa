function toggleMenu(){
    const nav = document.getElementById('navMenu');
    if(nav) nav.classList.toggle('show');
}

function confirmAction(msg){
    return confirm(msg || 'Are you sure?');
}

function previewPasswordRules(inputId = 'password', statusId = 'passwordStatus'){
    const input = document.getElementById(inputId);
    const status = document.getElementById(statusId);
    if(!input || !status) return;

    const value = input.value;
    const checks = [
        value.length >= 8,
        /[a-z]/.test(value),
        /[A-Z]/.test(value),
        /\d/.test(value),
        /[~!?@#$%^&*_\-+()\[\]{}><\/\\|"'.,:;]/.test(value)
    ];
    const labels = [
        'At least 8 characters',
        'One lowercase letter',
        'One uppercase letter',
        'One number',
        'One valid special character'
    ];

    status.innerHTML = checks.map((ok, index) => (ok ? 'OK ' : '-- ') + labels[index]).join('<br>');
}
