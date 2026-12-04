-- ============================================================================
-- بيانات تجريبية آمنة (Synthetic Demo Seed) - خالية من أي أسرار أو بيانات حقيقية
-- يوصى في Laravel بتشغيل: php artisan migrate --seed
-- ============================================================================

SET NAMES utf8mb4;

INSERT IGNORE INTO `government_services` (`code`, `name`, `document_type`, `operation`, `fee`, `currency`, `is_active`, `rules_approved`, `rules_version`, `created_at`, `updated_at`) VALUES
('identity-first-issue', 'إصدار البطاقة الشخصية', 'identity', 'issue', 2000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('identity-renewal', 'تجديد البطاقة الشخصية', 'identity', 'renewal', 2000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('identity-lost', 'بدل فاقد البطاقة الشخصية', 'identity', 'replacement', 2500.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('birth-certificate-first-issue', 'إصدار شهادة ميلاد', 'birth_certificate', 'issue', 1000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('death-certificate-first-issue', 'إصدار شهادة وفاة', 'death_certificate', 'issue', 1000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('civil-record-correction', 'تصحيح قيد أو بيانات السجل المدني', 'civil_correction', 'issue', 1500.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('family-record-issuance', 'إصدار قيد عائلي', 'family_record', 'issue', 1500.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('passport-first-issue', 'إصدار جواز السفر', 'passport', 'issue', 5000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('passport-renewal', 'تجديد جواز السفر', 'passport', 'renewal', 5000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('passport-lost-replacement', 'بدل فاقد أو تالف جواز سفر', 'passport', 'issue', 5000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('license-first-issue', 'إصدار رخصة القيادة', 'driving_license', 'issue', 5000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('license-renewal', 'تجديد رخصة القيادة', 'driving_license', 'renewal', 4000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('license-lost-replacement', 'بدل فاقد أو تالف رخصة قيادة', 'driving_license', 'issue', 3000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('vehicle-registration-renewal', 'إصدار وتجديد استمارة مركبة', 'vehicle_registration', 'issue', 4000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('vehicle-ownership-transfer', 'نقل ملكية مركبة', 'vehicle_transfer', 'issue', 5000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('traffic-violations-inquiry', 'الاستعلام وسداد المخالفات المرورية', 'traffic_violation', 'issue', 500.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('criminal-clearance-first-issue', 'إصدار شهادة خلو سوابق', 'criminal_clearance', 'issue', 1500.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('firearm-license-first-issue', 'إصدار رخصة سلاح', 'firearm_license', 'issue', 10000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('airgun-license-loss-damage', 'الإبلاغ عن فقدان أو تلف رخصة سلاح هوائي', 'airgun_loss_report', 'issue', 1000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW()),
('security-statement-request', 'طلب إفادة أمنية', 'security_statement', 'issue', 1000.00, 'ريال يمني', 1, 1, 1, NOW(), NOW());
