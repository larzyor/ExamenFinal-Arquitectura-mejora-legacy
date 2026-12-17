document.addEventListener('DOMContentLoaded', function () {
    const menu = document.getElementById('menuPrincipal');

    if (!menu || !window.bootstrap) {
        return;
    }

    menu.querySelectorAll('.nav-link').forEach(function (enlace) {
        enlace.addEventListener('click', function () {
            if (window.matchMedia('(max-width: 991.98px)').matches) {
                const colapso = window.bootstrap.Collapse.getInstance(menu);

                if (colapso) {
                    colapso.hide();
                }
            }
        });
    });
});
