<?php

use App\Models\City;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\SearchController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ProfileDoctorController;
use App\Http\Controllers\ProfileClinicController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\RegisterDoctorController;
use App\Http\Controllers\RegisterClinicController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\PublicClinicController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PartnerAppointmentController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\PartnerPatientController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\UnavailabilityController;
use App\Http\Controllers\MedicalExpertiseController;
use App\Http\Controllers\DoctorSettingController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\ValidationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoctorClinicController;
use App\Http\Controllers\ClinicDoctorController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\PatientHistoryAttachmentController;
use App\Http\Controllers\ContextDoctorController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\SkinAnalysisController;
use App\Http\Controllers\PaymentLinkController;
use App\Http\Controllers\PaymentReturnController;

use App\Http\Controllers\ClinicAddressController;
use App\Http\Controllers\ClinicScheduleController;
use App\Http\Controllers\ClinicAppointmentController;
use App\Http\Controllers\SymptomDirectoryController;
use App\Http\Controllers\AppointmentStateController;
use App\Http\Controllers\AppointmentFileController;
use App\Http\Controllers\SubscriptionController;

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\ExamAnalysisController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\IndexedSymptomController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\PromoCodeController;

use App\Http\Controllers\MedicalAnalysisController;
use App\Http\Controllers\CityController;

use App\Http\Controllers\AppointmentBookingController;
use App\Http\Controllers\NearbyDoctorsController;
use App\Http\Controllers\AppointmentClinicalController;

use Spatie\Honeypot\ProtectAgainstSpam; 
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

// URL central del DashboardController analítico
Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    //'verified',
])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('administrator.dashboard');
});

// En AppServiceProvider::boot() o RouteServiceProvider

Route::get('/', [HomeController::class, 'index'])->name('home');

