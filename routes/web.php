<?php

use App\Http\Controllers\Academic\AcademicAdminReportController;
use App\Http\Controllers\Academic\AcademicAdvisorReportController;
use App\Http\Controllers\Academic\AcademicClassReportController;
use App\Http\Controllers\Academic\AcademicCycleMonitoringController;
use App\Http\Controllers\Academic\AcademicReportController;
use App\Http\Controllers\Academic\ActiveStudentCertificateController;
use App\Http\Controllers\Academic\CourseLearningPlanTemplateController;
use App\Http\Controllers\Academic\CourseRpsPrintController;
use App\Http\Controllers\Academic\CourseRpsTemplateController;
use App\Http\Controllers\Academic\CurriculumCplExcelController;
use App\Http\Controllers\Academic\ClassProjectionController;
use App\Http\Controllers\Academic\CurriculumObeMonitoringController;
use App\Http\Controllers\Academic\KrsPreparationMonitoringController;
use App\Http\Controllers\Academic\EmployeeBiodataPrintController;
use App\Http\Controllers\Academic\EmployeeSchedulePrintController;
use App\Http\Controllers\Academic\FinalThesisFinalGradePrintController;
use App\Http\Controllers\Academic\FinalThesisReportController;
use App\Http\Controllers\Academic\FinalThesisSupervisionPrintController;
use App\Http\Controllers\Academic\GraduateProfileExcelController;
use App\Http\Controllers\Academic\GraduationParticipantPrintController;
use App\Http\Controllers\Academic\KampusBerdampakController;
use App\Http\Controllers\Academic\KemahasiswaanReportController;
use App\Http\Controllers\Academic\LectureClassAttendanceReportController;
use App\Http\Controllers\Academic\LectureClassExcelController;
use App\Http\Controllers\Academic\LectureClassRpsPrintController;
use App\Http\Controllers\Academic\LectureMonitoringController;
use App\Http\Controllers\Academic\LetterRequestPrintController;
use App\Http\Controllers\Academic\LetterTemplatePreviewController;
use App\Http\Controllers\Academic\MonitoringPerkuliahanPrintController;
use App\Http\Controllers\Academic\OutcomeReportPrintController;
use App\Http\Controllers\Academic\ShortSemesterCourseController;
use App\Http\Controllers\Academic\SkpiReportController;
use App\Http\Controllers\Academic\StudentAcademicReportController;
use App\Http\Controllers\Academic\StudentActivityController;
use App\Http\Controllers\Academic\StudentEvaluationReportController;
use App\Http\Controllers\Academic\StudentPaymentReceiptController;
use App\Http\Controllers\Academic\StudentReportController;
use App\Http\Controllers\Academic\StudentStudyProgressPrintController;
use App\Http\Controllers\Academic\StudyProgramCurriculumPrintController;
use App\Http\Controllers\Academic\SupportingActivityController;
use App\Http\Controllers\Academic\ThesisProposalConsultationPrintController;
use App\Http\Controllers\Academic\ThesisProposalReportController;
use App\Http\Controllers\Academic\TransferStudentsReportController;
use App\Http\Controllers\Academic\YudisiumDocumentReportController;
use App\Http\Controllers\Academic\YudisiumParticipantController;
use App\Http\Controllers\Academic\YudisiumReportController;
use App\Http\Controllers\AcademicDocumentPdfController;
use App\Http\Controllers\Admin\AdminImpersonationController;
use App\Http\Controllers\Admin\LoginLogReportController;
use App\Http\Controllers\Admin\UserReportController;
use App\Http\Controllers\SpmbImpersonationController;
use App\Http\Middleware\CapturePmbReferral;
use App\Http\Middleware\SetPublicLocale;
use App\Livewire\Pmb\ApplicantInvoicePage;
use App\Livewire\Pmb\FaqPage;
use App\Livewire\Pmb\NewsDetail;
use App\Livewire\Pmb\NewsPage;
use App\Livewire\Pmb\PmbHome;
use App\Livewire\Pmb\ProgramCatalog;
use App\Livewire\Pmb\ProgramDetail;
use App\Livewire\Pmb\PromoPage;
use App\Livewire\Pmb\RegistrationWizard;
use App\Livewire\Pmb\TrackDetail;
use App\Livewire\Pmb\TrackInterestForm;
use App\Livewire\Pmb\TracksDirectory;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Always redirect root domain to the centralized Gate panel (/gate).
Route::redirect('/', '/gate');

