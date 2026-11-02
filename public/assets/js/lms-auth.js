/* صفحات الدخول: البومة (كل الصفحات) + تفاعل نموذج الدخول */
(function () {
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- البومة: تتابع الماوس والكتابة وتتفاعل مع النموذج ---------- */
    const owl = document.getElementById('owl');
    const bubble = document.getElementById('owl-bubble');
    const scene = document.getElementById('auth-scene');
    const fields = () => document.activeElement && document.activeElement.matches('input:not([type=checkbox])') ? document.activeElement : null;
    const bornAt = Date.now();
    let settleTimer = null;

    const say = (text) => {
        if (!text || bubble.textContent === text) return;
        bubble.textContent = text;
        bubble.classList.remove('is-new');
        void bubble.offsetWidth;
        bubble.classList.add('is-new');
    };
    const look = (x, y) => {
        owl.style.setProperty('--px', (Math.max(-1, Math.min(1, x)) * 10).toFixed(1) + 'px');
        owl.style.setProperty('--py', (Math.max(-1, Math.min(1, y)) * 9).toFixed(1) + 'px');
    };
    const lookAtText = (input) => look(Math.min(input.value.length, 30) / 15 - 1, .8);

    // الحالة الهادية حسب الخانة اللي عليها التركيز
    const settle = () => {
        const input = fields();
        const isPassword = input && input.autocomplete.includes('password');
        const shown = isPassword && input.type === 'text';
        owl.dataset.mood = isPassword ? (shown ? 'peek' : 'hide') : 'idle';
        const form = document.getElementById('login-form');
        if (!form) return;
        const msg = form.dataset;
        if (isPassword) say(shown ? msg.sayPeek : msg.sayHide);
        else if (input && Date.now() - bornAt > 2500) say(msg.sayEmail);
        else say(new Date().getHours() >= 5 && new Date().getHours() < 12 ? msg.sayMorning : msg.sayEvening);
    };
    const react = (mood, text, ms) => {
        clearTimeout(settleTimer);
        owl.dataset.mood = mood;
        say(text);
        if (ms) settleTimer = setTimeout(settle, ms);
    };

    document.addEventListener('focusin', () => {
        clearTimeout(settleTimer);
        settle();
        if (fields()) lookAtText(fields());
    });
    document.addEventListener('focusout', () => setTimeout(() => {
        if (owl.dataset.mood !== 'sad' && owl.dataset.mood !== 'happy') settle();
    }));
    document.addEventListener('input', (e) => {
        if (e.target.matches('input:not([type=checkbox])')) {
            if (owl.dataset.mood === 'sad') settle();
            lookAtText(e.target);
        }
    });

    if (!calm) {
        scene.addEventListener('pointermove', (e) => {
            scene.style.setProperty('--mx', ((e.clientX / window.innerWidth) * 2 - 1).toFixed(3));
            scene.style.setProperty('--my', ((e.clientY / window.innerHeight) * 2 - 1).toFixed(3));
            if (fields()) return;
            const box = owl.getBoundingClientRect();
            look((e.clientX - box.left - box.width / 2) / 220, (e.clientY - box.top - box.height / 2) / 220);
        });
        const blink = () => {
            owl.classList.add('is-blinking');
            setTimeout(() => owl.classList.remove('is-blinking'), 130);
            setTimeout(blink, 2600 + Math.random() * 3000);
        };
        setTimeout(blink, 2000);
    }
    owl.addEventListener('click', () => {
        owl.classList.add('is-winking');
        setTimeout(() => owl.classList.remove('is-winking'), 420);
    });
    settle();
    // الترحيب ياخد وقته حتى لو التركيز بدأ على خانة البريد
    setTimeout(() => {
        if (owl.dataset.mood === 'idle') settle();
    }, 2600);

    /* ---------- نموذج الدخول ---------- */
    const form = document.getElementById('login-form');
    if (!form) return;

    const email = form.elements.email;
    const password = form.elements.password;
    const submit = document.getElementById('submit-btn');
    const alertBox = document.getElementById('form-alert');
    const caps = document.getElementById('caps-hint');
    const toggle = document.getElementById('toggle-password');
    const msg = form.dataset;
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    const field = (input) => input.closest('.lms-field');
    const setError = (input, message) => {
        const box = document.getElementById(input.name + '-error');
        box.textContent = message || '';
        box.classList.toggle('is-shown', !!message);
        field(input).classList.toggle('is-invalid', !!message);
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
        if (message) field(input).classList.remove('is-valid');
    };
    const showAlert = (message) => {
        alertBox.textContent = message || '';
        alertBox.classList.toggle('is-shown', !!message);
    };
    const shake = () => {
        form.classList.remove('is-shaking');
        void form.offsetWidth;
        form.classList.add('is-shaking');
    };
    const emailError = () => {
        const value = email.value.trim();
        if (!value) return msg.requiredEmail;
        return emailPattern.test(value) ? '' : msg.invalidEmail;
    };

    email.addEventListener('input', () => {
        setError(email, '');
        field(email).classList.toggle('is-valid', emailPattern.test(email.value.trim()));
    });
    email.addEventListener('blur', () => {
        if (email.value.trim()) setError(email, emailError());
    });
    password.addEventListener('input', () => setError(password, ''));
    form.addEventListener('animationend', () => form.classList.remove('is-shaking'));

    ['keydown', 'keyup'].forEach((type) => password.addEventListener(type, (e) => {
        if (e.getModifierState) caps.classList.toggle('is-shown', e.getModifierState('CapsLock'));
    }));
    password.addEventListener('blur', () => caps.classList.remove('is-shown'));

    toggle.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', show);
        toggle.setAttribute('aria-label', show ? msg.hidePassword : msg.showPassword);
        toggle.querySelector('i').className = 'ki-outline ' + (show ? 'ki-eye-slash' : 'ki-eye');
        password.focus();
        settle();
    });

    const busy = (on) => {
        submit.disabled = on;
        submit.classList.toggle('is-loading', on);
    };

    const cooldown = (seconds) => {
        let left = seconds;
        submit.disabled = true;
        const tick = () => {
            if (left <= 0) {
                clearInterval(timer);
                showAlert('');
                submit.disabled = false;
                return;
            }
            showAlert(msg.tooMany.replace(':seconds', left));
            left -= 1;
        };
        const timer = setInterval(tick, 1000);
        tick();
    };

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (submit.disabled) return;
        showAlert('');

        const emailMessage = emailError();
        const passwordMessage = password.value ? '' : msg.requiredPassword;
        setError(email, emailMessage);
        setError(password, passwordMessage);
        if (emailMessage || passwordMessage) {
            shake();
            (emailMessage ? email : password).focus();
            react('sad', msg.saySad, 1800);
            return;
        }

        busy(true);
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });

            if (response.ok) {
                const data = await response.json();
                submit.classList.remove('is-loading');
                submit.classList.add('is-done');
                react('happy', msg.sayHappy);
                setTimeout(() => { window.location = data.url; }, calm ? 0 : 900);
                return;
            }

            busy(false);
            if (response.status === 429) {
                cooldown(parseInt(response.headers.get('Retry-After'), 10) || 60);
            } else if (response.status === 419) {
                showAlert(msg.expired);
            } else if (response.status === 422) {
                const errors = (await response.json()).errors || {};
                setError(email, errors.email ? errors.email[0] : '');
                setError(password, errors.password ? errors.password[0] : '');
                password.select();
                password.focus();
            } else {
                showAlert(msg.failed);
            }
            shake();
            react('sad', msg.saySad, 2200);
        } catch (error) {
            busy(false);
            showAlert(msg.failed);
            shake();
            react('sad', msg.saySad, 2200);
        }
    });
})();
