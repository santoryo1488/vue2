<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by theRouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
    // авторизация пользователя в системе
    Route::post('login', [Controllers\Auth\AuthController::class, 'signin']);
    Route::post('verify2fa-setup', [Controllers\Auth\AuthController::class, 'verify2FASetup']);
    Route::post('/verify2fa-login', [Controllers\Auth\AuthController::class, 'verify2FALogin']);
    Route::get('/auth/user-2fa-preference', [Controllers\Auth\AuthController::class, 'getUser2FAPreference']);
    Route::post('/auth/user-2fa-preference', [Controllers\Auth\AuthController::class, 'updateUser2FAPreference']);
    Route::post('/auth/clear-2fa-secret', [Controllers\Auth\AuthController::class, 'clear2FASecret']);
    Route::post('/2fa/send-backup-code', [Controllers\Auth\AuthController::class, 'sendBackup2FACode']);
    Route::post('/2fa/verify-backup-code', [Controllers\Auth\AuthController::class, 'verifyBackup2FACode']);



// Публичные endpoints для 2FA
Route::get('public/2fa-mode', [
    'uses' => 'Auth\AuthController@get2FAModeValue'
]);

Route::get('/public/check-user-privileges', [Controllers\Auth\AuthController::class, 'checkUserPrivileges']);

Route::get('public/check-user-privileges', [
    'uses' => 'Auth\AuthController@checkUserPrivileges'
]);

// Другие публичные endpoints
Route::post('public/loginverification', [
    'uses' => 'Auth\PublicController@loginVerification'
]);

Route::post('public/test/mock-python', [
    'uses' => 'MngObj\ObjectController@mockPythonEndpoint'
]);

Route::post('public/loginverificationesia', [
    'uses' => 'Auth\PublicController@loginVerificationEsia'
]);

Route::match(['get', 'post'], 'public/signinuseresia', [
    'uses' => 'Auth\PublicController@signInUserEsia'
]);

Route::get('public/signinuser', [
    'uses' => 'Auth\PublicController@signInUser'
]);

Route::post('public/registrationverification', [
    'uses' => 'Auth\PublicController@registrationVerification'
]);

Route::get('public/registerview', [
    'uses' => 'Auth\PublicController@viewRegistrationForm',
]);

Route::post('public/passwordreset', [
    'uses' => 'Auth\PublicController@passwordReset',
]);

Route::get('public/passwordresetview', [
    'uses' => 'Auth\PublicController@viewPasswordResetForm',
]);

Route::post('public/passwordvaluereset', [
    'uses' => 'Auth\PasswordController@passwordСheck'
]);

Route::post('public/newpassword', [
    'uses' => 'Auth\PasswordController@passwordCreate'
]);

Route::post('public/rewritepass', [
    'uses' => 'Auth\PasswordController@rewritePasswordSa'
]);

Route::get('public/confirmcode', [
    'uses' => 'Auth\PasswordController@getConfirmCodePublic'
]);

Route::get('public/confirmcodeesia', [
    'uses' => 'Auth\PasswordController@getConfirmCodePublicEsia'
]);

Route::post('public/registerpublic', [
    'uses' => 'Auth\PublicController@registration'
]);

Route::get('public/verifycodepublic', [
    'uses' => 'Auth\PasswordController@checkConfirmCodePublic'
]);

Route::get('public/verifycodepublicesia', [
    'uses' => 'Auth\PasswordController@checkConfirmCodePublicEsia'
]);

Route::get('public/checkcodeesia', [
    'uses' => 'Auth\PublicController@viewRegistrationFormEsia',
]);

Route::group(
    ['middleware' => 'api', 'prefix' => 'auth'],
    function ($router) {
        // Управление 2FA секретами
        Route::post('clear-2fa-secret', [Controllers\Auth\AuthController::class, 'clear2FASecret']);
        Route::post('force-clear-2fa-secret', [Controllers\Auth\AuthController::class, 'forceClear2FASecret']);
        
        // Маршруты для управления настройками 2FA пользователя
        Route::get('user-2fa-preference', [Controllers\Auth\AuthController::class, 'getUser2FAPreference']);
        Route::post('update-2fa-preference', [Controllers\Auth\AuthController::class, 'updateUser2FAPreference']);
        
        // регистрация пользователя в системе
        Route::post('/register', [Controllers\Auth\AuthController::class, 'register']);
        // завершение работы в системе
        Route::get('/logout', [Controllers\Auth\AuthController::class, 'signout']);
        // выдача токена доступа
        Route::post('/gettoken', [Controllers\Auth\AuthController::class, 'gettoken']);
        // обновление токена доступа
        Route::post('/refresh', [Controllers\Auth\AuthController::class, 'refresh']);
        // получение данных текущего пользовательского профиля
        Route::get('/user-profile', [Controllers\Auth\AuthController::class, 'userProfile']);
        // валидация пароля (забыли пароль)
        Route::post('/passreset', [Controllers\Auth\PasswordController::class, 'passwordСheck']);
        // создание нового пароля
        Route::post('/newpassword', [Controllers\Auth\PasswordController::class, 'passwordCreate']);
        //Изменение пароля sa на более надёжный
        Route::post('/rewritepass', [Controllers\Auth\PasswordController::class, 'rewritePasswordSa']);
        // получение кода подтвеждения
        Route::get('/confirmcode', [Controllers\Auth\PasswordController::class, 'getConfirmCode']);
        // проверка кода подтвеждения
        Route::get('/verifycode', [Controllers\Auth\PasswordController::class, 'checkConfirmCode']);
        // интерактивный выбор модуля приложения
        Route::post('/signinapp', [Controllers\Auth\AuthController::class, 'signinApplication']);
        // переключение на модуль приложения
        Route::post('/switchmodule', [Controllers\Auth\AuthController::class, 'switchModule']);
        // определение варианта регистрации (обычная или по предварительно созданной УЗ)
        Route::get('/varregistration', [Controllers\Auth\AuthController::class, 'getRegistrationType']);
        // получение св-в организации для регистрации
        Route::get('/organizationproperty', [Controllers\Auth\PasswordController::class, 'getEnterpriseProperty']);
        // получение данных о описании приложений
        Route::get('/loaddescription', [Controllers\Auth\AuthController::class, 'loadDescription']);

        Route::get('/authcookie', [Controllers\Auth\AuthCookieController::class, 'AuthCookie']);

        Route::post('/logincookie', function (Request $request) {
            $credentials = $request->only('name', 'password');

            if (!$token = JWTAuth::attempt($credentials)) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            return response()->json([
                'token' => $token
            ])->cookie('.Roweb.Application.Id', $token, 60);
        });

        Route::get('/captcha', [Controllers\Auth\CaptchaController::class, 'reloadCaptcha']);
        Route::post('/verify-captcha', [Controllers\Auth\CaptchaController::class, 'verifyCaptcha']);
        Route::get('/failed-attempts', [Controllers\Auth\CaptchaController::class, 'getFailedAttempts']);
    }
);

