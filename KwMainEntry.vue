<template>
  <div id="drawer" style="height: inherit;" v-if="checkAuth">
    <DxDrawer opened-state-mode="overlap" position="right" reveal-mode="slide" :opened.sync="openState"
      :close-on-outside-click="true" height="100%" width="100%" template="contentDrawer">
      <template #contentDrawer>
        <div class="kw-main-entry-drawer-content">
          <KwLogin :logos="logos" :titles="titles" :systemdesc="systemdesc" @authorized="onAuthorized" />
        </div>
      </template>


      <div :style="styleContent" class="kw-main-entry-content">
        <div class="kw-main-entry-header">
          <div class="kw-main-entry-logo" v-for="(log, idx) in logos" :key="idx">
            <a :href="log ? log.href : '#'" target="_blank">
              <img v-if="log" :src="log.img" :width="log.width" :height="log.height" alt="">
            </a>
          </div>
          <div class="kw-main-entry-header-text">
            <p class="kw-main-entry-text" style="margin:0;" v-html="titleSys"></p>
          </div>
          <div class="" style="align-self: center; margin-right: 0.5%;display: flex;">
            <div v-if="showTime" style="padding: 6px 10px;">
              <kw-clock :visible="true" class="kw-main-entry-text" />
            </div>
            <DxButton icon="user" :text="textBtnUser" type="normal" class="kw-btn-user" styling-mode="text"
              @click="btnEntry" />
          </div>
        </div>
        <div class="kw-main-entry-toolbar-text">
          <!-- Новости Нормативные документы -->
        </div>
        <div class="kw-main-entry">
          <!-- Карточки -->
        </div>
        <div class="kw-main-entry-footer">
          <div v-if="owner" class="kw-main-entry-footer-text" align="center" style="align-self: center;">
            {{ owner.name }} {{ owner.service }} {{ owner.contact }}
          </div>
        </div>
      </div>
    </DxDrawer>
  </div>
  <!-- SERVICE SELECTION -->
  <div v-else-if="isServiceSelection" style="width: 100%; height: 100%;">
    <KwServiceSelection @select-service="onServiceSelected" @quit="onQuitFromServiceSelection" :skip-service-selection="skipService" :logos="logos" />
  </div>
  <!-- BP EDITOR -->
  <div v-else-if="isBpEditor" style="width: 100%; height: 100%;">
    <KwBpEditor @back="onBackFromBpEditor" />
  </div>
  <!-- <div v-else class="kw-main-entry-select"> -->
  <div v-else-if="isModuleSelection || (roleMode && !isOneRole)"
    :style="moduleSelectionTemplate ? 'width: 100%; height: 100%;' : 'width: 100%; height: 100%; padding-top: 0.7vw; padding-bottom: 0.7vw;'">
    <template>
      <kw-module-selection :logos="logos" :obj-authorized="objAuthorized" :show-time="showTime" :titles="titles"
        @quit="checkAuth = true, isModuleSelection = false, isRegister = false, isResetPassword = false;" />
    </template>
  </div>
  <div v-else-if="isRegister">
    <kw-public-registration :data-register="dataRegister" @authorized="onAuthorized" />
  </div>
  <div v-else-if="isResetPassword">
    <kw-public-password-restore :data-reset-pass="dataResetPass" @authorized="onAuthorized" />
  </div>
  <div v-else-if="isCode">
    <kw-code-esia :data-code="dataCode" @authorized="onAuthorized" />
  </div>
</template>

<script>

import { DxButton, DxDrawer } from 'devextreme-vue'
// опции приложения предметной области
// import dashboard from '../dashboard.js'
// форма аутентификации в системе
import KwLogin from './authentication/KwLogin.vue'
import KwModuleSelection from './KwModuleSelection.vue'
import KwPublicRegistration from './authentication/KwPublicRegistration.vue'
import KwPublicPasswordRestore from './authentication/KwPublicPasswordRestore.vue'
import KwCodeEsia from './authentication/KwCodeEsia.vue'
import KwServiceSelection from './KwServiceSelection.vue'
import KwBpEditor from './mngobject/bpeditor/KwBpEditor.vue'

// часы
import KwClock from './library/mics/KwClock.vue'