// Public PMB storefront routes (Blade + Livewire 4, bilingual ID/EN).
Route::middleware([SetPublicLocale::class, CapturePmbReferral::class])->prefix('pmb')->name('pmb.')->group(function (): void {
    Route::get('/', PmbHome::class)->name('home');
    Route::get('/programs', ProgramCatalog::class)->name('programs');
    Route::get('/programs/{slug}', ProgramDetail::class)->name('programs.show');
    Route::get('/tracks', TracksDirectory::class)->name('tracks');
    Route::get('/tracks/{track}/interest', TrackInterestForm::class)->name('tracks.interest');
    Route::get('/tracks/{track}', TrackDetail::class)->name('tracks.show');
    Route::get('/promo', PromoPage::class)->name('promo');
    Route::get('/faq', FaqPage::class)->name('faq');
    Route::get('/news', NewsPage::class)->name('news');
    Route::get('/news/{slug}', NewsDetail::class)->name('news.show');
    Route::get('/register', RegistrationWizard::class)->name('register');
    Route::get('/invoice/{registrationNumber}', ApplicantInvoicePage::class)->name('invoice');

    Route::get('/locale/{locale}', function (Request $request, string $locale): RedirectResponse {
        if (in_array($locale, ['id', 'en'], true)) {
            $request->session()->put('locale', $locale);

            $user = Auth::user();
            if ($user instanceof User) {
                $user->disableLogging();
                $user->forceFill(['locale' => $locale])->save();
                $user->enableLogging();
            }
        }

        return redirect()->back(fallback: route('pmb.home'));
    })->whereIn('locale', ['id', 'en'])->name('locale');
});

// Centralized Single Sign-On login entry and legacy panel login redirects.
Route::redirect('/login', '/gate/login')->name('login');
Route::redirect('/admin/login', '/gate/login');
Route::redirect('/academic/login', '/gate/login');
Route::redirect('/finance/login', '/gate/login');
Route::redirect('/spmb/login', '/gate/login');
Route::redirect('/bridgefeeder/login', '/gate/login');
Route::redirect('/admission/login', '/gate/login');
Route::redirect('/student/login', '/gate/login');
Route::redirect('/lecturer/login', '/gate/login');

// Redirect legacy /lecturer URLs to the unified SIM Akademik (/academic) panel.
Route::redirect('/lecturer', '/academic');
Route::get('/lecturer/{any}', static fn (string $any): RedirectResponse => redirect('/academic/'.$any))
    ->where('any', '.*');

// Redirect legacy /admission/register to the public PMB registration wizard.
Route::redirect('/admission/register', '/pmb/register');

// Redirect legacy /admission URLs to the renamed SIM SPMB (/spmb) panel.
Route::redirect('/admission', '/spmb');
Route::get('/admission/{any}', static fn (string $any): RedirectResponse => redirect('/spmb/'.$any))
    ->where('any', '.*');

Route::middleware(['auth'])->post('/spmbfront/exit-impersonation', [SpmbImpersonationController::class, 'leave'])
    ->name('spmbfront.impersonation.leave');

Route::middleware(['auth'])->post('/admin/impersonation/leave', [AdminImpersonationController::class, 'leave'])
    ->name('admin.impersonation.leave');

Route::middleware(['auth'])->get('/admin/reports/users/output', [UserReportController::class, 'export'])
    ->name('admin.reports.users.output');

Route::middleware(['auth'])->get('/admin/reports/users/export', [UserReportController::class, 'export'])
    ->name('admin.reports.users.export');

Route::middleware(['auth'])->get('/admin/reports/login-logs/output', [LoginLogReportController::class, 'export'])
    ->name('admin.reports.login-logs.output');

Route::middleware(['auth'])->get('/admin/reports/login-logs/export', [LoginLogReportController::class, 'export'])
    ->name('admin.reports.login-logs.export');

Route::middleware(['auth'])->get('/academic/reports/students/{reportType}', [StudentReportController::class, 'show'])
    ->name('academic.reports.students');

Route::middleware(['auth'])->get('/academic/students/{student}/semesters/{semester}/active-certificate', [ActiveStudentCertificateController::class, 'show'])
    ->name('academic.students.semesters.active-certificate');

Route::middleware(['auth'])->get('/academic/rep-kemajuan-belajar/{student}', [StudentStudyProgressPrintController::class, 'show'])
    ->whereNumber('student')
    ->name('academic.student-progress.print');

Route::middleware(['auth'])->get('/academic/rep-khsmahasiswa/{student}', [StudentAcademicReportController::class, 'printKhs'])
    ->whereNumber('student')
    ->name('academic.student-khs.print');

Route::middleware(['auth'])->get('/academic/rep-khsmhskolektif/{student}', [StudentAcademicReportController::class, 'printCollectiveKhs'])
    ->whereNumber('student')
    ->name('academic.student-khs.collective-print');

Route::middleware(['auth'])->get('/academic/rep-transkripsmt/{student}', [StudentAcademicReportController::class, 'printTempTranscript'])
    ->whereNumber('student')
    ->name('academic.student-transcript.temp-print');

Route::middleware(['auth'])->get('/academic/rep-kwitansi/{payment}', [StudentPaymentReceiptController::class, 'show'])
    ->whereNumber('payment')
    ->name('academic.student-payments.receipt');

Route::middleware(['auth'])->get('/academic/rep-biodatapegawai/{employee}', [EmployeeBiodataPrintController::class, 'show'])
    ->whereNumber('employee')
    ->name('academic.employees.biodata');

Route::middleware(['auth'])->get('/academic/rep-jadwalmengajar/{employee}', [EmployeeSchedulePrintController::class, 'teachingSchedule'])
    ->whereNumber('employee')
    ->name('academic.employees.teaching-schedule.print');

