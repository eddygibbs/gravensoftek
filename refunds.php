<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/legal.php';

legal_render('refunds.php', 'Refund policy',
    'When you can get your money back for a Gravensoft Academy course, and how to ask for it.',
    '26 November 2026', [
    ['oneoff', 'Courses paid in full', '<ul>
        <li><strong>Before the intake starts:</strong> a full refund, or a free move to a later intake.</li>
        <li><strong>In the first 7 days of the intake:</strong> a full refund, less anything already received for completed graded work, or a free move to a later intake.</li>
        <li><strong>After the first 7 days:</strong> no refund, but you can move once to a later intake if there is a seat.</li>
      </ul>'],
    ['instalments', 'Instalment plans', '<p>The same timing applies to what you have paid so far. If you leave, the remaining instalments are cancelled and you will not be asked for them.</p>'],
    ['subscriptions', 'Monthly subscriptions', '<p>You can cancel at any time. Access continues to the end of the month you have paid for, and that month is not refunded in part. Your progress is kept if you come back.</p>'],
    ['ours', 'When we cancel', '<p>If we cancel an intake or a course, you choose between a full refund and a move to another intake. If a live studio is missed on our side, its recording and a make-up session are provided.</p>'],
    ['how', 'How to ask', '<p>Email us with your name and receipt number (it is on every receipt in your Academy billing page). We reply within 3 working days and pay approved refunds within 14 days to the same mobile money number or bank account the payment came from.</p>'],
    ['exceptions', 'Exceptions', '<p>Free courses and scholarships have nothing to refund. Refunds are not available where the course was removed for dishonest work under our <a href="terms">terms of use</a>.</p>'],
]);