// Защищенные endpoints с JWT аутентификацией
Route::group(['middleware' => ['jwt.auth']], function () {
    // Получение режима 2FA (защищенная версия)
    Route::get('2fa-mode', [
        'uses' => 'Auth\AuthController@get2FAModeValue'
    ]);

    // Проверка привилегий пользователя (защищенная версия)
    Route::get('check-privileges', [
        'uses' => 'Auth\AuthController@checkUserPrivileges'
    ]);

    // Управление 2FA для пользователя (дублируем для совместимости)
    Route::get('2fa/user-preference', [
        'uses' => 'Auth\AuthController@getUser2FAPreference'
    ]);

    Route::post('2fa/user-preference', [
        'uses' => 'Auth\AuthController@updateUser2FAPreference'
    ]);

    // получение кода подтвеждения
    Route::get('infoapp', [
        'uses' => 'Auth\AuthController@getInfoApp',
    ]);

    Route::post('switchmodule', [
        'uses' => 'Auth\AuthController@switchModule'
    ]);

    // получение массива глобальных констант
    Route::get('globalconstant', [
        'uses' => 'SettingsController@getGlobalSettingsJSON'
    ]);
    // получение значения глобальной константы
    Route::get('globalconstantvalue', [
        'uses' => 'SettingsController@getGlobalSettingValueJSON'
    ]);
    // получение массива настроек главной формы приложения
    Route::get('appsettings', [
        'uses' => 'SettingsController@getApplicationSettings'
    ]);
    // сохранение массива настроек главной формы приложения
    Route::post('appsettings', [
        'uses' => 'SettingsController@saveApplicationSettings'
    ]);
    // сохранение личных данных
    Route::post('personaldata', [
        'uses' => 'SettingsController@savePersonalData'
    ]);
    // дочерние гриды главного грида
    Route::get('griddatachilds', [
        'uses' => 'TreeController@getChildsGridData'
    ]);
    Route::get('user', [
        'uses' => 'UserController@index',
    ]);
    // главный рубрикатор объектов
    Route::get('maintree', [
        'uses' => 'TreeController@makeRubricator'
    ]);
    // рубрикатор составного объектов
    Route::get('detailtree', [
        'uses' => 'TreeController@makeChildRubricator'
    ]);
    // специализированный рубрикатор объекта
    Route::get('specialtree', [
        'uses' => 'TreeController@makeSpecialRubricator'
    ]);
    // главный грид для формирования перекрестной таблицы
    Route::get('pivotpatterndatas', [
        'uses' => 'GridController@getPivotPatternDatas'
    ]);
    // главный грид DevX
    Route::get('gridmeta', [
        'uses' => 'GridController@getGridMeta'
    ]);
    // главный грид DevX
    Route::post('griddata', [
        'uses' => 'GridController@getGridData'
    ]);
    // главный грид DevX
    Route::get('mgriddatas', [
        'uses' => 'GridController@getMainGridDatas'
    ]);
    // дочерние гриды главного грида
    Route::post('detdata', [
        'uses' => 'GridController@getChildGridData'
    ]);
    // данные объекта, выбранного в гриде 
    Route::get('objectdata', [
        'uses' => 'GridController@getObjectData'
    ]);
    // данные объекта, выбранного в гриде 
    Route::get('manual', [
        'uses' => 'GridController@getManual'
    ]);
    // данные объекта, выбранного в гриде (дополнительные вкладки tile-интерфейс)
    Route::get('newdata', [
        'uses' => 'GridController@getNewData'
    ]);
    // создание объекта, в гриде 
    Route::post('objectdata', [
        'uses' => 'GridController@createObjectData'
    ]);
    // сохранение изменений данных объекта в гриде 
    Route::post('objectgriddata', [
        'uses' => 'GridController@modifyGridObjectData'
    ]);
    // удаление объекта, выбранного в гриде 
    Route::delete('objectdata', [
        'uses' => 'GridController@removeObjectData'
    ]);
    // получение списков сохрененных шаблонов объектов для меню
    Route::get('artifactssavedlist', [
        'uses' => 'SavedPatternController@loadSavedArtifactsList'
    ]);
    // получение списков сохрененных шаблонов объектов для меню
    Route::get('savedlist', [
        'uses' => 'SavedPatternController@loadSavedPatternList'
    ]);
    // получение данных сохрененного шаблона объекта
    Route::get('saveddata', [
        'uses' => 'SavedPatternController@loadSavedPatternData'
    ]);
    // Создание нового сохраненного(ых) объекта(ов).
    Route::post('saveddata', [
        'uses' => 'SavedPatternController@createSavedPattern'
    ]);
    // Удаление сохраненного(ых) объекта(ов).
    Route::delete('saveddata', [
        'uses' => 'SavedPatternController@removeSavedPattern'
    ]);
    // Изменение доступа видимости сохраненного(ых) объекта(ов).
    Route::put('saveddata', [
        'uses' => 'SavedPatternController@renameSavedPattern'
    ]);
    // Загрузка групп артефактов
    Route::get('groups', [
        'uses' => 'SavedPatternController@loadGroups'
    ]);

    // Создание группы артефактов
    Route::post('groups', [
        'uses' => 'SavedPatternController@createGroup'
    ]);
    // Переименование группы артефактов
    Route::put('groups/rename', [
        'uses' => 'SavedPatternController@renameGroup'
    ]);
    // Удаление группы артефактов
    Route::delete('groups', [
        'uses' => 'SavedPatternController@deleteGroup'
    ]);
    // Перемещение артефакта между группами
    Route::put('artifacts/move', [
        'uses' => 'SavedPatternController@moveArtifact'
    ]);
    // Перемещение группы (изменение родителя)
    Route::put('groups/move', [
        'uses' => 'SavedPatternController@moveGroup'
    ]);
    // получение данных удаленного графика
    Route::get('remotegraphdata', [
        'uses' => 'SavedPatternController@loadRemoteGraphData'
    ]);
    // получение данных перекрестных таблиц
    Route::get('loadpivotdata', [
        'uses' => 'SavedPatternController@loadPivotData'
    ]);
    // получение списка отчётов, процедур и т.п. не привязанных к объектам (системные)
    Route::get('listsystemobject', [
        'uses' => 'LinkedObjectController@loadSystemObjectList'
    ]);

    Route::get('listobjecttreelist', [
        'uses' => 'LinkedObjectController@loadObjectTreeList'
    ]);

    // получение списка отчётов, процедур и т.п. привязанных к объектам
    Route::get('listlinkedobject', [
        'uses' => 'LinkedObjectController@loadLinkedObjectList'
    ]);
    // в форме редактора формирование списка выбора из справочника  
    Route::post('refdatalist', [
        'uses' => 'ReferenceController@getListValues'
    ]);
    // в диалоговой форме парметров формированиее списка выбора из справочника  
    Route::post('refparamdatalist', [
        'uses' => 'ReferenceController@getParamListValues'
    ]);
    // в редакторе получение данных справочника для выбора  
    Route::get('refdataselection', [
        'uses' => 'ReferenceController@getReferenceListValuesSelection'
    ]);
    // в гриде получение данных справочника для фильтра по колонке  
    Route::post('refdata', [
        'uses' => 'ReferenceController@getReferenceListValues'
    ]);
    Route::get('filterdata', [
        'uses' => 'ReferenceController@getCssHeaderFilterValues'
    ]);
    // выполнение хранимой процедуры
    Route::post('execprocedure', [
        'uses' => 'LinkedObjectController@execStoredProcedure'
    ]);
    //отправка сообщений
    Route::post('sendmessage', [
        'uses' => 'LinkedObjectController@sendMessage'
    ]);
    Route::post('extservices', [
        'uses' => 'LinkedObjectController@registerServiceCall'
    ]);
    // определение хранимой процедуры
    Route::get('artefactdefinition', [
        'uses' => 'LinkedObjectController@getArtefactDefinition'
    ]);
    // получение сохраненных настроек отображения данных объекта в сеточной форме
    Route::get('primitivesettings', [
        'uses' => 'SettingsController@getPrimitiveSettings'
    ]);
    // сохранение настроек отображения данных объекта в сеточной форме
    Route::post('primitivesettings', [
        'uses' => 'SettingsController@savePrimitiveSettings'
    ]);
    // удаление настроек отображения данных объекта в сеточной форме
    Route::put('primitivesettings', [
        'uses' => 'SettingsController@removePrimitiveSettings'
    ]);
    //права на работу с картами
    Route::get('grantmapinfo', [
        'uses' => 'MapInfoController@getGrantMapInfo'
    ]);
    // данные конкретного региона карты
    Route::get('regioninfo', [
        'uses' => 'MapInfoController@getRegionInfo'
    ]);
    // данные детализации данных конкретного региона карты (drilldown)
    Route::get('regioninfodrill', [
        'uses' => 'GridController@getGridRegionDrill'
    ]);
    // данные регионов к карте
    Route::get('shortregionsinfo', [
        'uses' => 'MapInfoController@getShortRegionsInfo'
    ]);
    // сводные данные конкретного региона или по всей картe  
    Route::get('generalinfo', [
        'uses' => 'MapInfoController@getGeneralInfo'
    ]);
    // данные конкретного объекта карты 
    Route::get('generalinfodetail', [
        'uses' => 'MapInfoController@getGeneralInfoDetail'
    ]);

    Route::get('infoanalystmap', [
        'uses' => 'MapInfoController@infoAnalystMap'
    ]);

    Route::get('filtervaluemap', [
        'uses' => 'MapInfoController@filterValueMap'
    ]);
    //Перекраска карты
    Route::get('recoloringmap', [
        'uses' => 'MapInfoController@recoloringMap'
    ]);
    //Сохранение существующей карты
    Route::post('saveanalitycmap', [
        'uses' => 'MapInfoController@saveAnalitycMap'
    ]);

    Route::get('analytics', [
        'uses' => 'AnalyticsController@getDashboard'
    ]);

    Route::get('infoanalytics', [
        'uses' => 'AnalyticsController@getInfoDashboard'
    ]);

    Route::get('analyticreport', [
        'uses' => 'AnalyticsController@getReport'
    ]);

    Route::get('analyticreportcount', [
        'uses' => 'AnalyticsController@getReportCount'
    ]);

    //Получение данных для фильтра колонки с css-классом в treelist и grid
    Route::post('headerfilter', [
        'uses' => 'GridController@getCssHeaderFilterValues'
    ]);
    //Получение данных для фильтра в treelist
    Route::post('treefilter', [
        'uses' => 'GridController@treeFilter'
    ]);
    Route::post('treelistdata', [
        'uses' => 'GridController@getTreeListData'
    ]);
    Route::post('treelistdetdata', [
        'uses' => 'GridController@getChildTreeListData'
    ]);
    //Получение данные о ресурсах, задействованных в проекте, и назначении этих ресурсов на задачи!
    Route::get('ganttresources', [
        'uses' => 'TreeListController@ganttResources'
    ]);
});

