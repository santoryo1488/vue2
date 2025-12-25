<?php
namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use App\Http\Controllers\Controller;
use Tymon\JWTAuth\Exceptions\JWTException;
use Illuminate\Http\Request;
use App\Traits\AuditTrait;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Validator;
use PragmaRX\Google2FA\Google2FA;
use Tymon\JWTAuth\JWTGuard;

// use Session;
use Cache;
use DB;
use PDOException;
use Exception;
use MdLoader;
// use Config;
use JWTAuth;

use Artisan;
use Log;

class AuthController extends Controller
{
    use AuditTrait;

    /**
     * Внутренний флаг: если true — signin не запускает 2FA-логику.
     */
    protected bool $skip2FA = false;
    public function __construct()
    {
        if (Cache::get('web_register') !== 'integrated') {
            $this->middleware('auth:api', [
                'except' => [
                    // стандартные
                    'signin',
                    'register',
                    'getRegistrationType',
                    'refresh',
                    'gettoken',

                    // 2FA публичные / до входа
                    'verify2FASetup',
                    'verify2FALogin',
                    'reset2FA',
                    'get2FAModeValue',
                    'checkUserPrivileges',
                    'clear2FASecret',
                    'forceClear2FASecret',
                    'sendBackup2FACode',
                    'verifyBackup2FACode',
                ]
            ]);
        }
    }
    private function jwt(): JWTGuard
    {
        /** @var JWTGuard $guard */
        $guard = Auth::guard('api');
        return $guard;
    }

