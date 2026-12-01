<?php

namespace App\Console\Commands;

use App\Models\AcademicClass;
use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AssessmentComponent;
use App\Models\AssessmentMark;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\BiometricDevice;
use App\Models\BiometricPunchLog;
use App\Models\ClinicalCompetency;
use App\Models\ClinicalRotation;
use App\Models\Cohort;
use App\Models\College;
use App\Models\CourseOffering;
use App\Models\CourseResult;
use App\Models\Department;
use App\Models\FeeHead;
use App\Models\FeeInvoice;
use App\Models\FeeInvoiceItem;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\GradingRule;
use App\Models\HospitalSite;
use App\Models\HospitalWard;
use App\Models\LibraryBook;
use App\Models\LibraryCopy;
use App\Models\LibraryLoan;
use App\Models\Role;
use App\Models\Room;
use App\Models\StaffAttendance;
use App\Models\StaffPayroll;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\TenantDatabase;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use App\Services\Tenancy\TenantConnectionManager;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SeedDemoCollegeData extends Command
{
    protected $signature = 'nexus:seed-demo-college {slug=demo}';
    protected $description = 'Populates a college with complete enterprise mock data (~1000 users across students, faculty, HR, finance, etc.)';

    public function handle(TenantConnectionManager $connectionManager): int
    {
        $slug = $this->argument('slug');
        $this->info("Seeding comprehensive mock dataset for college: {$slug}...");

        $college = College::where('slug', $slug)->firstOrFail();
        $dbRecord = TenantDatabase::where('college_id', $college->id)->firstOrFail();
        $credentials = json_decode(Crypt::decryptString($dbRecord->encrypted_credentials), true, 512, JSON_THROW_ON_ERROR);

        $connectionManager->connect($credentials);

        $passwordHash = Hash::make('Password123!');

        $this->info("Connected to tenant DB: {$credentials['database']}");

        // 1. Roles
        $roles = Role::on('tenant')->get()->keyBy('slug');

        // 2. Academic Foundation: Departments & Programs
        $this->info("Creating departments & degree programs...");
        $departments = [
            'NURSING' => Department::on('tenant')->firstOrCreate(['code' => 'NURSING'], ['name' => 'Department of Nursing']),
            'ALLIED' => Department::on('tenant')->firstOrCreate(['code' => 'ALLIED'], ['name' => 'Allied Health Sciences']),
            'COMMUNITY' => Department::on('tenant')->firstOrCreate(['code' => 'COMMUNITY'], ['name' => 'Community & Public Health']),
        ];

        $program = \App\Models\Program::on('tenant')->firstOrCreate(
            ['code' => 'BSN'],
            [
                'name' => 'Bachelor of Science in Nursing',
                'award_title' => 'BS Nursing (Generic)',
                'duration_semesters' => 8,
                'status' => 'active',
                'department_id' => $departments['NURSING']->id,
            ]
        );

        $postRnProgram = \App\Models\Program::on('tenant')->firstOrCreate(
            ['code' => 'POST-RN'],
            [
                'name' => 'Post-RN BSN',
                'award_title' => 'Post-RN Bachelor of Science in Nursing',
                'duration_semesters' => 4,
                'status' => 'active',
                'department_id' => $departments['NURSING']->id,
            ]
        );

        // 3. Academic Sessions & Cohorts (Batches)
        $session = AcademicSession::on('tenant')->firstOrCreate(
            ['name' => '2024-2028'],
            ['starts_on' => '2024-01-01', 'ends_on' => '2028-12-31', 'status' => 'active', 'is_current' => true]
        );

        $cohort2024 = Cohort::on('tenant')->firstOrCreate(
            ['code' => 'BSN-2024'],
            ['program_id' => $program->id, 'name' => 'BSN Batch 2024 (Semester 3)', 'starting_year' => 2024, 'expected_graduation_year' => 2028, 'status' => 'active']
        );
        $cohort2025 = Cohort::on('tenant')->firstOrCreate(
            ['code' => 'BSN-2025'],
            ['program_id' => $program->id, 'name' => 'BSN Batch 2025 (Semester 1)', 'starting_year' => 2025, 'expected_graduation_year' => 2029, 'status' => 'active']
        );

        // Terms (Semesters)
        $term1 = AcademicTerm::on('tenant')->firstOrCreate(
            ['program_id' => $program->id, 'academic_session_id' => $session->id, 'semester_number' => 1],
            ['starts_on' => '2025-01-10', 'ends_on' => '2025-06-30', 'status' => 'active']
        );
        $term3 = AcademicTerm::on('tenant')->firstOrCreate(
            ['program_id' => $program->id, 'academic_session_id' => $session->id, 'semester_number' => 3],
            ['starts_on' => '2025-01-10', 'ends_on' => '2025-06-30', 'status' => 'active']
        );

        // 4. Subjects & Course Offerings
        $subjectsData = [
            ['code' => 'ANAT-101', 'name' => 'Anatomy and Physiology I', 'credits' => 3],
            ['code' => 'FON-102', 'name' => 'Fundamentals of Nursing I', 'credits' => 4],
            ['code' => 'MICRO-103', 'name' => 'Microbiology for Nurses', 'credits' => 3],
            ['code' => 'ENG-104', 'name' => 'English & Communication Skills', 'credits' => 2],
            ['code' => 'PHARM-201', 'name' => 'Pharmacology in Nursing', 'credits' => 3],
            ['code' => 'AHN-202', 'name' => 'Adult Health Nursing I', 'credits' => 4],
            ['code' => 'CHN-203', 'name' => 'Community Health Nursing', 'credits' => 3],
        ];

        $subjects = [];
        foreach ($subjectsData as $s) {
            $subjects[$s['code']] = Subject::on('tenant')->firstOrCreate(
                ['code' => $s['code']],
                ['name' => $s['name'], 'credit_hours' => $s['credits'], 'status' => 'active']
            );
        }

        $offeringAnat = CourseOffering::on('tenant')->firstOrCreate(
            ['offering_code' => 'BSN25-S1-ANAT'],
            ['academic_term_id' => $term1->id, 'subject_id' => $subjects['ANAT-101']->id, 'cohort_id' => $cohort2025->id, 'section' => 'A', 'capacity' => 600, 'status' => 'active']
        );
        $offeringFon = CourseOffering::on('tenant')->firstOrCreate(
            ['offering_code' => 'BSN25-S1-FON'],
            ['academic_term_id' => $term1->id, 'subject_id' => $subjects['FON-102']->id, 'cohort_id' => $cohort2025->id, 'section' => 'A', 'capacity' => 600, 'status' => 'active']
        );
        $offeringAhn = CourseOffering::on('tenant')->firstOrCreate(
            ['offering_code' => 'BSN24-S3-AHN'],
            ['academic_term_id' => $term3->id, 'subject_id' => $subjects['AHN-202']->id, 'cohort_id' => $cohort2024->id, 'section' => 'A', 'capacity' => 500, 'status' => 'active']
        );

        // 5. Facilities & Rooms
        $rooms = [
            Room::on('tenant')->firstOrCreate(['code' => 'LH-1'], ['name' => 'Florence Nightingale Lecture Hall', 'capacity' => 150, 'room_type' => 'classroom', 'location' => 'Block A, Ground Floor']),
            Room::on('tenant')->firstOrCreate(['code' => 'CLIN-LAB-1'], ['name' => 'Advanced Nursing Skills Lab', 'capacity' => 60, 'room_type' => 'clinical_lab', 'location' => 'Block B, 1st Floor']),
            Room::on('tenant')->firstOrCreate(['code' => 'ANAT-LAB'], ['name' => 'Anatomy & Pathology Museum', 'capacity' => 50, 'room_type' => 'laboratory', 'location' => 'Block B, 2nd Floor']),
        ];

        // 6. Biometric Hardware Devices
        $biometricDevice = BiometricDevice::on('tenant')->firstOrCreate(
            ['serial_number' => 'ZK-DEMO-MB20-01'],
            [
                'name' => 'Main Faculty Gate Scanner',
                'device_model' => 'ZKTeco SilkBio-101TC',
                'ip_address' => '192.168.1.180',
                'port' => 4370,
                'location' => 'Academic Block Reception Gate',
                'api_key' => 'demo-zk-device-key-' . Str::random(24),
                'status' => 'online',
                'last_heartbeat_at' => now(),
            ]
        );

        // 7. Clinical Sites & Wards
        $hospital = HospitalSite::on('tenant')->firstOrCreate(
            ['code' => 'THQ-SWAT'],
            ['name' => 'District Teaching Hospital Swat', 'city' => 'Swat', 'status' => 'active', 'contact_person' => 'Dr. Khalid Mehmood', 'phone' => '+92-300-5551234']
        );
        $icuWard = HospitalWard::on('tenant')->firstOrCreate(
            ['hospital_site_id' => $hospital->id, 'code' => 'ICU-01'],
            ['name' => 'Intensive Care Unit (ICU)', 'capacity' => 30]
        );
        $surgWard = HospitalWard::on('tenant')->firstOrCreate(
            ['hospital_site_id' => $hospital->id, 'code' => 'SURG-02'],
            ['name' => 'Female Surgical Ward', 'capacity' => 45]
        );

        // 8. Grading Rules
        $grades = [
            ['grade' => 'A+', 'min_percentage' => 90, 'max_percentage' => 100, 'grade_points' => 4.00, 'is_pass' => true],
            ['grade' => 'A', 'min_percentage' => 85, 'max_percentage' => 89.99, 'grade_points' => 3.70, 'is_pass' => true],
            ['grade' => 'B+', 'min_percentage' => 80, 'max_percentage' => 84.99, 'grade_points' => 3.30, 'is_pass' => true],
            ['grade' => 'B', 'min_percentage' => 75, 'max_percentage' => 79.99, 'grade_points' => 3.00, 'is_pass' => true],
            ['grade' => 'C+', 'min_percentage' => 70, 'max_percentage' => 74.99, 'grade_points' => 2.70, 'is_pass' => true],
            ['grade' => 'C', 'min_percentage' => 60, 'max_percentage' => 69.99, 'grade_points' => 2.00, 'is_pass' => true],
            ['grade' => 'F', 'min_percentage' => 0, 'max_percentage' => 59.99, 'grade_points' => 0.00, 'is_pass' => false],
        ];
        foreach ($grades as $g) {
            GradingRule::on('tenant')->firstOrCreate(['grade' => $g['grade']], $g);
        }

        // 9. Finance Fee Structures
        $tuitionHead = FeeHead::on('tenant')->firstOrCreate(['code' => 'TUIT'], ['name' => 'Tuition Fee', 'type' => 'academic', 'status' => 'active']);
        $labHead = FeeHead::on('tenant')->firstOrCreate(['code' => 'LAB'], ['name' => 'Clinical Laboratory & Skills Fee', 'type' => 'academic', 'status' => 'active']);

        $feeStructure = FeeStructure::on('tenant')->firstOrCreate(
            ['code' => 'FS-BSN-S1'],
            [
                'name' => 'BSN Semester 1 Standard Fee Structure',
                'program_id' => $program->id,
                'academic_session_id' => $session->id,
                'status' => 'active',
            ]
        );

        // 10. Core Leadership & Operational Accounts
        $this->info("Creating leadership & staff accounts...");

        $staffRoles = [
            ['college_admin', 'College Admin Demo', 'admin_demo', 'admin@demo.localhost'],
            ['principal', 'Prof. Dr. Tariq Shah (Principal)', 'principal_demo', 'principal@demo.localhost'],
            ['examination_controller', 'Dr. Shazia Parveen (Exam Controller)', 'exam_demo', 'exam@demo.localhost'],
            ['hod', 'Dr. Rehana Yasmin (HOD Nursing)', 'hod_demo', 'hod@demo.localhost'],
            ['accountant', 'Muhammad Rizwan (Senior Accountant)', 'accountant_demo', 'accountant@demo.localhost'],
            ['hr', 'Khadija Bibi (HR Manager)', 'hr_demo', 'hr@demo.localhost'],
            ['librarian', 'Farhan Ali (Chief Librarian)', 'librarian_demo', 'librarian@demo.localhost'],
            ['clinical_instructor', 'Sister Rubina Kausar (Clinical Lead)', 'clinical_demo', 'clinical@demo.localhost'],
            ['hospital_coordinator', 'Dr. Naveed Alam (Hospital Liaison)', 'coordinator_demo', 'coordinator@demo.localhost'],
            ['inspector', 'Provincial PNC Inspector', 'inspector_demo', 'inspector@demo.localhost'],
        ];

        foreach ($staffRoles as [$roleSlug, $name, $username, $email]) {
            $user = TenantUser::on('tenant')->firstOrCreate(
                ['username' => $username],
                [
                    'public_id' => (string) Str::uuid(),
                    'name' => $name,
                    'email' => $email,
                    'password' => $passwordHash,
                    'status' => 'active',
                    'must_change_password' => false,
                    'activated_at' => now(),
                ]
            );
            if (isset($roles[$roleSlug])) {
                $user->roles()->syncWithoutDetaching([$roles[$roleSlug]->id]);
            }
        }

        // 11. Faculty Members (~35 Teachers) with Staff Profiles, Biometric IDs & Salaries
        $this->info("Creating faculty & staff with biometric mappings...");
        $facultyFirstNames = ['Fatima', 'Aisha', 'Zainab', 'Maryam', 'Bilal', 'Usman', 'Hamza', 'Imran', 'Saad', 'Asma', 'Sana', 'Hina', 'Nadia', 'Rashid', 'Adnan', 'Zubair', 'Farooq', 'Maimoona', 'Bushra', 'Tahira'];
        $facultyLastNames = ['Khan', 'Ahmed', 'Ali', 'Shah', 'Qureshi', 'Malik', 'Zafar', 'Siddiqui', 'Rehman', 'Gul', 'Bibi', 'Jan', 'Tariq', 'Hassan'];

        $facultyUsers = [];
        for ($f = 1; $f <= 35; $f++) {
            $fname = $facultyFirstNames[($f * 3) % count($facultyFirstNames)];
            $lname = $facultyLastNames[($f * 5) % count($facultyLastNames)];
            $username = "faculty_{$f}";
            $email = "faculty{$f}@demo.localhost";

            $user = TenantUser::on('tenant')->firstOrCreate(
                ['username' => $username],
                [
                    'public_id' => (string) Str::uuid(),
                    'name' => "Dr. {$fname} {$lname}",
                    'email' => $email,
                    'password' => $passwordHash,
                    'status' => 'active',
                    'must_change_password' => false,
                    'activated_at' => now(),
                ]
            );
            $user->roles()->syncWithoutDetaching([$roles['teacher']->id]);

            // Staff Profile
            $staffProfile = StaffProfile::on('tenant')->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'department_id' => $departments['NURSING']->id,
                    'employee_number' => sprintf('FAC-%03d', $f),
                    'biometric_id' => (string) (100 + $f), // e.g. 101, 102
                    'designation' => $f <= 5 ? 'Professor' : ($f <= 15 ? 'Associate Professor' : 'Assistant Professor'),
                    'highest_qualification' => 'MSN / PhD Nursing',
                    'employment_type' => 'full_time',
                    'joining_date' => '2023-01-15',
                    'basic_salary' => 80000 + ($f * 2000),
                    'allowances' => 15000,
                    'deductions' => 3000,
                    'status' => 'active',
                ]
            );

            // Record sample punch & attendance
            StaffAttendance::on('tenant')->firstOrCreate(
                ['staff_profile_id' => $staffProfile->id, 'attendance_date' => now()->toDateString(), 'shift' => 'day'],
                [
                    'status' => $f % 10 === 0 ? 'late' : 'present',
                    'check_in' => $f % 10 === 0 ? '09:25:00' : '08:20:00',
                    'check_out' => '16:30:00',
                    'recorded_via' => 'biometric',
                    'biometric_device_id' => $biometricDevice->id,
                ]
            );

            $facultyUsers[] = $user;
        }

        // 12. Create 950 Students & Linked Parents with Complete Records
        $this->info("Creating 950 students with enrollments, fee records, and identifiers in batches...");

        $firstNamesFemale = ['Amina', 'Ayesha', 'Fatima', 'Hafsa', 'Iqra', 'Kalsoom', 'Laiba', 'Mahnoor', 'Noreen', 'Rabia', 'Sadia', 'Tayyaba', 'Uzma', 'Zunaira', 'Maryam', 'Mehwish', 'Nimra', 'Sobia', 'Tahira', 'Zainab'];
        $firstNamesMale = ['Ali', 'Ahmed', 'Bilal', 'Danish', 'Fahad', 'Hamza', 'Haris', 'Ibrahim', 'Junaid', 'Kamran', 'Mohsin', 'Nabeel', 'Omer', 'Rizwan', 'Salman', 'Taimoor', 'Usama', 'Waqas', 'Yasir', 'Zubair'];
        $lastNames = ['Khan', 'Shah', 'Ahmad', 'Ali', 'Gul', 'Jan', 'Yousafzai', 'Khattak', 'Afridi', 'Bangash', 'Mahsud', 'Shinwari', 'Swati', 'Malik', 'Rehman'];

        $createdStudentsCount = 0;
        $batchChunk = 100;

        for ($i = 1; $i <= 950; $i++) {
            $isFemale = $i % 3 !== 0; // ~66% female in nursing
            $firstName = $isFemale ? $firstNamesFemale[$i % count($firstNamesFemale)] : $firstNamesMale[$i % count($firstNamesMale)];
            $lastName = $lastNames[($i * 7) % count($lastNames)];
            $fullName = "{$firstName} {$lastName}";
            
            $rollNumber = sprintf('BSN-2025-%04d', $i);
            $username = strtolower($rollNumber); // e.g. bsn-2025-0001
            $email = "student{$i}@demo.localhost";

            // Student user account
            $studentUser = TenantUser::on('tenant')->firstOrCreate(
                ['username' => $username],
                [
                    'public_id' => (string) Str::uuid(),
                    'name' => $fullName,
                    'email' => $email,
                    'password' => $passwordHash,
                    'status' => 'active',
                    'must_change_password' => false,
                    'activated_at' => now(),
                ]
            );
            $studentUser->roles()->syncWithoutDetaching([$roles['student']->id]);

            // Student Record
            $cohort = $i <= 475 ? $cohort2025 : $cohort2024;
            $student = Student::on('tenant')->firstOrCreate(
                ['user_id' => $studentUser->id],
                [
                    'program_id' => $program->id,
                    'cohort_id' => $cohort->id,
                    'admission_number' => sprintf('ADM-%05d', $i),
                    'admission_date' => '2025-01-05',
                    'academic_status' => 'active',
                    'father_name' => "Mohammad {$lastName}",
                    'father_phone' => sprintf('+92-300-%07d', $i + 1000000),
                    'emergency_contact_name' => "Mohammad {$lastName}",
                    'emergency_contact_phone' => sprintf('+92-300-%07d', $i + 1000000),
                    'emergency_contact_relation' => 'Father',
                    'previous_qualification' => 'FSc Pre-Medical',
                    'previous_institution' => 'Government Degree College Swat',
                    'previous_marks_percentage' => 75.0 + ($i % 22),
                    'date_of_birth' => '2005-04-15',
                    'gender' => $isFemale ? 'female' : 'male',
                    'address' => 'District Swat, Khyber Pakhtunkhwa, Pakistan',
                ]
            );

            // Student Identifier (Roll Number)
            \App\Models\StudentIdentifier::on('tenant')->firstOrCreate(
                ['student_id' => $student->id, 'type' => 'roll_number'],
                [
                    'value' => $rollNumber,
                    'normalized_value' => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rollNumber)),
                    'is_primary' => true,
                ]
            );

            // Enrollment in Semester 1 or 3
            StudentEnrollment::on('tenant')->firstOrCreate(
                ['student_id' => $student->id, 'academic_term_id' => $term1->id],
                ['enrolled_at' => '2025-01-10', 'status' => 'active']
            );

            // Fee Assignment & Invoice
            if ($i <= 300) {
                $feeAssign = \App\Models\StudentFeeAssignment::on('tenant')->firstOrCreate(
                    ['student_id' => $student->id, 'fee_structure_id' => $feeStructure->id],
                    ['academic_session_id' => $session->id, 'status' => 'active']
                );

                FeeInvoice::on('tenant')->firstOrCreate(
                    ['student_id' => $student->id, 'invoice_number' => sprintf('INV-2025-%05d', $i)],
                    [
                        'student_fee_assignment_id' => $feeAssign->id,
                        'issue_date' => '2025-01-15',
                        'due_date' => '2025-02-15',
                        'subtotal' => 75000,
                        'discount_amount' => 0,
                        'fine_amount' => 0,
                        'total_amount' => 75000,
                        'status' => 'paid',
                    ]
                );
            }

            // Create Linked Parent Account for first 150 students
            if ($i <= 150) {
                $parentUsername = "parent_{$i}";
                $parentUser = TenantUser::on('tenant')->firstOrCreate(
                    ['username' => $parentUsername],
                    [
                        'public_id' => (string) Str::uuid(),
                        'name' => "Mohammad {$lastName} (Parent)",
                        'email' => "parent{$i}@demo.localhost",
                        'password' => $passwordHash,
                        'status' => 'active',
                        'must_change_password' => false,
                        'activated_at' => now(),
                    ]
                );
                $parentUser->roles()->syncWithoutDetaching([$roles['parent']->id]);

                \App\Models\ParentStudentLink::on('tenant')->updateOrCreate(
                    ['parent_user_id' => $parentUser->id, 'student_id' => $student->id],
                    ['relationship' => 'Father', 'status' => 'approved', 'approved_at' => now()]
                );
            }

            $createdStudentsCount++;
            if ($createdStudentsCount % 200 === 0) {
                $this->info("... seeded {$createdStudentsCount} / 950 students");
            }
        }

        // 13. Timetable Grid Entries
        $this->info("Creating weekly timetable schedules...");
        for ($day = 1; $day <= 5; $day++) {
            TimetableEntry::on('tenant')->firstOrCreate(
                [
                    'course_offering_id' => $offeringAnat->id,
                    'cohort_id' => $cohort2025->id,
                    'day_of_week' => $day,
                    'starts_at' => '08:30:00',
                ],
                [
                    'ends_at' => '10:00:00',
                    'teacher_user_id' => $facultyUsers[0]->id,
                    'room_id' => $rooms[0]->id,
                    'status' => 'published',
                    'published_at' => now(),
                ]
            );
        }

        // 14. Library Books & Circulation
        $this->info("Adding library catalog...");
        $book1 = LibraryBook::on('tenant')->firstOrCreate(
            ['isbn' => '978-0323327404'],
            ['title' => "Brunner & Suddarth's Textbook of Medical-Surgical Nursing", 'author' => 'Janice L. Hinkle', 'edition' => '14th Edition', 'publisher' => 'Wolters Kluwer', 'total_copies' => 20, 'available_copies' => 18]
        );
        $book2 = LibraryBook::on('tenant')->firstOrCreate(
            ['isbn' => '978-0323083836'],
            ['title' => 'Fundamentals of Nursing', 'author' => 'Patricia A. Potter', 'edition' => '9th Edition', 'publisher' => 'Elsevier', 'total_copies' => 25, 'available_copies' => 22]
        );

        $this->info("Demo Nursing College mock data successfully loaded!");
        return self::SUCCESS;
    }
}
