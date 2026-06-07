<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — PPG Bekasi Barat
|--------------------------------------------------------------------------
*/

Auth::routes(['register' => false]);

Route::get('/', 'HomeController@index');

Route::prefix('/forget-password')->name('forget-password.')->group(function () {
    Route::get('/', 'Auth\CustomForgotPasswordController@getEmail')->name('request');
    Route::post('/', 'Auth\CustomForgotPasswordController@postEmail')->name('email');
    Route::get('/reset-password/{token}', 'Auth\CustomResetPasswordController@getPassword')->name('reset');
    Route::post('/reset-password', 'Auth\CustomResetPasswordController@updatePassword')->name('update');
});

Route::get('/logout', 'Auth\LoginController@logout');

Route::middleware('auth')->group(function () {

    Route::get('/dashboard', 'DashboardController@index')->name('dashboard');

    // Ganti password
    Route::prefix('/setting')->name('setting.')->group(function () {
        Route::prefix('/change-password')->name('changepassword.')->group(function () {
            Route::get('/', 'SettingController@indexChangePassword')->name('index');
            Route::put('/', 'SettingController@ChangePassword')->name('update');
        });
    });

    // Notifikasi
    Route::prefix('/notification')->name('notification.')->group(function () {
        Route::get('/', 'ApiNotificationController@index')->name('index');
        Route::put('/{id}/read', 'ApiNotificationController@markAsRead')->name('read');
    });

    // ─── Admin & Super Admin only ─────────────────────────────────────
    Route::middleware('role:super_admin,admin')->prefix('/admin')->name('admin.')->group(function () {

        // App config
        Route::prefix('/app-config')->name('app-config.')->group(function () {
            Route::get('/', 'AppConfigController@index')->name('index');
            Route::post('/', 'AppConfigController@update')->name('update');
        });

        // Activity log
        Route::prefix('/log')->name('log.')->group(function () {
            Route::get('/activity', 'ActivityLog@index')->name('activity');
        });

        // User management
        Route::prefix('/users')->name('users.')->group(function () {
            Route::get('/', 'Admin\UserController@index')->name('index');
            Route::post('/', 'Admin\UserController@store')->name('store');
            Route::put('/{user}', 'Admin\UserController@update')->name('update');
            Route::delete('/{user}', 'Admin\UserController@destroy')->name('destroy');
            Route::patch('/{user}/toggle-active', 'Admin\UserController@toggleActive')->name('toggle-active');
        });

        // Role management
        Route::prefix('/roles')->name('roles.')->group(function () {
            Route::get('/', 'Admin\RoleController@index')->name('index');
            Route::post('/', 'Admin\RoleController@store')->name('store');
            Route::put('/{role}', 'Admin\RoleController@update')->name('update');
            Route::delete('/{role}', 'Admin\RoleController@destroy')->name('destroy');
        });
    });

    // ─── Laporan ──────────────────────────────────────────────────────
    Route::prefix('/laporan')->name('laporan.')->group(function () {
        Route::get('/santri',         'LaporanController@santri')->name('santri');
        Route::get('/santri/export',  'LaporanController@exportSantri')->name('santri.export');
        Route::get('/absensi',        'LaporanController@absensi')->name('absensi');
        Route::get('/agenda',         'LaporanController@agenda')->name('agenda');
        Route::get('/agenda/export',  'LaporanController@exportAgenda')->name('agenda.export');
    });

    // ─── Agenda Kegiatan ──────────────────────────────────────────────
    Route::prefix('/agenda')->name('agenda.')->group(function () {
        Route::get('/',                          'AgendaController@index')->name('index');
        Route::get('/need-approval',             'AgendaController@needApproval')->name('approval');
        Route::get('/create',                    'AgendaController@create')->name('create');
        Route::post('/',                         'AgendaController@store')->name('store');
        Route::get('/{agenda}',                  'AgendaController@show')->name('show');
        Route::get('/{agenda}/edit',             'AgendaController@edit')->name('edit');
        Route::put('/{agenda}',                  'AgendaController@update')->name('update');
        Route::delete('/{agenda}',               'AgendaController@destroy')->name('destroy');
        Route::patch('/{agenda}/submit',         'AgendaController@submit')->name('submit');
        Route::patch('/{agenda}/approve',        'AgendaController@approve')->name('approve');
        Route::patch('/{agenda}/reject',         'AgendaController@reject')->name('reject');
        Route::patch('/{agenda}/complete',       'AgendaController@complete')->name('complete');
        Route::post('/{agenda}/dokumentasi',     'AgendaController@uploadDokumentasi')->name('dokumentasi.upload');
        Route::delete('/dokumentasi/{dok}',      'AgendaController@deleteDokumentasi')->name('dokumentasi.delete');
    });

    // ─── Absensi ──────────────────────────────────────────────────────
    Route::prefix('/absensi')->name('absensi.')->group(function () {
        Route::get('/',                  'AbsensiController@index')->name('index');
        Route::get('/create',            'AbsensiController@create')->name('create');
        Route::post('/',                 'AbsensiController@store')->name('store');
        Route::get('/rekap',             'AbsensiController@rekap')->name('rekap');
        Route::get('/export',            'AbsensiController@export')->name('export');
        Route::get('/santri-by-kelompok','AbsensiController@getSantriByKelompok')->name('santri-by-kelompok');
        Route::get('/{absensi}',         'AbsensiController@show')->name('show');
        Route::get('/{absensi}/edit',    'AbsensiController@edit')->name('edit');
        Route::put('/{absensi}',         'AbsensiController@update')->name('update');
        Route::delete('/{absensi}',      'AbsensiController@destroy')->name('destroy');
    });

    // ─── Santri ───────────────────────────────────────────────────────
    Route::prefix('/santri')->name('santri.')->group(function () {
        Route::get('/',                   'SantriController@index')->name('index');
        Route::get('/create',             'SantriController@create')->name('create');
        Route::post('/',                  'SantriController@store')->name('store');
        Route::get('/{santri}',           'SantriController@show')->name('show');
        Route::get('/{santri}/edit',      'SantriController@edit')->name('edit');
        Route::put('/{santri}',           'SantriController@update')->name('update');
        Route::delete('/{santri}',        'SantriController@destroy')->name('destroy');
        Route::get('/export/excel',       'SantriController@export')->name('export');
        Route::post('/import',            'SantriController@import')->name('import');
        Route::get('/export/template',    'SantriController@templateImport')->name('template');
    });

    // ─── Wilayah (Admin + semua level daerah/desa) ────────────────────
    Route::middleware('auth')->prefix('/wilayah')->name('wilayah.')->group(function () {

        // Daerah — hanya admin
        Route::middleware('role:super_admin,admin')->prefix('/daerah')->name('daerah.')->group(function () {
            Route::get('/', 'Wilayah\DaerahController@index')->name('index');
            Route::post('/', 'Wilayah\DaerahController@store')->name('store');
            Route::put('/{daerah}', 'Wilayah\DaerahController@update')->name('update');
            Route::delete('/{daerah}', 'Wilayah\DaerahController@destroy')->name('destroy');
        });

        // Desa — admin + daerah level
        Route::middleware('role:super_admin,admin,ketua_daerah,sekretaris_daerah,bendahara_daerah')
            ->prefix('/desa')->name('desa.')->group(function () {
            Route::get('/', 'Wilayah\DesaController@index')->name('index');
            Route::post('/', 'Wilayah\DesaController@store')->name('store');
            Route::put('/{desa}', 'Wilayah\DesaController@update')->name('update');
            Route::delete('/{desa}', 'Wilayah\DesaController@destroy')->name('destroy');
        });

        // Kelompok — admin + daerah + desa level
        Route::middleware('role:super_admin,admin,ketua_daerah,sekretaris_daerah,bendahara_daerah,ketua_desa,sekretaris_desa,bendahara_desa')
            ->prefix('/kelompok')->name('kelompok.')->group(function () {
            Route::get('/', 'Wilayah\KelompokController@index')->name('index');
            Route::post('/', 'Wilayah\KelompokController@store')->name('store');
            Route::put('/{kelompok}', 'Wilayah\KelompokController@update')->name('update');
            Route::delete('/{kelompok}', 'Wilayah\KelompokController@destroy')->name('destroy');
        });
    });
});