// Rutas Privadas (admin)
Route::middleware(['auth', 'role:admin'])->group(function () {    
    // Listado de validaciones
    Route::get('/validation', [ValidationController::class, 'index'])->name('administrator.validation.index');
    
    // Procesar aprobación o rechazo
    Route::post('/validation/update', [ValidationController::class, 'update'])->name('administrator.validation.update');
    Route::post('/validation/notify', [ValidationController::class, 'notify'])->name('administrator.validation.notify');
    Route::get('/rethus', [\App\Http\Controllers\AdminRethusController::class, 'index'])->name('administrator.rethus.index');
    Route::post('/rethus/{doctor:id}/verify', [\App\Http\Controllers\AdminRethusController::class, 'verify'])->name('administrator.rethus.verify');
    Route::post('/rethus/{doctor:id}/mismatch', [\App\Http\Controllers\AdminRethusController::class, 'mismatch'])->name('administrator.rethus.mismatch');

    // Publicaciones de médicos: moderación (rutas con la dirección completa porque este grupo no tiene prefijo)
    Route::get('/administrator/publications', [\App\Http\Controllers\AdminPublicationController::class, 'index'])->name('administrator.publications.index');
    Route::get('/administrator/publications/{publication}', [\App\Http\Controllers\AdminPublicationController::class, 'show'])->whereNumber('publication')->name('administrator.publications.show');
    Route::post('/administrator/publications/{publication}/approve', [\App\Http\Controllers\AdminPublicationController::class, 'approve'])->whereNumber('publication')->name('administrator.publications.approve');
    Route::post('/administrator/publications/{publication}/reject', [\App\Http\Controllers\AdminPublicationController::class, 'reject'])->whereNumber('publication')->name('administrator.publications.reject');
    
    // Visualizador seguro de documentos
    Route::get('/document/view/{type}', [ValidationController::class, 'viewDocument'])->name('administrator.document.view');

    //borrar cache desde el navegador cuando este logueado con role de admin
    Route::get('/clear-cache', [AdminController::class, 'clearCache'])->name('administrator.clearcache.index'); 
    
    Route::post('/cache/cities/clear', [CityController::class, 'clearCache'])->name('administrator.cache.city');

    // Rutas protegidas de administración
    Route::resource('administrator/seo-sintomas', IndexedSymptomController::class)
    ->except(['show', 'create', 'edit'])
    ->names('administrator.symptoms');

    Route::get('/administrator/analytics', [AnalyticsController::class, 'index'])->name('administrator.analytics.index');

    // Actividad de médicos y clínicas: citas por estado, publicaciones, galería y perfil
    Route::get('/administrator/activity', [\App\Http\Controllers\Admin\PartnerActivityController::class, 'index'])->name('administrator.activity.index');

    // 1. Directorio Principal de Usuarios
    Route::get('/users', [UserManagementController::class, 'index'])
        ->name('administrator.users.index');
    
    // 2. Switch de activación/suspensión urgente
    Route::patch('/users/{user}/toggle', [UserManagementController::class, 'toggleStatus'])
        ->name('administrator.users.toggle');
    Route::get('/users/{user}/courtesy', [\App\Http\Controllers\Admin\UserCourtesyController::class, 'create'])->name('administrator.users.courtesy.create');
    Route::post('/users/{user}/courtesy', [\App\Http\Controllers\Admin\UserCourtesyController::class, 'store'])->name('administrator.users.courtesy.store');
    Route::get('/users/{user}/courtesy/revoke', [\App\Http\Controllers\Admin\UserCourtesyController::class, 'revokeCreate'])->name('administrator.users.courtesy.revoke');
    Route::post('/users/{user}/courtesy/revoke', [\App\Http\Controllers\Admin\UserCourtesyController::class, 'revokeStore'])->name('administrator.users.courtesy.revoke.store');
    
    // 3. Disparador manual de recuperación de contraseña
    Route::post('/users/{user}/reset-password', [UserManagementController::class, 'sendResetLink'])
        ->name('administrator.users.reset');
    Route::post('/users/{user}/message', [\App\Http\Controllers\Admin\UserMessageController::class, 'storeUser'])->name('administrator.users.message');
    Route::get('/admin-messages', [\App\Http\Controllers\Admin\UserMessageController::class, 'index'])->name('administrator.messages.index');
    Route::get('/admin-messages/create', [\App\Http\Controllers\Admin\UserMessageController::class, 'create'])->name('administrator.messages.create');
    Route::post('/admin-messages', [\App\Http\Controllers\Admin\UserMessageController::class, 'storeBulk'])->name('administrator.messages.store');
    Route::post('/admin-messages/settings', [\App\Http\Controllers\Admin\UserMessageController::class, 'saveSettings'])->name('administrator.messages.settings');

    // Rutas para la creación de administradores del staff
    Route::get('/users/create-admin', [UserManagementController::class, 'createAdmin'])->name('administrator.users.createAdmin');
    Route::post('/users/create-admin', [UserManagementController::class, 'storeAdmin'])->name('administrator.users.storeAdmin');

    Route::get('/medical-exams', [ExamAnalysisController::class, 'index'])->name('administrator.exams.index');    
    Route::post('/admin/exams/{medicalAnalysis:id}/resend', [ExamAnalysisController::class, 'resend'])->name('administrator.exams.resend');
    Route::patch('/admin/exams/{examAnalysis:id}/toggle', [ExamAnalysisController::class, 'toggleStatus'])->name('administrator.exams.toggle');
    Route::delete('/administrator/medical-analyses/{analysis:id}', [MedicalAnalysisController::class, 'destroy'])->name('administrator.exams.destroy');

    Route::get('/admin/settings', [SettingController::class, 'index'])->name('administrator.settings.index');
    Route::put('/admin/settings', [SettingController::class, 'update'])->name('administrator.settings.update');
    Route::get('/admin/ai-chat', [\App\Http\Controllers\Admin\AiChatSettingController::class, 'index'])->name('administrator.ai-chat.index');
    Route::put('/admin/ai-chat', [\App\Http\Controllers\Admin\AiChatSettingController::class, 'update'])->name('administrator.ai-chat.update');
    Route::get('/admin/ai-brief', [\App\Http\Controllers\Admin\AiBriefSettingController::class, 'index'])->name('administrator.ai-brief.index');
    Route::put('/admin/ai-brief', [\App\Http\Controllers\Admin\AiBriefSettingController::class, 'update'])->name('administrator.ai-brief.update');
    Route::get('/admin/appointment-sms', [\App\Http\Controllers\Admin\AppointmentSmsSettingController::class, 'index'])->name('administrator.appointment-sms.index');
    Route::put('/admin/appointment-sms', [\App\Http\Controllers\Admin\AppointmentSmsSettingController::class, 'update'])->name('administrator.appointment-sms.update');
    Route::get('/admin/booking-settings', [\App\Http\Controllers\Admin\BookingSettingController::class, 'index'])->name('administrator.booking-settings.index');
    Route::put('/admin/booking-settings', [\App\Http\Controllers\Admin\BookingSettingController::class, 'update'])->name('administrator.booking-settings.update');
    Route::get('/admin/questions', [\App\Http\Controllers\Admin\QuestionSettingController::class, 'index'])->name('administrator.questions.index');
    Route::put('/admin/questions', [\App\Http\Controllers\Admin\QuestionSettingController::class, 'update'])->name('administrator.questions.update');
    Route::get('/admin/questions/queue', [\App\Http\Controllers\Admin\QuestionModerationController::class, 'index'])->name('administrator.questions.queue');
    Route::post('/admin/questions/{question}/approve', [\App\Http\Controllers\Admin\QuestionModerationController::class, 'approve'])->whereNumber('question')->middleware('throttle:60,1')->name('administrator.questions.approve');
    Route::post('/admin/questions/{question}/reject', [\App\Http\Controllers\Admin\QuestionModerationController::class, 'reject'])->whereNumber('question')->middleware('throttle:60,1')->name('administrator.questions.reject');
    Route::post('/admin/questions/{question}/reopen', [\App\Http\Controllers\Admin\QuestionModerationController::class, 'reopen'])->whereNumber('question')->middleware('throttle:60,1')->name('administrator.questions.reopen');
    Route::post('/admin/questions/{question}/reassign', [\App\Http\Controllers\Admin\QuestionModerationController::class, 'reassign'])->whereNumber('question')->middleware('throttle:60,1')->name('administrator.questions.reassign');
    Route::post('/admin/questions/answers/{answer}/hide', [\App\Http\Controllers\Admin\QuestionModerationController::class, 'hideAnswer'])->whereNumber('answer')->middleware('throttle:60,1')->name('administrator.questions.answers.hide');
    Route::post('/admin/questions/answers/{answer}/unhide', [\App\Http\Controllers\Admin\QuestionModerationController::class, 'unhideAnswer'])->whereNumber('answer')->middleware('throttle:60,1')->name('administrator.questions.answers.unhide');
    Route::get('/admin/appointments-review', [\App\Http\Controllers\Admin\AppointmentReviewController::class, 'index'])->name('administrator.appointments-review.index');
    Route::get('/admin/patient-profile', [\App\Http\Controllers\Admin\PatientProfileSettingController::class, 'index'])->name('administrator.patient-profile.index');
    Route::put('/admin/patient-profile', [\App\Http\Controllers\Admin\PatientProfileSettingController::class, 'update'])->name('administrator.patient-profile.update');
    Route::get('/admin/contact', [UserManagementController::class, 'contactMessages'])->name('administrator.contact.index');
    Route::delete('/admin/contact/{id}/delete', [UserManagementController::class, 'destroyContact'])->name('administrator.contact.destroy');
    Route::post('/admin/contact/{id}/reply', \App\Http\Controllers\Admin\ContactReplyController::class)->middleware('throttle:20,1')->name('administrator.contact.reply');
    Route::get('/admin/doctor-messages', [\App\Http\Controllers\Admin\DoctorContactModerationController::class, 'index'])->name('administrator.doctor-messages.index');
    Route::post('/admin/doctor-messages/{message}/approve', [\App\Http\Controllers\Admin\DoctorContactModerationController::class, 'approve'])->whereNumber('message')->middleware('throttle:30,1')->name('administrator.doctor-messages.approve');
    Route::delete('/admin/doctor-messages/{message}', [\App\Http\Controllers\Admin\DoctorContactModerationController::class, 'discard'])->whereNumber('message')->middleware('throttle:30,1')->name('administrator.doctor-messages.discard');

    Route::get('/administrator/payouts', [\App\Http\Controllers\Admin\PayoutController::class, 'index'])->name('administrator.payouts.index');
    Route::get('/administrator/payouts/export', [\App\Http\Controllers\Admin\PayoutController::class, 'export'])->name('administrator.payouts.export');
    Route::post('/administrator/payouts/{payout}/mark-paid', [\App\Http\Controllers\Admin\PayoutController::class, 'markPaid'])->name('administrator.payouts.mark-paid');
    Route::get('/administrator/payouts/batches', [\App\Http\Controllers\Admin\PayoutBatchController::class, 'index'])->name('administrator.payouts.batches.index');
    Route::post('/administrator/payouts/batches', [\App\Http\Controllers\Admin\PayoutBatchController::class, 'store'])->name('administrator.payouts.batches.store');
    Route::get('/administrator/payouts/batches/{batch}', [\App\Http\Controllers\Admin\PayoutBatchController::class, 'show'])->name('administrator.payouts.batches.show');
    Route::post('/administrator/payouts/batches/{batch}/approve', [\App\Http\Controllers\Admin\PayoutBatchController::class, 'approve'])->name('administrator.payouts.batches.approve');
    Route::post('/administrator/payouts/batches/{batch}/cancel', [\App\Http\Controllers\Admin\PayoutBatchController::class, 'cancel'])->name('administrator.payouts.batches.cancel');
    Route::post('/administrator/payouts/batches/{batch}/lines/{payout}/release', [\App\Http\Controllers\Admin\PayoutBatchController::class, 'release'])->name('administrator.payouts.batches.release');
    Route::post('/administrator/payouts/batches/{batch}/pay', [\App\Http\Controllers\Admin\PayoutBatchController::class, 'pay'])->name('administrator.payouts.batches.pay');
    Route::get('/administrator/payouts/reports/{report}/download', [\App\Http\Controllers\Admin\PayoutBatchController::class, 'downloadReport'])->name('administrator.payouts.reports.download');
    Route::post('/administrator/payouts/reports/{report}/resend', [\App\Http\Controllers\Admin\PayoutBatchController::class, 'resendReport'])->name('administrator.payouts.reports.resend');
    Route::post('/administrator/payouts/batches/{batch}/account/reveal', [\App\Http\Controllers\Admin\PayoutBatchController::class, 'revealAccount'])->middleware('throttle:20,60')->name('administrator.payouts.batches.account.reveal');
    Route::post('/administrator/payouts/batches/{batch}/account/verify', [\App\Http\Controllers\Admin\PayoutBatchController::class, 'verifyAccount'])->name('administrator.payouts.batches.account.verify');
    Route::get('/administrator/commissions', [\App\Http\Controllers\Admin\SpecialCommissionController::class, 'index'])->name('administrator.commissions.index');
    Route::get('/administrator/commissions/history', [\App\Http\Controllers\Admin\SpecialCommissionController::class, 'history'])->name('administrator.commissions.history');
    Route::put('/administrator/commissions/{type}/{id}', [\App\Http\Controllers\Admin\SpecialCommissionController::class, 'update'])->where('type', 'doctor|clinic')->where('id', '[0-9]+')->middleware('throttle:30,1')->name('administrator.commissions.update');

    Route::get('/administrator/refunds', [AdminController::class, 'refunds'])->name('administrator.refunds.index');
    Route::get('/administrator/access-log', [\App\Http\Controllers\AccessLogController::class, 'admin'])->name('administrator.access-log.index');
    Route::get('/administrator/review-reports', [\App\Http\Controllers\Admin\ReviewReportAdminController::class, 'index'])->name('administrator.review-reports.index');
    Route::post('/administrator/review-reports/{review}/resolve', [\App\Http\Controllers\Admin\ReviewReportAdminController::class, 'resolve'])->whereNumber('review')->middleware('throttle:60,1')->name('administrator.review-reports.resolve');
    Route::post('/administrator/review-reports/{review}/restore', [\App\Http\Controllers\Admin\ReviewReportAdminController::class, 'restore'])->whereNumber('review')->middleware('throttle:60,1')->name('administrator.review-reports.restore');
    Route::get('/administrator/plan-refunds', [\App\Http\Controllers\Admin\PlanRefundController::class, 'index'])->name('administrator.plan-refunds.index');
    Route::post('/administrator/plan-refunds/{payment}/refund', [\App\Http\Controllers\Admin\PlanRefundController::class, 'refund'])->name('administrator.plan-refunds.refund');
    Route::post('/administrator/refunds/{refund}/mark-done', [AdminController::class, 'markRefundDone'])->name('administrator.refunds.mark-done');
    Route::delete('/administrator/users/{user}/delete', [UserManagementController::class, 'destroy'])->name('administrator.users.destroy');

    // planes-admin: editar planes (precios, cupos, publicaciones, funciones)
    Route::get('/administrator/plans', [\App\Http\Controllers\Admin\PlanAdminController::class, 'index'])->name('administrator.plans.index');
    Route::get('/administrator/plans/{plan}/edit', [\App\Http\Controllers\Admin\PlanAdminController::class, 'edit'])->whereNumber('plan')->name('administrator.plans.edit');
    Route::put('/administrator/plans/{plan}', [\App\Http\Controllers\Admin\PlanAdminController::class, 'update'])->whereNumber('plan')->middleware('throttle:30,1')->name('administrator.plans.update');

    Route::resource('administrator/promo-codes', PromoCodeController::class)
    ->names([
        'index'   => 'administrator.promo-codes.index',
        'create'  => 'administrator.promo-codes.create',
        'store'   => 'administrator.promo-codes.store',
        'edit'    => 'administrator.promo-codes.edit',
        'update'  => 'administrator.promo-codes.update',
        'destroy' => 'administrator.promo-codes.destroy',
    ])
    ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
});