// Группы для модулей с JWT аутентификацией
Route::group(['prefix' => 'sis', 'middleware' => ['jwt.auth']], function () {
    Route::post('filtersets', ['uses' => 'SisController@saveFiltersSet']);
    Route::get('filtersets', ['uses' => 'SisController@getFiltersSetList']);
    Route::put('filtersets', ['uses' => 'SisController@updateFiltersSet']);
    Route::delete('filtersets', ['uses' => 'SisController@removeFiltersSet']);
    Route::get('filtersform', ['uses' => 'GridController@getObjectFiltersForm']);
});

Route::group(['prefix' => 'tile', 'middleware' => ['jwt.auth']], function () {
    Route::get('/', ['uses' => 'Tile\HomeController@index', 'as' => 'tile-home']);
});

Route::group(['prefix' => 'desktop', 'middleware' => ['jwt.auth']], function () {
    Route::get('/', ['uses' => 'Desktop\HomeController@index', 'as' => 'desktop-home']);
});

Route::group(['prefix' => 'mngacc', 'middleware' => ['jwt.auth']], function () {
    Route::get('/', ['uses' => 'MngAcc\HomeController@index', 'as' => 'mngacc-home']);
});

Route::group(['prefix' => 'mngobj', 'middleware' => ['jwt.auth']], function () {
    Route::get('/', [
        'uses' => 'MngObj\HomeController@index',
        'as' => 'mngobj-home'
    ]);
});