Route::middleware(['auth'])->get('/academic/rep-jadwalajar/{employee}', [EmployeeSchedulePrintController::class, 'lectureSchedule'])
    ->whereNumber('employee')
    ->name('academic.employees.lecture-schedule.print');

// SEVIMA-aligned URL aliases for Portal > Pegawai create, detail, and schedule screens.
Route::middleware(['auth'])->get('/academic/data-pegawai', static fn (): RedirectResponse => redirect('/academic/list-pegawai/create'));
Route::middleware(['auth'])->get('/academic/data-pegawai/detail/{record}', static fn (string $record): RedirectResponse => redirect('/academic/list-pegawai/'.$record))
    ->whereNumber('record');
Route::middleware(['auth'])->get('/academic/list-jadwalajar/{record}', static fn (string $record): RedirectResponse => redirect('/academic/list-pegawai/'.$record.'/jadwal-minggu-ini'))
    ->whereNumber('record');
Route::middleware(['auth'])->get('/academic/list-jadwalmengajar/{record}', static fn (string $record): RedirectResponse => redirect('/academic/list-pegawai/'.$record.'/jadwal-mengajar'))
    ->whereNumber('record');
Route::middleware(['auth'])->get('/academic/list-jadwalajarsmt/{record}', static fn (string $record): RedirectResponse => redirect('/academic/list-pegawai/'.$record.'/jadwal-perkuliahan'))
    ->whereNumber('record');
Route::middleware(['auth'])->get('/academic/list-jadwalujianpeg/{record}', static fn (string $record): RedirectResponse => redirect('/academic/list-pegawai/'.$record.'/ujian-tugas-akhir'))
    ->whereNumber('record');

Route::middleware(['auth'])->get('/academic/letter-templates/{letterTemplate}/preview-pdf', [LetterTemplatePreviewController::class, 'previewPdf'])
    ->name('academic.letter-templates.preview-pdf');

Route::middleware(['auth'])->get('/academic/letter-templates/{letterTemplate}/download', [LetterTemplatePreviewController::class, 'download'])
    ->name('academic.letter-templates.download');

// SEVIMA-aligned URL aliases for Setting > Setting Persuratan detail and create screens.
Route::middleware(['auth'])->get('/academic/data-templatesurat', static fn (): RedirectResponse => redirect('/academic/list-templatesurat/create'));
Route::middleware(['auth'])->get('/academic/data-templatesurat/detail/{record}', static fn (string $record): RedirectResponse => redirect('/academic/list-templatesurat/'.$record))
    ->whereNumber('record');

// SEVIMA-aligned URL aliases for Portal > Pengumuman create and detail screens.
Route::middleware(['auth'])->get('/academic/data-berita', static fn (): RedirectResponse => redirect('/academic/list-berita/create'));
Route::middleware(['auth'])->get('/academic/data-berita/detail/{record}', static fn (string $record): RedirectResponse => redirect('/academic/list-berita/'.$record))
    ->whereNumber('record');

// SEVIMA-aligned URL aliases for Portal > Broadcast create and edit screens.
Route::middleware(['auth'])->get('/academic/data-broadcast', static fn (): RedirectResponse => redirect('/academic/list-broadcast/create'));
Route::middleware(['auth'])->get('/academic/data-broadcast/edit/{record}', static fn (string $record): RedirectResponse => redirect('/academic/list-broadcast/'.$record.'/edit'))
    ->whereNumber('record');

// SEVIMA-aligned URL aliases and printable A4 PDF endpoint for Portal > Pengajuan Surat.
Route::middleware(['auth'])->get('/academic/data-pengajuansurat', static fn (): RedirectResponse => redirect('/academic/list-pengajuansurat/create'));
Route::middleware(['auth'])->get('/academic/data-pengajuansurat/edit/{record}', static fn (string $record): RedirectResponse => redirect('/academic/list-pengajuansurat/'.$record.'/edit'))
    ->whereNumber('record');
Route::middleware(['auth'])->get('/academic/rep-persuratan/{letterRequest}', [LetterRequestPrintController::class, 'show'])
    ->whereNumber('letterRequest')
    ->name('academic.letter-requests.print');

// Authenticated Template RPS.xlsx & Template Rincian RPS.xlsx downloads and printable A4 rep-rps.
Route::middleware('auth')->prefix('academic/list-kelas')->name('academic.classes.')->group(function (): void {
    Route::get('template-jadwal', [LectureClassExcelController::class, 'scheduleTemplate'])->name('schedule-template.download');
    Route::get('template-kelas', [LectureClassExcelController::class, 'classTemplate'])->name('class-template.download');
    Route::get('export-update-kelas', [LectureClassExcelController::class, 'updateClassExport'])->name('update-export.download');
});

Route::middleware(['auth'])->get('/academic/list-kelas/{lectureClass}/template-nilai', [LectureClassExcelController::class, 'gradeTemplate'])
    ->whereNumber('lectureClass')
    ->name('academic.class-grades.template.download');

Route::middleware(['auth'])->get('/academic/rep-monitoring-perkuliahan', [MonitoringPerkuliahanPrintController::class, 'show'])
    ->name('academic.monitoring.lectures.print');

