<?php

use App\Models\Acl;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\SyllabusController;
use Illuminate\Contracts\Routing\Registrar as RouteContract;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
//students
Route::apiResource('students', 'StudentController');
Route::post('students/export', 'StudentController@exportStudents'); // New route for export
Route::post('students/promote', 'StudentController@promote'); // Promote students to a new session
Route::get('students/{id}/subject-wise-scores', 'StudentController@getSubjectWiseScores');
Route::get('students/{id}/progress-report', 'StudentReportController@generateReport');
//classes
Route::apiResource('classes', 'ClassesController');
Route::post('classes/bulk-update-priority', 'ClassesController@bulkUpdatePriority');
Route::post('classes/{class}/toggle-status', 'ClassesController@toggleStatus');
// Academic Sessions
Route::get('academic-sessions/active', 'AcademicSessionController@active');
Route::post('academic-sessions/{id}/set-active', 'AcademicSessionController@setActive');
Route::apiResource('academic-sessions', 'AcademicSessionController');
//teachers
//teachers
Route::apiResource('teachers', 'TeacherController');
Route::post('/teacher/all-teaches-pay', 'TeacherController@calculateAllTeachersPay');
Route::post('/teacher/find_save_salary', 'TeacherController@find_already_saved_salary');
Route::post('save_salary', 'TeacherController@save_salary');
Route::get('/teacher/{id}/calculate-pay','TeacherController@calculateTeacherPay');
Route::post('teachers/{id}/create-account', 'TeacherController@createAccount');
//parents
Route::apiResource('parents', 'ParentController');
Route::post('parents/bulk-create-accounts', 'ParentController@bulkCreateAccounts');
Route::post('parents/{id}/create-account', 'ParentController@createAccount');
//chapters
Route::apiResource('chapters', 'ChapterController');
Route::apiResource('questions', 'QuestionController');
//periods
Route::apiResource('periods', 'PeriodController');
//timetable
Route::apiResource('timetable', 'TimetableController');
// New improved timetable routes
Route::get('timetable-slots', 'TimetableController@indexSlots');
Route::post('timetable-slots', 'TimetableController@storeSlot');
Route::put('timetable-slots/{id}', 'TimetableController@updateSlot');
Route::delete('timetable-slots/{id}', 'TimetableController@destroySlot');
Route::get('timetable/class-section/{classId}/{sectionId?}', 'TimetableController@getTimetableForClassSection');
Route::get('timetable/available/teachers', 'TimetableController@getAvailableTeachers');
Route::get('timetable/available/subjects', 'TimetableController@getAvailableSubjects');
Route::get('timetable/full', 'TimetableController@getFullTimetable');
// Timetable slots management
//fee
Route::apiResource('feetypes', 'FeeTypeController');
Route::apiResource('fee', 'FeeController');
Route::apiResource('pendingfee', 'PendingFeeController');

// Fee Voucher Routes
Route::prefix('fee/voucher')->group(function () {
    Route::get('students', 'FeeVoucherController@getStudents');
    Route::post('generate', 'FeeVoucherController@generateVouchers');
    Route::post('check-existing', 'FeeVoucherController@checkExistingVouchers');
    Route::get('list', 'FeeVoucherController@getVouchers');
    Route::get('statistics', 'FeeVoucherController@getStatistics');
    Route::get('outstanding', 'FeeVoucherController@getOutstandingVouchers');
    Route::get('settings', 'FeeVoucherController@getSettings');
    Route::post('settings', 'FeeVoucherController@saveSettings');
    Route::post('print', 'FeeVoucherController@printVouchers');
    Route::post('remind', 'FeeVoucherController@sendReminders');
    Route::get('reports', 'FeeVoucherController@reports');
    Route::get('{id}', 'FeeVoucherController@getVoucherDetails');
    Route::put('{id}/status', 'FeeVoucherController@updateStatus');
    Route::delete('{id}', 'FeeVoucherController@deleteVoucher');
    Route::post('{id}/reprint', 'FeeVoucherController@reprintVoucher');
});
Route::apiResource('pendingfee', 'PendingFeeController');

