<?php

use App\Jobs\TestJob;
use App\Models\EmployeeDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Auth::routes();
// authentication routes
Auth::routes();

// Public route — no auth required, accessible by external services (e.g. HOPES API)
Route::get('/agenda/image/{idAgenda}/{filename}', 'EmployeeAgendaController@getPublicImageAgenda')->name('agenda.public-image');

/*
|
| admin routes
|
|
*/
Route::middleware(
    'auth'
)->group(function () {
    // Route::middleware('check_first_time')->group(function () {
    Route::get('/dashboard', 'DashboardController@index')->name('dashboard');
    Route::resource('/employee', 'EmployeeController');
    // department
    Route::resource('/department', 'DepartmentController');
    // end department
    // department
    Route::resource('/position', 'PositionController');
    // end department
    // branch
    Route::resource('/branch', 'BranchController');
    // end branch

    Route::prefix('/app-config')->name('app-config.')->group(function () {
        Route::get('/', 'AppConfigController@index')->name('index');
        Route::post('/', 'AppConfigController@update')->name('update');
    });

    Route::prefix('/attendance')->name('attendance.')->group(function () {
        Route::resource('refWorkingHour', 'RefWorkingHoursController');
        Route::resource('refHolidays', 'RefHolidayController');
        Route::resource('leave', 'RefAnnualPeriodController');
        Route::resource('submission-type', 'RefSubmissionTypeController');
        Route::resource('refBranchLocation', 'RefBranchLocationController');
        Route::resource('warning-letter-category', 'WarningLetterCategoryController');
        Route::get('report', 'EmployeeAttendanceController@report')->name('report');
        Route::get('export-status', 'EmployeeAttendanceController@getExportStatus')->name('export-status');
    });
    // Employee Route
    Route::prefix('/employee')->name('employee.')->group(function () {
        // module employee history
        Route::name('history.')->group(function () {
            Route::post('/{id}/history', 'EmployeeController@empStore')->name('store');
            Route::put('/{id}/history/{employee_History}/update', 'EmployeeController@empUpdate')->name('update');
            Route::delete('/{id}/history/{employee_History}', 'EmployeeController@empDestroy')->name('destroy');
        });
        // end employee history
        // attendance
        Route::name('attendance.')->group(function () {
            Route::get('/{id}/attendance', 'EmployeeAttendanceController@index')->name('index');
            Route::get('/{id}/attendance/leave/{id_tEmployeeSubmission}', 'EmployeeAttendanceController@previewSubmissionLeaveDetail')->name('submissionleave');
            Route::get('/{id}/attendance/permit/{id_tEmployeeSubmission}', 'EmployeeAttendanceController@previewSubmissionPermitDetail')->name('submissionpermit');
        });
        // end attendance
        // terminate employee
        Route::put('/{id}/terminate', 'EmployeeController@terminateEmployee')->name('terminate');
        // Route importexcel
        Route::post('/importexcel', 'EmployeeController@importexcel')->name('importexcel');

        //module employee device
        Route::prefix('/device')->name('device.')->group(function () {
            Route::get('/{id_employee}', 'EmployeeDeviceController@index')->name('index');
            Route::post('/', 'EmployeeDeviceController@store')->name('store');
            Route::put('/{employeeDevice}', 'EmployeeDeviceController@update')->name('update');
            Route::delete('/{id}/delete/{id_employee}', 'EmployeeDeviceController@destroy')->name('destroy');
        });

        Route::prefix('/agenda')->name('agenda.')->group(function () {
            Route::get('/list', 'EmployeeAgendaController@indexAgendaList')->name('list');
            Route::get('/{employee}', 'EmployeeAgendaController@show')->name('index');
            Route::get('/detail/{id_sub_agenda}', 'EmployeeAgendaController@detailSubAgenda')->name('detail');
            Route::get('/report/{employee}', 'EmployeeAgendaController@indexAgendaReport')->name('report');
        });

        // Route::get('/agenda/{employee}', 'EmployeeAgendaController@show')->name('agenda.index');

        // warning letter
        Route::prefix('/warning-letter')->name('warning-letter.')->group(function () {
            Route::get('/{employee?}', 'EmployeeWarningLetterController@indexEmployee')->name('index-employee');
            Route::get('/{employee}/preview-edit', 'EmployeeWarningLetterController@previewEditEmailPunishment')->name('preview-edit-email-punishment');
            Route::get('/{dEmployeeWarningLetter}/preview', 'EmployeeWarningLetterController@previewEmailPunishment')->name('preview-email-punishment');
            Route::post('/store', 'EmployeeWarningLetterController@store')->name('store');
            Route::put('/{dEmployeeWarningLetter}/update', 'EmployeeWarningLetterController@update')->name('update');
            Route::put('/{dEmployeeWarningLetter}/publish', 'EmployeeWarningLetterController@publish')->name('publish');
            Route::put('/publish-checked', 'EmployeeWarningLetterController@publishChecked')->name('publish-checked');
            Route::delete('/{dEmployeeWarningLetter}/destroy', 'EmployeeWarningLetterController@destroy')->name('destroy');
            Route::delete('/destroy-checked', 'EmployeeWarningLetterController@destroyChecked')->name('destroy-checked');
        });
        // end warning letter

    });

    // warning letter
    Route::prefix('/warning-letter')->name('warning-letter.')->group(function () {
        Route::get('/', 'EmployeeWarningLetterController@index')->name('index');
    });

    Route::get('/attendance-update-list', 'EmployeeAttendanceUpdateController@indexAdminList')->name('attendance-update-list');
    // end Employee Route

    Route::prefix('/leave-list')->name('leave-list.')->group(function () {
        Route::get('/', 'EmployeeLeaveController@index')->name('index');
        Route::get('/{id_tEmployeeSubmission}/preview', 'EmployeeLeaveController@preview')->name('preview');
    });

    Route::prefix('/permit-list')->name('permit-list.')->group(function () {
        Route::get('/', 'EmployeePermitController@indexList')->name('index');
        Route::get('/{id_tEmployeeSubmission}/preview', 'EmployeePermitController@previewList')->name('preview');
        Route::put('/{id}/validate', 'EmployeePermitController@validating')->name('validating');
    });

    Route::prefix('/overtime-list')->name('overtime-list.')->group(function () {
        Route::get('/', 'EmployeeOvertimeController@indexList')->name('index');
        Route::get('/{id_tEmployeeSubmission}/preview', 'EmployeeOvertimeController@preview')->name('preview');
    });

    Route::prefix('/leave-quota')->name('leave-quota.')->group(function () {
        Route::get('/', 'EmployeeLeaveController@indexLeaveQuota')->name('index');
        Route::put('/{empLeaveQuota}', 'EmployeeLeaveController@updateLeaveQuota')->name('update');
    });

    // Setting route
    Route::prefix('/setting')->name('setting.')->group(function () {
        Route::prefix('/change-password')->name('changepassword.')->group(function () {
            Route::get('/', 'SettingController@indexChangePassword')->name('index');
            Route::put('/', 'SettingController@ChangePassword')->name('update');
        });
    });
    // End setting route

    Route::prefix('/leave')->name('leave.')->group(function () {
        Route::prefix('/draft')->name('draft.')->group(function () {
            Route::get('/', 'EmployeeLeaveController@indexLeaveProfile')->name('index');
            Route::put('/propose', 'EmployeeLeaveController@propose')->name('propose');
            Route::delete('/{id_tEmployeeSubmission}', 'EmployeeLeaveController@destroy')->name('delete');
            Route::delete('/delete-attach/{submissionAttachment}', 'EmployeeLeaveController@serviceAttachDestroy')->name('destroy-attach');
        });

        Route::prefix('/status')->name('status.')->group(function () {
            Route::get('/', 'EmployeeLeaveController@indexStatusLeaveProfile')->name('index');
            Route::get('/{id_tEmployeeSubmission}/preview', 'EmployeeLeaveController@preview')->name('preview');
            Route::get('/{tEmployeeSubmission}/senddraft', 'EmployeeLeaveController@senddraft')->name('senddraft');
        });

        Route::prefix('/handover')->name('handover.')->group(function () {
            Route::get('/', 'EmployeeLeaveController@indexHandoverLeave')->name('index');
            Route::put('/accept', 'EmployeeLeaveController@acceptingHandover')->name('accepting');
        });

        Route::resource('/block-leave', 'DBlockLeavePermitController');
        Route::get('/report', 'EmployeeLeaveController@report')->name('report');
    });

    Route::prefix('/permit')->name('permit.')->group(function () {
        Route::get('/', 'EmployeePermitController@index')->name('index');
        Route::put('/{tEmployeeSubmission}/propose', 'EmployeePermitController@propose')->name('propose');
        Route::delete('/{tEmployeeSubmission}', 'EmployeePermitController@destroy')->name('destroy');
        Route::delete('/delete-attach/{submissionAttachment}', 'EmployeePermitController@serviceAttachDestroy')->name('destroy-attach');
        Route::get('/{id_tEmployeeSubmission}/preview', 'EmployeePermitController@preview')->name('preview');
        Route::get('/{tEmployeeSubmission}/senddraft', 'EmployeePermitController@senddraft')->name('senddraft');
    });

    //employee agenda
    Route::prefix('/agenda')->name('agenda.')->group(function () {
        Route::get('/', 'EmployeeAgendaController@index')->name('index');
        Route::get('/detail/{id_sub_agenda}', 'EmployeeAgendaController@detailSubAgenda')->name('sub-agenda.detail');
        Route::post('/{id}', 'EmployeeAgendaController@store')->name('store');
        Route::post('/sub-agenda/{DEmployeeAgenda}', 'EmployeeAgendaController@storeSubAgenda')->name('sub-agenda.store');
        Route::put('/sub-agenda/{DEmpSubAgenda}', 'EmployeeAgendaController@updateSubAgenda')->name('sub-agenda.update');
        Route::delete('/sub-agenda/{DEmpSubAgenda}', 'EmployeeAgendaController@destroySubAgenda')->name('sub-agenda.destroy');
        Route::post('/hopes/select-cust', 'EmployeeAgendaController@hopesSelectCust')->name('hopes.select-cust');
        // GAP-6: Force re-sync sub-agenda ke HOPES
        Route::post('/sub-agenda/{DEmpSubAgenda}/hopes-resync', 'EmployeeAgendaController@hopesResync')->name('sub-agenda.hopes-resync');
    });

    Route::prefix('/overtime')->name('overtime.')->group(function () {
        Route::get('/', 'EmployeeOvertimeController@index')->name('index');
        Route::put('/{tEmployeeSubmission}/propose', 'EmployeeOvertimeController@propose')->name('propose');
        Route::delete('/{tEmployeeSubmission}', 'EmployeePermitController@destroy')->name('destroy');
        Route::delete('/delete-attach/{submissionAttachment}', 'EmployeeOvertimeController@serviceAttachDestroy')->name('destroy-attach');
        Route::get('/{tEmployeeSubmission}/preview', 'EmployeeOvertimeController@preview')->name('preview');
        Route::get('/{tEmployeeSubmission}/senddraft', 'EmployeeOvertimeController@senddraft')->name('senddraft');
    });

    //approval
    Route::prefix('/approval')->name('approval.')->group(function () {
        Route::prefix('/leave')->name('leave.')->group(function () {
            Route::get('/', 'EmployeeLeaveController@indexApproval')->name('index');
            Route::get('/{id}/preview', 'EmployeeLeaveController@detailApproval')->name('detail');
            Route::put('/{id}/approve', 'EmployeeLeaveController@approving')->name('approving');
        });
        Route::prefix('/block-leave')->name('block-leave.')->group(function () {
            Route::get('/', 'DBlockLeavePermitController@indexApproval')->name('index');
            Route::put('/{id}/approve', 'DBlockLeavePermitController@approving')->name('approving');
        });
        Route::prefix('/permit')->name('permit.')->group(function () {
            Route::get('/', 'EmployeePermitController@indexApproval')->name('index');
            Route::get('/{id}/preview', 'EmployeePermitController@detailApproval')->name('detail');
            Route::put('/{id}/approve', 'EmployeePermitController@approving')->name('approving');
        });
        Route::prefix('/overtime')->name('overtime.')->group(function () {
            Route::get('/', 'EmployeeOvertimeController@indexApproval')->name('index');
            Route::get('/{id}/preview', 'EmployeeOvertimeController@detailApproval')->name('detail');
            Route::put('/{id}/approve', 'EmployeeOvertimeController@approving')->name('approving');
        });
        Route::prefix('/attendance-update')->name('attendance-update.')->group(function () {
            Route::get('/', 'EmployeeAttendanceUpdateController@indexApproval')->name('index');
            Route::put('/{dEmployeeAttendance}/approve', 'EmployeeAttendanceUpdateController@approving')->name('approving');
            Route::put('/{dEmployeeAttendance}/activation', 'EmployeeAttendanceUpdateController@activation')->name('activation');
            Route::post('/activation-all', 'EmployeeAttendanceUpdateController@activationAll')->name('activationall');
        });
    });

    // Profile route
    Route::prefix('/profile')->name('profile.')->group(function () {
        Route::get('/', 'UserProfileController@userProfile')->name('user_profile');
        Route::get('/edit', 'UserProfileController@editProfile')->name('edit_profile');
        // Attendance Route
        Route::prefix('/attendance')->name('attendance.')->group(function () {
            Route::get('/', 'EmployeeAttendanceController@indexProfile')->name('index');

            // Route::put('/{id_employee}/attendance/{id}', 'EmployeeAttendanceController@update')->name('update');
        });
        // End attendance route
        // medical-reimbursement
        Route::prefix('/medical-reimbursement')->name('medical-reimbursement.')->group(function () {
            Route::prefix('/draft')->name('draft.')->group(function () {
                Route::get('/', 'EmployeeMedicalReimbursementController@index')->name('index');
                Route::get('/create', 'EmployeeMedicalReimbursementController@create')->name('create');
                // Route::post('/', 'EmployeeMedicalReimbursementController@store')->name('store');
                // Route::put('/{id}', 'EmployeeMedicalReimbursementController@update')->name('update');
                // Route::delete('/{id}', 'EmployeeMedicalReimbursementController@serviceDestroy')->name('destroy');
            });
            Route::prefix('/status')->name('status.')->group(function () {
                Route::get('/', 'EmployeeMedicalReimbursementController@indexStatus')->name('index');
                // Route::get('/{memo}/senddraft', 'User\EmployeeMedicalReimbursementController@senddraft')->name('senddraft');
            });
        });
        // end medical-reimbursement
        // Warning Letter
        Route::prefix('/warning-letter')->name('warning-letter.')->group(function () {
            Route::get('/', 'EmployeeWarningLetterController@indexEmployee')->name('index-employee');
            Route::get('/{dEmployeeWarningLetter}/preview', 'EmployeeWarningLetterController@previewEmailPunishment')->name('preview-email-punishment');
        });
        // End Warning Letter
    });
    // End profile route

    // download attachment
    Route::prefix('/download')->name('download.')->group(function () {
        Route::get('/submission-attachment/{dSubmissionAttachment}', 'FileDownloadController@dSubmissionAttachmentDownload')->name('submission-attachment');
        Route::get('/employee-attachment/{employeeAttachment}', 'FileDownloadController@employeeAttachmentDownload')->name('employee-attachment');
        Route::get('/attendance-attachment/{employeeAttendance}', 'FileDownloadController@attendanceAttachmentDownload')->name('attendance-attachment');
        Route::get('/attendance-checkInOut/{employeeAttendance}', 'FileDownloadController@attendanceCheckInOutDownload')->name('attendance-checkInOut');
        Route::get('/agenda-checkInOut/{employeeAgenda}', 'FileDownloadController@agendaCheckInOutDownload')->name('agenda-checkInOut');
        Route::get('/export-attendance', 'EmployeeAttendanceController@export')->name('export-attendance');
        // Route exportexcel
        Route::get('/exportexcel', 'EmployeeController@export')->name('exportexcel');
    });
    // end attachment

    // activity log
    Route::prefix('/log')->name('log.')->group(function () {
        Route::get('/employee', 'ActivityLog@indexEmployeeLog')->name('employee');
    });
    // end activity log

    // position hierarchy
    Route::prefix('/position-hierarchy')->name('position-hierarchy.')->group(function () {
        Route::get('/', 'EmployeePositionHierarchyController@index')->name('index');
        Route::delete('/{positionLevel}', 'EmployeePositionHierarchyController@destroy')->name('delete');
    });
});
Route::get('/welcome', 'DashboardController@welcome')->name('welcome');
// employee finish setup
Route::get('/finish-setup', 'UserProfileController@finishSetup')->name('finish-setup');
// });


Route::get('/', 'HomeController@index');

// Route::get('/linkstorage', 'User\DashboardController@linkstorage');

Route::prefix('/forget-password')->name('forget-password.')->group(function () {
    Route::get('/', 'Auth\CustomForgotPasswordController@getEmail')->name('request');
    Route::post('/', 'Auth\CustomForgotPasswordController@postEmail')->name('email');
    Route::get('/reset-password/{token}', 'Auth\CustomResetPasswordController@getPassword')->name('reset');
    Route::post('/reset-password', 'Auth\CustomResetPasswordController@updatePassword')->name('update');
});

// Logout
Route::get('/logout', 'Auth\LoginController@logout');