// Authenticated SIM Akademik Monitoring > Perkuliahan A4 print views (portrait summary & landscape report A1-A4).
Route::middleware(['auth'])->get('/academic/monitoring-perkuliahan/cetak-ringkasan', [LectureMonitoringController::class, 'printSummary'])
    ->name('academic.monitoring.lecture.print-summary');
Route::middleware(['auth'])->get('/academic/monitoring-perkuliahancetak', [LectureMonitoringController::class, 'printReport'])
    ->name('academic.monitoring.lecture.print-report');

// Authenticated SIM Akademik Monitoring > Siklus Akademik A4 print views (portrait summary & landscape report).
Route::middleware(['auth'])->get('/academic/monitoring-siklusakademik/cetak-ringkasan', [AcademicCycleMonitoringController::class, 'printSummary'])
    ->name('academic.monitoring.cycle.print-summary');
Route::middleware(['auth'])->get('/academic/monitoring-siklusakademikcetak', [AcademicCycleMonitoringController::class, 'printReport'])
    ->name('academic.monitoring.cycle.print-report');

// Authenticated SIM Akademik Monitoring > Kurikulum OBE A4 print views (portrait summary & landscape 15-section report).
Route::middleware(['auth'])->get('/academic/monitoring-kurikulum/cetak-ringkasan', [CurriculumObeMonitoringController::class, 'printSummary'])
    ->name('academic.monitoring.curriculum.print-summary');
Route::middleware(['auth'])->get('/academic/monitoring-kurikulumcetak', [CurriculumObeMonitoringController::class, 'printReport'])
    ->name('academic.monitoring.curriculum.print-report');

// Authenticated SIM Akademik Monitoring > Persiapan KRS A4 print views (portrait summary & landscape report).
Route::middleware(['auth'])->get('/academic/monitoring-krs/cetak-ringkasan', [KrsPreparationMonitoringController::class, 'printSummary'])
    ->name('academic.monitoring.krs.print-summary');
Route::middleware(['auth'])->get('/academic/monitoring-krscetak', [KrsPreparationMonitoringController::class, 'printReport'])
    ->name('academic.monitoring.krs.print-report');

// Authenticated SIM Akademik Proyeksi Kelas A4 print views (portrait summary & landscape report).
Route::middleware(['auth'])->get('/academic/proyeksikelas/cetak-ringkasan', [ClassProjectionController::class, 'printSummary'])
    ->name('academic.monitoring.class-projection.print-summary');
Route::middleware(['auth'])->get('/academic/proyeksikelascetak', [ClassProjectionController::class, 'printReport'])
    ->name('academic.monitoring.class-projection.print-report');

// Authenticated SIM Akademik Pembimbing Akademik 3-sheet Excel template download.
Route::middleware(['auth'])->get('/academic/list-mhspa/template-import', [AcademicAdvisorReportController::class, 'templateDownload'])
    ->name('academic.advisors.template.download');