//Route::apiResource('settings', 'SettingController');
// Login page: only the school's name and logo, readable before login.
Route::get('settings/public', 'SettingsController@publicSettings');
// Full settings (may hold SMS / API keys): logged-in users only.
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('settings', 'SettingsController');
});
Route::delete('smsqueue/delete-all', 'SmsQueueController@deleteAll');
Route::apiResource('smsqueue', 'SmsQueueController');
Route::get('sendsms', 'SmsQueueController@sendsms');
Route::get('default/message/channel', 'SettingsController@defaultMessageChannel');
Route::get('send/whatsapp', 'SmsQueueController@sendWhatsapp');
Route::post('update/whatsapp/status', 'SmsQueueController@changeWhatsAppStatus');
Route::post('change_status', 'SmsQueueController@change_status');
Route::post('smsqueue/bulk-test-sms', 'SmsQueueController@storeBulkTestSMS');
Route::apiResource('dashboard', 'DashboardController');
//student attendance
Route::get('attendance/annual-top3', 'StudentAttendanceController@annual_attendance_top3');
Route::apiResource('has_student_attendance', 'StudentAttendanceController@has_student_attendance');
Route::apiResource('attendance', 'StudentAttendanceController');
Route::post('student_attendance_marked', 'StudentAttendanceController@student_attendance_marked');
Route::post('student_monthly_attendance_report', 'StudentAttendanceController@student_monthly_attendance_report');
Route::post('student_monthly_attendance_report', 'StudentAttendanceController@student_monthly_attendance_report');
Route::post('student_daily_classwise_attendance_report', 'StudentAttendanceController@student_daily_classwise_attendance_report');
Route::get('attendance_student_monthly', 'StudentAttendanceController@attendance_student_monthly');
Route::get('student_att_report', 'StudentAttendanceController@student_att_report');
Route::get('absent_student_each_class', 'StudentAttendanceController@absent_student_each_class');
Route::get('student_attendance_total/{id}', 'StudentAttendanceController@student_attendance_total');
Route::post('absent_comment', 'StudentAttendanceController@absent_comment');
Route::get('get_att_comments/{id}', 'StudentAttendanceController@get_att_comment');
Route::post('getdailyclasswise', 'StudentAttendanceController@dailyclasswise');
Route::post('attendance/summary', 'StudentAttendanceController@get_attendance_summry');
Route::get('/student/{id}/online', 'StudentController@online_attendance');
// Student attendance graph endpoint
Route::get('student/attendance/daily-graph', 'StudentAttendanceController@getDailyAttendanceGraph');
//teacher attendance
Route::apiResource('teacher_attendance', 'TeacherAttendanceController');
Route::post('check_salary_generated', 'TeacherAttendanceController@check_salary_generated');
Route::post('pay_salary', 'TeacherAttendanceController@pay_salary');
Route::post('generate_pay', 'TeacherAttendanceController@generate_pay');
Route::post('teachers_monthly_att_report', 'TeacherAttendanceController@teachers_monthly_att_report');
Route::apiResource('holidays', 'HolidayController');
Route::get('/teacher/{id}/test-classwise', 'TeacherController@get_tests');
Route::get('/teacher/{id}/online', 'TeacherController@online_attendance');
//Tests
Route::get('tests/low-performance-students', 'Api\LowPerformanceStudentController@index');
Route::apiResource('tests', 'TestController');
Route::apiResource('tests-result', 'TestResultController');
Route::put('tests/{test_id}/results', 'TestController@updateTestResults');
//exam
//Route::apiResource('exam_result', 'ExamController');pe
//subjects
Route::apiResource('subjects', 'SubjectController');
Route::apiResource('subject_class', 'SubjectToClassController');
//Route::get('subject_class', 'SubjectToClassController@getSubjectsByClass');

//exams
Route::apiResource('examtest_result', 'ExamTestController');
Route::apiResource('exams', 'ExamController');
Route::get('exams/{id}/subjects', 'ExamController@getExamSubjects');
Route::get('/exams/{id}/subjects/marks', 'ExamController@getExamById');
Route::post('/exams/marks', 'ExamController@addExamMarks');
Route::get('exams/{id}/reports', 'ExamController@getExamReports');
Route::get('exams/{id}/award-list', 'ExamController@getAwardList');
Route::get('exams/{id}/datesheet', 'ExamController@getDateSheet');