Route::group(['middleware' => ['jwt.auth']], function () {
    // константа с 3мя выборами параметров
    Route::get('2fa-mode', [
        'uses' => 'Auth\AuthController@get2FAModeValue'
    ]);
    Route::get('check-privileges', [
        'uses' => 'Auth\AuthController@checkUserPrivileges'
    ]);
    // получение кода подтвеждения
    Route::get('infoapp', [
        'uses' => 'Auth\AuthController@getInfoApp',
    ]);

    Route::post('switchmodule', [
        'uses' => 'Auth\AuthController@switchModule'
    ]);
    // получение массива глобальных констант
    Route::get('globalconstant', [
        'uses' => 'SettingsController@getGlobalSettingsJSON'
    ]);
    // получение значения глобальной константы
    Route::get('globalconstantvalue', [
        'uses' => 'SettingsController@getGlobalSettingValueJSON'
    ]);
    // получение массива настроек главной формы приложения (толлбара, грида и т.п.)
    Route::get('appsettings', [
        'uses' => 'SettingsController@getApplicationSettings'
    ]);
    // сохранение массива настроек главной формы приложения (толлбара, грида и т.п.)
    Route::post('appsettings', [
        'uses' => 'SettingsController@saveApplicationSettings'
    ]);
    // сохранение личных данных
    Route::post('personaldata', [
        'uses' => 'SettingsController@savePersonalData'
    ]);
    // дочерние гриды главного грида
    Route::get('griddatachilds', [
        'uses' => 'TreeController@getChildsGridData'
    ]);
    Route::get('user', [
        'uses' => 'UserController@index',
    ]);
    // главный рубрикатор объектов
    Route::get('maintree', [
        'uses' => 'TreeController@makeRubricator'
    ]);
    // рубрикатор составного объектов
    Route::get('detailtree', [
        'uses' => 'TreeController@makeChildRubricator'
    ]);
    // специализированный рубрикатор объекта
    Route::get('specialtree', [
        'uses' => 'TreeController@makeSpecialRubricator'
    ]);
    // главный грид для формирования перекрестной таблицы
    Route::get('pivotpatterndatas', [
        'uses' => 'GridController@getPivotPatternDatas'
    ]);
    // главный грид DevX
    Route::get('gridmeta', [
        'uses' => 'GridController@getGridMeta'
    ]);
    // главный грид DevX
    Route::post('griddata', [
        'uses' => 'GridController@getGridData'
    ]);
    // главный грид DevX
    Route::get('mgriddatas', [
        'uses' => 'GridController@getMainGridDatas'
    ]);
    // дочерние гриды главного грида
    Route::post('detdata', [
        'uses' => 'GridController@getChildGridData'
    ]);
    // данные объекта, выбранного в гриде 
    Route::get('objectdata', [
        'uses' => 'GridController@getObjectData'
    ]);
    // данные объекта, выбранного в гриде 
    Route::get('manual', [
        'uses' => 'GridController@getManual'
    ]);
    // данные объекта, выбранного в гриде (дополнительные вкладки tile-интерфейс)
    Route::get('newdata', [
        'uses' => 'GridController@getNewData'
    ]);
    // создание объекта, в гриде 
    Route::post('objectdata', [
        'uses' => 'GridController@createObjectData'
    ]);
    // сохранение изменений данных объекта в гриде 
    Route::post('objectgriddata', [
        'uses' => 'GridController@modifyGridObjectData'
    ]);
    // удаление объекта, выбранного в гриде 
    Route::delete('objectdata', [
        'uses' => 'GridController@removeObjectData'
    ]);
    // получение списков сохрененных шаблонов объектов для меню
    Route::get('artifactssavedlist', [
        'uses' => 'SavedPatternController@loadSavedArtifactsList'
    ]);
    // получение списков сохрененных шаблонов объектов для меню
    Route::get('savedlist', [
        'uses' => 'SavedPatternController@loadSavedPatternList'
    ]);
    // получение данных сохрененного шаблона объекта
    Route::get('saveddata', [
        'uses' => 'SavedPatternController@loadSavedPatternData'
    ]);
    // Создание нового сохраненного(ых) объекта(ов).
    Route::post('saveddata', [
        'uses' => 'SavedPatternController@createSavedPattern'
    ]);
    // Удаление сохраненного(ых) объекта(ов).
    Route::delete('saveddata', [
        'uses' => 'SavedPatternController@removeSavedPattern'
    ]);
    // Изменение доступа видимости сохраненного(ых) объекта(ов).
    Route::put('saveddata', [
        'uses' => 'SavedPatternController@renameSavedPattern'
    ]);
    // Загрузка групп артефактов
    Route::get('groups', [
        'uses' => 'SavedPatternController@loadGroups'
    ]);

    // Создание группы артефактов
    Route::post('groups', [
        'uses' => 'SavedPatternController@createGroup'
    ]);
    // Переименование группы артефактов
    Route::put('groups/rename', [
        'uses' => 'SavedPatternController@renameGroup'
    ]);
    // Удаление группы артефактов
    Route::delete('groups', [
        'uses' => 'SavedPatternController@deleteGroup'
    ]);
    // Перемещение артефакта между группами
    Route::put('artifacts/move', [
        'uses' => 'SavedPatternController@moveArtifact'
    ]);
    // Перемещение группы (изменение родителя)
    Route::put('groups/move', [
        'uses' => 'SavedPatternController@moveGroup'
    ]);
    // получение данных удаленного графика
    Route::get('remotegraphdata', [
        'uses' => 'SavedPatternController@loadRemoteGraphData'
    ]);
    // получение данных перекрестных таблиц
    Route::get('loadpivotdata', [
        'uses' => 'SavedPatternController@loadPivotData'
    ]);
    // получение списка отчётов, процедур и т.п. не привязанных к объектам (системные)
    Route::get('listsystemobject', [
        'uses' => 'LinkedObjectController@loadSystemObjectList'
    ]);

    Route::get('listobjecttreelist', [
        'uses' => 'LinkedObjectController@loadObjectTreeList'
    ]);

    // получение списка отчётов, процедур и т.п. привязанных к объектам
    Route::get('listlinkedobject', [
        'uses' => 'LinkedObjectController@loadLinkedObjectList'
    ]);
    // в форме редактора формирование списка выбора из справочника  
    Route::post('refdatalist', [
        'uses' => 'ReferenceController@getListValues'
    ]);
    // в диалоговой форме парметров формированиее списка выбора из справочника  
    Route::post('refparamdatalist', [
        'uses' => 'ReferenceController@getParamListValues'
    ]);
    // в редакторе получение данных справочника для выбора  
    Route::get('refdataselection', [
        'uses' => 'ReferenceController@getReferenceListValuesSelection'
    ]);
    // в гриде получение данных справочника для фильтра по колонке  
    Route::post('refdata', [
        'uses' => 'ReferenceController@getReferenceListValues'
    ]);
    Route::get('filterdata', [
        'uses' => 'ReferenceController@getCssHeaderFilterValues'
    ]);
    // выполнение хранимой процедуры
    Route::post('execprocedure', [
        'uses' => 'LinkedObjectController@execStoredProcedure'
    ]);
    //отправка сообщений
    Route::post('sendmessage', [
        'uses' => 'LinkedObjectController@sendMessage'
    ]);
    Route::post('extservices', [
        'uses' => 'LinkedObjectController@registerServiceCall'
    ]);
    // определение хранимой процедуры
    Route::get('artefactdefinition', [
        'uses' => 'LinkedObjectController@getArtefactDefinition'
    ]);
    // получение сохраненных настроек отображения данных объекта в сеточной форме
    Route::get('primitivesettings', [
        'uses' => 'SettingsController@getPrimitiveSettings'
    ]);
    // сохранение настроек отображения данных объекта в сеточной форме
    Route::post('primitivesettings', [
        'uses' => 'SettingsController@savePrimitiveSettings'
    ]);
    // удаление настроек отображения данных объекта в сеточной форме
    Route::put('primitivesettings', [
        'uses' => 'SettingsController@removePrimitiveSettings'
    ]);
    //права на работу с картами
    Route::get('grantmapinfo', [
        'uses' => 'MapInfoController@getGrantMapInfo'
    ]);
    // данные конкретного региона карты
    Route::get('regioninfo', [
        'uses' => 'MapInfoController@getRegionInfo'
    ]);
    // данные детализации данных конкретного региона карты (drilldown)
    Route::get('regioninfodrill', [
        'uses' => 'GridController@getGridRegionDrill'
    ]);
    // данные регионов к карте
    Route::get('shortregionsinfo', [
        'uses' => 'MapInfoController@getShortRegionsInfo'
    ]);
    // сводные данные конкретного региона или по всей картe  
    Route::get('generalinfo', [
        'uses' => 'MapInfoController@getGeneralInfo'
    ]);
    // данные конкретного объекта карты 
    Route::get('generalinfodetail', [
        'uses' => 'MapInfoController@getGeneralInfoDetail'
    ]);

    Route::get('infoanalystmap', [
        'uses' => 'MapInfoController@infoAnalystMap'
    ]);

    Route::get('filtervaluemap', [
        'uses' => 'MapInfoController@filterValueMap'
    ]);
    //Перекраска карты
    Route::get('recoloringmap', [
        'uses' => 'MapInfoController@recoloringMap'
    ]);
    //Сохранение существующей карты
    Route::post('saveanalitycmap', [
        'uses' => 'MapInfoController@saveAnalitycMap'
    ]);

    Route::get('analytics', [
        'uses' => 'AnalyticsController@getDashboard'
    ]);

    Route::get('infoanalytics', [
        'uses' => 'AnalyticsController@getInfoDashboard'
    ]);

    Route::get('analyticreport', [
        'uses' => 'AnalyticsController@getReport'
    ]);

    Route::get('analyticreportcount', [
        'uses' => 'AnalyticsController@getReportCount'
    ]);

    //Получение данных для фильтра колонки с css-классом в treelist и grid
    Route::post('headerfilter', [
        'uses' => 'GridController@getCssHeaderFilterValues'
    ]);
    //Получение данных для фильтра в treelist
    Route::post('treefilter', [
        'uses' => 'GridController@treeFilter'
    ]);
    Route::post('treelistdata', [
        'uses' => 'GridController@getTreeListData'
    ]);
    Route::post('treelistdetdata', [
        'uses' => 'GridController@getChildTreeListData'
    ]);
    //Получение данные о ресурсах, задействованных в проекте, и назначении этих ресурсов на задачи!
    Route::get('ganttresources', [
        'uses' => 'TreeListController@ganttResources'
    ]);
    // etl
    Route::group(['prefix' => 'etl'], function () {
        // метаданные для загрузчика xls-файлов, использующего nodejs  
        Route::get('xlstemplates', [
            'uses' => 'LoaderController@getXlsTemplates'
        ]);

        //Получение данные о ресурсах, задействованных в проекте, и назначении этих ресурсов на задачи!
        Route::get('analitycfiles', [
            'uses' => 'LoaderController@getLoadingStructure'
        ]);

        Route::post('analitycfiles', [
            'uses' => 'LoaderController@executeLoading'
        ]);

    });

    Route::group(['prefix' => 'reports'], function () {

        Route::get('docxinfo', [
            'uses' => 'Reports\DocxController@getInfo'
        ]);

        Route::post('docx', [
            'uses' => 'Reports\DocxController@getReport'
        ]);

        Route::get('xlsxinfo', [
            'uses' => 'Reports\XlsxController@getInfo'
        ]);

        Route::post('xlsx', [
            'uses' => 'Reports\XlsxController@getReport'
        ]);
    });

    Route::group(['prefix' => 'mapping'], function () {
        Route::get('stage/tables', [
            'uses' => 'MappingController@getStageTables'
        ]);
        Route::get('stage/tables/{table}/columns', [
            'uses' => 'MappingController@getStageTableColumns'
        ]);
        Route::get('dwh/tables', [
            'uses' => 'MappingController@getDwhTables'
        ]);
        Route::get('dwh/tables/{table}/columns', [
            'uses' => 'MappingController@getDwhTableColumns'
        ]);
        Route::post('save', [
            'uses' => 'MappingController@saveMapping'
        ]);
        Route::get('saved', [
            'uses' => 'MappingController@getSavedMappings'
        ]);
        Route::get('saved/{id}', [
            'uses' => 'MappingController@loadMapping'
        ]);
        Route::delete('saved/{id}', [
            'uses' => 'MappingController@deleteMapping'
        ]);
        Route::post('saved/{id}/duplicate', [
            'uses' => 'MappingController@duplicateMapping'
        ]);
        Route::post('generate-sql', [
            'uses' => 'MappingController@generateSqlScript'
        ]);
        Route::post('export-config', [
            'uses' => 'MappingController@exportConfig'
        ]);
        Route::post('validate', [
            'uses' => 'MappingController@validateMapping'
        ]);
        Route::get('statistics', [
            'uses' => 'MappingController@getMappingStatistics'
        ]);
        Route::get('validate-table/{schema}/{table}', [
            'uses' => 'MappingController@validateTableExists'
        ]);
    });

    Route::group(['prefix' => 'messages'], function () {

        Route::post('add', [
            'uses' => 'Messages\MessageController@addUserMessage'
        ]);
        Route::post('rootlist', [
            'uses' => 'Messages\MessageController@listUserRootMessages'
        ]);
        Route::post('sublist', [
            'uses' => 'Messages\MessageController@listUserMessages'
        ]);
        Route::post('users', [
            'uses' => 'Messages\MessageController@listUsers'
        ]);
        Route::post('setread', [
            'uses' => 'Messages\MessageController@setReadStatus'
        ]);
        Route::post('checkunread', [
            'uses' => 'Messages\MessageController@checkUnread'
        ]);
        // Получение сообщений
        Route::get('loadmessage', [
            'uses' => 'Messages\MessageController@loadMessage'
        ]);
        //Отправка сообщения
        Route::post('sendmessage', [
            'uses' => 'Messages\MessageController@sendMessageNew'
        ]);
        //Взаимодействие с сообщением (архив/флаг прочтения)
        Route::post('interactionmessage', [
            'uses' => 'Messages\MessageController@interactionMessage'
        ]);
    });
});