// Authenticated SIM Akademik Laporan class, grade, administrasi & dosen output endpoints (HTML, PDF, Excel).
Route::middleware(['auth'])->prefix('academic')->name('academic.reports.')->group(function (): void {
    Route::get('rep-laporan-manual', [AcademicReportController::class, 'manualReport'])->name('manual');
    Route::get('rep-matakuliah', [AcademicReportController::class, 'courseList'])->name('course-list');
    Route::get('rep-jadwalkuliah', [AcademicReportController::class, 'semesterSchedule'])->name('semester-schedule');
    Route::get('rep-prosentaseabs', [AcademicReportController::class, 'attendancePercentage'])->name('attendance-percentage');
    Route::get('rep-isiabsensi', [AcademicReportController::class, 'attendanceFill'])->name('attendance-fill');
    Route::get('rep-perkuliahan', [AcademicReportController::class, 'lectureExecution'])->name('lecture-execution');
    Route::get('rep-mkmengulang', [AcademicReportController::class, 'repeatingCourses'])->name('repeating-courses');
    Route::get('rep-mhsmkmengulang', [AcademicReportController::class, 'repeatingCourseStudents'])->name('repeating-course-students');
    Route::get('rep-angket', [AcademicReportController::class, 'questionnaire'])->name('questionnaire');
    Route::get('rep-absensiujian', [AcademicReportController::class, 'examMinutes'])->name('exam-minutes');
    Route::get('rep-kartuujian', [AcademicReportController::class, 'examCard'])->name('exam-card');
    Route::get('rep-kurikulumprodi', [AcademicReportController::class, 'curriculumProgram'])->name('curriculum-program');
    Route::get('rep-silabus', [AcademicReportController::class, 'courseSyllabus'])->name('course-syllabus');
    Route::get('rep-distribusikrsmhs', [AcademicReportController::class, 'krsDistribution'])->name('krs-distribution');
    Route::get('rep-cekalujian', [AcademicReportController::class, 'examBlockedStudents'])->name('exam-blocked');
    Route::get('rep-rekapedommhs', [AcademicReportController::class, 'edomRecap'])->name('edom-recap');
    Route::get('rep-jadwalajar', [AcademicReportController::class, 'lecturerSemesterSchedule'])->name('lecturer-semester-schedule');
    Route::get('rep-daftardosen', [AcademicReportController::class, 'lecturerList'])->name('lecturer-list');
    Route::get('rep-rasiodosenins', [AcademicReportController::class, 'lecturerRatio'])->name('lecturer-ratio');
    Route::get('rep-rekapabsendosen', [AcademicReportController::class, 'lecturerAttendanceRecap'])->name('lecturer-attendance-recap');
    Route::get('rep-jadwalmengajar', [AcademicReportController::class, 'lecturerTeachingSk'])->name('lecturer-teaching-sk');
    Route::get('rep-rekapmengajar', [AcademicReportController::class, 'lecturerScheduleRecap'])->name('lecturer-schedule-recap');
    Route::get('rep-jurnalperwalian', [AcademicReportController::class, 'advisingJournal'])->name('advising-journal');
    Route::get('rep-honordosen', [AcademicReportController::class, 'lecturerHonorarium'])->name('lecturer-honorarium');
    Route::get('rep-kelengkapanbiodosen', [AcademicReportController::class, 'lecturerBiodataCompleteness'])->name('lecturer-biodata-completeness');
    Route::get('rep-isiabsensidosen', [AcademicReportController::class, 'lecturerAttendanceFill'])->name('lecturer-attendance-fill');
    Route::get('rep-rekapedomdosen', [AcademicReportController::class, 'lecturerEdom'])->name('lecturer-edom');
    Route::get('rep-bebansksajar', [AcademicReportController::class, 'lecturerTeachingSksRecap'])->name('lecturer-teaching-sks-recap');
    Route::get('rep-absensi', [AcademicReportController::class, 'attendance'])->name('attendance-sheet');
    Route::get('rep-khsmahasiswa', [AcademicReportController::class, 'khs'])->name('khs');
    Route::get('rep-krsmahasiswa', [AcademicReportController::class, 'krs'])->name('krs');
    Route::get('rep-daftarmhs', [AcademicReportController::class, 'studentList'])->name('student-list');
    Route::get('rep-terancamdo', [AcademicReportController::class, 'dropoutRisk'])->name('dropout-risk');
    Route::get('rep-cekalmhs', [AcademicReportController::class, 'studentBlocks'])->name('student-blocks');
    Route::get('rep-transkripsmt', [AcademicReportController::class, 'temporaryTranscript'])->name('temporary-transcript');
    Route::get('rep-krsmhs', [AcademicReportController::class, 'krsStatus'])->name('krs-status');
    Route::get('rep-ktm', [AcademicReportController::class, 'studentCard'])->name('student-card');
    Route::get('rep-rekapabsenmhs', [AcademicReportController::class, 'attendanceRecap'])->name('attendance-recap');
    Route::get('rep-khsmhskolektif', [AcademicReportController::class, 'collectiveKhs'])->name('collective-khs');
    Route::get('rep-absensimhs', [AcademicReportController::class, 'attendanceMonitoring'])->name('attendance-monitoring');
    Route::get('rep-masastudi', [AcademicReportController::class, 'studyDuration'])->name('study-duration');
    Route::get('rep-nilaikonversi', [AcademicReportController::class, 'gradeConversion'])->name('grade-conversion');
    Route::get('rep-kurikulummhs', [AcademicReportController::class, 'studentCurriculum'])->name('student-curriculum');
    Route::get('rep-surataktif', [AcademicReportController::class, 'studentCertificate'])->name('student-certificate');
    Route::get('rep-ipk', [AcademicReportController::class, 'studentGpa'])->name('student-gpa');
    Route::get('rep-rekapipk', [AcademicReportController::class, 'gpaRecap'])->name('gpa-recap');
    Route::get('rep-distribusinilai', [AcademicReportController::class, 'gradeDistribution'])->name('grade-distribution');
    Route::get('rep-nilaikkn', [AcademicReportController::class, 'kknGrades'])->name('kkn-grades');
    Route::get('rep-nilaikuliah', [AcademicReportController::class, 'lectureGrades'])->name('lecture-grades');
    Route::get('rep-nilaimhs', [AcademicReportController::class, 'studentGradeList'])->name('student-grade-list');
    Route::get('rep-ipktertinggi', [AcademicReportController::class, 'gpaRanking'])->name('gpa-ranking');
    Route::get('rep-nilaimk', [AcademicReportController::class, 'coursePeriodGrades'])->name('course-period-grades');
    Route::get('rep-kuncinilai', [AcademicReportController::class, 'gradeLock'])->name('grade-lock');
    Route::get('rep-rekapangket', [AcademicReportController::class, 'questionnaireRecap'])->name('questionnaire-recap');
    Route::get('rep-rekapkrs', [AcademicReportController::class, 'krsRecap'])->name('krs-recap');
    Route::get('rep-statussemester', [AcademicReportController::class, 'studentSemesterStatus'])->name('student-semester-status');
    Route::get('rep-statusmhs5thn', [AcademicReportController::class, 'studentCountByStatus'])->name('student-count-by-status');
    Route::get('rep-statusmhs', [AcademicReportController::class, 'studentStatusRecap'])->name('student-status-recap');
    Route::get('rep-kalender', [AcademicReportController::class, 'academicCalendar'])->name('academic-calendar');
    Route::get('rep-kapasitaskelas', [AcademicReportController::class, 'classCapacity'])->name('class-capacity');
    Route::get('rep-monitoringkelas', [AcademicReportController::class, 'classMonitoring'])->name('class-monitoring');
    Route::get('rep-daftarpeg', [AcademicReportController::class, 'employeeList'])->name('employee-list');
    Route::get('rep-jadwalmingguanprodi', [AcademicReportController::class, 'weeklyProgramSchedule'])->name('weekly-program-schedule');
    Route::get('rep-rekapmhsprodi', [AcademicReportController::class, 'studentRecapByProgram'])->name('student-recap-by-program');
    Route::get('rep-rekapangketperpertanyaan', [AcademicReportController::class, 'questionnairePerQuestion'])->name('questionnaire-per-question');
    Route::get('rep-rekapbiodata', [AcademicReportController::class, 'studentBiodataRecap'])->name('student-biodata-recap');
    Route::get('rep-kuesionerlayanan', [AcademicReportController::class, 'serviceQuestionnaireRecap'])->name('service-questionnaire-recap');
    Route::get('rep-mhspa', [AcademicAdvisorReportController::class, 'advisorList'])->name('advisor-list');
    Route::get('rep-dpa', [AcademicReportController::class, 'supervisorStudents'])->name('advisor-students');
    Route::get('rep-distribusidosenwali', [AcademicReportController::class, 'advisorDistribution'])->name('advisor-distribution');
    Route::get('rep-daftarmhstransfer', [AcademicReportController::class, 'transferStudents'])->name('transfer-students');
    Route::get('rep-beritaacaraajuta', [AcademicReportController::class, 'proposalDefenseMinutes'])->name('proposal-defense-minutes');
    Route::get('rep-proposalskripsi', [AcademicReportController::class, 'thesisProposals'])->name('thesis-proposals');
    Route::get('rep-skripsi', [FinalThesisReportController::class, 'finalThesisList'])->name('final-thesis-list');
    Route::get('rep-bimbinganta', [AcademicReportController::class, 'thesisGuidance'])->name('thesis-guidance');
    Route::get('rep-jadwalujita', [AcademicReportController::class, 'thesisExamSchedule'])->name('thesis-exam-schedule');
    Route::get('rep-mhsskripsi', [AcademicReportController::class, 'thesisStudentRecap'])->name('thesis-student-recap');
    Route::get('rep-beritaacarata', [AcademicReportController::class, 'thesisDefenseMinutes'])->name('thesis-defense-minutes');
    Route::get('rep-nilaiujiskripsi', [AcademicReportController::class, 'thesisExamScores'])->name('thesis-exam-scores');
    Route::get('rep-totalmhsskripsi', [AcademicReportController::class, 'thesisStudentCount'])->name('thesis-student-count');
    Route::get('rep-daftarwisuda', [AcademicReportController::class, 'graduationYudisiumList'])->name('graduation-yudisium-list');
    Route::get('rep-yudisium', [AcademicReportController::class, 'yudisiumParticipants'])->name('yudisium-participants');
    Route::get('rep-rekappembimbingta', [AcademicReportController::class, 'thesisAdvisorRecap'])->name('thesis-advisor-recap');
    Route::get('rep-bukuwisuda', [AcademicReportController::class, 'graduationBook'])->name('graduation-book');
    Route::get('rep-distgsakhir', [AcademicReportController::class, 'thesisLecturerDistribution'])->name('thesis-lecturer-distribution');
    Route::get('rep-nilaiproposalta', [AcademicReportController::class, 'proposalExamScores'])->name('proposal-exam-scores');
    Route::get('rep-skpembimbingta', [AcademicReportController::class, 'thesisAdvisorSk'])->name('thesis-advisor-sk');
    Route::get('rep-skpengujita', [AcademicReportController::class, 'thesisExaminerSk'])->name('thesis-examiner-sk');
    Route::get('rep-monitoringsyaratta', [AcademicReportController::class, 'thesisRequirementMonitoring'])->name('thesis-requirement-monitoring');
    Route::get('rep-monitoringproposalta', [AcademicReportController::class, 'proposalRequirementMonitoring'])->name('proposal-requirement-monitoring');
    Route::get('rep-transkrip', [AcademicReportController::class, 'transcript'])->name('student-transcript');
    Route::get('rep-ijazah', [AcademicReportController::class, 'diploma'])->name('student-diploma');
    Route::get('rep-kegiatanpendukung', [SupportingActivityController::class, 'report'])->name('supporting-activities');
});

