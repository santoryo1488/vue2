<template>
  <DxPopup
    :visible="true"
    :drag-enabled="false"
    :close-on-outside-click="true"
    :show-title="false"
    :shading="false"
    :width="420"
    :height="560"
    @hidden="$emit('close')"
  >
    <dx-position my="left top" at="left bottom" :of="container" collision="flip" />

    <dx-form
      :read-only="true"
      :form-data="userData"
      :show-colon-after-label="true"
      label-location="top"
    >
      <!-- Основные данные -->
      <dx-simple-item data-field="fio">
        <dx-label text="Пользователь" />
      </dx-simple-item>

      <dx-simple-item data-field="role">
        <dx-label text="Роль пользователя" />
      </dx-simple-item>

      <!-- Контактная информация -->
      <dx-group-item caption="Контактная информация" :col-span="2">
        <dx-simple-item data-field="email">
          <dx-label text="Электронная почта" />
        </dx-simple-item>
        <dx-simple-item data-field="phone">
          <dx-label text="Телефон" />
        </dx-simple-item>
      </dx-group-item>

      <!-- Блок 2FA -->
      <dx-group-item caption="Двухфакторная аутентификация" :col-span="2">
        <dx-simple-item template="2fa-control" />
        <dx-simple-item template="2fa-status" />
        <dx-simple-item template="2fa-buttons" />
        <dx-simple-item template="2fa-info" />
      </dx-group-item>

      <!-- Шаблоны 2FA -->

      <template #2fa-control>
        <div class="dx-field">
          <div class="dx-field-label">2FA</div>
          <div class="dx-field-value">
            <DxCheckBox
              :value="twoFAEnabled"
              :on-value-changed="on2FAChanged"
              :disabled="!canChange2FA || loading"
              text="Включить двухфакторную аутентификацию"
            />
          </div>
        </div>
      </template>

      <template #2fa-status>
        <div class="dx-field">
          <div class="dx-field-label">Статус</div>
          <div class="dx-field-value">
            <span :class="twoFAStatusClass">{{ twoFAStatusText }}</span>

            <div v-if="twoFAConfigured" class="twofa-configured">
              <small>✅ Настроена</small>
            </div>
            <div v-else class="twofa-not-configured">
              <small>❌ Не настроена</small>
            </div>
          </div>
        </div>
      </template>

      <template #2fa-buttons>
        <div class="dx-field twofa-buttons">
          <button
            class="dx-button dx-button-mode-contained dx-like-input-button"
            type="button"
            :disabled="loading || !canChange2FA"
            @click="save2FAState"
          >
            Сохранить
          </button>

          <!-- <button
            class="dx-button dx-button-mode-contained dx-button-danger"
            type="button"
            :disabled="loading || !twoFAConfigured"
            @click="reset2FASecret"
          >
            ♻️ Сбросить 2FA
          </button> -->
        </div>
      </template>

      <template #2fa-info>
        <div class="dx-field">
          <div class="dx-field-label">Информация</div>
          <div class="dx-field-value">
            <div class="twofa-info-message">
              <small>{{ twoFAMessage }}</small>
            </div>
            <div v-if="loading" class="twofa-loading">
              <small>Загрузка...</small>
            </div>
          </div>
        </div>
      </template>
    </dx-form>

    <DxLoadPanel
      v-if="loading"
      :visible="true"
      :show-pane="true"
      shading-color="rgba(0,0,0,0.4)"
      message="Загрузка..."
      :position="{ of: '.dx-popup-content' }"
    />
  </DxPopup>
</template>

<script>
import { mapState } from "vuex";
import {
  DxForm,
  DxSimpleItem,
  DxGroupItem,
  DxLabel
} from "devextreme-vue/form";
import { DxPopup, DxPosition } from "devextreme-vue/popup";
import DxCheckBox from "devextreme-vue/check-box";
import { DxLoadPanel } from "devextreme-vue/load-panel";
import notify from "devextreme/ui/notify";
import auth from "../../dashboard.js";

