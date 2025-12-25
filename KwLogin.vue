<template>
  <div class="kw-body-login">
    <!-- HEADER BUTTON -->
    <div>
      <DxButton
        icon="info"
        width="100%"
        height="35px"
        :text="titles[1]"
        type="normal"
        styling-mode="contained"
        class="kw-header-btn-auth"
        @click="onClickHeader"
      />
    </div>

    <!-- HEADER CONTENT -->
    <div v-if="headerContent" class="kw-header-login">
      <DxBox height="100%" direction="row" width="100%" class="kw-box-login">
        <DxItem
          v-if="logos.length > 0"
          :ratio="logos[0].width > 50 ? 1.6 : 1"
        >
          <template #default>
            <div style="justify-content: center;">
              <img
                v-if="logos.length > 0"
                ref="logo"
                id="id-logo"
                class="logo-login"
                :src="logos[0].img"
                alt="КОМДИВ"
                :width="logos[0].width"
                :height="logos[0].height"
              />
            </div>
          </template>
        </DxItem>

        <DxItem :ratio="3">
          <template #default>
            <div v-if="!!systemdesc" class="rect demo-dark">
              <p class="kw-p-auth kw-text-auth">Система предназначена для решения задач:</p>
              <ul class="kw-text-auth" style="margin: auto;">
                <li v-for="func in modSystemdesc" :key="func">{{ func }}</li>
              </ul>
            </div>
          </template>
        </DxItem>
      </DxBox>
    </div>

    <!-- PASSWORD RESTORE -->
    <div v-if="showPasswordRestore" class="kw-content-login">
      <kw-password-restore
        var-pass-res="'forgot-your-password'"
        :title="titlePasswordRestore"
        @close="closePasswordRestore"
      />
    </div>

    <!-- REWRITE SA -->
    <div v-else-if="showRewriteSa" class="kw-content-login">
      <kw-rewrite-sa
        :login="username"
        @btn-login="onBtnLogin"
        @destroy-register="destroyRegister"
      />
    </div>

    <!-- LOGIN FORM -->
    <div v-else-if="bodyContent" id="bodyContent" class="kw-content-login">
      <div class="dx-fieldset">

        <div v-if="loginError" class="dx-field kw-error-msg">
          <p class="kw-p-auth" :title="errorFullMsg" v-html="errorMsg"></p>
        </div>

        <form method="post" autocomplete="on" onsubmit="return false;">

          <!-- USERNAME -->
          <div class="dx-field kw-field-login-areg">
            <DxTextBox
              id="username"
              name="username"
              :show-clear-button="true"
              :value.sync="username"
              placeholder="Логин"
              autocomplete="username"
              :styling-mode="stylingMode"
              value-change-event="input"
              @value-changed="valueChanged"
              @enter-key="executeAction('login', $event)"
            >
              <DxValidator validation-group="ValidationGroupLogin">
                <DxRequiredRule message="Введите логин" />
              </DxValidator>
            </DxTextBox>
          </div>

          <!-- PASSWORD -->
          <div class="dx-field kw-field-login-areg" style="padding-bottom: 2%;">
            <DxTextBox
              id="password"
              name="password"
              :show-clear-button="true"
              :value.sync="password"
              :mode.sync="passwordMode"
              placeholder="Пароль"
              :styling-mode="stylingMode"
              value-change-event="input"
              @value-changed="valueChanged"
              @enter-key="executeAction('login', $event)"
            >
              <DxTextBoxButton
                :options="passwordButton"
                name="password"
                location="after"
              />
              <DxValidator validation-group="ValidationGroupLogin">
                <DxRequiredRule message="Введите пароль" />
              </DxValidator>
            </DxTextBox>
          </div>

          <!-- CAPTCHA -->
          <div v-if="showCaptcha" class="dx-field kw-field-login-areg">
            <img
              :src="captchaImg"
              @click="reloadCaptcha"
              class="kw-captcha-img"
            />
            <button type="button" @click.prevent="reloadCaptcha" class="kw-captcha-refresh-btn">
              <i class="fa-solid fa-arrows-rotate"></i>
            </button>

            <DxTextBox
              id="captcha"
              name="captcha"
              v-model="captchaInput"
              placeholder="Введите CAPTCHA"
              :show-clear-button="true"
              :styling-mode="stylingMode"
              @enter-key="executeAction('login', $event)"
            >
              <DxValidator validation-group="ValidationGroupLogin">
                <DxRequiredRule message="Введите CAPTCHA" />
              </DxValidator>
            </DxTextBox>
          </div>

        </form>

        <!-- TOOLBAR -->
        <dx-toolbar :items="toolbar" class="kw-login-toolbar" />

      </div>
    </div>

    <!-- REGISTRATION -->
    <div v-else class="kw-registration-login">

      <div v-if="checkError" class="dx-field kw-error-msg" style="margin: 3%;">
        <p class="kw-p-auth" :title="errorFullMsg">{{ errorMsg }}</p>
      </div>

      <!-- STANDARD -->
      <kw-standard-registration
        v-if="typeReg === 'standard'"
        @btn-login="onBtnLogin"
        @destroy-register="destroyRegister"
      />

      <!-- ACCOUNT -->
      <kw-account-registration
        v-if="typeReg === 'account'"
        @btn-login="onBtnLogin"
        @destroy-register="destroyRegister"
      />

      <!-- SELECT TYPE -->
      <div v-if="!bodyContent" class="kw-reg-type-buttons">

      </div>

    </div>
    
    <!-- TWO FACTOR AUTH -->
      <kw-two-factor-auth
      v-if="show2FA"
      :username="username"
      :sessionToken="twoFaPayload.session_token"
      :qrcode="twoFaPayload.qr_code"
      :setupMode="twoFaPayload.setup_mode"
      :initialBlocked="false"
      :initialLockTime="0"
      :initialRemainingAttempts="twoFaPayload.remaining_attempts"
      @verified="on2faSuccess"
      @cancel="on2faCancel"
      @session-expired="on2faCancel"
      @lock-expired="on2faLockExpired"
      @backup="openBackup"
      @account-locked="onAccountLocked"
    />

    <kw-backup-code-login
    v-if="showBackupCode"
    @success="onBackupSuccess"
    @cancel="closeBackup"
    />

    <!-- LOAD PANEL -->
    <DxLoadPanel
      :position="position"
      :visible.sync="loadVisPanel"
      :show-pane="false"
      shading-color="rgba(0,0,0,0.4)"
      message=""
    />

    <!-- BOTTOM BUTTON -->
    <div>
      <DxButton
        :icon="iconBottom"
        width="100%"
        height="35px"
        :text="btnBottomName"
        styling-mode="contained"
        class="kw-bottom-btn-auth"
        @click="onClickContent"
      />
    </div>
  </div>
