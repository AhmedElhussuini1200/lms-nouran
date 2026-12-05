window.lmsChartColors = function () {
    var root = getComputedStyle(document.documentElement);
    var brand = root.getPropertyValue('--lms-brand-hex').trim() || '#1b84ff';
    var dark = document.documentElement.classList.contains('dark');
    return {
        primary: brand,
        success: '#17c653',
        warning: '#f6b100',
        danger: '#f8285a',
        info: '#7239ea',
        muted: dark ? '#808290' : '#78829d',
        grid: dark ? '#26272f' : '#f1f1f4'
    };
};

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-lms-menu-search]').forEach(function (input) {
        input.addEventListener('input', function () {
            var query = input.value.trim().toLowerCase();
            var target = document.querySelector(input.getAttribute('data-lms-menu-search'));
            if (!target) return;
            target.querySelectorAll('tbody tr').forEach(function (row) {
                row.hidden = query !== '' && !row.textContent.toLowerCase().includes(query);
            });
        });
    });
});
