export function initContactForm() {
    const contactForm = document.querySelector('.contact-form');
    if (!contactForm) return;

    const whatsappNumber = '2250505944492'; // School's WhatsApp number (without + sign)
    const schoolEmail = 'info@excellenceinternationalschools.com'; // School's email

    // Update submit button based on selected communication method
    function updateSubmitButton() {
        const selectedMethod = document.querySelector('input[name="communication-method"]:checked').value;
        const submitBtn = document.getElementById('submit-btn');
        const submitIcon = document.getElementById('submit-icon');
        const submitText = document.getElementById('submit-text');

        if (selectedMethod === 'whatsapp') {
            submitIcon.className = 'fab fa-whatsapp';
            submitText.textContent = 'Send via WhatsApp';
            submitBtn.className = 'submit-btn whatsapp-btn';
        } else {
            submitIcon.className = 'fas fa-envelope';
            submitText.textContent = 'Send via Email';
            submitBtn.className = 'submit-btn email-btn';
        }
    }

    // Add event listeners to communication method radio buttons
    document.querySelectorAll('input[name="communication-method"]').forEach(radio => {
        radio.addEventListener('change', updateSubmitButton);
    });

    // Initialize button state
    updateSubmitButton();

    contactForm.addEventListener('submit', function(e) {
        e.preventDefault();

        // Basic form validation
        const requiredFields = this.querySelectorAll('[required]');
        let isValid = true;

        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                field.classList.add('error');
            } else {
                field.classList.remove('error');
            }
        });

        if (isValid) {
            // Get form data
            const formData = new FormData(this);
            const name = formData.get('name');
            const email = formData.get('email');
            const phone = formData.get('phone');
            const category = formData.get('category');
            const subject = formData.get('subject');
            const message = formData.get('message');
            const communicationMethod = formData.get('communication-method');

            if (communicationMethod === 'whatsapp') {
                // WhatsApp Integration
                const whatsappMessage = `🎓 *New Contact Form Submission - Excellence International Schools*

👤 *Name:* ${name}
📧 *Email:* ${email}
📞 *Phone:* ${phone || 'Not provided'}
👥 *Category:* ${category}
📋 *Subject:* ${subject}

💬 *Message:*
${message}

---
📅 *Submitted on:* ${new Date().toLocaleString()}
🏫 *From:* EIS Website Contact Form`;

                // Encode message for URL
                const encodedMessage = encodeURIComponent(whatsappMessage);

                // Create WhatsApp URL
                const whatsappUrl = `https://wa.me/${whatsappNumber}?text=${encodedMessage}`;

                // Open WhatsApp
                window.open(whatsappUrl, '_blank');

                // Show success message
                const submitBtn = document.getElementById('submit-btn');
                const submitIcon = document.getElementById('submit-icon');
                const submitText = document.getElementById('submit-text');

                submitIcon.className = 'fab fa-whatsapp';
                submitText.textContent = 'Opening WhatsApp...';
                submitBtn.classList.add('success');

                setTimeout(() => {
                    updateSubmitButton();
                    submitBtn.classList.remove('success');
                    this.reset();
                    // Reset communication method to WhatsApp
                    document.getElementById('whatsapp-method').checked = true;
                    updateSubmitButton();
                }, 2000);

            } else {
                // Email Integration
                const emailSubject = `Contact Form: ${subject}`;
                const emailBody = `New Contact Form Submission - Excellence International Schools

Name: ${name}
Email: ${email}
Phone: ${phone || 'Not provided'}
Category: ${category}
Subject: ${subject}

Message:
${message}

---
Submitted on: ${new Date().toLocaleString()}
From: EIS Website Contact Form

Please respond to: ${email}`;

                // Create mailto URL
                const emailUrl = `mailto:${schoolEmail}?subject=${encodeURIComponent(emailSubject)}&body=${encodeURIComponent(emailBody)}`;

                // Open email client
                window.open(emailUrl, '_blank');

                // Show success message
                const submitBtn = document.getElementById('submit-btn');
                const submitIcon = document.getElementById('submit-icon');
                const submitText = document.getElementById('submit-text');

                submitIcon.className = 'fas fa-envelope';
                submitText.textContent = 'Opening Email...';
                submitBtn.classList.add('success');

                setTimeout(() => {
                    updateSubmitButton();
                    submitBtn.classList.remove('success');
                    this.reset();
                    // Reset communication method to WhatsApp
                    document.getElementById('whatsapp-method').checked = true;
                    updateSubmitButton();
                }, 2000);
            }
        }
    });
}
