<?php
/**
 * Gravensoft Academy — schema.
 *
 * Conventions: InnoDB, utf8mb4, every foreign key indexed, money stored
 * as whole UGX in INT UNSIGNED, dates the platform computes from (intake
 * start, due offsets) stored as DATE so they never drift with timezones.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $T = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    $tables = [];

    // -----------------------------------------------------------------
    // People
    // -----------------------------------------------------------------
    $tables[] = "CREATE TABLE IF NOT EXISTS learners (
        id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
        role               ENUM('student','instructor') NOT NULL DEFAULT 'student',
        status             ENUM('active','pending','disabled') NOT NULL DEFAULT 'active',
        name               VARCHAR(120) NOT NULL,
        email              VARCHAR(190) NOT NULL,
        password_hash      VARCHAR(255) NOT NULL,
        phone              VARCHAR(40) NULL,
        headline           VARCHAR(160) NULL,
        bio                TEXT NULL,
        expertise          VARCHAR(300) NULL,
        avatar_path        VARCHAR(255) NULL,
        application_status ENUM('none','pending','approved','rejected') NOT NULL DEFAULT 'none',
        application_note   TEXT NULL,
        application_reply  VARCHAR(500) NULL,
        applied_at         DATETIME NULL,
        portfolio_public   TINYINT(1) NOT NULL DEFAULT 0,
        portfolio_slug     VARCHAR(80) NULL,
        weekly_goal        TINYINT UNSIGNED NOT NULL DEFAULT 4,
        last_login_at      DATETIME NULL,
        last_seen_at       DATETIME NULL,
        created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_learners_email (email),
        UNIQUE KEY uq_learners_portfolio (portfolio_slug),
        KEY idx_learners_role_status (role, status),
        KEY idx_learners_application (application_status, applied_at)
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS password_resets (
        id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
        learner_id         INT UNSIGNED NOT NULL,
        token_hash         CHAR(64) NOT NULL,
        expires_at         DATETIME NOT NULL,
        used_at            DATETIME NULL,
        created_by_user_id INT UNSIGNED NULL,
        created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_resets_token (token_hash),
        KEY fk_resets_learner (learner_id),
        CONSTRAINT fk_resets_learner FOREIGN KEY (learner_id) REFERENCES learners (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS rate_limits (
        bucket     VARCHAR(190) NOT NULL,
        hits       INT UNSIGNED NOT NULL DEFAULT 0,
        reset_at   DATETIME NOT NULL,
        PRIMARY KEY (bucket),
        KEY idx_rate_reset (reset_at)
    ){$T}";

    // -----------------------------------------------------------------
    // Catalogue
    // -----------------------------------------------------------------
    $tables[] = "CREATE TABLE IF NOT EXISTS course_categories (
        id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
        name          VARCHAR(120) NOT NULL,
        slug          VARCHAR(140) NOT NULL,
        description   VARCHAR(300) NULL,
        accent        ENUM('maroon','green','amber','ink') NOT NULL DEFAULT 'maroon',
        display_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_course_categories_slug (slug)
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS courses (
        id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
        instructor_id        INT UNSIGNED NOT NULL,
        category_id          INT UNSIGNED NULL,
        title                VARCHAR(200) NOT NULL,
        slug                 VARCHAR(220) NOT NULL,
        subtitle             VARCHAR(300) NULL,
        summary              TEXT NULL,
        description          MEDIUMTEXT NULL,
        outcomes             TEXT NULL,
        requirements         TEXT NULL,
        audience             TEXT NULL,
        tools                VARCHAR(300) NULL,
        level                ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
        language             VARCHAR(40) NOT NULL DEFAULT 'English',
        duration_weeks       TINYINT UNSIGNED NOT NULL DEFAULT 8,
        hours_per_week       TINYINT UNSIGNED NOT NULL DEFAULT 6,
        delivery             ENUM('online','hybrid','in_person') NOT NULL DEFAULT 'online',
        cover_motif          VARCHAR(30) NOT NULL DEFAULT 'grid',
        cover_image          VARCHAR(255) NULL,
        pricing_model        ENUM('free','one_off','subscription') NOT NULL DEFAULT 'one_off',
        price_ugx            INT UNSIGNED NOT NULL DEFAULT 0,
        monthly_price_ugx    INT UNSIGNED NOT NULL DEFAULT 0,
        early_bird_price_ugx INT UNSIGNED NULL,
        early_bird_days      SMALLINT UNSIGNED NOT NULL DEFAULT 14,
        instalments          TINYINT UNSIGNED NOT NULL DEFAULT 1,
        intake_every_weeks   TINYINT UNSIGNED NOT NULL DEFAULT 8,
        default_seats        SMALLINT UNSIGNED NOT NULL DEFAULT 24,
        auto_intakes         TINYINT(1) NOT NULL DEFAULT 1,
        live_template        JSON NULL,
        capstone_brief       TEXT NULL,
        status               ENUM('draft','review','published','archived') NOT NULL DEFAULT 'draft',
        review_note          TEXT NULL,
        submitted_at         DATETIME NULL,
        published_at         DATETIME NULL,
        featured             TINYINT(1) NOT NULL DEFAULT 0,
        display_order        SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_courses_slug (slug),
        KEY fk_courses_instructor (instructor_id),
        KEY fk_courses_category (category_id),
        KEY idx_courses_status (status, display_order),
        FULLTEXT KEY ft_courses_search (title, subtitle, summary, tools),
        CONSTRAINT fk_courses_instructor FOREIGN KEY (instructor_id) REFERENCES learners (id) ON DELETE RESTRICT,
        CONSTRAINT fk_courses_category FOREIGN KEY (category_id) REFERENCES course_categories (id) ON DELETE SET NULL
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS intakes (
        id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
        course_id       INT UNSIGNED NOT NULL,
        name            VARCHAR(120) NOT NULL,
        starts_on       DATE NOT NULL,
        ends_on         DATE NOT NULL,
        seats           SMALLINT UNSIGNED NOT NULL DEFAULT 24,
        status          ENUM('scheduled','cancelled') NOT NULL DEFAULT 'scheduled',
        is_auto         TINYINT(1) NOT NULL DEFAULT 0,
        created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_intakes_course_start (course_id, starts_on),
        KEY idx_intakes_dates (starts_on, ends_on),
        CONSTRAINT fk_intakes_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS modules (
        id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
        course_id  INT UNSIGNED NOT NULL,
        title      VARCHAR(200) NOT NULL,
        summary    VARCHAR(500) NULL,
        position   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (id),
        KEY idx_modules_course (course_id, position),
        CONSTRAINT fk_modules_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS lessons (
        id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
        course_id        INT UNSIGNED NOT NULL,
        module_id        INT UNSIGNED NOT NULL,
        title            VARCHAR(200) NOT NULL,
        kind             ENUM('video','reading','lab') NOT NULL DEFAULT 'reading',
        video_provider   ENUM('none','youtube','vimeo','upload') NOT NULL DEFAULT 'none',
        video_ref        VARCHAR(255) NULL,
        duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15,
        body             MEDIUMTEXT NULL,
        is_preview       TINYINT(1) NOT NULL DEFAULT 0,
        position         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_lessons_module (module_id, position),
        KEY idx_lessons_course (course_id),
        CONSTRAINT fk_lessons_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE,
        CONSTRAINT fk_lessons_module FOREIGN KEY (module_id) REFERENCES modules (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS resources (
        id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
        lesson_id   INT UNSIGNED NOT NULL,
        title       VARCHAR(200) NOT NULL,
        kind        ENUM('file','link') NOT NULL DEFAULT 'link',
        url         VARCHAR(500) NULL,
        storage_key VARCHAR(255) NULL,
        file_name   VARCHAR(200) NULL,
        file_size   INT UNSIGNED NULL,
        position    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_resources_lesson (lesson_id, position),
        CONSTRAINT fk_resources_lesson FOREIGN KEY (lesson_id) REFERENCES lessons (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS assignments (
        id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
        course_id        INT UNSIGNED NOT NULL,
        module_id        INT UNSIGNED NOT NULL,
        title            VARCHAR(200) NOT NULL,
        brief            MEDIUMTEXT NULL,
        submission_types SET('text','link','file') NOT NULL DEFAULT 'text,link',
        max_points       SMALLINT UNSIGNED NOT NULL DEFAULT 100,
        pass_points      SMALLINT UNSIGNED NOT NULL DEFAULT 50,
        due_offset_days  SMALLINT UNSIGNED NOT NULL DEFAULT 7,
        rubric           JSON NULL,
        is_capstone      TINYINT(1) NOT NULL DEFAULT 0,
        position         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_assignments_module (module_id, position),
        KEY idx_assignments_course (course_id),
        CONSTRAINT fk_assignments_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE,
        CONSTRAINT fk_assignments_module FOREIGN KEY (module_id) REFERENCES modules (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS live_sessions (
        id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
        course_id        INT UNSIGNED NOT NULL,
        intake_id        INT UNSIGNED NULL,
        module_id        INT UNSIGNED NULL,
        title            VARCHAR(200) NOT NULL,
        description      TEXT NULL,
        starts_at        DATETIME NOT NULL,
        duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
        provider         ENUM('jitsi','link') NOT NULL DEFAULT 'jitsi',
        room_name        VARCHAR(120) NULL,
        join_url         VARCHAR(500) NULL,
        recording_url    VARCHAR(500) NULL,
        slides_url       VARCHAR(500) NULL,
        status           ENUM('scheduled','cancelled') NOT NULL DEFAULT 'scheduled',
        created_by       INT UNSIGNED NULL,
        created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_sessions_course_time (course_id, starts_at),
        KEY idx_sessions_intake (intake_id, starts_at),
        KEY fk_sessions_module (module_id),
        CONSTRAINT fk_sessions_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE,
        CONSTRAINT fk_sessions_intake FOREIGN KEY (intake_id) REFERENCES intakes (id) ON DELETE CASCADE,
        CONSTRAINT fk_sessions_module FOREIGN KEY (module_id) REFERENCES modules (id) ON DELETE SET NULL
    ){$T}";

    // -----------------------------------------------------------------
    // Commerce
    // -----------------------------------------------------------------
    $tables[] = "CREATE TABLE IF NOT EXISTS coupons (
        id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
        code        VARCHAR(40) NOT NULL,
        description VARCHAR(200) NULL,
        kind        ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
        value       INT UNSIGNED NOT NULL,
        course_id   INT UNSIGNED NULL,
        max_uses    INT UNSIGNED NULL,
        used_count  INT UNSIGNED NOT NULL DEFAULT 0,
        valid_from  DATE NULL,
        valid_until DATE NULL,
        active      TINYINT(1) NOT NULL DEFAULT 1,
        created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_coupons_code (code),
        KEY fk_coupons_course (course_id),
        CONSTRAINT fk_coupons_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS enrolments (
        id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
        learner_id        INT UNSIGNED NOT NULL,
        course_id         INT UNSIGNED NOT NULL,
        intake_id         INT UNSIGNED NULL,
        status            ENUM('pending_payment','awaiting_confirmation','active','completed','expired','cancelled','rejected') NOT NULL DEFAULT 'pending_payment',
        access_type       ENUM('paid','free','scholarship','subscription','instalment','complimentary') NOT NULL DEFAULT 'paid',
        list_price_ugx    INT UNSIGNED NOT NULL DEFAULT 0,
        price_ugx         INT UNSIGNED NOT NULL DEFAULT 0,
        discount_ugx      INT UNSIGNED NOT NULL DEFAULT 0,
        coupon_id         INT UNSIGNED NULL,
        instalments_total TINYINT UNSIGNED NOT NULL DEFAULT 1,
        instalments_paid  TINYINT UNSIGNED NOT NULL DEFAULT 0,
        access_until      DATETIME NULL,
        hold_expires_at   DATETIME NULL,
        renewal_notified  TINYINT(1) NOT NULL DEFAULT 0,
        progress_pct      TINYINT UNSIGNED NOT NULL DEFAULT 0,
        activated_at      DATETIME NULL,
        completed_at      DATETIME NULL,
        last_activity_at  DATETIME NULL,
        granted_by        INT UNSIGNED NULL,
        note              VARCHAR(300) NULL,
        created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_enrolments_learner_course (learner_id, course_id),
        KEY fk_enrolments_course (course_id, status),
        KEY fk_enrolments_intake (intake_id, status),
        KEY fk_enrolments_coupon (coupon_id),
        KEY idx_enrolments_hold (status, hold_expires_at),
        KEY idx_enrolments_access (access_type, access_until),
        CONSTRAINT fk_enrolments_learner FOREIGN KEY (learner_id) REFERENCES learners (id) ON DELETE CASCADE,
        CONSTRAINT fk_enrolments_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE RESTRICT,
        CONSTRAINT fk_enrolments_intake FOREIGN KEY (intake_id) REFERENCES intakes (id) ON DELETE SET NULL,
        CONSTRAINT fk_enrolments_coupon FOREIGN KEY (coupon_id) REFERENCES coupons (id) ON DELETE SET NULL
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS payments (
        id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
        enrolment_id      INT UNSIGNED NOT NULL,
        learner_id        INT UNSIGNED NOT NULL,
        course_id         INT UNSIGNED NOT NULL,
        amount_ugx        INT UNSIGNED NOT NULL,
        method            ENUM('mtn_momo','airtel_money','bank','cash','other') NOT NULL DEFAULT 'mtn_momo',
        purpose           ENUM('full','instalment','subscription') NOT NULL DEFAULT 'full',
        instalment_no     TINYINT UNSIGNED NULL,
        period_months     TINYINT UNSIGNED NULL,
        txn_ref           VARCHAR(80) NULL,
        payer_phone       VARCHAR(40) NULL,
        proof_key         VARCHAR(255) NULL,
        proof_name        VARCHAR(200) NULL,
        status            ENUM('awaiting','approved','rejected') NOT NULL DEFAULT 'awaiting',
        reject_reason     VARCHAR(300) NULL,
        recorded_by_admin TINYINT(1) NOT NULL DEFAULT 0,
        reviewed_by       INT UNSIGNED NULL,
        reviewed_at       DATETIME NULL,
        created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY fk_payments_enrolment (enrolment_id),
        KEY fk_payments_learner (learner_id, created_at),
        KEY fk_payments_course (course_id),
        KEY idx_payments_status (status, created_at),
        KEY idx_payments_txn (txn_ref),
        CONSTRAINT fk_payments_enrolment FOREIGN KEY (enrolment_id) REFERENCES enrolments (id) ON DELETE CASCADE,
        CONSTRAINT fk_payments_learner FOREIGN KEY (learner_id) REFERENCES learners (id) ON DELETE CASCADE,
        CONSTRAINT fk_payments_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE RESTRICT
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS receipts (
        id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
        payment_id  INT UNSIGNED NOT NULL,
        learner_id  INT UNSIGNED NOT NULL,
        number      VARCHAR(30) NOT NULL,
        amount_ugx  INT UNSIGNED NOT NULL,
        issued_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_receipts_payment (payment_id),
        UNIQUE KEY uq_receipts_number (number),
        KEY fk_receipts_learner (learner_id),
        CONSTRAINT fk_receipts_payment FOREIGN KEY (payment_id) REFERENCES payments (id) ON DELETE CASCADE,
        CONSTRAINT fk_receipts_learner FOREIGN KEY (learner_id) REFERENCES learners (id) ON DELETE CASCADE
    ){$T}";

    // -----------------------------------------------------------------
    // Learning activity
    // -----------------------------------------------------------------
    $tables[] = "CREATE TABLE IF NOT EXISTS lesson_progress (
        learner_id     INT UNSIGNED NOT NULL,
        lesson_id      INT UNSIGNED NOT NULL,
        course_id      INT UNSIGNED NOT NULL,
        completed_at   DATETIME NULL,
        notes          TEXT NULL,
        last_viewed_at DATETIME NULL,
        PRIMARY KEY (learner_id, lesson_id),
        KEY idx_progress_course (learner_id, course_id, completed_at),
        KEY fk_progress_lesson (lesson_id),
        CONSTRAINT fk_progress_learner FOREIGN KEY (learner_id) REFERENCES learners (id) ON DELETE CASCADE,
        CONSTRAINT fk_progress_lesson FOREIGN KEY (lesson_id) REFERENCES lessons (id) ON DELETE CASCADE,
        CONSTRAINT fk_progress_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS submissions (
        id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
        assignment_id INT UNSIGNED NOT NULL,
        learner_id    INT UNSIGNED NOT NULL,
        course_id     INT UNSIGNED NOT NULL,
        attempt       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
        body          MEDIUMTEXT NULL,
        link_url      VARCHAR(500) NULL,
        file_key      VARCHAR(255) NULL,
        file_name     VARCHAR(200) NULL,
        status        ENUM('submitted','graded','revise') NOT NULL DEFAULT 'submitted',
        grade         SMALLINT UNSIGNED NULL,
        rubric_scores JSON NULL,
        feedback      TEXT NULL,
        graded_by     INT UNSIGNED NULL,
        graded_at     DATETIME NULL,
        submitted_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_submissions_attempt (assignment_id, learner_id, attempt),
        KEY fk_submissions_learner (learner_id, submitted_at),
        KEY idx_submissions_queue (course_id, status, submitted_at),
        CONSTRAINT fk_submissions_assignment FOREIGN KEY (assignment_id) REFERENCES assignments (id) ON DELETE CASCADE,
        CONSTRAINT fk_submissions_learner FOREIGN KEY (learner_id) REFERENCES learners (id) ON DELETE CASCADE,
        CONSTRAINT fk_submissions_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS discussion_threads (
        id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
        course_id        INT UNSIGNED NOT NULL,
        lesson_id        INT UNSIGNED NOT NULL,
        learner_id       INT UNSIGNED NOT NULL,
        title            VARCHAR(200) NOT NULL,
        body             TEXT NOT NULL,
        is_answered      TINYINT(1) NOT NULL DEFAULT 0,
        reply_count      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        last_activity_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_threads_lesson (lesson_id, last_activity_at),
        KEY idx_threads_course (course_id, is_answered, last_activity_at),
        KEY fk_threads_learner (learner_id),
        CONSTRAINT fk_threads_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE,
        CONSTRAINT fk_threads_lesson FOREIGN KEY (lesson_id) REFERENCES lessons (id) ON DELETE CASCADE,
        CONSTRAINT fk_threads_learner FOREIGN KEY (learner_id) REFERENCES learners (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS discussion_replies (
        id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
        thread_id     INT UNSIGNED NOT NULL,
        learner_id    INT UNSIGNED NOT NULL,
        body          TEXT NOT NULL,
        is_instructor TINYINT(1) NOT NULL DEFAULT 0,
        is_pinned     TINYINT(1) NOT NULL DEFAULT 0,
        created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_replies_thread (thread_id, is_pinned, created_at),
        KEY fk_replies_learner (learner_id),
        CONSTRAINT fk_replies_thread FOREIGN KEY (thread_id) REFERENCES discussion_threads (id) ON DELETE CASCADE,
        CONSTRAINT fk_replies_learner FOREIGN KEY (learner_id) REFERENCES learners (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS announcements (
        id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
        scope          ENUM('platform','course') NOT NULL DEFAULT 'course',
        course_id      INT UNSIGNED NULL,
        intake_id      INT UNSIGNED NULL,
        author_learner INT UNSIGNED NULL,
        author_user    INT UNSIGNED NULL,
        title          VARCHAR(200) NOT NULL,
        body           TEXT NOT NULL,
        published_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_announcements_scope (scope, published_at),
        KEY fk_announcements_course (course_id, published_at),
        KEY fk_announcements_intake (intake_id),
        CONSTRAINT fk_announcements_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE,
        CONSTRAINT fk_announcements_intake FOREIGN KEY (intake_id) REFERENCES intakes (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS notifications (
        id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
        learner_id INT UNSIGNED NOT NULL,
        kind       VARCHAR(30) NOT NULL,
        title      VARCHAR(200) NOT NULL,
        body       VARCHAR(500) NULL,
        link       VARCHAR(255) NULL,
        read_at    DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_notifications_inbox (learner_id, read_at, created_at),
        CONSTRAINT fk_notifications_learner FOREIGN KEY (learner_id) REFERENCES learners (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS certificates (
        id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
        learner_id   INT UNSIGNED NOT NULL,
        course_id    INT UNSIGNED NOT NULL,
        enrolment_id INT UNSIGNED NULL,
        code         VARCHAR(24) NOT NULL,
        learner_name VARCHAR(120) NOT NULL,
        course_title VARCHAR(200) NOT NULL,
        issued_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        revoked_at   DATETIME NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uq_certificates_code (code),
        UNIQUE KEY uq_certificates_learner_course (learner_id, course_id),
        KEY fk_certificates_course (course_id),
        CONSTRAINT fk_certificates_learner FOREIGN KEY (learner_id) REFERENCES learners (id) ON DELETE CASCADE,
        CONSTRAINT fk_certificates_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS showcase_items (
        id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
        learner_id    INT UNSIGNED NOT NULL,
        course_id     INT UNSIGNED NOT NULL,
        submission_id INT UNSIGNED NULL,
        title         VARCHAR(200) NOT NULL,
        summary       TEXT NULL,
        link_url      VARCHAR(500) NULL,
        image_path    VARCHAR(255) NULL,
        status        ENUM('pending','approved','rejected','hidden') NOT NULL DEFAULT 'pending',
        featured      TINYINT(1) NOT NULL DEFAULT 0,
        approved_at   DATETIME NULL,
        moderated_by  INT UNSIGNED NULL,
        created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_showcase_submission (submission_id),
        KEY idx_showcase_status (status, featured, approved_at),
        KEY fk_showcase_learner (learner_id),
        KEY fk_showcase_course (course_id),
        CONSTRAINT fk_showcase_learner FOREIGN KEY (learner_id) REFERENCES learners (id) ON DELETE CASCADE,
        CONSTRAINT fk_showcase_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE,
        CONSTRAINT fk_showcase_submission FOREIGN KEY (submission_id) REFERENCES submissions (id) ON DELETE SET NULL
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS activity_log (
        id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        learner_id INT UNSIGNED NOT NULL,
        course_id  INT UNSIGNED NULL,
        kind       VARCHAR(30) NOT NULL,
        ref_id     INT UNSIGNED NULL,
        day        DATE NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_activity_heatmap (learner_id, day),
        KEY idx_activity_course (course_id, day),
        CONSTRAINT fk_activity_learner FOREIGN KEY (learner_id) REFERENCES learners (id) ON DELETE CASCADE
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS audit_log (
        id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        actor_type  ENUM('admin','instructor','learner','system') NOT NULL,
        actor_id    INT UNSIGNED NULL,
        actor_name  VARCHAR(120) NULL,
        action      VARCHAR(60) NOT NULL,
        target_type VARCHAR(40) NULL,
        target_id   INT UNSIGNED NULL,
        details     VARCHAR(1000) NULL,
        ip_address  VARCHAR(45) NULL,
        created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_audit_time (created_at),
        KEY idx_audit_target (target_type, target_id),
        KEY idx_audit_action (action, created_at)
    ){$T}";

    $tables[] = "CREATE TABLE IF NOT EXISTS academy_jobs (
        name       VARCHAR(60) NOT NULL,
        last_run   DATETIME NOT NULL,
        PRIMARY KEY (name)
    ){$T}";

    foreach ($tables as $sql) {
        $pdo->exec($sql);
    }

    // Academy settings live in the shared site_settings table so they
    // appear in Admin → Site settings under their own group.
    $settings = [
        ['academy_currency',       'UGX', 'Currency code shown on prices', 'text', 1],
        ['academy_mtn_number',     '0772 000 000', 'MTN MoMo number for course payments', 'text', 2],
        ['academy_mtn_name',       'Gravensoft Tech Ltd', 'MTN MoMo registered name', 'text', 3],
        ['academy_airtel_number',  '0700 000 000', 'Airtel Money number for course payments', 'text', 4],
        ['academy_merchant_code',  '', 'Merchant / pay code (optional)', 'text', 5],
        ['academy_bank_details',   "Bank: Stanbic Bank Uganda\nAccount name: Gravensoft Tech Ltd\nAccount number: 9030000000000\nBranch: Kampala Road", 'Bank transfer details', 'textarea', 6],
        ['academy_payment_note',   'Use your full name as the payment reason. Confirmations are usually made within one working day.', 'Note shown at checkout', 'textarea', 7],
        ['academy_hold_hours',     '48', 'Hours a seat is held while a payment is confirmed', 'text', 8],
        ['academy_support_email',  'academy@gravensoft.tech', 'Academy support email', 'email', 9],
        ['academy_support_phone',  '+256 700 000 000', 'Academy support phone / WhatsApp', 'text', 10],
    ];
    $stmt = $pdo->prepare(
        "INSERT IGNORE INTO site_settings (setting_key, setting_value, setting_group, label, input_type, display_order)
         VALUES (?, ?, 'academy', ?, ?, ?)"
    );
    foreach ($settings as $row) {
        $stmt->execute($row);
    }
};
