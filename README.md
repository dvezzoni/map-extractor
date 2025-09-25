# 🗺️ Map Extractor — WebApp PHP + MySQL

Una herramienta **rápida y simple** para buscar negocios en Google Maps y **extraer resultados** en una tabla amigable, con opción de exportar a **Excel (XLSX)** o **CSV**.  

Diseñada en **PHP + MySQL** con un estilo **dark mode** moderno, login seguro y opciones pensadas para QAs, devs y analistas de datos.  

---

## ✨ Características

- 🔍 **Búsqueda en vivo** contra la API de Google Maps  
- 📊 Resultados listados en tabla con:
  - Nombre del negocio  
  - Dirección  
  - Teléfono  
  - Página web  
- 💾 **Exportar resultados** a **Excel (XLSX)** o **CSV** (fallback automático si tu servidor no tiene `php-zip`)  
- 🌓 **Interfaz dark mode** con diseño moderno y responsivo  
- 🔐 **Login seguro** con `password_hash` (bcrypt)  
- ⚡ Paginación y carga dinámica (hasta miles de resultados)  

---

## 📷 Capturas

### Dashboard con resultados
![Resultados](https://i.imgur.com/7FTZQoA.png)
---

## 🛠️ Requisitos

- PHP **7.4+** (ideal PHP 8.x)  
- MySQL/MariaDB  
- Extensiones PHP necesarias:
  - `curl` (para llamadas a la API de Google)
  - `pdo_mysql`
  - `zip` (opcional, para exportar en XLSX — si no, se exporta en CSV automáticamente)

---

## 🚀 Instalación

1. Cloná este repo:

   ```bash
   git clone https://github.com/tuusuario/map-extractor.git
   cd map-extractor
   ```

2. Importá la base de datos:

   ```bash
   mysql -u root -p < schema.sql
   ```

3. Configurá `public/includes/config.php` con tus datos de DB y tu **Google API Key**.

4. Montá el proyecto en tu servidor local (ej: `http://localhost/map-extractor/public/login.php`).

---

## 🔑 Credenciales por defecto

- Usuario: `admin@example.com`  
- Contraseña: `admin123`  

> ⚠️ **Recomendación**: Cambiá la contraseña apenas importes el `schema.sql`.  
> Podés generar hashes con `password_hash()` en PHP o usando el helper incluido en el proyecto.

---

## 📤 Exportación de datos

- Si tu servidor tiene la extensión `php-zip`: se genera un **Excel (.xlsx)**.  
- Si no: automáticamente descarga un **CSV UTF-8**.  

---

## 🧩 Roadmap

- [ ] Mejorar la UI de la tabla con filtros avanzados  
- [ ] Agregar selector de formato de exportación (CSV / XLSX manual)  
- [ ] Incluir métricas rápidas (cantidad de resultados por tipo)  

---

## 🤝 Contribuciones

¡Las PRs son bienvenidas!  
Si encontrás un bug o tenés una idea, abrí un [issue](https://github.com/dvezzoni/map-extractor/issues).

---

## 📜 Licencia

MIT — Usá este proyecto como quieras, con atribución. 

---

## 🚀 Creditos

Dinno
