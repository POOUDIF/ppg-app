<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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

// Route::middleware('auth:api')->get('/user', function (Request $request) {
//     return $request->user();
// })->name('test-user');




Route::middleware(['auth', 'api-session'])->group(
    function () {
        Route::prefix('/employee')->name('employee.')->group(function () {
            // Employee Achievement service
            Route::name('achievement.')->group(function () {
                Route::get('/{id_employee}/achievement', 'EmployeeAchievementController@serviceGet')->name('index');
                Route::post('/{id_employee}/achievement', 'EmployeeAchievementController@serviceStore')->name('store');
                Route::put('/achievement/{employeeAchievement}', 'EmployeeAchievementController@serviceUpdate')->name('update');
                Route::delete('/achievement/{employeeAchievement}', 'EmployeeAchievementController@serviceDestroy')->name('destroy');
            });

            // Employee Depedent service
            Route::name('depedent.')->group(function () {
                Route::get('/{id_employee}/depedent', 'EmployeeDepedentController@serviceGet')->name('index');
                Route::post(
                    '/{id_employee}/depedent',
                    'EmployeeDepedentController@serviceStore'
                )->name('store');
                Route::put('/depedent/{employeeDepedent}', 'EmployeeDepedentController@serviceUpdate')->name('update');
                Route::delete('/depedent/{employeeDepedent}', 'EmployeeDepedentController@serviceDestroy')->name('destroy');
            });

            // Employee Education service
            Route::name('education.')->group(function () {
                Route::get('/{id_employee}/education', 'EmployeeEducationController@serviceGet')->name('index');
                Route::post(
                    '/{id_employee}/education',
                    'EmployeeEducationController@serviceStore'
                )->name('store');
                Route::put(
                    '/education/{employeeEducation}',
                    'EmployeeEducationController@serviceUpdate'
                )->name('update');
                Route::delete('/education/{employeeEducation}', 'EmployeeEducationController@serviceDestroy')->name('destroy');
            });

            // Employee Emergency Contact service
            Route::name('emergency.')->group(function () {
                Route::get('/{id_employee}/emergency', 'EmployeeEmergencyCtController@serviceGet')->name('index');
                Route::post(
                    '/{id_employee}/emergency',
                    'EmployeeEmergencyCtController@serviceStore'
                )->name('store');
                Route::put(
                    '/emergency/{employeeEmergencyCt}',
                    'EmployeeEmergencyCtController@serviceUpdate'
                )->name('update');
                Route::delete('/emergency/{employeeEmergencyCt}', 'EmployeeEmergencyCtController@serviceDestroy')->name('destroy');
            });

            // Employee Experience service
            Route::name('experience.')->group(function () {
                Route::get('/{id_employee}/experience', 'EmployeeExperienceController@serviceGet')->name('index');
                Route::post(
                    '/{id_employee}/experience',
                    'EmployeeExperienceController@serviceStore'
                )->name('store');
                Route::put(
                    '/experience/{employeeExperience}',
                    'EmployeeExperienceController@serviceUpdate'
                )->name('update');
                Route::delete('/experience/{employeeExperience}', 'EmployeeExperienceController@serviceDestroy')->name('destroy');
            });

            // Employee Attachment service
            Route::name('attachment.')->group(function () {
                Route::get('/{id_employee}/attachment', 'EmployeeAttachmentController@serviceGet')->name('index');
                Route::post(
                    '/{id_employee}/attachment',
                    'EmployeeAttachmentController@serviceStore'
                )->name('store');
                Route::put(
                    '/attachment/{employeeAttachment}',
                    'EmployeeAttachmentController@serviceUpdate'
                )->name('update');
                Route::delete('/attachment/{employeeAttachment}', 'EmployeeAttachmentController@serviceDestroy')->name('destroy');
            });

            Route::name('direction.')->group(function () {
                Route::get('/{id_employee}/direction/subordinates', 'EmployeeLevelController@serviceGetSubordinates')->name('subordinate');
                Route::get('/{id_employee}/direction/supervisor', 'EmployeeLevelController@serviceGetSupervisor')->name('supervisor');
                Route::get('/{id_employee}/direction/position-supervisor', 'EmployeePositionHierarchyController@serviceGetSupervisor')->name('position-supervisor');
                Route::post(
                    '/{id_employee}/direction/',
                    'EmployeeLevelController@serviceStore'
                )->name('store');
                Route::delete('/{id_employee}/direction/{employeeLevel}', 'EmployeeLevelController@serviceDestroy')->name('destroy');
                Route::get('/{id_position}/subordinate-details', 'EmployeeController@getSubordinateBranchandPositions')->name('subordinate-details');
            });

            // Employee Training service
            Route::name('training.')->group(function () {
                Route::get('/{id_employee}/training', 'EmployeeTrainingController@serviceGet')->name('index');
                Route::post(
                    '/{id_employee}/training',
                    'EmployeeTrainingController@serviceStore'
                )->name('store');
                Route::put(
                    '/training/{employeeTraining}',
                    'EmployeeTrainingController@serviceUpdate'
                )->name('update');
                Route::delete('/training/{employeeTraining}', 'EmployeeTrainingController@serviceDestroy')->name('destroy');
            });

            Route::name('photo-profile.')->prefix('/photo-profile')->group(
                function () {
                    Route::post('/', 'EmployeeController@uploadPhotoProfile')->name('upload');
                    Route::delete('/', 'EmployeeController@removePhotoProfile')->name('remove');
                }
            );

            // Employee Employee Contract service
            Route::name('contract.')->group(function () {
                Route::get('/{id_employee}/contract', 'DEmployeeContractController@serviceGet')->name('index');
                Route::post('/{id_employee}/contract', 'DEmployeeContractController@serviceStore')->name('store');
                Route::put('/contract/{employeecontract}', 'DEmployeeContractController@serviceUpdate')->name('update');
                Route::delete('/contract/{employeecontract}', 'DEmployeeContractController@serviceDestroy')->name('destroy');
            });
        });

        Route::prefix('/profile')->name('profile.')->group(
            function () {
                Route::prefix('/attendance')->name('attendance.')->group(
                    function () {
                        Route::post('/check-in', 'EmployeeAttendanceController@checkIn')->name('check-in')->middleware('employee.device');
                        Route::post('/check-out', 'EmployeeAttendanceController@checkOut')->name('check-out')->middleware('employee.device');
                        Route::post('/request-update/{dEmployeeAttendance}', 'EmployeeAttendanceController@requestUpdateAttendance')->name('request-update');
                    }
                );

                Route::name('achievement.')->prefix('/achievement')->group(function () {
                    Route::get('/', 'EmployeeAchievementController@serviceProfileGet')->name('index');
                    Route::post('/', 'EmployeeAchievementController@serviceProfileStore')->name('store');
                    Route::put('/{employeeAchievement}', 'EmployeeAchievementController@serviceUpdate')->name('update');
                    Route::delete('/{employeeAchievement}', 'EmployeeAchievementController@serviceDestroy')->name('destroy');
                });

                // Employee Depedent service
                Route::name('depedent.')->prefix('/depedent')->group(function () {
                    Route::get('/', 'EmployeeDepedentController@serviceProfileGet')->name('index');
                    Route::post(
                        '/',
                        'EmployeeDepedentController@serviceProfileStore'
                    )->name('store');
                    Route::put('/{employeeDepedent}', 'EmployeeDepedentController@serviceUpdate')->name('update');
                    Route::delete('/{employeeDepedent}', 'EmployeeDepedentController@serviceDestroy')->name('destroy');
                });

                // Employee Education service
                Route::name('education.')->prefix('/education')->group(function () {
                    Route::get('/', 'EmployeeEducationController@serviceProfileGet')->name('index');
                    Route::post(
                        '/',
                        'EmployeeEducationController@serviceProfileStore'
                    )->name('store');
                    Route::put(
                        '/{employeeEducation}',
                        'EmployeeEducationController@serviceUpdate'
                    )->name('update');
                    Route::delete('/{employeeEducation}', 'EmployeeEducationController@serviceDestroy')->name('destroy');
                });

                // Employee Emergency Contact service
                Route::name('emergency.')->prefix('/emergency')->group(function () {
                    Route::get('/', 'EmployeeEmergencyCtController@serviceProfileGet')->name('index');
                    Route::post('/', 'EmployeeEmergencyCtController@serviceProfileStore')->name('store');
                    Route::put('/{employeeEmergencyCt}', 'EmployeeEmergencyCtController@serviceUpdate')->name('update');
                    Route::delete('/{employeeEmergencyCt}', 'EmployeeEmergencyCtController@serviceDestroy')->name('destroy');
                });

                // Employee Experience service
                Route::name('experience.')->prefix('/experience')->group(function () {
                    Route::get('/', 'EmployeeExperienceController@serviceProfileGet')->name('index');
                    Route::post(
                        '/',
                        'EmployeeExperienceController@serviceProfileStore'
                    )->name('store');
                    Route::put(
                        '/{employeeExperience}',
                        'EmployeeExperienceController@serviceUpdate'
                    )->name('update');
                    Route::delete('/{employeeExperience}', 'EmployeeExperienceController@serviceDestroy')->name('destroy');
                });

                Route::name('attachment.')->prefix('/attachment')->group(function () {
                    Route::get('/', 'EmployeeAttachmentController@serviceProfileGet')->name('index');
                    Route::post('/', 'EmployeeAttachmentController@serviceProfileStore')->name('store');
                    Route::delete('/{employeeAttachment}', 'EmployeeAttachmentController@serviceDestroy')->name('destroy');
                });

                // Employee Training service
                Route::name('training.')->prefix('/training')->group(function () {
                    Route::get('/', 'EmployeeTrainingController@serviceProfileGet')->name('index');
                    Route::post(
                        '/',
                        'EmployeeTrainingController@serviceProfileStore'
                    )->name('store');
                    Route::put(
                        '/{employeeTraining}',
                        'EmployeeTrainingController@serviceUpdate'
                    )->name('update');
                    Route::delete('/{employeeTraining}', 'EmployeeTrainingController@serviceDestroy')->name('destroy');
                });

                // photo profile
                Route::name('photo-profile.')->prefix('/photo-profile')->group(
                    function () {
                        Route::post('/', 'UserProfileController@uploadPhotoProfile')->name('upload');
                        Route::delete('/', 'UserProfileController@removePhotoProfile')->name('remove');
                    }
                );

                // employee serviceUpdate
                Route::name('employee.')->prefix('/employee')->group(
                    function () {
                        Route::put('/', 'EmployeeController@serviceUpdate')->name('update');
                    }
                );

                // employee level
                Route::name('direction.')->prefix('/direction')->group(function () {
                    Route::get('/subordinates', 'EmployeeLevelController@serviceProfileGetSubordinates')->name('subordinate');
                    Route::get('/supervisor', 'EmployeeLevelController@serviceProfileGetSupervisor')->name('supervisor');
                    Route::get('/position-supervisor', 'EmployeePositionHierarchyController@serviceProfileGetSupervisor')->name('position-supervisor');
                    Route::post(
                        '/',
                        'EmployeeLevelController@serviceProfileStore'
                    )->name('store');
                    Route::delete('/{employeeLevel}', 'EmployeeLevelController@serviceDestroy')->name('destroy');
                });

                Route::name('contract.')->prefix('/contract')->group(function () {
                    Route::get('/', 'DEmployeeContractController@serviceProfileGet')->name('index');
                    Route::post('/', 'DEmployeeContractController@serviceProfileStore')->name('store');
                    Route::put('/{employeeContract}', 'DEmployeeContractController@serviceUpdate')->name('update');
                    Route::delete('/{employeeContract}', 'DEmployeeContractController@serviceDestroy')->name('destroy');
                });

                Route::name('agenda.')->prefix('/agenda')->group(function () {
                    Route::put('/{idSubAgenda}/check-in', 'EmployeeAgendaController@checkIn')->name('check-in');
                    Route::put('/{DEmpSubAgenda}/check-out', 'EmployeeAgendaController@checkOut')->name('check-out');
                    Route::get('sub-agenda/{id_sub_agenda}/comments', 'SubAgendaCommentController@index')->name('comments');
                    Route::post('sub-agenda/comments', 'SubAgendaCommentController@store')->name('store.comment');
                    Route::put('sub-agenda/comments/{id}', 'SubAgendaCommentController@update')->name('update.comment');
                    Route::delete('sub-agenda/comments/{id}', 'SubAgendaCommentController@destroy')->name('destroy.comment');
                });
            }
        );

        Route::prefix('/leave')->name('leave.')->group(function () {
            Route::post('/', 'EmployeeLeaveController@serviceProfileStore')->name('store');
            Route::post('/{id_submission}/update', 'EmployeeLeaveController@serviceProfileUpdate')->name('update');
            Route::get('/used-leave/{id_employee}', 'EmployeeLeaveController@getUsedLeaveEmp')->name('used-leave');
            Route::get('/used-all-leave/{id_employee}', 'EmployeeLeaveController@getUsedAllLeaveEmp')->name('used-all-leave');
        });

        Route::prefix('/permit')->name('permit.')->group(function () {
            Route::post('/', 'EmployeePermitController@serviceProfileStore')->name('store');
            Route::post('/{id_submission}/update', 'EmployeePermitController@serviceProfileUpdate')->name('update');
        });

        Route::prefix('/overtime')->name('overtime.')->group(function () {
            Route::post('/', 'EmployeeOvertimeController@serviceProfileStore')->name('store');
            Route::post('/{id_submission}/update', 'EmployeeOvertimeController@serviceProfileUpdate')->name('update');
        });

        Route::prefix('/position-hierarchy')->name('position-hierarchy.')->group(function () {
            Route::post('/', 'EmployeePositionHierarchyController@serviceStore')->name('store');
            Route::put('/{positionLevel}/update', 'EmployeePositionHierarchyController@serviceUpdate')->name('update');
        });

        //api Referensi
        Route::prefix('/ref')->name('ref.')->group(function () {
            Route::get('/title', 'RefController@getTitle')->name('title');
            Route::get('/branch', 'RefController@getBranch')->name('branch');
            Route::get('/department', 'RefController@getDepartment')->name('department');
            Route::get('/position', 'RefController@getPosition')->name('position');
            Route::get('/position-select-level', 'RefController@getPositionSelectLevel')->name('position-select-level');
            Route::get('/employee-select', 'RefController@getAllEmployee')->name('employee-select');
            Route::get('/employee-select-supervisor', 'RefController@getAllEmployeeWithDescendants')->name('employee-select-supervisor');
            Route::get('/employee-bod', 'RefController@getAllEmployeeBOD')->name('employee-bod');
            Route::get('/annual-period-select/{date}', 'RefController@getAnnualPeriodByDate')->name('annual-period-select');
            Route::get('/annual-periods', 'RefController@getAnnualPeriod')->name('annual-periods');
            Route::get('/annual-period/{id_employee}', 'RefController@getLeaveQuotaByIdEmployee')->name('annual-period');
            Route::get('/leave-type', 'RefController@getLeaveType')->name('leave-type');
            Route::get('/permit-type', 'RefController@getPermitType')->name('permit-type');
            Route::get('/overtime-type', 'RefController@getOvertimeType')->name('overtime-type');
            Route::get('/working-hour-opt', 'RefController@getWorkingHourOpt')->name('working-hour-opt');
            Route::get('/working-hour', 'RefController@getWorkingHour')->name('working-hour');
            Route::get('/warning-letter-categories', 'RefController@getWarningLetterCategories')->name('warning-letter-categories');
        });

        Route::prefix('/notification')->name('notification.')->group(function () {
            Route::get('/read/{id_notification}', 'ApiNotificationController@markAsRead')->name('read');
        });

        Route::prefix('/submission')->name('submission.')->group(function () {
            Route::get('/attachment/{id_submission}', 'RefController@getAttachment')->name('attachment');
            Route::get('/date/{id_employee}', 'RefController@getSubmissionDate')->name('date');
        });

        Route::prefix('/dashboard')->name('dashboard.')->group(function () {
            Route::get('/chart-bar-employee/{year}', 'DashboardController@chartBarEmployee')->name('chart-bar-employee');
            Route::get('/employee-by-department/{year}', 'DashboardController@employeeByDepartment')->name('employee-by-department');
            Route::get('/working-location/{year}', 'DashboardController@workingLocation')->name('working-location');
            Route::get('/attendance-statistic/{year}', 'DashboardController@attendanceStatistic')->name('attendance-statistic');
        });

        Route::put('/{idUser}/update-locale', 'UserProfileController@updateLocale')->name('update-locale');
        Route::put('/device-update/{token}', 'EmployeeDeviceController@fingerprintUpdate')->name('device-update');

        // testing
        Route::get(
            '/test',
            'EmployeeLevelController@serviceGetAncestors'
        );
        Route::prefix('/attendance')->name('attendance.')->group(
            function () {
                Route::get('api-report/{date}', 'EmployeeAttendanceController@apiReport')->name('api-report');
                Route::get('export-monthly-attendance', 'EmployeeAttendanceController@exportMonthlyAttendance')->name('export-monthly-attendance');
                Route::get('warning-letter-category', 'WarningLetterCategoryController@getWLCategortyApi')->name('warning-letter-category-api');
            }
        );
    }
);

