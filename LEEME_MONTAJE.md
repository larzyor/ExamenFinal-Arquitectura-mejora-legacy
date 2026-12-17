# Montaje de la base (hacer UNA sola vez, en un solo PC)

En la terminal Cmder de Laragon:

    cd C:\laragon\www
    composer create-project laravel/laravel:^12.0 ExamenFinal-Arquitectura-mejora-legacy
    cd ExamenFinal-Arquitectura-mejora-legacy

Copia el CONTENIDO de la carpeta `overlay` (esta carpeta) encima, aceptando reemplazar archivos
(config/, routes/, resources/, app/, database/, tests/, composer.json, .gitignore, README.md, docs/).
Luego:

    composer require xgrz/firebird-support
    composer install
    copy .env.example .env
    php artisan key:generate

Edita `.env`: DB_DATABASE="C:/BD/store/STORE_TRABAJO.FDB" y DB_PASSWORD (la de SYSDBA; el .env NO se sube).
Si usas `php artisan migrate`, hazlo solo en la copia de trabajo, nunca en la base original.

Subir a GitHub:

    git init
    git branch -M main
    git add .
    git status          (verifica que NO aparezcan .env, vendor ni .fdb)
    git commit -m "chore: base del sistema de inventarios (Laravel 12 + Firebird)"
    git remote add origin https://github.com/larzyor/ExamenFinal-Arquitectura-mejora-legacy.git
    git push -u origin main

Despues cada compañero: git clone ... y git checkout -b <su-rama>.