</template>

<script>
import auth from '../../dashboard.js';
import axios from 'axios';

import KwPasswordRestore from './KwPasswordRestore.vue';
import KwStandardRegistration from './KwStandardRegistration.vue';
import KwAccountRegistration from './KwAccountRegistration.vue';
import KwRewriteSa from './KwRewriteSa.vue';
import KwAuthentication from './mixins/KwAuthentication.vue';
import KwTwoFactorAuth from './KwTwoFactorAuth.vue';
import KwBackupCodeLogin from './KwBackupCodeLogin.vue';

export default {
  mixins: [KwAuthentication],

  components: {
    KwPasswordRestore,
    KwStandardRegistration,
    KwAccountRegistration,
    KwRewriteSa,
    KwTwoFactorAuth,
    KwBackupCodeLogin
  },

  props: {
    logos: Array,
    titles: Array,
    systemdesc: String
  },

  data() {
    return {
      _captchaReqId: 0,
      _captchaLoading: false,
      failedAttempts: 0,
      _failedAttemptsTimer: null,
      checkError: false,
      show2FA: false,
      twoFaPayload: null,
      showBackupCode: false,
      headerContent: false,
      bodyContent: true,

      typeReg: null, // standard | account

      iconBottom: 'user',
      btnBottomName: 'Зарегистрироваться',

      username: null,
      password: null,

      loginError: false,
      errorMsg: null,
      errorFullMsg: null,

      showRewriteSa: false,
      showPasswordRestore: false,

      showCaptcha: false,
      captchaInput: '',
      captchaImg: '',
      captchaKey: '',

      loadVisPanel: false,

      position: { of: '#bodyContent' },

      titlePasswordRestore: 'Восстановление пароля',

      toolbar: [
        {
          location: 'before',
          widget: 'dxButton',
          options: {
            text: "Забыли пароль?",
            stylingMode: "text",
            onClick: () => this.executeAction("forgot")
          }
        },
        {
          location: 'after',
          widget: 'dxButton',
          options: {
            text: "Войти",
            useSubmitBehavior: true,
            validationGroup: "ValidationGroupLogin",
            onClick: (e) => this.executeAction("login", e)
          }
        },
        {
          location: 'after',
          widget: 'dxButton',
          options: {
            text: "Отменить",
            onClick: () => this.executeAction("cancel")
          }
        }
      ]
    };
  },

  computed: {
    modSystemdesc() {
      return this.systemdesc ? this.systemdesc.split(";") : [];
    },

    // *** ВАЖНО ***
    // authOption для backend — то, что требуется
    typeRegistration() {
      if (localStorage.getItem('appsettings')) {
        return JSON.parse(localStorage.getItem('appsettings')).authOption ?? 'standard';
      }
      return 'standard';
    }
  },

  watch: {
    username(newVal) {
        const v = (newVal || '').trim();
        if (v) localStorage.setItem('kw_last_login', v);
        if (!v) {
          this.failedAttempts = 0;
          this.showCaptcha = false;
          this.captchaInput = '';
          this.captchaKey = '';
          this.captchaImg = '';
          return;
        }
        this.checkFailedAttemptsDebounced();
      },
    showCaptcha(val) {
   // автозагрузка captcha при ее показе
   if (val && (!this.captchaImg || !this.captchaKey)) {
     this.loadCaptcha();
   }
 }
    },

        mounted() {
    const last = (localStorage.getItem('kw_last_login') || '').trim();
    if (last) this.checkFailedAttempts(last);
    },

  methods: {
        async checkFailedAttempts(name) {
  const n = (name || '').trim();
  if (!n) return;

  try {
    const { data } = await axios.get('/api/auth/failed-attempts', {
      params: { name: n }
    });

    this.failedAttempts = Number(data?.attempts ?? 0);

    if (this.failedAttempts >= 2) {
      this.showCaptcha = true;
      if (!this.captchaKey) this.loadCaptcha();
    } else {
      this.showCaptcha = false;
      this.captchaInput = '';
      this.captchaKey = '';
      this.captchaImg = '';
    }
  } catch (e) {}
},

  checkFailedAttemptsDebounced() {
    clearTimeout(this._failedAttemptsTimer);

    const name = (this.username || "").trim();
    if (!name) return;

    this._failedAttemptsTimer = setTimeout(async () => {
      try {
        const { data } = await axios.get('/api/auth/failed-attempts', {
          params: { name }
        });

        this.failedAttempts = Number(data?.attempts ?? 0);

        if (this.failedAttempts >= 2) {
          this.showCaptcha = true;
          if (!this.captchaKey) this.loadCaptcha();
        } else {
          this.showCaptcha = false;
          this.captchaInput = '';
          this.captchaKey = '';
          this.captchaImg = '';
        }
      } catch (e) {}
    }, 120);
  },
    reloadCaptcha(e) {
  if (e?.preventDefault) e.preventDefault();
  this.loadCaptcha();
  },

  

     on2faLockExpired() {
    this.show2FA = false;
    this.bodyContent = true;
  },
onAccountLocked(lockData) {
  console.log('Account locked:', lockData);
  this.show2FA = false;
  this.bodyContent = true;
  this.loginError = true;
  this.errorMsg = `Учетная запись заблокирована на ${Math.floor(lockData.lockTimeRemaining / 60)} минут`;
},
onBackupClick() {
  console.log('backup click in 2FA');
  this.$emit('backup');
},

on2faSuccess(userData) {
  this.show2FA = false;
  this.$emit("authorized", userData);
},

on2faCancel() {
  this.show2FA = false;
  this.bodyContent = true;
},

on2faBackup(payload) {
  // форма резервного кода
  console.log("Backup code login", payload);
},

openBackup() {
    this.showBackupCode = true;
    this.bodyContent = false;
    this.showPasswordRestore = false;
    this.showRewriteSa = false;
    this.typeReg = null;
  },

closeBackup() {
  this.showBackupCode = false;
  this.bodyContent = true;
},

onBackupSuccess(data) {
    this.showBackupCode = false;
    // this.$emit("authorized", data);
    this.$emit("authorized", userData);
  },

    valueChanged(e) {
  if (this.loginError) {
    this.loginError = this.keyUpName === this.username && this.keyUpPassword === this.password;
  }
  this.checkFailedAttemptsDebounced();
},
    onClickHeader() {
      if (this.logos.length > 0 || this.systemdesc) {
        this.headerContent = !this.headerContent;
      }
    },

async loadCaptcha() {
  const reqId = ++this._captchaReqId;
  this._captchaLoading = true;  this.captchaKey = this.captchaKey || "";

  return window.axios
    .get("/api/auth/captcha")
    .then(({ data }) => {
      this.captchaImg = data?.captcha || data?.image || "";
      this.captchaKey = data?.key || "";
      this.showCaptcha = true;
      this.captchaInput = "";
    })
    .catch(() => {
      // если капчу не получили — не даём отправлять null key
      this.captchaImg = "";
      this.captchaKey = "";
      this.showCaptcha = true;
      this.captchaInput = "";
      });
  },

    onLoginError(err) {
  // err обычно приходит из axios: { response: { data, status, ... } }
  const data = err?.response?.data ?? err?.data ?? err ?? {};

  // показать текст ошибки
  this.loginError = true;
  this.errorMsg = data.error || data.message || "Ошибка аутентификации";
  this.errorFullMsg = this.errorMsg;

  // если backend прислал новую капчу при 422 — показать/обновить её
  const nc = data.new_captcha || data.captcha || null;

// если data.captcha — это строка с data:image..., то это не объект
if (typeof data.captcha === "string" && data.key) {
  this.captchaImg = data.captcha;
  this.captchaKey = data.key;
  this.showCaptcha = true;
  this.captchaInput = "";
  return;
}

  if (nc?.image && nc?.key) {
    this.captchaImg = nc.image;
    this.captchaKey = nc.key;
    this.showCaptcha = true;
    this.captchaInput = ""; // важно: очистить поле
    return;
  }

  // если капчу надо включить, но картинку не прислали — просто перезагрузим
  if (this.showCaptcha) this.loadCaptcha();
},

    closePasswordRestore(params) {
      this.showPasswordRestore = false;
      if (params) this.username = params.login;
    },

    onClickContent() {
        if (!!this.bodyContent) {
        // скрываем входную форму
        this.bodyContent = false
        // устанавливаем признак визуализации формы регистрации        
        this.typeReg = this.typeRegistration
        // меняем свойства кнопки
        this.iconBottom = 'close'
        this.btnBottomName = 'Отменить'
      } else {
        // скрываем входную форму
        this.bodyContent = true
        // меняем свойства кнопки
        this.iconBottom = 'user'
        this.btnBottomName = 'Зарегистрироваться'
        // скрываем форму восстановления пароля
        this.showPasswordRestore = false
        this.showRewriteSa = false
        // скрываем форму регистрации
        this.typeReg = null
        this.varReg = 'all'
        // очищаем ошибочное сообщение
        this.errorMsg = null
        this.errorFullMsg = null
        this.checkError = false
      }
    },

    executeAction(action, e) {
      switch (action) {
        case "forgot":
          this.bodyContent = false;
          this.typeReg = null;
          this.showPasswordRestore = true;
          this.iconBottom = "close";
          this.btnBottomName = "Отменить";
          break;

        case "login":
          this.tryLogin();
          break;

        case "cancel":
          this.resetToLogin();
          break;
      }
    },

    resetToLogin() {
      this.username = null;
      this.password = null;

      this.showPasswordRestore = false;
      this.typeReg = null;

      this.bodyContent = true;

      this.iconBottom = 'user';
      this.btnBottomName = 'Зарегистрироваться';
    },

    tryLogin() {
      if (!this.username || !this.password) return;
      if (this.showCaptcha && !this.captchaInput) return;

      const _username = this.username;
      const authOption = this.typeRegistration; // <-- ВАЖНО

      this.loadVisPanel = true;

      // SA login special case
      if (_username === 'sa' && this.password === 'Komd1v@') {
        this.bodyContent = false;
        this.showRewriteSa = true;
        this.iconBottom = "close";
        this.btnBottomName = "Отменить";
        this.loadVisPanel = false;
        return;
      }

      if (this.showCaptcha && !this.captchaKey) {
    this.loadCaptcha();
    return;
    }

      auth.signin(this, {
        user: _username,
        pwd: this.password,
        captcha: this.captchaInput,
        captchaKey: this.captchaKey,
        authOption  // <-- ПЕРЕДАЧА В BACKEND
      });
    },

    endOperation({ error, data = null }) {
      this.loadVisPanel = false;

      if (error) {
        this.onLoginError(error);
        return;
      }

      if (!data) return;

      if (data.captcha) {
        this.captchaImg = data.captcha;
        this.captchaKey = data.key;
        this.showCaptcha = true;
        return;
      } 
if (data.requires_2fa) {
    this.showCaptcha = false;

    // сохраняем данные для компонента 2FA
    this.twoFaPayload = {
      session_token: data.session_token,
      setup_mode: data.setup_mode,
      qr_code: data.qr_code,
      attempts: data.attempts,
      max_attempts: data.max_attempts,
      remaining_attempts: data.remaining_attempts,
      message: data.message
    };

    // скрыть форму логина
    this.bodyContent = false;

    // показать 2FA компонент
    this.show2FA = true;

    return;
  }

  // Успешная авторизация без 2FA
  this.$emit("authorized", data.data);
}
  }
};
</script>

<style lang="scss" scoped>
.kw-body-login {
  padding-left: 20px;
  padding-right: 20px;
  width: 500px !important;
}

.kw-header-login,
.kw-content-login,
.kw-registration-login {
  background: white;
  margin-left: 2px;
  margin-right: 2px;
  padding: 10px;
}

.kw-box-login {
  border-bottom: 1px solid #ced4da;
  padding-bottom: 3%;
}

.kw-captcha-img {
  width: 130px;
  height: 40px;
  cursor: pointer;
}

.kw-captcha-refresh-btn {
  background: none;
  border: none;
  cursor: pointer;
}

.kw-login-toolbar {
  margin-top: 15px;
}

.kw-reg-type-buttons {
  margin-top: 20px;
  display: flex;
  gap: 10px;
  flex-direction: column;
}
</style>