//MngAccessWeb
Route::group(['prefix' => 'adm/access', 'middleware' => ['jwt.auth']], function () {
    //Получение данных по главному дереву
    Route::get('loadtree', [
        'uses' => 'MngAcc\TreeController@getTree'
    ]);

    //Получение данных пользователя
    Route::get('loaduser', [
        'uses' => 'MngAcc\TreeController@getUser'
    ]);

    //Сохранение данных пользователя
    Route::post('saveuser', [
        'uses' => 'MngAcc\TreeController@saveUser'
    ]);

    //Сохранение данных о группе
    Route::post('savegroup', [
        'uses' => 'MngAcc\TreeController@saveGroup'
    ]);

    //Удалить права на все объекты
    Route::delete('removerights', [
        'uses' => 'MngAcc\TreeController@removeRights'
    ]);

    //Удалить пользователя из группы
    Route::delete('removeusergroup', [
        'uses' => 'MngAcc\TreeController@removeUserGroup'
    ]);

    //Удалить пользователя
    Route::delete('removeuser', [
        'uses' => 'MngAcc\TreeController@removeUser'
    ]);

    //Удалить группу
    Route::delete('removegroup', [
        'uses' => 'MngAcc\TreeController@removeGroup'
    ]);

    //Разблокировать или заблокировать пользователя
    Route::post('unlockblockuser', [
        'uses' => 'MngAcc\TreeController@unlockBlockUser'
    ]);

    //Предоставить права группы
    Route::post('grantgrouprights', [
        'uses' => 'MngAcc\TreeController@grantGroupRights'
    ]);

    //Включить пользователя в группу
    Route::post('addusergroup', [
        'uses' => 'MngAcc\TreeController@addUserGroup'
    ]);

    //Получение данных от запроса при установке
    Route::get('querysql', [
        'uses' => 'MngAcc\AccessController@querySql'
    ]);

    //Получение данных (Приложения, Процедуры и Отчетов)
    Route::get('loadtile', [
        'uses' => 'MngAcc\AccessController@getDataTile'
    ]);

    //Получение данных Объектов
    Route::get('loadgridobj', [
        'uses' => 'MngAcc\AccessController@getDataGrid'
    ]);

    Route::get('getshortconnection', [
        'uses' => 'MngAcc\AccessController@getShortConnection'
    ]);

    //Сохранение доступа к объектам
    Route::post('saveshortconnection', [
        'uses' => 'MngAcc\AccessController@saveShortConnection'
    ]);

    //Удаление связей\прав "Краткой карточки\грида"
    Route::delete('removeshortconnection', [
        'uses' => 'MngAcc\AccessController@removeShortConnection'
    ]);

    //Сохранение доступа к плитке (Приложения, Процедуры и Отчетов)
    Route::post('savetileaccess', [
        'uses' => 'MngAcc\AccessController@saveTileAccess'
    ]);

    //Сохранение доступа к объектам
    Route::post('saveobjfilaccess', [
        'uses' => 'MngAcc\AccessController@saveObjFilAccess'
    ]);

    //Получение данных об привяки к приложениям
    Route::get('loadobjectlistapp', [
        'uses' => 'MngAcc\AccessController@getObjectListApp'
    ]);

    //Получение данных полей таблиц
    Route::get('getfields', [
        'uses' => 'MngAcc\AccessController@getFields'
    ]);

    //Сохранение данных полей таблиц
    Route::post('savefields', [
        'uses' => 'MngAcc\AccessController@saveFields'
    ]);
});