// Authenticated 4-sheet Excel template download for Perkuliahan > Kegiatan Pendukung.
Route::middleware(['auth'])->get('/academic/kegiatan-pendukung/template-import', [SupportingActivityController::class, 'templateImport'])
    ->name('academic.supporting-activities.template-import');

// Authenticated 3-sheet Excel template download for Perkuliahan > Semester Pendek > Buka Mata Kuliah dan Kelas.
Route::middleware(['auth'])->get('/academic/semester-pendek/template-import', [ShortSemesterCourseController::class, 'templateImport'])
    ->name('academic.short-semester.template-import');

// Authenticated 7-sheet Excel template download for Kemahasiswaan > Aktivitas > Aktivitas dan Prestasi.
Route::middleware(['auth'])->get('/academic/kemahasiswaan/template-aktivitas-prestasi', [StudentActivityController::class, 'templateImport'])
    ->name('academic.student-activities.template-import');

// Authenticated Bilingual A4 Printable SKPI Report for Kemahasiswaan > SKPI > SKPI Mahasiswa.
Route::middleware(['auth'])->get('/academic/rep-skpi/{student}', [SkpiReportController::class, 'show'])
    ->whereNumber('student')
    ->name('academic.kemahasiswaan.skpi.print');

// Authenticated Kemahasiswaan > Laporan printable & Excel export endpoints.
Route::middleware(['auth'])->prefix('academic')->name('academic.kemahasiswaan.reports.')->group(function (): void {
    Route::get('rep-prestasimhs', [KemahasiswaanReportController::class, 'achievementRecap'])->name('achievement-recap');
    Route::get('rep-skpi-mahasiswa', [KemahasiswaanReportController::class, 'skpi'])->name('skpi');
    Route::get('rep-skkm', [KemahasiswaanReportController::class, 'skkm'])->name('skkm');
});