// Rutas Privadas (medical partner)
Route::middleware(['auth', 'role:doctor'])->group(function () {    
    Route::get('/partner/settings', [DoctorSettingController::class, 'edit'])->name('partner.settings.edit');
    Route::put('/partner/settings', [DoctorSettingController::class, 'update'])->name('partner.settings.update');

    // Publicaciones del médico
    Route::get('/partner/publications', [\App\Http\Controllers\PartnerPublicationController::class, 'index'])->name('partner.publications.index');
    Route::get('/partner/publications/create', [\App\Http\Controllers\PartnerPublicationController::class, 'create'])->name('partner.publications.create');
    Route::post('/partner/publications', [\App\Http\Controllers\PartnerPublicationController::class, 'store'])->middleware('throttle:20,1')->name('partner.publications.store');
    Route::get('/partner/publications/{publication}/edit', [\App\Http\Controllers\PartnerPublicationController::class, 'edit'])->name('partner.publications.edit');
    Route::put('/partner/publications/{publication}', [\App\Http\Controllers\PartnerPublicationController::class, 'update'])->middleware('throttle:20,1')->name('partner.publications.update');
    Route::patch('/partner/publications/{publication}/hide', [\App\Http\Controllers\PartnerPublicationController::class, 'hide'])->name('partner.publications.hide');
    Route::patch('/partner/publications/{publication}/unhide', [\App\Http\Controllers\PartnerPublicationController::class, 'unhide'])->name('partner.publications.unhide');
    Route::delete('/partner/publications/{publication}', [\App\Http\Controllers\PartnerPublicationController::class, 'destroy'])->name('partner.publications.destroy');
    Route::get('/partner/questions', [\App\Http\Controllers\PartnerQuestionController::class, 'index'])->name('partner.questions.index');
    Route::get('/partner/questions/{question}', [\App\Http\Controllers\PartnerQuestionController::class, 'show'])->whereNumber('question')->name('partner.questions.show');
    Route::post('/partner/questions/{question}/answer', [\App\Http\Controllers\PartnerQuestionController::class, 'answer'])->whereNumber('question')->middleware('throttle:20,1')->name('partner.questions.answer');
    Route::put('/partner/questions/answers/{answer}', [\App\Http\Controllers\PartnerQuestionController::class, 'update'])->whereNumber('answer')->middleware('throttle:20,1')->name('partner.questions.answers.update');
    Route::delete('/partner/questions/answers/{answer}', [\App\Http\Controllers\PartnerQuestionController::class, 'destroy'])->whereNumber('answer')->middleware('throttle:20,1')->name('partner.questions.answers.destroy');

    // Mis liquidaciones (médico)
    Route::get('/partner/payouts', [\App\Http\Controllers\PartnerPayoutController::class, 'index'])->name('partner.payouts.index');
    Route::get('/partner/payouts/{report}/download', [\App\Http\Controllers\PartnerPayoutController::class, 'download'])->name('partner.payouts.download');
    Route::put('/partner/payouts/bank', [\App\Http\Controllers\PartnerPayoutController::class, 'saveAccount'])->middleware('throttle:10,60')->name('partner.payouts.bank');

    // Ver y editar el perfil
    Route::get('/partner/profile', [ProfileDoctorController::class, 'edit'])->name('partner.profile.edit');
    Route::put('/partner/profile', [ProfileDoctorController::class, 'update'])->name('partner.profile.update');
    Route::get('/partner/profile/rethus', [\App\Http\Controllers\PartnerRethusController::class, 'show'])->name('partner.rethus.show');
    Route::post('/partner/profile/rethus/request', [\App\Http\Controllers\PartnerRethusController::class, 'request'])->middleware('throttle:6,1')->name('partner.rethus.request');
    Route::get('/partner/profile/signature', [\App\Http\Controllers\PartnerSignatureController::class, 'show'])->name('partner.signature.show');
    Route::get('/partner/profile/signature/image', [\App\Http\Controllers\PartnerSignatureController::class, 'image'])->name('partner.signature.image');
    Route::post('/partner/profile/signature', [\App\Http\Controllers\PartnerSignatureController::class, 'store'])->middleware('throttle:10,1')->name('partner.signature.store');
    Route::post('/partner/profile/plan', [PlanController::class, 'update'])->name('partner.profile.plan.update');    
            

    // Gestión de Sedes
    Route::get('/partner/addresses', [AddressController::class, 'index'])->name('partner.addresses.index');
    Route::get('/partner/addresses/create', [AddressController::class, 'create'])->name('partner.addresses.create');
    Route::post('/partner/addresses', [AddressController::class, 'store'])->name('partner.addresses.store');
    Route::put('/partner/addresses/{address}', [AddressController::class, 'update'])->name('partner.addresses.update');
    Route::delete('/partner/addresses/{address}', [AddressController::class, 'destroy'])->name('partner.addresses.destroy');
    Route::get('/partner/addresses/{address}/edit', [AddressController::class, 'edit'])->name('partner.addresses.edit');
    
    // Ver el listado y formulario de horarios de una sede
    Route::get('/partner/addresses/{address}/schedules', [ScheduleController::class, 'index'])->name('partner.schedules.index');
    Route::get('/partner/addresses/{address}/schedules/edit', [ScheduleController::class, 'edit'])->name('partner.schedules.edit');
    Route::put('/partner/addresses/{address}/schedules/update', [ScheduleController::class, 'update'])->name('partner.schedules.update');
    
    // Guardar el horario
    Route::post('/partner/schedules', [ScheduleController::class, 'store'])->name('partner.schedules.store');
    Route::delete('/partner/schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('partner.schedules.destroy');

    Route::get('/partner/appointments', [PartnerAppointmentController::class, 'index'])->name('partner.appointments.index');
    Route::patch('/partner/appointments/{appointment}/complete', [PartnerAppointmentController::class, 'complete'])->name('partner.appointments.complete');
    Route::patch('/partner/appointments/{appointment}/cancel', [PartnerAppointmentController::class, 'cancel'])->name('partner.appointments.cancel');
    Route::delete('/partner/appointments/{appointment}', [PartnerAppointmentController::class, 'destroy'])->name('partner.appointments.destroy');

    Route::patch('/partner/addresses/{address}/status', [AddressController::class, 'toggleStatus'])->name('partner.addresses.status.toggle');

    // ========================================================
    // BLOQUEOS TEMPORALES Y MANEJO DE AUSENCIAS
    // ========================================================
    Route::get('/partner/unavailabilities', [UnavailabilityController::class, 'index'])->name('partner.unavailabilities.index');
    Route::post('/partner/unavailabilities', [UnavailabilityController::class, 'store'])->name('partner.unavailabilities.store');
    Route::delete('/partner/unavailabilities/{unavailability}', [UnavailabilityController::class, 'destroy'])->name('partner.unavailabilities.destroy');

    // ========================================================
    // EXPEDIENTES DE PACIENTES E HISTORIAL MÉDICO
    // ========================================================
    //buscador de pacientes
    Route::get('/partner/patients', [PartnerPatientController::class, 'index'])->name('partner.patients.index');
    Route::get('/partner/access-log', [\App\Http\Controllers\AccessLogController::class, 'doctor'])->name('partner.access-log.index');
    //vista detallada del paciente
    Route::get('partner/patients/{id}/{reference?}', [PartnerPatientController::class, 'show'])->name('partner.patients.show');

    //AI Scribe: subir audio de la consulta para transcribir y estructurar
    Route::post('partner/patients/{id}/consultation-audio', [PartnerPatientController::class, 'uploadConsultationAudio'])->name('partner.patients.consultation-audio.upload');
    //AI Scribe: consultar estado del procesamiento (polling)
    Route::get('partner/consultation-audio/{jobToken}/status', [PartnerPatientController::class, 'consultationAudioStatus'])->name('partner.patients.consultation-audio.status');
    //AI Scribe: notificar que hay audio pendiente de subir por fallo de red
    Route::post('partner/patients/{id}/consultation-audio/notify-pending', [PartnerPatientController::class, 'notifyPendingAudio'])->name('partner.patients.consultation-audio.notify-pending');
    Route::post('partner/patients/{id}/consultation-audio/consent', [PartnerPatientController::class, 'confirmRecordingConsent'])->middleware('throttle:30,1')->name('partner.patients.consultation-audio.consent');

    // Vista para seleccionar el nuevo horario

    // Acción para procesar el cambio
    Route::post('/partner/patients/{patient}/update-condition', [PartnerPatientController::class, 'updateCondition'])
    ->name('partner.patients.update-condition');
    Route::post('/partner/patients/{patient}/allergies', [PartnerPatientController::class, 'storeAllergy'])
    ->name('partner.patients.store-allergy');
    Route::post('/partner/patients/{patient}/surgeries', [PartnerPatientController::class, 'storeSurgery'])
    ->name('partner.patients.store-surgery');
    Route::post('/partner/patients/{patient}/family-histories', [PartnerPatientController::class, 'storeFamilyHistory'])
    ->name('partner.patients.store-family-history');

    // ========================================================
    // SINTOMATOLOGÍAS E INDEXACIÓN DE ENFERMEDADES (SINTOMAS)
    // ========================================================
    // Listado principal (Index)
    Route::get('/partner/expertises', [MedicalExpertiseController::class, 'index'])->name('partner.expertises.index');
    // Procesar el guardado del formulario (Store)
    Route::post('/partner/expertises', [MedicalExpertiseController::class, 'store'])->name('partner.expertises.store');
    // Formulario de edición (Edit)
    Route::get('/partner/expertises/{expertise}/edit', [MedicalExpertiseController::class, 'edit'])->name('partner.expertises.edit');
    // Procesar la actualización (Update)
    Route::put('/partner/expertises/{expertise}', [MedicalExpertiseController::class, 'update'])->name('partner.expertises.update');
    // Eliminar un registro (Destroy)
    Route::delete('/partner/expertises/{expertise}', [MedicalExpertiseController::class, 'destroy'])->name('partner.expertises.destroy');    

    

    // Bandeja de clínicas vinculadas para el médico
    Route::get('clinics', [DoctorClinicController::class, 'index'])->name('partner.doctor_clinics.index');
    
    // Procesos de aceptación o desvinculación voluntaria
    Route::patch('clinics/{clinic}/accept', [DoctorClinicController::class, 'accept'])->name('partner.doctor_clinics.accept');
    Route::delete('clinics/{clinic}/reject', [DoctorClinicController::class, 'reject'])->name('partner.doctor_clinics.reject');

    // Para implementar el Selector de Contexto / Switch de Entorno (particular/clinica)
    Route::post('/context/switch', [ContextDoctorController::class, 'switchContext'])->name('doctor.context.switch');
});

// Grupo exclusivo para la administración de nóminas de centros médicos
Route::middleware(['auth', 'role:clinic'])->group(function () {    
    // Ver y editar el perfil
    Route::get('/clinic/partner/profile', [ProfileClinicController::class, 'edit'])->name('partner.clinic.profile.edit');
    Route::put('/clinic/partner/profile', [ProfileClinicController::class, 'update'])->name('partner.clinic.profile.update');

    // Ajustes de la clínica (agenda, cancelaciones, notificaciones)
    Route::get('/clinic/settings', [\App\Http\Controllers\ClinicSettingController::class, 'edit'])->name('partner.clinic.settings.edit');
    Route::put('/clinic/settings', [\App\Http\Controllers\ClinicSettingController::class, 'update'])->name('partner.clinic.settings.update');

    // Mis liquidaciones (clínica)
    Route::get('/clinic/payouts', [\App\Http\Controllers\PartnerPayoutController::class, 'index'])->name('partner.clinic.payouts.index');
    Route::get('/clinic/payouts/{report}/download', [\App\Http\Controllers\PartnerPayoutController::class, 'download'])->name('partner.clinic.payouts.download');
    Route::put('/clinic/payouts/bank', [\App\Http\Controllers\PartnerPayoutController::class, 'saveAccount'])->middleware('throttle:10,60')->name('partner.clinic.payouts.bank');

    Route::get('/clinic/doctors', [ClinicDoctorController::class, 'index'])->name('partner.clinic.doctors.index');
    Route::get('/clinic/patients', [\App\Http\Controllers\ClinicPatientController::class, 'index'])->name('partner.clinic.patients.index');
    Route::post('/clinic/doctors', [ClinicDoctorController::class, 'store'])->name('partner.clinic.doctors.store');
    Route::patch('/clinic/doctors/{doctor}/toggle', [ClinicDoctorController::class, 'toggleStatus'])->name('partner.clinic.doctors.toggle');
    Route::delete('/clinic/doctors/{doctor}', [ClinicDoctorController::class, 'destroy'])->name('partner.clinic.doctors.destroy');
    Route::post('/clinic/doctors/{doctor}/resend-invitation', [ClinicDoctorController::class, 'resendInvitation'])->name('partner.clinic.doctors.resend-invitation');

    // 👇 EXTENSIÓN PREMIUM: Módulo Core de Sedes Institucionales (Addresses)
    Route::get('/clinic/addresses', [ClinicAddressController::class, 'index'])->name('partner.clinic.addresses.index');
    Route::post('/clinic/addresses', [ClinicAddressController::class, 'store'])->name('partner.clinic.addresses.store');
    Route::patch('/clinic/addresses/{address}/toggle', [ClinicAddressController::class, 'toggleStatus'])->name('partner.clinic.addresses.toggle');
    Route::delete('/clinic/addresses/{address}', [ClinicAddressController::class, 'destroy'])->name('partner.clinic.addresses.destroy');
    

    // Módulo Core: Horarios de Atención Semanales y Disponibilidad (Schedules)
    Route::get('/clinic/schedules', [ClinicScheduleController::class, 'index'])->name('partner.clinic.schedules.index');
    Route::post('/clinic/schedules', [ClinicScheduleController::class, 'store'])->name('partner.clinic.schedules.store');
    Route::delete('/clinic/schedules/{schedule}', [ClinicScheduleController::class, 'destroy'])->name('partner.clinic.schedules.destroy');

    // Ruta dinámica para procesar la cancelación desde la modal interactiva de Alpine
    Route::post('/clinic/appointments/{id}/cancel', [ClinicAppointmentController::class, 'cancel'])->name('partner.clinic.appointments.cancel');

    // Cambiar médico: reasignar una cita a otro médico de la clínica (misma fecha, hora, sede y servicio)
    Route::get('/clinic/appointments/{id}/doctor-options', [ClinicAppointmentController::class, 'doctorOptions'])->name('partner.clinic.appointments.doctor-options');
    Route::post('/clinic/appointments/{id}/change-doctor', [ClinicAppointmentController::class, 'changeDoctor'])->name('partner.clinic.appointments.change-doctor');

    // API Interna para carga dinámica de ciudades DIVIPOLA

    Route::get('/clinic/appointments', [ClinicAppointmentController::class, 'index'])->name('partner.clinic.appointments.index');
});

// Rutas Privadas (patient)
Route::middleware(['auth', 'role:patient'])->group(function () {        
    Route::get('/patient/patient-identification', [PatientController::class, 'index'])->name('patient.patient-identification.index');
    Route::put('/patient/patient-identification/{patient}', [PatientController::class, 'update'])->name('patient.patient-identification.update');
    Route::get('/patient/appointments', [PatientController::class, 'appointments'])->name('patient.appointments.index');
    Route::get('/patient/certificates/{certificate}/download', [\App\Http\Controllers\PatientCertificateController::class, 'download'])->name('patient.certificates.download');
    Route::get('/patient/appointments/{appointment}/reschedule/slots', [PatientController::class, 'rescheduleSlots'])->name('patient.appointments.reschedule.slots');
    Route::get('/patient/allergies', [PatientController::class, 'indexAllergy'])->name('patient.allergies.index');
    Route::get('/patient/history', [PatientController::class, 'history'])->name('patient.history.index');
    Route::post('/patient/history-attachments', [PatientHistoryAttachmentController::class, 'store'])->name('patient.attachments.store');
    Route::get('/patient/history-attachments/{attachment}/view', [PatientHistoryAttachmentController::class, 'viewHistoryAttachment'])->name('patient.attachments.view');
    Route::delete('/patient/history-attachments/{attachment}', [PatientHistoryAttachmentController::class, 'destroy'])->name('patient.attachments.destroy');
    Route::get('/patient/surgeries', [PatientController::class, 'surgeries'])->name('patient.surgeries.index');
    Route::post('/patient/surgeries', [PatientController::class, 'storeSurgery'])->name('patient.surgeries.store');
    Route::get('/patient/surgeries/{surgery}/edit', [PatientController::class, 'editSurgery'])->name('patient.surgeries.edit');
    Route::put('/patient/surgeries/{surgery}', [PatientController::class, 'updateSurgery'])->name('patient.surgeries.update');
    Route::delete('/patient/surgeries/{surgery}', [PatientController::class, 'destroySurgery'])->name('patient.surgeries.destroy');
    Route::post('/patient/{id}/allergies', [PatientController::class, 'storeAllergy'])->name('patient.allergies.store');
    Route::delete('/patient/allergies/{allergy}', [PatientController::class, 'destroyAllergy'])->name('patient.allergies.destroy');
    Route::get('/patient/family-history', [PatientController::class, 'indexFamilyHistory'])->name('patient.family-history.index');
    Route::post('/patient/family-history', [PatientController::class, 'storeFamilyHistory'])->name('patient.family-history.store');
    Route::delete('/patient/family-history/{id}', [PatientController::class, 'destroyFamilyHistory'])->name('patient.family-history.destroy');

    Route::get('/patient/medications', [PatientController::class, 'indexMedication'])->name('patient.medications.index');

    Route::post('/patient/medications', [PatientController::class, 'storeMedication'])->name('patient.medications.store');
    Route::put('/patient/medications/{medication}', [PatientController::class, 'updateMedication'])->name('patient.medications.update');
    
    Route::get('/patient/pdf/clinical-history/{patient}', [PatientController::class, 'downloadClinicalHistory'])->name('patient.pdf.clinical-history');
    // Vista de solo lectura de la historia clínica oficial del paciente
    Route::get('/patient/clinical-history', [PatientController::class, 'clinicalHistory'])->name('patient.clinical-history.index');

    // Reagendamiento estricto controlado por el paciente (NUEVO CONTROLADOR)
    Route::put('/appointments/{appointment}/reschedule', [PatientController::class, 'reschedule'])->name('patient.appointments.reschedule');

    // Ruta para que el paciente ejecute la cancelación desde la web
    Route::post('/patient/appointments/{id}/cancel', [PatientController::class, 'cancelWeb'])->name('patient.appointments.cancel');

    // Olvidar una reserva en curso sin pagar (libera el turno, sin correos)
    Route::post('/appointments/{id}/discard', [\App\Http\Controllers\PendingBookingController::class, 'discard'])->name('appointments.discard');

    // Ruta de la sala de espera para el paciente
    
    Route::get('/payments', [PatientController::class, 'payments'])->name('patient.payments.index');
    Route::get('/patient/access-log', [\App\Http\Controllers\AccessLogController::class, 'mine'])->name('patient.access-log.index');
    Route::get('/patient/consents', [\App\Http\Controllers\PatientConsentController::class, 'index'])->name('patient.consents.index'); // consentimientos-base
    Route::post('/patient/consents/{consent}/revoke', [\App\Http\Controllers\PatientConsentController::class, 'revoke'])->middleware('throttle:20,1')->name('patient.consents.revoke');
    Route::post('/patient/profile/{section}/none', [\App\Http\Controllers\PatientProfileController::class, 'declare'])->middleware('throttle:30,1')->name('patient.profile.declare');
    Route::delete('/patient/profile/{section}/none', [\App\Http\Controllers\PatientProfileController::class, 'undeclare'])->middleware('throttle:30,1')->name('patient.profile.undeclare');
    // informe clínico con IA del paciente (fase 3b)
    Route::get('/patient/ai-report', [\App\Http\Controllers\PatientAiReportController::class, 'show'])->name('patient.ai-report.show');
    Route::post('/patient/ai-report/accept', [\App\Http\Controllers\PatientAiReportController::class, 'accept'])->middleware('throttle:10,1')->name('patient.ai-report.accept');
    Route::post('/patient/ai-report/sharing', [\App\Http\Controllers\PatientAiReportController::class, 'sharing'])->middleware('throttle:20,1')->name('patient.ai-report.sharing');
    Route::post('/patient/ai-report/refresh', [\App\Http\Controllers\PatientAiReportController::class, 'refresh'])->middleware('throttle:10,1')->name('patient.ai-report.refresh');
    Route::post('/patient/ai-report/withdraw', [\App\Http\Controllers\PatientAiReportController::class, 'withdraw'])->middleware('throttle:10,1')->name('patient.ai-report.withdraw');
    // archivos de Registros Clínicos en el informe con IA (fase 4b)
    Route::post('/patient/ai-report/files/accept', [\App\Http\Controllers\PatientAiReportController::class, 'acceptFiles'])->middleware('throttle:10,1')->name('patient.ai-report.files.accept');
    Route::post('/patient/ai-report/files/withdraw', [\App\Http\Controllers\PatientAiReportController::class, 'withdrawFiles'])->middleware('throttle:10,1')->name('patient.ai-report.files.withdraw');
    Route::post('/patient/ai-report/files/{attachment}', [\App\Http\Controllers\PatientAiReportController::class, 'toggleFile'])->whereNumber('attachment')->middleware('throttle:30,1')->name('patient.ai-report.files.toggle');
    Route::get('/patient/ai-chats', [\App\Http\Controllers\AiChatPatientController::class, 'index'])->name('patient.ai-chats.index');
    Route::get('/payments/{appointment}/receipt', [PatientController::class, 'downloadReceipt'])->name('patient.payments.receipt');
});

Route::middleware(['auth', 'role:doctor|clinic'])->group(function () {    
    // agendar cita medica por parte del doctor, clinica tipo (SPA)
    Route::get('/partner/booking', [AppointmentBookingController::class, 'create'])->name('partner.booking.create');
    // Endpoints asíncronos para guardar y limpiar el estado de la sesión
    Route::post('/partner/booking/session-update', [AppointmentBookingController::class, 'updateSession'])->name('partner.booking.session.update');
    Route::post('/partner/booking/session-clear', [AppointmentBookingController::class, 'clearSession'])->name('partner.booking.session.clear');
    Route::post('/booking/search-patient', [AppointmentBookingController::class, 'searchPatient'])->name('partner.booking.search_patient');

    Route::get('/partner/booking/options', [AppointmentBookingController::class, 'options'])->name('partner.booking.options');
    Route::get('/partner/booking/services', [AppointmentBookingController::class, 'services'])->name('partner.booking.services');
    Route::get('/partner/booking/calendar', [AppointmentBookingController::class, 'calendar'])->name('partner.booking.calendar');
    Route::get('/partner/booking/slots', [AppointmentBookingController::class, 'slots'])->name('partner.booking.slots');
    Route::post('/partner/booking', [AppointmentBookingController::class, 'store'])->middleware('throttle:20,1')->name('partner.booking.store');
    Route::post('/partner/appointments/{appointment}/payment-link/resend', [AppointmentBookingController::class, 'resendPaymentLink'])->middleware('throttle:6,1')->name('partner.appointments.payment-link.resend');
});

Route::middleware(['auth'])->group(function () {    
    // Vista principal de todas las notificaciones
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');

    // Acción para marcar una o todas como leídas
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
    Route::delete('/notifications/{id}/delete', [NotificationController::class, 'destroyNotification'])->name('notifications.destroy');

    // Ruta para procesar el formulario de documentos
    Route::post('/partner/verify-documents', [VerificationController::class, 'store'])->name('partner.verify.store');

    // Buscador de citas por referencia
    Route::get('/appointments/search-reference', [AppointmentController::class, 'searchByReference'])->name('appointments.search');
    
    // Ruta de actualización parcial de estado con variables en inglés
    Route::patch('/appointments/{appointment}/status', [AppointmentStateController::class, 'updateStatus'])->name('appointments.updateStatus');

    //ruta para el sdk de zoom
    Route::get('/appointments/{appointment}/room', [AppointmentController::class, 'joinRoom'])->name('appointments.room');

    Route::post('/appointments/{appointment}/start-zoom', [AppointmentController::class, 'startZoom'])->name('appointments.start-zoom');

    Route::post('/api/appointments/{appointment}/room-heartbeat', [AppointmentController::class, 'roomHeartbeat'])
    ->middleware('throttle:60,1')
    ->name('appointments.room-heartbeat'); 

    // Ruta para forzar el cierre desde el reloj de la interfaz
    Route::post('/api/appointments/{appointment}/end-zoom', [AppointmentController::class, 'forceEndMeeting']);

    Route::post('/prescriptions/{prescription}/sign', [PrescriptionController::class, 'sign'])
         ->name('prescription.sign');
    Route::get('/documents/{document}/download', [PrescriptionController::class, 'download'])
         ->name('prescription.download');  
         
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/{conversation}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/{conversation}/messages', [ChatController::class, 'send'])->name('chat.send');
    Route::get('/chat/{conversation}/poll', [ChatController::class, 'poll'])->name('chat.poll');
    Route::patch('/chat/{conversation}/status', [ChatController::class, 'updateStatus'])->name('chat.status');

    // Iniciar conversación desde perfil público
    Route::post('/chat/start', [ChatController::class, 'start'])->name('chat.start');    
    Route::get('/chat/attachment/{message}', [ChatController::class, 'attachment'])->name('chat.attachment')->middleware('auth');
    
    // para subir la galera de imagenes de la clinica o doctor
    Route::get('/partner/gallery', [GalleryController::class, 'index'])->name('partner.gallery.index');
    Route::post('/partner/gallery', [GalleryController::class, 'store'])->name('partner.gallery.store');
    Route::patch('/partner/gallery/{image}', [GalleryController::class, 'update'])->name('partner.gallery.update');
    Route::post('/partner/gallery/reorder', [GalleryController::class, 'reorder'])->name('partner.gallery.reorder');
    Route::delete('/partner/gallery/{image}', [GalleryController::class, 'destroy'])->name('partner.gallery.destroy');

    // Endpoint JSON compartido (Fetch) para el popup centrado de notas SOAP + extemporáneas
    Route::get('/appointments/{appointment}/clinical-notes', [AppointmentClinicalController::class, 'fetchNotes'])
        ->name('appointments.clinical-notes.fetch');

    // Rutas exclusivas del médico dueño de la cita para gestionar la historia clínica
    Route::prefix('partner/appointments/{appointment}/clinical-record')
        ->name('partner.appointments.clinical-record.')
        ->group(function () {
            Route::get('/', [AppointmentClinicalController::class, 'show'])->name('show');
            Route::post('/soap', [AppointmentClinicalController::class, 'storeSoap'])->name('soap.store');
            Route::post('/notes', [AppointmentClinicalController::class, 'storeExtemporaneousNote'])->name('notes.store');
            // Formular medicamentos al paciente (queda marcado con el médico y la cita)
            Route::post('/medications', [AppointmentClinicalController::class, 'storeMedication'])->middleware('throttle:30,1')->name('medications.store');
            // Certificados electrónicos (constancia de asistencia y certificado médico) emitidos por el doctor
            Route::post('/certificates', [\App\Http\Controllers\PartnerCertificateController::class, 'store'])->middleware('throttle:10,1')->name('certificates.store');
            // Incapacidad médica (reglas de fondo en CertificateIssuer + IncapacityRules)
            Route::post('/incapacities', [\App\Http\Controllers\PartnerIncapacityController::class, 'store'])->middleware('throttle:10,1')->name('incapacities.store');
            Route::get('/certificates/{certificate}/download', [\App\Http\Controllers\PartnerCertificateController::class, 'download'])->name('certificates.download');
            Route::post('/certificates/{certificate}/revoke', [\App\Http\Controllers\PartnerCertificateController::class, 'revoke'])->middleware('throttle:10,1')->name('certificates.revoke');
            Route::post('/certificates/{certificate}/resend', [\App\Http\Controllers\PartnerCertificateController::class, 'resend'])->middleware('throttle:5,1')->name('certificates.resend');
        });

    // Endpoint de búsqueda autocompletable para diagnósticos CIE-10
    Route::get('/cie10/search', [AppointmentClinicalController::class, 'searchCie10'])->name('cie10.search');
});

Route::middleware('auth')
->prefix('appointments/{appointment}/files')
->name('appointments.files.')
->group(function () {
    Route::get('/', [AppointmentFileController::class, 'index'])->name('index');
    Route::post('/', [AppointmentFileController::class, 'store'])->middleware('throttle:20,1')->name('store');
    Route::get('/{file}', [AppointmentFileController::class, 'show'])->name('show');
});

// ========================================================
// 🌍 ENDPOINTS PÚBLICOS DE CONSULTA (ACCESO LIBRE PARA LOS USUARIOS)
// ========================================================

Route::get('/contact', [ContactController::class, 'showContact'])->name('contact.show');
Route::post('/contact', [ContactController::class, 'submit'])->middleware(ProtectAgainstSpam::class)->name('contact.submit');
Route::post('/availability/notify', [ContactController::class, 'storeAvailabilityNotify'])->name('availability.notify');

Route::get('/terms', [ContactController::class, 'showTerms'])->name('terms.show');
Route::get('/privacy', [ContactController::class, 'showPrivacy'])->name('privacy.show');
Route::post('/terms/accept', [\App\Http\Controllers\TermsAcceptanceController::class, 'store'])->middleware(['auth', 'throttle:10,1'])->name('terms.accept'); // consentimientos-base
Route::get('/tratamiento-de-datos', [ContactController::class, 'showPrivacy'])->name('data-policy.show');
Route::get('/mapa-del-sitio', [\App\Http\Controllers\SiteMapController::class, 'show'])->name('site-map.show');

// Publicaciones de médicos (páginas públicas)
Route::get('/publications', [\App\Http\Controllers\PublicPublicationController::class, 'index'])->name('publications.index');
Route::get('/publications/author/{slug}', [\App\Http\Controllers\PublicPublicationController::class, 'author'])->where('slug', '[a-z0-9\-]+')->name('publications.author');
Route::get('/publications/{slug}', [\App\Http\Controllers\PublicPublicationController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('publications.show');
Route::get('/support', [ContactController::class, 'showSupport'])->name('support.show');
Route::get('/about', [ContactController::class, 'showAbout'])->name('about.show');

Route::get('/register-options', function () {
    return view('auth.register-options');
})->middleware(\App\Http\Middleware\RedirectAuthenticatedToHome::class)->name('register.options');

// Ruta para mostrar el formulario de registro de doctores (registro independiente)
Route::get('/register-partner', [RegisterDoctorController::class, 'register'])->middleware(\App\Http\Middleware\RedirectAuthenticatedToHome::class)->name('partner.register');
Route::post('/register-partner', [RegisterDoctorController::class, 'store'])->middleware(\App\Http\Middleware\RedirectAuthenticatedToHome::class)->name('partner.register.store');

// Rutas para registro/invitación de doctores a través de una clínica
// Estas rutas permiten que una clínica invite a médicos existentes o registre nuevos

// Ruta para mostrar el formulario de registro de clinicas
Route::get('/register-clinic', [RegisterClinicController::class, 'register'])->middleware(\App\Http\Middleware\RedirectAuthenticatedToHome::class)->name('clinic.register');
Route::post('/register-clinic', [RegisterClinicController::class, 'store'])->name('clinic.register.store');

Route::post('/reviews', [ReviewController::class, 'store'])->middleware(['auth', 'throttle:5,1'])->name('reviews.store');
Route::post('/reviews/{review}/report', [\App\Http\Controllers\ReviewReportController::class, 'store'])->whereNumber('review')->middleware(['auth', 'throttle:10,1'])->name('reviews.report');

Route::get('/search', [SearchController::class, 'index'])->middleware('throttle:search')->name('search');
// Asegúrate de colocarla con método GET para que la paginación funcione correctamente
Route::get('/search-by-symptom', [SearchController::class, 'searchBySymptom'])->middleware('throttle:search')->name('partner.search.symptom');
// Nueva vista dedicada al Triage Inteligente
Route::get('/search-symptom', [SearchController::class, 'searchSymptomView'])->name('search.symptom.view');

// Ruta pública unificada para perfiles de médicos y los medicos (staff) de la clínica 
Route::get('/medical-partner/{slug}', [PublicProfileController::class, 'show'])->name('partner.public.profile');

// Embudo Público: Vista intermedia de decisión de la clínica (Inmediatez vs Especialista de Turno)
//Route::get('/clinic/{slug}/specialty/{specialty_slug?}', [PublicClinicController::class, 'showClinicStaff'])->name('partner.clinic.public.decision');
Route::get('/clinic/{slug}/{specialty_slug?}', [PublicClinicController::class, 'showClinicStaff'])->name('partner.clinic.public.decision');


// Turnos libres de un día para el perfil público (no pide sesión). Reagendar y «Crear cita» usan sus propias rutas; todos salen del mismo motor (AvailabilityResolver).
Route::get('/slots', [PartnerAppointmentController::class, 'getSlots'])->name('slots.index');


Route::post('/appointments/step-two', [AppointmentController::class, 'storeStepTwo'])->name('appointments.step-two');
Route::get('/appointments/patient', [AppointmentController::class, 'patient'])->name('appointments.patient');
Route::post('/appointments/process-patient', [AppointmentController::class, 'processPatient'])->name('appointments.process-patient');
Route::get('/crear-contrasena/{token}', \App\Http\Controllers\PasswordSetupController::class)->middleware('throttle:20,1')->name('password.setup');
Route::get('/conservar-cuenta/{user}', \App\Http\Controllers\KeepAccountController::class)->middleware('throttle:20,1')->name('account.keep');
Route::get('/appointments/preview/{id}', [AppointmentController::class, 'preview'])->name('appointments.preview');
Route::post('/appointments/cancel-flow', [AppointmentController::class, 'cancelFlow'])->name('appointments.cancel-flow');
// Agregar esta ruta en tu archivo de rutas
Route::post('/appointments/promo/validate', [AppointmentController::class, 'validatePromoCode'])->name('appointments.promo.validate');

// Catálogo dinámico de servicios por sede
Route::get('/api/addresses/{address}/services', [PartnerAppointmentController::class, 'getServices'])->name('api.addresses.services');

// Vista de la tabla de precios
// planes-registro: la persona que eligió un plan de pago sin tener cuenta continúa aquí tras iniciar sesión
Route::get('/plans/continue', [\App\Http\Controllers\SubscriptionController::class, 'resume'])
    ->middleware('auth')
    ->name('plans.resume');

Route::get('/plans/show', [PlanController::class, 'showPlans'])->name('plans.index');

// Acción de seleccionar/suscribirse a un plan
Route::post('/plans/{plan}/subscribe', [SubscriptionController::class, 'show'])->name('plans.subscribe');
Route::post('/plans/{plan}/checkout', [SubscriptionController::class, 'checkout'])->name('plans.checkout');
Route::post('/webhooks/wompi', \App\Http\Controllers\PaymentWebhookController::class)->defaults('provider', 'wompi')->name('webhooks.wompi');

// routes/api.php o routes/web.php
Route::get('/departments/{department}/cities', function ($deptId) {
    return City::where('department_id', $deptId)
        ->where('state', true)
        ->orderBy('name')
        ->get(['id', 'name']);
});

// Ruta pública para que Google rastree todos tus enlaces indexables
Route::get('/sitemap.xml', [SearchController::class, 'generateSitemap'])->name('seo.sitemap');


// Ruta pública para congelar la geolocalización del paciente en la sesión de Laravel
Route::post('/api/session/location', [SearchController::class, 'saveDeviceLocationToSession'])->name('api.session.location');

//Páginas de Síntomas Indexables Automáticas

// 🔒 ÍNDICE GENERAL: Captura la raíz y carga el catálogo completo de síntomas
Route::get('/sintomas', [SymptomDirectoryController::class, 'index'])->name('symptom.index');
// LA RUTA SEO DINÁMICA: Google y los usuarios entrarán aquí
Route::get('/sintomas/{slug}', [SymptomDirectoryController::class, 'show'])->name('symptom.landing');

// Preguntas de pacientes a los médicos (fase 1: recibir la pregunta y confirmar el correo)
Route::get('/questions', [\App\Http\Controllers\QuestionController::class, 'index'])->name('questions.index');
Route::post('/questions', [\App\Http\Controllers\QuestionController::class, 'store'])->middleware(\Spatie\Honeypot\ProtectAgainstSpam::class)->name('questions.store');
Route::get('/questions/terms', [\App\Http\Controllers\QuestionController::class, 'terms'])->name('questions.terms');
Route::get('/questions/status/{token}', [\App\Http\Controllers\QuestionController::class, 'status'])->name('questions.status');
Route::post('/questions/status/{token}/confirm', [\App\Http\Controllers\QuestionController::class, 'confirm'])->middleware('throttle:10,1')->name('questions.confirm');
Route::post('/questions/status/{token}/resend', [\App\Http\Controllers\QuestionController::class, 'resend'])->middleware('throttle:5,10')->name('questions.resend');
Route::get('/questions/answered', [\App\Http\Controllers\QuestionController::class, 'answered'])->name('questions.answered');
// Debe ir DESPUÉS de las rutas de /questions/<palabra>: es la página de una pregunta respondida.
Route::get('/questions/{slug}', [\App\Http\Controllers\QuestionController::class, 'show'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('questions.show');
Route::get('/questions/followup/{followup}/unsubscribe', [\App\Http\Controllers\QuestionFollowupController::class, 'unsubscribe'])->middleware('throttle:30,1')->whereNumber('followup')->name('questions.followup.unsubscribe');

// Directorio médico de socios ordenado por planes de suscripción
Route::redirect('/medical-directory', '/search', 301)->name('medical.directory');

Route::redirect('/examenes', '/medical-analysis', 301); // módulo anterior retirado
Route::redirect('/skin-analysiss', '/skin-analysis', 301); // error de tipeo en enlaces externos (Search Console / backlinks)

// Ruta POST para procesar los múltiples archivos PDF
Route::post('/medical-analysis/process-documents', [MedicalAnalysisController::class, 'processDocuments'])
    ->name('medical-analysis.process-documents');

// Página de inicio corporativa / Landing Page
Route::get('/medical-analysis', [MedicalAnalysisController::class, 'index'])
    ->name('medical-analysis.index');

// El formulario de carga ahora es el siguiente paso
Route::get('/medical-analysis/upload', [MedicalAnalysisController::class, 'showUploadForm'])
    ->name('medical-analysis.upload');  

Route::post('/medical-analysis/before-preview', [MedicalAnalysisController::class, 'beforePreview'])
    ->name('medical-analysis.before-preview');    

Route::get('/medical-analysis/preview', [MedicalAnalysisController::class, 'preview'])
    ->name('medical-analysis.preview');

// VER INFORME COMPLETO
Route::get('/medical-analysis/report/{token}', [MedicalAnalysisController::class, 'showResult'])
    ->name('medical-analysis.show');    

Route::post('/medical-analysis/promo-codes/validate', [MedicalAnalysisController::class, 'validatePromoCode'])
    ->name('medical-analysis.promo-codes.validate');    

Route::get('/medical-analysis/payment/{token}', [MedicalAnalysisController::class, 'paymentGateway'])
    ->name('medical-analysis.payment-gateway');

    
//skin-analysis
// Pantalla de inicio informativa
// NUEVA: Endpoint asíncrono (Fetch) que usa Alpine para validar la calidad de la foto
Route::post('/skin-analysis/validate-image', [SkinAnalysisController::class, 'validateImage'])
    ->name('skin-analysis.validate-image');
    
Route::get('/skin-analysis', [SkinAnalysisController::class, 'index'])
        ->name('skin-analysis.index');

Route::post('/skin-analysis/reset-image', [SkinAnalysisController::class, 'resetImage'])
    ->name('skin-analysis.reset-image');        

// Formulario de carga (donde opera Alpine.js)
Route::get('/skin-analysis/upload', [SkinAnalysisController::class, 'upload'])
    ->name('skin-analysis.upload');

// Vista previa de los datos clínicos y desglose de precios ($9.000 COP + Comisión)
Route::post('/skin-analysis/before-preview', [SkinAnalysisController::class, 'beforePreview'])
    ->name('skin-analysis.before-preview');

Route::get('/skin-analysis/preview/{session_id}', [SkinAnalysisController::class, 'preview'])
    ->name('skin-analysis.preview');

// Aplica cupones, crea el registro en BD (MedicalAnalysis) y mueve fotos en el disco 'private'
Route::post('/skin-analysis/process-documents', [SkinAnalysisController::class, 'processDocuments'])
        ->name('skin-analysis.process-documents');;

// Pantalla que renderiza el botón de pago y la firma de integridad de Wompi
Route::get('/skin-analysis/payment/{token}', [SkinAnalysisController::class, 'paymentGateway'])
    ->name('skin-analysis.payment');


// Vista de resultados (Muestra la pantalla de carga con Polling o el JSON médico de Claude finalizado)
Route::get('/skin-analysis/result/{token}', [SkinAnalysisController::class, 'showResult'])
    ->name('skin-analysis.result');  

// Procesa el formulario aprobado por la IA y monta los datos en la Sesión
Route::post('/skin-analysis/before-preview', [SkinAnalysisController::class, 'beforePreview'])
    ->name('skin-analysis.before-preview');

Route::post('/skin-analysis/promo-codes/validate', [SkinAnalysisController::class, 'validatePromo'])
    ->name('skin-analysis.promo-codes.validate');   
    
Route::get('/skin-analysis/status/{token}', [SkinAnalysisController::class, 'status'])
    ->middleware('throttle:30,1')
    ->name('skin-analysis.status');
    
Route::post('/skin-analysis/promo-codes/validate', [SkinAnalysisController::class, 'validatePromo'])
    ->middleware('throttle:20,1')
    ->name('skin-analysis.promo-codes.validate');    

// Pública para verificación
Route::get('/verify/{signatureHash}', [\App\Http\Controllers\CertificateVerificationController::class, 'legacy'])
     ->name('document.verify');

// Verificación pública de certificados (código o QR). No muestra datos clínicos.
Route::get('/verify-certificate', [\App\Http\Controllers\CertificateVerificationController::class, 'form'])
    ->middleware('throttle:30,1')
    ->name('certificates.verify.form');
Route::get('/verify-certificate/{code}', [\App\Http\Controllers\CertificateVerificationController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('certificates.verify.show');  
     

Route::get('/cities/search', [CityController::class, 'search'])->name('cities.search');
Route::get('/cities/nearby', [CityController::class, 'searchByCoordinates'])->name('cities.nearby');

// Ruta dedicada para la vista del mapa de doctores cercanos
// Landing de campañas "Doctores cerca de mí" (página real e indexable). Los alias antiguos redirigen (301)
// a la landing conservando ?ciudad= y los UTM. La ruta 'doctors.nearby' apuntaba a un método que no existe.
Route::get('/doctores-cerca-de-mi', [\App\Http\Controllers\NearbyLandingController::class, 'index'])
    ->name('doctors.landing');
Route::get('/nearby-doctors', [\App\Http\Controllers\NearbyLandingController::class, 'redirect']);
Route::get('/doctors/nearby', [\App\Http\Controllers\NearbyLandingController::class, 'redirect'])
    ->name('doctors.nearby');

Route::get('/api/doctors/nearby', [NearbyDoctorsController::class, 'fetchNearby'])
    ->name('api.doctors.nearby');    

// Cambiando a showProfile
Route::get('/partner-profile/{slug}', [PublicProfileController::class, 'showProfile'])->name('partner.profile.show');

Route::post('/partner-profile/contact', [PublicProfileController::class, 'sendContactMessage'])
    ->middleware('throttle:5,1') // máx. 5 mensajes por minuto por IP
    ->name('partner-profile.contact');

Route::match(['get', 'post'], '/appointments/success/{appointment}', [AppointmentController::class, 'success'])->name('appointments.success');
Route::post('/appointments/{appointment}/pay', [AppointmentController::class, 'pay'])->middleware('auth')->name('appointments.pay');
Route::get('/payments/return/{reference}', PaymentReturnController::class)->name('payments.return');
Route::get('/pay/{token}', [PaymentLinkController::class, 'show'])->middleware('throttle:60,1')->name('appointments.pay-link.show');
Route::post('/pay/{token}/code', [PaymentLinkController::class, 'promo'])->middleware('throttle:20,1')->name('appointments.pay-link.promo');
Route::post('/pay/{token}', [PaymentLinkController::class, 'start'])->middleware('throttle:10,1')->name('appointments.pay-link.start');

// Chat de Salud con IA de OpenDoctor — compra (páginas sin indexar; el chat se agrega en pasos siguientes)
Route::prefix('chat-salud-ia')->name('ai-chat.')->group(function () {
    Route::get('/', [\App\Http\Controllers\AiChatLandingController::class, 'show'])->name('landing');
    Route::post('/avisame', [\App\Http\Controllers\AiChatLandingController::class, 'waitlist'])->middleware('throttle:5,10')->name('waitlist');
    Route::get('/comprar', [\App\Http\Controllers\AiChatPurchaseController::class, 'buy'])->name('buy');
    Route::post('/comprar', [\App\Http\Controllers\AiChatPurchaseController::class, 'select'])->middleware('throttle:30,1')->name('select');
    Route::get('/datos', [\App\Http\Controllers\AiChatPurchaseController::class, 'patient'])->name('patient');
    Route::post('/datos', [\App\Http\Controllers\AiChatPurchaseController::class, 'process'])->middleware('throttle:10,1')->name('process');
    Route::get('/pago/{token}', [\App\Http\Controllers\AiChatPurchaseController::class, 'checkout'])->middleware('throttle:30,1')->name('checkout');
    Route::get('/compra/{token}', [\App\Http\Controllers\AiChatPurchaseController::class, 'purchased'])->middleware('throttle:60,1')->name('purchased');
    Route::get('/s/{token}', [\App\Http\Controllers\AiChatSessionController::class, 'enter'])->middleware('throttle:60,1')->name('enter');
    Route::post('/s/{token}/verificar', [\App\Http\Controllers\AiChatSessionController::class, 'verify'])->middleware('throttle:10,1')->name('verify');
    Route::post('/s/{token}/reenviar', [\App\Http\Controllers\AiChatSessionController::class, 'resend'])->middleware('throttle:3,10')->name('resend');
    Route::get('/s/{token}/empezar', [\App\Http\Controllers\AiChatSessionController::class, 'start'])->middleware('throttle:60,1')->name('start');
    Route::post('/s/{token}/empezar', [\App\Http\Controllers\AiChatSessionController::class, 'begin'])->middleware('throttle:10,1')->name('begin');
    Route::get('/s/{token}/chat', [\App\Http\Controllers\AiChatSessionController::class, 'chat'])->middleware('throttle:60,1')->name('chat');
    Route::post('/s/{token}/mensaje', [\App\Http\Controllers\AiChatSessionController::class, 'message'])->middleware('throttle:30,1')->name('message');
    Route::get('/s/{token}/estado', [\App\Http\Controllers\AiChatSessionController::class, 'state'])->middleware('throttle:120,1')->name('state');
    Route::post('/s/{token}/idioma', [\App\Http\Controllers\AiChatSessionController::class, 'locale'])->middleware('throttle:20,1')->name('locale');
    Route::post('/s/{token}/liberar', [\App\Http\Controllers\AiChatSessionController::class, 'release'])->middleware('throttle:60,1')->name('release');
    Route::get('/s/{token}/informe', [\App\Http\Controllers\AiChatSessionController::class, 'report'])->middleware('throttle:60,1')->name('report');
    Route::get('/s/{token}/descargar', [\App\Http\Controllers\AiChatSessionController::class, 'download'])->middleware('throttle:20,1')->name('download');
});

// Códigos promocionales de doctores particulares y clínicas (el descuento lo asume quien lo crea).
Route::middleware(['auth', 'role:doctor|clinic'])->group(function () {
    Route::resource('partner/promo-codes', \App\Http\Controllers\PartnerPromoCodeController::class)
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
        ->names([
            'index'   => 'partner.promo-codes.index',
            'create'  => 'partner.promo-codes.create',
            'store'   => 'partner.promo-codes.store',
            'edit'    => 'partner.promo-codes.edit',
            'update'  => 'partner.promo-codes.update',
            'destroy' => 'partner.promo-codes.destroy',
        ]);
});

// Análisis de piel en el panel del administrador (reenviar informe y eliminar).
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/skin-analyses', [\App\Http\Controllers\Admin\SkinAnalysisAdminController::class, 'index'])->name('administrator.skin-analyses.index');
    Route::post('/admin/skin-analyses/{skinAnalysis:id}/resend', [\App\Http\Controllers\Admin\SkinAnalysisAdminController::class, 'resend'])->name('administrator.skin-analyses.resend');
    Route::post('/admin/skin-analyses/{skinAnalysis:id}/retry', [\App\Http\Controllers\Admin\SkinAnalysisAdminController::class, 'retry'])->name('administrator.skin-analyses.retry');
    Route::delete('/admin/skin-analyses/{skinAnalysis:id}', [\App\Http\Controllers\Admin\SkinAnalysisAdminController::class, 'destroy'])->name('administrator.skin-analyses.destroy');
});

// ETAPA0B: servicios para doctor y clinica (un solo ServiceController; el propietario sale del rol)
Route::middleware(['auth', 'role:doctor|clinic'])->group(function () {
    Route::get('/partner/services', [ServiceController::class, 'index'])->name('partner.services.index');
    Route::get('/partner/services/create', [ServiceController::class, 'create'])->name('partner.services.create');
    Route::post('/partner/services', [ServiceController::class, 'store'])->name('partner.services.store');
    Route::get('/partner/services/{service}/edit', [ServiceController::class, 'edit'])->name('partner.services.edit');
    Route::put('/partner/services/{service}', [ServiceController::class, 'update'])->name('partner.services.update');
    Route::delete('/partner/services/{service}', [ServiceController::class, 'destroy'])->name('partner.services.destroy');
});

// ETAPA0D: reagendar para doctor y clinica (la autorizacion por cita la hace PartnerAppointmentController + AppointmentRescheduler)
Route::middleware(['auth', 'role:doctor|clinic'])->group(function () {
    Route::get('/partner/appointments/{appointment}/reschedule', [PartnerAppointmentController::class, 'rescheduleView'])->name('partner.appointments.reschedule');
    Route::put('/partner/appointments/{appointment}/reschedule/process', [PartnerAppointmentController::class, 'rescheduleProcess'])->name('partner.appointments.reschedule.process');
    Route::get('/partner/appointments/{appointment}/reschedule/slots', [PartnerAppointmentController::class, 'rescheduleSlots'])->name('partner.appointments.reschedule.slots');
});

// Chat de Salud IA: términos del servicio
Route::prefix('chat-salud-ia')->name('ai-chat.')->group(function () {
    Route::get('/terminos', [\App\Http\Controllers\AiChatTermsController::class, 'show'])->name('terms');
});

// ---------- Datos fiscales (datosfiscales): cada rol ve y edita solo el suyo ----------
Route::middleware(['auth', 'role:doctor'])->group(function () {
    Route::get('/partner/billing', [\App\Http\Controllers\BillingProfileController::class, 'edit'])->name('partner.billing.edit');
    Route::put('/partner/billing', [\App\Http\Controllers\BillingProfileController::class, 'update'])->middleware('throttle:20,1')->name('partner.billing.update');
});
Route::middleware(['auth', 'role:clinic'])->group(function () {
    Route::get('/clinic/billing', [\App\Http\Controllers\BillingProfileController::class, 'edit'])->name('partner.clinic.billing.edit');
    Route::put('/clinic/billing', [\App\Http\Controllers\BillingProfileController::class, 'update'])->middleware('throttle:20,1')->name('partner.clinic.billing.update');
});
Route::middleware(['auth', 'role:patient'])->group(function () {
    Route::get('/patient/billing', [\App\Http\Controllers\BillingProfileController::class, 'edit'])->name('patient.billing.edit');
    Route::put('/patient/billing', [\App\Http\Controllers\BillingProfileController::class, 'update'])->middleware('throttle:20,1')->name('patient.billing.update');
});

// Eliminación de cuenta: el usuario pide, el administrador ejecuta.
require __DIR__ . '/account-deletion.php';
require __DIR__ . '/account-data-export.php';

// chatmed-a: asistente clínico IA del médico (solo dentro de la cita; independiente del chat de salud del paciente)
Route::middleware(['auth', 'role:doctor'])->group(function () {
    Route::get('/partner/appointments/{appointment}/ai-assistant', [\App\Http\Controllers\DoctorAiAssistantController::class, 'state'])
        ->middleware('throttle:60,1')->name('partner.ai-assistant.state');
    Route::post('/partner/appointments/{appointment}/ai-assistant/message', [\App\Http\Controllers\DoctorAiAssistantController::class, 'message'])
        ->middleware('throttle:20,1')->name('partner.ai-assistant.message');
});

// chatmed-b: panel de administración del asistente clínico IA para médicos
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/doctor-ai', [\App\Http\Controllers\Admin\DoctorAiSettingController::class, 'index'])->name('administrator.doctor-ai.index');
    Route::put('/admin/doctor-ai', [\App\Http\Controllers\Admin\DoctorAiSettingController::class, 'update'])->name('administrator.doctor-ai.update');
});

// Recordatorios del perfil clínico: baja y reactivación desde el enlace firmado del correo (públicas, sin iniciar sesión).
Route::get('/patient/profile/reminders/{patient}/unsubscribe', [\App\Http\Controllers\PatientProfileReminderPreferenceController::class, 'unsubscribe'])->middleware('throttle:30,1')->whereNumber('patient')->name('patient.profile.unsubscribe');
Route::get('/patient/profile/reminders/{patient}/resubscribe', [\App\Http\Controllers\PatientProfileReminderPreferenceController::class, 'resubscribe'])->middleware('throttle:30,1')->whereNumber('patient')->name('patient.profile.resubscribe');

// tour-landing: recorrido guiado público para médicos y clínicas
Route::get('/tour', [\App\Http\Controllers\TourController::class, 'show'])->name('tour.show');