//MngSettingsWeb
Route::group(['prefix' => 'adm/settings', 'middleware' => ['jwt.auth']], function () {
    //Получение данных по главному дереву 
    Route::get('loadtree', [
        'uses' => 'MngSet\TreeController@getTree'
    ]);

    //Добавление и изменение категории константы
    Route::post('savecategory', [
        'uses' => 'MngSet\TreeController@saveСategory'
    ]);

    // удаление категории константы 
    Route::delete('removecategory', [
        'uses' => 'MngSet\TreeController@removeСategory'
    ]);

    //Сохранение или обновление данных по системной константе
    Route::delete('removeconst', [
        'uses' => 'MngSet\ConstController@removeConst'
    ]);

    //Сохранение или обновление данных по системной константе
    Route::post('saveconst', [
        'uses' => 'MngSet\ConstController@saveConst'
    ]);

    //Получение данных по системным константам
    Route::get('loadgrid', [
        'uses' => 'MngSet\ConstController@getDataGrid'
    ]);

    //Получение данных по системной константе
    Route::get('loadeditor', [
        'uses' => 'MngSet\ConstController@getEditor'
    ]);

    //Получение данных от запроса при установке
    Route::get('querysql', [
        'uses' => 'MngSet\ConstController@querySql'
    ]);

    //Получение списка таблиц и колонок
    Route::get('settingsconnectdb', [
        'uses' => 'MngSet\ConstController@settingsСonnectDB'
    ]);

    //Получение данных настроек Komdiw
    Route::get('loadsettingsweb', [
        'uses' => 'MngSet\SettingsWebController@getData'
    ]);

    //Получение данных настроек Komdiw
    Route::post('savesettingsweb', [
        'uses' => 'MngSet\SettingsWebController@saveData'
    ]);
});