export default {
  props: {
    appData: {
      type: Object,
      default: () => ({}),
    },
  },
  components: {
    DxButton,
    DxDrawer,

    KwLogin,
    KwClock,
    KwModuleSelection,
    KwPublicRegistration,
    KwPublicPasswordRestore,
    KwCodeEsia,
    KwServiceSelection,
    KwBpEditor
  },
  // props: {
  //     logos: {
  //         type: Array
  //     },
  //     titles: {
  //         type: Array
  //     },
  //     owner: {
  //         type: Object,
  //         default: () => ({name: "Компания",serviсe: "Служба поддержки",contact: "XXX-XXX-XX-XX"})
  //     },
  //     systemdesc: String,
  //     welcomepagewallpaper: String,
  //     showtime: {
  //         type: Number
  //     },
  // },
  data() {
    return {
      isServiceSelection: false,
      isBpEditor: false,
      dataResetPass: null,
      dataRegister: null,
      dataCode: null,
      skipService: false, //признак для пропуска экрана выбора сервиса
      logos: null,
      titles: [],
      owner: {
        name: "Компания",
        serviсe: "Служба поддержки",
        contact: "XXX-XXX-XX-XX"
      },
      systemdesc: null,
      welcomepagewallpaper: null,
      showtime: null,

      openState: false,
      checkAuth: true,
      objAuthorized: null,
      windowWidth: window.innerWidth,
      moduleSelectionTemplate: null,

      isModuleSelection: false,
      isRegister: false,
      isResetPassword: false,
      isCode: false,
      roleMode: false,
      isOneRole: true
    }
  },
  computed: {
    styleContent() {
      if (this.welcomepagewallpaper.hasOwnProperty('img')) {
        if (this.welcomepagewallpaper.img !== '') {
          return { backgroundImage: 'url(' + this.welcomepagewallpaper.img + ')' }
        } else {
          return { backgroundImage: 'url(img/diaver-wallpaper.png)' }
        }
      } else {
        return { backgroundImage: 'url(img/diaver-wallpaper.png)' }
      }
    },
    titleSys() {
      if (this.titles && this.titles.length) {
        return this.windowWidth <= 900 ? 'ИАС<br />' + this.titles[2] : this.titles[0] + '<br>' + this.titles[1]
      } else {
        return 'ИАС'
      }
    },
    showTime() {
      return this.showtime == 1
    },
    textBtnUser() {
      if (this.windowWidth <= 1270) {
        return ''
      } else {
        return "Вход / Регистрация"
      }
    },
  },
  methods: {
    onQuitFromServiceSelection() {
    this.checkAuth = true
    this.isServiceSelection = false
    this.isModuleSelection = false
    this.openState = false
    },
    // выбор сервиса
    onServiceSelected(service) {
      console.log('SERVICE SELECTED:', service);

      switch (service.code) {
        case 'komdiw':
          this.isServiceSelection = false;
          this.isModuleSelection = true;
          break;

        case 'gisp':
          this.isServiceSelection = false;
          this.isBpEditor = true;
          break;

        case 'admin':
        case 'archive':
          this.$router.push({ name: 'service-soon' });
          break;
      }
    },

    onBackFromBpEditor() {
      this.isBpEditor = false;
      this.isServiceSelection = true;
    },
    btnEntry() {
      this.openState = !this.openState
    },
    onAuthorized(data) {
      console.log("AuthorizedDATA:::", data)
      // выбор сервиса
      this.objAuthorized = data
      this.checkAuth = false
      this.isServiceSelection = true

      //
      this.roleMode = data.roleMode
      this.isOneRole = data.rolesList?.length == 1

      //признак пропуска экрана выбора сервиса
      const role = data?.data?.role_user
      this.skipService = role !== 'passport2026'
      this.isServiceSelection = true
      this.isModuleSelection = false
      // this.skipService = (!this.isOneRole && data.roleMode)
      // this.isServiceSelection = true

      if (!!this.roleMode) {
        sessionStorage.setItem('rolesList', JSON.stringify(data.rolesList)) 
      }
      if (!this.roleMode || this.isOneRole) {
        // стандартный режим или ролевой режим с одной ролью
        if (this.roleMode) {
          sessionStorage.setItem('role', data.rolesList[0].role_name)
          // const zz = JSON.stringify( data.rolesList)
          // sessionStorage.setItem('rolesList', JSON.stringify( data.rolesList))
        }
      }
      console.log('AUTHORIZATION DATA::::', data)
      if (data.appId && data.appUrl) {
        if (this.skipService) {
          sessionStorage.setItem("appUrl", data.appUrl)
        } else {
          sessionStorage.removeItem("appUrl")
        }
        // если имеется доступ только к одному приложению, переходим в это приложение
        if (!data.roleMode || this.isOneRole) {
          if (this.skipService) {
          this.$router.push("/" + data.appUrl)
        } else {
          this.objAuthorized = data
          this.checkAuth = false
        }
      }
      } else { // иначе  визуализируем список выбора приложений
        this.objAuthorized = data
        this.checkAuth = false
        if (this.skipService) {
        this.isModuleSelection = true
        }
      }
    },
  },
  created() {
    // console.log('KWMAINENTRY INPUT::::',this.appData.initData)
    if (this.appData.initData) {
      // попытка входа через публичный api 
      switch (this.appData.initData.call) {
        case 'code':
          this.dataCode = this.appData.initData
          // console.log('>>>>>>>',this.dataCode)
          this.checkAuth = false
          this.isResetPassword = false
          this.isModuleSelection = false
          this.isRegister = false
          this.isCode = true
          break
        case 'registrator':
          this.dataRegister = this.appData.initData
          this.checkAuth = false
          this.isResetPassword = false
          this.isModuleSelection = false
          this.isRegister = true
          this.isCode = false
          break
        case 'passwordreset':
          this.dataResetPass = this.appData.initData
          this.checkAuth = false
          this.isResetPassword = true
          this.isModuleSelection = false
          this.isRegister = false
          this.isCode = false
          break;
        // case 'modulesList':
        //       this.checkAuth = false
        //       this.isResetPassword = false
        //       this.isModuleSelection = true
        //       this.isRegister = false
        // this.objAuthorized = this.appData.initData
        //       break;
        default:
          this.checkAuth = true
          this.isResetPassword = true
          this.isModuleSelection = false
          this.isRegister = false
          this.isCode = false
          break;
      }
    }
    const _settings = JSON.parse(localStorage.getItem('appsettings'))
    this.titles.push(_settings['typesystem'] ? _settings['typesystem'] : 'Информационная система')
    this.titles.push(_settings['title'] ? _settings['title'] : 'Учет и анализ данных')
    this.titles.push(_settings['shorttitle'] ? _settings['shorttitle'] : 'Информационная система')
    this.logos = _settings['welcomelogos']
    this.owner = _settings['welcomeowner']
    this.systemdesc = _settings['systemdesc']
    this.welcomepagewallpaper = _settings['welcomepagewallpaper']
    this.showtime = _settings['showtime']
    this.moduleSelectionTemplate = _settings['moduleSelectionTemplate']

    // this.$router.push('/desktop')

  },
  mounted() {
    window.onresize = (e) => {
      this.windowWidth = window.innerWidth
    }
  },
  // точка входа с выбором иодуля из списка по api 
  beforeRouteEnter(to, from, next) {

    next(vm => {
      // if(vm.$store.getters.g_loginStatus === true){
      //      next('/')
      // }
      // console.log("beforeRouteEnter APPURL::::",sessionStorage.getItem('appUrl'))
      // console.log("beforeRouteEnter APPURL::::",sessionStorage.getItem('access_token'))
      const _appUrl = sessionStorage.getItem('appUrl')

      if (_appUrl) {
        next({
          path: '/' + _appUrl,
          replace: true
        })
      } else {
        next()
      }
    })
  }

}
</script>

