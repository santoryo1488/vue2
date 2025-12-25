<template>
  <div class="kw-2fa-settings">
    <div class="dx-fieldset">
      <div class="dx-field">
        <h5>Двухфакторная аутентификация</h5>
      </div>
      
      <div class="dx-field">
        <DxSwitch
          :value="is2FAEnabled"
          @value-changed="toggle2FA"
          :disabled="loading"
        />
        <span class="kw-switch-label">
          {{ is2FAEnabled ? '2FA включена' : '2FA отключена' }}
        </span>
      </div>
      
      <div v-if="show2FASetup && !is2FAEnabled" class="kw-2fa-setup">
        <kw-two-factor-auth 
          :username="username"
          @verified="on2FAEnabled"
        />
      </div>
    </div>
    
    <DxLoadPanel :visible="loading" />
  </div>
</template>

<script>
import { DxSwitch } from 'devextreme-vue/switch';
import { DxLoadPanel } from 'devextreme-vue/load-panel';
import KwTwoFactorAuth from './KwTwoFactorAuth.vue';

export default {
  components: {
    DxSwitch,
    DxLoadPanel,
    KwTwoFactorAuth
  },
  props: {
    username: {
      type: String,
      required: true
    }
  },
  data() {
    return {
      is2FAEnabled: false,
      show2FASetup: false,
      loading: false
    };
  },
  methods: {
    async toggle2FA(e) {
      const enable = e.value;
      
      if (enable) {
        this.show2FASetup = true;
      } else {
        this.loading = true;
        try {
          await auth.toggle2FA(this, {
            username: this.username,
            enable: false
          });
          this.is2FAEnabled = false;
        } catch (error) {
          console.error('Error disabling 2FA:', error);
        } finally {
          this.loading = false;
        }
      }
    },
    
    on2FAEnabled() {
      this.is2FAEnabled = true;
      this.show2FASetup = false;
    }
  },
  mounted() {
    // Загрузка текущего статуса 2FA
    this.load2FAStatus();
  }
};
</script>

<style scoped>
.kw-2fa-settings {
  padding: 20px;
}

.kw-switch-label {
  margin-inline-start: 10px;
  vertical-align: middle;
}

.kw-2fa-setup {
  margin-block-start: 20px;
  border-block-start: 1px solid #ddd;
  padding-block-start: 20px;
}
</style>