//MngObjectWeb
Route::group(['prefix' => 'adm/object', 'middleware' => 'jwt.auth'], function () {
    //Получение данных по главному дереву 
    Route::get('loadtree', [
        'uses' => 'MngObj\TreeController@getTree'
    ]);

    //Получение данных по гриду
    Route::get('loadgrid', [
        'uses' => 'MngObj\TreeController@getGrid'
    ]);

    //Получение данных плитки 
    Route::get('loadtile', [
        'uses' => 'MngObj\MainController@getDataTile'
    ]);

    //Добавление или обновление данных по приложениям
    Route::post('saveapp', [
        'uses' => 'MngObj\MainController@saveDataApp'
    ]);

    // удаление данных плитки
    Route::delete('removetile', [
        'uses' => 'MngObj\MainController@removeTile'
    ]);

    //Получение данных по отчетам
    Route::get('loadreports', [
        'uses' => 'MngObj\ReportController@getDataReports'
    ]);

    //Получение данных о закладках в отчете
    Route::get('loadbookmarksreport', [
        'uses' => 'MngObj\ReportController@loadBookmarksReport'
    ]);

    //Сохранение секций отчета
    Route::post('savereportsection', [
        'uses' => 'MngObj\ReportController@saveReportSection'
    ]);

    //Обновление секций отчета если поменяли документ в зарегистрированом отчете updateReportSection
    Route::post('updatereportsection', [
        'uses' => 'MngObj\ReportController@updateReportSection'
    ]);

    //Добавление или обновление данных по отчетам
    Route::post('savereport', [
        'uses' => 'MngObj\ReportController@saveDataReport'
    ]);

    //Добавление или обновление данных по инструкциям
    Route::post('saveinstruction', [
        'uses' => 'MngObj\ReportController@saveInstruction'
    ]);

    //Добавление или обновление группы отчетов
    Route::post('savegrouprep', [
        'uses' => 'MngObj\ReportController@saveGroupReport'
    ]);

    Route::post('savegroupinstruction', [
        'uses' => 'MngObj\ReportController@saveGroupInstruction'
    ]);

    // удаление группы отчетов
    Route::delete('removegrouprep', [
        'uses' => 'MngObj\ReportController@removeGroupReport'
    ]);

    //выгрузка файлов (FR, MS OFFICE)
    Route::post('fileupload', [
        'uses' => 'MngObj\ReportController@fileUpload'
    ]);

    //Получение данных параметров отчета или процедур
    Route::get('loadparamsrepproc', [
        'uses' => 'MngObj\MainController@getDataParamsRepProc'
    ]);

    //Добавление или обновление параметров отчета или процедур
    Route::post('saveparamsrepproc', [
        'uses' => 'MngObj\MainController@saveParamsRepProc'
    ]);

    // удаление параметров отчетов
    Route::delete('removeparamsrep', [
        'uses' => 'MngObj\ReportController@removeParamsReport'
    ]);

    //Получение зарегистрированных процедур
    Route::get('loadprocedure', [
        'uses' => 'MngObj\ProcedureController@getDataProcedure'
    ]);

    //Создание или обновление процедур
    Route::post('saveprocedure', [
        'uses' => 'MngObj\ProcedureController@saveProcedure'
    ]);

    //Переопределение параметров процедур
    Route::post('overridingparams', [
        'uses' => 'MngObj\ProcedureController@overRidingParams'
    ]);

    //Получение документов
    Route::get('loadcards', [
        'uses' => 'MngObj\DocumentController@getDataDocument'
    ]);

    //Получение документов
    Route::get('loadcardsfields', [
        'uses' => 'MngObj\DocumentController@loadCardsFields'
    ]);

    //Открытие формы регистрации документа
    Route::get('loaddocument', [
        'uses' => 'MngObj\DocumentController@loadDocument'
    ]);

    //Создание или обновление документа
    Route::post('savedocument', [
        'uses' => 'MngObj\DocumentController@saveDocument'
    ]);

    // удаление параметров отчетов
    Route::delete('removecards', [
        'uses' => 'MngObj\DocumentController@removeCards'
    ]);

    // удаление параметров отчетов
    Route::delete('removecardsfields', [
        'uses' => 'MngObj\DocumentController@removeCardsFields'
    ]);

    //Проверка регистрации документов
    Route::post('validationdocs', [
        'uses' => 'MngObj\DocumentController@validationDocs'
    ]);

    //Получение данных о показателе при редактирование
    Route::get('loadeditfield', [
        'uses' => 'MngObj\DocumentController@loadEditField'
    ]);

    //Сохранение и обновление показателей
    Route::post('saveeditfield', [
        'uses' => 'MngObj\DocumentController@saveEditField'
    ]);

    //Манипуляция кнопок редактора полей видимость и поиска
    Route::get('loadchecklist', [
        'uses' => 'MngObj\DocumentController@loadCheckList'
    ]);

    //Валидация SQL запроса для внутриформенного контроля
    Route::post('validatesql', [
        'uses' => 'MngObj\DocumentController@validateSql'
    ]);

    //Найти объекты
    Route::get('loadsearchobj', [
        'uses' => 'MngObj\ObjectController@loadSearchObj'
    ]);

    //Сохранение и обновление в кнопоках редактора полей видимости и поиска
    Route::post('savechecklist', [
        'uses' => 'MngObj\DocumentController@saveCheckList'
    ]);

    //Манипуляция кнопок редактора полей видимость и поиска
    Route::get('fromquery', [
        'uses' => 'MngObj\DocumentController@fromQuery'
    ]);

    //Получение картинки группы:
    Route::get('loadgroup', [
        'uses' => 'MngObj\ObjectController@loadGroup'
    ]);

    //Добавление и обновление картинки группы:
    Route::post('savegroup', [
        'uses' => 'MngObj\ObjectController@saveGroup'
    ]);

    // удаление группы
    Route::delete('removegroup', [
        'uses' => 'MngObj\ObjectController@removeGroup'
    ]);

    //Регистрация нового объекта в группе
    Route::get('loadobject', [
        'uses' => 'MngObj\ObjectController@loadObject'
    ]);

    //Сохранение и обновление объекта
    Route::post('saveobject', [
        'uses' => 'MngObj\ObjectController@saveObject'
    ]);

    //Создание полей объекта по умолчанию
    Route::get('createdefaultfields', [
        'uses' => 'MngObj\ObjectController@createDefaultFields'
    ]);

    //Обновление наименований связей просмотра и редактирования
    Route::get('updatenameslinks', [
        'uses' => 'MngObj\ObjectController@updateNamesLinks'
    ]);

    // удаление объекта
    Route::delete('removeobject', [
        'uses' => 'MngObj\ObjectController@removeObject'
    ]);

    //Создание скрипта создания
    Route::get('loadscriptcreatview', [
        'uses' => 'MngObj\ObjectController@loadScriptCreatView'
    ]);

    //Сохранение и обновление скрипта создания 
    Route::post('savescriptcreatview', [
        'uses' => 'MngObj\ObjectController@saveScriptCreatView'
    ]);

    //Вывод информации по полю при удалении
    Route::get('fielddeletioninfo', [
        'uses' => 'MngObj\ObjectController@fieldDeletionInfo'
    ]);

    // удаление поле/полей объекта
    Route::delete('removefield', [
        'uses' => 'MngObj\ObjectController@removeField'
    ]);

    //Вывод столбцов для кнопки "Добавить описания полей объекта"
    Route::get('loadlistfield', [
        'uses' => 'MngObj\ObjectController@loadListField'
    ]);

    //Добавить описания полей объекта
    Route::post('savelistfield', [
        'uses' => 'MngObj\ObjectController@saveListField'
    ]);

    //Вывод столбцов для кнопки "Проверить описания полей объекта"
    Route::get('checkobjfielddesc', [
        'uses' => 'MngObj\ObjectController@checkObjFieldDesc'
    ]);

    //Формирование скрипта регистрации объекта
    Route::post('generatescript', [
        'uses' => 'MngObj\ObjectController@generateScript'
    ]);

    //Получение данных при создании объекта на основе текущего
    Route::get('loadobjectcopy', [
        'uses' => 'MngObj\ObjectController@loadObjectCopy'
    ]);

    //Создание объекта на основе текущего, сохранение
    Route::post('saveobjectcopy', [
        'uses' => 'MngObj\ObjectController@saveObjectCopy'
    ]);

    //Получение данные приложения просмотра объекта
    Route::get('loadappviewobj', [
        'uses' => 'MngObj\ObjectController@loadAppViewObj'
    ]);

    //Удаление данных приложения просмотра объекта
    Route::delete('removeappviewobj', [
        'uses' => 'MngObj\ObjectController@removeAppViewObj'
    ]);

    //Удалить сохраненные пользователями настройки отображения объекта
    Route::delete('removesavedispset', [
        'uses' => 'MngObj\ObjectController@removeSaveDispSet'
    ]);

    //Получение данные из списка (приложения просмотра объекта)
    Route::get('loadlistapp', [
        'uses' => 'MngObj\ObjectController@loadListApp'
    ]);

    //Сохранение выбранных данные из списка (приложения просмотра объекта)
    Route::post('savelistapp', [
        'uses' => 'MngObj\ObjectController@saveListApp'
    ]);

    //Сохранение данных по созданию кнопки (приложения просмотра объекта)
    Route::post('saveappviewobj', [
        'uses' => 'MngObj\ObjectController@saveAppViewObj'
    ]);

    //Получение данных группы полей в окне редактирования
    Route::get('loadfieldgroup', [
        'uses' => 'MngObj\ObjectController@loadFieldGroup'
    ]);

    //Сохранение данных группы полей в окне редактирования
    Route::post('savefieldgroup', [
        'uses' => 'MngObj\ObjectController@saveFieldGroup'
    ]);

    //Сверить тип поля в БД
    Route::get('loadcheckfieldtypedb', [
        'uses' => 'MngObj\ObjectController@loadCheckFieldTypeDb'
    ]);

    //Получение данных для "Связи просмотра"
    Route::get('loadlinkedit', [
        'uses' => 'MngObj\ObjectController@loadLinkEdit'
    ]);

    //Получение данных для "Диграммы Ганта"
    Route::get('loadwidthfield', [
        'uses' => 'MngObj\ObjectController@loadWidthField'
    ]);

    //Получение данных для "Диграммы Ганта"
    Route::get('loadgantt', [
        'uses' => 'MngObj\ObjectController@loadGantt'
    ]);

    //Получение данных для поиска в "Диграмме Ганта"
    Route::get('loadganttsearch', [
        'uses' => 'MngObj\ObjectController@loadGanttSearch'
    ]);

    //Получение данных для "Редактирования Классификатора Объектов"
    Route::get('loadclassifierobj', [
        'uses' => 'MngObj\ObjectController@loadClassifierObj'
    ]);

    //Сохранение данных для "Редактирования Классификатора Объектов"
    Route::post('saveclassifierobj', [
        'uses' => 'MngObj\ObjectController@saveClassifierObj'
    ]);

    //Получение данных для чек-листа "Связи просмотра"
    Route::get('loadchecklistlinksviews', [
        'uses' => 'MngObj\ObjectController@loadCheckListLinksViews'
    ]);

    //Получение данных для привязанных "Процедур"
    Route::get('loadlinkedprocedure', [
        'uses' => 'MngObj\ObjectController@loadProcedure'
    ]);

    //Получение данных при нажатии кнопки "Получить связи из БД" в "Связи просмотра"
    Route::get('loadlinksdb', [
        'uses' => 'MngObj\ObjectController@loadLinksDb'
    ]);

    //Сохранение/обновление "Связи Просмотра/Редактирования"
    Route::post('savelinks', [
        'uses' => 'MngObj\ObjectController@saveLinks'
    ]);

    //Сохранение/обновление "Диаграмм Ганта"
    Route::post('savewidthfield', [
        'uses' => 'MngObj\ObjectController@saveWidthField'
    ]);

    //Сохранение/обновление "Диаграмм Ганта"
    Route::post('savegantt', [
        'uses' => 'MngObj\ObjectController@saveGantt'
    ]);

    //Удалить Диаграмму Ганта
    Route::delete('removegantt', [
        'uses' => 'MngObj\ObjectController@removeGantt'
    ]);

    //Удалить привязанною инструкцию 
    Route::delete('removeinstruction', [
        'uses' => 'MngObj\ObjectController@removeInstruction'
    ]);

    //Удалить Связь просмотра/редактирования
    Route::delete('removelinks', [
        'uses' => 'MngObj\ObjectController@removeLinks'
    ]);

    //Получение данных при прикреплении отчетов и инструкций к объектам
    Route::get('loadlinkreport', [
        'uses' => 'MngObj\ObjectController@loadLinkReport'
    ]);

    //Сохранение/обновление привязанных отчетов
    Route::post('savelinkreport', [
        'uses' => 'MngObj\ObjectController@saveLinkReport'
    ]);

    //Удалить прикрепленный отчет
    Route::delete('removereport', [
        'uses' => 'MngObj\ObjectController@removeReport'
    ]);

    //Загрузка поле-источников для соотношения полей
    Route::get('loadsourcefield', [
        'uses' => 'MngObj\ObjectController@loadSourceField'
    ]);

    //Получение данных о фильтре
    Route::get('loadfilterobj', [
        'uses' => 'MngObj\ObjectController@loadFilterObj'
    ]);

    //Сохранение присоединенных процедур
    Route::post('savelinkedprocedure', [
        'uses' => 'MngObj\ObjectController@saveLinkedProcedure'
    ]);

    //Удаление связи процедуры
    Route::delete('removelinkprocedure', [
        'uses' => 'MngObj\ObjectController@removeLinkProcedure'
    ]);

    //Сохранение фильтров у объектов
    Route::post('savefilterobj', [
        'uses' => 'MngObj\ObjectController@saveFilterObj'
    ]);

    //Удаление фильтров у объектов
    Route::delete('removefilterobj', [
        'uses' => 'MngObj\ObjectController@removeFilterObj'
    ]);

    //Сохранение css
    Route::post('savecss', [
        'uses' => 'MngObj\CssController@saveCss'
    ]);

    //Построение дерева в специальном рубрикаторе
    Route::get('createtree', [
        'uses' => 'MngObj\ObjectController@createTree'
    ]);

    //Выбор спец.рубрикатора в списке из копирования
    Route::post('choosespecrub', [
        'uses' => 'MngObj\ObjectController@chooseSpecRub'
    ]);

    //Удаление узла дерева в специальном рубрикаторе
    Route::get('deletetree', [
        'uses' => 'MngObj\ObjectController@deleteTree'
    ]);

    //Создание запроса по дереву в специальном рубрикаторе
    Route::get('createsqlquery', [
        'uses' => 'MngObj\ObjectController@createSqlQuery'
    ]);

    //Получение данных о специальном рубрикаторе
    Route::get('loadspecialtreeobj', [
        'uses' => 'MngObj\ObjectController@loadSpecialTreeObj'
    ]);

    //Удаление специального рубрикатора у объекта
    Route::delete('removespecialtree', [
        'uses' => 'MngObj\ObjectController@removeSpecialTree'
    ]);

    //Кнопка "Сформировать запрос" в специальном рубрикаторе
    Route::get('buttongeneraterequest', [
        'uses' => 'MngObj\ObjectController@buttonGenerateRequest'
    ]);

    //Сохранение специального рубрикатора
    Route::post('savespecialtree', [
        'uses' => 'MngObj\ObjectController@saveSpecialTree'
    ]);

    //Получение данных о специальных рубрикаторах при нажатии кнопки "Скопировать специальный рубрикатор"
    Route::get('copyspecialrub', [
        'uses' => 'MngObj\ObjectController@copySpecialRub'
    ]);

    //Получение данных о полях при нажатии кнопки "Скопировать описание поля"
    Route::get('loadfielddescription', [
        'uses' => 'MngObj\ObjectController@loadFieldDescription'
    ]);

    //Выполнение функционала самой кнопки "Скопировать описание поля"
    Route::post('buttoncopyfielddes', [
        'uses' => 'MngObj\ObjectController@buttonCopyFieldDes'
    ]);

    //Выполнение функционала самой кнопки "Скопировать описание полей по кодам"
    Route::post('buttonallcopyfield', [
        'uses' => 'MngObj\ObjectController@buttonAllCopyField'
    ]);

    //Получение данных для "Настроить порядок вывода объектов в группе"
    Route::get('loadorderobjingroup', [
        'uses' => 'MngObj\ObjectController@loadOrderObjInGroup'
    ]);

    //Сохранение после манипуляций в "Настроить порядок вывода объектов в группе"
    Route::post('saveorderobjingroup', [
        'uses' => 'MngObj\ObjectController@saveOrderObjInGroup'
    ]);

    //Получение данных для "Редактировать справочник групп"
    Route::get('loadeditgroupdir', [
        'uses' => 'MngObj\ObjectController@loadEditGroupDir'
    ]);

    //Получение данных для окна в котором происходит настройка порядка вывода объектов в группе
    Route::get('loaddisplayosrder', [
        'uses' => 'MngObj\ObjectController@loadDisplayOrder'
    ]);

    //Сохранение данных о выводе объектов в группе
    Route::post('savedisplayorder', [
        'uses' => 'MngObj\ObjectController@saveDisplayOrder'
    ]);

    //Получение данных для окна редактирования данных объекта
    Route::get('loadobjectconstructor', [
        'uses' => 'MngObj\ConstructorController@loadObjectConstructor'
    ]);

    //Сохранение окна редактирования данных объекта
    Route::post('saveobjectconstructor', [
        'uses' => 'MngObj\ConstructorController@saveObjectConstructor'
    ]);

    //Получение данных при нажатии кнопки "Краткая таблица" или "Краткая карточка"
    Route::get('loadshortcardtable', [
        'uses' => 'MngObj\ObjectController@loadShortCardTable'
    ]);

    //Сохранение/обновление "Краткая таблица" или "Краткая карточка"
    Route::post('saveshortcardtable', [
        'uses' => 'MngObj\ObjectController@saveShortCardTable'
    ]);

    //Удалить "Краткая таблица" или "Краткая карточка"
    Route::delete('removeshortcardtable', [
        'uses' => 'MngObj\ObjectController@removeShortCardTable'
    ]);

    Route::post('comparisondescription', [
        'uses' => 'MngObj\ObjectController@comparisonDescription'
    ]);

    Route::post('addremshortfields', [
        'uses' => 'MngObj\ObjectController@addRemShortFields'
    ]);

});

//MngLogsWeb
Route::group(['prefix' => '/adm/logs', 'middleware' => ['jwt.auth']], function () {
    //Получение данных логов
    Route::get('load', [
        'uses' => 'MngLogs\LogsController@load'
    ]);
});

//MngMessage
Route::group(['prefix' => '/adm/message', 'middleware' => ['jwt.auth']], function () {
    //Получение данных в модуле
    Route::get('loadmessageweb', [
        'uses' => 'MngMessage\MessageWebController@loadMessageWeb'
    ]);

    // удаление данных в гриде
    Route::delete('removemessage', [
        'uses' => 'MngMessage\MessageWebController@removeMessage'
    ]);

    //Добавление или обновление "Шаблонов уведомлений"
    Route::post('savemessagetemplates', [
        'uses' => 'MngMessage\MessageWebController@saveMessageTemplates'
    ]);

    //Добавление или обновление "События"
    Route::post('savemessageevent', [
        'uses' => 'MngMessage\MessageWebController@saveMessageEvent'
    ]);

    //Получение данных для форм
    Route::get('getformrecord', [
        'uses' => 'MngMessage\MessageWebController@getFormRecord'
    ]);
});