// Authenticated Kampus Berdampak 6-sheet Excel template & printable/exportable report endpoints.
Route::middleware(['auth'])->get('/academic/kampus-berdampak/template-mahasiswa', [KampusBerdampakController::class, 'studentImportTemplate'])
    ->name('academic.kampus-berdampak.students.template-import');

Route::middleware(['auth'])->prefix('academic')->name('academic.kampus-berdampak.reports.')->group(function (): void {
    Route::get('rep-nilaimhskm', [KampusBerdampakController::class, 'gradesByStudent'])->name('grades-by-student');
    Route::get('rep-nilaikelaskm', [KampusBerdampakController::class, 'gradesByClass'])->name('grades-by-class');
    Route::get('rep-krsmahasiswakm', [KampusBerdampakController::class, 'studentKrs'])->name('student-krs');
});

// Authenticated printable A4 consultation recap for Proposal Tugas Akhir > Rekap Percakapan Bimbingan.
Route::middleware(['auth'])->get('/academic/rep-bimbingan-proposal/{thesisProposal}', [ThesisProposalConsultationPrintController::class, 'show'])
    ->whereNumber('thesisProposal')
    ->name('academic.thesis-proposals.consultations.print');

// Authenticated printable A4 consultation recap for Data Tugas Akhir > Bimbingan > Cetak > Semua Bimbingan.
Route::middleware(['auth'])->get('/academic/rep-bimbingan-ta/{finalThesis}', [FinalThesisSupervisionPrintController::class, 'show'])
    ->whereNumber('finalThesis')
    ->name('academic.final-theses.supervisions.print');

// Authenticated printable A4 LAPORAN NILAI TUGAS AKHIR for Data Tugas Akhir > Nilai Akhir > Aksi > Cetak.
Route::middleware(['auth'])->get('/academic/rep-nilaita/{finalThesis}', [FinalThesisFinalGradePrintController::class, 'show'])
    ->whereNumber('finalThesis')
    ->name('academic.final-theses.final-grades.print');

// Authenticated printable A4 MAHASISWA ELIGIBLE YUDISIUM for Perkuliahan > Data Yudisium > Eligible / Pengajuan Yudisium.
Route::middleware(['auth'])->get('/academic/rep-eligibleyudisium', [YudisiumReportController::class, 'eligible'])
    ->name('academic.yudisium.eligible.print');

// Authenticated printable A4 DAFTAR PESERTA WISUDA for Perkuliahan > Data Wisuda > Peserta Wisuda.
Route::middleware(['auth'])->get('/academic/rep-pesertawisuda', [GraduationParticipantPrintController::class, 'show'])
    ->name('academic.graduation.participants.print');

// Authenticated Excel template & graduate photo ZIP routes for Perkuliahan > Data Yudisium > Daftar Yudisium.
Route::middleware(['auth'])->prefix('academic/yudisium')->name('academic.yudisium.')->group(function (): void {
    Route::get('template-pisn', [YudisiumParticipantController::class, 'templatePisn'])->name('template-pisn');
    Route::get('template-yudisium', [YudisiumParticipantController::class, 'templateYudisium'])->name('template-yudisium');
    Route::get('download-photos', [YudisiumParticipantController::class, 'downloadPhotos'])->name('download-photos');
});

// Authenticated printable reports for Perkuliahan > Administrasi > Evaluasi Mahasiswa.
Route::middleware(['auth'])->prefix('academic')->name('academic.evaluations.')->group(function (): void {
    Route::get('list-evaluasimhscetak', [StudentEvaluationReportController::class, 'report'])->name('report.print');
    Route::get('list-evaluasimhs-ringkasan-cetak', [StudentEvaluationReportController::class, 'summary'])->name('summary.print');
});