<style scoped>
.kw-main-entry-drawer-content {
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: var(--retractable-entrance-window);
  height: 100% !important;
  width: 500px !important;
}

.kw-main-entry-header {
  display: flex;
  padding-top: 1%;
  padding-bottom: 1%;
  height: 10%;
}

.kw-main-entry-header-text {
  flex-grow: 1;
  max-width: 100%;
}

.kw-main-entry-footer {
  height: 3%;
  display: flex;
}

.kw-main-entry-footer-text {
  flex-grow: 1;
  color: var(--start-color-font);
}

.kw-main-entry-content {
  background-size: cover;
  background-attachment: fixed;
  height: 100%;
  width: 100%;
}

.kw-main-entry-text {
  color: var(--start-color-font);
  font-size: 16px;
  font-weight: 700;
  margin-bottom: 0;
  text-align: center;
}

.kw-main-entry-logo {
  padding-left: 0.5%;
  padding-right: 0.5%;
}

.kw-btn-user {
  font-size: 16px !important;
  color: var(--start-color-font) !important;
}

.kw-main-entry-toolbar-text {
  height: 5%;
}

.kw-main-entry {
  height: 82%;
}

.kw-main-entry-select {
  width: 100%;
  height: 100%;
  padding-top: 0.7vw;
  padding-bottom: 0.7vw;
}
</style>
<style>
.kw-btn-user.dx-button .dx-button-content .dx-icon {
  font-size: 18px !important;
  padding-top: 1px !important;
  color: var(--start-color-font) !important;
}

.kw-btn-user .dx-button-content .dx-button-text {
  font-weight: bold;
}
</style>