export default {
  name: "KwUserInfo",
  props: {
    container: {
      type: String,
      default: "div.dx-dropdownbutton"
    }
  },
  components: {
    DxPopup,
    DxPosition,
    DxForm,
    DxSimpleItem,
    DxGroupItem,
    DxLabel,
    DxCheckBox,
    DxLoadPanel
  },
  data() {
    return {
      twoFAEnabled: false,
      twoFAConfigured: false,
      canChange2FA: true,
      twoFAMessage: "",
      globalMode: 0,
      loading: false,
      operationType: null
    };
  },
  computed: {
    ...mapState({
      userData: state => state.userprofile
    }),
    twoFAStatusText() {
      if (!this.twoFAEnabled) return "Выключена";
      return this.canChange2FA ? "Включена" : "Обязательна";
    },
    twoFAStatusClass() {
      return this.twoFAEnabled
        ? "twofa-status-enabled"
        : "twofa-status-disabled";
    }
  },
  mounted() {
    this.load2FAPreference();
  },
  methods: {
    // --- хуки для dashboard.js (load_data/save_data) ---
    startOperation(method, typeData) {
      this.loading = true;
      console.log(`🔄 Operation started: ${method} ${typeData || ""}`);
    },

    endOperation({ error, data = null, method = null, typeData = null }) {
      console.log("🎯 endOperation:", { error, data, method, typeData });
      this.loading = false;

      if (error) {
        console.error("❌ Operation error:", error);
        const msg =
          typeof error === "string"
            ? error
            : error.message || "Произошла ошибка операции";
        notify(msg, "error", 3000);
        this.operationType = null;
        return;
      }

      if (this.operationType === "load") {
        this.handle2FAPreferenceResponse(data);
      } else if (this.operationType === "update" || this.operationType === "reset") {
        this.handle2FAUpdateResponse(data);
      }

      this.operationType = null;
    },

    // --- Загрузка настроек 2FA ---
    async load2FAPreference() {
      try {
        console.log("🔍 Loading 2FA preferences...");
        this.operationType = "load";

        await auth.load_data(
          this,
          "/api/auth/user-2fa-preference",
          null,
          "data",
          "get"
        );
        // результат придет в endOperation -> handle2FAPreferenceResponse
      } catch (error) {
        console.error("❌ Ошибка загрузки настроек 2FA:", error);
        this.loading = false;
        notify("Ошибка загрузки настроек 2FA", "error", 2000);
      }
    },

    handle2FAPreferenceResponse(data) {
      // здесь data = полный объект ответа (т.к. load_data отдаёт response.data)
      console.log("✅ 2FA preferences response:", data);

      if (!data || data.success === undefined) {
        console.warn("⚠️ Неожиданный формат ответа 2FA:", data);
        return;
      }

      this.twoFAEnabled = !!data.enabled;
      this.twoFAConfigured = !!data.configured;
      this.canChange2FA = !!data.canChange;
      this.globalMode = data.globalMode;
      this.twoFAMessage = data.message || "";

      console.log("🔍 2FA settings applied:", {
        enabled: this.twoFAEnabled,
        configured: this.twoFAConfigured,
        canChange: this.canChange2FA,
        globalMode: this.globalMode,
        message: this.twoFAMessage
      });
    },

    // --- Изменение чекбокса (только локально!) ---
    on2FAChanged(e) {
      const newValue = e.value;
      console.log("🔄 2FA checkbox toggled:", {
        from: this.twoFAEnabled,
        to: newValue
      });

      if (!this.canChange2FA) {
        notify("Вы не можете изменить настройки 2FA", "warning", 3000);
        return;
      }

      this.twoFAEnabled = newValue;
    },

    // --- Сохранение состояния 2FA ---
    async save2FAState() {
      if (!this.canChange2FA) {
        notify("Вы не можете изменить настройки 2FA", "warning", 3000);
        return;
      }

      try {
        this.operationType = "update";
        console.log("📡 Sending 2FA update to:", "/api/auth/update-2fa-preference");

        await auth.save_data(
          this,
          "/api/auth/update-2fa-preference",
          "post",
          { enabled: this.twoFAEnabled },
          "data"
        );
        // ответ придёт в endOperation -> handle2FAUpdateResponse
      } catch (error) {
        console.error("❌ 2FA save error:", error);
        this.loading = false;
        notify("Ошибка сохранения настроек 2FA", "error", 3000);
      }
    },

    // --- Сброс секрета 2FA для текущего пользователя ---
    async reset2FASecret() {
      if (!confirm("Сбросить 2FA? При следующем входе потребуется заново настроить QR-код.")) {
        return;
      }

      try {
        this.operationType = "reset";
        console.log("📡 Sending 2FA reset to:", "/api/auth/clear-2fa-secret");

        await auth.save_data(
          this,
          "/api/auth/clear-2fa-secret",
          "post",
          {},
          "data"
        );
        // ответ придёт в endOperation -> handle2FAUpdateResponse
      } catch (error) {
        console.error("❌ 2FA reset error:", error);
        this.loading = false;
        notify("Ошибка сброса 2FA", "error", 3000);
      }
    },

handle2FAUpdateResponse(data) {
  console.log("✅ 2FA update/reset response DATA:", data);

  // Случай 1: dashboard.save_data передал нам null,
  // потому что backend вернул не { data: {...} }, а просто {...}
  if (!data) {
    // считаем, что раз error === false, то операция прошла успешно
    const msg = this.operationType === "reset"
      ? "2FA успешно сброшена"
      : "Настройки 2FA обновлены";

    notify(msg, "success", 2500);
    // перечитываем актуальное состояние с сервера
    this.load2FAPreference();
    return;
  }

  // Случай 2: backend всё-таки вернул объект внутри data
  if (data.success) {
    if (typeof data.enabled !== "undefined") {
      this.twoFAEnabled = !!data.enabled;
    }

    const msg = data.message
      || (this.operationType === "reset"
          ? "2FA успешно сброшена"
          : "Настройки 2FA обновлены");

    notify(msg, "success", 2500);
    this.load2FAPreference();
  } else {
    notify(
      data.error || data.message || "Ошибка обновления настроек 2FA",
      "error",
      3000
          );
        }
      }
    }
};
</script>

