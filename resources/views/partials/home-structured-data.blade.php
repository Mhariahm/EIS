<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "EducationalOrganization",
    "name": "Excellence International Schools",
    "alternateName": "EIS",
    "url": "{{ route('home') }}",
    "logo": "{{ asset('images/logo.png') }}",
    "image": "{{ asset('images/logo.png') }}",
    "description": "Excellence International Schools provides high-quality Islamic education in English, French, and Arabic. Located in Abidjan, Côte d'Ivoire.",
    "address": {
        "@@type": "PostalAddress",
        "streetAddress": "01 BP",
        "addressLocality": "Abidjan",
        "addressCountry": "Côte d'Ivoire",
        "postalCode": "01"
    },
    "geo": {
        "@@type": "GeoCoordinates",
        "latitude": "5.3600",
        "longitude": "-4.0083"
    },
    "telephone": "+2250505944492",
    "email": "info@excellenceinternationalschools.com",
    "foundingDate": "2009",
    "educationalLevel": ["Preschool", "Elementary", "Middle School"],
    "curriculum": ["English", "French", "Arabic", "Islamic Studies"],
    "gradesOffered": ["Pre-K", "K", "1", "2", "3", "4", "5", "6", "7", "8"],
    "hasOfferCatalog": {
        "@@type": "OfferCatalog",
        "name": "Educational Programs",
        "itemListElement": [
            {
                "@@type": "Offer",
                "itemOffered": {
                    "@@type": "Course",
                    "name": "English Excellence Program",
                    "description": "Comprehensive English curriculum designed for international standards"
                }
            },
            {
                "@@type": "Offer",
                "itemOffered": {
                    "@@type": "Course",
                    "name": "French Excellence Program",
                    "description": "Francophone culture and French language skills for academic success"
                }
            },
            {
                "@@type": "Offer",
                "itemOffered": {
                    "@@type": "Course",
                    "name": "Arabic Windows Program",
                    "description": "Arabic language mastery and Islamic cultural understanding"
                }
            }
        ]
    },
    "sameAs": [
        "https://www.facebook.com/excellenceinternationalschools",
        "https://www.instagram.com/excellenceinternationalschools",
        "https://www.linkedin.com/company/excellence-international-schools"
    ],
    "areaServed": {
        "@@type": "Country",
        "name": "Côte d'Ivoire"
    },
    "motto": "Good Readers are Leaders"
}
</script>

<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "LocalBusiness",
    "@@id": "{{ route('home') }}/#school",
    "name": "Excellence International Schools",
    "image": "{{ asset('images/logo.png') }}",
    "telephone": "+2250505944492",
    "email": "info@excellenceinternationalschools.com",
    "address": {
        "@@type": "PostalAddress",
        "streetAddress": "01 BP",
        "addressLocality": "Abidjan",
        "addressCountry": "Côte d'Ivoire",
        "postalCode": "01"
    },
    "geo": {
        "@@type": "GeoCoordinates",
        "latitude": "5.3600",
        "longitude": "-4.0083"
    },
    "url": "{{ route('home') }}",
    "openingHoursSpecification": [
        {
            "@@type": "OpeningHoursSpecification",
            "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday"],
            "opens": "08:00",
            "closes": "17:00"
        }
    ],
    "priceRange": "$$"
}
</script>