// Authenticated printable A4 attendance reports for Kelas Kuliah > Presensi Kelas.
Route::middleware(['auth'])->prefix('academic')->name('academic.class-attendance.')->group(function (): void {
    Route::get('rep-isiabsensidosen/{lectureClass}', [LectureClassAttendanceReportController::class, 'lecturerSheet'])
        ->whereNumber('lectureClass')
        ->name('lecturer-sheet');
    Route::get('rep-rekapabsendosen/{lectureClass}', [LectureClassAttendanceReportController::class, 'lecturerRecap'])
        ->whereNumber('lectureClass')
        ->name('lecturer-recap');
    Route::get('rep-isiabsensi/{lectureClass}', [LectureClassAttendanceReportController::class, 'studentSheet'])
        ->whereNumber('lectureClass')
        ->name('student-sheet');
    Route::get('rep-prosentaseabs/{lectureClass}', [LectureClassAttendanceReportController::class, 'studentPercentage'])
        ->whereNumber('lectureClass')
        ->name('student-percentage');
});

Route::middleware(['auth'])->get('/academic/courses/rps-template', CourseRpsTemplateController::class)
    ->name('academic.courses.rps-template');
Route::middleware(['auth'])->get('/academic/courses/learning-plans-template', CourseLearningPlanTemplateController::class)
    ->name('academic.courses.learning-plans.template');
Route::middleware(['auth'])->get('/academic/rep-rps/{lectureClass}', [LectureClassRpsPrintController::class, 'show'])
    ->whereNumber('lectureClass')
    ->name('academic.class-rps.print');
Route::middleware(['auth'])->get('/academic/lecturer/sections/{section}/reports/{report}', \App\Http\Controllers\Academic\LecturerClassReportController::class)
    ->whereNumber('section')->whereIn('report', ['attendance', 'grades', 'blocked', 'students', 'meetings'])
    ->name('academic.lecturer.report');
Route::middleware(['auth'])->get('/academic/lecturer/sections/{section}/rps', [CourseRpsPrintController::class, 'forLecturer'])
    ->whereNumber('section')
    ->name('academic.lecturer.rps.print');
Route::middleware(['auth'])->get('/academic/rep-rps/course/{course}', [CourseRpsPrintController::class, 'show'])
    ->whereNumber('course')
    ->name('academic.courses.rps.print');
Route::middleware(['auth'])->get('/academic/rep-silabus/{curriculum}', [StudyProgramCurriculumPrintController::class, 'printRps'])
    ->whereNumber('curriculum')
    ->name('academic.curricula.rps.print');
Route::middleware(['auth'])->get('/academic/rep-kurikulumprodi/{curriculum}', [StudyProgramCurriculumPrintController::class, 'printCurriculumList'])
    ->whereNumber('curriculum')
    ->name('academic.curricula.report.print');

// Authenticated Manajemen Capaian (OBE) A4 report and PL/CPL Excel template/export routes.
Route::middleware(['auth'])->get('/academic/rep-printoutobe', [OutcomeReportPrintController::class, 'show'])
    ->name('academic.outcomes.report.print');
Route::middleware(['auth'])->get('/academic/outcomes/{curriculum}/pl-template', [GraduateProfileExcelController::class, 'downloadTemplate'])
    ->whereNumber('curriculum')
    ->name('academic.outcomes.pl.template');
Route::middleware(['auth'])->get('/academic/outcomes/{curriculum}/pl-export', [GraduateProfileExcelController::class, 'downloadExistingData'])
    ->whereNumber('curriculum')
    ->name('academic.outcomes.pl.export');
Route::middleware(['auth'])->get('/academic/outcomes/{curriculum}/cpl-template', [CurriculumCplExcelController::class, 'downloadTemplate'])
    ->whereNumber('curriculum')
    ->name('academic.outcomes.cpl.template');
Route::middleware(['auth'])->get('/academic/outcomes/{curriculum}/cpl-export', [CurriculumCplExcelController::class, 'downloadExistingData'])
    ->whereNumber('curriculum')
    ->name('academic.outcomes.cpl.export');

Route::middleware(['auth'])->prefix('documents')->name('documents.')->group(function (): void {
    Route::get('/study-plan/{studyPlan}/pdf', [AcademicDocumentPdfController::class, 'studyPlan'])
        ->name('krs.pdf');
    Route::get('/grade-report/{student}/{period}/pdf', [AcademicDocumentPdfController::class, 'gradeReport'])
        ->name('khs.pdf');
    Route::get('/transcript/{student}/pdf', [AcademicDocumentPdfController::class, 'transcript'])
        ->name('transcript.pdf');
    Route::get('/exam-card/{student}/{period}/pdf', [AcademicDocumentPdfController::class, 'examCard'])
        ->name('exam-card.pdf');
});

Route::middleware(['auth'])->get('/academic/lecturer/agenda.ics', \App\Http\Controllers\Academic\LecturerAgendaExportController::class)
    ->name('academic.lecturer.agenda.export');
