<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/legal.php';

legal_render('privacy.php', 'Privacy policy',
    'What we collect when you contact Gravensoft Tech or learn on Gravensoft Academy, why we need it, and the control you have over it.',
    '26 November 2026', [
    ['who', 'Who we are', '<p>Gravensoft Tech is a software and technology company in Kampala, Uganda. We run this website and Gravensoft Academy, our cohort-based learning platform. For the personal data described here we are the data controller under the Data Protection and Privacy Act, 2019 of Uganda.</p>'],
    ['collect', 'What we collect', '<ul>
        <li><strong>Enquiries:</strong> your name, email, phone, organisation and message when you use the contact or teaching enquiry forms.</li>
        <li><strong>Academy accounts:</strong> your name, email, phone, password (stored only as a one-way hash), profile photo and headline if you add them.</li>
        <li><strong>Learning records:</strong> enrolments, lessons completed, assignment submissions, grades, feedback, questions you ask, live session attendance and certificates.</li>
        <li><strong>Payments:</strong> the amount, method, mobile money or bank reference and any proof of payment you upload. We never see or store card numbers or mobile money PINs.</li>
        <li><strong>Technical data:</strong> your IP address for security (rate limits and audit records) and the session cookie that keeps you signed in.</li>
      </ul>'],
    ['use', 'How we use it', '<p>We use your data to reply to enquiries, run your courses (access, progress, grading, certificates and reminders), confirm payments and issue receipts, keep accounts secure, and meet our legal and accounting obligations. We do not sell personal data and we do not use it for advertising.</p>'],
    ['share', 'Who we share it with', '<p>Your instructor sees your name, progress, submissions and questions for the courses they teach. A capstone appears in the public Showcase, and a portfolio page is published, only if you choose to. Certificates can be verified by anyone who has the certificate code. We use hosting and email providers to run the service, under agreements that limit their use of the data. We share data with authorities only when the law requires it.</p>'],
    ['cookies', 'Cookies and local storage', '<p>We set one essential session cookie to keep you signed in and protect forms against forgery. Your colour theme choice is kept in your browser\'s local storage. There are no analytics, advertising or tracking cookies on this site.</p>'],
    ['keep', 'How long we keep it', '<p>Enquiries are kept for up to two years. Academy records are kept while your account is open so your progress and certificates stay available, and payment records for as long as tax law requires. When you close your account we delete or anonymise the rest within 90 days, except certificate records, which stay verifiable.</p>'],
    ['security', 'How we protect it', '<p>Passwords are hashed, uploads are stored outside the public web folder, sign-in attempts are rate limited, admin actions are logged, and the site is served over HTTPS. No system is perfectly secure; if a breach affects you we will tell you and the regulator as the law requires.</p>'],
    ['rights', 'Your rights', '<p>You can ask to see the data we hold about you, correct it, have it deleted, or object to how we use it. You can edit most of your profile yourself in the Academy. For anything else, email us and we will respond within 30 days. You can also complain to the Personal Data Protection Office of Uganda.</p>'],
]);
