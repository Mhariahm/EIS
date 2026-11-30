# Excellence International Schools Website

A modern, responsive website for Excellence International Schools - an Islamic educational institution located in Abidjan, Côte d'Ivoire.

## 🚀 Features

### Modern Design
- **Responsive Layout**: Fully responsive design that works on all devices
- **Modern UI/UX**: Clean, intuitive interface with smooth animations
- **Loading Screen**: Professional loading animation with school branding
- **Interactive Elements**: Hover effects, smooth transitions, and micro-animations

### Enhanced Content
- **Multilingual Support**: English, French, and Arabic language programs
- **Program Showcase**: Interactive program cards with detailed information
- **News & Events**: Dynamic content display with featured articles
- **Testimonials**: Beautiful testimonial section with ratings
- **Contact Form**: Modern contact form with validation

### Technical Improvements
- **Semantic HTML5**: Modern HTML structure with accessibility features
- **CSS Variables**: Consistent design system with CSS custom properties
- **Mobile-First**: Responsive design starting from mobile devices
- **Performance**: Optimized images and smooth animations
- **Accessibility**: WCAG compliant with proper ARIA labels

## 🛠️ Technologies Used

- **Laravel 13 (PHP 8.4+)** with Blade, Filament 5 (administration), MySQL 8.4 and Vite
- **HTML5**: Semantic markup with modern features
- **CSS3**: Advanced styling with Flexbox, Grid, and animations
- **JavaScript**: Interactive features and smooth user experience
- **Font Awesome**: Professional icons throughout the site
- **Google Fonts**: Poppins font family for modern typography

## 📱 Responsive Design

The website is fully responsive and optimized for:
- **Desktop**: 1200px and above
- **Tablet**: 768px to 1199px
- **Mobile**: 320px to 767px

## 🎨 Design System

### Colors
- **Primary**: #2d5a27 (Forest Green)
- **Secondary**: #f4a261 (Warm Orange)
- **Accent**: #e76f51 (Coral Red)
- **Text**: #2d3436 (Dark Gray)
- **Background**: #f8f9fa (Light Gray)

### Typography
- **Font Family**: Poppins (Google Fonts)
- **Weights**: 300, 400, 500, 600, 700
- **Responsive**: Fluid typography with clamp()

## 📂 Project Structure

```
EIS/
├── app/ routes/ config/       # Laravel application
├── resources/views/           # Blade pages and components
├── resources/css/ js/         # Styles and JavaScript modules (built with Vite)
├── lang/                      # French interface texts (contents are in the database)
├── public/                    # Web root (images)
├── tests/                     # Automated tests
├── docs/                      # Development plan and reference screenshots
└── legacy/                    # Former static site, kept as a visual reference (not public)
```

## 🚀 Getting Started

Requirements: PHP 8.4+, Composer, Node.js 22+ and MySQL 8.0 or 8.4 (not MariaDB). Production and CI use MySQL 8.4.

1. As the local MySQL `root` user, create two databases (`eis_test` is used by the tests, which erase its data):

   ```sql
   CREATE DATABASE eis CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE eis_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

   `root` is for local development only. In production, use a dedicated MySQL user that can only access the site's database.

2. Install the project:

   ```bash
   composer install
   cp .env.example .env   # then set DB_PORT and DB_PASSWORD
   php artisan key:generate
   php artisan migrate
   php artisan storage:link
   php artisan db:seed            # roles, pages and settings, plus unvalidated demo content (local only)
   php artisan eis:create-admin   # asks for a name, an email and a password
   npm install
   npm run build
   ```

3. Open `http://eis.test` with Laravel Herd, or run `php artisan dev`.

The administration is at `/admin`. Administrators must set up two-factor authentication (an authenticator app) and should keep their recovery codes in a safe place.

Images are converted to WebP by the queue. `php artisan dev` runs it locally. In production, run `php artisan schedule:run` every minute with cron, and create the roles, pages and settings with `php artisan db:seed --force` (with `APP_ENV=production`, no demo content is added).

Contact messages are saved before any email is sent. By default, emails are only written to the log (`MAIL_MAILER=log`). To send real ones, set the `MAIL_*` values in `.env`, then run `php artisan eis:test-mail you@example.com`. Messages are deleted after `MESSAGE_RETENTION_MONTHS` (12 by default). Never change `APP_KEY` in production without a plan: it protects two-factor authentication and newsletter unsubscribe links.

Original images are private (`storage/app/originals`, to include in backups). Only their WebP copies, without hidden data such as GPS positions, are public. If the site has images uploaded before lot 3, run `php artisan eis:protect-originals` once. PHP needs `memory_limit` 256M or more (including for cron), `upload_max_filesize` 8M and `post_max_size` 16M or more.

English pages have no prefix; French ones use `/fr`. A French page returns 404 until all its texts are translated, and every French page also needs the home page and shared texts to be complete. **Traductions** in the administration lists what is missing. Wrap new interface texts in `__()` and add the French version to `lang/fr.json` (a test checks this).

`/robots.txt` and `/sitemap.xml` are generated by Laravel. Search engines are only allowed when `APP_ENV=production`, unless `SITE_INDEXABLE` says otherwise. In production, `APP_URL` must be the exact public address, since all links use it. The web server must send both files to Laravel: Herd may answer `/robots.txt` itself with a 404.

Run the checks with `vendor/bin/pint --test` and `php artisan test`.

## 📞 Contact Information

- **Phone**: (225) 050 594 4492
- **Address**: 01 BP Abidjan, Côte d'Ivoire, Abobo
- **Email**: info@excellenceinternationalschools.com

## 👨‍💻 Developer 

Website developed by **Mister Akanji**

---

*© 2024 Excellence International Schools. All Rights Reserved.*
