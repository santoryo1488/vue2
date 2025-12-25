<template>
  <div class="kw-2fa-overlay">
    <div class="kw-2fa-modal">
      <div class="modal-header">
        <div class="header-content">
          <div class="qr-text">
            <p v-if="setupMode">
              Отсканируйте QR-код и введите 6-значный код
            </p>
            <p v-else>
              Введите 6-значный код из приложения аутентификатора
            </p>
          </div>

          <!-- Таймер сессии -->
          <div v-if="showTimer && !accountBlocked" class="session-timer">
            <p>Осталось времени: {{ formattedTime }}</p>
            <div class="timer-bar">
              <div class="timer-progress" :style="{ width: timerProgress + '%' }"></div>
            </div>
          </div>

          <!-- Счетчик попыток -->
          <div v-if="remainingAttempts !== null && !accountBlocked" class="attempts-counter">
            <p>Осталось попыток: {{ remainingAttempts }}</p>
          </div>

          <!-- Таймер блокировки -->
          <div v-if="accountBlocked && lockTimeRemaining > 0" class="lock-timer">
            <p>Блокировка снята через: {{ formatLockTime }}</p>
          </div>
        </div>
      </div>

      <div class="modal-body">
        <!-- Сообщение о блокировке -->
        <div v-if="accountBlocked" class="account-blocked">
          <div class="blocked-message">
            <i
              class="fa-solid fa-lock"
              style="font-size: 48px; color: #dc3545; margin-bottom: 15px;"
            ></i>
            <h3>Учетная запись заблокирована</h3>
            <p>Превышено количество неудачных попыток ввода кода.</p>
            <p v-if="lockTimeRemaining > 0">Блокировка снята через: {{ formatLockTime }}</p>
            <p v-else>Блокировка снята</p>
          </div>
          <div class="blocked-actions">
            <DxButton
              text="Вернуться к входу"
              @click="returnToLogin"
              type="normal"
              styling-mode="contained"
              class="kw-button-contained-auth"
            />
          </div>
        </div>

        <!-- Обычный режим (не заблокировано) -->
        <div v-else>
          <div v-if="setupMode" class="setup-mode">
            <img :src="qrcode" alt="QR Code" class="qr-code" />
          </div>
          <div v-else class="verify-mode">
            <p>Введите 6-значный код из приложения аутентификатора</p>
          </div>

          <form @submit.prevent="verifyCode">
            <div class="input-group">
              <!-- Поле ввода с квадратами -->
              <div class="code-input-container" @click="focusInput">
                <div
                  v-for="i in 6"
                  :key="i"
                  class="code-digit"
                  :class="{
                    filled: code[i - 1],
                    error: hasError,
                    active: currentDigit === i - 1,
                    blink: currentDigit === i - 1 && isInputActive
                  }"
                  @click="setCurrentDigit(i - 1)"
                >
                  {{ code[i - 1] || '' }}
                  <div v-if="currentDigit === i - 1 && isInputActive" class="cursor"></div>
                </div>
                <input
                  type="text"
                  v-model="code"
                  maxlength="6"
                  class="hidden-input"
                  :disabled="accountBlocked || sessionExpired || loading"
                  @focus="handleInputFocus"
                  @blur="handleInputBlur"
                  @input="handleInput"
                  @keydown="handleKeydown"
                  ref="codeInput"
                />
              </div>
            </div>

            <div v-if="errorMessage" class="error-message">
              {{ errorMessage }}
            </div>

            <!-- Сообщение об истечении времени -->
            <div v-if="sessionExpired && !accountBlocked" class="session-expired">
              <div class="expired-message">
                <p>Время сессии истекло</p>
                <p>Пожалуйста, вернитесь к форме входа</p>
              </div>
              <div class="expired-actions">
                <DxButton
                  text="Вернуться к входу"
                  @click="returnToLogin"
                  type="normal"
                  styling-mode="contained"
                  class="kw-button-contained-auth"
                />
              </div>
            </div>

            <div v-else class="modal-actions">
              <DxButton
                :text="loading ? 'Проверка...' : 'Подтвердить'"
                @click="verifyCode"
                type="normal"
                styling-mode="contained"
                class="kw-button-contained-auth"
                :disabled="!isCodeValid || loading || accountBlocked"
                style="margin-inline-end: 10px;"
              />
              <DxButton
                text="Отмена"
                @click="cancel"
                type="normal"
                styling-mode="contained"
                class="kw-button-contained-auth"
                :disabled="loading"
              />
            </div>
            <!-- Кнопка входа по резервному коду -->
          <div class="backup-login-wrapper">
            <DxButton
              text="Войти по резервному коду"
              styling-mode="text"
              class="backup-login-btn"
              @click="$emit('backup')"
            />
          </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import DxButton from 'devextreme-vue/button';
