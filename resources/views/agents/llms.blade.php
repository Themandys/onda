# {{ config('app.name') }}

> Onda es un reproductor de música en la web, gratuito y en español: busca canciones y artistas, arma listas, guarda favoritas, sube tus propios archivos y escucha sin internet. Para usarlo hay que crear una cuenta.

La música de YouTube suena en su reproductor oficial dentro de la página. Las páginas con tu música (búsqueda, biblioteca, listas) solo se ven con la sesión iniciada.

## Páginas públicas

- [Acerca de]({{ route('about') }}): qué es Onda y qué puedes hacer con él.
- [Contacto]({{ route('contact') }}): cómo informar de un error o hacer una pregunta.
- [Términos y privacidad]({{ route('terms') }}): condiciones de uso y qué datos guarda.
- [Crear una cuenta]({{ route('register') }}): registro con nombre, correo y contraseña.
- [Iniciar sesión]({{ route('login') }}): entrar con tu cuenta.

## Proyecto

- [Código fuente en GitHub](https://github.com/Themandys/onda): el repositorio de Onda.