//test
Route::apiResource('examstest', 'ExamTestController');
Route::get('examstest/{examstest}/test_results', 'ExamTestController@test_results');
Route::post('edit_class', 'StudentController@edit_class');
Route::apiResource('transaction', 'TransactionsController');
Route::apiResource('balances', 'BalanceController');
Route::apiResource('teacher-observations', 'TeacherObservationController');
Route::get('teacher-observations/progress/{teacherId}', 'TeacherObservationController@getTeacherProgress');
Route::apiResource('sections', 'App\Http\Controllers\SectionController');
Route::post('sections/{section}/toggle-status', 'App\Http\Controllers\SectionController@toggleStatus');
Route::namespace('Api')->group(function() {
    Route::post('auth/login', 'AuthController@login');
    Route::apiResource('getusers', 'UserController');
    Route::group(['middleware' => 'auth:sanctum'], function () {
        Route::post('auth/logout', 'AuthController@logout');

        Route::get('/user', 'AuthController@user');
        // Api resource routes
        Route::apiResource('roles', 'RoleController')->middleware('permission:' . Acl::PERMISSION_PERMISSION_MANAGE);
        Route::apiResource('users', 'UserController')->middleware('permission:' . Acl::PERMISSION_USER_MANAGE);
        Route::apiResource('permissions', 'PermissionController')->middleware('permission:' . Acl::PERMISSION_PERMISSION_MANAGE);

        // AI Data Agent — natural-language queries over students / attendance / fees.
        // NOTE: permission gate temporarily removed so the feature can be tested.
        // Re-add ->middleware('permission:' . Acl::PERMISSION_AI_AGENT_USE) once the
        // 'use ai agent' permission exists with guard_name='api' and is assigned to a role.
        Route::post('ai-agent/query', 'AiAgentController@query');

        // Custom routes
        Route::group(['prefix' => 'users'], function (RouteContract $api) {
            $api->get('{user}/permissions', 'UserController@permissions')->middleware('permission:' . Acl::PERMISSION_PERMISSION_MANAGE);
            $api->put('{user}/permissions', 'UserController@updatePermissions')->middleware('permission:' .Acl::PERMISSION_PERMISSION_MANAGE);
            $api->get('{user}/logs', 'LogController@index');
        });

        Route::get('roles/{role}/permissions', 'RoleController@permissions')->middleware('permission:' . Acl::PERMISSION_PERMISSION_MANAGE);
        Route::get('requests', 'RequestController@index');

        // Student Observation Routes
        Route::get('student-observations', 'StudentObservationController@index');
        Route::get('student-observations/{id}', 'StudentObservationController@show');
        Route::post('student-observations', 'StudentObservationController@store');
        Route::put('student-observations/{id}', 'StudentObservationController@update');
        Route::delete('student-observations/{id}', 'StudentObservationController@destroy');
        Route::get('students/{studentId}/observations', 'StudentObservationController@getStudentObservations');
    });
});

Route::prefix('syllabus')->group(function () {
    Route::get('subjects/{classId}', [SyllabusController::class, 'getSubjectsByClass']);

    Route::get('chapters', [SyllabusController::class, 'getChapters']);
    Route::post('chapters', [SyllabusController::class, 'storeChapter']);
    Route::put('chapters/{id}', [SyllabusController::class, 'updateChapter']);
    Route::delete('chapters/{id}', [SyllabusController::class, 'destroyChapter']);

    Route::post('topics', [SyllabusController::class, 'storeTopic']);
    Route::put('topics/{id}', [SyllabusController::class, 'updateTopic']);
    Route::delete('topics/{id}', [SyllabusController::class, 'destroyTopic']);
    Route::put('topics/{id}/toggle', [SyllabusController::class, 'toggleTopic']);

    Route::get('report', [SyllabusController::class, 'report']);
});

Route::get('/orders', function () {
    $rowsNumber = 8;
    $data = [];
    for ($rowIndex = 0; $rowIndex < $rowsNumber; $rowIndex++) {
        $row = [
            'order_no' => 'LARAVUE' . mt_rand(1000000, 9999999),
            'price' => mt_rand(10000, 999999),
            'status' => randomInArray(['success', 'pending']),
        ];

        $data[] = $row;
    }

    return responseSuccess(['items' => $data]);
});

// Complaints routes
Route::prefix('complaints')->group(function () {
    Route::get('/', [App\Http\Controllers\ComplaintController::class, 'index']);
    Route::post('/', [App\Http\Controllers\ComplaintController::class, 'store']);
    Route::get('/students', [App\Http\Controllers\ComplaintController::class, 'getStudents']);
    Route::get('/teachers', [App\Http\Controllers\ComplaintController::class, 'getTeachers']);
    Route::get('/{complaint}', [App\Http\Controllers\ComplaintController::class, 'show']);
    Route::put('/{complaint}', [App\Http\Controllers\ComplaintController::class, 'update']);
    Route::patch('/{complaint}/status', [App\Http\Controllers\ComplaintController::class, 'updateStatus']);
    Route::delete('/{complaint}', [App\Http\Controllers\ComplaintController::class, 'destroy']);
});