import axios from 'axios';

export default {
  name: 'KwTwoFactorAuth',
  components: {
    DxButton
  },
  props: {
    username: String,
    sessionToken: String,
    qrcode: String,
    setupMode: Boolean,
    initialBlocked: {
      type: Boolean,
      default: false
    },
    initialLockTime: {
      type: Number,
      default: 0
    },
    initialRemainingAttempts: {
      type: Number,
      default: 3
    }
  },
  data() {
    return {
      code: '',
      loading: false,
      errorMessage: '',
      hasError: false,
      currentDigit: 0,
      isInputActive: false,

      // Таймер сессии
      sessionTimer: null,
      timeLeft: 180,
      sessionExpired: false,
      showTimer: true,

      // Блокировка учетной записи
      accountBlocked: this.initialBlocked,
      lockTime: 15, // 15 минут блокировки
      lockTimeRemaining: this.initialLockTime,
      lockTimer: null,
      remainingAttempts: this.initialRemainingAttempts
    };
  },
  computed: {
    isCodeValid() {
      return this.code.length === 6 && /^\d+$/.test(this.code);
    },
    formattedTime() {
      const minutes = Math.floor(this.timeLeft / 60);
      const seconds = this.timeLeft % 60;
      return `${minutes}:${seconds.toString().padStart(2, '0')}`;
    },
    formatLockTime() {
      const minutes = Math.floor(this.lockTimeRemaining / 60);
      const seconds = this.lockTimeRemaining % 60;
      return `${minutes}:${seconds.toString().padStart(2, '0')}`;
    },
    timerProgress() {
      return (this.timeLeft / 180) * 100;
    }
  },
  watch: {
    code(newVal) {
      const digits = (newVal || '').replace(/[^\d]/g, '');
      if (digits !== newVal) {
        this.code = digits;
        return;
      }

      if (this.code.length < 6) {
        this.currentDigit = this.code.length;
      } else {
        this.currentDigit = -1;
      }

      if (this.hasError && digits.length > 0) {
        this.hasError = false;
        this.errorMessage = '';
      }

      if (this.code.length === 6 && this.isCodeValid) {
        this.verifyCode();
      }
    }
  },
  methods: {
    setCurrentDigit(index) {
      this.currentDigit = index;
      this.focusInput();
    },

    handleInputFocus() {
      this.isInputActive = true;
      if (this.code.length < 6) {
        this.currentDigit = this.code.length;
      }
    },

    handleInputBlur() {
      this.isInputActive = false;
      this.currentDigit = -1;
    },

    handleInput(event) {
      this.$nextTick(() => {
        if (this.$refs.codeInput) {
          this.$refs.codeInput.setSelectionRange(this.code.length, this.code.length);
        }
      });
    },

    handleKeydown(event) {
      if (event.key === 'Backspace' && this.code.length > 0) {
        if (this.currentDigit > 0) {
          this.currentDigit = this.code.length - 1;
        }
      }
    },

    focusInput() {
      if (this.$refs.codeInput) {
        this.$refs.codeInput.focus();
        this.$refs.codeInput.setSelectionRange(this.code.length, this.code.length);
      }
    },

    startSessionTimer() {
      this.clearSessionTimer();
      this.timeLeft = 180;
      this.sessionExpired = false;
      this.showTimer = true;

      this.sessionTimer = setInterval(() => {
        this.timeLeft--;

        if (this.timeLeft <= 0) {
          this.sessionExpired = true;
          this.showTimer = false;
          this.clearSessionTimer();
        }
      }, 1000);
    },

    startLockTimer() {
      this.clearLockTimer();
      if (this.lockTimeRemaining > 0) {
        this.lockTimer = setInterval(() => {
          this.lockTimeRemaining--;
          
          if (this.lockTimeRemaining <= 0) {
            this.accountBlocked = false;
            this.clearLockTimer();
            // уведомить родительский компонент
            this.$emit('lock-expired');
          }
        }, 1000);
      }
    },

    clearSessionTimer() {
      if (this.sessionTimer) {
        clearInterval(this.sessionTimer);
        this.sessionTimer = null;
      }
    },

    clearLockTimer() {
      if (this.lockTimer) {
        clearInterval(this.lockTimer);
        this.lockTimer = null;
      }
    },

    returnToLogin() {
      this.clearSessionTimer();
      this.clearLockTimer();
      this.$emit('session-expired');
    },

    async verifyCode() {
      if (!this.isCodeValid || this.loading || this.accountBlocked) return;

      try {
        this.loading = true;
        this.errorMessage = '';
        this.hasError = false;

        const response = await axios.post('/api/verify2fa-setup', {
          session_token: this.sessionToken,
          code: this.code,
          username: this.username
        });

        // Сбрасываем счетчик попыток при успехе
        this.remainingAttempts = 3;
        this.$emit('verified', response.data);

      } catch (error) {
        // console.error('VERIFY2FA: Error occurred:', error);

        const resp = error.response;

        if (resp && (resp.status === 401 || resp.status === 423)) {
          const errorData = resp.data || {};

          if (errorData.blocked || resp.status === 423) {
            // Учетная запись заблокирована на сервере
            this.accountBlocked = true;
            this.lockTime = errorData.lock_time || this.lockTime;
            this.lockTimeRemaining = errorData.remaining_time || (this.lockTime * 60);
            this.errorMessage = errorData.error || `Учетная запись заблокирована на ${this.lockTime} минут`;
            this.clearSessionTimer();
            this.startLockTimer();

            this.$emit('account-locked', {
          username: this.username,
          lockTime: this.lockTime,
          lockTimeRemaining: this.lockTimeRemaining
        });

          } else {
            // Неверный код
            this.remainingAttempts = errorData.remaining_attempts || Math.max(0, (this.remainingAttempts - 1));
            
            this.errorMessage = errorData.error || 'Неверный код 2FA';
            this.hasError = true;
            
            if (this.remainingAttempts === 0) {
              // Блокируем после 3 неудачных попыток
              this.accountBlocked = true;
              this.lockTimeRemaining = this.lockTime * 60;
              this.errorMessage = `Учетная запись заблокирована на ${this.lockTime} минут`;
              this.clearSessionTimer();
              this.startLockTimer();
              
                        this.$emit('account-locked', {
            username: this.username,
            lockTime: this.lockTime,
            lockTimeRemaining: this.lockTimeRemaining
          });
              
            } else {
              this.code = '';
              this.currentDigit = 0;
              this.$nextTick(() => {
                this.focusInput();
              });
            }
          }
        } else {
          const errorData = error.response?.data || {};
          this.errorMessage = 'Ошибка верификации. Попробуйте еще раз.';
          this.hasError = true;
          this.code = '';
          this.currentDigit = 0;
          this.$nextTick(() => {
            this.focusInput();
          });
        }
      } finally {
        this.loading = false;
      }
    },

    cancel() {
      this.clearSessionTimer();
      this.clearLockTimer();
      this.$emit('cancel');
    }
  },
  mounted() {
    console.log('2FA component mounted with:', {
      username: this.username,
      sessionToken: this.sessionToken,
      qrcode: this.qrcode,
      setupMode: this.setupMode,
      initialBlocked: this.initialBlocked,
      initialLockTime: this.initialLockTime
    });

    this.startSessionTimer();

    if (this.accountBlocked && this.lockTimeRemaining > 0) {
      this.startLockTimer();
    }

    this.$nextTick(() => {
      this.focusInput();
    });
  },
  beforeDestroy() {
    this.clearSessionTimer();
    this.clearLockTimer();
  }
};
</script>