// api for mobile
Route::middleware('auth:api_mobile')->group(function () {
    Route::get('profile', 'UserProfileController@userProfileApi');
    Route::get('present-today', 'DashboardController@indexApi');
    Route::get('maintenance', 'DashboardController@getMessageMaintenanceApi');
    Route::get('attendance-summary', 'EmployeeAttendanceController@attendanceSummaryApi');
    Route::get('user-devices', 'EmployeeDeviceController@getUserDevicesApi');
    Route::put('user-devices/update/{token}', 'EmployeeDeviceController@fingerprintUpdate');
    // Route::get('working-hour', 'RefController@getWorkingHour');
    Route::post('check-in', 'EmployeeAttendanceController@checkIn')->name('mobile-check-in')->middleware('employee.device');
    Route::post('check-out', 'EmployeeAttendanceController@checkOut')->name('mobile-check-out')->middleware('employee.device');
    //attendance update
    Route::post('/request-update/{dEmployeeAttendance}', 'EmployeeAttendanceController@requestUpdateAttendance')->name('mobile-request-update');
    //get attendance by id
    Route::get('attendance/{id_employee_attendance}', 'EmployeeAttendanceController@showAttendanceById');
    Route::get('attendance-approval', 'EmployeeAttendanceUpdateController@indexApprovalApi');
    Route::get('subordinate', 'EmployeeController@getSubordinateApi');

    Route::prefix('/download')->name('download.')->group(function () {
        Route::get('/attendance-attachment/{employeeAttendance}', 'FileDownloadController@attendanceAttachmentDownload')->name('mobile-attendance-attachment');
        Route::get('/submission-attachment/{dSubmissionAttachment}', 'FileDownloadController@dSubmissionAttachmentDownload')->name('mobile-submission-attachment');
    });
    // permit
    Route::prefix('permit')->group(function () {
        Route::get('/', 'EmployeePermitController@indexApi')->name('mobile-index');
        Route::get('{id_tEmployeeSubmission}/preview', 'EmployeePermitController@previewApi')->name('mobile-preview');
        Route::post('/create', 'EmployeePermitController@serviceProfileStore')->name('mobile-store');
        Route::put('/{id_submission}/update', 'EmployeePermitController@serviceProfileUpdate')->name('mobile-update');
        Route::put('/{tEmployeeSubmission}/propose', 'EmployeePermitController@propose')->name('mobile-propose');
        Route::delete('/{tEmployeeSubmission}', 'EmployeePermitController@destroy')->name('mobile-destroy');
        Route::delete('/delete-attach/{submissionAttachment}', 'EmployeePermitController@serviceAttachDestroy')->name('mobile-delete-attach');
    });

    // approval
    Route::prefix('approval')->group(function () {
        Route::prefix('permit')->group(function () {
            Route::get('/', 'EmployeePermitController@indexApprovalApi');
            Route::put('{id}/approve', 'EmployeePermitController@approving');
        });
        Route::prefix('attendance')->group(function () {
            Route::get('/', 'EmployeeAttendanceUpdateController@indexApprovalApi');
            Route::put('/{dEmployeeAttendance}/approve', 'EmployeeAttendanceUpdateController@approving');
        });
    });

    Route::prefix('agenda')->group(function () {
        Route::get('sub-agenda/list-comment/{subAgendaId}', 'SubAgendaCommentController@indexApi')->name('sub-agenda.list-comments');
        Route::post('sub-agenda/comments', 'SubAgendaCommentController@store')->name('sub-agenda.store.comment');
        Route::put('sub-agenda/comments/{id}', 'SubAgendaCommentController@update')->name('sub-agenda.update.comment');
        Route::delete('sub-agenda/comments/{id}', 'SubAgendaCommentController@destroy')->name('sub-agenda.destroy.comment');
        Route::post('/sub-agenda/{DEmployeeAgenda}', 'EmployeeAgendaController@storeSubAgenda')->name('mobile-sub-agenda.store');
        Route::put('/sub-agenda/{DEmpSubAgenda}', 'EmployeeAgendaController@updateSubAgenda')->name('mobile-sub-agenda.update');
        Route::get('/sub-agenda/{id_sub_agenda}', 'EmployeeAgendaController@detailSubAgendaApi')->name('mobile-sub-agenda.detail');
        Route::delete('/sub-agenda/{DEmpSubAgenda}', 'EmployeeAgendaController@destroySubAgenda')->name('mobile-sub-agenda.destroy');
        Route::put('/sub-agenda/{idSubAgenda}/check-in', 'EmployeeAgendaController@checkIn')->name('check-in-mobile-agenda');
        Route::put('/sub-agenda/{DEmpSubAgenda}/check-out', 'EmployeeAgendaController@checkOut')->name('check-out-mobile-agenda');
        Route::get('/sub-agenda/{idSubAgenda}/image/{filename}',  'EmployeeAgendaController@getImageApi')->name('agenda-image-checkinout');
        Route::post('/hopes/select-cust', 'EmployeeAgendaController@hopesSelectCust')->name('mobile-hopes.select-cust');
        // GAP-6: Force re-sync sub-agenda ke HOPES (mobile)
        Route::post('/sub-agenda/{DEmpSubAgenda}/hopes-resync', 'EmployeeAgendaController@hopesResync')->name('mobile-sub-agenda.hopes-resync');
        Route::get('/{agendaEmployee}', 'EmployeeAgendaController@indexApi')->name('mobile-agenda');
        Route::get('/selected-date/{agendaEmployee}/{date}', 'EmployeeAgendaController@indexSelectedDateApi')->name('mobile-selected-agenda');
        Route::post('/{id}', 'EmployeeAgendaController@store')->name('mobile-agenda.store');
    });

    // warning letter
    Route::prefix('/warning-letter')->name('warning-letter.')->group(function () {
        Route::get('/', 'EmployeeWarningLetterController@indexEmployeeApi')->name('mobile-index-employee');
        Route::get('/active', 'EmployeeWarningLetterController@getActiveEmployeeWarningLetter')->name('active-warning-letter');
        Route::get('/{dEmployeeWarningLetter}/preview-mobile', 'EmployeeWarningLetterController@previewEmailPunishment')->name('mobile-preview-email-punishment');
    });
    // end warning letter

    // return tanggal2 yang sudah digunakan leave & permit
    Route::get('used-date', 'EmployeeAttendanceController@usedDate');

    //api Referensi
    Route::prefix('api-ref')->group(function () {
        Route::get('title', 'RefController@getTitle');
        Route::get('branch', 'RefController@getBranch');
        Route::get('department', 'RefController@getDepartment');
        Route::get('position', 'RefController@getPosition');
        Route::get('position-select-level', 'RefController@getPositionSelectLevel');
        Route::get('employee-select', 'RefController@getAllEmployee');
        Route::get('employee-select-supervisor', 'RefController@getAllEmployeeWithDescendants');
        Route::get('employee-bod', 'RefController@getAllEmployeeBOD');
        Route::get('annual-period-select/{date}', 'RefController@getAnnualPeriodByDate');
        Route::get('annual-periods', 'RefController@getAnnualPeriod');
        Route::get('annual-period/{id_employee}', 'RefController@getLeaveQuotaByIdEmployee');
        Route::get('leave-type', 'RefController@getLeaveType');
        Route::get('permit-type', 'RefController@getPermitType');
        Route::get('overtime-type', 'RefController@getOvertimeType');
        Route::get('working-hour-opt', 'RefController@getWorkingHourOpt');
        Route::get('working-hour', 'RefController@getWorkingHourActive');
        Route::get('holidays', 'RefHolidayController@getHolidayApi');
        Route::get('appconfigs', 'AppConfigController@indexApi');
    });


    // notification
    Route::prefix('notification')->group(function () {
        Route::get('/', 'ApiNotificationController@notificationApi');
        Route::get('unread', 'ApiNotificationController@unreadNotificationApi');
        Route::put('readAll', 'ApiNotificationController@markAsReadNotificationApi');
        Route::put('read/{notification}', 'ApiNotificationController@markAsReadApi');
    });


    // push token
    Route::prefix('push-token')->group(function () {
        Route::post('/', 'PushTokenController@store');
    });
});

Route::prefix('auth')->namespace('Auth')->group(function () {
    Route::post('login', 'LoginController@apiLogin');
    Route::post('logout', 'LoginController@apiLogout');
    Route::post('refresh', 'LoginController@refresh');
});
