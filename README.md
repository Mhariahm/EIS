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

- **Laravel 13 (PHP 8.4+)** with Blade, MySQL 8.4 and Vite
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
├── public/                    # Web root (images, robots.txt, sitemap.xml)
├── tests/                     # Automated tests
├── docs/                      # Development plan and reference screenshots
└── legacy/                    # Former static site, kept as a visual reference (not public)
```

## 🚀 Getting Started

Requirements: PHP 8.4+, Composer, Node.js 22+ and MySQL 8.4 (same version as production, not MariaDB).

1. As a MySQL administrator, create a local user and two databases (`eis_test` is used by the tests, which erase its data):

   ```sql
   CREATE DATABASE eis CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE eis_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'eis'@'localhost' IDENTIFIED BY 'choose-a-password';
   GRANT ALL PRIVILEGES ON eis.* TO 'eis'@'localhost';
   GRANT ALL PRIVILEGES ON eis_test.* TO 'eis'@'localhost';
   ```

2. Install the project:

   ```bash
   composer install
   cp .env.example .env   # then set DB_PORT and DB_PASSWORD
   php artisan key:generate
   php artisan migrate
   npm install
   npm run build
   ```

3. Open `http://eis.test` with Laravel Herd, or run `php artisan dev`.

Run the checks with `vendor/bin/pint --test` and `php artisan test`.

## 📞 Contact Information

- **Phone**: (225) 050 594 4492
- **Address**: 01 BP Abidjan, Côte d'Ivoire, Abobo
- **Email**: info@excellenceinternationalschools.com

## 👨‍💻 Developer 

Website developed by **Mister Akanji**

---

*© 2024 Excellence International Schools. All Rights Reserved.*