<style lang="scss" scoped>
.kw-2fa-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.7);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 10000;
}

.kw-2fa-modal {
  background: white;
  border-radius: 8px;
  width: 90%;
  max-width: 400px;
  padding: 20px;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.modal-header {
  margin-bottom: 16px;
}

.header-content {
  text-align: center;
}

.qr-text p {
  margin: 0 0 12px 0;
  font-size: 14px;
  font-weight: 500;
  color: #333;
  line-height: 1.4;
}

.session-timer {
  margin-top: 8px;
  padding: 8px;
  background: #f8f9fa;
  border-radius: 4px;
}

.session-timer p {
  margin: 0;
  font-size: 13px;
  color: #666;
}

.timer-bar {
  width: 100%;
  height: 6px;
  background: #e9ecef;
  border-radius: 3px;
  margin-top: 4px;
  overflow: hidden;
}

.timer-progress {
  height: 100%;
  background: linear-gradient(90deg, #28a745, #20c997);
  transition: width 1s linear;
}

.attempts-counter {
  margin-top: 8px;
  padding: 6px;
  background: #fff3cd;
  border: 1px solid #ffeaa7;
  border-radius: 4px;
}

.attempts-counter p {
  margin: 0;
  font-size: 13px;
  color: #856404;
  font-weight: 500;
}

.qr-code {
  width: 200px;
  height: 200px;
  margin: 0 auto 20px auto;
  display: block;
  border: 1px solid #ddd;
  padding: 10px;
  background: white;
}

.modal-body {
  margin-top: 4px;
}

.code-input-container {
  position: relative;
  display: flex;
  justify-content: center;
  gap: 8px;
  margin: 0 auto 20px auto;
  cursor: text;
}

.code-digit {
  position: relative;
  width: 40px;
  height: 48px;
  border: 2px solid #ddd;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  font-weight: 600;
  background: white;
  transition: all 0.2s ease;
  color: #333;
  user-select: none;

  &.filled {
    border-color: #007bff;
    background-color: #f8f9fa;
  }

  &.active {
    border-color: #007bff;
    box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
  }

  &.error {
    border-color: #dc3545;
    background-color: #f8d7da;
  }

  &.blink {
    animation: blink 1s infinite;
  }

  .cursor {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 2px;
    height: 24px;
    background: #007bff;
    animation: blink 1s infinite;
  }
}

@keyframes blink {
  0%, 50% { opacity: 1; }
  51%, 100% { opacity: 0; }
}

/* скрытый input – только для фокуса/ввода, без влияния на раскладку */
.hidden-input {
  position: absolute;
  inset: 0;
  opacity: 0;
  cursor: text;
}

/* центрирование блока ввода */
.input-group {
  display: flex;
  justify-content: center;
  margin-bottom: 20px;
}

/* ошибки / уведомления */
.error-message {
  color: #dc3545;
  margin-top: 6px;
  text-align: center;
  font-size: 13px;
}

.session-expired {
  text-align: center;
  padding: 16px;
  background: #fff3cd;
  border: 1px solid #ffeaa7;
  border-radius: 4px;
  margin-top: 12px;
}

.expired-message p {
  margin: 4px 0;
  color: #856404;
}

.expired-actions {
  margin-top: 12px;
}

/* блокировка */
.account-blocked {
  text-align: center;
  padding: 24px 16px;
}

.blocked-message {
  margin-bottom: 16px;
}

.blocked-message h3 {
  color: #dc3545;
  margin-bottom: 10px;
}

.blocked-message p {
  margin: 4px 0;
  color: #666;
}

.blocked-actions {
  margin-top: 14px;
}

.modal-actions {
  margin-top: 12px;
  display: flex;
  justify-content: center;
  gap: 10px;
}

.kw-button-contained-auth {
}

.backup-login-wrapper {
  margin-top: 15px;
  display: flex;
  justify-content: center;
}

.backup-login-btn {
  color: #007bff;
  font-weight: 500;
  text-decoration: underline;
}


</style>