<style scoped>
.twofa-status-enabled {
  color: #28a745;
  font-weight: bold;
}

.twofa-status-disabled {
  color: #6c757d;
}

.twofa-configured,
.twofa-not-configured {
  margin-top: 2px;
}

.twofa-configured,
.twofa-not-configured {
  margin-top: 2px;
}

.twofa-configured small,
.twofa-not-configured small {
  display: inline-block;
  font-size: 11px;
}

.twofa-info-message {
  margin-top: 5px;
}

.twofa-info-message small {
  color: #6c757d;
  font-style: italic;
}

.twofa-loading {
  margin-top: 5px;
}

.twofa-loading small {
  color: #007bff;
  font-style: italic;
}

.dx-field {
  padding: 4px 0;
}

.dx-field-label {
  width: 140px;
}
/* Статус 2FA */
.dx-field-value {
  flex: 1;
  position: relative;
}

.dx-field-value span {
  display: inline-block;
  line-height: 1.4;
}

.twofa-buttons {
  display: flex;
  gap: 8px;
  margin-top: 4px;
  align-items: center;
}

.dx-button {
  padding: 6px 12px;
  cursor: pointer;
  font-size: 12px;
}

.dx-button-danger {
  background-color: #dc3545;
  border: none;
  color: #fff;
}
.dx-like-input-button {
  background-color: #f5f5f5;
  border: 1px solid #cfcfcf;
  color: #333;
}
.dx-like-input-button:hover {
  background-color: #e9e9e9;
}
.dx-like-input-button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
</style>