// School Diary Routes
Route::prefix('diary')->middleware('auth:sanctum')->group(function () {
    Route::get('/',              'SchoolDiaryController@index');
    Route::get('access',         'SchoolDiaryController@access');
    Route::get('subjects',       'SchoolDiaryController@getSubjectsByClass');
    Route::get('by-date',        'SchoolDiaryController@getDiaryByDate');
    Route::get('dates',          'SchoolDiaryController@getDiaryDates');
    Route::post('save',          'SchoolDiaryController@store');
    Route::delete('group',       'SchoolDiaryController@deleteGroup');
    Route::get('student-view',   'SchoolDiaryController@studentView');
});

// Announcements Routes
Route::prefix('announcements')->group(function () {
    Route::get('/',            [App\Http\Controllers\AnnouncementController::class, 'index']);
    Route::post('/',           [App\Http\Controllers\AnnouncementController::class, 'store']);
    Route::get('/public',      [App\Http\Controllers\AnnouncementController::class, 'publicList']);
    Route::get('/{id}',        [App\Http\Controllers\AnnouncementController::class, 'show']);
    Route::put('/{id}',        [App\Http\Controllers\AnnouncementController::class, 'update']);
    Route::patch('/{id}/toggle', [App\Http\Controllers\AnnouncementController::class, 'toggle']);
    Route::delete('/{id}',     [App\Http\Controllers\AnnouncementController::class, 'destroy']);
});

Route::prefix('import')->group(function () {
    Route::post('upload', [ImportController::class, 'uploadCsv']);
    Route::post('process', [ImportController::class, 'processImport']);
    Route::get('example', [ImportController::class, 'downloadExample']);
});

// Accounting routes
Route::prefix('accounting')->group(function () {
    Route::get('/', [App\Http\Controllers\AccountingController::class, 'index']);
    Route::post('/', [App\Http\Controllers\AccountingController::class, 'store']);
    Route::get('/dashboard', [App\Http\Controllers\AccountingController::class, 'dashboard']);
    Route::get('/categories', [App\Http\Controllers\AccountingController::class, 'getCategories']);
    Route::get('/{id}', [App\Http\Controllers\AccountingController::class, 'show']);
    Route::put('/{id}', [App\Http\Controllers\AccountingController::class, 'update']);
    Route::delete('/{id}', [App\Http\Controllers\AccountingController::class, 'destroy']);
});


// External Device API Routes (Mobile App)
Route::middleware(['auth.apikey'])->prefix('v1')->group(function () {
    Route::get('/check', function () {
        return response()->json(['message' => 'Secure API connection successful']);
    });

    // Auth routes
    Route::post('auth/login', 'App\Http\Controllers\Api\AuthController@login');
    Route::post('update-device-token', 'App\Http\Controllers\Api\AuthController@updateDeviceToken');
    Route::post('test-notification', 'App\Http\Controllers\Api\AuthController@sendTestNotification');

    // Settings routes (for school info)
    Route::get('settings', 'App\Http\Controllers\SettingsController@index');

    // Student routes
    Route::get('students', 'App\Http\Controllers\StudentController@index');       // list – supports filter[parent_id]
    Route::get('students/{id}', 'App\Http\Controllers\StudentController@show');
    Route::get('students/{id}/subject-wise-scores', 'App\Http\Controllers\StudentController@getSubjectWiseScores');

    // Attendance routes
    Route::get('student_attendance_total/{id}', 'App\Http\Controllers\StudentAttendanceController@student_attendance_total');
    Route::post('attendance/summary', 'App\Http\Controllers\StudentAttendanceController@get_attendance_summry');
    Route::get('attendance/monthly', 'App\Http\Controllers\StudentAttendanceController@attendance_student_monthly');

    // Test Results (for widgets)
    Route::get('tests/results', 'App\Http\Controllers\TestResultController@index');

    // Fee Voucher routes (mobile-friendly, filtered by student_id)
    Route::get('fee/vouchers', 'App\Http\Controllers\Api\MobileFeeController@getStudentVouchers');  // ?student_id=X
    Route::get('fee/summary', 'App\Http\Controllers\Api\MobileFeeController@getStudentSummary');    // ?student_id=X
    Route::get('fee/vouchers/{id}', 'App\Http\Controllers\FeeVoucherController@getVoucherDetails');

    // Complaints routes
    Route::get('complaints', 'App\Http\Controllers\ComplaintController@index');        // ?student_id=X or ?parent_id=X
    Route::post('complaints', 'App\Http\Controllers\ComplaintController@store');
    Route::get('complaints/{id}', 'App\Http\Controllers\ComplaintController@show');

    // Exam routes
    Route::get('exams', 'App\Http\Controllers\ExamController@index');                  // ?filter[class_id]=X
    Route::get('exams/{id}/datesheet', 'App\Http\Controllers\ExamController@getDateSheet');
});