    /**
     * Получить количество допустимых ошибок ввода из констант системы
     */
    private function getErrorInputCount(): int
    {
        try {
            $result = DB::selectOne("
                SELECT value_constant
                FROM st_gbl_constants
                WHERE abbr = 'WEB_AMOUNT_ERROR_INPUT'
            ");
            return $result ? (int) $result->value_constant : 3;
        } catch (Exception $e) {
            return 3;
        }
    }

    /**
     * Получить время блокировки учетной записи в минутах из констант
     */
    private function getLockTimeMinutes(): int
    {
        try {
            $result = DB::selectOne("
                SELECT value_constant
                FROM st_gbl_constants
                WHERE abbr = 'WEB_ACCOUNT_LOCK_TIME'
            ");
            return $result ? (int) $result->value_constant : 15;
        } catch (Exception $e) {
            return 15;
        }
    }

    /**
     * Проверить глобальную блокировку учетной записи пользователя
     */
    private function checkGlobalLock($user)
    {
        $lockMinutes = $this->getLockTimeMinutes();

        if (empty($user->date_lock_time)) {
            return ['blocked' => false];
        }

        $lockTime = Carbon::parse($user->date_lock_time);
        $blockedUntil = $lockTime->copy()->addMinutes($lockMinutes);
        $now = Carbon::now();

        if ($now->lt($blockedUntil)) {
            $remainingTime = $now->diffInMinutes($blockedUntil) + 1;
            return [
                'blocked' => true,
                'remaining_time' => $remainingTime,
                'lock_time' => $lockMinutes
            ];
        }

        DB::table('st_logins')->where('id_login', $user->id_login)->update([
            'date_lock_time' => null,
            'number_input' => 0,
        ]);

        return ['blocked' => false];
    }

    /**
     * Refresh a token.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function refresh()
    {
        $request = request();
        $token = $request->cookie('token');

        if (!$token) {
            return response()->json(['error' => 'Token not provided'], 401);
        }

        try {
            // Устанавливаем токен вручную, чтобы JWTAuth мог его использовать
            JWTAuth::setToken($token);

            // Обновляем токен
            $newToken = JWTAuth::refresh();

            // Сохраняем новый токен в куку и возвращаем ответ
            return response()->json(['message' => 'Токен успешно обновлен'])
                ->cookie('token', $newToken, 20160, '/', null, false, true);
        } catch (JWTException $e) {
            return response()->json(['error' => 'Не удалось обновить токен'], 401);
        }
    }

    /**
     * Выдача токена при его отсутствие.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function gettoken(Request $request)
    {
        $userprofile = $request->input('userprofile');
        $user = json_decode($userprofile, true);
        $token = $this->jwt()->tokenById($user['uid']);


        return $this->respondWithToken($token);
    }

    /**
     * вход
     */
    public function signin(Request $request)
    {
        try {
            $name = $request->input('name');
            $vwUser = DB::selectOne("SELECT * FROM vw_users WHERE name = '$name'");
            if ($vwUser) {    
                $uId = $vwUser->id;
                $versionMetaDB = DB::selectOne("SELECT value_constant FROM st_gbl_constants WHERE abbr = 'VERSION_DB'");
                $versionMetaDB->value_constant = intval($versionMetaDB->value_constant);
                $versionMetaApp = config('komdiw.metabase_version');

                $agent = getenv('HTTP_USER_AGENT');

                if (strpos($agent, 'Mozilla') !== false) {
                    if ($vwUser) {
                        // $errorInput = $this->getErrorInputCount();
                        $lockTime = $this->getLockTimeMinutes();

                        if($vwUser->date_lock_time) {
                            if (!$this->allowLogin($lockTime,$name,$vwUser->date_lock_time)) {
                                return response()->json(['error' => 'Учетная запись заблокирована!'], 401);
                            }
                        } else if ($vwUser->date_expired) {
                            $today = strtotime(date('Y-m-d'));
                            $expirationDate = strtotime($vwUser->date_expired);

                            if ($today >= $expirationDate) {
                                DB::table('st_logins')
                                    ->where('id_login', $vwUser->id)
                                    ->update(['state_login' => 'L']);
                                return response()->json(['error' => 'Учетная запись заблокирована!'], 401);
                            }
                        }

                        if ($vwUser->status == 'L' || $vwUser->status == 'L ') {
                            return response()->json(['error' => 'Учетная запись заблокирована!'], 401);
                        }
                    } else {
                        return response()->json(['error' => 'Неизвестная учетная запись!']);
                    }
                    // captcha параметры запроса
                    $captchaKey   = $request->input('captchaKey') ?? $request->input('captcha_key');
                    $captchaInput = $request->input('captcha');
                    // если требуется CAPTCHA, а пользователь не прислал - отдаём новую капчу
                    if ((int)($vwUser->number_input ?? 0) >= 2 && ($captchaInput === null || $captchaInput === '')) {
                        $newCaptcha = app('captcha')->create('default', true);

                        return response()->json([
                            'error' => 'Введите CAPTCHA',
                            'captcha_required' => true,
                            'attempts' => (int)($vwUser->number_input ?? 0),
                            'new_captcha' => [
                                'image' => $newCaptcha['img'],
                                'key'   => $newCaptcha['key'],
                            ]
                        ], 422);
                    }
                    // валидация captcha_api
                    if ($captchaInput !== null && $captchaInput !== '') {
                        // проверка captcha
                        if (!$captchaKey) {
                            $newCaptcha = app('captcha')->create('default', true);
                            return response()->json([
                                'error' => 'Введите CAPTCHA',
                                'captcha_required' => true,
                                'new_captcha' => [
                                    'image' => $newCaptcha['img'],
                                    'key'   => $newCaptcha['key'],
                                ]
                            ], 422);
                        }
                        // captcha: валидация ответа пользователя по ключу
                        $rules = ['captcha' => 'required|captcha_api:' . $captchaKey . ',default'];
                        $v = Validator::make(['captcha' => $captchaInput], $rules);

                        if ($v->fails()) {
                            $newCaptcha = app('captcha')->create('default', true);
                            return response()->json([
                                'error' => 'Неверная CAPTCHA',
                                'captcha_required' => true,
                                'new_captcha' => [
                                    'image' => $newCaptcha['img'],
                                    'key'   => $newCaptcha['key']
                                ]
                            ], 422);
                        }
                    }

                    $globalMode = $this->get2FAMode();
                    $twofaget = $this->requires2FA($vwUser);
                    $requires2FA = (!$this->skip2FA && $globalMode !== 0 && $this->requires2FA($vwUser));
                    Log::info("проверка флага 2fa = $globalMode " .strVal($this->skip2FA) . " $twofaget");
                    if ($requires2FA) {
                        if (!auth()->attempt(['name' => $name, 'password' => $request->input('password')])) {
                            // ошибка аутентификации: увеличиваем счётчик и получаем attempts/blocked
                            $fail = $this->handleFailed($vwUser, $name, true);
                                if (!empty($fail['attempts']) && (int)$fail['attempts'] >= 2) {
                                $newCaptcha = app('captcha')->create('default', true);
                                return response()->json([
                                    'error' => 'Введите CAPTCHA',
                                    'captcha_required' => true,
                                    'attempts' => (int)$fail['attempts'],
                                    'new_captcha' => [
                                        'image' => $newCaptcha['img'],
                                        'key'   => $newCaptcha['key']
                                    ]
                                ], 422);
                            }
                            return response()->json($fail, 401);
                        }

                        cache()->put("user", $name, 600);
                        cache()->put("password", $request->input('password'), 600);

                        return $this->handle2FALogin($vwUser);
                    }
                    
                    if (! $rawtoken = auth()->attempt(['name' => $request->input('name'), 'password' => $request->input('password')])) {
                        $this->auditSession(null, null, 'Несанкционированный доступ');
                        $fail = $this->handleFailed($vwUser, $name, false);
                            // после N ошибок: запрашиваем CAPTCHA и отдаём новый ключ/картинку
                            if (!empty($fail['attempts']) && (int)$fail['attempts'] >= 2) {
                            $newCaptcha = app('captcha')->create('default', true);
                            return response()->json([
                                'error' => 'Введите CAPTCHA',
                                'captcha_required' => true,
                                'attempts' => (int)$fail['attempts'],
                                'new_captcha' => [
                                    'image' => $newCaptcha['img'],
                                    'key'   => $newCaptcha['key']
                                ]
                            ], 422);
                        }
                        return response()->json($fail, 401);
                    }
                    if($vwUser->number_input) {
                        DB::table('st_logins')
                            ->where('login_value', '=', $name)
                            ->update([
                                'date_lock_time' => null,
                                'number_input' => 0
                        ]);
                    }  
                    
                    $agent = getenv('HTTP_USER_AGENT');

                    if (strpos($agent, 'Mozilla') !== false) {
                        if ($versionMetaApp <= $versionMetaDB->value_constant) {
                            $response = $this->openSession($request, $rawtoken);
        
                            if (!array_key_exists('error',$response)) {
                                
                                $logId = $response['logId'];
        
                                $appsList = $response['availableApp'];
        
                                if ( array_key_exists('appId',$response) && !!$response['appId']) { 
                                    
                                    $appId = $response['appId'];
                                    
                                    if ($response['roleMode'] == true) {
                                        // ролевой режим
                                        $roleId = $response['rolesList'][0]['role_id'];
                                        $rawtoken = $this->jwt()->claims([
                                                    'roleId' => $roleId, 
                                                    'appId' => $appId, 
                                                    'appsList' => $appsList, 
                                                    'logId' => $logId])->refresh(false,false);
                                    } else {
                                        // пользовательский  режим
                                        $roleId = null;
                                        $rawtoken = $this->jwt()->claims([
                                                    'appId' => $appId, 
                                                    'appsList' => $appsList, 
                                                    'logId' => $logId])->refresh(false,false);
                                    }
                                    $token = $this->createNewToken($rawtoken);
        
                                    $response['meta']['token'] = $token;
                                    $response['meta']['log_id'] = $logId; 
        
                                    if ($appId && ('KomdivWeb' == $response['availableApp'] || 'TileWeb' == $response['availableApp'] || 'SearchWeb' == $response['availableApp'])) {
                                        // роль, при использовании ролевого режима
                                        $this->loadDescriptors($appId, $uId, $roleId);
                                    }
                                }  else {
                                    if ($response['roleMode'] == '1') {
                                        $rawtoken = $this->jwt()->claims([
                                                        'roleId' => $response['rolesList'][0]['role_id'], 
                                                        'appsList' => $appsList, 
                                                        'logId' => $logId])->refresh(false,false);
                                    }
                                    $token = $this->createNewToken($rawtoken);
        
                                    $response['meta']['token'] = $token;
                                    $response['meta']['log_id'] = $logId;
                                    Log::info("тест2 = ". print_r($response, true));
                                }
                            } else {
                                return response()->json(['error' => $response['error']], 401);
                            }
                        } else { //Версии не равны
                            if ($versionMetaDB->value_constant < 100) {
                                return response()->json(['error' => 'Текущая версия метабазы 99 отличается от актуальной версии ' . $versionMetaApp . '. Необходимо выполнить обновление метабазы до актуальной версии (в порядке возрастания номера версии).
                                При необходимости обратитесь к администратору системы.']);
                            } else {
                                return response()->json(['error' => 'Текущая версия метабазы ' . $versionMetaDB->value_constant . ' отличается от актуальной версии ' . $versionMetaApp . '.Необходимо выполнить обновление метабазы до актуальной версии (в порядке возрастания номера версии).
                                При необходимости обратитесь к администратору системы.']);
                            }
                        }
        
                    } else {
                        $this->auditSession(null, null, 'Несанкционированный доступ');
                        return response()->json(['error' => 'Ошибка авторизации.'], 401);
                    }
                    
                    return response()->json($response)->cookie(
                        'token', $token['token'], $token['ttl'], '/', null, false, true
                    );
                } else {
                    $this->auditSession(null, null, 'Несанкционированный доступ');
                    return response()->json(['error' => 'Ошибка авторизации.'], 401);
                }
            } else {
                return response()->json([
                    'error' => "Учетная запись '$name' не существует в системе или введен неверный пароль?"
                ]);
    
            } 
        } catch (JWTException $e) {
            return response()->json([
                'error' => 'Ошибка токена. Причина: ' . $e->getMessage()
            ]);
        } catch (\TypeError $e) {
            return response()->json([
                'error' => 'Неклассифицируемая ошибка. Причина: '  . $e->getMessage()
            ]);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Ошибка в структуре метабазы. Причина: '  . $e->getMessage()
            ]);
        } 
    }

// 2fa
// первичная настройка (скан QR - ввод кода)
    public function verify2FASetup(Request $request)
    {
        try {
            $sessionToken = $request->input('session_token');
            $code = $request->input('code');

            Log::info("Верификация 2FA для настройки, сессия: {$sessionToken}");

            if (empty($sessionToken) || empty($code)) {
                return response()->json(['error' => 'Неверные параметры'], 400);
            }

            $setupData = Cache::get("2fa_setup_{$sessionToken}");

            if (!$setupData) {
                return response()->json(['error' => 'Сессия истекла или не найдена'], 401);
            }

            $userId = $setupData['user_id'];
            $secretKey = $setupData['secret'];

            $user = DB::table('st_logins')->where('id_login', $userId)->first();
            if (!$user) {
                return response()->json(['error' => 'Пользователь не найден'], 404);
            }

            // блокировка
                $maxAttempts  = 3;
                $lockMinutes  = 15;
                $now          = Carbon::now();

        if (!empty($user->date_lock_time)) {
            $lockUntil = Carbon::parse($user->date_lock_time);
            if ($lockUntil->greaterThan($now)) {
                $remainingSeconds = $lockUntil->diffInSeconds($now);

                return response()->json([
                    'error'           => 'Учетная запись заблокирована',
                    'blocked'         => true,
                    'remaining_time'  => $remainingSeconds,
                    'lock_time'       => $lockMinutes,
                ], 423);
            }
        }

            $google2fa = new Google2FA();
            if (!$google2fa->verifyKey($secretKey, $code)) {
                // обработка неверного кода
                            $currentAttempts = (int)($user->number_input ?? 0);
            $currentAttempts++;

            if ($currentAttempts >= $maxAttempts) {
                $lockUntil = $now->copy()->addMinutes($lockMinutes);

                DB::table('st_logins')
                    ->where('id_login', $userId)
                    ->update([
                        'number_input'   => $currentAttempts,
                        'date_lock_time' => $lockUntil,
                    ]);

                return response()->json([
                    'error'              => "Превышено количество попыток. Учетная запись заблокирована на {$lockMinutes} минут.",
                    'blocked'            => true,
                    'remaining_attempts' => 0,
                    'remaining_time'     => $lockMinutes * 60,
                    'lock_time'          => $lockMinutes,
                ], 423);
            } else {
                DB::table('st_logins')
                    ->where('id_login', $userId)
                    ->update([
                        'number_input' => $currentAttempts,
                    ]);
                return response()->json(['error' => 'Неверный код двухфакторной аутентификации'], 401);
            }
        }

            // сохраняем секрет и включаем 2FA
            DB::table('st_logins')
                ->where('id_login', $userId)
                ->update([
                    'two_factor_secret' => $secretKey,
                    'two_factor_enabled' => true,
                    'number_input'       => 0,
                    'date_lock_time'     => null,
                ]);

            // очищаем временную сессию QR
            Cache::forget("2fa_setup_{$sessionToken}");

            // после успешной настройки – продолжаем вход
            $username = cache()->get("user");
            $password = cache()->get("password");

            if (!$username || !$password) {
                return response()->json(['error' => 'Сессия входа истекла, повторите вход'], 401);
            }

            // очищаем логин/пароль из кеша
            cache()->forget("user");
            cache()->forget("password");

            // повторяем основной вход, но БЕЗ повторного запуска 2FA
            $request->merge([
                'name' => $username,
                'password' => $password,
            ]);

            // ⚠ ВАЖНО: говорим signin не трогать 2FA второй раз
            $this->skip2FA = true;
            $response = $this->signin($request);
            $this->skip2FA = false;

            return $response;

        } catch (Exception $e) {
            Log::error('Ошибка verify2FASetup: ' . $e->getMessage());
            return response()->json(['error' => 'Ошибка верификации 2FA: ' . $e->getMessage()], 500);
        }
    }

    // верефикация кода
        public function verify2FALogin(Request $request)
    {
        try {
            $code = $request->input('code');

            $username = cache()->get("user");
            $password = cache()->get("password");

            if (!$username || !$password) {
                return response()->json(['error' => 'Сессия входа истекла, повторите вход'], 401);
            }

            $user = DB::table('st_logins')
                ->where('login_value', $username)
                ->first();

            if (!$user || empty($user->two_factor_secret)) {
                return response()->json(['error' => '2FA не настроена для данного пользователя'], 400);
            }

            $google2fa = new Google2FA();
            if (!$google2fa->verifyKey($user->two_factor_secret, $code)) {
                return response()->json(['error' => 'Неверный код двухфакторной аутентификации'], 401);
            }

            // при необходимости здесь можно очищать секрет после успешного входа
            // чтобы каждый вход был "по новому QR", можно раскомментировать:
            /*
            DB::table('st_logins')
                ->where('id_login', $user->id_login)
                ->update([
                    'two_factor_secret' => null,
                ]);
            */

            // очищаем кеш логина/пароля
            cache()->forget("user");
            cache()->forget("password");

            // успешно → продолжаем обычную авторизацию
            $request->merge([
                'name' => $username,
                'password' => $password,
            ]);

            // не запускаем 2FA второй раз внутри signin
            $this->skip2FA = true;
            $response = $this->signin($request);
            $this->skip2FA = false;

            return $response;

        } catch (Exception $e) {
            Log::error('Ошибка verify2FALogin: ' . $e->getMessage());
            return response()->json(['error' => 'Ошибка проверки 2FA: ' . $e->getMessage()], 500);
        }
    }

    // глобальный параметр 0/1/2
        public function get2FAModeValue(Request $request)
    {
        $info = $this->readGlobalTwoFactorMode();
        return response()->json([
            'success' => true,
            'mode' => $info['mode'],
            'value' => $info['value'],
            'description' => $info['description'],
        ]);
    }

    /**
     * Обновление флага two_factor_enabled для пользователя с учётом глобального режима
     */
    public function updateUser2FAPreference(Request $request)
    {
        $modeInfo = $this->readGlobalTwoFactorMode();
        $globalMode = $modeInfo['mode'];

        $enabledRequested = (bool) $request->input('enabled', false);

        $authUser = Auth::user();
        $userId = $authUser->id_login ?? $authUser->id ?? null;

        if (!$userId) {
            $userId = $request->input('user_id');
        }

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Не удалось определить пользователя для 2FA',
            ], 400);
        }

        $user = DB::table('st_logins')->where('id_login', $userId)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Пользователь не найден',
            ], 404);
        }

        $userMode = (int) ($user->two_factor_mode ?? 1);
        if (!in_array($userMode, [0, 1, 2], true)) {
            $userMode = 1;
        }
        $isPrivileged = ($userMode === 2);

        if ($globalMode === 0) {
            return response()->json([
                'success' => false,
                'enabled' => false,
                'message' => '2FA отключена на уровне системы. Изменение настроек невозможно.',
            ], 400);
        }

        if ($globalMode === 2 && $isPrivileged && $enabledRequested === false) {
            return response()->json([
                'success' => false,
                'enabled' => true,
                'message' => 'Нельзя отключить 2FA для привилегированного пользователя при текущем режиме системы.',
            ], 400);
        }

        try {
            DB::table('st_logins')
                ->where('id_login', $userId)
                ->update([
                    'two_factor_enabled' => $enabledRequested,
                ]);
        } catch (\Throwable $e) {
            Log::error('Ошибка обновления two_factor_enabled: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'enabled' => (bool) $user->two_factor_enabled,
                'message' => 'Ошибка при сохранении настроек 2FA',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'enabled' => $enabledRequested,
            'message' => $enabledRequested ? '2FA включена' : '2FA отключена',
        ]);
    }

        /**
     * Информация о настройке 2FA для текущего пользователя
     */
    public function getUser2FAPreference(Request $request)
    {
        $modeInfo = $this->readGlobalTwoFactorMode();
        $globalMode = $modeInfo['mode'];

        // Пытаемся взять текущего авторизованного пользователя
        $authUser = Auth::user();
        $userId = $authUser->id_login ?? $authUser->id ?? null;

        // fallback: можно передать id через query (?user_id=...)
        if (!$userId) {
            $userId = $request->input('user_id');
        }

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Не удалось определить пользователя для 2FA',
            ], 400);
        }

        $user = DB::table('st_logins')->where('id_login', $userId)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Пользователь не найден',
            ], 404);
        }

        $userMode = (int) ($user->two_factor_mode ?? 1);
        if (!in_array($userMode, [0, 1, 2], true)) {
            $userMode = 1;
        }

        $isPrivileged = ($userMode === 2);
        $hasSecret = !empty($user->two_factor_secret);
        $enabled = (bool) $user->two_factor_enabled;

        $canChange = true;
        $configured = $hasSecret;
        $message = '';

        switch ($globalMode) {
            case 0:
                $enabled = false;
                $canChange = false;
                $message = '2FA отключена на уровне системы';
                break;

            case 1:
                $canChange = true;
                if (!$hasSecret) {
                    $message = '2FA не настроена';
                } elseif ($enabled) {
                    $message = '2FA включена';
                } else {
                    $message = '2FA настроена, но выключена';
                }
                break;

            case 2:
                if ($isPrivileged) {
                    $enabled = true;
                    $canChange = false;
                    if (!$hasSecret) {
                        $message = 'Для привилегированных пользователей 2FA обязательна, но ещё не настроена';
                    } else {
                        $message = '2FA обязательна для данного пользователя';
                    }
                } else {
                    $canChange = true;
                    if (!$hasSecret) {
                        $message = '2FA не настроена';
                    } elseif ($enabled) {
                        $message = '2FA включена';
                    } else {
                        $message = '2FA настроена, но выключена';
                    }
                }
                break;
        }

        return response()->json([
            'success' => true,
            'enabled' => $enabled,
            'configured' => $configured,
            'canChange' => $canChange,
            'globalMode' => $globalMode,
            'message' => $message,
        ]);
    }

    /**
     * Публичный метод: проверка, является ли пользователь привилегированным
     * (two_factor_mode = 2 в st_logins).
     *
     * Используется на экране логина, поэтому НИКАКОЙ авторизации тут быть не должно.
     */
    public function checkUserPrivileges(Request $request)
    {

        try {
            $username = $request->input('username');

            if (!$username) {
                return response()->json([
                    'success' => true,
                    'is_privileged' => false,
                ]);
            }

            $user = DB::table('st_logins')
                ->select('id_login')
                ->where('login_value', $username)
                ->first();

            if (!$user) {
                return response()->json([
                    'success' => true,
                    'is_privileged' => false,
                ]);
            }

            $isPrivileged = $this->isPrivilegedUser($user);

            return response()->json([
                'success' => true,
                'is_privileged' => $isPrivileged,
                'user_id' => $user->id_login,
            ]);
        } catch (\Throwable $e) {
            Log::error('Ошибка проверки привилегий 2FA: ' . $e->getMessage(), [
                'username' => $request->input('username'),
            ]);

            return response()->json([
                'success' => false,
                'is_privileged' => false,
            ], 500);
        }
    }

    /**
     * Очистка 2FA секрета для ТЕКУЩЕГО авторизованного пользователя
     * (вызывается из профиля через /api/auth/clear-2fa-secret)
     */
    public function clear2FASecret(Request $request)
    {
        try {
            $username = $request->input('username');
            $userId = $request->input('user_id');

            if (!$username && !$userId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Не указан пользователь'
                ], 400);
            }

            $query = DB::table('st_logins');

            if ($userId) {
                $query->where('id_login', $userId);
            } else {
                $query->where('login_value', $username);
            }

            $user = $query->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Пользователь не найден'
                ], 404);
            }

            $this->clearUser2FASecret($user->id_login);

            return response()->json([
                'success' => true,
                'message' => 'Секрет 2FA очищен'
            ]);
        } catch (Exception $e) {
            Log::error('Ошибка clear2FASecret: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Ошибка очистки 2FA: ' . $e->getMessage()
            ], 500);
        }
    }

    public function signinApplication(Request $request) {
        
        $appName = null;
        $roleId = null;

        $logId = $request->input('log_id');

        if ($request->has('role')) {
            // роль указана в запросе
            $role = $request->input('role');
            $roleId = $role['role_id'];
        } 
        $uid = $request->has('uid') ? $request->input('uid') : auth()->user()->id;
        if ($request->has('appName')) {
            // приложение указано в запросе
            $appName = $request->input('appName');
        } 
        // получаем список приложений доступных пользователю
        $response = $this->checkAccountPermissionApps($uid);

        if (!array_key_exists('error',$response)) {
            
            if (! $appName) {
                // не указано приложение
                if ($roleId) {
                    // задана роль
                    foreach ($response["availableApp"] as $app) {
                        if ($app['app_name'] == $role['roles_apps'][0]) {
                            $appName = $app["app_name"];
                            break;        
                        }
                    }
                } else {//не ролевой режим и приложение не указано, берем первое из списка доступных приложений 
                    $appName = $response["availableApp"][0]["app_name"];
                }
            } 
            // актуализируем признак наличия регистрации приложения 
            $isExists = false; 
            // ищем приложение по наименованию в списке приложений, зарегистрированных в метабазе
            foreach($response["availableApp"] as $application) {

                if ( $isExists = $application['app_name'] == $appName) {
                    // указанное приложение найдено в спсике доступных зарегистрированных 
                    // системный идентификатор приложения
                    $appId = $application['app_id'];
                    // url - приложения
                    $appUrl = $application['app_url'];
                    // список всех зарегистрированных приложений
                    $appsList = $response['availableApp'];
                    // фиксируем в журнале вход в систему
                    $logIdDetail = $this->auditSession(auth()->check() ? auth()->user()->id : $request->input('uid'),$appId,'Осуществлен выбор приложения', $logId);
                    // если возращена строка, то это сообщение об ошибке фиксации входа
                    $logIdDetail = gettype($logIdDetail)=="string" ? -1 : $logIdDetail; 
                    // обновляем токен доступа, не аннулировая токен и не сбрасывавая claims (forceForever = false, $resetClaims = false)
                    if(Cache::get('web_register') !== 'integrated'){
                        $rawtoken = $this->jwt()->claims([
                            'appId' => $appId,      // идентификатор приложение 
                            'appsList' => $appsList, // список доступных приложений
                            'logId' => $logIdDetail,       // идентификатор журнальной записи
                            'roleId' => $roleId
                            ])->refresh(false,false);
                            // $token = $this->createNewToken($rawtoken);

                    } else {
                        $rawtoken = $_SERVER["HTTP_AUTHORIZATION"];
                    }
                    $token = $this->createNewToken($rawtoken);
                    // формируем ответ
                    // $responseData['token'] = $token;
                    // идентификатор приложения
                    $responseData['appId'] = $appId;
                    // название сервиса например: mngobj, mngacc и т.п
                    $responseData['appUrl'] = $appUrl;
                    // роль, при использовании ролевого режима
                    if ($roleId) $responseData['role'] = $role['role_name'];
                    if ("KomdivWeb" == $appName || 'TileWeb' == $appName || 'SearchWeb'== $appName) {
                        // для "редактора данных" загружаем дескрипторы
                        try {
                            $this->loadDescriptors($appId, $uid,$roleId);
                        } catch (Exception $e) {
                                return response()->json([
                                    'error' => 'Ошибка. Причина: '  . $e->getMessage()
                                ]);
                        } 
                    }
                    break;
                }
            }
            if ($isExists) {
                if ($roleId) {
                    return response()->json($responseData)->cookie(
                        'token', $token['token'], $token['ttl'], '/', null, false, true
                    );
                } else {
                    return response()->json($responseData);
                }    
            } else {
                return response()->json(["error" => "Неизвестное приложение. Работа в системе невозможна<br />Обратитесь в техническую поддержку"]);
            }
        } else {
            // ошибка при проверки авторизации
            return response()->json($response);
        }
    }

    public function register(Request $request)
    {

        if ($request->json('individual')) {

            $validator = Validator::make($request->only('name', 'email', 'password'), [
                'name' => 'required|string|between:2,100|regex:/^.+@*.+$/i',
                'email' => 'required|string|email|max:100',
                'password' => 'required|string|min:6',
                'userName' => 'alpha',
            ]);
            if ($validator->fails()) {
                $_msg = '';
                $_errors = $validator->errors()->all();
                foreach ($_errors as $val) {
                    $_msg .= " $val";
                }
                // $_errors = $_errors['messages'];
                // return response()->json($validator->errors()->toJson(), 400);
                return response()->json(['error' => "$_msg."]);
            }
            $name = $request->json('name');
            $email = mb_strtolower(trim($request->json('email')));
            $typeReg = $request->json('typeReg');
            $password = bcrypt($request->json('password'));
            $userName = $request->json('userName');
            $individual = 1;

            if ($typeReg == 'standard') { // Стандарт

                $sql = DB::connection()->getPdo()->prepare("SELECT * FROM st_logins WHERE login_value = :p_name or lower(email) = :p_email");
                $sql->execute(['p_name' => $name, 'p_email' => $email]);
                $qres = $sql->fetchAll(\PDO::FETCH_ASSOC);

                if ($qres) {
                    if ($qres[0]['login_value'] == $name && mb_strtolower($qres[0]['email']) == $email) {
                        return response()->json(["error" => "Пользователь $name и электронная почта $email уже зарегистрирован в системе."], 400);
                    } else
                        if ($qres[0]['login_value'] == $name) {
                            return response()->json(["error" => "Пользователь $name уже зарегистрирован в системе."], 400);
                        } else
                            if (mb_strtolower($qres[0]['email']) == $email) {
                                return response()->json(["error" => "Адрес электронной почты $email уже зарегистрирован в системе."], 400);
                            }
                } else {
                    $user = User::create([
                        'name' => $name,
                        'email' => $email,
                        'fio' => $userName,
                        'password' => $password,
                        'urole' => 'менеджер',
                        'status' => 'A',
                        'individual' => 1
                    ]);
                    $loginIdSql = DB::connection()->getPdo()->prepare("SELECT id_login FROM st_logins WHERE login_value = :p_name AND email = :p_email");
                    $loginIdSql->execute(['p_name' => $name, 'p_email' => $email]);
                    $loginIdResult = $loginIdSql->fetch(\PDO::FETCH_ASSOC);

                    if ($loginIdResult) {
                        $user_id = $loginIdResult['id_login'];
                        $this->grantGroupGuest($user_id);
                        return response()->json(["result" => "Пользователь успешно зарегистрирован.", "id_login" => $user_id], 201);
                    } else {
                        return response()->json(["error" => "Ошибка при получении id_login."], 400);
                    }
                }
            } else { // Аккаунт
                $sql = DB::connection()->getPdo()->prepare("SELECT * FROM st_logins WHERE lower(email) = :p_email and state_login in ('A', 'А')");
                $sql->execute(['p_email' => $email]);
                $dataUser = $sql->fetchAll(\PDO::FETCH_ASSOC);
                $date = date('Y-m-d H:i:s');
                switch (count($dataUser)) {
                    case 0:
                        return response()->json(["error" => "Адрес электронной почты $email не связан с учетной записью $name в системе."], 400);
                    case 1:
                        if ($dataUser[0]['login_value'] == $name) {
                            DB::update("UPDATE st_logins SET login_pass = :p_password, name_user = :p_userName, individual = :p_individual, date_registration = :p_date
                                        WHERE login_value = :p_name",
                                [
                                    ":p_password" => $password,
                                    ":p_userName" => $userName,
                                    ":p_individual" => $individual,
                                    ":p_name" => $name,
                                    ":p_date" => $date
                                ]
                            );
                            return response()->json(["result" => "Пользователь успешно зарегистрирован."], 201);
                        } else {
                            return response()->json(["error" => "Учетная запись $name не зарегистрирована в системе."], 400);
                        }
                    default:
                        return response()->json(["error" => "Адрес электронной почты $email уже зарегистрирован в системе."], 400);
                }
            }
        } else {
            $this->registerOrganisation($request);
        }
    }

    public function grantGroupGuest($user_id)
    {
        $pdo = DB::connection()->getPdo();  // Подключение к базе данных

        // Проверяем существование группы "Гости"
        $sql = $pdo->prepare("SELECT count(*) FROM ss_groups WHERE lower(group_short_name) = 'гость' OR lower(group_short_name) = 'гости'");
        $sql->execute();
        $i_flag = $sql->fetchColumn();

        // Если группа "Гости" не существует, создаем ее
        if ($i_flag < 1) {
            $pdo->exec("INSERT INTO ss_groups (group_short_name, group_full_name) VALUES ('Гости', 'Гости')");
        }

        // Получаем ID группы "Гости"
        $sql = $pdo->prepare("SELECT id_group FROM ss_groups WHERE lower(group_short_name) = 'гость' OR lower(group_short_name) = 'гости'");
        $sql->execute();
        $GropID = $sql->fetchColumn();

        // Добавляем пользователя в группу "Гости"
        $sql = $pdo->prepare("INSERT INTO ss_group_members (id_group, id_login, is_power_user) VALUES (:id_group, :id_login, 0)");
        $sql->execute([':id_group' => $GropID, ':id_login' => $user_id]);

        // Вызываем функцию mb_set_user_grant_as_group
        $sql = $pdo->prepare("SELECT mb_set_user_grant_as_group(0, :GropID, :user_id)");
        $sql->execute([':GropID' => $GropID, ':user_id' => $user_id]);
        $out = $sql->fetchColumn();

        return $out;
    }

    protected function respondWithToken($token)
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $this->jwt()->factory()->getTTL() * 60
        ]);
    }

    //  Токен в sessionStorage
    // protected function createNewToken($token){
    //     $t = auth()->factory()->getTTL() * 60;
    //     return [
    //         'access_token' => $token,
    //         'token_type' => 'bearer',
    //         'expires_in' => $t
    //         // 'user' => auth()->user()
    //     ];
    // }


    //  Токен в куки
    protected function createNewToken($token)
    {
        return [
            'token' => $token,
            'ttl' => $this->jwt()->factory()->getTTL()
        ];
    }

    protected function registerOganization(Request $request)
    {
        $user = User::create([
            'name' => $request->json('name'),
            'email' => $request->json('email'),
            'fio' => $request->json('userName'),
            'password' => bcrypt($request->json('password')),
            'urole' => 'менеджер',
            'status' => 'А',
            'individual' => 0
        ]);
        $data = [];
        $data['uid'] = $user->id;
        $data['name'] = $user->name;
        $data['userName'] = $user->userName;
        $data['role'] = $user->urole;
        $data['email'] = $user->email;
        $data['status'] = $user->status;
        return response()->json($data);
    }

    protected function openSession(Request $request, $token)
    {
        // открываем сессию
        // сохраняем профиль пользователя в сессии
        $default = config('database.default');
        $connection = config("database.connections.$default");
        $data = [];
        $meta = [];

        $data['uid'] = $request->user()->id; // 
        $data['name'] = $request->user()->name; // 
        $data['fio'] = $request->user()->fio;
        $data['role'] = $request->user()->urole;
        $data['email'] = $request->user()->email;
        $data['status'] = trim($request->user()->status);
        $data['individual'] = trim($request->user()->individual);
        $data['phone'] = $request->user()->phone;
        $data['db'] = $connection['database'] ?? null;
        $data['host'] = $connection['host'] ?? null;
        $data['port'] = $connection['port'] ?? null;
        $data['cgi_service'] = config('komdiw.report_service');
        $data['cgi_port'] = config('komdiw.report_port');

        $data['role_user'] = DB::table('st_logins')->where('id_login', $request->user()->id)->value('role_user');

        $avatar = $request->user()->avatar;
        if (is_resource($avatar)) {
            $avatar = stream_get_contents($avatar);
        }
        $data['photo'] = $avatar;

        $meta['url'] = $request->root();

        $meta['token'] = $token;

        if ($data['status'] != 'L') {
            // определяем список всех приложений доступных пользователю
            $response = $this->checkAccountPermissionApps($request->user()->id);

            if (!array_key_exists('error', $response)) {
                // формируем ответ
                $responseData = [
                    'roleMode' => $response['roleMode'],
                    'rolesList' => $response['rolesList'],
                    'data' => $data,
                    'meta' => $meta
                ];
                // определяем кол-во доступных приложений
                if (count($response['availableApp']) === 1) {
                    // для пользователя доступно одно приложение
                    $responseData['appId'] = $response['availableApp'][0]['app_id'];
                    $responseData['availableApp'] = $response['availableApp'][0]['app_name'];
                    $responseData['appUrl'] = $response['availableApp'][0]['app_url'];
                    $responseData['data']['nameApp'] = $response['availableApp'][0]['app_name'];
                } else {
                    // для пользователя доступны несколько приложений
                    $responseData['appId'] = null;
                    $responseData['availableApp'] = array_map(function ($a) {
                        return $a['app_name'];
                    }, $response['availableApp']);
                    $responseData['appUrl'] = null;
                    $responseData['data']['availableApp'] = $responseData['availableApp']; //??????
                }
                // фиксируем в журнале вход пользователя в систему 
                $logId = $this->auditSession($request->user()->id, $responseData['appId'], $responseData['appId'] ? 'Осуществлен вход в систему' : 'ALLPAGES');

                if (gettype($logId) == "string") {
                    $responseData['logId'] = -1;
                    $responseData['logError'] = $logId;
                } else {
                    $responseData['logId'] = $logId;
                }
                // возвращаем данные аутентификации
                $response = $responseData;
            }
        } else {
            $response["error"] = "Ваша учетная запись заблокирована! Обратитесь к администратору.";
        }
        return $response;
    }

    public function getRegistrationType()
    {
        try {
            $registrationType = DB::SelectOne("select value_constant as val from st_gbl_constants where upper(abbr) ='WEB_REGISTER'");
            if ($registrationType) {
                return response()->json(['data' => $registrationType]);
            } else {
                return response()->json([
                    'error' => 'В cистеме не настроен способ регистрации пользователей.<br />Сообщите администратору cистемы.'
                ]);
            }
        } catch (PDOException $e) {
            return response()->json([
                'error' => 'Ошибка доспута к данным БД. Причина: ' . $e->getMessage(),
            ]);
        }
    }

    public function signout(Request $request)
    {
        try {
            $msg = 'Работа в системе завершена.';
            $logId = intval($request->input('log_id'));
            $driver = config('database.default');
            $data_time = ($driver === 'pgsql')
                ? date("Y-m-d H:i:s.ms")
                : date("Y-m-d H:i:s");

            //Выход из системы
            if ($logId != -1) {
                DB::update(sprintf(
                    "update st_log_users set time_exit = '%s', state_login = '%s' where id_log = %d",
                    $data_time,
                    'OK',
                    $logId
                ));

                // Обновление времени выхода для всех детальных записей
                DB::update(sprintf(
                    "update st_log_users_detail set time_exit = '%s', state_login = '%s' where id_log = %d and time_exit is null",
                    $data_time,
                    'OK',
                    $logId
                ));

                // $this->auditSession($request->user()->id, null, 'Осуществлен выход из системы');
            }
        } catch (PDOException $e) {
            $msg .= '<br />Ошибка журналирования завершения работы в системе. Причина: ' . $e->getMessage();
        }

        try {
            // Очистка кэша приложения
            // Cache::forget('isPostgres');

            // Очистка кэша маршрутов
            // Artisan::call('route:clear');

            // Очистка кэша конфигурации
            // Artisan::call('config:clear');

            // // Очистка кэша представлений
            // Artisan::call('view:clear');

            // Очистка кэша событий
            // Artisan::call('event:clear');

            auth()->logout();
        } catch (JWTException $e) {
            if ($e->getMessage() !== "You must have the blacklist enabled to invalidate a token.") {
                throw $e;
            }
        }

        // return response()->json(['message' => 'User successfully signed out']);
        $response = response()->json([
            'status' => 'success',
            'msg' => $msg
        ], 200)->cookie('token', '', -1, '/', null, false, true);
        // $response->headers->setCookie($cookie);
        $response->header('cache-control', 'no-store,no-cache,must-revalidate');
        $response->header('pragma', 'no-cache');
        $response->header('expires', '0');

        return $response;
    }

    // private function clearMemory(ApplicationController $app) {
    //     // формируем сессионный ключ
    //     $sessionKey = sprintf('%d_%d',auth()->payload()->get('iat'),auth()->user()->id);
    //     // вытаскиваем пользовательские sql-запросы 
    //     $gridQueries = $app->getSessionGridQueries();
    //     // проверяе их наличие
    //     if ($gridQueries && count($gridQueries)) {
    //         // формируем список ключей запросов
    //         $keysList = array_keys($gridQueries);
    //         // получаем запросы текущего пользователя
    //         $userKeys = preg_grep($sessionKey,$keysList);
    //         // удаляем запросы текущего пользователя
    //         foreach ($userKeys as $i => $val) {
    //             unset($gridQueries[$i]);
    //         }
    //     }
    // }

    // формирование списка доступных для учетной записи приложений
    private function allowLogin($lockTime, $user, $lockDateTime)
    {
        $timeNow = strtotime(date("Y-m-d H:i:s"));
        $timeOld = new \DateTime($lockDateTime);
        $timeOld = strtotime($timeOld->format('Y-m-d H:i:s'));
        $minuts = ceil(($timeNow - $timeOld) / 60);

        $result = $minuts >= $lockTime;
        if ($result) {
            DB::table('st_logins')
                ->where('login_value', '=', $user)
                ->update([
                    'date_lock_time' => null,
                    'number_input' => 0
                ]);
        }
        return $result;
    }

    public function is2faMethod(): bool
    {
        $modeInfo = $this->readGlobalTwoFactorMode();
        return $modeInfo['mode'] !== 0;
    }

    /**
     * Принудительная очистка 2FA секрета по user_id или username
     * (админский сценарий, маршрут /api/auth/force-clear-2fa-secret)
     */
    public function forceClear2FASecret(Request $request)
    {
        try {
            $userId = $request->input('user_id');

            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Не указан идентификатор пользователя'
                ], 400);
            }

            $this->clearUser2FASecret($userId);

            return response()->json([
                'success' => true,
                'message' => 'Секрет 2FA принудительно очищен'
            ]);
        } catch (Exception $e) {
            Log::error('Ошибка forceClear2FASecret: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Ошибка принудительной очистки 2FA: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Получение числового режима 2FA (0/1/2) из глобальных настроек.
     */
    private function get2FAMode(): int
    {
        $info = $this->readGlobalTwoFactorMode();
        Log::info(print_r($info,true));;
        return isset($info['mode']) ? (int) $info['mode'] : 0;
    }

    private function readGlobalTwoFactorMode(): array
    {
        try {
            $row = DB::table('st_gbl_constants')
                ->where('abbr', '2FA_MODE') // обязательно 2FA_MODE
                ->first();
        } catch (\Throwable $e) {
            Log::error('Ошибка чтения 2FA_MODE: ' . $e->getMessage());

            return [
                'mode' => 0,
                'value' => '0',
                'description' => '2FA отключена (ошибка чтения константы)',
            ];
        }

        if (!$row) {
            return [
                'mode' => 0,
                'value' => '0',
                'description' => '2FA отключена (константа 2FA_MODE не задана)',
            ];
        }

        $value = trim((string) $row->value_constant);
        $mode = (int) $value;

        if (!in_array($mode, [0, 1, 2], true)) {
            // любое некорректное значение — считаем как 0
            $mode = 0;
            $value = '0';
        }

        // можно вернуть полное  описание, если надо
        $description = match ($mode) {
            0 => '2FA отключена для всех пользователей',
            1 => '2FA доступна всем пользователям (можно включать/отключать)',
            2 => '2FA обязательна для привилегированных пользователей',
            default => '2FA отключена (некорректное значение)',
        };

        return [
            'mode' => $mode,
            'value' => $value,
            'description' => $description,
        ];
    }

    /**
     * Нужно ли применять 2FA к данному пользователю
     */
    private function requires2FA($user): bool
    {
        try {
            if (!$user) {
                return false;
            }

            $globalMode = $this->get2FAMode(); // 0 / 1 / 2

            // Берём настройки из st_logins
            $settings = DB::selectOne("
            SELECT two_factor_mode, two_factor_enabled, two_factor_secret
            FROM st_logins
            WHERE id_login = ?
        ", [$user->id]);

            if (!$settings) {
                return false;
            }

            $userMode = (int) ($settings->two_factor_mode ?? 1); // 1 - обычный, 2 - привилегированный
            $enabled = (bool) $settings->two_factor_enabled;    // чекбокс
            $hasSecret = !empty($settings->two_factor_secret);   // уже есть QR?

            switch ($globalMode) {
                case 0:
                    // 0 - глобально отключено
                    return false;

                case 1:
                    // 1 - по желанию пользователя:
                    // чекбокс включен → 2FA нужна (если секрета нет, пойдём на настройку)
                    return $enabled;

                case 2:
                    // 2 - обязательна для привилегированных
                    if ($userMode === 2) {
                        // привилегированный → всегда требуем 2FA
                        return true;
                    }
                    // обычный пользователь - как в режиме 1 (по чекбоксу)
                    return $enabled;

                default:
                    return false;
            }
        } catch (\Throwable $e) {
            Log::error("requires2FA error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Отправка резервного кода 2FA (публично)
     */
    public function sendBackup2FACode(Request $request)
    {
        $response = $this->sendBackupCodeInternal($request);
        $status = isset($response['error']) ? 422 : 200;
        return response()->json($response, $status);
    }

    /**
     * Проверка резервного кода 2FA (публично)
     */
    public function verifyBackup2FACode(Request $request)
    {
        return $this->verifyBackupCodeInternal($request);
    }

    /**
     * Обработка неудачной попытки входа
     */
    private function handleFailed($user, $name, $is2FA = false)
    {
        try {
            $errorInput = $this->getErrorInputCount();
            $lockTime = $this->getLockTimeMinutes();

            if (!$user) {
                return [
                    'error' => 'Неизвестная учетная запись!',
                    'attempts' => 0,
                    'blocked' => false
                ];
            }

            $currentUser = DB::selectOne("
                SELECT number_input, date_lock_time, state_login
                  FROM st_logins
                 WHERE login_value = ? OR id_login = ?
            ", [$name, $user->id ?? $user->id_login ?? null]);

            if (!$currentUser) {
                return [
                    'error' => 'Учетная запись не найдена!',
                    'attempts' => 0,
                    'blocked' => false
                ];
            }

            $numberInput = (int) $currentUser->number_input;
            $numberInput++;

            if ($numberInput >= $errorInput) {
                DB::table('st_logins')
                    ->where('login_value', '=', $name)
                    ->update([
                        'date_lock_time' => date("Y-m-d H:i:s.ms"),
                        'number_input' => $numberInput
                    ]);

                $this->auditSession($user->id, null, "Учетная запись заблокирована на $lockTime минут!");

                return [
                    'error' => "Учетная запись заблокирована на $lockTime минут из-за $errorInput неудачных попыток входа!",
                    'attempts' => $numberInput,
                    'blocked' => true
                ];
            }

            DB::table('st_logins')
                ->where('login_value', '=', $name)
                ->update(['number_input' => $numberInput]);

            return [
                'error' => 'Логин или пароль не прошли аутентификацию. Попробуйте ещё раз!',
                'attempts' => $numberInput,
                'blocked' => false
            ];
        } catch (Exception $e) {
            return [
                'error' => 'Ошибка при обработке неудачной попытки входа: ' . $e->getMessage(),
                'attempts' => 0,
                'blocked' => false
            ];
        }
    }

    /**
     * Проверка блокировки 2FA
     */
    private function check2FALock($user)
    {
        $userId = $user->id_login ?? $user->id ?? null;
        if (!$userId) {
            return ['blocked' => false];
        }

        $currentUser = DB::table('st_logins')
            ->where('id_login', $userId)
            ->first();

        if (!$currentUser) {
            return ['blocked' => false];
        }

        if ($currentUser->date_lock_time) {
            $lockTime = $this->getLockTimeMinutes();

            $timeNow = now();
            $timeLock = Carbon::parse($currentUser->date_lock_time);
            $minutesPassed = $timeNow->diffInMinutes($timeLock);

            if ($minutesPassed < $lockTime) {
                $remainingTime = $lockTime - $minutesPassed;
                return [
                    'blocked' => true,
                    'remaining_time' => $remainingTime,
                    'lock_time' => $lockTime
                ];
            } else {
                DB::table('st_logins')
                    ->where('id_login', $userId)
                    ->update([
                        'date_lock_time' => null,
                        'number_input' => 0,
                    ]);
            }
        }

        return ['blocked' => false];
    }

    /**
     * Обработка неудачной попытки 2FA
     */
    private function handleFailed2FA($user)
    {
        try {
            $errorInput = $this->getErrorInputCount();
            $lockTime = $this->getLockTimeMinutes();

            $userId = $user->id_login ?? $user->id ?? null;
            if (!$userId) {
                return [
                    'error' => 'Пользователь не найден',
                    'attempts' => 0,
                    'max_attempts' => $errorInput,
                    'remaining_attempts' => $errorInput,
                    'blocked' => false
                ];
            }

            $currentUser = DB::table('st_logins')
                ->where('id_login', $userId)
                ->first();

            if (!$currentUser) {
                return [
                    'error' => 'Пользователь не найден',
                    'attempts' => 0,
                    'max_attempts' => $errorInput,
                    'remaining_attempts' => $errorInput,
                    'blocked' => false
                ];
            }

            $numberInput = (int) ($currentUser->number_input ?? 0);
            $numberInput++;

            if ($numberInput >= $errorInput) {
                DB::table('st_logins')
                    ->where('id_login', $userId)
                    ->update([
                        'date_lock_time' => now(),
                        'number_input' => $numberInput
                    ]);

                $this->auditSession($userId, null, "Учетная запись заблокирована на $lockTime минут из-за неудачных попыток 2FA");

                return [
                    'error' => "Учетная запись заблокирована на $lockTime минут из-за $errorInput неудачных попыток ввода кода!",
                    'attempts' => $numberInput,
                    'max_attempts' => $errorInput,
                    'remaining_attempts' => 0,
                    'blocked' => true,
                    'lock_time' => $lockTime,
                    'remaining_time' => $lockTime * 60
                ];
            }

            DB::table('st_logins')
                ->where('id_login', $userId)
                ->update([
                    'number_input' => $numberInput,
                    'date_lock_time' => null,
                ]);

            $remaining = max(0, $errorInput - $numberInput);

            return [
                'error' => 'Неверный код 2FA',
                'attempts' => $numberInput,
                'max_attempts' => $errorInput,
                'remaining_attempts' => $remaining,
                'blocked' => false
            ];
        } catch (Exception $e) {
            return [
                'error' => 'Ошибка обработки 2FA: ' . $e->getMessage(),
                'attempts' => 0,
                'max_attempts' => $this->getErrorInputCount(),
                'remaining_attempts' => $this->getErrorInputCount(),
                'blocked' => false
            ];
        }
    }

    /**
     * Обработка входа с 2FA
     */
    private function handle2FALogin($user)
    {
        try {
            $lockCheck = $this->check2FALock($user);

            if (!empty($lockCheck['blocked']) && $lockCheck['blocked']) {
                return response()->json([
                    'requires_2fa' => true,
                    'setup_mode' => true,
                    'account_blocked' => true,
                    'lock_time' => $lockCheck['lock_time'],
                    'lock_time_remaining' => $lockCheck['remaining_time'] * 60,
                    'remaining_attempts' => 0,
                    'message' => 'Учетная запись заблокирована'
                ]);
            }

            $errorInput = $this->getErrorInputCount();
            $numberInput = (int) ($user->number_input ?? 0);
            $remainingAttempts = $errorInput - $numberInput;
            $remainingAttempts = max(0, $remainingAttempts);

            Log::info("Инициирован вход с 2FA", [
                'user_id' => $user->id_login ?? $user->id ?? null,
                'username' => $user->login_value ?? $user->name ?? null,
                'remaining_attempts' => $remainingAttempts
            ]);

            return $this->generateQrCodeFor2FA($user, $remainingAttempts);

        } catch (Exception $e) {
            Log::error('Ошибка входа с 2FA: ' . $e->getMessage(), [
                'user_id' => $user->id_login ?? $user->id ?? null,
                'username' => $user->login_value ?? $user->name ?? null
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Ошибка двухфакторной аутентификации: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Генерация QR-кода для настройки 2FA
     */
    private function generateQrCodeFor2FA($user, int $remainingAttempts = 3)
    {
        $userId = $user->id_login ?? $user->id ?? null;
        $numberInput = (int) ($user->number_input ?? 0);
        $maxAttempts = $this->getErrorInputCount();
        $remainingAttempts = max(0, $maxAttempts - $numberInput);

        if (!$userId) {
            Log::error('Не удалось определить id пользователя для генерации QR-кода 2FA', [
                'user' => $user,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка двухфакторной аутентификации: не удалось определить пользователя'
            ], 500);
        }

        $login = $user->login_value ?? $user->name ?? null;
        $email = $user->email ?? $login ?? 'user@localhost';

        $google2fa = new Google2FA();
        $secretKey = $google2fa->generateSecretKey();
        $sessionToken = bin2hex(random_bytes(32));

        Cache::put("2fa_setup_{$sessionToken}", [
            'user_id' => $userId,
            'secret' => $secretKey,
            'user_data' => $user,
        ], 600);

        $companyName = $this->getCompanyName();

        $qrCodeUrl = $google2fa->getQRCodeUrl(
            $companyName,
            $email,
            $secretKey
        );

        $qrCodeImage = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($qrCodeUrl);

        return response()->json([
            'success' => true,
            'requires_2fa' => true,
            'setup_mode' => true,
            'session_token' => $sessionToken,
            'qr_code' => $qrCodeImage,
            'attempts' => $numberInput,
            'max_attempts' => $maxAttempts,
            'remaining_attempts' => $remainingAttempts,
            'message' => 'Введите 6-значный код из приложения-аутентификатора'
        ]);
    }

    /**
     * Получение названия компании из констант
     */
    private function getCompanyName()
    {
        try {
            $result = DB::selectOne("
                SELECT value_constant
                  FROM st_gbl_constants
                 WHERE abbr = 'WEB_IAS_TITLE'
            ");

            return $result ? $result->value_constant : 'КИПС КОМДИВ';
        } catch (Exception $e) {
            return 'КИПС КОМДИВ';
        }
    }

    /**
     * Обертки для текущих маршрутов
     */
    public function sendBackupCode(Request $request)
    {
        return $this->sendBackup2FACode($request);
    }

    public function verifyBackupCode(Request $request)
    {
        try {
            $login = trim((string) $request->input('login'));
            $code  = trim((string) $request->input('code'));

            if ($login === '' || $code === '') {
                return response()->json([
                    'error' => 'Укажите логин и одноразовый код'
                ], 422);
            }

            // 1. Получаем пользователя
            $user = DB::table('st_logins')
                ->where('login_value', $login)
                ->first();

            if (!$user) {
                return response()->json([
                    'error' => 'Пользователь не найден'
                ], 404);
            }

            $userId = $user->id_login;

            // 2. Берём код из кэша (СТРОГО по userId)
            $cacheKey = "backup_2fa_code_{$userId}";
            $cachedData = Cache::get($cacheKey);

            if (!$cachedData || empty($cachedData['code'])) {
                return response()->json([
                    'error' => 'Код не был запрошен или истёк'
                ], 400);
            }

            // 3. Проверяем код (без увеличения number_input!)
            if ((string) $cachedData['code'] !== (string) $code) {
                return response()->json([
                    'error' => 'Неверный одноразовый код'
                ], 401);
            }

            // 4. Код корректный — чистим кэш
            Cache::forget($cacheKey);

            // 5. СБРАСЫВАЕМ счётчики (ОЧЕНЬ ВАЖНО)
            DB::table('st_logins')
                ->where('id_login', $userId)
                ->update([
                    'number_input'   => 0,
                    'date_lock_time' => null,
                ]);

            // 6. Забираем логин/пароль из кеша (сохранены в signin)
            $username = cache()->get('user');
            $password = cache()->get('password');

            if (!$username || !$password) {
                return response()->json([
                    'error' => 'Сессия входа истекла. Повторите вход.'
                ], 401);
            }

            // 7. Чистим временные данные
            cache()->forget('user');
            cache()->forget('password');

            // 8. Говорим signin НЕ запускать 2FA
            $this->skip2FA = true;

            $request->merge([
                'name'     => $username,
                'password' => $password,
            ]);

            // 9. Обычный вход
            $response = $this->signin($request);

            $this->skip2FA = false;

            return $response;

        } catch (\Throwable $e) {
            Log::error('verifyBackupCode error', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Ошибка проверки одноразового кода'
            ], 500);
        }
    }
   
    /**
     * Внутренний обработчик отправки резервного кода
     */
    private function sendBackupCodeInternal(Request $request): array
    {
        try {
            $login        = trim((string) $request->input('login'));
            $email        = trim((string) $request->input('email'));
            $captchaInput = $request->input('captcha');
            $captchaKey   = $request->input('captchaKey') ?? $request->input('captcha_key');

            if ($login === '' || $email === '') {
                return ['error' => 'Укажите логин и e-mail'];
            }

            // 1. Ищем пользователя
            $user = DB::table('st_logins')
                ->where('login_value', $login)
                ->first();

            // Неверный логин или e-mail
            if (
                !$user ||
                mb_strtolower($user->email) !== mb_strtolower($email)
            ) {
                return [
                    'error' => 'Неверный логин или e-mail',
                    // фронт сам решает, когда показать капчу
                ];
            }

            $userId = $user->id_login;

            // 2. Если CAPTCHA передана — проверяем её
            if ($captchaInput !== null) {
                if (!$captchaKey) {
                    return ['error' => 'Некорректный запрос CAPTCHA'];
                }

                $rules = [
                    'captcha' => 'required|captcha_api:' . $captchaKey . ',default'
                ];

                $validator = Validator::make(
                    ['captcha' => $captchaInput],
                    $rules
                );

                if ($validator->fails()) {
                    // неверная капча - считаем попытки
                    $attempts = (int) ($user->number_input ?? 0) + 1;
                    $max      = $this->getErrorInputCount();
                    $lockTime = $this->getLockTimeMinutes();

                    if ($attempts >= $max) {
                        DB::table('st_logins')
                            ->where('id_login', $userId)
                            ->update([
                                'number_input'   => $attempts,
                                'date_lock_time' => now(),
                            ]);

                        return [
                            'error' => "Учетная запись заблокирована на {$lockTime} минут",
                            'blocked' => true,
                            'lock_time' => $lockTime,
                            'remaining_time' => $lockTime * 60,
                        ];
                    }

                    DB::table('st_logins')
                        ->where('id_login', $userId)
                        ->update([
                            'number_input'   => $attempts,
                            'date_lock_time' => null,
                        ]);

                    $newCaptcha = app('captcha')->create('default', true);

                    return [
                        'error' => 'Неверная CAPTCHA',
                        'captcha_required' => true,
                        'new_captcha' => [
                            'image' => $newCaptcha['img'],
                            'key'   => $newCaptcha['key'],
                        ]
                    ];
                }

                // Верная капча - сборс попыток
                DB::table('st_logins')
                    ->where('id_login', $userId)
                    ->update([
                        'number_input'   => 0,
                        'date_lock_time' => null,
                    ]);
            }

            // 3. Генерируем резервный код
            $backupCode = (string) random_int(100000, 999999);

            Cache::put(
                "backup_2fa_code_{$userId}",
                [
                    'code'       => $backupCode,
                    'created_at' => now()->timestamp,
                ],
                240
            );

            // 4. Отправляем email
            Mail::raw(
                "Ваш одноразовый код: {$backupCode}\n\nКод действует 4 минуты.",
                fn ($m) => $m->to($email)->subject('Одноразовый код для входа')
            );

            return [
                'success' => true,
                'message' => 'Одноразовый код отправлен на e-mail',
                'expires_in' => 240,
                ...(config('app.env') !== 'production'
                    ? ['debug_code' => $backupCode]
                    : []),
            ];

        } catch (\Throwable $e) {
            Log::error('sendBackupCodeInternal error', [
                'message' => $e->getMessage(),
            ]);

            return ['error' => 'Внутренняя ошибка сервера'];
        }
    }


    /**
     * Внутренний обработчик проверки резервного кода
     */
    private function verifyBackupCodeInternal(Request $request)
    {
        try {
            $login = trim((string) $request->input('login'));
            $code = trim((string) $request->input('code'));
            $sessionToken = $request->input('session_token');

            $errorInput = $this->getErrorInputCount();
            $lockTime = $this->getLockTimeMinutes();

            if ($login === '' || $code === '') {
                return response()->json([
                    'error' => 'Укажите логин и одноразовый код'
                ], 422);
            }

            if (!preg_match('/^\d{6}$/', $code)) {
                return response()->json([
                    'error' => 'Неверный формат одноразового кода (требуется 6 цифр)'
                ], 422);
            }

            $user = DB::table('st_logins')
                ->where('login_value', $login)
                ->first();

            if (!$user) {
                return response()->json([
                    'error' => "Пользователь с логином '{$login}' не найден"
                ], 404);
            }

            $userId = $user->id_login;

            $globalLockCheck = $this->checkGlobalLock($user);
            if ($globalLockCheck['blocked']) {
                return response()->json([
                    'error' => "Учетная запись заблокирована. Попробуйте через {$globalLockCheck['remaining_time']} минут.",
                    'blocked' => true,
                    'lock_time' => $globalLockCheck['lock_time'],
                    'remaining_time' => $globalLockCheck['remaining_time']
                ], 423);
            }

            $cacheKey = "backup_2fa_code_{$userId}";
            $cachedData = Cache::get($cacheKey);

            if (!$cachedData) {
                return response()->json([
                    'error' => 'Код не найден или истек срок действия'
                ], 410);
            }

            $createdAt = Carbon::createFromTimestamp($cachedData['created_at']);
            if ($createdAt->copy()->addMinutes(4)->isPast()) {
                Cache::forget($cacheKey);
                return response()->json([
                    'error' => 'Истёк срок действия кода'
                ], 410);
            }

            $currentNumberInput = (int) ($user->number_input ?? 0);

            if ((string) $cachedData['code'] !== $code) {
                $newNumberInput = $currentNumberInput + 1;
                $isBlocked = $newNumberInput >= $errorInput;

                if ($isBlocked) {
                    $updateData = [
                        'number_input' => $newNumberInput,
                        'date_lock_time' => now(),
                    ];

                    $this->auditSession($userId, null, "Учетная запись заблокирована на $lockTime минут из-за неудачных попыток ввода резервного кода");
                } else {
                    $updateData = [
                        'number_input' => $newNumberInput,
                        'date_lock_time' => null
                    ];
                }

                DB::table('st_logins')->where('id_login', $userId)->update($updateData);

                if ($isBlocked) {
                    Cache::forget($cacheKey);

                    return response()->json([
                        'error' => "Учетная запись заблокирована. Попробуйте через {$lockTime} минут.",
                        'blocked' => true,
                        'lock_time' => $lockTime,
                        'remaining_time' => $lockTime,
                        'attempts' => $newNumberInput,
                        'max_attempts' => $errorInput,
                        'remaining_attempts' => 0,
                    ], 423);
                }

                $remaining = max(0, $errorInput - $newNumberInput);

                return response()->json([
                    'error' => 'Неверный одноразовый код',
                    'attempts' => $newNumberInput,
                    'max_attempts' => $errorInput,
                    'remaining_attempts' => $remaining,
                    'blocked' => false,
                ], 401);

            } else {
                Cache::forget($cacheKey);

                DB::table('st_logins')
                    ->where('id_login', $user->id_login)
                    ->update([
                        'number_input' => 0,
                        'date_lock_time' => null,
                    ]);

                $username = cache()->get("user");
                $password = cache()->get("password");

                if (!$username || !$password) {
                    if ($sessionToken) {
                        $setupData = Cache::get("2fa_setup_{$sessionToken}");
                        if ($setupData) {
                            $username = $setupData['user_data']->login_value ?? null;
                            $password = cache()->get("password_{$username}");
                        }
                    }
                    
                    if (!$username || !$password) {
                        return response()->json([
                            'error' => 'Сессия входа истекла, повторите вход'
                        ], 401);
                    }
                }

                cache()->forget("user");
                cache()->forget("password");

                $request->merge([
                    'name' => $username,
                    'password' => $password,
                ]);

                $this->skip2FA = true;
                $response = $this->signin($request);
                $this->skip2FA = false;

                return $response;
            }

        } catch (\Exception $e) {
            Log::error('Ошибка проверки резервного кода 2FA: ' . $e->getMessage());

            return response()->json([
                'error' => 'Ошибка проверки одноразового кода: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Проверка по two_factor_mode, является ли пользователь привилегированным.
     */
    private function isPrivilegedUser($user): bool
    {
        $userRow = DB::table('st_logins')
            ->select('two_factor_mode')
            ->where('id_login', $user->id_login)
            ->first();

        if (!$userRow) {
            return false;
        }

        return (int) $userRow->two_factor_mode === 2;
    }

    //Смена модулей
    public function switchModule(Request $request)
    {
        $data = [];
        $data['uid'] = $request->json('userId');
        $data['appId'] = $request->json('appId');
    }

    public function getInfoApp(Request $request)
    {
        try {
            $nameApp = $request->input('nameApp');
            $codeApp = $request->input('codeApp');
            $appVersion = config('komdiw.app_version');
            list($version, $time) = explode('@', $appVersion);

            $app = DB::selectOne("SELECT * FROM ss_application WHERE app_name = ? OR service = ?", [$nameApp, $codeApp]);

            if (!$app) {
                $app = [
                    'app_name' => 'KomdivWeb',
                    'app_title' => 'Стартовая страница',
                    'description' => 'Выбор роли или приложения',
                ];
            } else {
                $app = (array) $app;
                unset($app['app_settings']);
            }

            $response = [
                'data' => $app,
                'time' => $time,
                'version' => $version,
            ];

            return response()->json($response);
        } catch (PDOException $e) {
            Log::error('Ошибка БД:', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'Сервер БД не доступен.'], 500);
        } catch (Exception $e) {
            Log::error('Общая ошибка:', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'Произошла неизвестная ошибка.'], 500);
        }
    }

    public function loadDescription()
    {
        try {
            $sql = DB::connection()->getPdo()->query("SELECT app_name, description 
            FROM ss_application 
            WHERE app_name LIKE '%Web%'");
            $description = $sql->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($description as $value) {
                $des[$value['app_name']]['app_name'] = $value['app_name'];
                $des[$value['app_name']]['description'] = $value['description'];
            }
            $response = $des;
        } catch (Exception $e) {
        }

        return response()->json($response);
    }

}