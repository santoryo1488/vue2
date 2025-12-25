// import axios from 'axios'
// import { data } from 'jquery';
// import router from './routes.js'


// axios.interceptors.request.use(
//   (request) => {
//     if (localStorage.getItem('access_token')) {
//       request.headers['Authorization'] = `Bearer ${localStorage.getItem('access_token')}`
//     }
//     return request
//   },
//   (error) => {
//     return Promise.reject(error)
//   }
// );

// axios.interceptors.response.use(
//   (response) => {
//     return response;
//   },
//   (error) => {
//     if (error.response.data.message === 'Token has expired') {
//       return axios.post('api/auth/refresh',{},
//         {
//         headers : { 'Authorization': `Bearer ${localStorage.getItem("access_token")}`} 
//         }
//       ).then ( res => {
//           localStorage.setItem('access_tokken',res.data.access_token)

//           error.config.headers['Authorization'] =  `Bearer ${res.data.access_token}`

//           return axios.request(error.config)
//       })
//     }
//     if (error.response.status === 401) {
//       router.push( {name: 'start'})
//     }
//     return error
//   }
// );
function getErrorMessage(error){
  console.log("ERROR::::",error);
  
  console.log("ERROR_CONFIG::::",error.config);
  
  if (error.response) {
    // The request was made and the server responded with a status code
    // that falls out of the range of 2xx
    console.log("ERROR RESPONSE DATA:::",error.response.data);
    console.log(error.response.status);
    console.log("ERROR RESPONSE HEADER:::",error.response.headers);

    return error.response.data
  
  } else if (error.request) {
    // The request was made but no response was received
    // `error.request` is an instance of XMLHttpRequest in the browser and an instance of
    // http.ClientRequest in node.js
    console.log("ERRREQUEST:::",error.request);
    
    return error.request.responseText
  } else {
    // Something happened in setting up the request that triggered an Error
    console.log('Error message:::', error.message);
    
    return error.message
  }
 
}
export default {
  getInformationError(error) {
    if (typeof error == "string") {
        if (error.includes("Allowed memory size of")) {
            error = "Операция не может быть выполнена.<br />Причина: Для выгрузки данных не хватает оперативной памяти.<br />Ограничьте выборку данных (фильтрация, скрытие полей) или обратитесь в службу технической поддержки.<br />" +
                `<span class='kw-message-container' onclick=document.getElementById('e-detail').classList.toggle('kw-error-detail')>Подробнее</span><br /><div id='e-detail' class='kw-error-detail'>(${error})</div>`;
        }

        return error;

    }
         if (error.response) {
      const data = error.response.data || {};

      // Если сервер вернул HTML
      if (typeof data === "string" && typeof data.includes === "function" && data.includes("<!DOCTYPE html>")) {
        return "Ошибка сервера. Сервер вернул HTML вместо JSON. Возможно, проблема с аутентификацией или маршрутом.";
      }

      const message = data.message || data.error || "Неизвестная ошибка";
      const file = data.file || "Неизвестный файл";
      const line = data.line || "Неизвестная строка";

      const reason = `${message}<br />${file} (строка ${line})`;

      return "Операция не может быть выполнена из-за ошибки.<br />Обратитесь в службу технической поддержки.<br />" +
        `<span class='kw-message-container'>${reason}</span>`;
    }

    // Если это запрос без ответа
    if (error.request) {
      return "Сервер не ответил на запрос. Проверьте соединение или обратитесь в техподдержку.";
    }

    // Всё остальное
    return String(error);
  },

    async signin(context, { user: username, pwd: password, captcha = null, captchaKey = null}) {
        try {
            // выполняем проверку по имени пользователя и паролю
            const response = await kwapi({
                method: 'post',
                url: '/api/login',
                data: {
                  name: username,
                  password: password,
                  captcha: captcha,
                  captchaKey: captchaKey,
                }
            })
            context.loadVisPanel = false

                  // ПРОВЕРКА НА 2FA ===
            if (response.data && response.data.requires_2fa) {
              console.log("2FA required, passing to endOperation");
              context.endOperation({
                error: false,
                data: response.data,
              })
              return; // Важно: выходим из метода
            }

            if (!response.data.hasOwnProperty('error')) {
                // пользователь идентифицирован
                // console.log("RESPONSE",response);
                // if (status == 'A') {
                // //сохраняем url и информацию по учетной записи
                localStorage.setItem('user', JSON.stringify(response.data.data))
                // помещаем токен доступа в сессионное хранилище
                sessionStorage.setItem('tab_id', Math.random().toString(36).slice(2))
                // sessionStorage.setItem('token', JSON.stringify(response.data.meta.token));
                sessionStorage.setItem('log_id', JSON.stringify(response.data.meta.log_id))
                
                //     context.$router.push(_routes[response.data.appId])
                // } else {
                context.endOperation({
                    error: false,
                    data: response,
                })
            } else {
                // визуализируем полное ошибочное сообщение
                console.log("RESPONSE DATA",response.data)
                context.errorFullMsg = response.data.error
                context.loadVisPanel = false
                context.loginError = true
                // обработка для визуализации
                const _answer = response.data.error.split('?')
                context.errorMsg = _answer[0]
                // context.errorMsg = context.errorFullMsg
            }
        } catch (error) {
            console.log(error.response)
            context.errorFullMsg = error.response.data.error
            context.loadVisPanel = false
            context.loginError = true
            if (_.isObject(error) && error.hasOwnProperty('response')) {
                context.errorMsg = error.response.data.error ? error.response.data.error :"Ошибка аутентификации!?"
                console.log('Ошибка аутентификацию!? Причина ' + error)

                //Если сервер прислал количество попыток, сохраняем его
                if (error.response.data.attempts !== undefined) {
                  context.failedAttempts = error.response.data.attempts

                  if (context.failedAttempts >= 2) {
                    context.showCaptcha = true
                  }
                }

                if (error.response.status === 422 && error.response.data.error === 'Неверная CAPTCHA') {
                  // Обновляем CAPTCHA
                  if (error.response.data.new_captcha) {
                      context.captchaImg = error.response.data.new_captcha.image;
                      context.captchaKey = error.response.data.new_captcha.key;
                      context.captchaInput = ''; // Очищаем поле ввода капчиs
                  }
                }
            } else {
                context.errorMsg = error.response.data.error ? error.response.data.error : error
            }
        }
    },

    async signout(context, clear = false, redirect = true) {
        let _retUrl
        let _log_id
        try {
            _log_id = sessionStorage.getItem('log_id')
            // выходим из системы
            await kwapi({
              method: 'get',
              url: '/api/auth/logout',
              params: {
                  clear: clear,
                  log_id: _log_id
              },
              withCredentials: true
            });
            const _appSettings = JSON.parse(localStorage.getItem('appsettings'))
            // определяем url возврата
            _retUrl = sessionStorage.getItem('retUrl')
            if (_retUrl && ( _retUrl.trim().charAt(0) === '{' || _retUrl.trim().charAt(0) === '[' )) {
              // Предполагаем, что это JSON и пытаемся его разобрать
              _retUrl = JSON.parse(_retUrl);
            } else {
              // Это не JSON, предположительно обычная строка URL, используем как есть
              _retUrl = _retUrl || (_appSettings.initData?.retUrl ?? null);
            }
            // удаляем токен доступа
            sessionStorage.removeItem('access_token')
            sessionStorage.removeItem('token')
            sessionStorage.removeItem('role')
            sessionStorage.removeItem('rolesList')
            sessionStorage.removeItem('appId')
            sessionStorage.removeItem('appUrl')
            sessionStorage.removeItem('appName')
            sessionStorage.removeItem('availableApps')
            sessionStorage.removeItem('log_id')
            // sessionStorage.removeItem('storage')
            
            // localStorage.removeItem('user')
            // устанавливаем в хранилище статус "отключен"
            if (context) {
              context.$store.commit('setUserStatus', undefined)
              // сбрасываем состояния всех элементов
              context.$store.commit('clearAllStates')
            }
            if (!_retUrl) {
                // переход на главную страницу
                if (redirect) {
                    // console.log('REDIRECT TO START',redirect,_retUrl)
                    if (context) {
                      context.$router.push('/start')
                    } else {
                      window.location.href = '/#/start';
                    }
                } 
                return true
            } else {
                sessionStorage.removeItem('retUrl')
                // console.log(window.location.protocol + '://' + retUrl)
                window.location = _retUrl
                return false
            }
        } catch (error) {
            console.log("Ошибка при закрытии сессии!? Причина:", getErrorMessage(error))
            // localStorage.clear()
            sessionStorage.clear()
            // устанавливаем в хранилище статус "отключен"
            context.$store.commit('setUserStatus',undefined)
            // сбрасываем состояния всех элементов
            context.$store.commit('clearAllStates')

            if (!_retUrl) {
              context.$router.push('/start')
            } else {
              window.location = _retUrl
            }
        }
    },

    async verify2FA(vm, data) {
    try {
      console.log("🔐 VERIFY2FA: Verifying code with data:", data);

      const response = await kwapi({
        method: 'post',
        url: '/api/verify2fa-setup',
        data: {
          session_token: data.session_token,
          code: data.code,
          is_setup: data.isSetup // false для верификации, true для настройки
        }
      });

      console.log("VERIFY2FA: Response received:", response.data);

      if (response.data && response.data.success) {
        vm.endOperation(response.data);
      } else {
        vm.endOperation(null, {
          message: response.data?.error || 'Ошибка верификации 2FA',
          status: 400,
          data: response.data
        });
      }
    } catch (error) {
      console.error("VERIFY2FA: Error occurred:", error);

      if (error.response) {
        vm.endOperation(null, {
          message: error.response.data?.error || 'Ошибка верификации 2FA',
          status: error.response.status,
          data: error.response.data
        });
      } else {
        vm.endOperation(null, {
          message: error.message || 'Ошибка сети',
          status: 0
        });
      }
    }
  },
    register(context) {
        // register(context, name, email, password, fio) {
        kwapi({
          method: 'post',
          url: '/api/auth/register',
          data: {
            name: context.login,
            email: context.email,
            password: context.rpassword,
            typeReg: context.type_reg,
            userName: context.userName,
            individual: context.individual
          }
        })
        .then(response => {
            // устанавливаем статус успешной регистрации
            if (response.data.error) {
                context.success = false
                context.errorFullMsg = response.data.error
                const _answers = response.data.error.split('?')
                context.errorMsg = _answers[0]
                context.checkError = true
            } else {
                context.success = true
            }
            context.loadVisPanel = false
        }).catch(error => {
            context.loadVisPanel = false
            // console.log('context = ', context)
            context.success = false
            context.checkError = true
            if ('email' in error.response.data) {
                context.errorMsg = 'Электронная почта уже используется!?'
                context.checkError = true
            }
            else
                if ('name' in error.response.data) {
                    context.errorMsg = 'Логин уже используется!?'
                }
                else
                    if ('password' in error.response.data) {
                        context.errorMsg = 'Поле пароля обязательно для заполнения!'
                    }
                    else
                        if ('error' in error.response.data) {
                            context.errorMsg = 'Некласссифицируемая ошибка регистрации'
                            context.errorFullMsg = 'Обратитесь в службу технической поддержки'

                        } else {
                            context.errorMsg = 'Некласссифицируемая ошибка'
                            context.errorFullMsg = 'Обратитесь в службу технической поддержки'
                        }
        })
    },

    passreset(context) {
        context.errors = []
        
        kwapi({
          method: 'post',
          url: '/api/auth/passreset',
          data: {
            email: context.email,
            login: context.login
          }
        })
        .then(response => {
            // console.log('passreset response = ', response)
            if (response.data.result) {
                //Запускаем таймер
                context.startTimer()
                //Показываем форму с кодом
                context.checkCode = true
                //Уведомляем что код получин на почту
                context.checkSentCode = true
                //Скрыть форму c login и email
                context.checkSent = false
                //Скрыть ощибки
                context.checkError = false
            }
            else if (response.data.error) {
                context.errorMsg = response.data.error
                context.checkError = true
            }
            context.loadVisPanel = false

        }).catch(error => {
            // console.log('passreset error = ', error)
            context.errorFullMsg = 'Обратитесь в службу технической поддержки(' + error + ')'
            if (error.response.status) {
                context.errorMsg = 'Неклассифицируемая ошибка'

                context.checkError = true;
            } else {
                context.errorMsg = 'Неклассифицируемая системная ошибка'
            }
        })
    },

    newpassword(context) {
        kwapi({
          method: 'post',
          url: '/api/auth/newpassword',
          data: {
            login: context.login,
            newpass: context.newpass,
            oldPassword: context.oldPassword,
          }
        })
        .then(response => {
            if (response.data.result) {
                // context.success = true;
                context.finish = true
                context.checkRecovery = false
            }
            else if (response.data.error) {
                context.errorMsg = response.data.error
                context.checkError = true
            }
            context.loadVisPanel = false
        })
        .catch(error => {
            // console.log('newpassword error = ', error)
            context.errorFullMsg = 'Обратитесь в службу технической поддержки(' + error + ')'
            if (error.response.status) {
                context.errorMsg = 'Неклассифицируемая ошибка'
                context.checkError = true
            }
        })
    },

    rewritepass(context) {
      kwapi({
        method: 'post',
        url: '/api/auth/rewritepass',
        data: {
          login: context.login,
          newpass: context.newpass,
        }
      })
      .then(response => {
          if (response.data.result) {
              context.success = true;
              context.finish = true
              context.checkRecovery = false
          }
          else if (response.data.error) {
              context.errorMsg = response.data.error
              context.checkError = true
          }
          context.loadVisPanel = false
      })
      .catch(error => {
          // console.log('newpassword error = ', error)
          context.errorFullMsg = 'Обратитесь в службу технической поддержки(' + error + ')'
          if (error.response.status) {
              context.errorMsg = 'Неклассифицируемая ошибка'
              context.checkError = true
          }
      })
  },

    varregistration(context) {
      kwapi({
        method: 'get',
        url: '/api/auth/varregistration',
      })
      .then(response => {
          // console.log('RESPONSE::::===',response.data.data.val)
          if (response.data.data) {
              context.typeReg = response.data.data.val
          }
          else if (response.data.error) {
              context.errorMsg = response.data.error
              context.checkError = true
          }
      })
      .catch(error => {
          context.errorFullMsg = 'Обратитесь в службу технической поддержки'
          if (error.response.status) {
              context.errorMsg = 'Системная ошибка'
              context.checkError = true
          }
      })
    },

    organizationproperty(context) {
        kwapi.get(
            '/api/auth/organizationproperty', {
            params: {
                okpo_ogrn: context.okpoOgrn,
            },
            // headers: { 'Authorization': 'Bearer ' + localStorage.getItem("access_token") }
        })
        .then(response => {
            if (response.data.login) {
              // console.log('then response = ', response)
              //  //KwStandardRegistration
              //  //Отключаем поле ОКПО или ОГРН
              //  context.dataAll[1].items[0].organizationData[0].disabled = true
              //  //Присваевам полю Организация
              //  context.dataAll[1].items[0].organizationData[1].value = response.data.name_organization
              //  //Включаем поле e-mail
              //  context.dataAll[1].items[0].listEmail[0].disabled = false
              //  //Присваевам полю e-mail 
              //  context.dataAll[1].items[0].listEmail[0].data = response.data.mail_list

              //KwOrganizationRegistration
              //Отключаем поле ОКПО или ОГРН
              context.dataAll[0].items[0].organizationData[0].disabled = true
              //Присваевам полю Организация
              context.dataAll[0].items[0].organizationData[1].value = response.data.name_organization
              //Включаем поле e-mail
              context.dataAll[0].items[0].listEmail[0].disabled = false
              //Присваевам полю e-mail 
              context.dataAll[0].items[0].listEmail[0].data = response.data.mail_list
              //Присваевам новый логин
              context.login = response.data.login
            }
            if (response.data.error) {
                context.errorMsg = response.data.error
                context.checkError = true
            } else {
                context.checkError = false
            }
        })
        .catch(error => {
            context.errorFullMsg = 'Обратитесь в службу технической поддержки(' + error + ')'
            // console.log('catch error = ', error)
            if (error.response.status) {
                context.errorMsg = 'Неклассифицируемая ошибка'
                context.checkError = true
            }
        })
    },

    confirmcode(context) {
        kwapi.get(
            '/api/auth/confirmcode', {
            params: {
                login: context.login,
                email: context.email,
                type_reg: context.type_reg,
                captcha: context.captchaInput, 
                captchaKey: context.captchaKey
            }
        })
        .then(response => {
            if (response.data.result) {
                //Запускаем таймер
                context.startTimer()
                //Показываем форму с кодом
                context.checkCode = true
                //Уведомляем что код получин на почту
                context.checkSentCode = true
                //Скрыть форму c login и email
                context.checkSent = false
                //Скрыть ощибки
                context.checkError = false
            }
            else if (response.data.error) {
                const _answers = response.data.error.split('?')
                context.errorMsg = _answers[0]
                context.errorFullMsg = response.data.error
                context.checkError = true
            }
            context.loadVisPanel = false
        })
        .catch(error => {
            context.loadVisPanel = false
            // console.log('confirmcode error =', error)
            if (error.response.status) {
                if (error.response.status === 422 && error.response.data.error === 'Неверная CAPTCHA') {
                  // Обновляем CAPTCHA
                  if (error.response.data.new_captcha) {
                    context.captchaImg = error.response.data.new_captcha.image;
                    context.captchaKey = error.response.data.new_captcha.key;
                    context.captchaInput = '';
                    context.errorMsg = error.response.data.error;
                    context.checkError = true
                  }
                } else {
                  context.errorMsg = 'Неклассифицируемая ошибка'
                  context.errorFullMsg = 'Обратитесь в службу технической поддержки(' + error + ')'
                  context.checkError = true
                }
            }

      })
  },

    verifycode(context) {
        kwapi.get(
            '/api/auth/verifycode', {
            params: {
                login: context.login,
                email: context.email,
                code: context.code,
                registration: context.registration //проверка формы регистрация 1/восстановление 0
            }
        })
        .then(response => {
            // console.log('verifycode response = ', response)
          if (response.data.hasOwnProperty('success')) {
              //Останавливаем таймер
              context.stopTimer()
              //Скрываем форму с кодом
              context.checkCode = false
              //Скрываем форму все ошибки
              context.checkError = false
              //Показываем форму с регистрацией или востановление
              if (context.registration == 1) {
                  context.checkRegister = true
                  // console.log('verifycodecontext.type_reg = ', context.type_reg)
                  if (context.type_reg == 'standard') {
                      //KwStandardRegistration
                      //Присваиваем новый логин, выбранный e-mail
                      // if(context.dataAll[0].items[0].email[0].value != '') {
                      //     context.dataAll[0].items[0].accountData[1].value = context.email
                      // } else {
                      //     context.dataAll[1].items[0].accountData[0].value = context.login
                      //     context.dataAll[1].items[0].accountData[1].value = context.email
                      // }

                      //KwOrganizationRegistration
                      //Присваиваем новый логин, выбранный e-mail
                      context.dataAll[0].items[0].accountData[0].value = context.login
                      context.dataAll[0].items[0].accountData[1].value = context.email
                  } else {
                      // console.log('Account = ', response.data)
                      context.userName = response.data.userName
                      // context.f1 = response.data.f1
                      // context.f2 = response.data.f2
                      // context.f3 = response.data.f3
                  }
                  //Присваиваем имя кнопке
                  context.btnName = 'Зарегистрироваться'
              }
              else {
                  context.checkRecovery = true
              }
          }
          else if (response.data.error) {
              context.errorMsg = response.data.error
              context.checkError = true
          }
          context.loadVisPanel = false
        })
        .catch(error => {
            context.loadVisPanel = false
            context.errorFullMsg = 'Обратитесь в службу технической поддержки'
            if (error.response.status) {
                context.errorMsg = 'Неклассифиципуемая ошибка'
                context.checkError = true
            }
        })
    },

  async signinapp(ctx, { user, appName, role }) {
    try {
      ctx.loadVisPanel = true;

        const { data } = await kwapi({
          method: 'post',
          url: '/api/auth/signinapp',
          responseType: 'json',
          data: {
            uid: user,
            appName,
            role,
            log_id: sessionStorage.getItem('log_id'),
          },
        });

      ctx.loadVisPanel = false;

      // ошибка от сервера — показать и выйти
      if (data?.error) {
        ctx.loginError = true;
        ctx.errorMsg = data.error;
        return;
      }

      // успех: остановить таймер из прошлого модуля
      clearInterval(ctx.stopInterval);

      // роль, если пришла — сохранить (иначе оставить старую)
      if (data.role) {
        sessionStorage.setItem('role', data.role);
      }

      const appUrl = data.appUrl; // имя маршрута
      const forceModules = ['vippanel', 'desktopabs', 'desktopmail', 'desktopdoc'];
      const forceNavigate = forceModules.includes(appUrl);
      if (forceNavigate) {
        sessionStorage.setItem('entrace_modulelist', 'true');
      }

      // Навигируемся если выбрали новое приложение ИЛИ это форс-модуль
      const shouldNavigate = ctx.isNewApplication || forceNavigate;

      if (!shouldNavigate) {
        // случай смены роли без смены приложения
        ctx.$emit('role-changed');
        return;
      }

      // сохранить историческое поведение: "новое приложение" считаем только для vippanel
      ctx.isNewApplication = appUrl === 'vippanel';

        // переход/перезагрузка текущего маршрута
        if (ctx.$route.name !== appUrl) {
          ctx.$router.push(appUrl);
        } else {
          ctx.$router.push({ path: '/' }).then(() => {
            ctx.$router.replace(appUrl).catch(() => {});
          });
        }

      } catch (err) {
        ctx.loadVisPanel = false;
        ctx.loginError = true;
        ctx.errorMsg = 'Не удалось соединиться с сервером!?';
        console.log('Ошибка при попытке выполнить аутентификацию!?', err);
      }
    },

  async modulechange(ctx, { user: userId, appId }) {
    ctx.loadVisPanel = true;

    try {
      const { data } = await kwapi.post('/api/auth/switchmodule', { userId, appId });

      // Ошибка от бэка
      if (data?.error) {
        ctx.loginError = true;
        ctx.errorMsg = data.error;
        return;
      }

      // Карта appId -> маршрут
      const routes = {
        0: '/desktop',
        1: '/tile',
        2: '/mngobj',
        3: '/mngacc',
        4: '/mngset',
        5: '/mnglog',
        6: '/objbrowser',
        7: '/search',
        8: '/mngmes'
      };

      const target = routes[appId];
      if (!target) {
        ctx.loginError = true;
        ctx.errorMsg = `Неизвестный appId: ${appId}`;
        return;
      }

      await ctx.$router.push(target);

    } catch (err) {
      ctx.loginError = true;
      ctx.errorMsg = err?.response?.data?.error || err.message || 'Ошибка переключения модуля';
    } finally {
      ctx.loadVisPanel = false;
    }
  },

  loginverificationesia(context, { id: id, email_esia: email_esia }) {

        // выполняем проверку по имени пользователя и паролю
        kwapi.post('api/public/loginverificationesia', {
          id: id,
          email_esia: email_esia
        })
        .then(response => { // пользователь идентифицирован
            // console.log("RESPONSE",response);
          if (!response.data.hasOwnProperty('error')) {
              context.endOperation({
                  error: false,
                  data: response,
              })
          } else {
              // полное ошибочное сообщение
              context.errorFullMsg = response.data.error
              // обработка для визуализации
              const _answer = response.data.error.split('?')
              context.errorMsg = _answer[0]
              context.errorMsg = context.errorFullMsg
              context.loginError = true
          }
          context.loadVisPanel = false
        })
        .catch(error => {
          context.loginError = true
          context.errorFullMsg = error
          // console.log("error---",error)
          if (_.isObject(error) && error.hasOwnProperty('response')) {
              context.errorMsg = "Неклассифицируемая ошибка ответа!?"
          } else {
              context.errorMsg = "Неклассифицируемая ошибка запроса!?"
          }
          context.loadVisPanel = false
        })
    },

  async signinuser(context, { id: id, token: token }) {

        try {
            // window.axios.defaults.withCredentials = true
            // выполняем проверку по имени пользователя и паролю
            const response = await kwapi({
                method: 'post',
                url: '/api/public/signinuser',
                data: {
                    id: id,
                    token: token
                },
            })
            
            context.loadVisPanel = false
            
            if (!response.data.hasOwnProperty('error')) {            
                // пользователь идентифицирован
                localStorage.setItem('user', JSON.stringify(response.data.data))
                
                console.log(response)
                // sessionStorage.setItem('access_token', response.data.meta.token)
                sessionStorage.setItem('tab_id', Math.random().toString(36).slice(2))
                sessionStorage.setItem('log_id', JSON.stringify(response.data.meta.log_id));
                if (response.data?.initData?.roleMode && response.data?.initData?.rolesList?.length) {
                  sessionStorage.setItem('role', response.data.initData.rolesList[0]?.role_name || '');
                }
                
                
                context.endOperation({
                    error: false,
                    data: response,
                })
            } else {
                // полное ошибочное сообщение
                context.errorFullMsg = response.data.error
                // обработка для визуализации
                const _answer = response.data.error.split('?')
                context.errorMsg = _answer[0]
                context.errorMsg = context.errorFullMsg
                context.loginError = true
            }
        } catch(error) {
            context.loadVisPanel = false
            context.loginError = true
            context.errorFullMsg = error
            // console.log("error---",error)
            if (_.isObject(error) && error.hasOwnProperty('response')) {
                context.errorMsg = "Неклассифицируемая ошибка ответа!?"
            } else {
                context.errorMsg = "Неклассифицируемая ошибка запроса!?"
            }
        }
    },

  async signinuseresia(context, { id: id, token: token }) {

      try {
          // window.axios.defaults.withCredentials = true
          // выполняем проверку по имени пользователя и паролю
          const response = await kwapi({
              method: 'post',
              url: '/api/public/signinuseresia',
              data: {
                  id: id,
                  token: token
              },
          })
          
          context.loadVisPanel = false
          
          if (!response.data.hasOwnProperty('error')) {            
              // пользователь идентифицирован
              localStorage.setItem('user', JSON.stringify(response.data.data))
              
              // sessionStorage.setItem('access_token', response.data.meta.token)
              sessionStorage.setItem('tab_id', Math.random().toString(36).slice(2))
              sessionStorage.setItem('log_id', JSON.stringify(response.data.meta.log_id))
              if (response.data?.initData?.roleMode && response.data?.initData?.rolesList?.length) {
                sessionStorage.setItem('role', response.data.initData.rolesList[0]?.role_name || '');
              }
              
              context.endOperation({
                  error: false,
                  data: response,
              })
          } else {
              // полное ошибочное сообщение
              context.errorFullMsg = response.data.error
              // обработка для визуализации
              const _answer = response.data.error.split('?')
              context.errorMsg = _answer[0]
              context.errorMsg = context.errorFullMsg
              context.loginError = true
          }
      } catch(error) {
          context.loadVisPanel = false
          context.loginError = true
          context.errorFullMsg = error
          // console.log("error---",error)
          if (_.isObject(error) && error.hasOwnProperty('response')) {
              context.errorMsg = "Неклассифицируемая ошибка ответа!?"
          } else {
              context.errorMsg = "Неклассифицируемая ошибка запроса!?"
          }
      }
  },

    /**
 * Принудительная очистка 2FA секрета
 */
  async forceClear2FASecret(username) {
    try {
      const response = await kwapi({
        method: 'post',
        url: '/api/auth/force-clear-2fa-secret',
        data: { username }
      });

      console.log("✅ 2FA secret force cleared:", response.data);
      return response.data;
    } catch (error) {
      console.error('❌ Error force clearing 2FA secret:', error);
      throw error;
    }
  },

  /**
   * Очистка 2FA секрета для текущего пользователя
   */
  async clear2FASecret() {
    try {
      const response = await kwapi({
        method: 'post',
        url: '/api/auth/clear-2fa-secret'
      });

      console.log("2FA secret cleared:", response.data);
      return response.data;
    } catch (error) {
      console.error('Error clearing 2FA secret:', error);
      throw error;
    }
  },

    viewregistrationformesia(context, { email_esia: email_esia }) {
      kwapi.get(
        '/api/public/viewregistrationformesia', {
          params: {
              email_esia: email_esia,
          } 
      }).then(responce => {

    })
  },

    confirmcodepublic(context, { user: user, email: email }) {
        kwapi.get(
            '/api/public/confirmcode', {
            params: {
                user: user,
                email: email,
            }
        })
        .then(response => {
            if (response.data.result) {
                //Показываем форму с кодом
                context.visContent = true
                //Запускаем таймер
                context.startTimer()
                //Скрыть ощибки
                context.checkError = false

                // context.returnLink = response.data.return_link
            }
            else if (response.data.error) {
                const _answers = response.data.error.split('?')
                context.errorMsg = _answers[0]
                context.errorFullMsg = response.data.error
                context.checkError = true
            }

            context.loadVisPanel = false
        })
        .catch(error => {
            context.loadVisPanel = false
            console.log('confirmcode error =', error)
            if (error.response?.status) {
                context.errorMsg = 'Неклассифицируемая ошибка'
                context.errorFullMsg = 'Обратитесь в службу технической поддержки'
                context.checkError = true
            }
        });
    },

    confirmcodepublicesia(context, {email_esia: email_esia, id_esia: id_esia, id: id }) {
      kwapi.get(
          '/api/public/confirmcodeesia', {
          params: {
              id: id,
              email_esia: email_esia,
              id_esia: id_esia,
          }
      })
      .then(response => {
          if (response.data.result) {
              //Показываем форму с кодом
              context.visContent = true
              //Запускаем таймер
              context.startTimer()
              //Скрыть ощибки
              context.checkError = false

              // context.returnLink = response.data.return_link
          }
          else if (response.data.error) {
              const _answers = response.data.error.split('?')
              context.errorMsg = _answers[0]
              context.errorFullMsg = response.data.error
              context.checkError = true
          }

          context.loadVisPanel = false
      })
      .catch(error => {
          context.loadVisPanel = false
          // console.log('confirmcode error =', error)
          if (error.response.status) {
              context.errorMsg = 'Неклассифицируемая ошибка'
              context.errorFullMsg = 'Обратитесь к администратору'
              context.checkError = true
          }
      })
  },

  verifycodepublic(context) {
    kwapi.get(
      '/api/public/verifycodepublic', {
      params: {
        user: context.user,
        email: context.email,
        code: context.code,
        registration: context.registration //проверка формы регистрация 1/восстановление 0
      }
    })
    .then(response => {
        // console.log('verifycode response = ', response)
        if (response.data.hasOwnProperty('success')) {
          //Останавливаем таймер
          context.stopTimer()
          //Скрываем форму с кодом
          context.checkCode = false
          //Скрываем форму все ошибки
          context.checkError = false
          if (context.registration) {
            context.checkRegister = true
            context.userFIO = response.data.userFIO
            //Присваиваем имя кнопке
            context.btnName = 'Зарегистрироваться'
          } else {
            context.checkPassRes = true
            context.btnName = 'Восстановить пароль'
          }
        }
        else if (response.data.error) {
          context.errorMsg = response.data.error
          context.checkError = true
        }
        context.loadVisPanel = false
    })
    .catch(error => {
      context.loadVisPanel = false
      if (error.response.status) {
        context.errorMsg = 'Неклассифицируемая ошибка!'
        context.checkError = true
      }
    })
  },

  verifycodepublicesia(context) {
    kwapi.get(
        '/api/public/verifycodepublicesia', {
        params: {
            email_esia: context.email_esia,
            id_esia: context.id_esia,
            code: context.code,
            registration: context.registration, //проверка формы регистрация 1/восстановление 0
            id: context.id,
        }
    })
    .then(response => {
        console.log('verifycode response = ', response)
        if (response.data.hasOwnProperty('success')) {
            //Останавливаем таймер
            context.stopTimer()
            //Скрываем форму с кодом
            context.checkCode = false
            context.token = response.data.token
            context.signIn()
            //Скрываем форму все ошибки
            context.checkError = false
            if (context.registration) {
                context.checkRegister = true
                context.userFIO = response.data.userFIO
                //Присваиваем имя кнопке
                context.btnName = 'Зарегистрироваться'
            } else {
                context.checkPassRes = true
                context.btnName = 'Восстановить пароль'
            }
        }
        else if (response.data.error) {
            context.errorMsg = response.data.error
            context.checkError = true
        }
        context.loadVisPanel = false
    })
    .catch(error => {
        context.loadVisPanel = false
        if (error.response.status) {
            context.errorMsg = 'Неклассифицируемая ошибка!'
            context.checkError = true
        }
    });
},

  registerpublic(context) {
      kwapi({
          method: 'post',
          url: '/api/public/registerpublic',
          data: {
          user: context.user,
          email: context.email,
          password: context.rpassword,
          userFIO: context.userFIO,
          }
        })
      .then(response => {
          // устанавливаем статус успешной регистрации и входим в систему
          if (response.data.error) {
              const _answers = response.data.error.split('?')
              context.errorMsg = _answers[0]
              context.checkError = true
          } else {
              context.signIn()
          }
          context.loadVisPanel = false
      })
      .catch(error => {
          context.loadVisPanel = false
          context.checkError = true
          if ('email' in error.response.data) {
              context.errorMsg = 'Электронная почта уже используется!?'
              context.checkError = true
          }
          else
              if ('name' in error.response.data) {
                  context.errorMsg = 'Логин уже используется!'
              }
              else
                  if ('password' in error.response.data) {
                      context.errorMsg = 'Поле пароля обязательно для заполнения!'
                  }
                  else
                      if ('error' in error.response.data) {
                          context.errorMsg = 'Некласссифицируемая ошибка регистрации'
                          context.errorFullMsg = 'Обратитесь в службу технической поддержки'

                      } else {
                          context.errorMsg = 'Некласссифицируемая ошибка !?'
                          context.errorFullMsg = 'Обратитесь в службу технической поддержки'
                      }
      })
  },

  passresetpublic(context) {
      kwapi({
        method: 'post',
        url: '/api/public/passwordvaluereset',
        data: {
        email: context.email,
        login: context.user
        }
      })
      .then(response => {
          // console.log('passreset response = ', response)
          if (response.data.result) {
              //Показываем форму с кодом
              context.visContent = true
              //Запускаем таймер
              context.startTimer()
              //Показываем форму с кодом
              context.checkCode = true
              //Скрыть ощибки
              context.checkError = false
              // context.returnLink = response.data.return_link
          }
          else if (response.data.error) {
              context.errorMsg = response.data.error;
              context.checkError = true;
          }
          context.loadVisPanel = false
      })
      .catch(error => {
          // console.log('passreset error = ', error)
          context.loadVisPanel = false
          context.errorFullMsg = 'Обратитесь в службу технической поддержки(' + error + ')'
          if (error.response.status) {
              context.errorMsg = 'Неклассифицируемая ошибка'

              context.checkError = true;
          } else {
              context.errorMsg = 'Неклассифицируемая системная ошибка'
          }
      })
  },

  newpasswordpublic(context) {
      kwapi({
        method: 'post',
        url: '/api/public/newpassword',
        data: {
        login: context.user,
        newpass: context.rpassword,
        }
      })
      .then(response => {
          if (response.data.result) {
              context.signIn()
          }
          else if (response.data.error) {
              context.errorMsg = response.data.error;
              context.checkError = true;
          }
          context.loadVisPanel = false
      })
      .catch(error => {
          context.loadVisPanel = false
          // console.log('newpassword error = ', error)
          context.errorFullMsg = 'Обратитесь в службу технической поддержки(' + error + ')'
          if (error.response.status) {
              context.errorMsg = 'Неклассифицируемая ошибка'
              context.checkError = true;
          }
      })
  },

  async save_data(context, route, method, data, typeData = null, headers = null, callback  = null) {
    let response;
    try {
      context.startOperation(method);
  
      let _config = {
        method: method,
        url: route,
        data: data,
        headers: headers,
        context: context,
      };
  
      console.log("SAVE_DATA REQUEST:", { route, method, data });
      response = await kwapi(_config);
      const isError = response.data.hasOwnProperty("error");
      console.log("SAVE_DATA RESPONSE:", response.data);

      // проверка на ошибку
      const hasError = response &&
        response.data &&
        typeof response.data === 'object' &&
        response.data.hasOwnProperty &&
        response.data.hasOwnProperty("error");

      const resultData = method !== 'delete' ?
        (response && response.data ? response.data.data : null) :
        (response && response.data ? response.data : null);
  
      if (context && typeof context.endOperation === 'function') {
      context.endOperation({
        error: isError ? response.data.error : false,
        data: isError ? null : resultData,
        method: method,
        typeData: typeData,
        warning: response.data.warning
      });
      }
      if (typeof callback === 'function') {
        callback(response && response.data ? response.data : null);
      }
  
    } catch (error) {
      console.error('dashboard.save_data ERROR:', error, response);

      // обработка ошибки
      let safeErrorMessage;
      try {
        safeErrorMessage = this.getInformationError(error);
      } catch (parseError) {
        console.error("Ошибка в getInformationError:", parseError);
      safeErrorMessage = "Операция неудачно завершилась из-за системной ошибки";
      }
      if (context && typeof context.endOperation === 'function') {
      context.endOperation({
        error: safeErrorMessage,
        method: method,
        typeData: typeData
      });
    }
  }
},
    
  async validate_data(params) {

    let _config = {
      headers: {'content-type': 'application/json'},
      method: "post",
      url: "/api/execprocedure",
      responseType: "json",
      data: {
          type: "procedure",
          aactivation: "before",
          params: params
      }
    }
    let response = await kwapi(_config)
    if (response && !response.data?.hasOwnProperty("error")) {
      if(response.data) {
         // результат выполнения процедуры
        if (response.data.data["coderesult"] == 0) {
          // процедурное сообщение
          return data.out_msg ? data["out_msg"] : "Ошибка валидации?"
          }
        } else return ''
    } else {
      return response?.data ? response.data.error : response?.error ?? 'Запрашиваемый сервис недоступен!?'
    }
  },
  async load_data(context, route, params, typeData = "data", method = "get") {
    try {
      const _isFile = ['docx','xlsx', 'pptx','fileupload','sql','fr3'].indexOf(typeData) !== -1
      let _config = {
        method: method,
        url: route,
        responseType: _isFile ? 'blob' : 'json',
        context: context,
      }
      if (method !== "get") {
        if (_isFile) {
           _config['headers'] = typeData == 'fr3' ? { 'content-type': 'APPLICATION/X-WWW-FORM-URLENCODED' } : {'content-type': 'application/json'}
        }  
        if (params) _config['data'] = params
      } else {
        if (params) _config['params'] = params
      }
      context.startOperation(method, typeData)

      // console.log('LOAD_DATA AXIOS CONFIG:::', _config)
      let response = await kwapi(_config)
      
      // console.log("RESPONSE LOAD::",response)
      if (response.data instanceof Blob) {
        // console.log("RESPONSE DATATEXT::",response.data.text())
      }
      if (response && !response.data?.hasOwnProperty("error")) {
        // завершение загрузки без ошибок 
        if (_isFile) {
          if (typeData != 'fr3') {
            var filename = ""

            var disposition = response.headers['content-disposition']

            if (disposition && disposition.indexOf('attachment') !== -1) {
              var filenameRegex = /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/
              var matches = filenameRegex.exec(disposition)
              if (matches != null && matches[1]) {
                filename = matches[1].replace(/['"]/g, '')
              }
            }
            typeData = {
              type: typeData,
              fileName: filename
            }
          } else {
            typeData = {
              type: typeData,
              // fileName : filename
            }
          }
        }
        context.endOperation({
          error: null,
          data: response.data,
          method: method,
          typeData: typeData
        })
        return response.data;
      } else {
        // визуализируем логическую ошибку
        // console.log("RESPONSE UNDEFINED::",response)
        context.endOperation(
          {
            error: response?.data ? response.data.error : response?.error ?? 'Запрашиваемый сервис недоступен!?',
            method: method,
            typeData: typeData
          }
        )
      }
      
    } catch (error) {
      error = this.getInformationError(error)
        
      if (context) {
        // console.log(`route=${route}, params=${params}, typeData=${typeData}, method=${method}`,error)
        context.endOperation({ error: error.message??error, 
                            method: 'get', 
                            typeData: typeData })
      } else {
        console.log("Ошибка load_data:::::",error)
      }
    }
  },
  async save_grid_state(route, data) {
    try {
      // console.log("SAVEGRIDSTATE route data",route,data)
      // выполняем операцию
      let response = await kwapi({
        method: 'post',
        url: route,
        // headers: { 'Authorization': `Bearer ${sessionStorage.getItem("access_token")}` },
        data: data
      })
      // console.log("SAVEGRIDSTATE OK RESPONSE",response)
      if (!response.data.hasOwnProperty("error")) {
        //  данные обновленной или новой записи или пустые данные
        return { result: response.data.data }
      } else {
        return { error: response.data.error }
      }
    } catch (error) {
      console.log("SAVEGRIDSTATE CATCH",error)
      return { error: '<br />Причина: ' + error }
    }
  },

  /**
   * Загрузка предпочтений 2FA пользователя
   */
  async load2FAPreference(context) {
    try {
      console.log("Loading 2FA preferences...");

      const response = await kwapi({
        method: 'get',
        url: '/api/auth/user-2fa-preference'
      });

      console.log("2FA preferences loaded:", response.data);

      if (context && typeof context.endOperation === 'function') {
        context.endOperation({
          error: false,
          data: response.data,
          method: 'get',
          typeData: '2fa-preference'
        });
      }

      return response.data;
    } catch (error) {
      console.error('Ошибка загрузки настроек 2FA:', error);

      let safeErrorMessage = this.getInformationError(error);

      if (context && typeof context.endOperation === 'function') {
        context.endOperation({
          error: safeErrorMessage,
          method: 'get',
          typeData: '2fa-preference'
        });
      }

      throw error;
    }
  },

  /**
   * Обновление предпочтений 2FA пользователя
   */
  async update2FAPreference(context, { enabled }) {
    try {
      console.log("Updating 2FA preference:", { enabled });

      const response = await kwapi({
        method: 'post',
        url: '/api/auth/update-2fa-preference',
        data: { enabled }
      });

      console.log("2FA preference updated:", response.data);

      if (context && typeof context.endOperation === 'function') {
        context.endOperation({
          error: false,
          data: response.data,
          method: 'post',
          typeData: '2fa-preference'
        });
      }

      return response.data;
    } catch (error) {
      console.error('Ошибка обновления настроек 2FA:', error);

      let safeErrorMessage = this.getInformationError(error);

      if (context && typeof context.endOperation === 'function') {
        context.endOperation({
          error: safeErrorMessage,
          method: 'post',
          typeData: '2fa-preference'
        });
      }

      throw error;
    }
  },
  // манипуляции с набором данных серверного грида
  async load_dataset(route, params, method, typeData/*, isTest = false*/) {
    try {
      let _result
      let _requestParams = {
        method: method,
        url: route,
        // headers: { 'Authorization': isTest ? 'Bearer null' : `Bearer ${sessionStorage.getItem("access_token")}` },
        responseType: 'json'
      }
      _requestParams[method == 'get' ? 'params' : 'data'] = params

      // window.axios.defaults.withCredentials = true;
      // console.log("REQUESTPARAMS::::",_requestParams)
      let response = await kwapi(_requestParams)
      // console.log("LOADDATASET: response=",response)
                    
      // обработка результата запроса
      if (response.status == 200) {
        // без ошибок
        // console.log("RESPONSE===",response)
        if (!response.data.error && !response.data.warning) {
          // без логичеких ошибок 
          if (typeData == 'meta') {
            _result = {
              data: response.data,
              summary: response.data.master.grid.summary
            }
          } else {
            if (params.dataField) {
              _result = {
                data: response.data
              }
            } else {
              if (method != 'delete' && method != 'put') {
                const _dataSet =  response.data.master != undefined ? response.data.master.grid : 
                                                                      response.data.length ? response.data[0].grid : 
                                                                                            {
                                                                                              data: [],
                                                                                              totalCount: 0,
                                                                                              groupCount: undefined,
                                                                                              summary: undefined
                                                                                            }
                // console.log("DATASET:::::::",_dataSet)
                _result = {
                  data: _dataSet.data.length ? _dataSet.data : [],
                  totalCount: _dataSet.data.length ?_dataSet.totalCount : 0,
                  summary: _dataSet.data.length ?_dataSet.summary : undefined,
                  groupCount: _dataSet.data.length ?_dataSet.groupCount : undefined,
                  joins: _dataSet.data.length ?_dataSet.joins : [],
                  error: _dataSet.data.length ?_dataSet.error : null,
                  enumCssDataSources: response.data.master != undefined ? response.data.master.enum_css_datasources : []
                  // сообщение о логической ошибке в таблице связей
                  // message:    response.data.childtabs && response.data.childtabs.error ? response.data.childtabs.error: null 
                }
              } else {
                return response.data
              }
            }
          }
          // console.log('DASHBOARD RESULT',_result)
          return _result

        } else {
          // визуализируем логическую ошибку 
          return response.data
        }
      } else {
        // возвращаем ошибку выполнения запроса
        return {
          error: response.statusText
        }
      }
    } catch (error) {
        console.log("LOAD_DATASET ERROR:::",error)
      // прячем индикатор и визуализируем ошибку
        error = this.getInformationError(error)
      return {
        error: error.message??error
      }
      // context.$emit("grid-loaded",Error['message'])
    }
  },
  async load_file(route,params) {  
    try {
      const _requestParams = {
        method: "get",
        url: route,
        // headers: { 'Authorization': isTest ? 'Bearer null' : `Bearer ${sessionStorage.getItem("access_token")}` },
        responseType: 'json'
      }
      _requestParams['params'] = params

      // window.axios.defaults.withCredentials = true;
      // console.log("REQUESTPARAMS::::",_requestParams)
      let response = await kwapi(_requestParams)
                    
      // обработка результата запроса
      if (response.status == 200) {
        // без ошибок
        // console.log("RESPONSE===",response)
          return response.data
      } else {
        // возвращаем ошибку выполнения запроса
        return { error: response.statusText }
      }
    } catch (error) {
      return { error: error.message??error }
      // context.$emit("grid-loaded",Error['message'])
    }
  },
  // async operate_dataset(route, method, params) {

  //   try {  
  //     let response = await axios({
  //       method: method, 
  //       url: route,
  //       params: params,
  //       responseType : 'json'
  //     })
  //     // обработка результата запроса
  //     if (response.status == 200) {
  //       // без ошибок
  //       // console.log("RESPONSE===",response)
  //         // визуализируем логическую ошибку 
  //         return response.data 

  //     } else {
  //       // возвращаем ошибку выполнения запроса
  //       return {
  //             error: response.statusText
  //       }
  //     }
  //   } catch(Error) {
  //     // прячем индикатор и визуализируем ошибку
  //     return {
  //           error: Error['message']
  //     }
  //   }
  // },
  // загрузка данных выпадающего списка
  async load_lookup_data(route, params, context) {

    try {

      let response = await kwapi({
        method: 'post',
        url: route,
        // headers: { 'Authorization': `Bearer ${sessionStorage.getItem("access_token")}` },
        data: params,
        context: context,
      })
      // console.log("RESPONSE:::",response) 
      if (response.data.data) {
        if (context) {
          context.modfields.forEach(grp => {
            // по наименованию ищем поле
            grp.rows.forEach(_item => {
              if (_item.field == params['fieldname']) {
                // закрываем кнопкам активации формы справочника
                _item.btns.forEach(btn => btn.disabled = (response.data.data.length == 0))
              }
            })
          })
        }
        return response.data
      } else {
        if (context) {
          if (context.type) {
            // грид
            context.infoMessage = response.data.error
          } else {
            // редактор
            context.message = response.data.error
          }
        }
        return response.data
      }
    } catch (error) {
      console.log('LOAD LOOKUP RESPONSE ERROR', error);
    }

    // return axios.post(route, params)
    // .then(function (response) {
    //     // console.log("DASHBOARD LOOKUP DATA",response)
    //     if (response.data.data) {
    //       if (context) {
    //         context.modfields.forEach(grp => {
    //           // по наименованию ищем поле
    //           grp.rows.forEach( _item => {
    //             if(_item.field == params['fieldname']) {
    //                 // закрываем кнопкам активации формы справочника
    //                 _item.btns.forEach( btn => btn.disabled = (response.data.data.length == 0))
    //             }
    //           })
    //         })
    //       }
    //   // console.log('LOAD LOOKUP RESPONSE',response);
    //     return response.data
    //     } else  {
    //       if (context.type) {
    //         // грид
    //         context.infoMessage = response.data.error
    //       } else {
    //         // редактор
    //         context.message = response.data.error
    //       }
    //     }
    //     return response.data
    //     // return []
    // })
    // .catch(function (error) {
    //   console.log('LOAD LOOKUP RESPONSE ERROR',error);
    // })
    // .then(function () {
    //   console.log('PROMISE always executed')
    // });  
  },
  
};

