# Prompts del proyecto PsicoCMS

Registro cronológico de todos los prompts del usuario. Cada prompt nuevo se añade al final.

---

## Prompt 1 — 2026-09-29

Crea un plan de implementación detallado para que un agente de ia (claude code con claude sonnet) sea capaz de desarrollar el proyecto y todas las funcionalidades descritas en el fichero @CLAUDE.md  Por ahora no crees codigo, solo crea el plan de implementación completo. @plan-implementacion.md .

No analices el proyecto todavia. Solo crea el plan de implementacion con base en el archivo de @CLAUDE.md

---

## Prompt 2 — 2026-09-29

Bien, ahora con ese plan de implementación. vas a revisar todo el proyecto, y vas a ir comparando el @plan-implementacion.md  con las funcionalidades del proyecto. Si encuentras una funcionalidad que describes en el plan de implementacion, en el archivo @project-map.md vas a marcar las tareas como completadas, o si hace falta alguna tareas de las que plasmaste en @plan-implementacion.md la escribieras, pero no la marcaras como finalizada. Recuerda que el @project-map.md es una guia para conocer el estado actual de cada fase del proyecto, por lo tanto el @project-map.md , @plan-implementacion.md  y el desarrollo (proyecto), deben estar alineados.

Para lograr esa alineación deberas realizar algo pareceido a una ingeniera inversa, es decir, deberas reviasr e lproyecto completo y comparar y complementar los archivo .md que se requieren para controlar los estados del proyecto y sus funcionalidades.

---

## Prompt 3 — 2026-11-27

Recuperar contraseña no funciona actualmente, debe corregirse y ademas se debe validar el el correo registrado con un token de 6 digitos para garantizar que el usuario sea el correcto y poder hacer cambiar la contraseña de forma segura. El token de 6 digitos tambien debe tener un expiración para garantizar la seguridad de la aplicación. La ruta actual es la siguiente http://localhost:8000/recuperar-pwd

---

## Prompt 4 — 2026-11-28

Ya funciona la recuperación de contraseña. Ahora necesito modificar unas funcionalidades en el login:
* Se debe quitar el campo de telefono para iniciar sesión.
* El input para recordar la sesión del dispositivo no funciona, debe quedar guardado en las cokies del navegador para poder recordar la sesión sin superar el tiempo de sesión definido en la aplicación
